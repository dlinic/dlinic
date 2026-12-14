@php
    $currentAdmin = auth('web')->user();
    $systemMenu = collect([
        ['admin.admins.index', __('admin.menu.admins'), 'admin_panel_settings'],
        ['admin.roles.index', __('admin.menu.roles'), 'security'],
    ])->filter(fn ($item) => \App\Support\AdminAccess::routeAllowed($currentAdmin, $item[0]));
    $landingMenu = collect([
        ['admin.landing-page.index', __('admin.menu.landing_page'), 'web'],
        ['admin.app-content.index', __('admin.menu.app_content'), 'edit_note'],
        ['admin.landing-messages.index', __('admin.menu.landing_messages'), 'mail'],
    ])->filter(fn ($item) => \App\Support\AdminAccess::routeAllowed($currentAdmin, $item[0]));
    $unreadLandingMessages = 0;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('landing_contact_messages')) {
            $unreadLandingMessages = \App\Models\LandingContactMessage::where('status', 'new')->count();
        }
    } catch (\Throwable) {}
    $adminMenu = [
        ['admin.dashboard', __('admin.menu.dashboard'), 'grid_view'],
        ['admin.clinics.index', __('admin.menu.clinics'), 'local_hospital'],
        ['admin.branches.index', __('admin.menu.branches'), 'location_on'],
        ['admin.specialties.index', __('admin.menu.specialties'), 'medical_services'],
        ['admin.doctor-kyc.index', __('admin.menu.doctor_kyc'), 'verified_user'],
        ['admin.packages.index', __('admin.menu.packages'), 'inventory_2'],
        ['admin.features.index', __('admin.menu.features'), 'extension'],
        ['admin.permissions.index', __('admin.menu.permissions'), 'key'],
        ['admin.clinic-features.index', __('admin.menu.clinic_features'), 'toggle_on'],
        ['admin.subscriptions.index', __('admin.menu.subscriptions'), 'receipt_long'],
        ['admin.patient-payments.index', __('admin.menu.patient_payments'), 'payments'],
        ['admin.platform-payment.index', __('admin.menu.platform_payment'), 'account_balance'],
        ['admin.clinic-payment-gateways.index', __('admin.menu.clinic_payment_gateways'), 'credit_card'],
        ['admin.clinic-apps.index', __('admin.menu.clinic_apps'), 'smartphone'],
        ['admin.app-versions.index', __('admin.menu.app_versions'), 'system_update'],
        ['admin.platform-monitor.modes', __('admin.menu.app_modes'), 'settings'],
        ['admin.clinic-apps.telemetry', __('admin.menu.crash_reports'), 'bug_report'],
        ['admin.mobile-sessions.index', __('admin.menu.mobile_sessions'), 'devices'],
        ['admin.banners.index', __('admin.menu.banners'), 'view_carousel'],
        ['admin.storage.index', __('admin.menu.media_storage'), 'cloud_sync'],
        ['admin.maintenance.index', __('admin.menu.maintenance'), 'build_circle'],
        ['admin.platform-broadcasts.index', __('admin.menu.broadcasts'), 'campaign'],
        ['admin.push-templates.index', __('admin.menu.push_templates'), 'dynamic_feed'],
        ['admin.platform-monitor.devices', __('admin.menu.devices_monitor'), 'devices_other'],
        ['admin.platform-monitor.telehealth', __('admin.menu.telehealth_monitor'), 'video_chat'],
        ['admin.turn-usage.index', __('admin.menu.turn_usage'), 'data_usage'],
        ['admin.sms-monitor.index', __('admin.menu.sms_monitor'), 'sms'],
        ['admin.account-deletion-requests.index', __('admin.menu.account_deletion'), 'person_remove'],
        ['admin.moderation.index', __('admin.menu.moderation'), 'policy'],
        ['admin.notifications.index', __('admin.menu.notifications'), 'notifications'],
    ];
@endphp
<!-- Sidebar menu-->
<div class="app-sidebar__overlay" data-toggle="sidebar"></div>

<aside class="app-sidebar">
    <a href="{{ route('admin.profile.edit') }}" class="app-sidebar__user text-decoration-none" title="{{ __('auth.profile') }}">
        <div class="app-sidebar__user-avatar">
            <span>{{ mb_substr($currentAdmin->name, 0, 1) }}</span>
            <span class="user-status-dot" title="{{ __('admins.online_now') }}"></span>
        </div>
        <div class="app-sidebar__user-info">
            <p class="app-sidebar__user-name" title="{{ $currentAdmin->name }}">{{ $currentAdmin->name }}</p>
            <p class="app-sidebar__user-email" title="{{ $currentAdmin->email }}" dir="ltr">{{ $currentAdmin->email }}</p>
            <span class="badge badge-light text-primary mt-1 app-sidebar__role-badge">{{ $currentAdmin->adminRoleLabel() }}</span>
        </div>
    </a>

    <ul class="app-menu">
        @if($systemMenu->isNotEmpty())
            <li class="app-menu__section"><span>{{ __('admin.menu.system_section') }}</span></li>
            @foreach($systemMenu as [$menuRoute, $menuLabel, $menuIcon])
                <li>
                    <a class="app-menu__item {{ request()->routeIs($menuRoute) ? 'active' : '' }}" href="{{ route($menuRoute) }}">
                        <span class="material-symbols-outlined app-menu__icon">{{ $menuIcon }}</span>
                        <span class="app-menu__label">{{ $menuLabel }}</span>
                    </a>
                </li>
            @endforeach
        @endif
        @if($landingMenu->isNotEmpty())
            <li class="app-menu__section"><span>{{ __('admin.menu.landing_section') }}</span></li>
            @foreach($landingMenu as [$menuRoute, $menuLabel, $menuIcon])
                <li>
                    <a class="app-menu__item {{ request()->routeIs($menuRoute === 'admin.landing-messages.index' ? 'admin.landing-messages.*' : $menuRoute) ? 'active' : '' }}" href="{{ route($menuRoute) }}">
                        <span class="material-symbols-outlined app-menu__icon">{{ $menuIcon }}</span>
                        <span class="app-menu__label">{{ $menuLabel }}</span>
                        @if($menuRoute === 'admin.landing-messages.index' && $unreadLandingMessages > 0)
                            <span class="badge badge-danger ml-auto">{{ $unreadLandingMessages }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        @endif
        <li class="app-menu__section"><span>{{ __('admin.menu.dashboard_section') }}</span></li>
        @foreach($adminMenu as [$menuRoute, $menuLabel, $menuIcon])
            @if(\App\Support\AdminAccess::routeAllowed($currentAdmin, $menuRoute))
                <li>
                    <a class="app-menu__item {{ request()->routeIs($menuRoute) ? 'active' : '' }}" href="{{ route($menuRoute) }}">
                        <span class="material-symbols-outlined app-menu__icon">{{ $menuIcon }}</span>
                        <span class="app-menu__label">{{ $menuLabel }}</span>
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</aside>
