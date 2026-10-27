<x-mobile.layout :activeTab="'notifications'">
    <x-slot:title>مركز التنبيهات والإشعارات</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="notifications-root">
        <!-- 🔹 1. الهيدر الموحد لصفحة التنبيهات -->
        <header class="p-4 border-b border-clinic-border bg-clinic-card/95 backdrop-blur-md sticky top-0 z-30 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('mobile.home') }}" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text flex items-center justify-center active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </a>
                <div>
                    <h1 class="text-sm font-black text-clinic-text flex items-center gap-1.5">
                        <span>مركز التنبيهات</span>
                        @if($unreadCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-clinic-primary text-white text-[10px] font-bold">
                                {{ $unreadCount }} جديدة
                            </span>
                        @endif
                    </h1>
                    <p class="text-[10px] text-clinic-muted font-bold">آخر مستجدات مواعيدك وفحوصاتك الطبية</p>
                </div>
            </div>

            <button type="button" id="mark-all-read-btn" class="text-[11px] font-bold text-clinic-primary hover:underline flex items-center gap-1 cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">done_all</span>
                <span>تحديد الكل كمقروء</span>
            </button>
        </header>

        <!-- 🔹 2. فيلتر التصنيفات السريعة -->
        <div class="px-4 py-2.5 bg-clinic-bg border-b border-clinic-border flex items-center gap-2 overflow-x-auto hide-scrollbar">
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-black bg-clinic-primary text-white shadow-2xs shrink-0 cursor-pointer" data-filter="all">
                الكل ({{ count($notifications) }})
            </button>
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 shrink-0 cursor-pointer" data-filter="appointment">
                المواعيد
            </button>
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 shrink-0 cursor-pointer" data-filter="prescription">
                الروشتات
            </button>
            <button type="button" class="notif-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 shrink-0 cursor-pointer" data-filter="store">
                المتجر
            </button>
        </div>

        <!-- 🔹 3. قائمة التنبيهات القابلة للتمرير -->
        <main class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-24 text-right">
            @forelse($notifications as $notif)
                <div class="notif-item bg-clinic-card rounded-2xl p-3.5 border {{ $notif['unread'] ? 'border-clinic-primary/30 bg-gradient-to-l from-clinic-primary/[0.04] via-clinic-card to-clinic-card' : 'border-clinic-border' }} shadow-2xs hover:shadow-sm transition-all space-y-2.5 relative group" data-type="{{ $notif['type'] }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <!-- الأيقونة الدالة -->
                            <div class="w-10 h-10 rounded-xl bg-{{ $notif['color'] }}-500/10 text-{{ $notif['color'] }}-600 dark:text-{{ $notif['color'] }}-400 border border-{{ $notif['color'] }}-500/20 flex items-center justify-center shrink-0">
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

                        <button type="button" class="text-[10px] text-clinic-muted hover:text-rose-500 transition-colors cursor-pointer" onclick="this.closest('.notif-item').remove()">
                            حذف
                        </button>
                    </div>
                </div>
            @empty
                <div class="py-16 text-center space-y-3">
                    <div class="w-16 h-16 rounded-3xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-[32px]">notifications_off</span>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-xs font-black text-clinic-text">لا توجد تنبيهات جديدة</h3>
                        <p class="text-[11px] text-clinic-muted">سيتم إشعارك هنا عند وجود أي تحديث بخصوص كشوفاتك ونتائجك الطبية</p>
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

                // Mark all read
                const markAllBtn = root.querySelector('#mark-all-read-btn');
                if (markAllBtn) {
                    markAllBtn.onclick = function () {
                        root.querySelectorAll('.notif-item .animate-pulse').forEach(dot => dot.remove());
                        this.style.opacity = '0.5';
                        this.textContent = 'تم تحديد الكل كمقروء';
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
