@extends('layouts.clinic.app')

@section('title', __('غرفة استشارة الفيديو'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-video-camera"></i> {{ __('غرفة الاستشارة المرئية') }}</h1>
        <p>{{ $data['patient_name'] ?? '' }} — {{ $data['date'] ?? '' }} {{ $data['time'] ?? '' }}</p>
    </div>
    <a href="{{ $data['back_url'] ?? route('clinic.video-calls') }}" class="btn btn-sm btn-secondary">{{ __('العودة للمكالمات') }}</a>
</div>

@if(!empty($data['access_denied']))
    <div class="alert alert-danger">{{ __('غير مصرح بالدخول لهذه الغرفة أو أن الجلسة غير متاحة.') }}</div>
@else
    <div class="tile">
        <div class="row mb-3">
            <div class="col-md-8 mb-3">
                <div class="bg-dark rounded position-relative overflow-hidden" style="height: 440px;">
                    <video id="remoteVideo" autoplay playsinline class="w-100 h-100" style="object-fit: cover;"></video>
                    <video id="localVideo" autoplay muted playsinline class="position-absolute border border-white rounded" style="width: 180px; height: 130px; bottom: 16px; right: 16px; object-fit: cover; background: #111;"></video>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100 border">
                    <div class="card-body">
                        <h5 class="card-title">{{ __('تفاصيل الجلسة') }}</h5>
                        <p class="mb-1"><strong>{{ __('المريض:') }}</strong> {{ $data['patient_name'] ?? '-' }}</p>
                        <p class="mb-1"><strong>{{ __('رقم الغرفة:') }}</strong> <code>{{ $data['room_id'] ?? '-' }}</code></p>
                        <p class="mb-3"><strong>{{ __('الحالة:') }}</strong> <span id="callConnStatus" class="badge badge-info">{{ __('جاهز للاتصال') }}</span></p>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-clinic-primary btn-block mb-2" id="btnStartMedia"><i class="fa fa-play"></i> {{ __('تشغيل الكاميرا والميكروفون') }}</button>
                            <button type="button" class="btn btn-outline-secondary btn-block mb-2" id="btnToggleMic"><i class="fa fa-microphone"></i> {{ __('كتم / تشغيل الصوت') }}</button>
                            <button type="button" class="btn btn-outline-secondary btn-block mb-2" id="btnToggleCam"><i class="fa fa-eye-slash"></i> {{ __('إيقاف / تشغيل الكاميرا') }}</button>
                            <a href="{{ $data['exit_url'] ?? route('clinic.video-calls') }}" class="btn btn-danger btn-block"><i class="fa fa-phone"></i> {{ __('خروج من الغرفة') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    var localStream = null;
    $('#btnStartMedia').on('click', async function () {
        try {
            localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
            document.getElementById('localVideo').srcObject = localStream;
            $('#callConnStatus').removeClass('badge-info').addClass('badge-success').text(@json(__('الكاميرا والميكروفون نشطان')));
        } catch (err) {
            toastr.error(@json(__('تعذر الوصول إلى الكاميرا أو الميكروفون.')));
        }
    });
    $('#btnToggleMic').on('click', function () {
        if (!localStream) return;
        localStream.getAudioTracks().forEach(function (t) { t.enabled = !t.enabled; });
    });
    $('#btnToggleCam').on('click', function () {
        if (!localStream) return;
        localStream.getVideoTracks().forEach(function (t) { t.enabled = !t.enabled; });
    });
});
</script>
@endpush
