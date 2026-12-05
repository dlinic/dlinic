@if(isset($packages) && $packages->isNotEmpty())
<section id="packages" class="py-24 lp-surface-alt border-y lp-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-14 space-y-3" data-reveal>
            <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold"
                  style="background-color: color-mix(in srgb, var(--lp-primary) 12%, transparent); color: var(--lp-primary);">
                {{ $isAr ? 'الخطط والأسعار' : 'Pricing & Plans' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black">{{ $txt('landing_packages_title') }}</h2>
            <p class="lp-text-muted">{{ $txt('landing_packages_subtitle') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-7 max-w-6xl mx-auto items-stretch">
            @foreach($packages as $idx => $pkg)
                @php
                    $isFeatured = ($packages->count() >= 3 && $idx === 1) || ($packages->count() === 1);
                    $pkgName = $isAr ? $pkg->name : ($pkg->name_en ?: $pkg->name);
                    $pkgDesc = $isAr ? $pkg->description : ($pkg->description_en ?: $pkg->description);
                    $cycleMapAr = ['monthly' => 'شهرياً', 'yearly' => 'سنوياً', 'quarterly' => 'ربع سنوي'];
                    $cycleMapEn = ['monthly' => 'mo', 'yearly' => 'yr', 'quarterly' => 'qtr'];
                    $cycleLabel = $isAr
                        ? ($cycleMapAr[$pkg->billing_cycle] ?? $pkg->billing_cycle ?? 'شهرياً')
                        : ($cycleMapEn[$pkg->billing_cycle] ?? $pkg->billing_cycle ?? 'mo');
                    $pkgFeatures = $pkg->features ?? collect();
                @endphp
                <div data-reveal style="transition-delay: {{ $idx * 100 }}ms"
                     class="lp-card rounded-3xl p-8 flex flex-col justify-between transition duration-300 relative overflow-hidden {{ $isFeatured ? 'ring-2 ring-[var(--lp-primary)] shadow-2xl lg:-translate-y-2' : 'shadow-sm hover:shadow-xl hover:-translate-y-1' }}">
                    @if($isFeatured)
                        <div class="absolute top-0 inset-x-0 h-1.5" style="background: linear-gradient(90deg, var(--lp-primary), var(--lp-accent));"></div>
                    @endif

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <h3 class="text-xl font-black">{{ $pkgName }}</h3>
                            @if($isFeatured)
                                <span class="px-3 py-1 rounded-full text-[11px] font-extrabold text-white shrink-0 shadow-sm"
                                      style="background: linear-gradient(135deg, var(--lp-primary), var(--lp-accent));">
                                    {{ $isAr ? 'الأكثر اختياراً' : 'Most Popular' }}
                                </span>
                            @endif
                        </div>

                        @if($pkgDesc)
                            <p class="text-sm lp-text-muted leading-relaxed mb-6">{{ $pkgDesc }}</p>
                        @endif

                        <div class="flex items-baseline gap-1.5 mb-6 pb-6 border-b lp-border">
                            <span class="text-4xl font-black lp-gradient-text" dir="ltr">{{ number_format((float) $pkg->price, 0) }}</span>
                            <span class="text-xs font-bold lp-text-muted">{{ $isAr ? 'ج.م' : 'EGP' }} / {{ $cycleLabel }}</span>
                        </div>

                        @if($pkgFeatures->isNotEmpty())
                            <ul class="space-y-3 mb-8">
                                @foreach($pkgFeatures->take(6) as $feat)
                                    @php $featName = $isAr ? $feat->name : ($feat->name_en ?: $feat->name); @endphp
                                    <li class="flex items-start gap-2.5 text-sm">
                                        <span class="material-symbols-outlined text-[18px] lp-text-accent shrink-0 mt-0.5">check_circle</span>
                                        <span>{{ $featName }}</span>
                                    </li>
                                @endforeach
                                @if($pkgFeatures->count() > 6)
                                    <li class="text-xs font-bold lp-text-primary pt-1">
                                        + {{ $pkgFeatures->count() - 6 }} {{ $isAr ? 'ميزة إضافية متضمنة' : 'more included features' }}
                                    </li>
                                @endif
                            </ul>
                        @endif
                    </div>

                    <a href="#contact"
                       class="block text-center py-3.5 rounded-2xl font-bold text-sm transition {{ $isFeatured ? 'lp-btn-primary lp-shimmer shadow-lg' : 'border lp-border hover:border-[var(--lp-primary)] hover:text-[var(--lp-primary)]' }}">
                        {{ $isAr ? 'اطلب الباقة لعيادتك' : 'Request for Your Clinic' }}
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
