@extends('layouts.admin.app')

@section('title')
{{ __('dashboard.title') }}
@endsection

@section('content')
<div class="app-title">
    <div>
        <h1><span class="material-symbols-outlined">analytics</span> {{ __('dashboard.title') }}</h1>
        <p class="text-muted mb-0 small">{{ __('dashboard.dashboard_desc') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb d-flex align-items-center">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><span class="material-symbols-outlined sm">home</span></a></li>
        <li class="breadcrumb-item active">{{ __('dashboard.title') }}</li>
    </ul>
</div>

<!-- Header Controls -->
<div class="row mb-4">
    <div class="col-md-12 d-flex justify-content-end">
        <a href="?refresh=1" class="btn btn-outline-primary">
            <span class="material-symbols-outlined sm">refresh</span> {{ __('dashboard.refresh') }}
        </a>
    </div>
</div>

<!-- Top KPI Summary Row 1 -->
<div class="row">
    <!-- Total Clinics Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="widget-small primary shadow-sm">
            <div class="widget-small-top">
                <div class="info">
                    <h4>{{ __('dashboard.total_clinics') }}</h4>
                    <div class="kpi-value">{{ $stats['clinics']['total'] }}</div>
                </div>
                <div class="icon">
                    <span class="material-symbols-outlined">local_hospital</span>
                </div>
            </div>
            <div class="mt-2 d-flex gap-2 flex-wrap">
                <span class="badge badge-success">
                    <span class="material-symbols-outlined sm">check_circle</span> {{ __('dashboard.active_clinics') }}: {{ $stats['clinics']['active'] }}
                </span>
                <span class="badge badge-danger">
                    <span class="material-symbols-outlined sm">block</span> {{ __('dashboard.suspended_clinics') }}: {{ $stats['clinics']['suspended'] }}
                </span>
            </div>
        </div>
    </div>

    <!-- Financial Revenues Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="widget-small warning shadow-sm">
            <div class="widget-small-top">
                <div class="info">
                    <h4>{{ __('dashboard.monthly_revenue') }}</h4>
                    <div class="kpi-value">{{ number_format($stats['revenues']['monthly'], 2) }} <small style="font-size: 13px; font-weight: 600;">{{ __('dashboard.currency') }}</small></div>
                </div>
                <div class="icon">
                    <span class="material-symbols-outlined">payments</span>
                </div>
            </div>
            <div class="mt-2 text-muted small">
                {{ __('dashboard.total_revenue') }}: <b>{{ number_format($stats['revenues']['total'], 2) }} {{ __('dashboard.currency') }}</b>
            </div>
        </div>
    </div>

    <!-- Total Platform Users Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="widget-small info shadow-sm">
            <div class="widget-small-top">
                <div class="info">
                    <h4>{{ __('dashboard.total_staff') }}</h4>
                    <div class="kpi-value">{{ $stats['users_and_staff']['total_staff'] + $stats['users_and_staff']['patients'] }}</div>
                </div>
                <div class="icon">
                    <span class="material-symbols-outlined">group</span>
                </div>
            </div>
            <div class="mt-2 text-muted small">
                <span>{{ __('dashboard.doctors') }}: <b>{{ $stats['users_and_staff']['doctors'] }}</b></span>
                <span class="mx-1">|</span>
                <span>{{ __('dashboard.secretaries') }}: <b>{{ $stats['users_and_staff']['secretaries'] }}</b></span>
                <div class="mt-1">{{ __('dashboard.patients') }}: <b>{{ $stats['users_and_staff']['patients'] }}</b></div>
            </div>
        </div>
    </div>

    <!-- Mobile Build Factory Apps Card (1.6) -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="widget-small danger shadow-sm">
            <div class="widget-small-top">
                <div class="info">
                    <h4>{{ __('dashboard.mobile_apps') }}</h4>
                    <div class="kpi-value">{{ $stats['apps']['total'] }}</div>
                </div>
                <div class="icon">
                    <span class="material-symbols-outlined">smartphone</span>
                </div>
            </div>
            <div class="mt-2 text-muted small d-flex flex-wrap align-items-center">
                <span>{{ __('dashboard.published_apps') }}: <b class="text-success">{{ $stats['apps']['published'] }}</b></span>
                <span class="mx-1 text-muted">|</span>
                <span>{{ __('dashboard.total_builds') }}: <b>{{ $stats['apps']['total_builds'] }}</b></span>
            </div>
        </div>
    </div>
</div>

<!-- Secondary KPI Summary Row 2 -->
<div class="row mb-2">
    <!-- Overdue Clinics Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="tile p-3 shadow-sm h-100 mb-0 d-flex flex-column justify-content-between" style="border-right: 4px solid var(--clinic-danger) !important;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="text-secondary mb-1 d-flex align-items-center gap-1 font-weight-bold">
                        <span class="material-symbols-outlined sm text-danger">warning</span>
                        {{ __('dashboard.overdue_clinics') }}
                    </h6>
                    <h3 class="mb-0 text-danger font-weight-bold" style="font-size: 26px;">{{ $stats['clinics']['overdue'] }}</h3>
                </div>
                <div class="kpi-icon-badge danger" style="width: 42px; height: 42px; min-width: 42px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">schedule</span>
                </div>
            </div>
            <small class="text-muted mt-2 d-block">{{ __('dashboard.unpaid_invoices') }}: <b>{{ number_format($stats['revenues']['unpaid_amount'], 2) }} {{ __('dashboard.currency') }}</b></small>
        </div>
    </div>

    <!-- Feature Flags & Addons Card (1.5) -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="tile p-3 shadow-sm h-100 mb-0 d-flex flex-column justify-content-between" style="border-right: 4px solid var(--clinic-info) !important;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="text-secondary mb-1 d-flex align-items-center gap-1 font-weight-bold">
                        <span class="material-symbols-outlined sm text-info">extension</span>
                        {{ __('dashboard.active_addons') }}
                    </h6>
                    <h3 class="mb-0 text-info font-weight-bold" style="font-size: 26px;">{{ $stats['features']['total_addons'] }}</h3>
                </div>
                <div class="kpi-icon-badge info" style="width: 42px; height: 42px; min-width: 42px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">widgets</span>
                </div>
            </div>
            <small class="text-muted mt-2 d-block">{{ __('dashboard.popular_addon') }}: <b>{{ $stats['features']['popular_addon'] }}</b></small>
        </div>
    </div>

    <!-- ARPU & Popular Package Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="tile p-3 shadow-sm h-100 mb-0 d-flex flex-column justify-content-between" style="border-right: 4px solid var(--clinic-success) !important;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="text-secondary mb-1 d-flex align-items-center gap-1 font-weight-bold">
                        <span class="material-symbols-outlined sm text-success">trending_up</span>
                        {{ __('dashboard.arpu') }}
                    </h6>
                    <h3 class="mb-0 text-success font-weight-bold" style="font-size: 26px;">{{ number_format($stats['revenues']['arpu'], 2) }} <small style="font-size: 13px;">{{ __('dashboard.currency') }}</small></h3>
                </div>
                <div class="kpi-icon-badge success" style="width: 42px; height: 42px; min-width: 42px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">inventory_2</span>
                </div>
            </div>
            <small class="text-muted mt-2 d-block">{{ __('dashboard.popular_package') }}: <b>{{ $stats['packages']['popular_package'] }}</b></small>
        </div>
    </div>

    <!-- Appointments & Bookings Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="tile p-3 shadow-sm h-100 mb-0 d-flex flex-column justify-content-between" style="border-right: 4px solid var(--clinic-warning) !important;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="text-secondary mb-1 d-flex align-items-center gap-1 font-weight-bold">
                        <span class="material-symbols-outlined sm text-warning">event_available</span>
                        {{ __('dashboard.appointments') }}
                    </h6>
                    <h3 class="mb-0 text-warning font-weight-bold" style="font-size: 26px;">{{ $stats['users_and_staff']['appointments'] }}</h3>
                </div>
                <div class="kpi-icon-badge warning" style="width: 42px; height: 42px; min-width: 42px;">
                    <span class="material-symbols-outlined" style="font-size: 20px;">calendar_month</span>
                </div>
            </div>
            <small class="text-muted mt-2 d-block">{{ __('dashboard.total_appointments_registered') }}</small>
        </div>
    </div>
</div>

<!-- Charts Section Row 3 -->
<div class="row">
    <!-- Revenue & Clinic Growth Chart -->
    <div class="col-md-8 mb-4">
        <div class="tile shadow-sm h-100 mb-0">
            <h3 class="tile-title text-primary">
                <span class="material-symbols-outlined">show_chart</span>
                {{ __('dashboard.revenue_growth') }} & {{ __('dashboard.clinic_growth') }} ({{ now()->year }})
            </h3>
            <div class="embed-responsive embed-responsive-21by9">
                <canvas class="embed-responsive-item" id="mainAnalyticsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Mobile App Status Doughnut Chart -->
    <div class="col-md-4 mb-4">
        <div class="tile shadow-sm h-100 mb-0">
            <h3 class="tile-title text-dark">
                <span class="material-symbols-outlined">pie_chart</span>
                {{ __('dashboard.app_distribution') }}
            </h3>
            <div class="embed-responsive embed-responsive-1by1">
                <canvas class="embed-responsive-item" id="appStatusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Details Data Tables Section Row 4 -->
<div class="row mt-2">
    <!-- Overdue Clinics Table -->
    <div class="col-md-6 mb-4">
        <div class="tile shadow-sm mb-0">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h3 class="tile-title text-danger mb-0">
                    <span class="material-symbols-outlined">warning</span>
                    {{ __('dashboard.overdue_clinics_list') }}
                </h3>
                <a class="btn btn-sm btn-outline-danger" href="{{ route('admin.subscriptions.index') }}">
                    <span class="material-symbols-outlined sm">list</span>
                    {{ __('dashboard.view_all') }}
                </a>
            </div>
            <div class="tile-body">
                @if(count($stats['overdue_clinics_list']) > 0)
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="bg-danger text-white">
                            <tr>
                                <th>{{ __('dashboard.clinic') }}</th>
                                <th>{{ __('dashboard.expiry_date') }}</th>
                                <th>{{ __('dashboard.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stats['overdue_clinics_list'] as $clinic)
                            <tr>
                                <td>
                                    <strong>{{ $clinic->name }}</strong>
                                    <br><small class="text-muted">{{ $clinic->activeSubscription && $clinic->activeSubscription->package ? $clinic->activeSubscription->package->name : '-' }}</small>
                                </td>
                                <td>
                                    <span class="badge badge-danger p-1">{{ $clinic->ends_at ? $clinic->ends_at->format('Y-m-d') : '-' }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-sm btn-outline-success">
                                        <span class="material-symbols-outlined sm">refresh</span>
                                        {{ __('dashboard.renew') }}
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="alert alert-success text-center py-4 mb-0 rounded-xl">
                    <span class="material-symbols-outlined d-block mb-2" style="font-size: 36px;">check_circle</span>
                    {{ __('dashboard.no_overdue_clinics') }}
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Activity Logs Table -->
    <div class="col-md-6 mb-4">
        <div class="tile shadow-sm mb-0">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h3 class="tile-title text-info mb-0">
                    <span class="material-symbols-outlined">history</span>
                    {{ __('dashboard.recent_activities') }}
                </h3>
            </div>
            <div class="tile-body">
                @if(count($stats['recent_activities']) > 0)
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead>
                            <tr>
                                <th>{{ __('dashboard.action') }}</th>
                                <th>{{ __('dashboard.clinic') }}</th>
                                <th>{{ __('dashboard.date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stats['recent_activities'] as $log)
                            <tr>
                                <td>
                                    <span class="badge badge-info p-1">
                                        <span class="material-symbols-outlined sm">info</span>
                                        {{ $log->action }}
                                    </span>
                                    <br><small class="text-muted">{{ Str::limit($log->description, 35) }}</small>
                                </td>
                                <td>{{ $log->clinic ? $log->clinic->name : '-' }}</td>
                                <td><small class="text-muted">{{ $log->created_at ? $log->created_at->diffForHumans() : '-' }}</small></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="alert alert-info text-center py-4 mb-0 rounded-xl">
                    <span class="material-symbols-outlined d-block mb-2" style="font-size: 36px;">info</span>
                    {{ __('dashboard.no_recent_activities') }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script type="text/javascript">
    document.addEventListener("DOMContentLoaded", function() {
        // 1. Main Revenue & Clinic Growth Line Chart
        var ctxMain = document.getElementById('mainAnalyticsChart').getContext('2d');
        var mainChart = new Chart(ctxMain, {
            type: 'line',
            data: {
                labels: [
                    "{{ __('dashboard.january') }}",
                    "{{ __('dashboard.february') }}",
                    "{{ __('dashboard.march') }}",
                    "{{ __('dashboard.april') }}",
                    "{{ __('dashboard.may') }}",
                    "{{ __('dashboard.june') }}",
                    "{{ __('dashboard.july') }}",
                    "{{ __('dashboard.august') }}",
                    "{{ __('dashboard.september') }}",
                    "{{ __('dashboard.october') }}",
                    "{{ __('dashboard.november') }}",
                    "{{ __('dashboard.december') }}"
                ],
                datasets: [
                    {
                        label: "{{ __('dashboard.revenue_growth') }} ({{ __('dashboard.currency') }})",
                        borderColor: "#1E6BFF",
                        backgroundColor: "rgba(30, 107, 255, 0.12)",
                        data: @json($stats['charts']['revenue_monthly']),
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: "{{ __('dashboard.clinic_growth') }}",
                        borderColor: "#0D9488",
                        backgroundColor: "rgba(13, 148, 136, 0.10)",
                        data: @json($stats['charts']['clinic_growth']),
                        fill: true,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });

        // 2. App Store Status Doughnut Chart
        var ctxApp = document.getElementById('appStatusChart').getContext('2d');
        var appChart = new Chart(ctxApp, {
            type: 'doughnut',
            data: {
                labels: [
                    "{{ __('dashboard.app_status_published') }}",
                    "{{ __('dashboard.app_status_in_review') }}",
                    "{{ __('dashboard.app_status_ready') }}",
                    "{{ __('dashboard.app_status_building') }}",
                    "{{ __('dashboard.app_status_draft') }}",
                    "{{ __('dashboard.app_status_rejected') }}"
                ],
                datasets: [{
                    data: @json($stats['charts']['app_status_distribution']),
                    backgroundColor: [
                        '#28a745', // Published
                        '#007bff', // In Review
                        '#17a2b8', // Ready
                        '#ffc107', // Building
                        '#6c757d', // Draft
                        '#dc3545'  // Rejected
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    });
</script>
@endpush
