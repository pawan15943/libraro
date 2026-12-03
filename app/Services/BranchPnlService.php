<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Hour;
use App\Models\Library;
use App\Models\LearnerDetail;
use App\Models\LearnerTransactionActivity;
use App\Models\LibraryUser;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * All-branches profit & loss: for one month or one year, every branch's seats, money in,
 * expenses, refunds and what is left — side by side, plus the combined total.
 *
 * Money comes from the ledger (learner_transaction_activity), the same way the single-branch
 * Profit & loss report counts it: Cr = money in, Dr + EXPENSE = expense, any other Dr = refund.
 * The current branch selected in the header is ignored here on purpose.
 */
class BranchPnlService
{
    /** Branches the signed-in user may see: the owner sees all, staff only the ones given to them. */
    public function branchesFor($user): Collection
    {
        $query = Branch::withoutGlobalScopes()->whereNull('deleted_at')->where('library_id', getLibraryId());

        if ($user instanceof LibraryUser) {
            $ids = array_map('intval', (array) ($user->branch_id ?? []));
            $query->whereIn('id', $ids ?: [0]);
        } elseif (!$user instanceof Library) {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('id')->get(['id', 'name', 'display_name'])->map(fn ($b) => [
            'id' => (int) $b->id,
            'name' => trim((string) $b->display_name) !== '' ? $b->display_name : $b->name,
        ])->values();
    }

    /**
     * Period from the request: ?view=month&month=2026-11 (default this month) or ?view=year&year=2026.
     * The future is never counted, so this month / this year run to today.
     */
    public function period(?string $view, ?string $month, ?string $year): array
    {
        $today = Carbon::today();

        if ($view === 'year') {
            $y = preg_match('/^\d{4}$/', (string) $year) ? (int) $year : $today->year;
            $y = min($y, $today->year);
            $from = Carbon::create($y, 1, 1);
            $end = $from->copy()->endOfYear();
            $to = $end->min($today)->startOfDay();
            $prevFrom = $from->copy()->subYear();
            $prevTo = $to->copy()->subYear();
            $isOpen = $y === $today->year;

            return [
                'view' => 'year',
                'from' => $from,
                'to' => $to,
                'prevFrom' => $prevFrom,
                'prevTo' => $prevTo,
                'isOpen' => $isOpen,
                'label' => (string) $y,
                'prevLabel' => (string) ($y - 1),
                'key' => (string) $y,
                'prevKey' => (string) ($y - 1),
                'nextKey' => $isOpen ? null : (string) ($y + 1),
                'month' => $from->format('Y-m'),
                'year' => $y,
            ];
        }

        $from = preg_match('/^\d{4}-\d{2}$/', (string) $month)
            ? Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay()
            : $today->copy()->startOfMonth();
        if ($from->gt($today)) {
            $from = $today->copy()->startOfMonth();
        }
        $isOpen = $from->isSameMonth($today);
        $to = $isOpen ? $today->copy() : $from->copy()->endOfMonth()->startOfDay();
        $prevFrom = $from->copy()->subMonthNoOverflow();
        // the running month is compared with the same days of last month, a closed month with the whole one
        $prevTo = $isOpen
            ? $prevFrom->copy()->addDays($today->day - 1)->min($prevFrom->copy()->endOfMonth())
            : $prevFrom->copy()->endOfMonth()->startOfDay();

        return [
            'view' => 'month',
            'from' => $from,
            'to' => $to,
            'prevFrom' => $prevFrom,
            'prevTo' => $prevTo,
            'isOpen' => $isOpen,
            'label' => $from->translatedFormat('F Y'),
            'prevLabel' => $prevFrom->translatedFormat('M Y'),
            'key' => $from->format('Y-m'),
            'prevKey' => $prevFrom->format('Y-m'),
            'nextKey' => $isOpen ? null : $from->copy()->addMonthNoOverflow()->format('Y-m'),
            'month' => $from->format('Y-m'),
            'year' => $from->year,
        ];
    }

    public function build(Collection $branches, array $p): array
    {
        $ids = $branches->pluck('id')->all() ?: [0];

        $now = $this->money($ids, $p['from'], $p['to']);
        $before = $this->money($ids, $p['prevFrom'], $p['prevTo']);

        $seats = Hour::withoutGlobalScopes()->whereNull('deleted_at')->whereIn('branch_id', $ids)
            ->pluck('seats', 'branch_id')->map(fn ($v) => (int) $v);

        // members who held a plan at any point of the period
        $members = LearnerDetail::withoutGlobalScopes()->whereNull('deleted_at')->whereIn('branch_id', $ids)
            ->where('plan_start_date', '<=', $p['to']->toDateString())
            ->where('plan_end_date', '>=', $p['from']->toDateString())
            ->selectRaw('branch_id, COUNT(DISTINCT learner_id) as n')
            ->groupBy('branch_id')->pluck('n', 'branch_id')->map(fn ($v) => (int) $v);

        $rows = $branches->map(function ($b) use ($now, $before, $seats, $members) {
            $m = $now->get($b['id']);
            $pm = $before->get($b['id']);
            $row = $this->figures($m);
            $prev = $this->figures($pm);

            return array_merge($b, $row, [
                'seats' => $seats->get($b['id'], 0),
                'members' => $members->get($b['id'], 0),
                'per_seat' => $seats->get($b['id'], 0) > 0 ? $row['income'] / $seats->get($b['id']) : null,
                'prev_profit' => $prev['profit'],
                'prev_income' => $prev['income'],
                'change' => $this->change($row['income'], $prev['income']),
            ]);
        })->values();

        $income = $rows->sum('income');
        $rows = $rows->map(fn ($r) => $r + ['share' => $income > 0 ? round($r['income'] / $income * 100, 1) : 0])
            ->sortByDesc('profit')->values();

        $tot = $this->figures((object) [
            'income' => $income,
            'expense' => $rows->sum('expense'),
            'refunds' => $rows->sum('refunds'),
            'receipts' => $rows->sum('receipts'),
        ]);
        $prevTot = $this->figures((object) [
            'income' => $before->sum('income'),
            'expense' => $before->sum('expense'),
            'refunds' => $before->sum('refunds'),
            'receipts' => 0,
        ]);
        $tot['seats'] = $rows->sum('seats');
        $tot['members'] = $rows->sum('members');
        $tot['per_seat'] = $tot['seats'] > 0 ? $tot['income'] / $tot['seats'] : null;
        $tot['change'] = $this->change($tot['income'], $prevTot['income']);
        $tot['profit_change'] = $this->change($tot['profit'], $prevTot['profit']);
        $tot['prev_profit'] = $prevTot['profit'];
        $tot['losing'] = $rows->filter(fn ($r) => $r['profit'] < 0)->count();

        return [
            'rows' => $rows,
            'tot' => $tot,
            'trend' => $this->trend($ids, $p),
            'heads' => $this->expenseHeads($ids, $p['from'], $p['to']),
        ];
    }

    /** Money in / expense / refunds per branch for a date range. */
    private function money(array $ids, Carbon $from, Carbon $to): Collection
    {
        return LearnerTransactionActivity::withoutGlobalScopes()->whereNull('deleted_at')
            ->whereIn('branch_id', $ids)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("branch_id,
                SUM(CASE WHEN dr_cr = 'Cr' THEN amount ELSE 0 END) as income,
                SUM(CASE WHEN dr_cr = 'Dr' AND payment_type = 'EXPENSE' THEN amount ELSE 0 END) as expense,
                SUM(CASE WHEN dr_cr = 'Dr' AND payment_type <> 'EXPENSE' THEN amount ELSE 0 END) as refunds,
                SUM(CASE WHEN dr_cr = 'Cr' THEN 1 ELSE 0 END) as receipts")
            ->groupBy('branch_id')->get()->keyBy('branch_id');
    }

    private function figures($m): array
    {
        $income = (float) optional($m)->income;
        $expense = (float) optional($m)->expense;
        $refunds = (float) optional($m)->refunds;
        $profit = $income - $expense - $refunds;

        return [
            'income' => $income,
            'expense' => $expense,
            'refunds' => $refunds,
            'out' => $expense + $refunds,
            'profit' => $profit,
            'receipts' => (int) optional($m)->receipts,
            'margin' => $income > 0 ? (int) round($profit / $income * 100) : null,
        ];
    }

    private function change(float $now, float $before): ?int
    {
        return $before != 0.0 ? (int) round(($now - $before) / abs($before) * 100) : null;
    }

    /** Combined money in / out per month: 6 months up to the chosen month, or the chosen year's months. */
    private function trend(array $ids, array $p): Collection
    {
        $today = Carbon::today();
        if ($p['view'] === 'year') {
            $start = $p['from']->copy();
            $end = $p['to']->copy()->startOfMonth();
        } else {
            $end = $p['from']->copy();
            $start = $end->copy()->subMonthsNoOverflow(5);
        }

        $rows = LearnerTransactionActivity::withoutGlobalScopes()->whereNull('deleted_at')
            ->whereIn('branch_id', $ids)
            ->whereBetween('date', [$start->toDateString(), $end->copy()->endOfMonth()->min($today)->toDateString()])
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as ym,
                SUM(CASE WHEN dr_cr = 'Cr' THEN amount ELSE 0 END) as income,
                SUM(CASE WHEN dr_cr = 'Dr' THEN amount ELSE 0 END) as out_amt")
            ->groupBy('ym')->get()->keyBy('ym');

        $out = [];
        for ($c = $start->copy(); $c->lte($end); $c->addMonthNoOverflow()) {
            $r = $rows->get($c->format('Y-m'));
            $in = (float) optional($r)->income;
            $o = (float) optional($r)->out_amt;
            $out[] = ['date' => $c->copy(), 'key' => $c->format('Y-m'), 'income' => $in, 'out' => $o, 'profit' => $in - $o];
        }

        return collect($out);
    }

    /** Where the money went: expense heads (the ledger's particular), biggest first, the rest folded. */
    private function expenseHeads(array $ids, Carbon $from, Carbon $to): array
    {
        $heads = LearnerTransactionActivity::withoutGlobalScopes()->whereNull('deleted_at')
            ->whereIn('branch_id', $ids)->where('dr_cr', 'Dr')->where('payment_type', 'EXPENSE')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("COALESCE(NULLIF(TRIM(particular), ''), 'Other') as head, SUM(amount) as amt, COUNT(*) as n, COUNT(DISTINCT branch_id) as branches")
            ->groupBy('head')->orderByDesc('amt')->get();

        $total = (float) $heads->sum('amt');
        $top = $heads->take(6)->map(fn ($h) => [
            'head' => $h->head,
            'amount' => (float) $h->amt,
            'count' => (int) $h->n,
            'branches' => (int) $h->branches,
            'pct' => $total > 0 ? round($h->amt / $total * 100, 1) : 0,
        ])->values();
        $rest = $heads->slice(6);

        return [
            'total' => $total,
            'top' => $top,
            'rest' => (float) $rest->sum('amt'),
            'rest_count' => $rest->count(),
        ];
    }
}
