@extends('layouts.clinic.app')

@section('title', __('تصنيفات الخدمات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-folder-open"></i> {{ __('تصنيفات الخدمات الطبية') }}</h1>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#addCategoryModal">
        <i class="fa fa-plus"></i> {{ __('إضافة تصنيف') }}
    </button>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('الاسم (عربي)') }}</th>
                    <th>{{ __('الاسم (إنجليزي)') }}</th>
                    <th>{{ __('عدد الخدمات') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['categories'] ?? []) as $cat)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $cat['name'] }}</strong></td>
                        <td>{{ $cat['name_en'] ?? '-' }}</td>
                        <td><span class="badge badge-info">{{ (int) ($cat['services_count'] ?? 0) }}</span></td>
                        <td>
                            <form action="{{ route('clinic.service-categories.delete', $cat['id']) }}" method="POST" class="delete-form d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('لا توجد تصنيفات خدمات بعد.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('clinic.service-categories.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إضافة تصنيف خدمة جديد') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('الاسم بالعربية') }} *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>{{ __('الاسم بالإنجليزية') }}</label>
                    <input type="text" name="name_en" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
