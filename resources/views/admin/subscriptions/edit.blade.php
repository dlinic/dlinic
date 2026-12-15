@extends('layouts.admin.app')

@section('title')
{{ __('subscriptions.edit') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-credit-card"></i> {{ __('subscriptions.subscriptions') }}</h1>
            <p class="text-muted mb-0">{{ __('subscriptions.edit_invoice_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('subscriptions.edit') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-edit"></i> {{ __('subscriptions.edit_invoice_title', ['invoice' => '#INV-' . str_pad($subscription->id, 5, '0', STR_PAD_LEFT)]) }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.subscriptions.update')<form action="{{ route('admin.subscriptions.update', ['subscription' => $subscription, 'clinic_id' => $subscription->clinic_id]) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label"><strong>{{ __('subscriptions.clinic') }}</strong></label>
                                <input type="text" class="form-control bg-light font-weight-bold" value="{{ $subscription->clinic ? $subscription->clinic->name : '-' }}" readonly>
                                <input type="hidden" name="clinic_id" value="{{ $subscription->clinic_id }}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="control-label"><strong>{{ $subscription->isAddon() ? __('subscriptions.addon_feature') : __('subscriptions.package_at_invoice') }}</strong></label>
                                <input type="text" class="form-control bg-light font-weight-bold" value="{{ $subscription->isAddon() ? ($subscription->feature ? $subscription->feature->name : __('subscriptions.addon_feature')) : ($subscription->package ? $subscription->package->name : '-') }}" readonly>
                                <input type="hidden" name="package_id" value="{{ $subscription->package_id }}">
                            </div>
                        </div>

                        <!-- Clinic Date Range Limits Warnings -->
                        <div id="clinicDateRangeAlert" class="alert alert-info py-2 small d-none">
                            <i class="fa fa-info-circle"></i> {!! __('subscriptions.clinic_platform_range', ['start' => '<span id="clinicStartsSpan">--</span>', 'end' => '<span id="clinicEndsSpan">--</span>']) !!}
                        </div>
                        <div id="clinicDateRangeWarning" class="alert alert-danger py-2 small d-none"></div>

                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label for="amount" class="control-label"><strong>{{ $subscription->isAddon() ? __('subscriptions.amount') : __('subscriptions.monthly_price_egp') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control bg-light font-weight-bold @error('amount') is-invalid @enderror" id="amount" name="amount" type="number" step="0.01" min="0" value="{{ old('amount', $subscription->amount) }}" required readonly>
                                @error('amount')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-3 form-group">
                                <label for="starts_at" class="control-label"><strong>{{ __('subscriptions.subscription_start_date') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', $subscription->starts_at ? $subscription->starts_at->format('Y-m-d') : '') }}" required>
                                @error('starts_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-3 form-group">
                                <label for="months_count" class="control-label"><strong>{{ __('subscriptions.months_count') }}</strong></label>
                                @if($subscription->isAddon())
                                    <input class="form-control bg-light font-weight-bold" type="text" value="{{ __('subscriptions.one_time') }}" readonly>
                                    <input type="hidden" id="months_count" name="months_count" value="0">
                                @else
                                    <input class="form-control @error('months_count') is-invalid @enderror" id="months_count" name="months_count" type="number" min="1" max="120" value="{{ old('months_count', $subscription->months_count) }}" required>
                                @endif
                                @error('months_count')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-3 form-group">
                                <label for="ends_at_calc" class="control-label"><strong>{{ __('subscriptions.calculated_end_date') }}</strong></label>
                                <input class="form-control bg-light font-weight-bold" id="ends_at_calc" type="text" value="{{ $subscription->isAddon() ? __('subscriptions.permanent') : '--' }}" readonly>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="discount_percent" class="control-label"><strong>{{ __('subscriptions.discount_percent') }}</strong></label>
                                <input class="form-control @error('discount_percent') is-invalid @enderror" id="discount_percent" name="discount_percent" type="number" step="0.01" min="0" max="100" value="{{ old('discount_percent', $subscription->discount_percent) }}">
                                @error('discount_percent')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="discount_amount" class="control-label"><strong>{{ __('subscriptions.flat_discount_amount') }}</strong></label>
                                <input class="form-control @error('discount_amount') is-invalid @enderror" id="discount_amount" name="discount_amount" type="number" step="0.01" min="0" value="{{ old('discount_amount', $subscription->discount_amount) }}">
                                @error('discount_amount')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="payment_status" class="control-label"><strong>{{ __('subscriptions.payment_status') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('payment_status') is-invalid @enderror" id="payment_status" name="payment_status" required>
                                    <option value="paid" {{ old('payment_status', $subscription->payment_status) === 'paid' ? 'selected' : '' }}>{{ __('subscriptions.paid') }}</option>
                                    <option value="pending" {{ old('payment_status', $subscription->payment_status) === 'pending' ? 'selected' : '' }}>{{ __('subscriptions.pending') }}</option>
                                    <option value="failed" {{ old('payment_status', $subscription->payment_status) === 'failed' ? 'selected' : '' }}>{{ __('subscriptions.failed') }}</option>
                                    <option value="refunded" {{ old('payment_status', $subscription->payment_status) === 'refunded' ? 'selected' : '' }}>{{ __('subscriptions.refunded') }}</option>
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
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('subscriptions.save_changes') }}</button>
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
        var clinicStartsAtStr = "{{ $subscription->clinic && $subscription->clinic->starts_at ? $subscription->clinic->starts_at->format('Y-m-d') : '' }}";
        var clinicEndsAtStr = "{{ $subscription->clinic && $subscription->clinic->ends_at ? $subscription->clinic->ends_at->format('Y-m-d') : '' }}";

        var isAddonInvoice = {{ $subscription->isAddon() ? 'true' : 'false' }};

        function recalculate() {
            var monthlyPrice = parseFloat($('#amount').val()) || 0;
            var startsAtStr = $('#starts_at').val();
            var monthsCount = isAddonInvoice ? 1 : (parseInt($('#months_count').val()) || 1);

            if (!isAddonInvoice) {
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
            }

            // 2. Gross Amount
            var grossAmount = monthlyPrice * monthsCount;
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

        function checkDiscounts() {
            var discountPercent = parseFloat($('#discount_percent').val()) || 0;
            var discountAmount = parseFloat($('#discount_amount').val()) || 0;

            if (discountPercent > 0) {
                $('#discount_amount').prop('disabled', true);
            } else {
                $('#discount_amount').prop('disabled', false);
            }

            if (discountAmount > 0) {
                $('#discount_percent').prop('disabled', true);
            } else {
                $('#discount_percent').prop('disabled', false);
            }
        }

        // Initialize clinic alert range text on load
        if (clinicStartsAtStr || clinicEndsAtStr) {
            $('#clinicStartsSpan').text(clinicStartsAtStr || "{{ __('subscriptions.not_specified') }}");
            $('#clinicEndsSpan').text(clinicEndsAtStr || "{{ __('subscriptions.not_specified') }}");
            $('#clinicDateRangeAlert').removeClass('d-none');
        }

        // Run on load
        checkDiscounts();
        recalculate();

        // Listeners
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

        $('#starts_at, #months_count, #amount').on('input change', function() {
            recalculate();
        });
    });
</script>
@endpush
