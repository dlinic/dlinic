@extends('layouts.admin.app')

@section('title', 'نظام وضع الصيانة الشامل للتطبيق (Global Mobile Maintenance Mode)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-wrench"></i> نظام وضع الصيانة الشامل لتطبيق الموبايل (Global Maintenance Mode)</h1>
            <p>إغلاق التطبيق مؤقتاً وتحويل المستخدمين لشاشة الصيانة المجدولة مع استثناء أجهزة الفريق التقني</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">وضع الصيانة</li>
        </ul>
    </div>

    <!-- Status Banner -->
    @if($isMaintenanceMode)
        <div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4">
            <i class="fa fa-exclamation-triangle fa-2x mr-3 text-danger"></i>
            <div>
                <h5 class="alert-heading font-weight-bold mb-1">⚠️ وضع الصيانة مفعل حالياً! (Maintenance Mode Active)</h5>
                <p class="mb-0">تطبيق الموبايل مغلق في وجه المرضى والأطباء وتظهر لهم شاشة الصيانة، باستثناء الأجهزة المصرح لها في قائمة الاستثناءات أدناه.</p>
            </div>
        </div>
    @else
        <div class="alert alert-success shadow-sm border-0 d-flex align-items-center mb-4">
            <i class="fa fa-check-circle fa-2x mr-3 text-success"></i>
            <div>
                <h5 class="alert-heading font-weight-bold mb-1">✅ التطبيق يعمل بشكل طبيعي ومتاح للجميع</h5>
                <p class="mb-0">كافة خدمات الكشف والحجز والاستشارات متاحة للمرضى والأطباء بدون أي قيود صيانة.</p>
            </div>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-sliders"></i> لوحة تحكم وضع الصيانة والتجاوز التقني</h3>
                <div class="tile-body">
                    <form method="POST" action="{{ route('admin.maintenance.update') }}">
                        @csrf

                        <!-- Master Toggle -->
                        <div class="card p-3 mb-4 {{ $isMaintenanceMode ? 'border-danger bg-light' : 'border-success' }}">
                            <div class="custom-control custom-switch custom-switch-lg">
                                <input type="checkbox" class="custom-control-input" id="maintenanceSwitch" name="mobile_maintenance_mode" value="1" {{ $isMaintenanceMode ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-dark" for="maintenanceSwitch" style="font-size: 16px; cursor: pointer;">
                                    تفعيل وضع الصيانة الشامل لتطبيق الموبايل (Global Mobile Maintenance Mode)
                                </label>
                            </div>
                            <small class="text-muted mt-2 d-block">عند التفعيل، سيرى مستخدمو تطبيق الموبايل رسالة الصيانة فور فتح التطبيق ولن يتمكنوا من تنفيذ أي عمليات طبية أو حجوزات.</small>
                        </div>

                        <!-- Maintenance Message -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">نص رسالة الصيانة التي تظهر للمريض <span class="text-danger">*</span></label>
                            <textarea name="mobile_maintenance_message" rows="3" class="form-control" required>{{ old('mobile_maintenance_message', $message) }}</textarea>
                            <small class="form-text text-muted">صيغة ودية توضح للمريض سبب التوقف المؤقت ووقت العودة التقريبي.</small>
                        </div>

                        <!-- Expected End Time -->
                        <div class="form-group">
                            <label class="control-label font-weight-bold">الوقت المتوقع للعودة (End Time / ETA)</label>
                            <input type="text" name="mobile_maintenance_end_time" class="form-control" placeholder="مثال: الساعة 08:00 مساءً بتوقيت القاهرة، أو خلال ساعة واحدة" value="{{ old('mobile_maintenance_end_time', $endTime) }}">
                        </div>

                        <hr class="my-4">

                        <!-- Tech Team Bypass Rules -->
                        <h4 class="text-primary mb-3"><i class="fa fa-user-secret"></i> استثناءات الفريق التقني (Tech Team Bypass)</h4>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">عناوين الـ IP المستثناة (Whitelisted IPs)</label>
                            <input type="text" name="mobile_maintenance_bypass_ips" class="form-control" placeholder="مثال: 192.168.1.100, 105.198.42.12" value="{{ old('mobile_maintenance_bypass_ips', $bypassIps) }}" dir="ltr">
                            <small class="form-text text-muted">افصل بين عناوين الـ IP بفاصلة (,). أجهزة المطورين بهذه العناوين ستعمل معها المنصة بشكل كامل حتى أثناء الصيانة.</small>
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">مفتاح التجاوز البرمجي السري (Bypass Header Key)</label>
                            <div class="input-group" dir="ltr">
                                <input type="text" id="mobileMaintenanceBypassKey" name="mobile_maintenance_bypass_key" class="form-control @error('mobile_maintenance_bypass_key') is-invalid @enderror" placeholder="اتركه فارغاً لتعطيله، أو أدخل مفتاحاً عشوائياً قوياً (16 حرفاً فأكثر)" value="{{ old('mobile_maintenance_bypass_key', $bypassKey) }}">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" onclick="const arr = new Uint8Array(16); window.crypto.getRandomValues(arr); document.getElementById('mobileMaintenanceBypassKey').value = Array.from(arr, b => b.toString(16).padStart(2, '0')).join('');">
                                        توليد مفتاح قوي
                                    </button>
                                </div>
                            </div>
                            @error('mobile_maintenance_bypass_key')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                            <small class="form-text text-muted">يمكن لتطبيق الاختبار إرسال هيدر HTTP باسم <code>X-Maintenance-Bypass</code> بقيمة هذا المفتاح فقط (لا يُقبل في روابط URL حمايةً من التسريب).</small>
                        </div>

                        <div class="tile-footer d-flex justify-content-between pt-3">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> حفظ وتطبيق الإعدادات</button>
                            <a class="btn btn-secondary" href="{{ route('admin.dashboard') }}"><i class="fa fa-arrow-left"></i> إلغاء والعودة</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
