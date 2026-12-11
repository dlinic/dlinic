@extends('layouts.admin.app')

@section('title')
{{ __('branches.create_new') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-map-marker"></i> {{ __('branches.create_new') }}</h1>
            <p class="text-muted mb-0">{{ __('branches.create_branch_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.branches.index')<a href="{{ route('admin.branches.index') }}">{{ __('branches.branches') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('branches.create_new') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2 mb-4"><i class="fa fa-plus-circle"></i> {{ __('branches.branch_info') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.branches.store')<form action="{{ route('admin.branches.store') }}" method="POST">
                        @csrf

                        @if(request('redirect_to_clinic'))
                            <input type="hidden" name="redirect_to_clinic" value="1">
                        @endif

                        <div class="row">
                            <!-- Clinic Select Box (Mandatory) -->

                            <!-- Branch Name (Text Input, Mandatory) -->


                            <!-- Branch Phone (Phone Input, Optional) -->

                            <!-- Status Select Box (Select Box, Mandatory) -->

                            <!-- Detailed Address (Textarea, Mandatory) -->

                            <!-- العنوان التفصيلي بالإنجليزية -->
                            <div class="col-md-6 form-group">
                                <label for="name">{{ __('branches.name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="{{ __('branches.name_placeholder') }}" required>
                                @error('name')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="name_en">{{ __('branches.name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="name_en" id="name_en" class="form-control @error('name_en') is-invalid @enderror" value="{{ old('name_en') }}" dir="ltr" placeholder="English branch name">
                                @error('name_en')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="clinic_id">{{ __('branches.clinic') }} <span class="text-danger">*</span></label>
                                <select name="clinic_id" id="clinic_id" class="form-control @error('clinic_id') is-invalid @enderror" required>
                                    <option value="">-- {{ __('branches.select_clinic') }} --</option>
                                    @foreach($clinics as $clinic)
                                        <option value="{{ $clinic->id }}" {{ (old('clinic_id', $selectedClinicId) == $clinic->id) ? 'selected' : '' }}>
                                            {{ $clinic->name }} ({{ $clinic->doctor_name }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('clinic_id')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="phone">{{ __('branches.phone') }} <small class="text-muted">({{ __('branches.optional') }})</small></label>
                                <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="{{ __('branches.phone_placeholder') }}">
                                @error('phone')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="status">{{ __('branches.status') }} <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-control @error('status') is-invalid @enderror" required>
                                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>{{ __('branches.active') }}</option>
                                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>{{ __('branches.inactive') }}</option>
                                </select>
                                @error('status')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="address">{{ __('branches.address') }} <span class="text-danger">*</span></label>
                                <textarea name="address" id="address" rows="3" class="form-control @error('address') is-invalid @enderror" placeholder="{{ __('branches.address_placeholder') }}" required>{{ old('address') }}</textarea>
                                @error('address')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="address_en">{{ __('branches.address') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <textarea name="address_en" id="address_en" rows="3" class="form-control @error('address_en') is-invalid @enderror" dir="ltr" placeholder="English address">{{ old('address_en') }}</textarea>
                                @error('address_en')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <h4 class="tile-title border-bottom pb-2 mt-4 mb-3 text-primary"><i class="fa fa-map-marker"></i> {{ __('branches.location_info') }}</h4>

                        <div class="row">
                            <!-- Google Maps URL (URL Input, Optional) -->
                            <div class="col-md-12 form-group">
                                <label for="google_maps_url">{{ __('branches.google_maps_url') }} <small class="text-muted">({{ __('branches.optional') }})</small></label>
                                <input type="url" name="google_maps_url" id="google_maps_url" class="form-control @error('google_maps_url') is-invalid @enderror" value="{{ old('google_maps_url') }}" placeholder="https://maps.google.com/?q=...">
                                @error('google_maps_url')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Latitude (Number Input, Optional) -->
                            <div class="col-md-6 form-group">
                                <label for="latitude">{{ __('branches.latitude') }} <small class="text-danger">({{ __('branches.latitude_required') }})</small></label>
                                <input type="number" step="any" name="latitude" id="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ old('latitude') }}" placeholder="{{ __('branches.latitude_placeholder') }}">
                                @error('latitude')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>

                            <!-- Longitude (Number Input, Optional) -->
                            <div class="col-md-6 form-group">
                                <label for="longitude">{{ __('branches.longitude') }} <small class="text-danger">({{ __('branches.longitude_required') }})</small></label>
                                <input type="number" step="any" name="longitude" id="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ old('longitude') }}" placeholder="{{ __('branches.longitude_placeholder') }}">
                                @error('longitude')
                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                        </div>

                        <div class="tile-footer border-top pt-3 mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-check-circle"></i> {{ __('branches.save') }}</button>
                            @adminRoute('admin.branches.index')<a href="{{ route('admin.branches.index') }}" class="btn btn-secondary"><i class="fa fa-times-circle"></i> {{ __('branches.cancel') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection
