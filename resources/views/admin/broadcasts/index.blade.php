@extends('layouts.admin.app')

@section('title', 'البث اللحظي العام (Platform Push Broadcast)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-bullhorn"></i> البث اللحظي العام (Push FCM Broadcast)</h1>
            <p>إرسال إشعارات لحظية جماعية مباشرة لهواتف المرضى والأطباء عبر منصة Firebase</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">البث اللحظي</li>
        </ul>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="widget-small primary coloured-icon">
                <i class="icon fa fa-mobile fa-3x"></i>
                <div class="info">
                    <h4>إجمالي أجهزة المنصة</h4>
                    <p><b>{{ number_format($totalAllTokens) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small info coloured-icon">
                <i class="icon fa fa-user-plus fa-3x"></i>
                <div class="info">
                    <h4>أجهزة المرضى</h4>
                    <p><b>{{ number_format($totalPatientTokens) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-user-md fa-3x"></i>
                <div class="info">
                    <h4>أجهزة الأطباء والطاقم</h4>
                    <p><b>{{ number_format($totalStaffTokens) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small danger coloured-icon">
                <i class="icon fa fa-paper-plane fa-3x"></i>
                <div class="info">
                    <h4>حملات البث السابقة</h4>
                    <p><b>{{ number_format($totalBroadcasts) }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-3 d-flex justify-content-between align-items-center">
        <a class="btn btn-primary" href="{{ route('admin.platform-broadcasts.create') }}">
            <i class="fa fa-plus-circle"></i> إنشاء وإرسال بث لحظي جديد
        </a>
    </div>

    <!-- Broadcasts Table -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.platform-broadcasts.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <input type="text" name="search" class="form-control" placeholder="بحث بالعنوان أو نص الإشعار..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="target_audience" class="form-control">
                                    <option value="">كل الفئات المستهدفة</option>
                                    <option value="all" {{ request('target_audience') === 'all' ? 'selected' : '' }}>جميع مستخدمي المنصة</option>
                                    <option value="patients" {{ request('target_audience') === 'patients' ? 'selected' : '' }}>جميع المرضى</option>
                                    <option value="doctors" {{ request('target_audience') === 'doctors' ? 'selected' : '' }}>جميع الأطباء والطاقم</option>
                                    <option value="clinic" {{ request('target_audience') === 'clinic' ? 'selected' : '' }}>عيادة محددة</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="platform" class="form-control">
                                    <option value="">كل أنظمة التشغيل</option>
                                    <option value="all" {{ request('platform') === 'all' ? 'selected' : '' }}>الكل (Android & iOS)</option>
                                    <option value="android" {{ request('platform') === 'android' ? 'selected' : '' }}>Android فقط</option>
                                    <option value="ios" {{ request('platform') === 'ios' ? 'selected' : '' }}>iOS فقط</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> تصفية</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>عنوان الإشعار</th>
                                    <th>نص الإشعار</th>
                                    <th>الفئة المستهدفة</th>
                                    <th>النظام</th>
                                    <th>عدد الأجهزة</th>
                                    <th>المرسل</th>
                                    <th>تاريخ الإرسال</th>
                                    <th style="width: 100px;">التفاصيل</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($broadcasts as $broadcast)
                                    <tr>
                                        <td>{{ $loop->iteration + ($broadcasts->currentPage() - 1) * $broadcasts->perPage() }}</td>
                                        <td><strong>{{ $broadcast->title }}</strong></td>
                                        <td>{{ Str::limit($broadcast->message, 70) }}</td>
                                        <td>
                                            <span class="badge badge-info">{{ $broadcast->target_audience_label }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary">{{ strtoupper($broadcast->platform) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-success">{{ number_format($broadcast->tokens_count) }} جهاز</span>
                                        </td>
                                        <td>{{ $broadcast->admin?->name ?? 'مدير النظام' }}</td>
                                        <td dir="ltr" class="text-right">{{ $broadcast->created_at?->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <a class="btn btn-sm btn-info" href="{{ route('admin.platform-broadcasts.show', $broadcast) }}" title="عرض التفاصيل">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            <i class="fa fa-inbox fa-3x mb-2 d-block"></i>
                                            لا توجد أي حملات بث لحظي سابقة مسجلة.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $broadcasts->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
