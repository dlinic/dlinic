<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>طرق الدفع والمحافظ الإلكترونية - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="طرق الدفع والمحافظ" 
            subtitle="إدارة البطاقات البنكية وفودافون كاش وإنستاباي" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
            <!-- 1. زر إضافة وسيلة دفع جديدة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black text-clinic-text">وسائل الدفع المحفوظة</h3>
                    <p class="text-[10px] text-clinic-muted font-medium mt-0.5">الدفع السريع للكشوفات والخدمات</p>
                </div>
                <button type="button" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black px-3 py-2 rounded-xl shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">add_card</span>
                    <span>إضافة بطاقة</span>
                </button>
            </div>

            <!-- 2. البطاقات البنكية (Cards) -->
            <div class="space-y-2">
                <span class="text-xs font-black text-clinic-text block px-1">البطاقات الائتمانية والخصم:</span>
                <div class="space-y-2.5">
                    @foreach ($data['cards'] as $card)
                    <div class="bg-gradient-to-r {{ $card['type'] === 'visa' ? 'from-blue-700 via-blue-800 to-indigo-950' : 'from-slate-700 via-slate-800 to-slate-950' }} text-white rounded-2xl p-4 shadow-md space-y-3 relative overflow-hidden border border-white/20 select-none">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black tracking-wide text-white">{{ $card['title'] }}</span>
                            @if ($card['is_default'])
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-full bg-white/20 text-white border border-white/30 backdrop-blur-xs">
                                    افتراضية
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between font-mono pt-1 text-white">
                            <span class="text-sm font-bold tracking-widest">•••• •••• •••• {{ $card['last_four'] }}</span>
                            <span class="text-[10px] opacity-90">{{ $card['expiry'] }}</span>
                        </div>
                    </div>
                @endforeach
                </div>
            </div>

            <!-- 3. المحافظ الإلكترونية وإنستاباي -->
            <div class="space-y-2 pt-2">
                <span class="text-xs font-black text-clinic-text block px-1">المحافظ الإلكترونية وإنستاباي:</span>
                <div class="space-y-2">
                    @foreach ($data['wallets'] as $wallet)
                        <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">{{ $wallet['icon'] }}</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-black text-clinic-text">{{ $wallet['title'] }}</h4>
                                    <p class="text-[10px] text-clinic-muted font-mono font-medium mt-0.5">{{ $wallet['phone'] ?? $wallet['account'] }}</p>
                                </div>
                            </div>
                            <button type="button" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1 transition-colors cursor-pointer">
                                حذف
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-mobile.layout>
