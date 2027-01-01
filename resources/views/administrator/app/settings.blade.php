@extends('layouts.admin')

@section('title', 'App settings')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    use App\Support\AppSettingsSchema as S;
    $appLabel = S::APPS[$app];
    $fields = S::fields($app);
    $differs = collect($fields)->filter(fn ($f, $k) => isset($stored[$k]) && S::display($f, $values[$k]) !== S::display($f, $f['live']))->count();
@endphp

<x-admin.page-head title="App settings" subtitle="Version, maintenance, support contact and links for the Libraro mobile apps."
    :crumbs="['Dashboard' => route('home'), 'App Management' => route('admin.app.settings'), 'App settings' => route('admin.app.settings', ['app' => $app])]">
    <x-slot:actions>
        @can('has-permission', 'manage-app-banners')<x-admin.button variant="secondary" icon="image" :href="route('admin.app.banners', ['app' => $app])">Banners</x-admin.button>@endcan
        @can('has-permission', 'manage-festivals')<x-admin.button variant="secondary" icon="party-popper" :href="route('admin.app.festivals')">Festivals</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <x-admin.alert tone="info" title="Saved for the app update">
        The apps still read these values from the server settings, shown as <strong>App now gets</strong> under each field.
        What you save here is kept ready and goes live when the apps' API starts reading it. Sample files at the bottom are the exception: they change at once.
    </x-admin.alert>

    @if($errors->any())
        <x-admin.alert tone="danger" title="Please fix the highlighted fields">{{ $errors->count() }} {{ $errors->count() === 1 ? 'field needs' : 'fields need' }} attention.</x-admin.alert>
    @endif

    <div class="ax-tabs" role="tablist">
        @foreach(S::APPS as $key => $label)
            <a href="{{ route('admin.app.settings', ['app' => $key]) }}" class="ax-tab {{ $app === $key ? 'is-active' : '' }}" role="tab" aria-selected="{{ $app === $key ? 'true' : 'false' }}">
                <x-admin.icon name="smartphone" size="sm" /> {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.app.settings.update', $app) }}" class="ax-form" id="appSettingsForm" novalidate>
        @csrf @method('PUT')
        <div class="ax-card">
            @foreach($groups as $gKey => $group)
                <x-admin.form-section :title="$group['label']" :description="match ($gKey) {
                    'release' => 'Turn on force update after a new version is live in the store.',
                    'contact' => 'Shown on the help and contact screens.',
                    'legal' => 'Opened from the app menu and sign-up screens.',
                    default => 'Leave a link empty to hide that icon.',
                }">
                    <div class="ax-fgrid">
                        @foreach($group['fields'] as $key => $field)
                            @php
                                $current = old($key, $field['type'] === 'list' ? implode("\n", (array) $values[$key]) : $values[$key]);
                                $liveText = S::display($field, $field['live']);
                                $isDiff = isset($stored[$key]) && S::display($field, $values[$key]) !== $liveText;
                            @endphp
                            @if($field['type'] === 'bool')
                                <div class="ax-field ax-setbool {{ $isDiff ? 'is-diff' : '' }}">
                                    <input type="hidden" name="{{ $key }}" value="0">
                                    <label class="ax-switch">
                                        <input type="checkbox" name="{{ $key }}" value="1" {{ $current ? 'checked' : '' }}>
                                        <span>{{ $field['label'] }}</span>
                                    </label>
                                    <span class="ax-help">{{ $field['help'] ?? '' }}</span>
                                    <span class="ax-setlive">App now gets: <b>{{ $liveText }}</b>@if($isDiff) <x-admin.badge tone="amber">Changed here</x-admin.badge>@endif</span>
                                </div>
                            @else
                                <x-admin.field :label="$field['label']" :name="$key" :required="$field['type'] === 'version'" >
                                    @if($field['type'] === 'list')
                                        <textarea id="{{ $key }}" name="{{ $key }}" rows="2" class="ax-textarea @error($key) is-invalid @enderror">{{ $current }}</textarea>
                                    @else
                                        <input type="{{ $field['type'] === 'url' ? 'url' : 'text' }}" id="{{ $key }}" name="{{ $key }}" class="ax-input @error($key) is-invalid @enderror"
                                               value="{{ $current }}" @if($field['type'] === 'version') maxlength="20" placeholder="1.0.0" inputmode="decimal" @else maxlength="255" placeholder="https://" @endif autocomplete="off">
                                    @endif
                                    @unless($errors->has($key))
                                        <span class="ax-setlive">@if(! empty($field['help'])){{ $field['help'] }} · @endif App now gets: <b>{{ $liveText !== '' ? str_replace("\n", ', ', $liveText) : '—' }}</b>@if($isDiff) <x-admin.badge tone="amber">Changed here</x-admin.badge>@endif</span>
                                    @endunless
                                </x-admin.field>
                            @endif
                        @endforeach
                    </div>
                </x-admin.form-section>
            @endforeach
        </div>

        <div class="ax-actionbar">
            <span class="ax-actionbar__note">
                @if($savedAt) Last saved {{ \Carbon\Carbon::parse($savedAt)->format('d M Y, h:i A') }}@else Not saved yet. The form shows what the {{ strtolower($appLabel) }} gets today.@endif
                @if($differs) · {{ $differs }} {{ $differs === 1 ? 'value differs' : 'values differ' }} from the app @endif
            </span>
            @can('has-permission', 'edit-app-settings')<x-admin.button type="submit" icon="check" id="appSettingsSave">Save {{ strtolower($appLabel) }} settings</x-admin.button>@endcan
        </div>
    </form>

    @if($app === 'library')
        <x-admin.card title="Sample files" subtitle="CSV templates the library app downloads for bulk import. Replacing one changes the download at once." icon="file-spreadsheet" iconTone="teal" flush>
            <div class="ax-samples">
                @foreach($samples as $s)
                    <div class="ax-sample">
                        <span class="ax-tile ax-tile--sm {{ $s['exists'] ? 'ax-tone-teal' : 'ax-tone-red' }}"><x-admin.icon name="file-spreadsheet" /></span>
                        <div class="ax-sample__main">
                            <p class="ax-ttl">{{ $s['label'] }} <span class="ax-sample__file">{{ $s['name'] }}</span></p>
                            @if($s['exists'])
                                <p class="ax-small">{{ number_format($s['size'] / 1024, 1) }} KB · updated {{ $s['updated']->format('d M Y') }}@if($s['header']) · {{ count($s['header']) }} columns @endif</p>
                                @if($s['header'])<p class="ax-sample__cols" title="{{ implode(', ', $s['header']) }}">{{ implode(', ', $s['header']) }}</p>@endif
                            @else
                                <p class="ax-small" style="color:var(--ax-red)">Missing: the app's download link for this file is broken until you upload it.</p>
                            @endif
                        </div>
                        <div class="ax-sample__acts">
                            @if($s['exists'])
                                <x-admin.button variant="ghost" size="sm" icon="download" :href="$s['url']" download>Download</x-admin.button>
                            @endif
                            @can('has-permission', 'edit-app-settings')<form method="POST" action="{{ route('admin.app.settings.sample', $s['name']) }}" enctype="multipart/form-data" class="ax-sample__up"
                                  data-ax-confirm="{{ $s['exists'] ? 'The library app will download the new file from now on. The current file is kept as a backup on the server.' : 'The library app will download this file from now on.' }}"
                                  data-ax-confirm-title="{{ $s['exists'] ? 'Replace ' . $s['name'] . '?' : 'Upload ' . $s['name'] . '?' }}"
                                  data-ax-confirm-text="{{ $s['exists'] ? 'Replace file' : 'Upload file' }}">
                                @csrf
                                <label class="ax-btn ax-btn--secondary ax-btn--sm">
                                    <x-admin.icon name="upload" size="sm" /> <span>{{ $s['exists'] ? 'Replace' : 'Upload' }}</span>
                                    <input type="file" name="sample" accept=".csv,text/csv" hidden data-sample-input>
                                </label>
                            </form>@endcan
                        </div>
                    </div>
                @endforeach
            </div>
            <x-slot:footer><span class="ax-small">A replacement must keep the same header row as the current file, because the import reads those columns. CSV only, up to 2 MB.</span></x-slot:footer>
        </x-admin.card>
    @endif
</div>

<script>
(function () {
    // picking a file submits its form (the confirm dialog runs first)
    document.querySelectorAll('[data-sample-input]').forEach(function (input) {
        input.addEventListener('click', function () { input.value = ''; }); // same file again after a cancel still fires change
        input.addEventListener('change', function () {
            if (!input.files.length) return;
            var form = input.closest('form');
            if (form.requestSubmit) form.requestSubmit(); else form.submit();
        });
    });
    var form = document.getElementById('appSettingsForm');
    form.addEventListener('submit', function () {
        var btn = document.getElementById('appSettingsSave');
        btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true');
    });
})();
</script>
@endsection
