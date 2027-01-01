<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Numbers for the platform admin home dashboard (web guard only).
 *
 * Read-only. Everything is plain DB::table() so tenant/branch global scopes never
 * apply. Deleted libraries and deleted transactions are left out everywhere.
 * "Paid" and "active" come from payments, not from the libraries.is_paid / status
 * flags (those are updated lazily):
 *   paid   = the library has at least one paid subscription transaction
 *   active = its latest paid transaction ends today or later
 */
class AdminDashboardService
{
    public const PERIODS = [
        'today' => 'Today',
        '7d' => 'Last 7 days',
        'month' => 'This month',
        'last_month' => 'Last month',
        'year' => 'This year',
        'custom' => 'Custom',
    ];

    public const RENEWAL_DAYS = 10;

    /** Selected period and the same-length period just before it. */
    public function period(Request $request): array
    {
        $key = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'month';
        $now = now();

        [$from, $to] = match ($key) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            '7d' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'custom' => $this->customRange($request),
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
        };

        if ($key === 'custom' && ! $from) {
            $key = 'month';
            [$from, $to] = [$now->copy()->startOfMonth(), $now->copy()->endOfDay()];
        }

        $days = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $prevTo = $from->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();

        $label = match ($key) {
            'custom' => $from->format('d M Y') . ' – ' . $to->format('d M Y'),
            'today' => 'Today, ' . $from->format('d M'),
            default => self::PERIODS[$key] . ' (' . $from->format('d M') . ' – ' . $to->format('d M') . ')',
        };

        return compact('key', 'from', 'to', 'prevFrom', 'prevTo', 'days', 'label');
    }

    /** custom=from,to (Y-m-d). Invalid or reversed → null (falls back to this month). Capped at 3 years. */
    private function customRange(Request $request): array
    {
        try {
            $from = Carbon::createFromFormat('Y-m-d', (string) $request->query('from'))->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', (string) $request->query('to'))->endOfDay();
        } catch (\Throwable $e) {
            return [null, null];
        }
        if ($from->gt($to) || $from->diffInDays($to) > 1096) {
            return [null, null];
        }

        return [$from, $to->gt(now()) ? now()->endOfDay() : $to];
    }

    /** Live (not deleted) libraries. */
    private function libs()
    {
        return DB::table('libraries')->whereNull('deleted_at');
    }

    /** Paid, not deleted transactions of live libraries. */
    private function paidTx()
    {
        return DB::table('library_transactions as t')
            ->join('libraries as l', function ($j) {
                $j->on('l.id', '=', 't.library_id')->whereNull('l.deleted_at');
            })
            ->where('t.is_paid', 1)->whereNull('t.deleted_at');
    }

    /** library_id → latest paid end date */
    private function latestEnd()
    {
        return DB::table('library_transactions')
            ->select('library_id', DB::raw('MAX(end_date) as last_end'), DB::raw('MIN(transaction_date) as first_paid'))
            ->where('is_paid', 1)->whereNull('deleted_at')
            ->groupBy('library_id');
    }

    /** Headline business numbers for the period, with the previous period to compare. */
    public function kpis(array $p): array
    {
        $count = fn ($from, $to) => $this->libs()->whereBetween('created_at', [$from, $to])->count();

        $money = fn ($from, $to) => $this->paidTx()
            ->whereBetween('t.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('COALESCE(SUM(t.paid_amount),0) amount, COUNT(*) n')->first();

        $firstPaid = fn ($from, $to) => DB::query()->fromSub($this->latestEnd(), 'x')
            ->join('libraries as l', function ($j) {
                $j->on('l.id', '=', 'x.library_id')->whereNull('l.deleted_at');
            })
            ->whereBetween('x.first_paid', [$from->toDateString(), $to->toDateString()])->count();

        $now = $money($p['from'], $p['to']);
        $before = $money($p['prevFrom'], $p['prevTo']);
        $newPaying = $firstPaid($p['from'], $p['to']);

        $states = DB::query()->fromSub($this->latestEnd(), 'x')
            ->join('libraries as l', function ($j) {
                $j->on('l.id', '=', 'x.library_id')->whereNull('l.deleted_at');
            })
            ->selectRaw('SUM(x.last_end >= ?) active, SUM(x.last_end < ?) expired, SUM(x.last_end BETWEEN ? AND ?) due, COUNT(*) ever',
                [today()->toDateString(), today()->toDateString(), today()->toDateString(), today()->addDays(self::RENEWAL_DAYS)->toDateString()])
            ->first();

        return [
            'signups' => $count($p['from'], $p['to']),
            'signups_prev' => $count($p['prevFrom'], $p['prevTo']),
            'revenue' => (float) $now->amount,
            'revenue_prev' => (float) $before->amount,
            'payments' => (int) $now->n,
            'new_paying' => $newPaying,
            'new_paying_prev' => $firstPaid($p['prevFrom'], $p['prevTo']),
            'renewals' => max(0, (int) $now->n - $newPaying),
            'active' => (int) $states->active,
            'expired' => (int) $states->expired,
            'due' => (int) $states->due,
            'ever_paid' => (int) $states->ever,
            'total' => $this->libs()->count(),
            'lifetime_revenue' => (float) $this->paidTx()->sum('t.paid_amount'),
        ];
    }

    /** % change vs the previous period; null when there is nothing to compare with. */
    public static function delta(float $now, float $prev): ?array
    {
        if ($prev <= 0) {
            return $now > 0 ? ['text' => 'new', 'trend' => 'up'] : null;
        }
        $pct = round(($now - $prev) / $prev * 100);

        return ['text' => ($pct > 0 ? '+' : '') . $pct . '%', 'trend' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat')];
    }

    /** Onboarding funnel: how many live libraries have reached each step (current state). */
    public function funnel(): Collection
    {
        $row = DB::table('libraries as l')->whereNull('l.deleted_at')->selectRaw("
            COUNT(*) signup,
            SUM(l.email_verified_at IS NOT NULL) verified,
            SUM(l.library_type IS NOT NULL) plan,
            SUM(EXISTS(SELECT 1 FROM branches b WHERE b.library_id = l.id AND b.deleted_at IS NULL)) branch,
            SUM(EXISTS(SELECT 1 FROM learners r WHERE r.library_id = l.id AND r.deleted_at IS NULL)) learners,
            SUM(EXISTS(SELECT 1 FROM library_transactions t WHERE t.library_id = l.id AND t.is_paid = 1 AND t.deleted_at IS NULL)) paid,
            SUM(EXISTS(SELECT 1 FROM library_transactions t WHERE t.library_id = l.id AND t.is_paid = 1 AND t.deleted_at IS NULL AND t.end_date >= ?)) active
        ", [today()->toDateString()])->first();

        $steps = [
            'signup' => ['Signed up', 'Created an account', 'user-plus'],
            'verified' => ['Email verified', 'Entered the email code', 'mail-check'],
            'plan' => ['Plan chosen', 'Picked a subscription plan', 'layers'],
            'branch' => ['Branch added', 'Set up at least one branch', 'building-2'],
            'learners' => ['Learners added', 'Added at least one learner', 'users'],
            'paid' => ['Paid', 'Paid at least once', 'indian-rupee'],
            'active' => ['Active now', 'Plan running today', 'circle-check'],
        ];

        $total = max(1, (int) $row->signup);
        $prev = null;

        return collect($steps)->map(function ($s, $key) use ($row, $total, &$prev) {
            $n = (int) $row->{$key};
            $out = [
                'key' => $key, 'label' => $s[0], 'hint' => $s[1], 'icon' => $s[2], 'count' => $n,
                'pct' => round($n / $total * 100),
                'drop' => $prev !== null && $prev > $n ? $prev - $n : 0,
            ];
            $prev = $n;

            return $out;
        })->values();
    }

    /** Last 12 months, per month: sign-ups, revenue, first-time payers and renewals. */
    public function trend(): array
    {
        $start = now()->startOfMonth()->subMonths(11);

        $signups = $this->libs()->where('created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) n")->groupBy('m')->pluck('n', 'm');
        $revenue = $this->paidTx()->where('t.transaction_date', '>=', $start->toDateString())
            ->selectRaw("DATE_FORMAT(t.transaction_date, '%Y-%m') m, SUM(t.paid_amount) s")->groupBy('m')->pluck('s', 'm');

        $payments = $this->paidTx()->where('t.transaction_date', '>=', $start->toDateString())
            ->selectRaw("DATE_FORMAT(t.transaction_date, '%Y-%m') m, COUNT(*) n")->groupBy('m')->pluck('n', 'm');
        $firstPaid = DB::query()->fromSub($this->latestEnd(), 'x')
            ->join('libraries as l', fn ($j) => $j->on('l.id', '=', 'x.library_id')->whereNull('l.deleted_at'))
            ->where('x.first_paid', '>=', $start->toDateString())
            ->selectRaw("DATE_FORMAT(x.first_paid, '%Y-%m') m, COUNT(*) n")->groupBy('m')->pluck('n', 'm');

        $out = ['labels' => [], 'signups' => [], 'revenue' => [], 'paying' => [], 'renewals' => []];
        for ($i = 0; $i < 12; $i++) {
            $m = $start->copy()->addMonths($i);
            $out['labels'][] = $m->format('M y');
            $out['signups'][] = (int) ($signups[$m->format('Y-m')] ?? 0);
            $out['revenue'][] = round((float) ($revenue[$m->format('Y-m')] ?? 0), 2);
            $out['paying'][] = $new = (int) ($firstPaid[$m->format('Y-m')] ?? 0);
            $out['renewals'][] = max(0, (int) ($payments[$m->format('Y-m')] ?? 0) - $new);
        }

        return $out;
    }

    /** Every subscription plan: libraries on it, paid, active now, revenue — 3 grouped queries. */
    public function plans(): Collection
    {
        $plans = DB::table('subscriptions')->whereNull('deleted_at')->orderBy('id')->get(['id', 'name']);

        $libs = DB::table('libraries as l')->whereNull('l.deleted_at')
            ->leftJoinSub($this->latestEnd(), 'x', 'x.library_id', '=', 'l.id')
            ->selectRaw('l.library_type p, COUNT(*) total, SUM(x.library_id IS NOT NULL) paid, SUM(x.last_end >= ?) active', [today()->toDateString()])
            ->groupBy('l.library_type')->get()->keyBy('p');

        $revenue = $this->paidTx()->selectRaw('l.library_type p, SUM(t.paid_amount) s')->groupBy('l.library_type')->pluck('s', 'p');

        return $plans->map(fn ($plan) => [
            'id' => $plan->id,
            'name' => $plan->name,
            'total' => (int) ($libs[$plan->id]->total ?? 0),
            'paid' => (int) ($libs[$plan->id]->paid ?? 0),
            'active' => (int) ($libs[$plan->id]->active ?? 0),
            'revenue' => (float) ($revenue[$plan->id] ?? 0),
        ]);
    }

    /** Libraries whose plan ends in the next RENEWAL_DAYS days (soonest first). */
    public function renewalsDue(int $limit = 6): Collection
    {
        return $this->planRows()
            ->whereBetween('x.last_end', [today()->toDateString(), today()->addDays(self::RENEWAL_DAYS)->toDateString()])
            ->orderBy('x.last_end')->limit($limit)->get();
    }

    /** The next plans to end after the RENEWAL_DAYS window — fills the renewals card when little is due. */
    public function renewalsLater(int $limit): Collection
    {
        return $limit < 1 ? collect() : $this->planRows()
            ->where('x.last_end', '>', today()->addDays(self::RENEWAL_DAYS)->toDateString())
            ->orderBy('x.last_end')->limit($limit)->get();
    }

    /** Paid before, plan ended, not renewed — most recently lapsed first. */
    public function winBack(int $limit = 6): Collection
    {
        return $this->planRows()->where('x.last_end', '<', today()->toDateString())
            ->orderByDesc('x.last_end')->limit($limit)->get();
    }

    private function planRows()
    {
        return DB::table('libraries as l')->whereNull('l.deleted_at')
            ->joinSub($this->latestEnd(), 'x', 'x.library_id', '=', 'l.id')
            ->leftJoin('subscriptions as s', 's.id', '=', 'l.library_type')
            ->select('l.id', 'l.library_name', 'l.library_mobile', 'l.email', 'x.last_end', 's.name as plan');
    }

    /** Newest sign-ups with the onboarding step each one has reached. */
    public function recentSignups(int $limit = 6): Collection
    {
        $rows = DB::table('libraries as l')->whereNull('l.deleted_at')
            ->leftJoin('subscriptions as s', 's.id', '=', 'l.library_type')
            ->select('l.id', 'l.library_name', 'l.email', 'l.created_at', 'l.email_verified_at', 'l.library_type', 's.name as plan')
            ->selectRaw('EXISTS(SELECT 1 FROM branches b WHERE b.library_id = l.id AND b.deleted_at IS NULL) has_branch')
            ->selectRaw('EXISTS(SELECT 1 FROM learners r WHERE r.library_id = l.id AND r.deleted_at IS NULL) has_learners')
            ->selectRaw('(SELECT MAX(t.end_date) FROM library_transactions t WHERE t.library_id = l.id AND t.is_paid = 1 AND t.deleted_at IS NULL) last_end')
            ->orderByDesc('l.id')->limit($limit)->get();

        return $rows->map(function ($r) {
            $r->stage = match (true) {
                $r->last_end && $r->last_end >= today()->toDateString() => ['Active', 'green'],
                (bool) $r->last_end => ['Expired', 'red'],
                (bool) $r->has_learners => ['Learners added', 'teal'],
                (bool) $r->has_branch => ['Branch added', 'teal'],
                (bool) $r->library_type => ['Plan chosen', 'blue'],
                (bool) $r->email_verified_at => ['Email verified', 'navy'],
                default => ['Signed up', 'amber'],
            };

            return $r;
        });
    }
}
