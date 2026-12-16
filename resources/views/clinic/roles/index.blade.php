@extends('layouts.clinic.app')

@section('title', __('الأدوار والصلاحيات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-shield"></i> {{ __('إدارة الأدوار والصلاحيات') }}</h1>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#addRoleModal">
        <i class="fa fa-plus"></i> {{ __('إنشاء دور جديد') }}
    </button>
</div>

<div class="row">
    @forelse(($data['roles'] ?? []) as $role)
        <div class="col-md-6 mb-4">
            <div class="tile h-100">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <div>
                        <h5 class="mb-0 font-weight-bold">{{ $role['name'] }}</h5>
                        <small class="text-muted">{{ __('عدد الموظفين:') }} {{ (int) ($role['staff_count'] ?? 0) }}</small>
                    </div>
                    @if(!empty($role['is_default']))
                        <span class="badge badge-primary">{{ __('افتراضي للطبيب') }}</span>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @forelse(($role['permissions'] ?? []) as $perm)
                        <span class="badge badge-light border p-1">{{ $perm['name'] ?? $perm['key'] }}</span>
                    @empty
                        <span class="text-muted small">{{ __('لا توجد صلاحيات محددة.') }}</span>
                    @endforelse
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="tile text-center text-muted py-4">{{ __('لا توجد أدوار مسجلة.') }}</div></div>
    @endforelse
</div>

<div class="modal fade" id="addRoleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" action="{{ route('clinic.roles.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إنشاء دور وظيفي جديد') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>{{ __('اسم الدور (عربي)') }} *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>{{ __('اسم الدور (إنجليزي)') }}</label>
                        <input type="text" name="name_en" class="form-control">
                    </div>
                </div>
                <label class="font-weight-bold">{{ __('الصلاحيات المتاحة') }}</label>
                <div class="row">
                    @foreach(($data['permissions'] ?? []) as $perm)
                        <div class="col-md-6 mb-2">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="perm_{{ $perm['key'] ?? $perm['id'] }}" name="permissions[]" value="{{ $perm['key'] }}">
                                <label class="custom-control-label" for="perm_{{ $perm['key'] ?? $perm['id'] }}">{{ $perm['name'] ?? $perm['key'] }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ الدور') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
