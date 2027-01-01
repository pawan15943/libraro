{{-- Contact inquiries list (used by routes "inquiry" and "inquery.list") --}}
@php $thisWeek = $data->filter(fn ($d) => $d->created_at && $d->created_at->gte(now()->subDays(7)))->count(); @endphp
<x-admin.page-head title="Inquiries" subtitle="Messages sent from the website's contact form."
    :crumbs="['Dashboard' => route('home'), 'Inquiries' => url()->current()]" />

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="message-square" /></span><div><p class="ax-caption">All inquiries</p><p class="ax-strip__val" data-ax-count="{{ $data->count() }}">{{ $data->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="sparkles" /></span><div><p class="ax-caption">Last 7 days</p><p class="ax-strip__val" data-ax-count="{{ $thisWeek }}">{{ $thisWeek }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="clock" /></span><div><p class="ax-caption">Latest</p><p class="ax-strip__val" style="font-size:14px">{{ optional(optional($data->sortByDesc('created_at')->first())->created_at)->diffForHumans() ?? '—' }}</p></div></div>
    </div>

    <x-admin.table-card id="tblInq" search="Search name, mobile, e-mail or message…" :total="$data->count()">
        <table class="ax-table" data-stack-sm id="tblInq" data-ax-table data-per-page="15" data-hide-sm="2 4">
            <thead>
                <tr>
                    <th data-sort="text">Name</th>
                    <th>Contact</th>
                    <th>Message</th>
                    <th data-sort="date">Received</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data->sortByDesc('created_at') as $value)
                    <tr>
                        <td>
                            <div class="ax-cell">
                                <x-admin.avatar :name="$value->full_name" tone="soft" size="lg" />
                                <div><p class="ax-name">{{ $value->full_name }}</p><p class="ax-sub">{{ $value->email }}</p></div>
                            </div>
                        </td>
                        <td><a class="ax-link" href="tel:{{ $value->mobile_number }}">{{ $value->mobile_number }}</a></td>
                        <td class="ax-col-msg">
                            <details class="ax-msg">
                                <summary><span class="ax-clamp">{{ $value->message }}</span></summary>
                                <p>{{ $value->message }}</p>
                            </details>
                        </td>
                        <td data-v="{{ optional($value->created_at)->toIso8601String() }}">
                            <span class="ax-small" style="color:var(--ax-ink-2)">{{ optional($value->created_at)->format('d M Y, h:i A') }}</span>
                        </td>
                        <td class="is-right">
                            <div class="ax-actions">
                                <x-admin.button variant="ghost" size="sm" icon="phone" href="tel:{{ $value->mobile_number }}" title="Call" aria-label="Call {{ $value->full_name }}" />
                                <x-admin.button variant="ghost" size="sm" icon="mail" href="mailto:{{ $value->email }}" title="Reply by e-mail" aria-label="E-mail {{ $value->full_name }}" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="ax-empty-row"><td colspan="5"><x-admin.empty icon="message-square" title="No inquiries yet" text="Messages from the website's contact form will show up here." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-card>
</div>

@push('styles')
<style>
    .ax-msg summary{list-style:none;cursor:pointer;color:var(--ax-ink-2)}
    .ax-msg summary::-webkit-details-marker{display:none}
    .ax-msg[open] summary{display:none}
    .ax-msg p{margin:0;white-space:pre-line;color:var(--ax-ink-2)}
    .ax-msg summary:hover{color:var(--ax-navy)}
</style>
@endpush
