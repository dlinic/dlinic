<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>برنامج المكافآت ونقاط الولاء - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl"
         x-data="{
            copied: false,
            code: '{{ $data['referral_code'] }}',
            link: '{{ $data['share_link'] }}',
            copyCode() {
                navigator.clipboard.writeText(this.code);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },
            copyLink() {
                navigator.clipboard.writeText(this.link);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
         }">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="برنامج المكافآت ونقاط الولاء" 
            subtitle="شارك الرمز مع معارفك واكسب رصيداً وخصومات لكل كشف" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">

            {{-- رسائل التنبيه والنجاح --}}
            @if (session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- 🎁 بطاقة رصيد النقاط والمكافآت -->
            <div class="bg-gradient-to-br from-clinic-primary to-clinic-primary/80 rounded-3xl p-5 text-white shadow-md relative overflow-hidden space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-white/80 font-bold block">رصيدك الحالي من نقاط الولاء</span>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="text-3xl font-black font-mono tracking-tight">{{ number_format($data['points']) }}</span>
                            <span class="text-xs font-bold text-white/90">نقطة</span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center border border-white/30 shrink-0">
                        <span class="material-symbols-outlined text-[26px] text-amber-300">loyalty</span>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-white/20 text-xs">
                    <span class="text-white/80">القيمة النقدية المقابلة:</span>
                    <span class="font-black font-mono text-white text-sm bg-white/20 px-2.5 py-0.5 rounded-full backdrop-blur-xs">{{ $data['cash_value_formatted'] }}</span>
                </div>
            </div>

            <!-- 🔗 بطاقة رمز الدعوة والمشاركة -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center border border-amber-500/20 shrink-0">
                        <span class="material-symbols-outlined text-[20px]">share</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-black text-clinic-text">رمز الدعوة الخاص بك</h3>
                        <span class="text-[10px] text-clinic-muted font-medium">شاركه مع أصدقائك للحصول على الخصم والنقاط</span>
                    </div>
                </div>

                <!-- عرض الرمز مع زر النسخ -->
                <div class="p-3 rounded-2xl bg-clinic-bg border border-dashed border-clinic-border flex items-center justify-between gap-3">
                    <span class="font-mono text-base font-black text-clinic-primary tracking-widest">{{ $data['referral_code'] }}</span>
                    <button type="button" 
                            @click="copyCode()" 
                            class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-[11px] font-bold flex items-center gap-1.5 transition-all shadow-2xs">
                        <span class="material-symbols-outlined text-[16px]" x-text="copied ? 'check' : 'content_copy'"></span>
                        <span x-text="copied ? 'تم النسخ!' : 'نسخ الرمز'"></span>
                    </button>
                </div>

                <!-- زر مشاركة الرابط المباشر -->
                <button type="button" 
                        @click="copyLink()" 
                        class="w-full h-11 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-black text-clinic-text hover:bg-clinic-border/40 transition-all flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">link</span>
                    <span>نسخ رابط الحجز المباشر بالخصم</span>
                </button>
            </div>

            <!-- 💡 كيف يعمل البرنامج؟ -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <h3 class="text-xs font-black text-clinic-text flex items-center gap-2">
                    <span class="material-symbols-outlined text-clinic-primary text-[18px]">lightbulb</span>
                    <span>كيف تستفيد من البرنامج؟</span>
                </h3>

                <div class="space-y-2.5">
                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60">
                        <div class="w-7 h-7 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0 font-bold text-xs mt-0.5">1</div>
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-clinic-text">شارك الرمز مع معارفك</span>
                            <p class="text-[10px] text-clinic-muted">يحصل صديقك على خصم {{ $data['settings']['patient_discount_percent'] ?? 15 }}% فوراً عند حجز أول كشف.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60">
                        <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0 font-bold text-xs mt-0.5">2</div>
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-clinic-text">اكسب نقاط ولاء فور تأكيد الحجز</span>
                            <p class="text-[10px] text-clinic-muted">تُضاف إلى محفظتك {{ $data['settings']['points_per_referral'] ?? 100 }} نقطة بعد إتمام زيارة صديقك للعيادة.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60">
                        <div class="w-7 h-7 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0 font-bold text-xs mt-0.5">3</div>
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-clinic-text">استبدل النقاط بخصم على كشوفاتك</span>
                            <p class="text-[10px] text-clinic-muted">كل نقطة تعادل {{ $data['settings']['point_cash_value'] ?? 0.5 }} ج.م، ويمكنك استخدامها في خصم قيمة كشوفاتك القادمة.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 📜 سجل المعاملات والنقاط -->
            @if (!empty($data['history']))
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <h3 class="text-xs font-black text-clinic-text flex items-center gap-2">
                        <span class="material-symbols-outlined text-clinic-primary text-[18px]">history</span>
                        <span>سجل النقاط والمكافآت</span>
                    </h3>

                    <div class="space-y-2">
                        @foreach ($data['history'] as $item)
                            <div class="p-2.5 rounded-2xl bg-clinic-bg border border-clinic-border/60 flex items-center justify-between text-xs">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-clinic-text block text-[11px]">{{ $item['note'] ?? 'تعديل نقاط' }}</span>
                                    <span class="text-[9px] text-clinic-muted block">{{ $item['date'] ?? '' }}</span>
                                </div>
                                <span class="font-mono font-black {{ ($item['type'] ?? '') === 'bonus' ? 'text-emerald-500' : 'text-rose-500' }}">
                                    {{ ($item['type'] ?? '') === 'bonus' ? '+' : '-' }}{{ $item['points'] ?? 0 }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-mobile.layout>
