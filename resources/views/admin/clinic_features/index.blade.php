@extends('layouts.admin.app')

@section('title')
{{ __('features.clinic_feature_flags') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-flag text-primary"></i> {{ __('features.clinic_feature_flags') }}</h1>
            <p class="text-muted mb-0">{{ __('features.clinic_features_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('features.clinic_feature_flags') }}</a></li>
        </ul>
    </div>

    <!-- Filters & Action Bar -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-secondary"><i class="fa fa-filter"></i> {{ __('clinics.clinic_features_filter_title') }}</h5>
                    @adminRoute('admin.clinic-features.toggle')<button type="button" class="btn btn-primary" data-toggle="modal" data-target="#editFeatureFlagModal">
                        <i class="fa fa-plus-circle"></i> {{ __('clinics.btn_add_clinic_addon') }}
                    </button>@endadminRoute
                </div>

                @adminRoute('admin.clinic-features.index')<form method="GET" action="{{ route('admin.clinic-features.index') }}" class="row">
                    <div class="col-md-3 form-group">
                        <label><strong>{{ __('features.clinic') }}</strong></label>
                        <select name="clinic_id" class="form-control" id="filter_clinic_id">
                            <option value="">{{ __('features.select_clinic') }}</option>
                            @foreach($clinics as $c)
                                <option value="{{ $c->id }}" {{ isset($filters['clinic_id']) && $filters['clinic_id'] == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->doctor_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 form-group">
                        <label><strong>{{ __('features.feature') }}</strong></label>
                        <select name="feature_id" class="form-control">
                            <option value="">{{ __('features.select_feature') }}</option>
                            @foreach($features as $f)
                                <option value="{{ $f->id }}" {{ isset($filters['feature_id']) && $filters['feature_id'] == $f->id ? 'selected' : '' }}>
                                    {{ $f->name }} ({{ $f->key }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('clinics.clinic_feature_status') }}</strong></label>
                        <select name="is_enabled" class="form-control">
                            <option value="">{{ __('features.all') }}</option>
                            <option value="1" {{ isset($filters['is_enabled']) && $filters['is_enabled'] === '1' ? 'selected' : '' }}>{{ __('clinics.feature_enabled_flag') }}</option>
                            <option value="0" {{ isset($filters['is_enabled']) && $filters['is_enabled'] === '0' ? 'selected' : '' }}>{{ __('clinics.feature_disabled_flag') }}</option>
                        </select>
                    </div>

                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('features.search') }}</strong></label>
                        <input type="text" name="search" class="form-control" placeholder="{{ __('clinics.clinic_features_search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">
                    </div>

                    <div class="col-md-2 form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-search"></i> {{ __('clinics.btn_filter') }}</button>
                        @if(!empty($filters))
                            @adminRoute('admin.clinic-features.index')<a href="{{ route('admin.clinic-features.index') }}" data-admin-skeleton-trigger class="btn btn-secondary ml-1" title="{{ __('clinics.btn_reset') }}"><i class="fa fa-undo"></i></a>@endadminRoute
                        @endif
                    </div>
                </form>@endadminRoute
            </div>
        </div>
    </div>

    <!-- If Specific Clinic Selected: Display Feature Matrix Card -->
    @if($selectedClinic && !empty($clinicMatrix))
    <div class="row">
        <div class="col-md-12">
            <div class="tile border-left border-primary">
                <h4 class="tile-title text-primary"><i class="fa fa-hospital-o"></i> {{ __('clinics.clinic_features_matrix_title') }}{{ $selectedClinic->name }} ({{ $selectedClinic->doctor_name }})</h4>
                <p class="text-muted small">{{ __('clinics.clinic_features_matrix_desc') }}</p>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('clinics.col_feature_name') }}</th>
                                <th>{{ __('clinics.col_pricing_type') }}</th>
                                <th>{{ __('clinics.col_catalog_price') }}</th>
                                <th>{{ __('clinics.col_clinic_price') }}</th>
                                <th>{{ __('clinics.col_catalog_status') }}</th>
                                <th>{{ __('clinics.col_activation_status') }}</th>
                                <th>{{ __('clinics.col_notes') }}</th>
                                <th>{{ __('clinics.col_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($clinicMatrix as $index => $item)
                            <tr class="{{ !$item['is_system_active'] ? 'bg-light text-muted' : ($item['is_enabled'] ? 'table-success-light' : '') }}">
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <strong>{{ $item['feature_name'] }}</strong>
                                    <br><small class="text-muted"><code>{{ $item['feature_key'] }}</code></small>
                                </td>
                                <td>
                                    <span class="badge badge-info">{{ $item['price_type'] === 'yearly' ? __('packages.yearly') : ($item['price_type'] === 'one_time' ? __('features.one_time') : __('packages.monthly')) }}</span>
                                </td>
                                <td>{{ number_format($item['default_price'], 2) }} {{ __('clinics.egp') }}</td>
                                <td>
                                    <strong>{{ number_format($item['clinic_price'], 2) }} {{ __('clinics.egp') }}</strong>
                                    @if($item['is_custom_price'])
                                        <span class="badge badge-warning" title="{{ __('clinics.custom_price_tooltip') }}">{{ __('clinics.custom_price_badge') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item['is_system_active'])
                                        <span class="badge badge-success"><i class="fa fa-check-circle"></i> {{ __('clinics.available_in_catalog') }}</span>
                                    @else
                                        <span class="badge badge-danger" title="{{ __('features.system_disabled_notice') }}"><i class="fa fa-ban"></i> {{ __('clinics.disabled_in_system') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if(!$item['is_system_active'])
                                        <span class="badge badge-secondary" title="{{ __('features.system_disabled_notice') }}"><i class="fa fa-lock"></i> {{ __('clinics.locked_in_system') }}</span>
                                    @else
                                        <div class="custom-control custom-switch">
                                            @adminRoute('admin.clinic-features.toggle')<input type="checkbox" class="custom-control-input quick-matrix-toggle" id="matrixSwitch-{{ $item['feature_id'] }}" data-clinic-id="{{ $selectedClinic->id }}" data-feature-id="{{ $item['feature_id'] }}" data-feature-name="{{ $item['feature_name'] }}" data-clinic-price="{{ $item['clinic_price'] }}" data-notes="{{ $item['notes'] }}" {{ $item['is_enabled'] ? 'checked' : '' }}>@endadminRoute
                                            <label class="custom-control-label font-weight-bold {{ $item['is_enabled'] ? 'text-success' : 'text-danger' }}" for="matrixSwitch-{{ $item['feature_id'] }}">
                                                {{ $item['is_enabled'] ? __('clinics.feature_enabled_flag') : __('clinics.feature_disabled_flag') }}
                                            </label>
                                        </div>
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ $item['notes'] ?: '-' }}</small></td>
                                <td>
                                    @adminRoute('admin.clinic-features.toggle')<button type="button" class="btn btn-sm btn-outline-primary edit-matrix-btn" data-clinic-id="{{ $selectedClinic->id }}" data-feature-id="{{ $item['feature_id'] }}" data-is-enabled="{{ $item['is_enabled'] ? 1 : 0 }}" data-price="{{ $item['clinic_price'] }}" data-notes="{{ $item['notes'] }}" title="{{ __('clinics.edit_matrix_tooltip') }}">
                                        <i class="fa fa-edit"></i>
                                    </button>@endadminRoute
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <x-admin.table-skeleton :rows="6" :cols="9" />
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Main Table View: All Clinic Feature Flags Records -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-list"></i> {{ __('clinics.clinic_feature_flags') }}</h3>
                <div class="tile-body">
                    @if($clinicFeatures->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('features.clinic') }}</th>
                                    <th>{{ __('clinics.doctor_owner') }}</th>
                                    <th>{{ __('features.feature') }}</th>
                                    <th>{{ __('clinics.status_catalog') }}</th>
                                    <th>{{ __('clinics.col_activation_status') }}</th>
                                    <th>{{ __('clinics.registered_price') }}</th>
                                    <th>{{ __('clinics.update_date') }}</th>
                                    <th>{{ __('features.notes') }}</th>
                                    <th>{{ __('features.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($clinicFeatures as $index => $cf)
                                <tr>
                                    <td>{{ $clinicFeatures->firstItem() + $index }}</td>
                                    <td>
                                        @if($cf->clinic)
                                            @adminRoute('admin.clinic-features.index')<a href="{{ route('admin.clinic-features.index', ['clinic_id' => $cf->clinic->id]) }}" class="font-weight-bold text-primary">
                                                <i class="fa fa-hospital-o"></i> {{ $cf->clinic->name }}
                                            </a>@endadminRoute
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $cf->clinic ? $cf->clinic->doctor_name : '-' }}</td>
                                    <td>
                                        <strong>{{ $cf->feature ? $cf->feature->name : '-' }}</strong>
                                        <br><small class="text-muted"><code>{{ $cf->feature ? $cf->feature->key : '' }}</code></small>
                                    </td>
                                    <td>
                                        @if($cf->feature && $cf->feature->is_active)
                                            <span class="badge badge-success">{{ __('clinics.available') }}</span>
                                        @else
                                            <span class="badge badge-danger">{{ __('clinics.disabled_in_catalog') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($cf->feature && !$cf->feature->is_active)
                                            <span class="badge badge-secondary" title="{{ __('features.system_disabled_notice') }}"><i class="fa fa-lock"></i> {{ __('clinics.locked_in_catalog') }}</span>
                                        @else
                                            <div class="custom-control custom-switch">
                                                @adminRoute('admin.clinic-features.toggle')<input type="checkbox" class="custom-control-input quick-table-toggle" id="tableSwitch-{{ $cf->id }}" data-clinic-id="{{ $cf->clinic_id }}" data-feature-id="{{ $cf->feature_id }}" data-feature-name="{{ $cf->feature ? $cf->feature->name : '' }}" data-clinic-price="{{ $cf->price }}" data-notes="{{ $cf->notes }}" {{ $cf->is_enabled ? 'checked' : '' }}>@endadminRoute
                                                <label class="custom-control-label font-weight-bold {{ $cf->is_enabled ? 'text-success' : 'text-danger' }}" for="tableSwitch-{{ $cf->id }}">
                                                    {{ $cf->is_enabled ? __('features.enabled') : __('features.disabled') }}
                                                </label>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <strong>{{ number_format($cf->price, 2) }} {{ __('clinics.egp') }}</strong>
                                        @if($cf->feature && (float)$cf->price !== (float)$cf->feature->price)
                                            <span class="badge badge-warning" title="{{ __('clinics.custom_price_tooltip') }}">{{ __('clinics.custom_price_flag') }}</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $cf->updated_at ? $cf->updated_at->format('Y-m-d H:i') : '-' }}</small></td>
                                    <td><small class="text-muted">{{ $cf->notes ?: '-' }}</small></td>
                                    <td>
                                        @adminRoute('admin.clinic-features.toggle')<button type="button" class="btn btn-sm btn-primary edit-matrix-btn" data-clinic-id="{{ $cf->clinic_id }}" data-feature-id="{{ $cf->feature_id }}" data-is-enabled="{{ $cf->is_enabled ? 1 : 0 }}" data-price="{{ $cf->price }}" data-notes="{{ $cf->notes }}" title="{{ __('clinics.edit_flag_tooltip') }}">
                                            <i class="fa fa-edit"></i>
                                        </button>@endadminRoute
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="10" />
                        </table>
                    </div>
                    <div class="d-flex justify-content-center">
                        {{ $clinicFeatures->links() }}
                    </div>
                    @else
                    <div class="alert alert-info text-center py-4 mb-0">
                        <i class="fa fa-info-circle fa-2x mb-2 d-block"></i>
                        {{ __('clinics.no_clinic_features') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

<!-- Edit Feature Flag Modal -->
<div class="modal fade" id="editFeatureFlagModal" tabindex="-1" role="dialog" aria-labelledby="editFeatureFlagModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            @adminRoute('admin.clinic-features.toggle')<form action="{{ route('admin.clinic-features.toggle') }}" method="POST" id="editFeatureFlagForm" data-submit-once>
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="editFeatureFlagModalLabel"><i class="fa fa-flag mr-1 ml-1"></i> {{ __('clinics.modal_add_addon_title') }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body py-4">
                    <div class="form-group">
                        <label for="modal_clinic_id" class="control-label"><strong>{{ __('features.clinic') }} <span class="text-danger">*</span></strong></label>
                        <select name="clinic_id" id="modal_clinic_id" class="form-control" required>
                            <option value="">-- {{ __('features.select_clinic') }} --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="modal_feature_id" class="control-label"><strong>{{ __('features.feature') }} <span class="text-danger">*</span></strong></label>
                        <select name="feature_id" id="modal_feature_id" class="form-control" required>
                            <option value="">-- {{ __('features.select_feature') }} --</option>
                            @foreach($features as $f)
                                <option value="{{ $f->id }}" data-price="{{ $f->price }}" data-active="{{ $f->is_active ? 1 : 0 }}">
                                    {{ $f->name }} ({{ number_format($f->price, 2) }} {{ __('clinics.egp') }}) {{ !$f->is_active ? '[' . __('clinics.disabled_in_system') . ']' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="modal_is_enabled" class="control-label"><strong>{{ __('clinics.modal_activation_status') }} <span class="text-danger">*</span></strong></label>
                        <select name="is_enabled" id="modal_is_enabled" class="form-control" required>
                            <option value="1">{{ __('clinics.modal_status_enabled') }}</option>
                            <option value="0">{{ __('clinics.modal_status_disabled') }}</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="modal_price" class="control-label"><strong>{{ __('clinics.modal_custom_price') }} <small class="text-muted">{{ __('clinics.modal_custom_price_desc') }}</small></strong></label>
                        <input type="number" step="0.01" min="0" name="price" id="modal_price" class="form-control" placeholder="{{ __('clinics.modal_custom_price_placeholder') }}">
                    </div>

                    <div class="form-group">
                        <label for="modal_notes" class="control-label"><strong>{{ __('features.notes') }} <span class="text-danger notes-asterisk d-none">*</span> <small class="text-muted">{{ __('clinics.modal_notes_required') }}</small></strong></label>
                        <textarea name="notes" id="modal_notes" class="form-control" rows="3" placeholder="{{ __('clinics.modal_notes_placeholder') }}"></textarea>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">{{ __('clinics.modal_cancel') }}</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fa fa-save mr-1 ml-1"></i> {{ __('clinics.modal_save') }}</button>
                </div>
            </form>@endadminRoute
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        var $modalClinic = $('#modal_clinic_id');
        var $filterClinic = $('#filter_clinic_id');
        if ($modalClinic.length && $filterClinic.length && $modalClinic.find('option').length <= 1) {
            $filterClinic.find('option').each(function() {
                if ($(this).val() !== '') {
                    $modalClinic.append($(this).clone().prop('selected', false));
                }
            });
        }

        function updateNotesRequiredState() {
            var isEnabled = $('#modal_is_enabled').val();
            if (isEnabled == '0') {
                $('.notes-asterisk').removeClass('d-none');
                $('#modal_notes').attr('required', true);
            } else {
                $('.notes-asterisk').addClass('d-none');
                $('#modal_notes').removeAttr('required');
            }
        }

        $('#editFeatureFlagModal').on('hidden.bs.modal', function() {
            var form = document.getElementById('editFeatureFlagForm');
            if (!form) return;
            form.reset();
            $('#modal_is_enabled option[value="1"]').prop('disabled', false);
            $('#modal_price').attr('placeholder', @json(__('clinics.modal_custom_price_placeholder')));
            updateNotesRequiredState();
        });

        $('#modal_is_enabled').on('change', function() {
            updateNotesRequiredState();
        });

        // When feature is selected in modal, auto fill default price placeholder if empty
        $('#modal_feature_id').on('change', function() {
            var selectedOpt = $(this).find('option:selected');
            var defaultPrice = selectedOpt.data('price');
            var isSystemActive = selectedOpt.data('active');

            if (isSystemActive == 0) {
                $('#modal_is_enabled').val(0);
                $('#modal_is_enabled option[value="1"]').prop('disabled', true);
                if (typeof toastr !== "undefined") {
                    toastr.warning("{{ __('clinics.alert_disabled_system') }}");
                }
            } else {
                $('#modal_is_enabled option[value="1"]').prop('disabled', false);
            }

            updateNotesRequiredState();

            if (defaultPrice !== undefined && defaultPrice !== null && defaultPrice !== '') {
                var priceNum = parseFloat(defaultPrice);
                if (!isNaN(priceNum)) {
                    $('#modal_price').attr('placeholder', priceNum.toFixed(2));
                }
            }
        });

        // Open edit modal pre-filled
        $(document).on('click', '.edit-matrix-btn', function() {
            var clinicId = $(this).data('clinic-id');
            var featureId = $(this).data('feature-id');
            var isEnabled = $(this).data('is-enabled');
            var price = $(this).data('price');
            var notes = $(this).data('notes');

            $('#modal_clinic_id').val(clinicId);
            $('#modal_is_enabled').val(isEnabled);
            $('#modal_price').val(price);
            $('#modal_notes').val(notes);
            $('#modal_feature_id').val(featureId).trigger('change');

            updateNotesRequiredState();

            $('#editFeatureFlagModal').modal('show');
        });

        // Toggle Switch handlers via AJAX
        $(document).on('change', '.quick-matrix-toggle, .quick-table-toggle', function() {
            var checkbox = $(this);
            var clinicId = checkbox.data('clinic-id');
            var featureId = checkbox.data('feature-id');
            var isChecked = checkbox.is(':checked') ? 1 : 0;
            var clinicPrice = checkbox.data('clinic-price');
            var notes = checkbox.data('notes');

            // If disabling, prompt for a reason/notes
            if (isChecked === 0) {
                var reason = prompt("{{ __('clinics.prompt_disable_reason') }}");
                if (reason === null) {
                    checkbox.prop('checked', true);
                    return;
                }
                reason = reason.trim();
                if (reason === "") {
                    alert("{{ __('clinics.alert_disable_reason_required') }}");
                    checkbox.prop('checked', true);
                    return;
                }
                notes = reason;
            }

            checkbox.prop('disabled', true);

            $.ajax({
                type: "POST",
                url: "{{ route('admin.clinic-features.toggle') }}",
                data: {
                    _token: "{{ csrf_token() }}",
                    clinic_id: clinicId,
                    feature_id: featureId,
                    is_enabled: isChecked,
                    price: clinicPrice,
                    notes: notes
                },
                success: function(res) {
                    if (res.success) {
                        if (typeof toastr !== "undefined") {
                            toastr.success(res.message);
                        }
                        // Update the notes data attribute for subsequent toggles
                        checkbox.data('notes', notes);
                    } else {
                        checkbox.prop('checked', !isChecked);
                    }
                },
                error: function(xhr) {
                    // Revert checkbox state if error
                    checkbox.prop('checked', !isChecked);
                    var errorMsg = "{{ __('clinics.alert_error_change') }}";
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        var firstErrKey = Object.keys(xhr.responseJSON.errors)[0];
                        errorMsg = xhr.responseJSON.errors[firstErrKey][0];
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (typeof toastr !== "undefined") {
                        toastr.error(errorMsg);
                    }
                },
                complete: function() { checkbox.prop('disabled', false); }
            });
        });
    });
</script>
@endpush
