@props([
    'name' => 'د. أحمد خليل',
    'specialty' => 'استشاري أمراض القلب والأوعية الدموية والقسطرة التداخلية',
    'doctorCode' => '#8472',
    'license' => 'استشاري أول معتمد',
])

<div class="relative -mt-6 z-20 bg-white rounded-t-[32px] px-5 pt-4 pb-2 shadow-[0_-8px_30px_rgba(8,117,209,0.06)] border-t border-slate-100">
    <!-- Center Pull Bar Indicator -->
    <div class="w-10 h-1 rounded-full bg-slate-200 mx-auto mb-3"></div>

    <div class="flex flex-col space-y-1.5 text-right">
        <!-- Name & Verified Row -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
                <h1 class="text-xl font-black text-[#12233F] tracking-tight">{{ $name }}</h1>
                <span class="material-symbols-outlined text-[22px] text-[#0875D1] fill select-none" title="طبيب معتمد">verified</span>
            </div>

            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#EBF5FD] text-[10px] font-bold text-[#0875D1] border border-[#DCEFFF]">
                <span class="material-symbols-outlined text-[13px]">badge</span>
                <span>كود الطبيب: {{ $doctorCode }}</span>
            </span>
        </div>

        <!-- Specialty Subtitle -->
        <p class="text-xs font-semibold text-[#64748B] leading-relaxed">{{ $specialty }}</p>

        <!-- Trust Badges Row -->
        <div class="flex items-center gap-1.5 pt-0.5">
            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#059669] bg-[#ECFDF5] px-2.5 py-1 rounded-full border border-emerald-100">
                <span class="material-symbols-outlined text-[13px]">verified_user</span>
                <span>{{ $license }}</span>
            </span>

            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#475569] bg-[#F8FAFC] px-2.5 py-1 rounded-full border border-slate-200">
                <span class="material-symbols-outlined text-[13px] text-[#00A6B5]">domain</span>
                <span>عيادة القلب التخصصية</span>
            </span>
        </div>
    </div>
</div>
