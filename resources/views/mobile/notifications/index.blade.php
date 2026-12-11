<x-mobile.layout :activeTab="'notifications'">
    <x-slot:title>{{ __('mobile.notifications.page_title') }}</x-slot:title>
    @php
        // The clinic panel reuses this screen: back and read/delete go to its own routes.
        $isStaffNotifications = request()->is('mobile/doctor-admin*');
        $notificationsBackUrl = $isStaffNotifications ? route('mobile.doctor-admin.dashboard') : route('mobile.home');
        $notificationsBasePath = $isStaffNotifications ? '/mobile/doctor-admin/notifications' : '/mobile/notifications';
    @endphp

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="notifications-root">
        <header class="px-4 pb-3 pt-safe-header border-b border-clinic-border bg-clinic-card/95 backdrop-blur-md sticky top-0 z-30 flex items-center justify-between" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
            <div class="flex items-center gap-3">
                <a href="{{ $notificationsBackUrl }}" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text flex items-center justify-center active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[20px] rtl:rotate-0 ltr:rotate-180">arrow_forward</span>
                </a>
                <div>
                    <h1 class="text-sm font-black text-clinic-text flex items-center gap-1.5">
                        <span>{{ __('mobile.notifications.header_title') }}</span>
                        @if($unreadCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-clinic-primary text-white text-[10px] font-bold">
                                {{ __('mobile.notifications.new_count', ['count' => $unreadCount]) }}
                            </span>
                        @endif
                    </h1>
                    <p class="text-[10px] text-clinic-muted font-bold">{{ __('mobile.notifications.header_subtitle') }}</p>
                </div>
            </div>

            <button type="button" id="mark-all-read-btn" class="text-[11px] font-bold text-clinic-primary hover:underline flex items-center gap-1 cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">done_all</span>
                <span>{{ __('mobile.notifications.mark_all_read') }}</span>
            </button>
        </header>

        <div class="px-4 py-2.5 bg-clinic-bg border-b border-clinic-border flex items-center gap-2 overflow-x-auto hide-scrollbar">
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-black bg-clinic-primary text-white shadow-2xs shrink-0 cursor-pointer" data-filter="all">
                {{ __('mobile.notifications.filter_all', ['count' => count($notifications)]) }}
            </button>
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 shrink-0 cursor-pointer" data-filter="appointment">
                {{ __('mobile.notifications.filter_appointments') }}
            </button>
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 shrink-0 cursor-pointer" data-filter="prescription">
                {{ __('mobile.notifications.filter_prescriptions') }}
            </button>
            @if (config('dlinic.store_enabled'))
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 shrink-0 cursor-pointer" data-filter="store">
                {{ __('mobile.notifications.filter_store') }}
            </button>
            @endif
        </div>

        <main class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-24 text-start">
            @forelse($notifications as $notif)
                <div class="notif-item bg-clinic-card rounded-2xl p-3.5 border {{ $notif['unread'] ? 'border-clinic-primary/30 bg-gradient-to-l from-clinic-primary/[0.04] via-clinic-card to-clinic-card' : 'border-clinic-border' }} shadow-2xs hover:shadow-sm transition-all space-y-2.5 relative group" data-type="{{ $notif['type'] }}" data-notification-id="{{ $notif['id'] }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            @php
                                $colorClasses = match($notif['color'] ?? 'blue') {
                                    'emerald', 'green' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                                    'indigo', 'purple' => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/20',
                                    'amber', 'yellow' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                                    'rose', 'red' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                                    default => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                                };
                            @endphp
                            <!-- الأيقونة الدالة -->
                            <div class="w-10 h-10 rounded-xl {{ $colorClasses }} border flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">{{ $notif['icon'] }}</span>
                            </div>

                            <!-- المحتوى والتفاصيل -->
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-2">
                                    <h2 class="text-xs font-black text-clinic-text truncate">{{ $notif['title'] }}</h2>
                                    @if($notif['unread'])
                                        <span class="w-2 h-2 rounded-full bg-clinic-primary shrink-0 animate-pulse"></span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-clinic-muted leading-relaxed font-medium">
                                    {{ $notif['body'] }}
                                </p>
                            </div>
                        </div>

                        <!-- التوقيت -->
                        <span class="text-[9px] text-clinic-muted font-bold shrink-0 whitespace-nowrap bg-clinic-bg-subtle px-2 py-0.5 rounded-md border border-clinic-border">
                            {{ $notif['time'] }}
                        </span>
                    </div>

                    <!-- رابط الإجراء السريع -->
                    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between">
                        <a href="{{ $notif['action_url'] }}" class="inline-flex items-center gap-1.5 text-[11px] font-black text-clinic-primary hover:underline">
                            <span>{{ $notif['action_label'] }}</span>
                            <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                        </a>

                        <button type="button" data-notification-delete class="text-[10px] text-clinic-muted hover:text-rose-500 transition-colors cursor-pointer">
                            {{ __('mobile.notifications.delete_btn') }}
                        </button>
                        @if($notif['unread'])
                            <button type="button" data-notification-read class="text-[10px] text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">{{ __('mobile.notifications.mark_read_btn') }}</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-16 text-center space-y-3">
                    <div class="w-16 h-16 rounded-3xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-[32px]">notifications_off</span>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.notifications.empty_title') }}</h3>
                        <p class="text-[11px] text-clinic-muted">{{ __('mobile.notifications.empty_desc') }}</p>
                    </div>
                </div>
            @endforelse
        </main>
    </div>

    @push('scripts')
    <script>
        (function () {
            function initNotificationFilters() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const filterBtns = root.querySelectorAll('.notif-filter-btn');
                const notifItems = root.querySelectorAll('.notif-item');

                if (!filterBtns.length) return;

                filterBtns.forEach(btn => {
                    btn.onclick = function () {
                        filterBtns.forEach(b => {
                            b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-2xs');
                            b.classList.add('bg-clinic-card', 'text-clinic-muted');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-2xs');
                        this.classList.remove('bg-clinic-card', 'text-clinic-muted');

                        const filter = this.getAttribute('data-filter');
                        notifItems.forEach(item => {
                            if (filter === 'all' || item.getAttribute('data-type') === filter) {
                                item.style.display = 'block';
                            } else {
                                item.style.display = 'none';
                            }
                        });
                    };
                });

                const notificationsBase = @js($notificationsBasePath);
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
                const send = async (url, method = 'POST') => {
                    const response = await fetch(url, {
                        method,
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}) },
                    });
                    if (!response.ok) throw new Error(@js(__('mobile.notifications.update_failed')));
                    return response.json();
                };

                root.querySelectorAll('[data-notification-read]').forEach(button => {
                    button.onclick = async function () {
                        const item = this.closest('.notif-item');
                        try {
                            await send(`${notificationsBase}/${encodeURIComponent(item.dataset.notificationId)}/read`);
                            item.classList.remove('border-clinic-primary/30', 'bg-gradient-to-l', 'from-clinic-primary/[0.04]', 'via-clinic-card', 'to-clinic-card');
                            item.classList.add('border-clinic-border');
                            item.querySelector('.animate-pulse')?.remove();
                            this.remove();
                        } catch (error) {
                            console.error(error);
                        }
                    };
                });

                root.querySelectorAll('[data-notification-delete]').forEach(button => {
                    button.onclick = async function () {
                        const item = this.closest('.notif-item');
                        try {
                            await send(`${notificationsBase}/${encodeURIComponent(item.dataset.notificationId)}`, 'DELETE');
                            item.remove();
                        } catch (error) {
                            console.error(error);
                        }
                    };
                });

                // Mark all read in the tenant database.
                const markAllBtn = root.querySelector('#mark-all-read-btn');
                if (markAllBtn) {
                    markAllBtn.onclick = async function () {
                        try {
                            await send(`${notificationsBase}/read-all`);
                            root.querySelectorAll('.notif-item .animate-pulse').forEach(dot => dot.remove());
                            root.querySelectorAll('[data-notification-read]').forEach(button => button.remove());
                            this.style.opacity = '0.5';
                            this.textContent = @js(__('mobile.notifications.marked_all_read'));
                        } catch (error) {
                            console.error(error);
                        }
                    };
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initNotificationFilters);
            } else {
                initNotificationFilters();
            }
            document.addEventListener('mobile:navigated', initNotificationFilters);
        })();
    </script>
    @endpush
</x-mobile.layout>
