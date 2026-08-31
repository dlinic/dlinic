<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>التعليمات والإرشادات الطبية - عيادة د. أحمد</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile')" 
            title="التعليمات والإرشادات الطبية" 
            subtitle="خطة الرعاية والتوصيات الغذائية المخصصة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
            <!-- 1. بطاقة الطبيب المتابع -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl overflow-hidden border border-clinic-primary/30 shrink-0">
                        <img src="{{ $data['doctor']['avatar'] }}" alt="{{ $data['doctor']['name'] }}" class="w-full h-full object-cover" />
                    </div>
                    <div class="space-y-0.5">
                        <h3 class="text-xs font-black text-clinic-text">{{ $data['doctor']['name'] }}</h3>
                        <p class="text-[10px] text-clinic-muted font-medium">{{ $data['doctor']['specialty'] }}</p>
                        <span class="inline-flex items-center gap-1 text-[9px] font-black text-clinic-primary bg-clinic-primary-soft px-1.5 py-0.2 rounded-md">
                            خطة رعاية محدثة
                        </span>
                    </div>
                </div>
                <a href="{{ route('mobile.booking') }}" class="text-[11px] font-black text-clinic-primary bg-clinic-bg-subtle border border-clinic-border px-3 py-1.5 rounded-xl hover:bg-clinic-primary-soft transition-colors cursor-pointer">
                    استشارة
                </a>
            </div>

            <!-- 2. كروت التوجيهات والإرشادات -->
            <div class="space-y-3.5">
                @foreach ($data['instructions'] as $plan)
                    @php
                        $colorBg = match($plan['color'] ?? 'blue') {
                            'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                            'purple' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
                            default => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                        };
                    @endphp
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl {{ $colorBg }} flex items-center justify-center shrink-0 border">
                                    <span class="material-symbols-outlined text-[20px]">{{ $plan['icon'] }}</span>
                                </div>
                                <div class="space-y-0.5">
                                    <span class="text-[9px] font-black px-2 py-0.2 rounded-md {{ $colorBg }} border">
                                        {{ $plan['category'] }}
                                    </span>
                                    <h4 class="text-xs font-black text-clinic-text pt-0.5">{{ $plan['title'] }}</h4>
                                </div>
                            </div>
                        </div>

                        <p class="text-[11px] text-clinic-text font-medium bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/60">
                            {{ $plan['summary'] }}
                        </p>

                        <!-- نقاط وتوصيات -->
                        <div class="space-y-1.5 pt-1">
                            <span class="text-[10px] font-black text-clinic-muted block">توصيات وإرشادات هامة:</span>
                            <ul class="space-y-1 text-xs text-clinic-muted pr-2">
                                @foreach ($plan['tips'] as $tip)
                                    <li class="flex items-start gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary mt-1.5 shrink-0"></span>
                                        <span class="text-[11px] font-medium leading-relaxed">{{ $tip }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-mobile.layout>
