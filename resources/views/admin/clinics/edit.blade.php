@extends('layouts.admin.app')

@section('title')
{{ __('clinics.edit_clinic') }} - {{ $clinic->name }}
@endsection

@section('content')
<main class="app sidebar-mini rtl">
    <div class="app-title">
        <div>
            <h1><i class="fa fa-hospital-o"></i> {{ __('clinics.clinics') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i><a href="{{ route('admin.dashboard') }}"></a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.clinics.index') }}">{{ __('clinics.clinics') }}</a></li>
            <li class="breadcrumb-item active"><a href="#">{{ __('clinics.edit') }}</a></li>
        </ul>
    </div>

    @php
        $activeBilling = $clinic->activeSubscription;
    @endphp

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('clinics.edit_clinic') }}</h3>
                <div class="tile-body">
                    <form action="{{ route('admin.clinics.update', $clinic) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <!-- Section 1: Doctor Owner Information -->
                        <h4 class="text-primary mb-3"><i class="fa fa-user-md"></i> {{ __('clinics.doctor_owner_info') }}</h4>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="doctor_name" class="control-label"><strong>{{ __('clinics.doctor_name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('doctor_name') is-invalid @enderror" id="doctor_name" name="doctor_name" type="text" value="{{ old('doctor_name', $clinic->doctor_name) }}" required>
                                @error('doctor_name')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="doctor_phone" class="control-label"><strong>{{ __('clinics.doctor_phone') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('doctor_phone') is-invalid @enderror" id="doctor_phone" name="doctor_phone" type="text" value="{{ old('doctor_phone', $clinic->doctor_phone) }}" required>
                                @error('doctor_phone')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="doctor_email" class="control-label"><strong>{{ __('clinics.doctor_email') }}</strong></label>
                                <input class="form-control @error('doctor_email') is-invalid @enderror" id="doctor_email" name="doctor_email" type="email" value="{{ old('doctor_email', $clinic->doctor_email) }}">
                                @error('doctor_email')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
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

                            <div class="col-md-12 form-group">
                                <label for="description" class="control-label"><strong>{{ __('clinics.description') }}</strong></label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3">{{ old('description', $clinic->description) }}</textarea>
                                @error('description')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="logo" class="control-label"><strong>{{ __('clinics.logo') }}</strong></label>
                                <input class="form-control-file @error('logo') is-invalid @enderror" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/jpg,image/webp">
                                @if($clinic->logo)
                                    <div class="mt-2">
                                        <img src="{{ asset('storage/' . $clinic->logo) }}" alt="Logo" style="height: 45px;" class="rounded border p-1">
                                    </div>
                                @endif
                                @error('logo')
                                <span class="text-danger d-block"><small><strong>{{ $message }}</strong></small></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label for="primary_color" class="control-label"><strong>{{ __('clinics.primary_color') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('primary_color') is-invalid @enderror" id="primary_color" name="primary_color" type="color" value="{{ old('primary_color', $clinic->primary_color) }}" required>
                                @error('primary_color')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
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
                            <div class="col-md-3 form-group">
                                <label for="package_id" class="control-label"><strong>{{ __('clinics.package') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('package_id') is-invalid @enderror" id="package_id" name="package_id" required>
                                    @foreach($packages as $package)
                                    <option value="{{ $package->id }}" {{ old('package_id', $activeBilling ? $activeBilling->package_id : null) == $package->id ? 'selected' : '' }}>
                                        {{ $package->name }} ({{ number_format($package->price, 2) }} ج.م)
                                    </option>
                                    @endforeach
                                </select>
                                @error('package_id')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-3 form-group">
                                <label for="app_type" class="control-label"><strong>{{ __('clinics.app_type') }}</strong></label>
                                <select class="form-control" id="app_type" name="app_type" disabled>
                                    <option value="white_label" {{ $clinic->app_type === 'white_label' ? 'selected' : '' }}>{{ __('clinics.white_label') }}</option>
                                    <option value="workspace" {{ $clinic->app_type === 'workspace' ? 'selected' : '' }}>{{ __('clinics.workspace') }}</option>
                                </select>
                                <small class="text-danger"><i class="fa fa-exclamation-triangle"></i> لا يمكن تعديل نوع التطبيق بعد الإنشاء.</small>
                            </div>

                            <div class="col-md-2 form-group">
                                <label for="starts_at" class="control-label"><strong>{{ __('clinics.starts_at') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', $activeBilling && $activeBilling->starts_at ? $activeBilling->starts_at->format('Y-m-d') : date('Y-m-d')) }}" required>
                                @error('starts_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-2 form-group">
                                <label for="ends_at" class="control-label"><strong>{{ __('clinics.ends_at') }}</strong></label>
                                <input class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at" type="date" value="{{ old('ends_at', $activeBilling && $activeBilling->ends_at ? $activeBilling->ends_at->format('Y-m-d') : '') }}">
                                @error('ends_at')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <div class="col-md-2 form-group">
                                <label for="status" class="control-label"><strong>{{ __('clinics.status') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" required>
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
                            <a class="btn btn-secondary" href="{{ route('admin.clinics.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('clinics.cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection
