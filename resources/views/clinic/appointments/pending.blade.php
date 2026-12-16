@extends('layouts.clinic.app')

@section('title', __('اعتمادات الحجوزات المعلقة'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-check-square-o"></i> {{ __('طلبات الحجز المعلقة للاعتماد') }}</h1>
        <p>{{ __('مراجعة واعتماد أو رفض الحجوزات الواردة من المرضى.') }}</p>
    </div>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>{{ __('الكود') }}</th>
                    <th>{{ __('المريض') }}</th>
                    <th>{{ __('الخدمة / الفرع') }}</th>
                    <th>{{ __('الموعد') }}</th>
                    <th>{{ __('الدفع') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['pending_appointments'] ?? []) as $appt)
                    <tr>
                        <td><code>{{ $appt['booking_code'] ?? ('#'.$appt['id']) }}</code></td>
                        <td>
                            <strong>{{ $appt['patient_name'] ?? '-' }}</strong>
                            <div class="small text-muted" dir="ltr">{{ $appt['patient_phone'] ?? '' }}</div>
                        </td>
                        <td>
                            <div>{{ $appt['service_name'] ?? '-' }}</div>
                            <small class="text-muted">{{ $appt['branch_name'] ?? '' }}</small>
                        </td>
                        <td>
                            <div>{{ $appt['appointment_date_formatted'] ?? $appt['appointment_date'] }}</div>
                            <small class="text-muted">{{ $appt['time_formatted'] ?? $appt['start_time'] }}</small>
                        </td>
                        <td>
                            <span class="badge badge-light border">{{ $appt['payment_method_label'] ?? $appt['payment_method'] }}</span>
                            <div class="small">{{ $appt['fee_formatted'] ?? '' }}</div>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-success btn-approve-appt" data-url="{{ route('clinic.appointments.approve', $appt['id']) }}">
                                <i class="fa fa-check"></i> {{ __('اعتماد') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-danger btn-reject-appt" data-url="{{ route('clinic.appointments.reject', $appt['id']) }}">
                                <i class="fa fa-times"></i> {{ __('رفض') }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا توجد حجوزات معلقة حالياً.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    $('.btn-approve-appt').on('click', function () {
        $.post($(this).data('url'), { _token: window.Laravel.csrfToken })
            .done(function (res) { toastr.success(res.message || @json(__('تم الاعتماد'))); setTimeout(function () { location.reload(); }, 500); })
            .fail(function (xhr) { toastr.error(xhr.responseJSON?.message || @json(__('تعذر الاعتماد'))); });
    });
    $('.btn-reject-appt').on('click', function () {
        var reason = prompt(@json(__('سبب الرفض (اختياري):')), '');
        if (reason === null) return;
        $.post($(this).data('url'), { _token: window.Laravel.csrfToken, reason: reason })
            .done(function (res) { toastr.success(res.message || @json(__('تم الرفض'))); setTimeout(function () { location.reload(); }, 500); })
            .fail(function (xhr) { toastr.error(xhr.responseJSON?.message || @json(__('تعذر الرفض'))); });
    });
});
</script>
@endpush
