@extends('layouts.admin.app')

@section('title')
{{ __('features.clinic_feature_flags') }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-flag text-primary"></i> {{ __('features.clinic_feature_flags') }}</h1>
            <p class="text-muted mb-0">{{ __('features.clinic_features_desc') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item active"><a href="#">{{ __('features.clinic_feature_flags') }}</a></li>
        </ul>
    </div>

    <!-- Filters & Action Bar -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-secondary"><i class="fa fa-filter"></i> الفلترة والتحكم في ميزات العيادات</h5>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#editFeatureFlagModal">
                        <i class="fa fa-plus-circle"></i> تفعيل / تعديل ميزة لعيادة (Add-on)
                    </button>
                </div>

                <form method="GET" action="{{ route('admin.clinic-features.index') }}" class="row">
                    <div class="col-md-3 form-group">
                        <label><strong>{{ __('features.clinic') }}</strong></label>
                        <select name="clinic_id" class="form-control select2" id="filter_clinic_id">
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
                        <select name="feature_id" class="form-control select2">
                            <option value="">{{ __('features.select_feature') }}</option>
                            @foreach($features as $f)
                                <option value="{{ $f->id }}" {{ isset($filters['feature_id']) && $filters['feature_id'] == $f->id ? 'selected' : '' }}>
                                    {{ $f->name }} ({{ $f->key }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 form-group">
                        <label><strong>حالة الميزة بالعيادة</strong></label>
                        <select name="is_enabled" class="form-control">
                            <option value="">{{ __('features.all') }}</option>
                            <option value="1" {{ isset($filters['is_enabled']) && $filters['is_enabled'] === '1' ? 'selected' : '' }}>مفعّلة (Enabled)</option>
                            <option value="0" {{ isset($filters['is_enabled']) && $filters['is_enabled'] === '0' ? 'selected' : '' }}>معطّلة (Disabled)</option>
                        </select>
                    </div>

                    <div class="col-md-2 form-group">
                        <label><strong>{{ __('features.search') }}</strong></label>
                        <input type="text" name="search" class="form-control" placeholder="اسم العيادة أو الميزة..." value="{{ $filters['search'] ?? '' }}">
                    </div>

                    <div class="col-md-2 form-group d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-search"></i> تصفية</button>
                        @if(!empty($filters))
                            <a href="{{ route('admin.clinic-features.index') }}" class="btn btn-secondary ml-1" title="إلغاء الفلترة"><i class="fa fa-undo"></i></a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- If Specific Clinic Selected: Display Feature Matrix Card -->
    @if($selectedClinic && !empty($clinicMatrix))
    <div class="row">
        <div class="col-md-12">
            <div class="tile border-left border-primary">
                <h4 class="tile-title text-primary"><i class="fa fa-hospital-o"></i> ميزات العيادة: {{ $selectedClinic->name }} ({{ $selectedClinic->doctor_name }})</h4>
                <p class="text-muted small">مصفوفة تحكم شاملة في كافة ميزات كتالوج النظام المتاحة لهذه العيادة</p>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>اسم الميزة (Feature Key)</th>
                                <th>نوع التسعير</th>
                                <th>سعر الكتالوج الأصلي</th>
                                <th>السعر المسجل للعيادة</th>
                                <th>حالة النظام الكتالوج</th>
                                <th>حالة تفعيل العيادة (Feature Flag)</th>
                                <th>الملاحظات / سبب التعطيل</th>
                                <th>إجراءات</th>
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
                                    <span class="badge badge-info">{{ $item['price_type'] === 'yearly' ? 'سنوي' : ($item['price_type'] === 'one_time' ? 'دفعة واحدة' : 'شهري') }}</span>
                                </td>
                                <td>{{ number_format($item['default_price'], 2) }} ج.م</td>
                                <td>
                                    <strong>{{ number_format($item['clinic_price'], 2) }} ج.م</strong>
                                    @if($item['is_custom_price'])
                                        <span class="badge badge-warning" title="سعر مخصص للعيادة">سعر مخصص</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item['is_system_active'])
                                        <span class="badge badge-success"><i class="fa fa-check-circle"></i> متاحة بالكتالوج</span>
                                    @else
                                        <span class="badge badge-danger" title="معطلة على مستوى الكتالوج العام"><i class="fa fa-ban"></i> معطلة بالنظام</span>
                                    @endif
                                </td>
                                <td>
                                    @if(!$item['is_system_active'])
                                        <span class="badge badge-secondary" title="لا يمكن تفعيلها لأنها معطلة بالنظام"><i class="fa fa-lock"></i> مقفلة بالنظام</span>
                                    @else
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input quick-matrix-toggle" id="matrixSwitch-{{ $item['feature_id'] }}" data-clinic-id="{{ $selectedClinic->id }}" data-feature-id="{{ $item['feature_id'] }}" data-feature-name="{{ $item['feature_name'] }}" data-clinic-price="{{ $item['clinic_price'] }}" data-notes="{{ $item['notes'] }}" {{ $item['is_enabled'] ? 'checked' : '' }}>
                                            <label class="custom-control-label font-weight-bold {{ $item['is_enabled'] ? 'text-success' : 'text-danger' }}" for="matrixSwitch-{{ $item['feature_id'] }}">
                                                {{ $item['is_enabled'] ? 'مفعّلة (On)' : 'معطّلة (Off)' }}
                                            </label>
                                        </div>
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ $item['notes'] ?: '-' }}</small></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary edit-matrix-btn" data-clinic-id="{{ $selectedClinic->id }}" data-feature-id="{{ $item['feature_id'] }}" data-is-enabled="{{ $item['is_enabled'] ? 1 : 0 }}" data-price="{{ $item['clinic_price'] }}" data-notes="{{ $item['notes'] }}" title="تعديل السعر والملاحظات">
                                        <i class="fa fa-edit"></i> تعديل
                                    </button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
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
                <h3 class="tile-title"><i class="fa fa-list"></i> قائمة Feature Flags المسجلة للعيادات</h3>
                <div class="tile-body">
                    @if($clinicFeatures->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('features.clinic') }}</th>
                                    <th>الطبيب المالك</th>
                                    <th>{{ __('features.feature') }}</th>
                                    <th>حالة النظام (1.1.2)</th>
                                    <th>حالة تفعيل العيادة (Feature Flag)</th>
                                    <th>السعر المسجل</th>
                                    <th>تاريخ التحديث</th>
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
                                            <a href="{{ route('admin.clinic-features.index', ['clinic_id' => $cf->clinic->id]) }}" class="font-weight-bold text-primary">
                                                <i class="fa fa-hospital-o"></i> {{ $cf->clinic->name }}
                                            </a>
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
                                            <span class="badge badge-success">متاحة</span>
                                        @else
                                            <span class="badge badge-danger">معطلة بالكتالوج</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($cf->feature && !$cf->feature->is_active)
                                            <span class="badge badge-secondary" title="معطلة بالنظام"><i class="fa fa-lock"></i> مقفلة بالنظام</span>
                                        @else
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input quick-table-toggle" id="tableSwitch-{{ $cf->id }}" data-clinic-id="{{ $cf->clinic_id }}" data-feature-id="{{ $cf->feature_id }}" data-feature-name="{{ $cf->feature ? $cf->feature->name : '' }}" data-clinic-price="{{ $cf->price }}" data-notes="{{ $cf->notes }}" {{ $cf->is_enabled ? 'checked' : '' }}>
                                                <label class="custom-control-label font-weight-bold {{ $cf->is_enabled ? 'text-success' : 'text-danger' }}" for="tableSwitch-{{ $cf->id }}">
                                                    {{ $cf->is_enabled ? 'مفعّلة' : 'معطّلة' }}
                                                </label>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <strong>{{ number_format($cf->price, 2) }} ج.م</strong>
                                        @if($cf->feature && (float)$cf->price !== (float)$cf->feature->price)
                                            <span class="badge badge-warning" title="سعر مخصص">خاص</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $cf->updated_at ? $cf->updated_at->format('Y-m-d H:i') : '-' }}</small></td>
                                    <td><small class="text-muted">{{ $cf->notes ?: '-' }}</small></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-primary edit-matrix-btn" data-clinic-id="{{ $cf->clinic_id }}" data-feature-id="{{ $cf->feature_id }}" data-is-enabled="{{ $cf->is_enabled ? 1 : 0 }}" data-price="{{ $cf->price }}" data-notes="{{ $cf->notes }}" title="تعديل الحالة أو السعر">
                                            <i class="fa fa-edit"></i> تعديل
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-center">
                        {{ $clinicFeatures->links() }}
                    </div>
                    @else
                    <div class="alert alert-info text-center py-4 mb-0">
                        <i class="fa fa-info-circle fa-2x mb-2 d-block"></i>
                        لا توجد سجلات ميزات مسجلة مطابقة للبحث حالياً.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Edit Feature Flag Modal -->
<div class="modal fade" id="editFeatureFlagModal" tabindex="-1" role="dialog" aria-labelledby="editFeatureFlagModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.clinic-features.toggle') }}" method="POST" id="editFeatureFlagForm">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="editFeatureFlagModalLabel"><i class="fa fa-flag mr-1 ml-1"></i> تفعيل / تعديل ميزة لعيادة (Add-on)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body py-4">
                    <div class="form-group">
                        <label for="modal_clinic_id" class="control-label"><strong>{{ __('features.clinic') }} <span class="text-danger">*</span></strong></label>
                        <select name="clinic_id" id="modal_clinic_id" class="form-control" required>
                            <option value="">-- {{ __('features.select_clinic') }} --</option>
                            @foreach($clinics as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->doctor_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="modal_feature_id" class="control-label"><strong>{{ __('features.feature') }} <span class="text-danger">*</span></strong></label>
                        <select name="feature_id" id="modal_feature_id" class="form-control" required>
                            <option value="">-- {{ __('features.select_feature') }} --</option>
                            @foreach($features as $f)
                                <option value="{{ $f->id }}" data-price="{{ $f->price }}" data-active="{{ $f->is_active ? 1 : 0 }}">
                                    {{ $f->name }} ({{ number_format($f->price, 2) }} ج.م) {{ !$f->is_active ? '[معطلة بالنظام]' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="modal_is_enabled" class="control-label"><strong>حالة تفعيل الميزة <span class="text-danger">*</span></strong></label>
                        <select name="is_enabled" id="modal_is_enabled" class="form-control" required>
                            <option value="1">مفعّلة (Enabled / Add-on)</option>
                            <option value="0">معطّلة (Disabled)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="modal_price" class="control-label"><strong>سعر مخصص للعيادة (ج.م) <small class="text-muted">(اختياري - اتركه فارغاً لاستخدام سعر الكتالوج الافتراضي)</small></strong></label>
                        <input type="number" step="0.01" min="0" name="price" id="modal_price" class="form-control" placeholder="السعر الافتراضي بالكتالوج">
                    </div>

                    <div class="form-group">
                        <label for="modal_notes" class="control-label"><strong>{{ __('features.notes') }} <span class="text-danger">*</span> <small class="text-muted">(إجباري في حالة تعطيل الميزة)</small></strong></label>
                        <textarea name="notes" id="modal_notes" class="form-control" rows="3" placeholder="مثال: طلب الدكتور إضافة الميزة كـ Addon مدفوع / تعطيل مؤقت لمشكلة تقنية..."></textarea>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fa fa-save mr-1 ml-1"></i> حفظ التغييرات</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {

        // When feature is selected in modal, auto fill default price placeholder if empty
        $('#modal_feature_id').on('change', function() {
            var selectedOpt = $(this).find('option:selected');
            var defaultPrice = selectedOpt.data('price');
            var isSystemActive = selectedOpt.data('active');

            if (isSystemActive == 0) {
                $('#modal_is_enabled').val(0).prop('disabled', true);
                if (typeof toastr !== "undefined") {
                    toastr.warning("تنبيه: هذه الميزة معطلة على مستوى النظام بالكامل في الكتالوج (1.1.2) ولا يمكن تفعيلها.");
                }
            } else {
                $('#modal_is_enabled').prop('disabled', false);
            }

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
                var reason = prompt("يرجى إدخال سبب تعطيل هذه الميزة للعيادة (إجباري):");
                if (reason === null) {
                    checkbox.prop('checked', true);
                    return;
                }
                reason = reason.trim();
                if (reason === "") {
                    alert("يجب إدخال سبب تعطيل الميزة للعيادة.");
                    checkbox.prop('checked', true);
                    return;
                }
                notes = reason;
            }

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
                    }
                },
                error: function(xhr) {
                    // Revert checkbox state if error
                    checkbox.prop('checked', !isChecked);
                    var errorMsg = "حدث خطأ أثناء تغيير حالة الميزة.";
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        var firstErrKey = Object.keys(xhr.responseJSON.errors)[0];
                        errorMsg = xhr.responseJSON.errors[firstErrKey][0];
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (typeof toastr !== "undefined") {
                        toastr.error(errorMsg);
                    }
                }
            });
        });
    });
</script>
@endpush
