<section id="roi" class="py-24 lp-surface-alt border-y lp-border"
         x-data="{
             patientsPerDay: 25,
             workDays: 24,
             visitPrice: 350,
             get monthlyVisits() { return this.patientsPerDay * this.workDays; },
             get savedHours() { return Math.round((this.monthlyVisits * 6) / 60); },
             get recoveredRevenue() { return Math.round(this.monthlyVisits * 0.08 * this.visitPrice); }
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
                {{ $isAr ? 'حرّك المؤشرات حسب حجم عيادتك وشاهد العائد المتوقع من تقليل التغيب وتوفير وقت الطاقم.' : 'Adjust the sliders to match your clinic volume and estimate saved hours and recovered revenue.' }}
            </p>
        </div>

        <div data-reveal="scale" class="lp-card rounded-[2rem] p-6 sm:p-10 shadow-xl grid lg:grid-cols-12 gap-8 items-center">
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
    </div>
</section>
