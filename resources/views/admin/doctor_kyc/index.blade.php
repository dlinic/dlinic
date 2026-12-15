@extends('layouts.admin.app')

@section('title', __('admin.doctor_kyc.title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-id-card"></i> {{ __('admin.doctor_kyc.header') }}</h1>
            <p>{{ __('admin.doctor_kyc.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.doctor_kyc.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.doctor_kyc.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Status KPI Widgets -->
    <div class="row mb-4" data-admin-kpi-grid>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-clock-o fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.doctor_kyc.pending_count') }}</h4>
                    <p><b>{{ number_format($pendingCount) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="widget-small success coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-check-circle fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.doctor_kyc.approved_count') }}</h4>
                    <p><b>{{ number_format($approvedCount) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-4">
            <div class="widget-small danger coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-times-circle fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.doctor_kyc.rejected_count') }}</h4>
                    <p><b>{{ number_format($rejectedCount) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.doctor-kyc.index')<form method="GET" action="{{ route('admin.doctor-kyc.index') }}">
                <div class="row">
                    <div class="col-12 col-md-6 col-xl-4 form-group mb-xl-0">
                        <label>{{ __('admin.doctor_kyc.search_label') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('admin.doctor_kyc.search_placeholder') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('admin.doctor_kyc.clinic_label') }}</label>
                        <select name="clinic_id" class="form-control form-control-sm">
                            <option value="">{{ __('admin.doctor_kyc.all_clinics') }}</option>
                            @foreach($clinics as $clinic)
                                <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('admin.doctor_kyc.status_label') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('admin.doctor_kyc.all_statuses') }}</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('admin.doctor_kyc.status_pending') }}</option>
                            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>{{ __('admin.doctor_kyc.status_approved') }}</option>
                            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>{{ __('admin.doctor_kyc.status_rejected') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-xl-2 form-group mb-0 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> {{ __('admin.doctor_kyc.filter_btn') }}</button>
                        @adminRoute('admin.doctor-kyc.index')<a href="{{ route('admin.doctor-kyc.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> {{ __('admin.doctor_kyc.reset_btn') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Doctors Table -->
    <div class="tile">
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('admin.doctor_kyc.col_doctor') }}</th>
                            <th>{{ __('admin.doctor_kyc.col_clinic') }}</th>
                            <th>{{ __('admin.doctor_kyc.col_specialty') }}</th>
                            <th>{{ __('admin.doctor_kyc.col_syndicate_no') }}</th>
                            <th>{{ __('admin.doctor_kyc.col_license_no') }}</th>
                            <th>{{ __('admin.doctor_kyc.col_status') }}</th>
                            <th>{{ __('admin.doctor_kyc.col_registered_at') }}</th>
                            <th>{{ __('admin.doctor_kyc.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($doctors as $doctor)
                            <tr>
                                <td>{{ $doctor->id }}</td>
                                <td>
                                    <strong>{{ $doctor->name }}</strong>
                                    <div class="small text-muted" dir="ltr">{{ $doctor->phone }}</div>
                                </td>
                                <td>
                                    @if($doctor->clinic)
                                        <span class="badge badge-light border">{{ $doctor->clinic->name }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span>{{ $doctor->title ?? __('admin.doctor_kyc.default_title') }}</span>
                                    <div class="small text-muted">{{ $doctor->specialty ?? __('admin.doctor_kyc.general_specialty') }}</div>
                                </td>
                                <td>
                                    @if($doctor->medical_syndicate_number)
                                        <code>{{ $doctor->medical_syndicate_number }}</code>
                                    @else
                                        <span class="text-muted small">{{ __('admin.doctor_kyc.not_registered') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($doctor->medical_license_number)
                                        <code>{{ $doctor->medical_license_number }}</code>
                                    @else
                                        <span class="text-muted small">{{ __('admin.doctor_kyc.not_registered') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($doctor->kyc_status === 'approved')
                                        <span class="badge badge-success"><i class="fa fa-check-circle"></i> {{ __('admin.doctor_kyc.badge_approved') }}</span>
                                    @elseif($doctor->kyc_status === 'rejected')
                                        <span class="badge badge-danger"><i class="fa fa-times-circle"></i> {{ __('admin.doctor_kyc.badge_rejected') }}</span>
                                    @else
                                        <span class="badge badge-warning text-dark"><i class="fa fa-hourglass-half"></i> {{ __('admin.doctor_kyc.badge_pending') }}</span>
                                    @endif
                                </td>
                                <td><small>{{ $doctor->created_at ? $doctor->created_at->format('Y-m-d') : '-' }}</small></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @adminRoute('admin.doctor-kyc.show')<a href="{{ route('admin.doctor-kyc.show', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]) }}" class="btn btn-sm btn-info" title="{{ __('admin.doctor_kyc.inspect_tooltip') }}">
                                            <i class="fa fa-eye"></i> {{ __('admin.doctor_kyc.inspect_btn') }}
                                        </a>@endadminRoute

                                        @if($doctor->kyc_status !== 'approved')
                                            @adminRoute('admin.doctor-kyc.approve')<form method="POST" action="{{ route('admin.doctor-kyc.approve', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('admin.doctor_kyc.approve_confirm'))) }});">
                                                @csrf
                                                <input type="hidden" name="clinic_id" value="{{ $doctor->clinic_id }}">
                                                <button type="submit" class="btn btn-sm btn-success" title="{{ __('admin.doctor_kyc.approve_tooltip') }}">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            </form>@endadminRoute
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">{{ __('admin.doctor_kyc.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <x-admin.table-skeleton :rows="6" :cols="9" />
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $doctors->links() }}
            </div>
        </div>
    </div>
@endsection
