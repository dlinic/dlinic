@extends('layouts.clinic.app')

@section('title', __('مكالمات الفيديو والاستشارات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-video-camera"></i> {{ __('مكالمات الفيديو والاستشارات عن بُعد') }}</h1>
        <p>{{ $data['doctor_name'] ?? '' }}</p>
    </div>
    <a href="{{ route('clinic.telehealth.pre-call-check') }}" class="btn btn-sm btn-outline-primary">
        <i class="fa fa-check-circle"></i> {{ __('فحص الكاميرا والميكروفون') }}
    </a>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('المريض') }}</th>
                    <th>{{ __('السبب') }}</th>
                    <th>{{ __('التاريخ والوقت') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['calls'] ?? []) as $call)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $call['patient_name'] ?? '-' }}</strong>
                            <div class="small text-muted" dir="ltr">{{ $call['patient_phone'] ?? ($call['phone'] ?? '') }}</div>
                        </td>
                        <td>{{ $call['reason'] ?? '-' }}</td>
                        <td>{{ $call['date'] ?? '' }} — {{ $call['time'] ?? '' }}</td>
                        <td><span class="badge badge-info">{{ $call['status_label'] ?? $call['status'] }}</span></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                @if(!empty($call['call_url']))
                                    <a href="{{ route('clinic.telehealth.video-call', ['roomId' => basename(parse_url($call['call_url'], PHP_URL_PATH) ?: '')]) }}" class="btn btn-clinic-primary">
                                        <i class="fa fa-video-camera"></i> {{ __('دخول الغرفة') }}
                                    </a>
                                @endif
                                @if(empty($call['has_prescription']) && ($currentStaff?->staff_type === 'doctor'))
                                    <button type="button" class="btn btn-outline-success btn-rx-call"
                                            data-toggle="modal"
                                            data-target="#callRxModal"
                                            data-action="{{ route('clinic.video-calls.prescription', $call['id']) }}"
                                            data-patient="{{ $call['patient_name'] ?? '' }}">
                                        <i class="fa fa-medkit"></i> {{ __('إصدار روشتة') }}
                                    </button>
                                @elseif(!empty($call['has_prescription']))
                                    <span class="badge badge-success p-2">{{ __('تم إصدار روشتة') }}</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا توجد مكالمات فيديو مسجلة حالياً.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="callRxModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="callRxForm" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إصدار روشتة وتوصية طبية للمكالمة') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">{{ __('المريض:') }} <strong id="callRxPatientName"></strong></p>
                <div class="form-group">
                    <label>{{ __('عنوان الروشتة / التشخيص') }} *</label>
                    <input type="text" name="title" class="form-control" required minlength="3">
                </div>
                <div class="form-group">
                    <label>{{ __('التوصيات الطبية') }}</label>
                    <textarea name="recommendations" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>{{ __('مرفق PDF أو صورة (اختياري)') }}</label>
                    <input type="file" name="file" class="form-control-file" accept=".pdf,image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ وإرسال') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    $('.btn-rx-call').on('click', function () {
        $('#callRxForm').attr('action', $(this).data('action'));
        $('#callRxPatientName').text($(this).data('patient'));
    });
});
</script>
@endpush
