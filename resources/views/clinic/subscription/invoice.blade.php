@extends('layouts.clinic.app')

@section('title', __('فاتورة رقم #INV-').str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT))

@section('content')
@php
    $invNumber = '#INV-'.str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT);
    $netAmount = (float) (($subscription->net_amount > 0 || $subscription->discount_amount > 0) ? $subscription->net_amount : $subscription->amount);
@endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-file-text"></i> {{ __('الفاتورة الرسمية') }} {{ $invNumber }}</h1>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-dark" id="btnPrintInvoice"><i class="fa fa-print"></i> {{ __('طباعة') }}</button>
        <a href="{{ route('clinic.subscription.invoice.pdf', $subscription->id) }}" class="btn btn-sm btn-clinic-primary"><i class="fa fa-download"></i> PDF</a>
        <a href="{{ route('clinic.subscription') }}" class="btn btn-sm btn-secondary">{{ __('رجوع') }}</a>
    </div>
</div>

<div class="tile">
    <div class="row border-bottom pb-3 mb-3">
        <div class="col-md-6">
            <h4 class="font-weight-bold clinic-primary-text">{{ $invNumber }}</h4>
            <p class="mb-0 text-muted">{{ __('تاريخ الإصدار:') }} {{ $subscription->created_at?->format('Y-m-d') }}</p>
        </div>
        <div class="col-md-6 text-md-right">
            <h5 class="mb-1">{{ $clinic->name }}</h5>
            <span class="badge badge-info p-2">{{ $subscription->payment_status }}</span>
        </div>
    </div>

    <div class="table-responsive">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>{{ __('البند') }}</th>
                <th>{{ __('الفترة') }}</th>
                <th>{{ __('الإجمالي الصافي') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $subscription->isAddon() ? ($subscription->feature?->name ?? __('ميزة إضافية')) : ($subscription->package?->name ?? __('اشتراك باقة')) }}</td>
                <td>{{ $subscription->starts_at?->format('Y-m-d') ?? '-' }} / {{ $subscription->ends_at?->format('Y-m-d') ?? '-' }}</td>
                <td><strong>{{ number_format($netAmount, 2) }} {{ __('ج.م') }}</strong></td>
            </tr>
        </tbody>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$('#btnPrintInvoice').on('click', function () { window.print(); });
</script>
@endpush
