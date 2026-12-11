@extends('layouts.admin.app')

@section('title', __('admin.push_templates.edit_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-edit"></i> {{ __('admin.push_templates.edit_header', ['name' => $pushTemplate->name]) }}</h1>
            <p>{{ __('admin.push_templates.edit_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.push_templates.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.push-templates.index')<a href="{{ route('admin.push-templates.index') }}">{{ __('admin.push_templates.edit_breadcrumb_list') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.push_templates.edit_breadcrumb') }}</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="tile">
                <h3 class="tile-title"><i class="fa fa-sliders"></i> {{ __('admin.push_templates.settings_title') }}</h3>
                <div class="tile-body">
                    @adminRoute('admin.push-templates.update')<form method="POST" action="{{ route('admin.push-templates.update', $pushTemplate->id) }}">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.push_templates.trigger_key_label') }}</label>
                            <input type="text" class="form-control" value="{{ $pushTemplate->trigger_key }}" disabled readonly>
                            <small class="form-text text-muted">{{ __('admin.push_templates.trigger_key_hint') }}</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.push_templates.name_label') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $pushTemplate->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.push_templates.name_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="name_en" class="form-control @error('name_en') is-invalid @enderror" dir="ltr" placeholder="English name" value="{{ old('name_en', $pushTemplate->name_en) }}">
                                @error('name_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="control-label font-weight-bold">{{ __('admin.push_templates.target_audience_label') }} <span class="text-danger">*</span></label>
                            <select name="target_audience" class="form-control @error('target_audience') is-invalid @enderror" required>
                                <option value="patient" {{ old('target_audience', $pushTemplate->target_audience) === 'patient' ? 'selected' : '' }}>{{ __('admin.push_templates.audience_patient_opt') }}</option>
                                <option value="doctor" {{ old('target_audience', $pushTemplate->target_audience) === 'doctor' ? 'selected' : '' }}>{{ __('admin.push_templates.audience_doctor_opt') }}</option>
                                <option value="all" {{ old('target_audience', $pushTemplate->target_audience) === 'all' ? 'selected' : '' }}>{{ __('admin.push_templates.audience_all_opt') }}</option>
                            </select>
                            @error('target_audience')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.push_templates.title_template_label') }} <span class="text-danger">*</span></label>
                                <input type="text" name="title_template" class="form-control @error('title_template') is-invalid @enderror" value="{{ old('title_template', $pushTemplate->title_template) }}" required>
                                @error('title_template')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.push_templates.title_template_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <input type="text" name="title_template_en" class="form-control @error('title_template_en') is-invalid @enderror" dir="ltr" placeholder="English title template" value="{{ old('title_template_en', $pushTemplate->title_template_en) }}">
                                @error('title_template_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.push_templates.body_template_label') }} <span class="text-danger">*</span></label>
                                <textarea name="body_template" rows="4" class="form-control @error('body_template') is-invalid @enderror" required>{{ old('body_template', $pushTemplate->body_template) }}</textarea>
                                @error('body_template')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="form-text text-muted">
                                    <strong>{{ __('admin.push_templates.available_vars_label') }}</strong>
                                    <code>{{ $pushTemplate->variables_hint }}</code>
                                </small>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="control-label font-weight-bold">{{ __('admin.push_templates.body_template_label') }} <small class="text-muted">{{ __('(اختياري — English)') }}</small></label>
                                <textarea name="body_template_en" rows="4" class="form-control @error('body_template_en') is-invalid @enderror" dir="ltr" placeholder="English body template">{{ old('body_template_en', $pushTemplate->body_template_en) }}</textarea>
                                @error('body_template_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <label class="form-check-label font-weight-bold">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $pushTemplate->is_active) ? 'checked' : '' }}>
                                    {{ __('admin.push_templates.is_active_checkbox') }}
                                </label>
                            </div>
                        </div>

                        <div class="tile-footer d-flex justify-content-between">
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> {{ __('admin.push_templates.save_changes_btn') }}</button>
                            @adminRoute('admin.push-templates.index')<a class="btn btn-secondary" href="{{ route('admin.push-templates.index') }}"><i class="fa fa-arrow-left"></i> {{ __('admin.push_templates.cancel_back') }}</a>@endadminRoute
                        </div>
                    </form>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection
