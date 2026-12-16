@extends('layouts.clinic.app')

@section('title', __('لوحة التحكم'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-dashboard"></i> {{ $data['clinic_name'] ?? $currentClinic->name }}</h1>
        <p class="mb-0 text-muted">
            {{ $data['doctor_name'] ?? '' }}
            @if(!empty($data['specialty_name']))
                — <span class="badge badge-info">{{ $data['specialty_name'] }}</span>
            @endif
            — <small>{{ $data['session_schedule'] ?? '' }}</small>
        </p>
    </div>
    <ul class="app-breadcrumb breadcrumb">
        <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
        <li class="breadcrumb-item"><a href="{{ route('clinic.dashboard') }}">{{ __('الرئيسية') }}</a></li>
    </ul>
</div>

@if(!empty($data['clinic_on_vacation']))
    <div class="alert alert-warning d-flex align-items-center justify-content-between">
        <div><i class="fa fa-plane mr-1"></i> <strong>{{ __('تنبيه:') }}</strong> {{ __('العيادة في وضع الإجازة حالياً (لا يتم استقبال حجوزات جديدة).') }}</div>
        @if(\App\Support\DoctorAdminAccess::canOpenWeb('settings'))
            <a href="{{ route('clinic.settings') }}" class="btn btn-sm btn-warning">{{ __('تعديل الإعدادات') }}</a>
        @endif
    </div>
@endif

{{-- KPIs --}}
<div class="row mb-4">
    @foreach(($data['kpis'] ?? []) as $kpi)
        <div class="col-md-4 mb-3">
            <div class="clinic-kpi-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small font-weight-bold mb-1">{{ $kpi['label'] }}</div>
                    <h3 class="font-weight-bold mb-0 clinic-primary-text">
                        {{ $kpi['value'] }} <small class="text-muted" style="font-size: 13px;">{{ $kpi['unit'] ?? '' }}</small>
                    </h3>
                </div>
                <div class="clinic-kpi-icon clinic-primary-bg">
                    <span class="material-symbols-outlined">{{ $kpi['icon'] ?? 'analytics' }}</span>
                </div>
            </div>
        </div>
    @endforeach
    <div class="col-md-4 mb-3">
        <div class="clinic-kpi-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small font-weight-bold mb-1">{{ __('اعتمادات معلقة') }}</div>
                <h3 class="font-weight-bold mb-0 text-warning">{{ number_format((int) ($data['pending_approvals_count'] ?? 0)) }}</h3>
            </div>
            <div class="clinic-kpi-icon bg-warning text-white">
                <span class="material-symbols-outlined">pending_actions</span>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="clinic-kpi-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small font-weight-bold mb-1">{{ __('المرضى المسجلين') }}</div>
                <h3 class="font-weight-bold mb-0 text-success">{{ number_format((int) ($data['registered_patients_count'] ?? 0)) }}</h3>
            </div>
            <div class="clinic-kpi-icon bg-success text-white">
                <span class="material-symbols-outlined">groups</span>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="clinic-kpi-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small font-weight-bold mb-1">{{ __('رسائل غير مقروءة / أسئلة') }}</div>
                <h3 class="font-weight-bold mb-0 text-info">
                    {{ number_format((int) ($data['unread_chat_messages_count'] ?? 0)) }}
                    <small class="text-muted" style="font-size: 13px;">/ {{ (int) ($data['telehealth_summary']['unanswered_qa'] ?? 0) }} {{ __('سؤال') }}</small>
                </h3>
            </div>
            <div class="clinic-kpi-icon bg-info text-white">
                <span class="material-symbols-outlined">forum</span>
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Live Queue Summary --}}
    <div class="col-lg-7 mb-4">
        <div class="tile h-100">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                <h4 class="tile-title mb-0"><i class="fa fa-list-ol"></i> {{ __('ملخص الطابور اليومي') }}</h4>
                @if(\App\Support\DoctorAdminAccess::canOpenWeb('queue-manager') && $currentClinic->hasFeature('smart-queue'))
                    <a href="{{ route('clinic.queue-manager') }}" class="btn btn-sm btn-clinic-primary">{{ __('فتح إدارة الطابور') }}</a>
                @endif
            </div>

            @php $lq = $data['live_queue'] ?? []; @endphp
            <div class="row text-center mb-3">
                <div class="col-4">
                    <div class="p-2 bg-light rounded border">
                        <small class="text-muted d-block">{{ __('بالانتظار') }}</small>
                        <strong class="h5 mb-0 text-warning">{{ (int) ($lq['waiting_count'] ?? 0) }}</strong>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 bg-light rounded border">
                        <small class="text-muted d-block">{{ __('تم الكشف') }}</small>
                        <strong class="h5 mb-0 text-success">{{ (int) ($lq['completed_count'] ?? 0) }}</strong>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 bg-light rounded border">
                        <small class="text-muted d-block">{{ __('إجمالي اليوم') }}</small>
                        <strong class="h5 mb-0 text-primary">{{ (int) ($lq['total_today'] ?? 0) }}</strong>
                    </div>
                </div>
            </div>

            <div class="alert alert-light border mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted d-block">{{ __('داخل غرفة الكشف حالياً') }}</small>
                        <strong>{{ $lq['current_patient'] ?? __('لا يوجد مريض حالياً') }}</strong>
                        @if(!empty($lq['current_service']))
                            <span class="badge badge-info ml-1">{{ $lq['current_service'] }}</span>
                        @endif
                    </div>
                    @if(!empty($lq['current_ticket']))
                        <span class="badge badge-primary p-2" style="font-size: 14px;">#{{ $lq['current_ticket'] }}</span>
                    @endif
                </div>
            </div>

            @if(!empty($lq['queue_patients']))
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('المريض') }}</th>
                                <th>{{ __('الخدمة') }}</th>
                                <th>{{ __('الحالة') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(collect($lq['queue_patients'])->take(6) as $qp)
                                <tr>
                                    <td><span class="badge badge-secondary">{{ $qp['ticket'] ?? '-' }}</span></td>
                                    <td><strong>{{ $qp['name'] ?? '-' }}</strong></td>
                                    <td>{{ $qp['service'] ?? '-' }}</td>
                                    <td><span class="badge badge-info">{{ $qp['status_label'] ?? $qp['status'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted text-center py-3 mb-0">{{ __('لا توجد حالات في الطابور حالياً.') }}</p>
            @endif
        </div>
    </div>

    {{-- Quick Shortcuts --}}
    <div class="col-lg-5 mb-4">
        <div class="tile h-100">
            <h4 class="tile-title border-bottom pb-2 mb-3"><i class="fa fa-bolt"></i> {{ __('إجراءات سريعة') }}</h4>
            <div class="row">
                @php
                    $shortcuts = [
                        ['route' => 'clinic.patients', 'screen' => 'patients', 'feature' => null, 'label' => __('دليل المرضى'), 'icon' => 'groups', 'btn' => 'btn-outline-success'],
                        ['route' => 'clinic.pending-approvals', 'screen' => 'pending-approvals', 'feature' => null, 'label' => __('الاعتمادات المعلقة'), 'icon' => 'pending_actions', 'btn' => 'btn-outline-warning'],
                        ['route' => 'clinic.calendar', 'screen' => 'calendar', 'feature' => null, 'label' => __('التقويم والمواعيد'), 'icon' => 'calendar_month', 'btn' => 'btn-outline-primary'],
                        ['route' => 'clinic.schedules', 'screen' => 'schedules', 'feature' => null, 'label' => __('جداول العمل'), 'icon' => 'schedule', 'btn' => 'btn-outline-info'],
                        ['route' => 'clinic.prescriptions.create', 'screen' => 'prescriptions.create', 'feature' => null, 'label' => __('إصدار روشتة'), 'icon' => 'prescriptions', 'btn' => 'btn-outline-dark'],
                        ['route' => 'clinic.chat-inbox', 'screen' => 'chat-inbox', 'feature' => 'medical-chat', 'label' => __('المحادثات الطبية'), 'icon' => 'forum', 'btn' => 'btn-outline-primary'],
                        ['route' => 'clinic.video-calls', 'screen' => 'video-calls', 'feature' => 'video-consultations', 'label' => __('مكالمات الفيديو'), 'icon' => 'video_call', 'btn' => 'btn-outline-info'],
                        ['route' => 'clinic.payments', 'screen' => 'payments', 'feature' => null, 'label' => __('سجل المدفوعات'), 'icon' => 'payments', 'btn' => 'btn-outline-secondary'],
                    ];
                @endphp
                @foreach($shortcuts as $sc)
                    @if(\App\Support\DoctorAdminAccess::canOpenWeb($sc['screen']) && ($sc['feature'] === null || $currentClinic->hasFeature($sc['feature'])))
                        <div class="col-6 mb-2">
                            <a href="{{ route($sc['route']) }}" class="btn {{ $sc['btn'] }} btn-block d-flex align-items-center py-2 px-2 h-100" style="text-align: inherit;">
                                <span class="material-symbols-outlined sm {{ app()->getLocale() === 'ar' ? 'ml-2' : 'mr-2' }} flex-shrink-0">{{ $sc['icon'] }}</span>
                                <span class="small font-weight-bold" style="white-space: normal; line-height: 1.25;">{{ $sc['label'] }}</span>
                            </a>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
