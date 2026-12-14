<x-mobile.layout :activeTab="'video-calls'">
    <x-slot:title>{{ __('استشارات الفيديو الطبية (Telehealth) | لوحة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" data-api-endpoint="/api/v1/video-calls" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 Top Header -->
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/doctor-admin/dashboard"
            :title="__('مكالمات الفيديو الطبية')"
            :subtitle="__('مواعيد اليوم ومناظرة الحالات أونلاين')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 Main Telehealth Container -->
        <div class="p-4 space-y-4 pb-28 text-start">

            <!-- 🌟 1. كارت غرفة الكشف المرئي (Mesh Gradient Section 2 Flagship Style) -->
            <div class="mesh-gradient text-white rounded-3xl p-4 sm:p-5 shadow-lg border border-white/15 space-y-3 relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

                <div class="relative z-10 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                            <h3 class="text-xs font-black">{{ __('غرفة الاستشارات المرئية') }}</h3>
                        </div>
                        <span class="text-[9.5px] font-mono font-bold bg-white/15 px-2.5 py-0.5 rounded-full border border-white/20 shrink-0">
                            {{ __('WebRTC • مشفر طبياً') }}
                        </span>
                    </div>

                    <p class="text-[10.5px] text-white/90 font-medium leading-relaxed">
                        {{ __('يتم الربط التلقائي بالصوت والصورة عالي الدقة مع') }} {{ !empty($data['is_pediatric']) ? __('أولياء الأمور') : __('المرضى والمراجعين') }} {{ __('عند حلول موعد الاستشارة.') }}
                    </p>

                    <!-- شريط فحص وتأكيد حالة الأجهزة السريعة -->
                    <div class="pt-2 border-t border-white/15 flex items-center justify-between text-[10.5px] text-white/95 gap-2">
                        <span class="flex items-center gap-1.5 font-bold">
                            <span class="material-symbols-outlined text-[16px] text-emerald-300">videocam</span>
                            <span>{{ __('الكاميرا والمايك: جاهزون للاتصال') }}</span>
                        </span>
                        <a href="{{ route('mobile.doctor-admin.telehealth.pre-call-check') }}" class="bg-white/20 hover:bg-white/30 text-white text-[10.5px] font-bold px-3 py-1.5 rounded-xl transition-all active:scale-95 border border-white/25 flex items-center gap-1 shrink-0 shadow-2xs">
                            <span>{{ __('فحص المعدات') }}</span>
                            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 🌟 2. قائمة مواعيد الفيديو المؤكدة اليوم -->
            <div class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('مكالمات اليوم المؤكدة') }}</h4>
                        <span class="w-5 h-5 rounded-full bg-clinic-primary/10 text-clinic-primary text-[10px] font-mono font-bold flex items-center justify-center">
                            {{ count($data['calls']) }}
                        </span>
                    </div>

                    <span class="inline-flex items-center gap-1 text-[10px] text-clinic-primary font-bold bg-clinic-primary/10 px-2 py-0.5 rounded-lg border border-clinic-primary/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary animate-pulse"></span>
                        <span>{{ count($data['calls']) }} {{ __('مرضى بانتظار الاتصال') }}</span>
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse ($data['calls'] as $index => $call)
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3 hover:border-clinic-primary/40 transition-all text-start">
                            <!-- رأس الكارت: الأفاتار، الاسم الكامل، السن، والحالة -->
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center font-black text-sm shrink-0 shadow-2xs">
                                        <span class="material-symbols-outlined text-[22px]">person</span>
                                    </div>
                                    <div class="min-w-0">
                                        <h5 class="text-xs sm:text-sm font-black text-clinic-text truncate">{{ $call['patient_name'] }}</h5>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[9.5px] font-mono font-bold text-clinic-primary bg-clinic-primary/10 border border-clinic-primary/20 px-1.5 py-0.2 rounded-md shrink-0">
                                                {{ $call['patient_age'] }}
                                            </span>
                                            <p class="text-[10px] text-clinic-muted font-bold truncate">{{ $call['reason'] }}</p>
                                        </div>
                                    </div>
                                </div>

                                @if (!empty($call['time_over']))
                                <span class="inline-flex items-center gap-1.5 text-[9.5px] font-black px-2.5 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-muted"></span>
                                @else
                                <span class="inline-flex items-center gap-1.5 text-[9.5px] font-black px-2.5 py-1 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0 shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                @endif
                                    <span>{{ $call['status_label'] }}</span>
                                </span>
                            </div>

                            <!-- تفاصيل التوقيت والمدة المحددة -->
                            <div class="bg-clinic-bg-subtle/80 rounded-2xl p-2.5 px-3 border border-clinic-border/50 flex items-center justify-between text-xs">
                                <div class="flex items-center gap-1.5 text-clinic-primary font-bold">
                                    <span class="material-symbols-outlined text-[15px]">schedule</span>
                                    <span>{{ __('الموعد:') }} <strong class="font-mono text-clinic-text font-black">{{ $call['time'] }}</strong></span>
                                    <span class="text-[9.5px] text-clinic-muted font-normal">({{ $index === 0 ? __('الموعد القادم') : __('لاحقاً') }})</span>
                                </div>

                                <div class="flex items-center gap-1 text-[10.5px] text-clinic-muted font-mono font-bold">
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary">timelapse</span>
                                    <span>{{ $call['duration'] }}</span>
                                </div>
                            </div>

                            <!-- أزرار الإجراء السريع: زر الجريديانت الرئيسي المعتمد + زر واتساب السريع -->
                            <div class="pt-0.5 flex items-center gap-2">
                                @if (!empty($call['time_over']))
                                <div class="flex-1 bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl border border-clinic-border flex items-center justify-center gap-2">
                                    <span class="material-symbols-outlined text-[19px]">event_busy</span>
                                    <span>{{ __('انتهى وقت الاستشارة') }}</span>
                                </div>
                                @else
                                <a href="{{ $call['call_url'] }}" class="flex-1 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                                    <span class="material-symbols-outlined text-[19px]">videocam</span>
                                    <span>{{ __('دخول الكشف وبدء الاتصال المرئي') }}</span>
                                </a>
                                @endif

                                <a href="https://wa.me/2{{ $call['phone'] }}?text={{ urlencode(__('السلام عليكم، معكم ') . ($data['doctor_name'] ?? __('طبيب العيادة')) . __('. جاهزون لبدء استشارة الفيديو الطبية.')) }}" target="_blank" class="w-11 h-11 rounded-2xl bg-emerald-500/10 hover:bg-emerald-500 text-emerald-600 hover:text-white border border-emerald-500/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0 cursor-pointer" title="{{ __('تذكير المريض بالواتساب') }}">
                                    <span class="material-symbols-outlined text-[19px]">chat</span>
                                </a>
                            </div>

                            <!-- 🌟 زر إصدار توصية أو روشتة إلكترونية مباشرة عقب الكشف -->
                            <div class="pt-0.5">
                                @if (!empty($call['has_prescription']))
                                    <button type="button"
                                            id="btn-prescribe-call-{{ $call['id'] }}"
                                            onclick="window.openPrescriptionModal({{ json_encode($call) }})"
                                            class="w-full bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-black py-2.5 px-3 rounded-2xl flex items-center justify-center gap-1.5 transition-all cursor-pointer active:scale-[0.98]">
                                        <span class="material-symbols-outlined text-[17px]">verified</span>
                                        <span>{{ __('تم إصدار الروشتة والتوصية (معاينة أو تعديل)') }}</span>
                                    </button>
                                @else
                                    <button type="button"
                                            id="btn-prescribe-call-{{ $call['id'] }}"
                                            onclick="window.openPrescriptionModal({{ json_encode($call) }})"
                                            class="w-full bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/30 text-xs font-black py-2.5 px-3 rounded-2xl flex items-center justify-center gap-1.5 transition-all cursor-pointer active:scale-[0.98] shadow-2xs">
                                        <span class="material-symbols-outlined text-[17px]">note_alt</span>
                                        <span>{{ __('إصدار توصية أو روشتة إلكترونية') }}</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="bg-clinic-card rounded-3xl p-8 border border-clinic-border text-center space-y-3">
                            <span class="w-14 h-14 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                                <span class="material-symbols-outlined text-[28px]">videocam_off</span>
                            </span>
                            <div class="space-y-1">
                                <h5 class="text-xs font-black text-clinic-text">{{ __('لا توجد مكالمات فيديو مجدولة لليوم') }}</h5>
                                <p class="text-[10px] text-clinic-muted">{{ __('سيتم إشعارك فور قيام أي مريض بحجز موعد استشارة أونلاين') }}</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- 🔹 نافذة إصدار الروشتة والتوصية الطبية السفلية -->
    <x-mobile.doctor-admin.consultation-prescription-modal :data="$data" />

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalWrapper = document.getElementById('consultation-prescription-modal-wrapper');
        const modalBackdrop = document.getElementById('prescription-modal-backdrop');
        const modalSheet = document.getElementById('prescription-modal-sheet');
        const form = document.getElementById('consultation-prescription-form');
        const medsContainer = document.getElementById('rx-medications-container');
        const btnSubmit = document.getElementById('btn-submit-prescription');
        const btnSubmitText = document.getElementById('btn-submit-rx-text');

        let activeCallId = null;

        window.openPrescriptionModal = function (call) {
            if (!call || !modalWrapper) return;
            activeCallId = call.id;

            form.action = `/mobile/doctor-admin/video-calls/${call.id}/prescription`;

            document.getElementById('rx-patient-name').textContent = call.patient_name || {{ \Illuminate\Support\Js::from(__('مريض')) }};
            document.getElementById('rx-patient-age').textContent = (call.patient_age || '') + (call.phone ? ' • ' + call.phone : '');
            document.getElementById('rx-call-time').textContent = {{ \Illuminate\Support\Js::from(__('موعد الكشف: ')) }} + (call.time || {{ \Illuminate\Support\Js::from(__('اليوم')) }});
            document.getElementById('rx_title').value = call.reason ? ({{ \Illuminate\Support\Js::from(__('استشارة فيديو - ')) }} + call.reason) : ({{ \Illuminate\Support\Js::from(__('استشارة فيديو - ')) }} + (call.patient_name || ''));

            medsContainer.innerHTML = '';
            window.addMedicationRow('', '');

            const fileInput = document.getElementById('rx_file');
            if (fileInput) fileInput.value = '';
            const fileLabel = document.getElementById('rx_file_label');
            if (fileLabel) fileLabel.textContent = {{ \Illuminate\Support\Js::from(__('اضغط لاختيار صورة أو ملف PDF')) }};

            const refillCheck = document.getElementById('rx_is_refillable');
            if (refillCheck) {
                refillCheck.checked = false;
                window.toggleRefillsSection(false);
            }

            modalWrapper.classList.remove('hidden');
            requestAnimationFrame(() => {
                modalBackdrop.classList.remove('opacity-0');
                modalSheet.classList.remove('translate-y-full');
            });
        };

        window.closePrescriptionModal = function () {
            if (!modalWrapper) return;
            modalBackdrop.classList.add('opacity-0');
            modalSheet.classList.add('translate-y-full');
            setTimeout(() => {
                modalWrapper.classList.add('hidden');
            }, 300);
        };

        window.addMedicationRow = function (name = '', dose = '') {
            const index = medsContainer.children.length;
            const row = document.createElement('div');
            row.className = 'bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/60 space-y-2';
            row.innerHTML = `
                <div class="flex items-center justify-between text-[10px]">
                    <span class="font-mono font-bold text-clinic-primary bg-clinic-card px-2 py-0.5 rounded-md border border-clinic-border">${ {{ \Illuminate\Support\Js::from(__('صنف #')) }} }${index + 1}</span>
                    <button type="button" onclick="this.closest('.bg-clinic-bg-subtle\\\/80').remove()" class="text-rose-500 hover:text-rose-700 flex items-center gap-0.5 font-bold cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">delete</span>
                        <span>${ {{ \Illuminate\Support\Js::from(__('حذف')) }} }</span>
                    </button>
                </div>
                <div class="space-y-1.5">
                    <input type="text" name="medications[${index}][name]" value="${name}" required placeholder="${ {{ \Illuminate\Support\Js::from(__('اسم الدواء التجاري أو العلمي (مثال: أوجمنتين 1 جم)')) }} }" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                    <input type="text" name="medications[${index}][dose]" value="${dose}" placeholder="${ {{ \Illuminate\Support\Js::from(__('الجرعة والتعليمات (مثال: قرص كل 12 ساعة بعد الأكل)')) }} }" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                </div>
            `;
            medsContainer.appendChild(row);
        };

        window.toggleRefillsSection = function (checked) {
            const section = document.getElementById('rx-refills-options');
            if (!section) return;
            if (checked) {
                section.classList.remove('hidden');
            } else {
                section.classList.add('hidden');
            }
        };

        window.handleRxFileChange = function (input) {
            const label = document.getElementById('rx_file_label');
            if (input.files && input.files[0]) {
                label.textContent = input.files[0].name;
            } else {
                label.textContent = {{ \Illuminate\Support\Js::from(__('اضغط لاختيار صورة أو ملف PDF')) }};
            }
        };

        window.handlePrescriptionSubmit = async function (e) {
            e.preventDefault();
            if (!form) return;

            btnSubmit.disabled = true;
            btnSubmitText.textContent = {{ \Illuminate\Support\Js::from(__('جاري التوثيق والإرسال...')) }};

            const formData = new FormData(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const res = await response.json();
                if (response.ok && res.success) {
                    const cardBtn = document.getElementById(`btn-prescribe-call-${activeCallId}`);
                    if (cardBtn) {
                        cardBtn.className = 'w-full bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-xs font-black py-2.5 px-3 rounded-2xl flex items-center justify-center gap-1.5 transition-all cursor-pointer';
                        cardBtn.innerHTML = `
                            <span class="material-symbols-outlined text-[17px]">verified</span>
                            <span>${ {{ \Illuminate\Support\Js::from(__('تم إصدار الروشتة والتوصية (معاينة أو تعديل)')) }} }</span>
                        `;
                    }
                    window.closePrescriptionModal();
                    window.appAlert(res.message || {{ \Illuminate\Support\Js::from(__('تم إصدار الروشتة والتوصية الطبية بنجاح وإرسالها لملف المريض.')) }});
                } else {
                    window.appAlert(res.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ الروشتة. يرجى التحقق من المدخلات.')) }});
                }
            } catch (err) {
                window.appAlert({{ \Illuminate\Support\Js::from(__('تعذر إرسال الروشتة. تحقق من اتصالك وحاول مرة أخرى.')) }});
            } finally {
                btnSubmit.disabled = false;
                btnSubmitText.textContent = {{ \Illuminate\Support\Js::from(__('اعتماد وإصدار الروشتة للمريض')) }};
            }
        };

        const urlParams = new URLSearchParams(window.location.search);
        const targetCallId = urlParams.get('prescribe_call_id') || urlParams.get('post_call');
        if (targetCallId) {
            const calls = @json($data['calls'] ?? []);
            const targetCall = calls.find(c => String(c.id) === String(targetCallId));
            if (targetCall) {
                window.openPrescriptionModal(targetCall);
            }
        }
    });
    </script>
</x-mobile.layout>
