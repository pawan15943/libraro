@extends('layouts.admin')

@section('title', 'App banners')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    use App\Support\AppSettingsSchema as S;
    $today = now()->toDateString();
    $statusOf = function ($b) use ($today) {
        if (! $b->is_active) return ['Hidden', 'neutral'];
        if ($b->start_date && $b->start_date > $today) return ['Scheduled', 'blue'];
        if ($b->end_date && $b->end_date < $today) return ['Ended', 'amber'];
        return ['Live', 'green'];
    };
    $bySlot = $banners->groupBy('slot');
    $liveCount = $banners->filter(fn ($b) => $statusOf($b)[0] === 'Live')->count();
    $failed = old('_ax_form') === 'banner';
    $formUrl = $failed ? old('_ax_url', route('admin.app.banners.store')) : route('admin.app.banners.store');
    $isEdit = $failed && old('_method') === 'PUT';
    $slotHelp = [
        'dashboard_slider' => 'Slides at the bottom of the library app dashboard.',
        'home_slider' => 'Slides on the learner app home screen.',
        'profile_slider' => $app === 'library' ? 'Image banners in the top slider of the library app dashboard.' : 'Image banners on the learner profile screen.',
    ];
    $imgUrl = fn ($path) => asset('public/' . ltrim($path, '/'));
@endphp

<x-admin.page-head title="Banners" subtitle="Slides and image banners shown inside the Libraro mobile apps."
    :crumbs="['Dashboard' => route('home'), 'App Management' => route('admin.app.settings'), 'Banners' => route('admin.app.banners', ['app' => $app])]">
    <x-slot:actions>
        @can('has-permission', 'add-banners')<x-admin.button icon="plus" data-ax-drawer="#drwBanner">Add banner</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <x-admin.alert tone="info" title="Live in the apps">
        Changes here show in the apps the next time the screen loads. To show nothing in a place, hide its banners: if you delete all of them, the built-in ones come back.
    </x-admin.alert>

    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="image" /></span>
            <div><p class="ax-caption">Banners</p><p class="ax-strip__val" data-ax-count="{{ $banners->count() }}">{{ $banners->count() }}</p><p class="ax-small" style="font-size:12px;line-height:16px">in the {{ strtolower(S::APPS[$app]) }}</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="circle-check" /></span>
            <div><p class="ax-caption">Live today</p><p class="ax-strip__val" data-ax-count="{{ $liveCount }}">{{ $liveCount }}</p><p class="ax-small" style="font-size:12px;line-height:16px">active and in date</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="eye-off" /></span>
            <div><p class="ax-caption">Not showing</p><p class="ax-strip__val" data-ax-count="{{ $banners->count() - $liveCount }}">{{ $banners->count() - $liveCount }}</p><p class="ax-small" style="font-size:12px;line-height:16px">hidden, scheduled or ended</p></div>
        </div>
    </div>

    <div class="ax-tabs" role="tablist">
        @foreach(S::APPS as $key => $label)
            <a href="{{ route('admin.app.banners', ['app' => $key]) }}" class="ax-tab {{ $app === $key ? 'is-active' : '' }}" role="tab" aria-selected="{{ $app === $key ? 'true' : 'false' }}">
                <x-admin.icon name="smartphone" size="sm" /> {{ $label }} <x-admin.badge tone="neutral">{{ (int) ($counts[$key] ?? 0) }}</x-admin.badge>
            </a>
        @endforeach
    </div>

    @foreach($slots as $slot => $slotLabel)
        @php $list = $bySlot->get($slot, collect()); @endphp
        <x-admin.card :title="$slotLabel" :subtitle="($slotHelp[$slot] ?? '') . ' Shown in order, lowest number first.'" icon="image" iconTone="teal">
            <x-slot:actions>
                @can('has-permission', 'add-banners')<x-admin.button variant="secondary" size="sm" icon="plus" data-ax-drawer="#drwBanner" data-add-slot="{{ $slot }}">Add</x-admin.button>@endcan
            </x-slot:actions>
            @if($list->isEmpty())
                <x-admin.empty icon="image" title="No banners here" text="The app shows its built-in banners in this place until you add one.">
                    @can('has-permission', 'add-banners')<x-admin.button size="sm" icon="plus" data-ax-drawer="#drwBanner" data-add-slot="{{ $slot }}">Add banner</x-admin.button>@endcan
                </x-admin.empty>
            @else
                <div class="ax-bannergrid">
                    @foreach($list as $b)
                        @php [$st, $tone] = $statusOf($b); @endphp
                        <article class="ax-banner {{ $st !== 'Live' ? 'is-off' : '' }}">
                            <div class="ax-banner__img">
                                <img src="{{ $imgUrl($b->image) }}" alt="{{ $b->title ?: 'Banner image' }}" loading="lazy" onerror="this.parentNode.classList.add('is-missing');this.remove()">
                                <span class="ax-banner__order" title="Order">{{ $b->sort_order }}</span>
                                <span class="ax-banner__status"><x-admin.badge :tone="$tone" dot>{{ $st }}</x-admin.badge></span>
                            </div>
                            <div class="ax-banner__body">
                                @if($b->title)<p class="ax-ttl">{{ $b->title }}</p>@else<p class="ax-ttl" style="color:var(--ax-muted);font-weight:500">Image only, no title</p>@endif
                                @if($b->description)<p class="ax-small ax-banner__desc">{{ $b->description }}</p>@endif
                                <div class="ax-banner__meta">
                                    @if($b->link)<span title="{{ $b->link }}"><x-admin.icon name="link" size="sm" /> {{ \Illuminate\Support\Str::limit(preg_replace('#^https?://(www\.)?#', '', $b->link), 28) }}</span>@endif
                                    @if($b->start_date || $b->end_date)
                                        <span><x-admin.icon name="calendar" size="sm" />
                                            {{ $b->start_date ? \Carbon\Carbon::parse($b->start_date)->format('d M') : 'Now' }} – {{ $b->end_date ? \Carbon\Carbon::parse($b->end_date)->format('d M Y') : 'no end' }}</span>
                                    @else
                                        <span><x-admin.icon name="calendar" size="sm" /> Always</span>
                                    @endif
                                </div>
                            </div>
                            <div class="ax-banner__foot">
                                @can('has-permission', 'edit-banners')<x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit" aria-label="Edit banner"
                                    data-ax-drawer="#drwBanner" data-ax-title="Edit banner" data-banner-img="{{ $imgUrl($b->image) }}"
                                    data-ax-action="{{ route('admin.app.banners.update', $b->id) }}" data-ax-method="PUT"
                                    :data-ax-fill="json_encode(['app' => $b->app, 'slot' => $b->slot, 'title' => $b->title, 'description' => $b->description, 'link' => $b->link, 'sort_order' => $b->sort_order, 'start_date' => $b->start_date, 'end_date' => $b->end_date, 'is_active' => $b->is_active])">Edit</x-admin.button>@endcan
                                @can('has-permission', 'edit-banners')<form method="POST" action="{{ route('admin.app.banners.toggle', $b->id) }}"
                                      data-ax-confirm="{{ $b->is_active ? 'The banner stays in the list but the app will not show it.' : 'The app will show it again (within its dates).' }}"
                                      data-ax-confirm-title="{{ $b->is_active ? 'Hide this banner?' : 'Show this banner?' }}"
                                      data-ax-confirm-text="{{ $b->is_active ? 'Hide' : 'Show' }}">
                                    @csrf @method('PATCH')
                                    <x-admin.button type="submit" variant="ghost" size="sm" :icon="$b->is_active ? 'eye-off' : 'eye'">{{ $b->is_active ? 'Hide' : 'Show' }}</x-admin.button>
                                </form>@endcan
                                @can('has-permission', 'delete-banners')<form method="POST" action="{{ route('admin.app.banners.destroy', $b->id) }}" data-ax-confirm="The banner is removed from the list. This cannot be undone." data-ax-confirm-title="Delete this banner?">
                                    @csrf @method('DELETE')
                                    <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete banner" />
                                </form>@endcan
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-admin.card>
    @endforeach
</div>

{{-- Banner drawer --}}
<aside class="ax-drawer" id="drwBanner" aria-labelledby="drwBannerTitle" role="dialog" @if($failed) data-ax-reopen @endif>
    <form method="POST" action="{{ $formUrl }}" data-ax-create="{{ route('admin.app.banners.store') }}" enctype="multipart/form-data" class="ax-stack" style="height:100%;gap:0" @if($failed) data-ax-keep @endif novalidate>
        @csrf
        <input type="hidden" name="_method" value="{{ $failed ? old('_method', 'POST') : 'POST' }}">
        <input type="hidden" name="_ax_form" value="banner">
        <input type="hidden" name="_ax_url" value="{{ $formUrl }}">
        <input type="hidden" name="app" value="{{ $app }}" data-ax-clear="{{ $app }}">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="image" /></span>
            <h2 id="drwBannerTitle" data-ax-drawer-title data-create="Add banner">{{ $isEdit ? 'Edit banner' : 'Add banner' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="Shows in" name="slot" required>
                <select id="slot" name="slot" class="ax-select @if($failed) @error('slot') is-invalid @enderror @endif">
                    @foreach($slots as $slot => $slotLabel)
                        <option value="{{ $slot }}" {{ $failed && old('slot') === $slot ? 'selected' : '' }}>{{ S::APPS[$app] }} · {{ $slotLabel }}</option>
                    @endforeach
                </select>
            </x-admin.field>

            <x-admin.field label="Image" name="image" help="Required for a new banner. JPG, PNG or WEBP, up to 2 MB. Wide images work best (about 3:2, e.g. 1536 × 1024).">
                <div class="ax-bannerpick">
                    <div class="ax-bannerpick__preview" id="bnPreview" hidden><img alt="Banner preview" id="bnPreviewImg"></div>
                    <label class="ax-file @if($failed) @error('image') is-invalid @enderror @endif">
                        <x-admin.icon name="upload" size="sm" />
                        <span id="bnFileLabel">{{ $isEdit ? 'Choose a new image to replace it' : 'Choose image' }}</span>
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" hidden>
                    </label>
                </div>
                @if($failed && ! $errors->has('image') && $errors->any())<span class="ax-help">Choose the image again — files are not kept after an error.</span>@endif
            </x-admin.field>

            <x-admin.field label="Title" name="title" help="Shown on the slide; leave empty for an image-only banner.">
                <input type="text" id="title" name="title" maxlength="150" class="ax-input @if($failed) @error('title') is-invalid @enderror @endif" value="{{ $failed ? old('title') : '' }}" autocomplete="off">
            </x-admin.field>
            <x-admin.field label="Description" name="description">
                <textarea id="description" name="description" rows="2" maxlength="255" class="ax-textarea @if($failed) @error('description') is-invalid @enderror @endif">{{ $failed ? old('description') : '' }}</textarea>
            </x-admin.field>
            <x-admin.field label="Link" name="link" help="Opens when the banner is tapped. Optional.">
                <input type="url" id="link" name="link" maxlength="255" placeholder="https://" class="ax-input @if($failed) @error('link') is-invalid @enderror @endif" value="{{ $failed ? old('link') : '' }}">
            </x-admin.field>
            <div class="ax-fgrid">
                <x-admin.field label="Show from" name="start_date">
                    <input type="date" id="start_date" name="start_date" class="ax-input @if($failed) @error('start_date') is-invalid @enderror @endif" value="{{ $failed ? old('start_date') : '' }}">
                </x-admin.field>
                <x-admin.field label="Show until" name="end_date">
                    <input type="date" id="end_date" name="end_date" class="ax-input @if($failed) @error('end_date') is-invalid @enderror @endif" value="{{ $failed ? old('end_date') : '' }}">
                </x-admin.field>
            </div>
            <span class="ax-help" style="margin-top:-8px">Leave both empty to show it always.</span>
            <x-admin.field label="Order" name="sort_order" help="Lower numbers show first.">
                <input type="number" id="sort_order" name="sort_order" min="0" max="999" class="ax-input @if($failed) @error('sort_order') is-invalid @enderror @endif" value="{{ $failed ? old('sort_order') : '' }}" data-ax-clear="{{ ($banners->max('sort_order') ?? 0) + 1 }}" style="max-width:140px">
            </x-admin.field>
            <label class="ax-switch">
                <input type="checkbox" name="is_active" value="1" {{ ! $failed || old('is_active') ? 'checked' : '' }}>
                <span>Active</span>
            </label>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add banner">{{ $isEdit ? 'Save changes' : 'Add banner' }}</span></x-admin.button>
        </div>
    </form>
</aside>

<script>
(function () {
    var input = document.getElementById('image'), box = document.getElementById('bnPreview'), img = document.getElementById('bnPreviewImg'),
        label = document.getElementById('bnFileLabel'), slot = document.getElementById('slot');
    function preview(src) { if (src) { img.src = src; box.hidden = false; } else { img.removeAttribute('src'); box.hidden = true; } }

    // open the drawer: edit shows the current image, "Add" in a section picks that section
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-ax-drawer="#drwBanner"]');
        if (!t) return;
        setTimeout(function () {
            preview(t.getAttribute('data-banner-img'));
            label.textContent = t.hasAttribute('data-banner-img') ? 'Choose a new image to replace it' : 'Choose image';
            if (t.hasAttribute('data-add-slot')) slot.value = t.getAttribute('data-add-slot');
        }, 0);
    });

    input.addEventListener('change', function () {
        var f = input.files[0];
        if (!f) return;
        if (f.size > 2 * 1024 * 1024) { window.axToast && axToast('error', 'The image must be 2 MB or smaller.'); input.value = ''; return; }
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { window.axToast && axToast('error', 'Choose a JPG, PNG or WEBP image.'); input.value = ''; return; }
        label.textContent = f.name;
        preview(URL.createObjectURL(f));
    });
})();
</script>
@endsection
