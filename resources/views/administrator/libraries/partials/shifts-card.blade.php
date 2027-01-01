{{-- Hub: library plans + each branch's shifts (plan types) with the monthly price.
     Needs: $library, $branches, $libraryPlans, $shiftsByBranch, $monthlyPrices, $advancedShifts, $deleted --}}
@php
    $axTime = function ($t) {
        if (! $t) return null;
        try { return \Carbon\Carbon::createFromFormat(strlen($t) > 5 ? 'H:i:s' : 'H:i', $t)->format('g:i A'); } catch (\Throwable $e) { return $t; }
    };
    $axFirstBranch = $branches->first();
    $axPlanLabel = fn ($p) => $p->type === 'CUSTOM' ? $p->name : trim($p->plan_id . ' ' . ucfirst(strtolower((string) $p->type)) . ((int) $p->plan_id > 1 ? 's' : ''));
@endphp
<x-admin.card id="shifts" title="Shifts & plans" subtitle="Plans the library sells and the shifts of each branch, with the 1-month price." icon="clock" icon-tone="teal" :flush="true">
    @if($axFirstBranch && ! $deleted)
        <x-slot:actions>@can('has-permission', 'manage-branch-plans')<x-admin.button variant="secondary" size="sm" icon="layers" :href="route('library.branch.plans', $axFirstBranch->id)">Edit plans</x-admin.button>@endcan</x-slot:actions>
    @endif

    <div class="ax-shifts__plans">
        <p class="ax-caption">Plans · shared by all branches</p>
        <div class="ax-chips">
            @forelse($libraryPlans as $p)
                <span class="ax-chip{{ $p->type === 'CUSTOM' ? ' ax-chip--soft' : '' }}">{{ $axPlanLabel($p) }}</span>
            @empty
                <span class="ax-small">No plans yet.</span>
            @endforelse
        </div>
    </div>

    @if($branches->isEmpty())
        <x-admin.empty icon="clock" title="No branches yet" text="Shifts are set per branch." />
    @else
        @foreach($branches as $i => $b)
            @php $axShifts = $shiftsByBranch->get((string) $b->id, collect()); @endphp
            <div class="ax-shifts__branch">
                <div class="ax-shifts__head">
                    <div class="ax-min0">
                        <p class="ax-name">{{ $b->display_name ?: $b->name }}</p>
                        <p class="ax-sub">{{ $axShifts->count() }} {{ $axShifts->count() === 1 ? 'shift' : 'shifts' }} · Branch {{ $i + 1 }}</p>
                    </div>
                    @unless($deleted)
                        @can('has-permission', 'manage-branch-plans')<x-admin.button variant="secondary" size="sm" icon="pencil" :href="route('library.branch.plantypes', $b->id)">Edit shifts</x-admin.button>@endcan
                    @endunless
                </div>
                @if($axShifts->isEmpty())
                    <p class="ax-small ax-shifts__none">No shifts set up for this branch yet.</p>
                @else
                    <div class="ax-table-wrap">
                        <table class="ax-table ax-table--dense" data-stack-sm>
                            <thead><tr><th>Shift</th><th>Time</th><th>Hours</th><th class="is-right">1-month price</th></tr></thead>
                            <tbody>
                                @foreach($axShifts as $s)
                                    @php $axAdv = in_array((int) $s->id, $advancedShifts, true); @endphp
                                    <tr>
                                        <td data-label="Shift"><p class="ax-line"><b>{{ $s->name }}</b>
                                            @if($axAdv)<x-admin.badge tone="blue" title="Made by the advanced-shift feature — shown read-only">Advanced</x-admin.badge>@endif</p></td>
                                        <td data-label="Time"><p class="ax-line" style="white-space:nowrap">
                                            @if($s->start_time){{ $axTime($s->start_time) }} – {{ $axTime($s->end_time) }}@else — @endif
                                            @if(! empty($s->start_time_2))<br>{{ $axTime($s->start_time_2) }} – {{ $axTime($s->end_time_2) }}@endif</p></td>
                                        <td data-label="Hours">{{ $s->slot_hours !== null && $s->slot_hours !== '' ? rtrim(rtrim(number_format((float) $s->slot_hours, 2, '.', ''), '0'), '.') . ' h' : '—' }}</td>
                                        <td data-label="1-month price" class="is-right">{{ isset($monthlyPrices[$s->id]) ? '₹' . number_format((float) $monthlyPrices[$s->id]) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    @endif
</x-admin.card>
