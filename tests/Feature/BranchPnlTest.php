<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\LibraryUser;
use App\Services\BranchPnlService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * All branches P&L (reports/branches): every branch's revenue, expenses and profit for a month
 * or a year, whatever branch is selected in the header; staff see only their own branches.
 * Runs on the configured database inside a rolled back transaction.
 */
class BranchPnlTest extends TestCase
{
    use DatabaseTransactions;

    private Library $library;
    private array $branchIds;

    protected function setUp(): void
    {
        parent::setUp();

        $row = DB::table('branches')->whereNull('deleted_at')
            ->select('library_id', DB::raw('COUNT(*) as n'))->groupBy('library_id')
            ->having('n', '>', 1)->orderByDesc('n')->first();
        if (!$row) {
            $this->markTestSkipped('Needs a library with two or more branches.');
        }
        $this->library = Library::find($row->library_id);
        $this->branchIds = DB::table('branches')->whereNull('deleted_at')->where('library_id', $row->library_id)
            ->orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->all();

        $this->withMiddleware()->withoutMiddleware([
            \App\Http\Middleware\LicenseCheck::class,
            \App\Http\Middleware\LoggerMiddleware::class,
            \App\Http\Middleware\EnsureLibraryEmailIsVerified::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\LibraryPlanPermission::class,
        ]);
        $this->library->forceFill(['current_branch' => $this->branchIds[0]]);
        $this->actingAs($this->library, 'library');
        $this->app->useStoragePath(sys_get_temp_dir() . '/libraro-test-storage');
    }

    private function ledger(int $branchId, string $drCr, string $type, float $amount, string $date): void
    {
        DB::table('learner_transaction_activity')->insert([
            'branch_id' => $branchId,
            'date' => $date,
            'particular' => $type === 'EXPENSE' ? 'Test rent' : 'Test',
            'payment_type' => $type,
            'payment_mode' => 'OFFLINE',
            'dr_cr' => $drCr,
            'amount' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_every_branch_is_added_up_for_the_month(): void
    {
        $month = Carbon::today()->subYears(3)->startOfMonth(); // a month with no other data
        [$a, $b] = $this->branchIds;
        $this->ledger($a, 'Cr', 'RENEW', 5000, $month->toDateString());
        $this->ledger($a, 'Dr', 'EXPENSE', 1200, $month->copy()->addDays(3)->toDateString());
        $this->ledger($b, 'Cr', 'SEAT ASSIGNMENT', 1000, $month->toDateString());
        $this->ledger($b, 'Dr', 'EXPENSE', 1500, $month->toDateString());
        $this->ledger($b, 'Dr', 'REFUND', 100, $month->toDateString());
        $this->ledger($b, 'Cr', 'RENEW', 9999, $month->copy()->addMonth()->toDateString()); // next month, not counted

        $svc = app(BranchPnlService::class);
        $out = $svc->build($svc->branchesFor($this->library), $svc->period('month', $month->format('Y-m'), null));
        $rows = $out['rows']->keyBy('id');

        $this->assertSame(3800.0, $rows[$a]['profit']);
        $this->assertSame(-600.0, $rows[$b]['profit']);
        $this->assertSame(100.0, $rows[$b]['refunds']);
        $this->assertSame(6000.0, $out['tot']['income']);
        $this->assertSame(3200.0, $out['tot']['profit']);
        $this->assertSame(1, $out['tot']['losing']);
        $this->assertSame(count($this->branchIds), $out['rows']->count());
        $this->assertSame('Test rent', $out['heads']['top'][0]['head']);
        $this->assertSame($a, $out['rows']->first()['id']); // most profitable first
    }

    public function test_year_view_sums_the_whole_year(): void
    {
        $year = Carbon::today()->subYears(3)->year;
        $a = $this->branchIds[0];
        $this->ledger($a, 'Cr', 'RENEW', 700, "$year-02-10");
        $this->ledger($a, 'Cr', 'RENEW', 300, "$year-11-05");

        $svc = app(BranchPnlService::class);
        $p = $svc->period('year', null, (string) $year);
        $out = $svc->build($svc->branchesFor($this->library), $p);

        $this->assertSame(1000.0, $out['rows']->firstWhere('id', $a)['income']);
        $this->assertCount(12, $out['trend']);
        $this->assertSame((string) ($year + 1), $p['nextKey']);
    }

    public function test_page_and_ajax_body_open(): void
    {
        $this->get(route('reports.branches'))->assertOk()
            ->assertSee('bpForm', false)->assertSee('bp-hero', false);

        $this->getJson(route('reports.branches', ['view' => 'year']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonStructure(['html']);
    }

    public function test_staff_see_only_their_branches(): void
    {
        $staff = new LibraryUser();
        $staff->forceFill(['library_id' => $this->library->id, 'branch_id' => [$this->branchIds[1]]]);

        $branches = app(BranchPnlService::class)->branchesFor($staff);

        $this->assertSame([$this->branchIds[1]], $branches->pluck('id')->all());
    }
}
