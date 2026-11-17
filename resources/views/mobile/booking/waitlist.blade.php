<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>قائمة الانتظار الذكية - عيادة {{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/appointments"
                title="قائمة الانتظار الذكية"
                subtitle="احجز دورك في حال إلغاء أي موعد شاغر"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right" id="waitlist-container">

            @if (session('success'))
                <div class="p-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 rounded-2xl text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('info'))
                <div class="p-3 bg-sky-500/10 border border-sky-500/20 text-sky-600 dark:text-sky-400 rounded-2xl text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">info</span>
                    <span>{{ session('info') }}</span>
                </div>
            @endif
            @if (session('warning'))
                <div class="p-3 bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 rounded-2xl text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">warning</span>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            <!-- 🌟 2.1 كارت حالة الانتظار وترتيب المريض -->
            @if ($data['registered'] ?? false)
                <x-mobile.booking.waitlist.status-card
                    :doctorName="$data['doctor_name'] ?? 'غير محدد'"
                    :requestedDate="$data['requested_date'] ?? 'غير محدد'"
                    :waitlistPosition="$data['waitlist_position'] ?? '—'"
                    :status="$data['status'] ?? 'مسجل'"
                />
                <x-mobile.booking.waitlist.action-footer
                    :waitlistPosition="$data['waitlist_position'] ?? '—'"
                    :cancelUrl="'/mobile/appointments'"
                />
            @else
                <div class="bg-clinic-card rounded-3xl border border-clinic-border p-5 space-y-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-xl">event_available</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-clinic-text">الانضمام لقائمة الانتظار الذكية</h3>
                            <p class="text-[11px] text-clinic-muted font-medium">سجّل موعدك المفضل وسنخبرك فور توفر إلغاء أو موعد شاغر</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('mobile.booking.waitlist.join') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-clinic-text mb-1.5">التاريخ المطلوب *</label>
                            <input type="date" name="preferred_date" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}"
                                class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                        </div>

                        @if(!empty($data['doctors']) && count($data['doctors']) > 0)
                            <div>
                                <label class="block text-xs font-bold text-clinic-text mb-1.5">الطبيب (اختياري)</label>
                                <select name="doctor_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                                    <option value="">أي طبيب متاح</option>
                                    @foreach($data['doctors'] as $doc)
                                        <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if(!empty($data['services']) && count($data['services']) > 0)
                            <div>
                                <label class="block text-xs font-bold text-clinic-text mb-1.5">الخدمة (اختياري)</label>
                                <select name="service_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                                    <option value="">كشف عام</option>
                                    @foreach($data['services'] as $svc)
                                        <option value="{{ $svc->id }}">{{ $svc->name }} ({{ number_format((float) $svc->price, 0) }} ج.م)</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-clinic-text mb-1.5">ملاحظات أو توقيت مفضل (اختياري)</label>
                            <input type="text" name="notes" placeholder="مثال: يفضل الفترة المسائية" maxlength="500"
                                class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                        </div>

                        <button type="submit"
                            class="w-full bg-clinic-primary hover:bg-clinic-primary/90 text-white py-3 px-4 rounded-xl text-xs font-black flex items-center justify-center gap-2 shadow-md active:scale-[0.99] transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
                            <span>انضم لقائمة الانتظار الآن</span>
                        </button>
                    </form>
                </div>
            @endif

            <!-- 🌟 2.2 كارت كيف تعمل قائمة الانتظار وسياسة التنبيه -->
            <x-mobile.booking.waitlist.info-card :alertPolicy="$data['alert_policy'] ?? 'لا توجد معلومات انتظار مسجلة.'" />

        </div>
    </div>
</x-mobile.layout>
