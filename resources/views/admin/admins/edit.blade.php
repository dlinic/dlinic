@extends('layouts.admin.app')
@section('title')
{{ __('admins.edit_admin') }}
@endsection
@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-th-list"></i> {{ __('admins.admins') }} </h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute
            </li>
            <li class="breadcrumb-item">@adminRoute('admin.admins.index')<a href="{{ route('admin.admins.index') }}" title="{{ __('admins.admins') }}">{{ __('admins.admins') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.admins.edit')<a href="{{ route('admin.admins.edit', $admin) }}"
                    title="{{ __('admins.edit_admin') }}">{{ __('admins.edit_admin') }} -
                    {{ $admin->name }}</a>@endadminRoute</li>
        </ul>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="container-fluid">
                        @adminRoute('admin.admins.update')<form action="{{ route('admin.admins.update', $admin) }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <input type="hidden" name="id" value="{{ $admin->id }}">

                            <div class="row g-3">
                                <div class="form-group col-md-6">
                                    <label>{{ __('admins.full_name') }}</label>
                                    <input class="form-control" name="name" value="{{ old('name', $admin->name) }}" type="text"
                                        placeholder="{{ __('admins.full_name') }}">
                                    @error('name') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>

                                <div class="form-group col-md-6">
                                    <label>{{ __('admins.email') }}</label>
                                    <input class="form-control" name="email" value="{{ old('email', $admin->email) }}" type="email"
                                        placeholder="{{ __('admins.email') }}">
                                    @error('email') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            @php
                                $isSelf = auth('web')->id() === $admin->id;
                                $currentSuspended = (string) old('suspended', (int) $admin->is_suspended);
                            @endphp

                            <div class="row g-3 mt-3">
                                @if ($isSelf)
                                    <div class="form-group col-md-6">
                                        <label>{{ __('admins.old_password') }}</label>
                                        <input class="form-control" name="old_password" type="password">
                                        @error('old_password') <span class="text-danger">{{ $message }}</span> @enderror
                                    </div>
                                @endif

                                <div class="form-group col-md-6">
                                    <label>{{ __('admins.new_password') }}</label>
                                    <input class="form-control" name="password" type="password">
                                    @error('password') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="row g-3 mt-3">
                                <div class="form-group col-md-6">
                                    <label>{{ __('admins.phone') }}</label>
                                    <input class="form-control" name="phone" type="text" value="{{ old('phone', $admin->phone) }}"
                                        placeholder="{{ __('admins.phone') }}">
                                    @error('phone') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>

                                <div class="form-group col-md-6"></div> {{-- Empty column spacer --}}
                            </div>

                            <div class="row g-3 mt-3">
                                <div class="form-group col-md-6">
                                    <label>{{ __('admins.role') }}</label>
                                    <input type="hidden" name="roles" value="">
                                    @php
                                        $selectedRoleIds = $selectedRoleIds ?? (old('roles', isset($admin) ? $admin->roles->pluck('id')->all() : []) ?: []);
                                    @endphp
                                    <select name="roles[]" class="form-control select2" multiple>
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" @selected(in_array($role->id, $selectedRoleIds))>{{ $role->name === \App\Support\AdminAccess::ROOT_ROLE ? __('admins.super_admin') : $role->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('roles') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>

                                <div class="form-group col-md-6">
                                    <label>{{ __('admins.status') }}</label>
                                    <select name="suspended" class="select2 form-control" @if ($isSelf) disabled @endif>
                                        <option value="0" @selected($currentSuspended === '0')>{{ __('admins.active') }}</option>
                                        <option value="1" @selected($currentSuspended === '1')>{{ __('admins.inactive') }}</option>
                                    </select>
                                    @if ($isSelf)
                                        <input type="hidden" name="suspended" value="0">
                                        <small class="form-text text-muted">{{ __('admins.self_suspend_disabled_note') }}</small>
                                    @endif
                                    @error('suspended') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="tile-footer mt-4">
                                <button class="btn btn-primary" type="submit">{{ __('admins.edit') }}</button>
                            </div>
                        </form>@endadminRoute
                    </div>

                </div>
            </div>
        </div>
    </div>

@endsection
