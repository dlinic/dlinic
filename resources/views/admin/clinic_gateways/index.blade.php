@extends('layouts.admin.app')

@section('title', 'بوابات دفع العيادات (Paymob Sub-Accounts)')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-credit-card"></i> بوابات دفع العيادات (Paymob & Moyasar Sub-Accounts)</h1>
            <p>إدارة مركزية لحسابات الربط البنكي للعيادات والتحقق الحي من جاهزية استقبال مدفوعات الحجز عبر الموبايل</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> <a href="{{ route('admin.dashboard') }}">الرئيسية</a></li>
            <li class="breadcrumb-item active">بوابات دفع العيادات</li>
        </ul>
    </div>

    <!-- Statistics Row -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="widget-small primary coloured-icon">
                <i class="icon fa fa-hospital-o fa-3x"></i>
                <div class="info">
                    <h4>إجمالي العيادات</h4>
                    <p><b>{{ number_format($totalClinics) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small success coloured-icon">
                <i class="icon fa fa-check-circle fa-3x"></i>
                <div class="info">
                    <h4>البوابات المفعلة</h4>
                    <p><b>{{ number_format($activeGateways) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small info coloured-icon">
                <i class="icon fa fa-credit-card-alt fa-3x"></i>
                <div class="info">
                    <h4>حسابات Paymob نشطة</h4>
                    <p><b>{{ number_format($paymobSubAccounts) }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small warning coloured-icon">
                <i class="icon fa fa-exclamation-triangle fa-3x"></i>
                <div class="info">
                    <h4>عيادات دون ربط</h4>
                    <p><b>{{ number_format($unconfiguredCount) }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Table Container -->
    <div class="tile">
        <form method="GET" action="{{ route('admin.clinic-payment-gateways.index') }}" class="row mb-4">
            <div class="col-md-4 mb-2">
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="بحث باسم العيادة، اسم الطبيب، أو رقم الهاتف...">
            </div>
            <div class="col-md-3 mb-2">
                <select name="gateway" class="form-control">
                    <option value="">جميع مزودي بوابات الدفع</option>
                    <option value="paymob" @selected($gatewayFilter === 'paymob')>Paymob (مصر)</option>
                    <option value="moyasar" @selected($gatewayFilter === 'moyasar')>Moyasar (السعودية)</option>
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <select name="status" class="form-control">
                    <option value="">جميع الحالات</option>
                    <option value="active" @selected($statusFilter === 'active')>مفعلة وتعمل</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>معطلة</option>
                    <option value="not_configured" @selected($statusFilter === 'not_configured')>غير مربوطة بعد</option>
                </select>
            </div>
            <div class="col-md-2 mb-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fa fa-filter"></i> تصفية</button>
                @if($search || $gatewayFilter || $statusFilter)
                    <a href="{{ route('admin.clinic-payment-gateways.index') }}" class="btn btn-secondary"><i class="fa fa-times"></i></a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>العيادة والطبيب</th>
                        <th>ميزة الدفع بالباقة</th>
                        <th>بوابة الدفع</th>
                        <th>حالة الربط والبيانات</th>
                        <th>العملة</th>
                        <th>فحص الاتصال الحي</th>
                        <th style="width: 130px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clinics as $clinic)
                        @php
                            $gateway = $clinic->paymentGateway;
                            $hasFeature = $clinic->hasFeature('online-payments');
                            $isConfigured = $gateway && $gateway->isConfigured();
                            $isActive = $gateway && $gateway->is_active;
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration + ($clinics->currentPage() - 1) * $clinics->perPage() }}</td>
                            <td>
                                <b>{{ $clinic->name }}</b>
                                <div class="text-muted small">
                                    <i class="fa fa-user-md"></i> {{ $clinic->doctor_name }} ({{ $clinic->doctor_phone }})
                                </div>
                            </td>
                            <td>
                                @if($hasFeature)
                                    <span class="badge badge-success"><i class="fa fa-check"></i> مفعلة بالباقة</span>
                                @else
                                    <span class="badge badge-secondary"><i class="fa fa-ban"></i> غير مفعلة</span>
                                @endif
                            </td>
                            <td>
                                @if($gateway)
                                    @if($gateway->gateway_name === 'moyasar')
                                        <span class="badge badge-info"><i class="fa fa-globe"></i> Moyasar (ميسر)</span>
                                    @else
                                        <span class="badge badge-primary"><i class="fa fa-credit-card"></i> Paymob</span>
                                    @endif
                                @else
                                    <span class="text-muted small">لم يتم الربط</span>
                                @endif
                            </td>
                            <td>
                                @if($isConfigured && $isActive)
                                    <span class="badge badge-success"><i class="fa fa-check-circle"></i> جاهز ونشط</span>
                                @elseif($isConfigured && !$isActive)
                                    <span class="badge badge-warning"><i class="fa fa-pause-circle"></i> مكتمل ولكن معطل</span>
                                @elseif($gateway && !$isConfigured)
                                    <span class="badge badge-danger"><i class="fa fa-exclamation-circle"></i> بيانات الربط ناقصة</span>
                                @else
                                    <span class="badge badge-light border">غير مدخل</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-light border font-weight-bold">
                                    {{ $gateway?->currency ?: 'EGP' }}
                                </span>
                            </td>
                            <td>
                                @if($gateway && $gateway->isConfigured())
                                    <button type="button"
                                            class="btn btn-sm btn-outline-info test-gateway-btn"
                                            data-url="{{ route('admin.clinics.payment-gateway.test', $clinic) }}"
                                            data-gateway="{{ $gateway->gateway_name }}">
                                        <i class="fa fa-bolt"></i> فحص الاتصال
                                    </button>
                                @else
                                    <span class="text-muted small">غير متاح للفحص</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.clinics.show', $clinic) }}#payment-gateway"
                                   class="btn btn-sm btn-primary"
                                   title="تعديل مفاتيح الربط لبوابة الدفع">
                                    <i class="fa fa-cog"></i> إعداد البوابة
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="fa fa-info-circle fa-2x mb-2 d-block"></i>
                                لا توجد عيادات مطابقة لشروط البحث والتصفية.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $clinics->links() }}
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.test-gateway-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                var testUrl = this.getAttribute('data-url');
                var gateway = this.getAttribute('data-gateway') || 'paymob';
                var originalHtml = this.innerHTML;

                this.disabled = true;
                this.innerHTML = '<i class="fa fa-spinner fa-spin"></i> جاري الفحص...';

                var self = this;
                fetch(testUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ gateway_name: gateway })
                })
                .then(function (response) { return response.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        toastr.success(res.message || 'الاتصال ببوابة الدفع ناجح 100%!');
                    } else {
                        toastr.error(res.message || 'فشل الاتصال ببوابة الدفع.');
                    }
                })
                .catch(function (err) {
                    toastr.error('تعذر الاتصال بالخادم لفحص بوابة الدفع.');
                })
                .finally(function () {
                    self.disabled = false;
                    self.innerHTML = originalHtml;
                });
            });
        });
    });
</script>
@endpush
