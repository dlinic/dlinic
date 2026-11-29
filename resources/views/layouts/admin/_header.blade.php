<!-- Navbar-->
<header class="app-header">
    @adminRoute('admin.dashboard')<a class="app-header__logo" href="{{ route('admin.dashboard') }}" title="Dlinic - Care Closer To You">
        <span class="app-header__logo-badge">
            <img src="{{ asset('images/dlinic/Dlinic_Symbol_Transparent.png') }}" alt="Dlinic Logo" class="app-header__logo-img">
        </span>
        <span class="app-header__brand-name">
            Dlinic<span class="brand-dot">.</span>
        </span>
    </a>@endadminRoute

    <!-- Sidebar toggle button-->
    <a class="app-sidebar__toggle" href="#" data-toggle="sidebar" aria-label="{{ __('notifications.toggle_menu') }}">
        <span class="material-symbols-outlined">menu</span>
    </a>

    <!-- Navbar Right Menu-->
    <ul class="app-nav">
        <!-- Notifications Dropdown -->
        @php
            $adminUser = auth('web')->user();
            $unreadNotificationsCount = $adminUser ? $adminUser->unreadNotifications()->count() : 0;
            $recentNotifications = $adminUser ? $adminUser->notifications()->take(6)->get(['id', 'data', 'read_at', 'created_at']) : collect();
        @endphp
        <li class="dropdown" id="admin-notifications-dropdown">
            <a class="app-nav__item admin-bell-trigger" href="#" data-toggle="dropdown" aria-label="{{ __('notifications.notifications') }}" id="admin-notifications-bell">
                <div class="admin-bell-icon-wrap">
                    <span class="material-symbols-outlined admin-bell-icon">notifications</span>
                    <span class="admin-bell-badge {{ $unreadNotificationsCount > 0 ? '' : 'is-hidden' }}" 
                          id="notification-unread-badge" 
                          style="{{ $unreadNotificationsCount > 0 ? '' : 'display: none !important;' }}">
                        {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                    </span>
                </div>
            </a>
            <div class="dropdown-menu dropdown-menu-right shadow-lg border-0 p-0 notification-dropdown-menu" style="width: 390px; max-width: 95vw; border-radius: 16px; overflow: hidden; font-family: 'Cairo', sans-serif;">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-3 py-3 bg-white border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="d-flex align-items-center justify-content-center rounded-circle" style="width: 36px; height: 36px; background: #EEF4FF; color: #1E6BFF; flex-shrink: 0; margin-inline-end: 12px;">
                            <span class="material-symbols-outlined" style="font-size: 20px;">notifications_active</span>
                        </div>
                        <div>
                            <div class="d-flex align-items-center">
                                <strong class="text-dark" style="font-size: 14px; font-weight: 700;">{{ __('notifications.notifications_and_alerts') }}</strong>
                                <span class="badge {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}" id="header-unread-chip" style="background: #FEF2F2 !important; color: #DC2626 !important; font-size: 10px !important; padding: 2px 8px !important; border-radius: 999px !important; border: 1px solid #FECACA !important; margin-inline-start: 8px;">
                                    <span id="header-unread-count-text">{{ $unreadNotificationsCount }}</span> {{ __('notifications.new') }}
                                </span>
                            </div>
                            <small class="text-muted d-block mt-0.5" style="font-size: 11px;">{{ __('notifications.realtime_updates') }}</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm text-primary font-weight-bold {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}" id="mark-all-read-btn" style="font-size: 11.5px; padding: 4px 10px; border-radius: 7px; background: #F8FAFC; border: 1px solid #E2E8F0; transition: all 0.2s ease;">
                        <span class="material-symbols-outlined" style="font-size: 14px; vertical-align: text-top; margin-inline-end: 3px;">done_all</span>
                        <span>{{ __('notifications.mark_all_read') }}</span>
                    </button>
                </div>

                <!-- Notifications List -->
                <div class="notification-list-container" id="notification-dropdown-list" style="max-height: 400px; overflow-y: auto; scrollbar-width: thin;">
                    @forelse($recentNotifications as $notif)
                        @php
                            $data = $notif->data;
                            $isUnread = is_null($notif->read_at);
                            $color = $data['color'] ?? 'primary';
                            $icon = $data['icon'] ?? 'notifications';
                            $paletteMap = [
                                'success'   => ['bg' => '#ECFDF5', 'color' => '#059669', 'border' => '#A7F3D0'],
                                'warning'   => ['bg' => '#FFFBEB', 'color' => '#D97706', 'border' => '#FDE68A'],
                                'danger'    => ['bg' => '#FEF2F2', 'color' => '#DC2626', 'border' => '#FECACA'],
                                'info'      => ['bg' => '#EFF6FF', 'color' => '#1E6BFF', 'border' => '#BFDBFE'],
                                'primary'   => ['bg' => '#F5F3FF', 'color' => '#7C3AED', 'border' => '#DDD6FE'],
                                'secondary' => ['bg' => '#F1F5F9', 'color' => '#475569', 'border' => '#E2E8F0'],
                            ];
                            $style = $paletteMap[$color] ?? $paletteMap['primary'];
                        @endphp
                        <form action="{{ route('admin.notifications.mark-read', $notif->id) }}" method="POST" class="m-0 p-0">
                            @csrf
                            <button type="submit" class="d-flex align-items-start px-3 py-3 border-bottom text-decoration-none notification-dropdown-item {{ $isUnread ? 'is-unread' : 'is-read' }}" style="transition: all 0.2s ease; color: inherit;">
                                <div class="notification-dropdown-avatar rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background-color: {{ $style['bg'] }}; border: 1px solid {{ $style['border'] }}; color: {{ $style['color'] }}; margin-inline-end: 14px;">
                                    <span class="material-symbols-outlined" style="font-size: 20px;">{{ $icon }}</span>
                                </div>
                                <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                    <div class="d-flex align-items-center mb-1">
                                        <span class="text-dark font-weight-bold text-truncate" style="font-size: 13px; max-width: 240px;">{{ $data['title'] ?? __('notifications.admin_notification') }}</span>
                                        @if($isUnread)
                                            <span class="unread-pulse-dot" style="margin-inline-start: 8px;" title="{{ __('notifications.unread_notification') }}"></span>
                                        @endif
                                    </div>
                                    <div class="text-muted notif-body mb-1" style="font-size: 12px; line-height: 1.5; white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: #475569 !important;">
                                        {{ $data['message'] ?? '' }}
                                    </div>
                                    <div class="d-flex align-items-center text-muted" style="font-size: 11px;">
                                        <span class="material-symbols-outlined" style="font-size: 13px; margin-inline-end: 4px; opacity: 0.7;">schedule</span>
                                        <span>{{ $notif->created_at ? $notif->created_at->diffForHumans() : '' }}</span>
                                    </div>
                                </div>
                            </button>
                        </form>
                    @empty
                        <div class="text-center py-4 px-3" id="notification-dropdown-empty">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width: 48px; height: 48px; background: #F8FAFC; border: 1px dashed #CBD5E1; color: #94A3B8;">
                                <span class="material-symbols-outlined" style="font-size: 24px;">notifications_paused</span>
                            </div>
                            <div class="text-dark font-weight-bold" style="font-size: 13px;">{{ __('notifications.no_notifications') }}</div>
                            <small class="text-muted d-block mt-0.5" style="font-size: 11px;">{{ __('notifications.all_operations_smooth') }}</small>
                        </div>
                    @endforelse
                </div>

                <!-- Footer -->
                <div class="p-2.5 bg-white border-top text-center" style="padding: 10px 14px;">
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-sm btn-block font-weight-bold d-flex align-items-center justify-content-center" style="font-size: 12.5px; border-radius: 9px; background: #F8FAFC; border: 1px solid #E2E8F0; color: #1E293B; padding: 7px 12px; transition: all 0.2s ease;">
                        <span>{{ __('notifications.view_all_notifications') }}</span>
                        <span class="material-symbols-outlined" style="font-size: 17px; margin-inline-start: 6px;">{{ app()->getLocale() == 'ar' ? 'arrow_back' : 'arrow_forward' }}</span>
                    </a>
                </div>
            </div>
        </li>

        <!-- Language Switcher -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="{{ __('notifications.choose_language') }}">
                <span class="material-symbols-outlined">translate</span>
                <span>{{ LaravelLocalization::getCurrentLocaleNative() }}</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right">
                @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    <li>
                        <a class="dropdown-item" rel="alternate" hreflang="{{ $localeCode }}" href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}">
                            {{ $properties['native'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </li>

        <!-- User Profile Dropdown -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="{{ __('auth.profile') }}">
                <span class="material-symbols-outlined" style="font-size: 26px;">account_circle</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right shadow-sm" style="border-radius: 12px; border: 1px solid #E2E8F0; overflow: hidden; min-width: 210px;">
                <li class="px-3 py-2 border-bottom mb-1" style="background-color: #F8FAFC;">
                    <a href="{{ route('admin.profile.edit') }}" class="text-decoration-none text-dark d-block" title="{{ __('auth.profile') }}">
                        <div class="font-weight-bold text-truncate" style="font-size: 13.5px;">{{ auth('web')->user()->name }}</div>
                        <small class="text-muted text-truncate d-block" dir="ltr" style="text-align: right; font-size: 11px;">{{ auth('web')->user()->email }}</small>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('admin.profile.edit') }}">
                        <span class="material-symbols-outlined text-primary" style="font-size: 20px; margin-inline-end: 8px;">person</span>
                        <span>{{ __('auth.profile') }}</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="{{ route('admin.logout') }}"
                        onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                        <span class="material-symbols-outlined text-danger" style="font-size: 20px; margin-inline-end: 8px;">logout</span>
                        <span>{{ __('auth.logout') }}</span>
                    </a>
                    <form id="logout-form" action="{{ route('admin.logout') }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</header>

<!-- Floating Toast Container for Real-time Admin Notifications -->
<div id="admin-toast-container" style="position: fixed; top: 70px; z-index: 99999; width: 380px; max-width: 90vw; pointer-events: none; {{ app()->getLocale() == 'ar' ? 'left: 20px;' : 'right: 20px;' }}"></div>

<style>
    /* Bell Trigger Styling */
    .admin-bell-trigger {
        display: flex !important;
        align-items: center;
        justify-content: center;
        padding: 0 16px !important;
        height: 50px;
        cursor: pointer;
        text-decoration: none !important;
        transition: background-color 0.2s ease;
    }
    .admin-bell-trigger:hover,
    .admin-bell-trigger:focus {
        background: rgba(255, 255, 255, 0.08) !important;
        text-decoration: none !important;
    }
    .admin-bell-icon-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
    }
    .admin-bell-icon {
        font-size: 24px !important;
        color: #E2E8F0 !important;
        transition: transform 0.2s ease, color 0.2s ease;
    }
    .admin-bell-trigger:hover .admin-bell-icon {
        color: #FFFFFF !important;
        transform: scale(1.05);
    }
    
    /* Dedicated Bell Badge - Completely Independent of .badge styles */
    .admin-bell-badge {
        position: absolute !important;
        top: -3px !important;
        inset-inline-end: -6px !important;
        min-width: 18px !important;
        height: 18px !important;
        padding: 0 4.5px !important;
        font-size: 10px !important;
        font-weight: 700 !important;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        line-height: 14px !important;
        color: #FFFFFF !important;
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%) !important;
        border-radius: 999px !important;
        border: 2px solid #0F172A !important; /* Matches app-header dark background */
        box-shadow: 0 2px 6px rgba(220, 38, 38, 0.5) !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        pointer-events: none !important;
        z-index: 2;
        letter-spacing: 0 !important;
        animation: badgePop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .admin-bell-badge.is-hidden {
        display: none !important;
    }
    @keyframes badgePop {
        0% { transform: scale(0); opacity: 0; }
        80% { transform: scale(1.2); opacity: 1; }
        100% { transform: scale(1); opacity: 1; }
    }

    /* Bell Ringing Swing Animation */
    @keyframes bellSwing {
        0% { transform: rotate(0); }
        20% { transform: rotate(18deg); }
        40% { transform: rotate(-18deg); }
        60% { transform: rotate(12deg); }
        80% { transform: rotate(-12deg); }
        100% { transform: rotate(0); }
    }
    .bell-ringing {
        display: inline-block;
        animation: bellSwing 0.8s ease-in-out;
    }

    /* Unread Pulse Dot */
    .unread-pulse-dot {
        width: 8px;
        height: 8px;
        background: #1E6BFF;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
        box-shadow: 0 0 0 2px rgba(30, 107, 255, 0.25);
        animation: pulseDot 2s infinite;
    }
    @keyframes pulseDot {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(30, 107, 255, 0.5); }
        70% { transform: scale(1); box-shadow: 0 0 0 5px rgba(30, 107, 255, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(30, 107, 255, 0); }
    }

    /* Dropdown Items */
    .notification-dropdown-item {
        width: 100%;
        border: 0;
        outline: none;
        text-align: start;
        cursor: pointer;
        background-color: #FFFFFF;
        padding: 13px 18px !important;
        border-bottom: 1px solid #F1F5F9 !important;
        transition: all 0.2s ease !important;
    }
    .notification-dropdown-item.is-unread {
        background-color: #F8FAFC !important;
    }
    html[dir="rtl"] .notification-dropdown-item.is-unread {
        border-right: 3.5px solid #1E6BFF !important;
    }
    html[dir="ltr"] .notification-dropdown-item.is-unread {
        border-left: 3.5px solid #1E6BFF !important;
    }
    .notification-dropdown-item:hover {
        background-color: #F1F5F9 !important;
    }
    .notification-dropdown-avatar {
        transition: transform 0.2s ease !important;
    }
    .notification-dropdown-item:hover .notification-dropdown-avatar {
        transform: scale(1.08) !important;
    }

    /* Floating Toast Alerts */
    .notification-toast-card {
        pointer-events: auto;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border-radius: 14px;
        box-shadow: 0 14px 28px rgba(15, 23, 42, 0.12), 0 10px 10px rgba(15, 23, 42, 0.04);
        border: 1px solid rgba(226, 232, 240, 0.8);
        overflow: hidden;
        margin-bottom: 12px;
        transition: all 0.3s ease;
        animation: slideInToast 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes slideInToast {
        from { opacity: 0; transform: translateY(-20px) scale(0.96); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
</style>

<script>
    $(document).ready(function() {
        const currentAdminId = {{ (int) (auth('web')->id() ?? 0) }};

        // Utility: Escape HTML
        function escapeHtml(text) {
            if (!text) return '';
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        // Dedicated helper to update badge and header counter cleanly
        function updateBadge(count) {
            const $badge = $('#notification-unread-badge');
            const $chip = $('#header-unread-chip');
            const $chipText = $('#header-unread-count-text');
            const $markBtn = $('#mark-all-read-btn');

            if (count > 0) {
                $badge.text(count > 99 ? '99+' : count)
                      .removeClass('is-hidden')
                      .removeAttr('style');
                $chip.removeClass('d-none');
                $chipText.text(count > 99 ? '99+' : count);
                $markBtn.removeClass('d-none');
            } else {
                $badge.text('0')
                      .addClass('is-hidden')
                      .attr('style', 'display: none !important;');
                $chip.addClass('d-none');
                $markBtn.addClass('d-none');
            }
        }

        // Play gentle audio chime (Web Audio API - 0 external files needed)
        function playChimeSound() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                if (ctx.state === 'suspended') {
                    ctx.resume();
                }
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
                osc.frequency.setValueAtTime(880, ctx.currentTime + 0.08); // A5
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                osc.start();
                osc.stop(ctx.currentTime + 0.35);
            } catch (e) {
                // Ignore if browser autoplay policy blocks
            }
        }

        // Build localized POST route URL for marking an admin notification as read
        function buildMarkReadUrl(notificationId) {
            return "{{ route('admin.notifications.mark-read', ['id' => '__NOTIFICATION_ID__']) }}"
                .replace('__NOTIFICATION_ID__', encodeURIComponent(notificationId));
        }

        // Submit a CSRF-protected POST request to mark a notification read and follow its validated redirect
        function submitMarkNotificationRead(markReadUrl) {
            if (!markReadUrl) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = markReadUrl;
            form.style.display = 'none';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = "{{ csrf_token() }}";

            form.appendChild(tokenInput);
            document.body.appendChild(form);
            form.submit();
        }

        // Show floating toast alert
        function showNotificationToast(notification) {
            const paletteMap = {
                'success':   { bg: '#ECFDF5', color: '#059669', border: '#A7F3D0' },
                'warning':   { bg: '#FFFBEB', color: '#D97706', border: '#FDE68A' },
                'danger':    { bg: '#FEF2F2', color: '#DC2626', border: '#FECACA' },
                'info':      { bg: '#E0F2FE', color: '#0284C7', border: '#BAE6FD' },
                'primary':   { bg: '#EFF6FF', color: '#1E6BFF', border: '#BFDBFE' },
                'secondary': { bg: '#F1F5F9', color: '#475569', border: '#E2E8F0' }
            };
            const styleInfo = paletteMap[notification.color] || paletteMap['primary'];
            const markReadUrl = notification.id ? buildMarkReadUrl(notification.id) : null;

            const $toast = $(`
                <div class="notification-toast-card p-3 d-flex align-items-start" role="alert" style="cursor: pointer;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ml-2.5 mr-2.5" style="width: 38px; height: 38px; background-color: ${styleInfo.bg}; border: 1px solid ${styleInfo.border}; color: ${styleInfo.color};">
                        <span class="material-symbols-outlined" style="font-size: 20px;">${escapeHtml(notification.icon || 'notifications')}</span>
                    </div>
                    <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <strong class="text-dark text-truncate" style="font-size: 13px;">${escapeHtml(notification.title || "{{ __('notifications.new_admin_notification') }}")}</strong>
                            <button type="button" class="close toast-close-btn ml-1 mr-1 text-muted" aria-label="Close" style="font-size: 18px; outline: none; border: none; background: transparent;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="text-secondary mb-1" style="font-size: 11.5px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            ${escapeHtml(notification.message || '')}
                        </div>
                        <small class="text-muted" style="font-size: 10px;">{{ __('notifications.just_now') }}</small>
                    </div>
                </div>
            `);

            // Clicking toast submits a CSRF-protected POST request to mark as read and navigate
            $toast.on('click', function(e) {
                if ($(e.target).closest('.toast-close-btn').length > 0) return;
                submitMarkNotificationRead(markReadUrl);
            });

            // Close button
            $toast.find('.toast-close-btn').on('click', function(e) {
                e.stopPropagation();
                $toast.css({ opacity: 0, transform: 'translateY(-10px)' });
                setTimeout(function() { $toast.remove(); }, 300);
            });

            $('#admin-toast-container').prepend($toast);

            // Auto dismiss after 6 seconds
            setTimeout(function() {
                $toast.css({ opacity: 0, transform: 'translateY(-10px)' });
                setTimeout(function() { $toast.remove(); }, 300);
            }, 6000);
        }

        // Handle incoming real-time admin notification
        function handleIncomingAdminNotification(notification) {
            // 1. Play sound
            playChimeSound();

            // 2. Bell animation
            const $bellIcon = $('#admin-notifications-bell .admin-bell-icon');
            $bellIcon.addClass('bell-ringing');
            setTimeout(function() { $bellIcon.removeClass('bell-ringing'); }, 800);

            // 3. Increment badge counter
            let current = parseInt($('#notification-unread-badge').text(), 10);
            if (isNaN(current) || current < 0 || $('#notification-unread-badge').hasClass('is-hidden')) {
                current = 0;
            }
            updateBadge(current + 1);

            // 4. Remove empty state if present
            $('#notification-dropdown-empty').remove();

            // 5. Prepend new item to dropdown
            const paletteMap = {
                'success':   { bg: '#ECFDF5', color: '#059669', border: '#A7F3D0' },
                'warning':   { bg: '#FFFBEB', color: '#D97706', border: '#FDE68A' },
                'danger':    { bg: '#FEF2F2', color: '#DC2626', border: '#FECACA' },
                'info':      { bg: '#E0F2FE', color: '#0284C7', border: '#BAE6FD' },
                'primary':   { bg: '#EFF6FF', color: '#1E6BFF', border: '#BFDBFE' },
                'secondary': { bg: '#F1F5F9', color: '#475569', border: '#E2E8F0' }
            };
            const styleInfo = paletteMap[notification.color] || paletteMap['primary'];
            const markReadUrl = notification.id ? buildMarkReadUrl(notification.id) : '';

            const itemHtml = `
                <form action="${escapeHtml(markReadUrl)}" method="POST" class="m-0 p-0">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <button type="submit" class="d-flex align-items-start px-3 py-3 border-bottom text-decoration-none notification-dropdown-item is-unread" style="transition: all 0.2s ease; color: inherit;">
                        <div class="notification-dropdown-avatar rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background-color: ${styleInfo.bg}; border: 1px solid ${styleInfo.border}; color: ${styleInfo.color}; margin-inline-end: 14px;">
                            <span class="material-symbols-outlined" style="font-size: 20px;">${escapeHtml(notification.icon || 'notifications')}</span>
                        </div>
                        <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                            <div class="d-flex align-items-center mb-1">
                                <span class="text-dark font-weight-bold text-truncate" style="font-size: 13px; max-width: 240px;">${escapeHtml(notification.title || "{{ __('notifications.admin_notification') }}")}</span>
                                <span class="unread-pulse-dot" style="margin-inline-start: 8px;" title="{{ __('notifications.unread_notification') }}"></span>
                            </div>
                            <div class="text-muted notif-body mb-1" style="font-size: 12px; line-height: 1.5; white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: #475569 !important;">
                                ${escapeHtml(notification.message || '')}
                            </div>
                            <div class="d-flex align-items-center text-muted" style="font-size: 11px;">
                                <span class="material-symbols-outlined" style="font-size: 13px; margin-inline-end: 4px; opacity: 0.7;">schedule</span>
                                <span>${escapeHtml(notification.time_ago || "{{ __('notifications.just_now') }}")}</span>
                            </div>
                        </div>
                    </button>
                </form>
            `;

            $('#notification-dropdown-list').prepend(itemHtml);

            // Limit dropdown to 6 items
            const $items = $('#notification-dropdown-list .notification-dropdown-item');
            if ($items.length > 6) {
                $items.last().remove();
            }

            // 6. Show floating toast notification
            showNotificationToast(notification);
        }

        // Deduplication tracker
        const processedNotificationIds = new Set();

        function onAdminNotificationReceived(notification) {
            console.log('[Echo] Admin notification received:', notification);
            if (notification.id) {
                if (processedNotificationIds.has(notification.id)) {
                    console.log('[Echo] Duplicate notification bypassed:', notification.id);
                    return;
                }
                processedNotificationIds.add(notification.id);
            }
            handleIncomingAdminNotification(notification);
        }

        let isSubscribed = false;
        function subscribeAdminChannel() {
            if (isSubscribed || typeof window.Echo === 'undefined' || !currentAdminId) {
                return isSubscribed;
            }

            try {
                const channelName = 'App.Models.User.' + currentAdminId;
                console.log('[Echo] Subscribing to private channel:', channelName);

                const channel = window.Echo.private(channelName);

                // Listen via Echo notification shorthand
                channel.notification(function(notification) {
                    onAdminNotificationReceived(notification);
                });

                // Also listen for raw event name
                channel.listen('.Illuminate\\Notifications\\Events\\BroadcastNotificationCreated', function(notification) {
                    onAdminNotificationReceived(notification);
                });

                isSubscribed = true;
                console.log('[Echo] Successfully subscribed to channel: private-' + channelName);
                return true;
            } catch (err) {
                console.error('[Echo] Error subscribing to channel:', err);
                return false;
            }
        }

        // 1. Try immediately if window.Echo is already defined
        if (!subscribeAdminChannel()) {
            // 2. Listen for custom 'echo:ready' event from echo.js
            window.addEventListener('echo:ready', function() {
                subscribeAdminChannel();
            });

            // 3. Fallback poll every 100ms up to 40 times (4 seconds)
            let pollAttempts = 0;
            const echoPoll = setInterval(function() {
                pollAttempts++;
                if (subscribeAdminChannel() || pollAttempts >= 40) {
                    clearInterval(echoPoll);
                }
            }, 100);
        }

        // Mark all notifications as read via AJAX
        $('#mark-all-read-btn').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: "{{ route('admin.notifications.mark-all-read') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    updateBadge(0);
                    $('.notification-dropdown-item').removeClass('is-unread').addClass('is-read');
                    $('.unread-pulse-dot').remove();
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });
    });
</script>

