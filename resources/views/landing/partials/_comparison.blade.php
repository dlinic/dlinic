<section id="comparison" class="py-24">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-14 space-y-3" data-reveal>
            <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold"
                  style="background-color: color-mix(in srgb, var(--lp-primary) 12%, transparent); color: var(--lp-primary);">
                {{ $isAr ? 'الفرق واضح من أول يوم' : 'The Dlinic Difference' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black">
                {{ $isAr ? 'عيادتك قبل دلينيك vs مع دلينيك' : 'Your Clinic Before vs. With Dlinic' }}
            </h2>
            <p class="lp-text-muted">
                {{ $isAr ? 'تحوّل من الإدارة اليدوية المرهقة إلى منظومة طبية ذكية تريحك وتبهر مرضاك.' : 'Move from exhausting manual coordination to a smart healthcare workflow.' }}
            </p>
        </div>

        <div class="grid md:grid-cols-2 gap-7 items-stretch">
            {{-- Before Dlinic --}}
            <div data-reveal="right" class="lp-card rounded-3xl p-8 border-red-200 dark:border-red-900/40 relative overflow-hidden">
                <div class="flex items-center gap-3 mb-6 pb-5 border-b lp-border">
                    <span class="w-11 h-11 rounded-2xl bg-red-500/10 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined">close</span>
                    </span>
                    <div>
                        <h3 class="text-xl font-black">{{ $isAr ? 'الطريقة التقليدية (قبل دلينيك)' : 'Traditional Way (Before)' }}</h3>
                        <p class="text-xs lp-text-muted">{{ $isAr ? 'فوضى مكالمات وانتظار طويل' : 'Manual calls & long waiting' }}</p>
                    </div>
                </div>

                @php
                    $beforeItems = [
                        ['ar' => 'تكدس المرضى في صالة الانتظار دون معرفة موعد الدخول الفعلي', 'en' => 'Crowded waiting rooms with zero visibility on turn order'],
                        ['ar' => 'ضياع ساعات يومياً في الرد على مكالمات الحجز والاستفسارات', 'en' => 'Hours wasted daily answering repetitive booking phone calls'],
                        ['ar' => 'ملفات وروشتات ورقية معرضة للضياع وصعوبة متابعة التاريخ المرضي', 'en' => 'Paper records easily lost and hard to search across visits'],
                        ['ar' => 'نسبة تغيب عالية (No-Shows) لعدم وجود تذكير تلقائي ودفع مسبق', 'en' => 'High no-show rates without automated reminders or pre-payment'],
                        ['ar' => 'غياب تقارير دقيقة لإيرادات الفروع وأداء الطاقم الطبي', 'en' => 'Lack of real-time revenue and branch performance analytics'],
                    ];
                @endphp

                <ul class="space-y-4">
                    @foreach($beforeItems as $item)
                        <li class="flex items-start gap-3 text-sm lp-text-muted">
                            <span class="material-symbols-outlined text-[18px] text-red-500 shrink-0 mt-0.5">cancel</span>
                            <span>{{ $isAr ? $item['ar'] : $item['en'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- With Dlinic --}}
            <div data-reveal="left" class="rounded-3xl p-8 text-white relative overflow-hidden shadow-2xl"
                 style="background: linear-gradient(145deg, #062B63 0%, #0875D1 60%, #00A6B5 100%);">
                <div class="pointer-events-none absolute -top-20 -right-20 w-56 h-56 rounded-full bg-white/10 blur-2xl"></div>

                <div class="relative z-10 flex items-center gap-3 mb-6 pb-5 border-b border-white/15">
                    <span class="w-11 h-11 rounded-2xl bg-white text-[#0875D1] flex items-center justify-center shrink-0 shadow">
                        <span class="material-symbols-outlined">verified</span>
                    </span>
                    <div>
                        <h3 class="text-xl font-black text-white">{{ $isAr ? 'العيادة الذكية (مع دلينيك)' : 'Smart Clinic (With Dlinic)' }}</h3>
                        <p class="text-xs text-sky-100">{{ $isAr ? 'تنظيم آلي وتجربة مريض احترافية' : 'Automated flow & premium patient care' }}</p>
                    </div>
                </div>

                @php
                    $afterItems = [
                        ['ar' => 'حجز فوري من التطبيق وتتبع الدور لحظياً من المنزل قبل الحضور', 'en' => 'Instant app booking & live queue tracking right from home'],
                        ['ar' => 'تخفيف ضغط المكالمات بنسبة تفوق 70% وتنظيم جدول كل فرع آلياً', 'en' => 'Cut reception phone load by 70%+ with automated multi-branch schedules'],
                        ['ar' => 'سجل طبي إلكتروني (EMR) وروشتات وتحاليل رقمية محفوظة للأبد', 'en' => 'Unified Electronic Medical Records, prescriptions & labs in one tap'],
                        ['ar' => 'تنبيهات ذكية وبوابات دفع إلكترونية تقلل التغيب وتحفظ حقوق العيادة', 'en' => 'Automated reminders & online payments slashing clinic no-shows'],
                        ['ar' => 'تقارير مالية لحظية وتطبيق خاص باسم وشعار عيادتك (White-Label)', 'en' => 'Live financial analytics plus your own White-Label branded app'],
                    ];
                @endphp

                <ul class="relative z-10 space-y-4">
                    @foreach($afterItems as $item)
                        <li class="flex items-start gap-3 text-sm text-white/95 font-medium">
                            <span class="material-symbols-outlined text-[18px] text-emerald-300 shrink-0 mt-0.5">check_circle</span>
                            <span>{{ $isAr ? $item['ar'] : $item['en'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>
