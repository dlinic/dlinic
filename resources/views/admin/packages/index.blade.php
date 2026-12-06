@extends('layouts.admin.app')

@section('title')
{{ __('packages.packages') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-archive"></i> {{ __('packages.packages') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.packages.index')<a href="{{ route('admin.packages.index') }}">{{ __('packages.packages') }}</a>@endadminRoute</li>
        </ul>
    </div>

    <div class="mb-3">
        @adminRoute('admin.packages.create')<a class="btn btn-primary btn-sm" href="{{ route('admin.packages.create') }}"><i class="fa fa-plus"></i> {{ __('packages.create_new') }}</a>@endadminRoute
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <!-- Search & Filter Form -->
                    @adminRoute('admin.packages.index')<form method="GET" action="{{ route('admin.packages.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <input type="text" name="search" class="form-control" placeholder="{{ __('packages.search') }}" value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="status" class="form-control">
                                    <option value="">{{ __('packages.all_statuses') }}</option>
                                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ __('packages.active') }}</option>
                                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ __('packages.inactive') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="billing_cycle" class="form-control">
                                    <option value="">{{ __('packages.all_billing_cycles') }}</option>
                                    <option value="monthly" {{ request('billing_cycle') === 'monthly' ? 'selected' : '' }}>{{ __('packages.monthly') }}</option>
                                    <option value="yearly" {{ request('billing_cycle') === 'yearly' ? 'selected' : '' }}>{{ __('packages.yearly') }}</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-search"></i> {{ __('packages.search_btn') }}</button>
                            </div>
                        </div>
                    </form>@endadminRoute

                    <!-- Packages Table -->
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('packages.name') }}</th>
                                    <th>{{ __('packages.price') }}</th>
                                    <th>{{ __('packages.billing_cycle') }}</th>
                                    <th>{{ __('packages.clinics_count') }}</th>
                                    <th>{{ __('packages.status') }}</th>
                                    <th style="width: 240px;">{{ __('packages.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($packages as $package)
                                <tr>
                                    <td>{{ $loop->iteration + ($packages->currentPage() - 1) * $packages->perPage() }}</td>
                                    <td><strong>{{ $package->name }}</strong></td>
                                    <td><strong>{{ number_format($package->price, 2) }}</strong> {{ __('clinics.egp') }}</td>
                                    <td>
                                        <span class="badge {{ $package->billing_cycle === 'monthly' ? 'badge-info' : 'badge-primary' }}">
                                            {{ $package->billing_cycle === 'monthly' ? __('packages.monthly') : __('packages.yearly') }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary">{{ $package->clinics_count }} {{ __('packages.clinics_unit') }}</span>
                                    </td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            @adminRoute('admin.packages.toggle-status')<input type="checkbox" class="custom-control-input toggle-status"
                                                   id="statusSwitch-{{ $package->slug }}"
                                                   data-slug="{{ $package->slug }}"
                                                   {{ $package->is_active ? 'checked' : '' }}>@endadminRoute
                                            <label class="custom-control-label" for="statusSwitch-{{ $package->slug }}" style="cursor: pointer;">
                                                <span class="badge {{ $package->is_active ? 'badge-success' : 'badge-danger' }}" id="statusBadge-{{ $package->slug }}">
                                                    {{ $package->is_active ? __('packages.active') : __('packages.inactive') }}
                                                </span>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        @adminRoute('admin.packages.show')<a class="btn btn-sm btn-info" href="{{ route('admin.packages.show', $package) }}" title="{{ __('packages.show') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.packages.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.packages.edit', $package) }}" title="{{ __('packages.edit') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.packages.destroy')<form action="{{ route('admin.packages.destroy', $package) }}" method="POST" class="delete-form d-inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="{{ __('packages.delete') }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>@endadminRoute
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">{{ __('packages.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="7" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $packages->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        // Toggle status handler via AJAX
        $('.toggle-status').on('change', function() {
            var is_active = $(this).prop('checked') ? 1 : 0;
            var slug = $(this).data('slug');
            var url = "{{ route('admin.packages.toggle-status', ':slug') }}".replace(':slug', slug);
            var switchInput = $(this);
            var badge = $('#statusBadge-' + slug);

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    is_active: is_active
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (is_active) {
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('packages.active') }}");
                        } else {
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('packages.inactive') }}");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        switchInput.prop('checked', !is_active);
                    }
                },
                error: function(xhr) {
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('packages.server_connection_error') }}");
                    }
                    switchInput.prop('checked', !is_active);
                }
            });
        });
    });
</script>
@endpush
