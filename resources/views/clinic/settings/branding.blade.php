@extends('layouts.clinic.app')

@section('title', __('الهوية والألوان'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-paint-brush"></i> {{ __('هوية العيادة والألوان والشعار') }}</h1>
    </div>
</div>

<div class="tile">
    <form action="{{ route('clinic.branding.save') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-row">
            <div class="form-group col-md-6">
                <label>{{ __('اسم العيادة / العلامة التجارية') }} *</label>
                <input type="text" name="clinic_name" class="form-control" value="{{ old('clinic_name', $data['clinic_name'] ?? '') }}" required>
            </div>
            <div class="form-group col-md-6">
                <label>{{ __('الاسم بالإنجليزية') }}</label>
                <input type="text" name="app_name_en" class="form-control" value="{{ old('app_name_en', $data['app_name_en'] ?? '') }}">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label>{{ __('الشعار اللفظي (Tagline)') }}</label>
                <input type="text" name="tagline" class="form-control" value="{{ old('tagline', $data['tagline'] ?? '') }}">
            </div>
            <div class="form-group col-md-6">
                <label>{{ __('الشعار اللفظي بالإنجليزية') }}</label>
                <input type="text" name="tagline_en" class="form-control" value="{{ old('tagline_en', $data['tagline_en'] ?? '') }}">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>{{ __('اللون الأساسي') }} *</label>
                <input type="color" name="primary_color" class="form-control" value="{{ old('primary_color', $data['primary_color'] ?? '#1E6BFF') }}" required>
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('اللون الثانوي') }}</label>
                <input type="color" name="secondary_color" class="form-control" value="{{ old('secondary_color', $data['secondary_color'] ?? '#0F172A') }}">
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('شعار العيادة') }}</label>
                @php
                    $clinicModel = $currentClinic ?? $clinic ?? null;
                    $fallbackLogo = asset('images/dlinic/Dlinic_Logo_Transparent.webp');
                    $rawLogoPath = ltrim((string) ($clinicModel?->logo ?? ''), '/');
                    $hasLocalLogo = $rawLogoPath !== '' && (
                        str_starts_with($rawLogoPath, 'http://') ||
                        str_starts_with($rawLogoPath, 'https://') ||
                        file_exists(public_path('storage/' . $rawLogoPath)) ||
                        file_exists(public_path($rawLogoPath))
                    );
                    $previewLogo = ($hasLocalLogo && $clinicModel?->logo_url) ? $clinicModel->logo_url : $fallbackLogo;
                @endphp
                <div class="d-flex align-items-center mb-2" style="gap: 10px;">
                    <img src="{{ $previewLogo }}" data-fallback-src="{{ $fallbackLogo }}" alt="{{ $data['clinic_name'] ?? '' }}" style="width: 48px; height: 48px; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; padding: 4px;">
                    <input type="file" name="logo" class="form-control-file" accept="image/*">
                </div>
            </div>
        </div>
        <div class="pt-3 border-top d-flex justify-content-start">
            <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-save"></i> {{ __('حفظ الهوية') }}</button>
        </div>
    </form>
</div>
@endsection
