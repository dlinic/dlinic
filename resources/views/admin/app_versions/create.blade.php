@extends('layouts.admin.app')

@section('title', 'إضافة قاعدة إصدار تطبيق جديدة')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-plus-circle"></i> إضافة قاعدة إصدار تطبيق</h1>
            <p>تحديد الإصدار الأدنى والأحدث وروابط التحديث الإجباري للموبايل</p>
        </div>
        <ul class="app-breadcrumb breadcrumb">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.app-versions.index') }}">إصدارات التطبيق</a></li>
            <li class="breadcrumb-item active">إضافة جديدة</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2">بيانات الإصدار وسياسة التحديث</h3>
                <div class="tile-body">
                    <form method="POST" action="{{ route('admin.app-versions.store') }}">
                        @csrf

                        <div class="row">
                            <!-- Platform -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">نظام التشغيل <span class="text-danger">*</span></label>
                                <select name="platform" class="form-control @error('platform') is-invalid @enderror" required>
                                    <option value="android" {{ old('platform') === 'android' ? 'selected' : '' }}>Android</option>
                                    <option value="ios" {{ old('platform') === 'ios' ? 'selected' : '' }}>iOS</option>
                                    <option value="all" {{ old('platform') === 'all' ? 'selected' : '' }}>جميع الأنظمة (All)</option>
                                </select>
                                @error('platform')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- App Type -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">نوع التطبيق <span class="text-danger">*</span></label>
                                <select name="app_type" class="form-control @error('app_type') is-invalid @enderror" required>
                                    <option value="patient" {{ old('app_type') === 'patient' ? 'selected' : '' }}>تطبيق المريض</option>
                                    <option value="doctor" {{ old('app_type') === 'doctor' ? 'selected' : '' }}>تطبيق الطبيب</option>
                                    <option value="unified" {{ old('app_type') === 'unified' ? 'selected' : '' }}>التطبيق الموحد (Unified)</option>
                                </select>
                                @error('app_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Min Supported Version -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">الإصدار الأدنى المدعوم (Min Supported) <span class="text-danger">*</span></label>
                                <input type="text" name="min_supported_version" class="form-control @error('min_supported_version') is-invalid @enderror" 
                                       value="{{ old('min_supported_version', '1.0.0') }}" placeholder="مثال: 1.0.0" required dir="ltr">
                                <small class="form-text text-muted">أي مستخدم يعمل بإصدار أقل من هذا سيُمنع من استخدام التطبيق حتى يُحدث.</small>
                                @error('min_supported_version')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Latest Version -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">أحدث إصدار متوفر (Latest Version) <span class="text-danger">*</span></label>
                                <input type="text" name="latest_version" class="form-control @error('latest_version') is-invalid @enderror" 
                                       value="{{ old('latest_version', '1.1.0') }}" placeholder="مثال: 1.1.0" required dir="ltr">
                                <small class="form-text text-muted">رقم أحدث إصدار مرفوع على المتجر لإظهار رسالة التحديث للمستخدم.</small>
                                @error('latest_version')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Google Play URL -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">رابط متجر Google Play</label>
                                <input type="url" name="google_play_url" class="form-control @error('google_play_url') is-invalid @enderror" 
                                       value="{{ old('google_play_url') }}" placeholder="https://play.google.com/store/apps/details?id=..." dir="ltr">
                                @error('google_play_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- App Store URL -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">رابط متجر App Store</label>
                                <input type="url" name="app_store_url" class="form-control @error('app_store_url') is-invalid @enderror" 
                                       value="{{ old('app_store_url') }}" placeholder="https://apps.apple.com/app/..." dir="ltr">
                                @error('app_store_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Update Dialog Title & Message -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">عنوان نافذة التحديث في التطبيق</label>
                            <input type="text" name="update_title" class="form-control @error('update_title') is-invalid @enderror" 
                                   value="{{ old('update_title', 'تحديث ضروري للتطبيق') }}" placeholder="تحديث جديد متوفر">
                            @error('update_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">رسالة التحديث للمستخدم</label>
                            <textarea name="update_message" rows="3" class="form-control @error('update_message') is-invalid @enderror" 
                                      placeholder="يرجى تحديث التطبيق الآن للاستفادة من أحدث المزايا والتحسينات الأمنية...">{{ old('update_message', 'يتوفر إصدار جديد يحتوي على ترقيات هامة للنظام والخدمات الطبية. يرجى التحديث للمتابعة.') }}</textarea>
                            @error('update_message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Options Checkboxes -->
                        <div class="form-group border p-3 rounded bg-light">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" name="is_force_update" value="1" class="custom-control-input" id="forceUpdateCheck" {{ old('is_force_update') ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-danger" for="forceUpdateCheck">
                                    تفعيل التحديث الإجباري فوراً (Force Update لجميع الإصدارات السابقة)
                                </label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="activeCheck" {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="activeCheck">
                                    تفعيل هذه القاعدة في النظام
                                </label>
                            </div>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <a href="{{ route('admin.app-versions.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-right"></i> إلغاء ورجوع
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> حفظ قاعدة الإصدار
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
