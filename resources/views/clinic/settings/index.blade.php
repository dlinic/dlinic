@extends('layouts.clinic.app')

@section('title', __('إعدادات العيادة والحجز'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-sliders"></i> {{ __('إعدادات الحجز والتشغيل') }}</h1>
    </div>
</div>

<div class="tile">
    <form action="{{ route('clinic.settings.update') }}" method="POST">
        @csrf
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>{{ __('مدة الكشف الافتراضية (دقيقة)') }}</label>
                <input type="number" name="slot_duration" class="form-control" value="{{ $data['slot_duration'] ?? 20 }}" min="5" max="180">
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('نافذة الحجز المسبق (أيام)') }}</label>
                <input type="number" name="booking_window_days" class="form-control" value="{{ $data['booking_window_days'] ?? 30 }}" min="1" max="365">
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('سعر الاستشارة / الكشف') }}</label>
                <input type="number" step="0.01" min="0" name="consultation_fee" class="form-control" value="{{ $data['consultation_fee'] ?? 0 }}">
            </div>
        </div>

        <div class="form-row mb-3">
            <div class="col-md-4 mb-2">
                <input type="hidden" name="vacation_mode" value="0">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="vacationMode" name="vacation_mode" value="1" @checked(!empty($data['vacation_mode']))>
                    <label class="custom-control-label font-weight-bold" for="vacationMode">{{ __('وضع الإجازة (إيقاف الحجز مؤقتاً)') }}</label>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <input type="hidden" name="requires_approval" value="0">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="requiresApproval" name="requires_approval" value="1" @checked(!empty($data['requires_approval']))>
                    <label class="custom-control-label font-weight-bold" for="requiresApproval">{{ __('يتطلب اعتماد الإدارة للحجز') }}</label>
                </div>
            </div>
            <div class="col-md-4 mb-2">
                <input type="hidden" name="auto_confirm_booking" value="0">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="autoConfirm" name="auto_confirm_booking" value="1" @checked(!empty($data['auto_confirm_booking']))>
                    <label class="custom-control-label font-weight-bold" for="autoConfirm">{{ __('تأكيد تلقائي للحجوزات') }}</label>
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-12">
                <label class="d-block">{{ __('رسالة الإجازة للمرضى (عربي)') }}</label>
                <textarea name="vacation_message" class="form-control" rows="2">{{ $data['vacation_message'] ?? '' }}</textarea>
            </div>
            <div class="form-group col-12">
                <label class="d-block">{{ __('رسالة الإجازة للمرضى (إنجليزي)') }}</label>
                <textarea name="vacation_message_en" class="form-control" rows="2">{{ $data['vacation_message_en'] ?? '' }}</textarea>
            </div>
        </div>

        <div class="pt-3 border-top d-flex justify-content-start">
            <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-save"></i> {{ __('حفظ الإعدادات') }}</button>
        </div>
    </form>
</div>
@endsection
