@props([
    'service' => []
])

@php
    $isPackage = !empty($service['is_package']);
    $badge = $service['badge'] ?? ($isPackage ? 'الأكثر طلباً ⭐' : null);
    $title = $service['title'] ?? '';
    $description = $service['description'] ?? '';
    $price = $service['price'] ?? '';
    $oldPrice = $service['old_price'] ?? null;
    $duration = $service['duration'] ?? null;
    $inclusion = $service['inclusion'] ?? ($isPackage ? 'يشمل كافة الفحوصات والتقرير الفوري' : 'يشمل تقرير طبي فوري');
    $bookingUrl = $service['booking_url'] ?? ('/mobile/booking?service_id=' . ($service['id'] ?? 1));
    $buttonText = $service['button_text'] ?? ($isPackage ? 'حجز الباقة' : 'حجز موعد');
@endphp

@if ($isPackage)
    {{-- 🌟 1. نمط باقة العيادة الشاملة مع بادج عائم على الإطار العلوي --}}
    <div class="bg-clinic-card rounded-2xl border-2 border-clinic-primary/40 p-4 shadow-sm space-y-3 relative overflow-visible mt-2 transition-all hover:shadow-md">
        @if ($badge)
            <!-- شارة عائمة أنيقة على الإطار العلوي للكارت من جهة اليسار -->
            <div class="absolute -top-2.5 left-4 z-10">
                <span class="px-2.5 py-0.5 rounded-full bg-clinic-primary text-white text-[9px] font-black shadow-xs flex items-center gap-1">
                    <span>{{ $badge }}</span>
                </span>
            </div>
        @endif

        <div class="flex justify-between items-start gap-3">
            <!-- العنوان والوصف ع اليمين بنفس ترتيب الكروت العادية بالظبط -->
            <div class="text-right flex-1 min-w-0">
                <h3 class="text-xs font-bold text-clinic-text">{{ $title }}</h3>
                <p class="text-[11px] text-clinic-muted mt-0.5">{{ $description }}</p>
            </div>

            <!-- السعر والخصم ع الشمال -->
            <div class="text-left shrink-0">
                <span class="text-sm font-black text-clinic-primary font-mono block">{{ $price }}</span>
                @if ($oldPrice)
                    <span class="text-[9px] text-clinic-muted line-through font-mono block">{{ $oldPrice }}</span>
                @endif
            </div>
        </div>

        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
            <span class="text-clinic-muted flex items-center gap-1 text-[11px] font-medium">
                <span class="material-symbols-outlined text-[14px] text-clinic-primary">check_circle</span>
                <span>{{ $inclusion }}</span>
            </span>
            <a href="{{ $bookingUrl }}" class="px-4 py-1.5 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors active:scale-95 cursor-pointer">
                {{ $buttonText }}
            </a>
        </div>
    </div>
@else
    {{-- 🩺 2. نمط الخدمة أو الفحص الفردي --}}
    <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
        <div class="flex justify-between items-start gap-3">
            <!-- العنوان والوصف ع اليمين -->
            <div class="text-right flex-1 min-w-0">
                <h3 class="text-xs font-bold text-clinic-text">{{ $title }}</h3>
                <p class="text-[11px] text-clinic-muted mt-0.5">{{ $description }}</p>
            </div>
            <!-- السعر والمدة ع الشمال -->
            <div class="text-left shrink-0">
                <span class="text-sm font-black text-clinic-primary font-mono block">{{ $price }}</span>
                @if ($duration)
                    <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">{{ $duration }}</span>
                @endif
            </div>
        </div>

        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
            <span class="text-clinic-muted flex items-center gap-1 text-[11px] font-medium">
                <span class="material-symbols-outlined text-[14px] text-clinic-primary">check_circle</span>
                <span>{{ $inclusion }}</span>
            </span>
            <a href="{{ $bookingUrl }}" class="px-3 py-1.5 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors active:scale-95 cursor-pointer">
                {{ $buttonText }}
            </a>
        </div>
    </div>
@endif
