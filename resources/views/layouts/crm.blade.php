{{--
    Calling CRM layout (docs/CALLING_CRM.md).
    The CRM screens open inside the common superadmin layout (layouts.admin: same sidebar, header,
    page title and breadcrumbs as every other admin page). They are built on the admin design system,
    whose CSS is loaded here only, limited to the .crm-scope wrapper (public/css/crm-scoped.min.css,
    made by scripts/scope-crm-css.cjs), so it never touches the sidebar, the header or other pages.

    CRM views fill: crm_content (the screen), page_actions (buttons next to the subtitle),
    body_class (classes the design system keys page styles on; they go on the wrapper), and push to
    the global `scripts` stack.
--}}
{{-- admin-crm-live.js asks for the content only (X-CRM-Partial): no sidebar, header or scripts --}}
@extends(request()->hasHeader('X-CRM-Partial') ? 'layouts.crm-partial' : 'layouts.admin')

@php
    $crmSubtitles = [
        'crm.dashboard' => 'Calls, conversions and team performance',
        'crm.queue' => 'Leads to call now — enrolled and not-interested leads never show here',
        'crm.leads.index' => 'Search, filter, assign and export leads',
        'crm.leads.create' => 'Add one lead by hand',
        'crm.leads.show' => 'Timeline, calls and follow-ups',
        'crm.leads.edit' => 'Contact details of the lead',
        'crm.reminders.index' => 'Calls you promised to make',
        'crm.calls.index' => 'Every call with its disposition',
        'crm.import' => 'Upload a CSV file or paste a list',
        'crm.settings.index' => 'Stages, dispositions and message templates',
    ];
    $crmSubtitle = $crmSubtitles[Route::currentRouteName()] ?? null;
@endphp

@push('styles')
    {{-- Font Awesome 6 from this server: the CRM uses v6 icon names --}}
    <link rel="stylesheet" href="{{ asset('public/vendor/fontawesome-6/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/css/crm-scoped.min.css') }}?v={{ @filemtime(public_path('css/crm-scoped.min.css')) }}">
    <style>
        /* the design system's page background stays out: the CRM sits on the old admin's page */
        .crm-scope { color: var(--ax-label); font-family: var(--ax-font); min-height: 0; }
        .crm-scope .crm-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
        .crm-scope .crm-head p { margin: 0; color: var(--ax-secondary); font-size: 14px; }
        .crm-scope .crm-head-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .crm-scope .crm-head-actions:empty { display: none; }
        /* old admin CSS that reaches into the CRM: same specificity, loaded later, so CRM class rules still win */
        :where(.crm-scope) label span { color: inherit; } /* style.css: label span { color: red } */
        :where(.crm-scope) span { font-size: inherit; }   /* style.css: span { font-size: var(--fs-1) } */
        :where(.crm-scope) table td { font-size: inherit; font-weight: 400; } /* style.css: td { …; font-weight: 700 } */
        /* style.css classes that share a name with design-system / Tailwind classes used by the CRM */
        :where(.crm-scope) .truncate { width: auto; }  /* .truncate { width: 150px; display: inline-block } */
        :where(.crm-scope) span.truncate { font-weight: inherit; text-align: inherit; margin: 0; } /* span.truncate { …; margin-bottom: -1.2rem } */
        :where(.crm-scope) p.m-0 { margin-bottom: 0 !important; font-weight: inherit; font-size: inherit; } /* p.m-0 { margin-bottom: .4rem !important } */
        /* style.css: td { text-align: center !important } and th, td { white-space: nowrap; padding: .5rem 1.5rem !important }
           squeeze CRM table text out of its cells: put back the design system's cell values (CRM tables don't use --stack / --compact) */
        :where(.crm-scope) .ui-table th, :where(.crm-scope) .ui-table td { text-align: left !important; }
        :where(.crm-scope) .ui-table td { padding: 12px 14px !important; white-space: normal; }
        :where(.crm-scope) .ui-table th { padding: 10px 14px !important; }
        :where(.crm-scope) .ui-table :is(th, td):first-child { padding-left: 20px !important; }
        :where(.crm-scope) .ui-table :is(th, td):last-child { padding-right: 20px !important; }
        :where(.crm-scope) .ui-table .is-num, :where(.crm-scope) .ui-table .is-end { text-align: right !important; }
        :where(.crm-scope) .ui-table .is-nowrap { white-space: nowrap; }
    </style>
    {{-- the look of the CRM (colours, cards, tables); after everything above so it wins --}}
    <link rel="stylesheet" href="{{ asset('public/css/crm-ui.css') }}?v={{ @filemtime(public_path('css/crm-ui.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('public/js/admin-crm-live.js') }}?v={{ @filemtime(public_path('js/admin-crm-live.js')) }}"></script>
@endpush

@section('content')
    <div class="crm-scope ax @yield('body_class')">
        <div class="crm-head">
            <p>{{ $crmSubtitle }}</p>
            <div class="crm-head-actions">@yield('page_actions')</div>
        </div>
        @yield('crm_content')
    </div>
@endsection
