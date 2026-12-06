@extends('layouts.admin.app')

@section('title')
{{ __('subscriptions.create_new') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-credit-card"></i> {{ __('subscriptions.subscriptions') }}</h1>
            <p class="text-muted mb-0">{{ __('subscriptions.create_invoice_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('subscriptions.create_new') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-file-text-o"></i> {{ __('subscriptions.add_invoice_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.subscriptions.store')<form action="{{ route('admin.subscriptions.store') }}" method="POST" id="subscriptionForm">
                        @csrf

                        <!-- Section 1: Clinic Selection & Package Auto-Fetch -->
                        <h4 class="text-primary mb-3"><i class="fa fa-hospital-o"></i> {{ __('subscriptions.section_clinic_package') }}</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="clinic_id" class="control-label"><strong>{{ __('subscriptions.clinic') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('clinic_id') is-invalid @enderror" id="clinic_id" name="clinic_id" required>
                                    <option value="">{{ __('subscriptions.select_clinic_placeholder') }}</option>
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
                                <label class="control-label"><strong>{{ __('subscriptions.current_package_readonly') }}</strong></label>
                                <input type="text" id="packageNameInput" class="form-control bg-light font-weight-bold" value="{{ __('subscriptions.select_clinic_to_fetch') }}" readonly>
                                <input type="hidden" id="package_id" name="package_id" value="">
                            </div>
                        </div>

                        <!-- Price Breakdown Skeleton -->
                        <div id="priceBreakdownSkeleton" class="card mb-4 border-info d-none admin-price-breakdown-skeleton" aria-hidden="true">
                            <div class="card-header bg-light py-2">
                                <span class="skeleton skeleton-text w-50" style="height: 16px;"></span>
                            </div>
                            <div class="card-body py-3">
                                <div class="row">
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <span class="skeleton skeleton-text-sm w-50 mb-2"></span>
                                        <span class="skeleton skeleton-title w-75"></span>
                                    </div>
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <span class="skeleton skeleton-text-sm w-50 mb-2"></span>
                                        <span class="skeleton skeleton-title w-75"></span>
                                    </div>
                                    <div class="col-md-4">
                                        <span class="skeleton skeleton-text-sm w-50 mb-2"></span>
                                        <span class="skeleton skeleton-title w-75"></span>
                                    </div>
                                </div>
                                <div class="mt-3 pt-2 border-top d-flex flex-wrap gap-2">
                                    <span class="skeleton skeleton-badge" style="width: 110px;"></span>
                                    <span class="skeleton skeleton-badge" style="width: 95px;"></span>
                                    <span class="skeleton skeleton-badge" style="width: 120px;"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Price Breakdown Card -->
                        <div id="priceBreakdownCard" class="card mb-4 border-info d-none">
                            <div class="card-header bg-info text-white font-weight-bold py-2">
                                <i class="fa fa-calculator"></i> {{ __('subscriptions.price_calculation_details') }}
                            </div>
                            <div class="card-body py-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <p class="mb-1 text-muted">{{ __('subscriptions.base_package_price') }}</p>
                                        <h5 class="text-dark font-weight-bold"><span id="packageBasePriceSpan">0.00</span> {{ __('clinics.egp') }} {{ __('subscriptions.per_month') }}</h5>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1 text-muted">{{ __('subscriptions.addons_price_sum') }}</p>
                                        <h5 class="text-info font-weight-bold">+ <span id="activeFeaturesSumSpan">0.00</span> {{ __('clinics.egp') }}</h5>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1 text-muted font-weight-bold">{{ __('subscriptions.calculated_monthly_price') }}</p>
                                        <h4 class="text-success font-weight-bold"><span id="monthlyPriceSpan">0.00</span> {{ __('clinics.egp') }} {{ __('subscriptions.per_month') }}</h4>
                                    </div>
                                </div>

                                <div class="mt-2 pt-2 border-top">
                                    <p class="small text-muted mb-1 font-weight-bold">{{ __('subscriptions.active_clinic_features') }}</p>
                                    <div id="activeFeaturesBadgesContainer">
                                        <span class="text-muted small">{{ __('subscriptions.no_addons') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Section 2: Duration & Dates -->
                        <h4 class="text-primary mb-3"><i class="fa fa-calendar"></i> {{ __('subscriptions.section_dates') }}</h4>
                        <div id="clinicDateRangeAlert" class="alert alert-info py-2 small d-none">
                            <i class="fa fa-info-circle"></i> {!! __('subscriptions.clinic_platform_range', ['start' => '<span id="clinicStartsSpan">--</span>', 'end' => '<span id="clinicEndsSpan">--</span>']) !!}
                        </div>
                        <div id="clinicDateRangeWarning" class="alert alert-danger py-2 small d-none"></div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="starts_at" class="control-label"><strong>{{ __('subscriptions.invoice_start_date') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', date('Y-m-d')) }}" required>
                                <small id="lastBillingWarning" class="text-warning d-none"><i class="fa fa-exclamation-triangle"></i> {!! __('subscriptions.previous_invoice_ends', ['date' => '<span id="lastBillingEndsSpan"></span>']) !!}</small>
                                @error('starts_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="months_count" class="control-label"><strong>{{ __('subscriptions.months_count') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('months_count') is-invalid @enderror" id="months_count" name="months_count" type="number" min="1" max="120" value="{{ old('months_count', 1) }}" required>
                                <small class="text-muted">{{ __('subscriptions.months_count_hint') }}</small>
                                @error('months_count')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="ends_at_calc" class="control-label"><strong>{{ __('subscriptions.calculated_end_date') }}</strong></label>
                                <input class="form-control bg-light font-weight-bold" id="ends_at_calc" type="text" value="--" readonly>
                            </div>
                        </div>

                        <hr>

                        <!-- Section 3: Discounts & Final Calculation -->
                        <h4 class="text-primary mb-3"><i class="fa fa-percent"></i> {{ __('subscriptions.section_discount_summary') }}</h4>
                        <div class="alert alert-warning py-2 small">
                            <i class="fa fa-info-circle"></i> {!! __('subscriptions.discount_alert_hint') !!}
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="discount_percent" class="control-label"><strong>{{ __('subscriptions.discount_percent') }}</strong></label>
                                <input class="form-control @error('discount_percent') is-invalid @enderror" id="discount_percent" name="discount_percent" type="number" step="0.01" min="0" max="100" placeholder="0%" value="{{ old('discount_percent') }}">
                                @error('discount_percent')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="discount_amount" class="control-label"><strong>{{ __('subscriptions.flat_discount_amount') }}</strong></label>
                                <input class="form-control @error('discount_amount') is-invalid @enderror" id="discount_amount" name="discount_amount" type="number" step="0.01" min="0" placeholder="0.00 {{ __('clinics.egp') }}" value="{{ old('discount_amount') }}">
                                @error('discount_amount')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="payment_status" class="control-label"><strong>{{ __('subscriptions.payment_status') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('payment_status') is-invalid @enderror" id="payment_status" name="payment_status" required>
                                    <option value="paid" {{ old('payment_status', 'paid') === 'paid' ? 'selected' : '' }}>{{ __('subscriptions.paid') }}</option>
                                    <option value="pending" {{ old('payment_status') === 'pending' ? 'selected' : '' }}>{{ __('subscriptions.pending') }}</option>
                                    <option value="failed" {{ old('payment_status') === 'failed' ? 'selected' : '' }}>{{ __('subscriptions.failed') }}</option>
                                    <option value="refunded" {{ old('payment_status') === 'refunded' ? 'selected' : '' }}>{{ __('subscriptions.refunded') }}</option>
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
                                    <p class="text-muted mb-1">{{ __('subscriptions.gross_amount_before_discount') }}</p>
                                    <h4 class="font-weight-bold text-dark"><span id="grossAmountSummary">0.00</span> {{ __('clinics.egp') }}</h4>
                                </div>
                                <div class="col-md-4">
                                    <p class="text-muted mb-1">{{ __('subscriptions.applied_discount_value') }}</p>
                                    <h4 class="font-weight-bold text-danger">- <span id="discountSummary">0.00</span> {{ __('clinics.egp') }}</h4>
                                </div>
                                <div class="col-md-4">
                                    <p class="text-muted mb-1 font-weight-bold">{{ __('subscriptions.final_net_amount_due') }}</p>
                                    <h3 class="font-weight-bold text-success"><span id="netAmountSummary">0.00</span> {{ __('clinics.egp') }}</h3>
                                </div>
                            </div>
                        </div>

                        <div class="tile-footer mt-4">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('subscriptions.save_invoice') }}</button>
                            @adminRoute('admin.subscriptions.index')<a class="btn btn-secondary" href="{{ route('admin.subscriptions.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('subscriptions.reset') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        var currentMonthlyPrice = 0;
        var clinicStartsAtStr = null;
        var clinicEndsAtStr = null;
        var clinicDetailsSequence = 0;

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
                var warningMsg = @json(__('subscriptions.warning_end_date_exceeded', ['calc' => ':calc', 'end' => ':end'])).replace(':calc', calcEndStr).replace(':end', clinicEndsAtStr);
                $('#clinicDateRangeWarning')
                    .removeClass('d-none')
                    .empty()
                    .append($('<i class="fa fa-exclamation-triangle"></i>'), document.createTextNode(' ' + warningMsg));
            } else if (clinicStartsAtStr && startsAtStr && startsAtStr < clinicStartsAtStr) {
                var warningMsg = @json(__('subscriptions.warning_start_date_precedes', ['starts' => ':starts', 'start' => ':start'])).replace(':starts', startsAtStr).replace(':start', clinicStartsAtStr);
                $('#clinicDateRangeWarning')
                    .removeClass('d-none')
                    .empty()
                    .append($('<i class="fa fa-exclamation-triangle"></i>'), document.createTextNode(' ' + warningMsg));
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
            var requestSequence = ++clinicDetailsSequence;
            var clinicId = $(this).val();
            if (!clinicId) {
                $('#packageNameInput').val("{{ __('subscriptions.select_clinic_to_fetch') }}");
                $('#package_id').val('');
                $('#priceBreakdownSkeleton').addClass('d-none');
                $('#priceBreakdownCard').addClass('d-none');
                $('#clinicDateRangeAlert').addClass('d-none');
                $('#clinicDateRangeWarning').addClass('d-none');
                currentMonthlyPrice = 0;
                clinicStartsAtStr = null;
                clinicEndsAtStr = null;
                recalculate();
                return;
            }

            $('#priceBreakdownCard').addClass('d-none');
            $('#priceBreakdownSkeleton').removeClass('d-none');
            $('#clinicDateRangeAlert').addClass('d-none');
            $('#clinicDateRangeWarning').addClass('d-none');

            var url = "{{ route('admin.subscriptions.clinic-package-details', ':id') }}".replace(':id', clinicId);

            $.ajax({
                type: "GET",
                url: url,
                success: function(res) {
                    if (requestSequence !== clinicDetailsSequence) return;
                    $('#priceBreakdownSkeleton').addClass('d-none');
                    if (res.success) {
                        var d = res.details;
                        $('#packageNameInput').val(d.package_name + ' (' + d.package_base_price.toFixed(2) + " {{ __('clinics.egp') }}/{{ __('subscriptions.month_singular') }})");
                        $('#package_id').val(d.package_id);
                        $('#packageBasePriceSpan').text(d.package_base_price.toFixed(2));
                        $('#activeFeaturesSumSpan').text(d.active_features_sum.toFixed(2));
                        $('#monthlyPriceSpan').text(d.monthly_price.toFixed(2));

                        currentMonthlyPrice = d.monthly_price;

                        // Clinic Subscription Boundary Dates
                        clinicStartsAtStr = d.clinic_starts_at;
                        clinicEndsAtStr = d.clinic_ends_at;

                        if (clinicStartsAtStr || clinicEndsAtStr) {
                            $('#clinicStartsSpan').text(clinicStartsAtStr || "{{ __('subscriptions.not_specified') }}");
                            $('#clinicEndsSpan').text(clinicEndsAtStr || "{{ __('subscriptions.not_specified') }}");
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

                        // Render active features badges safely without HTML string concatenation
                        var $badgesContainer = $('#activeFeaturesBadgesContainer').empty();
                        if (Array.isArray(d.active_features) && d.active_features.length > 0) {
                            var includedLabel = @json(__('subscriptions.included_in_package'));
                            var addonTemplate = @json(__('subscriptions.addon_label', ['price' => ':price']));
                            var oneTimeTemplate = @json(__('subscriptions.one_time_addon_label', ['price' => ':price']));

                            $.each(d.active_features, function(i, feat) {
                                var isIncluded = Boolean(feat && feat.is_included_in_package);
                                var isOneTime = Boolean(feat && feat.is_one_time);
                                var $badge = $('<span>', {
                                    class: isIncluded
                                        ? 'badge badge-light border text-dark p-2 mr-1 mb-1'
                                        : (isOneTime
                                            ? 'badge badge-info text-white p-2 mr-1 mb-1'
                                            : 'badge badge-warning text-dark p-2 mr-1 mb-1')
                                }).css('font-size', '12px');

                                var $icon = $('<i>', {
                                    class: isIncluded
                                        ? 'fa fa-check text-success'
                                        : (isOneTime
                                            ? 'fa fa-puzzle-piece text-white'
                                            : 'fa fa-plus-circle text-danger')
                                });

                                $badge.append($icon);
                                $badge.append(document.createTextNode(' ' + (feat && feat.name ? String(feat.name) : '') + ' '));

                                if (isIncluded) {
                                    $badge.append($('<small class="text-muted">').text('(' + includedLabel + ')'));
                                } else if (isOneTime) {
                                    var oneTimePrice = Number((feat && feat.price) || 0).toFixed(2);
                                    $badge.append($('<small>').text('(' + oneTimeTemplate.replace(':price', oneTimePrice) + ')'));
                                } else {
                                    var priceValue = Number((feat && feat.price) || 0).toFixed(2);
                                    var addonText = addonTemplate.replace(':price', priceValue);
                                    $badge.append($('<strong class="text-danger">').text('(' + addonText + ')'));
                                }

                                $badgesContainer.append($badge);
                            });
                        } else {
                            $badgesContainer.append(
                                $('<span class="text-muted small">').text(@json(__('subscriptions.no_active_features_found')))
                            );
                        }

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
                    if (requestSequence !== clinicDetailsSequence) return;
                    $('#priceBreakdownSkeleton').addClass('d-none');
                    if (typeof toastr !== "undefined") {
                        toastr.error("{{ __('subscriptions.fetch_package_error') }}");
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
