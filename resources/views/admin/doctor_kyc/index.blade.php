@extends('layouts.admin.app')

@section('title', 'مركز تدقيق واعتماد تراخيص الأطباء (Doctor KYC Queue)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-id-card"></i> مركز تدقيق واعتماد تراخيص مزاولة المهنة (Doctor KYC Queue)</h1>
            <p>مراجعة وتدقيق بطاقات نقابة الأطباء وتراخيص المنشآت الطبية قبل السماح للأطباء بممارسة الكشف عبر الموبايل</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">اعتماد تراخيص الأطباء</li>
        </ul>
    </div>

    <!-- Status KPI Widgets -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-clock-o fa-3x"></i>
                <div class="info">
                    <h4>بانتظار المراجعة والتدقيق</h4>
                    <p><b>{{ number_format($pendingCount) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="widget-small success coloured-icon">
                <i class="icon fa fa-check-circle fa-3x"></i>
                <div class="info">
                    <h4>تراخيص معتمدة ومفعلة</h4>
                    <p><b>{{ number_format($approvedCount) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="widget-small danger coloured-icon">
                <i class="icon fa fa-times-circle fa-3x"></i>
                <div class="info">
                    <h4>طلبات مرفوضة</h4>
                    <p><b>{{ number_format($rejectedCount) }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            <form method="GET" action="{{ route('admin.doctor-kyc.index') }}">
                <div class="row">
                    <div class="col-md-4 form-group mb-md-0">
                        <label>بحث (الاسم، الجوال، رقم القيد، رقم الترخيص)</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="ابحث..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 form-group mb-md-0">
                        <label>العيادة</label>
                        <select name="clinic_id" class="form-control form-control-sm">
                            <option value="">كافة العيادات</option>
                            @foreach($clinics as $clinic)
                                <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-md-0">
                        <label>حالة الاعتماد (KYC Status)</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">جميع الحالات</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>بانتظار المراجعة (Pending)</option>
                            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>معتمد ومفعل (Approved)</option>
                            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>مرفوض (Rejected)</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-0 d-flex align-items-end" style="gap: 6px;">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> تصفية</button>
                        <a href="{{ route('admin.doctor-kyc.index') }}" class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> إعادة ضبط</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Doctors Table -->
    <div class="tile">
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>الطبيب</th>
                            <th>العيادة التابع لها</th>
                            <th>التخصص واللقب</th>
                            <th>رقم قيد النقابة</th>
                            <th>رقم ترخيص المزاولة</th>
                            <th>حالة الاعتماد</th>
                            <th>تاريخ التسجيل</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($doctors as $doctor)
                            <tr>
                                <td>{{ $doctor->id }}</td>
                                <td>
                                    <strong>{{ $doctor->name }}</strong>
                                    <div class="small text-muted" dir="ltr">{{ $doctor->phone }}</div>
                                </td>
                                <td>
                                    @if($doctor->clinic)
                                        <span class="badge badge-light border">{{ $doctor->clinic->name }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span>{{ $doctor->title ?? 'طبيب' }}</span>
                                    <div class="small text-muted">{{ $doctor->specialty ?? 'عام' }}</div>
                                </td>
                                <td>
                                    @if($doctor->medical_syndicate_number)
                                        <code>{{ $doctor->medical_syndicate_number }}</code>
                                    @else
                                        <span class="text-muted small">غير مسجل</span>
                                    @endif
                                </td>
                                <td>
                                    @if($doctor->medical_license_number)
                                        <code>{{ $doctor->medical_license_number }}</code>
                                    @else
                                        <span class="text-muted small">غير مسجل</span>
                                    @endif
                                </td>
                                <td>
                                    @if($doctor->kyc_status === 'approved')
                                        <span class="badge badge-success"><i class="fa fa-check-circle"></i> معتمد ومفعل</span>
                                    @elseif($doctor->kyc_status === 'rejected')
                                        <span class="badge badge-danger"><i class="fa fa-times-circle"></i> مرفوض</span>
                                    @else
                                        <span class="badge badge-warning text-dark"><i class="fa fa-hourglass-half"></i> بانتظار التدقيق</span>
                                    @endif
                                </td>
                                <td><small>{{ $doctor->created_at ? $doctor->created_at->format('Y-m-d') : '-' }}</small></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.doctor-kyc.show', $doctor->id) }}" class="btn btn-sm btn-info" title="فحص المستندات والتدقيق">
                                            <i class="fa fa-eye"></i> فحص
                                        </a>

                                        @if($doctor->kyc_status !== 'approved')
                                            <form method="POST" action="{{ route('admin.doctor-kyc.approve', $doctor->id) }}" class="d-inline" onsubmit="return confirm('هل أنت متأكد من اعتماد ترخيص هذا الطبيب؟');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success" title="اعتماد فوري">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">لا يوجد أطباء مطابقين لشروط البحث.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $doctors->links() }}
            </div>
        </div>
    </div>
@endsection
