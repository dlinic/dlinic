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
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.clinics.index')<a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a>@endadminRoute</li>
        </ul>
    </div>

    @if(!empty($expiringContracts))
        <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
            <h5 class="alert-heading text-dark font-weight-bold"><i class="fa fa-exclamation-triangle"></i> {{ __('clinics.contract_expiring_alerts') }}</h5>
            <ul class="mb-0 pr-3 text-dark">
                @foreach($expiringContracts as $item)
                    <li class="mb-1">
                        {!! __('clinics.contract_expiring_msg', ['clinic' => e($item['clinic']->name), 'doctor' => e($item['clinic']->doctor_name), 'days' => $item['days_remaining'], 'date' => $item['clinic']->ends_at->format('Y-m-d')]) !!}
                        @adminRoute('admin.clinics.edit')<a href="{{ route('admin.clinics.edit', $item['clinic']) }}" class="badge badge-danger p-1 text-white font-weight-bold ml-2">
                            <i class="fa fa-edit"></i> {{ __('clinics.renew_contract_now') }}
                        </a>@endadminRoute
                    </li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="mb-3">
        @adminRoute('admin.clinics.create')<a class="btn btn-primary btn-sm" href="{{ route('admin.clinics.create') }}"><i class="fa fa-plus"></i> {{ __('clinics.create_new') }}</a>@endadminRoute
    </div>

    @include('admin.clinics.partials.doctor_credentials_alert')

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.clinics.index')<form method="GET" action="{{ route('admin.clinics.index') }}">
                <div class="row">
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 form-group">
                        <label><strong>{{ __('clinics.search') }}</strong></label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('clinics.search') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 form-group">
                        <label><strong>{{ __('clinics.status') }}</strong></label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_statuses') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('clinics.active') }}</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('clinics.suspended') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 form-group">
                        <label><strong>{{ __('clinics.specialty') }}</strong></label>
                        <select name="specialty_id" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_specialties') }}</option>
                            @foreach($specialties as $specialty)
                            <option value="{{ $specialty->id }}" {{ request('specialty_id') == $specialty->id ? 'selected' : '' }}>{{ $specialty->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 form-group">
                        <label><strong>{{ __('clinics.package') }}</strong></label>
                        <select name="package_id" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_packages') }}</option>
                            @foreach($packages as $package)
                            <option value="{{ $package->id }}" {{ request('package_id') == $package->id ? 'selected' : '' }}>{{ $package->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 form-group">
                        <label><strong>{{ __('clinics.app_type') }}</strong></label>
                        <select name="app_type" class="form-control form-control-sm">
                            <option value="">{{ __('clinics.all_types') }}</option>
                            <option value="white_label" {{ request('app_type') === 'white_label' ? 'selected' : '' }}>{{ __('clinics.white_label') }}</option>
                            <option value="workspace" {{ request('app_type') === 'workspace' ? 'selected' : '' }}>{{ __('clinics.workspace') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 form-group">
                        <label><strong>{{ __('نوع الحساب') }}</strong></label>
                        <select name="account_type" class="form-control form-control-sm">
                            <option value="">{{ __('الكل') }}</option>
                            <option value="live" {{ request('account_type') === 'live' ? 'selected' : '' }}>{{ __('فعلي (Live)') }}</option>
                            <option value="trial" {{ request('account_type') === 'trial' ? 'selected' : '' }}>{{ __('تجريبي (Trial)') }}</option>
                            <option value="awaiting_kyc" {{ request('account_type') === 'awaiting_kyc' ? 'selected' : '' }}>{{ __('دفع وبانتظار الأوراق') }}</option>
                            <option value="trial_expired" {{ request('account_type') === 'trial_expired' ? 'selected' : '' }}>{{ __('تجربة منتهية') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2 form-group">
                        <label><strong>{{ __('clinics.contract_date') }}</strong></label>
                        <input type="date" name="contract_date" class="form-control form-control-sm" value="{{ request('contract_date') }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-12 d-flex flex-wrap justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary btn-sm px-4"><i class="fa fa-search"></i> {{ __('clinics.search') }}</button>
                        @adminRoute('admin.clinics.index')<a href="{{ route('admin.clinics.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm px-4"><i class="fa fa-refresh"></i> {{ __('clinics.reset_btn') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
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
                                            @php
                                                $fallbackAdminLogo = asset('images/dlinic/Dlinic_Symbol_Transparent.webp');
                                                $rawClinicLogo = ltrim((string) ($clinic->logo ?? ''), '/');
                                                $hasClinicLogo = $rawClinicLogo !== '' && (
                                                    str_starts_with($rawClinicLogo, 'http://') ||
                                                    str_starts_with($rawClinicLogo, 'https://') ||
                                                    file_exists(public_path('storage/' . $rawClinicLogo)) ||
                                                    file_exists(public_path($rawClinicLogo))
                                                );
                                                $clinicThumb = $hasClinicLogo ? ($clinic->logo_thumbnail_url ?: $clinic->logo_url) : $fallbackAdminLogo;
                                            @endphp
                                            <img src="{{ $clinicThumb }}" data-fallback-src="{{ $fallbackAdminLogo }}" alt="{{ $clinic->name }}" width="32" height="32" loading="lazy" decoding="async" class="rounded-circle flex-shrink-0" style="width: 32px; height: 32px; object-fit: cover; background: #fff; border: 1px solid #e2e8f0; padding: 2px;">
                                            <strong class="text-dark">{{ $clinic->name }}</strong>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></td>
                                    <td><dir dir="ltr" class="text-right d-inline-block">{{ $clinic->doctor_phone }}</dir></td>
                                    <td>
                                        <span class="badge badge-dark p-2" style="font-size: 12px; white-space: nowrap;">
                                            <i class="fa fa-archive"></i> {{ $currentPackageName }}
                                        </span>
                                        @if($clinic->isAwaitingKycActivation())
                                            <div class="mt-1">
                                                <span class="badge badge-warning text-dark" style="white-space: nowrap;">
                                                    <i class="fa fa-id-card"></i> {{ __('دفع وبانتظار اعتماد الأوراق') }}
                                                </span>
                                            </div>
                                        @elseif($clinic->isExpiredTrial())
                                            <div class="mt-1">
                                                <span class="badge badge-danger" style="white-space: nowrap;">
                                                    <i class="fa fa-clock-o"></i> {{ __('التجربة انتهت') }}
                                                </span>
                                            </div>
                                        @elseif($clinic->isTrial())
                                            <div class="mt-1">
                                                <span class="badge badge-info" style="white-space: nowrap;">
                                                    <i class="fa fa-flask"></i> {{ __('تجريبي • متبقي :days يوم', ['days' => $clinic->trialDaysRemaining() ?? 0]) }}
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $clinic->app_type === 'workspace' ? 'badge-secondary' : 'badge-primary' }}">
                                            {{ $clinic->app_type === 'workspace' ? __('clinics.workspace') : __('clinics.white_label') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            @adminRoute('admin.clinics.toggle-status')<input type="checkbox" class="custom-control-input toggle-status"
                                                   id="statusSwitch-{{ $clinic->slug }}"
                                                   data-slug="{{ $clinic->slug }}"
                                                   {{ $clinic->status === 'active' ? 'checked' : '' }}>@endadminRoute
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
                                            @adminRoute('admin.clinics.show')<a class="btn btn-sm btn-info" href="{{ route('admin.clinics.show', $clinic) }}" title="{{ __('clinics.show') }}"><i class="fa fa-eye"></i></a>@endadminRoute
                                            @adminRoute('admin.clinics.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.clinics.edit', $clinic) }}" title="{{ __('clinics.edit') }}"><i class="fa fa-edit"></i></a>@endadminRoute

                                            <!-- Package Change Trigger Button -->
                                            @adminRoute('admin.clinics.change-package')<button type="button" class="btn btn-sm btn-warning open-package-modal" data-slug="{{ $clinic->slug }}" data-name="{{ $clinic->name }}" title="{{ __('clinics.btn_package') }}">
                                                <i class="fa fa-cubes"></i>
                                            </button>@endadminRoute

                                            @if(!$clinic->isArchived())
                                                @adminRoute('admin.clinics.archive')<form action="{{ route('admin.clinics.archive', $clinic) }}" method="POST" class="d-inline-block m-0" data-submit-once data-on-submit="return confirm('هل تريد أرشفة هذه العيادة؟');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-secondary" title="{{ __('clinics.archive_clinic') }}"><i class="fa fa-archive"></i></button>
                                                </form>@endadminRoute
                                            @endif

                                            @adminRoute('admin.clinics.destroy')<form action="{{ route('admin.clinics.destroy', $clinic) }}" method="POST" class="delete-form d-inline-block m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('clinics.delete') }}"><i class="fa fa-trash"></i></button>
                                            </form>@endadminRoute
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="13" class="text-center text-muted p-4">{{ __('clinics.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="13" />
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

@include('admin.clinics.partials.package_change_modal')
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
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

            const switchForRequest = targetSwitch;
            const slugForRequest = targetSlug;
            const statusForRequest = targetStatus;
            if (switchForRequest.prop('disabled')) return;
            switchForRequest.prop('disabled', true);
            var url = "{{ route('admin.clinics.toggle-status', ':slug') }}".replace(':slug', encodeURIComponent(slugForRequest));
            var badge = $(document.getElementById('statusBadge-' + slugForRequest));

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    status: statusForRequest
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (statusForRequest === 'active') {
                            switchForRequest.prop('checked', true);
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('clinics.active') }}");
                        } else {
                            switchForRequest.prop('checked', false);
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('clinics.suspended') }}");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        switchForRequest.prop('checked', statusForRequest !== 'active');
                    }
                },
                error: function() {
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('clinics.status_change_error') }}");
                    }
                    switchForRequest.prop('checked', statusForRequest !== 'active');
                },
                complete: function() { switchForRequest.prop('disabled', false); }
            });
        }

    });
</script>
@endpush
