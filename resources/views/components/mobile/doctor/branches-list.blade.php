@props([
    'title' => 'فروع العيادة ومواعيد العمل',
    'branches' => [
        [
            'id' => 'maadi',
            'name' => 'فرع المعادي (الرئيسي)',
            'tag' => 'الفرع الرئيسي • القاهرة',
            'icon' => 'apartment',
            'status' => 'مفتوح اليوم',
            'address' => 'شارع النصر، المعادي، القاهرة',
            'lat' => 29.9602,
            'lng' => 31.2569,
            'phone' => '01012345678',
            'landline' => '0225190000',
            'whatsapp' => '201012345678',
            'type' => 'primary',
            'bookingUrl' => '/mobile/booking?branch=maadi',
            'schedule' => [
                ['day' => 'السبت', 'hours' => '09:00 ص - 03:00 م'],
                ['day' => 'الثلاثاء', 'hours' => '10:00 ص - 05:00 م'],
                ['day' => 'الخميس', 'hours' => '05:00 م - 10:00 م'],
            ],
        ],
        [
            'id' => 'tagamoa',
            'name' => 'فرع التجمع الخامس',
            'tag' => 'فرع القاهرة الجديدة التخصصي',
            'icon' => 'domain',
            'status' => 'فرع تخصصي',
            'address' => 'مجمع التسعين الطبي، التجمع الخامس',
            'lat' => 30.0131,
            'lng' => 31.4344,
            'phone' => null,
            'landline' => '0228120000',
            'whatsapp' => '201098765432',
            'type' => 'primary',
            'bookingUrl' => '/mobile/booking?branch=tagamoa',
            'schedule' => [
                ['day' => 'الأحد', 'hours' => '10:00 ص - 04:00 م'],
                ['day' => 'الأربعاء', 'hours' => '10:00 ص - 04:00 م'],
                ['day' => 'الجمعة', 'hours' => '04:00 م - 09:00 م'],
            ],
        ],
        [
            'id' => 'mohandessin',
            'name' => 'فرع المهندسين',
            'tag' => 'مركز القلب والقسطرة • الجيزة',
            'icon' => 'medical_services',
            'status' => 'متاح للحجز',
            'address' => 'شارع جامعة الدول العربية، المهندسين',
            'lat' => 30.0531,
            'lng' => 31.2044,
            'phone' => '01011122334',
            'secondary_phone' => '01244455667',
            'landline' => '0237610000',
            'whatsapp' => '201011122334',
            'type' => 'primary',
            'bookingUrl' => '/mobile/booking?branch=mohandessin',
            'schedule' => [
                ['day' => 'الاثنين', 'hours' => '11:00 ص - 06:00 م'],
                ['day' => 'الخميس', 'hours' => '11:00 ص - 06:00 م'],
            ],
        ],
        [
            'id' => 'zayed',
            'name' => 'فرع الشيخ زايد',
            'tag' => 'عيادات بيفرلي هيلز • زايد',
            'icon' => 'local_hospital',
            'status' => 'مفتوح غداً',
            'address' => 'مول النواة، بيفرلي هيلز، الشيخ زايد',
            'lat' => 30.0431,
            'lng' => 30.9844,
            'phone' => null,
            'landline' => null,
            'whatsapp' => '201199887766',
            'type' => 'primary',
            'bookingUrl' => '/mobile/booking?branch=zayed',
            'schedule' => [
                ['day' => 'الأحد', 'hours' => '01:00 م - 07:00 م'],
            ],
        ],
    ]
])

<section class="space-y-3 text-right">
    <x-mobile.section-title
        :title="$title"
        icon="location_city"
    />

    <div class="space-y-3.5">
        @foreach ($branches as $branch)
            <div
                class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden transition-all hover:border-clinic-primary/40">
                <!-- Branch Header -->
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <div class="flex items-center gap-2">
                        <div
                            class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 shadow-2xs">
                            <span class="material-symbols-outlined text-[18px]">{{ $branch['icon'] ?? 'apartment' }}</span>
                        </div>
                        <div class="text-right">
                            <h3 class="text-xs font-black text-clinic-text tracking-tight">{{ $branch['name'] }}</h3>
                            <span class="text-[10px] text-clinic-muted font-medium">{{ $branch['tag'] }}</span>
                        </div>
                    </div>
                    <span
                        class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[9px] font-bold border border-emerald-500/20 flex items-center gap-1 leading-none select-none">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ $branch['status'] ?? 'متاح للحجز' }}</span>
                    </span>
                </div>

                <!-- Address Strip (Interactive to open In-App Map) -->
                <button type="button"
                        data-branch-map-btn
                        data-branch-json="{{ json_encode($branch, JSON_UNESCAPED_UNICODE) }}"
                        title="عرض موقع الفرع على الخريطة"
                        class="w-full flex items-center justify-between gap-2.5 bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-[0.99] group cursor-pointer text-right shadow-2xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            class="w-8 h-8 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                            <span class="material-symbols-outlined text-[16px]">location_on</span>
                        </div>
                        <div class="min-w-0 text-right">
                            <span
                                class="text-xs font-bold text-clinic-text group-hover:text-clinic-primary transition-colors block truncate">{{ $branch['address'] }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5 font-medium">اضغط لعرض الموقع المباشر والمسار</span>
                        </div>
                    </div>
                    <span
                        class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors shrink-0">chevron_left</span>
                </button>

                <!-- Dynamic Adaptive Quick-Contact Hub (1, 2, 3, 4+ contacts) -->
                @php
                    $contacts = [];
                    if (!empty($branch['phone'])) {
                        $contacts[] = [
                            'label' => 'الرقم الموحد',
                            'value' => $branch['phone'],
                            'href' => 'tel:' . preg_replace('/[^0-9+]/', '', $branch['phone']),
                            'icon' => 'call',
                        ];
                    }
                    if (!empty($branch['secondary_phone'])) {
                        $contacts[] = [
                            'label' => 'موبايل إضافي',
                            'value' => $branch['secondary_phone'],
                            'href' => 'tel:' . preg_replace('/[^0-9+]/', '', $branch['secondary_phone']),
                            'icon' => 'smartphone',
                        ];
                    }
                    if (!empty($branch['phones']) && is_array($branch['phones'])) {
                        foreach ($branch['phones'] as $idx => $p) {
                            $contacts[] = [
                                'label' => count($branch['phones']) > 1 ? 'موبايل ' . ($idx + 1) : 'الموبايل',
                                'value' => $p,
                                'href' => 'tel:' . preg_replace('/[^0-9+]/', '', $p),
                                'icon' => 'smartphone',
                            ];
                        }
                    }
                    if (!empty($branch['landline'])) {
                        $contacts[] = [
                            'label' => 'الهاتف الثابت',
                            'value' => $branch['landline'],
                            'href' => 'tel:' . preg_replace('/[^0-9+]/', '', $branch['landline']),
                            'icon' => 'deskphone',
                        ];
                    }
                    if (!empty($branch['landlines']) && is_array($branch['landlines'])) {
                        foreach ($branch['landlines'] as $idx => $l) {
                            $contacts[] = [
                                'label' => count($branch['landlines']) > 1 ? 'أرضي ' . ($idx + 1) : 'الهاتف الثابت',
                                'value' => $l,
                                'href' => 'tel:' . preg_replace('/[^0-9+]/', '', $l),
                                'icon' => 'deskphone',
                            ];
                        }
                    }
                    if (!empty($branch['whatsapp'])) {
                        $contacts[] = [
                            'label' => 'واتساب العيادة',
                            'value' => $branch['whatsapp'],
                            'href' => 'https://wa.me/' . preg_replace('/[^0-9]/', '', $branch['whatsapp']),
                            'is_whatsapp' => true,
                        ];
                    }
                    if (!empty($branch['whatsapps']) && is_array($branch['whatsapps'])) {
                        foreach ($branch['whatsapps'] as $idx => $w) {
                            $contacts[] = [
                                'label' => count($branch['whatsapps']) > 1 ? 'واتساب ' . ($idx + 1) : 'واتساب العيادة',
                                'value' => $w,
                                'href' => 'https://wa.me/' . preg_replace('/[^0-9]/', '', $w),
                                'is_whatsapp' => true,
                            ];
                        }
                    }
                    if (!empty($branch['contacts']) && is_array($branch['contacts'])) {
                        $contacts = array_merge($contacts, $branch['contacts']);
                    }
                    $cCount = count($contacts);
                @endphp

                @if ($cCount > 0)
                    <div
                        class="{{ $cCount === 1 ? 'flex items-stretch justify-center' : ($cCount === 2 ? 'grid grid-cols-2 gap-2 text-center' : ($cCount === 3 ? 'grid grid-cols-3 gap-2 text-center' : 'flex flex-wrap items-stretch justify-center gap-2 text-center')) }}">
                        @foreach ($contacts as $c)
                            @php
                                $displayVal = $c['value'];
                                if (!empty($c['is_whatsapp']) && str_starts_with($displayVal, '20')) {
                                    $displayVal = '0' . substr($displayVal, 2);
                                }
                            @endphp
                            <a href="{{ $c['href'] }}"
                               @if (!empty($c['is_whatsapp'])) target="_blank" rel="noopener noreferrer" @endif
                               title="اتصال: {{ $c['label'] }}"
                               class="{{ $cCount === 1 ? 'w-full max-w-[260px]' : ($cCount >= 4 ? 'flex-1 min-w-[130px] max-w-[170px]' : '') }} flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs text-center">
                                <div
                                    class="w-7 h-7 rounded-lg {{ !empty($c['is_whatsapp']) ? 'bg-emerald-500/15 text-emerald-600 border border-emerald-500/25' : 'bg-clinic-primary-soft text-clinic-primary border border-clinic-border' }} group-hover:scale-105 flex items-center justify-center transition-transform mb-1">
                                    @if (!empty($c['is_whatsapp']))
                                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
                                            <path
                                                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                        </svg>
                                    @else
                                        <span class="material-symbols-outlined text-[15px]">{{ $c['icon'] ?? 'call' }}</span>
                                    @endif
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">{{ $c['label'] }}</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">{{ $displayVal }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <!-- Unified Schedule Panel (Luxury Medical Table) -->
                @if (!empty($branch['schedule']))
                    <div class="bg-clinic-bg-subtle/70 dark:bg-clinic-bg-subtle/40 rounded-xl p-3 border border-clinic-border/60 space-y-2">
                        <div class="flex items-center justify-between text-xs pb-1.5 border-b border-clinic-border/60">
                            <span class="font-black text-clinic-text flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-clinic-primary">schedule</span>
                                <span>مواعيد وساعات العمل المتاحة</span>
                            </span>
                            <span class="text-[10px] font-bold text-clinic-muted">3 أيام أسبوعياً</span>
                        </div>
                        <div class="space-y-1.5 text-xs">
                            @foreach ($branch['schedule'] as $item)
                                <div class="flex items-center justify-between py-1 px-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                        <span class="font-bold text-clinic-text text-xs">{{ $item['day'] }}</span>
                                    </div>
                                    <span
                                        class="font-bold text-xs text-clinic-primary font-mono bg-white dark:bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border shadow-2xs"
                                        dir="rtl">
                                        {{ $item['hours'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Branch Actions Grid (Direct Booking on right & Map on left) -->
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="{{ $branch['bookingUrl'] ?? '/mobile/booking' }}"
                       class="py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                        <span>حجز بهذا الفرع</span>
                    </a>
                    <button type="button"
                            data-branch-map-btn
                            data-branch-json="{{ json_encode($branch, JSON_UNESCAPED_UNICODE) }}"
                            class="py-2.5 bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 border border-clinic-primary/25 transition-all active:scale-[0.98] cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[16px]">map</span>
                        <span>الخريطة والمسار</span>
                    </button>
                </div>
            </div>
        @endforeach
    </div>
</section>
