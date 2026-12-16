@extends('layouts.clinic.app')

@section('title', __('ملف العيادة'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-hospital-o"></i> {{ __('ملف العيادة وبيانات التواصل') }}</h1>
    </div>
</div>

<div class="tile">
    <form action="{{ route('clinic.clinic-profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-row">
            <div class="form-group col-md-6">
                <label>{{ __('اسم العيادة (عربي)') }} *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $data['name'] ?? '') }}" required>
            </div>
            <div class="form-group col-md-6">
                <label>{{ __('اسم العيادة (إنجليزي)') }}</label>
                <input type="text" name="name_en" class="form-control" value="{{ old('name_en', $data['name_en'] ?? '') }}">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>{{ __('اسم الطبيب') }}</label>
                <input type="text" name="doctor_name" class="form-control" value="{{ old('doctor_name', $data['doctor_name'] ?? '') }}">
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('هاتف الطبيب') }}</label>
                <input type="text" name="doctor_phone" class="form-control" dir="ltr" value="{{ old('doctor_phone', $data['doctor_phone'] ?? '') }}">
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('البريد الإلكتروني للطبيب') }}</label>
                <input type="email" name="doctor_email" class="form-control" dir="ltr" value="{{ old('doctor_email', $data['doctor_email'] ?? '') }}">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label>{{ __('العنوان (عربي)') }}</label>
                <input type="text" name="address" class="form-control" value="{{ old('address', $data['address'] ?? '') }}">
            </div>
            <div class="form-group col-md-6">
                <label>{{ __('رابط خرائط جوجل') }}</label>
                <input type="url" name="google_maps_url" class="form-control" dir="ltr" value="{{ old('google_maps_url', $data['google_maps_url'] ?? '') }}">
            </div>
        </div>
        <div class="form-group">
            <label>{{ __('وصف العيادة') }}</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description', $data['description'] ?? '') }}</textarea>
        </div>
        <div class="form-row">
            <div class="form-group col-md-3">
                <label>{{ __('اللون الأساسي') }} *</label>
                <input type="color" name="primary_color" class="form-control" value="{{ old('primary_color', $data['primary_color'] ?? '#1E6BFF') }}" required>
            </div>
            <div class="form-group col-md-3">
                <label>{{ __('اللون الثانوي') }}</label>
                <input type="color" name="secondary_color" class="form-control" value="{{ old('secondary_color', $data['secondary_color'] ?? '#0F172A') }}">
            </div>
            <div class="form-group col-md-3">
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
                <div class="d-flex align-items-center mb-2" style="gap: 8px;">
                    <img src="{{ $previewLogo }}" data-fallback-src="{{ $fallbackLogo }}" alt="{{ $data['name'] ?? '' }}" style="width: 40px; height: 40px; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; padding: 3px;">
                    <input type="file" name="logo" class="form-control-file" accept="image/*">
                </div>
            </div>
            <div class="form-group col-md-3">
                <label>{{ __('صورة الطبيب') }}</label>
                <input type="file" name="doctor_photo" class="form-control-file" accept="image/*">
            </div>
        </div>
        <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-save"></i> {{ __('حفظ التغييرات') }}</button>
    </form>
</div>
@endsection
