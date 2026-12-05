@extends('layouts.admin.app')

@section('title', __('admin.push_templates.index_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-cogs"></i> {{ __('admin.push_templates.index_header') }}</h1>
            <p>{{ __('admin.push_templates.index_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.push_templates.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.push_templates.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Info Banner -->
    <div class="alert alert-info shadow-sm mb-4">
        <i class="fa fa-info-circle mr-2"></i>
        {!! __('admin.push_templates.admin_note') !!}
    </div>

    <div class="tile mb-4">
        <div class="tile-title-w-btn d-flex justify-content-between align-items-center mb-3">
            <h3 class="title">{{ __('admin.push_templates.available_triggers') }}</h3>
        </div>

        <div class="tile-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('admin.push_templates.col_name') }}</th>
                            <th>{{ __('admin.push_templates.col_key') }}</th>
                            <th>{{ __('admin.push_templates.col_audience') }}</th>
                            <th>{{ __('admin.push_templates.col_title') }}</th>
                            <th>{{ __('admin.push_templates.col_body') }}</th>
                            <th>{{ __('admin.push_templates.col_variables') }}</th>
                            <th>{{ __('admin.push_templates.col_status') }}</th>
                            <th>{{ __('admin.push_templates.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $template)
                            <tr>
                                <td>{{ $template->id }}</td>
                                <td><strong>{{ $template->name }}</strong></td>
                                <td><code>{{ $template->trigger_key }}</code></td>
                                <td>
                                    @if($template->target_audience === 'patient')
                                        <span class="badge badge-info"><i class="fa fa-user"></i> {{ __('admin.push_templates.audience_patients') }}</span>
                                    @elseif($template->target_audience === 'doctor')
                                        <span class="badge badge-warning text-dark"><i class="fa fa-user-md"></i> {{ __('admin.push_templates.audience_doctors') }}</span>
                                    @else
                                        <span class="badge badge-secondary"><i class="fa fa-users"></i> {{ __('admin.push_templates.audience_all') }}</span>
                                    @endif
                                </td>
                                <td>{{ $template->title_template }}</td>
                                <td style="max-width: 320px;">
                                    <small class="text-muted">{{ $template->body_template }}</small>
                                </td>
                                <td>
                                    <small class="text-primary font-italic">{{ $template->variables_hint }}</small>
                                </td>
                                <td>
                                    @if($template->is_active)
                                        <span class="badge badge-success"><i class="fa fa-check-circle"></i> {{ __('admin.push_templates.status_active') }}</span>
                                    @else
                                        <span class="badge badge-danger"><i class="fa fa-times-circle"></i> {{ __('admin.push_templates.status_inactive') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @adminRoute('admin.push-templates.edit')<a href="{{ route('admin.push-templates.edit', $template->id) }}" class="btn btn-sm btn-primary" title="{{ __('admin.push_templates.edit_tooltip') }}">
                                            <i class="fa fa-edit"></i>
                                        </a>@endadminRoute
                                        @adminRoute('admin.push-templates.toggle-status')<form method="POST" action="{{ route('admin.push-templates.toggle-status', $template->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $template->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $template->is_active ? __('admin.push_templates.disable_tooltip') : __('admin.push_templates.enable_tooltip') }}">
                                                <i class="fa {{ $template->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                            </button>
                                        </form>@endadminRoute
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted p-4">{{ __('admin.push_templates.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <x-admin.table-skeleton :rows="6" :cols="9" />
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $templates->links() }}
            </div>
        </div>
    </div>
@endsection
