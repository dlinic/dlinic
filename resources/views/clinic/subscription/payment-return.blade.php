@extends('layouts.clinic.app')

@section('title', __('نتيجة الدفع'))

@section('content')
<div class="tile text-center py-5">
    @if(!empty($paymobSuccess))
        <span class="material-symbols-outlined text-success" style="font-size: 64px;">check_circle</span>
        <h3 class="mt-3 font-weight-bold text-success">{{ __('تم استلام عملية الدفع بنجاح') }}</h3>
    @else
        <span class="material-symbols-outlined text-warning" style="font-size: 64px;">info</span>
        <h3 class="mt-3 font-weight-bold">{{ __('حالة عملية الدفع') }}</h3>
    @endif

    @if($billing)
        <p class="text-muted mt-2">
            {{ __('رقم الفاتورة:') }} <code>#INV-{{ str_pad((string) $billing->id, 5, '0', STR_PAD_LEFT) }}</code>
            — {{ __('الحالة:') }} <strong>{{ $billing->payment_status }}</strong>
        </p>
        <a href="{{ route('clinic.subscription.invoice', $billing->id) }}" class="btn btn-clinic-primary mt-2">{{ __('عرض الفاتورة') }}</a>
    @endif
    <a href="{{ route('clinic.subscription') }}" class="btn btn-outline-secondary mt-2">{{ __('العودة للاشتراك') }}</a>
</div>
@endsection
