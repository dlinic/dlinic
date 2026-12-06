<section id="roi" class="py-24 lp-surface-alt border-y lp-border"
         x-data="{
             patientsPerDay: 25,
             workDays: 24,
             visitPrice: 350,
             get monthlyVisits() { return this.patientsPerDay * this.workDays; },
             get savedHours() { return Math.round((this.monthlyVisits * 6) / 60); },
             get recoveredVisits() { return Math.round(this.monthlyVisits * 0.08); },
             get recoveredRevenue() { return this.recoveredVisits * this.visitPrice; }
         }">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-14 space-y-3" data-reveal>
            <span class="inline-block px-3.5 py-1 rounded-full text-xs font-extrabold"
                  style="background-color: color-mix(in srgb, var(--lp-accent) 14%, transparent); color: var(--lp-accent);">
                {{ $isAr ? 'احسبها لعيادتك' : 'Clinic ROI Calculator' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black">
                {{ $isAr ? 'كم ستوفّر لعيادتك شهرياً مع دلينيك؟' : 'How Much Can Dlinic Save Your Clinic Monthly?' }}
            </h2>
            <p class="lp-text-muted">
                {{ $isAr ? 'حرّك المؤشرات حسب حجم عيادتك وشاهد العائد المتوقع وطريقة الحساب الفورية.' : 'Adjust the sliders to match your clinic volume and see the transparent live calculation.' }}
            </p>
        </div>

        <div data-reveal="scale" class="lp-card rounded-[2rem] p-6 sm:p-10 shadow-xl space-y-8">
            <div class="grid lg:grid-cols-12 gap-8 items-center">
                {{-- Sliders --}}
                <div class="lg:col-span-7 space-y-7">
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="text-sm font-extrabold">{{ $isAr ? 'متوسط عدد المرضى يومياً' : 'Average Patients / Day' }}</label>
                            <span class="px-3 py-1 rounded-xl lp-surface-alt font-black text-sm lp-text-primary" dir="ltr" x-text="patientsPerDay"></span>
                        </div>
                        <input type="range" min="5" max="80" step="1" x-model.number="patientsPerDay"
                               class="w-full accent-[var(--lp-primary)] cursor-pointer">
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="text-sm font-extrabold">{{ $isAr ? 'أيام عمل العيادة شهرياً' : 'Clinic Work Days / Month' }}</label>
                            <span class="px-3 py-1 rounded-xl lp-surface-alt font-black text-sm lp-text-primary" dir="ltr" x-text="workDays"></span>
                        </div>
                        <input type="range" min="8" max="30" step="1" x-model.number="workDays"
                               class="w-full accent-[var(--lp-primary)] cursor-pointer">
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="text-sm font-extrabold">{{ $isAr ? 'متوسط سعر الكشف (ج.م)' : 'Average Visit Fee (EGP)' }}</label>
                            <span class="px-3 py-1 rounded-xl lp-surface-alt font-black text-sm lp-text-primary" dir="ltr" x-text="visitPrice + ' EGP'"></span>
                        </div>
                        <input type="range" min="100" max="1500" step="50" x-model.number="visitPrice"
                               class="w-full accent-[var(--lp-accent)] cursor-pointer">
                    </div>
                </div>

                {{-- Live Calculated Results --}}
                <div class="lg:col-span-5 rounded-3xl p-7 text-white space-y-5 shadow-lg"
                     style="background: linear-gradient(145deg, var(--lp-primary), var(--lp-accent));">
                    <div>
                        <div class="text-xs text-sky-100 font-bold">{{ $isAr ? 'الوقت الموفّر في التنسيق والمكالمات' : 'Staff Time Saved Monthly' }}</div>
                        <div class="text-3xl sm:text-4xl font-black mt-1" dir="ltr">
                            <span x-text="savedHours"></span> <span class="text-base font-bold">{{ $isAr ? 'ساعة / شهر' : 'hrs / mo' }}</span>
                        </div>
                    </div>

                    <div class="border-t border-white/20 pt-4">
                        <div class="text-xs text-sky-100 font-bold">{{ $isAr ? 'عائد إضافي متوقع (بتقليل التغيب)' : 'Estimated Recovered Revenue' }}</div>
                        <div class="text-3xl sm:text-4xl font-black mt-1" dir="ltr">
                            +<span x-text="recoveredRevenue.toLocaleString()"></span> <span class="text-base font-bold">{{ $isAr ? 'ج.م' : 'EGP' }}</span>
                        </div>
                    </div>

                    <a href="#contact"
                       onclick="const s = document.getElementById('lp-subject'); if (s) s.value = '{{ $isAr ? 'طلب تفعيل نظام دلينيك للعيادة' : 'Clinic Onboarding Request' }}';"
                       class="block text-center py-3.5 rounded-2xl bg-white text-[#0B172A] font-black text-sm hover:scale-[1.02] transition shadow-md">
                        {{ $isAr ? 'ابدأ بتوفير هذا الوقت لعيادتك' : 'Start Saving Time Today' }}
                    </a>
                </div>
            </div>

            {{-- Live Transparent Calculation Breakdown --}}
            <div class="border-t lp-border pt-6">
                <div class="flex items-center gap-2 text-xs font-extrabold lp-text-primary mb-4">
                    <span class="material-symbols-outlined text-[18px]">calculate</span>
                    <span>{{ $isAr ? 'كيف تم حساب هذه الأرقام؟ (تقدير متحفظ بناءً على أرقامك الحالية)' : 'How is this calculated? (Conservative estimate from your numbers)' }}</span>
                </div>

                <div class="grid md:grid-cols-3 gap-4 text-xs">
                    <div class="lp-surface-alt rounded-2xl p-4 border lp-border space-y-1">
                        <div class="font-extrabold flex items-center justify-between gap-2">
                            <span>{{ $isAr ? '1. إجمالي الكشوفات الشهرية' : '1. Monthly Visits' }}</span>
                            <span class="lp-text-primary font-black" dir="ltr" x-text="monthlyVisits + ' {{ $isAr ? 'كشف' : 'visits' }}'"></span>
                        </div>
                        <p class="lp-text-muted leading-relaxed">
                            @if($isAr)
                                يُحسب بضرب (<span class="font-bold" x-text="patientsPerDay"></span> مريض × <span class="font-bold" x-text="workDays"></span> يوم عمل).
                            @else
                                Calculated as (<span class="font-bold" x-text="patientsPerDay"></span> patients × <span class="font-bold" x-text="workDays"></span> days).
                            @endif
                        </p>
                    </div>

                    <div class="lp-surface-alt rounded-2xl p-4 border lp-border space-y-1">
                        <div class="font-extrabold flex items-center justify-between gap-2">
                            <span>{{ $isAr ? '2. توفير وقت الاستقبال' : '2. Reception Time Saved' }}</span>
                            <span class="lp-text-primary font-black" dir="ltr" x-text="savedHours + ' {{ $isAr ? 'ساعة' : 'hrs' }}'"></span>
                        </div>
                        <p class="lp-text-muted leading-relaxed">
                            @if($isAr)
                                بتوفير ~<span class="font-bold">6 دقائق</span> مكالمات وتأكيد وتسجيل لكل كشف من أصل <span class="font-bold" x-text="monthlyVisits"></span> كشف.
                            @else
                                Saving ~<span class="font-bold">6 mins</span> of calls & scheduling per visit across <span class="font-bold" x-text="monthlyVisits"></span> visits.
                            @endif
                        </p>
                    </div>

                    <div class="lp-surface-alt rounded-2xl p-4 border lp-border space-y-1">
                        <div class="font-extrabold flex items-center justify-between gap-2">
                            <span>{{ $isAr ? '3. تقليل التغيب (No-Shows)' : '3. Reduced No-Shows' }}</span>
                            <span class="lp-text-accent font-black" dir="ltr" x-text="'+' + recoveredVisits + ' {{ $isAr ? 'كشف' : 'visits' }}'"></span>
                        </div>
                        <p class="lp-text-muted leading-relaxed">
                            @if($isAr)
                                بافتراض استرداد <span class="font-bold">8%</span> فقط بفضل التذكير التلقائي (<span class="font-bold" x-text="recoveredVisits"></span> كشف × <span class="font-bold" x-text="visitPrice"></span> ج.م).
                            @else
                                Assuming just <span class="font-bold">8%</span> recovered via auto-reminders (<span class="font-bold" x-text="recoveredVisits"></span> × <span class="font-bold" x-text="visitPrice"></span> EGP).
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
