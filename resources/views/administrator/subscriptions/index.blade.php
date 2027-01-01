@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php
    $durations = ['monthly_fees' => ['1 month', 1], 'three_monthly_fees' => ['3 months', 3], 'six_monthly_fees' => ['6 months', 6], 'yearly_fees' => ['1 year', 12], 'two_yearly_fees' => ['2 years', 24]];
    $money = fn ($v) => '₹' . number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
    $active = $subscriptions->getCollection()->whereNull('deleted_at');
    $canManage = collect(['edit-subscriptions', 'delete-subscriptions'])->contains(fn ($p) => Gate::allows('has-permission', [$p]));
@endphp

<x-admin.page-head title="Subscription plans" subtitle="Plans libraries buy from Libraro — prices for each duration, limits and the features they unlock."
    :crumbs="['Dashboard' => route('home'), 'Subscription plans' => route('admin.subscriptions')]">
    <x-slot:actions>
        @if(Route::has('permissions'))
            @can('has-permission', 'manage-permissions')<x-admin.button variant="secondary" icon="shield-check" :href="route('permissions')">Permissions</x-admin.button>@endcan
        @endif
        @can('has-permission', 'add-subscriptions')<x-admin.button icon="plus" :href="route('admin.subscriptions.create')">Add plan</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="crown" /></span><div><p class="ax-caption">Active plans</p><p class="ax-strip__val">{{ $active->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="building-2" /></span><div><p class="ax-caption">Libraries on a plan</p><p class="ax-strip__val">{{ (int) $libraryCounts->sum() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="receipt" /></span><div><p class="ax-caption">Payments</p><p class="ax-strip__val">{{ (int) $paymentCounts->sum() }}</p></div></div>
    </div>

    <form method="GET" action="{{ route('admin.subscriptions') }}" class="ax-row" style="gap:8px">
        <div class="ax-input-wrap" style="flex:1;max-width:360px">
            <x-admin.icon name="search" />
            <input type="search" name="search" class="ax-input" value="{{ request('search') }}" placeholder="Search plans">
        </div>
        <x-admin.button type="submit" variant="secondary">Search</x-admin.button>
        @if(request()->filled('search'))<x-admin.button variant="ghost" :href="route('admin.subscriptions')">Clear</x-admin.button>@endif
    </form>

    @if($subscriptions->isEmpty())
        <div class="ax-card"><x-admin.empty icon="crown" title="No plans found" text="Add the first subscription plan.">
            @can('has-permission', 'add-subscriptions')<x-admin.button size="sm" icon="plus" :href="route('admin.subscriptions.create')">Add plan</x-admin.button>@endcan
        </x-admin.empty></div>
    @else
        <div class="ax-plangrid">
            @foreach($subscriptions as $sub)
                @php
                    $inactive = (bool) $sub->deleted_at;
                    $libs = (int) ($libraryCounts[$sub->id] ?? 0);
                    $pays = (int) ($paymentCounts[$sub->id] ?? 0);
                    $used = $libs || $pays;
                    $monthly = (float) $sub->monthly_fees;
                @endphp
                <article class="ax-card ax-plan{{ $inactive ? ' is-inactive' : '' }}">
                    <div class="ax-plan__head">
                        <span class="ax-tile ax-tone-{{ $inactive ? 'navy' : 'amber' }}"><x-admin.icon name="crown" /></span>
                        <div class="ax-min0" style="flex:1">
                            <p class="ax-plan__name">{{ $sub->name }}</p>
                            <p class="ax-sub">#{{ $sub->id }} · {{ $libs }} {{ $libs === 1 ? 'library' : 'libraries' }} · {{ $pays }} {{ $pays === 1 ? 'payment' : 'payments' }}</p>
                        </div>
                        @if($inactive)<x-admin.badge tone="neutral" dot>Inactive</x-admin.badge>@else<x-admin.badge tone="green" dot>Active</x-admin.badge>@endif
                    </div>
                    @if($sub->plan_description)<p class="ax-plan__desc">{{ $sub->plan_description }}</p>@endif

                    <div class="ax-plan__price"><span>{{ $money($monthly) }}</span><small>/ month</small></div>

                    <dl class="ax-plan__ladder">
                        @foreach($durations as $col => [$label, $months])
                            @php $fee = (float) $sub->{$col}; $save = ($months > 1 && $monthly > 0 && $fee > 0) ? round(100 - $fee / ($monthly * $months) * 100) : 0; @endphp
                            <div class="{{ $fee > 0 ? '' : 'is-off' }}">
                                <dt>{{ $label }}</dt>
                                <dd>{{ $fee > 0 ? $money($fee) : 'Not offered' }}@if($save > 0)<span class="ax-plan__save">−{{ $save }}%</span>@endif</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="ax-plan__facts">
                        <span><x-admin.icon name="armchair" size="sm" />{{ $sub->max_seats ?: 'Unlimited' }} seats</span>
                        <span><x-admin.icon name="building-2" size="sm" />{{ $sub->max_branches ?: 'Unlimited' }} {{ (int) $sub->max_branches === 1 ? 'branch' : 'branches' }}</span>
                        <span><x-admin.icon name="shield-check" size="sm" />{{ $sub->permissions->count() }} features</span>
                    </div>

                    @if($canManage)
                    <div class="ax-plan__foot">
                        @can('has-permission', 'edit-subscriptions')<x-admin.button variant="secondary" size="sm" icon="pencil" :href="route('subscriptions.edit', $sub->id)">Edit</x-admin.button>@endcan
                        @can('has-permission', 'edit-subscriptions')<form method="POST" action="{{ route('subscriptions.toggle-status', $sub->id) }}"
                              data-ax-confirm-title="{{ $inactive ? 'Activate ' . $sub->name . '?' : 'Deactivate ' . $sub->name . '?' }}"
                              data-ax-confirm="{{ $inactive ? 'Libraries can buy this plan again.' : 'Libraries can no longer buy it.' . ($libs ? ' The ' . $libs . ' libraries already on it keep their current plan.' : '') }}" data-ax-confirm-text="{{ $inactive ? 'Activate' : 'Deactivate' }}">
                            @csrf @method('PATCH')
                            <x-admin.button type="submit" variant="ghost" size="sm" icon="{{ $inactive ? 'circle-check' : 'circle-x' }}">{{ $inactive ? 'Activate' : 'Deactivate' }}</x-admin.button>
                        </form>@endcan
                        @if($used)
                            <span class="ax-plan__lock" title="In use by libraries or payments — deactivate it instead"><x-admin.icon name="lock" size="sm" />In use</span>
                        @else
                            @can('has-permission', 'delete-subscriptions')<form method="POST" action="{{ route('subscriptions.destroy', $sub->id) }}"
                                  data-ax-confirm-title="Delete {{ $sub->name }} permanently?" data-ax-confirm="No library or payment uses it. This cannot be undone." data-ax-confirm-text="Delete">
                            @csrf @method('DELETE')
                                <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost">Delete</x-admin.button>
                            </form>@endcan
                        @endif
                    </div>
                    @endif
                </article>
            @endforeach
        </div>
        @if($subscriptions->hasPages())<div>{{ $subscriptions->withQueryString()->links() }}</div>@endif
    @endif
</div>
@endsection
