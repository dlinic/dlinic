@extends('layouts.admin.app')

@section('title')
{{ __('packages.edit_package') }} - {{ $package->name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-archive"></i> {{ __('packages.packages') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.packages.index')<a href="{{ route('admin.packages.index') }}">{{ __('packages.packages') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('packages.edit') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('packages.edit_package') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.packages.update')<form action="{{ route('admin.packages.update', $package) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="name" class="control-label"><strong>{{ __('packages.name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $package->name) }}" required>
                                @error('name')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="name_en" class="control-label"><strong>{{ __('packages.name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('name_en') is-invalid @enderror" id="name_en" name="name_en" type="text" dir="ltr" value="{{ old('name_en', $package->name_en) }}" placeholder="English name">
                                @error('name_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label for="price" class="control-label"><strong>{{ __('packages.price') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('price') is-invalid @enderror" id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $package->price) }}" required>
                                @error('price')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>

                            <div class="col-md-3 form-group">
                                <label for="billing_cycle" class="control-label"><strong>{{ __('packages.billing_cycle') }} <span class="text-danger">*</span></strong></label>
                                <select class="form-control @error('billing_cycle') is-invalid @enderror" id="billing_cycle" name="billing_cycle" required>
                                    <option value="monthly" {{ old('billing_cycle', $package->billing_cycle) == 'monthly' ? 'selected' : '' }}>{{ __('packages.monthly') }}</option>
                                    <option value="yearly" {{ old('billing_cycle', $package->billing_cycle) == 'yearly' ? 'selected' : '' }}>{{ __('packages.yearly') }}</option>
                                </select>
                                @error('billing_cycle')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="description" class="control-label"><strong>{{ __('packages.description') }}</strong></label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3">{{ old('description', $package->description) }}</textarea>
                                @error('description')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description_en" class="control-label"><strong>{{ __('packages.description') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <textarea class="form-control @error('description_en') is-invalid @enderror" id="description_en" name="description_en" rows="3" dir="ltr" placeholder="English description">{{ old('description_en', $package->description_en) }}</textarea>
                                @error('description_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <!-- Features Selection Grid -->
                        @php
                            $selectedFeatures = old('features', $package->features->pluck('id')->toArray());
                        @endphp
                        <div class="form-group mt-4">
                            <label class="control-label"><strong>{{ __('packages.select_features') }} <span class="text-danger">*</span></strong></label>
                            <div class="card p-3 bg-light">
                                <div class="row">
                                    @forelse($features as $feature)
                                    <div class="col-md-4 mb-2">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="feature-{{ $feature->id }}" name="features[]" value="{{ $feature->id }}" {{ in_array($feature->id, $selectedFeatures) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="feature-{{ $feature->id }}" style="cursor: pointer;">
                                                <strong>{{ $feature->name }}</strong>
                                                <small class="text-muted d-block">({{ $feature->key }})</small>
                                            </label>
                                        </div>
                                    </div>
                                    @empty
                                    <div class="col-md-12 text-muted">{{ __('packages.no_active_features') }}</div>
                                    @endforelse
                                </div>
                            </div>
                            @error('features')
                            <span class="text-danger" role="alert">
                                <small><strong>{{ $message }}</strong></small>
                            </span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="d-flex align-items-center">
                                <label class="control-label mb-0 mr-3"><strong>{{ __('packages.status') }}:</strong></label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $package->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="is_active" style="cursor: pointer;">{{ old('is_active', $package->is_active ? '1' : '0') == '1' ? __('packages.active') : __('packages.inactive') }}</label>
                                </div>
                            </div>
                            @error('is_active')
                            <span class="text-danger" role="alert">
                                <small><strong>{{ $message }}</strong></small>
                            </span>
                            @enderror
                        </div>

                        <div class="tile-footer">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('packages.save') }}</button>
                            @adminRoute('admin.packages.index')<a class="btn btn-secondary" href="{{ route('admin.packages.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('packages.cancel') }}</a>@endadminRoute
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
                label.text("{{ __('packages.active') }}");
            } else {
                label.text("{{ __('packages.inactive') }}");
            }
        });
    });
</script>
@endpush
