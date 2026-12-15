@extends('layouts.admin.app')

@section('title', __('admin.app_versions.index_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-code-fork"></i> {{ __('admin.app_versions.index_header') }}</h1>
            <p>{{ __('admin.app_versions.index_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.app_versions.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.app_versions.breadcrumb') }}</li>
        </ul>
    </div>

    <div class="mb-3">
        @adminRoute('admin.app-versions.create')<a class="btn btn-primary" href="{{ route('admin.app-versions.create') }}">
            <i class="fa fa-plus-circle"></i> {{ __('admin.app_versions.add_rule_btn') }}
        </a>@endadminRoute
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tile">
                <div class="tile-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('admin.app_versions.col_platform') }}</th>
                                    <th>{{ __('admin.app_versions.col_app_type') }}</th>
                                    <th>{{ __('admin.app_versions.col_min_version') }}</th>
                                    <th>{{ __('admin.app_versions.col_latest_version') }}</th>
                                    <th>{{ __('admin.app_versions.col_force_update') }}</th>
                                    <th>{{ __('admin.app_versions.col_store_links') }}</th>
                                    <th>{{ __('admin.app_versions.col_status') }}</th>
                                    <th style="width: 150px;">{{ __('admin.app_versions.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($versions as $version)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="badge badge-primary">{{ strtoupper($version->platform) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">
                                                {{ match($version->app_type) {
                                                    'patient' => __('admin.app_versions.type_patient'),
                                                    'doctor'  => __('admin.app_versions.type_doctor'),
                                                    default   => __('admin.app_versions.type_unified')
                                                } }}
                                            </span>
                                        </td>
                                        <td>
                                            <code class="font-weight-bold text-danger">{{ $version->min_supported_version }}</code>
                                        </td>
                                        <td>
                                            <code class="font-weight-bold text-success">{{ $version->latest_version }}</code>
                                        </td>
                                        <td>
                                            @adminRoute('admin.app-versions.toggle-force')<form method="POST" action="{{ route('admin.app-versions.toggle-force', $version) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $version->is_force_update ? 'btn-danger' : 'btn-outline-secondary' }}" title="{{ __('admin.app_versions.toggle_force_tooltip') }}">
                                                    <i class="fa {{ $version->is_force_update ? 'fa-lock' : 'fa-unlock' }}"></i>
                                                    {{ $version->is_force_update ? __('admin.app_versions.force_active') : __('admin.app_versions.optional') }}
                                                </button>
                                            </form>@endadminRoute
                                        </td>
                                        <td>
                                            @if($version->google_play_url)
                                                <a href="{{ $version->google_play_url }}" target="_blank" rel="noopener noreferrer" class="badge badge-success p-1 mr-1" title="Google Play">
                                                    <i class="fa fa-android"></i> Play Store
                                                </a>
                                            @endif
                                            @if($version->app_store_url)
                                                <a href="{{ $version->app_store_url }}" target="_blank" rel="noopener noreferrer" class="badge badge-dark p-1" title="App Store">
                                                    <i class="fa fa-apple"></i> App Store
                                                </a>
                                            @endif
                                            @if(!$version->google_play_url && !$version->app_store_url)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @adminRoute('admin.app-versions.toggle-active')<form method="POST" action="{{ route('admin.app-versions.toggle-active', $version) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="badge border-0 {{ $version->is_active ? 'badge-success' : 'badge-danger' }}" style="cursor: pointer;">
                                                    {{ $version->is_active ? __('admin.app_versions.active') : __('admin.app_versions.inactive') }}
                                                </button>
                                            </form>@endadminRoute
                                        </td>
                                        <td>
                                            @adminRoute('admin.app-versions.edit')<a class="btn btn-sm btn-dark" href="{{ route('admin.app-versions.edit', $version) }}" title="{{ __('admin.app_versions.edit_tooltip') }}">
                                                <i class="fa fa-edit"></i>
                                            </a>@endadminRoute
                                            @adminRoute('admin.app-versions.destroy')<form action="{{ route('admin.app-versions.destroy', $version) }}" method="POST" class="d-inline" data-on-submit="return confirm({{ Js::from((string) (__('admin.app_versions.delete_confirm'))) }});">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="{{ __('admin.app_versions.delete_tooltip') }}">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>@endadminRoute
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            <i class="fa fa-mobile-phone fa-3x mb-2 d-block"></i>
                                            {{ __('admin.app_versions.empty') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <x-admin.table-skeleton :rows="6" :cols="9" />
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $versions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
