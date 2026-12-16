@extends('layouts.admin.app')

@section('title')
{{ __('clinics.edit_clinic') }} - {{ $clinic->name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-hospital-o"></i> {{ __('clinics.clinics') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.clinics.index')<a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('clinics.edit') }}</a></li>
        </ul>
    </div>

    @php
        $activeBilling = $clinic->activeSubscription;
        $canApproveDoctor = \App\Support\AdminAccess::allows(auth('web')->user(), 'admin.doctor-kyc.approve');
        $canRejectDoctor = \App\Support\AdminAccess::allows(auth('web')->user(), 'admin.doctor-kyc.reject');
        $canChangeStatus = \App\Support\AdminAccess::allows(auth('web')->user(), 'admin.clinics.toggle-status');
        $canUpdateSubscription = \App\Support\AdminAccess::allows(auth('web')->user(), 'admin.subscriptions.update');
    @endphp

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('clinics.edit_clinic') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.clinics.update')<form action="{{ route('admin.clinics.update', $clinic) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <!-- Section 1: Doctor Owner Information -->
                        <h4 class="text-primary mb-3"><i class="fa fa-user-md"></i> {{ __('clinics.doctor_owner_info') }}</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="doctor_name" class="control-label"><strong>{{ __('clinics.doctor_name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('doctor_name') is-invalid @enderror" id="doctor_name" name="doctor_name" type="text" value="{{ old('doctor_name', $clinic->doctor_name) }}" required>
                                @error('doctor_name')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="doctor_name_en" class="control-label"><strong>{{ __('clinics.doctor_name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('doctor_name_en') is-invalid @enderror" id="doctor_name_en" name="doctor_name_en" type="text" dir="ltr" value="{{ old('doctor_name_en', $clinic->doctor_name_en) }}" placeholder="Dr. English Name">
                                @error('doctor_name_en')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="doctor_phone" class="control-label"><strong>{{ __('clinics.doctor_phone') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('doctor_phone') is-invalid @enderror" id="doctor_phone" name="doctor_phone" type="text" value="{{ old('doctor_phone', $clinic->doctor_phone) }}" required>
                                @error('doctor_phone')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="doctor_email" class="control-label"><strong>{{ __('clinics.doctor_email') }}</strong></label>
                                <input class="form-control @error('doctor_email') is-invalid @enderror" id="doctor_email" name="doctor_email" type="email" value="{{ old('doctor_email', $clinic->doctor_email) }}">
                                @error('doctor_email')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <!-- Section 1.1: Doctor Practice License & Facility KYC -->
                        @php
                            $doctorStaff = ($doctorStaffLoaded ?? false) ? $doctorStaff : ($doctorStaff ?? $clinic->doctorOwner());
                        @endphp
                        <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
                            <h5 class="text-secondary mb-0"><i class="fa fa-id-card"></i> {{ __('clinics.kyc_section_title') }}</h5>
                            @if($doctorStaff)
                                @adminRoute('admin.doctor-kyc.show')<a href="{{ route('admin.doctor-kyc.show', ['doctor' => $doctorStaff->id, 'clinic_id' => $clinic->id]) }}" class="btn btn-sm btn-outline-info" target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-external-link"></i> {{ __('clinics.open_kyc_dossier') }}
                                </a>@endadminRoute
                            @endif
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="medical_syndicate_number" class="control-label"><strong>{{ __('clinics.syndicate_number_label') }}</strong></label>
                                <input class="form-control @error('medical_syndicate_number') is-invalid @enderror" id="medical_syndicate_number" name="medical_syndicate_number" type="text" value="{{ old('medical_syndicate_number', $doctorStaff?->medical_syndicate_number) }}">
                                @error('medical_syndicate_number')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="medical_license_number" class="control-label"><strong>{{ __('clinics.license_number_label') }}</strong></label>
                                <input class="form-control @error('medical_license_number') is-invalid @enderror" id="medical_license_number" name="medical_license_number" type="text" value="{{ old('medical_license_number', $doctorStaff?->medical_license_number) }}">
                                @error('medical_license_number')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="kyc_status" class="control-label"><strong>{{ __('clinics.kyc_status_label') }}</strong></label>
                                <select class="form-control @error('kyc_status') is-invalid @enderror" id="kyc_status" name="kyc_status" @disabled(! $canApproveDoctor && ! $canRejectDoctor)>
                                    @if($canRejectDoctor || ($doctorStaff?->kyc_status ?? 'pending') === 'pending')
                                    <option value="pending" {{ old('kyc_status', $doctorStaff?->kyc_status) === 'pending' ? 'selected' : '' }}>{{ __('clinics.kyc_pending_option') }}</option>
                                    @endif
                                    @if($canApproveDoctor || $doctorStaff?->kyc_status === 'approved')
                                    <option value="approved" {{ old('kyc_status', $doctorStaff?->kyc_status) === 'approved' ? 'selected' : '' }}>{{ __('clinics.kyc_approved_short') }}</option>
                                    @endif
                                    @if($canRejectDoctor || $doctorStaff?->kyc_status === 'rejected')
                                    <option value="rejected" {{ old('kyc_status', $doctorStaff?->kyc_status) === 'rejected' ? 'selected' : '' }}>{{ __('clinics.kyc_rejected_option') }}</option>
                                    @endif
                                </select>
                                @error('kyc_status')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="syndicate_card" class="control-label"><strong>{{ __('clinics.syndicate_card_short') }}</strong></label>
                                <input class="form-control-file @error('syndicate_card') is-invalid @enderror" id="syndicate_card" name="syndicate_card" type="file" accept="image/*,.pdf">
                                @if($doctorStaff?->syndicate_card_path)
                                    <div class="mt-1">@adminRoute('admin.doctor-kyc.document')<a href="{{ route('admin.doctor-kyc.document', ['doctor' => $doctorStaff->id, 'type' => 'syndicate', 'clinic_id' => $clinic->id]) }}" target="_blank" rel="noopener" class="small text-primary"><i class="fa fa-eye"></i> {{ __('clinics.preview_uploaded_doc') }}</a>@endadminRoute</div>
                                @endif
                                @error('syndicate_card')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="medical_license" class="control-label"><strong>{{ __('clinics.medical_license_short') }}</strong></label>
                                <input class="form-control-file @error('medical_license') is-invalid @enderror" id="medical_license" name="medical_license" type="file" accept="image/*,.pdf">
                                @if($doctorStaff?->medical_license_path)
                                    <div class="mt-1">@adminRoute('admin.doctor-kyc.document')<a href="{{ route('admin.doctor-kyc.document', ['doctor' => $doctorStaff->id, 'type' => 'license', 'clinic_id' => $clinic->id]) }}" target="_blank" rel="noopener" class="small text-primary"><i class="fa fa-eye"></i> {{ __('clinics.preview_uploaded_doc') }}</a>@endadminRoute</div>
                                @endif
                                @error('medical_license')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="facility_license" class="control-label"><strong>{{ __('clinics.facility_license_short') }}</strong></label>
                                <input class="form-control-file @error('facility_license') is-invalid @enderror" id="facility_license" name="facility_license" type="file" accept="image/*,.pdf">
                                @if($doctorStaff?->facility_license_path)
                                    <div class="mt-1">@adminRoute('admin.doctor-kyc.document')<a href="{{ route('admin.doctor-kyc.document', ['doctor' => $doctorStaff->id, 'type' => 'facility', 'clinic_id' => $clinic->id]) }}" target="_blank" rel="noopener" class="small text-primary"><i class="fa fa-eye"></i> {{ __('clinics.preview_uploaded_doc') }}</a>@endadminRoute</div>
                                @endif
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
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $clinic->name) }}" required>
                                @error('name')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="name_en" class="control-label"><strong>{{ __('clinics.name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('name_en') is-invalid @enderror" id="name_en" name="name_en" type="text" dir="ltr" value="{{ old('name_en', $clinic->name_en) }}" placeholder="English clinic name">
                                @error('name_en')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description" class="control-label"><strong>{{ __('clinics.description') }}</strong></label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3">{{ old('description', $clinic->description) }}</textarea>
                                @error('description')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description_en" class="control-label"><strong>{{ __('clinics.description') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <textarea class="form-control @error('description_en') is-invalid @enderror" id="description_en" name="description_en" rows="3" dir="ltr" placeholder="English description">{{ old('description_en', $clinic->description_en) }}</textarea>
                                @error('description_en')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="specialty_id" class="control-label"><strong>{{ __('clinics.specialty') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('specialty_id') is-invalid @enderror" id="specialty_id" name="specialty_id" required>
                                    @foreach($specialties as $specialty)
                                    <option value="{{ $specialty->id }}" {{ old('specialty_id', $clinic->specialty_id) == $specialty->id ? 'selected' : '' }}>{{ $specialty->name }}</option>
                                    @endforeach
                                </select>
                                @error('specialty_id')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="logo" class="control-label"><strong>{{ __('clinics.logo') }}</strong></label>
                                <input class="form-control-file @error('logo') is-invalid @enderror" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/jpg,image/webp">
                                @php
                                    $fallbackEditLogo = asset('images/dlinic/Dlinic_Logo_Transparent.webp');
                                    $rawEditLogo = ltrim((string) ($clinic->logo ?? ''), '/');
                                    $hasEditLogo = $rawEditLogo !== '' && (
                                        str_starts_with($rawEditLogo, 'http://') ||
                                        str_starts_with($rawEditLogo, 'https://') ||
                                        file_exists(public_path('storage/' . $rawEditLogo)) ||
                                        file_exists(public_path($rawEditLogo))
                                    );
                                    $editPreviewLogo = $hasEditLogo ? ($clinic->logo_thumbnail_url ?: $clinic->logo_url) : $fallbackEditLogo;
                                @endphp
                                <div class="mt-2">
                                    <img src="{{ $editPreviewLogo }}" data-fallback-src="{{ $fallbackEditLogo }}" alt="{{ $clinic->name }}" width="45" height="45" loading="lazy" decoding="async" style="width: 45px; height: 45px; object-fit: contain; background: #fff;" class="rounded border p-1">
                                </div>
                                @error('logo')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="primary_color" class="control-label"><strong>{{ __('clinics.primary_color') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('primary_color') is-invalid @enderror" id="primary_color" name="primary_color" type="color" value="{{ old('primary_color', $clinic->primary_color) }}" required>
                                @error('primary_color')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="secondary_color" class="control-label"><strong>{{ __('clinics.secondary_color') }}</strong></label>
                                <input class="form-control @error('secondary_color') is-invalid @enderror" id="secondary_color" name="secondary_color" type="color" value="{{ old('secondary_color', $clinic->secondary_color ?? '#e0f2f1') }}">
                                @error('secondary_color')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <hr>

                        <!-- Section 3: Commercial Package & Subscription Dates -->
                        <h4 class="text-primary mb-3"><i class="fa fa-credit-card"></i> {{ __('clinics.subscription_info') }}</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="package_id" class="control-label"><strong>{{ __('clinics.package') }}</strong></label>
                                <select class="form-control" id="package_id" disabled>
                                    @foreach($packages as $package)
                                    <option value="{{ $package->id }}" {{ old('package_id', $activeBilling ? $activeBilling->package_id : null) == $package->id ? 'selected' : '' }}>
                                        {{ $package->name }} ({{ number_format($package->price, 2) }} {{ __('clinics.egp') }})
                                    </option>
                                    @endforeach
                                </select>
                                <small class="text-danger"><i class="fa fa-exclamation-triangle"></i> {{ __('clinics.package_edit_warning') }}</small>
                            </div>

                            <div class="col-md-6 form-group">
                                <label for="app_type" class="control-label"><strong>{{ __('clinics.app_type') }}</strong></label>
                                <select class="form-control" id="app_type" name="app_type" disabled>
                                    <option value="white_label" {{ $clinic->app_type === 'white_label' ? 'selected' : '' }}>{{ __('clinics.white_label') }}</option>
                                    <option value="workspace" {{ $clinic->app_type === 'workspace' ? 'selected' : '' }}>{{ __('clinics.workspace') }}</option>
                                </select>
                                <small class="text-danger"><i class="fa fa-exclamation-triangle"></i> {{ __('clinics.app_type_edit_warning') }}</small>
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="starts_at" class="control-label"><strong>{{ __('clinics.starts_at') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', $clinic->starts_at ? $clinic->starts_at->format('Y-m-d') : date('Y-m-d')) }}" @readonly(! $canUpdateSubscription) required>
                                @error('starts_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="ends_at" class="control-label"><strong>{{ __('clinics.ends_at') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="date" value="{{ old('ends_at', $clinic->ends_at ? $clinic->ends_at->format('Y-m-d') : '') }}" @readonly(! $canUpdateSubscription) required>
                                <small class="text-muted">{{ __('clinics.contract_end_note') }}</small>
                                @error('ends_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="status" class="control-label"><strong>{{ __('clinics.status') }} <span class="text-danger">*</span></strong></label>
                                @unless($canChangeStatus)
                                <input type="hidden" name="status" value="{{ $clinic->status }}">
                                @endunless
                                <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" @disabled(! $canChangeStatus) required>
                                    <option value="active" {{ old('status', $clinic->status) === 'active' ? 'selected' : '' }}>{{ __('clinics.active') }}</option>
                                    <option value="suspended" {{ old('status', $clinic->status) === 'suspended' ? 'selected' : '' }}>{{ __('clinics.suspended') }}</option>
                                </select>
                                @error('status')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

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
