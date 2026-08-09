@extends('layouts.admin.app')

@section('title')
{{ __('dashboard.title') }}
@endsection

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-dashboard"></i> {{ __('dashboard.title') }}</h1>
    </div>
    <ul class="app-breadcrumb breadcrumb">
        <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
        <li class="breadcrumb-item"><a href="#">{{ __('dashboard.title') }}</a></li>
    </ul>
</div>

<!-- Refresh Button Row -->
<div class="row mb-4">
    <div class="col-md-12 text-right">
        <a href="?refresh=1" class="btn btn-primary btn-sm">
            <i class="fa fa-refresh"></i> {{ __('dashboard.refresh') }}
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row">
    <!-- Total Clinics Card -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small primary coloured-icon">
            <i class="icon fa fa-hospital-o fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.total_clinics') }}</h4>
                <p><b>{{ $stats['clinics']['total'] }}</b></p>
                <span class="badge badge-success">{{ __('dashboard.active_clinics') }}: {{ $stats['clinics']['active'] }}</span>
                <span class="badge badge-danger">{{ __('dashboard.suspended_clinics') }}: {{ $stats['clinics']['suspended'] }}</span>
            </div>
        </div>
    </div>

    <!-- Platform Users Card (Doctors + Secretaries + Patients) -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small info coloured-icon">
            <i class="icon fa fa-users fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.total_staff') }}</h4>
                <p><b>{{ $stats['staff_and_patients']['doctors'] + $stats['staff_and_patients']['secretaries'] + $stats['staff_and_patients']['patients'] }}</b></p>
                <small class="d-block text-muted">
                    {{ __('dashboard.doctors') }}: <b>{{ $stats['staff_and_patients']['doctors'] }}</b> | 
                    {{ __('dashboard.secretaries') }}: <b>{{ $stats['staff_and_patients']['secretaries'] }}</b>
                </small>
                <small class="d-block text-muted">
                    {{ __('dashboard.patients') }}: <b>{{ $stats['staff_and_patients']['patients'] }}</b>
                </small>
            </div>
        </div>
    </div>

    <!-- Revenues Card -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small warning coloured-icon">
            <i class="icon fa fa-money fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.monthly_revenue') }}</h4>
                <p><b>{{ number_format($stats['revenues']['monthly'], 2) }} {{ __('dashboard.currency') }}</b></p>
                <small class="d-block text-muted">
                    {{ __('dashboard.annual_revenue') }}: <b>{{ number_format($stats['revenues']['annual'], 2) }} {{ __('dashboard.currency') }}</b>
                </small>
            </div>
        </div>
    </div>

    <!-- Overdue Clinics Card -->
    <div class="col-md-6 col-lg-3">
        <div class="widget-small danger coloured-icon">
            <i class="icon fa fa-exclamation-triangle fa-3x"></i>
            <div class="info">
                <h4>{{ __('dashboard.overdue_clinics') }}</h4>
                <p><b>{{ $stats['overdue_clinics_count'] }}</b></p>
                <small class="text-muted">عيادة مستحقة الدفع متأخرة</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Chart Container -->
    <div class="col-md-12">
        <div class="tile">
            <h3 class="tile-title"><i class="fa fa-line-chart"></i> {{ __('dashboard.clinic_growth') }} ({{ now()->year }})</h3>
            <div class="embed-responsive embed-responsive-21by9">
                <canvas class="embed-responsive-item" id="clinicGrowthChart"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="text/javascript">
    document.addEventListener("DOMContentLoaded", function() {
        var data = {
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
                    label: "{{ __('dashboard.total_clinics') }}",
                    fillColor: "rgba(0, 150, 136, 0.2)",
                    strokeColor: "rgba(0, 150, 136, 1)",
                    pointColor: "rgba(0, 150, 136, 1)",
                    pointStrokeColor: "#fff",
                    pointHighlightFill: "#fff",
                    pointHighlightStroke: "rgba(0, 150, 136, 1)",
                    data: @json($stats['chart_data'])
                }
            ]
        };

        var ctxl = $("#clinicGrowthChart").get(0).getContext("2d");
        var lineChart = new Chart(ctxl).Line(data, {
            responsive: true,
            maintainAspectRatio: false
        });
    });
</script>
@endpush
