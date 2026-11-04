<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>بطاقة التأمين الطبي - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="بطاقة التأمين الطبي" 
            subtitle="بيانات التغطية والشركاء المعتمدين" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            @if (empty($data))
                <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">health_and_safety</span>
                    <h3 class="text-sm font-black text-clinic-text">لا توجد وثيقة تأمين مسجلة</h3>
                    <p class="text-xs text-clinic-muted">ستظهر تفاصيل البوليصة بعد تسجيلها في ملفك.</p>
                </div>
            @else
            <x-mobile.profile.insurance-card :data="$data" />

            <!-- 2. تفاصيل وثيقة التأمين والتغطية -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h3 class="text-xs font-black text-clinic-text border-b border-clinic-border/60 pb-2">تفاصيل البوليصة والتغطية</h3>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/40">
                        <span class="text-[10px] text-clinic-muted font-bold block mb-1">نسبة التغطية:</span>
                        <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-mono">{{ $data['coverage_rate'] ?? 'غير محدد' }}</span>
                    </div>

                    <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/40">
                        <span class="text-[10px] text-clinic-muted font-bold block mb-1">نسبة التحمل (Copay):</span>
                        <span class="text-[11px] font-black text-clinic-text">{{ $data['copay_amount'] ?? 'غير محدد' }}</span>
                    </div>
                </div>

                <div class="space-y-1 pt-1 text-xs">
                    <span class="text-[10px] text-clinic-muted font-bold block">رقم الوثيقة / البوليصة:</span>
                    <span class="font-bold font-mono text-clinic-text block">{{ $data['policy_number'] ?? ($data['card_number'] ?? 'غير محدد') }}</span>
                </div>

                <div class="space-y-1 pt-1 text-xs">
                    <span class="text-[10px] text-clinic-muted font-bold block">الفئة والشبكة الطبية:</span>
                    <span class="font-bold text-clinic-text block">{{ $data['network_tier'] ?? 'غير محدد' }}</span>
                </div>

                <div class="space-y-1 pt-1 text-xs">
                    <span class="text-[10px] text-clinic-muted font-bold block">شروط الموافقات المسبقة:</span>
                    <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">{{ $data['approvals_needed'] ?? 'لا تتطلب موافقة مسبقة' }}</p>
                </div>
            </div>

            @endif
        </div>
    </div>
</x-mobile.layout>
