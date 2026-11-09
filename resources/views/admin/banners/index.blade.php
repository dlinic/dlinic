@extends('layouts.admin.app')

@section('title', 'إدارة بنرات وإعلانات الموبايل (In-App Hero Banners)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-picture-o"></i> إدارة بنرات وإعلانات الصفحة الرئيسية (In-App Hero Banners)</h1>
            <p>إدارة البنرات الترويجية والإعلانات والحملات الصحية التفاعلية التي تظهر أعلى شاشة المريض بالموبايل</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">بنرات الموبايل</li>
        </ul>
    </div>

    <div class="mb-3 d-flex justify-content-between align-items-center">
        <a class="btn btn-primary" href="{{ route('admin.banners.create') }}">
            <i class="fa fa-plus-circle"></i> إضافة بنر إعلاني جديد
        </a>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            <form method="GET" action="{{ route('admin.banners.index') }}">
                <div class="row">
                    <div class="col-md-4 form-group mb-md-0">
                        <label>بحث بالعنوان أو الوصف</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="ابحث عن بنر..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 form-group mb-md-0">
                        <label>العيادة</label>
                        <select name="clinic_id" class="form-control form-control-sm">
                            <option value="">جميع البنرات (العامة والعيادات)</option>
                            @foreach($clinics as $clinic)
                                <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-md-0">
                        <label>الحالة</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">كافة الحالات</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>مفعل فقط</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>معطل فقط</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-0 d-flex align-items-end" style="gap: 6px;">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> تصفية</button>
                        <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> إعادة ضبط</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Banners Table -->
    <div class="tile">
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>معاينة البنر</th>
                            <th>العنوان / النص الترويجي</th>
                            <th>النطاق (العيادة)</th>
                            <th>الشارة (Badge)</th>
                            <th>وجهة النقر (Link)</th>
                            <th>الترتيب</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($banners as $banner)
                            <tr>
                                <td>{{ $banner->id }}</td>
                                <td style="width: 140px; text-align: center;">
                                    <div style="background-color: {{ $banner->background_color }}; border-radius: 8px; padding: 4px; display: inline-block;">
                                        @if($banner->image_path)
                                            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" style="width: 120px; height: 50px; object-fit: cover; border-radius: 6px;">
                                        @else
                                            <div style="width: 120px; height: 50px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 11px;">
                                                <i class="fa fa-image mr-1"></i> نص فقط
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $banner->title }}</strong>
                                    @if($banner->subtitle)
                                        <div class="text-muted small">{{ Str::limit($banner->subtitle, 60) }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($banner->clinic)
                                        <span class="badge badge-info">{{ $banner->clinic->name }}</span>
                                    @else
                                        <span class="badge badge-dark">عام لكافة المنصة</span>
                                    @endif
                                </td>
                                <td>
                                    @if($banner->badge_text)
                                        <span class="badge badge-success">{{ $banner->badge_text }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <small>
                                        <span class="badge badge-light border">{{ strtoupper($banner->link_type) }}</span>
                                        @if($banner->link_action)
                                            <code>{{ $banner->link_action }}</code>
                                        @endif
                                    </small>
                                </td>
                                <td>{{ $banner->display_order }}</td>
                                <td>
                                    @if($banner->is_active)
                                        <span class="badge badge-success">نشط</span>
                                    @else
                                        <span class="badge badge-secondary">متوقف</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.banners.edit', $banner->id) }}" class="btn btn-sm btn-primary" title="تعديل">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.banners.toggle-status', $banner->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $banner->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $banner->is_active ? 'تعطيل' : 'تفعيل' }}">
                                                <i class="fa {{ $banner->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.banners.destroy', $banner->id) }}" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا البنر؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="حذف">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">لا توجد بنرات إعلانية منشأة حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $banners->links() }}
            </div>
        </div>
    </div>
@endsection
