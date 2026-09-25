@extends('layouts.admin.app')

@section('title')
{{ __('auth.edit_profile') }}
@endsection

@section('content')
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
                <a href="{{ route('admin.dashboard') }}">{{ __('admins.home') }}</a>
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
                        {{ __('admins.admins') }} (Super Admin)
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
                        <span class="text-muted" style="font-size: 12.5px;">{{ __('auth.password_change_hint') }}</span>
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

                        <a href="{{ route('admin.dashboard') }}" 
                           class="btn btn-light border px-4 py-2 text-secondary font-weight-bold d-inline-flex align-items-center" 
                           style="border-radius: 8px; font-size: 13.5px;">
                            <span class="material-symbols-outlined" style="font-size: 18px; margin-inline-end: 6px;">close</span>
                            {{ __('admins.cancel') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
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
