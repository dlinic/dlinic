@extends('layouts.admin.app')

@section('title', __('admin.broadcasts.show_title'))

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-info-circle"></i> {{ __('admin.broadcasts.show_header') }}</h1>
            <p>{{ __('admin.broadcasts.show_subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb">
            <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i> @adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}">{{ __('admin.broadcasts.home') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item">@adminRoute('admin.platform-broadcasts.index')<a href="{{ route('admin.platform-broadcasts.index') }}">{{ __('admin.broadcasts.breadcrumb') }}</a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('admin.broadcasts.show_breadcrumb', ['id' => $platformBroadcast->id]) }}</li>
        </ul>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="tile">
                <h3 class="tile-title border-bottom pb-2">{{ $platformBroadcast->title }}</h3>
                <div class="tile-body">
                    <div class="form-group">
                        <label class="font-weight-bold">{{ __('admin.broadcasts.sent_message_label') }}</label>
                        <div class="p-3 bg-light rounded border">
                            {{ $platformBroadcast->message }}
                        </div>
                    </div>

                    <table class="table table-bordered">
                        <tr>
                            <th style="width: 30%;">{{ __('admin.broadcasts.col_audience') }}</th>
                            <td><span class="badge badge-info">{{ $platformBroadcast->target_audience_label }}</span></td>
                        </tr>
                        @if($platformBroadcast->clinic)
                        <tr>
                            <th>{{ __('admin.broadcasts.target_clinic_label') }}</th>
                            <td>{{ $platformBroadcast->clinic->name }}</td>
                        </tr>
                        @endif
                        <tr>
                            <th>{{ __('admin.broadcasts.os_label') }}</th>
                            <td><span class="badge badge-secondary">{{ strtoupper($platformBroadcast->platform) }}</span></td>
                        </tr>
                        <tr>
                            <th>{{ __('admin.broadcasts.target_devices_label') }}</th>
                            <td><span class="badge badge-success">{{ __('admin.broadcasts.devices_badge', ['count' => number_format($platformBroadcast->tokens_count)]) }}</span></td>
                        </tr>
                        <tr>
                            <th>{{ __('admin.broadcasts.accepted_devices_label') }}</th>
                            <td>{{ number_format((int) ($platformBroadcast->metadata['succeeded_tokens_count'] ?? 0)) }}</td>
                        </tr>
                        @if(($platformBroadcast->metadata['unknown_tokens_count'] ?? 0) > 0 || ($platformBroadcast->metadata['legacy_delivery_unknown'] ?? false))
                        <tr>
                            <th>{{ __('admin.broadcasts.unknown_devices_label') }}</th>
                            <td class="text-warning">
                                {{ number_format((int) ($platformBroadcast->metadata['unknown_tokens_count'] ?? 0)) }}
                                <p class="mb-0">{{ __('admin.broadcasts.unknown_delivery_help') }}</p>
                            </td>
                        </tr>
                        @endif
                        <tr>
                            <th>{{ __('admin.broadcasts.delivery_status_label') }}</th>
                            <td>
                                @php
                                    $statusConfig = match ($platformBroadcast->status) {
                                        'completed' => ['badge-success', __('admin.broadcasts.status_completed')],
                                        'queued' => ['badge-info', __('admin.broadcasts.status_queued')],
                                        'processing' => ['badge-warning', __('admin.broadcasts.status_processing')],
                                        'partially_failed' => ['badge-warning', __('admin.broadcasts.status_partially_failed')],
                                        'failed' => ['badge-danger', __('admin.broadcasts.status_failed')],
                                        default => ['badge-secondary', $platformBroadcast->status],
                                    };
                                @endphp
                                <span class="badge {{ $statusConfig[0] }}">{{ $statusConfig[1] }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>{{ __('admin.broadcasts.sender_label') }}</th>
                            <td>{{ $platformBroadcast->admin?->name ?? __('admin.broadcasts.system_admin') }} ({{ $platformBroadcast->admin?->email ?? '-' }})</td>
                        </tr>
                        <tr>
                            <th>{{ __('admin.broadcasts.sent_at_label') }}</th>
                            <td dir="ltr" class="text-right">{{ $platformBroadcast->created_at?->format('Y-m-d H:i:s') }} ({{ $platformBroadcast->created_at?->diffForHumans() }})</td>
                        </tr>
                    </table>
                </div>
                <div class="tile-footer">
                    @adminRoute('admin.platform-broadcasts.index')<a href="{{ route('admin.platform-broadcasts.index') }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-right"></i> {{ __('admin.broadcasts.back_to_list') }}
                    </a>@endadminRoute
                </div>
            </div>
        </div>
    </div>
@endsection
