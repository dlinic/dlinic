@extends('layouts.clinic.app')

@section('title', __('التحليلات والذكاء الإداري'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-line-chart"></i> {{ __('التحليلات ومؤشرات الأداء') }}</h1>
        <p>{{ $data['period'] ?? '' }}</p>
    </div>
</div>

<div class="tile mb-4">
    <form method="GET" action="{{ route('clinic.analytics') }}" class="form-row align-items-end">
        <div class="col-md-4 mb-2">
            <label>{{ __('الفترة') }}</label>
            <select name="period" class="form-control">
                <option value="this_month" @selected(($data['selected_period'] ?? '') === 'this_month')>{{ __('الشهر الحالي') }}</option>
                <option value="last_month" @selected(($data['selected_period'] ?? '') === 'last_month')>{{ __('الشهر السابق') }}</option>
                <option value="today" @selected(($data['selected_period'] ?? '') === 'today')>{{ __('اليوم') }}</option>
                <option value="this_week" @selected(($data['selected_period'] ?? '') === 'this_week')>{{ __('الأسبوع الحالي') }}</option>
                <option value="this_year" @selected(($data['selected_period'] ?? '') === 'this_year')>{{ __('العام الحالي') }}</option>
                <option value="all" @selected(($data['selected_period'] ?? '') === 'all')>{{ __('كافة الفترات') }}</option>
            </select>
        </div>
        <div class="col-md-5 mb-2">
            <label>{{ __('الفرع') }}</label>
            <select name="branch_id" class="form-control">
                <option value="">{{ __('جميع الفروع') }}</option>
                @foreach(($data['branches_list'] ?? []) as $br)
                    <option value="{{ $br['id'] }}" @selected((string) ($data['selected_branch_id'] ?? '') === (string) $br['id'])>{{ $br['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 mb-2">
            <button type="submit" class="btn btn-clinic-primary btn-block">{{ __('تحديث') }}</button>
        </div>
    </form>
</div>

@php $kpis = $data['kpis'] ?? []; @endphp
<div class="row mb-4">
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('إجمالي المواعيد') }}</small><h3 class="mb-0">{{ (int) ($kpis['total_appointments'] ?? 0) }}</h3></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('معدل الإنجاز') }}</small><h3 class="mb-0 text-success">{{ $kpis['completion_rate'] ?? 0 }}%</h3></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('عدم الحضور') }}</small><h3 class="mb-0 text-warning">{{ $kpis['no_show_rate'] ?? 0 }}%</h3></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('إجمالي الإيرادات') }}</small><h3 class="mb-0 text-primary">{{ $data['revenue']['gross_total_fmt'] ?? '0' }}</h3></div></div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="tile h-100">
            <h4 class="tile-title">{{ __('الاحتفاظ بالمرضى والتوزيع') }}</h4>
            <p>{{ __('حجوزات بالعيادة:') }} <strong>{{ (int) ($kpis['in_clinic_count'] ?? 0) }}</strong></p>
            <p>{{ __('استشارات عن بُعد:') }} <strong>{{ (int) ($kpis['telehealth_count'] ?? 0) }}</strong></p>
            <p>{{ __('معدل الحضور:') }} <strong>{{ $kpis['attendance_rate'] ?? 0 }}%</strong></p>
            <p class="mb-0">{{ __('معدل الإلغاء:') }} <strong>{{ $kpis['cancellation_rate'] ?? 0 }}%</strong></p>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="tile h-100">
            <h4 class="tile-title">{{ __('ساعات وأيام الذروة') }}</h4>
            <p class="text-muted small">{{ __('أكثر الأوقات ازدحاماً في العيادة') }}</p>
            @forelse(($data['peak_days'] ?? []) as $dayLabel => $count)
                <div class="d-flex justify-content-between border-bottom py-1">
                    <span>{{ is_array($count) ? ($count['label'] ?? $dayLabel) : $dayLabel }}</span>
                    <strong>{{ is_array($count) ? ($count['count'] ?? 0) : $count }}</strong>
                </div>
            @empty
                <p class="text-muted mb-0">{{ __('لا توجد بيانات كافية بعد.') }}</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
