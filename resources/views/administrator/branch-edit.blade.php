@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $library = \App\Models\Library::withTrashed()->find($branch->library_id);
    $libName = $library->library_name ?? ('Library #' . $branch->library_id);
    $branchName = $branch->display_name ?: $branch->name;
    $selectedFeatures = array_map('strval', (array) old('features', $branch->features ?? []));
    $removed = (array) old('deleted_images', []);
@endphp

<x-admin.page-head :lib="$libName" title="Edit branch" :subtitle="$branchName . ' · ' . $libName"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $libName => route('library.show', $branch->library_id), 'Edit branch' => route('library.branch.edit', $branch->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $branch->library_id)">Back to library</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

@if($errors->any())
    <x-admin.alert tone="danger" title="Please fix the highlighted fields">{{ $errors->count() }} {{ $errors->count() === 1 ? 'field needs' : 'fields need' }} attention.</x-admin.alert>
@endif

<form method="POST" action="{{ route('library.branch.update', $branch->id) }}" enctype="multipart/form-data" id="branchUpdate" class="ax-form" novalidate>
    @csrf
    @method('PUT')

    <div class="ax-card">
        <x-admin.form-section title="Branch details" description="Name shown to learners, and how they reach the branch.">
            <div class="ax-fgrid">
                <x-admin.field label="Branch name" name="name" help="For internal use. It cannot be changed after the branch is made.">
                    <input type="text" id="name" class="ax-input" value="{{ $branch->name }}" readonly>
                </x-admin.field>
                <x-admin.field label="Display name" name="display_name" required help="Shown on receipts, QR pages and the app.">
                    <input type="text" id="display_name" name="display_name" maxlength="255" class="ax-input @error('display_name') is-invalid @enderror" value="{{ old('display_name', $branch->display_name) }}">
                </x-admin.field>
                <x-admin.field label="E-mail" name="email" :required="\App\Support\LibraryContact::seesEmail()" :help="\App\Support\LibraryContact::seesEmail() ? null : 'Leave empty to keep the one shown.'">
                    <input type="email" id="email" name="email" class="ax-input @error('email') is-invalid @enderror" value="{{ \App\Support\LibraryContact::input('email', $branch->email) }}" @unless(\App\Support\LibraryContact::seesEmail()) placeholder="{{ \App\Support\LibraryContact::email($branch->email) }}" @endunless>
                </x-admin.field>
                <x-admin.field label="Mobile" name="mobile" :required="\App\Support\LibraryContact::seesMobile()" :help="\App\Support\LibraryContact::seesMobile() ? '10 digits, without +91.' : 'Leave empty to keep the one shown.'">
                    <input type="tel" id="mobile" name="mobile" maxlength="10" inputmode="numeric" class="ax-input @error('mobile') is-invalid @enderror" value="{{ \App\Support\LibraryContact::input('mobile', $branch->mobile) }}" @unless(\App\Support\LibraryContact::seesMobile()) placeholder="{{ \App\Support\LibraryContact::mobile($branch->mobile) }}" @endunless>
                </x-admin.field>
                <x-admin.field label="UPI ID" name="upi_id" help="Learners pay to this UPI ID.">
                    <input type="text" id="upi_id" name="upi_id" maxlength="250" class="ax-input @error('upi_id') is-invalid @enderror" value="{{ old('upi_id', $branch->upi_id) }}" placeholder="name@bank">
                </x-admin.field>
                <x-admin.field label="Founder day" name="founder_day">
                    <input type="date" id="founder_day" name="founder_day" class="ax-input @error('founder_day') is-invalid @enderror" value="{{ old('founder_day', $branch->founder_day) }}">
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Profile" description="What the public profile says about the branch.">
            <div class="ax-fgrid">
                <x-admin.field label="Category" name="library_category">
                    <select id="library_category" name="library_category" class="ax-select @error('library_category') is-invalid @enderror">
                        <option value="">Select category</option>
                        @foreach(['public' => 'Public', 'private' => 'Private'] as $c => $cLabel)
                            <option value="{{ $c }}" @selected(strtolower((string) old('library_category', $branch->library_category)) === $c)>{{ $cLabel }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.field label="Billing fix date" name="fixed_billing_date" help="Day of the month (1–31). Leave empty for none.">
                    <input type="number" id="fixed_billing_date" name="fixed_billing_date" min="1" max="31" class="ax-input @error('fixed_billing_date') is-invalid @enderror" value="{{ old('fixed_billing_date', $branch->fixed_billing_date) }}">
                </x-admin.field>
                <x-admin.field label="Working days" name="working_days" class="is-full">
                    <textarea id="working_days" name="working_days" rows="2" maxlength="255" class="ax-textarea @error('working_days') is-invalid @enderror" placeholder="e.g. Monday to Saturday, 6 AM – 10 PM">{{ old('working_days', $branch->working_days) }}</textarea>
                </x-admin.field>
                <x-admin.field label="Description" name="description" class="is-full">
                    <textarea id="description" name="description" rows="4" class="ax-textarea @error('description') is-invalid @enderror">{{ old('description', $branch->description) }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Address & location" description="Used for search, the map and the public profile.">
            <div class="ax-fgrid">
                <x-admin.field label="Address" name="library_address" required class="is-full">
                    <textarea id="library_address" name="library_address" rows="2" class="ax-textarea @error('library_address') is-invalid @enderror">{{ old('library_address', $branch->library_address) }}</textarea>
                </x-admin.field>
                <x-admin.field label="State" name="state_id" required>
                    <select id="state_id" name="state_id" class="ax-select @error('state_id') is-invalid @enderror">
                        <option value="">Select state</option>
                        @foreach($states as $state)
                            <option value="{{ $state->id }}" @selected(old('state_id', $branch->state_id) == $state->id)>{{ $state->state_name }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.field label="City" name="city_id" required>
                    <select id="city_id" name="city_id" class="ax-select @error('city_id') is-invalid @enderror">
                        <option value="">Select city</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected(old('city_id', $branch->city_id) == $city->id)>{{ $city->city_name }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.field label="PIN code" name="library_zip" required>
                    <input type="text" id="library_zip" name="library_zip" maxlength="6" inputmode="numeric" class="ax-input @error('library_zip') is-invalid @enderror" value="{{ old('library_zip', $branch->library_zip) }}">
                </x-admin.field>
                <div></div>
                <x-admin.field label="Latitude" name="latitude">
                    <input type="text" id="latitude" name="latitude" class="ax-input @error('latitude') is-invalid @enderror" value="{{ old('latitude', $branch->latitude) }}" placeholder="e.g. 25.2138">
                </x-admin.field>
                <x-admin.field label="Longitude" name="longitude">
                    <input type="text" id="longitude" name="longitude" class="ax-input @error('longitude') is-invalid @enderror" value="{{ old('longitude', $branch->longitude) }}" placeholder="e.g. 75.8648">
                </x-admin.field>
                <x-admin.field label="Google Maps embed URL" name="google_map" class="is-full" help="Required: latitude + longitude, or a map embed URL.">
                    <textarea id="google_map" name="google_map" rows="2" class="ax-textarea @error('google_map') is-invalid @enderror">{{ old('google_map', $branch->google_map) }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Branch settings" description="Amounts and grace days used when learners book or renew.">
            <div class="ax-fgrid ax-fgrid--3">
                <x-admin.field label="Locker amount" name="locker_amount">
                    <div class="ax-suffix"><input type="number" id="locker_amount" name="locker_amount" min="0" class="ax-input @error('locker_amount') is-invalid @enderror" value="{{ old('locker_amount', $branch->locker_amount) }}"><span class="ax-suffix__u">₹</span></div>
                </x-admin.field>
                <x-admin.field label="Token money" name="token_money">
                    <div class="ax-suffix"><input type="number" id="token_money" name="token_money" min="0" class="ax-input @error('token_money') is-invalid @enderror" value="{{ old('token_money', ctype_digit((string) $branch->token_money) ? (int) $branch->token_money : $branch->token_money) }}"><span class="ax-suffix__u">₹</span></div>
                </x-admin.field>
                <x-admin.field label="Extend days" name="extend_days" help="0 – 30">
                    <div class="ax-suffix"><input type="number" id="extend_days" name="extend_days" min="0" max="30" class="ax-input @error('extend_days') is-invalid @enderror" value="{{ old('extend_days', $branch->extend_days) }}"><span class="ax-suffix__u">days</span></div>
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Features" description="Facilities shown on the public profile.">
            @if($features->isEmpty())
                <p class="ax-small">No features in the master yet.</p>
            @else
                <div class="ax-chipchecks">
                    @foreach($features as $feature)
                        <label class="ax-chipcheck">
                            <input type="checkbox" name="features[]" value="{{ $feature->id }}" @checked(in_array((string) $feature->id, $selectedFeatures, true))>
                            <span><x-admin.icon name="check" size="sm" />{{ $feature->name }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </x-admin.form-section>

        <x-admin.form-section title="Logo" description="Shown in the panel and on receipts. Square, about 250 × 250 px.">
            <div class="ax-logoedit">
                <img id="logoPreview" src="{{ asset('public/' . ($branch->library_logo ?: 'img/user.png')) }}" alt="Branch logo" class="ax-logoedit__img">
                <div class="ax-min0" style="flex:1">
                    <label class="ax-file" for="fileInput">
                        <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="image" /></span>
                        <span class="ax-file__text" data-empty="{{ $branch->library_logo ? 'Replace the logo' : 'Upload a logo' }}">{{ $branch->library_logo ? 'Replace the logo' : 'Upload a logo' }}</span>
                        <input type="file" id="fileInput" name="library_logo" accept="image/jpeg,image/png,image/webp">
                    </label>
                    @error('library_logo')<span class="ax-help ax-help--error">{{ $message }}</span>@else<span class="ax-help" id="logoHelp">JPG, PNG or WEBP · up to 200 KB and 250 × 250 px.</span>@enderror
                </div>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Gallery" description="Up to 4 photos in total. Tap a photo to mark it for removal.">
            @if(! empty($existingImages))
                <div class="ax-gallery">
                    @foreach($existingImages as $image)
                        <label class="ax-gallery__item">
                            <input type="checkbox" name="deleted_images[]" value="{{ $image }}" @checked(in_array($image, $removed, true))>
                            <img src="{{ asset('public/' . $image) }}" alt="Branch photo" loading="lazy" onerror="this.parentNode.classList.add('is-missing');this.removeAttribute('src')"><span class="ax-gallery__missing"><x-admin.icon name="image" />File not found</span>
                            <span class="ax-gallery__badge"><x-admin.icon name="trash-2" size="sm" />Remove</span>
                        </label>
                    @endforeach
                </div>
            @endif
            <label class="ax-file" for="library_images" style="margin-top:12px">
                <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="upload" /></span>
                <span class="ax-file__text" data-empty="Add photos" id="galleryText">Add photos</span>
                <input type="file" id="library_images" name="library_images[]" accept="image/jpeg,image/png,image/webp" multiple>
            </label>
            @error('library_images')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
            @error('library_images.*')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
            <span class="ax-help" id="galleryHelp" data-existing="{{ count($existingImages) }}">{{ count($existingImages) }} of 4 used. JPG, PNG or WEBP · up to 2 MB each.</span>
        </x-admin.form-section>
    </div>

    <div class="ax-actionbar">
        <span class="ax-actionbar__note">Saving returns you to the branch cards.</span>
        <x-admin.button variant="secondary" :href="route('library.show', $branch->library_id)">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check" id="branchSave">Save changes</x-admin.button>
    </div>
</form>

<script>
(function () {
    var MAX = 2 * 1024 * 1024, LOGO_MAX = 200 * 1024, form = document.getElementById('branchUpdate');
    var logo = document.getElementById('fileInput'), help = document.getElementById('logoHelp');

    // logo: instant preview + size / type check (the server checks again)
    logo.addEventListener('change', function () {
        var f = logo.files[0]; if (!f) return;
        var bad = ['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) < 0 ? 'Only JPG, PNG or WEBP.' : (f.size > LOGO_MAX ? 'The logo must be 200 KB or smaller.' : '');
        if (help) { help.textContent = bad || 'Looks good — it is saved when you press Save changes.'; help.classList.toggle('ax-help--error', !!bad); }
        if (bad) { logo.value = ''; return; }
        var r = new FileReader(); r.onload = function (e) { document.getElementById('logoPreview').src = e.target.result; }; r.readAsDataURL(f);
    });

    // gallery: keep the 4-photo total in view
    var gal = document.getElementById('library_images'), gHelp = document.getElementById('galleryHelp');
    function galleryCount() {
        var kept = +gHelp.getAttribute('data-existing') - form.querySelectorAll('input[name="deleted_images[]"]:checked').length;
        var add = gal.files ? gal.files.length : 0, total = kept + add, tooBig = [].some.call(gal.files || [], function (f) { return f.size > MAX; });
        gHelp.textContent = total > 4 ? 'Too many photos: ' + total + ' of 4. Remove some first.' : (tooBig ? 'Each photo must be 2 MB or smaller.' : total + ' of 4 used. JPG, PNG or WEBP · up to 2 MB each.');
        gHelp.classList.toggle('ax-help--error', total > 4 || tooBig);
        if (add > 1) document.getElementById('galleryText').innerHTML = '<b>' + add + ' photos</b> selected';
        return total <= 4 && !tooBig;
    }
    form.addEventListener('change', function (e) { if (e.target === gal || e.target.name === 'deleted_images[]') galleryCount(); });

    form.addEventListener('submit', function (e) {
        if (!galleryCount() || (logo.files[0] && logo.files[0].size > LOGO_MAX)) { e.preventDefault(); axToast('error', 'Check the logo and photos before saving.'); return; }
        var b = document.getElementById('branchSave'); b.disabled = true; b.classList.add('is-loading');
    });

    // state → city (same endpoint as before)
    document.getElementById('state_id').addEventListener('change', function () {
        var city = document.getElementById('city_id');
        city.innerHTML = '<option value="">Loading…</option>';
        fetch('{{ route('cityGetStateWise') }}?state_id=' + encodeURIComponent(this.value), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (cities) {
                city.innerHTML = '<option value="">Select city</option>';
                Object.keys(cities).forEach(function (id) { city.add(new Option(cities[id], id)); });
            })
            .catch(function () { city.innerHTML = '<option value="">Select city</option>'; axToast('error', 'Could not load cities.'); });
    });
})();
</script>
@endsection
