@php
    $clinicModel = $currentClinic ?? $clinic ?? null;
    $rawPrimary = (string) ($clinicModel?->primary_color ?? '#1E6BFF');
    $clinicPrimary = preg_match('/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/', $rawPrimary) ? $rawPrimary : '#1E6BFF';
    $fallbackLogo = asset('images/dlinic/Dlinic_Logo_Transparent.webp');
    $rawLogoPath = ltrim((string) ($clinicModel?->logo ?? ''), '/');
    // Logos may live on R2, so never check the local disk; a broken image falls back on load.
    $hasLocalLogo = $rawLogoPath !== '';
    $clinicLogo = ($hasLocalLogo && $clinicModel?->logo_url) ? $clinicModel->logo_url : $fallbackLogo;
    $clinicName = app()->getLocale() === 'en' && ! empty($clinicModel?->name_en)
        ? $clinicModel->name_en
        : ($clinicModel?->name ?? __('لوحة تحكم العيادة'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/custom.min.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <title>{{ __('تسجيل الدخول') }} | {{ $clinicName }}</title>
    <style nonce="{{ $cspNonce ?? '' }}">
        :root { --clinic-primary: {{ $clinicPrimary }}; }
        .material-half-bg .cover { background-color: var(--clinic-primary); }
        .login-submit-btn { background-color: var(--clinic-primary) !important; border-color: var(--clinic-primary) !important; }
    </style>
    @vite('resources/js/csp-actions.js')
    <script nonce="{{ $cspNonce ?? '' }}">
        // Listen from the head so a logo that fails before the page ends still falls back.
        document.addEventListener('error', function (e) {
            var img = e.target;
            if (img && img.tagName === 'IMG' && img.dataset.fallbackSrc && !img.dataset.fallbackApplied) {
                img.dataset.fallbackApplied = '1';
                img.src = img.dataset.fallbackSrc;
            }
        }, true);
    </script>
</head>
<body>
    <section class="material-half-bg"><div class="cover"></div></section>
    <section class="login-content">
        <div class="logo text-center mb-3">
            <img src="{{ $clinicLogo }}" data-fallback-src="{{ asset('images/dlinic/Dlinic_Logo_Transparent.webp') }}" alt="{{ $clinicName }}" style="max-height: 84px; width: auto; object-fit: contain; border-radius: 12px; background: rgba(255,255,255,0.95); padding: 8px;">
            <h4 class="text-white font-weight-bold mt-2 mb-0">{{ $clinicName }}</h4>
        </div>

        <div class="login-box" style="min-height: auto;">
            <form class="login-form" action="{{ route('clinic.login.submit') }}" method="POST">
                @csrf
                <div class="login-box__header text-center mb-4">
                    <div class="login-box__icon-badge mx-auto mb-2" style="color: var(--clinic-primary);">
                        <span class="material-symbols-outlined">local_hospital</span>
                    </div>
                    <h3 class="login-box__title">{{ __('بوابة الطبيب وطاقم العيادة') }}</h3>
                    <p class="login-box__subtitle">{{ __('أدخل رقم الهاتف أو البريد الإلكتروني وكلمة المرور') }}</p>
                </div>

                @if(session('status'))
                    <div class="alert alert-success small py-2">{{ session('status') }}</div>
                @endif

                <div class="form-group mb-3">
                    <label class="control-label" for="login">{{ __('رقم الهاتف أو البريد الإلكتروني') }}</label>
                    <input class="form-control @error('login') is-invalid @enderror" id="login" name="login" value="{{ old('login') }}" type="text" placeholder="01xxxxxxxxx / email@clinic.com" autofocus required>
                    @error('login')
                        <span class="text-danger small font-weight-bold d-block mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label class="control-label" for="password">{{ __('كلمة المرور') }}</label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="••••••••" required>
                    @error('password')
                        <span class="text-danger small font-weight-bold d-block mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-4 d-flex align-items-center justify-content-between">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="rememberMe" name="remember" value="1">
                        <label class="custom-control-label small" for="rememberMe">{{ __('تذكرني') }}</label>
                    </div>
                    <a href="{{ route('clinic.locale', ['locale' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}" class="small font-weight-bold">
                        {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
                    </a>
                </div>

                <div class="form-group btn-container mb-0">
                    <button type="submit" class="btn btn-primary btn-block login-submit-btn">
                        <span class="material-symbols-outlined" style="font-size: 20px;">login</span>
                        <span>{{ __('دخول إلى لوحة العيادة') }}</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="login-footer text-center mt-4">
            <p class="mb-0 text-muted small">{{ $clinicName }} — Dlinic Platform © {{ date('Y') }}</p>
        </div>
    </section>
</body>
</html>
