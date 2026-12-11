@extends('layouts.admin.app')

@section('title')
{{ __('apps.telemetry_page_title') }}
@endsection

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-heartbeat text-danger"></i> {{ __('apps.telemetry_page_title') }}</h1>
        <p class="text-muted mb-0">{{ __('apps.telemetry_page_subtitle') }}</p>
    </div>
    <div class="d-flex align-items-center" style="gap: 10px;">
        @adminRoute('admin.clinic-apps.telemetry.purge')<button type="button" class="btn btn-outline-danger btn-sm shadow-sm" data-toggle="modal" data-target="#purgeTelemetryModal">
            <i class="fa fa-trash"></i> {{ __('apps.purge_logs_btn') }}
        </button>@endadminRoute
        <ul class="app-breadcrumb breadcrumb side mb-0">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.clinic-apps.index')<a href="{{ route('admin.clinic-apps.index') }}">{{ __('apps.white_label_factory') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">Crash Telemetry</a></li>
        </ul>
    </div>
</div>

<!-- Password-Protected Telemetry Purge Modal -->
<div class="modal fade" id="purgeTelemetryModal" tabindex="-1" role="dialog" aria-labelledby="purgeTelemetryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            @adminRoute('admin.clinic-apps.telemetry.purge')<form method="POST" action="{{ route('admin.clinic-apps.telemetry.purge') }}">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="purgeTelemetryModalLabel">
                        <i class="fa fa-shield"></i> {{ __('apps.purge_modal_title') }}
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        <i class="fa fa-exclamation-triangle"></i>
                        {{ __('apps.purge_warning') }}
                    </div>
                    <div class="form-group">
                        <label for="purge_scope">{{ __('apps.purge_scope_label') }}</label>
                        <select id="purge_scope" name="scope" class="form-control">
                            <option value="all" @selected(old('scope', 'all') === 'all')>{{ __('apps.purge_scope_all') }}</option>
                            <option value="resolved" @selected(old('scope') === 'resolved')>{{ __('apps.purge_scope_resolved') }}</option>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label for="purge_password">{{ __('apps.super_admin_password') }} <span class="text-danger">*</span></label>
                        <input id="purge_password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password" placeholder="{{ __('apps.password_confirm_placeholder') }}">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">{{ __('apps.cancel') }}</button>
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="fa fa-trash"></i> {{ __('apps.confirm_final_purge') }}
                    </button>
                </div>
            </form>@endadminRoute
        </div>
    </div>
</div>

@if(($crashRate ?? 0) > 2.0)
<div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
    <i class="fa fa-exclamation-triangle fa-2x mr-3 text-danger"></i>
    <div>
        <h5 class="alert-heading font-weight-bold mb-1">{{ __('apps.crash_rate_alert_title', ['rate' => $crashRate]) }}</h5>
        <p class="mb-0">{{ __('apps.crash_rate_alert_body') }}</p>
    </div>
</div>
@endif

<!-- Summary Metrics Cards -->
<div class="row" data-admin-kpi-grid>
    <div class="col-md-3 mb-4">
        <div class="widget-small primary coloured-icon" data-admin-kpi-real>
            <i class="icon fa fa-mobile fa-3x"></i>
            <div class="info">
                <h4>{{ __('apps.connected_apps') }}</h4>
                <p><b>{{ $appsWithTelemetry->total() }}</b></p>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="widget" />
    </div>
    <div class="col-md-3 mb-4">
        <div class="widget-small danger coloured-icon" data-admin-kpi-real>
            <i class="icon fa fa-bug fa-3x"></i>
            <div class="info">
                <h4>{{ __('apps.total_crashes_widget') }}</h4>
                <p><b>{{ $totalCrashes ?? $crashes->count() }}</b></p>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="widget" />
    </div>
    <div class="col-md-3 mb-4">
        <div class="widget-small warning coloured-icon" data-admin-kpi-real>
            <i class="icon fa fa-exclamation-triangle fa-3x"></i>
            <div class="info">
                <h4>{{ __('apps.open_crashes_widget') }}</h4>
                            <p><b>{{ $openCrashesCount }}</b></p>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="widget" />
    </div>
    <div class="col-md-3 mb-4">
        <div class="widget-small {{ ($crashRate ?? 0) > 2.0 ? 'danger' : 'info' }} coloured-icon" data-admin-kpi-real>
            <i class="icon fa fa-tachometer fa-3x"></i>
            <div class="info">
                <h4>{{ __('apps.crash_rate_widget') }}</h4>
                <p><b>{{ number_format($crashRate ?? 0, 1) }}%</b></p>
            </div>
        </div>
        <x-admin.kpi-skeleton-card variant="widget" />
    </div>
</div>

<!-- Active Apps Live Status Table -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="tile">
            <h4 class="tile-title text-primary"><i class="fa fa-signal"></i> {{ __('apps.active_apps_versions_title') }}</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>{{ __('apps.col_clinic') }}</th>
                            <th>{{ __('apps.col_app_name') }}</th>
                            <th>{{ __('apps.col_server_version') }}</th>
                            <th>{{ __('apps.col_reported_version') }}</th>
                            <th>{{ __('apps.col_reported_build_id') }}</th>
                            <th>{{ __('apps.col_last_ping') }}</th>
                            <th>{{ __('apps.col_crashes') }}</th>
                            <th>{{ __('apps.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($appsWithTelemetry as $app)
                            <tr>
                                <td><strong>{{ $app->clinic?->name ?: '-' }}</strong></td>
                                <td>{{ $app->app_name }}</td>
                                <td><span class="badge badge-secondary">v{{ $app->version }}</span></td>
                                <td>
                                    @if($app->last_reported_version)
                                        <span class="badge {{ $app->last_reported_version === $app->version ? 'badge-success' : 'badge-warning' }}">
                                            v{{ $app->last_reported_version }}
                                        </span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($app->last_reported_build_id)
                                        <span class="badge badge-info">#{{ $app->last_reported_build_id }}</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="small">
                                    {{ $app->last_telemetry_ping_at ? $app->last_telemetry_ping_at->diffForHumans() : __('apps.not_connected_yet') }}
                                </td>
                                <td>
                                    <span class="badge {{ ($app->crash_reports_count ?? 0) > 0 ? 'badge-danger' : 'badge-success' }}">
                                        {{ $app->crash_reports_count ?? 0 }}
                                    </span>
                                </td>
                                <td>
                                    @adminRoute('admin.clinic-apps.show')<a href="{{ route('admin.clinic-apps.show', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa fa-eye"></i> {{ __('apps.details_btn') }}
                                    </a>@endadminRoute
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">
                                    {{ __('apps.no_telemetry_yet') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <x-admin.table-skeleton :rows="6" :cols="8" />
                </table>
            </div>
            @if($appsWithTelemetry->hasPages())
                <div class="d-flex justify-content-center mt-3">
                    {{ $appsWithTelemetry->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Recent Crash Logs Stream -->
<div class="row">
    <div class="col-md-12">
        <div class="tile">
            <h4 class="tile-title text-danger"><i class="fa fa-bug"></i> {{ __('apps.live_crashes_stream_title') }}</h4>
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th style="width: 14%;">{{ __('apps.col_timestamp') }}</th>
                            <th style="width: 15%;">{{ __('apps.col_clinic_app') }}</th>
                            <th style="width: 11%;">{{ __('apps.col_version_build') }}</th>
                            <th style="width: 10%;">{{ __('apps.col_platform_reporter') }}</th>
                            <th>{{ __('apps.col_error_message') }}</th>
                            <th style="width: 10%;">{{ __('apps.col_status') }}</th>
                            <th style="width: 12%;">{{ __('apps.col_error_details') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($crashes as $crash)
                            @php
                                $reporter = $crash->device_info['reporter'] ?? null;
                            @endphp
                            <tr>
                                <td class="small">{{ $crash->created_at->format('Y-m-d H:i:s') }}</td>
                                <td>
                                    <strong>{{ $crash->clinic?->name ?: ($crash->clinicApp?->app_name ?: '-') }}</strong>
                                </td>
                                <td>
                                    <span class="badge badge-info">v{{ $crash->app_version ?: '-' }}</span>
                                    <span class="badge badge-secondary">#{{ $crash->build_id ?: '-' }}</span>
                                </td>
                                <td>
                                    <div><span class="badge badge-dark">{{ strtoupper($crash->platform) }}</span></div>
                                    @if($reporter)
                                        <div class="mt-1">
                                            @if(($reporter['type'] ?? '') === 'doctor')
                                                <span class="badge badge-primary" style="font-size: 10px;"><i class="fa fa-user-md"></i> {{ __('apps.reporter_doctor') }}</span>
                                            @elseif(($reporter['type'] ?? '') === 'patient')
                                                <span class="badge badge-success" style="font-size: 10px;"><i class="fa fa-user"></i> {{ __('apps.reporter_patient') }}</span>
                                            @else
                                                <span class="badge badge-secondary" style="font-size: 10px;">{{ $reporter['type'] ?? __('apps.reporter_guest') }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-danger font-weight-bold small">
                                    {{ $crash->error_message }}
                                </td>
                                <td>
                                    @if($crash->status === 'resolved')
                                        <span class="badge badge-success"><i class="fa fa-check"></i> {{ __('apps.status_resolved') }}</span>
                                    @elseif($crash->status === 'investigating')
                                        <span class="badge badge-warning text-dark"><i class="fa fa-clock-o"></i> {{ __('apps.status_investigating') }}</span>
                                    @else
                                        <span class="badge badge-danger"><i class="fa fa-exclamation-circle"></i> {{ __('apps.status_open') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="btn btn-xs btn-outline-danger" data-toggle="collapse" data-target="#crashDetail{{ $crash->id }}">
                                        {{ __('apps.view_details_btn') }} <i class="fa fa-chevron-down"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr class="collapse bg-light" id="crashDetail{{ $crash->id }}">
                                <td colspan="7" class="p-3">
                                    <div class="card border mb-2">
                                        <div class="card-body p-3">
                                            <div class="row mb-2">
                                                <div class="col-md-6">
                                                    <strong class="text-primary"><i class="fa fa-user"></i> {{ __('apps.reporter_identity') }}</strong>
                                                    @if($reporter)
                                                        <span class="ml-1">
                                                            <strong>{{ $reporter['name'] ?? __('apps.unnamed') }}</strong>
                                                            @if(!empty($reporter['phone']))
                                                                <span class="text-muted" dir="ltr">({{ $reporter['phone'] }})</span>
                                                            @endif
                                                            <span class="badge badge-light border">{{ __('apps.account_type_label', ['type' => $reporter['type'] ?? __('apps.not_specified')]) }}</span>
                                                        </span>
                                                    @else
                                                        <span class="text-muted small ml-1">{{ __('apps.unregistered_guest') }}</span>
                                                    @endif
                                                </div>
                                                <div class="col-md-6 d-flex justify-content-end align-items-center" style="gap: 6px;">
                                                    <span class="small font-weight-bold ml-2">{{ __('apps.update_status_label') }}</span>
                                                    @adminRoute('admin.clinic-apps.telemetry.status')<form method="POST" action="{{ route('admin.clinic-apps.telemetry.status', $crash->id) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="status" value="open">
                                                        <button type="submit" class="btn btn-xs {{ $crash->status === 'open' ? 'btn-danger' : 'btn-outline-secondary' }}" {{ $crash->status === 'open' ? 'disabled' : '' }}>{{ __('apps.status_open') }}</button>
                                                    </form>@endadminRoute
                                                    @adminRoute('admin.clinic-apps.telemetry.status')<form method="POST" action="{{ route('admin.clinic-apps.telemetry.status', $crash->id) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="status" value="investigating">
                                                        <button type="submit" class="btn btn-xs {{ $crash->status === 'investigating' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}" {{ $crash->status === 'investigating' ? 'disabled' : '' }}>{{ __('apps.status_investigating') }}</button>
                                                    </form>@endadminRoute
                                                    @adminRoute('admin.clinic-apps.telemetry.status')<form method="POST" action="{{ route('admin.clinic-apps.telemetry.status', $crash->id) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="status" value="resolved">
                                                        <button type="submit" class="btn btn-xs {{ $crash->status === 'resolved' ? 'btn-success' : 'btn-outline-success' }}" {{ $crash->status === 'resolved' ? 'disabled' : '' }}>{{ __('apps.status_resolved') }}</button>
                                                    </form>@endadminRoute
                                                </div>
                                            </div>

                                            @if(!empty($crash->device_info) || !empty($crash->has_stack_trace))
                                                <div class="crash-details-dynamic border-top pt-2"
                                                     data-crash-id="{{ $crash->id }}"
                                                     data-details-url="{{ route('admin.clinic-apps.telemetry.details', $crash->id) }}"
                                                     data-loaded="0">
                                                    <div class="crash-details-skeleton py-2">
                                                        <div class="admin-notif-skeleton-line w-75 mb-2"></div>
                                                        <div class="admin-notif-skeleton-line w-50 mb-2"></div>
                                                        <div class="admin-notif-skeleton-line w-100" style="height: 48px;"></div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-success py-4">
                                    <i class="fa fa-check-circle fa-2x mb-2 d-block"></i>
                                    {{ __('apps.no_crashes_all_healthy') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <x-admin.table-skeleton :rows="6" :cols="7" />
                </table>
            </div>

            <div class="mt-3">
                {{ $crashes->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    $(function () {
        @if($errors->has('password') || $errors->has('scope'))
            $('#purgeTelemetryModal').modal('show');
        @endif

        $('.collapse[id^="crashDetail"]').on('show.bs.collapse', function () {
            var $container = $(this).find('.crash-details-dynamic');
            if (!$container.length || $container.data('loaded') === 1 || $container.data('loading') === 1) {
                return;
            }
            $container.data('loading', 1);
            var url = $container.data('details-url');
            $.getJSON(url)
                .done(function (data) {
                    $container.empty();
                    var device = data && data.device_info ? data.device_info : {};
                    if (device.userAgent || (device.screenWidth && device.screenHeight) || device.url) {
                        var $deviceWrap = $('<div class="small text-muted mb-2">');
                        $deviceWrap.append($('<i class="fa fa-tablet"></i>')).append(' ').append($('<strong>').text(@json(__('apps.device_screen_info'))));
                        if (device.userAgent) {
                            $deviceWrap.append(' ').append($('<span class="ml-2 font-monospace">').text(String(device.userAgent).slice(0, 100)));
                        }
                        if (device.screenWidth && device.screenHeight) {
                            $deviceWrap.append(' ').append($('<span class="badge badge-light border ml-1">').text(device.screenWidth + 'x' + device.screenHeight));
                        }
                        if (device.url) {
                            $deviceWrap.append($('<div class="mt-1 font-monospace text-primary">').text(String(device.url)));
                        }
                        $container.append($deviceWrap);
                    }
                    if (data && data.stack_trace) {
                        var $traceWrap = $('<div class="pt-1">');
                        $traceWrap.append($('<strong class="text-danger small mb-1 d-block"><i class="fa fa-code"></i> Stack Trace:</strong>'));
                        $traceWrap.append($('<pre class="bg-dark text-danger p-2 rounded small mb-0 font-monospace" style="max-height: 220px; overflow-y: auto; white-space: pre-wrap;">').text(String(data.stack_trace)));
                        $container.append($traceWrap);
                    }
                    $container.data('loaded', 1);
                })
                .fail(function () {
                    $container.html('<div class="text-danger small">' + @json(__('تعذر تحميل تفاصيل العطل.')) + '</div>');
                })
                .always(function () {
                    $container.data('loading', 0);
                });
        });
    });
</script>
@endpush
