@extends('layouts.admin.app')

@section('title', __('admin.clinic_gateways.title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-credit-card"></i> {{ __('admin.clinic_gateways.header') }}</h1>
            <p>{{ __('admin.clinic_gateways.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.clinic_gateways.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.clinic_gateways.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Statistics Row -->
    <div class="row" data-admin-kpi-grid>
        <div class="col-12 col-sm-6 col-xl-3 mb-4">
            <div class="widget-small primary coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-hospital-o fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.clinic_gateways.total_clinics') }}</h4>
                    <p><b>{{ number_format($totalClinics) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-12 col-sm-6 col-xl-3 mb-4">
            <div class="widget-small success coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-check-circle fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.clinic_gateways.active_gateways') }}</h4>
                    <p><b>{{ number_format($activeGateways) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-12 col-sm-6 col-xl-3 mb-4">
            <div class="widget-small info coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-credit-card-alt fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.clinic_gateways.paymob_active_accounts') }}</h4>
                    <p><b>{{ number_format($paymobSubAccounts) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-12 col-sm-6 col-xl-3 mb-4">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-exclamation-triangle fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.clinic_gateways.unconfigured_clinics') }}</h4>
                    <p><b>{{ number_format($unconfiguredCount) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <!-- Filters and Table Container -->
    <div class="tile">
        @adminRoute('admin.clinic-payment-gateways.index')<form method="GET" action="{{ route('admin.clinic-payment-gateways.index') }}" class="row mb-4">
            <div class="col-12 col-md-6 col-xl-4 mb-2">
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="{{ __('admin.clinic_gateways.search_placeholder') }}">
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-xl-3 mb-2">
                <select name="gateway" class="form-control">
                    <option value="">{{ __('admin.clinic_gateways.all_paymob_settings') }}</option>
                    <option value="paymob" @selected($gatewayFilter === 'paymob')>{{ __('admin.clinic_gateways.paymob_egypt') }}</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-xl-3 mb-2">
                <select name="status" class="form-control">
                    <option value="">{{ __('admin.clinic_gateways.all_statuses') }}</option>
                    <option value="active" @selected($statusFilter === 'active')>{{ __('admin.clinic_gateways.status_active') }}</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>{{ __('admin.clinic_gateways.status_inactive') }}</option>
                    <option value="not_configured" @selected($statusFilter === 'not_configured')>{{ __('admin.clinic_gateways.status_not_configured') }}</option>
                </select>
            </div>
            <div class="col-12 col-xl-2 mb-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa fa-filter"></i> {{ __('admin.clinic_gateways.filter_btn') }}</button>
                @if($search || $gatewayFilter || $statusFilter)
                    @adminRoute('admin.clinic-payment-gateways.index')<a href="{{ route('admin.clinic-payment-gateways.index') }}" data-admin-skeleton-trigger class="btn btn-secondary"><i class="fa fa-times"></i></a>@endadminRoute
                @endif
            </div>
        </form>@endadminRoute

        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>{{ __('admin.clinic_gateways.col_clinic_doctor') }}</th>
                        <th>{{ __('admin.clinic_gateways.col_package_feature') }}</th>
                        <th>{{ __('admin.clinic_gateways.col_gateway') }}</th>
                        <th>{{ __('admin.clinic_gateways.col_config_status') }}</th>
                        <th>{{ __('admin.clinic_gateways.col_currency') }}</th>
                        <th>{{ __('admin.clinic_gateways.col_live_test') }}</th>
                        <th style="width: 130px;">{{ __('admin.clinic_gateways.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clinics as $clinic)
                        @php
                            $gateways = $clinic->paymentGateways ?? collect();
                            $gateway = $clinic->getAttribute('overview_primary_gateway');
                            if (! array_key_exists('overview_is_configured', $clinic->getAttributes())) {
                                $gateway = $gateways->first(fn ($gw) => $gw->is_active && $gw->isConfigured())
                                    ?? $gateways->first(fn ($gw) => $gw->is_active)
                                    ?? $gateways->first(fn ($gw) => $gw->isConfigured())
                                    ?? $gateways->first();
                                $isConfigured = $gateway && $gateway->isConfigured();
                                $activeDoctorsCount = $gateways->where('is_active', true)->count();
                                $totalDoctorsGatewaysCount = $gateways->count();
                            } else {
                                $isConfigured = (bool) $clinic->getAttribute('overview_is_configured');
                                $activeDoctorsCount = (int) $clinic->getAttribute('overview_active_doctors_count');
                                $totalDoctorsGatewaysCount = (int) $clinic->getAttribute('overview_total_gateways_count');
                            }
                            $hasFeature = isset($clinic->has_online_payments)
                                ? (bool) $clinic->has_online_payments
                                : $clinic->hasFeature('online-payments');
                            $isActive = $activeDoctorsCount > 0;
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration + ($clinics->currentPage() - 1) * $clinics->perPage() }}</td>
                            <td>
                                <b>{{ $clinic->name }}</b>
                                <div class="text-muted small">
                                    <i class="fa fa-user-md"></i> {{ $clinic->doctor_name }} ({{ $clinic->doctor_phone }})
                                </div>
                            </td>
                            <td>
                                @if($hasFeature)
                                    <span class="badge badge-success"><i class="fa fa-check"></i> {{ __('admin.clinic_gateways.feature_enabled') }}</span>
                                @else
                                    <span class="badge badge-secondary"><i class="fa fa-ban"></i> {{ __('admin.clinic_gateways.feature_disabled') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($gateway)
                                    <span class="badge badge-primary"><i class="fa fa-credit-card"></i> Paymob</span>
                                @else
                                    <span class="text-muted small">{{ __('admin.clinic_gateways.not_linked') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($isConfigured && $isActive)
                                    <span class="badge badge-success"><i class="fa fa-check-circle"></i> {{ __('admin.clinic_gateways.ready_active') }}</span>
                                @elseif($isActive)
                                    <span class="badge badge-success"><i class="fa fa-check-circle"></i> {{ __('admin.clinic_gateways.active_badge') }}</span>
                                @elseif($isConfigured && !$isActive)
                                    <span class="badge badge-warning"><i class="fa fa-pause-circle"></i> {{ __('admin.clinic_gateways.complete_disabled') }}</span>
                                @elseif($gateway && !$isConfigured)
                                    <span class="badge badge-danger"><i class="fa fa-exclamation-circle"></i> {{ __('admin.clinic_gateways.incomplete_data') }}</span>
                                @else
                                    <span class="badge badge-light border">{{ __('admin.clinic_gateways.not_entered') }}</span>
                                @endif
                                @if($totalDoctorsGatewaysCount > 1)
                                    <div class="text-muted small mt-1">{{ __('admin.clinic_gateways.active_accounts_ratio', ['active' => $activeDoctorsCount, 'total' => $totalDoctorsGatewaysCount]) }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-light border font-weight-bold">
                                    {{ $gateway?->currency ?: 'EGP' }}
                                </span>
                            </td>
                            <td>
                                <span class="text-muted small">{{ __('admin.clinic_gateways.test_in_settings_hint') }}</span>
                            </td>
                            <td>
                                @adminRoute('admin.clinics.show')<a href="{{ route('admin.clinics.show', $clinic) }}#payment-gateway"
                                   class="btn btn-sm btn-primary"
                                   title="{{ __('admin.clinic_gateways.configure_tooltip') }}">
                                    <i class="fa fa-cog"></i> {{ __('admin.clinic_gateways.configure_btn') }}
                                </a>@endadminRoute
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="fa fa-info-circle fa-2x mb-2 d-block"></i>
                                {{ __('admin.clinic_gateways.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <x-admin.table-skeleton :rows="6" :cols="8" />
            </table>
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $clinics->links() }}
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.test-gateway-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                var testUrl = this.getAttribute('data-url');
                var gateway = this.getAttribute('data-gateway') || 'paymob';
                var originalHtml = this.innerHTML;

                this.disabled = true;
                this.innerHTML = '<i class="fa fa-spinner fa-spin"></i> ' + @json(__('admin.clinic_gateways.testing_js'));

                var self = this;
                fetch(testUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ gateway_name: gateway })
                })
                .then(function (response) { return response.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        toastr.success(res.message || @json(__('admin.clinic_gateways.test_success_js')));
                    } else {
                        toastr.error(res.message || @json(__('admin.clinic_gateways.test_failed_js')));
                    }
                })
                .catch(function (err) {
                    toastr.error(@json(__('admin.clinic_gateways.test_error_js')));
                })
                .finally(function () {
                    self.disabled = false;
                    self.innerHTML = originalHtml;
                });
            });
        });
    });
</script>
@endpush
