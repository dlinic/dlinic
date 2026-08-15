@extends('layouts.admin.app')

@section('title')
{{ __('subscriptions.create_new') }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-credit-card"></i> {{ __('subscriptions.subscriptions') }}</h1>
            <p class="text-muted mb-0">تسجيل فاتورة اشتراك جديدة للعيادة وتحديد مدة الاشتراك والخصومات</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">{{ __('subscriptions.create_new') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-file-text-o"></i> إضافة فاتورة اشتراك عيادة جديدة</h3>
                <div class="tile-body">
                    <form action="{{ route('admin.subscriptions.store') }}" method="POST" id="subscriptionForm">
                        @csrf

                        <!-- Section 1: Clinic Selection & Package Auto-Fetch -->
                        <h4 class="text-primary mb-3"><i class="fa fa-hospital-o"></i> 1. اختيار العيادة وجلب بيانات الباقة</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="clinic_id" class="control-label"><strong>{{ __('subscriptions.clinic') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('clinic_id') is-invalid @enderror" id="clinic_id" name="clinic_id" required>
                                    <option value="">-- اختر العيادة --</option>
                                    @foreach($clinics as $clinic)
                                        <option value="{{ $clinic->id }}" {{ (old('clinic_id', $selectedClinicId) == $clinic->id) ? 'selected' : '' }}>
                                            {{ $clinic->name }} ({{ $clinic->doctor_name }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('clinic_id')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="control-label"><strong>الباقة الحالية (Read-only)</strong></label>
                                <input type="text" id="packageNameInput" class="form-control bg-light font-weight-bold" value="اختر عيادة أولاً لجلب الباقة تلقائياً..." readonly>
                                <input type="hidden" id="package_id" name="package_id" value="">
                            </div>
                        </div>

                        <!-- Price Breakdown Card -->
                        <div id="priceBreakdownCard" class="card mb-4 border-info d-none">
                            <div class="card-header bg-info text-white font-weight-bold py-2">
                                <i class="fa fa-calculator"></i> تفاصيل احتساب السعر الشهري للعيادة
                            </div>
                            <div class="card-body py-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <p class="mb-1 text-muted">السعر الأساسي للباقة:</p>
                                        <h5 class="text-dark font-weight-bold"><span id="packageBasePriceSpan">0.00</span> ج.م / شهرياً</h5>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1 text-muted">مجموع أسعار الميزات الإضافية (Add-ons):</p>
                                        <h5 class="text-info font-weight-bold">+ <span id="activeFeaturesSumSpan">0.00</span> ج.م</h5>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1 text-muted font-weight-bold">السعر الشهري الإجمالي (المحسوب):</p>
                                        <h4 class="text-success font-weight-bold"><span id="monthlyPriceSpan">0.00</span> ج.م / شهر</h4>
                                    </div>
                                </div>

                                <div class="mt-2 pt-2 border-top">
                                    <p class="small text-muted mb-1 font-weight-bold">الميزات المفعّلة حالياً بالعيادة:</p>
                                    <div id="activeFeaturesBadgesContainer">
                                        <span class="text-muted small">لا توجد ميزات إضافية.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Section 2: Duration & Dates -->
                        <h4 class="text-primary mb-3"><i class="fa fa-calendar"></i> 2. مدة الفاتورة والتواريخ</h4>
                        <div id="clinicDateRangeAlert" class="alert alert-info py-2 small d-none">
                            <i class="fa fa-info-circle"></i> نطاق اشتراك العيادة بالمنصة: <strong>من <span id="clinicStartsSpan">--</span> حتى <span id="clinicEndsSpan">--</span></strong> (تاريخ الفاتورة يجب أن يقع ضمن هذا النطاق).
                        </div>
                        <div id="clinicDateRangeWarning" class="alert alert-danger py-2 small d-none"></div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="starts_at" class="control-label"><strong>تاريخ بداية الفاتورة <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', date('Y-m-d')) }}" required>
                                <small id="lastBillingWarning" class="text-warning d-none"><i class="fa fa-exclamation-triangle"></i> ينتهي الفاتورة السابقة بتاريخ: <span id="lastBillingEndsSpan"></span></small>
                                @error('starts_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="months_count" class="control-label"><strong>عدد الشهور <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('months_count') is-invalid @enderror" id="months_count" name="months_count" type="number" min="1" max="120" value="{{ old('months_count', 1) }}" required>
                                <small class="text-muted">مثال: 1 لـ شهر، 6 لـ 6 شهور، 12 لـ سنة كاملة.</small>
                                @error('months_count')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="ends_at_calc" class="control-label"><strong>تاريخ نهاية الفاتورة المحسوب تلقائياً</strong></label>
                                <input class="form-control bg-light font-weight-bold" id="ends_at_calc" type="text" value="--" readonly>
                            </div>
                        </div>

                        <hr>

                        <!-- Section 3: Discounts & Final Calculation -->
                        <h4 class="text-primary mb-3"><i class="fa fa-percent"></i> 3. الخصم والإجمالي الصافي</h4>
                        <div class="alert alert-warning py-2 small">
                            <i class="fa fa-info-circle"></i> تنبيه: يمكنك إدخال نسبة خصم مئوية (%) <strong>أو</strong> قيمة خصم ثابتة بالجنيه — أحدهما فقط.
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="discount_percent" class="control-label"><strong>نسبة الخصم (%)</strong></label>
                                <input class="form-control @error('discount_percent') is-invalid @enderror" id="discount_percent" name="discount_percent" type="number" step="0.01" min="0" max="100" placeholder="0%" value="{{ old('discount_percent') }}">
                                @error('discount_percent')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="discount_amount" class="control-label"><strong>قيمة الخصم الثابتة (ج.م)</strong></label>
                                <input class="form-control @error('discount_amount') is-invalid @enderror" id="discount_amount" name="discount_amount" type="number" step="0.01" min="0" placeholder="0.00 ج.م" value="{{ old('discount_amount') }}">
                                @error('discount_amount')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="payment_status" class="control-label"><strong>حالة دفع الفاتورة <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('payment_status') is-invalid @enderror" id="payment_status" name="payment_status" required>
                                    <option value="paid" {{ old('payment_status', 'paid') === 'paid' ? 'selected' : '' }}>مدفوعة (Paid)</option>
                                    <option value="pending" {{ old('payment_status') === 'pending' ? 'selected' : '' }}>معلقة (Pending)</option>
                                    <option value="failed" {{ old('payment_status') === 'failed' ? 'selected' : '' }}>فشلت (Failed)</option>
                                    <option value="refunded" {{ old('payment_status') === 'refunded' ? 'selected' : '' }}>مسترجعة (Refunded)</option>
                                </select>
                                @error('payment_status')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <!-- Final Summary Box -->
                        <div class="tile bg-light p-3 my-3 border rounded">
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <p class="text-muted mb-1">المبلغ الإجمالي (قبل الخصم):</p>
                                    <h4 class="font-weight-bold text-dark"><span id="grossAmountSummary">0.00</span> ج.م</h4>
                                </div>
                                <div class="col-md-4">
                                    <p class="text-muted mb-1">قيمة الخصم المطبقة:</p>
                                    <h4 class="font-weight-bold text-danger">- <span id="discountSummary">0.00</span> ج.م</h4>
                                </div>
                                <div class="col-md-4">
                                    <p class="text-muted mb-1 font-weight-bold">المبلغ الصافي النهائي المطلوب:</p>
                                    <h3 class="font-weight-bold text-success"><span id="netAmountSummary">0.00</span> ج.م</h3>
                                </div>
                            </div>
                        </div>

                        <div class="tile-footer mt-4">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> حفظ وتصدير الفاتورة</button>
                            <a class="btn btn-secondary" href="{{ route('admin.subscriptions.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> إلغاء</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        var currentMonthlyPrice = 0;
        var clinicStartsAtStr = null;
        var clinicEndsAtStr = null;

        function recalculate() {
            var startsAtStr = $('#starts_at').val();
            var monthsCount = parseInt($('#months_count').val()) || 1;

            var calcEndStr = '';
            // 1. Compute End Date
            if (startsAtStr) {
                var d = new Date(startsAtStr);
                d.setMonth(d.getMonth() + monthsCount);
                var year = d.getFullYear();
                var month = String(d.getMonth() + 1).padStart(2, '0');
                var day = String(d.getDate()).padStart(2, '0');
                calcEndStr = year + '-' + month + '-' + day;
                $('#ends_at_calc').val(calcEndStr);
            }

            // Check if computed dates fall within clinic overall subscription range
            if (clinicEndsAtStr && calcEndStr && calcEndStr > clinicEndsAtStr) {
                $('#clinicDateRangeWarning').removeClass('d-none').html('<i class="fa fa-exclamation-triangle"></i> تنبيه: تاريخ نهاية الفاتورة المحسوب (' + calcEndStr + ') يتجاوز تاريخ نهاية اشتراك العيادة بالمنصة (' + clinicEndsAtStr + ').');
            } else if (clinicStartsAtStr && startsAtStr && startsAtStr < clinicStartsAtStr) {
                $('#clinicDateRangeWarning').removeClass('d-none').html('<i class="fa fa-exclamation-triangle"></i> تنبيه: تاريخ بداية الفاتورة (' + startsAtStr + ') يسبق تاريخ بداية اشتراك العيادة بالمنصة (' + clinicStartsAtStr + ').');
            } else {
                $('#clinicDateRangeWarning').addClass('d-none');
            }

            // 2. Gross Amount
            var grossAmount = currentMonthlyPrice * monthsCount;
            $('#grossAmountSummary').text(grossAmount.toFixed(2));

            // 3. Discount & Net Amount
            var discPercent = parseFloat($('#discount_percent').val()) || 0;
            var discAmountInput = parseFloat($('#discount_amount').val()) || 0;

            var finalDiscount = 0;
            if (discPercent > 0) {
                finalDiscount = (grossAmount * discPercent) / 100;
            } else if (discAmountInput > 0) {
                finalDiscount = discAmountInput;
            }

            $('#discountSummary').text(finalDiscount.toFixed(2));

            var netAmount = Math.max(0, grossAmount - finalDiscount);
            $('#netAmountSummary').text(netAmount.toFixed(2));
        }

        // Fetch Clinic Details & Package info via AJAX
        $('#clinic_id').on('change', function() {
            var clinicId = $(this).val();
            if (!clinicId) {
                $('#packageNameInput').val('اختر عيادة أولاً لجلب الباقة تلقائياً...');
                $('#package_id').val('');
                $('#priceBreakdownCard').addClass('d-none');
                $('#clinicDateRangeAlert').addClass('d-none');
                $('#clinicDateRangeWarning').addClass('d-none');
                currentMonthlyPrice = 0;
                clinicStartsAtStr = null;
                clinicEndsAtStr = null;
                recalculate();
                return;
            }

            var url = "{{ route('admin.subscriptions.clinic-package-details', ':id') }}".replace(':id', clinicId);

            $.ajax({
                type: "GET",
                url: url,
                success: function(res) {
                    if (res.success) {
                        var d = res.details;
                        $('#packageNameInput').val(d.package_name + ' (' + d.package_base_price.toFixed(2) + ' ج.م/شهر)');
                        $('#package_id').val(d.package_id);
                        $('#packageBasePriceSpan').text(d.package_base_price.toFixed(2));
                        $('#activeFeaturesSumSpan').text(d.active_features_sum.toFixed(2));
                        $('#monthlyPriceSpan').text(d.monthly_price.toFixed(2));

                        currentMonthlyPrice = d.monthly_price;

                        // Clinic Subscription Boundary Dates
                        clinicStartsAtStr = d.clinic_starts_at;
                        clinicEndsAtStr = d.clinic_ends_at;

                        if (clinicStartsAtStr || clinicEndsAtStr) {
                            $('#clinicStartsSpan').text(clinicStartsAtStr || 'غير محدد');
                            $('#clinicEndsSpan').text(clinicEndsAtStr || 'غير محدد');
                            $('#clinicDateRangeAlert').removeClass('d-none');

                            if (clinicStartsAtStr) {
                                $('#starts_at').attr('min', clinicStartsAtStr);
                            }
                            if (clinicEndsAtStr) {
                                $('#starts_at').attr('max', clinicEndsAtStr);
                            }
                        } else {
                            $('#clinicDateRangeAlert').addClass('d-none');
                        }

                        // Render active features badges
                        var badgesHtml = '';
                        if (d.active_features.length > 0) {
                            $.each(d.active_features, function(i, feat) {
                                if (feat.is_included_in_package) {
                                    badgesHtml += '<span class="badge badge-light border text-dark p-2 mr-1 mb-1" style="font-size: 12px;"><i class="fa fa-check text-success"></i> ' + feat.name + ' <small class="text-muted">(مضمنة بالباقة)</small></span>';
                                } else {
                                    badgesHtml += '<span class="badge badge-warning text-dark p-2 mr-1 mb-1" style="font-size: 12px;"><i class="fa fa-plus-circle text-danger"></i> ' + feat.name + ' <strong class="text-danger">(+ Add-on ' + feat.price.toFixed(2) + ' ج.م)</strong></span>';
                                }
                            });
                        } else {
                            badgesHtml = '<span class="text-muted small">لا توجد ميزات مفعّلة.</span>';
                        }
                        $('#activeFeaturesBadgesContainer').html(badgesHtml);

                        if (d.last_billing_ends_at) {
                            $('#lastBillingEndsSpan').text(d.last_billing_ends_at);
                            $('#lastBillingWarning').removeClass('d-none');
                            $('#starts_at').val(d.last_billing_ends_at);
                        } else {
                            $('#lastBillingWarning').addClass('d-none');
                        }

                        $('#priceBreakdownCard').removeClass('d-none');
                        recalculate();
                    }
                },
                error: function() {
                    if (typeof toastr !== "undefined") {
                        toastr.error("حدث خطأ أثناء جلب بيانات الباقة للعيادة.");
                    }
                }
            });
        });

        // Trigger change on load if selected
        if ($('#clinic_id').val()) {
            $('#clinic_id').trigger('change');
        }

        // Input Listeners for Mutual Exclusion on Discount
        $('#discount_percent').on('input', function() {
            if ($(this).val() > 0) {
                $('#discount_amount').val('').prop('disabled', true);
            } else {
                $('#discount_amount').prop('disabled', false);
            }
            recalculate();
        });

        $('#discount_amount').on('input', function() {
            if ($(this).val() > 0) {
                $('#discount_percent').val('').prop('disabled', true);
            } else {
                $('#discount_percent').prop('disabled', false);
            }
            recalculate();
        });

        $('#starts_at, #months_count').on('input change', function() {
            recalculate();
        });
    });
</script>
@endpush
