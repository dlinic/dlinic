@extends('layouts.admin.app')

@section('title')
{{ __('clinics.show_clinic') }} - {{ $clinic->name }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-hospital-o"></i> {{ $clinic->name }}</h1>
            <p class="text-muted mb-0"><i class="fa fa-user-md"></i> {{ $clinic->doctor_name }} - <span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">{{ $clinic->name }}</a></li>
        </ul>
    </div>

    <!-- Header Actions -->
    <div class="mb-3 d-flex justify-content-between align-items-center">
        <div>
            <span class="badge {{ $clinic->status === 'active' ? 'badge-success' : 'badge-danger' }} p-2" style="font-size: 14px;">
                <i class="fa fa-circle"></i> {{ $clinic->status === 'active' ? __('clinics.active') : __('clinics.suspended') }}
            </span>
        </div>
        <div>
            <a href="{{ route('admin.clinics.edit', $clinic) }}" class="btn btn-dark btn-sm"><i class="fa fa-edit"></i> {{ __('clinics.edit') }}</a>
            <a href="{{ route('admin.clinics.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> {{ __('clinics.cancel') }}</a>
        </div>
    </div>

    <!-- Details Tabs Container -->
    <div class="tile">
        <div class="tile-body">
            <!-- Nav Tabs -->
            <ul class="nav nav-tabs border-bottom mb-4" id="clinicTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="overview-tab" data-toggle="tab" href="#overview" role="tab"><i class="fa fa-info-circle"></i> {{ __('clinics.tab_overview') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="branches-tab" data-toggle="tab" href="#branches" role="tab"><i class="fa fa-map-marker"></i> {{ __('clinics.tab_branches') }} ({{ $clinic->branches->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="staff-tab" data-toggle="tab" href="#staff" role="tab"><i class="fa fa-users"></i> {{ __('clinics.tab_staff') }} ({{ $clinic->staff->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="patients-tab" data-toggle="tab" href="#patients" role="tab"><i class="fa fa-user-plus"></i> {{ __('clinics.tab_patients') }} ({{ $clinic->patients->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="appointments-tab" data-toggle="tab" href="#appointments" role="tab"><i class="fa fa-calendar"></i> {{ __('clinics.tab_appointments') }} ({{ $clinic->appointments->count() }})</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="features-tab" data-toggle="tab" href="#features" role="tab"><i class="fa fa-cubes"></i> {{ __('clinics.tab_features') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="subscription-tab" data-toggle="tab" href="#subscription" role="tab"><i class="fa fa-credit-card"></i> {{ __('clinics.tab_subscription') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="app-tab" data-toggle="tab" href="#app" role="tab"><i class="fa fa-mobile fa-lg"></i> {{ __('clinics.tab_app') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="activity-tab" data-toggle="tab" href="#activity" role="tab"><i class="fa fa-history"></i> {{ __('clinics.tab_activity') }}</a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="clinicTabsContent">

                <!-- Tab 1: Overview -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-user-md"></i> {{ __('clinics.doctor_owner_info') }}</h5>
                            <table class="table table-striped table-bordered">
                                <tr><th>{{ __('clinics.doctor_name') }}:</th><td><strong>{{ $clinic->doctor_name }}</strong></td></tr>
                                <tr><th>{{ __('clinics.doctor_phone') }}:</th><td><dir dir="ltr" class="text-right">{{ $clinic->doctor_phone }}</dir></td></tr>
                                <tr><th>{{ __('clinics.doctor_email') }}:</th><td>{{ $clinic->doctor_email ?: '-' }}</td></tr>
                            </table>
                        </div>

                        <div class="col-md-6">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-building"></i> {{ __('clinics.clinic_info') }}</h5>
                            <table class="table table-striped table-bordered">
                                <tr><th>{{ __('clinics.name') }}:</th><td><strong>{{ $clinic->name }}</strong></td></tr>
                                <tr><th>{{ __('clinics.specialty') }}:</th><td><span class="badge badge-info">{{ $clinic->specialty ? $clinic->specialty->name : '-' }}</span></td></tr>
                                <tr><th>الهوية البصرية:</th>
                                    <td>
                                        <span class="badge p-2 text-white" style="background-color: {{ $clinic->primary_color }};">الرئيسي ({{ $clinic->primary_color }})</span>
                                        @if($clinic->secondary_color)
                                            <span class="badge p-2 text-dark border" style="background-color: {{ $clinic->secondary_color }};">الثانوي ({{ $clinic->secondary_color }})</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr><th>{{ __('clinics.app_type') }}:</th>
                                    <td>
                                        <span class="badge {{ $clinic->app_type === 'workspace' ? 'badge-secondary' : 'badge-primary' }}">
                                            {{ $clinic->app_type === 'workspace' ? __('clinics.workspace') : __('clinics.white_label') }}
                                        </span>
                                        @if($clinic->app_type === 'workspace' && $clinic->workspace_qr_token)
                                            <div class="mt-1 small text-muted">
                                                <i class="fa fa-qrcode"></i> توكن الـ QR: <code>{{ $clinic->workspace_qr_token }}</code>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr><th>تاريخ الإنشاء:</th><td>{{ $clinic->created_at ? $clinic->created_at->format('Y-m-d H:i') : '-' }}</td></tr>
                            </table>
                        </div>

                        <div class="col-md-12 mt-3">
                            <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fa fa-align-right"></i> {{ __('clinics.description') }}</h5>
                            <div class="alert alert-light border">
                                {{ $clinic->description ?: 'لا يوجد وصف مدخل للعيادة.' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Branches -->
                <div class="tab-pane fade" id="branches" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-primary mb-0"><i class="fa fa-map-marker"></i> قائمة فروع العيادة</h5>
                        <a href="{{ route('admin.branches.create', ['clinic_id' => $clinic->id, 'redirect_to_clinic' => 1]) }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> {{ __('branches.create_new') }}
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>اسم الفرع</th>
                                    <th>رقم الهاتف</th>
                                    <th>العنوان</th>
                                    <th>الحالة</th>
                                    <th>الموقع الجغرافي</th>
                                    <th>العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($clinic->branches as $branch)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><strong>{{ $branch->name }}</strong></td>
                                    <td><dir dir="ltr" class="text-right d-inline-block">{{ $branch->phone ?: '-' }}</dir></td>
                                    <td>{{ $branch->address ?: '-' }}</td>
                                    <td>
                                        <span class="badge {{ $branch->status === 'active' ? 'badge-success' : 'badge-danger' }}">
                                            {{ $branch->status === 'active' ? __('branches.active') : __('branches.inactive') }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($branch->google_maps_url)
                                            <a href="{{ $branch->google_maps_url }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-map-pin"></i> الخريطة
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.branches.show', $branch) }}" class="btn btn-sm btn-info" title="عرض التفاصيل"><i class="fa fa-eye"></i></a>
                                        <a href="{{ route('admin.branches.edit', $branch) }}" class="btn btn-sm btn-dark" title="تعديل"><i class="fa fa-edit"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted p-4">لا توجد فروع مضافة لهذه العيادة بعد.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 3: Staff -->
                <div class="tab-pane fade" id="staff" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-users"></i> قائمة الموظفين والأطباء بالعيادة</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم الموظف</th>
                                <th>النوع</th>
                                <th>رقم الجوال</th>
                                <th>البريد الإلكتروني</th>
                                <th>الدور (Role)</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->staff as $member)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $member->name }}</strong></td>
                                <td>
                                    <span class="badge {{ $member->staff_type === 'doctor' ? 'badge-primary' : ($member->staff_type === 'nurse' ? 'badge-info' : 'badge-secondary') }}">
                                        {{ $member->staff_type === 'doctor' ? 'طبيب' : ($member->staff_type === 'nurse' ? 'تمريض' : 'سكرتارية/موظف') }}
                                    </span>
                                </td>
                                <td>{{ $member->phone }}</td>
                                <td>{{ $member->email ?: '-' }}</td>
                                <td><span class="badge badge-dark">{{ $member->role ? $member->role->name : '-' }}</span></td>
                                <td>
                                    <span class="badge {{ $member->is_active ? 'badge-success' : 'badge-danger' }}">
                                        {{ $member->is_active ? 'نشط' : 'موقوف' }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted">لا يوجد موظفون مسجلون بالعيادة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 4: Patients -->
                <div class="tab-pane fade" id="patients" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-user-plus"></i> قائمة مرضى العيادة</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم المريض</th>
                                <th>الجوال</th>
                                <th>النوع</th>
                                <th>تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->patients as $patient)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $patient->name }}</strong></td>
                                <td>{{ $patient->phone }}</td>
                                <td>{{ $patient->gender === 'male' ? 'ذكر' : 'أنثى' }}</td>
                                <td>{{ $patient->created_at ? $patient->created_at->format('Y-m-d') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">لا يوجد مرضى مسجلون بهذه العيادة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 5: Appointments -->
                <div class="tab-pane fade" id="appointments" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-calendar"></i> سجل حجوزات العيادة</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>المريض</th>
                                <th>تاريخ الموعد</th>
                                <th>الوقت</th>
                                <th>النوع</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->appointments as $appointment)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $appointment->patient ? $appointment->patient->name : '-' }}</strong></td>
                                <td>{{ $appointment->appointment_date }}</td>
                                <td>{{ $appointment->start_time }}</td>
                                <td><span class="badge badge-light border">{{ $appointment->type }}</span></td>
                                <td><span class="badge badge-info">{{ $appointment->status }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted">لا توجد حجوزات مسجلة بهذه العيادة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 6: Features -->
                <div class="tab-pane fade" id="features" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-cubes"></i> إدارة الـ Feature Flags للعيادة</h5>
                    <p class="text-muted">التحكم في تفعيل وتجميد ميزات النظام لهذه العيادة بشكل منفصل:</p>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الميزة (Feature Name)</th>
                                <th>المفتاح التقني (Key)</th>
                                <th>السعر وقت التفعيل</th>
                                <th>الحالة بالعيادة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allFeatures as $feature)
                            @php
                                $clinicFeature = $clinic->clinicFeatures->where('feature_id', $feature->id)->first();
                                $isEnabled = $clinicFeature ? $clinicFeature->is_enabled : false;
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $feature->name }}</strong></td>
                                <td><code>{{ $feature->key }}</code></td>
                                <td>{{ number_format($clinicFeature ? $clinicFeature->price : $feature->price, 2) }} ج.م</td>
                                <td>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input feature-toggle" 
                                               id="featureSwitch-{{ $feature->id }}" 
                                               data-feature-id="{{ $feature->id }}" 
                                               {{ $isEnabled ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="featureSwitch-{{ $feature->id }}" style="cursor: pointer;">
                                            <span class="badge {{ $isEnabled ? 'badge-success' : 'badge-secondary' }}" id="featureBadge-{{ $feature->id }}">
                                                {{ $isEnabled ? 'مفعّلة' : 'معطّلة' }}
                                            </span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Tab 7: Subscription & Billing -->
                <div class="tab-pane fade" id="subscription" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-credit-card"></i> سجل اشتراكات وفواتير العيادة</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الباقة المشترك بها</th>
                                <th>المبلغ</th>
                                <th>دورية الفوترة</th>
                                <th>بداية الاشتراك</th>
                                <th>نهاية الاشتراك</th>
                                <th>حالة الدفع</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->billings as $billing)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $billing->package ? $billing->package->name : '-' }}</strong></td>
                                <td>{{ number_format($billing->amount, 2) }} ج.م</td>
                                <td><span class="badge badge-info">{{ $billing->billing_cycle === 'yearly' ? 'سنوي' : 'شهري' }}</span></td>
                                <td>{{ $billing->starts_at }}</td>
                                <td>{{ $billing->ends_at }}</td>
                                <td><span class="badge badge-success">{{ $billing->payment_status }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted">لا يوجد سجل اشتراكات سابق لهذه العيادة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Tab 8: Application -->
                <div class="tab-pane fade" id="app" role="tabpanel">
                    @if($clinic->app_type === 'workspace')
                        <h5 class="text-primary mb-3"><i class="fa fa-qrcode fa-lg"></i> رمز QR لمساحة العمل المشتركة (Workspace)</h5>
                        
                        @if($clinic->status === 'active')
                            <div class="row mb-4">
                                <div class="col-md-4 text-center">
                                    <div class="p-3 bg-white border rounded d-inline-block shadow-sm" id="qr-container">
                                        {!! app(\App\Services\Admin\WorkspaceService::class)->buildQrImageSvg($clinic) !!}
                                    </div>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-primary btn-sm px-3" onclick="printQr()">
                                            <i class="fa fa-print"></i> طباعة رمز QR
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="alert alert-info">
                                        <h5><i class="fa fa-info-circle"></i> دليل الاستخدام للعيادة:</h5>
                                        <ul class="mb-0 pr-3 mt-2" style="list-style-type: arabic-indic;">
                                            <li>قم بطباعة رمز QR أعلاه وتثبيته في مكتب استقبال العيادة.</li>
                                            <li>يستطيع المريض مسح الكود باستخدام كاميرا هاتفه أو قارئ الـ QR داخل تطبيق <strong>"My Clinic"</strong> المشترك لإضافة عيادتكم فوراً لقائمته.</li>
                                            <li>يمكن للأطباء وموظفي الاستقبال الدخول مباشرة من نفس التطبيق برقم جوالهم المسجل دون الحاجة لمسح الـ QR.</li>
                                        </ul>
                                    </div>

                                    <div class="card border-warning mt-3">
                                        <div class="card-header bg-warning text-dark font-weight-bold">
                                            <i class="fa fa-refresh"></i> إعادة توليد رمز الـ QR (Revoke)
                                        </div>
                                        <div class="card-body">
                                            <p class="text-muted small mb-2">
                                                إذا تم تسريب الكود المطبوع أو رغبت في إلغاء الرمز القديم، يمكنك إعادة توليد توكن جديد. 
                                                <strong>ملاحظة:</strong> لن يؤثر هذا على المرضى الذين قاموا بإضافة العيادة مسبقاً، بل سيبطل الكود القديم فقط للرواد الجدد.
                                            </p>
                                            <form action="{{ route('admin.clinics.regenerate-qr-token', $clinic) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في إعادة توليد رمز QR؟ سيؤدي هذا لإبطال الرمز القديم فوراً.');">
                                                @csrf
                                                <button type="submit" class="btn btn-warning font-weight-bold btn-sm">
                                                    <i class="fa fa-refresh"></i> إعادة توليد وإبطال القديم
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-danger">
                                <i class="fa fa-exclamation-triangle"></i> <strong>العيادة موقوفة/معطلة حالياً:</strong> 
                                لا يمكن عرض أو توليد رمز QR إلا عندما تكون حالة العيادة <strong>نشطة (Active)</strong>. يرجى تفعيل العيادة أولاً من الشاشة الرئيسية.
                            </div>
                        @endif
                    @else
                        <h5 class="text-primary mb-3"><i class="fa fa-mobile fa-lg"></i> إعدادات وحالة بناء تطبيق العيادة</h5>
                        @if($clinic->app)
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr><th>اسم التطبيق:</th><td><strong>{{ $clinic->app->app_name }}</strong></td></tr>
                                    <tr><th>حالة البناء:</th><td><span class="badge badge-warning">{{ $clinic->app->status }}</span></td></tr>
                                    <tr><th>أندرويد Package:</th><td><code>{{ $clinic->app->android_package_name ?: 'قيد الإعداد' }}</code></td></tr>
                                    <tr><th>iOS Bundle ID:</th><td><code>{{ $clinic->app->ios_bundle_id ?: 'قيد الإعداد' }}</code></td></tr>
                                </table>
                            </div>
                        </div>
                        @else
                        <p class="text-muted">لا تتوفر بيانات بناء مخصصة لهذا التطبيق حتى الآن.</p>
                        @endif
                    @endif

                    <div class="row mt-4">
                        <div class="col-md-8">
                            <div class="card border-danger">
                                <div class="card-header bg-danger text-white font-weight-bold">
                                    <i class="fa fa-exclamation-triangle"></i> منطقة العمليات الحساسة (تغيير نوع التطبيق)
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">نوع التطبيق الحالي للعيادة هو: 
                                        <strong>{{ $clinic->app_type === 'workspace' ? 'تطبيق مشترك (Workspace)' : 'تطبيق مستقل (White-label)' }}</strong>.
                                    </p>
                                    @if($clinic->app_type === 'white_label')
                                        <div class="alert alert-warning">
                                            <strong><i class="fa fa-info-circle"></i> تنبيه التحويل إلى تطبيق مشترك (Workspace):</strong>
                                            سيؤدي هذا إلى إيقاف تطبيق العيادة المستقل المنشور على المتاجر ومسح إعدادات الحزم الخاصة به، وسيتم معاملة العيادة كمساحة عمل داخل التطبيق المشترك (My Clinic).
                                        </div>
                                    @else
                                        <div class="alert alert-warning">
                                            <strong><i class="fa fa-info-circle"></i> تنبيه التحويل إلى تطبيق مستقل (White-label):</strong>
                                            سيؤدي هذا إلى تهيئة ملف بناء مستقل للعيادة من الصفر (Build Factory)، لإنشاء وتطوير ونشر تطبيق خاص بالعيادة مستقل تماماً عن التطبيق المشترك.
                                        </div>
                                    @endif
                                    
                                    <form action="{{ route('admin.clinics.change-app-type', $clinic) }}" method="POST" class="mt-3">
                                        @csrf
                                        <div class="custom-control custom-checkbox mb-3">
                                            <input type="checkbox" class="custom-control-input" id="confirmAppTypeChange" name="confirm_app_type_change" value="1" required>
                                            <label class="custom-control-label text-danger font-weight-bold" for="confirmAppTypeChange" style="cursor: pointer;">
                                                أقر بأنني على دراية كاملة بتبعات تغيير نوع التطبيق للعيادة وأريد الاستمرار.
                                            </label>
                                        </div>
                                        <button type="submit" class="btn btn-danger font-weight-bold">
                                            <i class="fa fa-exchange"></i> تحويل نوع التطبيق إلى {{ $clinic->app_type === 'white_label' ? 'تطبيق مشترك (Workspace)' : 'تطبيق مستقل (White-label)' }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 9: Activity Log -->
                <div class="tab-pane fade" id="activity" role="tabpanel">
                    <h5 class="text-primary mb-3"><i class="fa fa-history"></i> سجل النشاطات الحساسة للعيادة</h5>
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>العملية (Action)</th>
                                <th>الوصف</th>
                                <th>القائم بالعملية</th>
                                <th>التاريخ والوقت</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clinic->activityLogs as $log)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->description }}</td>
                                <td>{{ $log->causer ? $log->causer->name : 'النظام' }}</td>
                                <td>{{ $log->created_at ? $log->created_at->format('Y-m-d H:i') : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">لا يوجد سجل نشاطات مسجل لهذه العيادة بعد.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        $('.feature-toggle').on('change', function() {
            var is_enabled = $(this).prop('checked') ? 1 : 0;
            var featureId = $(this).data('feature-id');
            var url = "{{ route('admin.clinics.toggle-feature', ['clinic' => $clinic->slug, 'feature' => ':featureId']) }}".replace(':featureId', featureId);
            var switchInput = $(this);
            var badge = $('#featureBadge-' + featureId);

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    is_enabled: is_enabled
                },
                success: function(data) {
                    if (data.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        if (is_enabled) {
                            badge.removeClass('badge-secondary').addClass('badge-success').text("مفعّلة");
                        } else {
                            badge.removeClass('badge-success').addClass('badge-secondary').text("معطّلة");
                        }
                    } else {
                        if (typeof toastr !== "undefined") {
                            toastr.error(data.message);
                        }
                        switchInput.prop('checked', !is_enabled);
                    }
                },
                error: function(xhr) {
                    if (typeof toastr !== "undefined") {
                        toastr.error("حدث خطأ أثناء تعديل ميزة العيادة.");
                    }
                    switchInput.prop('checked', !is_enabled);
                }
            });
        });
    });

    function printQr() {
        var win = window.open('', '_blank');
        win.document.write('<html><head><title>طباعة رمز QR - ' + "{{ $clinic->name }}" + '</title>');
        win.document.write('<style>body{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100vh;font-family:sans-serif;margin:0;} svg{width:350px;height:350px;} h2{margin-top:20px; text-align:center;}</style></head><body>');
        win.document.write(document.getElementById('qr-container').innerHTML);
        win.document.write('<h2>' + "{{ $clinic->name }}" + '</h2>');
        win.document.write('<p style="text-align:center;color:#666;">امسح الكود عبر تطبيق My Clinic للدخول لعيادتنا</p>');
        win.document.write('</body></html>');
        win.document.close();
        win.focus();
        setTimeout(function() {
            win.print();
            win.close();
        }, 500);
    }
</script>
@endpush
