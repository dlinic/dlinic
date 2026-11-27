<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.bp_page_title', ['clinic' => $data['clinic_name'] ?? __('mobile.profile.doctor_clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.profile')"
                :title="__('mobile.profile.bp_header_title')"
                :subtitle="__('mobile.profile.bp_header_subtitle')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-start">

            <x-mobile.profile.blood-pressure.latest-reading-card
                :latest="$data['latest'] ?? []"
            />

            <div class="bg-gradient-to-r from-rose-600 via-red-600 to-amber-600 rounded-3xl p-4 text-white shadow-md select-none text-start">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-2xl text-white">emergency</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-black">{{ __('mobile.profile.heart_emergency_title') }}</h4>
                            <p class="text-[10px] text-white/90">{{ __('mobile.profile.heart_emergency_desc') }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="tel:123" class="px-3 py-1.5 rounded-xl bg-white text-rose-700 text-xs font-black shadow-xs flex items-center gap-1 active:scale-95">
                            <span class="material-symbols-outlined text-[16px]">call</span>
                            <span>{{ __('mobile.profile.emergency_123') }}</span>
                        </a>
                        @if(!empty($data['doctor_phone']))
                            <a href="tel:{{ $data['doctor_phone'] }}" class="px-3 py-1.5 rounded-xl bg-white/20 text-white text-xs font-black border border-white/30 flex items-center gap-1 active:scale-95">
                                <span class="material-symbols-outlined text-[16px]">medical_services</span>
                                <span>{{ __('mobile.profile.clinic_doctor') }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2. الرسم البياني الأسبوعي المعتمد للأيام السبعة -->
            <x-mobile.profile.blood-pressure.weekly-chart-card
                :points="$data['chart_points'] ?? []"
                :average="$data['summary_stats']['average_bp'] ?? '—'"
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
                const bpLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.profile'));
                let selectedContext = bpLabels.bp_default_context;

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
                    if (diagBox) diagBox.className = 'p-2.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-between text-[11px]';
                    if (diagTitle) {
                        diagTitle.className = 'font-black text-clinic-text';
                        diagTitle.textContent = bpLabels.bp_diag_record_only;
                    }
                    if (diagSub) {
                        diagSub.className = 'text-[10px] text-clinic-muted font-medium';
                        diagSub.textContent = bpLabels.bp_diag_disclaimer;
                    }
                }

                if (inputSys) inputSys.addEventListener('input', updateLiveDiagnostics);
                if (inputDia) inputDia.addEventListener('input', updateLiveDiagnostics);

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
                    const sys = Number(inputSys?.value);
                    const dia = Number(inputDia?.value);
                    const pulse = inputPulse?.value ? Number(inputPulse.value) : null;
                    if (!sys || !dia) {
                        window.showToast && window.showToast(bpLabels.bp_enter_readings_warning, 'warning');
                        return;
                    }
                    const token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                    fetch('{{ route('mobile.profile.blood-pressure.store') }}', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', ...(token ? {'Authorization': `Bearer ${token}`} : {})},
                        body: JSON.stringify({systolic: sys, diastolic: dia, heart_rate: pulse, context: selectedContext, note: inputNote?.value || ''})
                    }).then(async response => {
                        const result = await response.json();
                        if (!response.ok || !result.success) throw new Error(result.message || bpLabels.bp_save_failed);
                        window.location.reload();
                    }).catch(error => window.showToast && window.showToast(error.message || bpLabels.bp_save_failed, 'error'));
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
