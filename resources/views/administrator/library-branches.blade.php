@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
<x-admin.page-head :lib="$library->library_name" title="Branches" :subtitle="$library->library_name . ' · ' . $branches->count() . ' ' . \Illuminate\Support\Str::plural('branch', $branches->count())"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $library->library_name => route('library.show', $library->id), 'Branches' => route('library.branches', $library->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $library->id)">Back to library</x-admin.button>
        @unless($blocked)@can('has-permission', 'add-branches')<x-admin.button icon="plus" :href="route('library.branch.create', $library->id)">Add branch</x-admin.button>@endcan @endunless
    </x-slot:actions>
</x-admin.page-head>

@if($blocked && $branches->isNotEmpty())
    <x-admin.alert tone="info" title="A new branch cannot be added yet" style="margin-bottom:24px">{{ $blocked }}</x-admin.alert>
@endif

@if($branches->isEmpty())
    <div class="ax-card"><x-admin.empty icon="building-2" title="No branches yet" :text="$blocked ?: 'Add the first branch with its seats, hours, plans and floors.'" /></div>
@else
    <div class="ax-branchgrid">
        @foreach($branches as $key => $branch)
            <article class="ax-card ax-branch">
                <header class="ax-branch__head">
                    <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="building-2" /></span>
                    <div class="ax-min0" style="flex:1">
                        <p class="ax-name">{{ $branch->display_name ?? $branch->name }}</p>
                        <p class="ax-sub">Branch {{ $key + 1 }} · #{{ $branch->id }}</p>
                    </div>
                    @if($branch->status)
                        <x-admin.badge tone="green" dot>Active</x-admin.badge>
                    @else
                        <x-admin.badge tone="neutral" dot>Inactive</x-admin.badge>
                    @endif
                </header>

                <div class="ax-branch__body">
                    <dl class="ax-kv">
                        <div class="is-full"><dt>Address</dt><dd>{{ $branch->library_address ?? 'Not added yet' }}</dd></div>
                        <div><dt>Contact</dt><dd>@if($branch->mobile)@if(\App\Support\LibraryContact::seesMobile())<a class="ax-link" href="tel:{{ $branch->mobile }}">+91 {{ $branch->mobile }}</a>@else<span>+91 {{ \App\Support\LibraryContact::mobile($branch->mobile) }}</span>@endif@else — @endif</dd></div>
                        <div><dt>E-mail</dt><dd>{{ \App\Support\LibraryContact::email($branch->email) ?? '—' }}</dd></div>
                    </dl>
                    @if($branch->uuid)
                        <div class="ax-branch__qr" title="Booking QR for this branch">
                            {!! QrCode::size(96)->generate(route('qr.branch', $branch->uuid)) !!}
                            <span class="ax-caption">Booking QR</span>
                        </div>
                    @endif
                </div>

                <div class="ax-branch__foot">
                    @can('has-permission', 'edit-branches')<a class="ax-branch__link" href="{{ route('library.branch.edit', $branch->id) }}"><x-admin.icon name="pencil" />Edit</a>@endcan
                    @can('has-permission', 'edit-branches')<a class="ax-branch__link" href="{{ route('library.branch.seatHour', $branch->id) }}"><x-admin.icon name="armchair" />Seats, hours &amp; floors</a>@endcan
                    @can('has-permission', 'manage-branch-plans')<a class="ax-branch__link" href="{{ route('library.branch.plans', $branch->id) }}"><x-admin.icon name="layers" />Plans</a>@endcan
                    @can('has-permission', 'manage-branch-plans')<a class="ax-branch__link" href="{{ route('library.branch.plantypes', $branch->id) }}"><x-admin.icon name="clock" />Shifts</a>@endcan
                    @can('has-permission', 'manage-branch-plans')<a class="ax-branch__link" href="{{ route('library.branch.prices', $branch->id) }}"><x-admin.icon name="indian-rupee" />Prices</a>@endcan
                </div>
                <div class="ax-branch__more">
                    @can('has-permission', 'edit-branches')<form method="POST" action="{{ route('library.branch.status', $branch->id) }}"
                          data-ax-confirm-title="{{ $branch->status ? 'Switch this branch off?' : 'Switch this branch on?' }}"
                          data-ax-confirm="{{ $branch->display_name ?? $branch->name }}" data-ax-confirm-text="{{ $branch->status ? 'Switch off' : 'Switch on' }}">
                        @csrf @method('PATCH')
                        <x-admin.button type="submit" variant="ghost" size="sm" icon="toggle-right">{{ $branch->status ? 'Switch off' : 'Switch on' }}</x-admin.button>
                    </form>@endcan
                    @if(Gate::allows('has-permission', ['delete-branches']))
                        <form method="POST" action="{{ route('library.branch.destroy', $branch->id) }}" data-ax-confirm-title="Delete this branch?"
                              data-ax-confirm="{{ $branch->display_name ?? $branch->name }} will be removed. A branch with learners cannot be deleted." data-ax-confirm-text="Delete branch">
                            @csrf @method('DELETE')
                            <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost">Delete</x-admin.button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
