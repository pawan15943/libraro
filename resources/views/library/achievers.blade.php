@extends('layouts.library')

@section('title', __('Student selections'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-opform.css') }}?v={{ @filemtime(public_path('css/lb-opform.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-achievers.css') }}?v={{ @filemtime(public_path('css/lb-achievers.css')) }}">
@endpush

@section('content')
{{--
    Student selections (AchieverController, table library_achievers, docs/LIBRARY_SEO.md): selected students /
    toppers of the library. One list for the whole library, shown on the public page of every branch
    (site/library-details, "Our selections"). One form adds; Edit on a card loads it into the same form.
--}}
@php
    $editing = old('_editing');
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="lac">
    {{-- where it shows --}}
    <section class="lac-hero">
        <span class="lac-hero-ic"><x-lb-icon name="graduation-cap" /></span>
        <div class="lac-hero-t">
            <b>{{ __('Add once, shows on every branch page') }}</b>
            <small>{{ __('Students see your results on your public page and trust your library more.') }}</small>
            @if($branches->isNotEmpty())
                <div class="lac-pages">
                    @foreach($branches as $b)
                        <a href="{{ route('libraryDetail', $b->slug) }}#selections" target="_blank" rel="noopener" class="noLoader"><x-lb-icon name="external-link" />{{ $b->display_name ?: $b->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <div class="lac-layout">
        {{-- add / edit --}}
        <form class="lef-sec lac-form" id="lacForm" method="POST" enctype="multipart/form-data"
              action="{{ $editing ? route('achievers.update', $editing) : route('achievers.store') }}"
              data-store="{{ route('achievers.store') }}" data-update="{{ route('achievers.update', '__ID__') }}" novalidate>
            @csrf
            <input type="hidden" name="_editing" id="lacEditing" value="{{ $editing }}">
            <input type="hidden" name="remove_photo" id="lacRemovePhoto" value="0">
            <div class="lef-sec-h">
                <span class="lef-sec-ic is-violet"><x-lb-icon name="user-plus" /></span>
                <div><h4 id="lacFormT">{{ $editing ? __('Edit selection') : __('Add a selection') }}</h4><p>{{ __('Photo, name, exam and rank or status.') }}</p></div>
            </div>

            <div class="lef-photo lac-photo">
                <button type="button" class="lef-photo-ava" id="lacPhotoBtn" aria-label="{{ __('Upload photo') }}">
                    <span class="lef-photo-circle">
                        <span class="lef-photo-ph" id="lacPhotoPh"><x-lb-icon name="user-round" /></span>
                        <img id="lacPhotoImg" src="" alt="" style="display:none;">
                    </span>
                    <span class="lef-photo-cam"><x-lb-icon name="camera" /></span>
                </button>
                <div class="lef-photo-t">
                    <strong>{{ __('Student photo') }}</strong>
                    <p>{{ __('A clear face photo. JPG, PNG or WebP, up to 2 MB.') }}</p>
                    <div class="lef-photo-acts">
                        <button type="button" class="lef-btn-soft" onclick="document.getElementById('lacPhoto').click()"><x-lb-icon name="upload" />{{ __('Upload photo') }}</button>
                        <button type="button" class="lef-btn-soft" id="lacPhotoRm" hidden><x-lb-icon name="trash" />{{ __('Remove') }}</button>
                    </div>
                </div>
                <input type="file" name="photo" id="lacPhoto" accept=".jpg,.jpeg,.png,.webp" hidden>
            </div>
            @error('photo')<p class="lef-err">{{ $message }}</p>@enderror

            <div class="lef-f {{ $errors->has('name') ? 'is-bad' : '' }}">
                <label for="lacName">{{ __('Student name') }} <i>*</i></label>
                <div class="lef-in"><x-lb-icon name="user-round" /><input type="text" name="name" id="lacName" value="{{ old('name') }}" maxlength="120" placeholder="{{ __('e.g. Priya Sharma') }}" required></div>
                @error('name')<p class="lef-err">{{ $message }}</p>@enderror
            </div>
            <div class="lef-f {{ $errors->has('exam') ? 'is-bad' : '' }}">
                <label for="lacExam">{{ __('Exam') }} <i>*</i></label>
                <div class="lef-in"><x-lb-icon name="notebook-pen" /><input type="text" name="exam" id="lacExam" value="{{ old('exam') }}" maxlength="120" list="lacExams" placeholder="{{ __('e.g. UPSC CSE') }}" required></div>
                <datalist id="lacExams">@foreach(['UPSC CSE', 'RAS', 'SSC CGL', 'SSC CHSL', 'IBPS PO', 'SBI PO', 'RRB NTPC', 'NEET', 'JEE Main', 'JEE Advanced', 'CA', 'CLAT', 'Patwari', 'REET', 'Police Constable'] as $ex)<option value="{{ $ex }}">@endforeach</datalist>
                @error('exam')<p class="lef-err">{{ $message }}</p>@enderror
            </div>
            <div class="lef-grid">
                <div class="lef-f {{ $errors->has('result') ? 'is-bad' : '' }}">
                    <label for="lacResult">{{ __('Rank / status') }} <i>*</i></label>
                    <div class="lef-in"><x-lb-icon name="star" /><input type="text" name="result" id="lacResult" value="{{ old('result') }}" maxlength="120" placeholder="{{ __('e.g. AIR 45 or Selected') }}" required></div>
                    @error('result')<p class="lef-err">{{ $message }}</p>@enderror
                </div>
                <div class="lef-f {{ $errors->has('year') ? 'is-bad' : '' }}">
                    <label for="lacYear">{{ __('Year') }}</label>
                    <div class="lef-in"><x-lb-icon name="calendar" /><input type="number" name="year" id="lacYear" value="{{ old('year', now()->year) }}" min="1990" max="{{ now()->year + 1 }}" inputmode="numeric"></div>
                    @error('year')<p class="lef-err">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="lac-chips" role="group" aria-label="{{ __('Quick pick') }}">
                @foreach(['Selected', 'Topper', 'Qualified', 'Rank 1'] as $q)
                    <button type="button" class="lac-chip" data-result="{{ $q }}">{{ __($q) }}</button>
                @endforeach
            </div>

            <label class="lac-show">
                <input type="hidden" name="status" value="0">
                <input type="checkbox" name="status" value="1" id="lacStatus" @checked(old('status', '1') === '1')>
                <span><b>{{ __('Show on public pages') }}</b><small>{{ __('Turn off to hide it without deleting.') }}</small></span>
            </label>

            <div class="lac-acts">
                <button type="button" class="lp-btn lp-btn--ghost" id="lacCancel" @unless($editing) hidden @endunless>{{ __('Cancel') }}</button>
                <button type="submit" class="lp-btn" id="lacSave"><x-lb-icon name="circle-check" /><span id="lacSaveT">{{ $editing ? __('Save changes') : __('Add selection') }}</span></button>
            </div>
        </form>

        {{-- list --}}
        <section class="lac-list" aria-label="{{ __('Your selections') }}">
            <header class="lac-list-h">
                <b>{{ __('Your selections') }}</b>
                <span>{{ trans_choice(':count student|:count students', $items->count(), ['count' => $items->count()]) }}</span>
            </header>
            @forelse($items as $it)
                @php
                    $itJson = ['id' => $it->id, 'name' => $it->name, 'exam' => $it->exam, 'result' => $it->result, 'year' => $it->year, 'status' => $it->status, 'photo' => $it->photo_url];
                @endphp
                <article class="lac-card {{ $it->status ? '' : 'is-off' }}">
                    <span class="lac-ava" data-i="{{ $initials($it->name) }}">@if($it->photo_url)<img src="{{ $it->photo_url }}" alt="" loading="lazy" onerror="this.parentNode.textContent=this.parentNode.dataset.i">@else{{ $initials($it->name) }}@endif</span>
                    <div class="lac-card-t">
                        <b>{{ $it->name }}</b>
                        <span class="lac-res">{{ $it->result }}</span>
                        <small>{{ $it->exam }}{{ $it->year ? ' · ' . $it->year : '' }}@unless($it->status) · <em>{{ __('Hidden') }}</em>@endunless</small>
                    </div>
                    <div class="lac-card-a">
                        <button type="button" class="lpg-round" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"
                            data-edit="{{ json_encode($itJson) }}"><x-lb-icon name="pencil" /></button>
                        <form method="POST" action="{{ route('achievers.destroy', $it->id) }}" class="lac-del" data-name="{{ $it->name }}">
                            @csrf
                            <button type="submit" class="lpg-round is-bad" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"><x-lb-icon name="trash" /></button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="lac-empty">
                    <x-lb-icon name="graduation-cap" />
                    <b>{{ __('No selections yet') }}</b>
                    <small>{{ __('Add your first selected student. It shows on all your branch pages right away.') }}</small>
                </div>
            @endforelse
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('lacForm'), file = document.getElementById('lacPhoto');
    var img = document.getElementById('lacPhotoImg'), ph = document.getElementById('lacPhotoPh'), rm = document.getElementById('lacPhotoRm');
    var removeIn = document.getElementById('lacRemovePhoto'), editing = document.getElementById('lacEditing');
    var cancel = document.getElementById('lacCancel');
    var T = { add: @json(__('Add a selection')), edit: @json(__('Edit selection')), addBtn: @json(__('Add selection')), save: @json(__('Save changes')) };

    function photo(src) {
        img.src = src || ''; img.style.display = src ? '' : 'none'; ph.style.display = src ? 'none' : ''; rm.hidden = !src;
    }
    document.getElementById('lacPhotoBtn').addEventListener('click', function () { file.click(); });
    file.addEventListener('change', function () {
        var f = file.files[0];
        if (!f) return;
        if (f.size > 2097152) { file.value = ''; (window.lpToast || alert)(lpT('The photo must be 2 MB or smaller.'), 'error'); return; }
        removeIn.value = '0'; photo(URL.createObjectURL(f));
    });
    rm.addEventListener('click', function () { file.value = ''; removeIn.value = '1'; photo(''); });

    function mode(item) {
        editing.value = item ? item.id : '';
        form.action = item ? form.dataset.update.replace('__ID__', item.id) : form.dataset.store;
        document.getElementById('lacFormT').textContent = item ? T.edit : T.add;
        document.getElementById('lacSaveT').textContent = item ? T.save : T.addBtn;
        cancel.hidden = !item;
        form.name.value = item ? item.name : '';
        form.exam.value = item ? item.exam : '';
        form.result.value = item ? item.result : '';
        form.year.value = item ? (item.year || '') : new Date().getFullYear();
        document.getElementById('lacStatus').checked = item ? !!item.status : true;
        file.value = ''; removeIn.value = '0'; photo(item ? item.photo : '');
        form.querySelectorAll('.lef-err').forEach(function (e) { e.remove(); });
        form.querySelectorAll('.is-bad').forEach(function (e) { e.classList.remove('is-bad'); });
        chips();
    }
    document.querySelectorAll('[data-edit]').forEach(function (b) {
        b.addEventListener('click', function () {
            mode(JSON.parse(b.dataset.edit));
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(function () { form.name.focus({ preventScroll: true }); }, 300);
        });
    });
    cancel.addEventListener('click', function () { mode(null); });

    // quick result chips
    function chips() {
        form.querySelectorAll('.lac-chip').forEach(function (c) { c.classList.toggle('is-on', c.dataset.result.toLowerCase() === form.result.value.trim().toLowerCase()); });
    }
    form.querySelectorAll('.lac-chip').forEach(function (c) {
        c.addEventListener('click', function () { form.result.value = c.dataset.result; chips(); });
    });
    form.result.addEventListener('input', chips);
    chips();

    document.querySelectorAll('.lac-del').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (f.dataset.ok) return;
            e.preventDefault();
            var msg = lpT('Remove :name from your selections?').replace(':name', f.dataset.name);
            if (window.Swal) {
                Swal.fire({ title: msg, icon: 'warning', showCancelButton: true, confirmButtonText: lpT('Delete'), cancelButtonText: lpT('Cancel') })
                    .then(function (r) { if (r.isConfirmed) { f.dataset.ok = 1; f.submit(); } });
            } else if (confirm(msg)) { f.dataset.ok = 1; f.submit(); }
        });
    });
    form.addEventListener('submit', function () { document.getElementById('lacSave').classList.add('is-busy'); });
});
</script>
@endsection
