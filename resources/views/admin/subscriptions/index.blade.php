@extends('layouts.admin.app')

@section('title')
{{ __('subscriptions.subscriptions') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-credit-card"></i> {{ __('subscriptions.subscriptions') }}</h1>
            <p class="text-muted mb-0">{{ __('subscriptions.subscriptions_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}">{{ __('subscriptions.subscriptions') }}</a>@endadminRoute</li>
        </ul>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <ul class="mb-0 pr-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(!empty($expiringClinics))
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-warning border-warning shadow-sm">
                    <h5 class="alert-heading font-weight-bold"><i class="fa fa-exclamation-triangle"></i> {{ __('subscriptions.expiring_clinics_alert') }}</h5>
                    <ul class="mb-0 pr-3 mt-2" style="list-style-type: arabic-indic;">
                        @foreach($expiringClinics as $item)
                            <li class="mb-1">
                                {{ __('subscriptions.clinic_name_label') }} <strong>{{ $item['clinic']->name }}</strong>
                                @if($item['last_billing'])
                                    ({{ __('subscriptions.last_invoice_ended_at') }} <code class="font-weight-bold">{{ $item['last_billing']->ends_at->format('Y-m-d') }}</code> -
                                    @if($item['days_remaining'] < 0)
                                        <span class="text-danger font-weight-bold">{{ __('subscriptions.expired_since_days', ['days' => abs($item['days_remaining'])]) }}</span>
                                    @elseif($item['days_remaining'] == 0)
                                        <span class="text-danger font-weight-bold">{{ __('subscriptions.expires_today') }}</span>
                                    @else
                                        <span class="text-warning font-weight-bold">{{ __('subscriptions.expires_in_days', ['days' => $item['days_remaining']]) }}</span>
                                    @endif)
                                @else
                                    (<span class="text-danger font-weight-bold">{{ __('subscriptions.no_previous_invoices') }}</span>)
                                @endif
                                &nbsp;&nbsp;
                                @adminRoute('admin.subscriptions.create')<a href="{{ route('admin.subscriptions.create', ['clinic_id' => $item['clinic']->id]) }}" class="badge badge-primary p-2">
                                    <i class="fa fa-plus-circle"></i> {{ __('subscriptions.issue_new_invoice') }}
                                </a>@endadminRoute
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div class="mb-3 d-flex justify-content-between align-items-center">
        @adminRoute('admin.subscriptions.create')<a class="btn btn-primary btn-sm" href="{{ route('admin.subscriptions.create') }}"><i class="fa fa-plus"></i> {{ __('subscriptions.create_new') }}</a>@endadminRoute
        @adminRoute('admin.patient-payments.index')<a class="btn btn-outline-info btn-sm" href="{{ route('admin.patient-payments.index') }}"><i class="fa fa-money"></i> {{ __('subscriptions.patient_payments') }}</a>@endadminRoute
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.subscriptions.index')<form method="GET" action="{{ route('admin.subscriptions.index') }}">
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>{{ __('subscriptions.search_label') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('subscriptions.search_placeholder') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ __('subscriptions.clinic') }}</label>
                        <select name="clinic_id" class="form-control form-control-sm">
                            <option value="">{{ __('subscriptions.all_clinics') }}</option>
                            @foreach($clinics as $clinic)
                                <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ __('subscriptions.package') }}</label>
                        <select name="package_id" class="form-control form-control-sm">
                            <option value="">{{ __('subscriptions.all_packages') }}</option>
                            @foreach($packages as $package)
                                <option value="{{ $package->id }}" {{ request('package_id') == $package->id ? 'selected' : '' }}>{{ $package->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ __('subscriptions.payment_status') }}</label>
                        <select name="payment_status" class="form-control form-control-sm">
                            <option value="">{{ __('subscriptions.all_statuses') }}</option>
                            <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>{{ __('subscriptions.paid') }}</option>
                            <option value="pending" {{ request('payment_status') === 'pending' ? 'selected' : '' }}>{{ __('subscriptions.pending') }}</option>
                            <option value="failed" {{ request('payment_status') === 'failed' ? 'selected' : '' }}>{{ __('subscriptions.failed') }}</option>
                            <option value="refunded" {{ request('payment_status') === 'refunded' ? 'selected' : '' }}>{{ __('subscriptions.refunded') }}</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12 col-sm-6 col-md-4 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('subscriptions.from_date') }}</label>
                        <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
                    </div>
                    <div class="col-12 col-sm-6 col-md-4 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('subscriptions.to_date') }}</label>
                        <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
                    </div>
                    <div class="d-none d-xl-block col-xl-4"></div>
                    <div class="col-12 col-md-4 col-xl-2 form-group mb-0 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> {{ __('subscriptions.search') }}</button>
                        @adminRoute('admin.subscriptions.index')<a href="{{ route('admin.subscriptions.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> {{ __('subscriptions.reset') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Subscriptions Table Section -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered" id="subscriptionsTable">
                            <thead>
                                <tr>
                                    <th>{{ __('subscriptions.invoice_number') }}</th>
                                    <th>{{ __('subscriptions.clinic') }}</th>
                                    <th>{{ __('subscriptions.package_at_invoice') }}</th>
                                    <th>{{ __('subscriptions.months_count') }}</th>
                                    <th>{{ __('subscriptions.starts_at') }}</th>
                                    <th>{{ __('subscriptions.ends_at') }}</th>
                                    <th>{{ __('subscriptions.gross_amount') }}</th>
                                    <th>{{ __('subscriptions.discount_percent_amount') }}</th>
                                    <th>{{ __('subscriptions.net_amount') }}</th>
                                    <th class="text-center" style="min-width: 125px;">{{ __('subscriptions.payment_status') }}</th>
                                    <th>{{ __('subscriptions.created_at') }}</th>
                                    <th class="text-center" style="min-width: 160px;">{{ __('subscriptions.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subscriptions as $sub)
                                <tr>
                                    <td><strong>#INV-{{ str_pad($sub->id, 5, '0', STR_PAD_LEFT) }}</strong></td>
                                    <td>
                                        @if($sub->clinic)
                                            @adminRoute('admin.clinics.show')<a href="{{ route('admin.clinics.show', $sub->clinic) }}" class="font-weight-bold text-dark">
                                                <i class="fa fa-hospital-o text-primary"></i> {{ $sub->clinic->name }}
                                            </a>@endadminRoute
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sub->isAddon())
                                            <span class="badge badge-warning p-2" style="font-size: 13px;">
                                                <i class="fa fa-puzzle-piece"></i> {{ $sub->feature ? $sub->feature->name : __('subscriptions.addon_feature') }}
                                            </span>
                                        @else
                                            <span class="badge badge-info p-2" style="font-size: 13px;">
                                                {{ $sub->package ? $sub->package->name : '-' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center font-weight-bold">
                                        @if($sub->isAddon())
                                            <span class="badge badge-light border">{{ __('subscriptions.one_time') }}</span>
                                        @else
                                            {{ $sub->months_count }} {{ $sub->months_count > 1 ? __('subscriptions.months_plural') : __('subscriptions.month_singular') }}
                                        @endif
                                    </td>
                                    <td><small>{{ $sub->starts_at ? $sub->starts_at->format('Y-m-d') : '-' }}</small></td>
                                    <td>
                                        @php
                                             $isExpired = $sub->ends_at && $sub->ends_at->isPast();
                                        @endphp
                                        @if($sub->isAddon() && !$sub->ends_at)
                                            <small class="text-muted">{{ __('subscriptions.permanent') }}</small>
                                        @else
                                            <small class="{{ $isExpired ? 'text-danger font-weight-bold' : '' }}">
                                                {{ $sub->ends_at ? $sub->ends_at->format('Y-m-d') : '-' }}
                                                @if($isExpired) ({{ __('subscriptions.expired_label') }}) @endif
                                            </small>
                                        @endif
                                    </td>
                                    <td><strong>{{ number_format($sub->gross_amount > 0 ? $sub->gross_amount : ($sub->isAddon() ? $sub->amount : $sub->amount * $sub->months_count), 2) }}</strong> {{ __('clinics.egp') }}</td>
                                    <td>
                                        @if($sub->discount_percent > 0)
                                            <span class="badge badge-warning">{{ $sub->discount_percent }}%</span>
                                        @elseif($sub->discount_amount > 0)
                                            <span class="badge badge-warning">{{ number_format($sub->discount_amount, 2) }} {{ __('clinics.egp') }}</span>
                                        @else
                                            <span class="text-muted small">{{ __('subscriptions.no_discount') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-success font-weight-bold"><strong>{{ number_format(($sub->net_amount > 0 || $sub->discount_amount > 0 || $sub->discount_percent > 0) ? $sub->net_amount : $sub->amount, 2) }}</strong> {{ __('clinics.egp') }}</td>
                                    <td class="text-center">
                                        @if(in_array($sub->payment_status, ['refund_verifying', 'partially_refunded', 'refunded'], true) || !empty($sub->paymob_transaction_id))
                                            <span class="badge badge-info">{{ __('subscriptions.' . $sub->payment_status) }}</span>
                                        @else
                                            @adminRoute('admin.subscriptions.update-status')
                                            <select class="form-control form-control-sm status-select {{ $sub->payment_status === 'paid' ? 'border-success text-success font-weight-bold' : ($sub->payment_status === 'pending' ? 'border-warning text-warning' : 'border-danger text-danger') }}" data-id="{{ $sub->id }}" data-clinic-id="{{ $sub->clinic_id }}">
                                                <option value="paid" {{ $sub->payment_status === 'paid' ? 'selected' : '' }}>{{ __('subscriptions.paid') }}</option>
                                                <option value="pending" {{ $sub->payment_status === 'pending' ? 'selected' : '' }}>{{ __('subscriptions.pending') }}</option>
                                                <option value="failed" {{ $sub->payment_status === 'failed' ? 'selected' : '' }}>{{ __('subscriptions.failed') }}</option>
                                                @if(empty($sub->paymob_transaction_id) || $sub->payment_status === 'refunded')
                                                    <option value="refunded" {{ $sub->payment_status === 'refunded' ? 'selected' : '' }}>{{ __('subscriptions.refunded') }}</option>
                                                @endif
                                            </select>
                                            @elseadminRoute
                                                <span class="badge badge-secondary">{{ __('subscriptions.' . $sub->payment_status) }}</span>
                                            @endadminRoute
                                        @endif
                                    </td>
                                    <td><small>{{ $sub->created_at ? $sub->created_at->format('Y-m-d') : '-' }}</small></td>
                                    <td class="text-center">
                                        <div class="table-actions">
                                            @adminRoute('admin.subscriptions.invoice')<a class="btn btn-sm btn-info" href="{{ route('admin.subscriptions.invoice', ['subscription' => $sub, 'clinic_id' => $sub->clinic_id]) }}" title="{{ __('subscriptions.show_invoice') }}" target="_blank" rel="noopener noreferrer">
                                                <i class="fa fa-print"></i>
                                            </a>@endadminRoute

                                            @adminRoute('admin.subscriptions.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.subscriptions.edit', ['subscription' => $sub, 'clinic_id' => $sub->clinic_id]) }}" title="{{ __('subscriptions.edit') }}">
                                                <i class="fa fa-edit"></i>
                                            </a>@endadminRoute

                                            @if(!$sub->isAddon())
                                                @adminRoute('admin.subscriptions.renew')
                                                    @if($sub->renewal_exists ?? false)
                                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="{{ __('subscriptions.renew_already_done') }}">
                                                            <i class="fa fa-check-circle"></i>
                                                        </button>
                                                    @elseif($sub->payment_status === 'paid')
                                                        <button type="button"
                                                            class="btn btn-sm btn-success open-renew-modal"
                                                            data-action="{{ route('admin.subscriptions.renew', ['subscription' => $sub, 'clinic_id' => $sub->clinic_id]) }}"
                                                            data-clinic-id="{{ $sub->clinic_id }}"
                                                            data-clinic="{{ $sub->clinic ? $sub->clinic->name : '' }}"
                                                            title="{{ __('subscriptions.renew') }}">
                                                            <i class="fa fa-refresh"></i>
                                                        </button>
                                                    @else
                                                        <button type="button" class="btn btn-sm btn-outline-warning" disabled title="{{ __('subscriptions.renew_requires_paid') }}">
                                                            <i class="fa fa-refresh"></i>
                                                        </button>
                                                    @endif
                                                @endadminRoute
                                            @endif

                                            @if(!empty($sub->paymob_transaction_id) && in_array($sub->payment_status, ['paid', 'partially_refunded'], true))
                                                @adminRoute('admin.subscriptions.refund')<form action="{{ route('admin.subscriptions.refund', ['subscription' => $sub, 'clinic_id' => $sub->clinic_id]) }}" method="POST" class="d-inline-block m-0" data-submit-once data-on-submit="return confirm('هل أنت متأكد من استرداد مبلغ هذه الفاتورة عبر بوابة Paymob للمنصة؟');">
                                                    @csrf
                                                    <input type="hidden" name="clinic_id" value="{{ $sub->clinic_id }}">
                                                    <input type="hidden" name="refund_reason" value="استرداد فاتورة اشتراك من لوحة تحكم المنصة">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('استرداد عبر Paymob') }}"><i class="fa fa-undo"></i></button>
                                                </form>@endadminRoute
                                            @endif

                                            @adminRoute('admin.subscriptions.destroy')<form action="{{ route('admin.subscriptions.destroy', ['subscription' => $sub, 'clinic_id' => $sub->clinic_id]) }}" method="POST" class="delete-form d-inline-block m-0">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="clinic_id" value="{{ $sub->clinic_id }}">
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('subscriptions.delete_invoice') }}"><i class="fa fa-trash"></i></button>
                                            </form>@endadminRoute
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="12" class="text-center text-muted p-4">{{ __('subscriptions.no_records') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="12" />
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    <div class="d-flex justify-content-center mt-3">
                        {{ $subscriptions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Renew Confirmation Bootstrap Modal -->
<div class="modal fade" id="renewConfirmModal" tabindex="-1" role="dialog" aria-labelledby="renewConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="renewConfirmModalLabel"><i class="fa fa-refresh mr-1 ml-1"></i> {{ __('subscriptions.renew_modal_title') }}</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
    <form id="renewModalForm" method="POST" action="" data-submit-once>
                @csrf
                <input type="hidden" name="clinic_id" id="renewModalClinicId" value="">
                <div class="modal-body py-4">
                    <div class="text-center mb-3">
                        <i class="fa fa-refresh fa-2x text-success mb-2"></i>
                        <h5 class="mb-1">{{ __('subscriptions.renew_modal_confirm') }} <span id="renewClinicName" class="text-primary font-weight-bold"></span></h5>
                        <small class="text-muted d-block">{{ __('subscriptions.renew_modal_note') }}</small>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold d-block">{{ __('subscriptions.renew_mode_label') }}</label>
                        <div class="custom-control custom-radio mb-2 p-2 border rounded">
                            <input type="radio" id="renewModeRequest" name="renewal_mode" value="request_renewal" class="custom-control-input renew-mode-radio" checked>
                            <label class="custom-control-label font-weight-bold" for="renewModeRequest">{{ __('subscriptions.renew_mode_request') }}</label>
                            <small class="form-text text-muted">{{ __('subscriptions.renew_mode_request_hint') }}</small>
                        </div>
                        <div class="custom-control custom-radio p-2 border rounded">
                            <input type="radio" id="renewModeManual" name="renewal_mode" value="manual_collection" class="custom-control-input renew-mode-radio">
                            <label class="custom-control-label font-weight-bold text-success" for="renewModeManual">{{ __('subscriptions.renew_mode_manual') }}</label>
                            <small class="form-text text-muted">{{ __('subscriptions.renew_mode_manual_hint') }}</small>
                        </div>
                    </div>

                    <div id="manualCollectionFields" class="border rounded p-3 bg-light d-none">
                        <div class="form-group">
                            <label for="paymentReferenceInput" class="font-weight-bold">{{ __('subscriptions.payment_reference_label') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="paymentReferenceInput" name="payment_reference" maxlength="120" placeholder="{{ __('subscriptions.payment_reference_placeholder') }}">
                        </div>
                        <div class="form-group">
                            <label for="collectionReasonInput" class="font-weight-bold">{{ __('subscriptions.collection_reason_label') }} <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm" id="collectionReasonInput" name="collection_reason" rows="2" maxlength="500" placeholder="{{ __('subscriptions.collection_reason_placeholder') }}"></textarea>
                        </div>
                        <div class="small text-muted">
                            <i class="fa fa-user-check"></i> {{ __('subscriptions.collected_by_actor_label') }}
                            <strong>{{ auth()->user()->name ?? '-' }} (#{{ auth()->id() }})</strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">{{ __('apps.cancel') }}</button>
                    <button type="submit" class="btn btn-success px-4" id="confirmRenewBtn"><i class="fa fa-check mr-1 ml-1"></i> {{ __('subscriptions.confirm_renew_btn') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        function toggleManualCollectionFields() {
            var isManual = $('#renewModeManual').is(':checked');
            $('#manualCollectionFields').toggleClass('d-none', !isManual);
            $('#paymentReferenceInput').prop('required', isManual);
            $('#collectionReasonInput').prop('required', isManual);
        }

        $('.open-renew-modal').on('click', function() {
            var actionUrl = $(this).data('action');
            var clinicId = $(this).data('clinic-id');
            var clinicName = $(this).data('clinic');

            $('#renewModalForm').attr('action', actionUrl);
            $('#renewModalClinicId').val(clinicId);
            $('#renewClinicName').text(clinicName);
            $('#renewModeRequest').prop('checked', true);
            $('#paymentReferenceInput').val('');
            $('#collectionReasonInput').val('');
            $('#confirmRenewBtn').prop('disabled', false);
            toggleManualCollectionFields();
            $('#renewConfirmModal').modal('show');
        });

        $('.renew-mode-radio').on('change', toggleManualCollectionFields);

        $('#renewModalForm').on('submit', function() {
            $('#confirmRenewBtn').prop('disabled', true);
        });

        $('.status-select').each(function() { $(this).data('previous-value', $(this).val()); });
        $('.status-select').on('change', function() {
            var status = $(this).val();
            var subscriptionId = $(this).data('id');
            var clinicId = $(this).data('clinic-id');
            var url = "{{ route('admin.subscriptions.update-status', ':id') }}".replace(':id', subscriptionId);
            var selectObj = $(this);
            var previousValue = selectObj.data('previous-value');
            selectObj.prop('disabled', true);

            $.ajax({
                type: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    clinic_id: clinicId,
                    payment_status: status
                },
                success: function(data) {
                    if (data.success) {
                        selectObj.data('previous-value', status);
                        if (typeof toastr !== "undefined") {
                            toastr.success(data.message);
                        }
                        selectObj.removeClass('border-success text-success font-weight-bold border-warning text-warning border-danger text-danger');
                        if (status === 'paid') {
                            selectObj.addClass('border-success text-success font-weight-bold');
                        } else if (status === 'pending') {
                            selectObj.addClass('border-warning text-warning');
                        } else {
                            selectObj.addClass('border-danger text-danger');
                        }
                    } else {
                        selectObj.val(previousValue);
                    }
                },
                error: function(xhr) {
                    selectObj.val(previousValue);
                    var errorMsg = xhr.responseJSON ? xhr.responseJSON.message : "{{ __('subscriptions.update_status_error') }}";
                    if (typeof toastr !== "undefined") {
                        toastr.error(errorMsg);
                    }
                },
                complete: function() { selectObj.prop('disabled', false); }
            });
        });
    });
</script>
@endpush
