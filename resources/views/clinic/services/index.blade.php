@extends('layouts.clinic.app')

@section('title', __('الخدمات والأسعار'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-stethoscope"></i> {{ __('خدمات العيادة والأسعار') }}</h1>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#addServiceModal">
        <i class="fa fa-plus"></i> {{ __('إضافة خدمة جديدة') }}
    </button>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('اسم الخدمة') }}</th>
                    <th>{{ __('التصنيف / الفرع') }}</th>
                    <th>{{ __('السعر') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['services'] ?? []) as $srv)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $srv->title }}</strong>
                            @if($srv->title_en)<div class="small text-muted">{{ $srv->title_en }}</div>@endif
                        </td>
                        <td>{{ $srv->category?->name ?? '-' }} / {{ $srv->branch?->name ?? __('كل الفروع') }}</td>
                        <td><strong>{{ number_format((float) $srv->price, 2) }}</strong></td>
                        <td>
                            <form action="{{ route('clinic.services.toggle-status', $srv->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-xs {{ $srv->is_active ? 'btn-success' : 'btn-secondary' }}">
                                    {{ $srv->is_active ? __('مفعّلة') : __('معطلة') }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <form action="{{ route('clinic.services.delete', $srv->id) }}" method="POST" class="delete-form d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا توجد خدمات مسجلة.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addServiceModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('clinic.services.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إضافة خدمة طبية جديدة') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('اسم الخدمة (عربي)') }} *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>{{ __('اسم الخدمة (إنجليزي)') }}</label>
                    <input type="text" name="title_en" class="form-control">
                </div>
                <div class="form-group">
                    <label>{{ __('السعر') }} *</label>
                    <input type="number" step="0.01" min="0" name="price" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>{{ __('التصنيف') }}</label>
                        <select name="category_id" class="form-control">
                            <option value="">{{ __('بدون') }}</option>
                            @foreach(($data['categories'] ?? []) as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>{{ __('الفرع') }}</label>
                        <select name="branch_id" class="form-control">
                            <option value="">{{ __('جميع الفروع') }}</option>
                            @foreach(($data['branches'] ?? []) as $br)
                                <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ الخدمة') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
