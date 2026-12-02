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
                          id="notification-unread-badge">
                        {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                    </span>
                </div>
            </a>
            <div class="dropdown-menu dropdown-menu-right shadow-lg border-0 p-0 overflow-hidden notification-dropdown-menu">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-3 py-3 bg-white border-bottom">
                    <div class="d-flex align-items-center min-w-0">
                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0 mr-3 notif-header-icon">
                            <span class="material-symbols-outlined">notifications_active</span>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center flex-wrap">
                                <strong class="text-dark notif-header-title">{{ __('notifications.notifications_and_alerts') }}</strong>
                                <span class="badge ml-2 notif-unread-chip {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}" id="header-unread-chip">
                                    <span id="header-unread-count-text">{{ $unreadNotificationsCount }}</span> {{ __('notifications.new') }}
                                </span>
                            </div>
                            <small class="text-muted d-block mt-1 notif-header-subtitle">{{ __('notifications.realtime_updates') }}</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-light text-primary font-weight-bold notif-mark-all-btn flex-shrink-0 {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}" id="mark-all-read-btn">
                        <span class="material-symbols-outlined">done_all</span>
                        <span>{{ __('notifications.mark_all_read') }}</span>
                    </button>
                </div>

                <!-- Notifications List -->
                <div class="notification-list-container" id="notification-dropdown-list">
                    @forelse($recentNotifications as $notif)
                        @php
                            $data = $notif->data;
                            $isUnread = is_null($notif->read_at);
                            $color = $data['color'] ?? 'primary';
                            $icon = $data['icon'] ?? 'notifications';
                            $themeMap = [
                                'success'   => 'notif-theme-success',
                                'warning'   => 'notif-theme-warning',
                                'danger'    => 'notif-theme-danger',
                                'info'      => 'notif-theme-info',
                                'primary'   => 'notif-theme-primary',
                                'secondary' => 'notif-theme-secondary',
                            ];
                            $themeClass = $themeMap[$color] ?? $themeMap['primary'];
                        @endphp
                        <form action="{{ route('admin.notifications.mark-read', $notif->id) }}" method="POST" class="m-0 p-0">
                            @csrf
                            <button type="submit" class="d-flex align-items-start px-3 py-3 border-bottom text-decoration-none notification-dropdown-item {{ $isUnread ? 'is-unread' : 'is-read' }}">
                                <div class="notification-dropdown-avatar rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mr-3 {{ $themeClass }}">
                                    <span class="material-symbols-outlined">{{ $icon }}</span>
                                </div>
                                <div class="flex-grow-1 overflow-hidden min-w-0">
                                    <div class="d-flex align-items-center mb-1">
                                        <span class="text-dark font-weight-bold text-truncate notif-item-title">{{ $data['title'] ?? __('notifications.admin_notification') }}</span>
                                        @if($isUnread)
                                            <span class="unread-pulse-dot ml-2" title="{{ __('notifications.unread_notification') }}"></span>
                                        @endif
                                    </div>
                                    <div class="text-secondary notif-body mb-1">
                                        {{ $data['message'] ?? '' }}
                                    </div>
                                    <div class="d-flex align-items-center text-muted notif-item-time">
                                        <span class="material-symbols-outlined mr-1">schedule</span>
                                        <span>{{ $notif->created_at ? $notif->created_at->diffForHumans() : '' }}</span>
                                    </div>
                                </div>
                            </button>
                        </form>
                    @empty
                        <div class="text-center py-4 px-3" id="notification-dropdown-empty">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2 notif-empty-icon">
                                <span class="material-symbols-outlined">notifications_paused</span>
                            </div>
                            <div class="text-dark font-weight-bold notif-empty-title">{{ __('notifications.no_notifications') }}</div>
                            <small class="text-muted d-block mt-1">{{ __('notifications.all_operations_smooth') }}</small>
                        </div>
                    @endforelse
                </div>

                <!-- Footer -->
                <div class="py-2 px-3 bg-white border-top text-center">
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-sm btn-light btn-block font-weight-bold d-flex align-items-center justify-content-center notif-view-all-btn">
                        <span>{{ __('notifications.view_all_notifications') }}</span>
                        <span class="material-symbols-outlined ml-2">{{ app()->getLocale() == 'ar' ? 'arrow_back' : 'arrow_forward' }}</span>
                    </a>
                </div>
            </div>
        </li>

        <!-- Language Switcher -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="{{ __('notifications.choose_language') }}">
                <span class="material-symbols-outlined">translate</span>
                <span class="d-none d-sm-inline">{{ LaravelLocalization::getCurrentLocaleNative() }}</span>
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
                <span class="material-symbols-outlined app-nav__profile-icon">account_circle</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right shadow-sm profile-dropdown-menu">
                <li class="px-3 py-2 border-bottom mb-1 bg-light">
                    <a href="{{ route('admin.profile.edit') }}" class="text-decoration-none text-dark d-block" title="{{ __('auth.profile') }}">
                        <div class="font-weight-bold text-truncate profile-dropdown-name">{{ auth('web')->user()->name }}</div>
                        <small class="text-muted text-truncate d-block profile-dropdown-email" dir="ltr">{{ auth('web')->user()->email }}</small>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('admin.profile.edit') }}">
                        <span class="material-symbols-outlined text-primary mr-2">person</span>
                        <span>{{ __('auth.profile') }}</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="{{ route('admin.logout') }}"
                        onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                        <span class="material-symbols-outlined text-danger mr-2">logout</span>
                        <span>{{ __('auth.logout') }}</span>
                    </a>
                    <form id="logout-form" action="{{ route('admin.logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</header>

<!-- Floating Toast Container for Real-time Admin Notifications -->
<div id="admin-toast-container" class="admin-toast-container"></div>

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
                      .removeClass('is-hidden');
                $chip.removeClass('d-none');
                $chipText.text(count > 99 ? '99+' : count);
                $markBtn.removeClass('d-none');
            } else {
                $badge.text('0')
                      .addClass('is-hidden');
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
                <div class="notification-toast-card p-3 d-flex align-items-start" role="alert">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mr-3 notification-toast-avatar" style="background-color: ${styleInfo.bg}; border-color: ${styleInfo.border}; color: ${styleInfo.color};">
                        <span class="material-symbols-outlined">${escapeHtml(notification.icon || 'notifications')}</span>
                    </div>
                    <div class="flex-grow-1 overflow-hidden min-w-0">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <strong class="text-dark text-truncate notif-item-title">${escapeHtml(notification.title || "{{ __('notifications.new_admin_notification') }}")}</strong>
                            <button type="button" class="close toast-close-btn ml-2 text-muted" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="text-secondary notif-body mb-1">
                            ${escapeHtml(notification.message || '')}
                        </div>
                        <small class="text-muted notif-item-time">{{ __('notifications.just_now') }}</small>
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

