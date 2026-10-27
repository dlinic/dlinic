<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>متابعة المؤشرات الحيوية - {{ $data['clinic_name'] ?? 'مجمع الأمل الطبي للأطفال' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.profile')"
                title="متابعة ضغط الدم"
                subtitle="سجل القياسات الحيوية والنبض"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Scrollable Body Content -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">

            <!-- 1. بطاقة آخر قياس مسجل مع أزرار الإجراء السريعة -->
            <x-mobile.profile.blood-pressure.latest-reading-card
                :latest="$data['latest'] ?? []"
            />

            <!-- 2. الرسم البياني الأسبوعي المعتمد للأيام السبعة -->
            <x-mobile.profile.blood-pressure.weekly-chart-card
                :points="$data['chart_points'] ?? []"
                :average="$data['summary_stats']['average_bp'] ?? '121/80'"
            />

            <!-- 3. سجل القياسات المسجلة مع فلاتر التصفية -->
            <x-mobile.profile.blood-pressure.history-card
                :history="$data['history'] ?? []"
            />

        </div>
    </div>

    <!-- 🔹 3. المودالات التفاعلية داخل فريم الهاتف (Bottom Sheet Modals) -->
    <x-slot:modals>
        <x-mobile.profile.blood-pressure.log-reading-modal/>
        <x-mobile.profile.blood-pressure.doctor-advice-modal :advice="$data['doctor_advice'] ?? []"/>
    </x-slot:modals>

    @push('scripts')
        <script data-page-script>
            (function () {
                // 🌟 1. التحكم بمودال تسجيل القياس الجديد
                const logModal = document.getElementById('bp-log-modal');
                const inputSys = document.getElementById('bp-input-sys');
                const inputDia = document.getElementById('bp-input-dia');
                const inputPulse = document.getElementById('bp-input-pulse');
                const inputNote = document.getElementById('bp-input-note');
                const diagBox = document.getElementById('bp-live-diagnostics');
                const diagTitle = document.getElementById('bp-diag-title');
                const diagSub = document.getElementById('bp-diag-sub');
                const contextChips = document.querySelectorAll('.bp-context-chip');
                let selectedContext = 'بعد الاستيقاظ صباحاً';

                window.openLogReadingModal = function () {
                    if (logModal) logModal.classList.remove('hidden');
                };

                window.closeLogReadingModal = function () {
                    if (logModal) logModal.classList.add('hidden');
                };

                // زيادة أو إنقاص القيمة عبر أزرار التحكم (+ / -)
                window.stepBpValue = function (inputId, step) {
                    const el = document.getElementById(inputId);
                    if (!el) return;
                    let val = (parseInt(el.value) || 0) + step;
                    const min = parseInt(el.min) || 30;
                    const max = parseInt(el.max) || 250;
                    if (val < min) val = min;
                    if (val > max) val = max;
                    el.value = val;
                    updateLiveDiagnostics();
                };

                // حساب التشخيص اللحظي أثناء الكتابة
                function updateLiveDiagnostics() {
                    const sys = parseInt(inputSys?.value) || 120;
                    const dia = parseInt(inputDia?.value) || 80;

                    if (sys >= 140 || dia >= 90) {
                        if (diagBox) diagBox.className = 'p-2.5 rounded-2xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-between text-[11px]';
                        if (diagTitle) {
                            diagTitle.className = 'font-black text-rose-600 dark:text-rose-400';
                            diagTitle.textContent = 'ارتفاع مرحلة 2 (مرتفع)';
                        }
                        if (diagSub) {
                            diagSub.className = 'text-[10px] text-rose-600 dark:text-rose-400 font-bold';
                            diagSub.textContent = 'يتطلب الراحة ومراجعة الطبيب';
                        }
                    } else if (sys >= 130 || dia >= 80) {
                        if (diagBox) diagBox.className = 'p-2.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-between text-[11px]';
                        if (diagTitle) {
                            diagTitle.className = 'font-black text-amber-600 dark:text-amber-400';
                            diagTitle.textContent = 'ما قبل الارتفاع / مرحلة 1';
                        }
                        if (diagSub) {
                            diagSub.className = 'text-[10px] text-amber-600 dark:text-amber-400 font-bold';
                            diagSub.textContent = 'مقبول مع مراقبة الملح';
                        }
                    } else {
                        if (diagBox) diagBox.className = 'p-2.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-between text-[11px]';
                        if (diagTitle) {
                            diagTitle.className = 'font-black text-emerald-600 dark:text-emerald-400';
                            diagTitle.textContent = 'قراءة طبيعية ومثالية';
                        }
                        if (diagSub) {
                            diagSub.className = 'text-[10px] text-emerald-600 dark:text-emerald-400 font-bold';
                            diagSub.textContent = 'ضمن المعدل الموصى به';
                        }
                    }
                }

                if (inputSys) inputSys.addEventListener('input', updateLiveDiagnostics);
                if (inputDia) inputDia.addEventListener('input', updateLiveDiagnostics);

                // اختيار سياق القياس
                contextChips.forEach(chip => {
                    chip.addEventListener('click', function () {
                        contextChips.forEach(c => {
                            c.classList.remove('bg-clinic-primary', 'text-white', 'shadow-2xs');
                            c.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                        });
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-2xs');
                        selectedContext = this.getAttribute('data-context');
                    });
                });

                window.submitNewBloodPressureReading = function () {
                    const sys = inputSys ? inputSys.value : 120;
                    const dia = inputDia ? inputDia.value : 80;
                    const pulse = inputPulse ? inputPulse.value : 74;

                    window.closeLogReadingModal();
                    alert('تم تسجيل القياس بنجاح: ' + sys + '/' + dia + ' mmHg بنبض ' + pulse + ' bpm بملفك الطبي!');
                };

                // 🌟 2. التحكم بمودال إرشادات الطبيب
                const adviceModal = document.getElementById('doctor-advice-modal');
                window.openDoctorAdviceModal = function () {
                    if (adviceModal) adviceModal.classList.remove('hidden');
                };
                window.closeDoctorAdviceModal = function () {
                    if (adviceModal) adviceModal.classList.add('hidden');
                };

                // 🌟 3. فلترة سجل القياسات
                function initBpFilters() {
                    const root = document.getElementById('mobile-main-viewport') || document;
                    const filterBtns = root.querySelectorAll('.bp-filter-btn');
                    const historyItems = root.querySelectorAll('.bp-history-item');

                    if (!filterBtns.length) return;

                    filterBtns.forEach(btn => {
                        btn.onclick = function () {
                            const filter = this.getAttribute('data-filter');

                            filterBtns.forEach(b => {
                                b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-2xs');
                                b.classList.add('bg-clinic-card', 'text-clinic-muted', 'border', 'border-clinic-border');
                            });
                            this.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border', 'border-clinic-border');
                            this.classList.add('bg-clinic-primary', 'text-white', 'shadow-2xs');

                            historyItems.forEach(item => {
                                const cat = item.getAttribute('data-category');
                                if (filter === 'all' || cat === filter) {
                                    item.classList.remove('hidden');
                                } else {
                                    item.classList.add('hidden');
                                }
                            });
                        };
                    });
                }

                initBpFilters();
                document.addEventListener('mobile:navigated', initBpFilters);

                // إغلاق بزر Escape
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        window.closeLogReadingModal();
                        window.closeDoctorAdviceModal();
                    }
                });
            })();
        </script>
    @endpush
</x-mobile.layout>
