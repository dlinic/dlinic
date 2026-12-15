@extends('layouts.admin.app')

@section('title')
{{ __('permissions.edit_permission') }} - {{ $permission->name }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-key"></i> {{ __('permissions.permissions') }}</h1>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i>@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"></a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.permissions.index')<a href="{{ route('admin.permissions.index') }}">{{ __('permissions.permissions') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active"><a href="#">{{ __('permissions.edit') }}</a></li>
        </ul>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <h3 class="tile-title">{{ __('permissions.edit_permission') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.permissions.update')<form action="{{ route('admin.permissions.update', $permission) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="name" class="control-label"><strong>{{ __('permissions.name') }} <span class="text-danger">*</span></strong></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $permission->name) }}" required>
                                @error('name')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label for="name_en" class="control-label"><strong>{{ __('permissions.name') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <input class="form-control @error('name_en') is-invalid @enderror" id="name_en" name="name_en" type="text" dir="ltr" value="{{ old('name_en', $permission->name_en) }}" placeholder="English name">
                                @error('name_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label for="key" class="control-label"><strong>{{ __('permissions.key') }}</strong></label>
                                <input class="form-control" id="key" type="text" value="{{ $permission->key }}" readonly disabled>
                                <small class="text-muted">{{ __('permissions.immutable_key_note') }}</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="description" class="control-label"><strong>{{ __('permissions.description') }}</strong></label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="4">{{ old('description', $permission->description) }}</textarea>
                                @error('description')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="description_en" class="control-label"><strong>{{ __('permissions.description') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></strong></label>
                                <textarea class="form-control @error('description_en') is-invalid @enderror" id="description_en" name="description_en" rows="4" dir="ltr" placeholder="English description">{{ old('description_en', $permission->description_en) }}</textarea>
                                @error('description_en')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="d-flex align-items-center">
                                <label class="control-label mb-0 mr-3"><strong>{{ __('permissions.status') }}:</strong></label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $permission->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="is_active" style="cursor: pointer;">{{ old('is_active', $permission->is_active ? '1' : '0') == '1' ? __('permissions.active') : __('permissions.inactive') }}</label>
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
<script nonce="{{ $cspNonce ?? '' }}" type="text/javascript">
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
