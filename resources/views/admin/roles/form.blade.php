@extends('layouts.admin.app')
@section('title', $role->exists ? __('admin.roles.edit_role') : __('admin.roles.add_role'))
@section('content')
<div class="app-title"><h1>{{ $role->exists ? __('admin.roles.edit_role_permissions') : __('admin.roles.add_role') }}</h1></div>
<div class="tile">
    @foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
    @adminRoute($role->exists ? 'admin.roles.update' : 'admin.roles.store')<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
        @csrf
        @if($role->exists) @method('PUT') @endif
        <div class="form-group">
            <label for="role-name">{{ __('admin.roles.role_name_label') }}</label>
            <input id="role-name" name="name" class="form-control" required maxlength="100" value="{{ old('name', $role->name) }}">
        </div>
        <input type="hidden" name="permissions" value="">
        <p class="text-muted">{{ __('admin.roles.permissions_hint') }}</p>
        @php
            $assignedPermissionNames = $assignedPermissionNames ?? (old('permissions', $role->exists ? $role->permissions->pluck('name')->all() : []) ?: []);
            $assignedPermissionLookup = array_flip(array_map('strval', $assignedPermissionNames));
        @endphp
        @foreach($groups as $group => $permissions)
            <fieldset class="border rounded p-3 mb-3">
                <legend class="h5 w-auto px-2">{{ $group }}</legend>
                <label class="d-block mb-3"><input type="checkbox" data-permission-group> {{ __('admin.roles.select_all_in_section') }}</label>
                <div class="row">
                @foreach($permissions as $key => $label)
                    <label class="col-md-4 mb-2">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}"
                            @checked(isset($assignedPermissionLookup[(string) $key]))>
                        {{ explode(' — ', $label, 2)[1] ?? $label }}
                    </label>
                @endforeach
                </div>
            </fieldset>
        @endforeach
        <button class="btn btn-primary">{{ __('admin.roles.save_role') }}</button>
        @adminRoute('admin.roles.index')<a class="btn btn-secondary" href="{{ route('admin.roles.index') }}">{{ __('admin.roles.back') }}</a>@endadminRoute
    </form>@endadminRoute
</div>
@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.querySelectorAll('[data-permission-group]').forEach(function (toggle) {
    const boxes = toggle.closest('fieldset').querySelectorAll('input[name="permissions[]"]');
    function refresh() {
        const count = Array.from(boxes).filter(box => box.checked).length;
        toggle.checked = count === boxes.length;
        toggle.indeterminate = count > 0 && count < boxes.length;
    }
    toggle.addEventListener('change', function () { boxes.forEach(box => box.checked = toggle.checked); });
    boxes.forEach(box => box.addEventListener('change', refresh));
    refresh();
});
</script>
@endpush
@endsection
