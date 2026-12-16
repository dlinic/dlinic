@extends('layouts.clinic.app')

@section('title', __('التقويم والمواعيد'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-calendar"></i> {{ __('رزنامة ومواعيد العيادة') }}</h1>
        <p>{{ $data['month_name_ar'] ?? '' }} {{ $data['current_year'] ?? '' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('clinic.calendar', ['year' => $data['prev_year'], 'month' => $data['prev_month']]) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa fa-chevron-right"></i> {{ __('الشهر السابق') }}
        </a>
        <a href="{{ route('clinic.calendar', ['year' => $data['next_year'], 'month' => $data['next_month']]) }}" class="btn btn-sm btn-outline-secondary">
            {{ __('الشهر التالي') }} <i class="fa fa-chevron-left"></i>
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="tile">
            <h4 class="tile-title">{{ __('أيام الشهر') }}</h4>
            <div class="row">
                @foreach(($data['calendar_days'] ?? []) as $day)
                    <div class="col-3 mb-2">
                        <a href="{{ route('clinic.calendar', ['year' => $data['current_year'], 'month' => $data['current_month'], 'date' => $day['date']]) }}"
                           class="btn btn-block btn-sm {{ !empty($day['is_selected']) ? 'btn-clinic-primary' : (!empty($day['is_today']) ? 'btn-outline-primary' : 'btn-light border') }}">
                            <div class="font-weight-bold">{{ $day['day'] }}</div>
                            <small>{{ (int) ($day['total'] ?? 0) }} {{ __('حجز') }}</small>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-7 mb-4">
        <div class="tile">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h4 class="tile-title mb-0">{{ __('مواعيد يوم:') }} {{ $data['selected_date_formatted'] ?? $data['selected_date'] }}</h4>
                <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#cancelDayModal">
                    <i class="fa fa-ban"></i> {{ __('إلغاء مواعيد اليوم') }}
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>{{ __('الوقت') }}</th>
                            <th>{{ __('المريض') }}</th>
                            <th>{{ __('الخدمة') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th>{{ __('إجراءات') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($data['selected_appointments'] ?? []) as $appt)
                            <tr>
                                <td>{{ $appt['time_formatted'] ?? $appt['start_time'] }}</td>
                                <td>
                                    <strong>{{ $appt['patient_name'] ?? '-' }}</strong>
                                    <div class="small text-muted" dir="ltr">{{ $appt['patient_phone'] ?? '' }}</div>
                                </td>
                                <td>{{ $appt['service_name'] ?? '-' }}</td>
                                <td><span class="badge badge-info">{{ $appt['status_label'] ?? $appt['status'] }}</span></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        @if(!empty($appt['can_no_show']))
                                            <button type="button" class="btn btn-outline-warning appt-post-btn" data-url="{{ route('clinic.appointments.no-show', $appt['id']) }}" title="{{ __('لم يحضر') }}">
                                                <i class="fa fa-user-times"></i>
                                            </button>
                                        @endif
                                        @if(!empty($appt['can_cancel']))
                                            <button type="button" class="btn btn-outline-danger appt-cancel-btn" data-url="{{ route('clinic.appointments.cancel', $appt['id']) }}" title="{{ __('إلغاء') }}">
                                                <i class="fa fa-times"></i>
                                            </button>
                                        @endif
                                        @if(!empty($appt['can_reschedule']))
                                            <button type="button" class="btn btn-outline-primary appt-reschedule-btn" data-id="{{ $appt['id'] }}" data-url="{{ route('clinic.appointments.reschedule', $appt['id']) }}" title="{{ __('إعادة جدولة') }}">
                                                <i class="fa fa-calendar-plus-o"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('لا توجد مواعيد مسجلة في هذا اليوم.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Cancel Day Modal --}}
<div class="modal fade" id="cancelDayModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="cancelDayForm">
            @csrf
            <input type="hidden" name="date" value="{{ $data['selected_date'] }}">
            <input type="hidden" name="confirmed" value="1">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إلغاء جميع مواعيد يوم') }} {{ $data['selected_date'] }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('الفرع') }}</label>
                    <select name="branch_id" class="form-control" required>
                        @foreach(($data['branches'] ?? []) as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-danger small mb-0">{{ __('سيتم إلغاء كافة الحجوزات النشطة لهذا الفرع في هذا اليوم وإشعار المرضى.') }}</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('تراجع') }}</button>
                <button type="submit" class="btn btn-danger">{{ __('تأكيد إلغاء اليوم') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    $('.appt-post-btn').on('click', function () {
        $.post($(this).data('url'), { _token: window.Laravel.csrfToken })
            .done(function (res) { toastr.success(res.message || @json(__('تم التحديث'))); setTimeout(function () { location.reload(); }, 500); })
            .fail(function (xhr) { toastr.error(xhr.responseJSON?.message || @json(__('حدث خطأ'))); });
    });
    $('.appt-cancel-btn').on('click', function () {
        var reason = prompt(@json(__('سبب الإلغاء:')), '');
        if (reason === null) return;
        $.post($(this).data('url'), { _token: window.Laravel.csrfToken, reason: reason })
            .done(function (res) { toastr.success(res.message || @json(__('تم الإلغاء'))); setTimeout(function () { location.reload(); }, 500); })
            .fail(function (xhr) { toastr.error(xhr.responseJSON?.message || @json(__('حدث خطأ'))); });
    });
    $('.appt-reschedule-btn').on('click', function () {
        var newDate = prompt(@json(__('أدخل التاريخ الجديد (YYYY-MM-DD):')), @json($data['selected_date'] ?? date('Y-m-d')));
        if (!newDate) return;
        var newTime = prompt(@json(__('أدخل الوقت الجديد (HH:MM):')), '12:00');
        if (!newTime) return;
        $.post($(this).data('url'), { _token: window.Laravel.csrfToken, appointment_date: newDate, start_time: newTime })
            .done(function (res) { toastr.success(res.message || @json(__('تمت إعادة الجدولة'))); setTimeout(function () { location.reload(); }, 500); })
            .fail(function (xhr) { toastr.error(xhr.responseJSON?.message || @json(__('حدث خطأ'))); });
    });
    $('#cancelDayForm').on('submit', function (e) {
        e.preventDefault();
        $.post(@json(route('clinic.calendar.cancel-day')), $(this).serialize())
            .done(function (res) { toastr.success(res.message || @json(__('تم إلغاء مواعيد اليوم'))); setTimeout(function () { location.reload(); }, 600); })
            .fail(function (xhr) { toastr.error(xhr.responseJSON?.message || @json(__('حدث خطأ'))); });
    });
});
</script>
@endpush
