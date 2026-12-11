@extends('layouts.admin.app')

@section('title')
{{ __('apps.app_details') }} - {{ $app->app_name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-mobile text-primary"></i> {{ $app->app_name }}</h1>
            <p class="text-muted mb-0">{{ __('apps.clinic') }}: <strong>{{ $app->clinic ? $app->clinic->name : '' }}</strong> ({{ $app->clinic ? $app->clinic->doctor_name : '' }})</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.clinic-apps.index')<a href="{{ route('admin.clinic-apps.index') }}">{{ __('apps.white_label_factory') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ $app->app_name }}</a></li>
        </ul>
    </div>

    <!-- App Header & Quick Actions -->
    <div class="row">
        <div class="col-md-8">
            <div class="tile">
                <div class="d-flex align-items-center">
                    @if($app->icon)
                        <img src="{{ $app->icon_thumbnail_url }}" data-fallback-src="{{ $app->icon_url }}" alt="{{ $app->app_name }}" width="80" height="80" loading="lazy" decoding="async" class="rounded shadow mr-3" style="width: 80px; height: 80px; object-fit: cover;">
                    @else
                        <div class="rounded d-flex align-items-center justify-content-center bg-primary text-white font-weight-bold mr-3" style="width: 80px; height: 80px;">
                            <i class="fa fa-mobile fa-3x"></i>
                        </div>
                    @endif
                    <div>
                        <h3 class="mb-1 text-primary">{{ $app->app_name }}</h3>
                        <p class="text-muted mb-1"><i class="fa fa-hospital-o"></i> {{ $app->clinic ? $app->clinic->name : '-' }} | {{ __('apps.doctor_owner') }}: <strong>{{ $app->clinic ? $app->clinic->doctor_name : '-' }}</strong></p>
                        <div>
                            <span class="badge badge-info p-1">v{{ $app->version ?: '1.0.0' }}</span>
                            <span class="badge badge-secondary p-1">Build #{{ $app->build_number ?: 1 }}</span>
                            @if(!empty($app->build_artifacts['source_commit_sha']))
                                <span class="badge badge-light border p-1 font-monospace" title="{{ $app->build_artifacts['source_commit_sha'] }}">
                                    {{ substr((string) $app->build_artifacts['source_commit_sha'], 0, 7) }}
                                </span>
                            @endif
                            @php
                                $statusBadges = [
                                    'draft'     => 'badge-secondary',
                                    'building'  => 'badge-warning',
                                    'failed'    => 'badge-danger',
                                    'ready'     => 'badge-info',
                                    'submitted' => 'badge-primary',
                                    'in_review' => 'badge-dark',
                                    'published' => 'badge-success',
                                    'rejected'  => 'badge-danger',
                                ];
                            @endphp
                            <span class="badge {{ $statusBadges[$app->status] ?? 'badge-secondary' }} p-1">
                                {{ __('apps.status_' . $app->status) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="tile text-center">
                <h5 class="text-secondary mb-3"><i class="fa fa-cogs"></i> {{ __('apps.build_factory_col') }}</h5>
                @adminRoute('admin.clinic-apps.trigger-build')<form id="showBuildForm" action="{{ route('admin.clinic-apps.trigger-build', ['clinic_app' => $app->id, 'clinic_id' => $app->clinic_id]) }}" method="POST" class="d-none">
                    @csrf
                    <input type="hidden" name="clinic_id" value="{{ $app->clinic_id }}">
                    <input type="hidden" name="platform" id="buildPlatformValue" value="android">
                </form>@endadminRoute
                @adminRoute('admin.clinic-apps.trigger-build')<button type="button" class="btn btn-block btn-success btn-lg font-weight-bold py-2 mb-2" id="triggerShowBuildModal" @if($app->status === 'building') disabled @endif>
                    <i class="fa fa-play mr-1"></i> {{ $app->status === 'building' ? __('apps.status_building') : __('apps.trigger_build') }}
                </button>@endadminRoute
                @adminRoute('admin.clinic-apps.edit')<a href="{{ route('admin.clinic-apps.edit', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]) }}" class="btn btn-block btn-outline-warning">
                    <i class="fa fa-pencil mr-1"></i> {{ __('apps.edit_config') }}
                </a>@endadminRoute
            </div>
        </div>
    </div>

    <!-- Store Links & Metadata -->
    <div class="row">
        <div class="col-md-6">
            <div class="tile">
                <h4 class="tile-title text-secondary"><i class="fa fa-android"></i> <i class="fa fa-apple"></i> {{ __('apps.identifiers_and_stores') }}</h4>
                <table class="table table-bordered">
                    <tr>
                        <th style="width: 40%;">Android Package Name</th>
                        <td><code>{{ $app->android_package_name }}</code></td>
                    </tr>
                    <tr>
                        <th>iOS Bundle ID</th>
                        <td><code>{{ $app->ios_bundle_id }}</code></td>
                    </tr>
                    <tr>
                        <th>Google Play Store</th>
                        <td>
                            @if($app->google_play_url)
                                <a href="{{ $app->google_play_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success"><i class="fa fa-external-link"></i> {{ __('apps.open_store') }}</a>
                            @else
                                <span class="text-muted">{{ __('apps.not_available') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Apple App Store</th>
                        <td>
                            @if($app->app_store_url)
                                <a href="{{ $app->app_store_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark"><i class="fa fa-external-link"></i> {{ __('apps.open_store') }}</a>
                            @else
                                <span class="text-muted">{{ __('apps.not_available') }}</span>
                            @endif
                        </td>
                    </tr>
                    @if($app->status === 'rejected' && $app->rejection_reason)
                    <tr class="table-danger">
                        <th class="text-danger">{{ __('apps.rejection_reason') }}</th>
                        <td class="text-danger font-weight-bold">{{ $app->rejection_reason }}</td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>

        <div class="col-md-6">
            <div class="tile">
                <h4 class="tile-title text-secondary"><i class="fa fa-paint-brush"></i> {{ __('apps.colors_and_description') }}</h4>
                <div class="d-flex align-items-center mb-3">
                    <strong class="mr-2">{{ __('apps.primary_color') }}:</strong>
                    <span class="d-inline-block rounded border px-3 py-1 text-white font-weight-bold" style="background-color: {{ $app->primary_color }}">
                        {{ $app->primary_color }}
                    </span>
                    @if($app->secondary_color)
                        <strong class="mr-3 ml-3">{{ __('apps.secondary_color') }}:</strong>
                        <span class="d-inline-block rounded border px-3 py-1 text-white font-weight-bold" style="background-color: {{ $app->secondary_color }}">
                            {{ $app->secondary_color }}
                        </span>
                    @endif
                </div>
                <div class="mb-2">
                    <strong>{{ __('apps.store_description') }}:</strong>
                    <p class="text-muted small border rounded p-2 bg-light">{{ $app->store_description ?: '-' }}</p>
                </div>
                <div>
                    <strong>{{ __('apps.store_keywords') }}:</strong>
                    <p class="text-muted small border rounded p-2 bg-light mb-0">{{ $app->store_keywords ?: '-' }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Injected Active Feature Flags Section (From 1.5) -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h4 class="tile-title text-primary"><i class="fa fa-flag"></i> {{ __('apps.injected_active_features') }}</h4>
                <p class="text-muted small mb-3">{{ __('apps.injected_features_desc') }}</p>
                @if(count($activeFeatures) > 0)
                <div class="row">
                    @foreach($activeFeatures as $featureKey => $featureData)
                        <div class="col-md-4 mb-2">
                            <div class="border rounded p-2 d-flex justify-content-between align-items-center bg-light">
                                <div>
                                    <strong>{{ $featureData['name'] }}</strong>
                                    <br><small class="text-muted"><code>{{ $featureKey }}</code></small>
                                </div>
                                <span class="badge badge-success"><i class="fa fa-check-circle"></i> {{ __('features.enabled') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                @else
                <div class="alert alert-warning py-2 mb-0 small">
                    <i class="fa fa-warning"></i> {{ __('apps.no_active_features') }}
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Build Logs & Console Output Component -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h4 class="tile-title text-dark mb-0"><i class="fa fa-terminal"></i> {{ __('apps.live_build_logs') }}</h4>
                    <span class="badge badge-dark">Console Log</span>
                </div>
                <div id="buildLogsSkeleton" class="admin-skeleton-card {{ $app->status === 'building' ? '' : 'is-skeleton-hidden' }} mb-3" @if($app->status === 'building') data-skeleton-persist="true" @endif>
                    <div class="skeleton skeleton-line mb-2" style="width: 75%; height: 14px;"></div>
                    <div class="skeleton skeleton-line mb-2" style="width: 90%; height: 14px;"></div>
                    <div class="skeleton skeleton-line mb-0" style="width: 60%; height: 14px;"></div>
                </div>
                <pre id="buildLogsConsole" data-admin-kpi-real class="bg-dark text-success p-3 rounded font-monospace" style="max-height: 350px; overflow-y: auto; white-space: pre-wrap; font-size: 13px;">{{ $app->build_logs ? app(\Modules\Clinic\Services\ClinicAppService::class)->sanitizeBuildLog($app->build_logs) : __('apps.no_build_logs_yet') }}</pre>
            </div>
        </div>
    </div>

    @can('admin.telemetry.view')<!-- Live App Telemetry & Crash Reporting Component -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="tile-title text-primary mb-0">
                        <i class="fa fa-heartbeat text-danger"></i> {{ __('apps.live_telemetry_title') }}
                    </h4>
                    <div>
                        @if($app->last_telemetry_ping_at)
                            <span class="badge badge-success px-2 py-1"><i class="fa fa-circle text-white mr-1"></i> {{ __('apps.recently_connected', ['time' => $app->last_telemetry_ping_at->diffForHumans()]) }}</span>
                        @else
                            <span class="badge badge-secondary px-2 py-1">{{ __('apps.no_device_connection_yet') }}</span>
                        @endif
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light text-center">
                            <span class="text-muted d-block small mb-1">{{ __('apps.reported_app_version') }}</span>
                            <span class="h5 font-weight-bold text-dark">{{ $app->last_reported_version ? 'v' . $app->last_reported_version : __('apps.not_specified') }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light text-center">
                            <span class="text-muted d-block small mb-1">{{ __('apps.reported_build_id') }}</span>
                            <span class="h5 font-weight-bold text-primary">{{ $app->last_reported_build_id ? '#' . $app->last_reported_build_id : '-' }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light text-center">
                            <span class="text-muted d-block small mb-1">{{ __('apps.total_crashes') }}</span>
                            <span class="h5 font-weight-bold {{ ($app->crash_reports_count ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                                {{ $app->crash_reports_count ?? 0 }}
                            </span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light text-center">
                            <span class="text-muted d-block small mb-1">{{ __('apps.version_match_status') }}</span>
                            @if($app->last_reported_version && $app->last_reported_version === $app->version)
                                <span class="badge badge-success px-2 py-1"><i class="fa fa-check"></i> {{ __('apps.matches_server') }}</span>
                            @elseif($app->last_reported_version)
                                <span class="badge badge-warning px-2 py-1"><i class="fa fa-exclamation-triangle"></i> {{ __('apps.differs_from_server', ['version' => $app->version]) }}</span>
                            @else
                                <span class="badge badge-light border px-2 py-1">{{ __('apps.awaiting_first_launch') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <h5 class="text-secondary mt-3 mb-2"><i class="fa fa-bug text-danger"></i> {{ __('apps.latest_app_errors') }}</h5>
                @if(isset($app->crashLogs) && $app->crashLogs->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm table-hover table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 15%;">{{ __('apps.col_timestamp') }}</th>
                                    <th style="width: 12%;">{{ __('apps.col_version_build') }}</th>
                                    <th style="width: 10%;">{{ __('apps.col_platform') }}</th>
                                    <th>{{ __('apps.col_error_message') }}</th>
                                    <th style="width: 10%;">{{ __('apps.col_details') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($app->crashLogs as $crash)
                                    <tr>
                                        <td class="small">{{ $crash->created_at->format('Y-m-d H:i:s') }}</td>
                                        <td><span class="badge badge-info">v{{ $crash->app_version ?: '-' }}</span> <span class="badge badge-secondary">#{{ $crash->build_id ?: '-' }}</span></td>
                                        <td><span class="badge badge-dark">{{ strtoupper($crash->platform) }}</span></td>
                                        <td class="text-danger font-weight-bold small text-truncate" style="max-width: 350px;" title="{{ $crash->error_message }}">{{ $crash->error_message }}</td>
                                        <td>
                                            @if($crash->stack_trace)
                                                <button type="button" class="btn btn-xs btn-outline-danger" data-toggle="collapse" data-target="#stackTrace{{ $crash->id }}">
                                                    Stack Trace
                                                </button>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @if($crash->stack_trace)
                                        <tr class="collapse bg-light" id="stackTrace{{ $crash->id }}">
                                            <td colspan="5">
                                                <pre class="bg-dark text-danger p-2 rounded small mb-0 font-monospace" style="max-height: 180px; overflow-y: auto; white-space: pre-wrap;">{{ $crash->stack_trace }}</pre>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-success py-2 mb-0 small">
                        <i class="fa fa-check-circle"></i> {{ __('apps.no_crashes_recorded') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @endcan
<!-- Generated Build Artifacts & Downloads -->
    @if($app->build_artifacts)
    <div class="row">
        <div class="col-md-12">
            <div class="tile border-left border-success">
                <h4 class="tile-title text-success"><i class="fa fa-download"></i> {{ __('apps.build_artifacts_title') }}</h4>
                @php($artifactVersion = data_get($app->build_artifacts, 'config_payload.version'))
                @if(is_string($artifactVersion) && $artifactVersion !== '' && $artifactVersion !== (string) $app->version)
                    <div class="alert alert-warning">{{ __('apps.artifact_version_mismatch', ['built' => $artifactVersion, 'current' => $app->version]) }}</div>
                @endif
                @if(!empty($app->build_artifacts['simulated']))
                    <div class="alert alert-warning">{{ __('apps.simulated_build_notice') }}</div>
                @elseif(is_array($app->build_artifacts['failed_platforms'] ?? null) && !empty($app->build_artifacts['failed_platforms']))
                    <div class="alert alert-warning">{{ __('apps.partial_build_notice', ['platforms' => implode(', ', array_map('strtoupper', array_filter($app->build_artifacts['failed_platforms'], 'is_string')))]) }}</div>
                @endif
                <div class="row text-center">
                    @if(!empty($app->build_artifacts['android_aab_url']))<div class="col-md-4 mb-2">
                        <div class="card p-3 shadow-sm border-success">
                            <i class="fa fa-android fa-3x text-success mb-2"></i>
                            <h6 class="font-weight-bold">Android App Bundle (AAB)</h6>
                            <small class="text-muted mb-2 d-block">{{ __('apps.android_aab_desc') }}</small>
                            @adminRoute('admin.clinic-apps.download-artifact')<a href="{{ route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab', 'clinic_id' => $app->clinic_id]) }}" class="btn btn-sm btn-success"><i class="fa fa-download"></i> {{ __('apps.download_aab') }}</a>@endadminRoute
                        </div>
                    </div>@endif

                    @if(!empty($app->build_artifacts['ios_ipa_url']))<div class="col-md-4 mb-2">
                        <div class="card p-3 shadow-sm border-primary">
                            <i class="fa fa-apple fa-3x text-primary mb-2"></i>
                            <h6 class="font-weight-bold">iOS Package (IPA)</h6>
                            <small class="text-muted mb-2 d-block">{{ __('apps.ios_ipa_desc') }}</small>
                            @adminRoute('admin.clinic-apps.download-artifact')<a href="{{ route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa', 'clinic_id' => $app->clinic_id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-download"></i> {{ __('apps.download_ipa') }}</a>@endadminRoute
                        </div>
                    </div>@endif

                    <div class="col-md-4 mb-2">
                        <div class="card p-3 shadow-sm border-dark">
                            <i class="fa fa-code fa-3x text-dark mb-2"></i>
                            <h6 class="font-weight-bold">App Config (JSON)</h6>
                            <small class="text-muted mb-2 d-block">{{ __('apps.app_config_json_desc') }}</small>
                            @adminRoute('admin.clinic-apps.download-artifact')<a href="{{ route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json', 'clinic_id' => $app->clinic_id]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-dark"><i class="fa fa-external-link"></i> {{ __('apps.download_config') }}</a>@endadminRoute
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

<!-- Modal: Build Confirmation Bootstrap Modal -->
<div class="modal fade" id="buildConfirmModal" tabindex="-1" role="dialog" aria-labelledby="buildConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="buildConfirmModalLabel"><i class="fa fa-cogs mr-1 ml-1"></i> {{ __('apps.trigger_build') }}</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fa fa-cogs fa-3x text-success mb-3"></i>
                <h5 class="mb-2">{{ __('apps.confirm_build_prompt') }}</h5>
                <label for="buildPlatform">{{ __('المنصة') }}</label>
                <select id="buildPlatform" class="form-control mb-2">
                    <option value="android">Android</option>
                    @if($iosBuildSupported ?? false)
                        <option value="ios">iOS</option>
                        <option value="both">Android + iOS</option>
                    @endif
                </select>
                @if(! ($iosBuildSupported ?? false))
                    <small class="text-muted d-block mb-3">{{ __('بناء iOS غير مفعّل حالياً على هذا الخادم؛ متاح Android فقط.') }}</small>
                @endif
                <p class="text-primary font-weight-bold mb-1">{{ $app->app_name }}</p>
                <small class="text-muted">{{ __('apps.build_confirm_note') }}</small>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">{{ __('apps.cancel') }}</button>
                @adminRoute('admin.clinic-apps.trigger-build')<button type="button" class="btn btn-success px-4" id="confirmShowBuildBtn"><i class="fa fa-play mr-1 ml-1"></i> {{ __('apps.confirm_build_submit') }}</button>@endadminRoute
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        $('#triggerShowBuildModal').on('click', function() {
            $('#buildConfirmModal').modal('show');
        });

        $('#confirmShowBuildBtn').on('click', function() {
            $('#buildPlatformValue').val($('#buildPlatform').val());
            $('#buildLogsSkeleton').removeClass('is-skeleton-hidden d-none');
            $('#showBuildForm').submit();
        });
    });
</script>
@endpush
