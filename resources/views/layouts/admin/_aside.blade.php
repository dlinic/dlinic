<!-- Sidebar menu-->
<div class="app-sidebar__overlay" data-toggle="sidebar"></div>

<aside class="app-sidebar">
    <a href="{{ route('admin.profile.edit') }}" class="app-sidebar__user text-decoration-none" title="{{ __('auth.profile') }}">
        <div class="app-sidebar__user-avatar">
            <span>{{ mb_substr(auth('web')->user()->name, 0, 1) }}</span>
            <span class="user-status-dot" title="{{ __('admins.online_now') }}"></span>
        </div>
        <div class="app-sidebar__user-info">
            <p class="app-sidebar__user-name" title="{{ auth('web')->user()->name }}">{{ auth('web')->user()->name }}</p>
            <p class="app-sidebar__user-email" title="{{ auth('web')->user()->email }}" dir="ltr">{{ auth('web')->user()->email }}</p>
        </div>
    </a>

    <ul class="app-menu">
        <!-- 1. General Section -->
        <li class="app-menu__section">
            <span>{{ __('admins.home') }}</span>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <span class="material-symbols-outlined app-menu__icon">grid_view</span>
                <span class="app-menu__label">{{ __('admins.home') }}</span>
            </a>
        </li>

        <!-- 2. System & Clinics Management -->
        <li class="app-menu__section">
            <span>{{ __('clinics.clinics') }}</span>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.clinics.*') ? 'active' : '' }}" href="{{ route('admin.clinics.index') }}">
                <span class="material-symbols-outlined app-menu__icon">local_hospital</span>
                <span class="app-menu__label">{{ __('clinics.clinics') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.doctor-kyc.*') ? 'active' : '' }}" href="{{ route('admin.doctor-kyc.index') }}">
                <span class="material-symbols-outlined app-menu__icon">verified_user</span>
                <span class="app-menu__label">اعتماد تراخيص الأطباء (KYC)</span>
                @php
                    $pendingKycAside = \Illuminate\Support\Facades\Schema::hasTable('clinic_staff') 
                        ? \App\Models\ClinicStaff::where('staff_type', 'doctor')->where('kyc_status', 'pending')->count() 
                        : 0;
                @endphp
                @if($pendingKycAside > 0)
                    <span class="badge badge-warning badge-pill mr-auto ml-1" style="font-size: 10px;">{{ $pendingKycAside }}</span>
                @endif
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.branches.*') ? 'active' : '' }}" href="{{ route('admin.branches.index') }}">
                <span class="material-symbols-outlined app-menu__icon">location_on</span>
                <span class="app-menu__label">{{ __('branches.branches') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.specialties.*') ? 'active' : '' }}" href="{{ route('admin.specialties.index') }}">
                <span class="material-symbols-outlined app-menu__icon">medical_services</span>
                <span class="app-menu__label">{{ __('specialties.specialties') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.admins.*') ? 'active' : '' }}" href="{{ route('admin.admins.index') }}">
                <span class="material-symbols-outlined app-menu__icon">admin_panel_settings</span>
                <span class="app-menu__label">{{ __('admins.admins') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}">
                <span class="material-symbols-outlined app-menu__icon">lock_person</span>
                <span class="app-menu__label">{{ __('permissions.permissions') }}</span>
            </a>
        </li>

        <!-- 3. Packages & Subscriptions -->
        <li class="app-menu__section">
            <span>{{ __('subscriptions.subscriptions') }}</span>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}">
                <span class="material-symbols-outlined app-menu__icon">inventory_2</span>
                <span class="app-menu__label">{{ __('packages.packages') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.features.*') ? 'active' : '' }}" href="{{ route('admin.features.index') }}">
                <span class="material-symbols-outlined app-menu__icon">extension</span>
                <span class="app-menu__label">{{ __('features.features') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.clinic-features.*') ? 'active' : '' }}" href="{{ route('admin.clinic-features.index') }}">
                <span class="material-symbols-outlined app-menu__icon">toggle_on</span>
                <span class="app-menu__label">{{ __('features.clinic_feature_flags') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" href="{{ route('admin.subscriptions.index') }}">
                <span class="material-symbols-outlined app-menu__icon">loyalty</span>
                <span class="app-menu__label">{{ __('subscriptions.subscriptions') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.patient-payments.*') ? 'active' : '' }}" href="{{ route('admin.patient-payments.index') }}">
                <span class="material-symbols-outlined app-menu__icon">payments</span>
                <span class="app-menu__label">{{ __('subscriptions.patient_payments') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.platform-payment.*') ? 'active' : '' }}" href="{{ route('admin.platform-payment.index') }}">
                <span class="material-symbols-outlined app-menu__icon">account_balance</span>
                <span class="app-menu__label">{{ __('subscriptions.platform_payment_gateway') }}</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.clinic-payment-gateways.*') ? 'active' : '' }}" href="{{ route('admin.clinic-payment-gateways.index') }}">
                <span class="material-symbols-outlined app-menu__icon">point_of_sale</span>
                <span class="app-menu__label">بوابات دفع العيادات (Paymob Sub-Accounts)</span>
            </a>
        </li>

        <!-- 4. Mobile Apps Factory & Versioning -->
        <li class="app-menu__section">
            <span>{{ __('dashboard.mobile_apps') }}</span>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.clinic-apps.*') ? 'active' : '' }}" href="{{ route('admin.clinic-apps.index') }}">
                <span class="material-symbols-outlined app-menu__icon">smartphone</span>
                <span class="app-menu__label">{{ __('apps.white_label_factory') }}</span>
            </a>
        </li>
        <li><a class="app-menu__item {{ request()->routeIs('admin.platform-monitor.app-modes') ? 'active' : '' }}" href="{{ route('admin.platform-monitor.modes') }}"><span class="material-symbols-outlined app-menu__icon">swap_horiz</span><span class="app-menu__label">نمط التطبيق لكل عيادة</span></a></li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.app-versions.*') ? 'active' : '' }}" href="{{ route('admin.app-versions.index') }}">
                <span class="material-symbols-outlined app-menu__icon">system_update</span>
                <span class="app-menu__label">إصدارات التطبيق والتحديث الإجباري</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.clinic-apps.telemetry') ? 'active' : '' }}" href="{{ route('admin.clinic-apps.telemetry') }}">
                <span class="material-symbols-outlined app-menu__icon">bug_report</span>
                <span class="app-menu__label">سجلات الأعطال والتيليمتري (Crash Logs)</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}" href="{{ route('admin.banners.index') }}">
                <span class="material-symbols-outlined app-menu__icon">view_carousel</span>
                <span class="app-menu__label">بنرات الصفحة الرئيسية للموبايل</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.mobile-sessions.*') ? 'active' : '' }}" href="{{ route('admin.mobile-sessions.index') }}">
                <span class="material-symbols-outlined app-menu__icon">devices</span>
                <span class="app-menu__label">الجلسات والأجهزة المصرحة</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.maintenance.*') ? 'active' : '' }}" href="{{ route('admin.maintenance.index') }}">
                <span class="material-symbols-outlined app-menu__icon">build_circle</span>
                <span class="app-menu__label">وضع صيانة التطبيق الشامل</span>
            </a>
        </li>

        <!-- 5. System Notifications & Push Broadcast -->
        <li class="app-menu__section">
            <span>{{ __('notifications.system_and_alerts') }}</span>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}">
                <span class="material-symbols-outlined app-menu__icon">notifications</span>
                <span class="app-menu__label">{{ __('notifications.notifications_and_alerts') }}</span>
                @php
                    $asideUnread = $unreadNotificationsCount ?? (auth('web')->check() ? auth('web')->user()->unreadNotifications()->count() : 0);
                @endphp
                @if($asideUnread > 0)
                    <span class="badge badge-danger badge-pill mr-auto ml-1" style="font-size: 10px;">{{ $asideUnread }}</span>
                @endif
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.platform-broadcasts.*') ? 'active' : '' }}" href="{{ route('admin.platform-broadcasts.index') }}">
                <span class="material-symbols-outlined app-menu__icon">campaign</span>
                <span class="app-menu__label">البث اللحظي العام (Push FCM)</span>
            </a>
        </li>
        <li><a class="app-menu__item {{ request()->routeIs('admin.platform-monitor.devices') ? 'active' : '' }}" href="{{ route('admin.platform-monitor.devices') }}"><span class="material-symbols-outlined app-menu__icon">devices_other</span><span class="app-menu__label">الأجهزة وتسليم الإشعارات</span></a></li>
        <li><a class="app-menu__item {{ request()->routeIs('admin.platform-monitor.telehealth') ? 'active' : '' }}" href="{{ route('admin.platform-monitor.telehealth') }}"><span class="material-symbols-outlined app-menu__icon">video_chat</span><span class="app-menu__label">مراقبة الاستشارات اللحظية</span></a></li>
        <li><a class="app-menu__item {{ request()->routeIs('admin.account-deletion-requests.*') ? 'active' : '' }}" href="{{ route('admin.account-deletion-requests.index') }}"><span class="material-symbols-outlined app-menu__icon">person_remove</span><span class="app-menu__label">طلبات حذف الحسابات</span></a></li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.push-templates.*') ? 'active' : '' }}" href="{{ route('admin.push-templates.index') }}">
                <span class="material-symbols-outlined app-menu__icon">dynamic_feed</span>
                <span class="app-menu__label">قوالب الإشعارات التلقائية (Triggers)</span>
            </a>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.sms-monitor.*') ? 'active' : '' }}" href="{{ route('admin.sms-monitor.index') }}">
                <span class="material-symbols-outlined app-menu__icon">sms</span>
                <span class="app-menu__label">مراقبة الـ SMS ومكافحة السبام</span>
            </a>
        </li>

        <!-- 6. Content Moderation -->
        <li class="app-menu__section">
            <span>رقابة المحتوى الطبي</span>
        </li>
        <li>
            <a class="app-menu__item {{ request()->routeIs('admin.moderation.*') ? 'active' : '' }}" href="{{ route('admin.moderation.index') }}">
                <span class="material-symbols-outlined app-menu__icon">policy</span>
                <span class="app-menu__label">رقابة المحتوى الطبي</span>
            </a>
        </li>
    </ul>
</aside>
