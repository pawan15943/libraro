<?php

namespace App\Services;

use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Locker numbers of a branch (docs/LOCKERS.md).
 *
 * The owner enters a series on Branches → "Lockers": from / to (e.g. 001 – 050) and an optional prefix
 * (e.g. "A-"). learners.locker_no keeps the plain number (1 … 50); the label shown everywhere is
 * prefix + the number padded to locker_pad digits ("A-07", "007").
 *
 * A locker is booked while it is held by an active learner of the branch (learners.status = 1, not deleted),
 * the same rule the old "already assigned" check used. Expired, closed and deleted learners free it.
 * A branch without a series keeps the old free-text locker number everywhere.
 */
class LockerService
{
    /** Most lockers one series may have (the map and the dropdowns stay quick). */
    public const MAX_LOCKERS = 1000;

    private static array $seriesCache = [];

    /** @return array{prefix: string, from: int, to: int, pad: int, count: int}|null null = no series */
    public static function series($branchId = null): ?array
    {
        $branchId = (int) ($branchId ?: getCurrentBranch());
        if ($branchId <= 0) {
            return null;
        }
        if (! array_key_exists($branchId, self::$seriesCache)) {
            try {
                $row = DB::table('branches')->where('id', $branchId)
                    ->first(['locker_prefix', 'locker_from', 'locker_to', 'locker_pad']);
            } catch (\Illuminate\Database\QueryException $e) {
                $row = null; // columns not added yet (live SQL not run): free text as before
            }
            self::$seriesCache[$branchId] = ($row && $row->locker_from !== null && $row->locker_to !== null
                && (int) $row->locker_to >= (int) $row->locker_from)
                ? [
                    'prefix' => (string) ($row->locker_prefix ?? ''),
                    'from' => (int) $row->locker_from,
                    'to' => (int) $row->locker_to,
                    'pad' => (int) $row->locker_pad,
                    'count' => (int) $row->locker_to - (int) $row->locker_from + 1,
                ]
                : null;
        }

        return self::$seriesCache[$branchId];
    }

    public static function forget($branchId = null): void
    {
        $branchId === null ? self::$seriesCache = [] : self::$seriesCache = array_diff_key(self::$seriesCache, [(int) $branchId => 1]);
        $branchId === null ? self::$enabledCache = [] : self::$enabledCache = array_diff_key(self::$enabledCache, [(int) $branchId => 1]);
    }

    /** Show / Hide option id of lockers (branches.hide_field, App\Support\FeatureToggles). */
    public const TOGGLE_KEY = '3';

    private static array $enabledCache = [];

    /** Lockers on for the branch: option '3' not in branches.hide_field. No branch = on (old behaviour). */
    public static function enabled($branchId = null): bool
    {
        $branchId = (int) ($branchId ?: (function_exists('getCurrentBranch') ? getCurrentBranch() : 0));
        if (! $branchId) {
            return true;
        }
        if (! array_key_exists($branchId, self::$enabledCache)) {
            try {
                $raw = DB::table('branches')->where('id', $branchId)->value('hide_field');
            } catch (\Throwable $e) {
                $raw = null;
            }
            $hidden = array_map('strval', (array) (json_decode((string) $raw, true) ?: []));
            self::$enabledCache[$branchId] = ! in_array(self::TOGGLE_KEY, $hidden, true);
        }

        return self::$enabledCache[$branchId];
    }

    /** Switches lockers on / off for a branch by editing branches.hide_field (keeps the other hidden options). */
    public static function setEnabled(int $branchId, bool $on): void
    {
        $raw = DB::table('branches')->where('id', $branchId)->value('hide_field');
        $hidden = array_values(array_filter(array_map('strval', (array) (json_decode((string) $raw, true) ?: [])), fn ($k) => $k !== self::TOGGLE_KEY));
        if (! $on) {
            $hidden[] = self::TOGGLE_KEY;
        }
        DB::table('branches')->where('id', $branchId)->update(['hide_field' => $hidden ? json_encode($hidden) : null]);
        self::forget($branchId);
        if (class_exists(\App\Support\FeatureToggles::class)) {
            \App\Support\FeatureToggles::flush();
        }
    }

    /** Shown label of a locker number: "A-07", "007", or the plain number without a series. */
    public static function label($number, $branchId = null, ?array $series = null): string
    {
        if ($number === null || $number === '') {
            return '';
        }
        $series = $series ?? self::series($branchId);
        if (! $series || ! is_numeric($number)) {
            return (string) $number;
        }

        return $series['prefix'] . str_pad((string) (int) $number, $series['pad'], '0', STR_PAD_LEFT);
    }

    /** Range label of the series: "001 – 050" (or null without a series). */
    public static function rangeLabel($branchId = null): ?string
    {
        $s = self::series($branchId);

        return $s ? self::label($s['from'], null, $s) . ' – ' . self::label($s['to'], null, $s) : null;
    }

    /**
     * Learners holding a locker in the branch, keyed by locker number.
     *
     * @return Collection<int, object> id, name, mobile, seat_no, locker_no, frozen_status, no_expiry
     */
    public static function holders($branchId = null, ?int $exceptLearnerId = null): Collection
    {
        $branchId = (int) ($branchId ?: getCurrentBranch());

        return DB::table('learners')
            ->where('branch_id', $branchId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->whereNotNull('locker_no')
            ->where('locker_no', '>', 0)
            ->when($exceptLearnerId, fn ($q) => $q->where('id', '!=', $exceptLearnerId))
            ->orderBy('id')
            ->get(['id', 'name', 'mobile', 'seat_no', 'locker_no', 'frozen_status', 'no_expiry'])
            ->keyBy(fn ($r) => (int) $r->locker_no);
    }

    /**
     * Dropdown options: the free lockers of the series, plus $keep (the learner's own locker on renew /
     * edit) even when it is outside the series. [number => label], in series order.
     */
    public static function options($branchId = null, ?int $learnerId = null, $keep = null): array
    {
        $series = self::series($branchId);
        if (! $series) {
            return [];
        }
        $taken = self::holders($branchId, $learnerId);
        $out = [];
        for ($n = $series['from']; $n <= $series['to']; $n++) {
            if (! $taken->has($n)) {
                $out[$n] = self::label($n, null, $series);
            }
        }
        if ($keep !== null && $keep !== '' && (int) $keep > 0 && ! isset($out[(int) $keep]) && ! $taken->has((int) $keep)) {
            $out[(int) $keep] = self::label($keep, null, $series);
            ksort($out);
        }

        return $out;
    }

    /**
     * Checks a locker number before it is saved. Without a series only "held by another active learner"
     * is checked (the old rule). With a series the number must also be in it, except the learner's own
     * current locker (old numbers outside a new series are kept, never taken away).
     *
     * @return string|null error message, or null when it is fine
     */
    public static function validate($number, $branchId = null, ?int $learnerId = null): ?string
    {
        if ($number === null || $number === '') {
            return null;
        }
        if (! ctype_digit(trim((string) $number)) || (int) $number < 1) {
            return __('Choose a valid locker number.');
        }
        $number = (int) $number;
        $series = self::series($branchId);
        if ($series && ($number < $series['from'] || $number > $series['to'])) {
            $own = $learnerId ? (int) DB::table('learners')->where('id', $learnerId)->value('locker_no') : 0;
            if ($own !== $number) {
                return __('Locker :locker is not in this branch\'s lockers (:range).', [
                    'locker' => self::label($number, null, $series), 'range' => self::rangeLabel($branchId),
                ]);
            }
        }
        if (self::holders($branchId, $learnerId)->has($number)) {
            return __('Locker :locker is already given to another active learner in this branch.', ['locker' => self::label($number, $branchId)]);
        }

        return null;
    }

    /**
     * Reads a series from the settings form. "001" sets 3 digits; "A-" is the prefix. Empty from and to
     * remove the series (back to free text).
     *
     * @return array{0: array|null, 1: string|null} [columns to save, error]
     */
    public static function seriesFromInput($prefix, $from, $to, $branchId): array
    {
        $prefix = trim((string) $prefix);
        $from = trim((string) $from);
        $to = trim((string) $to);
        if ($from === '' && $to === '') {
            return [['locker_prefix' => $prefix !== '' ? $prefix : null, 'locker_from' => null, 'locker_to' => null, 'locker_pad' => 0], null];
        }
        if (! ctype_digit($from) || ! ctype_digit($to)) {
            return [null, __('Enter the first and the last locker number, numbers only.')];
        }
        if (mb_strlen($prefix) > 20 || preg_match('/[<>"\'`]/', $prefix)) {
            return [null, __('Keep the prefix short: letters, numbers, - or /.')];
        }
        $a = (int) $from;
        $b = (int) $to;
        if ($a < 1) {
            return [null, __('Locker numbers start from 1.')];
        }
        if ($b < $a) {
            return [null, __('The last locker number must be the same as or after the first.')];
        }
        if ($b - $a + 1 > self::MAX_LOCKERS) {
            return [null, __('A branch can have up to :max lockers.', ['max' => self::MAX_LOCKERS])];
        }
        // "001" → 3 digits; "1" → no padding. The wider of the two inputs wins (001 – 100 → 3).
        $pad = max(str_starts_with($from, '0') ? strlen($from) : 0, str_starts_with($to, '0') ? strlen($to) : 0, 0);
        if ($pad > 0) {
            $pad = max($pad, strlen((string) $b));
        }
        // lockers already given must stay inside the new series
        $outside = self::holders($branchId)->keys()->filter(fn ($n) => $n < $a || $n > $b)->values();
        if ($outside->isNotEmpty()) {
            $series = ['prefix' => $prefix, 'pad' => $pad];
            $labels = $outside->take(5)->map(fn ($n) => $prefix . str_pad((string) $n, $pad, '0', STR_PAD_LEFT))->implode(', ');

            return [null, trans_choice(
                'Locker :lockers is given to an active learner and is outside this series. Free it first or widen the series.|Lockers :lockers are given to active learners and are outside this series. Free them first or widen the series.',
                $outside->count(), ['lockers' => $labels . ($outside->count() > 5 ? '…' : '')]
            )];
        }

        return [['locker_prefix' => $prefix !== '' ? $prefix : null, 'locker_from' => $a, 'locker_to' => $b, 'locker_pad' => min($pad, 9)], null];
    }

    /**
     * The locker map: every locker of the series with its holder, plan state and the bill.
     *
     * @return array{series: array|null, lockers: array<int, array>, extra: array<int, array>, counts: array}
     */
    public static function map($branchId = null): array
    {
        $branchId = (int) ($branchId ?: getCurrentBranch());
        $series = self::series($branchId);
        $holders = self::holders($branchId);
        $details = self::bookingDetails($holders, $branchId);

        $lockers = [];
        $counts = ['total' => 0, 'booked' => 0, 'free' => 0, 'due' => 0, 'expiring' => 0];
        if ($series) {
            for ($n = $series['from']; $n <= $series['to']; $n++) {
                $lockers[$n] = self::cell($n, $holders->get($n), $details, $series);
            }
        }
        // lockers given outside the series (old free-text numbers) are still shown
        $extra = [];
        foreach ($holders as $n => $h) {
            if (! isset($lockers[$n])) {
                $extra[$n] = self::cell($n, $h, $details, $series);
            }
        }
        ksort($extra);
        foreach (array_merge(array_values($lockers), array_values($extra)) as $c) {
            $counts['total'] += isset($lockers[$c['no']]) ? 1 : 0;
            $counts[$c['state'] === 'free' ? 'free' : 'booked']++;
            if ($c['state'] === 'due') {
                $counts['due']++;
            }
            if (in_array($c['state'], ['expiring', 'extension'], true)) {
                $counts['expiring']++;
            }
        }

        return ['series' => $series, 'lockers' => $lockers, 'extra' => $extra, 'counts' => $counts];
    }

    /** Current plan + bill of each holder, keyed by learner id. */
    private static function bookingDetails(Collection $holders, int $branchId): array
    {
        if ($holders->isEmpty()) {
            return [];
        }
        $ids = $holders->pluck('id')->all();
        // the learner's latest running (or latest) booking
        $rows = DB::table('learner_detail as d')
            ->leftJoin('plans as p', 'p.id', '=', 'd.plan_id')
            ->leftJoin('plan_types as t', 't.id', '=', 'd.plan_type_id')
            ->whereIn('d.learner_id', $ids)
            ->whereNull('d.deleted_at')
            ->orderByDesc('d.status')->orderByDesc('d.plan_end_date')->orderByDesc('d.id')
            ->get(['d.id', 'd.learner_id', 'd.plan_start_date', 'd.plan_end_date', 'd.status', 'd.plan_price_id', 'p.name as plan_name', 't.name as shift_name'])
            ->unique('learner_id')->keyBy('learner_id');
        $tx = DB::table('learner_transactions')
            ->whereIn('learner_detail_id', $rows->pluck('id')->all())
            ->orderByDesc('id')
            ->get(['learner_detail_id', 'total_amount', 'paid_amount', 'pending_amount', 'locker_amount', 'discount_amount', 'paid_date', 'due_date', 'is_paid', 'transaction_id'])
            ->unique('learner_detail_id')->keyBy('learner_detail_id');
        $modes = DB::table('learners')->whereIn('id', $ids)->pluck('payment_mode', 'id');

        $out = [];
        foreach ($rows as $lid => $d) {
            $t = $tx->get($d->id);
            $out[$lid] = ['detail' => $d, 'tx' => $t, 'mode' => (int) ($modes[$lid] ?? 0)];
        }

        return $out;
    }

    private static function cell(int $n, $holder, array $details, ?array $series): array
    {
        $cell = ['no' => $n, 'label' => self::label($n, null, $series), 'state' => 'free', 'learner' => null];
        if (! $holder) {
            return $cell;
        }
        $info = $details[$holder->id] ?? null;
        $d = $info['detail'] ?? null;
        $t = $info['tx'] ?? null;
        $pending = (float) ($t->pending_amount ?? 0);
        $status = $d && $d->plan_end_date ? getPlanStatusDetails($d->plan_end_date) : ['status' => 'Active', 'class' => ''];
        $state = 'booked';
        if ((int) $holder->frozen_status === 1) {
            $state = 'frozen';
        } elseif ($pending > 0) {
            $state = 'due';
        } elseif ((int) $holder->no_expiry !== 1 && in_array($status['status'] ?? '', ['In Extension', 'Extension ends today'], true)) {
            $state = 'extension';
        } elseif ((int) $holder->no_expiry !== 1 && ($status['class'] ?? '') === 'aboutToExpire') {
            $state = 'expiring';
        }
        $mode = (int) ($info['mode'] ?? 0);
        $cell['state'] = $state;
        $cell['learner'] = [
            'id' => (int) $holder->id,
            'name' => (string) $holder->name,
            'seat' => $holder->seat_no,
            'plan' => $d->plan_name ?? null,
            'shift' => $d->shift_name ?? null,
            'start' => $d && $d->plan_start_date ? Carbon::parse($d->plan_start_date)->format('j M Y') : null,
            'end' => (int) $holder->no_expiry === 1 ? __('No expiry') : ($d && $d->plan_end_date ? Carbon::parse($d->plan_end_date)->format('j M Y') : null),
            'status' => __($status['status'] ?? 'Active'),
            'plan_fee' => $d ? (float) $d->plan_price_id : null,
            'locker_amount' => (float) ($t->locker_amount ?? 0),
            'discount' => (float) ($t->discount_amount ?? 0),
            'total' => $t ? (float) $t->total_amount : null,
            'paid' => $t ? (float) $t->paid_amount : null,
            'pending' => $pending,
            'paid_date' => $t && $t->paid_date ? Carbon::parse($t->paid_date)->format('j M Y') : null,
            'due_date' => $t && $t->due_date ? Carbon::parse($t->due_date)->format('j M Y') : null,
            'mode' => $mode === 1 ? __('Online') : ($mode === 2 ? __('Offline') : ($mode === 3 ? __('Pay later') : null)),
            'txn' => $t->transaction_id ?? null,
            'learner_detail_id' => $d->id ?? null,
        ];

        return $cell;
    }
}
