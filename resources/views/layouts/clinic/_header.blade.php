@php
    $clinicModel = $currentClinic ?? $clinic ?? null;
    $staffUser = $currentStaff ?? auth('clinic_web')->user();
    $clinicName = app()->getLocale() === 'en' && ! empty($clinicModel?->name_en)
        ? $clinicModel->name_en
        : ($clinicModel?->name ?? __('العيادة'));
    $fallbackLogo = asset('images/dlinic/Dlinic_Symbol_Transparent.webp');
    $rawLogoPath = ltrim((string) ($clinicModel?->logo ?? ''), '/');
    $hasLocalLogo = $rawLogoPath !== '' && (
        str_starts_with($rawLogoPath, 'http://') ||
        str_starts_with($rawLogoPath, 'https://') ||
        file_exists(public_path('storage/' . $rawLogoPath)) ||
        file_exists(public_path($rawLogoPath))
    );
    $clinicLogo = ($hasLocalLogo && $clinicModel?->logo_url) ? $clinicModel->logo_url : $fallbackLogo;
    $unreadCount = 0;
    try {
        if ($staffUser && method_exists($staffUser, 'unreadNotifications')) {
            $unreadCount = (int) $staffUser->unreadNotifications()->count();
        }
    } catch (\Throwable) {}
@endphp
<header class="app-header">
    <a class="app-header__logo d-flex align-items-center" href="{{ route('clinic.dashboard') }}" title="{{ $clinicName }}" style="gap: 8px; padding: 0 14px;">
        <span class="app-header__logo-badge flex-shrink-0">
            <img src="{{ $clinicLogo }}" data-fallback-src="{{ asset('images/dlinic/Dlinic_Symbol_Transparent.webp') }}" alt="{{ $clinicName }}" width="32" height="32" class="app-header__logo-img" style="border-radius: 6px; object-fit: cover;">
        </span>
        <span class="app-header__brand-name" style="flex: 1 1 0%; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 0.9rem; line-height: 1.4;">
            {{ $clinicName }}
        </span>
    </a>

    <a class="app-sidebar__toggle" href="#" data-toggle="sidebar" aria-label="{{ __('تبديل القائمة') }}">
        <span class="material-symbols-outlined">menu</span>
    </a>

    <ul class="app-nav">
        <!-- Notifications Bell -->
        <li class="dropdown" id="clinic-notifications-dropdown">
            <a class="app-nav__item admin-bell-trigger" href="#" data-toggle="dropdown" aria-label="{{ __('الإشعارات') }}" id="clinic-notifications-bell">
                <div class="admin-bell-icon-wrap">
                    <span class="material-symbols-outlined admin-bell-icon">notifications</span>
                    <span class="admin-bell-badge {{ $unreadCount > 0 ? '' : 'is-hidden' }}" id="clinic-notification-badge">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </span>
                </div>
            </a>
            <div class="dropdown-menu dropdown-menu-right shadow-lg border-0 p-0 overflow-hidden notification-dropdown-menu">
                <div class="d-flex align-items-center justify-content-between px-3 py-3 bg-white border-bottom">
                    <div>
                        <strong class="text-dark">{{ __('إشعارات العيادة') }}</strong>
                        <small class="text-muted d-block">{{ __('أحدث التنبيهات والتحديثات') }}</small>
                    </div>
                    <form action="{{ route('clinic.notifications.read-all') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-light text-primary font-weight-bold">
                            <span class="material-symbols-outlined sm">done_all</span>
                        </button>
                    </form>
                </div>
                <div class="notification-list-container p-2" id="clinic-notification-dropdown-list">
                    <div class="text-center text-muted py-3 small">{{ __('جاري التحميل...') }}</div>
                </div>
                <div class="py-2 px-3 bg-white border-top text-center">
                    <a href="{{ route('clinic.notifications') }}" class="btn btn-sm btn-light btn-block font-weight-bold">
                        {{ __('عرض جميع الإشعارات') }}
                    </a>
                </div>
            </div>
        </li>

        <!-- Language Switcher -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="{{ __('تغيير اللغة') }}">
                <span class="material-symbols-outlined">translate</span>
                <span class="d-none d-sm-inline">{{ app()->getLocale() === 'ar' ? 'العربية' : 'English' }}</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right">
                <li>
                    <a class="dropdown-item {{ app()->getLocale() === 'ar' ? 'font-weight-bold text-primary' : '' }}" href="{{ route('clinic.locale', ['locale' => 'ar']) }}">
                        العربية
                    </a>
                </li>
                <li>
                    <a class="dropdown-item {{ app()->getLocale() === 'en' ? 'font-weight-bold text-primary' : '' }}" href="{{ route('clinic.locale', ['locale' => 'en']) }}">
                        English
                    </a>
                </li>
            </ul>
        </li>

        <!-- Staff Profile Dropdown -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="{{ __('الحساب') }}">
                <span class="material-symbols-outlined app-nav__profile-icon">account_circle</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right shadow-sm profile-dropdown-menu">
                <li class="px-3 py-2 border-bottom mb-1 bg-light">
                    <div class="font-weight-bold text-truncate">{{ $staffUser?->name ?? __('طاقم العيادة') }}</div>
                    <small class="text-muted text-truncate d-block" dir="ltr">{{ $staffUser?->phone ?: $staffUser?->email }}</small>
                </li>
                @if(\App\Support\DoctorAdminAccess::canOpenWeb('clinic-profile'))
                    <li>
                        <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('clinic.clinic-profile') }}">
                            <span class="material-symbols-outlined text-primary mr-2">local_hospital</span>
                            <span>{{ __('ملف العيادة') }}</span>
                        </a>
                    </li>
                @endif
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="#"
                       data-on-click="event.preventDefault();document.getElementById('clinic-logout-form').submit();">
                        <span class="material-symbols-outlined text-danger mr-2">logout</span>
                        <span>{{ __('تسجيل الخروج') }}</span>
                    </a>
                    <form id="clinic-logout-form" action="{{ route('clinic.logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</header>

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    $(document).ready(function () {
        $('#clinic-notifications-dropdown').on('show.bs.dropdown', function () {
            $.getJSON(@json(route('clinic.notifications.unread-count')))
                .done(function (res) {
                    var $list = $('#clinic-notification-dropdown-list');
                    var items = Array.isArray(res.recent) ? res.recent : [];
                    if (!items.length) {
                        $list.html('<div class="text-center text-muted py-3 small">' + @json(__('لا توجد إشعارات جديدة')) + '</div>');
                        return;
                    }
                    $list.html(items.map(function (item) {
                        return '<div class="px-2 py-2 border-bottom small">' +
                            '<div class="font-weight-bold text-dark">' + $('<div>').text(item.title || '').html() + '</div>' +
                            '<div class="text-muted">' + $('<div>').text(item.message || '').html() + '</div>' +
                            '<small class="text-muted">' + $('<div>').text(item.time_ago || '').html() + '</small>' +
                            '</div>';
                    }).join(''));
                });
        });
    });
</script>
@endpush
