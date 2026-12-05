@extends('layouts.admin.app')
@section('title')
{{ __('admins.admins') }}
@endsection
@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-th-list"></i> {{ __('admins.admins') }} </h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"
                    title="{{ __('admins.home') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.admins.index')<a href="{{ route('admin.admins.index') }}" title="{{ __('admins.admins') }}">{{ __('admins.admins') }}</a>@endadminRoute
            </li>
        </ul>
    </div>
    <div class="mb-3">
        @adminRoute('admin.admins.create')<a class="btn btn-primary btn-sm" href="{{ route('admin.admins.create') }}" title="{{ __('admins.create_new_admin') }}"><i class="fa fa-plus"></i> {{ __('admins.create_new_admin') }}</a>@endadminRoute
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.admins.index')<form method="GET" action="{{ route('admin.admins.index') }}">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>{{ __('admins.search') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('admins.search_placeholder') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>{{ __('admins.role') }}</label>
                        <select name="role" class="form-control form-control-sm">
                            <option value="">{{ __('admins.all') }}</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) request('role') === (string) $role->id)>{{ $role->name === \App\Support\AdminAccess::ROOT_ROLE ? __('admins.super_admin') : $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>{{ __('admins.status') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('admins.all') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('admins.active') }}</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('admins.suspended') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm mr-2"><i class="fa fa-search"></i> {{ __('admins.search') }}</button>
                        @adminRoute('admin.admins.index')<a href="{{ route('admin.admins.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm"><i class="fa fa-refresh"></i> {{ __('admins.all') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Data Table Section -->
    <div class="row">
        <div class="col-md-12">
            @if ($errors->has('admin'))
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first('admin') }}
                </div>
            @endif
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('admins.full_name') }}</th>
                                    <th>{{ __('admins.email') }}</th>
                                    <th>{{ __('admins.phone') }}</th>
                                    <th>{{ __('admins.role') }}</th>
                                    <th>{{ __('admins.two_factor') }}</th>
                                    <th>{{ __('admins.status') }}</th>
                                    <th style="width: 200px;">{{ __('admins.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($admins as $admin)
                                <tr>
                                    <td>{{ $loop->iteration + ($admins->currentPage() - 1) * $admins->perPage() }}</td>
                                    <td>
                                        <strong>{{ $admin->name }}</strong>
                                        @if (auth('web')->id() === $admin->id)
                                            <span class="badge badge-info ms-1">{{ __('admins.current_account') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $admin->email }}</td>
                                    <td>{{ $admin->phone }}</td>
                                    <td>
                                        <span class="badge badge-primary">{{ $admin->adminRoleLabel() }}</span>
                                    </td>
                                    <td>
                                        @if ($admin->two_factor_confirmed_at)
                                            <span class="badge badge-success">{{ __('admins.two_factor_enabled') }}</span>
                                        @else
                                            <span class="badge badge-secondary">{{ __('admins.two_factor_disabled') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $admin->suspend == 1 ? 'badge-danger' : 'badge-success' }}">
                                            {{ $admin->suspend == 1 ? __('admins.suspended') : __('admins.active') }}
                                        </span>
                                    </td>
                                    <td>
                                        @adminRoute('admin.admins.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.admins.edit', $admin) }}" title="{{ __('admins.edit') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute

                                        @if (auth('web')->id() !== $admin->id)
                                            @adminRoute('admin.admins.destroy')<form action="{{ route('admin.admins.destroy', $admin) }}" method="POST" class="delete-form d-inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admins.delete') }}">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>@endadminRoute
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                     <td colspan="8" class="text-center text-muted">{{ __('admins.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="8" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $admins->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
