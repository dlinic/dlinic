@props([
    'title' => 'الخدمات التخصصية',
    'services' => [
        [
            'id' => 1,
            'title' => 'تخطيط القلب (ECG)',
            'description' => 'فحص دقيق لكهرباء ونبضات القلب',
            'icon' => 'monitor_heart',
            'type' => 'primary',
        ],
        [
            'id' => 2,
            'title' => 'اختبار المجهود',
            'description' => 'تقييم كفاءة القلب والشرايين أثناء الجهد',
            'icon' => 'directions_run',
            'type' => 'accent',
        ],
        [
            'id' => 3,
            'title' => 'استشارة قلبية شاملة',
            'description' => 'تشخيص إكلينيكي متكامل وخطة علاجية مخصصة',
            'icon' => 'stethoscope',
            'type' => 'primary',
        ],
    ]
])

{{-- 
    ==============================================================================
    🌟 Doctor Specialized Services List Component
    Dynamic list of clinic services with interactive glow styling & spring feedback.
    ==============================================================================
--}}
<section class="space-y-2.5">
    <x-mobile.section-title 
        :title="$title" 
        icon="medical_services" 
    />

    <div class="grid grid-cols-1 gap-2.5">
        @foreach ($services as $service)
            @php
                $isAccent = ($service['type'] ?? 'primary') === 'accent';
                $glowClass = $isAccent ? 'clinic-glow-accent' : 'clinic-glow-primary';
                $softBg = $isAccent ? 'bg-clinic-accent-soft text-clinic-accent border-clinic-accent/25' : 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/25';
                $hoverText = $isAccent ? 'group-hover:text-clinic-accent' : 'group-hover:text-clinic-primary';
            @endphp
            <div class="{{ $glowClass }} rounded-2xl p-3.5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all duration-200 group cursor-pointer active:scale-[0.99]">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl {{ $softBg }} flex items-center justify-center border shadow-2xs group-hover:scale-105 transition-transform shrink-0">
                        <span class="material-symbols-outlined text-[22px]">{{ $service['icon'] }}</span>
                    </div>
                    <div>
                        <span class="text-xs font-black text-clinic-text {{ $hoverText }} transition-colors block leading-tight">{{ $service['title'] }}</span>
                        <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">{{ $service['description'] }}</span>
                    </div>
                </div>
                <div class="w-7 h-7 rounded-full {{ $isAccent ? 'bg-clinic-accent-soft text-clinic-accent' : 'bg-clinic-primary-soft text-clinic-primary' }} flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                </div>
            </div>
        @endforeach
    </div>
</section>
