@extends('layouts.admin.app')

@section('title')
سجلات الأعطال والقياس عن بُعد (Crash Telemetry)
@endsection

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-heartbeat text-danger"></i> سجلات الأعطال والقياس عن بُعد (Crash Telemetry)</h1>
        <p class="text-muted mb-0">متابعة نسخ التطبيقات المُبلغ عنها من الأجهزة الحقيقية وسجلات الأخطاء والانهيارات</p>
    </div>
    <div class="d-flex align-items-center" style="gap: 10px;">
        <form method="POST" action="{{ route('admin.clinic-apps.telemetry.purge') }}" onsubmit="return confirm('هل أنت متأكد من مسح وتصفير كافة سجلات الانهيارات؟ لا يمكن التراجع عن هذا الإجراء.');">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm shadow-sm">
                <i class="fa fa-trash"></i> مسح وتصفير السجلات
            </button>
        </form>
        <ul class="app-breadcrumb breadcrumb side mb-0">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.clinic-apps.index') }}">{{ __('apps.white_label_factory') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">Crash Telemetry</a></li>
        </ul>
    </div>
</div>

@if(($crashRate ?? 0) > 2.0)
<div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
    <i class="fa fa-exclamation-triangle fa-2x mr-3 text-danger"></i>
    <div>
        <h5 class="alert-heading font-weight-bold mb-1">⚠️ تنبيه حرج: تجاوز نسبة الانهيار المسموح بها (Crash Rate: {{ $crashRate }}%)</h5>
        <p class="mb-0">نسبة الانهيارات في التطبيقات تجاوزت الحد الآمن (2.0%). يُرجى مراجعة الأخطاء المفتوحة أدناه والتواصل مع الفريق التقني لمعالجة الاستثناءات فوراً.</p>
    </div>
</div>
@endif

<!-- Summary Metrics Cards -->
<div class="row">
    <div class="col-md-3">
        <div class="widget-small primary coloured-icon">
            <i class="icon fa fa-mobile fa-3x"></i>
            <div class="info">
                <h4>التطبيقات المتصلة</h4>
                <p><b>{{ $appsWithTelemetry->count() }}</b></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="widget-small danger coloured-icon">
            <i class="icon fa fa-bug fa-3x"></i>
            <div class="info">
                <h4>إجمالي الأعطال</h4>
                <p><b>{{ $crashes->total() }}</b></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="widget-small warning coloured-icon">
            <i class="icon fa fa-exclamation-triangle fa-3x"></i>
            <div class="info">
                <h4>أعطال بانتظار الفحص</h4>
                <p><b>{{ $crashes->where('status', 'open')->count() }}</b></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="widget-small {{ ($crashRate ?? 0) > 2.0 ? 'danger' : 'info' }} coloured-icon">
            <i class="icon fa fa-tachometer fa-3x"></i>
            <div class="info">
                <h4>معدل الانهيار (Crash Rate)</h4>
                <p><b>{{ number_format($crashRate ?? 0, 1) }}%</b></p>
            </div>
        </div>
    </div>
</div>

<!-- Active Apps Live Status Table -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="tile">
            <h4 class="tile-title text-primary"><i class="fa fa-signal"></i> حالة إصدارات التطبيقات النشطة على الأجهزة</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>العيادة</th>
                            <th>اسم التطبيق</th>
                            <th>إصدار السيرفر</th>
                            <th>النسخة المُبلّغة</th>
                            <th>Build ID المُبلّغ</th>
                            <th>آخر اتصال (Ping)</th>
                            <th>الأعطال</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($appsWithTelemetry as $app)
                            <tr>
                                <td><strong>{{ $app->clinic?->name ?: '-' }}</strong></td>
                                <td>{{ $app->app_name }}</td>
                                <td><span class="badge badge-secondary">v{{ $app->version }}</span></td>
                                <td>
                                    @if($app->last_reported_version)
                                        <span class="badge {{ $app->last_reported_version === $app->version ? 'badge-success' : 'badge-warning' }}">
                                            v{{ $app->last_reported_version }}
                                        </span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($app->last_reported_build_id)
                                        <span class="badge badge-info">#{{ $app->last_reported_build_id }}</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="small">
                                    {{ $app->last_telemetry_ping_at ? $app->last_telemetry_ping_at->diffForHumans() : 'لم يتصل بعد' }}
                                </td>
                                <td>
                                    <span class="badge {{ ($app->crash_reports_count ?? 0) > 0 ? 'badge-danger' : 'badge-success' }}">
                                        {{ $app->crash_reports_count ?? 0 }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.clinic-apps.show', $app) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa fa-eye"></i> التفاصيل
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">
                                    لا توجد بيانات تيليمتري مسجلة حتى الآن من التطبيقات.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Recent Crash Logs Stream -->
<div class="row">
    <div class="col-md-12">
        <div class="tile">
            <h4 class="tile-title text-danger"><i class="fa fa-bug"></i> أحدث سجلات الانهيارات والأخطاء البرمجية (Live Crashes)</h4>
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th style="width: 14%;">التوقيت</th>
                            <th style="width: 15%;">العيادة والتطبيق</th>
                            <th style="width: 11%;">النسخة والبناء</th>
                            <th style="width: 10%;">المنصة والمُبلِّغ</th>
                            <th>رسالة الخطأ</th>
                            <th style="width: 10%;">الحالة</th>
                            <th style="width: 12%;">تفاصيل الخطأ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($crashes as $crash)
                            @php
                                $reporter = $crash->device_info['reporter'] ?? null;
                            @endphp
                            <tr>
                                <td class="small">{{ $crash->created_at->format('Y-m-d H:i:s') }}</td>
                                <td>
                                    <strong>{{ $crash->clinic?->name ?: ($crash->clinicApp?->app_name ?: '-') }}</strong>
                                </td>
                                <td>
                                    <span class="badge badge-info">v{{ $crash->app_version ?: '-' }}</span>
                                    <span class="badge badge-secondary">#{{ $crash->build_id ?: '-' }}</span>
                                </td>
                                <td>
                                    <div><span class="badge badge-dark">{{ strtoupper($crash->platform) }}</span></div>
                                    @if($reporter)
                                        <div class="mt-1">
                                            @if(($reporter['type'] ?? '') === 'doctor')
                                                <span class="badge badge-primary" style="font-size: 10px;"><i class="fa fa-user-md"></i> طبيب</span>
                                            @elseif(($reporter['type'] ?? '') === 'patient')
                                                <span class="badge badge-success" style="font-size: 10px;"><i class="fa fa-user"></i> مريض</span>
                                            @else
                                                <span class="badge badge-secondary" style="font-size: 10px;">{{ $reporter['type'] ?? 'زائر' }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-danger font-weight-bold small">
                                    {{ $crash->error_message }}
                                </td>
                                <td>
                                    @if($crash->status === 'resolved')
                                        <span class="badge badge-success"><i class="fa fa-check"></i> تم الحل</span>
                                    @elseif($crash->status === 'investigating')
                                        <span class="badge badge-warning text-dark"><i class="fa fa-clock-o"></i> قيد الفحص</span>
                                    @else
                                        <span class="badge badge-danger"><i class="fa fa-exclamation-circle"></i> مفتوح</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="btn btn-xs btn-outline-danger" data-toggle="collapse" data-target="#crashDetail{{ $crash->id }}">
                                        عرض التفاصيل <i class="fa fa-chevron-down"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr class="collapse bg-light" id="crashDetail{{ $crash->id }}">
                                <td colspan="7" class="p-3">
                                    <div class="card border mb-2">
                                        <div class="card-body p-3">
                                            <div class="row mb-2">
                                                <div class="col-md-6">
                                                    <strong class="text-primary"><i class="fa fa-user"></i> هوية صاحب التقرير:</strong>
                                                    @if($reporter)
                                                        <span class="ml-1">
                                                            <strong>{{ $reporter['name'] ?? 'بدون اسم' }}</strong>
                                                            @if(!empty($reporter['phone']))
                                                                <span class="text-muted" dir="ltr">({{ $reporter['phone'] }})</span>
                                                            @endif
                                                            <span class="badge badge-light border">نوع الحساب: {{ $reporter['type'] ?? 'غير محدد' }}</span>
                                                        </span>
                                                    @else
                                                        <span class="text-muted small ml-1">غير مسجل (Guest / Unauthenticated)</span>
                                                    @endif
                                                </div>
                                                <div class="col-md-6 d-flex justify-content-end align-items-center" style="gap: 6px;">
                                                    <span class="small font-weight-bold ml-2">تحديث الحالة:</span>
                                                    <form method="POST" action="{{ route('admin.clinic-apps.telemetry.status', $crash->id) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="status" value="open">
                                                        <button type="submit" class="btn btn-xs {{ $crash->status === 'open' ? 'btn-danger' : 'btn-outline-secondary' }}" {{ $crash->status === 'open' ? 'disabled' : '' }}>مفتوح</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.clinic-apps.telemetry.status', $crash->id) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="status" value="investigating">
                                                        <button type="submit" class="btn btn-xs {{ $crash->status === 'investigating' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}" {{ $crash->status === 'investigating' ? 'disabled' : '' }}>قيد الفحص</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.clinic-apps.telemetry.status', $crash->id) }}" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="status" value="resolved">
                                                        <button type="submit" class="btn btn-xs {{ $crash->status === 'resolved' ? 'btn-success' : 'btn-outline-success' }}" {{ $crash->status === 'resolved' ? 'disabled' : '' }}>تم الحل</button>
                                                    </form>
                                                </div>
                                            </div>

                                            @if(!empty($crash->device_info))
                                                <div class="small text-muted mb-2 border-top pt-2">
                                                    <i class="fa fa-tablet"></i> <strong>معلومات الجهاز والشاشة:</strong>
                                                    @if(!empty($crash->device_info['userAgent']))
                                                        <span class="ml-2 font-monospace">{{ Str::limit($crash->device_info['userAgent'], 100) }}</span>
                                                    @endif
                                                    @if(!empty($crash->device_info['screenWidth']) && !empty($crash->device_info['screenHeight']))
                                                        <span class="badge badge-light border ml-1">{{ $crash->device_info['screenWidth'] }}x{{ $crash->device_info['screenHeight'] }}</span>
                                                    @endif
                                                    @if(!empty($crash->device_info['url']))
                                                        <div class="mt-1 font-monospace text-primary">المسار: {{ $crash->device_info['url'] }}</div>
                                                    @endif
                                                </div>
                                            @endif

                                            @if($crash->stack_trace)
                                                <div class="border-top pt-2">
                                                    <strong class="text-danger small mb-1 d-block"><i class="fa fa-code"></i> Stack Trace:</strong>
                                                    <pre class="bg-dark text-danger p-2 rounded small mb-0 font-monospace" style="max-height: 220px; overflow-y: auto; white-space: pre-wrap;">{{ $crash->stack_trace }}</pre>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-success py-4">
                                    <i class="fa fa-check-circle fa-2x mb-2 d-block"></i>
                                    لا توجد أي بلاغات انهيارات مسجلة، جميع التطبيقات تعمل بكفاءة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $crashes->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
