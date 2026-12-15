@extends('layouts.admin.app')

@section('title', __('admin.sms_monitor.title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-envelope-o"></i> {{ __('admin.sms_monitor.header') }}</h1>
            <p>{{ __('admin.sms_monitor.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.sms_monitor.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.sms_monitor.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Gateway Health & KPI Row -->
    <div class="row mb-4" data-admin-kpi-grid>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="widget-small {{ $twilioConfigured ? 'primary' : 'danger' }} coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-commenting fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.sms_monitor.twilio_gateway') }}</h4>
                    <p><b>{{ $twilioConfigured ? __('admin.sms_monitor.twilio_connected') : __('admin.sms_monitor.twilio_disconnected') }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="widget-small {{ $ultramsgConfigured ? 'success' : 'warning' }} coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-whatsapp fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.sms_monitor.whatsapp_gateway') }}</h4>
                    <p><b>{{ $ultramsgConfigured ? __('admin.sms_monitor.whatsapp_active') : __('admin.sms_monitor.whatsapp_pending') }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="widget-small info coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-calendar-check-o fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.sms_monitor.today_otps') }}</h4>
                    <p><b>{{ number_format($todayOtps) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-3">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-shield fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.sms_monitor.success_rate') }}</h4>
                    <p><b>{{ $successRate }}%</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <div class="row">
        <!-- Suspicious Activity Detector -->
        <div class="col-md-7">
            <div class="tile">
                <div class="tile-title-w-btn d-flex justify-content-between align-items-center mb-3">
                    <h3 class="title text-danger"><i class="fa fa-exclamation-triangle"></i> {{ __('admin.sms_monitor.suspicious_title') }}</h3>
                    <span class="badge badge-warning">{{ __('admin.sms_monitor.attempts_threshold') }}</span>
                </div>
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered table-sm">
                            <thead class="thead-light">
                                <tr>
                                    <th>{{ __('admin.sms_monitor.col_phone') }}</th>
                                    <th>{{ __('admin.sms_monitor.col_attempts') }}</th>
                                    <th>{{ __('admin.sms_monitor.col_last_attempt') }}</th>
                                    <th>{{ __('admin.sms_monitor.col_status_action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($suspiciousNumbers as $item)
                                    @php
                                        $normalizedPhone = preg_replace('/[^\d+]/', '', $item->phone);
                                        $isAlreadyBlocked = isset($blockedPhoneNumbers)
                                            ? ($blockedPhoneNumbers->has($item->phone) || $blockedPhoneNumbers->has($normalizedPhone))
                                            : \App\Models\BlockedPhone::isBlocked($item->phone);
                                    @endphp
                                    <tr class="{{ $item->attempts_count >= 5 ? 'table-danger' : '' }}">
                                        <td><code dir="ltr">{{ $item->phone }}</code></td>
                                        <td>
                                            <span class="badge {{ $item->attempts_count >= 5 ? 'badge-danger' : 'badge-warning' }}">
                                                {{ __('admin.sms_monitor.requests_count', ['count' => $item->attempts_count]) }}
                                            </span>
                                        </td>
                                        <td><small>{{ \Carbon\Carbon::parse($item->last_attempt_at)->diffForHumans() }}</small></td>
                                        <td>
                                            @if($isAlreadyBlocked)
                                                <span class="badge badge-secondary"><i class="fa fa-ban"></i> {{ __('admin.sms_monitor.already_blocked') }}</span>
                                            @else
                                                @adminRoute('admin.sms-monitor.block')<form method="POST" action="{{ route('admin.sms-monitor.block') }}" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="phone" value="{{ $item->phone }}">
                                                    <input type="hidden" name="reason" value="{{ __('admin.sms_monitor.auto_block_reason', ['count' => $item->attempts_count]) }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('admin.sms_monitor.block_tooltip') }}">
                                                        <i class="fa fa-ban"></i> {{ __('admin.sms_monitor.block_btn') }}
                                                    </button>
                                                </form>@endadminRoute
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted p-3">
                                            <i class="fa fa-check-circle text-success mr-1"></i> {{ __('admin.sms_monitor.no_suspicious') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="4" />
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manual Block Form & Statistics -->
        <div class="col-md-5">
            <div class="tile">
                <h3 class="tile-title text-primary"><i class="fa fa-ban"></i> {{ __('admin.sms_monitor.manual_block_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.sms-monitor.block')<form method="POST" action="{{ route('admin.sms-monitor.block') }}">
                        @csrf
                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.sms_monitor.phone_to_block') }} <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="{{ __('admin.sms_monitor.phone_placeholder') }}" required dir="ltr">
                        </div>
                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.sms_monitor.block_reason') }} <span class="text-danger">*</span></label>
                            <input type="text" name="reason" class="form-control" value="{{ old('reason') }}" placeholder="{{ __('admin.sms_monitor.reason_placeholder') }}" required>
                        </div>
                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.sms_monitor.block_duration') }}</label>
                            <input type="number" name="expiry_days" class="form-control" value="{{ old('expiry_days') }}" placeholder="{{ __('admin.sms_monitor.duration_placeholder') }}" min="1">
                        </div>
                        <button type="submit" class="btn btn-danger btn-block"><i class="fa fa-lock"></i> {{ __('admin.sms_monitor.blacklist_submit') }}</button>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>

    <!-- Blocked Numbers Blacklist Table -->
    <div class="tile mt-3">
        <h3 class="tile-title"><i class="fa fa-list"></i> {{ __('admin.sms_monitor.blacklist_title') }}</h3>
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('admin.sms_monitor.col_blocked_phone') }}</th>
                            <th>{{ __('admin.sms_monitor.col_reason') }}</th>
                            <th>{{ __('admin.sms_monitor.col_blocked_at') }}</th>
                            <th>{{ __('admin.sms_monitor.col_expires_at') }}</th>
                            <th>{{ __('admin.sms_monitor.col_unblock') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($blockedPhones as $blocked)
                            <tr>
                                <td>{{ $blocked->id }}</td>
                                <td><code dir="ltr">{{ $blocked->phone }}</code></td>
                                <td>{{ $blocked->reason }}</td>
                                <td><small>{{ $blocked->created_at ? $blocked->created_at->format('Y-m-d H:i') : '-' }}</small></td>
                                <td>
                                    @if($blocked->expires_at)
                                        <small>{{ $blocked->expires_at->format('Y-m-d H:i') }}</small>
                                    @else
                                        <span class="badge badge-dark">{{ __('admin.sms_monitor.permanent_block') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @adminRoute('admin.sms-monitor.unblock')<form method="POST" action="{{ route('admin.sms-monitor.unblock', $blocked->id) }}" data-on-submit="return confirm({{ Js::from((string) (__('admin.sms_monitor.unblock_confirm'))) }});">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="fa fa-unlock"></i> {{ __('admin.sms_monitor.unblock_btn') }}
                                        </button>
                                    </form>@endadminRoute
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted p-3">{{ __('admin.sms_monitor.no_blocked_phones') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <x-admin.table-skeleton :rows="6" :cols="6" />
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $blockedPhones->links() }}
            </div>
        </div>
    </div>
@endsection
