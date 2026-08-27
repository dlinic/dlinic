@extends('layouts.admin.app')

@section('title')
{{ __('subscriptions.edit') }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-credit-card"></i> {{ __('subscriptions.subscriptions') }}</h1>
            <p class="text-muted mb-0">{{ __('subscriptions.edit_invoice_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">{{ __('subscriptions.edit') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-edit"></i> {{ __('subscriptions.edit_invoice_title', ['invoice' => '#INV-' . str_pad($subscription->id, 5, '0', STR_PAD_LEFT)]) }}</h3>
                <div class="tile-body">
                    <form action="{{ route('admin.subscriptions.update', $subscription) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label"><strong>{{ __('subscriptions.clinic') }}</strong></label>
                                <input type="text" class="form-control bg-light font-weight-bold" value="{{ $subscription->clinic ? $subscription->clinic->name : '-' }}" readonly>
                                <input type="hidden" name="clinic_id" value="{{ $subscription->clinic_id }}">
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="control-label"><strong>{{ __('subscriptions.package_at_invoice') }}</strong></label>
                                <input type="text" class="form-control bg-light font-weight-bold" value="{{ $subscription->package ? $subscription->package->name : '-' }}" readonly>
                                <input type="hidden" name="package_id" value="{{ $subscription->package_id }}">
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="amount" class="control-label"><strong>{{ __('subscriptions.monthly_price_egp') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('amount') is-invalid @enderror" id="amount" name="amount" type="number" step="0.01" min="0" value="{{ old('amount', $subscription->amount) }}" required>
                                @error('amount')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="starts_at" class="control-label"><strong>{{ __('subscriptions.subscription_start_date') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', $subscription->starts_at ? $subscription->starts_at->format('Y-m-d') : '') }}" required>
                                @error('starts_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="months_count" class="control-label"><strong>{{ __('subscriptions.months_count') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('months_count') is-invalid @enderror" id="months_count" name="months_count" type="number" min="1" max="120" value="{{ old('months_count', $subscription->months_count) }}" required>
                                @error('months_count')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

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

                        <div class="tile-footer mt-4">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('subscriptions.save_changes') }}</button>
                            <a class="btn btn-secondary" href="{{ route('admin.subscriptions.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('subscriptions.reset') }}</a>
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

        // Run on load
        checkDiscounts();

        // Listeners
        $('#discount_percent').on('input', function() {
            if ($(this).val() > 0) {
                $('#discount_amount').val('').prop('disabled', true);
            } else {
                $('#discount_amount').prop('disabled', false);
            }
        });

        $('#discount_amount').on('input', function() {
            if ($(this).val() > 0) {
                $('#discount_percent').val('').prop('disabled', true);
            } else {
                $('#discount_percent').prop('disabled', false);
            }
        });
    });
</script>
@endpush
