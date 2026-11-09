@extends('layouts.admin.app')

@section('title', 'تعديل قالب إشعار تلقائي')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-edit"></i> تعديل قالب إشعار: {{ $pushTemplate->name }}</h1>
            <p>تخصيص صياغة العنوان والرسالة والمتغيرات اللحظية للإشعار التلقائي</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.push-templates.index') }}">قوالب الإشعارات</a></li>
            <li class="breadcrumb-item active">تعديل</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-sliders"></i> إعدادات القالب</h3>
                <div class="tile-body">
                    <form method="POST" action="{{ route('admin.push-templates.update', $pushTemplate->id) }}">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label class="control-label font-weight-bold">مفتاح المشغّل البرمجي (Trigger Key)</label>
                            <input type="text" class="form-control" value="{{ $pushTemplate->trigger_key }}" disabled readonly>
                            <small class="form-text text-muted">هذا المفتاح ثابت ومرتبط برمجياً بأحداث النظام داخل التطبيق والباك إند.</small>
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">اسم المشغّل (الوصف التعريفي) <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $pushTemplate->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">الفئة المستهدفة <span class="text-danger">*</span></label>
                            <select name="target_audience" class="form-control @error('target_audience') is-invalid @enderror" required>
                                <option value="patient" {{ old('target_audience', $pushTemplate->target_audience) === 'patient' ? 'selected' : '' }}>المرضى (Patient App)</option>
                                <option value="doctor" {{ old('target_audience', $pushTemplate->target_audience) === 'doctor' ? 'selected' : '' }}>الأطباء وطاقم العيادة (Doctor/Staff App)</option>
                                <option value="all" {{ old('target_audience', $pushTemplate->target_audience) === 'all' ? 'selected' : '' }}>الجميع (All)</option>
                            </select>
                            @error('target_audience')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">عنوان الإشعار (Notification Title) <span class="text-danger">*</span></label>
                            <input type="text" name="title_template" class="form-control @error('title_template') is-invalid @enderror" value="{{ old('title_template', $pushTemplate->title_template) }}" required>
                            @error('title_template')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">نص الرسالة التلقائية (Notification Body) <span class="text-danger">*</span></label>
                            <textarea name="body_template" rows="4" class="form-control @error('body_template') is-invalid @enderror" required>{{ old('body_template', $pushTemplate->body_template) }}</textarea>
                            @error('body_template')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-text text-muted">
                                <strong>المتغيرات المتاحة لهذا المشغل:</strong>
                                <code>{{ $pushTemplate->variables_hint }}</code>
                            </small>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <label class="form-check-label font-weight-bold">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $pushTemplate->is_active) ? 'checked' : '' }}>
                                    تفعيل إرسال هذا الإشعار تلقائياً عند حدوث الحدث
                                </label>
                            </div>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> حفظ التعديلات</button>
                            <a class="btn btn-secondary" href="{{ route('admin.push-templates.index') }}"><i class="fa fa-arrow-left"></i> إلغاء والعودة</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
