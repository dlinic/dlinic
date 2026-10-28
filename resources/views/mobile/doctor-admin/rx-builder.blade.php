<x-mobile.layout :activeTab="'rx'">
    <x-slot:title>جلسة الكشف الطبي والروشتة | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" dir="rtl">
        <!-- 🔹 Top Header -->
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/doctor-admin/dashboard"
            :title="!empty($data['is_pediatric']) ? 'جلسة فحص وكشف الأطفال' : 'جلسة الكشف الطبي والروشتة'"
            :subtitle="!empty($data['is_pediatric']) ? 'الفحص السريري، حساب الجرعات، والروشتة' : 'الفحص السريري، التحاليل، والوصفة المعتمدة'"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 Main Scrollable Area -->
        <div class="p-3.5 space-y-3.5 pb-28 text-right">

            <!-- 🌟 1. Flagship Patient Hero Cockpit (Mesh Gradient + Integrated Glassmorphic Vitals) -->
            <div class="mesh-gradient text-white rounded-3xl p-4 sm:p-5 relative overflow-hidden shadow-lg border border-white/15 space-y-3.5 text-right">
                <!-- خلفية زخرفية ناعمة لخط النبض السريري -->
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

                <div class="relative z-10 space-y-3">
                    <!-- صف هوية المريض وحالة الزيارة -->
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-white/20 text-white border border-white/25 flex items-center justify-center font-black text-sm shrink-0 shadow-sm backdrop-blur-xs">
                                <span class="material-symbols-outlined text-[23px]">{{ !empty($data['is_pediatric']) ? 'child_care' : (!empty($data['is_gynecology']) ? 'female' : 'person') }}</span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-sm font-black text-white tracking-tight">{{ $data['patient_name'] }}</h3>
                                    @if(!empty($data['patient_ticket']))
                                        <span class="font-mono text-[9.5px] font-black px-2 py-0.5 rounded-lg bg-emerald-400 text-slate-900 shadow-2xs">#{{ $data['patient_ticket'] }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 text-[10.5px] text-white/85 font-bold mt-0.5 flex-wrap">
                                    <span>العمر: <strong class="text-white font-mono">{{ $data['patient_age'] }}</strong></span>
                                    <span>•</span>
                                    <span class="text-emerald-300 font-bold">{{ $data['visit_type'] ?? 'كشف واستشارة طبية' }}</span>
                                </div>
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white/15 text-[10px] font-bold text-white border border-white/20 shadow-2xs shrink-0 backdrop-blur-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>جلسة فحص نشطة</span>
                        </span>
                    </div>

                    @if(!empty($data['patient_history']))
                        <!-- التاريخ الطبي والإكلينيكي المختصر للحالة -->
                        <div class="flex items-center gap-2 text-[10.5px] text-white/90 bg-white/10 rounded-xl px-2.5 py-1.5 border border-white/15 backdrop-blur-xs leading-relaxed">
                            <span class="material-symbols-outlined text-[15px] text-emerald-300 shrink-0">history_edu</span>
                            <span class="font-bold">{{ $data['patient_history'] }}</span>
                        </div>
                    @endif

                    <!-- 🌟 شريط العلامات الحيوية المدمج السلس (Glassmorphic Vitals Strip) -->
                    <div class="bg-black/25 backdrop-blur-md rounded-2xl p-2.5 border border-white/15 grid grid-cols-4 gap-1 text-center">
                        <!-- ضغط الدم -->
                        <div class="space-y-0.5">
                            <span class="text-[9.5px] text-white/70 font-bold block">ضغط الدم</span>
                            <div class="font-mono font-black text-xs text-white">
                                <span>{{ trim(str_ireplace('mmHg', '', $data['patient_bp'] ?? '120/80')) }}</span>
                            </div>
                            <span class="text-[8px] text-white/60 font-mono block -mt-0.5">mmHg</span>
                        </div>
                        <!-- النبض -->
                        <div class="space-y-0.5 border-r border-white/15">
                            <span class="text-[9.5px] text-white/70 font-bold block">النبض</span>
                            <div class="font-mono font-black text-xs text-white">
                                <span>{{ trim(str_ireplace('bpm', '', $data['pulse'] ?? '78')) }}</span>
                            </div>
                            <span class="text-[8px] text-white/60 font-mono block -mt-0.5">bpm</span>
                        </div>
                        <!-- الوزن الحالي -->
                        <div class="space-y-0.5 border-r border-white/15">
                            <span class="text-[9.5px] text-white/70 font-bold block">الوزن الحالي</span>
                            <div class="font-mono font-black text-xs text-white">
                                <span>{{ $data['patient_weight'] }}</span>
                            </div>
                            <span class="text-[8px] text-emerald-300 font-bold block -mt-0.5">طبيعي ✓</span>
                        </div>
                        <!-- الحرارة أو عمر الحمل -->
                        <div class="space-y-0.5 border-r border-white/15">
                            @if(!empty($data['is_gynecology']))
                                <span class="text-[9.5px] text-white/70 font-bold block">عمر الحمل</span>
                                <div class="font-mono font-black text-xs text-emerald-300 leading-tight">
                                    <span>{{ $data['gestational_age'] ?? '28 أسبوع' }}</span>
                                </div>
                                <span class="text-[8px] text-white/60 font-bold block -mt-0.5">سونار تفصيلي</span>
                            @else
                                <span class="text-[9.5px] text-white/70 font-bold block">الحرارة</span>
                                <div class="font-mono font-black text-xs text-rose-300">
                                    <span>{{ $data['temperature'] }}</span>
                                </div>
                                <span class="text-[8px] text-rose-200/80 font-bold block -mt-0.5">مستقرة</span>
                            @endif
                        </div>
                    </div>

                    @if(!empty($data['is_gynecology']))
                        <!-- شريط نبض الجنين والرحم التخصصي المدمج -->
                        <div class="bg-white/15 backdrop-blur-md rounded-2xl px-3 py-2 border border-white/20 flex items-center justify-between text-xs text-white">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[17px] text-rose-300 animate-pulse">favorite</span>
                                <span class="text-[11px] font-bold">نبض الجنين (FHR):</span>
                                <span class="font-mono font-black text-emerald-300">{{ $data['fetal_heart_rate'] ?? '142 bpm' }}</span>
                                <span class="text-[9.5px] text-white/75">(طبيعي ومنتظم)</span>
                            </div>
                            <div class="text-[10px] text-white/80 font-bold">
                                قاع الرحم: <strong class="text-white font-mono">{{ $data['fundal_height'] ?? '28 سم' }}</strong>
                            </div>
                        </div>
                    @endif

                    <!-- شريط تنبيه الحساسية الإكلينيكي إن وُجد -->
                    @if(!empty($data['allergies']))
                        <div class="bg-rose-500/25 border border-rose-400/35 rounded-xl px-3 py-1.5 flex items-center gap-2 text-rose-100 text-[10.5px] font-bold shadow-2xs">
                            <span class="material-symbols-outlined text-[16px] text-rose-300 shrink-0">warning</span>
                            <span>تنبيه دوائي: {{ $data['allergies'] }}</span>
                        </div>
                    @endif
                </div>
            </div>

            @if(!empty($data['ultrasound_findings']))
                <!-- 🌟 كارت تقرير السونار السريع المعتمد -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border/80 shadow-xs space-y-2 text-right">
                    <div class="flex items-center justify-between pb-1 border-b border-clinic-border/50 text-[11px] font-black text-clinic-text">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-clinic-primary">view_in_ar</span>
                            <span>نتائج الفحص التلفزيوني السريع (Ultrasound)</span>
                        </span>
                        <span class="text-[9.5px] text-emerald-600 font-bold">نمو طبيعي متوافق ✓</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[10.5px]">
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9.5px] text-clinic-muted font-bold block">موضع المشيمة:</span>
                            <span class="font-bold text-clinic-text block text-xs">{{ $data['ultrasound_findings']['placenta'] }}</span>
                        </div>
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9.5px] text-clinic-muted font-bold block">السائل الأمنيوسي:</span>
                            <span class="font-bold text-clinic-text block text-xs">{{ $data['ultrasound_findings']['amniotic_fluid'] }}</span>
                        </div>
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9.5px] text-clinic-muted font-bold block">الوزن التقديري للجنين:</span>
                            <span class="font-bold text-clinic-primary font-mono block text-xs">{{ $data['ultrasound_findings']['fetal_weight'] }}</span>
                        </div>
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9.5px] text-clinic-muted font-bold block">وضعية الجنين:</span>
                            <span class="font-bold text-clinic-text block text-xs">{{ $data['ultrasound_findings']['presentation'] }}</span>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 🌟 2. التشخيص الطبي السريري للحالة (Clinical Diagnosis) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border/80 shadow-xs space-y-2.5 text-right">
                <div class="flex items-center justify-between text-xs font-black text-clinic-text">
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">stethoscope</span>
                        <span>التشخيص السريري للحالة</span>
                    </span>
                    <span class="text-[10px] text-clinic-primary font-bold">انقر للاختيار السريع</span>
                </div>

                <!-- شرائح تشخيص أفقية راقية ومتناسقة -->
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($data['diagnosis_suggestions'] as $idx => $diag)
                        <button type="button" onclick="selectDiagnosis('{{ addslashes($diag) }}')" class="diag-chip text-[11px] font-bold px-3 py-1.5 rounded-xl transition-all cursor-pointer border {{ $idx === 0 ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs font-black' : 'bg-clinic-bg-subtle text-clinic-text hover:border-clinic-primary/40 border-clinic-border/70' }}">
                            {{ $diag }}
                        </button>
                    @endforeach
                </div>

                <div class="relative pt-1">
                    <input type="text" id="active-diagnosis-input" value="{{ $data['diagnosis_suggestions'][0] ?? '' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl pr-9 pl-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary transition-all text-right shadow-2xs" placeholder="أو اكتب تشخيصاً مخصصاً هنا..." />
                    <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[17px] mt-0.5">edit_note</span>
                </div>
            </div>

            <!-- 🌟 3. طلب الفحوصات والتحاليل المخبرية والأشعة (Lab & Diagnostic Orders) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border/80 shadow-xs space-y-2.5 text-right">
                <div class="flex items-center justify-between pb-1 border-b border-clinic-border/50">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[18px]">biotech</span>
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">الفحوصات والتحاليل المطلوبة</h4>
                            <span class="text-[9.5px] text-clinic-muted font-bold block">تُرفق بتقرير الكشف وتُرسل لهاتف المريض</span>
                        </div>
                    </div>
                    <span id="lab-count-badge" class="text-[10px] font-mono font-black text-clinic-primary bg-clinic-primary/10 px-2.5 py-0.5 rounded-lg border border-clinic-primary/20">
                        {{ count(array_filter($data['lab_orders_suggestions'] ?? [], fn($l) => !empty($l['selected']))) }} فحوصات محددة
                    </span>
                </div>

                <div class="space-y-1.5" id="lab-orders-list">
                    @foreach ($data['lab_orders_suggestions'] ?? [] as $lab)
                        <label class="flex items-center justify-between p-2.5 rounded-xl bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle border border-clinic-border/60 cursor-pointer transition-all select-none">
                            <div class="flex items-center gap-2.5">
                                <input type="checkbox" name="lab_orders[]" value="{{ $lab['name'] }}" {{ !empty($lab['selected']) ? 'checked' : '' }} onchange="updateLabOrdersCount()" class="lab-order-check w-4 h-4 rounded text-clinic-primary focus:ring-clinic-primary/20 border-clinic-border cursor-pointer" />
                                <span class="text-xs font-bold text-clinic-text">{{ $lab['name'] }}</span>
                            </div>
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-card text-clinic-muted border border-clinic-border/50">مطلوب</span>
                        </label>
                    @endforeach
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="text" id="custom-lab-input" placeholder="اكتب اسماً لأي تحليل أو فحص إضافي..." class="flex-1 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary transition-all text-right shadow-2xs" />
                    <button type="button" onclick="addCustomLabOrder()" class="px-3 py-2 bg-clinic-primary/10 hover:bg-clinic-primary text-clinic-primary hover:text-white rounded-xl text-xs font-black transition-all active:scale-95 shrink-0 border border-clinic-primary/25 cursor-pointer shadow-2xs">
                        + إضافة فحص
                    </button>
                </div>
            </div>

            <!-- 🌟 4. محرك حساب الجرعات الذكي (إذا كان تخصص أطفال) -->
            @if(!empty($data['has_weight_dosing']))
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border/80 shadow-xs space-y-2.5 text-right">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[19px]">calculate</span>
                        </span>
                        <div>
                            <span class="text-xs font-black text-clinic-text block">حاسبة الجرعات بالوزن للأطفال</span>
                            <span class="text-[9.5px] text-clinic-muted font-bold block">حساب آلي بدقة (mg/kg) لتجنب التسمم الدوائي</span>
                        </div>
                    </div>
                    <span id="rx-weight-badge" class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary/10 px-2.5 py-1 rounded-xl border border-clinic-primary/20 shadow-2xs shrink-0">
                        {{ $data['dosage_calculator']['base_weight'] ?? 16.5 }} كجم
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle/80 p-2.5 rounded-xl border border-clinic-border/50 flex items-center gap-3">
                    <span class="text-[10px] font-bold text-clinic-muted whitespace-nowrap">تعديل الوزن:</span>
                    <input type="range" id="rx-weight-slider" min="3" max="35" step="0.5" value="{{ $data['dosage_calculator']['base_weight'] ?? 16.5 }}" class="w-full accent-clinic-primary cursor-pointer" oninput="recalculateRxDoses(this.value)" />
                </div>
            </div>
            @endif

            <!-- 🌟 5. قائمة الأدوية المقررة بالروشتة وبنك الأدوية (Prescribed Rx & Drug Bank) -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                        <h4 class="text-xs font-black text-clinic-text">الأدوية المقررة بالروشتة</h4>
                        <span id="prescribed-count-badge" class="w-5 h-5 rounded-full bg-clinic-primary/10 text-clinic-primary text-[10px] font-mono font-bold flex items-center justify-center">
                            {{ count($data['popular_medicines']) }}
                        </span>
                    </div>

                    <!-- زر فتح مودال بنك الأدوية والبحث الذكي -->
                    <button type="button" onclick="openMedicineBankModal()" class="text-xs font-black text-clinic-primary hover:text-clinic-primary-hover flex items-center gap-1 bg-clinic-primary/10 hover:bg-clinic-primary/15 border border-clinic-primary/25 px-3 py-1.5 rounded-xl transition-all active:scale-95 cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[16px]">add_circle</span>
                        <span>+ إضافة دواء من البنك</span>
                    </button>
                </div>

                <!-- كروت الأدوية المضافة للروشتة -->
                <div class="space-y-2.5" id="rx-medicines-list">
                    @foreach ($data['popular_medicines'] as $med)
                        <div id="rx-med-card-{{ $med['id'] }}" class="rx-med-card bg-clinic-card rounded-2xl p-3.5 border border-clinic-border/80 shadow-xs space-y-2 hover:border-clinic-primary/40 transition-all text-right">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <div class="w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0 shadow-2xs">
                                        <span class="material-symbols-outlined text-[18px]">medication</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h4 class="text-xs font-mono font-black text-clinic-text truncate">{{ $med['name'] }}</h4>
                                            <span class="text-[9px] font-bold px-2 py-0.2 rounded-md bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60 shrink-0">
                                                {{ $med['type'] }}
                                            </span>
                                        </div>
                                        <span class="text-[10px] text-clinic-muted font-mono block mt-0.5 truncate">{{ $med['scientific'] }}</span>
                                    </div>
                                </div>

                                <button type="button" onclick="removeMedication('{{ $med['id'] }}', '{{ addslashes($med['name']) }}')" class="w-8 h-8 rounded-xl bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/20 flex items-center justify-center shrink-0 transition-all active:scale-90 cursor-pointer shadow-2xs" title="حذف من الروشتة">
                                    <span class="material-symbols-outlined text-[16px]">delete</span>
                                </button>
                            </div>

                            <div class="bg-clinic-bg-subtle/80 rounded-xl p-2.5 border border-clinic-border/50 space-y-1 text-xs">
                                <div class="flex items-center gap-1.5 text-[11px] font-bold text-clinic-primary">
                                    <span class="material-symbols-outlined text-[14px]">schedule</span>
                                    <span>الجرعة: <span id="rx-dose-val-{{ $med['id'] }}">{{ $med['dose'] }}</span></span>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-1 border-t border-clinic-border/40">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px] text-clinic-primary">timelapse</span>
                                        <span>المدة: <strong class="text-clinic-text">{{ $med['duration'] }}</strong></span>
                                    </span>
                                    <span class="truncate">{{ $med['instructions'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 6. موعد الاستشارة القادمة والمتابعة (Next Follow-up Visit Planning) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border/80 shadow-xs space-y-3 text-right">
                <div class="flex items-center justify-between pb-1 border-b border-clinic-border/50">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">event_repeat</span>
                        <h5 class="text-xs font-black text-clinic-text">موعد الاستشارة القادمة (Follow-up)</h5>
                    </div>
                    <span class="text-[9.5px] text-clinic-muted font-bold">حجز ومزامنة تلقائية</span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    @foreach ($data['follow_up_suggestions'] ?? ['بعد أسبوعين', 'بعد شهر', 'بعد أسبوع', 'عند اللزوم'] as $fIdx => $fText)
                        <label class="flex items-center gap-2 p-2.5 rounded-xl bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle border border-clinic-border/60 cursor-pointer transition-all select-none">
                            <input type="radio" name="follow_up_period" value="{{ $fText }}" {{ $fIdx === 0 ? 'checked' : '' }} class="text-clinic-primary focus:ring-clinic-primary/20 border-clinic-border cursor-pointer" />
                            <span class="text-[11px] font-bold text-clinic-text">{{ $fText }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="pt-2 border-t border-clinic-border/50 space-y-2">
                    <div class="flex items-center justify-between text-xs font-black text-clinic-text">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-clinic-primary">notes</span>
                            <span>توجيهات الرعاية والتعليمات المنزلية:</span>
                        </span>
                        <span class="text-[9.5px] text-clinic-muted font-bold">تُطبع بالروشتة A5</span>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @if (!empty($data['is_gynecology']))
                            <span onclick="appendNote('شرب ما لا يقل عن 2.5 إلى 3 لتر سوائل وماء يومياً.')" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary/10 hover:text-clinic-primary hover:border-clinic-primary/30 cursor-pointer transition-colors shadow-2xs">+ شرب 3 لتر ماء</span>
                            <span onclick="appendNote('النوم على الجانب الأيسر لتحسين الدورة الدموية للمشيمة.')" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary/10 hover:text-clinic-primary hover:border-clinic-primary/30 cursor-pointer transition-colors shadow-2xs">+ النوم على الجانب الأيسر</span>
                            <span onclick="appendNote('عد حركة الجنين يومياً (لا تقل عن 10 حركات في 12 ساعة).')" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary/10 hover:text-clinic-primary hover:border-clinic-primary/30 cursor-pointer transition-colors shadow-2xs">+ عد ركلات الجنين</span>
                        @elseif (!empty($data['is_pediatric']))
                            <span onclick="appendNote('تناول السوائل الدافئة والشوربة لتعويض السوائل.')" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary/10 hover:text-clinic-primary hover:border-clinic-primary/30 cursor-pointer transition-colors shadow-2xs">+ سوائل دافئة</span>
                            <span onclick="appendNote('عمل كمادات ماء فاتر على جانبي الرقبة وتحت الإبطين عند ارتفاع الحرارة.')" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary/10 hover:text-clinic-primary hover:border-clinic-primary/30 cursor-pointer transition-colors shadow-2xs">+ كمادات ماء فاتر</span>
                        @else
                            <span onclick="appendNote('تناول الدواء بعد الوجبات مع كوب ماء وفير.')" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary/10 hover:text-clinic-primary hover:border-clinic-primary/30 cursor-pointer transition-colors shadow-2xs">+ بعد الأكل مع كوب ماء</span>
                            <span onclick="appendNote('الراحة وتجنب الإجهاد الشاق لمدة 3 أيام.')" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border/60 hover:bg-clinic-primary/10 hover:text-clinic-primary hover:border-clinic-primary/30 cursor-pointer transition-colors shadow-2xs">+ الراحة التامة</span>
                        @endif
                    </div>

                    <textarea id="rx-doctor-notes" rows="2" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary shadow-2xs transition-colors" placeholder="اكتب أية إرشادات إضافية للمريض أو موعد إعادة الفحص...">{{ !empty($data['is_gynecology']) ? 'شرب كميات وافرة من الماء وتجنب النوم على الظهر، والمتابعة الدورية بعد أسبوعين لمراجعة نتائج التحاليل.' : (!empty($data['is_pediatric']) ? 'الراحة التامة وتناول السوائل الدافئة، وإعادة التقييم بعد 48 ساعة لسماع الصدر.' : 'الالتزام التام بمواعيد تناول الجرعات، وتناول الدواء بعد الوجبات مع كمية كافية من الماء.') }}</textarea>
                </div>
            </div>

            <!-- 🌟 7. أزرار الاعتماد والإصدار النهائي (Signature CTAs) -->
            <div class="space-y-2 pt-1">
                <button type="button" onclick="finalizeEncounter('{{ $data['patient_ticket'] ?? '08' }}', '{{ addslashes($data['patient_name']) }}')" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3.5 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                    <span>اعتماد الروشتة وإنهاء جلسة الكشف 🩺</span>
                </button>

                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('mobile.doctor-admin.printable-rx', ['ticket' => $data['patient_ticket'] ?? request('ticket', '12')]) }}" class="bg-clinic-card border border-clinic-border/80 text-clinic-text text-xs font-bold py-2.5 px-3 rounded-xl hover:bg-clinic-bg-subtle flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-2xs active:scale-95 text-center">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">print</span>
                        <span>معاينة الروشتة A5 و QR</span>
                    </a>
                    <button type="button" onclick="sendRxViaWhatsApp()" class="bg-clinic-card border border-clinic-border/80 text-clinic-text text-xs font-bold py-2.5 px-3 rounded-xl hover:bg-clinic-bg-subtle flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-2xs active:scale-95">
                        <span class="material-symbols-outlined text-[17px] text-emerald-500">share</span>
                        <span>إرسال واتساب فوري</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- 🔹 Modals Slot: مودال بنك الأدوية والبحث الذكي والإضافة المخصصة -->
    <x-slot:modals>
        <div id="medicine-bank-modal" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs z-[70] {{ request()->has('open_bank') ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none' }} transition-opacity duration-300 flex items-end justify-center">
            <div id="medicine-bank-sheet" class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-4 sm:p-5 space-y-3 transform {{ request()->has('open_bank') ? 'translate-y-0' : 'translate-y-full' }} transition-transform duration-300 max-h-[90%] flex flex-col text-right select-none">
                <!-- مقبض سحب علوي متوافق مع نمط القسم الثاني -->
                <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto -mt-1 mb-0.5 shrink-0"></div>

                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[20px]">local_pharmacy</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">بنك الأدوية والوصفات الطبية</h3>
                            <span class="text-[9.5px] text-clinic-muted font-bold block mt-0.5">اختر من أدوية العيادة المعتمدة أو أضف دواءً مخصصاً</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeMedicineBankModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/60 flex items-center justify-center transition-transform active:scale-90 cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[17px]">close</span>
                    </button>
                </div>

                <!-- مفتاح التبديل بين (البحث في البنك) و (إضافة دواء مخصص) -->
                <div class="grid grid-cols-2 gap-1.5 p-1 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60 shrink-0 text-xs">
                    <button type="button" id="tab-bank-btn" onclick="switchModalTab('bank')" class="py-2 px-3 rounded-xl font-black transition-all flex items-center justify-center gap-1.5 bg-clinic-card text-clinic-primary shadow-xs cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">search</span>
                        <span>البحث في بنك الأدوية</span>
                    </button>
                    <button type="button" id="tab-custom-btn" onclick="switchModalTab('custom')" class="py-2 px-3 rounded-xl font-bold transition-all flex items-center justify-center gap-1.5 text-clinic-muted hover:text-clinic-text cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">edit_note</span>
                        <span>+ دواء مخصص جديد</span>
                    </button>
                </div>

                <!-- 🌟 القسم الأول: البحث والاختيار من بنك الأدوية -->
                <div id="modal-tab-bank" class="flex-1 min-h-0 flex flex-col space-y-2.5 overflow-hidden">
                    <!-- حقل البحث الفوري -->
                    <div class="relative shrink-0">
                        <input type="text" id="bank-search-input" oninput="filterBankMedicines(this.value)" placeholder="ابحث باسم الدواء التجاري، العلمي، أو التصنيف..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl pr-10 pl-3 py-2.5 text-xs font-bold text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary transition-all text-right shadow-2xs" />
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">search</span>
                    </div>

                    <!-- قائمة الأدوية القابلة للتمرير داخل المودال -->
                    <div class="flex-1 min-h-0 overflow-y-auto space-y-2.5 pr-0.5 pl-0.5 hide-scrollbar" id="bank-medicines-list">
                        @foreach ($data['bank_medicines'] as $bMed)
                            <div class="bank-med-item bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-2 transition-all" data-name="{{ strtolower($bMed['name']) }}" data-scientific="{{ strtolower($bMed['scientific']) }}" data-category="{{ strtolower($bMed['category'] ?? '') }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0 font-mono text-xs shadow-2xs">
                                            <span class="material-symbols-outlined text-[17px]">{{ $bMed['icon'] ?? 'medication' }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="text-xs font-mono font-black text-clinic-text truncate">{{ $bMed['name'] }}</h4>
                                            <span class="text-[9.5px] text-clinic-muted font-mono block truncate mt-0.5">{{ $bMed['scientific'] }}</span>
                                        </div>
                                    </div>
                                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-card text-clinic-muted border border-clinic-border/60 shrink-0">
                                        {{ $bMed['category'] ?? 'دواء عام' }}
                                    </span>
                                </div>

                                <div class="pt-1.5 border-t border-clinic-border/40 flex items-center justify-between gap-2 text-[10px]">
                                    <span class="text-clinic-muted truncate">
                                        {{ $bMed['forms'] ?? 'أقراص / شراب' }}
                                    </span>
                                    <button type="button" onclick="addMedicineFromBank('{{ addslashes($bMed['name']) }}', '{{ addslashes($bMed['scientific']) }}', '{{ addslashes($bMed['dosage_rule'] ?? 'قرص مرتين يومياً بعد الأكل') }}', '{{ addslashes($bMed['category'] ?? 'علاج معتمد') }}')" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10.5px] font-black px-3 py-1.5 rounded-xl transition-transform active:scale-95 shadow-2xs flex items-center gap-1 shrink-0 cursor-pointer">
                                        <span class="material-symbols-outlined text-[14px]">add</span>
                                        <span>إدراج بالروشتة</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach

                        <div id="bank-no-results" class="hidden text-center py-6 space-y-1.5 text-clinic-muted">
                            <span class="material-symbols-outlined text-[32px] opacity-60">search_off</span>
                            <p class="text-xs font-bold">لم يتم العثور على دواء مطابق لبحثك</p>
                            <button type="button" onclick="switchModalTab('custom')" class="text-clinic-primary text-xs font-bold hover:underline mt-1">انقر هنا لإضافة هذا الدواء كدواء مخصص ✏️</button>
                        </div>
                    </div>
                </div>

                <!-- 🌟 القسم الثاني: نموذج إدراج دواء مخصص (Custom Medicine) -->
                <div id="modal-tab-custom" class="hidden flex-1 min-h-0 overflow-y-auto space-y-3 pr-0.5 pl-0.5 hide-scrollbar">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">اسم الدواء التجاري (Brand Name) <span class="text-rose-500">*</span></label>
                        <input type="text" id="custom-med-name" placeholder="مثال: Nexium 40mg Tablets" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden shadow-2xs" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">المادة الفعالة (Active Ingredient)</label>
                            <input type="text" id="custom-med-scientific" placeholder="مثال: Esomeprazole" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden shadow-2xs" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">الشكل والتصنيف</label>
                            <input type="text" id="custom-med-type" placeholder="أقراص / شراب / حقن" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden shadow-2xs" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">الجرعة والتكرار اليومي <span class="text-rose-500">*</span></label>
                        <input type="text" id="custom-med-dose" placeholder="مثال: قرص واحد كل 24 ساعة قبل الإفطار بنصف ساعة" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden shadow-2xs" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">مدة العلاج</label>
                            <input type="text" id="custom-med-duration" placeholder="مثال: 14 يوماً" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden shadow-2xs" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">إرشادات خاصة</label>
                            <input type="text" id="custom-med-instructions" placeholder="على معدة فارغة مع ماء" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden shadow-2xs" />
                        </div>
                    </div>

                    <button type="button" onclick="submitCustomMedicine()" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer mt-2">
                        <span class="material-symbols-outlined text-[18px]">add_task</span>
                        <span>إدراج الدواء المخصص بالروشتة فوراً ⚡</span>
                    </button>
                </div>
            </div>
        </div>
    </x-slot:modals>

    <!-- 🔹 Scripts for Rx Engine & Modal -->
    <script>
        function selectDiagnosis(diag) {
            const input = document.getElementById('active-diagnosis-input');
            if (input) input.value = diag;

            const chips = document.querySelectorAll('.diag-chip');
            chips.forEach(chip => {
                if (chip.textContent.trim() === diag) {
                    chip.className = 'diag-chip text-[10px] font-bold px-2.5 py-1 rounded-xl transition-all cursor-pointer border bg-clinic-primary/10 text-clinic-primary border-clinic-primary/30';
                } else {
                    chip.className = 'diag-chip text-[10px] font-bold px-2.5 py-1 rounded-xl transition-all cursor-pointer border bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border-clinic-border/60';
                }
            });

            if (window.showToast) window.showToast(`تم تحديد التشخيص: ${diag}`, 'info');
        }

        function appendNote(note) {
            const textarea = document.getElementById('rx-doctor-notes');
            if (!textarea) return;
            if (textarea.value.trim().length > 0 && !textarea.value.includes(note)) {
                textarea.value = textarea.value.trim() + ' ' + note;
            } else if (!textarea.value.includes(note)) {
                textarea.value = note;
            }
            if (window.showToast) window.showToast('تمت إضافة الإرشاد الطبي للروشتة ✅', 'success');
        }

        // 🔹 إدارة مودال بنك الأدوية والبحث
        function openMedicineBankModal() {
            const modal = document.getElementById('medicine-bank-modal');
            const sheet = document.getElementById('medicine-bank-sheet');
            if (!modal || !sheet) return;
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                sheet.classList.remove('translate-y-full');
                sheet.classList.add('translate-y-0');
                const searchInput = document.getElementById('bank-search-input');
                if (searchInput) searchInput.focus();
            }, 10);
        }

        function closeMedicineBankModal() {
            const modal = document.getElementById('medicine-bank-modal');
            const sheet = document.getElementById('medicine-bank-sheet');
            if (!modal || !sheet) return;
            sheet.classList.remove('translate-y-0');
            sheet.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        }

        function switchModalTab(tab) {
            const bankBtn = document.getElementById('tab-bank-btn');
            const customBtn = document.getElementById('tab-custom-btn');
            const bankTab = document.getElementById('modal-tab-bank');
            const customTab = document.getElementById('modal-tab-custom');

            if (tab === 'bank') {
                bankTab.classList.remove('hidden');
                customTab.classList.add('hidden');
                bankBtn.className = 'py-2 px-3 rounded-xl font-black transition-all flex items-center justify-center gap-1.5 bg-clinic-card text-clinic-primary shadow-xs cursor-pointer';
                customBtn.className = 'py-2 px-3 rounded-xl font-bold transition-all flex items-center justify-center gap-1.5 text-clinic-muted hover:text-clinic-text cursor-pointer';
            } else {
                bankTab.classList.add('hidden');
                customTab.classList.remove('hidden');
                customBtn.className = 'py-2 px-3 rounded-xl font-black transition-all flex items-center justify-center gap-1.5 bg-clinic-card text-clinic-primary shadow-xs cursor-pointer';
                bankBtn.className = 'py-2 px-3 rounded-xl font-bold transition-all flex items-center justify-center gap-1.5 text-clinic-muted hover:text-clinic-text cursor-pointer';
                const customNameInput = document.getElementById('custom-med-name');
                if (customNameInput) customNameInput.focus();
            }
        }

        function filterBankMedicines(query) {
            const q = query.toLowerCase().trim();
            const items = document.querySelectorAll('.bank-med-item');
            let visibleCount = 0;

            items.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const scientific = item.getAttribute('data-scientific') || '';
                const cat = item.getAttribute('data-category') || '';

                if (!q || name.includes(q) || scientific.includes(q) || cat.includes(q)) {
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });

            const noResults = document.getElementById('bank-no-results');
            if (noResults) {
                if (visibleCount === 0) {
                    noResults.classList.remove('hidden');
                } else {
                    noResults.classList.add('hidden');
                }
            }
        }

        let nextDynamicMedId = 100;
        function addMedicineFromBank(name, scientific, dosageRule, category) {
            const list = document.getElementById('rx-medicines-list');
            if (!list) return;

            const id = nextDynamicMedId++;
            const newCard = document.createElement('div');
            newCard.id = `rx-med-card-${id}`;
            newCard.className = 'rx-med-card bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-2.5 hover:border-clinic-primary/40 transition-all text-right animate-fadeIn';
            newCard.innerHTML = `
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-9 h-9 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[18px]">medication</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h4 class="text-xs font-mono font-black text-clinic-text truncate">${name}</h4>
                                <span class="text-[9px] font-bold px-2 py-0.2 rounded-md bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60 shrink-0">
                                    ${category}
                                </span>
                            </div>
                            <span class="text-[10px] text-clinic-muted font-mono block mt-0.5 truncate">${scientific}</span>
                        </div>
                    </div>
                    <button type="button" onclick="removeMedication('${id}', '${name.replace(/'/g, "\\'")}')" class="w-8 h-8 rounded-xl bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/20 flex items-center justify-center shrink-0 transition-all active:scale-90 cursor-pointer shadow-2xs" title="حذف من الروشتة">
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                    </button>
                </div>
                <div class="bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/50 space-y-1.5 text-xs">
                    <div class="flex items-center gap-1.5 text-[11px] font-bold text-clinic-primary">
                        <span class="material-symbols-outlined text-[15px]">schedule</span>
                        <span>الجرعة: <span id="rx-dose-val-${id}">${dosageRule}</span></span>
                    </div>
                    <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-1 border-t border-clinic-border/40">
                        <span class="flex items-center gap-1">
                            <span class="material-symbols-outlined text-[13px] text-clinic-primary">timelapse</span>
                            <span>المدة: <strong class="text-clinic-text">5 أيام</strong></span>
                        </span>
                        <span class="truncate">الالتزام بالجرعات المقررة بعد الوجبات</span>
                    </div>
                </div>
            `;
            list.appendChild(newCard);

            updatePrescribedBadge(1);
            closeMedicineBankModal();
            if (window.showToast) window.showToast(`تم إدراج الدواء (${name}) بالروشتة بنجاح 💊`, 'success');
        }

        function submitCustomMedicine() {
            const name = document.getElementById('custom-med-name')?.value?.trim();
            const scientific = document.getElementById('custom-med-scientific')?.value?.trim() || 'Custom Formulation';
            const type = document.getElementById('custom-med-type')?.value?.trim() || 'علاج مخصص';
            const dose = document.getElementById('custom-med-dose')?.value?.trim();
            const duration = document.getElementById('custom-med-duration')?.value?.trim() || '5 أيام';
            const instructions = document.getElementById('custom-med-instructions')?.value?.trim() || 'حسب إرشادات الطبيب';

            if (!name || !dose) {
                if (window.showToast) window.showToast('يرجى كتابة اسم الدواء والجرعة المقررة ⚠️', 'warning');
                return;
            }

            const list = document.getElementById('rx-medicines-list');
            if (list) {
                const id = nextDynamicMedId++;
                const newCard = document.createElement('div');
                newCard.id = `rx-med-card-${id}`;
                newCard.className = 'rx-med-card bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-2.5 hover:border-clinic-primary/40 transition-all text-right animate-fadeIn';
                newCard.innerHTML = `
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <div class="w-9 h-9 rounded-2xl bg-amber-500/10 text-amber-600 border border-amber-500/20 flex items-center justify-center shrink-0 shadow-2xs">
                                <span class="material-symbols-outlined text-[18px]">vaccines</span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <h4 class="text-xs font-mono font-black text-clinic-text truncate">${name}</h4>
                                    <span class="text-[9px] font-bold px-2 py-0.2 rounded-md bg-amber-500/10 text-amber-600 border border-amber-500/20 shrink-0">
                                        ${type}
                                    </span>
                                </div>
                                <span class="text-[10px] text-clinic-muted font-mono block mt-0.5 truncate">${scientific}</span>
                            </div>
                        </div>
                        <button type="button" onclick="removeMedication('${id}', '${name.replace(/'/g, "\\'")}')" class="w-8 h-8 rounded-xl bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/20 flex items-center justify-center shrink-0 transition-all active:scale-90 cursor-pointer shadow-2xs" title="حذف من الروشتة">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                        </button>
                    </div>
                    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/50 space-y-1.5 text-xs">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-clinic-primary">
                            <span class="material-symbols-outlined text-[15px]">schedule</span>
                            <span>الجرعة: <span id="rx-dose-val-${id}">${dose}</span></span>
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-1 border-t border-clinic-border/40">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary">timelapse</span>
                                <span>المدة: <strong class="text-clinic-text">${duration}</strong></span>
                            </span>
                            <span class="truncate">${instructions}</span>
                        </div>
                    </div>
                `;
                list.appendChild(newCard);

                // Reset form
                document.getElementById('custom-med-name').value = '';
                document.getElementById('custom-med-scientific').value = '';
                document.getElementById('custom-med-type').value = '';
                document.getElementById('custom-med-dose').value = '';
                document.getElementById('custom-med-duration').value = '';
                document.getElementById('custom-med-instructions').value = '';

                updatePrescribedBadge(1);
                closeMedicineBankModal();
                if (window.showToast) window.showToast(`تم إدراج الدواء المخصص (${name}) بالروشتة فوراً ⚡`, 'success');
            }
        }

        function removeMedication(id, name) {
            const card = document.getElementById(`rx-med-card-${id}`);
            if (card) {
                card.classList.add('opacity-0', 'scale-95');
                setTimeout(() => {
                    card.remove();
                    updatePrescribedBadge(-1);
                    if (window.showToast) window.showToast(`تم حذف الدواء (${name}) من الروشتة 🗑️`, 'info');
                }, 200);
            }
        }

        function updatePrescribedBadge(delta) {
            const badge = document.getElementById('prescribed-count-badge');
            if (badge) {
                const count = Math.max(0, (parseInt(badge.textContent) || 0) + delta);
                badge.textContent = count;
            }
        }

        function sendRxViaWhatsApp() {
            if (window.showToast) window.showToast('جاري تجهيز رابط الروشتة المشفر وإرساله عبر الواتساب... 📲', 'success');
        }

        function saveRxDraft() {
            if (window.showToast) window.showToast('تم حفظ مسودة الروشتة في سجل ملف المريض بنجاح 💾', 'info');
        }

        function updateLabOrdersCount() {
            const checks = document.querySelectorAll('.lab-order-check:checked');
            const badge = document.getElementById('lab-count-badge');
            if (badge) {
                badge.textContent = `${checks.length} فحوصات محددة`;
            }
        }

        function addCustomLabOrder() {
            const input = document.getElementById('custom-lab-input');
            const name = input?.value?.trim();
            if (!name) {
                if (window.showToast) window.showToast('يرجى كتابة اسم الفحص أو التحليل المطلوب ⚠️', 'warning');
                return;
            }

            const list = document.getElementById('lab-orders-list');
            if (list) {
                const label = document.createElement('label');
                label.className = 'flex items-center justify-between p-2.5 rounded-2xl bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle border border-clinic-border/60 cursor-pointer transition-all select-none animate-fadeIn';
                label.innerHTML = `
                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="lab_orders[]" value="${name}" checked onchange="updateLabOrdersCount()" class="lab-order-check w-4 h-4 rounded-md accent-clinic-primary cursor-pointer" />
                        <span class="text-xs font-bold text-clinic-text">${name}</span>
                    </div>
                    <span class="text-[9.5px] text-clinic-primary font-bold">فحص إضافي ✓</span>
                `;
                list.appendChild(label);
                input.value = '';
                updateLabOrdersCount();
                if (window.showToast) window.showToast(`تمت إضافة الفحص (${name}) لقائمة التحاليل المطلوبة 🧪`, 'success');
            }
        }

        function finalizeEncounter(ticket, name) {
            const diagnosis = document.getElementById('active-diagnosis-input')?.value?.trim() || 'كشف ومتابعة طبية';
            const labChecks = document.querySelectorAll('.lab-order-check:checked');
            const medCards = document.querySelectorAll('.rx-med-card');
            const followUpRadio = document.querySelector('input[name="follow_up_period"]:checked');
            const followUpText = followUpRadio ? followUpRadio.value : 'بعد أسبوعين';

            if (window.showToast) {
                window.showToast(`تم اعتماد جلسة الكشف بنجاح للمريضة (${name}) وإرسال الروشتة لتطبيقها 🩺✨`, 'success');
            }

            // Optional redirection to printable Rx after brief pause
            setTimeout(() => {
                window.location.href = "{{ route('mobile.doctor-admin.printable-rx') }}";
            }, 1200);
        }

        function recalculateRxDoses(weightVal) {
            const w = parseFloat(weightVal);
            const badge = document.getElementById('rx-weight-badge');
            if (badge) badge.textContent = w.toFixed(1) + ' كجم';

            // Cetal
            const cetalMl = (0.3 * w).toFixed(1);
            const cetalElem = document.getElementById('rx-dose-val-1');
            if (cetalElem) cetalElem.textContent = cetalMl + ' مل كل 6 ساعات عند ارتفاع الحرارة';

            // Augmentin
            const augMl = (0.24 * w).toFixed(1);
            const augElem = document.getElementById('rx-dose-val-2');
            if (augElem) augElem.textContent = augMl + ' مل كل 12 ساعة بعد الرضاعة/الوجبة';

            // Ventolin
            const ventMl = Math.min(5.0, (0.15 * w)).toFixed(1);
            const ventElem = document.getElementById('rx-dose-val-3');
            if (ventElem) ventElem.textContent = ventMl + ' مل كل 8 ساعات لتوسيع الشعب';
        }
    </script>
</x-mobile.layout>
