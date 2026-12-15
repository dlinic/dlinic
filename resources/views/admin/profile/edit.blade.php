@extends('layouts.admin.app')

@section('title')
{{ __('auth.edit_profile') }}
@endsection

@section('content')
    <a class="btn btn-outline-primary mb-3" href="{{ route('admin.sessions.index') }}">{{ __('sessions.title') }}</a>
    <div class="app-title">
        <div>
            <h1>
                <span class="material-symbols-outlined" style="vertical-align: middle; font-size: 28px; margin-inline-end: 8px; color: #1E6BFF;">manage_accounts</span>
                {{ __('auth.edit_profile') }}
            </h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item">
                <i class="fa fa-home fa-lg"></i>
                @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admins.home') }}</a>@endadminRoute
            </li>
            <li class="breadcrumb-item active">
                <a href="{{ route('admin.profile.edit') }}">{{ __('auth.profile') }}</a>
            </li>
        </ul>
    </div>

    <div class="row">
        <!-- Sidebar / User Info Overview Card -->
        <div class="col-lg-4 col-md-5 mb-4">
            <div class="tile text-center p-4" style="border-radius: 16px; border: 1px solid #E2E8F0; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">
                <div class="profile-avatar-wrap mx-auto mb-3 position-relative" style="width: 90px; height: 90px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white font-weight-bold shadow-sm"
                         style="width: 100%; height: 100%; background: linear-gradient(135deg, #1E6BFF 0%, #3B82F6 100%); font-size: 36px; border: 3px solid #EFF6FF;">
                        {{ mb_substr($admin->name, 0, 1) }}
                    </div>
                    <span class="position-absolute rounded-circle"
                          style="width: 14px; height: 14px; background: #10B981; border: 2px solid #FFFFFF; bottom: 4px; right: 4px;"
                          title="{{ __('admins.online_now') }}"></span>
                </div>

                <h4 class="font-weight-bold text-dark mb-1" style="font-size: 1.15rem;">{{ $admin->name }}</h4>
                <p class="text-muted small mb-2" dir="ltr">{{ $admin->email }}</p>

                <div class="mb-3">
                    <span class="badge" style="background-color: #EEF4FF; color: #1E6BFF; font-size: 11px; padding: 5px 12px; border-radius: 20px; font-weight: 600;">
                        <span class="material-symbols-outlined" style="font-size: 13px; vertical-align: middle; margin-inline-end: 3px;">verified_user</span>
                        {{ $admin->adminRoleLabel() }}
                    </span>
                </div>

                <hr style="border-color: #F1F5F9;">

                <div class="text-muted text-start" style="font-size: 12.5px; line-height: 1.8;">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary">
                            <span class="material-symbols-outlined" style="font-size: 15px; vertical-align: text-bottom;">phone</span>
                            {{ __('admins.phone') }}:
                        </span>
                        <strong class="text-dark" dir="ltr">{{ $admin->phone ?? '—' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">
                            <span class="material-symbols-outlined" style="font-size: 15px; vertical-align: text-bottom;">calendar_today</span>
                            {{ __('admins.joined_at') }}
                        </span>
                        <strong class="text-dark" dir="ltr">{{ $admin->created_at ? $admin->created_at->format('Y-m-d') : '—' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Form Column -->
        <div class="col-lg-8 col-md-7">
            <div class="tile p-4" style="border-radius: 16px; border: 1px solid #E2E8F0; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">
                <form action="{{ route('admin.profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <!-- Section 1: Personal Information -->
                    <div class="d-flex align-items-center mb-3">
                        <div class="d-flex align-items-center justify-content-center rounded-circle"
                             style="width: 34px; height: 34px; background: #EFF6FF; color: #1E6BFF; margin-inline-end: 10px;">
                            <span class="material-symbols-outlined" style="font-size: 19px;">badge</span>
                        </div>
                        <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1.05rem;">
                            {{ __('auth.personal_info') }}
                        </h5>
                    </div>

                    <div class="row g-3">
                        <div class="form-group col-md-12 mb-3">
                            <label class="font-weight-600 text-dark mb-1" style="font-size: 13.5px;">
                                {{ __('admins.full_name') }} <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0 text-muted" style="border-radius: 0 8px 8px 0;">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">person</span>
                                    </span>
                                </div>
                                <input class="form-control @error('name') is-invalid @enderror"
                                       name="name"
                                       value="{{ old('name', $admin->name) }}"
                                       type="text"
                                       required
                                       placeholder="{{ __('admins.full_name') }}"
                                       style="border-radius: 8px 0 0 8px;">
                            </div>
                            @error('name')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group col-md-6 mb-3">
                            <label class="font-weight-600 text-dark mb-1" style="font-size: 13.5px;">
                                {{ __('admins.email') }} <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0 text-muted" style="border-radius: 0 8px 8px 0;">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">mail</span>
                                    </span>
                                </div>
                                <input class="form-control @error('email') is-invalid @enderror"
                                       name="email"
                                       value="{{ old('email', $admin->email) }}"
                                       type="email"
                                       required
                                       dir="ltr"
                                       placeholder="{{ __('admins.email') }}"
                                       style="border-radius: 8px 0 0 8px;">
                            </div>
                            @error('email')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group col-md-6 mb-3">
                            <label class="font-weight-600 text-dark mb-1" style="font-size: 13.5px;">
                                {{ __('admins.phone') }} <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0 text-muted" style="border-radius: 0 8px 8px 0;">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">phone_android</span>
                                    </span>
                                </div>
                                <input class="form-control @error('phone') is-invalid @enderror"
                                       name="phone"
                                       type="text"
                                       value="{{ old('phone', $admin->phone) }}"
                                       required
                                       dir="ltr"
                                       placeholder="01XXXXXXXXX"
                                       style="border-radius: 8px 0 0 8px;">
                            </div>
                            @error('phone')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <hr class="my-4" style="border-color: #F1F5F9;">

                    <!-- Section 2: Password Change -->
                    <div class="d-flex align-items-center mb-2">
                        <div class="d-flex align-items-center justify-content-center rounded-circle"
                             style="width: 34px; height: 34px; background: #FFF7ED; color: #EA580C; margin-inline-end: 10px;">
                            <span class="material-symbols-outlined" style="font-size: 19px;">lock_reset</span>
                        </div>
                        <div>
                            <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1.05rem;">
                                {{ __('auth.security_and_password') }}
                            </h5>
                        </div>
                    </div>

                    <div class="alert mb-3 py-2 px-3 d-flex align-items-center" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px;">
                        <span class="material-symbols-outlined text-muted" style="font-size: 18px; margin-inline-end: 8px;">info</span>
                        <span class="text-muted" style="font-size: 12.5px;">{{ __('auth.profile_credentials_password_required') }}</span>
                    </div>

                    <div class="row g-3">
                        <div class="form-group col-md-6 mb-3">
                            <label class="font-weight-600 text-dark mb-1" style="font-size: 13.5px;">
                                {{ __('admins.old_password') }}
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0 text-muted" style="border-radius: 0 8px 8px 0;">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">lock</span>
                                    </span>
                                </div>
                                <input class="form-control @error('old_password') is-invalid @enderror"
                                       name="old_password"
                                       id="old_password"
                                       type="password"
                                       autocomplete="current-password"
                                       placeholder="••••••••"
                                       style="border-radius: 0;">
                                <div class="input-group-append">
                                    <button class="btn btn-light border border-left-0 text-muted toggle-password"
                                            type="button"
                                            data-target="old_password"
                                            style="border-radius: 8px 0 0 8px;">
                                        <span class="material-symbols-outlined" style="font-size: 18px; vertical-align: middle;">visibility</span>
                                    </button>
                                </div>
                            </div>
                            @error('old_password')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group col-md-6 mb-3">
                            <label class="font-weight-600 text-dark mb-1" style="font-size: 13.5px;">
                                {{ __('admins.new_password') }}
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0 text-muted" style="border-radius: 0 8px 8px 0;">
                                        <span class="material-symbols-outlined" style="font-size: 18px;">key</span>
                                    </span>
                                </div>
                                <input class="form-control @error('password') is-invalid @enderror"
                                       name="password"
                                       id="password"
                                       type="password"
                                       autocomplete="new-password"
                                       placeholder="••••••••"
                                       style="border-radius: 0;">
                                <div class="input-group-append">
                                    <button class="btn btn-light border border-left-0 text-muted toggle-password"
                                            type="button"
                                            data-target="password"
                                            style="border-radius: 8px 0 0 8px;">
                                        <span class="material-symbols-outlined" style="font-size: 18px; vertical-align: middle;">visibility</span>
                                    </button>
                                </div>
                            </div>
                            @error('password')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="tile-footer mt-4 pt-3 border-top d-flex align-items-center" style="gap: 10px;">
                        <button class="btn btn-primary px-4 py-2 font-weight-bold d-inline-flex align-items-center"
                                type="submit"
                                style="border-radius: 8px; font-size: 13.5px;">
                            <span class="material-symbols-outlined" style="font-size: 18px; margin-inline-end: 6px;">save</span>
                            {{ __('admins.save') }}
                        </button>

                        @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"
                           class="btn btn-light border px-4 py-2 text-secondary font-weight-bold d-inline-flex align-items-center"
                           style="border-radius: 8px; font-size: 13.5px;">
                            <span class="material-symbols-outlined" style="font-size: 18px; margin-inline-end: 6px;">close</span>
                            {{ __('admins.cancel') }}
                        </a>@endadminRoute
                    </div>
                </form>
            </div>

            <!-- Section 3: Two-Factor Authentication (2FA) -->
            <div id="two-factor-settings" class="tile p-4 mt-4" style="border-radius: 16px; border: 1px solid #E2E8F0; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center">
                        <div class="d-flex align-items-center justify-content-center rounded-circle"
                             style="width: 34px; height: 34px; background: #ECFDF5; color: #059669; margin-inline-end: 10px;">
                            <span class="material-symbols-outlined" style="font-size: 19px;">shield</span>
                        </div>
                        <div>
                            <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1.05rem;">
                                {{ __('admin.two_factor.section_title') }}
                            </h5>
                            <small class="text-muted">{{ __('admin.two_factor.section_subtitle') }}</small>
                        </div>
                    </div>
                    @if ($admin->hasTwoFactorEnabled())
                        <span class="badge badge-success px-3 py-2">{{ __('admin.two_factor.enabled') }}</span>
                    @else
                        <span class="badge badge-warning px-3 py-2">{{ __('admin.two_factor.disabled') }}</span>
                    @endif
                </div>

                @if (session('two_factor_recovery_codes'))
                    <div class="alert alert-warning mb-3" style="border-radius: 10px;">
                        <h6 class="font-weight-bold mb-2">{{ __('admin.two_factor.recovery_codes_title') }}</h6>
                        <p class="small mb-2">{{ __('admin.two_factor.recovery_codes_desc') }}</p>
                        <div class="row" dir="ltr">
                            @foreach (session('two_factor_recovery_codes') as $recoveryCode)
                                <div class="col-md-3 col-6 mb-1">
                                    <code class="d-block bg-white border rounded px-2 py-1 text-center font-weight-bold">{{ $recoveryCode }}</code>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! $admin->hasTwoFactorEnabled())
                    @if (config('auth.admin_require_two_factor', true))
                        <div class="alert alert-warning mb-3" style="border-radius: 10px;">
                            <strong>{{ __('admin.messages.two_factor_setup_required') }}</strong>
                        </div>
                    @endif
                    @if (! empty($qrCodeSvg) && ! empty($setupSecret))
                        <div class="border rounded p-3 mb-3 bg-light">
                            <p class="font-weight-bold mb-2">{{ __('admin.two_factor.scan_qr') }}</p>
                            <div class="text-center my-3 bg-white p-3 d-inline-block rounded border">
                                {!! $qrCodeSvg !!}
                            </div>
                            <p class="small text-muted mb-3">
                                {{ __('admin.two_factor.manual_key') }} <code dir="ltr" class="font-weight-bold">{{ $setupSecret }}</code>
                            </p>

                            <form action="{{ route('admin.profile.two-factor.confirm') }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="form-group col-md-6">
                                        <label class="font-weight-bold small">{{ __('admin.two_factor.current_password') }} <span class="text-danger">*</span></label>
                                        <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                                        @error('current_password')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label class="font-weight-bold small">{{ __('admin.two_factor.app_code_label') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="two_factor_code" class="form-control text-center @error('two_factor_code') is-invalid @enderror" dir="ltr" placeholder="123456" required>
                                        @error('two_factor_code')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success font-weight-bold">
                                    {{ __('admin.two_factor.confirm_enable') }}
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="text-muted small mb-3">
                            {{ __('admin.two_factor.recommended_note') }}
                        </p>
                        <form action="{{ route('admin.profile.two-factor.prepare') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary font-weight-bold">
                                {{ __('admin.two_factor.start_setup') }}
                            </button>
                        </form>
                    @endif
                @else
                    <p class="text-success small mb-3">
                        {{ __('admin.two_factor.enabled_since') }} <strong dir="ltr">{{ $admin->two_factor_confirmed_at?->format('Y-m-d H:i') }}</strong>
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <form action="{{ route('admin.profile.two-factor.recovery-codes') }}" method="POST" class="border rounded p-3 h-100">
                                @csrf
                                <h6 class="font-weight-bold mb-2">{{ __('admin.two_factor.regenerate_recovery') }}</h6>
                                <div class="form-group">
                                    <input type="password" name="current_password" class="form-control form-control-sm" placeholder="{{ __('admin.two_factor.current_password') }}" required>
                                </div>
                                <button type="submit" class="btn btn-outline-primary btn-sm">{{ __('admin.two_factor.generate_new_codes') }}</button>
                            </form>
                        </div>

                        <div class="col-md-6 mb-3">
                            <form action="{{ route('admin.profile.two-factor.disable') }}" method="POST" class="border rounded p-3 h-100" data-on-submit="return confirm({{ Js::from((string) (__('admin.two_factor.disable_confirm'))) }});">
                                @csrf
                                @method('DELETE')
                                <h6 class="font-weight-bold text-danger mb-2">{{ __('admin.two_factor.disable_title') }}</h6>
                                <div class="form-group mb-2">
                                    <input type="password" name="current_password" class="form-control form-control-sm" placeholder="{{ __('admin.two_factor.current_password') }}" required>
                                </div>
                                <div class="form-group mb-2">
                                    <input type="text" name="two_factor_code" class="form-control form-control-sm" dir="ltr" placeholder="{{ __('admin.two_factor.disable_code_placeholder') }}" required>
                                </div>
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('admin.two_factor.disable_btn') }}</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    $(document).ready(function() {
        $('.toggle-password').on('click', function() {
            var targetId = $(this).data('target');
            var input = $('#' + targetId);
            var icon = $(this).find('.material-symbols-outlined');

            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.text('visibility_off');
            } else {
                input.attr('type', 'password');
                icon.text('visibility');
            }
        });
    });
</script>
@endpush
