@extends('layouts.admin.app')

@section('title', 'تعديل بنر إعلاني')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-edit"></i> تعديل البنر: {{ $banner->title }}</h1>
            <p>تعديل محتوى البنر الترويجي والصورة وخيارات التفاعل</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.banners.index') }}">البنرات</a></li>
            <li class="breadcrumb-item active">تعديل</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-info-circle"></i> بيانات البنر</h3>
                <div class="tile-body">
                    <form method="POST" action="{{ route('admin.banners.update', $banner->id) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">نطاق البنر (العيادة المستهدفة)</label>
                                <select name="clinic_id" class="form-control @error('clinic_id') is-invalid @enderror">
                                    <option value="">عام لجميع العيادات والمنصة</option>
                                    @foreach($clinics as $clinic)
                                        <option value="{{ $clinic->id }}" {{ old('clinic_id', $banner->clinic_id) == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                                    @endforeach
                                </select>
                                @error('clinic_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">الشارة الترويجية (Badge Text)</label>
                                <input type="text" name="badge_text" class="form-control @error('badge_text') is-invalid @enderror" value="{{ old('badge_text', $banner->badge_text) }}">
                                @error('badge_text')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">العنوان الرئيسي للبنر <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $banner->title) }}" required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">الوصف الترويجي أو النص الفرعي</label>
                            <textarea name="subtitle" rows="2" class="form-control @error('subtitle') is-invalid @enderror">{{ old('subtitle', $banner->subtitle) }}</textarea>
                            @error('subtitle')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">استبدال الصورة (Upload New Image)</label>
                                <input type="file" name="image" class="form-control-file @error('image') is-invalid @enderror" accept="image/*">
                                @if($banner->image_path)
                                    <div class="mt-2">
                                        <span class="text-muted small">الصورة الحالية:</span>
                                        <img src="{{ $banner->image_url }}" alt="Preview" style="max-height: 60px; border-radius: 4px;" class="d-block mt-1">
                                    </div>
                                @endif
                                @error('image')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">رابط صورة خارجية (Image URL)</label>
                                <input type="text" name="image_path" class="form-control @error('image_path') is-invalid @enderror" value="{{ old('image_path', $banner->image_path) }}">
                                @error('image_path')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">نوع وجهة النقر (Action Type) <span class="text-danger">*</span></label>
                                <select name="link_type" class="form-control @error('link_type') is-invalid @enderror" required>
                                    <option value="none" {{ old('link_type', $banner->link_type) === 'none' ? 'selected' : '' }}>للعرض فقط (بدون تفاعل)</option>
                                    <option value="route" {{ old('link_type', $banner->link_type) === 'route' ? 'selected' : '' }}>مسار داخلي بالتطبيق (Route)</option>
                                    <option value="url" {{ old('link_type', $banner->link_type) === 'url' ? 'selected' : '' }}>رابط ويب خارجي (Web URL)</option>
                                </select>
                                @error('link_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">الرابط أو اسم المسار</label>
                                <input type="text" name="link_action" class="form-control @error('link_action') is-invalid @enderror" value="{{ old('link_action', $banner->link_action) }}">
                                @error('link_action')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">لون خلفية الكارت (Hex)</label>
                                <input type="color" name="background_color" class="form-control" style="height: 38px; padding: 2px;" value="{{ old('background_color', $banner->background_color) }}">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">ترتيب الظهور (Display Order)</label>
                                <input type="number" name="display_order" class="form-control" value="{{ old('display_order', $banner->display_order) }}" min="0">
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">تاريخ البداية (اختياري)</label>
                                <input type="datetime-local" name="start_date" class="form-control" value="{{ old('start_date', $banner->start_date ? $banner->start_date->format('Y-m-d\TH:i') : '') }}">
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">تاريخ النهاية (اختياري)</label>
                                <input type="datetime-local" name="end_date" class="form-control" value="{{ old('end_date', $banner->end_date ? $banner->end_date->format('Y-m-d\TH:i') : '') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <label class="form-check-label font-weight-bold">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $banner->is_active) ? 'checked' : '' }}>
                                    تفعيل ظهور هذا البنر للمرضى
                                </label>
                            </div>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> حفظ التعديلات</button>
                            <a class="btn btn-secondary" href="{{ route('admin.banners.index') }}"><i class="fa fa-arrow-left"></i> إلغاء والعودة</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
