<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use App\Support\AppBanners;
use App\Support\AppSettingsSchema;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The mobile APIs send what the admin saves in App Management, and the server default until then. */
class AppSettingsApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('app_settings')->delete(); // rolled back after the test
    }

    private function api(string $uri)
    {
        return $this->getJson('/api/v1/' . $uri, [
            'X-API-KEY' => config('app.api_key'), 'X-Platform' => 'android', 'X-Device-Id' => 'test', 'X-App-Version' => '1.0.0',
        ]);
    }

    private function save(string $app, array $changes)
    {
        $form = [];
        foreach (AppSettingsSchema::fields($app) as $key => $field) {
            $form[$key] = match ($field['type']) {
                'bool' => $field['default'] ? '1' : '0',
                'list' => implode("\n", $field['default']),
                default => $field['default'],
            };
        }

        return $this->withoutMiddleware(VerifyCsrfToken::class)->actingAs(User::role('superadmin', 'web')->firstOrFail(), 'web')
            ->put(route('admin.app.settings.update', $app), $changes + $form);
    }

    public function test_saved_library_settings_reach_the_api_and_not_the_learner_app()
    {
        $this->save('library', [
            'android_version' => '2.5.0', 'force_update' => '1', 'contact_number' => "+91-9000000001\n+91-9000000002", 'youtube' => '',
            'support_whatsapp' => '+91-9000000003',
            'faq_items' => [['question' => 'Q1', 'answer' => 'A1'], ['question' => '', 'answer' => '']],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->api('library/app-settings')
            ->assertJsonPath('data.app_version', '2.5.0')->assertJsonPath('data.force_update', true)
            ->assertJsonPath('data.contact_number', ['+91-9000000001', '+91-9000000002'])->assertJsonPath('data.youtube', '');
        $this->api('learner/app-settings')->assertJsonPath('data.force_update', (bool) config('app.learner_force_update'));

        // the saved force update is enforced, for the library app only
        $this->api('library/faq')->assertJson(['state_code' => 'APP_UPDATE_REQUIRED', 'data' => ['min_version' => '2.5.0']]);
        DB::table('app_settings')->where('key', 'force_update')->update(['value' => '0']);

        $this->api('library/faq')->assertJsonPath('data.items', [['question' => 'Q1', 'answer' => 'A1']]);
        $this->api('library/support')->assertJsonPath('data.channels.2.value', '+91-9000000003');
    }

    public function test_video_tutorials_come_from_the_admin_videos_page()
    {
        DB::table('settings')->delete();
        $this->api('library/video-tutorial')->assertOk()->assertJsonPath('data.sections', []);

        DB::table('settings')->insert([
            ['video_titel' => 'File', 'youtube_link' => null, 'video' => 'a.mp4'],
            ['video_titel' => 'Tube', 'youtube_link' => 'https://youtu.be/1', 'video' => null],
            ['video_titel' => 'Empty', 'youtube_link' => null, 'video' => null],
        ]);
        $this->api('library/video-tutorial')->assertJsonPath('data.sections.0.videos', [
            ['title' => 'File', 'url' => asset('public/uploade/a.mp4')],
            ['title' => 'Tube', 'url' => 'https://youtu.be/1'],
        ]);
    }

    public function test_half_filled_rows_are_rejected_and_nothing_is_saved()
    {
        $this->save('learner', ['faq_items' => [['question' => 'Only a question', 'answer' => '', 'category' => '']]])
            ->assertSessionHasErrors(['faq_items.0.answer', 'faq_items.0.category']);

        $this->assertSame(0, DB::table('app_settings')->count());
    }

    public function test_admin_pages_open_for_both_apps()
    {
        $admin = User::role('superadmin', 'web')->firstOrFail();
        foreach (['library', 'learner'] as $app) {
            $this->actingAs($admin, 'web')->get(route('admin.app.settings', ['app' => $app]))->assertOk()->assertSee('faq_items[0][question]', false);
            $this->actingAs($admin, 'web')->get(route('admin.app.banners', ['app' => $app]))->assertOk();
        }
    }

    public function test_banners_follow_order_visibility_and_dates()
    {
        $row = fn ($title, $order, $extra = []) => $extra + [
            'app' => 'learner', 'slot' => 'home_slider', 'title' => $title, 'image' => 'x.webp', 'sort_order' => $order,
            'is_active' => 1, 'start_date' => null, 'end_date' => null,
        ];
        DB::table('app_banners')->where('app', 'learner')->where('slot', 'home_slider')->delete();
        DB::table('app_banners')->insert([
            $row('second', 2), $row('first', 1, ['start_date' => today(), 'end_date' => today()]), $row('hidden', 3, ['is_active' => 0]),
            $row('later', 4, ['start_date' => today()->addDay()]), $row('over', 5, ['end_date' => today()->subDay()]),
        ]);
        $this->assertSame(['first', 'second'], array_column(AppBanners::active('learner', 'home_slider'), 'tital'));

        DB::table('app_banners')->where('slot', 'home_slider')->update(['is_active' => 0]);
        $this->assertSame([], AppBanners::active('learner', 'home_slider'));
    }
}
