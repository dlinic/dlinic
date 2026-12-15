@extends('layouts.admin.app')

@section('title')
{{ __('apps.edit_config') }} - {{ $app->app_name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-pencil text-primary"></i> {{ __('apps.edit_config') }}</h1>
            <p class="text-muted mb-0">{{ __('apps.edit_config') }}: <strong>{{ $app->clinic ? $app->clinic->name : '' }}</strong></p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.clinic-apps.index')<a href="{{ route('admin.clinic-apps.index') }}">{{ __('apps.white_label_factory') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('apps.edit_config') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-cog"></i> {{ __('apps.edit_config_branding') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.clinic-apps.update')<form action="{{ route('admin.clinic-apps.update', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <!-- Clinic Selection (Disabled / Readonly) -->
                            <div class="col-md-6 form-group">
                                <label for="clinic_id" class="control-label"><strong>{{ __('apps.clinic') }}</strong></label>
                                <input type="text" class="form-control bg-light" value="{{ $app->clinic ? $app->clinic->name . ' (' . $app->clinic->doctor_name . ')' : '-' }}" disabled>
                                <input type="hidden" name="clinic_id" value="{{ $app->clinic_id }}">
                            </div>

                            <!-- App Store Name -->
                            <div class="col-md-6 form-group">
                                <label for="app_name" class="control-label"><strong>{{ __('apps.app_name') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="app_name" id="app_name" class="form-control @error('app_name') is-invalid @enderror" value="{{ old('app_name', $app->app_name) }}" required>
                                @error('app_name')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Android Package Name -->
                            <div class="col-md-6 form-group">
                                <label for="android_package_name" class="control-label"><strong>{{ __('apps.android_package_name') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="android_package_name" id="android_package_name" class="form-control font-monospace @error('android_package_name') is-invalid @enderror" value="{{ old('android_package_name', $app->android_package_name) }}" required>
                                @error('android_package_name')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- iOS Bundle ID -->
                            <div class="col-md-6 form-group">
                                <label for="ios_bundle_id" class="control-label"><strong>{{ __('apps.ios_bundle_id') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="ios_bundle_id" id="ios_bundle_id" class="form-control font-monospace @error('ios_bundle_id') is-invalid @enderror" value="{{ old('ios_bundle_id', $app->ios_bundle_id) }}" required>
                                @error('ios_bundle_id')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Version -->
                            <div class="col-md-3 form-group">
                                <label for="version" class="control-label"><strong>{{ __('apps.version') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="version" id="version" class="form-control @error('version') is-invalid @enderror" value="{{ old('version', $app->version) }}" required>
                                @error('version')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Minimum supported version: older installs must update to continue -->
                            <div class="col-md-3 form-group">
                                <label for="min_supported_version" class="control-label"><strong>{{ __('apps.min_supported_version') }}</strong></label>
                                <input type="text" name="min_supported_version" id="min_supported_version" class="form-control @error('min_supported_version') is-invalid @enderror" value="{{ old('min_supported_version', $app->min_supported_version) }}" placeholder="1.0.0">
                                <small class="form-text text-muted">{{ __('apps.min_supported_version_hint') }}</small>
                                @error('min_supported_version')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Build Number: Read-only دائمًا. يتحكم فيه النظام تلقائيًا فقط
                                 عبر triggerBuild()، لمنع تعارض ترقيم البناء مع المتاجر. -->
                            <div class="col-md-3 form-group">
                                <label class="control-label"><strong>{{ __('apps.build_number') }}</strong></label>
                                <input type="text" class="form-control bg-light" value="Build #{{ $app->build_number ?: 1 }}" disabled>
                            </div>

                            <!-- Primary Color -->
                            <div class="col-md-3 form-group">
                                <label for="primary_color" class="control-label"><strong>{{ __('apps.primary_color') }} <span class="text-danger">*</span></strong></label>
                                <div class="input-group">
                                    <input type="color" id="primary_color_picker" class="form-control form-control-color" value="{{ old('primary_color', $app->primary_color) }}" style="max-width: 60px;">
                                    <input type="text" name="primary_color" id="primary_color" class="form-control @error('primary_color') is-invalid @enderror" value="{{ old('primary_color', $app->primary_color) }}" required>
                                </div>
                                @error('primary_color')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Secondary Color -->
                            <div class="col-md-3 form-group">
                                <label for="secondary_color" class="control-label"><strong>{{ __('apps.secondary_color') }}</strong></label>
                                <div class="input-group">
                                    <input type="color" id="secondary_color_picker" class="form-control form-control-color" value="{{ old('secondary_color', $app->secondary_color) }}" style="max-width: 60px;">
                                    <input type="text" name="secondary_color" id="secondary_color" class="form-control @error('secondary_color') is-invalid @enderror" value="{{ old('secondary_color', $app->secondary_color) }}">
                                </div>
                                @error('secondary_color')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- App Icon Upload -->
                            <div class="col-md-6 form-group">
                                <label for="icon" class="control-label"><strong>{{ __('apps.icon') }}</strong></label>
                                @if($app->icon)
                                    <div class="mb-2">
                                        <img src="{{ $app->icon_thumbnail_url }}" data-fallback-src="{{ $app->icon_url }}" alt="{{ $app->app_name }} - {{ __('apps.icon') }}" width="60" height="60" loading="lazy" decoding="async" class="rounded shadow-sm" style="width: 60px; height: 60px; object-fit: cover;">
                                    </div>
                                @endif
                                <input type="file" name="icon" id="icon" class="form-control-file @error('icon') is-invalid @enderror" accept="image/png,image/jpeg,image/jpg">
                                @error('icon')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Splash Screen Upload -->
                            <div class="col-md-6 form-group">
                                <label for="splash_screen" class="control-label"><strong>{{ __('apps.splash_screen') }}</strong></label>
                                @if($app->splash_screen)
                                    <div class="mb-2">
                                        <img src="{{ $app->splash_thumbnail_url }}" data-fallback-src="{{ $app->splash_url }}" alt="{{ $app->app_name }} - {{ __('apps.splash_screen') }}" width="60" height="60" loading="lazy" decoding="async" class="rounded shadow-sm" style="width: 60px; height: 60px; object-fit: cover;">
                                    </div>
                                @endif
                                <input type="file" name="splash_screen" id="splash_screen" class="form-control-file @error('splash_screen') is-invalid @enderror" accept="image/png,image/jpeg,image/jpg">
                                @error('splash_screen')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Store Description -->
                            <div class="col-md-6 form-group">
                                <label for="store_description" class="control-label"><strong>{{ __('apps.store_description') }} <span class="text-danger">*</span></strong></label>
                                <textarea name="store_description" id="store_description" class="form-control @error('store_description') is-invalid @enderror" rows="4" required>{{ old('store_description', $app->store_description) }}</textarea>
                                @error('store_description')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Store Keywords -->
                            <div class="col-md-6 form-group">
                                <label for="store_keywords" class="control-label"><strong>{{ __('apps.store_keywords') }}</strong></label>
                                <textarea name="store_keywords" id="store_keywords" class="form-control @error('store_keywords') is-invalid @enderror" rows="4">{{ old('store_keywords', $app->store_keywords) }}</textarea>
                                @error('store_keywords')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="tile-footer">
                            <button type="submit" class="btn btn-primary px-4"><i class="fa fa-save"></i> {{ __('apps.save_and_update') }}</button>
                            @adminRoute('admin.clinic-apps.index')<a href="{{ route('admin.clinic-apps.index') }}" class="btn btn-secondary px-4 mr-2">{{ __('apps.cancel') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        $('#primary_color_picker').on('input', function() {
            $('#primary_color').val($(this).val());
        });
        $('#primary_color').on('input', function() {
            if (/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/.test($(this).val())) {
                $('#primary_color_picker').val($(this).val());
            }
        });

        $('#secondary_color_picker').on('input', function() {
            $('#secondary_color').val($(this).val());
        });
        $('#secondary_color').on('input', function() {
            if (/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/.test($(this).val())) {
                $('#secondary_color_picker').val($(this).val());
            }
        });
    });
</script>
@endpush