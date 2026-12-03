<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Hour;
use App\Models\Library;
use App\Models\Plan;
use App\Models\PlanType;
use App\Support\FeatureToggles;
use App\Support\SimpleStart;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Simple start (App\Support\SimpleStart, FeatureToggles::basicHidden): a new library's first branch begins with
 * the basic options, older libraries are untouched, the owner can always open More features.
 */
class SimpleStartTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/libraro-test-storage');
        @mkdir(sys_get_temp_dir().'/libraro-test-views', 0777, true);
        config(['view.compiled' => sys_get_temp_dir().'/libraro-test-views', 'mail.default' => 'array']);
        foreach (array_keys(config('logging.channels', [])) as $channel) {
            if (config("logging.channels.$channel.path")) {
                config(["logging.channels.$channel.path" => sys_get_temp_dir()."/libraro-test-$channel.log"]);
            }
        }
        FeatureToggles::flush();
    }

    private function newLibrary(array $extra = []): Library
    {
        return Library::create(array_merge([
            'library_name' => 'Simple Start Test', 'email' => 'simple.'.uniqid().'@example.com',
            'password' => bcrypt('secret123'), 'email_verified_at' => now(),
            'is_paid' => 1, 'status' => 1, 'library_type' => 3, 'library_no' => 'LBS'.rand(10000, 99999),
        ], $extra));
    }

    /** A library with one ready branch (hours + a plan), signed in as its owner. */
    private function readyLibrary(int $simpleStart, ?array $hidden = null): array
    {
        $lib = $this->newLibrary(['simple_start' => $simpleStart]);
        $branch = Branch::withoutGlobalScopes()->create([
            'library_id' => $lib->id, 'name' => 'Main', 'status' => 1,
            'hide_field' => $hidden === null ? null : json_encode($hidden),
        ]);
        Hour::withoutGlobalScopes()->create(['library_id' => $lib->id, 'branch_id' => $branch->id, 'hour' => 24, 'seats' => 40]);
        \App\Services\BranchHoursService::forget();
        Plan::withoutGlobalScopes()->create(['library_id' => $lib->id, 'name' => '1 MONTH', 'plan_id' => 1, 'type' => 'MONTH']);
        $lib->update(['current_branch' => $branch->id]);
        $this->actingAs($lib->fresh(), 'library');
        FeatureToggles::flush();

        return [$lib->fresh(), $branch];
    }

    public function test_basic_preset_hides_extras_and_keeps_the_daily_work(): void
    {
        $basic = FeatureToggles::basicHidden();

        // every key is a real option
        $this->assertSame($basic, FeatureToggles::normalise($basic));
        foreach (['10', 'chat', 'quiz', '26', 'adv_shifts', 'custom_plan', 'm_plans', 'm_plan_types', 'm_plan_prices', '7', '3', '19'] as $off) {
            $this->assertContains($off, $basic, "$off should be off in Simple start");
        }
        // reports (dues, collections), edit / close plan, discount, import, dashboard, learner payments stay
        foreach (['25', '17', '16', '6', '11', '18', '23', 'lp_payments', '28', '21'] as $on) {
            $this->assertNotContains($on, $basic, "$on should stay on in Simple start");
        }
    }

    public function test_first_branch_of_a_new_library_starts_simple(): void
    {
        $lib = $this->newLibrary();
        $branch = new Branch(['library_id' => $lib->id, 'name' => 'Main']);

        SimpleStart::prepareNewBranch($branch, $lib->id, 0);

        $this->assertSame(FeatureToggles::basicHidden(), json_decode($branch->hide_field, true));
        $this->assertSame(1, (int) $lib->fresh()->simple_start);
    }

    public function test_branch_already_saved_by_the_csv_import_starts_simple(): void
    {
        $lib = $this->newLibrary();
        $branch = Branch::withoutGlobalScopes()->create(['library_id' => $lib->id, 'name' => 'From CSV', 'status' => 1]);

        // the CSV import passes "had no branches before" because its branch is already saved
        SimpleStart::prepareNewBranch($branch, $lib->id, 0, false);

        $this->assertSame(FeatureToggles::basicHidden(), json_decode($branch->hide_field, true));
        $this->assertSame(1, (int) $lib->fresh()->simple_start);
    }

    public function test_existing_library_is_left_as_it_was(): void
    {
        [$lib] = $this->readyLibrary(0);
        $second = new Branch(['library_id' => $lib->id, 'name' => 'Second']);

        SimpleStart::prepareNewBranch($second, $lib->id, 1);

        $this->assertNull($second->hide_field);
        $this->assertSame(0, (int) $lib->fresh()->simple_start);
    }

    public function test_library_whose_branches_were_deleted_is_not_treated_as_new(): void
    {
        [$lib, $branch] = $this->readyLibrary(0);
        $branch->delete();
        $again = new Branch(['library_id' => $lib->id, 'name' => 'Again']);

        SimpleStart::prepareNewBranch($again, $lib->id, 0);

        $this->assertNull($again->hide_field);
        $this->assertSame(0, (int) $lib->fresh()->simple_start);
    }

    public function test_a_new_branch_of_a_simple_start_library_copies_the_first_branch(): void
    {
        [$lib] = $this->readyLibrary(1, ['chat', '10']);
        $second = new Branch(['library_id' => $lib->id, 'name' => 'Second']);

        SimpleStart::prepareNewBranch($second, $lib->id, 1);

        $this->assertSame(['chat', '10'], json_decode($second->hide_field, true));
    }

    public function test_simple_start_owner_can_open_and_save_more_features(): void
    {
        [$lib, $branch] = $this->readyLibrary(1, FeatureToggles::basicHidden());
        $this->assertTrue(FeatureToggles::canManage());
        $this->withoutMiddleware([\App\Http\Middleware\LicenseCheck::class, \App\Http\Middleware\LoggerMiddleware::class]);

        $html = $this->get(route('toggle.feature'))->assertOk()->getContent();
        $this->assertStringContainsString('data-vz-preset="basic"', $html);
        $this->assertStringContainsString('data-vz-preset="all"', $html);
        // Simple start is what the switches show now
        $this->assertMatchesRegularExpression('/vz-mode-btn is-on" data-vz-preset="basic"/', $html);
        // the fields inside "Other details section" say they need it
        $this->assertStringContainsString('data-requires="7"', $html);

        $this->postJson(route('branch.update.hidefield'), ['hidden_ids' => ['chat']])->assertOk()->assertJson(['status' => true]);
        $this->assertSame(['chat'], json_decode(Branch::withoutGlobalScopes()->find($branch->id)->hide_field, true));
    }

    public function test_plan_menus_are_closed_in_simple_start_and_the_shift_page_stays(): void
    {
        $this->readyLibrary(1, FeatureToggles::basicHidden());
        $this->withoutMiddleware([\App\Http\Middleware\LicenseCheck::class, \App\Http\Middleware\LoggerMiddleware::class]);

        foreach (['plan.index', 'plantype.index', 'planPrice.index'] as $name) {
            $this->assertTrue(FeatureToggles::routeHidden($name), "$name should be hidden");
            $this->get(route($name))->assertRedirect(route('library.home'));
        }
        $this->assertFalse(FeatureToggles::routeHidden('library.configration'));
    }

    public function test_custom_dates_option_goes_away_when_switched_off(): void
    {
        $this->readyLibrary(1, ['custom_plan']);
        $html = view('learner.partials.custom-plan-options')->render();
        $this->assertStringNotContainsString('data-custom-trigger', $html);
        $this->assertStringNotContainsString('data-pro-lock', $html);
    }

    public function test_advanced_shift_refused_while_switched_off(): void
    {
        [, $branch] = $this->readyLibrary(1, ['adv_shifts']);
        $this->withoutMiddleware();
        librarySetup(true);

        $row = ['day_type_id' => '0', 'booking_mode' => 'duration', 'custom_plan_type' => '4 Hr Fixed',
            'start_time' => '06:00', 'end_time' => '22:00', 'slot_hours' => 4, 'price' => 500];
        $res = $this->postJson(route('master.configuration.store'), ['plan_types' => [$row]]);

        $this->assertNotSame(true, $res->json('status'));
        $this->assertFalse(PlanType::withoutGlobalScopes()->where('branch_id', $branch->id)->where('booking_mode', 'duration')->exists());

        // switched back on, the same row saves
        Branch::withoutGlobalScopes()->where('id', $branch->id)->update(['hide_field' => null]);
        FeatureToggles::flush();
        $this->postJson(route('master.configuration.store'), ['plan_types' => [$row]]);
        $this->assertTrue(PlanType::withoutGlobalScopes()->where('branch_id', $branch->id)->where('booking_mode', 'duration')->exists());
    }
}
