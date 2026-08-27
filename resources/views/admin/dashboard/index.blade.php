@extends('layouts.admin.app')

@section('title')
{{ __('dashboard.title') }}
@endsection

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-dashboard text-primary"></i> {{ __('dashboard.title') }}</h1>
        <p class="text-muted mb-0">{{ __('dashboard.dashboard_desc') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
        <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
        <li class="breadcrumb-item"><a href="#">{{ __('dashboard.title') }}</a></li>
    </ul>
</div>

<!-- Header Controls -->
<div class="row mb-3">
    <div class="col-md-12 text-right">
        <a href="?refresh=1" class="btn btn-outline-primary font-weight-bold shadow-sm">
            <i class="fa fa-refresh mr-1"></i> {{ __('dashboard.refresh') }}
        </a>
    </div>
</div>

<!-- Top KPI Summary Row 1 -->
<div class="row">
    <!-- Total Clinics Card -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small primary coloured-icon shadow-sm">
            <i class="icon fa fa-hospital-o fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.total_clinics') }}</h4>
                <p><b>{{ $stats['clinics']['total'] }}</b></p>
                <div class="mt-1">
                    <span class="badge badge-success"><i class="fa fa-check"></i> {{ __('dashboard.active_clinics') }}: {{ $stats['clinics']['active'] }}</span>
                    <span class="badge badge-danger"><i class="fa fa-ban"></i> {{ __('dashboard.suspended_clinics') }}: {{ $stats['clinics']['suspended'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Financial Revenues Card -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small warning coloured-icon shadow-sm">
            <i class="icon fa fa-money fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.monthly_revenue') }}</h4>
                <p><b>{{ number_format($stats['revenues']['monthly'], 2) }} {{ __('dashboard.currency') }}</b></p>
                <small class="d-block text-muted">
                    {{ __('dashboard.total_revenue') }}: <b>{{ number_format($stats['revenues']['total'], 2) }} {{ __('dashboard.currency') }}</b>
                </small>
            </div>
        </div>
    </div>

    <!-- Total Platform Users Card -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small info coloured-icon shadow-sm">
            <i class="icon fa fa-users fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.total_staff') }}</h4>
                <p><b>{{ $stats['users_and_staff']['total_staff'] + $stats['users_and_staff']['patients'] }}</b></p>
                <small class="d-block text-muted">
                    {{ __('dashboard.doctors') }}: <b>{{ $stats['users_and_staff']['doctors'] }}</b> | 
                    {{ __('dashboard.secretaries') }}: <b>{{ $stats['users_and_staff']['secretaries'] }}</b>
                </small>
                <small class="d-block text-muted">
                    {{ __('dashboard.patients') }}: <b>{{ $stats['users_and_staff']['patients'] }}</b>
                </small>
            </div>
        </div>
    </div>

    <!-- Mobile Build Factory Apps Card (1.6) -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small danger coloured-icon shadow-sm">
            <i class="icon fa fa-mobile fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.mobile_apps') }}</h4>
                <p><b>{{ $stats['apps']['total'] }}</b></p>
                <small class="d-block text-muted">
                    {{ __('dashboard.published_apps') }}: <b class="text-success">{{ $stats['apps']['published'] }}</b> | 
                    {{ __('dashboard.total_builds') }}: <b>{{ $stats['apps']['total_builds'] }}</b>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Secondary KPI Summary Row 2 -->
<div class="row">
    <!-- Overdue Clinics Card -->
    <div class="col-md-6 col-lg-3">
        <div class="tile p-3 shadow-sm border-left border-danger" style="border-left-width: 5px !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-secondary mb-1"><i class="fa fa-exclamation-triangle text-danger"></i> {{ __('dashboard.overdue_clinics') }}</h6>
                    <h3 class="mb-0 text-danger font-weight-bold">{{ $stats['clinics']['overdue'] }}</h3>
                    <small class="text-muted">{{ __('dashboard.unpaid_invoices') }}: {{ number_format($stats['revenues']['unpaid_amount'], 2) }} {{ __('dashboard.currency') }}</small>
                </div>
                <i class="fa fa-clock-o fa-2x text-light"></i>
            </div>
        </div>
    </div>

    <!-- Feature Flags & Addons Card (1.5) -->
    <div class="col-md-6 col-lg-3">
        <div class="tile p-3 shadow-sm border-left border-info" style="border-left-width: 5px !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-secondary mb-1"><i class="fa fa-flag text-info"></i> {{ __('dashboard.active_addons') }}</h6>
                    <h3 class="mb-0 text-info font-weight-bold">{{ $stats['features']['total_addons'] }}</h3>
                    <small class="text-muted">{{ __('dashboard.popular_addon') }}: <b>{{ $stats['features']['popular_addon'] }}</b></small>
                </div>
                <i class="fa fa-tags fa-2x text-light"></i>
            </div>
        </div>
    </div>

    <!-- ARPU & Popular Package Card -->
    <div class="col-md-6 col-lg-3">
        <div class="tile p-3 shadow-sm border-left border-success" style="border-left-width: 5px !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-secondary mb-1"><i class="fa fa-line-chart text-success"></i> {{ __('dashboard.arpu') }}</h6>
                    <h3 class="mb-0 text-success font-weight-bold">{{ number_format($stats['revenues']['arpu'], 2) }} {{ __('dashboard.currency') }}</h3>
                    <small class="text-muted">{{ __('dashboard.popular_package') }}: <b>{{ $stats['packages']['popular_package'] }}</b></small>
                </div>
                <i class="fa fa-cube fa-2x text-light"></i>
            </div>
        </div>
    </div>

    <!-- Appointments & Bookings Card -->
    <div class="col-md-6 col-lg-3">
        <div class="tile p-3 shadow-sm border-left border-warning" style="border-left-width: 5px !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-secondary mb-1"><i class="fa fa-calendar-check-o text-warning"></i> {{ __('dashboard.appointments') }}</h6>
                    <h3 class="mb-0 text-warning font-weight-bold">{{ $stats['users_and_staff']['appointments'] }}</h3>
                    <small class="text-muted">{{ __('dashboard.total_appointments_registered') }}</small>
                </div>
                <i class="fa fa-calendar fa-2x text-light"></i>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section Row 3 -->
<div class="row">
    <!-- Revenue & Clinic Growth Chart -->
    <div class="col-md-8">
        <div class="tile shadow-sm">
            <h3 class="tile-title text-primary"><i class="fa fa-line-chart"></i> {{ __('dashboard.revenue_growth') }} & {{ __('dashboard.clinic_growth') }} ({{ now()->year }})</h3>
            <div class="embed-responsive embed-responsive-21by9">
                <canvas class="embed-responsive-item" id="mainAnalyticsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Mobile App Status Doughnut Chart -->
    <div class="col-md-4">
        <div class="tile shadow-sm">
            <h3 class="tile-title text-dark"><i class="fa fa-pie-chart"></i> {{ __('dashboard.app_distribution') }}</h3>
            <div class="embed-responsive embed-responsive-1by1">
                <canvas class="embed-responsive-item" id="appStatusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Details Data Tables Section Row 4 -->
<div class="row">
    <!-- Overdue Clinics Table -->
    <div class="col-md-6">
        <div class="tile shadow-sm">
            <div class="tile-title-w-btn">
                <h3 class="title text-danger"><i class="fa fa-exclamation-triangle mr-1"></i> {{ __('dashboard.overdue_clinics_list') }}</h3>
                <a class="btn btn-sm btn-outline-danger" href="{{ route('admin.subscriptions.index') }}"><i class="fa fa-list"></i> {{ __('dashboard.view_all') }}</a>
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
                                        <i class="fa fa-refresh mr-1"></i> {{ __('dashboard.renew') }}
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="alert alert-success text-center py-4 mb-0">
                    <i class="fa fa-check-circle fa-2x d-block mb-2"></i>
                    {{ __('dashboard.no_overdue_clinics') }}
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Activity Logs Table -->
    <div class="col-md-6">
        <div class="tile shadow-sm">
            <div class="tile-title-w-btn">
                <h3 class="title text-info"><i class="fa fa-history mr-1"></i> {{ __('dashboard.recent_activities') }}</h3>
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
                                    <span class="badge badge-info p-1"><i class="fa fa-info-circle mr-1"></i> {{ $log->action }}</span>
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
                <div class="alert alert-info text-center py-4 mb-0">
                    <i class="fa fa-info-circle fa-2x d-block mb-2"></i>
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
                        borderColor: "#009688",
                        backgroundColor: "rgba(0, 150, 136, 0.1)",
                        data: @json($stats['charts']['revenue_monthly']),
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: "{{ __('dashboard.clinic_growth') }}",
                        borderColor: "#36A2EB",
                        backgroundColor: "rgba(54, 162, 235, 0.1)",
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
