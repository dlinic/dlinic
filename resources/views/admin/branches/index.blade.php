@extends('layouts.admin.app')

@section('title')
{{ __('branches.branches') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><span class="material-symbols-outlined">location_on</span> {{ __('branches.branches') }}</h1>
            <p class="text-muted mb-0 small">{{ __('branches.index_branch_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item">@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"><span class="material-symbols-outlined sm">home</span></a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('branches.branches') }}</li>
        </ul>
    </div>

    <div class="mb-3">
        @adminRoute('admin.branches.create')<a class="btn btn-primary btn-sm" href="{{ route('admin.branches.create') }}"><span class="material-symbols-outlined sm">add</span> {{ __('branches.create_new') }}</a>@endadminRoute
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.branches.index')<form method="GET" action="{{ route('admin.branches.index') }}">
                <div class="row align-items-end">
                    <div class="col-md-4 form-group mb-md-0">
                        <label>{{ __('branches.search_label') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('branches.search_placeholder') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 form-group mb-md-0">
                        <label>{{ __('branches.clinic') }}</label>
                        <select name="clinic_id" class="form-control form-control-sm">
                            <option value="">{{ __('branches.all_clinics') }}</option>
                            @foreach($clinics as $clinic)
                                <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-md-0">
                        <label>{{ __('branches.status') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('branches.all_statuses') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('branches.active') }}</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('branches.inactive') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-0 d-flex align-items-end" style="gap: 8px;">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><span class="material-symbols-outlined sm">search</span> {{ __('branches.search') }}</button>
                        @adminRoute('admin.branches.index')<a href="{{ route('admin.branches.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm flex-fill"><span class="material-symbols-outlined sm">refresh</span> {{ __('branches.reset') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Data Table Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered" id="branchesTable">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('branches.branch_id') }}</th>
                                    <th>{{ __('branches.name') }}</th>
                                    <th>{{ __('branches.clinic') }}</th>
                                    <th>{{ __('branches.phone') }}</th>
                                    <th>{{ __('branches.address') }}</th>
                                    <th style="width: 130px;">{{ __('branches.status') }}</th>
                                    <th style="width: 100px;">{{ __('branches.appointments_count') }}</th>
                                    <th>{{ __('branches.created_at') }}</th>
                                    <th>{{ __('branches.updated_at') }}</th>
                                    <th style="width: 220px;">{{ __('branches.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($branches as $branch)
                                <tr>
                                    <td><strong>#{{ $branch->id }}</strong></td>
                                    <td>
                                        @adminRoute('admin.branches.show')<a href="{{ route('admin.branches.show', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]) }}" class="font-weight-bold text-dark">
                                            {{ $branch->name }}
                                        </a>@endadminRoute
                                    </td>
                                    <td>
                                        @if($branch->clinic)
                                            @adminRoute('admin.clinics.show')<a href="{{ route('admin.clinics.show', $branch->clinic) }}" class="badge badge-info p-2" style="font-size: 13px;">
                                                <i class="fa fa-hospital-o"></i> {{ $branch->clinic->name }}
                                            </a>@endadminRoute
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($branch->phone)
                                            <dir dir="ltr" class="text-right d-inline-block">{{ $branch->phone }}</dir>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td><small class="text-secondary">{{ Str::limit($branch->address, 40) }}</small></td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            @adminRoute('admin.branches.toggle-status')<input type="checkbox" class="custom-control-input toggle-status"
                                                   id="statusSwitch-{{ $branch->clinic_id }}-{{ $branch->id }}"
                                                   data-id="{{ $branch->id }}"
                                                   data-clinic-id="{{ $branch->clinic_id }}"
                                                   {{ $branch->status === 'active' ? 'checked' : '' }}>@endadminRoute
                                            <label class="custom-control-label" for="statusSwitch-{{ $branch->clinic_id }}-{{ $branch->id }}" style="cursor: pointer;">
                                                <span class="badge {{ $branch->status === 'active' ? 'badge-success' : 'badge-danger' }}" id="statusBadge-{{ $branch->clinic_id }}-{{ $branch->id }}">
                                                    {{ $branch->status === 'active' ? __('branches.active') : __('branches.inactive') }}
                                                </span>
                                            </label>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-pill badge-primary p-2" style="font-size: 13px;">
                                            <i class="fa fa-calendar"></i> {{ $branch->appointments_count }}
                                        </span>
                                    </td>
                                    <td><small>{{ $branch->created_at ? $branch->created_at->format('Y-m-d') : '-' }}</small></td>
                                    <td><small>{{ $branch->updated_at ? $branch->updated_at->format('Y-m-d') : '-' }}</small></td>
                                    <td>
                                        @adminRoute('admin.branches.show')<a class="btn btn-sm btn-info" href="{{ route('admin.branches.show', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]) }}" title="{{ __('branches.show') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.branches.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.branches.edit', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]) }}" title="{{ __('branches.edit') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.branches.destroy')<form action="{{ route('admin.branches.destroy', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]) }}" method="POST" class="delete-form d-inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="clinic_id" value="{{ $branch->clinic_id }}">
                                            <button type="submit" class="btn btn-sm btn-danger" title="{{ __('branches.delete') }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>@endadminRoute
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted p-4">{{ __('branches.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="10" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $branches->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Branch Status Toggle Confirmation Modal -->
<div class="modal fade" id="branchStatusConfirmModal" tabindex="-1" role="dialog" aria-labelledby="branchStatusConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header text-white" id="statusModalHeader">
                <h5 class="modal-title" id="branchStatusConfirmModalLabel">
                    <i class="fa fa-exclamation-triangle"></i>
                    <span id="statusModalTitle"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fa mb-3" id="statusModalIcon" style="font-size: 3rem;"></i>
                <h5 class="mb-3 mt-2" id="statusModalMsg"></h5>
                <div class="alert alert-warning text-right small mb-0" id="statusModalWarningContainer">
                    <strong>{{ __('branches.disable_warning_title') }}</strong>
                    <ul class="mb-0 pr-3 mt-1" style="list-style-type: arabic-indic;">
                        <li>{{ __('branches.disable_warning_1') }}</li>
                        <li>{{ __('branches.disable_warning_2') }}</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('branches.cancel') }}</button>
                <button type="button" id="confirmBranchStatusChangeBtn" class="btn font-weight-bold"></button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        // Status Toggle Confirmation
        let targetSwitch = null;
        let targetId = null;
        let targetClinicId = null;
        let targetStatus = null;

        $('.toggle-status').on('click', function(e) {
            e.preventDefault(); // Prevent direct switch toggling

            targetSwitch = $(this);
            targetId = targetSwitch.data('id');
            targetClinicId = targetSwitch.data('clinic-id');
            let isCurrentChecked = targetSwitch.prop('checked');

            // Deduce targetStatus:
            targetStatus = isCurrentChecked ? 'active' : 'inactive';

            if (targetStatus === 'inactive') {
                // Setup modal for deactivation
                $('#statusModalHeader').removeClass('bg-success').addClass('bg-danger');
                $('#statusModalTitle').text("{{ __('branches.confirm_disable_title') }}");
                $('#statusModalIcon').removeClass('fa-check-circle text-success').addClass('fa-power-off text-danger');
                $('#statusModalMsg').text("{{ __('branches.confirm_disable_msg') }}");
                $('#statusModalWarningContainer').show();
                $('#confirmBranchStatusChangeBtn').removeClass('btn-success').addClass('btn-danger').text("{{ __('branches.confirm_disable_btn') }}");
            } else {
                // Setup modal for activation
                $('#statusModalHeader').removeClass('bg-danger').addClass('bg-success');
                $('#statusModalTitle').text("{{ __('branches.confirm_enable_title') }}");
                $('#statusModalIcon').removeClass('fa-power-off text-danger').addClass('fa-check-circle text-success');
                $('#statusModalMsg').text("{{ __('branches.confirm_enable_msg') }}");
                $('#statusModalWarningContainer').hide();
                $('#confirmBranchStatusChangeBtn').removeClass('btn-danger').addClass('btn-success').text("{{ __('branches.confirm_enable_btn') }}");
            }

            $('#branchStatusConfirmModal').modal('show');
        });

        $('#confirmBranchStatusChangeBtn').on('click', function() {
            $('#branchStatusConfirmModal').modal('hide');
            executeBranchStatusToggle();
        });

        function executeBranchStatusToggle() {
            if (!targetSwitch || !targetId || !targetStatus) return;

            const switchForRequest = targetSwitch;
            const idForRequest = targetId;
            const clinicForRequest = targetClinicId;
            const statusForRequest = targetStatus;
            if (switchForRequest.prop('disabled')) return;
            switchForRequest.prop('disabled', true);
            var url = "{{ route('admin.branches.toggle-status', ':id') }}".replace(':id', idForRequest);
            var badge = $(document.getElementById('statusBadge-' + clinicForRequest + '-' + idForRequest));

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    clinic_id: clinicForRequest,
                    status: statusForRequest
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (data.status === 'active') {
                            switchForRequest.prop('checked', true);
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('branches.active') }}");
                        } else {
                            switchForRequest.prop('checked', false);
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('branches.inactive') }}");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        switchForRequest.prop('checked', statusForRequest !== 'active');
                    }
                },
                error: function(xhr) {
                    switchForRequest.prop('checked', statusForRequest !== 'active');
                    var errorMsg = xhr.responseJSON ? xhr.responseJSON.message : "{{ __('branches.status_update_error') }}";
                    if (typeof toastr !== "undefined") {
                        toastr.error(errorMsg);
                    }
                },
                complete: function() { switchForRequest.prop('disabled', false); }
            });
        }
    });
</script>
@endpush
