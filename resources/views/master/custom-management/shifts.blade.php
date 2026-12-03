@include('master.custom-management._toolbar', [
    'heading' => __('Shifts'),
    'hint' => __('Operating hours: :n hrs. Shift timings must fit inside the library hours.', ['n' => $branchHour->hour ?? 0]),
    'listable' => $branchId && $cmPlanTypes->isNotEmpty(),
    'modal' => $branchId ? 'shift' : null,
    'canAdd' => auth()->user()->can('has-permission', 'Add Plan Type Master'),
    'addLabel' => __('Add Shift'),
])

@if(!$branchId)
    @include('master.custom-management._no-branch', ['text' => __('Shifts are branch-specific.')])
@elseif($cmPlanTypes->isEmpty())
    @include('master.custom-management._empty', ['icon' => 'fa-clock', 'heading' => __('No shifts added yet'), 'text' => __('Add shifts like Full Day, First Half or a custom slot.')])
@else
    <div class="cm-items">
        @foreach($cmPlanTypes as $shift)
            @php
                $start = $shift->start_time ? \Carbon\Carbon::parse($shift->start_time)->format('h:i A') : '—';
                $end = $shift->end_time ? \Carbon\Carbon::parse($shift->end_time)->format('h:i A') : '—';
            @endphp
            @include('master.custom-management._item', [
                'icon' => 'fa-clock', 'tone' => 'amber',
                'heading' => $shift->name,
                'subheading' => ($shift->isAnyTime() ? __('Library hours') : $start . ' – ' . $end) . match ($shift->booking_mode) {
                    'duration' => ' · ' . __('time at booking'),
                    'free' => ' · ' . __('time & price at booking'),
                    'flexible' => ' · ' . __('flexible, general seat'),
                    default => '',
                },
                'meta' => [__('Duration') => __(':n hrs', ['n' => $shift->slot_hours]), __('Learners') => (int) $shift->active_learners_count],
                'inactive' => (bool) $shift->deleted_at, 'locked' => $shift->active_learners_count > 0,
                'modal' => 'shift', 'table' => 'PlanType', 'id' => $shift->id,
                'record' => [
                    'id' => $shift->id,
                    'day_type_id' => $shift->day_type_id,
                    'custom_plan_type' => (int) $shift->day_type_id === 0 ? $shift->name : '',
                    'start_time' => $shift->start_time === '24:00' ? '00:00' : substr((string) $shift->start_time, 0, 5),
                    'end_time' => $shift->end_time === '24:00' ? '00:00' : substr((string) $shift->end_time, 0, 5),
                    'slot_hours' => $shift->slot_hours,
                    'booking_mode' => $shift->booking_mode ?: 'fixed',
                    'duration_hours' => in_array($shift->booking_mode, ['duration', 'flexible'], true) ? $shift->slot_hours : '',
                ],
            ])
        @endforeach
    </div>
    @include('master.custom-management._no-results')
@endif
