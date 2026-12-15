@extends('layouts.admin.app')

@section('title')
{{ __('apps.create_new') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-plus-circle text-primary"></i> {{ __('apps.create_new') }}</h1>
            <p class="text-muted mb-0">{{ __('apps.apps_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.clinic-apps.index')<a href="{{ route('admin.clinic-apps.index') }}">{{ __('apps.white_label_factory') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('apps.create_new') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-cog"></i> {{ __('apps.config_setup_header') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.clinic-apps.store')<form action="{{ route('admin.clinic-apps.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                            <!-- Clinic (Read-only — تُؤخذ تلقائيًا من سياق العيادة، وليست اختيارًا حرًا) -->
                            <div class="col-md-6 form-group">
                                <label for="clinic_display" class="control-label"><strong>{{ __('apps.clinic') }}</strong></label>
                                <input type="text" id="clinic_display" class="form-control bg-light" value="{{ $clinic->name }} ({{ $clinic->doctor_name }})" disabled>
                                <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                            </div>

                            <!-- App Store Name -->
                            <div class="col-md-6 form-group">
                                <label for="app_name" class="control-label"><strong>{{ __('apps.app_name') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="app_name" id="app_name" class="form-control @error('app_name') is-invalid @enderror" value="{{ old('app_name', __('apps.app_default_name', ['doctor' => $clinic->doctor_name])) }}" placeholder="{{ __('apps.app_name_placeholder') }}" required>
                                <small class="form-text text-muted">{{ __('apps.app_name_unique_hint') }}</small>
                                @error('app_name')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Android Package Name -->
                            <div class="col-md-6 form-group">
                                <label for="android_package_name" class="control-label"><strong>{{ __('apps.android_package_name') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="android_package_name" id="android_package_name" class="form-control font-monospace @error('android_package_name') is-invalid @enderror" value="{{ old('android_package_name', 'com.myclinic.clinic' . $clinic->id) }}" placeholder="com.myclinic.clinic1" required>
                                <small class="form-text text-muted">{{ __('apps.android_package_hint') }}</small>
                                @error('android_package_name')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- iOS Bundle ID -->
                            <div class="col-md-6 form-group">
                                <label for="ios_bundle_id" class="control-label"><strong>{{ __('apps.ios_bundle_id') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="ios_bundle_id" id="ios_bundle_id" class="form-control font-monospace @error('ios_bundle_id') is-invalid @enderror" value="{{ old('ios_bundle_id', 'com.myclinic.clinic' . $clinic->id) }}" placeholder="com.myclinic.clinic1" required>
                                <small class="form-text text-muted">{{ __('apps.ios_bundle_hint') }}</small>
                                @error('ios_bundle_id')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Version -->
                            <div class="col-md-4 form-group">
                                <label for="version" class="control-label"><strong>{{ __('apps.version') }} <span class="text-danger">*</span></strong></label>
                                <input type="text" name="version" id="version" class="form-control @error('version') is-invalid @enderror" value="{{ old('version', '1.0.0') }}" placeholder="1.0.0" required>
                                @error('version')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Minimum supported version: older installs must update to continue -->
                            <div class="col-md-3 form-group">
                                <label for="min_supported_version" class="control-label"><strong>{{ __('apps.min_supported_version') }}</strong></label>
                                <input type="text" name="min_supported_version" id="min_supported_version" class="form-control @error('min_supported_version') is-invalid @enderror" value="{{ old('min_supported_version', '') }}" placeholder="1.0.0">
                                <small class="form-text text-muted">{{ __('apps.min_supported_version_hint') }}</small>
                                @error('min_supported_version')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Build Number: Read-only دائمًا. رقم يتحكم فيه النظام تلقائيًا فقط
                                 عند الضغط على "بدء البناء" (triggerBuild)، لمنع تعارض الترقيم مع
                                 المتاجر (Google Play / App Store ترفض رقم بناء أقل من أو يساوي السابق). -->
                            <div class="col-md-4 form-group">
                                <label class="control-label"><strong>{{ __('apps.build_number') }}</strong></label>
                                <input type="text" class="form-control bg-light" value="{{ __('apps.build_number_auto_hint') }}" disabled>
                            </div>

                            <!-- Primary Color -->
                            <div class="col-md-4 form-group">
                                <label for="primary_color" class="control-label"><strong>{{ __('apps.primary_color') }} <span class="text-danger">*</span></strong></label>
                                <div class="input-group">
                                    <input type="color" id="primary_color_picker" class="form-control form-control-color" value="{{ old('primary_color', $clinic->primary_color ?: '#1E6BFF') }}" style="max-width: 60px;">
                                    <input type="text" name="primary_color" id="primary_color" class="form-control @error('primary_color') is-invalid @enderror" value="{{ old('primary_color', $clinic->primary_color ?: '#1E6BFF') }}" placeholder="#1E6BFF" required>
                                </div>
                                @error('primary_color')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Secondary Color -->
                            <div class="col-md-6 form-group">
                                <label for="secondary_color" class="control-label"><strong>{{ __('apps.secondary_color') }}</strong></label>
                                <div class="input-group">
                                    <input type="color" id="secondary_color_picker" class="form-control form-control-color" value="{{ old('secondary_color', $clinic->secondary_color ?: '#0D9488') }}" style="max-width: 60px;">
                                    <input type="text" name="secondary_color" id="secondary_color" class="form-control @error('secondary_color') is-invalid @enderror" value="{{ old('secondary_color', $clinic->secondary_color ?: '#0D9488') }}" placeholder="#0D9488">
                                </div>
                                @error('secondary_color')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- App Icon Upload (إجباري) -->
                            <div class="col-md-6 form-group">
                                <label for="icon" class="control-label"><strong>{{ __('apps.icon') }} <span class="text-danger">*</span> <small class="text-muted">{{ __('apps.icon_dimensions_hint') }}</small></strong></label>
                                <input type="file" name="icon" id="icon" class="form-control-file @error('icon') is-invalid @enderror" accept="image/png,image/jpeg,image/jpg" required>
                                @error('icon')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Splash Screen Upload (إجباري) -->
                            <div class="col-md-6 form-group">
                                <label for="splash_screen" class="control-label"><strong>{{ __('apps.splash_screen') }} <span class="text-danger">*</span> <small class="text-muted">{{ __('apps.splash_dimensions_hint') }}</small></strong></label>
                                <input type="file" name="splash_screen" id="splash_screen" class="form-control-file @error('splash_screen') is-invalid @enderror" accept="image/png,image/jpeg,image/jpg" required>
                                @error('splash_screen')
                                    <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Store Description -->
                            <div class="col-md-6 form-group">
                                <label for="store_description" class="control-label"><strong>{{ __('apps.store_description') }} <span class="text-danger">*</span></strong></label>
                                <textarea name="store_description" id="store_description" class="form-control @error('store_description') is-invalid @enderror" rows="4" placeholder="{{ __('apps.store_desc_hint') }}" required>{{ old('store_description', __('apps.default_store_desc', ['clinic' => $clinic->name])) }}</textarea>
                                @error('store_description')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Store Keywords -->
                            <div class="col-md-6 form-group">
                                <label for="store_keywords" class="control-label"><strong>{{ __('apps.store_keywords') }} <small class="text-muted">{{ __('apps.store_keywords_hint') }}</small></strong></label>
                                <textarea name="store_keywords" id="store_keywords" class="form-control @error('store_keywords') is-invalid @enderror" rows="4" placeholder="{{ __('apps.store_keywords_placeholder') }}">{{ old('store_keywords', __('apps.default_keywords')) }}</textarea>
                                @error('store_keywords')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="tile-footer">
                            <button type="submit" class="btn btn-primary px-4"><i class="fa fa-check-circle"></i> {{ __('apps.save_and_update') }}</button>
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
