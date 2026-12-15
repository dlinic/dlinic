<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.min.css') }}?v={{ file_exists(public_path('admin/css/main.min.css')) ? filemtime(public_path('admin/css/main.min.css')) : '1' }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/custom.min.css') }}?v={{ file_exists(public_path('admin/css/custom.min.css')) ? filemtime(public_path('admin/css/custom.min.css')) : '1' }}">
    @if (app()->getLocale() == 'ar')
        <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Cairo:400,600&display=swap">
    @endif
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <title>{{ __('admin.two_factor.title') }} | Dlinic</title>
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>

<body>
    <section class="material-half-bg">
        <div class="cover"></div>
    </section>
    <section class="login-content">
        <div class="logo text-center mb-4">
            <img src="{{ asset('images/dlinic/Dlinic_Logo_Transparent.webp') }}" alt="Dlinic Logo" width="108" height="90" fetchpriority="high" decoding="async" style="max-height: 90px; width: auto; object-fit: contain; filter: drop-shadow(0 8px 24px rgba(0, 0, 0, 0.25));">
        </div>

        <div class="login-box">
            <form class="login-form" action="{{ route('admin.two-factor.verify') }}" method="POST">
                @csrf

                <div class="login-box__header text-center mb-4">
                    <div class="login-box__icon-badge mx-auto mb-2">
                        <span class="material-symbols-outlined">verified_user</span>
                    </div>
                    <h3 class="login-box__title">{{ __('admin.two_factor.title') }}</h3>
                    <p class="login-box__subtitle">
                        {{ __('admin.two_factor.subtitle') }}
                        <strong dir="ltr">{{ $email }}</strong>
                    </p>
                </div>

                <div class="form-group mb-4">
                    <label class="control-label" for="code">
                        <span class="material-symbols-outlined" style="font-size: 16px;">pin</span>
                        {{ __('admin.two_factor.code_label') }}
                    </label>
                    <input
                        class="form-control text-center @error('code') is-invalid @enderror"
                        id="code"
                        name="code"
                        type="text"
                        inputmode="text"
                        autocomplete="one-time-code"
                        placeholder="{{ __('admin.two_factor.code_placeholder') }}"
                        dir="ltr"
                        autofocus
                        required
                    >
                    @error('code')
                        <span class="text-danger small font-weight-bold d-block mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group btn-container mb-3">
                    <button type="submit" class="btn btn-primary btn-block login-submit-btn">
                        <span class="material-symbols-outlined" style="font-size: 20px;">lock_open</span>
                        <span>{{ __('admin.two_factor.confirm_login') }}</span>
                    </button>
                </div>

                <div class="text-center">
                    <a href="{{ route('admin.login') }}" class="text-muted small">{{ __('admin.two_factor.back_to_login') }}</a>
                </div>
            </form>
        </div>
    </section>
</body>

</html>
