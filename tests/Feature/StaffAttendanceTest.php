<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Library;
use App\Models\LibraryUser;
use App\Models\StaffAttendance;
use App\Models\StaffAttendanceLog;
use App\Services\AttendanceService;
use App\Services\StaffAttendanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Staff attendance by rolling QR (docs/STAFF_ATTENDANCE.md). */
class StaffAttendanceTest extends TestCase
{
    use DatabaseTransactions;

    private Library $library;

    private Branch $branch;

    private LibraryUser $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/libraro-test-storage');
        @mkdir(sys_get_temp_dir().'/libraro-test-views', 0777, true);
        config(['view.compiled' => sys_get_temp_dir().'/libraro-test-views']);
        foreach (array_keys(config('logging.channels', [])) as $channel) {
            if (config("logging.channels.$channel.path")) {
                config(["logging.channels.$channel.path" => sys_get_temp_dir()."/libraro-test-$channel.log"]);
            }
        }
        $this->withoutMiddleware([\App\Http\Middleware\LicenseCheck::class, \App\Http\Middleware\LoggerMiddleware::class]);

        $branch = Branch::withoutGlobalScopes()->whereNull('deleted_at')
            ->whereIn('library_id', Library::where('status', 1)->whereNotNull('email_verified_at')->select('id'))
            ->orderByDesc('id')->first() ?? $this->markTestSkipped('no active library with a branch');
        $this->branch = $branch;
        $this->library = Library::find($branch->library_id);
        $this->library->forceFill(['current_branch' => $branch->id])->save();

        $this->staff = LibraryUser::create([
            'library_id' => $this->library->id,
            'name' => 'Ravi Staff Test',
            'mobile' => '9'.random_int(100000000, 999999999),
            'email' => 'staff'.uniqid().'@example.test',
            'password' => Hash::make('secret123'),
            'branch_id' => [(string) $branch->id],
            'current_branch' => $branch->id,
            'status' => 1,
        ]);
        StaffAttendance::withoutGlobalScopes()->where('library_user_id', $this->staff->id)->delete();
        StaffAttendanceLog::withoutGlobalScopes()->where('library_user_id', $this->staff->id)->delete();
    }

    private function token(?int $branchId = null): string
    {
        return StaffAttendanceService::qrToken($branchId ?? $this->branch->id)['token'];
    }

    private function scanAsStaff(string $qr, ?LibraryUser $staff = null)
    {
        return $this->actingAs($staff ?? $this->staff, 'library_user')
            ->postJson(route('staff.attendance.scan'), ['qr' => $qr]);
    }

    public function test_token_is_signed_short_lived_and_kept_apart_from_the_learner_qr(): void
    {
        $qr = $this->token();
        $this->assertSame($this->branch->id, StaffAttendanceService::validateToken($qr));

        // learner attendance QR is not a staff QR, and a staff QR does not mark learner attendance
        $learnerQr = AttendanceService::attendanceQrTokens($this->branch->id)['primary'];
        $this->assertNull(StaffAttendanceService::validateToken($learnerQr));
        $this->assertFalse(AttendanceService::validateQrToken($qr));

        // tampered branch
        $decoded = base64_decode(substr($qr, strlen(StaffAttendanceService::PREFIX)));
        $forged = StaffAttendanceService::PREFIX.base64_encode(preg_replace('/^S\|\d+\|/', 'S|'.($this->branch->id + 1).'|', $decoded));
        $this->assertNull(StaffAttendanceService::validateToken($forged));

        // older than one slot (a photo of yesterday's screen)
        $this->travel(2)->minutes();
        $this->assertNull(StaffAttendanceService::validateToken($qr));
    }

    public function test_first_scan_is_in_next_scan_is_out_and_every_scan_is_logged(): void
    {
        // a morning shift: the +3h below must not cross midnight into a new day
        $this->travelTo(now()->setTime(9, 0));
        $this->scanAsStaff($this->token())->assertOk()->assertJson(['status' => true, 'type' => 'in']);

        // same scan again within a minute: no second punch
        $this->scanAsStaff($this->token())->assertOk()->assertJson(['status' => true, 'type' => 'repeat']);

        $this->travel(3)->hours();
        $this->scanAsStaff($this->token())->assertOk()->assertJson(['status' => true, 'type' => 'out']);
        $this->travel(5)->minutes();
        $this->scanAsStaff($this->token())->assertOk()->assertJson(['type' => 'out']);

        $rows = StaffAttendance::withoutGlobalScopes()->where('library_user_id', $this->staff->id)->get();
        $this->assertCount(1, $rows);
        $row = $rows->first();
        $this->assertSame($this->branch->id, (int) $row->branch_id);
        $this->assertSame($this->library->id, (int) $row->library_id);
        $this->assertNotNull($row->out_time);
        $this->assertSame(3, $row->punches);
        $this->assertSame(['in', 'out', 'out'], StaffAttendanceLog::withoutGlobalScopes()
            ->where('library_user_id', $this->staff->id)->orderBy('punch_at')->pluck('type')->all());
    }

    public function test_only_active_staff_of_this_branch_and_library_can_mark(): void
    {
        $this->staff->forceFill(['status' => 0])->save();
        $this->scanAsStaff($this->token())->assertStatus(403)->assertJson(['status' => false, 'type' => 'inactive']);
        $this->staff->forceFill(['status' => 1])->save();

        $other = Branch::withoutGlobalScopes()->whereNull('deleted_at')->where('library_id', '!=', $this->library->id)->value('id');
        if ($other) {
            $this->scanAsStaff($this->token((int) $other))->assertStatus(403)->assertJson(['status' => false]);
        }

        $sameLibOther = Branch::withoutGlobalScopes()->whereNull('deleted_at')->where('library_id', $this->library->id)
            ->where('id', '!=', $this->branch->id)->value('id');
        if ($sameLibOther) {
            $this->scanAsStaff($this->token((int) $sameLibOther))->assertStatus(403)->assertJson(['status' => false]);
        }

        $this->scanAsStaff('hello')->assertStatus(422)->assertJson(['status' => false]);
        $this->assertSame(0, StaffAttendance::withoutGlobalScopes()->where('library_user_id', $this->staff->id)->count());
        $this->assertSame(0, StaffAttendanceLog::withoutGlobalScopes()->where('library_user_id', $this->staff->id)->count());
    }

    public function test_owner_shows_qr_and_records_staff_only_scan(): void
    {
        // owner cannot mark attendance for anyone
        $this->actingAs($this->library, 'library')
            ->postJson(route('staff.attendance.scan'), ['qr' => $this->token()])->assertStatus(403);

        $this->actingAs($this->library, 'library')->get(route('staff.attendance.qr'))->assertOk()->assertSee('satQrBox', false);
        $this->actingAs($this->library, 'library')->getJson(route('staff.attendance.qr.token'))
            ->assertOk()->assertJson(['status' => true])->assertJsonStructure(['svg', 'expires_in', 'today']);

        $this->app['auth']->guard('library')->logout();
        $this->app->forgetScopedInstances();

        // staff: QR screen sends them to their own page, token endpoint is refused
        $this->actingAs($this->staff, 'library_user')->get(route('staff.attendance.qr'))->assertRedirect(route('staff.attendance.my'));
        $this->actingAs($this->staff, 'library_user')->getJson(route('staff.attendance.qr.token'))->assertStatus(403);
        $this->scanAsStaff($this->token())->assertOk();
        $this->actingAs($this->staff, 'library_user')->get(route('staff.attendance.my'))->assertOk()->assertSee('satStart', false);

        $this->app['auth']->guard('library_user')->logout();
        $this->app->forgetScopedInstances();

        $this->actingAs($this->library, 'library')->get(route('staff.attendance.records'))
            ->assertOk()->assertSee('Ravi Staff Test');
    }
}
