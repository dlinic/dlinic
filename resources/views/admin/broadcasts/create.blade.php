@extends('layouts.admin.app')

@section('title', 'إرسال بث لحظي عام جديد')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-paper-plane"></i> إرسال بث لحظي عام (FCM Broadcast)</h1>
            <p>بث رسالة فورية إلى هواتف المرضى أو الأطباء لإعلان صيانة، تحديث، أو عروض</p>
        </div>
        <ul class="app-breadcrumb breadcrumb">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.platform-broadcasts.index') }}">البث اللحظي</a></li>
            <li class="breadcrumb-item active">إرسال جديد</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2"><i class="fa fa-bullhorn text-primary"></i> بيانات الإشعار اللحظي</h3>
                <div class="tile-body">
                    <form method="POST" action="{{ route('admin.platform-broadcasts.store') }}" id="broadcastForm">
                        @csrf

                        <!-- Title -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">عنوان الإشعار <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" 
                                   value="{{ old('title') }}" placeholder="مثال: تنبيه صيانة دورية للمنصة / عروض خاصة" required maxlength="191">
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Message -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">نص الإشعار <span class="text-danger">*</span></label>
                            <textarea name="message" rows="4" class="form-control @error('message') is-invalid @enderror" 
                                      placeholder="اكتب نص الرسالة التي ستظهر على شاشة قفل هاتف المستخدم..." required maxlength="1000">{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-text text-muted">يفضل أن تكون الرسالة واضحة وموجزة وتجذب انتباه المستخدم.</small>
                        </div>

                        <div class="row">
                            <!-- Target Audience -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">الفئة المستهدفة <span class="text-danger">*</span></label>
                                <select name="target_audience" id="targetAudienceSelect" class="form-control @error('target_audience') is-invalid @enderror" required>
                                    <option value="all" {{ old('target_audience') === 'all' ? 'selected' : '' }}>جميع مستخدمي المنصة (مرضى وأطباء) [{{ $counts['all'] }} جهاز]</option>
                                    <option value="patients" {{ old('target_audience') === 'patients' ? 'selected' : '' }}>جميع المرضى فقط [{{ $counts['patients'] }} جهاز]</option>
                                    <option value="doctors" {{ old('target_audience') === 'doctors' ? 'selected' : '' }}>جميع الأطباء والطاقم فقط [{{ $counts['doctors'] }} جهاز]</option>
                                    <option value="clinic" {{ old('target_audience') === 'clinic' ? 'selected' : '' }}>مستخدمو عيادة معينة</option>
                                </select>
                                @error('target_audience')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Platform -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">نظام التشغيل المستهدف <span class="text-danger">*</span></label>
                                <select name="platform" class="form-control @error('platform') is-invalid @enderror" required>
                                    <option value="all" {{ old('platform') === 'all' ? 'selected' : '' }}>جميع الأنظمة (Android & iOS)</option>
                                    <option value="android" {{ old('platform') === 'android' ? 'selected' : '' }}>Android فقط</option>
                                    <option value="ios" {{ old('platform') === 'ios' ? 'selected' : '' }}>iOS فقط</option>
                                </select>
                                @error('platform')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Specific Clinic Select (Conditional) -->
                        <div class="form-group" id="clinicSelectGroup" style="display: {{ old('target_audience') === 'clinic' ? 'block' : 'none' }};">
                            <label class="control-label font-weight-bold">اختر العيادة المستهدفة</label>
                            <select name="clinic_id" class="form-control @error('clinic_id') is-invalid @enderror">
                                <option value="">-- اختر العيادة --</option>
                                @foreach($clinics as $clinic)
                                    <option value="{{ $clinic->id }}" {{ old('clinic_id') == $clinic->id ? 'selected' : '' }}>
                                        {{ $clinic->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('clinic_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Summary Notice -->
                        <div class="alert alert-warning mt-3">
                            <i class="fa fa-exclamation-triangle"></i>
                            <strong>تنبيه هام:</strong> سيتم إرسال هذا الإشعار بشكل فوري عبر خوادم Firebase Cloud Messaging لجميع الأجهزة النشطة المطابقة للاختيارات أعلاه.
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <a href="{{ route('admin.platform-broadcasts.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-right"></i> إلغاء ورجوع
                            </a>
                            <button type="submit" class="btn btn-primary" onclick="return confirm('هل أنت متأكد من رغبتك في إرسال هذا البث الجماعي الآن؟');">
                                <i class="fa fa-paper-plane"></i> إرسال البث الآن
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('targetAudienceSelect').addEventListener('change', function() {
        const clinicGroup = document.getElementById('clinicSelectGroup');
        if (this.value === 'clinic') {
            clinicGroup.style.display = 'block';
        } else {
            clinicGroup.style.display = 'none';
        }
    });
</script>
@endpush
