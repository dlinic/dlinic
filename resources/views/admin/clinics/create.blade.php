@extends('layouts.admin.app')

@section('title')
{{ __('clinics.create_new') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-hospital-o"></i> {{ __('clinics.clinics') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.clinics.index')<a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('clinics.create_new') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('clinics.create_new') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.clinics.store')<form action="{{ route('admin.clinics.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- Section 1: Doctor Owner Information -->
                        <h4 class="text-primary mb-3"><i class="fa fa-user-md"></i> {{ __('clinics.doctor_owner_info') }}</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="doctor_name" class="control-label"><strong>{{ __('clinics.doctor_name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('doctor_name') is-invalid @enderror" id="doctor_name" name="doctor_name" type="text" placeholder="{{ __('clinics.doctor_name_placeholder') }}" value="{{ old('doctor_name') }}" required>
                                @error('doctor_name')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="doctor_name_en" class="control-label"><strong>{{ __('clinics.doctor_name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('doctor_name_en') is-invalid @enderror" id="doctor_name_en" name="doctor_name_en" type="text" dir="ltr" value="{{ old('doctor_name_en') }}" placeholder="Dr. English Name">
                                @error('doctor_name_en')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="doctor_phone" class="control-label"><strong>{{ __('clinics.doctor_phone') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('doctor_phone') is-invalid @enderror" id="doctor_phone" name="doctor_phone" type="text" placeholder="01012345678" value="{{ old('doctor_phone') }}" required>
                                @error('doctor_phone')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="doctor_email" class="control-label"><strong>{{ __('clinics.doctor_email') }}</strong></label>
                                <input class="form-control @error('doctor_email') is-invalid @enderror" id="doctor_email" name="doctor_email" type="email" placeholder="doctor@example.com" value="{{ old('doctor_email') }}">
                                @error('doctor_email')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <!-- Section 1.1: Doctor Practice License & Facility KYC -->
                        <h5 class="text-secondary mt-2 mb-3"><i class="fa fa-id-card"></i> {{ __('clinics.kyc_section_title') }}</h5>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="medical_syndicate_number" class="control-label"><strong>{{ __('clinics.syndicate_number_label') }}</strong></label>
                                <input class="form-control @error('medical_syndicate_number') is-invalid @enderror" id="medical_syndicate_number" name="medical_syndicate_number" type="text" placeholder="{{ __('clinics.syndicate_number_placeholder') }}" value="{{ old('medical_syndicate_number') }}">
                                @error('medical_syndicate_number')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="medical_license_number" class="control-label"><strong>{{ __('clinics.license_number_label') }}</strong></label>
                                <input class="form-control @error('medical_license_number') is-invalid @enderror" id="medical_license_number" name="medical_license_number" type="text" placeholder="{{ __('clinics.license_number_placeholder') }}" value="{{ old('medical_license_number') }}">
                                @error('medical_license_number')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="kyc_status" class="control-label"><strong>{{ __('clinics.kyc_initial_status_label') }}</strong></label>
                                <select class="form-control @error('kyc_status') is-invalid @enderror" id="kyc_status" name="kyc_status">
                                    <option value="pending" {{ old('kyc_status', 'pending') === 'pending' ? 'selected' : '' }}>{{ __('clinics.kyc_pending_option') }}</option>
                                    @adminRoute('admin.doctor-kyc.approve')
                                    <option value="approved" {{ old('kyc_status') === 'approved' ? 'selected' : '' }}>{{ __('clinics.kyc_approved_option') }}</option>
                                    @endadminRoute
                                </select>
                                <small class="text-muted">{{ __('clinics.kyc_pending_note') }}</small>
                                @error('kyc_status')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="syndicate_card" class="control-label"><strong>{{ __('clinics.syndicate_card_label') }}</strong></label>
                                <input class="form-control-file @error('syndicate_card') is-invalid @enderror" id="syndicate_card" name="syndicate_card" type="file" accept="image/*,.pdf">
                                @error('syndicate_card')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="medical_license" class="control-label"><strong>{{ __('clinics.medical_license_label') }}</strong></label>
                                <input class="form-control-file @error('medical_license') is-invalid @enderror" id="medical_license" name="medical_license" type="file" accept="image/*,.pdf">
                                @error('medical_license')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="facility_license" class="control-label"><strong>{{ __('clinics.facility_license_label') }}</strong></label>
                                <input class="form-control-file @error('facility_license') is-invalid @enderror" id="facility_license" name="facility_license" type="file" accept="image/*,.pdf">
                                @error('facility_license')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>
                        </div>

                        <hr>

                        <!-- Section 2: Clinic Details & Visual Identity -->
                        <h4 class="text-primary mb-3"><i class="fa fa-building"></i> {{ __('clinics.clinic_info') }}</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="name" class="control-label"><strong>{{ __('clinics.name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" placeholder="{{ __('clinics.clinic_name_placeholder') }}" value="{{ old('name') }}" required>
                                @error('name')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="name_en" class="control-label"><strong>{{ __('clinics.name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('name_en') is-invalid @enderror" id="name_en" name="name_en" type="text" dir="ltr" value="{{ old('name_en') }}" placeholder="English clinic name">
                                @error('name_en')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description" class="control-label"><strong>{{ __('clinics.description') }}</strong></label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" placeholder="{{ __('clinics.description_placeholder') }}">{{ old('description') }}</textarea>
                                @error('description')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description_en" class="control-label"><strong>{{ __('clinics.description') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <textarea class="form-control @error('description_en') is-invalid @enderror" id="description_en" name="description_en" rows="3" dir="ltr" placeholder="English description">{{ old('description_en') }}</textarea>
                                @error('description_en')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="specialty_id" class="control-label"><strong>{{ __('clinics.specialty') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('specialty_id') is-invalid @enderror" id="specialty_id" name="specialty_id" required>
                                    <option value="">{{ __('clinics.select_specialty') }}</option>
                                    @foreach($specialties as $specialty)
                                    <option value="{{ $specialty->id }}" {{ old('specialty_id') == $specialty->id ? 'selected' : '' }}>{{ $specialty->name }}</option>
                                    @endforeach
                                </select>
                                @error('specialty_id')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="logo" class="control-label"><strong>{{ __('clinics.logo') }}</strong></label>
                                <input class="form-control-file @error('logo') is-invalid @enderror" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/jpg,image/webp">
                                <small class="text-muted">{{ __('clinics.logo_dimensions') }}</small>
                                @error('logo')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="primary_color" class="control-label"><strong>{{ __('clinics.primary_color') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('primary_color') is-invalid @enderror" id="primary_color" name="primary_color" type="color" value="{{ old('primary_color', '#1E6BFF') }}" required>
                                @error('primary_color')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="secondary_color" class="control-label"><strong>{{ __('clinics.secondary_color') }}</strong></label>
                                <input class="form-control @error('secondary_color') is-invalid @enderror" id="secondary_color" name="secondary_color" type="color" value="{{ old('secondary_color', '#DBEAFE') }}">
                                @error('secondary_color')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <hr>

                        <!-- Section 3: Package & Subscription Dates -->
                        <h4 class="text-primary mb-3"><i class="fa fa-credit-card"></i> {{ __('clinics.subscription_info') }}</h4>
                        <div class="row mb-3">
                            <div class="col-md-6 form-group">
                                <label for="account_type" class="control-label"><strong>{{ __('نوع الحساب بالمنصة') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('account_type') is-invalid @enderror" id="account_type" name="account_type">
                                    <option value="live" {{ old('account_type', 'live') === 'live' ? 'selected' : '' }}>{{ __('حساب فعلي (Live — باقة وعقد)') }}</option>
                                    <option value="trial" {{ old('account_type') === 'trial' ? 'selected' : '' }}>{{ __('حساب تجريبي مجاني (7 أيام — بدون فاتورة وبدون أوراق نقابة مبدئياً)') }}</option>
                                </select>
                                <small class="text-muted" id="trial-account-note" style="display: {{ old('account_type') === 'trial' ? 'block' : 'none' }};">
                                    {{ __('في وضع التجربة: المدة 7 أيام تلقائياً، كل الميزات ظاهرة للعرض فقط، مخفية عن المرضى، ويُفعّل الحساب الفعلي بعد الدفع واعتماد الأوراق.') }}
                                </small>
                                @error('account_type')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group" id="package_id_wrapper">
                                <label for="package_id" class="control-label"><strong>{{ __('clinics.package') }} <span class="text-danger" id="package_required_star">*</span></strong></label>
                                <select class="form-control @error('package_id') is-invalid @enderror" id="package_id" name="package_id" {{ old('account_type') === 'trial' ? '' : 'required' }}>
                                    <option value="">{{ __('clinics.select_package') }}</option>
                                    @foreach($packages as $package)
                                    <option value="{{ $package->id }}" {{ old('package_id') == $package->id ? 'selected' : '' }}>
                                        {{ $package->name }} ({{ number_format($package->price, 2) }} {{ __('clinics.egp') }} / {{ $package->billing_cycle === 'yearly' ? __('packages.yearly') : __('packages.monthly') }})
                                    </option>
                                    @endforeach
                                </select>
                                @error('package_id')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label for="app_type" class="control-label"><strong>{{ __('clinics.app_type') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('app_type') is-invalid @enderror" id="app_type" name="app_type" required>
                                    <option value="white_label" {{ old('app_type', 'white_label') === 'white_label' ? 'selected' : '' }}>{{ __('clinics.white_label') }}</option>
                                    <option value="workspace" {{ old('app_type') === 'workspace' ? 'selected' : '' }}>{{ __('clinics.workspace') }}</option>
                                </select>
                                @error('app_type')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="starts_at" class="control-label"><strong>{{ __('clinics.starts_at') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', date('Y-m-d')) }}" required>
                                @error('starts_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="ends_at" class="control-label"><strong>{{ __('clinics.ends_at') }} <span class="text-danger" id="ends_at_required_star">*</span></strong></label>
                                <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="date" value="{{ old('ends_at') }}" {{ old('account_type') === 'trial' ? 'readonly' : 'required' }}>
                                <small class="text-muted">{{ __('clinics.contract_end_note') }}</small>
                                @error('ends_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="status" class="control-label"><strong>{{ __('clinics.status') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" required>
                                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>{{ __('clinics.active') }}</option>
                                    <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>{{ __('clinics.suspended') }}</option>
                                </select>
                                @error('status')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <script nonce="{{ $cspNonce ?? '' }}">
                            (function () {
                                var accountType = document.getElementById('account_type');
                                var packageEl = document.getElementById('package_id');
                                var packageWrap = document.getElementById('package_id_wrapper');
                                var packageStar = document.getElementById('package_required_star');
                                var startsEl = document.getElementById('starts_at');
                                var endsEl = document.getElementById('ends_at');
                                var endsStar = document.getElementById('ends_at_required_star');
                                var trialNote = document.getElementById('trial-account-note');
                                if (!accountType) return;

                                function addDays(dateStr, days) {
                                    var parts = (dateStr || '').split('-');
                                    if (parts.length !== 3) return '';
                                    var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                                    if (isNaN(d.getTime())) return '';
                                    d.setDate(d.getDate() + days);
                                    var y = d.getFullYear();
                                    var m = String(d.getMonth() + 1).padStart(2, '0');
                                    var day = String(d.getDate()).padStart(2, '0');
                                    return y + '-' + m + '-' + day;
                                }

                                function syncTrialUi() {
                                    var isTrial = accountType.value === 'trial';
                                    if (trialNote) trialNote.style.display = isTrial ? 'block' : 'none';
                                    if (packageEl) {
                                        packageEl.required = !isTrial;
                                        if (isTrial) packageEl.value = '';
                                    }
                                    if (packageWrap) packageWrap.style.opacity = isTrial ? '0.55' : '1';
                                    if (packageStar) packageStar.style.display = isTrial ? 'none' : 'inline';
                                    if (endsEl) {
                                        endsEl.required = !isTrial;
                                        endsEl.readOnly = isTrial;
                                        if (isTrial && startsEl && startsEl.value) {
                                            endsEl.value = addDays(startsEl.value, 7);
                                        }
                                    }
                                    if (endsStar) endsStar.style.display = isTrial ? 'none' : 'inline';
                                }

                                accountType.addEventListener('change', syncTrialUi);
                                if (startsEl) {
                                    startsEl.addEventListener('change', function () {
                                        if (accountType.value === 'trial') syncTrialUi();
                                    });
                                }
                                syncTrialUi();
                            })();
                        </script>

                        <div class="tile-footer mt-4">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('clinics.save') }}</button>
                            @adminRoute('admin.clinics.index')<a class="btn btn-secondary" href="{{ route('admin.clinics.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('clinics.cancel') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection
