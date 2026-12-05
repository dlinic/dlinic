@extends('layouts.admin.app')

@section('title', __('admin.broadcasts.index_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-bullhorn"></i> {{ __('admin.broadcasts.index_header') }}</h1>
            <p>{{ __('admin.broadcasts.index_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.broadcasts.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.broadcasts.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Stats Row -->
    <div class="row mb-4" data-admin-kpi-grid>
        <div class="col-md-6 col-lg-3 mb-3 mb-lg-0">
            <div class="widget-small primary coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-mobile fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.broadcasts.total_devices') }}</h4>
                    <p><b>{{ number_format($totalAllTokens) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-6 col-lg-3 mb-3 mb-lg-0">
            <div class="widget-small info coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-user-plus fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.broadcasts.patient_devices') }}</h4>
                    <p><b>{{ number_format($totalPatientTokens) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-6 col-lg-3 mb-3 mb-md-0">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-user-md fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.broadcasts.staff_devices') }}</h4>
                    <p><b>{{ number_format($totalStaffTokens) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="widget-small danger coloured-icon" data-admin-kpi-real>
                <i class="icon fa fa-paper-plane fa-3x"></i>
                <div class="info">
                    <h4>{{ __('admin.broadcasts.past_campaigns') }}</h4>
                    <p><b>{{ number_format($totalBroadcasts) }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <div class="mb-3 d-flex justify-content-between align-items-center">
        @adminRoute('admin.platform-broadcasts.create')<a class="btn btn-primary" href="{{ route('admin.platform-broadcasts.create') }}">
            <i class="fa fa-plus-circle"></i> {{ __('admin.broadcasts.create_btn') }}
        </a>@endadminRoute
    </div>

    <!-- Broadcasts Table -->
    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <!-- Filters -->
                    @adminRoute('admin.platform-broadcasts.index')<form method="GET" action="{{ route('admin.platform-broadcasts.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <input type="text" name="search" class="form-control" placeholder="{{ __('admin.broadcasts.search_placeholder') }}" value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="target_audience" class="form-control">
                                    <option value="">{{ __('admin.broadcasts.all_audiences') }}</option>
                                    <option value="all" {{ request('target_audience') === 'all' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_all') }}</option>
                                    <option value="patients" {{ request('target_audience') === 'patients' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_patients') }}</option>
                                    <option value="doctors" {{ request('target_audience') === 'doctors' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_doctors') }}</option>
                                    <option value="clinic" {{ request('target_audience') === 'clinic' ? 'selected' : '' }}>{{ __('admin.broadcasts.audience_clinic') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <select name="platform" class="form-control">
                                    <option value="">{{ __('admin.broadcasts.all_platforms') }}</option>
                                    <option value="all" {{ request('platform') === 'all' ? 'selected' : '' }}>{{ __('admin.broadcasts.platform_all') }}</option>
                                    <option value="android" {{ request('platform') === 'android' ? 'selected' : '' }}>{{ __('admin.broadcasts.platform_android') }}</option>
                                    <option value="ios" {{ request('platform') === 'ios' ? 'selected' : '' }}>{{ __('admin.broadcasts.platform_ios') }}</option>
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> {{ __('admin.broadcasts.filter_btn') }}</button>
                            </div>
                        </div>
                    </form>@endadminRoute

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('admin.broadcasts.col_title') }}</th>
                                    <th>{{ __('admin.broadcasts.col_message') }}</th>
                                    <th>{{ __('admin.broadcasts.col_audience') }}</th>
                                    <th>{{ __('admin.broadcasts.col_platform') }}</th>
                                    <th>{{ __('admin.broadcasts.col_devices_count') }}</th>
                                    <th>{{ __('admin.broadcasts.col_sender') }}</th>
                                    <th>{{ __('admin.broadcasts.col_sent_at') }}</th>
                                    <th style="width: 100px;">{{ __('admin.broadcasts.col_details') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($broadcasts as $broadcast)
                                    <tr>
                                        <td>{{ $loop->iteration + ($broadcasts->currentPage() - 1) * $broadcasts->perPage() }}</td>
                                        <td><strong>{{ $broadcast->title }}</strong></td>
                                        <td>{{ Str::limit($broadcast->message, 70) }}</td>
                                        <td>
                                            <span class="badge badge-info">{{ $broadcast->target_audience_label }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary">{{ strtoupper($broadcast->platform) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-success">{{ __('admin.broadcasts.devices_badge', ['count' => number_format($broadcast->tokens_count)]) }}</span>
                                        </td>
                                        <td>{{ $broadcast->admin?->name ?? __('admin.broadcasts.system_admin') }}</td>
                                        <td dir="ltr" class="text-right">{{ $broadcast->created_at?->format('Y-m-d H:i') }}</td>
                                        <td>
                                            @adminRoute('admin.platform-broadcasts.show')<a class="btn btn-sm btn-info" href="{{ route('admin.platform-broadcasts.show', $broadcast) }}" title="{{ __('admin.broadcasts.view_details_tooltip') }}">
                                                <i class="fa fa-eye"></i>
                                            </a>@endadminRoute
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            <i class="fa fa-inbox fa-3x mb-2 d-block"></i>
                                            {{ __('admin.broadcasts.empty') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="9" />
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $broadcasts->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
