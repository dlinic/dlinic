@extends('layouts.admin.app')

@section('title', __('admin.banners.edit_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-edit"></i> {{ __('admin.banners.edit_header', ['title' => $banner->title]) }}</h1>
            <p>{{ __('admin.banners.edit_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.banners.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.banners.index')<a href="{{ route('admin.banners.index') }}">{{ __('admin.banners.breadcrumb') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.banners.edit_breadcrumb') }}</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-info-circle"></i> {{ __('admin.banners.edit_form_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.banners.update')<form method="POST" action="{{ route('admin.banners.update', $banner->id) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.badge_label') }}</label>
                                <input type="text" name="badge_text" class="form-control @error('badge_text') is-invalid @enderror" value="{{ old('badge_text', $banner->badge_text) }}">
                                @error('badge_text')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.badge_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="badge_text_en" class="form-control @error('badge_text_en') is-invalid @enderror" dir="ltr" placeholder="English badge" value="{{ old('badge_text_en', $banner->badge_text_en) }}">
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
                                        <option value="{{ $clinic->id }}" {{ old('clinic_id', $banner->clinic_id) == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                                    @endforeach
                                </select>
                                @error('clinic_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.title_label') }} <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $banner->title) }}" required>
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.title_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="title_en" class="form-control @error('title_en') is-invalid @enderror" dir="ltr" placeholder="English title" value="{{ old('title_en', $banner->title_en) }}">
                                @error('title_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.subtitle_label') }}</label>
                                <textarea name="subtitle" rows="2" class="form-control @error('subtitle') is-invalid @enderror">{{ old('subtitle', $banner->subtitle) }}</textarea>
                                @error('subtitle')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.subtitle_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <textarea name="subtitle_en" rows="2" class="form-control @error('subtitle_en') is-invalid @enderror" dir="ltr" placeholder="English subtitle">{{ old('subtitle_en', $banner->subtitle_en) }}</textarea>
                                @error('subtitle_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.replace_image_label') }}</label>
                                <input type="file" name="image" class="form-control-file @error('image') is-invalid @enderror" accept="image/png,image/jpeg,image/jpg,image/webp">
                                @if($banner->image_path)
                                    <div class="mt-2">
                                        <span class="text-muted small">{{ __('admin.banners.current_image_label') }}</span>
                                        <img src="{{ $banner->image_thumbnail_url }}" data-fallback-src="{{ $banner->image_url }}" alt="{{ $banner->title }}" width="144" height="60" loading="lazy" decoding="async" style="width: 144px; height: 60px; object-fit: cover; border-radius: 4px;" class="d-block mt-1">
                                    </div>
                                @endif
                                @error('image')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.external_image_url_label') }}</label>
                                <input type="text" name="image_path" class="form-control @error('image_path') is-invalid @enderror" value="{{ old('image_path', $banner->image_path) }}">
                                @error('image_path')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.link_type_label') }} <span class="text-danger">*</span></label>
                                <select name="link_type" class="form-control @error('link_type') is-invalid @enderror" required>
                                    <option value="none" {{ old('link_type', $banner->link_type) === 'none' ? 'selected' : '' }}>{{ __('admin.banners.link_type_none') }}</option>
                                    <option value="route" {{ old('link_type', $banner->link_type) === 'route' ? 'selected' : '' }}>{{ __('admin.banners.link_type_route') }}</option>
                                    <option value="url" {{ old('link_type', $banner->link_type) === 'url' ? 'selected' : '' }}>{{ __('admin.banners.link_type_url') }}</option>
                                </select>
                                @error('link_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.link_action_label') }}</label>
                                <input type="text" name="link_action" class="form-control @error('link_action') is-invalid @enderror" value="{{ old('link_action', $banner->link_action) }}">
                                @error('link_action')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.bg_color_label') }}</label>
                                <input type="color" name="background_color" class="form-control" style="height: 38px; padding: 2px;" value="{{ old('background_color', $banner->background_color) }}">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.display_order_label') }}</label>
                                <input type="number" name="display_order" class="form-control" value="{{ old('display_order', $banner->display_order) }}" min="0">
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.start_date_label') }}</label>
                                <input type="datetime-local" name="start_date" class="form-control" value="{{ old('start_date', $banner->start_date ? $banner->start_date->format('Y-m-d\TH:i') : '') }}">
                            </div>

                            <div class="col-md-4 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.banners.end_date_label') }}</label>
                                <input type="datetime-local" name="end_date" class="form-control" value="{{ old('end_date', $banner->end_date ? $banner->end_date->format('Y-m-d\TH:i') : '') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <label class="form-check-label font-weight-bold">
                                    <input type="hidden" name="is_active" value="0">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $banner->is_active) ? 'checked' : '' }}>
                                    {{ __('admin.banners.activate_banner') }}
                                </label>
                            </div>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> {{ __('admin.banners.save_changes_btn') }}</button>
                            @adminRoute('admin.banners.index')<a class="btn btn-secondary" href="{{ route('admin.banners.index') }}"><i class="fa fa-arrow-left"></i> {{ __('admin.banners.cancel_back') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection
