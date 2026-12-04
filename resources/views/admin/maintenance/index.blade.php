@extends('layouts.admin.app')

@section('title', __('admin.maintenance.title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-wrench"></i> {{ __('admin.maintenance.header') }}</h1>
            <p>{{ __('admin.maintenance.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.maintenance.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.maintenance.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Status Banner -->
    @if($isMaintenanceMode)
        <div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4">
            <i class="fa fa-exclamation-triangle fa-2x mr-3 text-danger"></i>
            <div>
                <h5 class="alert-heading font-weight-bold mb-1">{{ __('admin.maintenance.active_banner_title') }}</h5>
                <p class="mb-0">{{ __('admin.maintenance.active_banner_desc') }}</p>
            </div>
        </div>
    @else
        <div class="alert alert-success shadow-sm border-0 d-flex align-items-center mb-4">
            <i class="fa fa-check-circle fa-2x mr-3 text-success"></i>
            <div>
                <h5 class="alert-heading font-weight-bold mb-1">{{ __('admin.maintenance.normal_banner_title') }}</h5>
                <p class="mb-0">{{ __('admin.maintenance.normal_banner_desc') }}</p>
            </div>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-sliders"></i> {{ __('admin.maintenance.panel_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.maintenance.update')<form method="POST" action="{{ route('admin.maintenance.update') }}">
                        @csrf

                        <!-- Master Toggle -->
                        <div class="card p-3 mb-4 {{ $isMaintenanceMode ? 'border-danger bg-light' : 'border-success' }}">
                            <div class="custom-control custom-switch custom-switch-lg">
                                <input type="hidden" name="mobile_maintenance_mode" value="0">
                                <input type="checkbox" class="custom-control-input" id="maintenanceSwitch" name="mobile_maintenance_mode" value="1" @checked(old('mobile_maintenance_mode', $isMaintenanceMode))>
                                <label class="custom-control-label font-weight-bold text-dark" for="maintenanceSwitch" style="font-size: 16px; cursor: pointer;">
                                    {{ __('admin.maintenance.switch_label') }}
                                </label>
                            </div>
                            <small class="text-muted mt-2 d-block">{{ __('admin.maintenance.switch_hint') }}</small>
                        </div>

                        <!-- Maintenance Message -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.maintenance.message_label') }} <span class="text-danger">*</span></label>
                            <textarea name="mobile_maintenance_message" rows="3" class="form-control" required>{{ old('mobile_maintenance_message', $message) }}</textarea>
                            <small class="form-text text-muted">{{ __('admin.maintenance.message_hint') }}</small>
                        </div>

                        <!-- Expected End Time -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.maintenance.eta_label') }}</label>
                            <input type="text" name="mobile_maintenance_end_time" class="form-control" placeholder="{{ __('admin.maintenance.eta_placeholder') }}" value="{{ old('mobile_maintenance_end_time', $endTime) }}">
                        </div>

                        <!-- Scheduled Auto-Expiry Timestamp -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.maintenance.ends_at_label', [], 'ar') !== 'admin.maintenance.ends_at_label' ? __('admin.maintenance.ends_at_label') : 'وقت الانتهاء التلقائي (اختياري)' }}</label>
                            <input type="datetime-local" name="mobile_maintenance_ends_at" class="form-control" value="{{ old('mobile_maintenance_ends_at', !empty($endsAt) ? \Carbon\Carbon::parse($endsAt)->format('Y-m-d\TH:i') : '') }}" dir="ltr">
                        </div>

                        <hr class="my-4">

                        <!-- Tech Team Bypass Rules -->
                        <h4 class="text-primary mb-3"><i class="fa fa-user-secret"></i> {{ __('admin.maintenance.bypass_section_title') }}</h4>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.maintenance.bypass_ips_label') }}</label>
                            <input type="text" name="mobile_maintenance_bypass_ips" class="form-control" placeholder="{{ __('admin.maintenance.bypass_ips_placeholder') }}" value="{{ old('mobile_maintenance_bypass_ips', $bypassIps) }}" dir="ltr">
                            <small class="form-text text-muted">{{ __('admin.maintenance.bypass_ips_hint') }}</small>
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.maintenance.bypass_key_label') }}</label>
                            <div class="input-group" dir="ltr">
                                <input type="text" id="mobileMaintenanceBypassKey" name="mobile_maintenance_bypass_key" class="form-control @error('mobile_maintenance_bypass_key') is-invalid @enderror" placeholder="{{ $hasBypassKey ? __('admin.maintenance.bypass_key_configured', ['masked' => $maskedBypassKey]) : __('admin.maintenance.bypass_key_placeholder') }}" value="{{ old('mobile_maintenance_bypass_key') }}" autocomplete="off">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" onclick="const arr = new Uint8Array(16); window.crypto.getRandomValues(arr); document.getElementById('mobileMaintenanceBypassKey').value = Array.from(arr, b => b.toString(16).padStart(2, '0')).join('');">
                                        {{ __('admin.maintenance.generate_key_btn') }}
                                    </button>
                                </div>
                            </div>
                            @error('mobile_maintenance_bypass_key')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                            @if($hasBypassKey)
                                <input type="hidden" name="keep_existing_bypass_key" value="1">
                                <div class="form-check mt-2">
                                    <input type="checkbox" class="form-check-input" id="clearBypassKey" name="clear_bypass_key" value="1" @checked(old('clear_bypass_key'))>
                                    <label class="form-check-label" for="clearBypassKey">{{ __('admin.maintenance.bypass_key_clear') }}</label>
                                </div>
                            @endif
                            <small class="form-text text-muted">{!! __('admin.maintenance.bypass_key_hint') !!}</small>
                        </div>

                        <div class="tile-footer d-flex justify-content-between pt-3">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> {{ __('admin.maintenance.save_apply_btn') }}</button>
                            @adminRoute('admin.dashboard')<a class="btn btn-secondary" href="{{ route('admin.dashboard') }}"><i class="fa fa-arrow-left"></i> {{ __('admin.maintenance.cancel_back_btn') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
            @if($canManageTelescopeRetention)
                @php($retentionConflict = $errors->has('telescope_retention_revision'))
                <div class="tile" id="telescope-retention-settings">
                    <h3 class="tile-title"><i class="fa fa-database"></i> {{ __('admin.maintenance.telescope_title') }}</h3>
                    <div class="tile-body">
                        @if($telescopeRetentionUnavailable)
                            <div class="alert alert-warning">{{ __('admin.maintenance.telescope_unavailable') }}</div>
                        @else
                        <p class="text-muted">{{ __('admin.maintenance.telescope_description') }}</p>
                        <form method="POST" action="{{ route('admin.maintenance.telescope-retention.update') }}">
                            @csrf
                            <input type="hidden" name="telescope_retention_revision" value="{{ $telescopeRetentionRevision }}">
                            @error('telescope_retention_revision')<div class="alert alert-warning">{{ $message }}</div>@enderror
                            <input type="hidden" name="telescope_retention_enabled" value="0">
                            <div class="custom-control custom-switch mb-3">
                                <input type="checkbox" class="custom-control-input" id="telescopeRetentionEnabled" name="telescope_retention_enabled" value="1" @checked($retentionConflict ? $telescopeRetention['enabled'] : old('telescope_retention_enabled', $telescopeRetention['enabled']))>
                                <label class="custom-control-label font-weight-bold" for="telescopeRetentionEnabled">{{ __('admin.maintenance.telescope_enabled') }}</label>
                            </div>
                            @error('telescope_retention_enabled')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                            <div class="form-group">
                                <label class="font-weight-bold" for="telescopeRetentionDays">{{ __('admin.maintenance.telescope_days') }}</label>
                                <input id="telescopeRetentionDays" type="number" name="telescope_retention_days" class="form-control @error('telescope_retention_days') is-invalid @enderror" min="1" max="3650" step="1" required value="{{ $retentionConflict ? $telescopeRetention['days'] : old('telescope_retention_days', $telescopeRetention['days']) }}">
                                @error('telescope_retention_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="form-text text-muted">{{ __('admin.maintenance.telescope_days_hint') }}</small>
                            </div>
                            <p class="small text-muted">{{ __('admin.maintenance.telescope_scheduler_hint') }}</p>
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> {{ __('admin.maintenance.telescope_save') }}</button>
                        </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
