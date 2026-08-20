@props([
    'title' => 'فروع العيادة',
    'branches' => [
        [
            'id' => 'smouha',
            'name' => 'فرع سموحة',
            'tag' => 'الفرع الرئيسي • الإسكندرية',
            'icon' => 'apartment',
            'isOpen' => true,
            'address' => 'شارع فوزي معاذ، سموحة، الإسكندرية',
            'lat' => 31.2156,
            'lng' => 29.9553,
            'phone' => '19XXX',
            'landline' => '+20 3 420 0000',
            'whatsapp' => '+20 100 000 0000',
            'type' => 'primary',
            'bookingUrl' => '/booking?branch=smouha',
            'schedule' => [
                ['day' => 'السبت', 'hours' => '09:00 ص - 09:00 م'],
                ['day' => 'الثلاثاء', 'hours' => '10:00 ص - 06:00 م'],
                ['day' => 'الخميس', 'hours' => '09:00 ص - 09:00 م'],
            ],
        ],
        [
            'id' => 'lauran',
            'name' => 'فرع لوران',
            'tag' => 'فرع الإسكندرية 2',
            'icon' => 'domain',
            'isOpen' => true,
            'address' => 'طريق الحرية، لوران، الإسكندرية',
            'lat' => 31.2483,
            'lng' => 29.9774,
            'phone' => null,
            'landline' => '+20 3 580 0000',
            'whatsapp' => '+20 101 000 0000',
            'type' => 'accent',
            'bookingUrl' => '/booking?branch=lauran',
            'schedule' => [
                ['day' => 'الأحد', 'hours' => '10:00 ص - 10:00 م'],
                ['day' => 'الأربعاء', 'hours' => '10:00 ص - 10:00 م'],
                ['day' => 'الجمعة', 'hours' => '10:00 ص - 10:00 م'],
            ],
        ],
    ]
])

{{--
    ==============================================================================
    🌟 Doctor Clinic Branches List Component
    Card list of branches with contact chips, schedule rows, in-app map modal & booking CTAs.
    ==============================================================================
--}}
<section class="space-y-3">
    <x-mobile.section-title
        :title="$title"
        icon="location_city"
    />

    <div class="space-y-3.5">
        @foreach ($branches as $branch)
            @php
                $isAccent = ($branch['type'] ?? 'primary') === 'accent';
                $barBg = $isAccent ? 'bg-clinic-accent' : 'bg-clinic-primary';
                $softBg = $isAccent ? 'bg-clinic-accent-soft text-clinic-accent border-clinic-accent/20' : 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20';
                $primaryText = $isAccent ? 'text-clinic-accent' : 'text-clinic-primary';
                $btnAction = $isAccent ? 'bg-clinic-accent hover:bg-clinic-accent-hover' : 'bg-clinic-primary hover:bg-clinic-primary-hover';
                $btnMapHover = $isAccent ? 'hover:bg-clinic-accent-soft hover:text-clinic-accent' : 'hover:bg-clinic-primary-soft hover:text-clinic-primary';
            @endphp
            <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden">
                <!-- Vertical Accent Bar -->
                <div class="absolute top-0 right-0 bottom-0 w-1 {{ $barBg }}"></div>

                <!-- Branch Header -->
                <div class="flex items-center justify-between border-b border-clinic-border pb-2.5 pr-1">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl {{ $softBg }} flex items-center justify-center shrink-0 border">
                            <span class="material-symbols-outlined text-[18px]">{{ $branch['icon'] ?? 'apartment' }}</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ $branch['name'] }}</h3>
                            <span class="text-[10px] text-clinic-muted">{{ $branch['tag'] }}</span>
                        </div>
                    </div>
                    @if ($branch['isOpen'] ?? false)
                        <span class="px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success text-[9px] font-bold border border-clinic-border flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                            مفتوح الآن
                        </span>
                    @endif
                </div>

                <!-- Contact Details Grid -->
                <div class="grid grid-cols-1 gap-2 text-xs">
                    <!-- Location (Clickable to open In-App Map Modal) -->
                    <button type="button"
                            data-branch-map-btn
                            data-branch-json="{{ json_encode($branch, JSON_UNESCAPED_UNICODE) }}"
                            title="عرض موقع الفرع على الخريطة"
                            class="w-full flex items-center justify-between gap-2.5 bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-[0.99] group cursor-pointer text-right">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-lg {{ $softBg }} group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                                <span class="material-symbols-outlined text-[15px]">location_on</span>
                            </div>
                            <span class="text-xs font-semibold text-clinic-text group-hover:text-clinic-primary transition-colors truncate">{{ $branch['address'] }}</span>
                        </div>
                        <div class="flex items-center gap-1 text-[10px] font-bold text-clinic-muted group-hover:text-clinic-primary transition-colors shrink-0">
                            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                        </div>
                    </button>

                    <!-- Phone & Landline & WhatsApp Chips (Interactive Clickable Links) -->
                    <div class="grid grid-cols-2 gap-2">
                        @if (!empty($branch['phone']))
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $branch['phone']) }}"
                               title="اتصال بالرقم الموحد"
                               class="flex items-center gap-2 bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-95 group cursor-pointer">
                                <div class="w-7 h-7 rounded-lg {{ $softBg }} group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                                    <span class="material-symbols-outlined text-[15px]">call</span>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[8px] text-clinic-muted group-hover:text-clinic-primary block leading-tight font-bold">الرقم الموحد</span>
                                    <span class="font-bold text-[11px] text-clinic-text group-hover:text-clinic-primary block truncate mt-0.5" dir="ltr">{{ $branch['phone'] }}</span>
                                </div>
                            </a>
                        @endif

                        @if (!empty($branch['landline']))
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $branch['landline']) }}"
                               title="اتصال بالهاتف الثابت"
                               class="flex items-center gap-2 bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-95 group cursor-pointer {{ empty($branch['phone']) ? 'col-span-1' : '' }}">
                                <div class="w-7 h-7 rounded-lg {{ $softBg }} group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                                    <span class="material-symbols-outlined text-[15px]">deskphone</span>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[8px] text-clinic-muted group-hover:text-clinic-primary block leading-tight font-bold">الهاتف الثابت</span>
                                    <span class="font-bold text-[11px] text-clinic-text group-hover:text-clinic-primary block truncate mt-0.5" dir="ltr">{{ $branch['landline'] }}</span>
                                </div>
                            </a>
                        @endif

                        @if (!empty($branch['whatsapp']))
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $branch['whatsapp']) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               title="مراسلة عبر واتساب"
                               class="flex items-center gap-2 bg-clinic-bg-subtle hover:bg-emerald-500/10 hover:border-emerald-500/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-95 group cursor-pointer {{ empty($branch['phone']) ? 'col-span-1' : 'col-span-2' }}">
                                <div class="w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 group-hover:scale-105 flex items-center justify-center shrink-0 border border-emerald-500/20 transition-transform">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[8px] text-emerald-600 dark:text-emerald-400 block leading-tight font-bold">محادثة واتساب {{ empty($branch['phone']) ? '' : 'العيادة' }}</span>
                                    <span class="font-bold text-[11px] text-clinic-text group-hover:text-emerald-600 dark:group-hover:text-emerald-400 block truncate mt-0.5" dir="ltr">{{ $branch['whatsapp'] }}</span>
                                </div>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Detailed Schedule Section (Matched to Info Chips Dimensions) -->
                @if (!empty($branch['schedule']))
                    <div class="pt-2.5 border-t border-clinic-border space-y-2">
                        <div class="flex items-center gap-1.5 {{ $primaryText }}">
                            <span class="material-symbols-outlined text-[16px]">schedule</span>
                            <span class="font-bold text-[11px]">جدول المواعيد التفصيلي</span>
                        </div>
                        <div class="space-y-2 text-xs">
                            @foreach ($branch['schedule'] as $item)
                                <div class="flex items-center justify-between bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-lg {{ $softBg }} flex items-center justify-center shrink-0 border border-clinic-border">
                                            <span class="material-symbols-outlined text-[15px]">event</span>
                                        </div>
                                        <span class="font-bold text-xs text-clinic-text">{{ $item['day'] }}</span>
                                    </div>
                                    <span class="font-bold text-xs {{ $primaryText }}">{{ $item['hours'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Branch Actions Grid (In-App Map & Booking) -->
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button"
                            data-branch-map-btn
                            data-branch-json="{{ json_encode($branch, JSON_UNESCAPED_UNICODE) }}"
                            class="py-2.5 bg-clinic-bg-subtle {{ $btnMapHover }} text-clinic-text font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 border border-clinic-border transition-all active:scale-[0.98] cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">location_on</span>
                        <span>الخريطة والمسار</span>
                    </button>
                    <a href="{{ $branch['bookingUrl'] ?? '/booking' }}" class="py-2.5 {{ $btnAction }} text-white font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-[0.98]">
                        <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                        <span>حجز بهذا الفرع</span>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>
