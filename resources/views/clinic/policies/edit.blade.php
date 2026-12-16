@extends('layouts.clinic.app')

@section('title', $data['title'] ?? __('السياسات والصفحات التعريفية'))

@section('content')
@php
    $isContact = ($data['policy_type'] ?? '') === \Modules\Clinic\Models\ClinicPolicy::TYPE_CONTACT;
    $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
@endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-file-text-o"></i> {{ $data['title'] ?? __('تعديل المحتوى') }}</h1>
        @if(!empty($data['updated_at']))
            <p class="text-muted mb-0">{{ __('آخر تحديث:') }} {{ $data['updated_at'] }}</p>
        @endif
    </div>
</div>

<div class="tile">
    <form action="{{ route($data['update_route']) }}" method="POST">
        @csrf
        <div class="form-row">
            <div class="form-group col-md-6">
                <label>{{ __('العنوان (عربي)') }}</label>
                <input type="text" name="title" class="form-control" value="{{ old('title', $data['title'] ?? '') }}">
            </div>
            @if(!$isContact)
                <div class="form-group col-md-6">
                    <label>{{ __('العنوان (إنجليزي)') }}</label>
                    <input type="text" name="title_en" class="form-control" value="{{ old('title_en', $data['title_en'] ?? '') }}">
                </div>
            @endif
        </div>

        @if($isContact)
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>{{ __('البريد الإلكتروني') }} *</label>
                    <input type="email" name="email" class="form-control" dir="ltr" value="{{ old('email', $meta['email'] ?? '') }}" required>
                </div>
                <div class="form-group col-md-4">
                    <label>{{ __('رقم الهاتف') }} *</label>
                    <input type="text" name="phone" class="form-control" dir="ltr" value="{{ old('phone', $meta['phone'] ?? '') }}" required>
                </div>
                <div class="form-group col-md-4">
                    <label>{{ __('رقم الواتساب') }}</label>
                    <input type="text" name="whatsapp" class="form-control" dir="ltr" value="{{ old('whatsapp', $meta['whatsapp'] ?? '') }}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>{{ __('العنوان') }} *</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $meta['address'] ?? '') }}" required>
                </div>
                <div class="form-group col-md-3">
                    <label>{{ __('ساعات العمل') }}</label>
                    <input type="text" name="working_hours" class="form-control" value="{{ old('working_hours', $meta['working_hours'] ?? '') }}">
                </div>
                <div class="form-group col-md-3">
                    <label>{{ __('رابط خرائط جوجل') }}</label>
                    <input type="url" name="google_maps_url" class="form-control" dir="ltr" value="{{ old('google_maps_url', $meta['google_maps_url'] ?? '') }}">
                </div>
            </div>
        @endif

        <div class="form-group">
            <label>{{ __('المحتوى (عربي)') }} {{ $isContact ? '' : '*' }}</label>
            <textarea name="content" class="form-control" rows="7" {{ $isContact ? '' : 'required' }}>{{ old('content', $data['content'] ?? '') }}</textarea>
        </div>

        @if(!$isContact)
            <div class="form-group">
                <label>{{ __('المحتوى (إنجليزي)') }}</label>
                <textarea name="content_en" class="form-control" rows="5">{{ old('content_en', $data['content_en'] ?? '') }}</textarea>
            </div>
        @endif

        <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-save"></i> {{ __('حفظ التعديلات') }}</button>
    </form>
</div>
@endsection
