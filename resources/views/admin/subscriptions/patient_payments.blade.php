@extends('layouts.admin.app')

@section('title')
{{ __('subscriptions.patient_payments') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-money"></i> {{ __('subscriptions.patient_payments') }}</h1>
            <p class="text-muted mb-0">{{ __('subscriptions.patient_payments_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('subscriptions.patient_payments') }}</a></li>
        </ul>
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.patient-payments.index')<form method="GET" action="{{ route('admin.patient-payments.index') }}">
                <div class="row">
                    <div class="col-12 col-md-6 col-xl-4 form-group mb-xl-0">
                        <label>{{ __('subscriptions.search_label') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('subscriptions.patient_payments_search_placeholder') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('subscriptions.clinic') }}</label>
                        <select name="clinic_id" class="form-control form-control-sm">
                            <option value="">{{ __('subscriptions.all_clinics') }}</option>
                            @foreach($clinics as $clinic)
                                <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('subscriptions.payment_status') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('subscriptions.all_statuses') }}</option>
                            <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>{{ __('subscriptions.paid') }}</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('subscriptions.pending') }}</option>
                            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>{{ __('subscriptions.failed') }}</option>
                            <option value="refunded" {{ request('status') === 'refunded' ? 'selected' : '' }}>{{ __('subscriptions.refunded') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-xl-2 form-group mb-0 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> {{ __('subscriptions.search') }}</button>
                        @adminRoute('admin.patient-payments.index')<a href="{{ route('admin.patient-payments.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> {{ __('subscriptions.reset') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Payments Table -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th># Transaction ID</th>
                                    <th>Paymob Order ID</th>
                                    <th>{{ __('subscriptions.clinic_label') }}</th>
                                    <th>{{ __('subscriptions.patient_label') }}</th>
                                    <th>{{ __('subscriptions.payment_method_label') }}</th>
                                    <th>{{ __('subscriptions.paid_amount_label') }}</th>
                                    <th>{{ __('subscriptions.transaction_status_label') }}</th>
                                    <th>{{ __('subscriptions.transaction_date_label') }}</th>
                                    <th>{{ __('subscriptions.refund_actions_col') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($payments as $payment)
                                <tr>
                                    <td><code>{{ $payment->transaction_id ?? '#TXN-'.$payment->id }}</code></td>
                                    <td><small class="text-muted">{{ $payment->paymob_order_id ?? '-' }}</small></td>
                                    <td>
                                        @if($payment->patient && $payment->patient->clinic)
                                            <strong>{{ $payment->patient->clinic->name }}</strong>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($payment->patient)
                                            <div><strong>{{ $payment->patient->name }}</strong></div>
                                            <small class="text-muted" dir="ltr">{{ $payment->patient->phone }}</small>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-dark"><i class="fa fa-credit-card"></i> {{ strtoupper($payment->payment_method ?? 'Paymob') }}</span>
                                    </td>
                                    <td class="font-weight-bold text-success">{{ number_format($payment->amount, 2) }} {{ __('clinics.egp') }}</td>
                                    <td>
                                        @if($payment->status === 'paid')
                                            <span class="badge badge-success">{{ __('subscriptions.status_paid_badge') }}</span>
                                        @elseif($payment->status === 'partially_refunded')
                                            <span class="badge badge-info">{{ __('subscriptions.partially_refunded') }}</span>
                                        @elseif($payment->status === 'refunded')
                                            <span class="badge badge-secondary" title="{{ $payment->refund_reason ?? __('subscriptions.refunded_default_title') }}">
                                                <i class="fa fa-undo"></i> {{ __('subscriptions.status_refunded_badge') }}
                                            </span>
                                        @elseif($payment->status === 'refund_verifying')
                                            <span class="badge badge-info"><i class="fa fa-spinner"></i> {{ __('subscriptions.refund_verifying') }}</span>
                                        @elseif($payment->status === 'pending')
                                            <span class="badge badge-warning">{{ __('subscriptions.status_pending_badge') }}</span>
                                        @else
                                            <span class="badge badge-danger">{{ strtoupper($payment->status) }}</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $payment->created_at ? $payment->created_at->format('Y-m-d H:i') : '-' }}</small></td>
                                    <td>
                                        @if(in_array($payment->status, ['paid', 'partially_refunded'], true))
                                            @php($remainingRefund = max(0, (float) $payment->amount - (float) $payment->refunded_amount))
                                            @adminRoute('admin.patient-payments.refund')
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#refundModal{{ $payment->clinic_id }}_{{ $payment->id }}">
                                                <i class="fa fa-undo"></i> {{ __('subscriptions.refund_btn') }}
                                            </button>

                                            <!-- Refund Modal -->
                                            <div class="modal fade" id="refundModal{{ $payment->clinic_id }}_{{ $payment->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                                <div class="modal-dialog" role="document">
                                                    <div class="modal-content text-right">
                                                        @adminRoute('admin.patient-payments.refund')<form method="POST" action="{{ route('admin.patient-payments.refund', ['payment' => $payment->id, 'clinic_id' => $payment->clinic_id]) }}" data-submit-once>
                                                            @csrf
                                                            <input type="hidden" name="clinic_id" value="{{ $payment->clinic_id }}">
                                                            <div class="modal-header bg-danger text-white">
                                                                <h5 class="modal-title"><i class="fa fa-undo"></i> {{ __('subscriptions.refund_modal_title') }}</h5>
                                                                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="alert alert-warning small">
                                                                    <i class="fa fa-info-circle mr-1"></i>
                                                                    {{ __('subscriptions.refund_modal_warning') }}
                                                                </div>

                                                                <div class="form-group">
                                                                    <label class="control-label font-weight-bold">{{ __('subscriptions.original_paid_amount') }}</label>
                                                                    <div class="form-control-plaintext font-weight-bold text-success">{{ number_format($payment->amount, 2) }} {{ __('clinics.egp') }}</div>
                                                                </div>

                                                                <div class="form-group">
                                                                    <label class="control-label font-weight-bold">{{ __('subscriptions.refund_amount_label') }} <span class="text-danger">*</span></label>
                                                                    <input type="number" step="0.01" min="0.01" max="{{ $remainingRefund }}" name="refund_amount" class="form-control" value="{{ $remainingRefund }}" required>
                                                                </div>

                                                                <div class="form-group">
                                                                    <label class="control-label font-weight-bold">{{ __('subscriptions.refund_reason_label') }} <span class="text-danger">*</span></label>
                                                                    <textarea name="refund_reason" rows="3" class="form-control" placeholder="{{ __('subscriptions.refund_reason_placeholder') }}" required></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('subscriptions.cancel') }}</button>
                                                                <button type="submit" class="btn btn-danger"><i class="fa fa-check"></i> {{ __('subscriptions.confirm_refund_btn') }}</button>
                                                            </div>
                                                        </form>@endadminRoute
                                                    </div>
                                                </div>
                                            </div>
                                            @endadminRoute
                                        @elseif($payment->status === 'refunded')
                                            <span class="text-muted small">
                                                <i class="fa fa-check-circle text-success"></i> {{ __('subscriptions.refunded_done') }}
                                                @if($payment->refund_reason)
                                                    <div class="text-secondary font-italic" style="font-size: 11px;">({{ Str::limit($payment->refund_reason, 25) }})</div>
                                                @endif
                                            </span>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted p-4">{{ __('subscriptions.no_patient_payments') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="9" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $payments->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
