@extends('layouts.admin.app')

@section('title')
{{ __('payment_gateways.page_title') }}
@endsection

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-university"></i> {{ __('payment_gateways.header_title') }}</h1>
        <p class="text-muted mb-0">{{ __('payment_gateways.header_subtitle') }}</p>
    </div>
    <ul class="app-breadcrumb breadcrumb side">
        <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('payment_gateways.breadcrumb_home') }}</a>@endadminRoute</li>
        <li class="breadcrumb-item">@adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}">{{ __('payment_gateways.breadcrumb_subscriptions') }}</a>@endadminRoute</li>
        <li class="breadcrumb-item active"><a href="#">{{ __('payment_gateways.breadcrumb_platform_gateway') }}</a></li>
    </ul>
</div>

<!-- Status Summary Row -->
<div class="row mb-4" data-admin-kpi-grid>
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="tile p-3 mb-0 border-left border-primary" data-admin-kpi-real style="border-left-width: 4px !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-1 font-weight-bold">{{ __('payment_gateways.gateway_status') }}</h6>
                    <h4 class="mb-0">
                        @if($gateway->is_active)
                            <span class="badge badge-success px-2 py-1"><i class="fa fa-check-circle"></i> {{ __('payment_gateways.status_active') }}</span>
                        @else
                            <span class="badge badge-danger px-2 py-1"><i class="fa fa-times-circle"></i> {{ __('payment_gateways.status_inactive') }}</span>
                        @endif
                    </h4>
                </div>
                <div class="text-primary display-4"><i class="fa fa-toggle-on"></i></div>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="compact" />
    </div>
    <div class="col-md-4 mb-3 mb-md-0">
        <div class="tile p-3 mb-0 border-left border-warning" data-admin-kpi-real style="border-left-width: 4px !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-1 font-weight-bold">{{ __('payment_gateways.mode_label') }}</h6>
                    <h4 class="mb-0">
                        @if($gateway->mode === 'live')
                            <span class="badge badge-danger px-2 py-1"><i class="fa fa-bolt"></i> {{ __('payment_gateways.mode_live') }}</span>
                        @else
                            <span class="badge badge-warning text-dark px-2 py-1"><i class="fa fa-flask"></i> {{ __('payment_gateways.mode_test') }}</span>
                        @endif
                    </h4>
                </div>
                <div class="text-warning display-4"><i class="fa fa-vial"></i></div>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="compact" />
    </div>
    <div class="col-md-4">
        <div class="tile p-3 mb-0 border-left border-info" data-admin-kpi-real style="border-left-width: 4px !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted mb-1 font-weight-bold">{{ __('payment_gateways.processor_label') }}</h6>
                    <h4 class="mb-0 text-dark font-weight-bold">Paymob Accept (EGP)</h4>
                </div>
                <div class="text-info display-4"><i class="fa fa-credit-card"></i></div>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="compact" />
    </div>
</div>

<div class="row">
    <!-- Main Form Column -->
    <div class="col-lg-8">
        <div class="tile">
            <h3 class="tile-title border-bottom pb-2">
                <i class="fa fa-cogs text-primary"></i> {{ __('payment_gateways.credentials_section_title') }}
            </h3>

            @adminRoute('admin.platform-payment.update')<form action="{{ route('admin.platform-payment.update') }}" method="POST">
                @csrf

                <!-- Active Toggle & Mode -->
                <div class="form-row mb-3 bg-light p-3 rounded">
                    <div class="col-md-6 d-flex align-items-center">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $gateway->is_active))>
                            <label class="custom-control-label font-weight-bold" for="is_active">{{ __('payment_gateways.enable_online_payments') }}</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="font-weight-bold small mb-1">{{ __('payment_gateways.environment_label') }}</label>
                        <select name="mode" class="form-control form-control-sm">
                            <option value="test" @selected(old('mode', $gateway->mode) === 'test')>{{ __('payment_gateways.env_test') }}</option>
                            <option value="live" @selected(old('mode', $gateway->mode) === 'live')>{{ __('payment_gateways.env_live') }}</option>
                        </select>
                    </div>
                </div>

                <!-- API Key -->
                <div class="form-group">
                    <label class="font-weight-bold" for="platform_api_key">
                        {{ __('payment_gateways.api_key_label') }}
                        @if(!$hasApiKey)
                            <span class="text-danger">*</span>
                            <span class="badge badge-secondary mx-1">{{ __('payment_gateways.secret_not_configured_badge') }}</span>
                        @else
                            <span class="badge badge-success mx-1"><i class="fa fa-lock"></i> {{ __('payment_gateways.secret_configured_badge', ['masked' => $maskedApiKey]) }}</span>
                        @endif
                    </label>
                    <div class="input-group">
                        <input
                            type="password"
                            class="form-control font-mono @error('api_key') is-invalid @enderror"
                            id="platform_api_key"
                            name="api_key"
                            value=""
                            autocomplete="new-password"
                            placeholder="{{ $hasApiKey ? __('payment_gateways.secret_keep_existing_placeholder', ['masked' => $maskedApiKey]) : 'ZXlKaGJHY2lPaUpJVXpVe...' }}"
                            dir="ltr"
                        >
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" onclick="toggleSecretVisibility('platform_api_key', this)">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    @error('api_key')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    @if($hasApiKey)
                        <small class="form-text text-info">{{ __('payment_gateways.leave_blank_to_keep') }}</small>
                    @endif
                    <small class="form-text text-muted">{{ __('payment_gateways.api_key_desc') }}</small>
                </div>

                <div class="form-row">
                    <!-- Integration ID (Card) -->
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold" for="integration_id_card">
                            {{ __('payment_gateways.integration_id_card_label') }} <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control font-mono" id="integration_id_card" name="integration_id_card" value="{{ old('integration_id_card', $gateway->integration_id_card) }}" placeholder="{{ __('payment_gateways.integration_id_placeholder') }}" required dir="ltr">
                        <small class="form-text text-muted">{{ __('payment_gateways.integration_id_card_desc') }}</small>
                    </div>

                    <!-- Integration ID (Wallet) -->
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold" for="integration_id_wallet">
                            {{ __('payment_gateways.integration_id_wallet_label') }}
                        </label>
                        <input type="text" class="form-control font-mono" id="integration_id_wallet" name="integration_id_wallet" value="{{ old('integration_id_wallet', $gateway->integration_id_wallet) }}" placeholder="{{ __('payment_gateways.integration_id_placeholder') }}" dir="ltr">
                        <small class="form-text text-muted">{{ __('payment_gateways.integration_id_wallet_desc') }}</small>
                    </div>
                </div>

                <!-- HMAC Secret -->
                <div class="form-group">
                    <label class="font-weight-bold" for="platform_hmac_secret">
                        {{ __('payment_gateways.hmac_secret_label') }}
                        @if(!$hasHmacSecret)
                            <span class="text-danger">*</span>
                            <span class="badge badge-secondary mx-1">{{ __('payment_gateways.secret_not_configured_badge') }}</span>
                        @else
                            <span class="badge badge-success mx-1"><i class="fa fa-lock"></i> {{ __('payment_gateways.secret_configured_badge', ['masked' => $maskedHmacSecret]) }}</span>
                        @endif
                    </label>
                    <div class="input-group">
                        <input
                            type="password"
                            class="form-control font-mono @error('hmac_secret') is-invalid @enderror"
                            id="platform_hmac_secret"
                            name="hmac_secret"
                            value=""
                            autocomplete="new-password"
                            placeholder="{{ $hasHmacSecret ? __('payment_gateways.secret_keep_existing_placeholder', ['masked' => $maskedHmacSecret]) : '0BC3F8A597FF431458A184DF5F0ADE02' }}"
                            dir="ltr"
                        >
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" onclick="toggleSecretVisibility('platform_hmac_secret', this)">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    @error('hmac_secret')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    @if($hasHmacSecret)
                        <small class="form-text text-info">{{ __('payment_gateways.leave_blank_to_keep') }}</small>
                    @endif
                    <small class="form-text text-muted">{{ __('payment_gateways.hmac_secret_desc') }}</small>
                </div>

                <div class="form-row">
                    <!-- Currency -->
                    <div class="form-group col-md-6">
                        <label class="font-weight-bold" for="currency">{{ __('payment_gateways.currency_label') }}</label>
                        <select name="currency" id="currency" class="form-control">
                            <option value="EGP" @selected(old('currency', $gateway->currency) === 'EGP')>{{ __('payment_gateways.currency_egp') }}</option>
                            <option value="USD" @selected(old('currency', $gateway->currency) === 'USD')>{{ __('payment_gateways.currency_usd') }}</option>
                            <option value="SAR" @selected(old('currency', $gateway->currency) === 'SAR')>{{ __('payment_gateways.currency_sar') }}</option>
                        </select>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-4">
                    <button type="submit" class="btn btn-primary font-weight-bold px-4">
                        <i class="fa fa-save"></i> {{ __('payment_gateways.save_settings') }}
                    </button>

                    @adminRoute('admin.platform-payment.test')<button type="button" id="btn-test-platform-connection" class="btn btn-outline-info font-weight-bold">
                        <i class="fa fa-bolt"></i> {{ __('payment_gateways.test_connection') }}
                    </button>@endadminRoute
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Instructions & Webhook Column -->
    <div class="col-lg-4">
        <!-- Webhook Integration Card -->
        <div class="tile border-left border-success" style="border-left-width: 4px !important;">
            <h4 class="tile-title text-success mb-2">
                <i class="fa fa-link"></i> {{ __('payment_gateways.webhook_title') }}
            </h4>
            <p class="small text-muted mb-2">
                {{ __('payment_gateways.webhook_desc') }}
            </p>
            <div class="input-group mb-3">
                <input type="text" id="platform-webhook-url" class="form-control form-control-sm font-mono text-left" readonly value="{{ $webhookUrl }}" dir="ltr">
                <div class="input-group-append">
                    <button class="btn btn-sm btn-dark" type="button" onclick="navigator.clipboard.writeText($('#platform-webhook-url').val()); if (typeof toastr !== 'undefined') toastr.success('{{ __('payment_gateways.webhook_copied') }}');">
                        <i class="fa fa-copy"></i> {{ __('payment_gateways.copy') }}
                    </button>
                </div>
            </div>
            <div class="alert alert-warning py-2 small mb-0">
                <i class="fa fa-shield"></i> {{ __('payment_gateways.hmac_security_note') }}
            </div>
        </div>

        <!-- Architectural Overview Card -->
        <div class="tile bg-light">
            <h5 class="tile-title text-dark mb-2">
                <i class="fa fa-info-circle text-primary"></i> {{ __('payment_gateways.money_flow_title') }}
            </h5>
            <div class="small text-secondary">
                <div class="p-2 mb-2 bg-white rounded border">
                    <strong class="text-primary d-block mb-1">{{ __('payment_gateways.b2b_title') }}</strong>
                    {{ __('payment_gateways.b2b_desc') }}
                </div>
                <div class="p-2 bg-white rounded border">
                    <strong class="text-success d-block mb-1">{{ __('payment_gateways.b2c_title') }}</strong>
                    {{ __('payment_gateways.b2c_desc') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    function toggleSecretVisibility(inputId, btn) {
        var input = document.getElementById(inputId);
        var icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    $(document).ready(function() {
        $('#btn-test-platform-connection').on('click', function() {
            var btn = $(this);
            var apiKey = $('#platform_api_key').val();
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> {{ __('payment_gateways.testing_connection') }}');

            $.ajax({
                url: "{{ route('admin.platform-payment.test') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    api_key: apiKey
                },
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fa fa-bolt"></i> {{ __('payment_gateways.test_connection') }}');
                    if (res.success) {
                        if (typeof toastr !== "undefined") toastr.success(res.message);
                    } else {
                        if (typeof toastr !== "undefined") toastr.warning(res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa fa-bolt"></i> {{ __('payment_gateways.test_connection') }}');
                    var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : "{{ __('payment_gateways.connection_error') }}";
                    if (typeof toastr !== "undefined") toastr.error(msg);
                }
            });
        });
    });
</script>
@endpush
