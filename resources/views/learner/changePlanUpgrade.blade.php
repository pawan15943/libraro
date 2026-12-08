@extends('layouts.library')
@section('content')

@php
$planEndDate = $customer->plan_end_date;
$today = \Carbon\Carbon::today();

if ($planEndDate) {
    $endDate = \Carbon\Carbon::parse($planEndDate);
    $diffInDays = $today->diffInDays($endDate, false); // negative if in past
    $extendDays = function_exists('getExtendDays') ? getExtendDays() : 0;
    $inextendDate = $endDate->copy()->addDays($extendDays);
    $diffExtendDay = $today->diffInDays($inextendDate, false);

    if ($diffInDays < 0 && $diffExtendDay < 0) {
        $statusText = __('Expired :count days ago', ['count' => abs($diffInDays)]);
        $statusClass = 'status-expired';
        $statusIcon = 'fa-solid fa-circle-xmark';
    } elseif ($diffInDays < 0 && $diffExtendDay > 0) {
        $statusText = __('Extension: :count days left', ['count' => abs($diffExtendDay)]);
        $statusClass = 'status-warning';
        $statusIcon = 'fa-solid fa-clock-rotate-left';
    } elseif ($diffInDays < 0 && $diffExtendDay == 0) {
        $statusText = __('Extension ends today');
        $statusClass = 'status-warning';
        $statusIcon = 'fa-solid fa-triangle-exclamation';
    } elseif ($diffInDays == 0) {
        $statusText = __('Expires today');
        $statusClass = 'status-warning';
        $statusIcon = 'fa-solid fa-triangle-exclamation';
    } elseif ($diffInDays == 1) {
        $statusText = __('Expires in 1 day');
        $statusClass = 'status-warning';
        $statusIcon = 'fa-solid fa-clock';
    } elseif ($diffInDays <= 5) {
        $statusText = __('Expires in :count days', ['count' => $diffInDays]);
        $statusClass = 'status-warning';
        $statusIcon = 'fa-solid fa-clock';
    } else {
        $statusText = __('Active (Expires in :count days)', ['count' => $diffInDays]);
        $statusClass = 'status-active';
        $statusIcon = 'fa-solid fa-circle-check';
    }
} else {
    $statusText = __('Active');
    $statusClass = 'status-active';
    $statusIcon = 'fa-solid fa-circle-check';
}

$planDetails = getPlanStatusDetails($customer->plan_end_date);
$class = $planDetails['class'];

if ($customer->locker_no) {
    $locker_read = '';
} else {
    $locker_read = 'readonly';
}

$paymentType = 'CHANGE PLAN';
$route = route('learners.update.changePlan', $customer->id);
$ids = 'changePlan';
$start_date = \Carbon\Carbon::parse($customer->plan_start_date)->format('Y-m-d');

// diffrence_amount is submitted signed (negative = refund, positive = pay) to match
// LearnerOperationService's CHANGE PLAN branch, but is shown to the user as a plain
// positive magnitude - the sign is tracked separately via data-sign.
$oldDiff = old('diffrence_amount');
$diffSign = ($oldDiff !== null && $oldDiff !== '' && (float) $oldDiff < 0) ? -1 : 1;
$diffAbs = ($oldDiff !== null && $oldDiff !== '') ? (int) round(abs((float) $oldDiff)) : '';
$diffLabel = $diffSign < 0 ? __('Amount to Refund') : __('Amount to pay');

$oldPending = old('pending_amount');
$pendingSign = ($oldPending !== null && $oldPending !== '' && (float) $oldPending < 0) ? -1 : 1;
$pendingAbs = ($oldPending !== null && $oldPending !== '') ? (int) round(abs((float) $oldPending)) : '';
$pendingLabel = $pendingSign < 0 ? __('Pending Refund Amount') : __('Pending Amount');
$whenLabel = $pendingSign < 0 ? __('When do you want to refund this amount') : __('When do you want to pay this amount');
@endphp

{{-- Scoped CSS for Learner Change Plan Module --}}
@php $opIcon = 'repeat'; $opKicker = __('Change plan'); $opTitle = __('Change :name’s current plan'); @endphp
<link rel="stylesheet" href="{{ asset('public/css/lb-swap.css') }}?v={{ @filemtime(public_path('css/lb-swap.css')) }}" />
<link rel="stylesheet" href="{{ asset('public/css/lb-opform.css') }}?v={{ @filemtime(public_path('css/lb-opform.css')) }}" />
<link rel="stylesheet" href="{{ asset('public/css/lb-opplan.css') }}?v={{ @filemtime(public_path('css/lb-opplan.css')) }}" />
<link rel="stylesheet" href="{{ asset('public/css/lb-opui.css') }}?v={{ @filemtime(public_path('css/lb-opui.css')) }}" />
<div id="imageViewModal" class="image-modal" style="display:none;">
    <div class="image-modal-content">
        <span class="close-modal">&times;</span>
        <img src="" id="modalImage">
    </div>
</div>

<div class="lsw lop" id="operationContent" data-op="change"
     data-cur-plan="{{ $customer->plan_name ?? optional($customer->plan ?? null)->name }}"
     data-cur-shift="{{ $customer->plan_type_name ?? optional($customer->plantype ?? null)->name }}"
     data-cur-start="{{ $customer->plan_start_date }}" data-cur-end="{{ $customer->plan_end_date }}"
     data-new-start="{{ $start_date }}"
     @php $cpCurShift = \App\Models\PlanType::withoutGlobalScopes()->find($customer->plan_type_id); @endphp
     data-cur-shift-time="{{ $cpCurShift ? __($cpCurShift->timeLabel()) : '' }}"
     {{-- each plan's end date from this start, the same way the change is saved (getEndDate) --}}
     data-new-ends='@json(collect($plans)->mapWithKeys(fn ($p) => [$p->id => getEndDate($p->id, $start_date, $customer->branch_id ?? null)->format('Y-m-d')]))'
     @php
         // the booking's shifts one by one for the current plan card's bill: extra shifts at their own price, the main shift the rest
         $cShSlots = \App\Models\LearnerDetailSlot::where('learner_detail_id', $customer->learner_detail_id)->orderBy('id')->get();
         $cShMain = \App\Models\PlanType::withoutGlobalScopes()->find($customer->plan_type_id);
         $cShRows = $cShSlots->map(function ($sl) { $t = \App\Models\PlanType::withoutGlobalScopes()->find($sl->plan_type_id); return ['name' => (string) optional($t)->name, 'time' => $t ? __($t->timeLabel()) : '', 'price' => round((float) $sl->price, 2)]; })->values();
         $cShRows->prepend(['name' => (string) optional($cShMain)->name, 'time' => $cShMain ? __($cShMain->timeLabel()) : '', 'price' => round((float) $customer->plan_price_id - (float) $cShSlots->sum('price'), 2)]);
     @endphp
     data-cur-shifts='@json($cShSlots->isNotEmpty() ? $cShRows->values() : [])'
     data-cur-plan-id="{{ $customer->plan_id }}" data-cur-shift-id="{{ $customer->plan_type_id }}"
     data-cur-total="{{ (int) round((float) optional(currentTransaction($customer->learner_detail_id))->total_amount) }}"
     data-cur-paid="{{ (int) round((float) optional(currentTransaction($customer->learner_detail_id))->paid_amount) }}"
     data-cur-price="{{ (int) round((float) $customer->plan_price_id) }}"
     data-cur-locker="{{ (int) round((float) $locker_amt) }}"
     data-cur-discount="{{ (int) round((float) (optional(currentTransaction($customer->learner_detail_id))->discount_amount ?? 0)) }}">
    <div class="lop-grid">
        <div class="lsw-sheet lop-main">
            @include('learner.partials.op-head')
            @php
                // Change Plan window of the branch (Branches → "Change Plan"), counted from the plan start
                $cpDays = $changePlanDays ?? changePlanDays($customer->branch_id ?? null);
                $cpOpen = $changePlanOpen ?? planStartWindowOpen($customer->plan_start_date, $cpDays);
                $cpLast = planStartWindowLastDay($customer->plan_start_date, $cpDays);
            @endphp
            {{-- the rule in plain words, with this booking's last day --}}
            <div class="lop-rule lop-rule-top {{ $cpOpen ? '' : 'is-off' }}" role="note">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>
                    @if($cpDays > 0)
                        {{ trans_choice('Plan can be changed within :count day of booking start.|Plan can be changed within :count days of booking start.', $cpDays, ['count' => $cpDays]) }}
                        @if($cpLast)<b>{{ $cpOpen ? __('Last day: :date', ['date' => $cpLast->format('j M Y')]) : __('Closed on :date', ['date' => $cpLast->copy()->addDay()->format('j M Y')]) }}</b>@endif
                    @else
                        {{ __('Change Plan is turned off for this branch.') }}
                    @endif
                </span>
            </div>
            <div class="lsw-body lop-form-body">
        <form id="changePlan" action="{{ $route }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('POST')

            <input type="hidden" name="learner_detail" value="{{ $customer->learner_detail_id }}">
            <input type="hidden" name="learner_id" value="{{ $customer->id }}">
            @include('learner.partials.extra-shifts-carry', ['learnerId' => $customer->id])
            <input type="hidden" name="user_id" value="{{ $customer->id }}" id="user_id">
            <input type="hidden" name="library_id" value="{{ $customer->library_id }}">
            <input type="hidden" name="payment_type" value="CHANGE PLAN" id="payment_type_operation">
            <input type="hidden" id="start_date10" value="{{ $start_date }}">

            <input type="hidden" name="name" value="{{ $customer->name }}">
            <input type="hidden" name="dob" value="{{ $customer->dob }}">
            <input type="hidden" name="mobile" value="{{ $customer->mobile }}">
            <input type="hidden" name="email" value="{{ $customer->email }}">

            <div class="change-plan-cards-column">

                {{-- 2. CARD: CHANGE PLAN SELECTION --}}
                <div class="plan-card">
                    <div class="plan-card-header header-green">
                        <div class="plan-header-left">
                            <div class="plan-header-icon">
                                <i class="fa-solid fa-arrows-rotate"></i>
                            </div>
                            <div>
                                <h4 class="plan-header-title">{{ __('Plan & shift') }}</h4>
                            </div>
                        </div>
                    </div>
                        <div class="plan-card-body">
                            <div class="row g-2">
                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="plan_id10">{{ __('Plan') }} <span class="required-star">*</span></label>
                                    <select id="plan_id10" class="form-select @error('plan_id') is-invalid @enderror" name="plan_id">
                                        <option value="">{{ __('Select Plan') }}</option>
                                        @foreach($plans as $key => $value)
                                        <option value="{{ $value->id }}" {{ old('plan_id', $customer->plan_id) == $value->id ? 'selected' : '' }}>{{ $value->name }}</option>
                                        @endforeach
                                        @include('learner.partials.custom-plan-options', ['currentPlanId' => $customer->plan_id])
                                    </select>
                                    @error('plan_id')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="plan_type_id10">{{ __('Shift') }} <span class="required-star">*</span></label>
                                    <select id="plan_type_id10" class="form-select @error('plan_type_id') is-invalid @enderror" name="plan_type_id">
                                        @include('learner.partials.plan-shift-options', ['available' => $filteredPlanTypes, 'selected' => $customer->plan_type_id, 'seatNo' => $customer->seat_no])
                                    </select>
                                    @error('plan_type_id')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="plan_price10">{{ __('Price') }} <span class="required-star">*</span></label>
                                    <input id="plan_price10" class="form-control price-highlight-input @error('plan_price_id') is-invalid @enderror" value="{{ old('plan_price_id') !== null ? (int) round((float) old('plan_price_id')) : ((float)$customer->plan_price_id ? (int) round((float)$customer->plan_price_id) : '') }}" name="plan_price_id" readonly>
                                    @error('plan_price_id')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                                <div class="col-12">
                                    @include('learner.partials.custom-plan-dates', ['select' => '#plan_id10', 'start' => '#start_date10', 'price' => '#plan_price10', 'endValue' => $customer->plan_end_date, 'startValue' => $start_date])
                                </div>
                                <div class="col-12">
                                    @include('learner.partials.op-shift-extras', ['learnerId' => $customer->id, 'seatNo' => $customer->seat_no, 'available' => $filteredPlanTypes])
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. CARD: PLAN ADD-ON'S (COLLAPSED) --}}
                    <div class="plan-card">
                        <div class="plan-card-header header-amber collapsible-header" data-bs-toggle="collapse" data-bs-target="#planAddonsCollapse" aria-expanded="false" aria-controls="planAddonsCollapse">
                            <div class="plan-header-left">
                                <div class="plan-header-icon">
                                    <i class="fa-solid fa-cube"></i>
                                </div>
                                <div>
                                    <h4 class="plan-header-title">{{ __('Locker & discount') }}</h4>
                                </div>
                            </div>
                            <div class="plan-header-toggle">
                                <i class="fa-solid fa-chevron-down toggle-icon"></i>
                            </div>
                        </div>
                        <div class="collapse @if($errors->has('locker_amount') || $errors->has('locker_no') || $errors->has('discount_amount')) show @endif" id="planAddonsCollapse">
                            <div class="plan-card-body">
                                <div class="row g-2">
                                    @if(lockerEnabled())
                                    <div class="col-md-4 form-group {{ !is_locker() ? 'd-none' : '' }}">
                                        <label class="form-label" for="toggleFieldCheckbox10">{{ __('Locker?') }}</label>
                                        <select name="locker" id="toggleFieldCheckbox10" class="form-select">
                                            <option value="no" {{ old('locker', $hasLocker) === 'no' ? 'selected' : '' }}>{{ __('No') }}</option>
                                            <option value="yes" {{ old('locker', $hasLocker) === 'yes' ? 'selected' : '' }}>{{ __('Yes, I Need a Locker') }}</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4 form-group {{ !is_locker() ? 'd-none' : '' }}">
                                        <label class="form-label" for="locker_amount10">{{ __('Locker Amount') }} <span class="required-star">*</span></label>
                                        <input type="text" id="locker_amount10" class="form-control @error('locker_amount') is-invalid @enderror" name="locker_amount" placeholder="0" value="{{ old('locker_amount') !== null ? (int) round((float) old('locker_amount')) : ((float)$locker_amt ? (int) round((float)$locker_amt) : '0') }}" readonly>
                                        @error('locker_amount')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>

                                    <div class="col-md-4 form-group {{ !is_locker() ? 'd-none' : '' }}" id="extraFieldContainer2">
                                        <label class="form-label" for="locker_no10">{{ __('Locker No.') }}</label>
                                        <x-locker-input id="locker_no10" :value="$customer->locker_no" :learner-id="$customer->id" :readonly="$locker_read" />
                                        @error('locker_no')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                    @elseif($hasLocker === 'yes')
                                    {{-- lockers are off for the branch: the running bill keeps its locker (LearnerOperationRequest
                                         drops these keys and the service carries it over), so the page totals count it too --}}
                                    <div class="col-12 d-none" data-locker-carried="{{ (int) round((float) $locker_amt) }}">
                                        <input type="hidden" id="toggleFieldCheckbox10" value="yes">
                                        <input type="hidden" id="locker_amount10" value="{{ (int) round((float) $locker_amt) }}">
                                    </div>
                                    @endif

                                    @if(!in_array('6', toggleHideField()) || (in_array('6', toggleHideField()) && $discountAmount))
                                    {{-- type and amount sit together in one field, split by a divider (as on the booking form) --}}
                                    <div class="col-12 form-group lop-disc-col">
                                        <label class="form-label" for="discount_amount10">{{ __('Discount') }} ( <span id="typeVal10">INR / %</span> )</label>
                                        <div class="lbk-disc">
                                            <select id="discountType10" class="form-select" name="discountType" aria-label="{{ __('Discount Type') }}">
                                                <option value="">{{ __('Discount Type') }}</option>
                                                <option value="amount" {{ old('discountType', $selectedDiscountType) == 'amount' ? 'selected' : '' }}>{{ __('Amount') }}</option>
                                                <option value="percentage" {{ old('discountType', $selectedDiscountType) == 'percentage' ? 'selected' : '' }}>{{ __('Percentage') }}</option>
                                            </select>
                                            <span class="lbk-disc-sep" aria-hidden="true"></span>
                                            <input type="text" id="discount_amount10" class="form-control @error('discount_amount') is-invalid @enderror" placeholder="{{ __('Amt.') }}" name="discount_amount"
                                            value="{{ old('discount_amount') !== null ? (int) round((float) old('discount_amount')) : ((float)(currentTransaction($customer->learner_detail_id)->discount_amount ?? 0) ? (int) round((float)(currentTransaction($customer->learner_detail_id)->discount_amount ?? 0)) : '0') }}" readonly>
                                        </div>
                                        @error('discount_amount')
                                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                {{-- 4. CARD: PAYMENT & SETTLEMENT --}}
                <div class="plan-card">
                        <div class="plan-card-header header-navy">
                            <div class="plan-header-left">
                                <div class="plan-header-icon">
                                    <i class="fa-solid fa-calculator"></i>
                                </div>
                                <div>
                                    <h4 class="plan-header-title">{{ __('Payment') }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="plan-card-body">
                            {{-- LIVE PRICE CHANGE SUMMARY BANNER --}}
                            <div class="live-price-summary-banner" id="livePriceSummaryBanner">
                                <div class="summary-box">
                                    <span class="summary-sublabel">{{ __('Previous Paid') }}</span>
                                    <span class="summary-amount" id="summaryPrevPaid">₹{{ (int) round((float) currentTransaction($customer->learner_detail_id)->paid_amount) }}</span>
                                </div>
                                <div class="summary-arrow-circle">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </div>
                                <div class="summary-box">
                                    <span class="summary-sublabel">{{ __('New Total') }}</span>
                                    <span class="summary-amount new-total" id="summaryNewTotal">₹{{ (int) round((float) optional(currentTransaction($customer->learner_detail_id))->total_amount) }}</span>
                                </div>
                                <div class="summary-badge-box">
                                    <span class="summary-sublabel" id="summaryDiffLabel">{{ $diffLabel }}</span>
                                    <span class="summary-diff-pill {{ $diffSign < 0 ? 'pill-refund' : 'pill-pay' }}" id="summaryDiffBadge">₹{{ $diffAbs ? (int) round((float)$diffAbs) : 0 }}</span>
                                </div>
                            </div>

                            <div class="row g-2">
                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="previous_amount10">{{ __('Previous Paid Amount') }} <span class="required-star">*</span></label>
                                    <input type="text" class="form-control @error('previous_amount') is-invalid @enderror"
                                        name="previous_amount" id="previous_amount10"
                                        value="{{ (int) round((float) currentTransaction($customer->learner_detail_id)->paid_amount) }}" readonly>
                                    @error('previous_amount')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                </div>

                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="total_amount10">{{ __('Total Amount') }} <span class="required-star">*</span></label>
                                    <input type="text" id="total_amount10" class="form-control price-highlight-input @error('paid_amount') is-invalid @enderror" name="paid_amount" value="{{ old('paid_amount') !== null ? (int) round((float) old('paid_amount')) : (optional(currentTransaction($customer->learner_detail_id))->total_amount ? (int) round((float) optional(currentTransaction($customer->learner_detail_id))->total_amount) : 0) }}" readonly>
                                    @error('paid_amount')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                    <span id="chargeable_days10" class="text-info mt-1 d-block small"></span>
                                </div>
                                <input type="hidden" name="previous_pending" id="previous_pending10" value="{{ old('previous_pending', (int) round((float) totalPending($customer->id))) }}">
                            </div>
                        </div>
                    </div>

                    {{-- 5. CARD: ACTION --}}
                    <div class="plan-card">
                        <div class="plan-card-header header-blue">
                            <div class="plan-header-left">
                                <div class="plan-header-icon">
                                    <i class="fa-solid fa-bolt"></i>
                                </div>
                                <div>
                                    <h4 class="plan-header-title">{{ __('Settle the difference') }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="plan-card-body">
                        <div class="action-card-rows">
                            {{-- ROW 1: TIMING & DIFFERENCE AMOUNT / PAY LATER NOTICE TILE --}}
                            <div class="row g-2 action-timing-row align-items-end">
                                <div class="col-md-6 form-group timing-col" id="timingCol10">
                                    <label class="form-label" id="refund_pay_timing_label10" for="refund_pay_timing10">{{ $whenLabel }} <span class="required-star">*</span></label>
                                    <select id="refund_pay_timing10" name="refund_pay_timing" class="form-select @error('refund_pay_timing') is-invalid @enderror">
                                        <option value="now" {{ old('refund_pay_timing', 'now') == 'now' ? 'selected' : '' }}>{{ $pendingSign < 0 ? __('Refund now') : __('Pay now') }}</option>
                                        <option value="later" {{ old('refund_pay_timing') == 'later' ? 'selected' : '' }}>{{ $pendingSign < 0 ? __('Refund later') : __('Pay later') }}</option>
                                    </select>
                                    @error('refund_pay_timing')
                                    <span class="invalid-feedback d-block" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                </div>

                                {{-- When Timing is Now: Difference Amount to pay / refund input --}}
                                <div class="col-md-6 form-group diff-amount-col" id="diffAmountCol10" style="{{ (old('refund_pay_timing') == 'later') ? 'display: none;' : '' }}">
                                    <label class="form-label" for="diffrence_amount10" id="diffrence_amount_label10">{{ $diffLabel }} <span class="required-star">*</span></label>
                                    <input type="text" class="form-control diff-amount-input @error('diffrence_amount') is-invalid @enderror"
                                        name="diffrence_amount" id="diffrence_amount10" data-sign="{{ $diffSign }}" value="{{ $diffAbs }}" placeholder="0">
                                    @error('diffrence_amount')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                </div>

                                {{-- When Timing is Later: Symmetrical Pay Later Notice Tile (Prevents Grid Shift) --}}
                                <div class="col-md-6 form-group pay-later-info-col" id="payLaterInfoCol10" style="{{ (old('refund_pay_timing') == 'later') ? '' : 'display: none;' }}">
                                    <label class="form-label text-muted">{{ __('Settlement Notice') }}</label>
                                    <div class="pay-later-status-pill">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                        <div class="pay-later-status-text">
                                            <strong>{{ __('Pay later') }}</strong> — {{ __('the full amount is added to pending dues') }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- ROW 2: SETTLEMENT BREAKDOWN (PENDING, DUE DATE, PAYMENT MODE) --}}
                            <div class="row g-2 action-settlement-row">
                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="pending_amt10" id="pending_amt_label10">{{ $pendingLabel }} <span class="required-star">*</span></label>
                                    <input type="text" id="pending_amt10" class="form-control highlight-pending-input" name="pending_amount" placeholder="0" value="{{ $pendingAbs }}" readonly>
                                    <span id="pending_amt_error" class="text-danger small mt-1 d-block"></span>
                                </div>

                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="due_date10">{{ __('Choose Due Date') }} <span class="required-star" id="due_date_star" style="{{ (old('refund_pay_timing') == 'later' || old('payment_mode') == '3' || (float)$pendingAbs > 0) ? '' : 'display: none;' }}">*</span></label>
                                    <div class="date-picker-input-wrap position-relative">
                                        {{-- the browser's own date picker; the page scripts still lock it (readonly) when no due date is needed --}}
                                        <input type="date" id="due_date10" class="form-control lop-native-date @error('due_date') is-invalid @enderror" name="due_date" min="{{ now()->toDateString() }}" value="{{ old('due_date', $customer->due_date ? substr((string) $customer->due_date, 0, 10) : '') }}" readonly autocomplete="off">
                                    </div>
                                    <span class="invalid-feedback d-block" id="due_date_client_error" style="{{ $errors->has('due_date') ? '' : 'display: none !important;' }}">
                                        <strong>{{ $errors->first('due_date') }}</strong>
                                    </span>
                                </div>

                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="payment_mode10">{{ __('Payment Mode') }} <span class="required-star">*</span></label>
                                    <select name="payment_mode" id="payment_mode10" class="form-select @error('payment_mode') is-invalid @enderror">
                                        <option value="">{{ __('Select Payment Mode') }}</option>
                                        <option value="1" {{ $customer->payment_mode == 1 ? 'selected' : '' }}>{{ __('Online') }}</option>
                                        <option value="2" {{ $customer->payment_mode == 2 ? 'selected' : '' }}>{{ __('Offline') }}</option>
                                        <option value="3" {{ $customer->payment_mode == 3 ? 'selected' : '' }}>{{ __('Pay Later') }}</option>
                                    </select>
                                    @error('payment_mode')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>

                    {{-- 6. ACTION BUTTON BAR (CANCEL BUTTON REMOVED) --}}
                    <div class="form-action-bar">
                        @if($cpOpen)
                            <button type="submit" class="btn-submit-operation" id="changePlanSubmit">
                                <i class="fa-solid fa-arrows-rotate"></i> {{ __('Change Plan') }}
                            </button>
                        @else
                            <div class="text-danger fw-semibold">
                                <i class="fa-solid fa-triangle-exclamation"></i> {{ $cpDays > 0 ? trans_choice('Change Plan is only available within :count day of the plan start.|Change Plan is only available within :count days of the plan start.', $cpDays, ['count' => $cpDays]) : __('Change Plan is turned off for this branch.') }}
                            </div>
                        @endif
                    </div>

            </div>

        </form>

    
            </div>
        </div>
        <aside class="lop-aside" id="lopAside" aria-live="polite" aria-label="{{ __('Summary') }}"></aside>
    </div>
</div>
<script src="{{ asset('public/js/lb-opplan.js') }}?v={{ @filemtime(public_path('js/lb-opplan.js')) }}" defer></script>
{{-- the library's running global offer fills the discount fields (docs/GLOBAL_DISCOUNT.md) --}}
@include('partials.global-offer', ['forms' => [['price' => '#plan_price10', 'type' => '#discountType10', 'value' => '#discount_amount10', 'typeName' => 'discountType', 'valueName' => 'discount_amount', 'locker' => '#locker_amount10', 'lockerToggle' => '#toggleFieldCheckbox10']]])

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // native date picker: open it on a click anywhere in the field, clear the error once a date is set
        var dueEl = document.getElementById('due_date10');
        if (dueEl) {
            dueEl.addEventListener('click', function () { if (!dueEl.readOnly && typeof dueEl.showPicker === 'function') { try { dueEl.showPicker(); } catch (e) {} } });
            dueEl.addEventListener('change', function () {
                if (dueEl.value) {
                    $('#due_date10').removeClass('is-invalid');
                    $('#due_date_client_error').hide().find('strong').text('');
                }
            });
        }

        handleFormChanges('changePlan', {{ $customer->id }});

        function cleanAmountVal(val) {
            if (val === null || val === undefined || val === '') return '';
            const num = parseFloat(val);
            if (isNaN(num)) return val;
            return Math.round(num).toString();
        }

        function cleanAllInputs() {
            const fields = [
                '#total_amount10',
                '#diffrence_amount10',
                '#pending_amt10',
                '#plan_price10',
                '#previous_amount10',
                '#locker_amount10',
                '#discount_amount10'
            ];
            fields.forEach(function(sel) {
                const el = $(sel);
                if (el.length && el.val() !== '') {
                    const raw = el.val().toString();
                    if (raw.indexOf('.') !== -1) {
                        el.val(cleanAmountVal(raw));
                    }
                }
            });
        }

        // Clean on initial load
        cleanAllInputs();

        // Amount to Refund/pay and Pending are derived from the plan already selected on
        // this page, so compute them immediately on load too - not just after the user
        // re-touches a field - otherwise the page shows 0 even though a real
        // refund/due already exists. Skip when old('diffrence_amount') repopulated the
        // field already (validation-failure redirect), so we don't clobber that value.
        if (!$('#diffrence_amount10').val()) {
            calculatePaidAmount();
            const $diffField = $('#diffrence_amount10');
            const sign = parseFloat($diffField.attr('data-sign')) || 1;
            const absVal = Math.round(Math.abs(parseFloat($diffField.val()) || 0));
            calculatePending(sign * absVal);
            cleanAllInputs();
        }

        // Form submit validation & pre-submission processing
        const formElement = document.getElementById('changePlan');
        if (formElement) {
            formElement.addEventListener('submit', function(e) {
                const timing = $('#refund_pay_timing10').val();
                const paymentMode = $('#payment_mode10').val();
                const pendingAmt = parseFloat($('#pending_amt10').val()) || 0;
                const dueDate = ($('#due_date10').val() || '').trim();

                // Due Date is required when payment mode is Pay Later ('3'), timing is 'later', or there is a pending amount
                const isDueDateRequired = (timing === 'later' || paymentMode === '3' || pendingAmt > 0);
                if (isDueDateRequired && !dueDate) {
                    e.preventDefault();
                    $('#due_date10').addClass('is-invalid');
                    $('#due_date_client_error').show().find('strong').text(lpT('Due date is required when payment mode is Pay Later or pending amount exists.'));
                    const dueDateEl = document.getElementById('due_date10');
                    if (dueDateEl) {
                        dueDateEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (!dueDateEl.readOnly && dueDateEl.showPicker) { try { dueDateEl.showPicker(); } catch (err) {} }
                    }
                    return false;
                } else {
                    $('#due_date10').removeClass('is-invalid');
                    $('#due_date_client_error').hide().find('strong').text('');
                }

                const diffField = document.getElementById('diffrence_amount10');
                if (diffField) {
                    const sign = parseFloat(diffField.getAttribute('data-sign')) || 1;
                    const absVal = Math.round(Math.abs(parseFloat(diffField.value) || 0));
                    diffField.value = (sign * absVal).toString();
                }
                cleanAllInputs();
            });
        }

        function syncTimingAndDiffLayout() {
            const timing = $('#refund_pay_timing10').val();
            const $diffCol = $('#diffAmountCol10');
            const $payLaterCol = $('#payLaterInfoCol10');
            const sign = parseFloat($('#diffrence_amount10').attr('data-sign')) || 1;
            const isRefund = sign < 0;
            const paymentMode = $('#payment_mode10').val();
            const pendingAmt = parseFloat($('#pending_amt10').val()) || 0;

            // Sync required star on Due Date
            if (timing === 'later' || paymentMode === '3' || pendingAmt > 0) {
                $('#due_date_star').show();
            } else {
                $('#due_date_star').hide();
            }

            if (timing === 'later') {
                $diffCol.hide();
                $payLaterCol.show();
                if (isRefund) {
                    $payLaterCol.find('.pay-later-status-text').html('<strong>' + lpT('Refund later') + '</strong> — ' + lpT('the full amount is kept as a pending refund'));
                } else {
                    $payLaterCol.find('.pay-later-status-text').html('<strong>' + lpT('Pay later') + '</strong> — ' + lpT('the full amount is added to pending dues'));
                }
            } else {
                $payLaterCol.hide();
                $diffCol.show();
            }
        }

        function updateLivePriceSummary() {
            syncTimingAndDiffLayout();
            cleanAllInputs();
            const prevAmount = Math.round(parseFloat($('#previous_amount10').val()) || 0);
            const totalAmount = Math.round(parseFloat($('#total_amount10').val()) || 0);
            const diffField = $('#diffrence_amount10');
            const diffVal = Math.round(parseFloat(diffField.val()) || 0);
            const sign = parseFloat(diffField.attr('data-sign')) || 1;
            const isRefund = sign < 0;
            const timing = $('#refund_pay_timing10').val();
            const isLater = timing === 'later';
            const pendingVal = Math.round(parseFloat($('#pending_amt10').val()) || diffVal);

            $('#summaryPrevPaid').text('₹' + prevAmount);
            $('#summaryNewTotal').text('₹' + totalAmount);
            if (isLater) {
                $('#summaryDiffLabel').text(isRefund ? lpT('Refund later') : lpT('Pay later'));
                $('#summaryDiffBadge').text('₹' + pendingVal);
            } else {
                $('#summaryDiffLabel').text(isRefund ? lpT('Amount to Refund') : lpT('Amount to pay'));
                $('#summaryDiffBadge').text('₹' + diffVal);
            }

            if (isRefund) {
                $('#summaryDiffBadge').removeClass('pill-pay').addClass('pill-refund');
            } else {
                $('#summaryDiffBadge').removeClass('pill-refund').addClass('pill-pay');
            }

            // Subtle pulse on banner
            const $banner = $('#livePriceSummaryBanner');
            $banner.addClass('price-pulse');
            setTimeout(() => $banner.removeClass('price-pulse'), 500);
        }

        // Initialize layout and live price summary
        syncTimingAndDiffLayout();
        updateLivePriceSummary();

        // Direct listener on timing change for immediate zero-latency feedback
        $('#refund_pay_timing10').on('change', function() {
            syncTimingAndDiffLayout();
            setTimeout(function() {
                cleanAllInputs();
                updateLivePriceSummary();
            }, 30);
        });

        // Listen for price and field updates
        $(document).on('input change', '#plan_id10, #plan_type_id10, #plan_price10, #total_amount10, #diffrence_amount10, #discountType10, #discount_amount10, #toggleFieldCheckbox10, #locker_amount10, #refund_pay_timing10, #payment_mode10', function() {
            syncTimingAndDiffLayout();
            setTimeout(function() {
                cleanAllInputs();
                updateLivePriceSummary();
            }, 60);
        });


        // Heartbeat monitor to catch any programmatic updates from external scripts
        let lastDiffVal = $('#diffrence_amount10').val();
        let lastTotalVal = $('#total_amount10').val();
        let lastPendingVal = $('#pending_amt10').val();
        setInterval(function() {
            const curDiff = $('#diffrence_amount10').val();
            const curTotal = $('#total_amount10').val();
            const curPending = $('#pending_amt10').val();
            if (curDiff !== lastDiffVal || curTotal !== lastTotalVal || curPending !== lastPendingVal) {
                lastDiffVal = curDiff;
                lastTotalVal = curTotal;
                lastPendingVal = curPending;
                cleanAllInputs();
                updateLivePriceSummary();
            }
        }, 150);

        // Mobile info details collapse toggle
        const btnToggleDetails = document.getElementById('btnToggleDetails');
        const infoGrid = document.getElementById('glassInfoGrid');

        if (btnToggleDetails && infoGrid) {
            btnToggleDetails.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const isCurrentlyCollapsed = infoGrid.classList.contains('is-collapsed');

                if (isCurrentlyCollapsed) {
                    infoGrid.classList.remove('is-collapsed');
                    btnToggleDetails.classList.remove('is-collapsed');
                    btnToggleDetails.setAttribute('aria-expanded', 'true');
                } else {
                    infoGrid.classList.add('is-collapsed');
                    btnToggleDetails.classList.add('is-collapsed');
                    btnToggleDetails.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });
</script>

@endsection