@extends('layouts.admin.app')

@section('title', 'فحص ملف ترخيص الطبيب - KYC Dossier')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-user-md"></i> ملف تدقيق ترخيص الطبيب: {{ $doctor->name }}</h1>
            <p>مراجعة بيانات الاعتماد والتراخيص المهنية ورقم القيد بنقابة الأطباء</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.doctor-kyc.index') }}">اعتماد التراخيص</a></li>
            <li class="breadcrumb-item active">تدقيق الملف</li>
        </ul>
    </div>

    <div class="row">
        <!-- Left: Doctor Details Card -->
        <div class="col-md-5">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-info-circle"></i> البيانات الشخصية والمهنية</h3>
                <div class="tile-body">
                    <div class="text-center mb-3">
                        <img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->name }}" class="rounded-circle border" style="width: 90px; height: 90px; object-fit: cover;">
                        <h4 class="mt-2 mb-0 font-weight-bold">{{ $doctor->name }}</h4>
                        <span class="text-muted">{{ $doctor->title ?? 'طبيب' }} - {{ $doctor->specialty ?? 'طب عام' }}</span>
                    </div>

                    <table class="table table-bordered table-sm">
                        <tr>
                            <th class="bg-light" style="width: 40%;">العيادة التابع لها</th>
                            <td><strong>{{ $doctor->clinic?->name ?? 'غير مرتبط بعيادة' }}</strong></td>
                        </tr>
                        <tr>
                            <th class="bg-light">رقم الجوال</th>
                            <td dir="ltr" class="text-right">{{ $doctor->phone }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">البريد الإلكتروني</th>
                            <td dir="ltr" class="text-right">{{ $doctor->email ?? 'غير متوفر' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">سنوات الخبرة</th>
                            <td>{{ $doctor->experience_years ? $doctor->experience_years . ' سنوات' : 'غير محدد' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">الشهادة / الزمالة</th>
                            <td>{{ $doctor->featured_certificate ?? 'غير محدد' }}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">حالة الترخيص الحالية</th>
                            <td>
                                @if($doctor->kyc_status === 'approved')
                                    <span class="badge badge-success"><i class="fa fa-check"></i> معتمد ومفعل</span>
                                @elseif($doctor->kyc_status === 'rejected')
                                    <span class="badge badge-danger"><i class="fa fa-times"></i> مرفوض</span>
                                @else
                                    <span class="badge badge-warning text-dark"><i class="fa fa-clock-o"></i> بانتظار الاعتماد</span>
                                @endif
                            </td>
                        </tr>
                        @if($doctor->kyc_notes)
                        <tr>
                            <th class="bg-light">ملاحظات الرفض/التدقيق</th>
                            <td class="text-danger small">{{ $doctor->kyc_notes }}</td>
                        </tr>
                        @endif
                    </table>

                    @if($doctor->bio)
                        <div class="card p-2 bg-light border-0">
                            <small class="font-weight-bold text-muted mb-1">النبذة التعريفية (Bio):</small>
                            <p class="mb-0 small">{{ $doctor->bio }}</p>
                        </div>
                    @endif
                </div>

                <div class="tile-footer d-flex justify-content-between pt-3">
                    <form method="POST" action="{{ route('admin.doctor-kyc.approve', $doctor->id) }}" onsubmit="return confirm('تأكيد اعتماد الطبيب وتفعيل صلاحياته بالموبايل؟');">
                        @csrf
                        <button type="submit" class="btn btn-success" {{ $doctor->kyc_status === 'approved' ? 'disabled' : '' }}>
                            <i class="fa fa-check-circle"></i> اعتماد الترخيص الآن
                        </button>
                    </form>

                    <button type="button" class="btn btn-outline-danger" data-toggle="modal" data-target="#rejectModal">
                        <i class="fa fa-times-circle"></i> رفض مع ذكر السبب
                    </button>
                </div>
            </div>
        </div>

        <!-- Right: Verification Documents Preview -->
        <div class="col-md-7">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-file-text-o"></i> المستندات والتراخيص الطبية المرفوعة</h3>
                <div class="tile-body">
                    <!-- Syndicate Card Document -->
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="font-weight-bold mb-0 text-primary">
                                <i class="fa fa-id-badge"></i> بطاقة نقابة الأطباء (Syndicate Card)
                            </h5>
                            <span>
                                رقم القيد: <code>{{ $doctor->medical_syndicate_number ?? 'غير مدخل' }}</code>
                            </span>
                        </div>
                        @if($doctor->syndicate_card_path)
                            @php
                                $syndicateDocUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate']);
                                $syndicateDownloadUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'download' => 1]);
                                $syndicateIsPdf = str_ends_with(strtolower($doctor->syndicate_card_path), '.pdf');
                            @endphp
                            <div class="text-center p-2 bg-white rounded border">
                                @if($syndicateIsPdf)
                                    <div class="py-4">
                                        <i class="fa fa-file-pdf-o fa-3x text-danger mb-2"></i>
                                        <div>
                                            <a href="{{ $syndicateDocUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-external-link"></i> فتح ملف PDF
                                            </a>
                                            <a href="{{ $syndicateDownloadUrl }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="fa fa-download"></i> تحميل
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $syndicateDocUrl }}" target="_blank" rel="noopener">
                                        <img src="{{ $syndicateDocUrl }}" alt="Syndicate Card" style="max-height: 220px; max-width: 100%; object-fit: contain;">
                                    </a>
                                    <div class="mt-1">
                                        <small class="text-muted"><i class="fa fa-search-plus"></i> انقر للتكبير</small>
                                        <span class="mx-1 text-muted">|</span>
                                        <a href="{{ $syndicateDownloadUrl }}" class="small text-secondary"><i class="fa fa-download"></i> تحميل</a>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-secondary text-center mb-0 small">
                                لم يتم رفع صورة بطاقة النقابة بعد.
                            </div>
                        @endif
                    </div>

                    <!-- Medical Practice License Document -->
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="font-weight-bold mb-0 text-primary">
                                <i class="fa fa-certificate"></i> ترخيص مزاولة المهنة (Medical License)
                            </h5>
                            <span>
                                رقم الترخيص: <code>{{ $doctor->medical_license_number ?? 'غير مدخل' }}</code>
                            </span>
                        </div>
                        @if($doctor->medical_license_path)
                            @php
                                $licenseDocUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license']);
                                $licenseDownloadUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license', 'download' => 1]);
                                $licenseIsPdf = str_ends_with(strtolower($doctor->medical_license_path), '.pdf');
                            @endphp
                            <div class="text-center p-2 bg-white rounded border">
                                @if($licenseIsPdf)
                                    <div class="py-4">
                                        <i class="fa fa-file-pdf-o fa-3x text-danger mb-2"></i>
                                        <div>
                                            <a href="{{ $licenseDocUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-external-link"></i> فتح ملف PDF
                                            </a>
                                            <a href="{{ $licenseDownloadUrl }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="fa fa-download"></i> تحميل
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $licenseDocUrl }}" target="_blank" rel="noopener">
                                        <img src="{{ $licenseDocUrl }}" alt="Medical License" style="max-height: 220px; max-width: 100%; object-fit: contain;">
                                    </a>
                                    <div class="mt-1">
                                        <small class="text-muted"><i class="fa fa-search-plus"></i> انقر للتكبير</small>
                                        <span class="mx-1 text-muted">|</span>
                                        <a href="{{ $licenseDownloadUrl }}" class="small text-secondary"><i class="fa fa-download"></i> تحميل</a>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-secondary text-center mb-0 small">
                                لم يتم رفع صورة ترخيص مزاولة المهنة بعد.
                            </div>
                        @endif
                    </div>

                    <!-- Facility License Document -->
                    <div class="border rounded p-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="font-weight-bold mb-0 text-primary">
                                <i class="fa fa-hospital-o"></i> ترخيص المنشأة الطبية (Facility License)
                            </h5>
                        </div>
                        @if($doctor->facility_license_path)
                            @php
                                $facilityDocUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'facility']);
                                $facilityDownloadUrl = route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'facility', 'download' => 1]);
                                $facilityIsPdf = str_ends_with(strtolower($doctor->facility_license_path), '.pdf');
                            @endphp
                            <div class="text-center p-2 bg-white rounded border">
                                @if($facilityIsPdf)
                                    <div class="py-4">
                                        <i class="fa fa-file-pdf-o fa-3x text-danger mb-2"></i>
                                        <div>
                                            <a href="{{ $facilityDocUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-external-link"></i> فتح ملف PDF
                                            </a>
                                            <a href="{{ $facilityDownloadUrl }}" class="btn btn-sm btn-outline-secondary">
                                                <i class="fa fa-download"></i> تحميل
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $facilityDocUrl }}" target="_blank" rel="noopener">
                                        <img src="{{ $facilityDocUrl }}" alt="Facility License" style="max-height: 220px; max-width: 100%; object-fit: contain;">
                                    </a>
                                    <div class="mt-1">
                                        <small class="text-muted"><i class="fa fa-search-plus"></i> انقر للتكبير</small>
                                        <span class="mx-1 text-muted">|</span>
                                        <a href="{{ $facilityDownloadUrl }}" class="small text-secondary"><i class="fa fa-download"></i> تحميل</a>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-secondary text-center mb-0 small">
                                لم يتم رفع صورة ترخيص المنشأة الطبية بعد.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject Reason Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.doctor-kyc.reject', $doctor->id) }}">
                    @csrf
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="rejectModalLabel"><i class="fa fa-times-circle"></i> رفض اعتماد ترخيص الطبيب</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="control-label font-weight-bold">سبب الرفض والملاحظات للمراجعة <span class="text-danger">*</span></label>
                            <textarea name="reason" rows="4" class="form-control" placeholder="يرجى توضيح سبب عدم الاعتماد (مثال: صورة بطاقة النقابة غير واضحة، رقم القيد غير مطابق لسجلات النقابة...)" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-danger"><i class="fa fa-send"></i> تأكيد الرفض</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
