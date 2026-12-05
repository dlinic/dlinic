@extends('layouts.admin.app')

@section('title')
{{ __('notifications.notifications') }}
@endsection

@section('content')
    <div class="app-title">
        <div>
            <h1><span class="material-symbols-outlined align-middle">notifications_active</span> {{ __('notifications.notifications') }}</h1>
            <p class="text-muted mb-0 small">{{ __('notifications.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item">@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"><i class="fa fa-home fa-lg"></i></a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('notifications.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Stats Cards -->
    <div class="row" data-admin-kpi-grid>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3 mb-4">
            <div class="widget-small primary coloured-icon" data-admin-kpi-real>
                <i class="icon material-symbols-outlined">notifications</i>
                <div class="info">
                    <h4>{{ __('notifications.total') }}</h4>
                    <p><b>{{ $stats['total'] }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-3 mb-4">
            <div class="widget-small danger coloured-icon" data-admin-kpi-real>
                <i class="icon material-symbols-outlined">mark_email_unread</i>
                <div class="info">
                    <h4>{{ __('notifications.unread') }}</h4>
                    <p><b>{{ $stats['unread'] }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-xl-2 mb-4">
            <div class="widget-small success coloured-icon" data-admin-kpi-real>
                <i class="icon material-symbols-outlined">add_business</i>
                <div class="info">
                    <h4>{{ __('notifications.clinics') }}</h4>
                    <p><b>{{ $stats['clinics'] }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-12 col-sm-6 col-md-6 col-xl-2 mb-4">
            <div class="widget-small info coloured-icon" data-admin-kpi-real>
                <i class="icon material-symbols-outlined">phone_android</i>
                <div class="info">
                    <h4>{{ __('notifications.apps') }}</h4>
                    <p><b>{{ $stats['apps'] }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
        <div class="col-12 col-sm-12 col-md-6 col-xl-2 mb-4">
            <div class="widget-small warning coloured-icon" data-admin-kpi-real>
                <i class="icon material-symbols-outlined">schedule</i>
                <div class="info">
                    <h4>{{ __('notifications.subscriptions') }}</h4>
                    <p><b>{{ $stats['subscriptions'] }}</b></p>
                </div>
            </div>
            <x-admin.kpi-skeleton-card variant="widget" />
        </div>
    </div>

    <!-- Actions & Filter Bar -->
    <div class="tile mb-4">
        <div class="tile-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Filters Nav -->
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.notifications.index') }}" data-admin-skeleton-trigger
                       class="btn btn-sm {{ !request('type') && !request('status') ? 'btn-primary active font-weight-bold' : 'btn-outline-secondary' }}">
                        {{ __('notifications.all') }} ({{ $stats['total'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['status' => 'unread']) }}" data-admin-skeleton-trigger
                       class="btn btn-sm {{ request('status') === 'unread' ? 'btn-danger active font-weight-bold' : 'btn-outline-danger' }}">
                        {{ __('notifications.unread') }} ({{ $stats['unread'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'clinic_created']) }}" data-admin-skeleton-trigger
                       class="btn btn-sm {{ request('type') === 'clinic_created' ? 'btn-success active font-weight-bold' : 'btn-outline-success' }}">
                        {{ __('notifications.clinics') }} ({{ $stats['clinics'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'clinic_app_build']) }}" data-admin-skeleton-trigger
                       class="btn btn-sm {{ request('type') === 'clinic_app_build' ? 'btn-info active font-weight-bold' : 'btn-outline-info' }}">
                        {{ __('notifications.apps') }} ({{ $stats['apps'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'subscription_alert']) }}" data-admin-skeleton-trigger
                       class="btn btn-sm {{ request('type') === 'subscription_alert' ? 'btn-warning active font-weight-bold' : 'btn-outline-warning' }}">
                        {{ __('notifications.subscriptions') }} ({{ $stats['subscriptions'] }})
                    </a>
                </div>

                <!-- Global Action Buttons -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($stats['unread'] > 0)
                        <form action="{{ route('admin.notifications.mark-all-read') }}" method="POST" class="d-inline-block m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary font-weight-bold">
                                <span class="material-symbols-outlined sm">done_all</span> {{ __('notifications.mark_all_read') }}
                            </button>
                        </form>
                    @endif

                    @if($stats['total'] > $stats['unread'])
                        <form action="{{ route('admin.notifications.clear-read') }}" method="POST" class="delete-form d-inline-block m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold">
                                <i class="fa fa-trash-o"></i> {{ __('notifications.clear_read') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications Stream Skeleton -->
    <div id="notificationsStreamSkeleton" class="notifications-stream mb-4 is-skeleton-hidden" aria-hidden="true">
        @for($i = 0; $i < 6; $i++)
            <div class="notification-card">
                <div class="d-flex align-items-start" style="flex: 1; min-width: 0;">
                    <span class="skeleton skeleton-avatar" style="margin-inline-end: 16px;"></span>
                    <div style="flex: 1; min-width: 0;">
                        <span class="skeleton skeleton-text w-50 mb-2"></span>
                        <span class="skeleton skeleton-text w-100 mb-2"></span>
                        <span class="skeleton skeleton-text-sm w-25"></span>
                    </div>
                </div>
                <div class="notification-actions">
                    <span class="skeleton skeleton-btn"></span>
                </div>
            </div>
        @endfor
    </div>

    <!-- Notifications Stream -->
    @if($notifications->count() > 0)
        <div class="notifications-stream mb-4" id="notificationsStream">
            @foreach($notifications as $notification)
                @php
                    $data = $notification->data;
                    $isUnread = is_null($notification->read_at);
                    $color = $data['color'] ?? 'primary';
                    $icon = $data['icon'] ?? 'notifications';
                    $targetUrl = $data['url'] ?? null;
                    $type = $data['type'] ?? 'general';

                    // Dynamic theme class
                    $themeClass = match($color) {
                        'success' => 'theme-success',
                        'warning' => 'theme-warning',
                        'danger'  => 'theme-danger',
                        'info'    => 'theme-info',
                        'secondary' => 'theme-secondary',
                        default   => 'theme-primary'
                    };

                    // Category label
                    $categoryLabel = match($type) {
                        'clinic_created'    => __('notifications.type_clinic_created'),
                        'clinic_app_build'  => __('notifications.type_clinic_app_build'),
                        'subscription_alert'=> __('notifications.type_subscription_alert'),
                        default             => null
                    };
                @endphp
                <div class="notification-card {{ $isUnread ? 'is-unread' : 'is-read' }}">
                    <!-- Content (Avatar + Texts) -->
                    <div class="d-flex align-items-start" style="flex: 1; min-width: 0;">
                        <!-- Category Avatar -->
                        <div class="notif-avatar {{ $themeClass }}" style="margin-inline-end: 16px;">
                            <span class="material-symbols-outlined" style="font-size: 24px;">{{ $icon }}</span>
                        </div>

                        <!-- Details -->
                        <div style="flex: 1; min-width: 0;">
                            <!-- Header Row -->
                            <div class="d-flex align-items-center flex-wrap" style="margin-bottom: 4px;">
                                <h5 class="notif-title text-truncate" style="margin-inline-end: 10px;">
                                    {{ $data['title'] ?? __('notifications.admin_notification') }}
                                </h5>

                                @if($isUnread)
                                    <span class="unread-pill" style="margin-inline-end: 8px;">
                                        <span class="pulse-dot"></span> {{ __('notifications.new') }}
                                    </span>
                                @endif

                                @if($categoryLabel)
                                    <span class="category-pill">
                                        {{ $categoryLabel }}
                                    </span>
                                @endif
                            </div>

                            <!-- Body Text -->
                            <div class="notif-message">
                                {{ $data['message'] ?? '' }}
                            </div>

                            <!-- Meta info: Date & Time -->
                            <div class="notif-meta">
                                <span class="d-inline-flex align-items-center" style="margin-inline-end: 14px;">
                                    <i class="fa fa-calendar-o" style="margin-inline-end: 5px; opacity: 0.7;"></i>
                                    {{ $notification->created_at ? $notification->created_at->translatedFormat('l j F Y') : '' }}
                                </span>
                                <span class="d-inline-flex align-items-center" style="margin-inline-end: 14px;">
                                    <i class="fa fa-clock-o" style="margin-inline-end: 5px; opacity: 0.7;"></i>
                                    {{ $notification->created_at ? $notification->created_at->translatedFormat('h:i A') : '' }}
                                </span>
                                <span class="badge badge-light border text-secondary" style="font-size: 11px; padding: 3px 8px; border-radius: 6px;">
                                    <i class="fa fa-history" style="margin-inline-end: 4px; opacity: 0.7;"></i>
                                    {{ $notification->created_at ? $notification->created_at->diffForHumans() : '' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="notification-actions">
                        @if($targetUrl)
                            <form action="{{ route('admin.notifications.mark-read', $notification->id) }}" method="POST" class="d-inline-block m-0">
                                @csrf
                                <button type="submit"
                                        class="btn btn-primary btn-preview-link"
                                        title="{{ __('notifications.preview_and_navigate') }}">
                                    <i class="fa fa-external-link" style="margin-inline-end: 5px;"></i>
                                    <span>{{ __('notifications.preview') }}</span>
                                </button>
                            </form>
                        @endif

                        @if($isUnread)
                            <form action="{{ route('admin.notifications.mark-read', $notification->id) }}" method="POST" class="d-inline-block m-0">
                                @csrf
                                <button type="submit"
                                        class="btn btn-success btn-action-square"
                                        title="{{ __('notifications.mark_as_read') }}">
                                    <i class="fa fa-check"></i>
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('admin.notifications.destroy', $notification->id) }}" method="POST" class="delete-form d-inline-block m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="btn btn-danger btn-action-square"
                                    title="{{ __('notifications.delete_notification') }}">
                                <i class="fa fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        @if($notifications->hasPages())
            <div class="tile p-3 shadow-sm d-flex justify-content-center" style="border-radius: 12px;">
                {{ $notifications->appends(request()->query())->links() }}
            </div>
        @endif
    @else
        <div class="tile shadow-sm text-center py-5" style="border-radius: 12px;">
            <span class="material-symbols-outlined text-muted mb-2" style="font-size: 64px; opacity: 0.3;">notifications_off</span>
            <h4 class="text-dark font-weight-bold">{{ __('notifications.no_matching_notifications') }}</h4>
            <p class="text-muted" style="font-size: 13px;">{{ __('notifications.no_matching_notifications_desc') }}</p>
        </div>
    @endif

@endsection
