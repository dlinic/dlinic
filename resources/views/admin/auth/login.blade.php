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
        href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>{{ __('auth.login_title') }}</title>
</head>

<body>
    <section class="material-half-bg">
        <div class="cover"></div>
    </section>
    <section class="login-content">
        <div class="logo">
            <h1><i class="fa fa-hospital-o mr-2 ml-2"></i>{{ __('auth.app_name') }}</h1>
        </div>
        {{-- @include('admin.partials.success')
        @include('admin.partials.error') --}}
        <div class="login-box">
            {{-- login form --}}
            <form class="login-form" action="{{ route('admin.post.login') }}" method="post">
                @csrf

                <h3 class="login-head"><i class="fa fa-lg fa-fw fa-user"></i>{{ __('auth.login_header') }}</h3>
                <div class="form-group">
                    <label class="control-label">{{ __('auth.login_input_label') }}</label>
                    <input class="form-control" name="login" value="{{ old('login') }}" type="text"
                        placeholder="{{ __('auth.login_input_label') }}" autofocus>
                    @error('login')
                    <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-group">
                    <label class="control-label">{{ __('auth.password_label') }}</label>
                    <input class="form-control" name="password" type="password" placeholder="{{ __('auth.password_label') }}">
                    @error('password')
                    <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-group">
                    <div class="utility">
                        <div class="animated-checkbox">
                            <label>
                                <input type="checkbox" name="remember" id="remember"><span
                                    class="label-text">{{ __('auth.remember_me') }}</span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="form-group btn-container">
                    <button type="submit" class="btn btn-primary btn-block"><i
                            class="fa fa-sign-in fa-lg fa-fw"></i>{{ __('auth.login_btn') }}</button>
                </div>
            </form>

        </div>
    </section>
    <!-- Essential javascripts for application to work-->
    <script src="{{ asset('admin/js/jquery-3.2.1.min.js') }}"></script>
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
