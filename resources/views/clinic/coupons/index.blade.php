@extends('layouts.clinic.app')

@section('title', __('كوبونات الخصم'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-ticket"></i> {{ __('كوبونات الخصم والعروض') }}</h1>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#addCouponModal">
        <i class="fa fa-plus"></i> {{ __('إنشاء كوبون') }}
    </button>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>{{ __('الكود') }}</th>
                    <th>{{ __('الخصم') }}</th>
                    <th>{{ __('الاستخدام') }}</th>
                    <th>{{ __('تاريخ الانتهاء') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['coupon_records'] ?? []) as $coupon)
                    <tr>
                        <td><code class="font-weight-bold">{{ $coupon->code }}</code></td>
                        <td>
                            {{ $coupon->discount_type === 'percentage' ? $coupon->discount_value.'%' : number_format((float) $coupon->discount_value, 2).' '.__('ج.م') }}
                            ({{ $coupon->discount_type }})
                        </td>
                        <td>{{ (int) ($coupon->used_count ?? 0) }}</td>
                        <td>{{ $coupon->expires_at ? $coupon->expires_at->format('Y-m-d') : __('غير محدد') }}</td>
                        <td>
                            <form action="{{ route('clinic.coupons.toggle-status', $coupon->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-xs {{ $coupon->is_active ? 'btn-success' : 'btn-secondary' }}">
                                    {{ $coupon->is_active ? __('نشط') : __('معطل') }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <form action="{{ route('clinic.coupons.delete', $coupon->id) }}" method="POST" class="delete-form d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا توجد كوبونات خصم بعد.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addCouponModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('clinic.coupons.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إنشاء كوبون خصم جديد') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('كود الخصم') }} *</label>
                    <input type="text" name="code" class="form-control text-uppercase" placeholder="SAVE20" required>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>{{ __('نوع الخصم') }} *</label>
                        <select name="discount_type" class="form-control" required>
                            <option value="percentage">{{ __('نسبة مئوية (%)') }}</option>
                            <option value="fixed">{{ __('مبلغ ثابت') }}</option>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>{{ __('القيمة') }} *</label>
                        <input type="number" step="0.01" min="0.01" name="discount_value" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>{{ __('تاريخ الانتهاء') }}</label>
                        <input type="date" name="expires_at" class="form-control">
                    </div>
                    <div class="form-group col-md-6">
                        <label>{{ __('الحد الأقصى للاستخدام') }}</label>
                        <input type="number" min="1" name="max_uses" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ الكوبون') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
