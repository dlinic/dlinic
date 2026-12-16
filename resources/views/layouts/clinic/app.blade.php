@php
    $clinicModel = $currentClinic ?? $clinic ?? null;
    $rawPrimary = (string) ($clinicModel?->primary_color ?? '#1E6BFF');
    $clinicPrimary = preg_match('/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/', $rawPrimary) ? $rawPrimary : '#1E6BFF';
    $rawSecondary = (string) ($clinicModel?->secondary_color ?? '#0F172A');
    $clinicSecondary = preg_match('/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/', $rawSecondary) ? $rawSecondary : '#0F172A';
    $fallbackLogo = asset('images/dlinic/Dlinic_Symbol_Transparent.webp');
    $rawLogoPath = ltrim((string) ($clinicModel?->logo ?? ''), '/');
    $hasLocalLogo = $rawLogoPath !== '' && (
        str_starts_with($rawLogoPath, 'http://') ||
        str_starts_with($rawLogoPath, 'https://') ||
        file_exists(public_path('storage/' . $rawLogoPath)) ||
        file_exists(public_path($rawLogoPath))
    );
    $clinicLogo = ($hasLocalLogo && $clinicModel?->logo_url) ? $clinicModel->logo_url : $fallbackLogo;
    $clinicTitleName = app()->getLocale() === 'en' && ! empty($clinicModel?->name_en)
        ? $clinicModel->name_en
        : ($clinicModel?->name ?? __('لوحة تحكم العيادة'));
    $reverbEnabled = config('broadcasting.default') === 'reverb' && filled(config('broadcasting.connections.reverb.key'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title') @yield('title') | {{ $clinicTitleName }} @else {{ $clinicTitleName }} @endif</title>

    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/dlinic/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/dlinic/favicon-180x180.png') }}">

    <!-- Main CSS -->
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.min.css') }}?v={{ file_exists(public_path('admin/css/main.min.css')) ? filemtime(public_path('admin/css/main.min.css')) : '1' }}">

    <!-- Google Fonts: Cairo & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('vendor/flasher/toastr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/custom.min.css') }}?v={{ file_exists(public_path('admin/css/custom.min.css')) ? filemtime(public_path('admin/css/custom.min.css')) : '1' }}">

    <!-- Material Symbols & FontAwesome -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <link rel="stylesheet" type="text/css"
        href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css"
        integrity="sha384-wvfXpqpZZVQGK6TAh5PVlGOfQNHSoD2xbE+QkPxCAFlNEevoEH3Sl0sibVcOQVnN"
        crossorigin="anonymous">

    <style nonce="{{ $cspNonce ?? '' }}">
        :root {
            --clinic-primary: {{ $clinicPrimary }};
            --clinic-secondary: {{ $clinicSecondary }};
        }
        .clinic-primary-bg { background-color: var(--clinic-primary) !important; color: #fff !important; }
        .clinic-primary-text { color: var(--clinic-primary) !important; }
        .clinic-primary-border { border-color: var(--clinic-primary) !important; }
        .app-header .app-header__logo { border-bottom-color: rgba(255,255,255,0.1); }
        .app-menu__item.active, .app-menu__item:hover, .app-menu__item:focus {
            border-left-color: var(--clinic-primary);
        }
        body.rtl .app-menu__item.active, body.rtl .app-menu__item:hover, body.rtl .app-menu__item:focus {
            border-right-color: var(--clinic-primary);
        }
        .app-menu__item.active {
            background: color-mix(in srgb, var(--clinic-primary) 15%, transparent) !important;
            color: var(--clinic-primary) !important;
            box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--clinic-primary) 30%, transparent) !important;
        }
        .app-menu__item.active .app-menu__icon {
            color: var(--clinic-primary) !important;
        }
        html[dir="rtl"] .app-menu__item.active {
            border-right: 3px solid var(--clinic-primary) !important;
        }
        html[dir="ltr"] .app-menu__item.active {
            border-left: 3px solid var(--clinic-primary) !important;
        }
        html[dir="rtl"] .app-content,
        html[dir="rtl"] .app-content .tile,
        html[dir="rtl"] .app-content .form-group,
        html[dir="rtl"] .app-content .form-group > label {
            text-align: right;
        }
        html[dir="ltr"] .app-content,
        html[dir="ltr"] .app-content .tile,
        html[dir="ltr"] .app-content .form-group,
        html[dir="ltr"] .app-content .form-group > label {
            text-align: left;
        }
        .btn-clinic-primary {
            background-color: var(--clinic-primary);
            border-color: var(--clinic-primary);
            color: #fff;
        }
        .btn-clinic-primary:hover, .btn-clinic-primary:focus {
            opacity: 0.92;
            color: #fff;
        }
        .clinic-kpi-card {
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            background: #fff;
            padding: 1.15rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            height: 100%;
        }
        .clinic-kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .material-symbols-outlined.sm { font-size: 18px; vertical-align: middle; }
        .gap-2 { gap: 0.5rem; }
        .gap-3 { gap: 0.75rem; }
    </style>

    @stack('styles')

    <script nonce="{{ $cspNonce ?? '' }}">
        window.Laravel = {
            csrfToken: '{{ csrf_token() }}',
            authEndpoint: '{{ url('/broadcasting/auth') }}',
            clinicId: {{ (int) ($clinicModel?->id ?? 0) }},
            staffId: {{ (int) (auth('clinic_web')->id() ?? 0) }},
            echoEnabled: {{ $reverbEnabled ? 'true' : 'false' }},
            apiToken: @json(session('clinic_web_api_token'))
        };
    </script>
    @if($reverbEnabled)
        @vite(['resources/js/echo.js'])
    @endif
    @vite('resources/js/csp-actions.js')
</head>

<body class="app sidebar-mini {{ app()->getLocale() == 'ar' ? 'rtl' : '' }}">

    @include('layouts.clinic._header')
    @include('layouts.clinic._aside')

    <main class="app-content">
        @if(session('status') || session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa fa-check-circle"></i> {{ session('status') ?? session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fa fa-exclamation-triangle"></i> {{ session('warning') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa fa-times-circle"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')

        <!-- Global Delete Confirmation Modal -->
        <div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content text-center">
                    <div class="modal-header border-0 pb-0 justify-content-end">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body pt-0 pb-4 px-4 text-center">
                        <div class="delete-modal-icon-badge mb-3">
                            <span class="material-symbols-outlined text-danger delete-modal-icon">delete_forever</span>
                        </div>
                        <h4 class="font-weight-bold mb-2 text-dark">{{ __('تأكيد الحذف') }}</h4>
                        <p class="text-secondary mb-0">{{ __('هل أنت متأكد من تنفيذ هذا الإجراء؟ لا يمكن التراجع عنه.') }}</p>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 justify-content-center bg-transparent gap-3">
                        <button type="button" class="btn btn-secondary px-4 py-2" data-dismiss="modal">{{ __('إلغاء') }}</button>
                        <button type="button" class="btn btn-danger px-4 py-2" id="confirmDeleteBtn">{{ __('تأكيد الحذف') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/jquery-3.7.1.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('vendor/flasher/toastr.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/popper.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/bootstrap.min.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/main.js') }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('admin/js/plugins/pace.min.js') }}"></script>

    @stack('plugin_scripts')

    <script type="text/javascript" nonce="{{ $cspNonce ?? '' }}">
        $(document).ready(function () {
            @if(session('status') || session('success'))
                if (typeof toastr !== 'undefined') toastr.success(@json(session('status') ?? session('success')));
            @endif
            @if(session('error'))
                if (typeof toastr !== 'undefined') toastr.error(@json(session('error')));
            @endif
            @if(session('warning'))
                if (typeof toastr !== 'undefined') toastr.warning(@json(session('warning')));
            @endif

            let deleteFormToSubmit = null;
            $(document).on('click', '.delete, .delete-btn, form.delete-form button[type="submit"], form.delete button[type="submit"]', function (e) {
                let form = $(this).closest('form');
                if (form.length > 0) {
                    if (form.data('confirmed')) return true;
                    e.preventDefault();
                    e.stopPropagation();
                    deleteFormToSubmit = form;
                    $('#deleteConfirmModal').modal('show');
                }
            });

            $(document).on('submit', '.delete-form, form.delete', function (e) {
                if ($(this).data('confirmed')) return true;
                e.preventDefault();
                deleteFormToSubmit = $(this);
                $('#deleteConfirmModal').modal('show');
            });

            $('#confirmDeleteBtn').on('click', function () {
                if (deleteFormToSubmit) {
                    deleteFormToSubmit.data('confirmed', true);
                    deleteFormToSubmit.submit();
                    $('#deleteConfirmModal').modal('hide');
                }
            });
        });

        document.addEventListener('error', function (e) {
            var img = e.target;
            if (img && img.tagName === 'IMG' && img.dataset.fallbackSrc && !img.dataset.fallbackApplied) {
                img.dataset.fallbackApplied = '1';
                img.src = img.dataset.fallbackSrc;
            }
        }, true);
    </script>

    @stack('scripts')
</body>
</html>
