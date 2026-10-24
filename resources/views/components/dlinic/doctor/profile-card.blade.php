@props([
    'name' => 'د. سارة أحمد حسن',
    'specialty' => 'استشاري أول طب الأطفال وحديثي الولادة',
    'doctorCode' => '#8472',
    'license' => 'استشاري أول معتمد',
    'clinicName' => 'مجمع الأمل الطبي للأطفال',
])

<div class="relative -mt-6 z-20 bg-clinic-card rounded-t-[32px] px-5 pt-4 pb-2 shadow-[0_-8px_30px_rgba(0,0,0,0.05)] border-t border-clinic-border">
    <!-- Center Pull Bar Indicator -->
    <div class="w-10 h-1 rounded-full bg-clinic-border mx-auto mb-3"></div>

    <div class="flex flex-col space-y-1.5 text-right">
        <!-- Name & Verified Row -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
                <h1 class="text-xl font-black text-clinic-text tracking-tight">{{ $name }}</h1>
                <span class="material-symbols-outlined text-[22px] text-clinic-primary fill select-none" title="طبيب معتمد">verified</span>
            </div>

            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-clinic-primary-soft text-[10px] font-bold text-clinic-primary border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[13px]">badge</span>
                <span>كود الطبيب: {{ $doctorCode }}</span>
            </span>
        </div>

        <!-- Specialty Subtitle -->
        <p class="text-xs font-semibold text-clinic-muted leading-relaxed">{{ $specialty }}</p>

        <!-- Trust Badges Row -->
        <div class="flex items-center gap-1.5 pt-0.5">
            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-clinic-success bg-clinic-success-light dark:bg-clinic-success/15 px-2.5 py-1 rounded-full border border-clinic-success/20">
                <span class="material-symbols-outlined text-[13px]">verified_user</span>
                <span>{{ $license }}</span>
            </span>

            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-clinic-muted bg-clinic-bg-subtle px-2.5 py-1 rounded-full border border-clinic-border">
                <span class="material-symbols-outlined text-[13px] text-clinic-accent">domain</span>
                <span>{{ $clinicName }}</span>
            </span>
        </div>
    </div>
</div>
