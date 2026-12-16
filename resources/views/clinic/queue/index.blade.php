@extends('layouts.clinic.app')

@section('title', __('إدارة الطابور الذكي'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-list-ol"></i> {{ __('إدارة الطابور اللحظي') }}</h1>
        <p>{{ __('متابعة الحالات الحالية، نداء الدور التالي، وتسجيل الحضور والمدفوعات النقدية.') }}</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="modal" data-target="#walkInModal">
            <i class="fa fa-user-plus"></i> {{ __('حجز حضور مباشر (Walk-in)') }}
        </button>
        <button type="button" class="btn btn-clinic-primary btn-sm" id="btnCallNext">
            <i class="fa fa-bullhorn"></i> {{ __('نداء الدور التالي') }}
        </button>
    </div>
</div>

@php $lq = $data['live_queue'] ?? []; @endphp

<div class="row mb-4">
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('بالانتظار') }}</small>
            <h3 class="mb-0 text-warning font-weight-bold">{{ (int) ($lq['waiting_count'] ?? 0) }}</h3>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('تم الكشف') }}</small>
            <h3 class="mb-0 text-success font-weight-bold">{{ (int) ($lq['completed_count'] ?? 0) }}</h3>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('إجمالي اليوم') }}</small>
            <h3 class="mb-0 text-primary font-weight-bold">{{ (int) ($lq['total_today'] ?? 0) }}</h3>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('الحالة الحالية') }}</small>
            <h5 class="mb-0 text-dark font-weight-bold" style="font-size: 0.95rem; line-height: 1.35;">{{ $lq['current_patient'] ?? __('لا يوجد') }}</h5>
        </div>
    </div>
</div>

<div class="tile mb-4">
    <div class="row align-items-end">
        <div class="col-md-8">
            <label class="font-weight-bold">{{ __('تسجيل حضور سريع بالكود / QR') }}</label>
            <div class="input-group">
                <input type="text" id="scanCodeInput" class="form-control" placeholder="{{ __('أدخل كود الحجز أو امسح رمز QR...') }}">
                <div class="input-group-append">
                    <button type="button" class="btn btn-primary" id="btnScanCheckIn"><i class="fa fa-qrcode"></i> {{ __('تسجيل الحضور') }}</button>
                </div>
            </div>
        </div>
        <div class="col-md-4 text-right mt-2 mt-md-0">
            <button type="button" class="btn btn-light border" id="btnRefreshQueue"><i class="fa fa-refresh"></i> {{ __('تحديث الطابور') }}</button>
        </div>
    </div>
</div>

<div class="tile">
    <h4 class="tile-title">{{ __('قائمة طابور اليوم') }}</h4>
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>{{ __('التذكرة') }}</th>
                    <th>{{ __('المريض') }}</th>
                    <th>{{ __('الخدمة') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('الدفع') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($lq['queue_patients'] ?? []) as $row)
                    <tr>
                        <td><span class="badge badge-dark">#{{ $row['ticket'] ?? $row['id'] }}</span></td>
                        <td>
                            <strong>{{ $row['name'] ?? '-' }}</strong>
                            @if(!empty($row['mother_phone']))
                                <div class="small text-muted" dir="ltr">{{ $row['mother_phone'] }}</div>
                            @endif
                        </td>
                        <td>{{ $row['service'] ?? '-' }}</td>
                        <td><span class="badge badge-info">{{ $row['status_label'] ?? $row['status'] }}</span></td>
                        <td>
                            <span class="small">{{ $row['payment_line'] ?? '-' }}</span>
                            @if(!empty($row['cash_due']))
                                <button type="button" class="btn btn-xs btn-outline-success ml-1 queue-action-btn" data-url="{{ route('clinic.queue.cash-received', $row['id']) }}">
                                    {{ __('تحصيل كاش') }}
                                </button>
                            @endif
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary queue-action-btn" data-url="{{ route('clinic.queue.check-in', $row['id']) }}" title="{{ __('تحضير') }}">
                                    <i class="fa fa-check"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary queue-action-btn" data-url="{{ route('clinic.queue.call', $row['id']) }}" title="{{ __('نداء') }}">
                                    <i class="fa fa-bullhorn"></i>
                                </button>
                                <button type="button" class="btn btn-outline-warning queue-action-btn" data-url="{{ route('clinic.queue.alert', $row['id']) }}" title="{{ __('تنبيه') }}">
                                    <i class="fa fa-bell"></i>
                                </button>
                                <button type="button" class="btn btn-outline-success queue-action-btn" data-url="{{ route('clinic.queue.finish', $row['id']) }}" title="{{ __('إنهاء الكشف') }}">
                                    <i class="fa fa-flag-checkered"></i>
                                </button>
                                @if(!empty($row['patient_id']) && \App\Support\DoctorAdminAccess::canOpenWeb('patients.emr'))
                                    <a href="{{ route('clinic.patients.emr', $row['patient_id']) }}" class="btn btn-outline-info" title="{{ __('الملف الطبي EMR') }}">
                                        <i class="fa fa-file-medical"></i> EMR
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا يوجد مرضى في الطابور اليوم.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Walk-In Modal --}}
<div class="modal fade" id="walkInModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="walkInForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إضافة حجز حضور مباشر (Walk-in)') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('اسم المريض') }} *</label>
                    <input type="text" name="patient_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>{{ __('رقم الهاتف') }}</label>
                    <input type="text" name="patient_phone" class="form-control" dir="ltr">
                </div>
                <div class="form-group">
                    <label>{{ __('الفرع') }}</label>
                    <select name="branch_id" class="form-control">
                        @foreach(($data['walk_in']['branches'] ?? []) as $branch)
                            <option value="{{ $branch['id'] }}">{{ $branch['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>{{ __('الخدمة') }}</label>
                    <select name="service_id" class="form-control">
                        <option value="">{{ __('اختر خدمة (اختياري)') }}</option>
                        @foreach(($data['walk_in']['services'] ?? []) as $service)
                            <option value="{{ $service['id'] }}">{{ $service['title'] }} ({{ $service['price'] }})</option>
                        @endforeach
                    </select>
                </div>
                @if(!empty($data['walk_in']['doctors']))
                    <div class="form-group">
                        <label>{{ __('الطبيب') }}</label>
                        <select name="clinic_staff_id" class="form-control">
                            @foreach($data['walk_in']['doctors'] as $doc)
                                <option value="{{ $doc['id'] }}">{{ $doc['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('تأكيد الحجز') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    function postQueue(url, payload) {
        $.ajax({
            url: url,
            type: 'POST',
            data: Object.assign({ _token: window.Laravel.csrfToken }, payload || {}),
            success: function (res) {
                if (typeof toastr !== 'undefined') toastr.success(res.message || @json(__('تم التحديث بنجاح')));
                setTimeout(function () { window.location.reload(); }, 600);
            },
            error: function (xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : @json(__('تعذر تنفيذ العملية'));
                if (typeof toastr !== 'undefined') toastr.error(msg);
            }
        });
    }

    $('#btnCallNext').on('click', function () { postQueue(@json(route('clinic.queue.next'))); });
    $('#btnRefreshQueue').on('click', function () { window.location.reload(); });
    $('#btnScanCheckIn').on('click', function () {
        var code = $('#scanCodeInput').val().trim();
        if (!code) return;
        postQueue(@json(route('clinic.queue.scan')), { code: code });
    });
    $('.queue-action-btn').on('click', function () {
        postQueue($(this).data('url'));
    });

    $('#walkInForm').on('submit', function (e) {
        e.preventDefault();
        postQueue(@json(route('clinic.appointments.walk-in')), $(this).serializeArray().reduce(function (obj, item) {
            obj[item.name] = item.value;
            return obj;
        }, {}));
    });
});
</script>
@endpush
