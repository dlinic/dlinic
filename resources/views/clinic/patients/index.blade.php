@extends('layouts.clinic.app')

@section('title', __('دليل المرضى'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-users"></i> {{ __('دليل المرضى المسجلين') }}</h1>
        <p>{{ __('إجمالي المرضى:') }} <strong>{{ (int) ($data['total_count'] ?? 0) }}</strong></p>
    </div>
</div>

<div class="tile mb-4">
    <form method="GET" action="{{ route('clinic.patients') }}" class="form-row align-items-end">
        <div class="col-md-5 mb-2">
            <label>{{ __('بحث بالاسم أو رقم الهاتف') }}</label>
            <input type="text" name="search" class="form-control" value="{{ $data['filters']['search'] ?? '' }}" placeholder="{{ __('اكتب اسم المريض أو الهاتف...') }}">
        </div>
        <div class="col-md-4 mb-2">
            <label>{{ __('تصفية') }}</label>
            <select name="filter" class="form-control">
                <option value="all" @selected(($data['filter'] ?? 'all') === 'all')>{{ __('الكل') }}</option>
                <option value="with_appointments" @selected(($data['filter'] ?? '') === 'with_appointments')>{{ __('لديهم حجوزات') }}</option>
                <option value="no_appointments" @selected(($data['filter'] ?? '') === 'no_appointments')>{{ __('بدون حجوزات') }}</option>
                <option value="new_this_week" @selected(($data['filter'] ?? '') === 'new_this_week')>{{ __('جدد هذا الأسبوع') }}</option>
            </select>
        </div>
        <div class="col-md-3 mb-2">
            <button type="submit" class="btn btn-clinic-primary btn-block"><i class="fa fa-search"></i> {{ __('بحث') }}</button>
        </div>
    </form>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('المريض') }}</th>
                    <th>{{ __('الهاتف') }}</th>
                    <th>{{ __('الحجوزات') }}</th>
                    <th>{{ __('آخر زيارة') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['patients'] ?? []) as $p)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $p['name'] }}</strong>
                            @if(!empty($p['age']))<small class="text-muted">({{ $p['age'] }} {{ __('سنة') }})</small>@endif
                        </td>
                        <td dir="ltr">{{ $p['phone'] ?? '-' }}</td>
                        <td><span class="badge badge-info">{{ (int) ($p['total_appointments'] ?? 0) }}</span></td>
                        <td>{{ $p['last_appointment']['date'] ?? '-' }}</td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-info btn-patient-details" data-url="{{ route('clinic.patients.show', $p['id']) }}">
                                    <i class="fa fa-eye"></i> {{ __('ملخص') }}
                                </button>
                                @if(\App\Support\DoctorAdminAccess::canOpenWeb('patients.emr'))
                                    <a href="{{ route('clinic.patients.emr', $p['id']) }}" class="btn btn-outline-primary">
                                        <i class="fa fa-file-text-o"></i> EMR
                                    </a>
                                @endif
                                @if(\App\Support\DoctorAdminAccess::canOpenWeb('patients.diet-instructions'))
                                    <a href="{{ route('clinic.patients.diet-instructions', $p['id']) }}" class="btn btn-outline-success">
                                        <i class="fa fa-heartbeat"></i> {{ __('توجيهات') }}
                                    </a>
                                @endif
                                @if(\App\Support\DoctorAdminAccess::canOpenWeb('prescriptions.create'))
                                    <a href="{{ route('clinic.prescriptions.create', ['patient_id' => $p['id']]) }}" class="btn btn-outline-dark">
                                        <i class="fa fa-medkit"></i> {{ __('روشتة') }}
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا يوجد مرضى مطابقون.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="patientSummaryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('ملف المريض') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="patientSummaryBody"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    $('.btn-patient-details').on('click', function () {
        $.getJSON($(this).data('url')).done(function (res) {
            var p = (res.data && res.data.patient) ? res.data.patient : (res.patient || {});
            var html = '<p><strong>' + $('<div>').text(p.name || '-').html() + '</strong></p>' +
                       '<p class="text-muted" dir="ltr">' + $('<div>').text(p.phone || '').html() + '</p>' +
                       '<p>' + $('<div>').text(p.notes || '').html() + '</p>';
            $('#patientSummaryBody').html(html);
            $('#patientSummaryModal').modal('show');
        }).fail(function () {
            toastr.error(@json(__('تعذر جلب بيانات المريض')));
        });
    });
});
</script>
@endpush
