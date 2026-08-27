@props([
    'clinicName' => 'عيادة د. أحمد خليل',
    'specialtyBadge' => 'العيادة الرقمية التخصصية',
    'description' => 'بوابتك الطبية الذكية لمتابعة صحة القلب، حجز المواعيد، واستشارات الفيديو المباشرة بكل أمان.',
    'icon' => 'cardiology',
    'image' => null,
    'workspacesUrl' => '/mobile/workspaces',
])

{{--
    ==============================================================================
    🌟 Clinic Brand Hero Component
    Displays clinic avatar/icon, badge, heading, description, and workspace switch pill.
    ==============================================================================
--}}
<div class="space-y-4 pt-2 text-center select-none">
    <!-- Branding Icon / Avatar -->
    <div class="relative mx-auto w-20 h-20 rounded-3xl bg-clinic-primary-light border-2 border-clinic-primary shadow-md flex items-center justify-center p-1">
        @if($image)
            <img src="{{ $image }}" alt="{{ $clinicName }}" class="w-full h-full object-cover rounded-[20px]" />
        @else
            <div class="w-full h-full bg-clinic-card rounded-[20px] flex items-center justify-center text-clinic-primary shadow-inner">
                <span class="material-symbols-outlined text-[38px]" aria-hidden="true">{{ $icon }}</span>
            </div>
        @endif
    </div>

    <div class="space-y-2">
        <!-- Specialty Badge -->
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-light text-clinic-primary text-[10px] font-black border border-clinic-primary/20 shadow-2xs">
            <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
            <span>{{ $specialtyBadge }}</span>
        </div>

        <!-- Clinic / Doctor Title -->
        <h1 class="text-xl font-black text-clinic-text leading-tight tracking-tight">
            {{ $clinicName }}
        </h1>

        <!-- Bio / Overview -->
        <p class="text-[11px] text-clinic-muted font-bold leading-relaxed px-4">
            {{ $description }}
        </p>

        <!-- Active Workspace Quick Switcher -->
        <div class="pt-1.5">
            <a href="{{ $workspacesUrl }}"
               title="التبديل بين الأطباء والعيادات"
               class="inline-flex items-center gap-1.5 py-1.5 px-3.5 rounded-full bg-clinic-card hover:bg-clinic-primary-light border border-clinic-primary/30 hover:border-clinic-primary shadow-2xs text-[11px] font-black text-clinic-text hover:text-clinic-primary transition-all cursor-pointer active:scale-95">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary" aria-hidden="true">hub</span>
                <span>العيادة النشطة: {{ $clinicName }}</span>
                <span class="text-[10px] text-clinic-primary font-bold">(تغيير)</span>
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chevron_left</span>
            </a>
        </div>
    </div>
</div>
