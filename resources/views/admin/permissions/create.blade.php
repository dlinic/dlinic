@extends('layouts.admin.app')

@section('title')
{{ __('permissions.create_new') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-key"></i> {{ __('permissions.permissions') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.permissions.index')<a href="{{ route('admin.permissions.index') }}">{{ __('permissions.permissions') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('permissions.create_new') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('permissions.create_new') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.permissions.store')<form action="{{ route('admin.permissions.store') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="name" class="control-label"><strong>{{ __('permissions.name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" placeholder="{{ __('permissions.permission_name_placeholder') }}" value="{{ old('name') }}" required>
                                @error('name')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label for="key" class="control-label"><strong>{{ __('permissions.key') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('key') is-invalid @enderror" id="key" name="key" type="text" placeholder="{{ __('permissions.permission_key_placeholder') }}" value="{{ old('key') }}" required>
                                <small class="text-muted">{{ __('permissions.permission_key_hint') }}</small>
                                @error('key')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description" class="control-label"><strong>{{ __('permissions.description') }}</strong></label>
                            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4" placeholder="{{ __('permissions.permission_description_placeholder') }}">{{ old('description') }}</textarea>
                            @error('description')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="d-flex align-items-center">
                                <label class="control-label mb-0 mr-3"><strong>{{ __('permissions.status') }}:</strong></label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="is_active" style="cursor: pointer;">{{ old('is_active', '1') == '1' ? __('permissions.active') : __('permissions.inactive') }}</label>
                                </div>
                            </div>
                            @error('is_active')
                            <span class="text-danger" role="alert">
                                <small><strong>{{ $message }}</strong></small>
                            </span>
                            @enderror
                        </div>

                        <div class="tile-footer">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-fw fa-lg fa-check-circle"></i> {{ __('permissions.save') }}</button>
                            @adminRoute('admin.permissions.index')<a class="btn btn-secondary" href="{{ route('admin.permissions.index') }}"><i class="fa fa-fw fa-lg fa-times-circle"></i> {{ __('permissions.cancel') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script type="text/javascript">
    $(document).ready(function() {
        $('#is_active').on('change', function() {
            var label = $(this).siblings('.custom-control-label');
            if ($(this).is(':checked')) {
                label.text("{{ __('permissions.active') }}");
            } else {
                label.text("{{ __('permissions.inactive') }}");
            }
        });
    });
</script>
@endpush
