<section id="about" class="py-24 lp-surface-alt border-y lp-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" data-reveal>
        <div class="grid lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-6 space-y-5">
                @if($txt('landing_about_badge'))
                    <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider"
                          style="background-color: color-mix(in srgb, var(--lp-accent) 16%, transparent); color: var(--lp-accent);">
                        <span class="w-2 h-2 rounded-full" style="background-color: var(--lp-accent);"></span>
                        {{ $txt('landing_about_badge') }}
                    </span>
                @endif

                <h2 class="text-2xl sm:text-4xl font-black leading-tight">
                    {{ $txt('landing_about_title') }}
                </h2>

                <p class="text-base sm:text-lg lp-text-muted leading-relaxed">
                    {{ $txt('landing_about_description') }}
                </p>

                @if($txt('landing_about_highlight'))
                    <div class="inline-flex items-center gap-3 px-5 py-3.5 rounded-2xl lp-card shadow-sm text-sm font-bold">
                        <span class="w-8 h-8 rounded-xl flex items-center justify-center text-white shrink-0" style="background-color: var(--lp-accent);">
                            <span class="material-symbols-outlined text-[18px]">verified</span>
                        </span>
                        <span>{{ $txt('landing_about_highlight') }}</span>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-6 grid sm:grid-cols-2 gap-4">
                @php
                    $pillars = [
                        ['icon' => 'bolt', 'ar_t' => 'حجز وتنظيم فوري', 'en_t' => 'Instant Scheduling', 'ar_d' => 'إلغاء الانتظار العشوائي عبر تتبع الدور المباشر.', 'en_d' => 'Eliminate unpredictable clinic waiting via live queue tracking.'],
                        ['icon' => 'shield_lock', 'ar_t' => 'خصوصية وأمان طبي', 'en_t' => 'Medical Data Privacy', 'ar_d' => 'عزل كامل لبيانات كل عيادة وتشفير للسجلات.', 'en_d' => 'Strict per-clinic isolation and encrypted medical records.'],
                        ['icon' => 'devices', 'ar_t' => 'تجربة هاتف أصلية', 'en_t' => 'Mobile-First Experience', 'ar_d' => 'مصمم للهواتف الذكية بالوضعين النهاري والليلي.', 'en_d' => 'Crafted for smartphones in both Light and Dark themes.'],
                        ['icon' => 'workspace_premium', 'ar_t' => 'تطبيق خاص لعيادتك', 'en_t' => 'White-Label Ready', 'ar_d' => 'إمكانية إطلاق تطبيق مستقل باسم وشعار عيادتك.', 'en_d' => 'Launch a dedicated app with your clinic name and branding.'],
                    ];
                @endphp
                @foreach($pillars as $idx => $pillar)
                    <div data-reveal="scale" style="transition-delay: {{ $idx * 90 }}ms" class="lp-card lp-card-hover rounded-2xl p-5 shadow-sm">
                        <div class="lp-icon-box w-11 h-11 rounded-xl mb-3 flex items-center justify-center"
                             style="background-color: color-mix(in srgb, var(--lp-primary) 12%, transparent); color: var(--lp-primary);">
                            <span class="material-symbols-outlined text-[22px]">{{ $pillar['icon'] }}</span>
                        </div>
                        <h3 class="font-extrabold text-base mb-1">{{ $isAr ? $pillar['ar_t'] : $pillar['en_t'] }}</h3>
                        <p class="text-xs lp-text-muted leading-relaxed">{{ $isAr ? $pillar['ar_d'] : $pillar['en_d'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
