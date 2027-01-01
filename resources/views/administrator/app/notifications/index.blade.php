@extends('layouts.admin')

@section('title', 'Notifications')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    use App\Http\Controllers\Admin\AppNotificationController as N;
    $states = ['live' => ['Live', 'green'], 'scheduled' => ['Scheduled', 'blue'], 'ended' => ['Ended', 'neutral'], 'off' => ['Inactive', 'amber']];
    $liveCount = $batches->where('state', 'live')->count();
    $sent = $batches->sum('total_recipients');
    $read = $batches->sum('read_count');
    $readPct = $sent ? round($read * 100 / $sent) : 0;
@endphp

<x-admin.page-head title="Notifications" subtitle="Notices for library owners, learners and website visitors. They show in the apps and on the web between their dates."
    :crumbs="['Dashboard' => route('home'), 'App Management' => route('admin.app.settings'), 'Notifications' => route('admin.notifications.index')]">
    <x-slot:actions>
        @can('has-permission', 'send-notifications')<x-admin.button icon="plus" :href="route('create.notification')">New notification</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="bell" /></span>
            <div><p class="ax-caption">Sent</p><p class="ax-strip__val" data-ax-count="{{ $batches->count() }}">{{ $batches->count() }}</p><p class="ax-small" style="font-size:12px;line-height:16px">{{ number_format($sent) }} deliveries</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="circle-check" /></span>
            <div><p class="ax-caption">Live now</p><p class="ax-strip__val" data-ax-count="{{ $liveCount }}">{{ $liveCount }}</p><p class="ax-small" style="font-size:12px;line-height:16px">active and in date</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="eye" /></span>
            <div><p class="ax-caption">Read</p><p class="ax-strip__val">{{ $readPct }}%</p><p class="ax-small" style="font-size:12px;line-height:16px">{{ number_format($read) }} of {{ number_format($sent) }}</p></div>
        </div>
    </div>

    <x-admin.table-card id="tblNotif" search="Search title or message…" :total="$batches->count()">
        <x-slot:filters>
            <select class="ax-select ax-input--sm" style="width:auto;border-radius:999px" data-ax-filter="#tblNotif" data-col="aud" aria-label="Audience">
                <option value="">All audiences</option>
                @foreach(N::AUDIENCES as $k => [$label]) <option value="{{ $k }}">{{ $label }}</option> @endforeach
            </select>
            <select class="ax-select ax-input--sm" style="width:auto;border-radius:999px" data-ax-filter="#tblNotif" data-col="state" aria-label="Status">
                <option value="">All status</option>
                @foreach($states as $k => [$label]) <option value="{{ $k }}">{{ $label }}</option> @endforeach
            </select>
        </x-slot:filters>
        <table class="ax-table" data-stack-sm id="tblNotif" data-ax-table data-per-page="15">
            <thead>
                <tr>
                    <th data-sort="text">Notification</th>
                    <th>Sent to</th>
                    <th data-sort="date">Shows</th>
                    <th data-sort="num">Read</th>
                    <th>Status</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $b)
                    @php
                        $p = $b->payload;
                        [$tLabel, $tIcon, $tTone] = N::TYPES[$p['notification_type'] ?? ''] ?? [ucfirst($p['notification_type'] ?? 'General'), 'bell', 'navy'];
                        [$aLabel, $aIcon] = N::AUDIENCES[$b->guard] ?? [ucfirst((string) $b->guard), 'users', []];
                        $total = $audienceTotals[$b->guard] ?? 0;
                        $pct = $b->total_recipients ? round($b->read_count * 100 / $b->total_recipients) : 0;
                        [$sLabel, $sTone] = $states[$b->state];
                    @endphp
                    <tr data-aud="{{ $b->guard }}" data-state="{{ $b->state }}">
                        <td>
                            <div class="ax-cell">
                                <span class="ax-tile ax-tile--sm ax-tone-{{ $tTone }}"><x-admin.icon :name="$tIcon" /></span>
                                <div style="min-width:0">
                                    <p class="ax-ttl">{{ $p['title'] ?? 'Untitled' }}</p>
                                    <p class="ax-small ax-clamp1">{{ \Illuminate\Support\Str::limit($p['description'] ?? '', 90) }}</p>
                                    <span class="ax-small" style="font-size:12px">{{ $tLabel }} · sent {{ \Carbon\Carbon::parse($b->created_at)->format('d M Y') }}</span>
                                </div>
                            </div>
                        </td>
                        <td data-label="Sent to">
                            <x-admin.badge tone="navy" :icon="$aIcon">{{ $aLabel }}</x-admin.badge>
                            <p class="ax-small" style="margin-top:4px">@if($b->guard === 'web')Every website visitor @else{{ $total && $b->total_recipients >= $total ? 'All · ' : '' }}{{ number_format($b->total_recipients) }} {{ $b->total_recipients == 1 ? 'person' : 'people' }} · app &amp; web @endif</p>
                        </td>
                        <td data-label="Shows" data-v="{{ $b->start_date }}">
                            <span class="ax-small" style="color:var(--ax-ink-2);white-space:nowrap">{{ \Carbon\Carbon::parse($b->start_date)->format('d M') }} – {{ \Carbon\Carbon::parse($b->end_date)->format('d M Y') }}</span>
                        </td>
                        <td data-label="Read" data-v="{{ $pct }}" style="min-width:120px">
                            <span class="ax-small" style="color:var(--ax-ink-2)">{{ number_format($b->read_count) }} / {{ number_format($b->total_recipients) }} · {{ $pct }}%</span>
                            <x-admin.progress :value="$pct" thin style="margin-top:6px" />
                        </td>
                        <td><x-admin.badge :tone="$sTone" dot>{{ $sLabel }}</x-admin.badge></td>
                        <td class="is-right">
                            <div class="ax-actions">
                                @can('has-permission', 'edit-notifications')<x-admin.button variant="ghost" size="sm" icon="pencil" :href="route('notifications.edit', $b->batch_id)" title="Edit" aria-label="Edit notification" />@endcan
                                @can('has-permission', 'delete-notifications')<form method="POST" action="{{ route('notifications.destroy', $b->batch_id) }}"
                                      data-ax-confirm="It is removed from the app for all {{ number_format($b->total_recipients) }} recipients. This cannot be undone." data-ax-confirm-title="Delete this notification?">
                                    @csrf @method('DELETE')
                                    <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete notification" />
                                </form>@endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="ax-empty-row"><td colspan="6">
                        <x-admin.empty icon="bell" title="No notifications sent yet" text="Send an update, offer or maintenance notice to library owners, learners or the website.">
                            @can('has-permission', 'send-notifications')<x-admin.button size="sm" icon="plus" :href="route('create.notification')">New notification</x-admin.button>@endcan
                        </x-admin.empty>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-card>
</div>
@endsection
