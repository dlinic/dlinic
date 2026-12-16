@extends('layouts.clinic.app')

@section('title', __('السجل الطبي للمريض (EMR)'))

@section('content')
@php $patient = $data['patient'] ?? []; @endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-file-text-o"></i> {{ __('السجل الطبي:') }} {{ $patient['name'] ?? '-' }}</h1>
        <p class="mb-0" dir="ltr">{{ $patient['phone'] ?? '' }} — {{ $patient['gender_label'] ?? '' }} @if(!empty($patient['age'])) ({{ $patient['age'] }} {{ __('سنة') }}) @endif</p>
    </div>
    <div class="d-flex gap-2">
        @if(!empty($patient['id']) && \App\Support\DoctorAdminAccess::canOpenWeb('prescriptions.create'))
            <a href="{{ route('clinic.prescriptions.create', ['patient_id' => $patient['id']]) }}" class="btn btn-sm btn-clinic-primary">
                <i class="fa fa-plus"></i> {{ __('إصدار روشتة') }}
            </a>
        @endif
        @if(!empty($patient['id']) && \App\Support\DoctorAdminAccess::canOpenWeb('patients.diet-instructions'))
            <a href="{{ route('clinic.patients.diet-instructions', $patient['id']) }}" class="btn btn-sm btn-outline-success">
                <i class="fa fa-heartbeat"></i> {{ __('التوجيهات والرعاية') }}
            </a>
        @endif
    </div>
</div>

@if(!empty($patient['has_allergies']) || !empty($patient['has_chronic_conditions']))
    <div class="alert alert-danger">
        @if(!empty($patient['has_allergies']))
            <div><strong>{{ __('الحساسية:') }}</strong> {{ is_array($patient['allergies']) ? implode('، ', $patient['allergies']) : $patient['allergies'] }}</div>
        @endif
        @if(!empty($patient['has_chronic_conditions']))
            <div><strong>{{ __('الأمراض المزمنة:') }}</strong> {{ is_array($patient['chronic_conditions']) ? implode('، ', $patient['chronic_conditions']) : $patient['chronic_conditions'] }}</div>
        @endif
    </div>
@endif

<div class="row mb-4">
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('إجمالي الزيارات') }}</small><h4 class="mb-0">{{ (int) ($data['stats']['total_visits'] ?? 0) }}</h4></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('الزيارات المكتملة') }}</small><h4 class="mb-0 text-success">{{ (int) ($data['stats']['completed_visits'] ?? 0) }}</h4></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('الروشتات') }}</small><h4 class="mb-0 text-primary">{{ (int) ($data['stats']['prescriptions_count'] ?? 0) }}</h4></div></div>
    <div class="col-md-3 mb-2"><div class="clinic-kpi-card"><small class="text-muted">{{ __('التحاليل والأشعة') }}</small><h4 class="mb-0 text-info">{{ (int) ($data['stats']['lab_reports_count'] ?? 0) }}</h4></div></div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="tile h-100">
            <h4 class="tile-title">{{ __('تاريخ الزيارات') }}</h4>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>{{ __('التاريخ') }}</th><th>{{ __('الطبيب / الفرع') }}</th><th>{{ __('الحالة') }}</th></tr></thead>
                    <tbody>
                        @forelse(($data['appointments'] ?? []) as $a)
                            <tr>
                                <td>{{ $a['date'] ?? '-' }} {{ $a['time'] ?? '' }}</td>
                                <td>{{ $a['doctor_name'] ?? '-' }} <small class="text-muted">({{ $a['branch_name'] ?? '' }})</small></td>
                                <td><span class="badge badge-info">{{ $a['status_label'] ?? $a['status'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">{{ __('لا توجد زيارات.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="tile h-100">
            <h4 class="tile-title">{{ __('الروشتات والتقارير') }}</h4>
            <h6 class="font-weight-bold text-primary">{{ __('الروشتات') }}</h6>
            <ul class="list-group mb-3">
                @forelse(($data['prescriptions'] ?? []) as $rx)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $rx['title'] ?? '-' }}</strong>
                            <small class="d-block text-muted">{{ $rx['date'] ?? '' }}</small>
                        </div>
                        @if(!empty($rx['file_url']))
                            <a href="{{ $rx['file_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary">{{ __('عرض') }}</a>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('لا توجد روشتات.') }}</li>
                @endforelse
            </ul>

            <h6 class="font-weight-bold text-info">{{ __('التحاليل والأشعة') }}</h6>
            <ul class="list-group">
                @forelse(($data['lab_reports'] ?? []) as $lr)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $lr['title'] ?? '-' }}</strong>
                            <small class="d-block text-muted">{{ $lr['date'] ?? '' }} — {{ $lr['status'] ?? '' }}</small>
                        </div>
                        @if(!empty($lr['file_url']))
                            <a href="{{ $lr['file_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-info">{{ __('عرض') }}</a>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('لا توجد تقارير تحاليل.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
