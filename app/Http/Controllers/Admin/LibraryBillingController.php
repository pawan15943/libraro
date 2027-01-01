<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Library;
use App\Models\LibraryTransaction;
use App\Models\Subscription;
use App\Services\Admin\LibrarySetupService;
use App\Services\LibraryPaymentService;
use App\Services\ReferralRewardService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin panel (superadmin): record an offline plan payment for a library, and correct a payment's details.
 *
 * The offline flow follows the same rules as an online payment (LibraryPaymentService::finalize):
 *   - no running paid plan  → the new plan starts today and is active at once
 *   - a running paid plan   → only a renewal is possible; it starts the day after the last paid plan ends
 *                             (status 0 = upcoming; the library panel switches it on when its start date comes)
 *   - library gets is_paid + a library number, a pending referral is completed, an expired library whose
 *     set-up is complete is re-activated.
 */
class LibraryBillingController extends Controller
{
    /** months => subscriptions fee column (same 5 options the library itself can buy) */
    public const DURATIONS = [
        1 => 'monthly_fees',
        3 => 'three_monthly_fees',
        6 => 'six_monthly_fees',
        12 => 'yearly_fees',
        24 => 'two_yearly_fees',
    ];

    public function __construct(private LibraryPaymentService $payments, private LibrarySetupService $setup)
    {
    }

    /** GET library/payment/{id} */
    public function show($id)
    {
        $library = Library::findOrFail($id);
        $state = $this->state($library->id);
        [$gst, $discount] = $this->taxes();

        // name kept distinct from $plans: a global view composer overwrites that variable in every view
        $subscriptionPlans = Subscription::orderBy('id')->get()->map(function ($s) use ($gst, $discount) {
            $options = [];
            foreach (self::DURATIONS as $months => $col) {
                $fee = (float) ($s->{$col} ?? 0);
                $options[$months] = $fee > 0 ? ['fee' => $fee, 'total' => $this->total($fee, $gst, $discount)] : null;
            }
            $s->setAttribute('options', $options);

            return $s;
        });

        $endDates = [];
        foreach (array_keys(self::DURATIONS) as $months) {
            $endDates[$months] = $this->payments->calculateLibraryEndDate($state['start']->copy(), $months)->toDateString();
        }

        $transactions = LibraryTransaction::withoutGlobalScopes()->where('library_id', $library->id)->orderByDesc('id')->get();
        $planNames = Subscription::withTrashed()->pluck('name', 'id');

        return view('administrator.libraries.payment', compact(
            'library', 'state', 'gst', 'discount', 'subscriptionPlans', 'endDates', 'transactions', 'planNames'
        ));
    }

    /** POST admin/library/payment/store */
    public function store(Request $request)
    {
        $data = $request->validate([
            'library_id' => 'required|integer|exists:libraries,id',
            'subscription_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('subscriptions', 'id')->whereNull('deleted_at')],
            'months' => 'required|in:' . implode(',', array_keys(self::DURATIONS)),
            'payment_mode' => 'nullable|in:1,2', // 1 online, 2 offline (default)
            'transaction_id' => 'nullable|string|max:191',
            'transaction_date' => 'required|date|before_or_equal:today',
            'expected_start' => 'required|date',
        ], [
            'subscription_id.required' => 'Choose a plan.',
            'months.required' => 'Choose a duration.',
            'transaction_date.before_or_equal' => 'The payment date cannot be in the future.',
        ]);

        $months = (int) $data['months'];
        $subscription = Subscription::findOrFail($data['subscription_id']);
        $fee = (float) ($subscription->{self::DURATIONS[$months]} ?? 0);
        if ($fee <= 0) {
            return back()->withInput()->with('error', "{$subscription->name} has no price for {$months} month(s).");
        }
        [$gst, $discount] = $this->taxes();

        $result = DB::transaction(function () use ($data, $months, $subscription, $fee, $gst, $discount) {
            // lock the library row: a double click / second tab cannot add the same payment twice
            $library = Library::where('id', $data['library_id'])->lockForUpdate()->firstOrFail();
            $state = $this->state($library->id);

            if ($state['start']->toDateString() !== Carbon::parse($data['expected_start'])->toDateString()) {
                return ['error' => 'This library\'s payments changed while the form was open (maybe it was just paid). Check the status above and submit again.'];
            }

            $start = $state['start'];
            $status = $state['kind'] === 'renew_advance' ? 0 : 1;

            $mode = (int) ($data['payment_mode'] ?? 2);

            $tx = LibraryTransaction::create([
                'library_id' => $library->id,
                'subscription' => $subscription->id,
                'month' => $months,
                'amount' => $fee,
                'paid_amount' => $this->total($fee, $gst, $discount),
                'gst' => $gst,
                'discount' => $discount,
                'start_date' => $start->toDateString(),
                'end_date' => $this->payments->calculateLibraryEndDate($start->copy(), $months)->toDateString(),
                'transaction_id' => trim((string) ($data['transaction_id'] ?? '')) ?: ($mode === 1 ? 'ONLINE-' : 'OFFLINE-') . strtoupper(substr(uniqid(), -8)),
                'transaction_date' => Carbon::parse($data['transaction_date'])->toDateString(),
                'payment_mode' => $mode,
                'is_paid' => 1,
                'status' => $status,
            ]);

            // same as LibraryPaymentService::markLibraryPaidAndAssignNo (private there)
            $library->is_paid = 1;
            if (empty($library->library_no)) {
                $library->library_no = generateLibraryCode();
            }

            if ($status === 1) {
                $library->library_type = $subscription->id;
                if ((int) $library->status === 0 && $this->setup->isReady($library)) {
                    $library->status = 1;
                }
                LibraryTransaction::withoutGlobalScopes()
                    ->where('library_id', $library->id)->where('id', '!=', $tx->id)->where('status', 1)
                    ->update(['status' => 0]);
            }
            $library->save();

            return ['tx' => $tx, 'status' => $status];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        app(ReferralRewardService::class)->completePendingReferralForLibrary((int) $data['library_id']);

        $tx = $result['tx'];
        $msg = $result['status'] === 1
            ? 'Payment recorded. The plan is active till ' . Carbon::parse($tx->end_date)->format('d M Y') . '.'
            : 'Renewal recorded. It starts on ' . Carbon::parse($tx->start_date)->format('d M Y') . ' when the current plan ends.';

        // set-up still open: on to the library page, where its next step (add branch...) is shown
        if (! $this->setup->isReady(Library::findOrFail($data['library_id']))) {
            return redirect()->route('library.show', $data['library_id'])->with('success', $msg . ' Next: finish the set-up below.');
        }

        return redirect()->route('library.payment', $data['library_id'])->with('success', $msg);
    }

    /** PUT library/{id}/manage/payments/{tx}: details only — plan and dates never change here. */
    public function update(Request $request, $id, $tx)
    {
        $transaction = LibraryTransaction::withoutGlobalScopes()->where('library_id', $id)->findOrFail($tx);

        $v = validator($request->all(), [
            'amount' => 'required|numeric|min:0|max:999999.99',
            'paid_amount' => 'required|numeric|min:0|max:999999.99',
            'transaction_id' => 'nullable|string|max:191',
            'transaction_date' => 'required|date|before_or_equal:today',
            'payment_mode' => 'required|in:1,2',
        ], [
            'transaction_date.before_or_equal' => 'The payment date cannot be in the future.',
        ]);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput($request->all() + ['_ax_form' => 'payment', '_ax_tx' => $transaction->id]);
        }

        $data = $v->validated();
        if (trim((string) ($data['transaction_id'] ?? '')) === '') {
            unset($data['transaction_id']); // an empty box keeps the existing reference
        }
        $transaction->fill($data)->save();

        return back()->with('success', 'Payment #' . $transaction->id . ' updated.');
    }

    /* ------------------------------------------------------------------ */

    /**
     * Where a new payment for this library would start, and what kind it is.
     * kind: new (never paid) | renew (paid before, nothing running) | renew_advance (a paid plan is still running)
     */
    public function state(int $libraryId): array
    {
        $today = Carbon::today();
        $paid = LibraryTransaction::withoutGlobalScopes()
            ->where('library_id', $libraryId)->where('is_paid', 1)->whereNotNull('end_date')
            ->orderByDesc('end_date')->orderByDesc('id')->get();
        $last = $paid->first();

        if ($last && Carbon::parse($last->end_date)->startOfDay()->gte($today)) {
            $current = $paid->first(fn ($t) => Carbon::parse($t->start_date)->lte($today) && Carbon::parse($t->end_date)->gte($today));
            $queued = $paid->filter(fn ($t) => Carbon::parse($t->start_date)->gt($today))->sortBy('start_date')->values();

            return [
                'kind' => 'renew_advance',
                'start' => Carbon::parse($last->end_date)->addDay()->startOfDay(),
                'current' => $current,
                'queued' => $queued,
                'last' => $last,
            ];
        }

        return [
            'kind' => $last ? 'renew' : 'new',
            'start' => $today->copy(),
            'current' => null,
            'queued' => collect(),
            'last' => $last,
        ];
    }

    private function taxes(): array
    {
        $row = DB::table('gst_discount')->first();

        return [(float) ($row->gst ?? 0), (float) ($row->discount ?? 0)];
    }

    /** discount first, then GST — same order as LibraryPaymentService */
    private function total(float $fee, float $gst, float $discount): float
    {
        return round(($fee - $fee * ($discount / 100)) * (1 + $gst / 100), 2);
    }
}
