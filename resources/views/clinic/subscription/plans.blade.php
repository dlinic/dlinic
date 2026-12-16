@extends('layouts.clinic.app')

@section('title', __('الباقات والميزات الإضافية'))

@section('content')
@php $paymentMethods = $data['payment_methods'] ?? []; @endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-cubes"></i> {{ __('الباقات المتاحة والميزات الإضافية') }}</h1>
    </div>
    <a href="{{ route('clinic.subscription') }}" class="btn btn-sm btn-secondary">{{ __('رجوع للاشتراك') }}</a>
</div>

<div class="tile mb-4">
    <h4 class="tile-title">{{ __('الباقات التجارية') }}</h4>
    <div class="row">
        @foreach(($data['packages'] ?? []) as $pkg)
            <div class="col-md-4 mb-3">
                <div class="card h-100 {{ !empty($pkg['is_current']) ? 'border-primary' : '' }}">
                    <div class="card-body d-flex flex-column">
                        <h5 class="font-weight-bold">
                            {{ $pkg['name'] }}
                            @if(!empty($pkg['is_current']))<span class="badge badge-primary">{{ __('الحالية') }}</span>@endif
                        </h5>
                        <h4 class="clinic-primary-text font-weight-bold mb-2">{{ number_format((float) $pkg['price'], 2) }} <small>{{ __('ج.م') }}</small></h4>
                        <p class="small text-muted">{{ $pkg['description'] ?? '' }}</p>
                        <ul class="list-unstyled small flex-grow-1">
                            @foreach(($pkg['features'] ?? []) as $f)
                                <li><i class="fa fa-check text-success"></i> {{ $f['name'] }}</li>
                            @endforeach
                        </ul>
                        @if(empty($pkg['is_current']) && count($paymentMethods) > 0 && $pkg['price'] > 0)
                            <form action="{{ route('clinic.subscription.plans.checkout') }}" method="POST" class="mt-2">
                                @csrf
                                <input type="hidden" name="checkout_type" value="package">
                                <input type="hidden" name="package_id" value="{{ $pkg['id'] }}">
                                <input type="hidden" name="months_count" value="1">
                                <input type="hidden" name="activation_mode" value="after_current">
                                <input type="hidden" name="payment_method" value="{{ $paymentMethods[0]['id'] ?? 'card' }}">
                                <button type="submit" class="btn btn-sm btn-clinic-primary btn-block">{{ __('الاشتراك في الباقة') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="tile">
    <h4 class="tile-title">{{ __('الميزات الإضافية (Add-ons)') }}</h4>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>{{ __('الميزة') }}</th>
                    <th>{{ __('السعر') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('الإجراء') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach(($data['features'] ?? []) as $feat)
                    <tr>
                        <td>
                            <strong>{{ $feat['name'] }}</strong>
                            <div class="small text-muted">{{ $feat['description'] ?? '' }}</div>
                        </td>
                        <td>{{ number_format((float) $feat['price'], 2) }} {{ __('ج.م') }}</td>
                        <td>
                            <span class="badge {{ !empty($feat['is_enabled']) ? 'badge-success' : 'badge-secondary' }}">
                                {{ !empty($feat['is_enabled']) ? __('مفعّلة') : __('غير مفعّلة') }}
                            </span>
                        </td>
                        <td>
                            @if(!empty($feat['can_purchase']) && count($paymentMethods) > 0)
                                <form action="{{ route('clinic.subscription.plans.checkout') }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="checkout_type" value="feature">
                                    <input type="hidden" name="feature_id" value="{{ $feat['id'] }}">
                                    <input type="hidden" name="months_count" value="1">
                                    <input type="hidden" name="payment_method" value="{{ $paymentMethods[0]['id'] ?? 'card' }}">
                                    <button type="submit" class="btn btn-xs btn-clinic-primary">{{ __('تفعيل وشراء') }}</button>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
