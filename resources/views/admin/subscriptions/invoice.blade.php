@extends('layouts.admin.app')

@section('title')
{{ __('subscriptions.invoice_number_title') }} #INV-{{ str_pad($subscription->id, 5, '0', STR_PAD_LEFT) }}
@endsection

@section('content')
    @php
        // Alignments and the back arrow follow the page language.
        $isRtl = app()->getLocale() === 'ar';
        $endAlign = $isRtl ? 'text-left' : 'text-right';
        $backArrow = $isRtl ? 'fa-arrow-right' : 'fa-arrow-left';
        $landing = app(\App\Services\LandingPageService::class)->getSettings();
    @endphp
    <div class="app-title">
        <div>
            <h1><i class="fa fa-file-text-o"></i> {{ __('subscriptions.myclinic_subscription_invoice') }}</h1>
            <p class="text-muted mb-0">{{ __('subscriptions.view_export_official_invoice') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('subscriptions.invoice') }} #INV-{{ str_pad($subscription->id, 5, '0', STR_PAD_LEFT) }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <section class="invoice">
                    <div class="row mb-4">
                        <div class="col-6">
                            <h2 class="page-header"><i class="fa fa-hospital-o text-primary"></i> {{ __('subscriptions.myclinic_platform') }}</h2>
                        </div>
                        <div class="col-6 {{ $endAlign }}">
                            <h5 class="text-muted">{{ __('subscriptions.invoice_date') }} {{ $subscription->created_at ? $subscription->created_at->format('Y-m-d') : date('Y-m-d') }}</h5>
                        </div>
                    </div>
                    <div class="row invoice-info mb-4">
                        <div class="col-4"><strong>{{ __('subscriptions.supplier_platform') }}</strong>
                            <address>
                                <strong>Dlinic</strong><br>
                                {{ __('subscriptions.cairo_egypt') }}<br>
                                {{-- The platform's contact email from the landing page settings. --}}
                                {{ __('subscriptions.technical_support') }} {{ $landing['landing_contact_email'] ?? '' }}<br>
                                {{ __('subscriptions.phone') }} <span dir="ltr">{{ $landing['landing_contact_phone'] ?? '' }}</span>
                            </address>
                        </div>
                        <div class="col-4"><strong>{{ __('subscriptions.to_client_clinic') }}</strong>
                            <address>
                                <strong>{{ $subscription->clinic ? $subscription->clinic->name : '-' }}</strong><br>
                                {{ __('subscriptions.owner_doctor') }} {{ $subscription->clinic ? $subscription->clinic->doctor_name : '-' }}<br>
                                {{ __('subscriptions.phone') }} {{ $subscription->clinic ? $subscription->clinic->doctor_phone : '-' }}<br>
                                {{ __('subscriptions.specialty') }} {{ $subscription->clinic && $subscription->clinic->specialty ? $subscription->clinic->specialty->name : '-' }}
                            </address>
                        </div>
                        <div class="col-4">
                            <b>{{ __('subscriptions.invoice_number') }} #INV-{{ str_pad($subscription->id, 5, '0', STR_PAD_LEFT) }}</b><br>
                            @if($subscription->isAddon())
                                <b>{{ __('subscriptions.addon_feature') }}:</b> {{ $subscription->feature ? $subscription->feature->name : '-' }}<br>
                                <b>{{ __('subscriptions.invoice_period') }}</b> {{ $subscription->starts_at ? $subscription->starts_at->format('Y-m-d') : '-' }} ({{ $subscription->ends_at ? $subscription->ends_at->format('Y-m-d') : __('subscriptions.permanent') }})<br>
                            @else
                                <b>{{ __('subscriptions.package') }}:</b> {{ $subscription->package ? $subscription->package->name : '-' }}<br>
                                <b>{{ __('subscriptions.invoice_period') }}</b> {{ $subscription->starts_at ? $subscription->starts_at->format('Y-m-d') : '-' }} {{ __('subscriptions.to') }} {{ $subscription->ends_at ? $subscription->ends_at->format('Y-m-d') : '-' }}<br>
                            @endif
                            <b>{{ __('subscriptions.invoice_status') }}</b>
                            <span class="badge {{ $subscription->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">
                                {{ in_array($subscription->payment_status, ['paid', 'pending', 'failed', 'refunded', 'partially_refunded', 'refund_verifying'], true) ? __('subscriptions.' . $subscription->payment_status) : $subscription->payment_status }}
                            </span>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('subscriptions.item_service') }}</th>
                                        <th>{{ __('subscriptions.billing_cycle') }}</th>
                                        <th>{{ __('subscriptions.months_count') }}</th>
                                        <th>{{ __('subscriptions.amount') }}</th>
                                        <th>{{ __('subscriptions.gross_amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            @if($subscription->isAddon())
                                                <strong>{{ __('subscriptions.addon_feature_item', ['feature' => $subscription->feature ? $subscription->feature->name : '-']) }}</strong>
                                                <p class="text-muted small mb-0">{{ __('subscriptions.addon_feature_desc') }}</p>
                                            @else
                                                <strong>{{ __('subscriptions.package_subscription_item', ['package' => $subscription->package ? $subscription->package->name : '-']) }}</strong>
                                                <p class="text-muted small mb-0">{{ __('subscriptions.package_subscription_desc') }}</p>
                                            @endif
                                        </td>
                                        <td>
                                            @if($subscription->isAddon())
                                                {{ __('subscriptions.one_time') }}
                                            @elseif($subscription->billing_cycle === 'yearly')
                                                {{ __('subscriptions.yearly') }}
                                            @else
                                                {{ __('subscriptions.monthly') }}
                                            @endif
                                        </td>
                                        <td>
                                            @if($subscription->isAddon())
                                                {{ __('subscriptions.one_time') }}
                                            @else
                                                {{ $subscription->months_count }} {{ $subscription->months_count > 1 ? __('subscriptions.months_plural') : __('subscriptions.month_singular') }}
                                            @endif
                                        </td>
                                        <td>{{ number_format($subscription->amount, 2) }} {{ __('clinics.egp') }}</td>
                                        <td><strong>{{ number_format($subscription->gross_amount > 0 ? $subscription->gross_amount : ($subscription->isAddon() ? $subscription->amount : $subscription->amount * $subscription->months_count), 2) }}</strong> {{ __('clinics.egp') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <p class="lead">{{ __('subscriptions.invoice_terms_notes') }}</p>
                            <p class="text-muted well well-sm shadow-none font-size-12" style="margin-top: 10px;">
                                {{ __('subscriptions.invoice_terms_body') }}
                            </p>
                        </div>
                        <div class="col-6">
                            <p class="lead">{{ __('subscriptions.financial_summary') }}</p>
                            <div class="table-responsive">
                                <table class="table">
                                    <tbody>
                                        <tr>
                                            <th style="width:50%">{{ __('subscriptions.gross_amount') }}:</th>
                                            <td>{{ number_format($subscription->gross_amount > 0 ? $subscription->gross_amount : ($subscription->isAddon() ? $subscription->amount : $subscription->amount * $subscription->months_count), 2) }} {{ __('clinics.egp') }}</td>
                                        </tr>
                                        <tr>
                                            <th>{{ __('subscriptions.applied_discount') }}</th>
                                            <td class="text-danger">- {{ number_format($subscription->discount_amount, 2) }} {{ __('clinics.egp') }} {{ $subscription->discount_percent > 0 ? '('.$subscription->discount_percent.'%)' : '' }}</td>
                                        </tr>
                                        <tr>
                                            <th>{{ __('subscriptions.net_due') }}</th>
                                            <td class="font-weight-bold text-success" style="font-size: 18px;">{{ number_format(($subscription->net_amount > 0 || $subscription->discount_amount > 0 || $subscription->discount_percent > 0) ? $subscription->net_amount : $subscription->amount, 2) }} {{ __('clinics.egp') }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="row d-print-none mt-4">
                        <div class="col-12 {{ $endAlign }}">
                            <a class="btn btn-primary font-weight-bold" href="#" data-on-click="window.print(); return false"><i class="fa fa-print"></i> {{ __('subscriptions.print_invoice') }}</a>
                            @adminRoute('admin.subscriptions.index')<a class="btn btn-secondary" href="{{ route('admin.subscriptions.index') }}"><i class="fa {{ $backArrow }}"></i> {{ __('subscriptions.back_to_invoices') }}</a>@endadminRoute
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
