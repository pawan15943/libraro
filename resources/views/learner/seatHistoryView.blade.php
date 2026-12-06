@extends('layouts.library')

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-members.css') }}?v={{ @filemtime(public_path('css/lb-members.css')) }}" />
@endpush

@section('content')
<script>
    try { var el1 = document.getElementById('loaderone'); if (el1) el1.remove(); } catch(e) {}
</script>

<!-- Profile photo preview -->
<div id="imageViewModal" class="image-modal lml-photo" style="display:none;opacity:0;" aria-hidden="true">
    <div class="image-modal-content">
        <span class="close-modal" role="button" tabindex="0" aria-label="{{ __('Close') }}">&times;</span>
        <img src="" id="modalImage" alt="{{ __('Profile photo preview') }}">
    </div>
</div>

@php
    $shSeat = getSeatDisplayShortFloorName($seatNo ?? request()->route('id'));
    $shInitials = fn ($name) => collect(explode(' ', trim((string) $name)))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('') ?: '?';
    $shMoney = fn ($v) => '₹' . rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
@endphp

<div class="lml" id="lmlRoot">

    <div class="lml-head">
        <div>
            <div class="lml-crumb"><a href="{{ route('seats') }}">{{ __('Seat map') }}</a><x-lb-icon name="chevron-right" /><span>{{ __('Seat :seat history', ['seat' => $shSeat]) }}</span></div>
            <h1 class="lml-title">{{ __('Seat :seat · history', ['seat' => $shSeat]) }}</h1>
            <p class="lml-sub">{{ __('Everyone who sat here before — closed, expired and deleted bookings.') }}</p>
        </div>
        <div class="lml-head-r">
            <a href="{{ route('seats') }}" class="lp-btn lp-btn--ghost"><x-lb-icon name="layout-grid" />{{ __('Seat map') }}</a>
        </div>
    </div>

    <div id="lmlTop"></div>

    <div class="lml-results">
    @if($learners->isEmpty())
    <div class="lp-card lp-empty lml-empty">
        <span><x-lb-icon name="armchair" /></span>
        <b>{{ __('No history for seat :seat yet', ['seat' => $shSeat]) }}</b>
        {{ __('Past bookings appear here once a member on this seat expires, closes or is deleted.') }}
        <a href="{{ route('seats') }}" class="lp-btn lp-btn--ghost" style="margin-top:8px"><x-lb-icon name="layout-grid" />{{ __('Back to seat map') }}</a>
    </div>
    @else

    <div class="lml-bar">
        <p><b>{{ $learners->total() }}</b> {{ $learners->total() == 1 ? __('past booking on seat :seat', ['seat' => $shSeat]) : __('past bookings on seat :seat', ['seat' => $shSeat]) }}@if($learners->lastPage() > 1) · {{ __('page :current of :last', ['current' => $learners->currentPage(), 'last' => $learners->lastPage()]) }}@endif</p>
    </div>

    <div class="lml-thead lml-thead--inline" aria-hidden="true"><span>{{ __('Member') }}</span><span>{{ __('Shift · plan') }}</span><span>{{ __('Plan duration') }}</span><span>{{ __('Paid · due') }}</span><span>{{ __('Status') }}</span><span></span></div>
    <div id="learnerCardsList" class="learner-cards-list lml-grid is-active">
    @foreach($learners as $value)
    @php
        $learner_detail_id = $value->id;
        $learner_id = $value->learner_id;
        $learner = myLearner($learner_id);
        $name = $learner->name ?? __('Member');
        $planStatus = getPlanStatusDetails($value->plan_end_date);
        $transaction = learnerTransaction($learner_id, $learner_detail_id);
        $op = getLearnerOperation($learner_detail_id);
        $operation = optional($op)->operation;
        $operationDate = optional($op)->created_at;
        $pending = (float) (optional($transaction)->pending_amount ?? 0);
        $paid = (float) (optional($transaction)->paid_amount ?? 0);
        $dueDate = optional($transaction)->due_date ? date('j M Y', strtotime($transaction->due_date)) : null;
        $isNonExpiry = ((int) ($value->no_expiry ?? 0) === 1);
        $isDeleted = $operation == 'deleteSeat' && $value->deleted_at != null;
        // restore only inside the branch's restore window (Branches → "Restore", 0 = no limit)
        $canRestore = $isDeleted && restoreWindowOpen($value->deleted_at, $value->branch_id ?? null);

        if ($operation == 'closeSeat') {
            $stText = __('Closed seat on :date', ['date' => $operationDate ? date('j M Y', strtotime($operationDate)) : '']); $tone = 'gray';
        } elseif ($isDeleted) {
            $stText = __('Deleted seat on :date', ['date' => $operationDate ? date('j M Y', strtotime($operationDate)) : '']); $tone = 'bad';
        } elseif ($isNonExpiry) {
            $stText = __('Non-Expired'); $tone = 'pink';
        } else {
            $stText = !empty($value->plan_end_date) ? __('Plan ended on :date', ['date' => date('j M Y', strtotime($value->plan_end_date))]) : __('Plan ended');
            $tone = 'gray';
        }
        if ($pending > 0) $tone = 'bad';
        $tag = $isNonExpiry ? __('Non-Expired') : ($isDeleted ? __('Deleted') : ($operation == 'closeSeat' ? __('Closed') : __($planStatus['status'] ?? 'Expired')));
        $tagTone = $isNonExpiry ? 'pink' : ($isDeleted ? 'bad' : 'mut');
        $duration = !empty($value->plan_start_date) && !empty($value->plan_end_date)
            ? date('j M Y', strtotime($value->plan_start_date)) . ' → ' . date('j M Y', strtotime($value->plan_end_date))
            : (!empty($value->plan_start_date) ? __('From :date', ['date' => date('j M Y', strtotime($value->plan_start_date))]) : '—');
        $shiftCol = ['#3a81d7', '#eb881f', '#8f68cb', '#2fa37a', '#5b6b8c', '#34939f', '#bf2a82', '#1d3c86'][((int) ($value->plan_type_id ?? 0)) % 8];
        $photo = $learner->profile_picture ?? null;
    @endphp
        <article class="learner-card lml-card lml-card--inline is-{{ $tone }}" data-learner="{{ $learner_id }}">
            <div class="lml-card-top">
                <i class="lml-blink {{ $pending > 0 ? 'is-on' : '' }}" aria-hidden="true"></i>
                <span class="lml-seatno">{{ __('Seat') }} <b>{{ $shSeat }}</b></span>
                <x-lb-icon :name="$isDeleted ? 'trash' : ($operation == 'closeSeat' ? 'lock' : 'clock-3')" class="lml-top-ic" />
                <span class="lml-exp" title="{{ $stText }}">{{ $stText }}</span>
                @if($pending > 0)<span class="lml-duepill"><x-lb-icon name="indian-rupee" />{{ __(':amount due', ['amount' => $shMoney($pending)]) }}</span>@endif
            </div>

            <div class="lml-card-body">
                <div class="lml-who">
                    <a href="{{ asset($photo ?: 'public/img/student_profile.jpeg') }}" class="lml-av view-image {{ $pending > 0 ? 'is-due' : '' }}" title="{{ __('View profile photo') }}">
                        @if($photo)<img src="{{ asset($photo) }}" alt="{{ $name }}" loading="lazy" data-i="{{ $shInitials($name) }}" onerror="this.replaceWith(this.dataset.i)">@else{{ $shInitials($name) }}@endif
                    </a>
                    <div class="lml-who-t">
                        <h3><a href="{{ route('learners.show', $learner_id) }}" title="{{ $name }}">{{ $name }}</a></h3>
                        <div class="lml-uid">UID {{ $learner->learner_no ?? '—' }}
                            @if(!empty($learner?->learner_no))
                            <button type="button" class="copy-action-btn lml-copy" data-copy="{{ $learner->learner_no }}" title="{{ __('Copy UID') }}" aria-label="{{ __('Copy UID') }}"><x-lb-icon name="copy" /></button>
                            @endif
                            @if(!empty($learner?->mobile))
                            <i class="lml-uid-sep" aria-hidden="true"></i>
                            <a href="tel:+91{{ $learner->mobile }}" class="lml-tel" title="{{ __('Call') }} +91 {{ $learner->mobile }}" aria-label="{{ __('Call') }}"><x-lb-icon name="phone" /></a>
                            <button type="button" class="copy-action-btn lml-copy" data-copy="{{ $learner->mobile }}" title="{{ __('Copy mobile number') }}" aria-label="{{ __('Copy mobile number') }}"><x-lb-icon name="copy" /></button>
                            @endif
                        </div>
                    </div>
                    <span class="lml-st lml-st--{{ $tagTone }}">{{ $tag }}</span>
                </div>

                <div class="lml-chips">
                    @if(!empty($value->planType->name))<span class="lml-chip"><i class="lml-chip-dot" style="background: {{ $shiftCol }}"></i>{{ $value->planType->name }}</span>@endif
                    @if(!empty($value->plan->name))<span class="lml-chip"><x-lb-icon name="calendar-range" />{{ $value->plan->name }}</span>@endif
                    @if(optional($transaction)->locker_amount && lockerEnabled())<span class="lml-chip"><x-lb-icon name="lock" />{{ __('Locker') }} ₹{{ $transaction->locker_amount }}</span>@endif
                </div>
                <div class="lml-dur"><x-lb-icon name="calendar" /><span>{{ $duration }}</span></div>

                {{-- list layout columns (≥ 992px) --}}
                <span class="lml-col lml-col-seat">{{ $value->planType->name ?? '—' }}@if(!empty($value->plan->name))<small>{{ $value->plan->name }}</small>@endif</span>
                <span class="lml-col lml-col-till">{{ $duration }}</span>
                <span class="lml-col lml-col-fee">{{ $transaction ? $shMoney($paid) : '—' }}@if($pending > 0)<small class="is-due">{{ __(':amount due', ['amount' => $shMoney($pending)]) }}{{ $dueDate ? ' · ' . $dueDate : '' }}</small>@elseif($transaction)<small class="is-clear">{{ __('All paid') }}</small>@endif</span>
                <span class="lml-col lml-st-col"><span class="lml-st lml-st--{{ $tagTone }}">{{ $tag }}</span></span>

                <div class="lml-money">
                    <div class="lml-paid">
                        <small>{{ __('Paid') }}</small>
                        <b>{{ $transaction ? $shMoney($paid) : '—' }}</b>
                    </div>
                    @if($pending > 0)
                    <div class="lml-due is-due">
                        <small>{{ __('Due') }} @if($dueDate)· {{ $dueDate }}@endif</small>
                        <b>{{ $shMoney($pending) }}</b>
                    </div>
                    @else
                    <div class="lml-due is-clear"><small>{{ __('Balance') }}</small><b>{{ $transaction ? __('All paid') : '—' }}</b></div>
                    @endif
                </div>
            </div>

            <div class="lml-card-act">
                @if($pending > 0)
                <a href="javascript:void(0)" data-id="{{ $learner_id }}" data-learnerDetail="{{ $learner_detail_id }}" class="lp-btn settlement-learner lml-collect"><x-lb-icon name="indian-rupee" /><span><em>{{ __('Collect') }} </em>{{ $shMoney($pending) }}</span></a>
                @else
                <a href="{{ route('learners.show', $learner_id) }}" class="lp-btn lp-btn--ghost lml-viewbtn"><x-lb-icon name="eye" /><span>{{ __('View details') }}</span></a>
                @endif
                @if(optional($transaction)->id)
                <form action="{{ route('learner.receipt.download') }}" method="POST" enctype="multipart/form-data" target="_blank" class="lml-rcpt2">
                    @csrf
                    <input type="hidden" name="learner_id" value="{{ $learner_id }}">
                    <input type="hidden" name="id" value="{{ $transaction->id }}">
                    <input type="hidden" name="learner_detail_id" value="{{ $learner_detail_id }}">
                    <input type="hidden" name="type" value="learner">
                    <button type="submit" class="lp-btn lp-btn--ghost noLoader" title="{{ __('Print receipt') }}" aria-label="{{ __('Print receipt') }}"><x-lb-icon name="printer" /><span>{{ __('Receipt') }}</span></button>
                </form>
                @endif
            </div>

            {{-- actions: upper bar in list view, rows under the card in card view --}}
            <div class="lml-ai mobile-actions-scroll">
                @can('has-permission', 'View Seat')
                <div class="mobile-action-item">
                    <a href="{{ route('learners.show', $learner_id) }}" class="action-btn" title="{{ __('View booking details') }}"><i class="fas fa-eye"></i></a>
                    <span class="mobile-action-label">{{ __('View') }}</span>
                </div>
                @endcan
                @if(!$isDeleted)
                @can('has-permission', 'Reactive Seat')
                <div class="mobile-action-item">
                    <a href="{{ route('learners.reactive', $learner_id) }}" class="action-btn" title="{{ __('Reactivate learner') }}"><i class="fa-solid fa-arrows-rotate"></i></a>
                    <span class="mobile-action-label">{{ __('Reactivate') }}</span>
                </div>
                @endcan
                @endif
                @if(!empty($learner?->mobile))
                <div class="mobile-action-item">
                    <a href="https://wa.me/91{{ $learner->mobile }}" target="_blank" rel="noopener" class="action-btn noLoader" title="{{ __('WhatsApp') }}"><x-lb-brand name="whatsapp" /></a>
                    <span class="mobile-action-label">{{ __('WhatsApp') }}</span>
                </div>
                @endif
                @if($canRestore)
                <div class="mobile-action-item">
                    <a href="#" data-id="{{ $learner_id }}" data-learnerDetail="{{ $learner_detail_id }}" data-seat="{{ $value->seat_no }}" class="action-btn restore-customer" title="{{ __('Restore learner') }}"><x-lb-icon name="rotate-ccw" /></a>
                    <span class="mobile-action-label">{{ __('Restore') }}</span>
                </div>
                @endif
            </div>
        </article>
    @endforeach
    </div>

    @include('learner.partials.lml-pages', ['p' => $learners->appends(request()->all())])
    @endif
    </div>
</div>

@include('learner.partials.lml-page-script')
@endsection
