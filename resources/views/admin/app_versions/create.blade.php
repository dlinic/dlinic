@extends('layouts.admin.app')

@section('title', __('admin.app_versions.create_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-plus-circle"></i> {{ __('admin.app_versions.create_header') }}</h1>
            <p>{{ __('admin.app_versions.create_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.app_versions.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.app-versions.index')<a href="{{ route('admin.app-versions.index') }}">{{ __('admin.app_versions.breadcrumb') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.app_versions.create_breadcrumb') }}</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2">{{ __('admin.app_versions.form_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.app-versions.store')<form method="POST" action="{{ route('admin.app-versions.store') }}">
                        @csrf

                        <div class="row">
                            <!-- Platform -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.col_platform') }} <span class="text-danger">*</span></label>
                                <select name="platform" class="form-control @error('platform') is-invalid @enderror" required>
                                    <option value="android" {{ old('platform') === 'android' ? 'selected' : '' }}>Android</option>
                                    <option value="ios" {{ old('platform') === 'ios' ? 'selected' : '' }}>iOS</option>
                                    <option value="all" {{ old('platform') === 'all' ? 'selected' : '' }}>{{ __('admin.app_versions.platform_all') }}</option>
                                </select>
                                @error('platform')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- App Type -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.col_app_type') }} <span class="text-danger">*</span></label>
                                <select name="app_type" class="form-control @error('app_type') is-invalid @enderror" required>
                                    <option value="patient" {{ old('app_type') === 'patient' ? 'selected' : '' }}>{{ __('admin.app_versions.type_patient') }}</option>
                                    <option value="doctor" {{ old('app_type') === 'doctor' ? 'selected' : '' }}>{{ __('admin.app_versions.type_doctor') }}</option>
                                    <option value="unified" {{ old('app_type') === 'unified' ? 'selected' : '' }}>{{ __('admin.app_versions.type_unified_option') }}</option>
                                </select>
                                @error('app_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Min Supported Version -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.col_min_version') }} <span class="text-danger">*</span></label>
                                <input type="text" name="min_supported_version" class="form-control @error('min_supported_version') is-invalid @enderror"
                                       value="{{ old('min_supported_version', '1.0.0') }}" placeholder="{{ __('admin.app_versions.min_version_placeholder') }}" required dir="ltr">
                                <small class="form-text text-muted">{{ __('admin.app_versions.min_version_hint') }}</small>
                                @error('min_supported_version')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Latest Version -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.col_latest_version') }} <span class="text-danger">*</span></label>
                                <input type="text" name="latest_version" class="form-control @error('latest_version') is-invalid @enderror"
                                       value="{{ old('latest_version', '1.1.0') }}" placeholder="{{ __('admin.app_versions.latest_version_placeholder') }}" required dir="ltr">
                                <small class="form-text text-muted">{{ __('admin.app_versions.latest_version_hint') }}</small>
                                @error('latest_version')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Google Play URL -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.google_play_url') }}</label>
                                <input type="url" name="google_play_url" class="form-control @error('google_play_url') is-invalid @enderror"
                                       value="{{ old('google_play_url') }}" placeholder="https://play.google.com/store/apps/details?id=..." dir="ltr">
                                @error('google_play_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- App Store URL -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.app_store_url') }}</label>
                                <input type="url" name="app_store_url" class="form-control @error('app_store_url') is-invalid @enderror"
                                       value="{{ old('app_store_url') }}" placeholder="https://apps.apple.com/app/..." dir="ltr">
                                @error('app_store_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Update Dialog Title & Message -->
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.update_title_label') }}</label>
                                <input type="text" name="update_title" class="form-control @error('update_title') is-invalid @enderror"
                                       value="{{ old('update_title', __('admin.app_versions.update_title_default')) }}" placeholder="{{ __('admin.app_versions.update_title_placeholder') }}">
                                @error('update_title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.update_title_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="update_title_en" class="form-control @error('update_title_en') is-invalid @enderror"
                                       value="{{ old('update_title_en') }}" placeholder="English update title" dir="ltr" maxlength="191">
                                @error('update_title_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.update_message_label') }}</label>
                                <textarea name="update_message" rows="3" class="form-control @error('update_message') is-invalid @enderror"
                                          placeholder="{{ __('admin.app_versions.update_message_placeholder') }}">{{ old('update_message', __('admin.app_versions.update_message_default')) }}</textarea>
                                @error('update_message')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.app_versions.update_message_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <textarea name="update_message_en" rows="3" class="form-control @error('update_message_en') is-invalid @enderror"
                                          placeholder="English update message" dir="ltr" maxlength="1000">{{ old('update_message_en') }}</textarea>
                                @error('update_message_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Options Checkboxes -->
                        <div class="form-group border p-3 rounded bg-light">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="hidden" name="is_force_update" value="0">
                                <input type="checkbox" name="is_force_update" value="1" class="custom-control-input" id="forceUpdateCheck" {{ old('is_force_update') ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-danger" for="forceUpdateCheck">
                                    {{ __('admin.app_versions.force_update_checkbox') }}
                                </label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="activeCheck" {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="activeCheck">
                                    {{ __('admin.app_versions.is_active_checkbox') }}
                                </label>
                            </div>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            @adminRoute('admin.app-versions.index')<a href="{{ route('admin.app-versions.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-right"></i> {{ __('admin.app_versions.cancel_back') }}
                            </a>@endadminRoute
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> {{ __('admin.app_versions.save_rule_btn') }}
                            </button>
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection
