@extends('layouts.library')
@section('content')

@php
$planDetails = getPlanStatusDetails($customer->plan_end_date ?? null);
$class = $planDetails['class'] ?? 'available';

if (($customer->type ?? '') == 'qr_renew') {
    $statusText = __('QR renewal request');
    $statusClass = 'status-warning';
    $statusIcon = 'fa-solid fa-rotate';
    $lbdIcon = 'refresh-cw'; $lbdTone = 'warn';
} elseif (($customer->type ?? '') == 'demo-bookings') {
    $statusText = __('Demo inquiry');
    $statusClass = 'status-warning';
    $statusIcon = 'fa-regular fa-calendar-check';
    $lbdIcon = 'calendar-check'; $lbdTone = 'warn';
} elseif (($customer->type ?? '') == 'learner_book') {
    $statusText = __('Learner booking');
    $statusClass = 'status-active';
    $statusIcon = 'fa-solid fa-user-plus';
    $lbdIcon = 'user-plus'; $lbdTone = 'ok';
} else {
    $statusText = __('QR seat booking');
    $statusClass = 'status-active';
    $statusIcon = 'fa-solid fa-qrcode';
    $lbdIcon = 'qr-code'; $lbdTone = 'ok';
}

$currentSeatNo = $customer->seat_no ?? null;
$currentBranchId = $customer->branch_id ?? getCurrentBranch();
$floorDisplay = __('Ground Floor');
if ($currentSeatNo && is_numeric($currentSeatNo)) {
    $floorObj = \App\Models\Floor::withoutGlobalScopes()
        ->where('branch_id', $currentBranchId)
        ->where('from_seat', '<=', (int)$currentSeatNo)
        ->where('to_seat', '>=', (int)$currentSeatNo)
        ->whereNull('deleted_at')
        ->first();
    if ($floorObj && !empty($floorObj->name)) {
        $floorDisplay = str_ends_with(strtolower($floorObj->name), 'floor') ? $floorObj->name : __(':name Floor', ['name' => $floorObj->name]);
    } else {
        $firstFloor = \App\Models\Floor::withoutGlobalScopes()
            ->where('branch_id', $currentBranchId)
            ->whereNull('deleted_at')
            ->first();
        if ($firstFloor && !empty($firstFloor->name)) {
            $floorDisplay = str_ends_with(strtolower($firstFloor->name), 'floor') ? $firstFloor->name : __(':name Floor', ['name' => $firstFloor->name]);
        }
    }
}

$seatDisplayLabel = $currentSeatNo ? (function_exists('getSeatDisplayByMainNo') ? getSeatDisplayByMainNo($currentSeatNo) : __('Seat :no', ['no' => $currentSeatNo])) : __('General Seat');
@endphp

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-swap.css') }}?v={{ @filemtime(public_path('css/lb-swap.css')) }}" />
<link rel="stylesheet" href="{{ asset('public/css/lb-opform.css') }}?v={{ @filemtime(public_path('css/lb-opform.css')) }}" />
<link rel="stylesheet" href="{{ asset('public/css/lb-bookdetail.css') }}?v={{ @filemtime(public_path('css/lb-bookdetail.css')) }}" />
<link rel="stylesheet" href="{{ asset('public/css/lb-opui.css') }}?v={{ @filemtime(public_path('css/lb-opui.css')) }}" />
@endpush

@php
    $lbdName = $customer->name ?? __('Learner');
    $lbdInitials = collect(explode(' ', trim($lbdName)))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('') ?: 'L';
    $lbdPhoto = ($customer->profile_picture && file_exists(public_path($customer->profile_picture))) ? asset($customer->profile_picture) : null;
    // Add-ons & Discounts starts closed; it opens by itself only when one of its fields has an error
    $lbdAddonsOpen = $errors->hasAny(['locker', 'locker_amount', 'locker_no', 'discount_type', 'discount_amount']);
    $lbdBack = url()->previous() != url()->current() ? url()->previous() : route('demo-users.index');
@endphp

<div class="lsw lsw--wide lbd lou">
    <div class="lsw-sheet">
        <header class="lsw-head">
            <span class="lsw-head-ic"><x-lb-icon :name="$lbdIcon" /></span>
            <div class="lsw-head-t">
                <span class="lsw-kicker">{{ $statusText }} · #{{ $customer->id }}</span>
                <h2>{{ __('Verify & allot a seat') }}</h2>
            </div>
            <a href="{{ $lbdBack }}" class="lsw-close" title="{{ __('Close') }}" aria-label="{{ __('Close') }}"><x-lb-icon name="x" /></a>
        </header>

        <div class="lsw-body">
            @if ($errors->any())
                <div class="lef-alert" role="alert"><x-lb-icon name="circle-alert" /><span>{{ $errors->count() > 1 ? __('Please check the :n highlighted fields below.', ['n' => $errors->count()]) : __('Please check the highlighted field below.') }}</span></div>
            @endif

            <section class="lsw-member">
                <div class="lsw-member-top">
                    <span class="lsw-ava">
                        @if($lbdPhoto)<a href="{{ $lbdPhoto }}" class="view-image"><img src="{{ $lbdPhoto }}" alt="{{ $lbdName }}"></a>@else{{ $lbdInitials }}@endif
                    </span>
                    <div class="lsw-member-id">
                        <h3><span class="lsw-nm">{{ $lbdName }}</span> <span class="lsw-name-seat"><x-lb-icon name="armchair" />{{ $currentSeatNo ? $seatDisplayLabel : __('General seat') }}</span></h3>
                        <div class="lsw-member-tags">
                            <span class="lsw-uid">{{ __('Ref #:id', ['id' => $customer->id]) }}</span>
                            <span class="lsw-pill is-{{ $lbdTone }}"><x-lb-icon :name="$lbdIcon" />{{ $statusText }}</span>
                            @if($customer->payment_screenshot)
                                <span class="lsw-pill is-ok"><x-lb-icon name="badge-check" />{{ __('Payment proof attached') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="lsw-chips">
                    <span class="lsw-chip"><x-lb-icon name="calendar-days" />{{ $customer->plan->name ?? ($customer->plan_name ?? __('Plan')) }}</span>
                    <span class="lsw-chip"><x-lb-icon name="clock" />{{ $customer->planType->name ?? ($customer->plan_type_name ?? __('Shift')) }}</span>
                    @if($customer->plan_start_date)<span class="lsw-chip"><x-lb-icon name="calendar-check" />{{ __('Starts :date', ['date' => \Carbon\Carbon::parse($customer->plan_start_date)->format('d M Y')]) }}</span>@endif
                    @if($currentSeatNo)<span class="lsw-chip"><x-lb-icon name="layers" />{{ $floorDisplay }}</span>@endif
                    @if($customer->mobile)<a href="tel:+91{{ $customer->mobile }}" class="lsw-chip"><x-lb-icon name="phone" />+91 {{ $customer->mobile }}</a>@endif
                </div>
            </section>
        </div>

        {{-- MAIN VERIFICATION & APPROVAL FORM --}}
        <form action="{{ route('booking.details.approve') }}" method="POST" enctype="multipart/form-data" id="approveBookingForm">
            @csrf

            <input type="hidden" name="booking_id" value="{{ $customer->id ?? '' }}">
            <input type="hidden" name="learner_id" value="{{ $learner->id ?? '' }}" id="renew_learner_id">
            <input type="hidden" name="branch_id" value="{{ $customer->branch_id ?? '' }}">
            <input type="hidden" id="seat_id12" value="{{ $customer->seat_no }}">
            <input type="hidden" id="plan_type_id12" value="{{ $customer->plan_type_id }}">
            <input type="hidden" id="plan_price11" class="form-control" name="plan_price_id" value="{{ old('plan_price_id', $customer->plan_price_id) }}" readonly>

            @php
                /* Normalize available seats & structure */
                $availableSeatNumbers = collect($availableseats ?? [])->filter()->values()->toArray();
                $allSeats = collect(generateSeatNumbers());
                $seatList = $allSeats->filter(function ($seat) use ($availableSeatNumbers) {
                    return in_array($seat['main'], $availableSeatNumbers);
                })->values();

                if (isset($customer) && ($customer->type ?? null) === 'qr_renew' && !empty($customer->seat_no) && !$seatList->contains('main', $customer->seat_no)) {
                    $currentSeat = $allSeats->firstWhere('main', $customer->seat_no);
                    if ($currentSeat) {
                        $seatList->prepend($currentSeat);
                    }
                }
                $seatList = $seatList->sortBy('main')->values();
            @endphp

            <div class="lsw-body lbd-body">

                {{-- CARD 1: SEAT ALLOTMENT & LEARNER IDENTITY --}}
                <section class="lef-sec">
                    <div class="lef-sec-h">
                        <div class="lbd-sec-t">
                            <span class="lef-sec-ic is-blue">
                                <x-lb-icon name="armchair" />
                            </span>
                            <div>
                                <h4>{{ __('Seat Allotment & Learner Info') }}</h4>
                                <p>{{ __('Verify the learner details and assign or confirm their seat.') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="lbd-sec-b">
                        <div class="lsw-tip">
                            <x-lb-icon name="info" />
                            <div>
                                {!! __('Choose :optyes to assign a specific vacant seat, or choose :optno to keep as General seat.', ['optyes' => '<strong>"'.e(__('Yes, Allot a Seat No.')).'"</strong>', 'optno' => '<strong>"'.e(__('No')).'"</strong>']) !!}
                            </div>
                        </div>

                        <div class="row g-3 lbd-two">
                            <div class="col-md-6 form-group">
                                <label class="form-label" for="qr_general_seat">{{ __('Assign Seat No?') }} <i class="lbd-req">*</i></label>
                                <select name="general_seat" id="qr_general_seat" class="form-select">
                                    <option value="yes">{{ __('No') }}</option>
                                    <option value="no">{{ __('Yes, Allot a Seat No.') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="form-label" for="seat_id11">{{ __('Choose Seat No.') }} <i class="lbd-req">*</i></label>
                                <select name="seat_no" class="form-select @error('seat_no') is-invalid @enderror" id="seat_id11" {{ ($customer->type ?? '') == 'qr_renew' ? 'disabled' : '' }}>
                                    <option value="">GEN</option>
                                    @foreach ($seatList as $seat)
                                        <option value="{{ $seat['main'] }}" {{ ($customer->seat_no ?? '') == $seat['main'] ? 'selected' : '' }}>
                                            {{ $seat['display'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('seat_no')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="form-label" for="name">{{ __('Full Name') }} <i class="lbd-req">*</i></label>
                                <input type="text" class="form-control char-only @error('name') is-invalid @enderror" name="name" id="name" placeholder="{{ __('Enter full name') }}" value="{{ old('name') ?? ($customer->name ?? '') }}">
                                @error('name')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="form-label" for="mobile">{{ __('Mobile Number') }} <i class="lbd-req">*</i></label>
                                <input type="text" class="form-control digit-only @error('mobile') is-invalid @enderror" maxlength="10" minlength="10" name="mobile" id="mobile" placeholder="{{ __('10-digit mobile') }}" value="{{ old('mobile', $customer->mobile ?? '') }}">
                                @error('mobile')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            @if(!in_array('2', toggleHideField()))
                            <div class="col-md-6 form-group">
                                <label class="form-label" for="dob">{{ __('DOB (Optional)') }}</label>
                                <input type="date" class="form-control @error('dob') is-invalid @enderror" name="dob" id="dob" value="{{ old('dob') ?? (optional($customer)->dob ? \Carbon\Carbon::parse($customer->dob)->format('Y-m-d') : '') }}" max="{{ date('Y-m-d', strtotime('-5 years')) }}">
                                @error('dob')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            @endif

                            @if(!in_array('1', toggleHideField()))
                            <div class="col-md-6 form-group">
                                <label class="form-label" for="email">{{ __('Email Address (Optional)') }}</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" id="email" placeholder="example@gmail.com" value="{{ old('email', $customer->email ?? '') }}">
                                @error('email')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- CARD 2: SUBSCRIPTION PLAN & SHIFT --}}
                <section class="lef-sec">
                    <div class="lef-sec-h">
                        <div class="lbd-sec-t">
                            <span class="lef-sec-ic is-green">
                                <x-lb-icon name="calendar-days" />
                            </span>
                            <div>
                                <h4>{{ __('Subscription Plan & Shift') }}</h4>
                                <p>{{ __('Confirm the chosen plan package and shift timings.') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="lbd-sec-b">
                        <div class="row g-3">
                            <div class="col-md-4 form-group">
                                <label class="form-label" for="plan_id11">{{ __('Plan Package') }} <i class="lbd-req">*</i></label>
                                <select id="plan_id11" class="form-select @error('plan_id') is-invalid @enderror" name="plan_id">
                                    <option value="">{{ __('Select Plan') }}</option>
                                    @foreach($plans as $key => $value)
                                        <option value="{{ $value->id }}" {{ old('plan_id', $customer->plan_id) == $value->id ? 'selected' : '' }}>
                                            {{ $value->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('plan_id')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="form-label" for="plan_type_id11">{{ __('Plan Shift (Type)') }} <i class="lbd-req">*</i></label>
                                <select id="plan_type_id11" class="form-select @error('plan_type_id') is-invalid @enderror" name="plan_type_id">
                                    @foreach($filteredPlanTypes as $planTypeItem)
                                        <option value="{{ $planTypeItem['id'] }}" {{ ($customer->plan_type_id == $planTypeItem['id']) ? 'selected' : (old('plan_type_id') == $planTypeItem['id'] ? 'selected' : '') }}>
                                            {{ $planTypeItem['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('plan_type_id')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="form-label" for="plan_start_date">{{ __('Plan Starts On') }} <i class="lbd-req">*</i></label>
                                <input type="date" name="plan_start_date" id="plan_start_date" class="form-control @error('plan_start_date') is-invalid @enderror" value="{{ old('plan_start_date', $customer->plan_start_date) }}" {{ ($customer->type ?? '') == 'qr_renew' ? 'disabled' : '' }}>
                                @error('plan_start_date')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </section>

                {{-- CARD 3: PLAN ADD-ONS & DISCOUNTS (COLLAPSIBLE) --}}
                @if(!in_array('3', toggleHideField()) || !in_array('6', toggleHideField()))
                <section class="lef-sec">
                    <div class="lef-sec-h lbd-coll" data-bs-toggle="collapse" data-bs-target="#planAddonsCollapse" aria-expanded="{{ $lbdAddonsOpen ? 'true' : 'false' }}" aria-controls="planAddonsCollapse">
                        <div class="lbd-sec-t">
                            <span class="lef-sec-ic is-amber">
                                <x-lb-icon name="lock" />
                            </span>
                            <div>
                                <h4>{{ __("Plan Add-on's & Discounts") }}</h4>
                                <p>{{ __('Configure locker allotment and apply discount preferences.') }}</p>
                            </div>
                        </div>
                        <span class="lbd-chev"><x-lb-icon name="chevron-down" /></span>
                    </div>
                    <div class="collapse {{ $lbdAddonsOpen ? 'show' : '' }}" id="planAddonsCollapse">
                        <div class="lbd-sec-b">
                            <div class="row g-3">
                                @if(!in_array('3', toggleHideField()))
                                <div class="col-md-4 col-sm-6 form-group {{ !is_locker() ? 'd-none' : '' }}">
                                    <label class="form-label" for="toggleFieldCheckbox11">{{ __('Need a Locker?') }}</label>
                                    <select name="locker" id="toggleFieldCheckbox11" class="form-select @error('locker') is-invalid @enderror">
                                        <option value="no" {{ old('locker', (($transaction?->locker_amount ?? 0) > 0 ? 'yes' : 'no')) == 'no' ? 'selected' : '' }}>{{ __('No') }}</option>
                                        <option value="yes" {{ old('locker', (($transaction?->locker_amount ?? 0) > 0 ? 'yes' : 'no')) == 'yes' ? 'selected' : '' }}>{{ __('Yes, I Need a Locker') }}</option>
                                    </select>
                                    @error('locker')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="col-md-4 col-sm-6 form-group {{ !is_locker() ? 'd-none' : '' }}" id="extraFieldContainer">
                                    <label class="form-label" for="locker_amount11">{{ __('Locker Amount (₹)') }}</label>
                                    <input type="text" id="locker_amount11" name="locker_amount" class="form-control @error('locker_amount') is-invalid @enderror" value="{{ old('locker_amount', $transaction?->locker_amount ?? 0) }}" readonly>
                                    @error('locker_amount')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="col-md-4 col-sm-6 form-group {{ !is_locker() ? 'd-none' : '' }}" id="extraFieldContainer2">
                                    <label class="form-label" for="locker_no11">{{ __('Locker No.') }}</label>
                                    <input type="text" class="form-control digit-only @error('locker_no') is-invalid @enderror" name="locker_no" id="locker_no11" placeholder="{{ __('Enter Locker No.') }}" value="{{ old('locker_no', ((optional($transaction)->locker_amount > 0) && !empty(optional($learner)->locker_no)) ? $learner->locker_no : '') }}">
                                    @error('locker_no')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                                @endif

                                @if(!in_array('6', toggleHideField()))
                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="discountType11">{{ __('Discount Type') }}</label>
                                    <select id="discountType11" name="discount_type" class="form-select @error('discount_type') is-invalid @enderror">
                                        <option value="">{{ __('Select Discount Type') }}</option>
                                        <option value="percentage" {{ old('discount_type') == 'percentage' ? 'selected' : '' }}>{{ __('Percentage (%)') }}</option>
                                        <option value="amount" {{ !empty($transaction?->discount_amount) ? 'selected' : '' }}>{{ __('Amount (₹)') }}</option>
                                    </select>
                                    @error('discount_type')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="discount_amount11">{{ __('Discount Amount') }} (<span id="typeVal11">INR / %</span>)</label>
                                    <input type="text" class="form-control @error('discount_amount') is-invalid @enderror" name="discount_amount" id="discount_amount11" placeholder="0" value="{{ $transaction->discount_amount ?? 0 }}" readonly>
                                    @error('discount_amount')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
                @endif

                {{-- CARD 4: PAYMENT & DUE SETTLEMENT --}}
                <section class="lef-sec">
                    <div class="lef-sec-h">
                        <div class="lbd-sec-t">
                            <span class="lef-sec-ic is-blue">
                                <x-lb-icon name="credit-card" />
                            </span>
                            <div>
                                <h4>{{ __('Payment & Due Settlement') }}</h4>
                                <p>{{ __('Record paid amount, calculate pending balances, and choose payment mode.') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="lbd-sec-b">
                        <div class="row g-3">
                            <div class="col-md-4 form-group">
                                <label class="form-label" for="paid_amount11">{{ __('Final Payable Amount (INR)') }} <i class="lbd-req">*</i></label>
                                <input id="paid_amount11" class="form-control digit-only price-highlight-input @error('paid_amount') is-invalid @enderror" value="{{ old('paid_amount') }}" name="paid_amount" placeholder="0">
                                <span id="pending_amt11" class="text-danger fw-bold d-block mt-1" style="font-size: 0.8rem;"></span>
                                @error('paid_amount')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror

                                @if($customer->payment_screenshot)
                                    <a href="{{ asset($customer->payment_screenshot) }}" class="lbd-file view-image mt-2" title="{{ __('View Payment Proof Screenshot') }}">
                                        <i class="fa-regular fa-image me-1"></i> {{ __('View Payment Screenshot') }}
                                    </a>
                                @endif
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="form-label" for="due_date11">{{ __('Due Date') }} <i class="lbd-req">*</i></label>
                                <input type="date" class="form-control" name="due_date" id="due_date11" min="{{ date('Y-m-d') }}" value="{{ old('due_date', $customer->due_date ?? '') }}" readonly>
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="form-label" for="payment_mode">{{ __('Payment Mode') }} <i class="lbd-req">*</i></label>
                                <select name="payment_mode" id="payment_mode" class="form-select @error('payment_mode') is-invalid @enderror">
                                    <option value="">{{ __('Select Payment Mode') }}</option>
                                    <option value="online" {{ old('payment_mode', $customer->payment_mode ?? '') == 'online' ? 'selected' : '' }}>{{ __('Online') }}</option>
                                    <option value="offline" {{ old('payment_mode', $customer->payment_mode ?? '') == 'offline' ? 'selected' : '' }}>{{ __('Offline') }}</option>
                                </select>
                                @error('payment_mode')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            @if(in_array($customer->type, ['qr_seat_book', 'learner_book']))
                            @if(notificationActive())
                            <div class="col-md-12 form-group">
                                <label class="form-label" for="sended_message_type">{{ __('Send Reminders Via (Optional)') }}</label>
                                <select class="form-select" name="sended_message_type" id="sended_message_type">
                                    <option value="">{{ __('Select Reminder Channel') }}</option>
                                    <option value="whatsapp">{{ __('WhatsApp Message Only') }}</option>
                                    <option value="text">{{ __('Text Message Only') }}</option>
                                    <option value="both">{{ __('Both (WhatsApp & Text Message)') }}</option>
                                    <option value="no">{{ __('No Reminders') }}</option>
                                </select>
                            </div>
                            @endif
                            @endif
                        </div>
                    </div>
                </section>

                {{-- CARD 5: OTHER OPTIONAL & KYC FIELDS (COLLAPSIBLE) --}}
                @if(in_array($customer->type, ['qr_seat_book', 'learner_book', 'demo-bookings']))
                @if(!in_array('7', toggleHideField()))
                <section class="lef-sec">
                    <div class="lef-sec-h lbd-coll" data-bs-toggle="collapse" data-bs-target="#otherKycCollapse" aria-expanded="false" aria-controls="otherKycCollapse">
                        <div class="lbd-sec-t">
                            <span class="lef-sec-ic is-violet">
                                <x-lb-icon name="id-card" />
                            </span>
                            <div>
                                <h4>{{ __('Other Optional & KYC Fields') }}</h4>
                                <p>{{ __('Profile photo, ID proof scan, father name, address, and remarks.') }}</p>
                            </div>
                        </div>
                        <span class="lbd-chev"><x-lb-icon name="chevron-down" /></span>
                    </div>
                    <div class="collapse @if($errors->has('profile_picture') || $errors->has('id_proof_file') || $errors->has('id_proof_number')) show @endif" id="otherKycCollapse">
                        <div class="lbd-sec-b">
                            <div class="row g-3">
                                @if(!in_array('8', toggleHideField()))
                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="profile_picture">{{ __('Upload Profile Photo') }}</label>
                                    <input type="file" class="form-control image-cropper @error('profile_picture') is-invalid @enderror" name="profile_picture" id="profile_picture" autocomplete="off" accept=".jpeg, .jpg, .png, .webp">
                                    <img class="preview-img mt-2 rounded" style="display:none; max-width:100px;">
                                    @error('profile_picture')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                    @if($customer->profile_picture)
                                        <div class="mt-1">
                                            <a href="{{ asset($customer->profile_picture) }}" class="lbd-file view-image">
                                                <i class="fa-regular fa-image me-1"></i> {{ __('View Current Photo') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                @endif

                                @if(!in_array('30', toggleHideField()))
                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="alternate_mobile">{{ __('Alternate Mobile No.') }}</label>
                                    <input type="text" class="form-control digit-only" name="alternate_mobile" id="alternate_mobile" maxlength="10" minlength="10" placeholder="{{ __('Enter Alternate Mobile No.') }}" value="{{ old('alternate_mobile') ?? ($customer->alternate_mobile ?? '') }}">
                                </div>
                                @endif

                                @if(!in_array('29', toggleHideField()))
                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="father_name">{{ __("Father's Name") }}</label>
                                    <input type="text" class="form-control char-only" name="father_name" id="father_name" placeholder="{{ __("Enter Father's Name") }}" value="{{ old('father_name') }}">
                                </div>
                                @endif

                                @if(!in_array('4', toggleHideField()))
                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="exam_id">{{ __('Preparing For Exam') }}</label>
                                    <select name="exam_id" id="exam_id" class="form-select">
                                        <option value="">{{ __('Learner is Preparing For...') }}</option>
                                        @foreach($exams as $value)
                                            <option value="{{ $value->id }}" {{ (old('exam_id') ?? ($customer->exam_id ?? '')) == $value->id ? 'selected' : '' }}>
                                                {{ $value->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label class="form-label" for="exam_date">{{ __('Exam Date') }}</label>
                                    <input type="date" name="exam_date" id="exam_date" class="form-control" min="{{ date('Y-m-d') }}" value="{{ old('exam_date') }}">
                                </div>
                                <div class="col-md-12 form-group">
                                    <label class="form-label" for="syllabus">{{ __('Syllabus (one topic per line)') }}</label>
                                    <textarea name="syllabus" id="syllabus" class="form-control" rows="2" maxlength="5000">{{ old('syllabus') }}</textarea>
                                </div>
                                @endif

                                @if(!in_array('5', toggleHideField()))
                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="id_proof_name">{{ __('ID Proof Document') }}</label>
                                    <select class="form-select" name="id_proof_name" id="id_proof_name">
                                        <option value="">{{ __('Select ID Proof') }}</option>
                                        <option value="1" {{ (old('id_proof_name') ?? ($customer->id_proof_name ?? '')) == '1' ? 'selected' : '' }}>{{ __('Aadhar Card') }}</option>
                                        <option value="2" {{ (old('id_proof_name') ?? ($customer->id_proof_name ?? '')) == '2' ? 'selected' : '' }}>{{ __('Driving License') }}</option>
                                        <option value="4" {{ (old('id_proof_name') ?? ($customer->id_proof_name ?? '')) == '4' ? 'selected' : '' }}>{{ __('Pan Card') }}</option>
                                        <option value="5" {{ (old('id_proof_name') ?? ($customer->id_proof_name ?? '')) == '5' ? 'selected' : '' }}>{{ __('Voter ID') }}</option>
                                        <option value="3" {{ (old('id_proof_name') ?? ($customer->id_proof_name ?? '')) == '3' ? 'selected' : '' }}>{{ __('Other') }}</option>
                                    </select>
                                </div>

                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="id_proof_number">{{ __('ID Proof Number') }}</label>
                                    <input type="text" class="form-control @error('id_proof_number') is-invalid @enderror" name="id_proof_number" id="id_proof_number" placeholder="{{ __('Enter ID Proof No.') }}" value="{{ old('id_proof_number') ?? ($customer->id_proof_number ?? '') }}">
                                    @error('id_proof_number')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>

                                <div class="col-md-4 form-group">
                                    <label class="form-label" for="id_proof_file">{{ __('Upload Proof Scan') }}</label>
                                    <input type="file" class="form-control id_proof_file image-cropper @error('id_proof_file') is-invalid @enderror" name="id_proof_file" id="id_proof_file" autocomplete="off">
                                    <img class="preview-img one mt-2 rounded" style="display:none; max-width:150px;">
                                    @error('id_proof_file')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                    @if($customer->id_proof_file)
                                        <div class="mt-1">
                                            <a href="{{ asset($customer->id_proof_file) }}" class="lbd-file view-image">
                                                <i class="fa-regular fa-file-image me-1"></i> {{ __('View Uploaded Proof') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                @endif

                                @if(!in_array('32', toggleHideField()))
                                <div class="col-md-12 form-group">
                                    <label class="form-label" for="address">{{ __('Address') }}</label>
                                    <textarea class="form-control" name="address" id="address" rows="2" placeholder="{{ __('Enter permanent/current address') }}">{{ old('address') ?? ($customer->address ?? '') }}</textarea>
                                </div>
                                @endif

                                @if(!in_array('31', toggleHideField()))
                                <div class="col-md-12 form-group">
                                    <label class="form-label" for="remark">{{ __('Remark') }}</label>
                                    <textarea class="form-control" name="remark" id="remark" rows="2" placeholder="{{ __('Enter any administrative remark') }}">{{ old('remark') ?? ($customer->remark ?? '') }}</textarea>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
                @endif
                @endif

                {{-- SUBMIT ACTION BUTTON --}}
            </div>

            <footer class="lsw-foot">
                <div class="lsw-fee"><span>{{ __('Payable now') }}</span><strong id="lbdPayable">₹0</strong></div>
                <a href="{{ $lbdBack }}" class="lsw-btn-ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="lsw-btn-primary" id="approveSubmitBtn"><x-lb-icon name="check" /><span>{{ __('Verify & allot seat') }}</span></button>
            </footer>
        </form>
    </div>
</div>

{{-- Profile / Image Preview Modal --}}
<div id="imageViewModal" class="image-modal" style="display:none;">
    <div class="image-modal-content">
        <span class="close-modal" role="button" aria-label="{{ __('Close') }}">&times;</span>
        <img src="" id="modalImage" alt="{{ __('Preview Image') }}">
    </div>
</div>

<script>
// footer: keep "Payable now" in step with the amount field (the price script fills it in code, without events)
(function () {
    var out = document.getElementById('lbdPayable');
    if (!out) return;
    var last = null;
    setInterval(function () {
        var el = document.getElementById('paid_amount11');
        var v = el ? (parseFloat(el.value) || 0) : 0;
        if (v === last) return;
        last = v;
        out.textContent = '₹' + Math.round(v).toLocaleString('en-IN');
    }, 300);
})();

// date fields: a click anywhere on the field opens the browser's own calendar
document.addEventListener('click', function (e) {
    var el = e.target.closest && e.target.closest('.lbd input[type="date"]');
    if (!el || el.readOnly || el.disabled || typeof el.showPicker !== 'function') return;
    try { el.showPicker(); } catch (err) {}
});
</script>
<script>
$(document).ready(function() {
    // Mobile Top Card Collapse Toggle
    $('#btnToggleDetails').on('click', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var $grid = $('#glassInfoGrid');
        $grid.toggleClass('is-collapsed');
        $btn.toggleClass('is-collapsed');
        var isExpanded = !$grid.hasClass('is-collapsed');
        $btn.attr('aria-expanded', isExpanded ? 'true' : 'false');
    });

    // Seat Availability and Verification Scripts
    const toggleHiddenFields = @json(toggleHideField());
    const plan_id11 = $('#plan_id11').val();
    const selectedPlanType = $('#plan_type_id11').val();
    const learner_id = $('#renew_learner_id').val();
    const seatNo = $('#seat_id11').val();

    var seatDisplayMap = @json(
        collect(generateSeatNumbers())->mapWithKeys(function($seat) {
            if (!empty($seat['floor']) && !empty($seat['floor_name'])) {
                return [$seat['main'] => $seat['floor'] . ' (' . $seat['floor_name'] . ')'];
            } else {
                return [$seat['main'] => $seat['main']];
            }
        })
    );

    if (seatNo !== '' && seatNo !== 0 && seatNo !== undefined) {
        var seatDisplay = seatDisplayMap[seatNo] ?? seatNo;
        $('#qr_general_seat').val('no').trigger('change');
    } else if (toggleHiddenFields.includes('12') === true) {
        $('#qr_general_seat').val('no').trigger('change');
    } else {
        @can('has-permission', 'General Seat Booking')
            $('#qr_general_seat').val('yes').trigger('change');
        @else
            $('#qr_general_seat').val('no').trigger('change');
            $('#qr_general_seat option[value="yes"]').hide();
        @endcan
        $('#seat_id11').prop('disabled', true);
    }

    $('#qr_general_seat').on('change', function () {
        if ($(this).val() === 'no') {
            $('#seat_id11').prop('disabled', false);
            $('#seat_id11').val(seatNo);
            getTypeSeatwiseVerify(seatNo, selectedPlanType);
        } else {
            $('#seat_id11').val($('#seat_id11 option:first').val());
            $('#seat_id11').prop('disabled', true);
            getTypeSeatwiseVerify('', selectedPlanType);
        }
    });

    if (learner_id) {
        if (!seatNo || seatNo === 'gen') {
            getTypeSeatwiseVerify('', selectedPlanType);
        } else {
            getTypeSeatwiseVerify(seatNo, selectedPlanType);
        }
    } else {
        if (!seatNo || seatNo === 'gen') {
            getTypeSeatwiseVerify('', selectedPlanType);
        } else {
            getTypeSeatwiseVerify(seatNo, selectedPlanType);
        }
    }

    getPlanPriceVerify(selectedPlanType, plan_id11);
    calculatePaidTotalAmount();

    var lockerCheck = $('#toggleFieldCheckbox11').val();
    if (lockerCheck == 'yes') {
        $('#locker_no11').attr('readonly', false);
    }

    if ($('#discountType11').val() == 'percentage' || $('#discountType11').val() == 'amount') {
        $('#discount_amount11').attr('readonly', false);
    } else {
        $('#discount_amount11').attr('readonly', true);
    }

    $('#seat_id11').on('change', function() {
        const newSeat = $(this).val();
        const learner_id = $('#renew_learner_id').val();
        const selectedPlanTyp = $('#plan_type_id12').val();
        let seat_id12 = $('#seat_id12').val();

        if (learner_id) {
            if (!newSeat || newSeat === 'gen') {
                if (String(newSeat) === String(seat_id12)) {
                    getTypeSeatwiseVerify('', selectedPlanTyp);
                } else {
                    getTypeSeatwiseVerify('', null);
                }
            } else {
                if (String(newSeat) === String(seat_id12)) {
                    getTypeSeatwiseVerify(newSeat, selectedPlanTyp);
                } else {
                    getTypeSeatwiseVerify(newSeat, null);
                }
            }
        } else {
            if (!newSeat || newSeat === 'gen') {
                getTypeSeatwiseVerify('', selectedPlanTyp);
            } else {
                getTypeSeatwiseVerify(newSeat, selectedPlanTyp);
            }
        }

        seat_id12 = newSeat;
    });

    $('#plan_id11').on('change', function(event) {
        event.preventDefault();
        const plan_id11 = $(this).val();
        const plan_type_id11 = $('#plan_type_id11').val();
        var lockerCheck = $('#toggleFieldCheckbox11').val();
        if (plan_type_id11 && plan_id11) {
            getPlanPriceVerify(plan_type_id11, plan_id11);
            calculatePaidTotalAmount();
            if (lockerCheck == 'yes') {
                lockerAmtGet(plan_id11);
            }
        } else {
            $("#plan_price11").val('');
        }
    });

    $('#plan_type_id11').on('change', function(event) {
        event.preventDefault();
        const plan_type_id11 = $(this).val();
        const plan_id11 = $('#plan_id11').val();
        var lockerCheck = $('#toggleFieldCheckbox11').val();
        if (plan_type_id11 && plan_id11) {
            getPlanPriceVerify(plan_type_id11, plan_id11);
            if (lockerCheck == 'yes') {
                lockerAmtGet(plan_id11);
            }
        } else {
            $("#plan_price11").val('');
        }
    });

    $('#toggleFieldCheckbox11').on('change', function() {
        var needLocker = $(this).val();
        const plan_id11 = $('#plan_id11').val();

        if (needLocker === 'yes') {
            $('#locker_no11').removeAttr('readonly');
            lockerAmtGet(plan_id11);
        } else {
            $('#locker_amount11').attr('readonly', true);
            $('#locker_no11').attr('readonly', true);
            $('#locker_amount11').val(0);
        }
        calculatePaidTotalAmount();
        $('#pending_amt11').val("");
    });

    $('#discountType11').on('change', function() {
        const type = $(this).val();
        if (type === 'percentage') {
            $('#typeVal11').text('%');
            $('#discount_amount11').attr('readonly', false);
        } else if (type === 'amount') {
            $('#typeVal11').text('INR');
            $('#discount_amount11').attr('readonly', false);
        } else {
            $('#typeVal11').text('INR / %');
            $('#discount_amount11').attr('readonly', true);
        }
        calculatePaidTotalAmount();
        $('#pending_amt11').val("");
    });

    $('#discount_amount11').on('input', function() {
        calculatePaidTotalAmount();
    });

    $('#paid_amount11').on('input', function() {
        calculatePendingAmt($(this).val());
    });

    function getPlanPriceVerify(plan_type_id11, plan_id11) {
        if (plan_type_id11 && plan_id11) {
            $.ajax({
                url: "{{ route('getPricePlanwise') }}",
                type: 'GET',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "plan_type_id": plan_type_id11,
                    "plan_id": plan_id11,
                },
                dataType: 'json',
                success: function(html) {
                    if (html && html !== undefined) {
                        $('#pending_amt11').html('');
                        $("#plan_price11").prop("value", html);
                        calculatePaidTotalAmount();
                        $("#error-message").hide();
                    } else {
                        $("#plan_price11").val("");
                        $("#pending_amt11").html(lpT("No Plan Price Added Yet."));
                        $("#paid_amount11").val("");
                    }
                }
            });
        } else {
            $("#plan_price11").empty();
            $("#paid_amount11").empty();
        }
    }

    function getTypeSeatwiseVerify(seatId, selectedPlanType = null) {
        $('#plan_type_id11').empty().append($('<option value="">').text(lpT('Choose Shift')));
        $.ajax({
            url: "{{ route('getPlanTypeForRenew') }}",
            type: 'GET',
            data: {
                "_token": "{{ csrf_token() }}",
                "seatNo": seatId,
                "planType": selectedPlanType,
            },
            dataType: 'json',
            success: function(html) {
                if (html && html.length > 0) {
                    $.each(html, function(index, planType) {
                        let isSelected = (selectedPlanType && selectedPlanType == planType.id) ? 'selected' : '';
                        $("#plan_type_id11").append('<option value="' + planType.id + '" ' + isSelected + '>' + planType.name + '</option>');
                    });
                } else {
                    $("#plan_type_id11").empty().append($('<option value="">').text(lpT('No Plan Types Available')));
                }
                let finalPlanType = $('#plan_type_id11').val();
                let planId = $('#plan_id11').val();
                getPlanPriceVerify(finalPlanType, planId);
            },
            error: function(xhr, status, error) {
                console.error("AJAX error:", status, error);
            }
        });
    }

    function lockerAmtGet(plan_id11) {
        $.get("{{ route('locker.price') }}", { plan_id: plan_id11 })
            .done(function(json) {
                $('#locker_amount11').val(json.price);
                calculatePaidTotalAmount();
            })
            .fail(function() {
                $('#locker_amount11').val('').prop('readonly', true);
                calculatePaidTotalAmount();
            });
    }

    function calculatePaidTotalAmount() {
        const planPrice = parseFloat($('#plan_price11').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount11').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount11').val()) || 0;
        const discountType = $('#discountType11').val();

        var discountAmount = 0;
        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else if (discountType === 'amount') {
            discountAmount = discountRaw;
        }

        if (discountType !== 'percentage' && discountType !== 'amount') {
            $('#discount_amount11').val("");
        }

        const autoPaid = planPrice + lockerAmount - discountAmount;
        $('#paid_amount11').val(autoPaid);
    }

    function calculatePendingAmt() {
        const planPrice = parseFloat($('#plan_price11').val()) || 0;
        const paidAmount = parseFloat($('#paid_amount11').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount11').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount11').val()) || 0;
        const discountType = $('#discountType11').val();

        var discountAmount = 0;
        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else if (discountType === 'amount') {
            discountAmount = discountRaw;
        }

        const effectivePaid = planPrice + lockerAmount - discountAmount;
        const pendingAmount = effectivePaid - paidAmount;

        $('#pending_amt11').val(pendingAmount);

        if (pendingAmount > 0) {
            $('#pending_amt11').text(lpT('Pending Amount: ₹:amount', {amount: pendingAmount}));
            $('#due_date11').removeAttr('readonly');
        } else if (pendingAmount < 0) {
            $('#pending_amt11').text(lpT('High price not allowed: ₹:amount', {amount: pendingAmount}));
            $('#due_date11').attr('readonly', true);
        } else {
            $('#pending_amt11').html('');
            $('#due_date11').attr('readonly', true);
        }
    }

    // Modal Image Preview
    $(document).on("click", 'a.view-image, img.view-image', function (e) {
        var imageUrl = $(this).attr("href") || $(this).attr("src");
        if (!imageUrl) return;
        if ($(this).is('a') && !imageUrl.match(/\.(jpg|jpeg|png|webp)$/i)) {
            return;
        }
        e.preventDefault();
        $("#modalImage").attr("src", imageUrl);
        $("#imageViewModal").fadeIn(200);
    });

    $(".close-modal").on("click", function () {
        $("#imageViewModal").fadeOut(200);
        $("#modalImage").attr("src", "");
    });

    $("#imageViewModal").on("click", function (e) {
        if ($(e.target).is(this)) {
            $(this).fadeOut(200);
            $("#modalImage").attr("src", "");
        }
    });
});
</script>

{{-- the library's running global offer fills the discount fields (docs/GLOBAL_DISCOUNT.md) --}}
@include('partials.global-offer', ['forms' => [['form' => '#approveBookingForm', 'price' => '#plan_price11', 'type' => '#discountType11', 'value' => '#discount_amount11', 'typeName' => 'discount_type', 'valueName' => 'discount_amount', 'locker' => '#locker_amount11', 'lockerToggle' => '#toggleFieldCheckbox11']]])
@endsection
