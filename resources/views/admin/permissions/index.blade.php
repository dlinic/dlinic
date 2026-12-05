@extends('layouts.admin.app')

@section('title')
{{ __('permissions.permissions') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-key"></i> {{ __('permissions.permissions') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.permissions.index')<a href="{{ route('admin.permissions.index') }}">{{ __('permissions.permissions') }}</a>@endadminRoute</li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <!-- Filters and Search -->
                    @adminRoute('admin.permissions.index')<form method="GET" action="{{ route('admin.permissions.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-5 form-group">
                                <input type="text" name="search" class="form-control" placeholder="{{ __('permissions.search') }}" value="{{ request('search') }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <select name="status" class="form-control">
                                    <option value="">{{ __('permissions.all_statuses') }}</option>
                                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ __('permissions.active') }}</option>
                                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ __('permissions.inactive') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-search"></i> {{ __('permissions.search') }}</button>
                            </div>
                        </div>
                    </form>@endadminRoute

                    <!-- Permissions Table -->
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('permissions.name') }}</th>
                                    <th>{{ __('permissions.key') }}</th>
                                    <th>{{ __('permissions.description') }}</th>
                                    <th>{{ __('permissions.roles_count') }}</th>
                                    <th>{{ __('permissions.status') }}</th>
                                    <th style="width: 240px;">{{ __('permissions.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($permissions as $permission)
                                <tr>
                                    <td>{{ $loop->iteration + ($permissions->currentPage() - 1) * $permissions->perPage() }}</td>
                                    <td><strong>{{ $permission->name }}</strong></td>
                                    <td><code>{{ $permission->key }}</code></td>
                                    <td>{{ Str::limit($permission->description, 80, '...') ?: '-' }}</td>
                                    <td>
                                        <span class="badge badge-info">{{ $permission->roles_count }}</span>
                                    </td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            @adminRoute('admin.permissions.toggle-status')<input type="checkbox" class="custom-control-input toggle-status"
                                                   id="statusSwitch-{{ $permission->key }}"
                                                   data-key="{{ $permission->key }}"
                                                   {{ $permission->is_active ? 'checked' : '' }}>@endadminRoute
                                            <label class="custom-control-label" for="statusSwitch-{{ $permission->key }}" style="cursor: pointer;">
                                                <span class="badge {{ $permission->is_active ? 'badge-success' : 'badge-danger' }}" id="statusBadge-{{ $permission->key }}">
                                                    {{ $permission->is_active ? __('permissions.active') : __('permissions.inactive') }}
                                                </span>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        @adminRoute('admin.permissions.show')<a class="btn btn-sm btn-info" href="{{ route('admin.permissions.show', $permission) }}" title="{{ __('permissions.show') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>@endadminRoute

                                        @adminRoute('admin.permissions.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.permissions.edit', $permission) }}" title="{{ __('permissions.edit') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">{{ __('permissions.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="7" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $permissions->links() }}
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
            var key = $(this).data('key');
            var url = "{{ route('admin.permissions.toggle-status', ':key') }}".replace(':key', key);
            var switchInput = $(this);
            var badge = $(document.getElementById('statusBadge-' + key));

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
                            badge.removeClass('badge-danger').addClass('badge-success').text("{{ __('permissions.active') }}");
                        } else {
                            badge.removeClass('badge-success').addClass('badge-danger').text("{{ __('permissions.inactive') }}");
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
                        toastr.error("{{ __('permissions.system_connection_error') }}");
                    }
                    switchInput.prop('checked', !is_active);
                }
            });
        });
    });
</script>
@endpush
