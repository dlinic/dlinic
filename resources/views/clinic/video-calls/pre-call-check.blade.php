@extends('layouts.clinic.app')

@section('title', __('فحص ما قبل المكالمة'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-check-circle"></i> {{ __('فحص جاهزية الصوت والصورة قبل المكالمة') }}</h1>
    </div>
    <a href="{{ $data['back_url'] ?? route('clinic.video-calls') }}" class="btn btn-sm btn-secondary">{{ __('رجوع') }}</a>
</div>

<div class="row">
    <div class="col-md-7 mb-4">
        <div class="tile text-center">
            <video id="preCallPreview" autoplay muted playsinline class="w-100 rounded bg-dark mb-3" style="height: 340px; object-fit: cover;"></video>
            <button type="button" class="btn btn-clinic-primary" id="btnTestDevices">
                <i class="fa fa-camera"></i> {{ __('اختبار الكاميرا والميكروفون') }}
            </button>
        </div>
    </div>
    <div class="col-md-5 mb-4">
        <div class="tile">
            <h4 class="tile-title">{{ __('قائمة التحقق') }}</h4>
            <ul class="list-group">
                @foreach(($data['checklist'] ?? []) as $item)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $item['name'] ?? '-' }}</span>
                        <span class="badge {{ !empty($item['ok']) ? 'badge-success' : 'badge-warning' }}">{{ $item['status'] ?? '-' }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$('#btnTestDevices').on('click', async function () {
    try {
        var stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
        document.getElementById('preCallPreview').srcObject = stream;
        toastr.success(@json(__('الكاميرا والميكروفون يعملان بشكل سليم.')));
    } catch (e) {
        toastr.error(@json(__('تعذر تشغيل الكاميرا أو الميكروفون.')));
    }
});
</script>
@endpush
