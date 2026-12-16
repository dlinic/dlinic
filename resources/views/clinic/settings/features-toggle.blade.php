@extends('layouts.clinic.app')

@section('title', __('إعدادات الميزات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-toggle-on"></i> {{ __('تشغيل وإيقاف ميزات العيادة الداخلية') }}</h1>
    </div>
</div>

<div class="tile">
    <form action="{{ route('clinic.features-toggle.save') }}" method="POST">
        @csrf
        @php
            $toggles = [
                'online_booking' => ['key' => 'online-booking', 'label' => __('الحجز المباشر للمرضى')],
                'smart_queue' => ['key' => 'smart-queue', 'label' => __('الطابور اللحظي الذكي')],
                'video_consultations' => ['key' => 'video-consultations', 'label' => __('مكالمات الفيديو والاستشارات')],
                'medical_chat' => ['key' => 'medical-chat', 'label' => __('المحادثة الطبية السريعة')],
                'electronic_payments' => ['key' => 'online-payments', 'label' => __('بوابة الدفع الإلكتروني (Paymob)')],
                'clinic_stories_video' => ['key' => 'clinic-stories-video', 'label' => __('الفيديوهات والستوريز')],
            ];
            $activeMap = collect($data['features'] ?? [])->keyBy('key');
        @endphp

        @foreach($toggles as $inputName => $meta)
            @php
                $systemEnabled = $currentClinic->hasFeature($meta['key']);
                $item = $activeMap->get($meta['key']);
                $isOn = $item ? ! empty($item['enabled']) : $systemEnabled;
            @endphp
            <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                <div>
                    <strong class="d-block">{{ $meta['label'] }}</strong>
                    <small class="text-muted"><code>{{ $meta['key'] }}</code></small>
                </div>
                <div>
                    @if($systemEnabled)
                        <input type="hidden" name="{{ $inputName }}" value="0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="feat_{{ $inputName }}" name="{{ $inputName }}" value="1" @checked($isOn)>
                            <label class="custom-control-label" for="feat_{{ $inputName }}"></label>
                        </div>
                    @else
                        <span class="badge badge-secondary">{{ __('غير مشمولة في الاشتراك') }}</span>
                    @endif
                </div>
            </div>
        @endforeach

        <button type="submit" class="btn btn-clinic-primary mt-3"><i class="fa fa-save"></i> {{ __('حفظ إعدادات الميزات') }}</button>
    </form>
</div>
@endsection
