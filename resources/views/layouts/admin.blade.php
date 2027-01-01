<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Libraro : Library Management Software</title>
    <link rel="icon" href="{{ asset('public/img/favicon.ico') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" />
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ asset('public/vendor/fontawesome-free/css/all.min.css') }}">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.8.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('public/css/style.css') }}?v={{ @filemtime(public_path('css/style.css')) }}">
    <script>document.documentElement.classList.add('ax-js')</script>
    @if(Auth::guard('web')->check())
        {{-- dark mode: set before the first paint, so a dark page never flashes white --}}
        <script>try{var t=localStorage.getItem('ax.theme');if(t==='dark'||t==='black'){if(t==='black')document.documentElement.setAttribute('data-shade','black');document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark')}}catch(e){}</script>
    @endif
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.6/css/dataTables.dataTables.css" />
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <!-- Include DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.3/css/jquery.dataTables.min.css">
    <link href="https://cdn.jsdelivr.net/npm/@yaireo/tagify/dist/tagify.css" rel="stylesheet">
    <link href="https://www.richtexteditor.com/rte/themes/default/rte.css" rel="stylesheet" />
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('public/css/notification-header.css') }}?v={{ @filemtime(public_path('css/notification-header.css')) }}">

    {{-- Microsoft Clarity removed here: its snippet had a syntax error, so it never ran and only raised a console
         error on every admin page. Adding a working one would record admin screens (phones, OTPs). --}}

    <!-- Root Level Whitespace Fix CSS -->
    <style>
        /* Professional DataTables & Bootstrap 5 Pagination Custom Styling */
        .pagination {
            margin-bottom: 0 !important;
            display: flex !important;
            padding-left: 0 !important;
            list-style: none !important;
            gap: 4px !important;
            align-items: center !important;
        }

        .pagination .page-item .page-link {
            font-family: 'Outfit', sans-serif !important;
            font-weight: 600 !important;
            font-size: 0.83rem !important;
            color: #18225f !important;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            padding: 0.4rem 0.8rem !important;
            transition: all 0.2s ease-in-out !important;
            text-decoration: none !important;
        }

        .pagination .page-item.active .page-link {
            background-color: #18225f !important;
            border-color: #18225f !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(24, 34, 95, 0.2) !important;
        }

        .pagination .page-item .page-link:hover {
            background-color: #34939F !important;
            border-color: #34939F !important;
            color: #ffffff !important;
        }

        .pagination .page-item.disabled .page-link {
            color: #94a3b8 !important;
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
            cursor: not-allowed !important;
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border-radius: 20px !important;
            border: 1px solid #cbd5e1 !important;
            padding: 0.4rem 0.8rem !important;
            font-size: 0.85rem !important;
            font-family: 'Mulish', sans-serif !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 8px !important;
            border: 1px solid #cbd5e1 !important;
            background: #ffffff !important;
            color: #18225f !important;
            font-family: 'Outfit', sans-serif !important;
            font-weight: 600 !important;
            padding: 0.4rem 0.8rem !important;
            margin: 0 2px !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #18225f !important;
            color: #ffffff !important;
            border-color: #18225f !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #34939F !important;
            color: #ffffff !important;
            border-color: #34939F !important;
        }

        /* Universal Button UI Standardization (Except Sidebar Menus) */
        .content-area .btn:not(.btn-toggle),
        .heading-list .btn,
        .main-content .btn,
        button.btn:not(.sidebar *),
        a.btn:not(.sidebar *):not(.btn-toggle),
        input[type="submit"].btn {
            width: auto !important;
            max-width: fit-content !important;
            white-space: nowrap !important;
            font-family: 'Outfit', sans-serif !important;
            font-weight: 700 !important;
            border-radius: 30px !important;
            padding: 0.5rem 1.25rem !important;
            font-size: 0.88rem !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.4rem !important;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05) !important;
            text-decoration: none !important;
        }

        .content-area .btn:not(.btn-toggle):hover,
        button.btn:not(.sidebar *):hover,
        a.btn:not(.sidebar *):not(.btn-toggle):hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1) !important;
        }

        .btn-sm {
            padding: 0.35rem 0.95rem !important;
            font-size: 0.8rem !important;
            border-radius: 20px !important;
        }

        .btn-lg {
            padding: 0.7rem 1.8rem !important;
            font-size: 1rem !important;
            border-radius: 35px !important;
        }

        /* Primary Button (Navy Blue #18225f) */
        .btn-primary:not(.sidebar *), .btn-primary.button:not(.sidebar *), button.btn-primary:not(.sidebar *), a.btn-primary:not(.sidebar *), .bg-primary {
            background-color: #18225f !important;
            border: 1px solid #18225f !important;
            color: #ffffff !important;
        }
        .btn-primary:not(.sidebar *):hover, .btn-primary.button:not(.sidebar *):hover, button.btn-primary:not(.sidebar *):hover, a.btn-primary:not(.sidebar *):hover {
            background-color: #0f1743 !important;
            border-color: #0f1743 !important;
            color: #ffffff !important;
        }

        /* Secondary Button */
        .btn-secondary:not(.sidebar *), button.btn-secondary:not(.sidebar *), a.btn-secondary:not(.sidebar *) {
            background-color: #64748b !important;
            border: 1px solid #64748b !important;
            color: #ffffff !important;
        }
        .btn-secondary:not(.sidebar *):hover, button.btn-secondary:not(.sidebar *):hover, a.btn-secondary:not(.sidebar *):hover {
            background-color: #475569 !important;
            border-color: #475569 !important;
            color: #ffffff !important;
        }

        /* Outline Secondary Button */
        .btn-outline-secondary, button.btn-outline-secondary, a.btn-outline-secondary {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            color: #475569 !important;
        }
        .btn-outline-secondary:hover, button.btn-outline-secondary:hover, a.btn-outline-secondary:hover {
            background-color: #f1f5f9 !important;
            border-color: #94a3b8 !important;
            color: #1e293b !important;
        }

        /* Outline Primary Button */
        .btn-outline-primary, button.btn-outline-primary, a.btn-outline-primary {
            background-color: #ffffff !important;
            border: 1px solid #18225f !important;
            color: #18225f !important;
        }
        .btn-outline-primary:hover, button.btn-outline-primary:hover, a.btn-outline-primary:hover {
            background-color: #18225f !important;
            border-color: #18225f !important;
            color: #ffffff !important;
        }

        /* Success Button */
        .btn-success, button.btn-success, a.btn-success {
            background-color: #16a34a !important;
            border: 1px solid #16a34a !important;
            color: #ffffff !important;
        }
        .btn-success:hover, button.btn-success:hover, a.btn-success:hover {
            background-color: #15803d !important;
            border-color: #15803d !important;
            color: #ffffff !important;
        }

        /* Danger Button */
        .btn-danger, button.btn-danger, a.btn-danger {
            background-color: #dc3545 !important;
            border: 1px solid #dc3545 !important;
            color: #ffffff !important;
        }
        .btn-danger:hover, button.btn-danger:hover, a.btn-danger:hover {
            background-color: #b02a37 !important;
            border-color: #b02a37 !important;
            color: #ffffff !important;
        }

        /* Info / Teal Button */
        .btn-info, button.btn-info, a.btn-info {
            background-color: #34939F !important;
            border: 1px solid #34939F !important;
            color: #ffffff !important;
        }
        .btn-info:hover, button.btn-info:hover, a.btn-info:hover {
            background-color: #28747f !important;
            border-color: #28747f !important;
            color: #ffffff !important;
        }

        /* Warning Button */
        .btn-warning, button.btn-warning, a.btn-warning {
            background-color: #d97706 !important;
            border: 1px solid #d97706 !important;
            color: #ffffff !important;
        }
        .btn-warning:hover, button.btn-warning:hover, a.btn-warning:hover {
            background-color: #b45309 !important;
            border-color: #b45309 !important;
            color: #ffffff !important;
        }

        .text-primary {
            color: #18225f !important;
        }

        .border-primary {
            border-color: #18225f !important;
        }

        /* Global Table Header Contrast Fix - Pure White Text on Navy Background */
        .table th,
        .table thead th,
        .table > thead > tr > th,
        #datatable th,
        #datatable thead th,
        .table-responsive table thead th {
            color: #ffffff !important;
            background-color: #18225f !important;
            font-family: 'Outfit', sans-serif !important;
            font-weight: 700 !important;
            font-size: 0.82rem !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            border-bottom: 2px solid #18225f !important;
            padding: 0.85rem 1rem !important;
        }

    </style>
    <link rel="stylesheet" href="{{ asset('public/css/admin-ui.css') }}?v={{ @filemtime(public_path('css/admin-ui.css')) }}">
    @stack('styles')
    {{-- last, so it also covers the styles pages push; only acts when <html data-theme="dark"> --}}
    <link rel="stylesheet" href="{{ asset('public/css/admin-dark.css') }}?v={{ @filemtime(public_path('css/admin-dark.css')) }}">
</head>

<body class="ax">
    <script>try{if(localStorage.getItem('ax.side.collapsed')==='1'&&window.innerWidth>=992)document.body.classList.add('ax-side-collapsed');if(localStorage.getItem('ax.dock.off')==='1')document.documentElement.classList.add('ax-dock-off')}catch(e){}</script>

    <div class="ax-shell">
        @include('partials.admin.sidebar')
        <div class="ax-backdrop" id="sidebarBackdrop"></div>

        <div class="ax-main content-area">
            @include('partials.admin.topbar')

            <main class="content" id="axContent">
                <div class="ax-page">
                    <div class="container-fluid">
                        @include('partials.admin.page-head')
                        @yield('content')
                    </div>
                </div>
            </main>
            {{-- start the entrance of what is on screen now, not after the scripts at the end of the page have loaded --}}
            <script>document.querySelectorAll('[data-ax-reveal]').forEach(function(el){[].forEach.call(el.children,function(c,i){c.style.setProperty('--i',i)});if(el.getBoundingClientRect().top<innerHeight)el.classList.add('is-in')})</script>

            @include('partials.admin.footer')
        </div>
    </div>

    @include('partials.admin.dock')
    @hasSection('ax_flash')
        @include('partials.admin.flash')
    @endif

    <div class="ax-support">
        <div class="ax-support__card" id="supportCard" role="dialog" aria-label="Libraro support">
            <div class="ax-support__head">
                <span class="ax-support__ico"><x-admin.icon name="headset" /></span>
                <span><b>Need help?</b><small>Talk to the Libraro support team</small></span>
            </div>
            <a class="ax-support__row" href="tel:+918114479678">
                <span class="ax-tile ax-tone-navy"><x-admin.icon name="phone" /></span>
                <span class="ax-support__txt"><small>Call us</small><b>+91 81144 79678</b></span>
                <x-admin.icon name="chevron-right" size="sm" />
            </a>
            <a class="ax-support__row" href="mailto:info@libraro.com">
                <span class="ax-tile ax-tone-teal"><x-admin.icon name="mail" /></span>
                <span class="ax-support__txt"><small>Email us</small><b>info@libraro.com</b></span>
                <x-admin.icon name="chevron-right" size="sm" />
            </a>
        </div>
        <button type="button" class="ax-support__btn" onclick="toggleSupportCard()" aria-label="Contact Libraro support" title="Contact support" aria-controls="supportCard" aria-expanded="false">
            <x-admin.icon name="headset" /><x-admin.icon name="x" />
        </button>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0/dist/chartjs-plugin-datalabels.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script src="https://cdn.datatables.net/2.1.6/js/dataTables.js"></script>
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="{{ url('public/js/main-scripts.js') }}"></script>
    <script src="{{ url('public/js/main-validation.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/@yaireo/tagify"></script>

    <script>
        $(document).ready(function() {
            // Attach event listeners for collapse events once
            $('[data-bs-toggle="collapse"]').each(function() {
                var $btn = $(this);
                var $icon = $btn.find('i.fa-angle-right');
                var targetCollapse = $btn.data('bs-target');

                $(targetCollapse).on('show.bs.collapse', function() {
                    $icon.addClass('rotate');
                });

                $(targetCollapse).on('hide.bs.collapse', function() {
                    $icon.removeClass('rotate');
                });
            });

            // Fix for initial state
            $('[data-bs-toggle="collapse"]').each(function() {
                var $btn = $(this);
                var $icon = $btn.find('i.fa-angle-right');
                var targetCollapse = $btn.data('bs-target');

                if ($(targetCollapse).hasClass('show')) {
                    $icon.addClass('rotate');
                } else {
                    $icon.removeClass('rotate');
                }
            });
        });
    </script>
    
    <script>
        $(document).ready(function() {
            $('#toggleIcon').click(function() {
                $('#idProofFields').slideToggle();

                if ($('#idProofFields').is(':visible')) {
                    $('#toggleIcon').removeClass('fa-plus').addClass('fa-minus');
                } else {
                    $('#toggleIcon').removeClass('fa-minus').addClass('fa-plus');
                }
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            $('.info-icon').on('click', function() {
                $(this).next('.info-card').toggle();
            });

        });
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            function showOfflinePopup() {
                Swal.fire({
                    title: 'No Internet Connection',
                    text: 'Your internet connection is lost. Please check your connection.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }

            if (!navigator.onLine) {
                showOfflinePopup();
            }

            window.addEventListener('offline', function() {
                showOfflinePopup();
            });

            window.addEventListener('online', function() {
                Swal.fire({
                    title: 'Back Online',
                    text: 'Your internet connection has been restored.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                });
            });
        });

    </script>

    <script>
        function toggleSupportCard(open) {
            var card = document.getElementById('supportCard'), on = card.classList.toggle('is-open', open);
            card.parentNode.querySelector('.ax-support__btn').setAttribute('aria-expanded', on);
        }
        document.addEventListener('click', function (e) { if (!e.target.closest('.ax-support')) toggleSupportCard(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggleSupportCard(false); });
    </script>

    @if(Auth::guard('web')->check() && Route::has('crm.reminders.due') && Gate::allows('has-permission', ['crm-view-leads']))
        {{-- Calling CRM follow-up reminders: toast + browser notification on every admin page --}}
        <script src="{{ asset('public/js/admin-crm-notify.js') }}?v={{ @filemtime(public_path('js/admin-crm-notify.js')) }}" data-due-url="{{ route('crm.reminders.due') }}" defer></script>
    @endif
    @if(Auth::guard('web')->check())
        {{-- login holds for 1 hour after the last activity: warning, keep-alive while working, then the admin login page --}}
        <script src="{{ asset('public/js/admin-session.js') }}?v={{ @filemtime(public_path('js/admin-session.js')) }}" data-url="{{ route('admin.session') }}" data-left="{{ \App\Http\Middleware\EnsureAdminUserActive::secondsLeft(request()) }}"></script>
    @endif
    <script src="{{ asset('public/js/admin-ui.js') }}?v={{ @filemtime(public_path('js/admin-ui.js')) }}"></script>
    @stack('scripts')
</body>
</html>
