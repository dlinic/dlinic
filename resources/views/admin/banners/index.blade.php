@extends('layouts.admin.app')

@section('title', __('admin.banners.index_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-picture-o"></i> {{ __('admin.banners.index_header') }}</h1>
            <p>{{ __('admin.banners.index_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.banners.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.banners.breadcrumb') }}</li>
        </ul>
    </div>

    <div class="mb-3 d-flex justify-content-between align-items-center">
        @adminRoute('admin.banners.create')<a class="btn btn-primary" href="{{ route('admin.banners.create') }}">
            <i class="fa fa-plus-circle"></i> {{ __('admin.banners.add_btn') }}
        </a>@endadminRoute
    </div>

    <!-- Filters Section -->
    <div class="tile mb-4">
        <div class="tile-body">
            @adminRoute('admin.banners.index')<form method="GET" action="{{ route('admin.banners.index') }}">
                <div class="row">
                    <div class="col-12 col-md-6 col-xl-4 form-group mb-xl-0">
                        <label>{{ __('admin.banners.search_label') }}</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('admin.banners.search_placeholder') }}" value="{{ request('search') }}">
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('admin.banners.clinic_label') }}</label>
                        <select name="clinic_id" class="form-control form-control-sm">
                            <option value="">{{ __('admin.banners.all_clinics') }}</option>
                            @foreach($clinics as $clinic)
                                <option value="{{ $clinic->id }}" {{ request('clinic_id') == $clinic->id ? 'selected' : '' }}>{{ $clinic->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3 col-xl-3 form-group mb-xl-0">
                        <label>{{ __('admin.banners.status_label') }}</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">{{ __('admin.banners.all_statuses') }}</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('admin.banners.active_only') }}</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('admin.banners.inactive_only') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-xl-2 form-group mb-0 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fa fa-search"></i> {{ __('admin.banners.filter_btn') }}</button>
                        @adminRoute('admin.banners.index')<a href="{{ route('admin.banners.index') }}" data-admin-skeleton-trigger class="btn btn-secondary btn-sm flex-fill"><i class="fa fa-refresh"></i> {{ __('admin.banners.reset_btn') }}</a>@endadminRoute
                    </div>
                </div>
            </form>@endadminRoute
        </div>
    </div>

    <!-- Banners Table -->
    <div class="tile">
        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('admin.banners.col_preview') }}</th>
                            <th>{{ __('admin.banners.col_title') }}</th>
                            <th>{{ __('admin.banners.col_scope') }}</th>
                            <th>{{ __('admin.banners.col_badge') }}</th>
                            <th>{{ __('admin.banners.col_link') }}</th>
                            <th>{{ __('admin.banners.col_order') }}</th>
                            <th>{{ __('admin.banners.col_status') }}</th>
                            <th>{{ __('admin.banners.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($banners as $banner)
                            <tr>
                                <td>{{ $banner->id }}</td>
                                <td style="width: 140px; text-align: center;">
                                    <div style="background-color: {{ $banner->background_color }}; border-radius: 8px; padding: 4px; display: inline-block;">
                                        @if($banner->image_path)
                                            <img src="{{ $banner->image_thumbnail_url }}" data-fallback-src="{{ $banner->image_url }}" alt="{{ $banner->title }}" width="120" height="50" loading="lazy" decoding="async" style="width: 120px; height: 50px; object-fit: cover; border-radius: 6px;">
                                        @else
                                            <div style="width: 120px; height: 50px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 11px;">
                                                <i class="fa fa-image mr-1"></i> {{ __('admin.banners.text_only') }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $banner->title }}</strong>
                                    @if($banner->subtitle)
                                        <div class="text-muted small">{{ Str::limit($banner->subtitle, 60) }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($banner->clinic)
                                        <span class="badge badge-info">{{ $banner->clinic->name }}</span>
                                    @else
                                        <span class="badge badge-dark">{{ __('admin.banners.global_platform') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($banner->badge_text)
                                        <span class="badge badge-success">{{ $banner->badge_text }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <small>
                                        <span class="badge badge-light border">{{ strtoupper($banner->link_type) }}</span>
                                        @if($banner->link_action)
                                            <code>{{ $banner->link_action }}</code>
                                        @endif
                                    </small>
                                </td>
                                <td>{{ $banner->display_order }}</td>
                                <td>
                                    @if($banner->is_active)
                                        <span class="badge badge-success">{{ __('admin.banners.status_active') }}</span>
                                    @else
                                        <span class="badge badge-secondary">{{ __('admin.banners.status_inactive') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @adminRoute('admin.banners.edit')<a href="{{ route('admin.banners.edit', $banner->id) }}" class="btn btn-sm btn-primary" title="{{ __('admin.banners.edit_tooltip') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute
                                        @adminRoute('admin.banners.toggle-status')<form method="POST" action="{{ route('admin.banners.toggle-status', $banner->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $banner->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $banner->is_active ? __('admin.banners.disable_tooltip') : __('admin.banners.enable_tooltip') }}">
                                                <i class="fa {{ $banner->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                            </button>
                                        </form>@endadminRoute
                                        @adminRoute('admin.banners.destroy')<form method="POST" action="{{ route('admin.banners.destroy', $banner->id) }}" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('admin.banners.delete_confirm'))) }});">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin.banners.delete_tooltip') }}">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>@endadminRoute
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">{{ __('admin.banners.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <x-admin.table-skeleton :rows="6" :cols="9" />
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $banners->links() }}
            </div>
        </div>
    </div>
@endsection
