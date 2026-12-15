@extends('layouts.admin.app')

@section('title', __('admin.broadcasts.create_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-paper-plane"></i> {{ __('admin.broadcasts.create_header') }}</h1>
            <p>{{ __('admin.broadcasts.create_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.broadcasts.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.platform-broadcasts.index')<a href="{{ route('admin.platform-broadcasts.index') }}">{{ __('admin.broadcasts.breadcrumb') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.broadcasts.create_breadcrumb') }}</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2"><i class="fa fa-bullhorn text-primary"></i> {{ __('admin.broadcasts.form_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.platform-broadcasts.store')<form method="POST" action="{{ route('admin.platform-broadcasts.store') }}" id="broadcastForm" data-submit-once>
                        @csrf

                        <!-- Title -->
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.broadcasts.title_label') }} <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                                       value="{{ old('title') }}" placeholder="{{ __('admin.broadcasts.title_placeholder') }}" required maxlength="191">
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.broadcasts.title_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="title_en" class="form-control @error('title_en') is-invalid @enderror"
                                       value="{{ old('title_en') }}" placeholder="English title" dir="ltr" maxlength="191">
                                @error('title_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Message -->
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.broadcasts.message_label') }} <span class="text-danger">*</span></label>
                                <textarea name="message" rows="4" class="form-control @error('message') is-invalid @enderror"
                                          placeholder="{{ __('admin.broadcasts.message_placeholder') }}" required maxlength="1000">{{ old('message') }}</textarea>
                                @error('message')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="form-text text-muted">{{ __('admin.broadcasts.message_hint') }}</small>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.broadcasts.message_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <textarea name="message_en" rows="4" class="form-control @error('message_en') is-invalid @enderror"
                                          placeholder="English message" dir="ltr" maxlength="1000">{{ old('message_en') }}</textarea>
                                @error('message_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Target Audience -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.broadcasts.audience_label') }} <span class="text-danger">*</span></label>
                                <select name="target_audience" id="targetAudienceSelect" class="form-control @error('target_audience') is-invalid @enderror" required>
                                    <option value="all" {{ old('target_audience') === 'all' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_all_count', ['count' => $counts['all']]) }}</option>
                                    <option value="patients" {{ old('target_audience') === 'patients' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_patients_count', ['count' => $counts['patients']]) }}</option>
                                    <option value="doctors" {{ old('target_audience') === 'doctors' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_doctors_count', ['count' => $counts['doctors']]) }}</option>
                                    <option value="clinic" {{ old('target_audience') === 'clinic' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_clinic_option') }}</option>
                                </select>
                                @error('target_audience')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Platform -->
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.broadcasts.platform_label') }} <span class="text-danger">*</span></label>
                                <select name="platform" class="form-control @error('platform') is-invalid @enderror" required>
                                    <option value="all" {{ old('platform') === 'all' ? 'selected' : '' }}>{{ __('admin.broadcasts.platform_all_full') }}</option>
                                    <option value="android" {{ old('platform') === 'android' ? 'selected' : '' }}>{{ __('admin.broadcasts.platform_android') }}</option>
                                    <option value="ios" {{ old('platform') === 'ios' ? 'selected' : '' }}>{{ __('admin.broadcasts.platform_ios') }}</option>
                                </select>
                                @error('platform')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Specific Clinic Select (Conditional) -->
                        <div class="form-group" id="clinicSelectGroup" style="display: {{ old('target_audience') === 'clinic' ? 'block' : 'none' }};">
                            <label class="control-label font-weight-bold">{{ __('admin.broadcasts.select_clinic_label') }}</label>
                            <select name="clinic_id" class="form-control @error('clinic_id') is-invalid @enderror">
                                <option value="">{{ __('admin.broadcasts.select_clinic_placeholder') }}</option>
                                @foreach($clinics as $clinic)
                                    <option value="{{ $clinic->id }}" {{ old('clinic_id') == $clinic->id ? 'selected' : '' }}>
                                        {{ $clinic->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('clinic_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Summary Notice -->
                        <div class="alert alert-warning mt-3">
                            <i class="fa fa-exclamation-triangle"></i>
                            {!! __('admin.broadcasts.warning_notice') !!}
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            @adminRoute('admin.platform-broadcasts.index')<a href="{{ route('admin.platform-broadcasts.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-right"></i> {{ __('admin.broadcasts.cancel_back') }}
                            </a>@endadminRoute
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-paper-plane"></i> {{ __('admin.broadcasts.send_now_btn') }}
                            </button>
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    document.getElementById('broadcastForm')?.addEventListener('submit', function(event) {
        if (!confirm(@json(__('admin.broadcasts.send_confirm')))) event.preventDefault();
    });
    document.getElementById('targetAudienceSelect')?.addEventListener('change', function() {
        const clinicGroup = document.getElementById('clinicSelectGroup');
        if (this.value === 'clinic') {
            clinicGroup.style.display = 'block';
        } else {
            clinicGroup.style.display = 'none';
            clinicGroup.querySelector('select').value = '';
        }
    });
</script>
@endpush
