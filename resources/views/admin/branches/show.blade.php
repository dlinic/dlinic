@extends('layouts.admin.app')

@section('title')
{{ __('branches.show_branch') }} - {{ $branch->name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-map-marker"></i> {{ $branch->name }}</h1>
            <p class="text-muted mb-0">
                <i class="fa fa-hospital-o"></i>
                @if($branch->clinic)
                    @adminRoute('admin.clinics.show')<a href="{{ route('admin.clinics.show', $branch->clinic) }}">{{ $branch->clinic->name }}</a>@endadminRoute
                @else
                    -
                @endif
            </p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.branches.index')<a href="{{ route('admin.branches.index') }}">{{ __('branches.branches') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ $branch->name }}</a></li>
        </ul>
    </div>

    <!-- Actions Header -->
    <div class="mb-3 d-flex justify-content-between align-items-center">
        <div>
            <span class="badge {{ $branch->status === 'active' ? 'badge-success' : 'badge-danger' }} p-2" style="font-size: 14px;">
                <i class="fa fa-circle"></i> {{ $branch->status === 'active' ? __('branches.active') : __('branches.inactive') }}
            </span>
        </div>
        <div>
            @adminRoute('admin.branches.edit')<a href="{{ route('admin.branches.edit', ['branch' => $branch, 'clinic_id' => $branch->clinic_id]) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i> {{ __('branches.edit') }}</a>@endadminRoute
            @adminRoute('admin.branches.index')<a href="{{ route('admin.branches.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> {{ __('branches.cancel') }}</a>@endadminRoute
        </div>
    </div>

    <!-- Summary Widgets -->
    <div class="row" data-admin-kpi-grid>
        <div class="col-md-4 mb-4">
            <div class="widget-small primary coloured-icon" data-admin-kpi-real><i class="icon fa fa-calendar fa-3x"></i>
                <div class="info">
                    <h4>{{ __('branches.appointments_count') }}</h4>
                    <p><b>{{ $branch->appointments_count }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-4 mb-4">
            <div class="widget-small info coloured-icon" data-admin-kpi-real><i class="icon fa fa-users fa-3x"></i>
                <div class="info">
                    <h4>{{ __('branches.staff_and_coordinators') }}</h4>
                    <p><b>{{ $branch->staff_count }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-4 mb-4">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real><i class="icon fa fa-clock-o fa-3x"></i>
                <div class="info">
                    <h4>{{ __('branches.working_schedule') }}</h4>
                    <p><b>{{ $branch->schedules_count }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <!-- Branch Info Tile -->
    <div class="row">
        <div class="col-md-6">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2 mb-3"><i class="fa fa-info-circle"></i> {{ __('branches.branch_info') }}</h3>
                <table class="table table-bordered table-striped">
                    <tr><th>{{ __('branches.branch_id') }}:</th><td><strong>#{{ $branch->id }}</strong></td></tr>
                    <tr><th>{{ __('branches.name') }}:</th><td><strong>{{ $branch->name }}</strong></td></tr>
                    <tr>
                        <th>{{ __('branches.clinic') }}:</th>
                        <td>
                            @if($branch->clinic)
                                @adminRoute('admin.clinics.show')<a href="{{ route('admin.clinics.show', $branch->clinic) }}" class="badge badge-info p-2" style="font-size: 13px;">
                                    <i class="fa fa-hospital-o"></i> {{ $branch->clinic->name }}
                                </a>@endadminRoute
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>{{ __('branches.phone') }}:</th>
                        <td>
                            @if($branch->phone)
                                <dir dir="ltr" class="text-right d-inline-block">{{ $branch->phone }}</dir>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                    <tr><th>{{ __('branches.status') }}:</th>
                        <td>
                            <span class="badge {{ $branch->status === 'active' ? 'badge-success' : 'badge-danger' }}">
                                {{ $branch->status === 'active' ? __('branches.active') : __('branches.inactive') }}
                            </span>
                        </td>
                    </tr>
                    <tr><th>{{ __('branches.created_at') }}:</th><td>{{ $branch->created_at ? $branch->created_at->format('Y-m-d H:i') : '-' }}</td></tr>
                    <tr><th>{{ __('branches.updated_at') }}:</th><td>{{ $branch->updated_at ? $branch->updated_at->format('Y-m-d H:i') : '-' }}</td></tr>
                </table>
            </div>
        </div>

        <div class="col-md-6">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2 mb-3"><i class="fa fa-map-marker"></i> {{ __('branches.location_info') }}</h3>
                <table class="table table-bordered table-striped">
                    <tr>
                        <th>{{ __('branches.address') }}:</th>
                        <td>{{ $branch->address }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('branches.google_maps_url') }}:</th>
                        <td>
                            @if($branch->google_maps_url)
                                <a href="{{ $branch->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                                    <i class="fa fa-map-pin"></i> {{ __('branches.open_map') }}
                                </a>
                            @else
                                <span class="text-muted">{{ __('branches.not_entered') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>{{ __('branches.latitude') }}:</th>
                        <td><code>{{ $branch->latitude ?: '-' }}</code></td>
                    </tr>
                    <tr>
                        <th>{{ __('branches.longitude') }}:</th>
                        <td><code>{{ $branch->longitude ?: '-' }}</code></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Appointments Table Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2 mb-3"><i class="fa fa-calendar"></i> {{ __('branches.appointments_list') }} ({{ $branch->appointments->count() }})</h3>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('branches.patient_name') }}</th>
                                <th>{{ __('branches.patient_phone') }}</th>
                                <th>{{ __('branches.appointment_date') }}</th>
                                <th>{{ __('branches.time') }}</th>
                                <th>{{ __('branches.status') }}</th>
                                <th>{{ __('branches.notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($branch->appointments as $appointment)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $appointment->patient ? $appointment->patient->name : '-' }}</strong></td>
                                <td><dir dir="ltr" class="text-right d-inline-block">{{ $appointment->patient ? $appointment->patient->phone : '-' }}</dir></td>
                                <td>{{ $appointment->appointment_date }}</td>
                                <td><span class="badge badge-light border">{{ $appointment->start_time }} - {{ $appointment->end_time }}</span></td>
                                <td>
                                    <span class="badge {{ $appointment->status === 'confirmed' ? 'badge-success' : ($appointment->status === 'pending' ? 'badge-warning' : 'badge-secondary') }}">
                                        {{ __('branches.status_' . $appointment->status) }}
                                    </span>
                                </td>
                                <td><small class="text-muted">{{ Str::limit($appointment->notes, 40) ?: '-' }}</small></td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted p-4">{{ __('branches.no_appointments') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <x-admin.table-skeleton :rows="6" :cols="7" />
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
