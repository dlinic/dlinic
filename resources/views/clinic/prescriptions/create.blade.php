@extends('layouts.clinic.app')

@section('title', __('إصدار روشتة جديدة'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-plus-circle"></i> {{ __('إصدار روشتة طبية إلكترونية') }}</h1>
    </div>
    <a href="{{ route('clinic.prescriptions') }}" class="btn btn-sm btn-secondary">{{ __('العودة للأرشيف') }}</a>
</div>

<div class="tile">
    <form action="{{ route('clinic.prescriptions.store') }}" method="POST">
        @csrf
        <div class="form-row">
            <div class="form-group col-md-5">
                <label>{{ __('المريض') }} *</label>
                <select name="patient_id" class="form-control" required>
                    <option value="">{{ __('اختر المريض...') }}</option>
                    @foreach(($data['patients'] ?? []) as $p)
                        <option value="{{ $p['id'] }}" @selected((int) old('patient_id', $data['selected_patient']['id'] ?? 0) === (int) $p['id'])>
                            {{ $p['name'] }} ({{ $p['phone'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('التشخيص / عنوان الروشتة') }} *</label>
                <input type="text" name="title" class="form-control" value="{{ old('title') }}" required>
            </div>
            <div class="form-group col-md-3">
                <label>{{ __('التاريخ') }}</label>
                <input type="date" name="prescription_date" class="form-control" value="{{ old('prescription_date', $data['today_date'] ?? date('Y-m-d')) }}">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">{{ __('الأدوية الموصوفة') }}</h5>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addMedRowBtn">
                <i class="fa fa-plus"></i> {{ __('إضافة دواء') }}
            </button>
        </div>

        <div id="medicationsContainer">
            <div class="form-row border rounded p-2 mb-2 med-row">
                <div class="col-md-3 mb-1"><input type="text" name="medications[0][name]" class="form-control form-control-sm" placeholder="{{ __('اسم الدواء') }}" required></div>
                <div class="col-md-2 mb-1"><input type="text" name="medications[0][dose]" class="form-control form-control-sm" placeholder="{{ __('الجرعة') }}"></div>
                <div class="col-md-2 mb-1"><input type="text" name="medications[0][frequency]" class="form-control form-control-sm" placeholder="{{ __('التكرار') }}"></div>
                <div class="col-md-2 mb-1"><input type="text" name="medications[0][duration]" class="form-control form-control-sm" placeholder="{{ __('المدة') }}"></div>
                <div class="col-md-3 mb-1"><input type="text" name="medications[0][instructions]" class="form-control form-control-sm" placeholder="{{ __('تعليمات') }}"></div>
            </div>
        </div>

        <div class="form-group mt-3">
            <label>{{ __('ملاحظات عامة وتوصيات') }}</label>
            <textarea name="general_notes" class="form-control" rows="3">{{ old('general_notes') }}</textarea>
        </div>

        <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-save"></i> {{ __('حفظ وإصدار الروشتة') }}</button>
    </form>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    var idx = 1;
    $('#addMedRowBtn').on('click', function () {
        var row = '<div class="form-row border rounded p-2 mb-2 med-row">' +
            '<div class="col-md-3 mb-1"><input type="text" name="medications[' + idx + '][name]" class="form-control form-control-sm" placeholder="' + @json(__('اسم الدواء')) + '"></div>' +
            '<div class="col-md-2 mb-1"><input type="text" name="medications[' + idx + '][dose]" class="form-control form-control-sm" placeholder="' + @json(__('الجرعة')) + '"></div>' +
            '<div class="col-md-2 mb-1"><input type="text" name="medications[' + idx + '][frequency]" class="form-control form-control-sm" placeholder="' + @json(__('التكرار')) + '"></div>' +
            '<div class="col-md-2 mb-1"><input type="text" name="medications[' + idx + '][duration]" class="form-control form-control-sm" placeholder="' + @json(__('المدة')) + '"></div>' +
            '<div class="col-md-3 mb-1"><input type="text" name="medications[' + idx + '][instructions]" class="form-control form-control-sm" placeholder="' + @json(__('تعليمات')) + '"></div>' +
            '</div>';
        $('#medicationsContainer').append(row);
        idx++;
    });
});
</script>
@endpush
