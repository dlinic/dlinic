@php
    $clinicModel = $currentClinic ?? $clinic ?? null;
    $clinicName = $clinicModel?->name ?? __('العيادة');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" type="text/css" href="{{ asset('admin/css/main.min.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">
    <title>{{ __('ميزة غير مفعلة') }} | {{ $clinicName }}</title>
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh; font-family: 'Cairo', sans-serif;">
    <div class="container" style="max-width: 540px;">
        <div class="card shadow-sm border-0 text-center p-4">
            <div class="card-body">
                <div class="mb-3 text-warning">
                    <span class="material-symbols-outlined" style="font-size: 64px;">lock</span>
                </div>
                <h3 class="font-weight-bold text-dark mb-2">{{ __('الميزة غير مفعّلة في اشتراك العيادة') }}</h3>
                <p class="text-muted mb-3">
                    {{ __('ميزة') }} <strong>{{ $featureName ?? ($featureKey ?? '') }}</strong> {{ __('غير متاحة حالياً لعيادة') }} <strong>{{ $clinicName }}</strong>.
                </p>
                <p class="small text-secondary mb-4">{{ __('يرجى تفعيل الميزة من إدارة المنصة أو ترقية الباقة لتشغيل هذه الشاشة.') }}</p>
                @if(auth('clinic_web')->check() && ($featureKey ?? '') !== 'clinic-web-dashboard')
                    <a href="{{ route('clinic.dashboard') }}" class="btn btn-primary">{{ __('العودة إلى لوحة التحكم') }}</a>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
