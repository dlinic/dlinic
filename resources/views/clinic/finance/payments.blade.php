@extends('layouts.clinic.app')

@section('title', __('سجل المدفوعات'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-credit-card"></i> {{ __('سجل المدفوعات والاسترداد') }}</h1>
    </div>
</div>

<div class="row mb-4">
    @foreach(($data['summary'] ?? []) as $card)
        <div class="col-md-4 mb-2">
            <div class="clinic-kpi-card">
                <small class="text-muted">{{ $card['label'] ?? '' }}</small>
                <h4 class="mb-0 font-weight-bold">{{ $card['value'] ?? 0 }} <small class="text-muted">{{ $card['unit'] ?? '' }}</small></h4>
            </div>
        </div>
    @endforeach
</div>

<div class="tile mb-3">
    <form method="GET" action="{{ route('clinic.payments') }}" class="form-row">
        <div class="col-md-6 mb-2">
            <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="{{ __('بحث برقم المرجع أو اسم المريض...') }}">
        </div>
        <div class="col-md-4 mb-2">
            <select name="status" class="form-control">
                <option value="">{{ __('جميع الحالات') }}</option>
                <option value="paid" @selected(request('status') === 'paid')>{{ __('مدفوع') }}</option>
                <option value="pending" @selected(request('status') === 'pending')>{{ __('معلق') }}</option>
                <option value="refunded" @selected(request('status') === 'refunded')>{{ __('مسترد') }}</option>
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <button type="submit" class="btn btn-clinic-primary btn-block">{{ __('تصفية') }}</button>
        </div>
    </form>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>{{ __('المرجع') }}</th>
                    <th>{{ __('المريض') }}</th>
                    <th>{{ __('الخدمة / الفرع') }}</th>
                    <th>{{ __('المبلغ') }}</th>
                    <th>{{ __('الطريقة / الحالة') }}</th>
                    <th>{{ __('التاريخ') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['payments'] ?? []) as $p)
                    <tr>
                        <td><code>{{ $p['ref'] ?? ('#'.$p['id']) }}</code></td>
                        <td><strong>{{ $p['patient'] ?? '-' }}</strong></td>
                        <td>{{ $p['service'] ?? '-' }} <small class="d-block text-muted">{{ $p['branch'] ?? '' }}</small></td>
                        <td><strong>{{ $p['amount'] ?? '-' }}</strong></td>
                        <td>
                            <span class="badge badge-light border">{{ $p['payment_method'] ?? '-' }}</span>
                            <span class="badge badge-info">{{ $p['status_ar'] ?? $p['status'] }}</span>
                        </td>
                        <td>{{ $p['date'] ?? '-' }}</td>
                        <td>
                            @if(!empty($p['can_refund']) && !empty($data['user_can_refund']))
                                <button type="button" class="btn btn-xs btn-outline-danger btn-refund-modal"
                                        data-toggle="modal"
                                        data-target="#refundPaymentModal"
                                        data-action="{{ route('clinic.payments.refund', $p['id']) }}"
                                        data-max="{{ $p['refundable_amount'] ?? '' }}">
                                    <i class="fa fa-undo"></i> {{ __('استرداد') }}
                                </button>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ __('لا توجد مدفوعات مسجلة.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="refundPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="refundPaymentForm" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('استرداد مبلغ الدفعة') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('مبلغ الاسترداد (اتركه فارغاً للاسترداد الكامل)') }}</label>
                    <input type="number" step="0.01" min="0.01" name="refund_amount" id="refundAmountInput" class="form-control">
                </div>
                <div class="form-group">
                    <label>{{ __('سبب الاسترداد') }} *</label>
                    <textarea name="refund_reason" class="form-control" rows="3" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-danger">{{ __('تأكيد الاسترداد') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    $('.btn-refund-modal').on('click', function () {
        $('#refundPaymentForm').attr('action', $(this).data('action'));
        $('#refundAmountInput').attr('max', $(this).data('max') || '');
    });
});
</script>
@endpush
