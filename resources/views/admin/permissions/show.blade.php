@extends('layouts.admin.app')

@section('title')
{{ __('permissions.show_permission') }} - {{ $permission->name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-key"></i> {{ __('permissions.permissions') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.permissions.index')<a href="{{ route('admin.permissions.index') }}">{{ __('permissions.permissions') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ $permission->name }}</a></li>
        </ul>
    </div>

    <div class="row">
        <!-- Permission Summary Card -->
        <div class="col-md-12">
            <div class="tile">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="tile-title mb-0"><i class="fa fa-info-circle text-primary"></i> {{ $permission->name }}</h3>
                    <div>
                        @adminRoute('admin.permissions.edit')<a href="{{ route('admin.permissions.edit', $permission) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i> {{ __('permissions.edit') }}</a>@endadminRoute
                        @adminRoute('admin.permissions.index')<a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> {{ __('permissions.cancel') }}</a>@endadminRoute
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <p><strong>{{ __('permissions.key') }}:</strong> <code>{{ $permission->key }}</code></p>
                    </div>
                    <div class="col-md-4">
                        <p><strong>{{ __('permissions.status') }}:</strong>
                            <span class="badge {{ $permission->is_active ? 'badge-success' : 'badge-danger' }}">
                                {{ $permission->is_active ? __('permissions.active') : __('permissions.inactive') }}
                            </span>
                        </p>
                    </div>
                    <div class="col-md-4">
                        <p><strong>{{ __('permissions.roles_count') }}:</strong> <span class="badge badge-info">{{ $rolesCount ?? $permission->roles_count ?? $permission->roles->count() }}</span></p>
                    </div>
                    <div class="col-md-12 mt-2">
                        <p><strong>{{ __('permissions.description') }}:</strong></p>
                        <div class="alert alert-light border">
                            {{ $permission->description ?: '-' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Associated Roles & Clinics -->
        <div class="col-md-12">
            <div class="tile">
                <h4 class="tile-title"><i class="fa fa-shield"></i> {{ __('permissions.associated_roles') }}</h4>
                <div class="tile-body">
                    @php
                        $rolesList = $roles ?? $permission->roles;
                    @endphp
                    @if($rolesList->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('permissions.role_name_col') }}</th>
                                    <th>{{ __('permissions.clinic_col') }}</th>
                                    <th>{{ __('admins.created_at') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rolesList as $role)
                                <tr>
                                    <td>{{ $rolesList instanceof \Illuminate\Pagination\AbstractPaginator ? $loop->iteration + ($rolesList->currentPage() - 1) * $rolesList->perPage() : $loop->iteration }}</td>
                                    <td><strong>{{ $role->name }}</strong></td>
                                    <td>{{ $role->clinic ? $role->clinic->name : '-' }}</td>
                                    <td>{{ $role->created_at ? $role->created_at->format('Y-m-d H:i') : '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($rolesList instanceof \Illuminate\Pagination\AbstractPaginator)
                        <div class="d-flex justify-content-center mt-3">
                            {{ $rolesList->links() }}
                        </div>
                    @endif
                    @else
                    <p class="text-muted mb-0">{{ __('permissions.no_roles') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
