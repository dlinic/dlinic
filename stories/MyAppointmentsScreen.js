/**
 * 📋 MyAppointmentsScreen Component for Storybook
 * شاشة قائمة مواعيدي المعتمدة من مواصفات Stitch (Screen 3)
 */
export const createMyAppointmentsScreen = ({
    activeTab = 'upcoming', // 'upcoming' | 'past' | 'cancelled'
    upcomingCount = 2,
    pastCount = 5,
    cancelledCount = 1
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-clinic-text font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Top App Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-2.5">
                <h1 class="text-base font-extrabold text-clinic-text">مواعيدي</h1>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary/10 text-clinic-primary">${upcomingCount} نشطة</span>
            </div>

            <!-- زر حجز موعد جديد -->
            <button type="button" data-nav="booking" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>حجز جديد</span>
            </button>
        </header>

        <!-- 🔹 3. Segmented Tabs Filter (Stitch Spec) -->
        <div class="p-3 bg-clinic-card border-b border-clinic-border/60 flex-shrink-0 z-30">
            <div class="bg-clinic-bg-subtle p-1 rounded-2xl flex items-center justify-between text-xs font-bold">
                <button type="button" class="flex-1 py-2 rounded-xl transition-all ${
                    activeTab === 'upcoming' 
                    ? 'bg-clinic-primary text-white shadow-sm' 
                    : 'text-clinic-muted hover:text-clinic-text'
                }">
                    القادمة (${upcomingCount})
                </button>
                <button type="button" class="flex-1 py-2 rounded-xl transition-all ${
                    activeTab === 'past' 
                    ? 'bg-clinic-primary text-white shadow-sm' 
                    : 'text-clinic-muted hover:text-clinic-text'
                }">
                    السابقة (${pastCount})
                </button>
                <button type="button" class="flex-1 py-2 rounded-xl transition-all ${
                    activeTab === 'cancelled' 
                    ? 'bg-clinic-primary text-white shadow-sm' 
                    : 'text-clinic-muted hover:text-clinic-text'
                }">
                    الملغاة (${cancelledCount})
                </button>
            </div>
        </div>

        <!-- 🔹 4. Scrollable Appointments List -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-24">
            
            <!-- موعد 1: مؤكد رسمياً -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-3">
                        <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80" 
                             alt="Doctor" 
                             class="w-12 h-12 rounded-xl object-cover border border-clinic-primary/20" />
                        <div class="text-right">
                            <h3 class="text-xs font-bold text-clinic-text">د. أحمد خليل</h3>
                            <p class="text-[11px] text-clinic-muted">استشاري القلب والأوعية الدموية</p>
                        </div>
                    </div>
                    <!-- بادج أخضر زمردي مؤكد -->
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        <span class="material-symbols-outlined text-[13px] fill">check_circle</span>
                        مؤكد
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">event</span>
                            الخميس 19 أكتوبر 2026
                        </span>
                        <span class="font-bold text-clinic-primary">04:30 م</span>
                    </div>
                    <div class="flex items-center gap-1 text-[11px] text-clinic-muted">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">location_on</span>
                        الفرع الرئيسي - المعادي (شارع النصر)
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <button type="button" data-nav="ticket" class="flex-1 py-2 px-3 bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary font-bold text-xs rounded-xl transition-colors">
                        عرض التذكرة
                    </button>
                    <button type="button" data-nav="reschedule" class="py-2 px-3 bg-clinic-bg-subtle hover:bg-clinic-card border border-clinic-border text-clinic-muted font-bold text-xs rounded-xl transition-colors">
                        إعادة جدولة
                    </button>
                </div>
            </div>

            <!-- موعد 2: قيد التأكيد والمراجعة -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-3">
                        <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80" 
                             alt="Doctor" 
                             class="w-12 h-12 rounded-xl object-cover border border-clinic-primary/20" />
                        <div class="text-right">
                            <h3 class="text-xs font-bold text-clinic-text">د. أحمد خليل</h3>
                            <p class="text-[11px] text-clinic-muted">كشف عيادة - فرع التجمع</p>
                        </div>
                    </div>
                    <!-- بادج أصفر/برتقالي قيد المراجعة -->
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                        <span class="material-symbols-outlined text-[13px]">hourglass_top</span>
                        قيد المراجعة
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">event</span>
                            الأحد 22 أكتوبر 2026
                        </span>
                        <span class="font-bold text-clinic-primary">10:00 ص</span>
                    </div>
                    <div class="flex items-center gap-1 text-[11px] text-clinic-muted">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">location_on</span>
                        فرع التجمع الخامس - عيادة 204
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <button type="button" data-nav="reschedule" class="w-full py-2 px-3 bg-red-500/10 hover:bg-red-500/20 text-red-600 dark:text-red-400 font-bold text-xs rounded-xl transition-colors">
                        إلغاء طلب الحجز
                    </button>
                </div>
            </div>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar (Active on Appointments) -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary">
                <span class="material-symbols-outlined text-[20px]">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="appointments" class="flex flex-col items-center text-clinic-primary font-bold">
                <span class="material-symbols-outlined text-[20px] fill">calendar_today</span>
                <span class="text-[9px]">المواعيد</span>
            </button>
            <button type="button" data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثة</span>
            </button>
            <button type="button" data-nav="notifications" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                <span class="text-[9px]">التنبيهات</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
