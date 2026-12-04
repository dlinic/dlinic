<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Main CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.css') }}?v=1">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/custom.css') }}?v={{ time() }}">
    @if (app()->getLocale() == 'ar')
        <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Cairo:400,600&display=swap">
    @endif
    <!-- Google Material Symbols Outlined (Modern Icons) -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <!-- Font-icon css (Legacy fallback) -->
    <link rel="stylesheet" type="text/css"
        href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css"
        integrity="sha384-wvfXpqpZZVQGK6TAh5PVlGOfQNHSoD2xbE+QkPxCAFlNEevoEH3Sl0sibVcOQVnN"
        crossorigin="anonymous" referrerpolicy="no-referrer">
    <!-- Dlinic Favicon Suite -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/dlinic/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/dlinic/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/dlinic/favicon-180x180.png') }}">
    <link rel="shortcut icon" href="{{ asset('images/dlinic/favicon-32x32.png') }}">

    <title>{{ __('auth.login_title') }} | Dlinic</title>
</head>

<body>
    <section class="material-half-bg">
        <div class="cover"></div>
    </section>
    <section class="login-content">
        <div class="logo text-center mb-4">
            <a href="#" title="Dlinic - Care Closer To You">
                <img src="{{ asset('images/dlinic/Dlinic_Logo_Transparent.png') }}" alt="Dlinic Logo" style="max-height: 90px; width: auto; object-fit: contain; filter: drop-shadow(0 8px 24px rgba(0, 0, 0, 0.25));">
            </a>
        </div>
        {{-- @include('admin.partials.success')
        @include('admin.partials.error') --}}
        <div class="login-box">
            {{-- login form --}}
            <form class="login-form" action="{{ route('admin.post.login') }}" method="post">
                @csrf

                <div class="login-box__header text-center mb-4">
                    <div class="login-box__icon-badge mx-auto mb-2">
                        <span class="material-symbols-outlined">admin_panel_settings</span>
                    </div>
                    <h3 class="login-box__title">{{ __('auth.login_header') }}</h3>
                    <p class="login-box__subtitle">{{ __('auth.login_subtitle') }}</p>
                </div>

                <div class="form-group mb-3">
                    <label class="control-label" for="login">
                        <span class="material-symbols-outlined" style="font-size: 16px;">person</span>
                        {{ __('auth.login_input_label') }}
                    </label>
                    <input class="form-control @error('login') is-invalid @enderror" id="login" name="login" value="{{ old('login') }}" type="text"
                        placeholder="{{ __('auth.login_input_label') }}" autofocus required>
                    @error('login')
                    <span class="text-danger small font-weight-bold d-block mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-3">
                    <label class="control-label" for="password">
                        <span class="material-symbols-outlined" style="font-size: 16px;">lock</span>
                        {{ __('auth.password_label') }}
                    </label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="••••••••" required>
                    @error('password')
                    <span class="text-danger small font-weight-bold d-block mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group mb-4">
                    <div class="utility d-flex align-items-center justify-content-between">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="rememberMe" name="remember">
                            <label class="custom-control-label" for="rememberMe" style="font-size: 13px; cursor: pointer; color: #475569;">
                                {{ __('auth.remember_me') }}
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group btn-container mb-0">
                    <button type="submit" class="btn btn-primary btn-block login-submit-btn">
                        <span class="material-symbols-outlined" style="font-size: 20px;">login</span>
                        <span>{{ __('auth.login_btn') }}</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="login-footer text-center mt-4">
            <p class="mb-0 text-muted" style="font-size: 12.5px;">
                Dlinic Platform © {{ date('Y') }} — Care Closer To You
            </p>
        </div>
    </section>
    <!-- Essential javascripts for application to work-->
    <script src="{{ asset('admin/js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('admin/js/popper.min.js') }}"></script>
    <script src="{{ asset('admin/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('admin/js/main.js') }}"></script>
    <!-- The javascript plugin to display page loading on top-->
    <script src="{{ asset('admin/js/plugins/pace.min.js') }}"></script>
    <script type="text/javascript">
        // Login Page Flipbox control
        $('.login-content [data-toggle="flip"]').click(function() {
            $('.login-box').toggleClass('flipped');
            return false;
        });
    </script>
</body>

</html>
