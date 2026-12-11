@extends('layouts.admin.app')

@section('title', __('admin.banners.create_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-plus-circle"></i> {{ __('admin.banners.create_header') }}</h1>
            <p>{{ __('admin.banners.create_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.banners.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.banners.index')<a href="{{ route('admin.banners.index') }}">{{ __('admin.banners.breadcrumb') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.banners.create_breadcrumb') }}</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-info-circle"></i> {{ __('admin.banners.form_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.banners.store')<form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.badge_label') }}</label>
                                <input type="text" name="badge_text" class="form-control @error('badge_text') is-invalid @enderror" placeholder="{{ __('admin.banners.badge_placeholder') }}" value="{{ old('badge_text') }}">
                                @error('badge_text')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.badge_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="badge_text_en" class="form-control @error('badge_text_en') is-invalid @enderror" dir="ltr" placeholder="English badge" value="{{ old('badge_text_en') }}">
                                @error('badge_text_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.scope_label') }}</label>
                                <select name="clinic_id" class="form-control @error('clinic_id') is-invalid @enderror">
                                    <option value="">{{ __('admin.banners.scope_all_option') }}</option>
                                    @foreach($clinics as $clinic)
                                        <option value="{{ $clinic->id }}" {{ old('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">{{ __('admin.banners.scope_hint') }}</small>
                                @error('clinic_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.title_label') }} <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" placeholder="{{ __('admin.banners.title_placeholder') }}" value="{{ old('title') }}" required>
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.title_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="title_en" class="form-control @error('title_en') is-invalid @enderror" dir="ltr" placeholder="English title" value="{{ old('title_en') }}">
                                @error('title_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.subtitle_label') }}</label>
                                <textarea name="subtitle" rows="2" class="form-control @error('subtitle') is-invalid @enderror" placeholder="{{ __('admin.banners.subtitle_placeholder') }}">{{ old('subtitle') }}</textarea>
                                @error('subtitle')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.subtitle_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <textarea name="subtitle_en" rows="2" class="form-control @error('subtitle_en') is-invalid @enderror" dir="ltr" placeholder="English subtitle">{{ old('subtitle_en') }}</textarea>
                                @error('subtitle_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.upload_image_label') }}</label>
                                <input type="file" name="image" class="form-control-file @error('image') is-invalid @enderror" accept="image/png,image/jpeg,image/jpg,image/webp">
                                <small class="form-text text-muted">{{ __('admin.banners.upload_image_hint') }}</small>
                                @error('image')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.image_url_label') }}</label>
                                <input type="url" name="image_path" class="form-control @error('image_path') is-invalid @enderror" placeholder="https://..." value="{{ old('image_path') }}">
                                @error('image_path')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.link_type_label') }} <span class="text-danger">*</span></label>
                                <select name="link_type" class="form-control @error('link_type') is-invalid @enderror" required>
                                    <option value="none" {{ old('link_type') === 'none' ? 'selected' : '' }}>{{ __('admin.banners.link_type_none') }}</option>
                                    <option value="route" {{ old('link_type') === 'route' ? 'selected' : '' }}>{{ __('admin.banners.link_type_route') }}</option>
                                    <option value="url" {{ old('link_type') === 'url' ? 'selected' : '' }}>{{ __('admin.banners.link_type_url') }}</option>
                                </select>
                                @error('link_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.link_action_label') }}</label>
                                <input type="text" name="link_action" class="form-control @error('link_action') is-invalid @enderror" placeholder="{{ __('admin.banners.link_action_placeholder') }}" value="{{ old('link_action') }}">
                                @error('link_action')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.bg_color_label') }}</label>
                                <input type="color" name="background_color" class="form-control" style="height: 38px; padding: 2px;" value="{{ old('background_color', '#10b981') }}">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.display_order_label') }}</label>
                                <input type="number" name="display_order" class="form-control" value="{{ old('display_order', 0) }}" min="0">
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.start_date_label') }}</label>
                                <input type="datetime-local" name="start_date" class="form-control" value="{{ old('start_date') }}">
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.end_date_label') }}</label>
                                <input type="datetime-local" name="end_date" class="form-control" value="{{ old('end_date') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <label class="form-check-label font-weight-bold">
                                    <input type="hidden" name="is_active" value="0">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                    {{ __('admin.banners.activate_immediately') }}
                                </label>
                            </div>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> {{ __('admin.banners.save_publish_btn') }}</button>
                            @adminRoute('admin.banners.index')<a class="btn btn-secondary" href="{{ route('admin.banners.index') }}"><i class="fa fa-arrow-left"></i> {{ __('admin.banners.cancel_back') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection
