@extends('layouts.clinic.app')

@section('title', __('طرق الدفع'))

@section('content')
@php $onlinePaymentsEnabled = $currentClinic->hasFeature('online-payments'); @endphp
<div class="app-title">
    <div>
        <h1><i class="fa fa-credit-card"></i> {{ __('طرق الدفع المتاحة للمرضى') }}</h1>
    </div>
</div>

@if(!$onlinePaymentsEnabled)
    <div class="alert alert-warning">
        <i class="fa fa-lock"></i>
        <strong>{{ __('بوابة الدفع الإلكتروني (Paymob) مقفلة:') }}</strong>
        {{ __('ميزة online-payments غير مفعلة لهذه العيادة حالياً. يظل الدفع نقداً عند الوصول متاحاً ويعمل بشكل طبيعي.') }}
    </div>
@endif

<div class="tile">
    <form action="{{ route('clinic.payment-methods.save') }}" method="POST">
        @csrf
        <div class="form-group border-bottom pb-3">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="cashOnArrival" name="cash_on_arrival_enabled" value="1" @checked(!empty($data['cash_on_arrival_enabled']))>
                <label class="custom-control-label font-weight-bold" for="cashOnArrival">{{ __('الدفع نقداً في العيادة (Cash on Arrival)') }}</label>
            </div>
        </div>

        <div class="form-group border-bottom pb-3 {{ !$onlinePaymentsEnabled ? 'opacity-50' : '' }}">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="cardEnabled" name="card_enabled" value="1"
                       @checked($onlinePaymentsEnabled && !empty($data['card_enabled']))
                       @disabled(!$onlinePaymentsEnabled)>
                <label class="custom-control-label font-weight-bold" for="cardEnabled">
                    {{ __('البطاقات البنكية (Visa / Mastercard عبر Paymob)') }}
                    @if(!$onlinePaymentsEnabled)<span class="badge badge-secondary ml-1">{{ __('مقفول') }}</span>@endif
                </label>
            </div>
        </div>

        <div class="form-group border-bottom pb-3 {{ !$onlinePaymentsEnabled ? 'opacity-50' : '' }}">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="walletEnabled" name="vodafone_cash_enabled" value="1"
                       @checked($onlinePaymentsEnabled && !empty($data['vodafone_cash_enabled']))
                       @disabled(!$onlinePaymentsEnabled)>
                <label class="custom-control-label font-weight-bold" for="walletEnabled">
                    {{ __('المحافظ الإلكترونية (Vodafone Cash / المحافظ عبر Paymob)') }}
                    @if(!$onlinePaymentsEnabled)<span class="badge badge-secondary ml-1">{{ __('مقفول') }}</span>@endif
                </label>
            </div>
        </div>

        <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-save"></i> {{ __('حفظ طرق الدفع') }}</button>
    </form>
</div>
@endsection
