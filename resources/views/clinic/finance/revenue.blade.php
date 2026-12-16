@extends('layouts.clinic.app')

@section('title', __('تقرير الإيرادات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-bar-chart"></i> {{ __('التقرير المالي والإيرادات') }}</h1>
        <p>{{ $data['period'] ?? '' }}</p>
    </div>
</div>

<div class="tile mb-4">
    <form method="GET" action="{{ route('clinic.revenue-report') }}" class="form-row align-items-end">
        <div class="col-md-4 mb-2">
            <label>{{ __('الفترة') }}</label>
            <select name="period" class="form-control">
                <option value="this_month" @selected(($data['selected_period'] ?? '') === 'this_month')>{{ __('هذا الشهر') }}</option>
                <option value="last_month" @selected(($data['selected_period'] ?? '') === 'last_month')>{{ __('الشهر الماضي') }}</option>
                <option value="today" @selected(($data['selected_period'] ?? '') === 'today')>{{ __('اليوم') }}</option>
                <option value="this_week" @selected(($data['selected_period'] ?? '') === 'this_week')>{{ __('هذا الأسبوع') }}</option>
                <option value="this_year" @selected(($data['selected_period'] ?? '') === 'this_year')>{{ __('هذا العام') }}</option>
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
            <button type="submit" class="btn btn-clinic-primary btn-block">{{ __('عرض التقرير') }}</button>
        </div>
    </form>
</div>

<div class="row mb-4">
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('المحصل') }}</small><h4 class="text-success mb-0">{{ $data['totals']['paid'] ?? '0' }}</h4></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('المعلق') }}</small><h4 class="text-warning mb-0">{{ $data['totals']['pending'] ?? '0' }}</h4></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('المسترد') }}</small><h4 class="text-danger mb-0">{{ $data['totals']['refunded'] ?? '0' }}</h4></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('عدد الحجوزات') }}</small><h4 class="text-primary mb-0">{{ (int) ($data['totals']['appointments'] ?? 0) }}</h4></div></div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="tile h-100">
            <h4 class="tile-title">{{ __('الإيرادات حسب الخدمة') }}</h4>
            <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead><tr><th>{{ __('الخدمة') }}</th><th>{{ __('العدد') }}</th><th>{{ __('الإيراد') }}</th></tr></thead>
                <tbody>
                    @forelse(($data['by_service'] ?? []) as $row)
                        <tr><td>{{ $row['service'] ?? '-' }}</td><td>{{ $row['count'] ?? 0 }}</td><td><strong>{{ $row['revenue'] ?? '0' }}</strong></td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted">{{ __('لا توجد بيانات.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="tile h-100">
            <h4 class="tile-title">{{ __('الإيرادات حسب الفرع') }}</h4>
            <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead><tr><th>{{ __('الفرع') }}</th><th>{{ __('النسبة') }}</th><th>{{ __('الإيراد') }}</th></tr></thead>
                <tbody>
                    @forelse(($data['by_branch'] ?? []) as $row)
                        <tr><td>{{ $row['branch'] ?? '-' }}</td><td>{{ $row['pct'] ?? 0 }}%</td><td><strong>{{ $row['revenue'] ?? '0' }}</strong></td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted">{{ __('لا توجد بيانات.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
@endsection
