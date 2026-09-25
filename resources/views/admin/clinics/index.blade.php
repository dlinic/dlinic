@extends('layouts.admin.app')

@section('title')
{{ __('clinics.clinics') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-hospital-o"></i> {{ __('clinics.clinics') }}</h1>
            <p class="text-muted mb-0">{{ __('clinics.index_clinic_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item active"><a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a></li>
        </ul>
    </div>

    @php
        $expiringContracts = app(\App\Services\Admin\ClinicService::class)->checkExpiringContracts();
    @endphp
    @if(count($expiringContracts) > 0)
        <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
            <h5 class="alert-heading text-dark font-weight-bold"><i class="fa fa-exclamation-triangle"></i> {{ __('clinics.contract_expiring_alerts') }}</h5>
            <ul class="mb-0 pr-3 text-dark">
                @foreach($expiringContracts as $item)
                    <li class="mb-1">
                        {!! __('clinics.contract_expiring_msg', ['clinic' => e($item['clinic']->name), 'doctor' => e($item['clinic']->doctor_name), 'days' => $item['days_remaining'], 'date' => $item['clinic']->ends_at->format('Y-m-d')]) !!}
                        <a href="{{ route('admin.clinics.edit', $item['clinic']) }}" class="badge badge-danger p-1 text-white font-weight-bold ml-2">
                            <i class="fa fa-edit"></i> {{ __('clinics.renew_contract_now') }}
                        </a>
                    </li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="mb-3">
        <a class="btn btn-primary btn-sm" href="{{ route('admin.clinics.create') }}"><i class="fa fa-plus"></i> {{ __('clinics.create_new') }}</a>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            <form method="GET" action="{{ route('admin.clinics.index') }}">
                <div class="row">
                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('clinics.search') }}</strong></label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('clinics.search') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('clinics.status') }}</strong></label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_statuses') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('clinics.active') }}</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('clinics.suspended') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('clinics.specialty') }}</strong></label>
                        <select name="specialty_id" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_specialties') }}</option>
                            @foreach($specialties as $specialty)
                            <option value="{{ $specialty->id }}" {{ request('specialty_id') == $specialty->id ? 'selected' : '' }}>{{ $specialty->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('clinics.package') }}</strong></label>
                        <select name="package_id" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_packages') }}</option>
                            @foreach($packages as $package)
                            <option value="{{ $package->id }}" {{ request('package_id') == $package->id ? 'selected' : '' }}>{{ $package->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('clinics.app_type') }}</strong></label>
                        <select name="app_type" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_types') }}</option>
                            <option value="white_label" {{ request('app_type') === 'white_label' ? 'selected' : '' }}>{{ __('clinics.white_label') }}</option>
                            <option value="workspace" {{ request('app_type') === 'workspace' ? 'selected' : '' }}>{{ __('clinics.workspace') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('clinics.contract_date') }}</strong></label>
                        <input type="date" name="contract_date" class="form-control form-control-sm" value="{{ request('contract_date') }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12 d-flex justify-content-end" style="gap: 6px;">
                        <button type="submit" class="btn btn-primary btn-sm px-4"><i class="fa fa-search"></i> {{ __('clinics.search') }}</button>
                        <a href="{{ route('admin.clinics.index') }}" class="btn btn-secondary btn-sm px-4"><i class="fa fa-refresh"></i> {{ __('clinics.reset_btn') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Clinics Table -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th style="white-space: nowrap;">{{ __('clinics.clinic_id') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.doctor_name') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.name') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.specialty') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.doctor_phone') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.current_package') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.app_type') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.status') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.contract_period') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.app_status') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.created_at') }}</th>
                                    <th style="white-space: nowrap;">{{ __('clinics.updated_at') }}</th>
                                    <th class="text-center" style="min-width: 155px; white-space: nowrap;">{{ __('clinics.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($clinics as $clinic)
                                @php
                                    $activeBilling = $clinic->activeSubscription;
                                    $currentPackageName = $activeBilling && $activeBilling->package ? $activeBilling->package->name : '-';
                                @endphp
                                <tr>
                                    <td><strong>#{{ $clinic->id }}</strong></td>
                                    <td><strong>{{ $clinic->doctor_name }}</strong></td>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 10px; white-space: nowrap;">
                                            @if($clinic->logo)
                                                <img src="{{ asset('storage/' . $clinic->logo) }}" alt="Logo" class="rounded-circle flex-shrink-0" style="width: 32px; height: 32px; object-fit: cover;">
                                            @else
                                                <span class="badge badge-secondary flex-shrink-0" style="background-color: {{ $clinic->primary_color }}; color: #fff; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%;">
                                                    <i class="fa fa-hospital-o"></i>
                                                </span>
                                            @endif
                                            <strong class="text-dark">{{ $clinic->name }}</strong>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></td>
                                    <td><dir dir="ltr" class="text-right d-inline-block">{{ $clinic->doctor_phone }}</dir></td>
                                    <td>
                                        <span class="badge badge-dark p-2" style="font-size: 12px; white-space: nowrap;">
                                            <i class="fa fa-archive"></i> {{ $currentPackageName }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $clinic->app_type === 'workspace' ? 'badge-secondary' : 'badge-primary' }}">
                                            {{ $clinic->app_type === 'workspace' ? __('clinics.workspace') : __('clinics.white_label') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input toggle-status" 
                                                   id="statusSwitch-{{ $clinic->slug }}" 
                                                   data-slug="{{ $clinic->slug }}" 
                                                   {{ $clinic->status === 'active' ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="statusSwitch-{{ $clinic->slug }}" style="cursor: pointer;">
                                                <span class="badge {{ $clinic->status === 'active' ? 'badge-success' : 'badge-danger' }}" id="statusBadge-{{ $clinic->slug }}">
                                                    {{ $clinic->status === 'active' ? __('clinics.active') : __('clinics.suspended') }}
                                                </span>
                                            </label>
                                        </div>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <div class="small">
                                            <span class="text-muted">{{ __('clinics.from') }}:</span> <strong class="text-dark">{{ $clinic->starts_at ? $clinic->starts_at->format('Y-m-d') : '-' }}</strong>
                                        </div>
                                        <div class="small">
                                            <span class="text-muted">{{ __('clinics.to') }}:</span> <strong class="text-dark">{{ $clinic->ends_at ? $clinic->ends_at->format('Y-m-d') : '-' }}</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning">{{ $clinic->app ? $clinic->app->status : 'draft' }}</span>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <div class="small font-weight-bold text-dark">{{ $clinic->created_at ? $clinic->created_at->format('Y-m-d') : '-' }}</div>
                                        <div class="small text-muted"><i class="fa fa-user-circle-o"></i> {{ $clinic->user ? $clinic->user->name : 'Master Admin' }}</div>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <small class="text-muted">{{ $clinic->updated_at ? $clinic->updated_at->format('Y-m-d H:i') : '-' }}</small>
                                    </td>
                                    <td class="text-center">
                                        <div class="table-actions">
                                            <a class="btn btn-sm btn-info" href="{{ route('admin.clinics.show', $clinic) }}" title="{{ __('clinics.show') }}"><i class="fa fa-eye"></i></a>
                                            <a class="btn btn-sm btn-dark" href="{{ route('admin.clinics.edit', $clinic) }}" title="{{ __('clinics.edit') }}"><i class="fa fa-edit"></i></a>
                                            
                                            <!-- Package Change Trigger Button -->
                                            <button type="button" class="btn btn-sm btn-warning open-package-modal" data-slug="{{ $clinic->slug }}" data-name="{{ $clinic->name }}" title="{{ __('clinics.btn_package') }}">
                                                <i class="fa fa-cubes"></i>
                                            </button>

                                            <form action="{{ route('admin.clinics.destroy', $clinic) }}" method="POST" class="delete-form d-inline-block m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('clinics.delete') }}"><i class="fa fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="13" class="text-center text-muted p-4">{{ __('clinics.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $clinics->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Status Toggle Confirmation Modal -->
<div class="modal fade" id="statusConfirmModal" tabindex="-1" role="dialog" aria-labelledby="statusConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="statusConfirmModalLabel"><i class="fa fa-exclamation-triangle"></i> {{ __('clinics.confirm_suspend_title') }}</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fa fa-power-off fa-3x text-danger mb-3"></i>
                <h5 class="mb-3">{{ __('clinics.confirm_suspend_msg') }}</h5>
                <div class="alert alert-warning text-right small mb-0">
                    <strong>{{ __('clinics.suspend_warning_title') }}</strong>
                    <ul class="mb-0 pr-3 mt-1" style="list-style-type: arabic-indic;">
                        <li>{{ __('clinics.suspend_warning_1') }}</li>
                        <li>{{ __('clinics.suspend_warning_2') }}</li>
                        <li>{{ __('clinics.suspend_warning_3') }}</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('clinics.cancel') }}</button>
                <button type="button" id="confirmStatusChangeBtn" class="btn btn-danger font-weight-bold">{{ __('clinics.confirm_suspend_btn') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Package Change Preview Modal -->
<div class="modal fade" id="packageChangeModal" tabindex="-1" role="dialog" aria-labelledby="packageChangeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="packageChangeModalLabel"><i class="fa fa-cubes"></i> {{ __('clinics.change_package_title') }}<span id="modalClinicName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="packageChangeForm">
                    @csrf
                    <input type="hidden" id="modalClinicSlug" name="clinic_slug">

                    <div class="form-group">
                        <label for="selectNewPackage" class="font-weight-bold">{{ __('clinics.select_new_package') }}</label>
                        <select id="selectNewPackage" name="package_id" class="form-control" required>
                            <option value="">{{ __('clinics.select_new_package_placeholder') }}</option>
                            @foreach($packages as $package)
                                <option value="{{ $package->id }}">{{ $package->name }} ({{ number_format($package->price, 2) }} {{ __('clinics.egp') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Spinner Loader -->
                    <div id="previewLoader" class="text-center my-4 d-none">
                        <i class="fa fa-spinner fa-spin fa-2x text-warning"></i>
                        <p class="text-muted mt-2">{{ __('clinics.analyzing_package_diff') }}</p>
                    </div>

                    <!-- Preview Container -->
                    <div id="previewContainer" class="d-none">
                        <div class="alert alert-info py-2 small">
                            <i class="fa fa-info-circle"></i> {{ __('clinics.package_invoice_warning') }}
                        </div>

                        <!-- 1. Features To Be Activated -->
                        <div class="card mb-3 border-success">
                            <div class="card-header bg-success text-white font-weight-bold py-2">
                                <i class="fa fa-plus-circle"></i> {{ __('clinics.new_features_activation') }}
                            </div>
                            <div class="card-body py-2">
                                <ul id="toBeActivatedList" class="mb-0 text-success font-weight-bold pl-3"></ul>
                            </div>
                        </div>

                        <!-- 2. Features Remaining Active -->
                        <div class="card mb-3 border-info">
                            <div class="card-header bg-info text-white font-weight-bold py-2">
                                <i class="fa fa-check-circle"></i> {{ __('clinics.existing_features_retained') }}
                            </div>
                            <div class="card-body py-2">
                                <ul id="toRemainActiveList" class="mb-0 text-info pl-3"></ul>
                            </div>
                        </div>

                        <!-- 3. Candidate Features for Disabling -->
                        <div class="card mb-3 border-danger">
                            <div class="card-header bg-danger text-white font-weight-bold py-2">
                                <i class="fa fa-exclamation-triangle"></i> {{ __('clinics.features_candidate_for_deactivation') }}
                            </div>
                            <div class="card-body py-2">
                                <p class="small text-muted mb-2">{{ __('clinics.addons_retained_warning') }}</p>
                                <div id="candidatesForDisablingContainer"></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('clinics.cancel') }}</button>
                <button type="button" id="confirmPackageChangeBtn" class="btn btn-warning font-weight-bold" disabled>
                    <i class="fa fa-check"></i> {{ __('clinics.confirm_apply_package') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        var currentClinicSlug = '';

        // Status Toggle Confirmation
        let targetSwitch = null;
        let targetSlug = null;
        let targetStatus = null;

        $('.toggle-status').on('click', function(e) {
            e.preventDefault(); // Prevent direct switch toggling
            
            targetSwitch = $(this);
            targetSlug = targetSwitch.data('slug');
            let isCurrentChecked = targetSwitch.prop('checked');
            
            // Note: Since preventDefault was called, the switch visually represents the NEXT state on click.
            // Let's deduce targetStatus:
            targetStatus = isCurrentChecked ? 'active' : 'suspended';
            
            if (targetStatus === 'suspended') {
                // Show warning modal
                $('#statusConfirmModal').modal('show');
            } else {
                executeStatusToggle();
            }
        });

        $('#confirmStatusChangeBtn').on('click', function() {
            $('#statusConfirmModal').modal('hide');
            executeStatusToggle();
        });

        function executeStatusToggle() {
            if (!targetSwitch || !targetSlug || !targetStatus) return;

            var url = "{{ route('admin.clinics.toggle-status', ':slug') }}".replace(':slug', targetSlug);
            var badge = $('#statusBadge-' + targetSlug);

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    status: targetStatus
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (targetStatus === 'active') {
                            targetSwitch.prop('checked', true);
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('clinics.active') }}");
                        } else {
                            targetSwitch.prop('checked', false);
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('clinics.suspended') }}");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        targetSwitch.prop('checked', targetStatus !== 'active');
                    }
                },
                error: function() {
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('clinics.status_change_error') }}");
                    }
                    targetSwitch.prop('checked', targetStatus !== 'active');
                }
            });
        }

        // Open Package Modal
        $('.open-package-modal').on('click', function() {
            currentClinicSlug = $(this).data('slug');
            var clinicName = $(this).data('name');

            $('#modalClinicSlug').val(currentClinicSlug);
            $('#modalClinicName').text(clinicName);
            $('#selectNewPackage').val('');
            $('#previewContainer').addClass('d-none');
            $('#confirmPackageChangeBtn').prop('disabled', true);

            $('#packageChangeModal').modal('show');
        });

        // Package Selection Changed -> Preview Diff via AJAX
        $('#selectNewPackage').on('change', function() {
            var packageId = $(this).val();
            if (!packageId) {
                $('#previewContainer').addClass('d-none');
                $('#confirmPackageChangeBtn').prop('disabled', true);
                return;
            }

            $('#previewLoader').removeClass('d-none');
            $('#previewContainer').addClass('d-none');

            var previewUrl = "{{ route('admin.clinics.preview-package-change', ':slug') }}".replace(':slug', currentClinicSlug);

            $.ajax({
                type: "POST",
                url: previewUrl,
                data: {
                    _token: "{{ csrf_token() }}",
                    package_id: packageId
                },
                success: function(res) {
                    $('#previewLoader').addClass('d-none');
                    if (res.success) {
                        // Render 1. To be activated
                        var activeHtml = '';
                        if (res.to_be_activated.length > 0) {
                            $.each(res.to_be_activated, function(i, feat) {
                                activeHtml += '<li>' + feat.name + ' (<code>' + feat.key + '</code>)</li>';
                            });
                        } else {
                            activeHtml = '<li class="text-muted font-weight-normal">{{ __('clinics.no_new_features_added') }}</li>';
                        }
                        $('#toBeActivatedList').html(activeHtml);

                        // Render 2. To remain active
                        var remainHtml = '';
                        if (res.to_remain_active.length > 0) {
                            $.each(res.to_remain_active, function(i, feat) {
                                remainHtml += '<li>' + feat.name + ' (<code>' + feat.key + '</code>)</li>';
                            });
                        } else {
                            remainHtml = '<li class="text-muted">{{ __('clinics.no_common_features') }}</li>';
                        }
                        $('#toRemainActiveList').html(remainHtml);

                        // Render 3. Candidates for disabling with checkboxes
                        var disableHtml = '';
                        if (res.candidates_for_disabling.length > 0) {
                            $.each(res.candidates_for_disabling, function(i, feat) {
                                disableHtml += '<div class="custom-control custom-checkbox mb-1">' +
                                    '<input type="checkbox" class="custom-control-input disable-feat-checkbox" id="disableFeat-' + feat.id + '" name="disable_feature_ids[]" value="' + feat.id + '" checked>' +
                                    '<label class="custom-control-label font-weight-bold text-danger" for="disableFeat-' + feat.id + '" style="cursor:pointer;">' +
                                        feat.name + ' (<code>' + feat.key + '</code>) - <span class="text-secondary small">{{ __('clinics.check_to_disable_addon') }}</span>' +
                                    '</label>' +
                                '</div>';
                            });
                        } else {
                            disableHtml = '<p class="text-success mb-0 font-weight-bold"><i class="fa fa-check"></i> {{ __('clinics.no_candidate_features_deactivation') }}</p>';
                        }
                        $('#candidatesForDisablingContainer').html(disableHtml);

                        $('#previewContainer').removeClass('d-none');
                        $('#confirmPackageChangeBtn').prop('disabled', false);
                    }
                },
                error: function() {
                    $('#previewLoader').addClass('d-none');
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('clinics.package_preview_error') }}");
                    }
                }
            });
        });

        // Confirm Package Change
        $('#confirmPackageChangeBtn').on('click', function() {
            var packageId = $('#selectNewPackage').val();
            if (!packageId) return;

            var disableFeatureIds = [];
            $('.disable-feat-checkbox:checked').each(function() {
                disableFeatureIds.push($(this).val());
            });

            var confirmUrl = "{{ route('admin.clinics.change-package', ':slug') }}".replace(':slug', currentClinicSlug);

            $.ajax({
                type: "POST",
                url: confirmUrl,
                data: {
                    _token: "{{ csrf_token() }}",
                    package_id: packageId,
                    disable_feature_ids: disableFeatureIds
                },
                success: function(res) {
                    if (res.success) {
                        $('#packageChangeModal').modal('hide');
                        if (typeof toastr !== "undefined") {
                            toastr.success(res.message);
                        }
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    }
                },
                error: function() {
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('clinics.package_change_error') }}");
                    }
                }
            });
        });
    });
</script>
@endpush
