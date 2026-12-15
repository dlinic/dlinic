@extends('layouts.admin.app')

@section('title')
{{ __('specialties.edit') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-stethoscope"></i> {{ __('specialties.specialties') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.specialties.index')<a href="{{ route('admin.specialties.index') }}">{{ __('specialties.specialties') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.specialties.edit')<a href="{{ route('admin.specialties.edit', $specialty) }}">{{ __('specialties.edit') }}</a>@endadminRoute</li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('specialties.edit') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.specialties.update')<form action="{{ route('admin.specialties.update', $specialty) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="name" class="control-label"><strong>{{ __('specialties.name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" placeholder="{{ __('specialties.name') }}" value="{{ old('name', $specialty->name) }}" required>
                                @error('name')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="name_en" class="control-label"><strong>{{ __('specialties.name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('name_en') is-invalid @enderror" id="name_en" name="name_en" type="text" dir="ltr" value="{{ old('name_en', $specialty->name_en) }}" placeholder="English name">
                                @error('name_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="description" class="control-label"><strong>{{ __('specialties.description') }}</strong></label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" placeholder="{{ __('specialties.description') }}">{{ old('description', $specialty->description) }}</textarea>
                                @error('description')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description_en" class="control-label"><strong>{{ __('specialties.description') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <textarea class="form-control @error('description_en') is-invalid @enderror" id="description_en" name="description_en" rows="4" dir="ltr" placeholder="English description">{{ old('description_en', $specialty->description_en) }}</textarea>
                                @error('description_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="d-flex align-items-center">
                                <label class="control-label mb-0 mr-3"><strong>{{ __('specialties.status') }}:</strong></label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $specialty->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="is_active" style="cursor: pointer;">{{ old('is_active', $specialty->is_active ? '1' : '0') == '1' ? __('specialties.active') : __('specialties.inactive') }}</label>
                                </div>
                            </div>
                            @error('is_active')
                            <span class="text-danger" role="alert">
                                <small><strong>{{ $message }}</strong></small>
                            </span>
                            @enderror
                        </div>

                        <div class="tile-footer">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('specialties.save') }}</button>
                            @adminRoute('admin.specialties.index')<a class="btn btn-secondary" href="{{ route('admin.specialties.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('specialties.cancel') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
    $(document).ready(function() {
        $('#is_active').on('change', function() {
            var label = $(this).siblings('.custom-control-label');
            if ($(this).is(':checked')) {
                label.text("{{ __('specialties.active') }}");
            } else {
                label.text("{{ __('specialties.inactive') }}");
            }
        });
    });
</script>
@endpush
