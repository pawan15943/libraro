{{-- One editable shift. $i = index (or __I__ in the template), $row = PlanType or null. Field names match
     LibraryAdminController::saveBranchPlanTypes (plan_types[i][...]). Locked = active learners on it: type and time stay, name and price can change. --}}
@php
    $locked = $row && ($row->active_learners_count ?? 0) > 0;
    $dt = $row ? (string) $row->day_type_id : '';
    $price = $row ? optional($row->price ?? null)->price : null;
    $n = "plan_types[$i]";
@endphp
<div class="ax-shift{{ $locked ? ' is-locked' : '' }}" data-shift>
    <div class="ax-shift__head">
        <span class="ax-shift__no" data-shift-no>Shift</span>
        @if($locked)
            <x-admin.badge tone="amber" icon="lock">{{ $row->active_learners_count }} active {{ $row->active_learners_count == 1 ? 'learner' : 'learners' }} · time locked</x-admin.badge>
        @endif
        <button type="button" class="ax-iconbtn ax-iconbtn--sm ax-shift__rm" data-shift-remove @if($locked) disabled title="Cannot remove: active learners are on this shift" @else title="Remove shift" @endif aria-label="Remove shift"><x-admin.icon name="trash-2" /></button>
    </div>
    <input type="hidden" name="{{ $n }}[plan_type_id]" value="{{ $row->id ?? '' }}">
    @if($locked)
        {{-- a disabled select is not submitted, so the type travels in a hidden twin --}}
        <input type="hidden" name="{{ $n }}[day_type_id]" value="{{ $row->day_type_id }}">
    @endif
    <div class="ax-fgrid">
        <div class="ax-field">
            <label class="ax-label">Shift type <span class="ax-req">*</span></label>
            <select class="ax-select" name="{{ $n }}[day_type_id]" data-f="type" @disabled($locked)>
                <option value="">Select</option>
                @foreach(['1' => 'Full Day', '2' => 'First Half', '3' => 'Second Half', '8' => 'All Day', '9' => 'Full Night', '0' => 'Custom name', '10' => 'Reserved', '11' => 'VIP'] as $v => $l)
                    <option value="{{ $v }}" @selected($dt === (string) $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="ax-field" data-custom-wrap @if($dt !== '0') hidden @endif>
            <label class="ax-label">Custom name <span class="ax-req">*</span></label>
            <input type="text" class="ax-input" maxlength="100" name="{{ $n }}[custom_plan_type]" data-f="custom" value="{{ $dt === '0' ? $row->name : '' }}" placeholder="e.g. Morning batch" @disabled($dt !== '0')>
        </div>
        <div class="ax-field">
            <label class="ax-label">Start time <span class="ax-req">*</span></label>
            <input type="time" class="ax-input" name="{{ $n }}[start_time]" data-f="start" value="{{ $row ? str_replace('24:00', '00:00', substr((string) $row->start_time, 0, 5)) : '' }}" @readonly($locked)>
        </div>
        <div class="ax-field">
            <label class="ax-label">End time <span class="ax-req">*</span></label>
            <input type="time" class="ax-input" name="{{ $n }}[end_time]" data-f="end" value="{{ $row ? str_replace('24:00', '00:00', substr((string) $row->end_time, 0, 5)) : '' }}" @readonly($locked)>
        </div>
        <div class="ax-field">
            <label class="ax-label">Hours</label>
            <div class="ax-suffix">
                <input type="text" class="ax-input" name="{{ $n }}[slot_hours]" data-f="hours" value="{{ $row->slot_hours ?? '' }}" readonly tabindex="-1">
                <span class="ax-suffix__u">hours</span>
            </div>
        </div>
        <div class="ax-field">
            <label class="ax-label">1-month price <span class="ax-req">*</span></label>
            <div class="ax-suffix">
                <input type="number" min="0" step="0.01" class="ax-input" name="{{ $n }}[price]" data-f="price" value="{{ $price !== null ? (float) $price : '' }}">
                <span class="ax-suffix__u">₹ / month</span>
            </div>
        </div>
    </div>
</div>
