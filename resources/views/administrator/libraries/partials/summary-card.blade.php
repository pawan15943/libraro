{{-- Hub: each branch's seats, operating hours, foundation day and floors (read-only).
     Needs: $branches, $hoursByBranch, $floorsByBranch, $deleted --}}
<x-admin.card id="summary" title="Seats, hours & floors" subtitle="Total seats, opening hours, foundation day and floors of each branch." icon="armchair" icon-tone="green" :flush="true">
    @forelse($branches as $i => $b)
        @php
            $axHour = $hoursByBranch->get($b->id);
            $axBranchFloors = $floorsByBranch->get($b->id, collect());
            $axSeatCount = (int) ($axHour->seats ?? 0);
            $axHrs = (int) ($axHour->hour ?? 0);
            // hour.open_time exists only in some databases (no migration adds it, nothing writes it): read it safely
            $axOpenRaw = $axHour->open_time ?? null;
            try { $axOpen = $axHrs && $axOpenRaw ? \Carbon\Carbon::parse($axOpenRaw) : null; } catch (\Throwable $e) { $axOpen = null; }
            $axOnFloors = (int) $axBranchFloors->sum('total_seats');
            try { $axFounded = $b->founder_day ? \Carbon\Carbon::parse($b->founder_day)->format('d M Y') : null; } catch (\Throwable $e) { $axFounded = $b->founder_day; }
            $axDays = collect(explode(',', (string) $b->working_days))->map(fn ($d) => trim($d))->filter()->unique();
        @endphp
        <div class="ax-shifts__branch">
            <div class="ax-shifts__head">
                <div class="ax-min0">
                    <p class="ax-name">{{ $b->display_name ?: $b->name }}</p>
                    <p class="ax-sub">{{ $axBranchFloors->count() }} {{ $axBranchFloors->count() === 1 ? 'floor' : 'floors' }} · Branch {{ $i + 1 }}</p>
                </div>
                @unless($deleted)
                    @can('has-permission', 'edit-branches')<x-admin.button variant="secondary" size="sm" icon="pencil" :href="route('library.branch.seatHour', $b->id)" title="Edit seats, hours and floors" style="flex:none">Edit</x-admin.button>@endcan
                @endunless
            </div>
            <dl class="ax-kv ax-kv--sum">
                <div><dt>Total seats</dt><dd>@if($axSeatCount)<b>{{ number_format($axSeatCount) }}</b>@else<span class="ax-muted">Not added yet</span>@endif</dd></div>
                <div><dt>Operating hours</dt><dd>
                    @if(! $axHrs)<span class="ax-muted">Not added yet</span>
                    @elseif($axHrs >= 24)<b>Open 24 hours</b>
                    @else<b>{{ $axHrs }} hours a day</b>@if($axOpen)<span>{{ $axOpen->format('g:i A') }} – {{ $axOpen->copy()->addHours($axHrs)->format('g:i A') }}</span>@endif
                    @endif</dd></div>
                <div><dt>Foundation day</dt><dd>@if($axFounded)<b>{{ $axFounded }}</b>@else<span class="ax-muted">Not added yet</span>@endif</dd></div>
                <div><dt>Working days</dt><dd>@if($axDays->count() === 7)<b>All 7 days</b>@elseif($axDays->isNotEmpty())<b>{{ $axDays->map(fn ($d) => mb_substr($d, 0, 3))->implode(', ') }}</b>@else<span class="ax-muted">Not added yet</span>@endif</dd></div>
            </dl>
            @if($axBranchFloors->isEmpty())
                <p class="ax-small ax-shifts__none" style="padding-top:0">No floors added for this branch yet.</p>
            @else
                <div class="ax-table-wrap">
                    <table class="ax-table ax-table--dense" data-stack-sm>
                        <thead><tr><th>Floor</th><th>Seat numbers</th><th class="is-right">Seats</th></tr></thead>
                        <tbody>
                            @foreach($axBranchFloors as $f)
                                <tr>
                                    <td data-label="Floor"><p class="ax-line"><b>{{ $f->name ?: 'Floor ' . $f->floor_no }}</b></p></td>
                                    <td data-label="Seat numbers">{{ $f->from_seat }} – {{ $f->to_seat }}</td>
                                    <td data-label="Seats" class="is-right">{{ number_format($f->total_seats) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($axSeatCount > $axOnFloors)<p class="ax-small ax-shifts__none">{{ $axSeatCount - $axOnFloors }} of {{ $axSeatCount }} seats are not on any floor yet.</p>@endif
            @endif
        </div>
    @empty
        <x-admin.empty icon="armchair" title="No branches yet" text="Seats, hours and floors are set per branch." />
    @endforelse
</x-admin.card>
