@extends('layouts.admin.app')

@section('title')
{{ __('apps.white_label_factory') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-mobile text-primary"></i> {{ __('apps.white_label_factory') }}</h1>
            <p class="text-muted mb-0">{{ __('apps.apps_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('apps.white_label_factory') }}</a></li>
        </ul>
    </div>

    <!-- Actions & Filter Bar -->
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="tile p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-secondary"><i class="fa fa-filter"></i> {{ __('apps.filter_and_manage') }}</h5>
                    @adminRoute('admin.clinics.index')<a href="{{ route('admin.clinics.index') }}" class="btn btn-primary" title="{{ __('apps.create_new_hint') }}">
                        <i class="fa fa-plus-circle"></i> {{ __('apps.create_new') }}
                    </a>@endadminRoute
                </div>

                @adminRoute('admin.clinic-apps.index')<form method="GET" action="{{ route('admin.clinic-apps.index') }}" class="row">
                    <div class="col-md-4 form-group">
                        <label><strong>{{ __('apps.clinic') }}</strong></label>
                        <select name="clinic_id" class="form-control">
                            <option value="">-- {{ __('apps.all_clinics') }} --</option>
                            @foreach($clinics as $c)
                                <option value="{{ $c->id }}" {{ isset($filters['clinic_id']) && $filters['clinic_id'] == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->doctor_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 form-group">
                        <label><strong>{{ __('apps.status') }}</strong></label>
                        <select name="status" class="form-control">
                            <option value="">-- {{ __('apps.all_statuses') }} --</option>
                            <option value="draft" {{ isset($filters['status']) && $filters['status'] === 'draft' ? 'selected' : '' }}>{{ __('apps.status_draft') }}</option>
                                <option value="building" {{ isset($filters['status']) && $filters['status'] === 'building' ? 'selected' : '' }}>{{ __('apps.status_building') }}</option>
                                <option value="failed" {{ isset($filters['status']) && $filters['status'] === 'failed' ? 'selected' : '' }}>{{ __('apps.status_failed') }}</option>
                            <option value="ready" {{ isset($filters['status']) && $filters['status'] === 'ready' ? 'selected' : '' }}>{{ __('apps.status_ready') }}</option>
                            <option value="submitted" {{ isset($filters['status']) && $filters['status'] === 'submitted' ? 'selected' : '' }}>{{ __('apps.status_submitted') }}</option>
                            <option value="in_review" {{ isset($filters['status']) && $filters['status'] === 'in_review' ? 'selected' : '' }}>{{ __('apps.status_in_review') }}</option>
                            <option value="published" {{ isset($filters['status']) && $filters['status'] === 'published' ? 'selected' : '' }}>{{ __('apps.status_published') }}</option>
                            <option value="rejected" {{ isset($filters['status']) && $filters['status'] === 'rejected' ? 'selected' : '' }}>{{ __('apps.status_rejected') }}</option>
                        </select>
                    </div>

                    <div class="col-md-3 form-group">
                        <label><strong>{{ __('apps.search') }}</strong></label>
                        <input type="text" name="search" class="form-control" placeholder="{{ __('apps.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">
                    </div>

                    <div class="col-md-2 form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-search"></i> {{ __('apps.filter_button') }}</button>
                    </div>
                </form>@endadminRoute
            </div>
        </div>
    </div>

    <!-- Main Table View -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-cubes"></i> {{ __('apps.registered_apps_list') }}</h3>
                <div class="tile-body">
                    @if($apps->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered text-center align-middle">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('apps.icon_branding') }}</th>
                                    <th>{{ __('apps.app_and_clinic') }}</th>
                                    <th>{{ __('apps.package_and_bundle') }}</th>
                                    <th>{{ __('apps.version_and_build') }}</th>
                                    <th>{{ __('apps.colors') }}</th>
                                    <th>{{ __('apps.publishing_status') }}</th>
                                    <th>{{ __('apps.build_factory_col') }}</th>
                                    <th>{{ __('apps.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($apps as $index => $app)
                                <tr>
                                    <td>{{ $apps->firstItem() + $index }}</td>
                                    <td>
                                        @if($app->icon)
                                            <img src="{{ $app->icon_thumbnail_url }}" data-fallback-src="{{ $app->icon_url }}" alt="{{ $app->app_name }}" width="48" height="48" loading="lazy" decoding="async" class="rounded shadow-sm" style="width: 48px; height: 48px; object-fit: cover;">
                                        @else
                                            <div class="rounded d-inline-flex align-items-center justify-content-center bg-secondary text-white font-weight-bold" style="width: 48px; height: 48px;">
                                                <i class="fa fa-mobile fa-2x"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @adminRoute('admin.clinic-apps.show')<a href="{{ route('admin.clinic-apps.show', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]) }}" class="font-weight-bold text-primary">
                                            {{ $app->app_name }}
                                        </a>@endadminRoute
                                        <br><small class="text-muted"><i class="fa fa-hospital-o"></i> {{ $app->clinic ? $app->clinic->name : '-' }} ({{ $app->clinic ? $app->clinic->doctor_name : '' }})</small>
                                    </td>
                                    <td class="text-left font-monospace">
                                        <small class="d-block text-success"><strong>Android:</strong> <code>{{ $app->android_package_name ?: '-' }}</code></small>
                                        <small class="d-block text-dark"><strong>iOS:</strong> <code>{{ $app->ios_bundle_id ?: '-' }}</code></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-info">v{{ $app->version ?: '1.0.0' }}</span>
                                        <br><small class="text-muted">Build #{{ $app->build_number ?: 1 }}</small>
                                    </td>
                                    <td>
                                        <span class="d-inline-block rounded-circle border shadow-sm" style="width: 18px; height: 18px; background-color: {{ $app->primary_color }}" title="Primary: {{ $app->primary_color }}"></span>
                                        @if($app->secondary_color)
                                            <span class="d-inline-block rounded-circle border shadow-sm ml-1" style="width: 18px; height: 18px; background-color: {{ $app->secondary_color }}" title="Secondary: {{ $app->secondary_color }}"></span>
                                        @endif
                                    </td>
                                    <td>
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
                                        <span class="badge {{ $statusBadges[$app->status] ?? 'badge-secondary' }} p-2">
                                            {{ __('apps.status_' . $app->status) }}
                                        </span>
                                        @if($app->status === 'rejected' && $app->rejection_reason)
                                            <i class="fa fa-exclamation-triangle text-danger ml-1" title="{{ $app->rejection_reason }}"></i>
                                        @endif
                                    </td>
                                    <td>
                                        @adminRoute('admin.clinic-apps.trigger-build')<form id="buildForm-{{ $app->clinic_id }}-{{ $app->id }}" action="{{ route('admin.clinic-apps.trigger-build', ['clinic_app' => $app->id, 'clinic_id' => $app->clinic_id]) }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="clinic_id" value="{{ $app->clinic_id }}">
                                            <input type="hidden" name="platform" value="android">
                                        </form>@endadminRoute
                                        @adminRoute('admin.clinic-apps.trigger-build')<button type="button" class="btn btn-sm btn-outline-success font-weight-bold open-build-modal" data-id="{{ $app->clinic_id }}-{{ $app->id }}" data-name="{{ $app->app_name }}" title="{{ __('apps.trigger_build') }}" @if($app->status === 'building') disabled @endif>
                                            <i class="fa fa-play mr-1"></i> {{ $app->status === 'building' ? __('apps.status_building') : __('apps.build_aab_ipa') }}
                                        </button>@endadminRoute
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            @adminRoute('admin.clinic-apps.show')<a href="{{ route('admin.clinic-apps.show', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]) }}" class="btn btn-sm btn-info" title="{{ __('apps.details_and_logs') }}">
                                                <i class="fa fa-eye"></i>
                                            </a>@endadminRoute
                                            @adminRoute('admin.clinic-apps.edit')<a href="{{ route('admin.clinic-apps.edit', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]) }}" class="btn btn-sm btn-warning" title="{{ __('apps.edit_config_branding') }}">
                                                <i class="fa fa-pencil"></i>
                                            </a>@endadminRoute
                                            @adminRoute('admin.clinic-apps.update-publishing-status')<button type="button" class="btn btn-sm btn-dark open-status-modal" data-id="{{ $app->id }}" data-clinic-id="{{ $app->clinic_id }}" data-status="{{ $app->status }}" data-play="{{ $app->google_play_url }}" data-appstore="{{ $app->app_store_url }}" data-reason="{{ $app->rejection_reason }}" title="{{ __('apps.update_store_status') }}">
                                                <i class="fa fa-upload"></i>
                                            </button>@endadminRoute
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="9" />
                        </table>
                    </div>
                    <div class="d-flex justify-content-center">
                        {{ $apps->links() }}
                    </div>
                    @else
                    <div class="alert alert-info text-center py-4 mb-0">
                        <i class="fa fa-info-circle fa-2x mb-2 d-block"></i>
                        {{ __('apps.no_records') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

<!-- Modal: Change Store Status & Links -->
<div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="statusForm" method="POST" action="">
                @csrf
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="statusModalLabel"><i class="fa fa-upload mr-1 ml-1"></i> {{ __('apps.update_store_status_modal_title') }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body py-4">
                    <div class="form-group">
                        <label for="status_select"><strong>{{ __('apps.status') }} <span class="text-danger">*</span></strong></label>
                        <select name="status" id="status_select" class="form-control" required>
                            <option value="draft">{{ __('apps.status_draft') }}</option>
                            <option value="ready">{{ __('apps.status_ready') }}</option>
                            <option value="submitted">{{ __('apps.status_submitted') }}</option>
                            <option value="in_review">{{ __('apps.status_in_review') }}</option>
                            <option value="published">{{ __('apps.status_published') }}</option>
                            <option value="rejected">{{ __('apps.status_rejected') }}</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="google_play_url"><strong>{{ __('apps.google_play_url') }}</strong></label>
                        <input type="url" name="google_play_url" id="google_play_url" class="form-control" placeholder="https://play.google.com/store/apps/details?id=...">
                    </div>

                    <div class="form-group">
                        <label for="app_store_url"><strong>{{ __('apps.app_store_url') }}</strong></label>
                        <input type="url" name="app_store_url" id="app_store_url" class="form-control" placeholder="https://apps.apple.com/app/id...">
                    </div>

                    <div class="form-group d-none" id="rejectionReasonGroup">
                        <label for="rejection_reason" class="text-danger"><strong>{{ __('apps.rejection_reason') }} <span class="text-danger">*</span></strong></label>
                        <textarea name="rejection_reason" id="rejection_reason" class="form-control border-danger" rows="3" placeholder="{{ __('apps.rejection_reason') }}..."></textarea>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">{{ __('apps.cancel') }}</button>
                    <button type="submit" class="btn btn-dark px-4"><i class="fa fa-save mr-1 ml-1"></i> {{ __('apps.save_and_update') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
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
                <label for="indexBuildPlatform">{{ __('المنصة') }}</label>
                <select id="indexBuildPlatform" class="form-control mb-2">
                    <option value="android">Android</option>
                    @if($iosBuildSupported ?? false)
                        <option value="ios">iOS</option>
                        <option value="both">Android + iOS</option>
                    @endif
                </select>
                @if(! ($iosBuildSupported ?? false))
                    <small class="text-muted d-block mb-3">{{ __('بناء iOS غير مفعّل حالياً على هذا الخادم؛ متاح Android فقط.') }}</small>
                @endif
                <p class="text-primary font-weight-bold mb-1" id="buildAppNameDisplay"></p>
                <small class="text-muted">{{ __('apps.build_confirm_note') }}</small>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">{{ __('apps.cancel') }}</button>
                <button type="button" class="btn btn-success px-4" id="confirmBuildBtn"><i class="fa fa-play mr-1 ml-1"></i> {{ __('apps.confirm_build_submit') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        var appIdToBuild = null;

        $('.open-build-modal').on('click', function() {
            appIdToBuild = $(this).data('id');
            var appName = $(this).data('name');
            $('#buildAppNameDisplay').text(appName);
            $('#buildConfirmModal').modal('show');
        });

        $('#confirmBuildBtn').on('click', function() {
            if (appIdToBuild) {
                $('#buildForm-' + appIdToBuild).find('[name=platform]').val($('#indexBuildPlatform').val());
                $('#buildForm-' + appIdToBuild).submit();
            }
        });

        $('.open-status-modal').on('click', function() {
            var appId = $(this).data('id');
            var clinicId = $(this).data('clinic-id');
            var status = $(this).data('status');
            var play = $(this).data('play');
            var appstore = $(this).data('appstore');
            var reason = $(this).data('reason');

            var actionUrl = "{{ route('admin.clinic-apps.update-publishing-status', ':id') }}".replace(':id', appId) + '?clinic_id=' + encodeURIComponent(clinicId || '');
            $('#statusForm').attr('action', actionUrl);

            $('#status_select').val(status).trigger('change');
            $('#google_play_url').val(play);
            $('#app_store_url').val(appstore);
            $('#rejection_reason').val(reason);

            $('#statusModal').modal('show');
        });

        $('#status_select').on('change', function() {
            if ($(this).val() === 'rejected') {
                $('#rejectionReasonGroup').removeClass('d-none');
            } else {
                $('#rejectionReasonGroup').addClass('d-none');
            }
        });
    });
</script>
@endpush
