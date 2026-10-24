<x-mobile.layout :activeTab="'home'">
    <x-slot:title>الروشتة الذكية السريعة | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="الروشتة الذكية للأطفال" subtitle="إصدار وحساب الجرعات بالوزن" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Scrollable Area -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">

            <!-- 1. كارت المؤشرات الحيوية والمريض (Pediatric Vitals Card) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">child_care</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ $data['patient_name'] }}</h3>
                            <div class="flex items-center gap-2 text-[10px] text-clinic-muted font-bold mt-0.5">
                                <span>العمر: <strong class="text-clinic-text font-mono">{{ $data['patient_age'] }}</strong></span>
                                <span>•</span>
                                <span>الوزن: <strong class="text-sky-600 dark:text-sky-400 font-mono">{{ $data['patient_weight'] }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="text-left shrink-0">
                        <span class="text-[9px] font-mono font-black px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[13px]">thermostat</span>
                            <span>{{ $data['temperature'] }}</span>
                        </span>
                    </div>
                </div>

                <!-- شريط تنبيه الحساسية الإكلينيكي -->
                @if(!empty($data['allergies']))
                    <div class="bg-rose-500/10 border border-rose-500/25 rounded-2xl p-2.5 flex items-center gap-2 text-rose-600 dark:text-rose-400">
                        <span class="material-symbols-outlined text-[18px] shrink-0">warning</span>
                        <div class="text-[10px] font-bold leading-tight">
                            <span class="font-black">تنبيه دوائي:</span>
                            <span>{{ $data['allergies'] }}</span>
                        </div>
                    </div>
                @endif

                <!-- التشخيص الطبي للطفل -->
                <div class="pt-2 border-t border-clinic-border/60 space-y-1.5">
                    <div class="flex items-center justify-between text-[10px] text-clinic-muted font-black">
                        <span>التشخيص الطبي الحالي:</span>
                        <span class="text-clinic-primary font-bold">مقترحات شائعة</span>
                    </div>
                    <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3 py-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors">
                        @foreach ($data['diagnosis_suggestions'] as $diag)
                            <option value="{{ $diag }}">{{ $diag }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- 2. محرك حساب الجرعات الذكي (Weight-Based Dosage Engine) -->
            <div class="bg-gradient-to-r from-sky-500/10 via-clinic-primary-soft to-transparent rounded-2xl p-3 border border-sky-500/20 space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-sky-600 dark:text-sky-400">calculate</span>
                        <div>
                            <span class="text-[11px] font-black text-clinic-text block">حاسبة الجرعات للأطفال</span>
                            <span class="text-[9px] text-clinic-muted font-bold">الحساب تلقائي بدقة (mg/kg) لتجنب التسمم الدوائي</span>
                        </div>
                    </div>
                    <span id="rx-weight-badge" class="text-[10px] font-mono font-black text-sky-600 dark:text-sky-400 bg-white/60 dark:bg-slate-900/60 px-2.5 py-1 rounded-xl border border-sky-500/20">
                        16.5 كجم
                    </span>
                </div>

                <!-- سحب وتعديل الوزن التفاعلي -->
                <div class="flex items-center gap-3 pt-1">
                    <span class="text-[9px] font-bold text-clinic-muted whitespace-nowrap">تعديل وزن الطفل:</span>
                    <input type="range" id="rx-weight-slider" min="3" max="35" step="0.5" value="16.5" class="w-full accent-clinic-primary cursor-pointer" oninput="recalculateRxDoses(this.value)" />
                </div>
            </div>

            <!-- 3. قائمة الأدوية المعتمدة بالروشتة -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-black text-clinic-text">الأدوية المقررة بالروشتة</span>
                        <span class="w-5 h-5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-mono font-bold flex items-center justify-center">
                            {{ count($data['popular_medicines']) }}
                        </span>
                    </div>

                    <a href="{{ route('mobile.doctor-admin.medicines-bank') }}" class="text-[11px] font-black text-clinic-primary hover:underline flex items-center gap-0.5">
                        <span class="material-symbols-outlined text-[15px]">add_circle</span>
                        <span>إضافة دواء من البنك</span>
                    </a>
                </div>

                <div class="space-y-2.5" id="rx-medicines-list">
                    @foreach ($data['popular_medicines'] as $med)
                        <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-2 hover:border-clinic-primary/40 transition-all">
                            <div class="flex items-start justify-between gap-2">
                                <div class="space-y-0.5 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="text-xs font-mono font-black text-clinic-text">{{ $med['name'] }}</h4>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60">
                                            {{ $med['type'] }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-clinic-muted font-mono block">{{ $med['scientific'] }}</span>
                                </div>

                                <button type="button" class="w-7 h-7 rounded-xl bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 flex items-center justify-center shrink-0 transition-colors" title="حذف من الروشتة">
                                    <span class="material-symbols-outlined text-[16px]">delete</span>
                                </button>
                            </div>

                            <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 space-y-1">
                                <div class="flex items-center gap-1.5 text-[11px] font-bold text-clinic-primary">
                                    <span class="material-symbols-outlined text-[15px]">schedule</span>
                                    <span>الجرعة: <span id="rx-dose-val-{{ $med['id'] }}">{{ $med['dose'] }}</span></span>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-clinic-muted">
                                    <span>المدة: <strong>{{ $med['duration'] }}</strong></span>
                                    <span>{{ $med['instructions'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 4. إرشادات الطبيب وتعليمات الأم -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-black text-clinic-text">إرشادات الأم والرعاية المنزلية</h5>
                    <span class="text-[9px] text-clinic-muted font-bold">تطبع في أسفل الروشتة</span>
                </div>

                <!-- نصائح سريعة بنقرة واحدة -->
                <div class="flex flex-wrap gap-1.5">
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary-soft hover:text-clinic-primary cursor-pointer transition-colors">
                        + كمادات ماء فاتر
                    </span>
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary-soft hover:text-clinic-primary cursor-pointer transition-colors">
                        + راحة تامة وسوائل دافئة
                    </span>
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary-soft hover:text-clinic-primary cursor-pointer transition-colors">
                        + تجنب العطور والتدخين
                    </span>
                </div>

                <textarea rows="2" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-2.5 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary" placeholder="أية ملاحظات إضافية للأم أو موعد الإعادة...">الراحة التامة وتناول السوائل الدافئة، وإعادة التقييم بعد 5 أيام لسماع الصدر.</textarea>
            </div>

            <!-- 5. أزرار الاعتماد والإصدار -->
            <div class="space-y-2 pt-2">
                <a href="{{ route('mobile.doctor-admin.printable-rx') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                    <span>معاينة واعتماد الروشتة (قالب A5 و QR)</span>
                </a>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="bg-clinic-card border border-clinic-border text-clinic-text text-xs font-bold py-2.5 rounded-2xl hover:bg-clinic-bg-subtle flex items-center justify-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px] text-emerald-500">share</span>
                        <span>واتساب فوري للأم</span>
                    </button>
                    <button type="button" class="bg-clinic-card border border-clinic-border text-clinic-muted text-xs font-bold py-2.5 rounded-2xl hover:bg-clinic-bg-subtle flex items-center justify-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">bookmark_add</span>
                        <span>حفظ كمسودة</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <script>
        function recalculateRxDoses(weightVal) {
            const w = parseFloat(weightVal);
            const badge = document.getElementById('rx-weight-badge');
            if (badge) badge.textContent = w.toFixed(1) + ' كجم';

            // 1. Cetal 250mg/5ml (15mg/kg/dose => 0.3 * w ml)
            const cetalMl = (0.3 * w).toFixed(1);
            const cetalElem = document.getElementById('rx-dose-val-1');
            if (cetalElem) cetalElem.textContent = cetalMl + ' مل كل 6 ساعات عند ارتفاع الحرارة';

            // 2. Augmentin ES 600mg/5ml (45mg/kg/day in 2 doses => 0.1875 * w ml)
            const augMl = (0.24 * w).toFixed(1);
            const augElem = document.getElementById('rx-dose-val-2');
            if (augElem) augElem.textContent = augMl + ' مل كل 12 ساعة بعد الرضاعة/الوجبة';

            // 3. Ventolin (0.15mg/kg/dose => 0.15 * w ml)
            const ventMl = Math.min(5.0, (0.15 * w)).toFixed(1);
            const ventElem = document.getElementById('rx-dose-val-3');
            if (ventElem) ventElem.textContent = ventMl + ' مل كل 8 ساعات لتوسيع الشعب';
        }
    </script>
</x-mobile.layout>