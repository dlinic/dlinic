@props([
    'service' => []
])

@php
    $isPackage = !empty($service['is_package']);
    $category = $service['category'] ?? ($isPackage ? 'packages' : 'consultations');
    $badge = $service['badge'] ?? null;
    $savings = $service['savings'] ?? null;
    $title = $service['title'] ?? '';
    $description = $service['description'] ?? '';
    $fullDescription = $service['full_description'] ?? $description;
    $price = $service['price'] ?? '';
    $oldPrice = $service['old_price'] ?? null;
    $duration = $service['duration'] ?? null;
    $inclusion = $service['inclusion'] ?? null;
    $instructions = $service['instructions'] ?? [];
    $icon = $service['icon'] ?? ($isPackage ? 'cardiology' : 'stethoscope');
    $bookingUrl = $service['booking_url'] ?? null;
    $buttonText = $service['button_text'] ?? ($isPackage ? __('mobile.services.book_package') : __('mobile.services.book_appointment'));

    $serviceData = [
        'id' => $service['id'] ?? null,
        'title' => $title,
        'description' => $description,
        'full_description' => $fullDescription,
        'price' => $price,
        'duration' => $duration,
        'inclusion' => $inclusion,
        'instructions' => $instructions,
        'icon' => $icon,
        'booking_url' => $bookingUrl,
    ];
@endphp

@if ($isPackage)
    {{-- 🌟 1. نمط باقة العيادة الشاملة (Premium Horizon Glow & Savings Pill) --}}
    <div
        class="bg-gradient-to-br from-blue-50/60 via-clinic-card to-clinic-card dark:from-blue-950/25 dark:via-clinic-card dark:to-clinic-card rounded-2xl border-2 border-clinic-primary/50 p-4 pt-5 shadow-sm space-y-3 relative overflow-visible !mt-6 transition-all hover:shadow-md hover:border-clinic-primary cursor-pointer select-none"
        data-service-card
        data-category="{{ $category }}"
        data-service-json="{{ json_encode($serviceData, JSON_UNESCAPED_UNICODE) }}">

        @if ($badge || $savings)
            <!-- شارات عائمة واضحة وأكبر حجماً على الإطار العلوي للكارت مع مساحة تنفس واسعة -->
            <div class="absolute -top-3.5 left-4 z-10 flex items-center gap-1.5">
                @if ($badge)
                    <span
                        class="h-7 px-3 rounded-full bg-clinic-primary text-white text-[11px] font-black shadow-sm flex items-center justify-center gap-1 leading-none tracking-wide">
                        <span class="text-xs shrink-0 select-none">⭐</span>
                        <span>{{ trim(str_replace(['⭐', '★'], '', $badge)) }}</span>
                    </span>
                @endif
                @if ($savings)
                    <span
                        class="h-7 px-2.5 rounded-full bg-emerald-600 text-white text-[11px] font-black shadow-sm flex items-center justify-center gap-1 leading-none">
                        <span class="material-symbols-outlined text-[10px] shrink-0">local_offer</span>
                        <span>{{ $savings }}</span>
                    </span>
                @endif
            </div>
        @endif

        <div class="flex justify-between items-start gap-3 pt-1">
            <!-- العنوان والوصف ع اليمين -->
            <div class="text-right flex-1 min-w-0">
                <h3 class="text-xs font-black text-clinic-text leading-snug">{{ $title }}</h3>
                <p class="text-[11px] text-clinic-muted mt-0.5 leading-relaxed">{{ $description }}</p>
            </div>

            <!-- السعر والخصم ع الشمال -->
            <div class="text-left shrink-0 flex flex-col items-end">
                <span class="text-sm font-black text-clinic-primary font-mono block">{{ $price }}</span>
                @if ($oldPrice)
                    <span class="text-[10px] text-slate-400 dark:text-slate-500 line-through font-mono block mt-0.5">{{ $oldPrice }}</span>
                @endif
            </div>
        </div>

        <!-- الشريط السفلي للشمولية والحجز -->
        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs border border-clinic-border/50">
            @if ($inclusion)
            <span class="text-clinic-muted flex items-center gap-1.5 text-[11px] font-medium truncate">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">verified</span>
                <span class="truncate">{{ $inclusion }}</span>
            </span>
            @endif
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button"
                        data-open-service-details
                        class="px-2 py-1.5 rounded-xl text-[10px] font-bold text-clinic-muted hover:text-clinic-primary hover:bg-clinic-primary-light transition-colors cursor-pointer"
                        title="{{ __('mobile.services.package_details_title') }}">
                    {{ __('mobile.services.preparations_btn') }}
                </button>
                @if ($bookingUrl)
                <a href="{{ $bookingUrl }}"
                   class="px-3.5 py-1.5 bg-clinic-primary text-white text-xs font-black rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors active:scale-95 cursor-pointer">
                    {{ $buttonText }}
                </a>
                @endif
            </div>
        </div>
    </div>
@else
    {{-- 🩺 2. نمط الخدمة أو الفحص الفردي --}}
    <div
        class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md hover:border-clinic-primary/40 cursor-pointer select-none"
        data-service-card
        data-category="{{ $category }}"
        data-service-json="{{ json_encode($serviceData, JSON_UNESCAPED_UNICODE) }}">

        <div class="flex justify-between items-start gap-3">
            <!-- العنوان والوصف ع اليمين -->
            <div class="text-right flex-1 min-w-0">
                <h3 class="text-xs font-bold text-clinic-text leading-snug">{{ $title }}</h3>
                <p class="text-[11px] text-clinic-muted mt-0.5 leading-relaxed">{{ $description }}</p>
            </div>
            <!-- السعر والمدة ع الشمال -->
            <div class="text-left shrink-0">
                <span class="text-sm font-black text-clinic-primary font-mono block">{{ $price }}</span>
                @if ($duration)
                    <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">{{ $duration }}</span>
                @endif
            </div>
        </div>

        <!-- الشريط السفلي للشمولية والحجز -->
        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
            @if ($inclusion)
            <span class="text-clinic-muted flex items-center gap-1.5 text-[11px] font-medium truncate">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">check_circle</span>
                <span class="truncate">{{ $inclusion }}</span>
            </span>
            @endif
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button"
                        data-open-service-details
                        class="px-2 py-1.5 rounded-xl text-[10px] font-bold text-clinic-muted hover:text-clinic-primary hover:bg-clinic-primary-light transition-colors cursor-pointer"
                        title="{{ __('mobile.services.service_details_title') }}">
                    {{ __('mobile.services.preparations_btn') }}
                </button>
                @if ($bookingUrl)
                <a href="{{ $bookingUrl }}"
                   class="px-3 py-1.5 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors active:scale-95 cursor-pointer">
                    {{ $buttonText }}
                </a>
                @endif
            </div>
        </div>
    </div>
@endif

