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
        <li class="breadcrumb-item">@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"><span class="material-symbols-outlined sm">home</span></a>@endadminRoute</li>
        <li class="breadcrumb-item active">{{ __('dashboard.title') }}</li>
    </ul>
</div>

@php
    $snapshotMeta = $stats['snapshot_meta'] ?? [];
    $snapshotAvailable = (bool) ($snapshotMeta['is_available'] ?? true);
    $snapshotStatus = (string) ($snapshotMeta['status'] ?? 'complete');
    $snapshotUpdatedAt = $snapshotMeta['updated_at'] ?? null;
    $dbTotal = (int) ($snapshotMeta['databases_total'] ?? 0);
    $dbSucceeded = (int) ($snapshotMeta['databases_succeeded'] ?? 0);
    $dbFailed = (int) ($snapshotMeta['databases_failed'] ?? 0);
    $unavailableLabel = 'غير متاح';
    $isSnapshotPending = $snapshotStatus === 'pending';
@endphp

<!-- Header Controls -->
<div class="row mb-4 align-items-center">
    <div class="col-md-8 mb-2 mb-md-0">
        <div class="d-flex flex-wrap align-items-center gap-2 small">
            @if($snapshotStatus === 'complete')
                <span class="badge badge-success px-2 py-1">{{ __('مكتمل (:done/:total)', ['done' => $dbSucceeded, 'total' => $dbTotal]) }}</span>
            @elseif($snapshotStatus === 'partial')
                <span class="badge badge-warning px-2 py-1">{{ __('تغطية جزئية (ناجحة: :done / متعذّرة: :failed)', ['done' => $dbSucceeded, 'failed' => $dbFailed]) }}</span>
            @elseif($snapshotStatus === 'pending')
                <span class="badge badge-info px-2 py-1">{{ __('جارٍ تحديث الإحصاءات في الخلفية...') }}</span>
            @else
                <span class="badge badge-danger px-2 py-1">{{ __('غير متاح (متعذّرة: :failed/:total)', ['failed' => $dbFailed, 'total' => $dbTotal]) }}</span>
            @endif
            <span class="text-muted">
                آخر تحديث: {{ $snapshotUpdatedAt ? \Carbon\Carbon::parse($snapshotUpdatedAt)->format('Y-m-d H:i:s') : $unavailableLabel }}
            </span>
        </div>
    </div>
    <div class="col-md-4 d-flex justify-content-start justify-content-md-end">
        <a href="?refresh=1" id="dashboardRefreshBtn" data-admin-skeleton-trigger class="btn btn-outline-primary">
            <span class="material-symbols-outlined sm">refresh</span> {{ __('dashboard.refresh') }}
        </a>
    </div>
</div>

<!-- Top KPI Summary Row 1: Primary Platform Metrics -->
<div class="row">
    <!-- Total Clinics Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        @php
            $clinicTotal = $stats['clinics']['total'];
            $clinicActive = $stats['clinics']['active'];
            $clinicSuspended = $stats['clinics']['suspended'];
            $activePercent = $clinicTotal > 0 ? round(($clinicActive / $clinicTotal) * 100) : 0;
        @endphp
        <div class="kpi-card primary {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.total_clinics') }}</div>
                        <div class="kpi-card__value">{{ $clinicTotal }}</div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">local_hospital</span>
                    </div>
                </div>
                <div class="kpi-progress" title="{{ $activePercent }}% {{ __('dashboard.active_clinics') }}">
                    <div class="kpi-progress-bar bg-primary" style="width: {{ $activePercent }}%;"></div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="kpi-pill success">
                    <span class="kpi-pill-dot"></span>
                    {{ $clinicActive }} {{ __('dashboard.active_clinics') }}
                </span>
                <span class="kpi-pill danger">
                    <span class="kpi-pill-dot"></span>
                    {{ $clinicSuspended }} {{ __('dashboard.suspended_clinics') }}
                </span>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>

    <!-- Financial Revenues Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="kpi-card success {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.monthly_revenue') }}</div>
                        <div class="kpi-card__value">
                            @if($snapshotAvailable)
                                {{ number_format($stats['revenues']['monthly'], 2) }}
                                <span class="kpi-card__unit">{{ __('dashboard.currency') }}</span>
                            @else
                                <span class="text-muted">{{ $unavailableLabel }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">payments</span>
                    </div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="kpi-pill success">
                    <span class="material-symbols-outlined">trending_up</span>
                    {{ now()->translatedFormat('F') }}
                </span>
                <span class="text-muted small">
                    {{ __('dashboard.total_revenue') }}:
                    <strong class="text-dark">
                        {{ $snapshotAvailable ? number_format($stats['revenues']['total'], 0) . ' ' . __('dashboard.currency') : $unavailableLabel }}
                    </strong>
                </span>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>

    <!-- Total Platform Users Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="kpi-card indigo {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.total_staff') }}</div>
                        <div class="kpi-card__value">{{ $snapshotAvailable ? ($stats['users_and_staff']['total_staff'] + $stats['users_and_staff']['patients']) : $unavailableLabel }}</div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">group</span>
                    </div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="kpi-pill primary" title="{{ __('dashboard.doctors') }}">
                    <span class="kpi-pill-dot"></span>
                    {{ $snapshotAvailable ? $stats['users_and_staff']['doctors'] : $unavailableLabel }} {{ __('dashboard.doctors') }}
                </span>
                <span class="kpi-pill info" title="{{ __('dashboard.secretaries') }}">
                    <span class="kpi-pill-dot"></span>
                    {{ $snapshotAvailable ? $stats['users_and_staff']['secretaries'] : $unavailableLabel }} {{ __('dashboard.secretaries') }}
                </span>
                <span class="kpi-pill secondary" title="{{ __('dashboard.patients') }}">
                    <span class="kpi-pill-dot"></span>
                    {{ $snapshotAvailable ? $stats['users_and_staff']['patients'] : $unavailableLabel }} {{ __('dashboard.patients') }}
                </span>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>

    <!-- Mobile Build Factory Apps Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="kpi-card teal {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.mobile_apps') }}</div>
                        <div class="kpi-card__value">{{ $snapshotAvailable ? $stats['apps']['total'] : $unavailableLabel }}</div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">smartphone</span>
                    </div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="kpi-pill teal">
                    <span class="material-symbols-outlined">rocket_launch</span>
                    {{ $snapshotAvailable ? $stats['apps']['published'] : $unavailableLabel }} {{ __('dashboard.published_apps') }}
                </span>
                <span class="kpi-pill secondary">
                    <span class="material-symbols-outlined">build</span>
                    {{ $stats['apps']['total_builds'] }} {{ __('dashboard.total_builds') }}
                </span>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>
</div>

<!-- Secondary KPI Summary Row 2: Operational Health & Growth Metrics -->
<div class="row">
    <!-- Overdue Clinics Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="kpi-card danger {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.overdue_clinics') }}</div>
                        <div class="kpi-card__value text-danger">{{ $stats['clinics']['overdue'] }}</div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">schedule</span>
                    </div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="kpi-pill danger">
                    <span class="kpi-pill-dot"></span>
                    {{ __('dashboard.unpaid_invoices') }}
                </span>
                <strong class="text-danger">{{ number_format($stats['revenues']['unpaid_amount'], 2) }} {{ __('dashboard.currency') }}</strong>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>

    <!-- Feature Flags & Addons Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="kpi-card info {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.active_addons') }}</div>
                        <div class="kpi-card__value text-info">{{ $stats['features']['total_addons'] }}</div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">widgets</span>
                    </div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="text-muted small">{{ __('dashboard.popular_addon') }}:</span>
                <span class="kpi-pill info text-truncate" style="max-width: 140px;" title="{{ $stats['features']['popular_addon'] ?? __('dashboard.no_popular_addon') }}">
                    <span class="material-symbols-outlined">star</span>
                    {{ $stats['features']['popular_addon'] ?? __('dashboard.no_popular_addon') }}
                </span>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>

    <!-- ARPU & Popular Package Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="kpi-card warning {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.arpu') }}</div>
                        <div class="kpi-card__value">
                            {{ number_format($stats['revenues']['arpu'], 2) }}
                            <span class="kpi-card__unit">{{ __('dashboard.currency') }}</span>
                        </div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">price_change</span>
                    </div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="text-muted small">{{ __('dashboard.popular_package') }}:</span>
                <span class="kpi-pill warning text-truncate" style="max-width: 140px;" title="{{ $stats['packages']['popular_package'] ?? 'N/A' }}">
                    <span class="material-symbols-outlined">inventory_2</span>
                    {{ $stats['packages']['popular_package'] ?? 'N/A' }}
                </span>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>

    <!-- Appointments & Bookings Card -->
    <div class="col-12 col-sm-6 col-xl-3 mb-4">
        <div class="kpi-card primary {{ $isSnapshotPending ? 'is-skeleton-hidden' : '' }}" data-admin-kpi-real @if($isSnapshotPending) data-skeleton-persist="true" @endif>
            <div>
                <div class="kpi-card__header">
                    <div class="kpi-card__info">
                        <div class="kpi-card__title">{{ __('dashboard.appointments') }}</div>
                        <div class="kpi-card__value">{{ number_format($stats['users_and_staff']['appointments']) }}</div>
                    </div>
                    <div class="kpi-card__icon">
                        <span class="material-symbols-outlined">calendar_month</span>
                    </div>
                </div>
            </div>
            <div class="kpi-card__footer">
                <span class="kpi-pill primary">
                    <span class="material-symbols-outlined">event_available</span>
                    {{ __('dashboard.total_appointments_registered') }}
                </span>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="kpi" :hidden="!$isSnapshotPending" :persist="$isSnapshotPending" />
    </div>
</div>

<!-- Charts Section Row 3: Modern Analytics & Mobile App Distribution -->
<div class="row">
    <!-- Revenue & Clinic Growth Chart -->
    <div class="col-12 col-lg-8 mb-4">
        <div class="chart-card h-100 mb-0">
            <div class="chart-card__header">
                <div class="chart-card__title-group">
                    <div class="chart-header-icon blue">
                        <span class="material-symbols-outlined">query_stats</span>
                    </div>
                    <div>
                        <h3 class="chart-card__title">
                            {{ __('dashboard.revenue_growth') }} & {{ __('dashboard.clinic_growth') }}
                        </h3>
                        <p class="chart-card__subtitle">{{ __('dashboard.revenue_and_growth_subtitle') }} ({{ now()->year }})</p>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Tab Filter Switcher -->
                    <div class="chart-filter-tabs" id="chartFilterTabs">
                        <button type="button" class="chart-tab-btn active" data-filter="all">
                            <span class="material-symbols-outlined" style="font-size: 15px;">layers</span>
                            {{ __('dashboard.filter_all') }}
                        </button>
                        <button type="button" class="chart-tab-btn" data-filter="revenue">
                            <span class="material-symbols-outlined" style="font-size: 15px;">payments</span>
                            {{ __('dashboard.filter_revenue') }}
                        </button>
                        <button type="button" class="chart-tab-btn" data-filter="clinics">
                            <span class="material-symbols-outlined" style="font-size: 15px;">domain_add</span>
                            {{ __('dashboard.filter_clinics') }}
                        </button>
                    </div>

                    <!-- Year Badge -->
                    <span class="chart-summary-chip blue d-none d-sm-inline-flex">
                        <span class="material-symbols-outlined" style="font-size: 14px;">calendar_today</span>
                        {{ now()->year }}
                    </span>
                </div>
            </div>

            <!-- Canvas Container -->
            <div class="chart-canvas-wrapper">
                <div id="mainAnalyticsChartSkeleton" class="chart-skeleton-overlay" aria-hidden="true">
                    <div class="chart-skeleton-legend">
                        <span class="skeleton skeleton-badge"></span>
                        <span class="skeleton skeleton-badge"></span>
                    </div>
                    <div class="chart-skeleton-bars">
                        @foreach([42, 65, 52, 78, 60, 88, 72, 94, 68, 82, 74, 90] as $barPct)
                            <div class="skeleton chart-skeleton-bar" style="height: {{ $barPct }}%;"></div>
                        @endforeach
                    </div>
                    <div class="chart-skeleton-axis">
                        @for($m = 0; $m < 12; $m++)
                            <span class="skeleton skeleton-text-sm" style="flex: 1;"></span>
                        @endfor
                    </div>
                </div>
                <canvas id="mainAnalyticsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Mobile App Status Doughnut Chart -->
    @php
        $totalApps = array_sum($stats['charts']['app_status_distribution']);
        $publishedCount = $stats['apps']['published'] ?? 0;
        $inReviewCount = $stats['apps']['in_review'] ?? 0;
        $readyCount = $stats['apps']['ready'] ?? 0;
        $buildingCount = $stats['apps']['building'] ?? 0;
        $draftCount = $stats['apps']['draft'] ?? 0;
        $rejectedCount = $stats['apps']['rejected'] ?? 0;
        $failedCount = $stats['apps']['failed'] ?? 0;
    @endphp
    <div class="col-12 col-lg-4 mb-4">
        <div class="chart-card h-100 mb-0 d-flex flex-column justify-content-between">
            <div>
                <div class="chart-card__header">
                    <div class="chart-card__title-group">
                        <div class="chart-header-icon purple">
                            <span class="material-symbols-outlined">donut_large</span>
                        </div>
                        <div>
                            <h3 class="chart-card__title">{{ __('dashboard.app_distribution') }}</h3>
                            <p class="chart-card__subtitle">{{ __('dashboard.app_distribution_subtitle') }}</p>
                        </div>
                    </div>
                    <span class="chart-summary-chip purple">
                        {{ $totalApps }} {{ __('dashboard.registered_apps') }}
                    </span>
                </div>

                <!-- Donut Chart with Center Hero Value -->
                <div class="donut-chart-wrapper">
                    <div id="appStatusChartSkeleton" class="donut-skeleton-overlay" aria-hidden="true">
                        <div class="skeleton donut-skeleton-ring">
                            <div class="donut-skeleton-cutout">
                                <span class="skeleton skeleton-title w-50"></span>
                                <span class="skeleton skeleton-text-sm w-75"></span>
                            </div>
                        </div>
                    </div>
                    <canvas id="appStatusChart"></canvas>
                    <div class="donut-center-badge">
                        <div class="donut-center-value">{{ $totalApps }}</div>
                        <div class="donut-center-label">{{ __('dashboard.mobile_apps') }}</div>
                    </div>
                </div>
            </div>

            <!-- Modern Legend Micro-Cards Grid -->
            <div class="app-status-grid">
                <!-- Published -->
                <div class="app-status-pill">
                    <div class="app-status-pill-info">
                        <span class="app-status-pill-dot" style="background: #10B981;"></span>
                        <span class="app-status-pill-title">{{ __('dashboard.app_status_published') }}</span>
                    </div>
                    <div class="app-status-pill-count">
                        <span>{{ $publishedCount }}</span>
                        <span class="app-status-pill-pct">({{ $totalApps > 0 ? round(($publishedCount / $totalApps) * 100) : 0 }}%)</span>
                    </div>
                </div>

                <!-- In Review -->
                <div class="app-status-pill">
                    <div class="app-status-pill-info">
                        <span class="app-status-pill-dot" style="background: #3B82F6;"></span>
                        <span class="app-status-pill-title">{{ __('dashboard.app_status_in_review') }}</span>
                    </div>
                    <div class="app-status-pill-count">
                        <span>{{ $inReviewCount }}</span>
                        <span class="app-status-pill-pct">({{ $totalApps > 0 ? round(($inReviewCount / $totalApps) * 100) : 0 }}%)</span>
                    </div>
                </div>

                <!-- Ready -->
                <div class="app-status-pill">
                    <div class="app-status-pill-info">
                        <span class="app-status-pill-dot" style="background: #06B6D4;"></span>
                        <span class="app-status-pill-title">{{ __('dashboard.app_status_ready') }}</span>
                    </div>
                    <div class="app-status-pill-count">
                        <span>{{ $readyCount }}</span>
                        <span class="app-status-pill-pct">({{ $totalApps > 0 ? round(($readyCount / $totalApps) * 100) : 0 }}%)</span>
                    </div>
                </div>

                <!-- Building -->
                <div class="app-status-pill">
                    <div class="app-status-pill-info">
                        <span class="app-status-pill-dot" style="background: #F59E0B;"></span>
                        <span class="app-status-pill-title">{{ __('dashboard.app_status_building') }}</span>
                    </div>
                    <div class="app-status-pill-count">
                        <span>{{ $buildingCount }}</span>
                        <span class="app-status-pill-pct">({{ $totalApps > 0 ? round(($buildingCount / $totalApps) * 100) : 0 }}%)</span>
                    </div>
                </div>

                <!-- Draft -->
                <div class="app-status-pill">
                    <div class="app-status-pill-info">
                        <span class="app-status-pill-dot" style="background: #64748B;"></span>
                        <span class="app-status-pill-title">{{ __('dashboard.app_status_draft') }}</span>
                    </div>
                    <div class="app-status-pill-count">
                        <span>{{ $draftCount }}</span>
                        <span class="app-status-pill-pct">({{ $totalApps > 0 ? round(($draftCount / $totalApps) * 100) : 0 }}%)</span>
                    </div>
                </div>

                <!-- Rejected -->
                <div class="app-status-pill">
                    <div class="app-status-pill-info">
                        <span class="app-status-pill-dot" style="background: #EF4444;"></span>
                        <span class="app-status-pill-title">{{ __('dashboard.app_status_rejected') }}</span>
                    </div>
                    <div class="app-status-pill-count">
                        <span>{{ $rejectedCount }}</span>
                        <span class="app-status-pill-pct">({{ $totalApps > 0 ? round(($rejectedCount / $totalApps) * 100) : 0 }}%)</span>
                    </div>
                </div>
                <div class="app-status-pill">
                    <div class="app-status-pill-info"><span class="app-status-pill-dot" style="background: #991B1B;"></span><span class="app-status-pill-title">{{ __('dashboard.app_status_failed') }}</span></div>
                    <div class="app-status-pill-count"><span>{{ $failedCount }}</span><span class="app-status-pill-pct">({{ $totalApps > 0 ? round(($failedCount / $totalApps) * 100) : 0 }}%)</span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Details Data Tables Section Row 4 -->
<div class="row mt-2">
    <!-- Overdue Clinics Table -->
    <div class="col-12 col-xl-6 mb-4">
        <div class="tile shadow-sm mb-0">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h3 class="tile-title text-danger mb-0">
                    <span class="material-symbols-outlined">warning</span>
                    {{ __('dashboard.overdue_clinics_list') }}
                </h3>
                @adminRoute('admin.subscriptions.index')<a class="btn btn-sm btn-outline-danger" href="{{ route('admin.subscriptions.index') }}">
                    <span class="material-symbols-outlined sm">list</span>
                    {{ __('dashboard.view_all') }}
                </a>@endadminRoute
            </div>
            <div class="tile-body">
                @if($isSnapshotPending)
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-danger">
                            <tr>
                                <th>{{ __('dashboard.clinic') }}</th>
                                <th>{{ __('dashboard.expiry_date') }}</th>
                                <th class="text-center">{{ __('dashboard.action') }}</th>
                            </tr>
                        </thead>
                        <x-admin.table-skeleton :rows="4" :cols="3" :hidden="false" data-skeleton-persist="true" />
                    </table>
                </div>
                @elseif(count($stats['overdue_clinics_list']) > 0)
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-danger">
                            <tr>
                                <th>{{ __('dashboard.clinic') }}</th>
                                <th>{{ __('dashboard.expiry_date') }}</th>
                                <th class="text-center">{{ __('dashboard.action') }}</th>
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
                                    @adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}" class="btn btn-sm btn-outline-success">
                                        <span class="material-symbols-outlined sm">refresh</span>
                                        {{ __('dashboard.renew') }}
                                    </a>@endadminRoute
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <x-admin.table-skeleton :rows="4" :cols="3" />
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
    <div class="col-12 col-xl-6 mb-4">
        <div class="tile shadow-sm mb-0">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h3 class="tile-title text-info mb-0">
                    <span class="material-symbols-outlined">history</span>
                    {{ __('dashboard.recent_activities') }}
                </h3>
            </div>
            <div class="tile-body">
                @if($isSnapshotPending)
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead>
                            <tr>
                                <th>{{ __('dashboard.action') }}</th>
                                <th>{{ __('dashboard.clinic') }}</th>
                                <th>{{ __('dashboard.date') }}</th>
                            </tr>
                        </thead>
                        <x-admin.table-skeleton :rows="4" :cols="3" :hidden="false" data-skeleton-persist="true" />
                    </table>
                </div>
                @elseif(count($stats['recent_activities']) > 0)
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
                        <x-admin.table-skeleton :rows="4" :cols="3" />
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
<script nonce="{{ $cspNonce ?? '' }}" src="https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.js" integrity="sha384-6v90QmS9/d+iHiRNobeYCJN+p/WKobPtPwLJrBayxAjyYXYyzWmXX9/GQBoNDYki" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    document.addEventListener("DOMContentLoaded", function() {
        var isSnapshotPending = @json($isSnapshotPending);
        var dashboardBaseUrl = @json(route('admin.dashboard'));
        var dashboardPollUrl = @json(route('admin.dashboard', ['poll' => 1]));

        function hideChartSkeleton(elementId) {
            var el = document.getElementById(elementId);
            if (el) {
                el.classList.add('is-skeleton-hidden');
            }
        }

        function showChartSkeleton(elementId) {
            var el = document.getElementById(elementId);
            if (el) {
                el.classList.remove('is-skeleton-hidden');
            }
        }

        var refreshBtn = document.getElementById('dashboardRefreshBtn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function() {
                showChartSkeleton('mainAnalyticsChartSkeleton');
                showChartSkeleton('appStatusChartSkeleton');
            });
        }

        if (isSnapshotPending) {
            var pollAttempts = 0;
            var maxPollAttempts = 24;
            var pollTimer = null;

            function pollSnapshotStatus() {
                if (pollAttempts >= maxPollAttempts) {
                    return;
                }
                pollAttempts++;

                $.ajax({
                    url: dashboardPollUrl,
                    type: 'GET',
                    dataType: 'json',
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        if (res && res.status && res.status !== 'pending') {
                            window.location.replace(dashboardBaseUrl);
                            return;
                        }
                        pollTimer = setTimeout(pollSnapshotStatus, 2500);
                    },
                    error: function() {
                        pollTimer = setTimeout(pollSnapshotStatus, 3500);
                    }
                });
            }

            pollTimer = setTimeout(pollSnapshotStatus, 2000);
            window.addEventListener('beforeunload', function() {
                if (pollTimer) {
                    clearTimeout(pollTimer);
                }
            });
            return;
        }

        if (typeof Chart === 'undefined') {
            hideChartSkeleton('mainAnalyticsChartSkeleton');
            hideChartSkeleton('appStatusChartSkeleton');
            return;
        }

        var isRtl = document.documentElement.dir === 'rtl';
        var currencyText = "{{ __('dashboard.currency') }}";
        var clinicsText = "{{ __('dashboard.clinics') }}";

        // Global Chart Defaults
        Chart.defaults.font.family = "'Cairo', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
        Chart.defaults.color = "#64748B";

        // 1. Main Revenue & Clinic Growth Line Chart
        var canvasMain = document.getElementById('mainAnalyticsChart');
        if (canvasMain) {
            var ctxMain = canvasMain.getContext('2d');

            // Modern Area Gradients
            var revGradient = ctxMain.createLinearGradient(0, 0, 0, 290);
            revGradient.addColorStop(0, 'rgba(37, 99, 235, 0.25)');
            revGradient.addColorStop(1, 'rgba(37, 99, 235, 0.00)');

            var clinicGradient = ctxMain.createLinearGradient(0, 0, 0, 290);
            clinicGradient.addColorStop(0, 'rgba(16, 185, 129, 0.22)');
            clinicGradient.addColorStop(1, 'rgba(16, 185, 129, 0.00)');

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
                            label: "{{ __('dashboard.revenue_growth') }} (" + currencyText + ")",
                            borderColor: "#2563EB",
                            borderWidth: 3,
                            backgroundColor: revGradient,
                            data: @json($stats['charts']['revenue_monthly']),
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'yRevenue',
                            pointRadius: 3,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#2563EB',
                            pointBorderWidth: 2
                        },
                        {
                            label: "{{ __('dashboard.clinic_growth') }}",
                            borderColor: "#10B981",
                            borderWidth: 3,
                            backgroundColor: clinicGradient,
                            data: @json($stats['charts']['clinic_growth']),
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'yClinics',
                            pointRadius: 3,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#10B981',
                            pointBorderWidth: 2
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: isRtl ? 'start' : 'end',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 18,
                                font: {
                                    size: 12,
                                    weight: '600'
                                },
                                color: '#334155'
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleColor: '#F8FAFC',
                            bodyColor: '#E2E8F0',
                            borderColor: '#334155',
                            borderWidth: 1,
                            padding: 13,
                            cornerRadius: 12,
                            usePointStyle: true,
                            boxWidth: 8,
                            boxHeight: 8,
                            boxPadding: 6,
                            titleFont: {
                                size: 13,
                                weight: '700'
                            },
                            bodyFont: {
                                size: 12,
                                weight: '500'
                            },
                            callbacks: {
                                label: function(context) {
                                    var label = context.dataset.label || '';
                                    var val = context.parsed.y;
                                    if (context.datasetIndex === 0) {
                                        return ' ' + label + ': ' + Number(val).toLocaleString() + ' ' + currencyText;
                                    }
                                    return ' ' + label + ': ' + Number(val) + ' ' + clinicsText;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: {
                                    size: 11,
                                    weight: '500'
                                },
                                color: '#64748B'
                            }
                        },
                        yRevenue: {
                            type: 'linear',
                            position: isRtl ? 'right' : 'left',
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(226, 232, 240, 0.7)',
                                borderDash: [4, 4],
                                drawBorder: false
                            },
                            ticks: {
                                font: {
                                    size: 11
                                },
                                color: '#64748B',
                                callback: function(value) {
                                    return Number(value).toLocaleString() + ' ' + currencyText;
                                }
                            }
                        },
                        yClinics: {
                            type: 'linear',
                            position: isRtl ? 'left' : 'right',
                            beginAtZero: true,
                            grid: {
                                drawOnChartArea: false,
                                drawBorder: false
                            },
                            ticks: {
                                precision: 0,
                                font: {
                                    size: 11
                                },
                                color: '#64748B',
                                callback: function(value) {
                                    return Number(value) + ' ' + clinicsText;
                                }
                            }
                        }
                    }
                }
            });

            requestAnimationFrame(function() {
                hideChartSkeleton('mainAnalyticsChartSkeleton');
            });

            // Interactive Tab Filters
            var filterButtons = document.querySelectorAll('#chartFilterTabs .chart-tab-btn');
            filterButtons.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    filterButtons.forEach(function(b) { b.classList.remove('active'); });
                    this.classList.add('active');
                    var filter = this.getAttribute('data-filter');

                    if (filter === 'all') {
                        mainChart.show(0);
                        mainChart.show(1);
                        mainChart.options.scales.yRevenue.display = true;
                        mainChart.options.scales.yClinics.display = true;
                    } else if (filter === 'revenue') {
                        mainChart.show(0);
                        mainChart.hide(1);
                        mainChart.options.scales.yRevenue.display = true;
                        mainChart.options.scales.yClinics.display = false;
                    } else if (filter === 'clinics') {
                        mainChart.hide(0);
                        mainChart.show(1);
                        mainChart.options.scales.yRevenue.display = false;
                        mainChart.options.scales.yClinics.display = true;
                    }
                    mainChart.update();
                });
            });
        }

        // 2. App Store Status Doughnut Chart
        var canvasApp = document.getElementById('appStatusChart');
        if (canvasApp) {
            var ctxApp = canvasApp.getContext('2d');
            var appChart = new Chart(ctxApp, {
                type: 'doughnut',
                data: {
                    labels: [
                        "{{ __('dashboard.app_status_published') }}",
                        "{{ __('dashboard.app_status_in_review') }}",
                        "{{ __('dashboard.app_status_ready') }}",
                        "{{ __('dashboard.app_status_building') }}",
                        "{{ __('dashboard.app_status_draft') }}",
                        "{{ __('dashboard.app_status_rejected') }}",
                        "{{ __('dashboard.app_status_failed') }}"
                    ],
                    datasets: [{
                        data: @json($stats['charts']['app_status_distribution']),
                        backgroundColor: [
                            '#10B981', // Published (Emerald)
                            '#3B82F6', // In Review (Blue)
                            '#06B6D4', // Ready (Cyan)
                            '#F59E0B', // Building (Amber)
                            '#64748B', // Draft (Slate)
                            '#EF4444', // Rejected (Coral)
                            '#991B1B'  // Failed build
                        ],
                        borderWidth: 0,
                        borderRadius: 6,
                        spacing: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '74%',
                    plugins: {
                        legend: {
                            display: false // Using custom modern status micro-cards below
                        },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleColor: '#F8FAFC',
                            bodyColor: '#E2E8F0',
                            borderColor: '#334155',
                            borderWidth: 1,
                            padding: 12,
                            cornerRadius: 12,
                            usePointStyle: true,
                            boxWidth: 8,
                            boxHeight: 8,
                            boxPadding: 6,
                            titleFont: {
                                size: 12,
                                weight: '700'
                            },
                            bodyFont: {
                                size: 12,
                                weight: '500'
                            },
                            callbacks: {
                                label: function(context) {
                                    var val = context.parsed;
                                    var sum = context.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                                    var pct = sum > 0 ? Math.round((val / sum) * 100) : 0;
                                    return ' ' + context.label + ': ' + val + ' (' + pct + '%)';
                                }
                            }
                        }
                    }
                }
            });

            requestAnimationFrame(function() {
                hideChartSkeleton('appStatusChartSkeleton');
            });
        }
    });
</script>
@endpush
