@extends('layouts.admin.app')

@section('title')
{{ __('clinics.clinics') }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-hospital-o"></i> {{ __('clinics.clinics') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item active"><a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a></li>
        </ul>
    </div>

    <div class="mb-3">
        <a class="btn btn-primary btn-sm" href="{{ route('admin.clinics.create') }}"><i class="fa fa-plus"></i> {{ __('clinics.create_new') }}</a>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            <form method="GET" action="{{ route('admin.clinics.index') }}">
                <div class="row">
                    <div class="col-md-3 form-group">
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
                    <div class="col-md-3 form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm mr-2"><i class="fa fa-search"></i> {{ __('clinics.search') }}</button>
                        <a href="{{ route('admin.clinics.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-refresh"></i> إعادة ضبط</a>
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
                                    <th>#</th>
                                    <th>{{ __('clinics.doctor_name') }}</th>
                                    <th>{{ __('clinics.name') }}</th>
                                    <th>{{ __('clinics.specialty') }}</th>
                                    <th>{{ __('clinics.doctor_phone') }}</th>
                                    <th>{{ __('clinics.package') }}</th>
                                    <th>{{ __('clinics.status') }}</th>
                                    <th>{{ __('clinics.subscription_dates') }}</th>
                                    <th>{{ __('clinics.app_status') }}</th>
                                    <th>{{ __('clinics.created_at') }}</th>
                                    <th>{{ __('clinics.created_by') }}</th>
                                    <th>{{ __('clinics.updated_at') }}</th>
                                    <th style="width: 220px;">{{ __('clinics.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($clinics as $clinic)
                                @php
                                    $activeBilling = $clinic->billings->first();
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration + ($clinics->currentPage() - 1) * $clinics->perPage() }}</td>
                                    <td><strong>{{ $clinic->doctor_name }}</strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @if($clinic->logo)
                                                <img src="{{ asset('storage/' . $clinic->logo) }}" alt="Logo" class="rounded-circle mr-2" style="width: 32px; height: 32px; object-fit: cover;">
                                            @else
                                                <span class="badge badge-secondary mr-2" style="background-color: {{ $clinic->primary_color }}; color: #fff; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%;">
                                                    <i class="fa fa-hospital-o"></i>
                                                </span>
                                            @endif
                                            <strong>{{ $clinic->name }}</strong>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></td>
                                    <td><dir dir="ltr" class="text-right">{{ $clinic->doctor_phone }}</dir></td>
                                    <td>
                                        @if($activeBilling && $activeBilling->package)
                                            <span class="badge badge-dark">{{ $activeBilling->package->name }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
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
                                    <td>
                                        @if($activeBilling)
                                            <small class="d-block text-muted">من: {{ $activeBilling->starts_at }}</small>
                                            <small class="d-block text-muted">إلى: {{ $activeBilling->ends_at }}</small>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-warning">{{ $clinic->app ? $clinic->app->status : 'draft' }}</span>
                                    </td>
                                    <td><small>{{ $clinic->created_at ? $clinic->created_at->format('Y-m-d') : '-' }}</small></td>
                                    <td><small>{{ $clinic->user ? $clinic->user->name : 'Master Admin' }}</small></td>
                                    <td><small>{{ $clinic->updated_at ? $clinic->updated_at->format('Y-m-d H:i') : '-' }}</small></td>
                                    <td>
                                        <a class="btn btn-sm btn-info" href="{{ route('admin.clinics.show', $clinic) }}"><i class="fa fa-eye"></i> {{ __('clinics.show') }}</a>
                                        <a class="btn btn-sm btn-dark" href="{{ route('admin.clinics.edit', $clinic) }}"><i class="fa fa-edit"></i> {{ __('clinics.edit') }}</a>

                                        <form action="{{ route('admin.clinics.destroy', $clinic) }}" method="POST" class="delete-form" style="display: inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-trash"></i> {{ __('clinics.delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="13" class="text-center text-muted">{{ __('clinics.no_records') }}</td>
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
</main>
@endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        $('.toggle-status').on('change', function() {
            var is_checked = $(this).prop('checked');
            var status = is_checked ? 'active' : 'suspended';
            var slug = $(this).data('slug');
            var url = "{{ route('admin.clinics.toggle-status', ':slug') }}".replace(':slug', slug);
            var switchInput = $(this);
            var badge = $('#statusBadge-' + slug);

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    status: status
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (status === 'active') {
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('clinics.active') }}");
                        } else {
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('clinics.suspended') }}");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        switchInput.prop('checked', !is_checked);
                    }
                },
                error: function(xhr) {
                    if (typeof toastr !== "undefined") {
                        toastr.error("حدث خطأ أثناء الاتصال بالنظام.");
                    }
                    switchInput.prop('checked', !is_checked);
                }
            });
        });
    });
</script>
@endpush
