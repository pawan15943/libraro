{{--
    Show / Hide Options (App\Support\FeatureToggles): one switch per feature, grouped by category.
    Switch ON = shown. Saved per branch in branches.hide_field (the list of what is hidden), instantly.
--}}
<link rel="stylesheet" href="{{ asset('public/css/lb-visibility.css') }}?v={{ @filemtime(public_path('css/lb-visibility.css')) }}">

@if(!$branchId)
    @include('master.custom-management._no-branch', ['text' => __('Show / hide options are saved per branch.')])
@else
@php
    $vzGroups = \App\Support\FeatureToggles::grouped($hiddenFields ?? []);
    $vzAll = collect($vzGroups)->flatMap(fn ($g) => $g['items']);
    $vzShown = $vzAll->where('shown', true)->count();
    $vzBranch = function_exists('getCurrentBranchName') ? getCurrentBranchName() : null;
    $vzWhere = ['library' => null, 'learner' => __('Learner app'), 'both' => __('Panel + learner app')];
    $vzLabels = $vzAll->pluck('label', 'key');
    // which start the switches match now (privacy is left out of both)
    $vzSet = $vzAll->reject(fn ($it) => !empty($it['keep']));
    $vzMode = $vzSet->every(fn ($it) => $it['shown']) ? 'all' : ($vzSet->every(fn ($it) => $it['shown'] === !$it['basic']) ? 'basic' : '');
@endphp
<div class="vz" id="vzRoot" data-url="{{ route('branch.update.hidefield') }}" data-csrf="{{ csrf_token() }}">

    {{-- summary --}}
    <section class="vz-hero">
        <span class="vz-hero-ic"><x-lb-icon name="sliders-horizontal" /></span>
        <div class="vz-hero-t">
            <b>{{ __('Choose what :branch uses', ['branch' => $vzBranch ? $vzBranch : __('this branch')]) }}</b>
            <p>{{ __('Switch off what you don\'t need. It goes away from the menu, buttons, forms and the learner app, and its pages can\'t be opened. Changes save as you tap.') }}</p>
        </div>
        <div class="vz-hero-stats" aria-live="polite">
            <span class="vz-stat"><b data-vz-shown>{{ $vzShown }}</b><small>{{ __('shown') }}</small></span>
            <span class="vz-stat is-off"><b data-vz-hidden>{{ $vzAll->count() - $vzShown }}</b><small>{{ __('hidden') }}</small></span>
            <span class="vz-save" data-vz-save data-state="idle"><x-lb-icon name="circle-check" class="vz-save-ok" /><span class="vz-save-spin" aria-hidden="true"></span><span data-vz-save-t>{{ __('All saved') }}</span></span>
        </div>
    </section>

    {{-- Simple start / Show everything: set every switch at once (privacy stays as it is) --}}
    <section class="vz-mode" aria-label="{{ __('Quick start') }}">
        <div class="vz-mode-t">
            <b>{{ __('Start simple, add more when you need it') }}</b>
            <p>{{ __('Simple start keeps seats, plans, payments, renewals, dues and receipts. Switch on anything else below. Hiding an option never deletes its data.') }}</p>
        </div>
        <div class="vz-mode-btns" role="group" aria-label="{{ __('Quick start') }}">
            <button type="button" class="vz-mode-btn {{ $vzMode === 'basic' ? 'is-on' : '' }}" data-vz-preset="basic" aria-pressed="{{ $vzMode === 'basic' ? 'true' : 'false' }}"><x-lb-icon name="sparkles" /><span>{{ __('Simple start') }}</span></button>
            <button type="button" class="vz-mode-btn {{ $vzMode === 'all' ? 'is-on' : '' }}" data-vz-preset="all" aria-pressed="{{ $vzMode === 'all' ? 'true' : 'false' }}"><x-lb-icon name="eye" /><span>{{ __('Show everything') }}</span></button>
        </div>
        <div class="vz-mode-ask" data-vz-ask role="alert" hidden>
            <span data-vz-ask-t></span>
            <button type="button" class="vz-mode-yes" data-vz-ask-yes>{{ __('Yes, change') }}</button>
            <button type="button" class="vz-mode-no" data-vz-ask-no>{{ __('Cancel') }}</button>
        </div>
    </section>

    {{-- search + filter, then the category chips (jump to a section) --}}
    <div class="vz-bar">
        <label class="vz-search">
            <x-lb-icon name="search" />
            <input type="search" data-vz-search placeholder="{{ __('Search options: locker, chat, attendance…') }}" aria-label="{{ __('Search options') }}" autocomplete="off">
        </label>
        <div class="vz-filter" role="group" aria-label="{{ __('Filter') }}">
            <button type="button" class="is-on" data-vz-filter="all">{{ __('All') }}</button>
            <button type="button" data-vz-filter="hidden">{{ __('Hidden') }}</button>
            <button type="button" data-vz-filter="learner">{{ __('Learner app') }}</button>
        </div>
    </div>
    <nav class="vz-cats" aria-label="{{ __('Categories') }}">
        @foreach($vzGroups as $cKey => $g)
            <a href="#vz-{{ $cKey }}" class="vz-cat" data-vz-cat="{{ $cKey }}"><x-lb-icon :name="$g['icon']" /><span>{{ __($g['title']) }}</span><em data-vz-cat-count>{{ collect($g['items'])->where('shown', false)->count() ?: '' }}</em></a>
        @endforeach
    </nav>

    <div class="vz-groups">
        @foreach($vzGroups as $cKey => $g)
            @php $gShown = collect($g['items'])->where('shown', true)->count(); @endphp
            <section class="vz-group" id="vz-{{ $cKey }}" data-vz-group="{{ $cKey }}">
                <div class="vz-group-h">
                    <span class="vz-group-ic"><x-lb-icon :name="$g['icon']" /></span>
                    <div class="vz-group-t">
                        <h3>{{ __($g['title']) }}</h3>
                        <p>{{ __($g['hint']) }} · <span data-vz-group-count>{{ __(':visible of :total shown', ['visible' => $gShown, 'total' => count($g['items'])]) }}</span></p>
                    </div>
                    <div class="vz-group-all" role="group" aria-label="{{ __('All :group', ['group' => __($g['title'])]) }}">
                        <button type="button" data-vz-all="1" title="{{ __('Show every option in :group', ['group' => __($g['title'])]) }}"><x-lb-icon name="eye" /><span>{{ __('Show all') }}</span></button>
                        <button type="button" data-vz-all="0" title="{{ __('Hide every option in :group', ['group' => __($g['title'])]) }}"><x-lb-icon name="eye-off" /><span>{{ __('Hide all') }}</span></button>
                    </div>
                </div>
                <div class="vz-list">
                    @foreach($g['items'] as $it)
                        @php
                            $itNeeds = collect($it['requires'] ?? [])->map(fn ($k) => __($vzLabels[$k] ?? $k))->implode(', ');
                            $itBlocked = collect($it['requires'] ?? [])->contains(fn ($k) => $vzAll->firstWhere('key', $k)['shown'] === false);
                        @endphp
                        <label class="vz-item {{ $it['shown'] ? '' : 'is-off' }}" data-vz-item data-where="{{ $it['where'] }}" data-basic="{{ !empty($it['basic']) ? 1 : 0 }}" @if(!empty($it['keep'])) data-keep="1" @endif @if(!empty($it['requires'])) data-requires="{{ implode(',', $it['requires']) }}" @endif data-text="{{ mb_strtolower($it['label'] . ' ' . $it['hint'] . ' ' . $g['title'] . ' ' . __($it['label']) . ' ' . __($it['hint']) . ' ' . __($g['title'])) }}">
                            <span class="vz-item-ic"><x-lb-icon :name="$it['icon']" /></span>
                            <span class="vz-item-t">
                                <b>{{ __($it['label']) }}@if($vzWhere[$it['where']] ?? null)<em class="vz-tag {{ $it['where'] === 'learner' ? 'is-app' : '' }}"><x-lb-icon name="smartphone" />{{ $vzWhere[$it['where']] }}</em>@endif</b>
                                @if($it['hint'])<small>{{ __($it['hint']) }}</small>@endif
                                @if($itNeeds)<small class="vz-needs" data-vz-needs @if(!$itBlocked) hidden @endif><x-lb-icon name="info" />{{ __('Works inside :option, which is hidden. Switching this on shows it too.', ['option' => $itNeeds]) }}</small>@endif
                            </span>
                            <span class="vz-state" data-vz-state>{{ $it['shown'] ? __('Shown') : __('Hidden') }}</span>
                            <input type="checkbox" class="vz-sw" role="switch" value="{{ $it['key'] }}" @checked($it['shown']) aria-label="{{ __('Show :option', ['option' => __($it['label'])]) }}">
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="vz-empty" data-vz-empty hidden>
            <span class="vz-empty-ic"><x-lb-icon name="search" /></span>
            <b>{{ __('No option matches') }}</b>
            <p>{{ __('Try another word, or clear the search.') }}</p>
        </div>
    </div>
</div>
<script src="{{ asset('public/js/lb-visibility.js') }}?v={{ @filemtime(public_path('js/lb-visibility.js')) }}"></script>
@endif
