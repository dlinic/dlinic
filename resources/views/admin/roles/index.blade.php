@extends('layouts.admin.app')
@section('title', __('admin.roles.title'))
@section('content')
<div class="app-title"><h1>{{ __('admin.roles.title') }}</h1></div>
<div class="tile">
    @adminRoute('admin.roles.create')<a class="btn btn-primary mb-3" href="{{ route('admin.roles.create') }}">{{ __('admin.roles.add_role') }}</a>@endadminRoute
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead><tr><th>{{ __('admin.roles.role_col') }}</th><th>{{ __('admin.roles.permissions_col') }}</th><th>{{ __('admin.roles.admins_col') }}</th><th>{{ __('admin.roles.actions_col') }}</th></tr></thead>
            <tbody>
            @foreach($roles as $role)
                <tr>
                    <td>{{ $role->name === \App\Support\AdminAccess::ROOT_ROLE ? __('admins.super_admin') : $role->name }}</td>
                    <td>{{ $role->permissions_count }}</td><td>{{ $role->users_count }}</td>
                    <td>
                    @if($role->name === \App\Support\AdminAccess::ROOT_ROLE)
                        <span class="badge badge-primary">{{ __('admin.roles.full_access_protected') }}</span>
                    @else
                        @adminRoute('admin.roles.edit')<a class="btn btn-sm btn-primary" href="{{ route('admin.roles.edit', $role) }}">{{ __('admin.roles.edit_permissions_btn') }}</a>@endadminRoute
                        @adminRoute('admin.roles.destroy')<form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="d-inline delete-form">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" @disabled($role->users_count > 0)>{{ __('admin.roles.delete_btn') }}</button>
                        </form>@endadminRoute
                    @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
            <x-admin.table-skeleton :rows="6" :cols="4" />
        </table>
    </div>
    {{ $roles->links() }}
</div>
@endsection
