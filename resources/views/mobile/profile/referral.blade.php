<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>برنامج المكافآت ونقاط الولاء - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="برنامج المكافآت ونقاط الولاء" 
            subtitle="دعوة أصدقاء واكسب خصومات على الكشف" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <!-- 1. كارت الرصيد والنقاط الذهبي -->
            <div class="bg-gradient-to-br from-amber-500 via-amber-600 to-orange-700 text-white rounded-3xl p-5 shadow-xl space-y-3 relative overflow-hidden border border-amber-400/40 select-none">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black tracking-wide text-white">رصيد نقاط المكافآت</span>
                    <span class="material-symbols-outlined text-[24px] text-amber-200">stars</span>
                </div>

                <div class="flex items-baseline gap-2 pt-1">
                    <span class="text-3xl font-black font-mono">{{ $data['total_points'] }}</span>
                    <span class="text-xs font-bold opacity-90">نقطة مكتسبة</span>
                </div>

                <div class="flex items-center justify-between text-xs border-t border-white/20 pt-2 font-medium">
                    <span>القيمة النقدية: <strong>{{ $data['cash_value'] }}</strong></span>
                    <span>دعوات ناجحة: <strong>{{ $data['successful_referrals'] }}</strong></span>
                </div>
            </div>

            @if (!empty($data['referral_code']))
            <!-- 2. كود الدعوة السريع -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
                <h3 class="text-xs font-black text-clinic-text">كود الدعوة الخاص بك</h3>
                <div class="flex items-center gap-2">
                    <div class="flex-1 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-center font-mono font-black text-sm text-clinic-primary tracking-wider select-all" dir="ltr">
                        {{ $data['referral_code'] }}
                    </div>
                    <button type="button" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black px-4 py-2.5 rounded-xl shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer active:scale-95">
                        <span class="material-symbols-outlined text-[16px]">content_copy</span>
                        <span>نسخ</span>
                    </button>
                </div>
            </div>
            @else
                <p class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-xs text-clinic-muted">لا يوجد برنامج إحالة مفعل أو كود مسجل لهذا الحساب.</p>
            @endif

            <!-- 3. المكافآت المتاحة للاستبدال -->
            <div class="space-y-2 pt-1">
                <span class="text-xs font-black text-clinic-text block px-1">المكافآت المتاحة:</span>
                @if (empty($data['rewards']))
                    <p class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-xs text-clinic-muted">لا توجد مكافآت متاحة لهذا الحساب حالياً.</p>
                @else
                <div class="space-y-2">
                    @foreach ($data['rewards'] ?? [] as $reward)
                        <x-mobile.profile.reward-card :reward="$reward" />
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</x-mobile.layout>
