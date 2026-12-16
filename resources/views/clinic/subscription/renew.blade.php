@extends('layouts.clinic.app')

@section('title', __('تجديد الاشتراك'))

@section('content')
@php
    $monthlyPrice = (float) ($data['monthly_total'] ?? 0);
    $paymentMethods = $data['payment_methods'] ?? [];
@endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-refresh"></i> {{ __('تجديد اشتراك العيادة') }}</h1>
        <p>{{ $data['package']?->name ?? '' }} — {{ number_format($monthlyPrice, 2) }} {{ __('ج.م / شهر') }}</p>
    </div>
    <a href="{{ route('clinic.subscription') }}" class="btn btn-sm btn-secondary">{{ __('رجوع') }}</a>
</div>

<div class="tile">
    <form action="{{ route('clinic.subscription.renew.pay') }}" method="POST">
        @csrf
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>{{ __('عدد الشهور (1 - 120)') }} *</label>
                <input type="number" name="months_count" id="renewMonthsInput" class="form-control" min="1" max="120" value="{{ old('months_count', 1) }}" required>
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('تاريخ البداية') }} *</label>
                <input type="date" name="starts_at" class="form-control" min="{{ $data['min_starts_at'] }}" value="{{ old('starts_at', $data['default_starts_at']) }}" required>
            </div>
            <div class="form-group col-md-4">
                <label>{{ __('وسيلة الدفع عبر Paymob') }} *</label>
                <select name="payment_method" class="form-control" required>
                    @forelse($paymentMethods as $pm)
                        <option value="{{ $pm['id'] }}">{{ $pm['title'] }}</option>
                    @empty
                        <option value="card">{{ __('بطاقة بنكية') }}</option>
                        <option value="wallet">{{ __('محفظة إلكترونية') }}</option>
                    @endforelse
                </select>
            </div>
        </div>
        <div class="alert alert-info">
            {{ __('الإجمالي التقديري:') }} <strong id="renewEstimatedTotal">{{ number_format($monthlyPrice, 2) }}</strong> {{ __('ج.م') }}
        </div>
        <button type="submit" class="btn btn-clinic-primary" @disabled(count($paymentMethods) === 0)>
            <i class="fa fa-credit-card"></i> {{ __('المتابعة للدفع عبر Paymob') }}
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    var monthly = {{ $monthlyPrice }};
    $('#renewMonthsInput').on('input', function () {
        var m = Math.max(1, parseInt($(this).val() || '1', 10));
        $('#renewEstimatedTotal').text((monthly * m).toFixed(2));
    });
});
</script>
@endpush
