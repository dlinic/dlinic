@extends('layouts.admin.app')

@section('title', 'تفاصيل البث اللحظي')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-info-circle"></i> تفاصيل حملة البث اللحظي</h1>
            <p>تقرير الإرسال والأجهزة المستهدفة</p>
        </div>
        <ul class="app-breadcrumb breadcrumb">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.platform-broadcasts.index') }}">البث اللحظي</a></li>
            <li class="breadcrumb-item active">تفاصيل الحملة #{{ $platformBroadcast->id }}</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2">{{ $platformBroadcast->title }}</h3>
                <div class="tile-body">
                    <div class="form-group">
                        <label class="font-weight-bold">نص الإشعار المرسل:</label>
                        <div class="p-3 bg-light rounded border">
                            {{ $platformBroadcast->message }}
                        </div>
                    </div>

                    <table class="table table-bordered">
                        <tr>
                            <th style="width: 30%;">الفئة المستهدفة</th>
                            <td><span class="badge badge-info">{{ $platformBroadcast->target_audience_label }}</span></td>
                        </tr>
                        @if($platformBroadcast->clinic)
                        <tr>
                            <th>العيادة المستهدفة</th>
                            <td>{{ $platformBroadcast->clinic->name }}</td>
                        </tr>
                        @endif
                        <tr>
                            <th>نظام التشغيل</th>
                            <td><span class="badge badge-secondary">{{ strtoupper($platformBroadcast->platform) }}</span></td>
                        </tr>
                        <tr>
                            <th>عدد الأجهزة التي وصلها الإشعار</th>
                            <td><span class="badge badge-success">{{ number_format($platformBroadcast->tokens_count) }} جهاز</span></td>
                        </tr>
                        <tr>
                            <th>حالة الإرسال</th>
                            <td><span class="badge badge-success">{{ $platformBroadcast->status === 'completed' ? 'تم الإرسال بنجاح' : $platformBroadcast->status }}</span></td>
                        </tr>
                        <tr>
                            <th>مرسل الإشعار</th>
                            <td>{{ $platformBroadcast->admin?->name ?? 'مدير النظام' }} ({{ $platformBroadcast->admin?->email ?? '-' }})</td>
                        </tr>
                        <tr>
                            <th>تاريخ ووقت الإرسال</th>
                            <td dir="ltr" class="text-right">{{ $platformBroadcast->created_at?->format('Y-m-d H:i:s') }} ({{ $platformBroadcast->created_at?->diffForHumans() }})</td>
                        </tr>
                    </table>
                </div>
                <div class="tile-footer">
                    <a href="{{ route('admin.platform-broadcasts.index') }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-right"></i> رجوع لقائمة البث اللحظي
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
