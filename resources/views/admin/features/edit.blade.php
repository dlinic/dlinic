@extends('layouts.admin.app')

@section('title')
{{ __('features.edit') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-cubes"></i> {{ __('features.features') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.features.index')<a href="{{ route('admin.features.index') }}">{{ __('features.features') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">@adminRoute('admin.features.edit')<a href="{{ route('admin.features.edit', $feature) }}">{{ __('features.edit') }}</a>@endadminRoute</li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('features.edit') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.features.update')<form action="{{ route('admin.features.update', $feature) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="name" class="control-label"><strong>{{ __('features.name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" placeholder="{{ __('features.name') }}" value="{{ old('name', $feature->name) }}" required>
                                @error('name')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="name_en" class="control-label"><strong>{{ __('features.name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('name_en') is-invalid @enderror" id="name_en" name="name_en" type="text" dir="ltr" value="{{ old('name_en', $feature->name_en) }}" placeholder="English name">
                                @error('name_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="key" class="control-label"><strong>{{ __('features.key') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control bg-light @error('key') is-invalid @enderror" id="key" name="key" type="text" placeholder="booking" value="{{ old('key', $feature->key) }}" readonly required>
                                <small class="form-text text-muted">{{ __('المفتاح التقني ثابت لأنه مرتبط برمجياً بالـ Middleware والـ Routes.') }}</small>
                                @error('key')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="price" class="control-label"><strong>{{ __('features.price') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('price') is-invalid @enderror" id="price" name="price" type="number" step="0.01" min="0" placeholder="0.00" value="{{ old('price', $feature->price) }}" required>
                                @error('price')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="price_type" class="control-label"><strong>{{ __('features.price_type') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('price_type') is-invalid @enderror" id="price_type" name="price_type" required>
                                    <option value="monthly" {{ old('price_type', $feature->price_type) == 'monthly' ? 'selected' : '' }}>{{ __('features.monthly') }}</option>
                                    <option value="one_time" {{ old('price_type', $feature->price_type) == 'one_time' ? 'selected' : '' }}>{{ __('features.one_time') }}</option>
                                </select>
                                @error('price_type')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="description" class="control-label"><strong>{{ __('features.description') }}</strong></label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" placeholder="{{ __('features.description') }}">{{ old('description', $feature->description) }}</textarea>
                                @error('description')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description_en" class="control-label"><strong>{{ __('features.description') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <textarea class="form-control @error('description_en') is-invalid @enderror" id="description_en" name="description_en" rows="4" dir="ltr" placeholder="English description">{{ old('description_en', $feature->description_en) }}</textarea>
                                @error('description_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="d-flex align-items-center">
                                <label class="control-label mb-0 mr-3"><strong>{{ __('features.status') }}:</strong></label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $feature->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="is_active" style="cursor: pointer;">{{ old('is_active', $feature->is_active ? '1' : '0') == '1' ? __('features.active') : __('features.inactive') }}</label>
                                </div>
                            </div>
                            @error('is_active')
                            <span class="text-danger" role="alert">
                                <small><strong>{{ $message }}</strong></small>
                            </span>
                            @enderror
                        </div>

                        <div class="tile-footer">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('features.save') }}</button>
                            @adminRoute('admin.features.index')<a class="btn btn-secondary" href="{{ route('admin.features.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('features.cancel') }}</a>@endadminRoute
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
                label.text("{{ __('features.active') }}");
            } else {
                label.text("{{ __('features.inactive') }}");
            }
        });
    });
</script>
@endpush
