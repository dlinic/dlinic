@extends('layouts.admin.app')

@section('title', 'إدارة الجلسات والأجهزة النشطة (Mobile Active Sessions Guard)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-shield"></i> إدارة الجلسات والأجهزة المصرح لها (Mobile Sessions Guard)</h1>
            <p>مراقبة الهواتف والأجهزة المتصلة بالموبايل وعمل إبطال إجباري عن بُعد للجلسات المشبوهة أو المفقودة</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">الجلسات والأجهزة المصرحة</li>
        </ul>
    </div>

    <!-- Metrics Row -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="widget-small primary coloured-icon">
                <i class="icon fa fa-tablet fa-3x"></i>
                <div class="info">
                    <h4>إجمالي الجلسات النشطة</h4>
                    <p><b>{{ number_format($totalTokens) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="widget-small info coloured-icon">
                <i class="icon fa fa-users fa-3x"></i>
                <div class="info">
                    <h4>جلسات هواتف المرضى</h4>
                    <p><b>{{ number_format($patientTokensCount) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-user-md fa-3x"></i>
                <div class="info">
                    <h4>جلسات الأطباء والطاقم</h4>
                    <p><b>{{ number_format($staffTokensCount) }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            <form method="GET" action="{{ route('admin.mobile-sessions.index') }}">
                <div class="row">
                    <div class="col-md-5 form-group mb-md-0">
                        <label>نوع التطبيق / اسم التوكن</label>
                        <select name="token_name" class="form-control form-control-sm">
                            <option value="">كافة التطبيقات</option>
                            <option value="patient-app" {{ request('token_name') === 'patient-app' ? 'selected' : '' }}>تطبيق المريض (patient-app)</option>
                            <option value="staff-app" {{ request('token_name') === 'staff-app' ? 'selected' : '' }}>تطبيق الطبيب والطاقم (staff-app)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group mb-md-0">
                        <label>فئة المستخدم</label>
                        <select name="tokenable_type" class="form-control form-control-sm">
                            <option value="">الجميع (مرضى وأطباء)</option>
                            <option value="patient" {{ request('tokenable_type') === 'patient' ? 'selected' : '' }}>المرضى فقط</option>
                            <option value="staff" {{ request('tokenable_type') === 'staff' ? 'selected' : '' }}>الأطباء والطاقم فقط</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-0 d-flex align-items-end" style="gap: 6px;">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> تصفية</button>
                        <a href="{{ route('admin.mobile-sessions.index') }}" class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> إعادة ضبط</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Sessions Table -->
    <div class="tile">
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th># ID</th>
                            <th>المستخدم المرتبط</th>
                            <th>الفئة</th>
                            <th>العيادة التابع لها</th>
                            <th>اسم الجلسة / التطبيق</th>
                            <th>الصلاحيات الممنوحة (Abilities)</th>
                            <th>آخر نشاط فعلي (Last Used)</th>
                            <th>تاريخ تسجيل الدخول</th>
                            <th>الإجراءات الأمنية</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tokens as $token)
                            <tr>
                                <td><code>#{{ $token->id }}</code></td>
                                <td>
                                    @if($token->user)
                                        <strong>{{ $token->user->name }}</strong>
                                        <div class="small text-muted" dir="ltr">{{ $token->user->phone }}</div>
                                    @else
                                        <span class="text-muted">مستخدم غير معروف (#{{ $token->tokenable_id }})</span>
                                    @endif
                                </td>
                                <td>
                                    @if(str_contains($token->tokenable_type, 'Patient'))
                                        <span class="badge badge-info"><i class="fa fa-user"></i> مريض</span>
                                    @else
                                        <span class="badge badge-warning text-dark"><i class="fa fa-user-md"></i> طبيب / طاقم</span>
                                    @endif
                                </td>
                                <td>
                                    @if($token->user && $token->user->clinic)
                                        <span class="badge badge-light border">{{ $token->user->clinic->name }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td><code>{{ $token->name }}</code></td>
                                <td>
                                    <small class="text-muted">
                                        {{ $token->abilities ?: '["*"]' }}
                                    </small>
                                </td>
                                <td>
                                    @if($token->last_used_at)
                                        <span class="badge badge-success">
                                            <i class="fa fa-clock-o"></i> {{ \Carbon\Carbon::parse($token->last_used_at)->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="text-muted small">لم يُسجل بعد</span>
                                    @endif
                                </td>
                                <td>
                                    <small>{{ \Carbon\Carbon::parse($token->created_at)->format('Y-m-d H:i') }}</small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <form method="POST" action="{{ route('admin.mobile-sessions.destroy', $token->id) }}" class="d-inline" onsubmit="return confirm('هل أنت متأكد من إبطال هذه الجلسة وتسجيل الخروج الفوري لهذا الهاتف؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="إبطال جلسة هذا الهاتف">
                                                <i class="fa fa-sign-out"></i> إبطال الجلسة
                                            </button>
                                        </form>

                                        @if($token->user)
                                            <form method="POST" action="{{ route('admin.mobile-sessions.revoke-all') }}" class="d-inline ml-1" onsubmit="return confirm('إبطال كافة جلسات هذا المستخدم على جميع الهواتف؟');">
                                                @csrf
                                                <input type="hidden" name="tokenable_type" value="{{ $token->tokenable_type }}">
                                                <input type="hidden" name="tokenable_id" value="{{ $token->tokenable_id }}">
                                                <button type="submit" class="btn btn-sm btn-danger" title="تسجيل خروج إجباري من كافة الأجهزة">
                                                    <i class="fa fa-lock"></i> خروج شامل
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">لا توجد جلسات أو توكنات نشطة حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $tokens->links() }}
            </div>
        </div>
    </div>
@endsection
