@extends('layouts.admin.app')

@section('title')
{{ __('notifications.notifications') }}
@endsection

@section('content')
<style>
    /* Notifications Main Container */
    .notifications-stream {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    /* Modern Notification Card */
    .notification-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        padding: 16px 20px;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
        position: relative;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    @media (min-width: 768px) {
        .notification-card {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }
    .notification-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        border-color: #CBD5E1;
    }

    /* Unread Card Styling */
    .notification-card.is-unread {
        background: #F8FAFF;
        border-color: #DBEAFE;
    }
    html[dir="rtl"] .notification-card.is-unread {
        border-right: 4.5px solid #1E6BFF !important;
    }
    html[dir="ltr"] .notification-card.is-unread {
        border-left: 4.5px solid #1E6BFF !important;
    }

    /* Category Themed Avatars */
    .notif-avatar {
        width: 48px;
        height: 48px;
        min-width: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }
    .notification-card:hover .notif-avatar {
        transform: scale(1.06);
    }
    .notif-avatar.theme-success {
        background-color: #ECFDF5;
        border: 1px solid #A7F3D0;
        color: #059669;
    }
    .notif-avatar.theme-warning {
        background-color: #FFFBEB;
        border: 1px solid #FDE68A;
        color: #D97706;
    }
    .notif-avatar.theme-danger {
        background-color: #FEF2F2;
        border: 1px solid #FECACA;
        color: #DC2626;
    }
    .notif-avatar.theme-info {
        background-color: #EFF6FF;
        border: 1px solid #BFDBFE;
        color: #1E6BFF;
    }
    .notif-avatar.theme-primary {
        background-color: #F5F3FF;
        border: 1px solid #DDD6FE;
        color: #7C3AED;
    }
    .notif-avatar.theme-secondary {
        background-color: #F1F5F9;
        border: 1px solid #E2E8F0;
        color: #475569;
    }

    /* Content Typography */
    .notif-title {
        font-size: 15px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.4;
        margin: 0;
    }
    .notif-message {
        font-size: 13.5px;
        color: #475569;
        line-height: 1.6;
        margin-top: 5px;
        margin-bottom: 8px;
    }
    .notif-meta {
        font-size: 11.5px;
        color: #64748B;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
    }

    /* Modern Unread Pill */
    .unread-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 9px;
        font-size: 10.5px;
        font-weight: 700;
        color: #DC2626;
        background-color: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 999px;
        line-height: 14px;
    }
    .unread-pill .pulse-dot {
        width: 6px;
        height: 6px;
        background-color: #EF4444;
        border-radius: 50%;
        display: inline-block;
        margin-inline-end: 5px;
        animation: pulseDot 1.8s infinite;
    }
    @keyframes pulseDot {
        0% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.6); }
        70% { transform: scale(1); box-shadow: 0 0 0 4px rgba(239, 68, 68, 0); }
        100% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    /* Category Pill */
    .category-pill {
        display: inline-flex;
        align-items: center;
        padding: 2.5px 9px;
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        background-color: #F1F5F9;
        border: 1px solid #E2E8F0;
        border-radius: 6px;
        line-height: 14px;
    }

    /* Action Buttons */
    .notification-actions {
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
        margin-top: 12px;
    }
    @media (min-width: 768px) {
        .notification-actions {
            margin-top: 0;
            margin-inline-start: 16px;
        }
    }
    .notification-actions .btn-action-square {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        border: none !important;
        color: #fff !important;
        transition: all 0.2s ease !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08) !important;
        margin: 0 3px !important;
    }
    .notification-actions .btn-action-square:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 3px 6px rgba(0, 0, 0, 0.15) !important;
        color: #fff !important;
    }
    .notification-actions .btn-preview-link {
        height: 34px !important;
        padding: 0 14px !important;
        border-radius: 8px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border: none !important;
        color: #fff !important;
        transition: all 0.2s ease !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08) !important;
        margin: 0 3px !important;
    }
    .notification-actions .btn-preview-link:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 3px 6px rgba(0, 0, 0, 0.15) !important;
        color: #fff !important;
        text-decoration: none !important;
    }
</style>

    <div class="app-title">
        <div>
            <h1><span class="material-symbols-outlined align-middle ml-1">notifications_active</span> {{ __('notifications.notifications') }}</h1>
            <p class="text-muted mb-0" style="font-size: 13px;">{{ __('notifications.subtitle') }}</p>
        </div>
        <ul class="app-breadcrumb breadcrumb side">
            <li class="breadcrumb-item">@adminRoute('admin.dashboard')<a href="{{ route('admin.dashboard') }}"><i class="fa fa-home fa-lg"></i></a>@endadminRoute</li>
            <li class="breadcrumb-item active">{{ __('notifications.breadcrumb') }}</li>
        </ul>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="widget-small primary coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 32px;">notifications</i>
                <div class="info">
                    <h4>{{ __('notifications.total') }}</h4>
                    <p><b>{{ $stats['total'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-3">
            <div class="widget-small danger coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 32px;">mark_email_unread</i>
                <div class="info">
                    <h4>{{ __('notifications.unread') }}</h4>
                    <p><b>{{ $stats['unread'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-2 mb-3">
            <div class="widget-small success coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 28px;">add_business</i>
                <div class="info">
                    <h4>{{ __('notifications.clinics') }}</h4>
                    <p><b>{{ $stats['clinics'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-2 mb-3">
            <div class="widget-small info coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 28px;">phone_android</i>
                <div class="info">
                    <h4>{{ __('notifications.apps') }}</h4>
                    <p><b>{{ $stats['apps'] }}</b></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-2 mb-3">
            <div class="widget-small warning coloured-icon shadow-sm" style="border-radius: 10px;">
                <i class="icon material-symbols-outlined" style="font-size: 28px;">schedule</i>
                <div class="info">
                    <h4>{{ __('notifications.subscriptions') }}</h4>
                    <p><b>{{ $stats['subscriptions'] }}</b></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions & Filter Bar -->
    <div class="tile mb-4 shadow-sm" style="border-radius: 12px;">
        <div class="tile-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Filters Nav -->
                <div class="btn-group btn-group-toggle flex-wrap" data-toggle="buttons">
                    <a href="{{ route('admin.notifications.index') }}"
                       class="btn btn-sm {{ !request('type') && !request('status') ? 'btn-primary active font-weight-bold' : 'btn-outline-secondary' }}" style="border-radius: 6px; margin: 2px;">
                        {{ __('notifications.all') }} ({{ $stats['total'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['status' => 'unread']) }}"
                       class="btn btn-sm {{ request('status') === 'unread' ? 'btn-danger active font-weight-bold' : 'btn-outline-danger' }}" style="border-radius: 6px; margin: 2px;">
                        {{ __('notifications.unread') }} ({{ $stats['unread'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'clinic_created']) }}"
                       class="btn btn-sm {{ request('type') === 'clinic_created' ? 'btn-success active font-weight-bold' : 'btn-outline-success' }}" style="border-radius: 6px; margin: 2px;">
                        {{ __('notifications.clinics') }} ({{ $stats['clinics'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'clinic_app_build']) }}"
                       class="btn btn-sm {{ request('type') === 'clinic_app_build' ? 'btn-info active font-weight-bold' : 'btn-outline-info' }}" style="border-radius: 6px; margin: 2px;">
                        {{ __('notifications.apps') }} ({{ $stats['apps'] }})
                    </a>
                    <a href="{{ route('admin.notifications.index', ['type' => 'subscription_alert']) }}"
                       class="btn btn-sm {{ request('type') === 'subscription_alert' ? 'btn-warning active font-weight-bold' : 'btn-outline-warning' }}" style="border-radius: 6px; margin: 2px;">
                        {{ __('notifications.subscriptions') }} ({{ $stats['subscriptions'] }})
                    </a>
                </div>

                <!-- Global Action Buttons -->
                <div class="d-flex align-items-center" style="gap: 8px;">
                    @if($stats['unread'] > 0)
                        <form action="{{ route('admin.notifications.mark-all-read') }}" method="POST" class="d-inline-block m-0 mr-2">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 8px;">
                                <span class="material-symbols-outlined align-middle" style="font-size: 16px;">done_all</span> {{ __('notifications.mark_all_read') }}
                            </button>
                        </form>
                    @endif

                    @if($stats['total'] > $stats['unread'])
                        <form action="{{ route('admin.notifications.clear-read') }}" method="POST" class="delete-form d-inline-block m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="border-radius: 8px;">
                                <i class="fa fa-trash-o ml-1"></i> {{ __('notifications.clear_read') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications Stream -->
    @if($notifications->count() > 0)
        <div class="notifications-stream mb-4">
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
