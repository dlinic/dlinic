@extends('layouts.clinic.app')

@section('title', __('الاشتراك والفواتير'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-credit-card"></i> {{ __('باقة العيادة والاشتراكات') }}</h1>
        <p>{{ $data['package']?->name ?? __('بدون باقة محددة') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('clinic.subscription.renew') }}" class="btn btn-sm btn-clinic-primary"><i class="fa fa-refresh"></i> {{ __('تجديد الاشتراك') }}</a>
        <a href="{{ route('clinic.subscription.plans') }}" class="btn btn-sm btn-outline-primary"><i class="fa fa-cubes"></i> {{ __('الباقات والميزات الإضافية') }}</a>
    </div>
</div>

@if(!($data['has_valid_doctor_email'] ?? false))
    <div class="alert alert-warning">
        <i class="fa fa-envelope"></i> {{ __('يرجى تحديث البريد الإلكتروني للطبيب من') }}
        <a href="{{ route('clinic.clinic-profile') }}" class="alert-link">{{ __('ملف العيادة') }}</a>
        {{ __('لاستلام إشعارات الفواتير.') }}
    </div>
@endif

<div class="row mb-4">
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('الباقة الحالية') }}</small>
            <h5 class="mb-0 font-weight-bold">{{ $data['package']?->name ?? '-' }}</h5>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('التكلفة الشهرية الإجمالية') }}</small>
            <h4 class="mb-0 clinic-primary-text font-weight-bold">{{ number_format((float) ($data['monthly_total'] ?? 0), 2) }} <small>{{ __('ج.م') }}</small></h4>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('تاريخ الانتهاء') }}</small>
            <h5 class="mb-0 font-weight-bold {{ !empty($data['is_expired']) ? 'text-danger' : 'text-success' }}">
                {{ $data['ends_at'] ? $data['ends_at']->format('Y-m-d') : '-' }}
            </h5>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="clinic-kpi-card">
            <small class="text-muted">{{ __('الأيام المتبقية') }}</small>
            <h4 class="mb-0 font-weight-bold">{{ $data['days_remaining'] !== null ? $data['days_remaining'] : '-' }}</h4>
        </div>
    </div>
</div>

<div class="tile mb-4">
    <h4 class="tile-title">{{ __('الميزات المفعّلة في اشتراكك') }}</h4>
    <div class="d-flex flex-wrap gap-2">
        @foreach(($data['included_features'] ?? []) as $feat)
            <span class="badge badge-success p-2"><i class="fa fa-check-circle"></i> {{ $feat['name'] }}</span>
        @endforeach
        @foreach(($data['extra_features'] ?? []) as $feat)
            <span class="badge badge-warning p-2"><i class="fa fa-puzzle-piece"></i> {{ $feat['name'] }}</span>
        @endforeach
    </div>
</div>

<div class="tile">
    <h4 class="tile-title">{{ __('سجل الفواتير والمدفوعات') }}</h4>
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>{{ __('رقم الفاتورة') }}</th>
                    <th>{{ __('البيان') }}</th>
                    <th>{{ __('المبلغ') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('الفترة') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['recent_invoices'] ?? []) as $inv)
                    <tr>
                        <td><code>#INV-{{ str_pad((string) $inv->id, 5, '0', STR_PAD_LEFT) }}</code></td>
                        <td>{{ $inv->isAddon() ? ($inv->feature?->name ?? __('ميزة إضافية')) : ($inv->package?->name ?? __('اشتراك باقة')) }}</td>
                        <td><strong>{{ number_format((float) ($inv->net_amount > 0 ? $inv->net_amount : $inv->amount), 2) }} {{ __('ج.م') }}</strong></td>
                        <td>
                            @php
                                $payStatusLabel = match ($inv->payment_status) {
                                    'paid' => __('مدفوعة'),
                                    'pending' => __('قيد الانتظار'),
                                    'failed' => __('فشلت'),
                                    'refunded' => __('مستردة'),
                                    default => $inv->payment_status,
                                };
                            @endphp
                            <span class="badge badge-info">{{ $payStatusLabel }}</span>
                        </td>
                        <td>{{ $inv->starts_at?->format('Y-m-d') ?? '-' }} / {{ $inv->ends_at?->format('Y-m-d') ?? '-' }}</td>
                        <td>
                            <a href="{{ route('clinic.subscription.invoice', $inv->id) }}" class="btn btn-xs btn-outline-primary"><i class="fa fa-eye"></i> {{ __('عرض') }}</a>
                            <a href="{{ route('clinic.subscription.invoice.pdf', $inv->id) }}" class="btn btn-xs btn-outline-dark"><i class="fa fa-file-pdf-o"></i> PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا توجد فواتير مسجلة.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
