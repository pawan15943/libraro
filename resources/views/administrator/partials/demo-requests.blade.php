{{-- Demo requests list (used by routes "demo" and "demo.list") --}}
@php
    $today = \Carbon\Carbon::today();
    $upcoming = $data->filter(fn ($d) => ($t = strtotime((string) $d->preferred_date)) && $t >= $today->timestamp)->count();
    $thisWeek = $data->filter(fn ($d) => $d->created_at && $d->created_at->gte(now()->subDays(7)))->count();
@endphp
<x-admin.page-head title="Demo requests" subtitle="People who asked for a live demo of Libraro from the website."
    :crumbs="['Dashboard' => route('home'), 'Demo requests' => url()->current()]" />

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="calendar-clock" /></span><div><p class="ax-caption">All requests</p><p class="ax-strip__val" data-ax-count="{{ $data->count() }}">{{ $data->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="calendar" /></span><div><p class="ax-caption">Upcoming demos</p><p class="ax-strip__val" data-ax-count="{{ $upcoming }}">{{ $upcoming }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="sparkles" /></span><div><p class="ax-caption">Last 7 days</p><p class="ax-strip__val" data-ax-count="{{ $thisWeek }}">{{ $thisWeek }}</p></div></div>
    </div>

    <x-admin.table-card id="tblDemo" search="Search name, mobile or e-mail…" :total="$data->count()">
        <table class="ax-table" data-stack-sm id="tblDemo" data-ax-table data-per-page="15" data-hide-sm="2 4">
            <thead>
                <tr>
                    <th data-sort="text">Name</th>
                    <th>Contact</th>
                    <th data-sort="date">Preferred slot</th>
                    <th data-sort="date">Requested</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data->sortByDesc('created_at') as $value)
                    @php
                        $pt = strtotime((string) $value->preferred_date);
                        $isUpcoming = $pt && $pt >= $today->timestamp;
                    @endphp
                    <tr>
                        <td>
                            <div class="ax-cell">
                                <x-admin.avatar :name="$value->full_name" tone="soft" size="lg" />
                                <div><p class="ax-name">{{ $value->full_name }}</p><p class="ax-sub">{{ $value->email }}</p></div>
                            </div>
                        </td>
                        <td><a class="ax-link" href="tel:{{ $value->mobile_number }}">{{ $value->mobile_number }}</a></td>
                        <td data-v="{{ $pt ? date('c', $pt) : '' }}">
                            <div class="ax-row" style="gap:8px">
                                <span style="color:var(--ax-ink);font-weight:600">{{ $pt ? date('d M Y', $pt) : $value->preferred_date }}</span>
                                @if($value->preferred_time)<span class="ax-small">{{ $value->preferred_time }}</span>@endif
                                @if($isUpcoming)<x-admin.badge tone="teal" dot>Upcoming</x-admin.badge>@endif
                            </div>
                        </td>
                        <td data-v="{{ optional($value->created_at)->toIso8601String() }}">
                            <span class="ax-small" style="color:var(--ax-ink-2)" title="{{ $value->created_at }}">{{ optional($value->created_at)->format('d M Y, h:i A') }}</span>
                        </td>
                        <td class="is-right">
                            <div class="ax-actions">
                                <x-admin.button variant="ghost" size="sm" icon="phone" href="tel:{{ $value->mobile_number }}" title="Call" aria-label="Call {{ $value->full_name }}" />
                                <x-admin.button variant="ghost" size="sm" icon="mail" href="mailto:{{ $value->email }}" title="E-mail" aria-label="E-mail {{ $value->full_name }}" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="ax-empty-row"><td colspan="5"><x-admin.empty icon="calendar-clock" title="No demo requests yet" text="Requests from the website's “Book a demo” form will show up here." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-card>
</div>
