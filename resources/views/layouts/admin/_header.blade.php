<!-- Navbar-->
<header class="app-header">
    <a class="app-header__logo" href="{{ route('admin.dashboard') }}">
        <span class="logo-badge">
            <span class="material-symbols-outlined">medical_services</span>
        </span>
        <span>{{ __('auth.app_name') }}</span>
    </a>

    <!-- Sidebar toggle button-->
    <a class="app-sidebar__toggle" href="#" data-toggle="sidebar" aria-label="تبديل القائمة">
        <span class="material-symbols-outlined">menu</span>
    </a>

    <!-- Navbar Right Menu-->
    <ul class="app-nav">
        <!-- Notifications Dropdown -->
        @php
            $adminUser = auth('web')->user();
            $unreadNotificationsCount = $adminUser ? $adminUser->unreadNotifications()->count() : 0;
            $recentNotifications = $adminUser ? $adminUser->notifications()->take(6)->get() : collect();
        @endphp
        <li class="dropdown" id="admin-notifications-dropdown">
            <a class="app-nav__item position-relative" href="#" data-toggle="dropdown" aria-label="الإشعارات" id="admin-notifications-bell" style="position: relative;">
                <span class="material-symbols-outlined" style="font-size: 25px;">notifications</span>
                <span class="badge badge-danger rounded-circle position-absolute notification-counter-badge {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}" id="notification-unread-badge" style="top: 6px; left: 6px; font-size: 10px; min-width: 18px; height: 18px; line-height: 14px; padding: 2px 4px; text-align: center;">
                    {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                </span>
            </a>
            <div class="dropdown-menu dropdown-menu-right shadow border-0 p-0 notification-dropdown-menu" style="width: 350px; max-width: 92vw; border-radius: 12px; overflow: hidden; font-family: 'Cairo', sans-serif;">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-light border-bottom">
                    <div class="d-flex align-items-center">
                        <span class="material-symbols-outlined text-primary ml-1 mr-1" style="font-size: 20px;">notifications_active</span>
                        <strong class="text-dark" style="font-size: 13.5px;">الإشعارات والتنبيهات</strong>
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-primary p-0 font-weight-bold {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}" id="mark-all-read-btn" style="font-size: 11.5px; text-decoration: none;">
                        تحديد الكل كمقروء
                    </button>
                </div>

                <!-- Notifications List -->
                <div class="notification-list-container" id="notification-dropdown-list" style="max-height: 380px; overflow-y: auto;">
                    @forelse($recentNotifications as $notif)
                        @php
                            $data = $notif->data;
                            $isUnread = is_null($notif->read_at);
                            $color = $data['color'] ?? 'primary';
                            $icon = $data['icon'] ?? 'notifications';
                            $bgBadgeMap = [
                                'success'   => 'badge-success',
                                'warning'   => 'badge-warning',
                                'danger'    => 'badge-danger',
                                'info'      => 'badge-info',
                                'primary'   => 'badge-primary',
                                'secondary' => 'badge-secondary',
                            ];
                            $badgeClass = $bgBadgeMap[$color] ?? 'badge-primary';
                        @endphp
                        <a href="{{ route('admin.notifications.read', $notif->id) }}" class="d-flex align-items-start px-3 py-2.5 border-bottom text-decoration-none notification-dropdown-item {{ $isUnread ? 'bg-light font-weight-bold' : 'text-muted' }}" style="transition: background 0.15s ease; color: inherit;">
                            <div class="badge {{ $badgeClass }} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ml-2 mr-2" style="width: 34px; height: 34px; padding: 0;">
                                <span class="material-symbols-outlined text-white" style="font-size: 18px;">{{ $icon }}</span>
                            </div>
                            <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="text-dark text-truncate" style="font-size: 12.5px; max-width: 190px;">{{ $data['title'] ?? 'إشعار إداري' }}</span>
                                    @if($isUnread)
                                        <span class="badge badge-pill badge-danger" style="font-size: 9px; padding: 1px 5px;">جديد</span>
                                    @endif
                                </div>
                                <div class="mb-1 text-muted" style="font-size: 11px; line-height: 1.35; white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    {{ $data['message'] ?? '' }}
                                </div>
                                <small class="text-muted d-block" style="font-size: 10px;">
                                    {{ $notif->created_at ? $notif->created_at->diffForHumans() : '' }}
                                </small>
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4 px-3 text-muted" id="notification-dropdown-empty">
                            <span class="material-symbols-outlined d-block mb-1 text-secondary" style="font-size: 32px; opacity: 0.4;">notifications_off</span>
                            <span style="font-size: 12.5px;">لا توجد إشعارات حالياً</span>
                        </div>
                    @endforelse
                </div>

                <!-- Footer -->
                <div class="p-2 bg-light border-top text-center">
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-sm btn-block btn-primary font-weight-bold py-1" style="font-size: 12px; border-radius: 6px;">
                        عرض جميع الإشعارات
                    </a>
                </div>
            </div>
        </li>

        <!-- Language Switcher -->
        <li class="dropdown">
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="اختيار اللغة">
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
            <a class="app-nav__item" href="#" data-toggle="dropdown" aria-label="الملف الشخصي">
                <span class="material-symbols-outlined" style="font-size: 26px;">account_circle</span>
            </a>
            <ul class="dropdown-menu settings-menu dropdown-menu-right">
                <li class="px-3 py-2 border-bottom mb-2">
                    <div class="font-weight-bold text-dark text-truncate" style="font-size: 13.5px;">{{ auth('web')->user()->name }}</div>
                    <small class="text-muted text-truncate d-block" dir="ltr" style="text-align: right; font-size: 11px;">{{ auth('web')->user()->email }}</small>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center" href="#">
                        <span class="material-symbols-outlined text-primary">person</span>
                        <span>{{ __('auth.profile') }}</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center text-danger" href="{{ route('admin.logout') }}"
                        onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                        <span class="material-symbols-outlined text-danger">logout</span>
                        <span>{{ __('auth.logout') }}</span>
                        <form id="logout-form" action="{{ route('admin.logout') }}" method="get" style="display: none;">
                            @csrf
                        </form>
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</header>

<!-- Floating Toast Container for Real-time Admin Notifications -->
<div id="admin-toast-container" style="position: fixed; top: 70px; z-index: 99999; width: 380px; max-width: 90vw; pointer-events: none; {{ app()->getLocale() == 'ar' ? 'left: 20px;' : 'right: 20px;' }}"></div>

<style>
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
    @keyframes highlightFade {
        0% { background-color: #e0f2fe; }
        100% { background-color: #f8f9fa; }
    }
    .notification-toast-card {
        pointer-events: auto;
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        border: 1px solid rgba(0, 0, 0, 0.08);
        overflow: hidden;
        margin-bottom: 12px;
        transition: all 0.3s ease;
        animation: slideInDown 0.35s ease;
    }
    @keyframes slideInDown {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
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

        // Show floating toast alert
        function showNotificationToast(notification) {
            const colorMap = {
                'success':   { bg: 'badge-success', text: 'text-white' },
                'warning':   { bg: 'badge-warning', text: 'text-dark' },
                'danger':    { bg: 'badge-danger', text: 'text-white' },
                'info':      { bg: 'badge-info', text: 'text-white' },
                'primary':   { bg: 'badge-primary', text: 'text-white' },
                'secondary': { bg: 'badge-secondary', text: 'text-white' }
            };
            const styleInfo = colorMap[notification.color] || { bg: 'badge-primary', text: 'text-white' };
            const readUrl = "{{ url('admin/notifications') }}/" + notification.id + "/read";

            const $toast = $(`
                <div class="notification-toast-card p-3 d-flex align-items-start" role="alert" style="cursor: pointer;">
                    <div class="badge ${styleInfo.bg} ${styleInfo.text} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ml-2 mr-2" style="width: 38px; height: 38px; padding: 0;">
                        <span class="material-symbols-outlined" style="font-size: 20px;">${escapeHtml(notification.icon || 'notifications')}</span>
                    </div>
                    <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <strong class="text-dark text-truncate" style="font-size: 13px;">${escapeHtml(notification.title || 'إشعار إداري جديد')}</strong>
                            <button type="button" class="close toast-close-btn ml-1 mr-1 text-muted" aria-label="Close" style="font-size: 18px; outline: none; border: none; background: transparent;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="text-secondary mb-1" style="font-size: 11.5px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            ${escapeHtml(notification.message || '')}
                        </div>
                        <small class="text-muted" style="font-size: 10px;">الآن</small>
                    </div>
                </div>
            `);

            // Clicking toast navigates to notification
            $toast.on('click', function(e) {
                if ($(e.target).closest('.toast-close-btn').length > 0) return;
                window.location.href = readUrl;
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
            const $bellIcon = $('#admin-notifications-bell .material-symbols-outlined');
            $bellIcon.addClass('bell-ringing');
            setTimeout(function() { $bellIcon.removeClass('bell-ringing'); }, 800);

            // 3. Increment badge counter
            const $badge = $('#notification-unread-badge');
            let current = parseInt($badge.text(), 10);
            if (isNaN(current) || current < 0) current = 0;
            const newCount = current + 1;
            $badge.removeClass('d-none').text(newCount > 99 ? '99+' : newCount);
            $('#mark-all-read-btn').removeClass('d-none');

            // 4. Remove empty state if present
            $('#notification-dropdown-empty').remove();

            // 5. Prepend new item to dropdown
            const colorClassMap = {
                'success':   'badge-success',
                'warning':   'badge-warning',
                'danger':    'badge-danger',
                'info':      'badge-info',
                'primary':   'badge-primary',
                'secondary': 'badge-secondary'
            };
            const badgeClass = colorClassMap[notification.color] || 'badge-primary';
            const readUrl = "{{ url('admin/notifications') }}/" + notification.id + "/read";

            const itemHtml = `
                <a href="${readUrl}" class="d-flex align-items-start px-3 py-2.5 border-bottom text-decoration-none notification-dropdown-item bg-light font-weight-bold" style="transition: background 0.25s ease; color: inherit; animation: highlightFade 3s ease;">
                    <div class="badge ${badgeClass} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ml-2 mr-2" style="width: 34px; height: 34px; padding: 0;">
                        <span class="material-symbols-outlined text-white" style="font-size: 18px;">${escapeHtml(notification.icon || 'notifications')}</span>
                    </div>
                    <div class="flex-grow-1 overflow-hidden" style="min-width: 0;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="text-dark text-truncate" style="font-size: 12.5px; max-width: 190px;">${escapeHtml(notification.title || 'إشعار إداري')}</span>
                            <span class="badge badge-pill badge-danger" style="font-size: 9px; padding: 1px 5px;">جديد</span>
                        </div>
                        <div class="mb-1 text-muted" style="font-size: 11px; line-height: 1.35; white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            ${escapeHtml(notification.message || '')}
                        </div>
                        <small class="text-muted d-block" style="font-size: 10px;">
                            ${escapeHtml(notification.time_ago || 'الآن')}
                        </small>
                    </div>
                </a>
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

        // Subscribe to Laravel Echo via Reverb WebSockets
        if (typeof window.Echo !== 'undefined' && currentAdminId > 0) {
            try {
                window.Echo.private('App.Models.User.' + currentAdminId)
                    .notification(function(notification) {
                        handleIncomingAdminNotification(notification);
                    });
            } catch (err) {
                console.warn('Real-time notification subscription error:', err);
            }
        }

        // Mark all notifications as read via AJAX
        $('#mark-all-read-btn').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const $btn = $(this);
            $btn.prop('disabled', true).text('جاري...');

            $.ajax({
                url: "{{ route('admin.notifications.mark-all-read') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    $('#notification-unread-badge').addClass('d-none').text('0');
                    $btn.addClass('d-none');
                    $('.notification-dropdown-item').removeClass('bg-light font-weight-bold').addClass('text-muted');
                    $('.notification-dropdown-item .badge-pill').remove();
                },
                complete: function() {
                    $btn.prop('disabled', false).text('تحديد الكل كمقروء');
                }
            });
        });

        // Periodic check for new unread notifications (every 60s fallback)
        function checkUnreadNotifications() {
            $.ajax({
                url: "{{ route('admin.notifications.unread-count') }}",
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    const count = res.unread_count || 0;
                    const $badge = $('#notification-unread-badge');
                    if (count > 0) {
                        $badge.removeClass('d-none').text(count > 99 ? '99+' : count);
                        $('#mark-all-read-btn').removeClass('d-none');
                    } else {
                        $badge.addClass('d-none').text('0');
                        $('#mark-all-read-btn').addClass('d-none');
                    }
                }
            });
        }

        // Run unread fallback check every 60 seconds
        setInterval(checkUnreadNotifications, 60000);
    });
</script>

