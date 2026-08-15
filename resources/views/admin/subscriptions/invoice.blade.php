@extends('layouts.admin.app')

@section('title')
فاتورة رقم #INV-{{ str_pad($subscription->id, 5, '0', STR_PAD_LEFT) }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-file-text-o"></i> فاتورة اشتراك منصة ماي كلينيك</h1>
            <p class="text-muted mb-0">عرض وتصدير الفاتورة الرسمية</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">فاتورة #INV-{{ str_pad($subscription->id, 5, '0', STR_PAD_LEFT) }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <section class="invoice">
                    <div class="row mb-4">
                        <div class="col-6">
                            <h2 class="page-header"><i class="fa fa-hospital-o text-primary"></i> منصة MyClinic</h2>
                        </div>
                        <div class="col-6 text-left">
                            <h5 class="text-muted">تاريخ الفاتورة: {{ $subscription->created_at ? $subscription->created_at->format('Y-m-d') : date('Y-m-d') }}</h5>
                        </div>
                    </div>
                    <div class="row invoice-info mb-4">
                        <div class="col-4"><strong>المنصة الموردة:</strong>
                            <address>
                                <strong>MyClinic SaaS Platform</strong><br>
                                القاهرة، جمهورية مصر العربية<br>
                                الدعم الفني: support@myclinic.com<br>
                                الهاتف: 01000000000
                            </address>
                        </div>
                        <div class="col-4"><strong>إلى العيادة العميل:</strong>
                            <address>
                                <strong>{{ $subscription->clinic ? $subscription->clinic->name : '-' }}</strong><br>
                                الطبيب المالك: {{ $subscription->clinic ? $subscription->clinic->doctor_name : '-' }}<br>
                                الهاتف: {{ $subscription->clinic ? $subscription->clinic->doctor_phone : '-' }}<br>
                                التخصص: {{ $subscription->clinic && $subscription->clinic->specialty ? $subscription->clinic->specialty->name : '-' }}
                            </address>
                        </div>
                        <div class="col-4">
                            <b>رقم الفاتورة: #INV-{{ str_pad($subscription->id, 5, '0', STR_PAD_LEFT) }}</b><br>
                            <b>الباقة التجارية:</b> {{ $subscription->package ? $subscription->package->name : '-' }}<br>
                            <b>فترة الفاتورة:</b> {{ $subscription->starts_at ? $subscription->starts_at->format('Y-m-d') : '-' }} إلى {{ $subscription->ends_at ? $subscription->ends_at->format('Y-m-d') : '-' }}<br>
                            <b>حالة الفاتورة:</b> 
                            <span class="badge {{ $subscription->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">
                                {{ $subscription->payment_status === 'paid' ? 'مدفوعة (Paid)' : 'معلقة (Pending)' }}
                            </span>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>البيان / الخدمة</th>
                                        <th>الدورية</th>
                                        <th>عدد الشهور</th>
                                        <th>السعر الشهري</th>
                                        <th>المبلغ الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <strong>اشتراك باقة '{{ $subscription->package ? $subscription->package->name : '-' }}'</strong>
                                            <p class="text-muted small mb-0">تشمل استخدام المنصة، تطبيق العيادة، والميزات المفعّلة للعيادة.</p>
                                        </td>
                                        <td>{{ $subscription->billing_cycle === 'yearly' ? 'سنوي' : 'شهري' }}</td>
                                        <td>{{ $subscription->months_count }} شهر</td>
                                        <td>{{ number_format($subscription->amount, 2) }} ج.م</td>
                                        <td><strong>{{ number_format($subscription->gross_amount > 0 ? $subscription->gross_amount : $subscription->amount * $subscription->months_count, 2) }} ج.م</strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <p class="lead">شروط الفاتورة وملاحظات السداد:</p>
                            <p class="text-muted well well-sm shadow-none font-size-12" style="margin-top: 10px;">
                                هذه الفاتورة صادرة إلكترونياً وتعتبر إشعاراً رسمياً بالاشتراك. جميع المبالغ المستحقة غير قابلة للاسترداد بعد تفعيل الخدمات.
                            </p>
                        </div>
                        <div class="col-6">
                            <p class="lead">الملخص المالي</p>
                            <div class="table-responsive">
                                <table class="table">
                                    <tbody>
                                        <tr>
                                            <th style="width:50%">المبلغ الإجمالي:</th>
                                            <td>{{ number_format($subscription->gross_amount > 0 ? $subscription->gross_amount : $subscription->amount * $subscription->months_count, 2) }} ج.م</td>
                                        </tr>
                                        <tr>
                                            <th>الخصم المطبق:</th>
                                            <td class="text-danger">- {{ number_format($subscription->discount_amount, 2) }} ج.م {{ $subscription->discount_percent > 0 ? '('.$subscription->discount_percent.'%)' : '' }}</td>
                                        </tr>
                                        <tr>
                                            <th>الصافي المستحق:</th>
                                            <td class="font-weight-bold text-success" style="font-size: 18px;">{{ number_format($subscription->net_amount > 0 ? $subscription->net_amount : $subscription->amount, 2) }} ج.م</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="row d-print-none mt-4">
                        <div class="col-12 text-left">
                            <a class="btn btn-primary font-weight-bold" href="javascript:window.print();"><i class="fa fa-print"></i> طباعة الفاتورة</a>
                            <a class="btn btn-secondary" href="{{ route('admin.subscriptions.index') }}"><i class="fa fa-arrow-right"></i> العودة لقائمة الفواتير</a>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>
@endsection
