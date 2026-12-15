<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('سجل مرضى العيادة -') }} {{ $data['clinic_name'] ?? __('العيادة') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. رأس الصفحة القياسي -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.doctor-admin.dashboard')"
                :title="__('سجل مرضى العيادة')"
                :subtitle="__('تصفح كافة المرضى المسجلين دون انتظار موعد')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. المحتوى القابل للتمرير -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-12 text-start" id="patients-directory-container">

            <!-- 🌟 2.1 كروت إحصائيات سجل المرضى -->
            <div class="grid grid-cols-4 gap-2 text-center">
                <!-- إجمالي المرضى المسجلين -->
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-emerald-500/20 bg-emerald-500/5 space-y-0.5">
                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold block">{{ __('إجمالي المسجلين') }}</span>
                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-mono block" id="stat-total">{{ $data['stats']['total_registered'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('ملف مريض') }}</span>
                </div>

                <!-- بانتظار أول حجز (بدون مواعيد) -->
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-amber-500/20 bg-amber-500/5 space-y-0.5">
                    <span class="text-[10px] text-amber-600 dark:text-amber-400 font-bold block">{{ __('بانتظار أول حجز') }}</span>
                    <span class="text-sm font-black text-amber-600 dark:text-amber-400 font-mono block" id="stat-no-appt">{{ $data['stats']['no_appointments'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('دون حجز بعد') }}</span>
                </div>

                <!-- مسجلون جدد هذا الأسبوع -->
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-sky-500/20 bg-sky-500/5 space-y-0.5">
                    <span class="text-[10px] text-sky-600 dark:text-sky-400 font-bold block">{{ __('جدد هذا الأسبوع') }}</span>
                    <span class="text-sm font-black text-sky-600 dark:text-sky-400 font-mono block" id="stat-new">{{ $data['stats']['new_this_week'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('آخر 7 أيام') }}</span>
                </div>

                <!-- لديهم مواعيد وحجوزات -->
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border/70 space-y-0.5">
                    <span class="text-[10px] text-clinic-text font-bold block">{{ __('لديهم كشوفات') }}</span>
                    <span class="text-sm font-black text-clinic-text font-mono block" id="stat-with-appt">{{ $data['stats']['with_appointments'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('زيارات سابقة') }}</span>
                </div>
            </div>

            <!-- 🌟 2.2 شريط البحث والفلترة السريعة -->
            <div class="space-y-2">
                <!-- حقل البحث اللحظي -->
                <div class="relative">
                    <input type="text"
                           id="patient-search-input"
                           value="{{ $data['filters']['search'] ?? '' }}"
                           placeholder="{{ __('ابحث باسم المريض، رقم الهاتف، أو الملاحظات...') }}"
                           class="w-full bg-clinic-card text-clinic-text text-xs rounded-2xl py-2.5 pe-9 ps-3 border border-clinic-border/80 focus:border-clinic-primary focus:outline-hidden transition-colors"
                           data-on-input="filterPatientCards()"
                    />
                    <span class="material-symbols-outlined absolute end-3 top-2.5 text-clinic-muted text-[18px]">search</span>
                </div>

                <!-- أزرار الفلترة السريعة -->
                @php
                    $currentFilter = $data['filters']['filter'] ?? 'all';
                @endphp
                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-xs">
                    <a href="{{ route('mobile.doctor-admin.patients', array_merge($data['filters'], ['filter' => 'all'])) }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ $currentFilter === 'all' ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('الكل (') }}{{ $data['stats']['total_registered'] ?? 0 }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.patients', array_merge($data['filters'], ['filter' => 'no_appointments'])) }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ $currentFilter === 'no_appointments' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('بانتظار أول حجز (') }}{{ $data['stats']['no_appointments'] ?? 0 }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.patients', array_merge($data['filters'], ['filter' => 'new_this_week'])) }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ $currentFilter === 'new_this_week' ? 'bg-sky-600 text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('جدد هذا الأسبوع (') }}{{ $data['stats']['new_this_week'] ?? 0 }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.patients', array_merge($data['filters'], ['filter' => 'has_appointments'])) }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ $currentFilter === 'has_appointments' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('لديهم حجوزات (') }}{{ $data['stats']['with_appointments'] ?? 0 }})
                    </a>
                </div>
            </div>

            <!-- 🌟 2.3 قائمة بطاقات سجل المرضى -->
            <div id="patient-cards-list" class="space-y-3">
                @forelse ($data['patients'] as $patient)
                    <div id="patient-card-{{ $patient['id'] }}"
                         data-card-id="{{ $patient['id'] }}"
                         data-search-text="{{ mb_strtolower($patient['name'] . ' ' . $patient['phone'] . ' ' . (is_array($patient['notes'] ?? null) ? implode(' ', $patient['notes']) : ($patient['notes'] ?? ''))) }}"
                         class="patient-directory-card bg-clinic-card rounded-2xl border border-clinic-border/80 p-3.5 space-y-3 shadow-xs hover:border-clinic-primary/40 transition-all text-start">

                        <!-- رأس البطاقة: الأفاتار + الاسم + الشارات -->
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <!-- دائرة الأفاتار أو الحروف الأولى -->
                                <div class="w-10 h-10 rounded-2xl {{ $patient['has_appointments'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20' }} flex items-center justify-center font-black text-sm shrink-0 shadow-2xs">
                                    {{ mb_substr($patient['name'], 0, 2) }}
                                </div>

                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h3 class="text-xs font-black text-clinic-text truncate">{{ $patient['name'] }}</h3>
                                        @if ($patient['is_phone_verified'])
                                            <span class="material-symbols-outlined text-emerald-500 text-[14px]" title="{{ __('رقم موثق') }}">verified</span>
                                        @endif
                                        @if ($patient['is_new_this_week'])
                                            <span class="bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20 text-[9px] font-bold px-1.5 py-0.2 rounded-md">
                                                {{ __('جديد') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 text-[10px] text-clinic-muted font-medium">
                                        <span class="font-mono text-clinic-text font-bold" dir="ltr">{{ $patient['phone'] }}</span>
                                        <span>•</span>
                                        <span>{{ $patient['joined_via'] }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- مؤشر حالة الحجوزات -->
                            <div class="shrink-0 text-left">
                                @if (! $patient['has_appointments'])
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/25 text-[9.5px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>{{ __('لم يحجز بعد') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25 text-[9.5px] font-bold font-mono">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>{{ $patient['total_appointments'] }} {{ __('موعد') }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- تفاصيل إضافية: آخر موعد أو ملاحظة المريض -->
                        <div class="bg-clinic-bg-subtle/70 rounded-xl p-2.5 text-xs space-y-1.5 border border-clinic-border/50">
                            <div class="flex items-center justify-between text-[10.5px]">
                                <span class="text-clinic-muted flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px]">calendar_today</span>
                                    <span>{{ __('تاريخ الانضمام:') }}</span>
                                </span>
                                <span class="font-mono text-clinic-text font-bold">{{ $patient['created_at'] }} ({{ $patient['created_at_human'] }})</span>
                            </div>

                            @if (!empty($patient['last_appointment']))
                                <div class="flex items-center justify-between text-[10.5px] pt-1 border-t border-clinic-border/40">
                                    <span class="text-clinic-muted flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">event_available</span>
                                        <span>{{ __('آخر كشف:') }}</span>
                                    </span>
                                    <span class="text-clinic-text font-bold font-mono">
                                        {{ $patient['last_appointment']['date'] }} ({{ $patient['last_appointment']['status_label'] }})
                                    </span>
                                </div>
                            @else
                                <div class="flex items-center justify-between text-[10.5px] pt-1 border-t border-clinic-border/40 text-amber-600 dark:text-amber-400 font-medium">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]">info</span>
                                        <span>{{ __('مسجل بالعيادة دون حجز كشف حتى الآن.') }}</span>
                                    </span>
                                </div>
                            @endif

                            @if (!empty($patient['notes']))
                                <div class="text-[10px] text-clinic-muted italic pt-0.5 truncate">
                                    {{ __('ملاحظة:') }} {{ is_array($patient['notes']) ? implode(', ', $patient['notes']) : $patient['notes'] }}
                                </div>
                            @endif
                        </div>

                        <!-- أزرار الإجراءات السريعة: اتصال، واتساب، فتح الملف -->
                        <div class="flex items-center justify-between gap-2 pt-1 border-t border-clinic-border/50">
                            <div class="flex items-center gap-1.5">
                                @if (!empty($patient['phone']))
                                    <!-- زر الاتصال الهاتفي -->
                                    <a href="tel:{{ $patient['phone'] }}"
                                       title="{{ __('اتصال هاتفي بالمريض') }}"
                                       class="px-2.5 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold flex items-center gap-1 transition-all active:scale-95">
                                        <span class="material-symbols-outlined text-[14px]">call</span>
                                        <span>{{ __('اتصال') }}</span>
                                    </a>

                                    <!-- زر المراسلة عبر الواتساب -->
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $patient['phone']) }}"
                                       target="_blank"
                                       title="{{ __('مراسلة عبر واتساب') }}"
                                       class="px-2.5 py-1.5 rounded-xl bg-teal-500/10 hover:bg-teal-500/20 text-teal-600 dark:text-teal-400 border border-teal-500/20 text-[11px] font-bold flex items-center gap-1 transition-all active:scale-95">
                                        <span class="material-symbols-outlined text-[14px]">chat</span>
                                        <span>{{ __('واتساب') }}</span>
                                    </a>
                                @endif
                            </div>

                            <!-- زر عرض الملف الطبي الكامل -->
                            <button type="button"
                                    data-on-click="openPatientDetailsModal({{ $patient['id'] }})"
                                    class="px-3 py-1.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black flex items-center gap-1 shadow-xs transition-all active:scale-95 cursor-pointer">
                                <span>{{ __('الملف والتفاصيل') }}</span>
                                <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                            </button>
                        </div>

                    </div>
                @empty
                    <div id="no-patients-state" class="bg-clinic-card rounded-2xl border border-clinic-border p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center mx-auto">
                            <span class="material-symbols-outlined text-2xl">person_off</span>
                        </div>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('لا يوجد مرضى مسجلون مطابقون') }}</h4>
                        <p class="text-[11px] text-clinic-muted max-w-xs mx-auto">
                            {{ __('لم يتم العثور على أي ملفات مرضى مسجلة في هذا النطاق، أو لم يسجل مرضى بعد في هذه العيادة.') }}
                        </p>
                        <a href="{{ route('mobile.doctor-admin.patients') }}" class="inline-flex items-center gap-1 text-xs font-bold text-clinic-primary hover:underline">
                            <span>{{ __('إعادة تعيين الفلاتر') }}</span>
                            <span class="material-symbols-outlined text-sm">refresh</span>
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- رسالة عدم وجود نتائج في البحث اللحظي -->
            <div id="no-search-results-state" class="hidden bg-clinic-card rounded-2xl border border-clinic-border p-8 text-center space-y-2">
                <span class="material-symbols-outlined text-3xl text-clinic-muted">search_off</span>
                <h4 class="text-xs font-black text-clinic-text">{{ __('لا توجد نتائج بحث مطابقة') }}</h4>
                <p class="text-[11px] text-clinic-muted">{{ __('جرب البحث بكلمات أخرى أو برقم هاتف مختلف.') }}</p>
            </div>

        </div>

    </div>

    <!-- 🔹 Modals Slot: Bottom Sheet Modal for Patient Details -->
    <x-slot:modals>
        <div id="patient-details-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[70] opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="patient-details-sheet" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 text-start max-h-[85vh] flex flex-col">
                <!-- مقبض سحب علوي -->
                <div class="w-12 h-1.5 bg-slate-300 dark:bg-slate-700 rounded-full mx-auto -mt-1 mb-1 shrink-0"></div>

                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">person</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text" id="modal-patient-name">{{ __('بيانات المريض') }}</h3>
                            <span class="text-[9.5px] text-clinic-muted font-bold block" id="modal-patient-phone">{{ __('جاري التحميل...') }}</span>
                        </div>
                    </div>
                    <button type="button" data-on-click="closePatientDetailsModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-transform active:scale-90 cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">close</span>
                    </button>
                </div>

                <!-- محتوى المودال القابل للتمرير -->
                <div class="flex-1 overflow-y-auto hide-scrollbar space-y-3.5 text-xs text-clinic-text" id="modal-patient-content">
                    <div class="text-center py-6 text-clinic-muted">
                        <span class="inline-block w-5 h-5 border-2 border-clinic-primary border-t-transparent rounded-full animate-spin"></span>
                        <p class="text-xs mt-2">{{ __('جاري جلب تفاصيل وتاريخ المريض...') }}</p>
                    </div>
                </div>

                <!-- تذييل المودال بأزرار الاتصال والمراسلة -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center gap-2 shrink-0">
                    <a id="modal-call-btn" href="#" class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-95">
                        <span class="material-symbols-outlined text-[16px]">call</span>
                        <span>{{ __('اتصال هاتفي') }}</span>
                    </a>
                    <a id="modal-whatsapp-btn" href="#" target="_blank" class="flex-1 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-black text-xs flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-95">
                        <span class="material-symbols-outlined text-[16px]">chat</span>
                        <span>{{ __('واتساب') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </x-slot:modals>

    <script nonce="{{ $cspNonce ?? '' }}">
        /**
         * Client-side live search filtering across patient directory cards.
         */
        function filterPatientCards() {
            const input = document.getElementById('patient-search-input');
            const filter = (input ? input.value : '').trim().toLowerCase();
            const cards = document.querySelectorAll('.patient-directory-card');
            const noResultsState = document.getElementById('no-search-results-state');
            let visibleCount = 0;

            cards.forEach(card => {
                const text = card.getAttribute('data-search-text') || '';
                if (!filter || text.includes(filter)) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (noResultsState) {
                noResultsState.classList.toggle('hidden', visibleCount > 0 || cards.length === 0);
            }
        }

        /**
         * Open patient details bottom sheet modal via AJAX.
         */
        async function openPatientDetailsModal(patientId) {
            const modal = document.getElementById('patient-details-modal');
            const sheet = document.getElementById('patient-details-sheet');
            const content = document.getElementById('modal-patient-content');
            const nameEl = document.getElementById('modal-patient-name');
            const phoneEl = document.getElementById('modal-patient-phone');
            const callBtn = document.getElementById('modal-call-btn');
            const waBtn = document.getElementById('modal-whatsapp-btn');

            if (!modal || !sheet) return;

            // Show sheet with transition
            modal.classList.remove('opacity-0', 'pointer-events-none');
            sheet.classList.remove('translate-y-full');

            content.innerHTML = `
                <div class="text-center py-6 text-clinic-muted">
                    <span class="inline-block w-5 h-5 border-2 border-clinic-primary border-t-transparent rounded-full animate-spin"></span>
                    <p class="text-xs mt-2">${ {{ \Illuminate\Support\Js::from(__('جاري جلب تفاصيل وتاريخ المريض...')) }} }</p>
                </div>
            `;

            try {
                const res = await fetch(`/mobile/doctor-admin/patients/${patientId}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const json = await res.json();

                if (!json.success || !json.data) {
                    throw new Error(json.message || {{ \Illuminate\Support\Js::from(__('تعذر تحميل بيانات المريض.')) }});
                }

                // Patients write their own name and notes: every text is escaped before it goes into HTML.
                const ptEsc = (value) => String(value ?? '').replace(/[&<>"'`]/g, (ch) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;", "`": "&#96;" }[ch]));
                const patient = json.data.patient || {};
                const stats = json.data.statistics || {};
                const appts = (json.data.appointments || []).map((a) => Object.fromEntries(Object.entries(a || {}).map(([k, v]) => [k, typeof v === 'string' ? ptEsc(v) : v])));

                nameEl.textContent = patient.name || {{ \Illuminate\Support\Js::from(__('مريض بالعيادة')) }};
                phoneEl.textContent = (patient.phone || '') + (patient.email ? ' • ' + patient.email : '');

                if (callBtn) callBtn.href = patient.phone ? `tel:${String(patient.phone).replace(/[^0-9+]/g, '')}` : '#';
                if (waBtn) {
                    const cleanPhone = (patient.phone || '').replace(/[^0-9]/g, '');
                    waBtn.href = cleanPhone ? `https://wa.me/${cleanPhone}` : '#';
                }

                let apptsHtml = '';
                if (appts.length > 0) {
                    apptsHtml = appts.map(a => `
                        <div class="p-2.5 rounded-xl bg-clinic-card border border-clinic-border/60 flex items-center justify-between text-[11px]">
                            <div>
                                <span class="font-bold text-clinic-text block">${a.appointment_date || {{ \Illuminate\Support\Js::from(__('موعد سابق')) }}} ${a.start_time ? '• ' + a.start_time : ''}</span>
                                <span class="text-[9.5px] text-clinic-muted block font-mono">${ {{ \Illuminate\Support\Js::from(__('كود الحجز: #')) }} }${a.booking_code || a.id}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold ${a.status === 'completed' ? 'bg-emerald-500/15 text-emerald-600' : (a.status === 'confirmed' ? 'bg-sky-500/15 text-sky-600' : 'bg-amber-500/15 text-amber-600')}">
                                ${a.status_label || a.status}
                            </span>
                        </div>
                    `).join('');
                } else {
                    apptsHtml = `
                        <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-center text-amber-700 dark:text-amber-400 text-xs">
                            ${ {{ \Illuminate\Support\Js::from(__('لم يقم المريض بحجز أي مواعيد في هذه العيادة حتى الآن.')) }} }
                        </div>
                    `;
                }

                content.innerHTML = `
                    <div class="space-y-3">
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/50">
                                <span class="text-[9.5px] text-clinic-muted block">${ {{ \Illuminate\Support\Js::from(__('إجمالي الكشوفات')) }} }</span>
                                <span class="text-xs font-black text-clinic-text font-mono">${Number(stats.total_appointments) || 0}</span>
                            </div>
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/50">
                                <span class="text-[9.5px] text-clinic-muted block">${ {{ \Illuminate\Support\Js::from(__('كشوفات مكتملة')) }} }</span>
                                <span class="text-xs font-black text-emerald-600 font-mono">${Number(stats.completed_visits_count) || 0}</span>
                            </div>
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/50">
                                <span class="text-[9.5px] text-clinic-muted block">${ {{ \Illuminate\Support\Js::from(__('مواعيد قادمة')) }} }</span>
                                <span class="text-xs font-black text-sky-600 font-mono">${Number(stats.upcoming_appointments_count) || 0}</span>
                            </div>
                        </div>

                        ${patient.notes ? `
                            <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/50 text-[11px]">
                                <span class="font-bold text-clinic-text block mb-0.5">${ {{ \Illuminate\Support\Js::from(__('ملاحظات العيادة التشغيلية:')) }} }</span>
                                <p class="text-clinic-muted">${ptEsc(patient.notes)}</p>
                            </div>
                        ` : ''}

                        <div class="space-y-1.5 pt-1">
                            <h4 class="text-xs font-black text-clinic-text">${ {{ \Illuminate\Support\Js::from(__('سجل المواعيد والزيارات')) }} }</h4>
                            <div class="space-y-1.5 max-h-48 overflow-y-auto hide-scrollbar">
                                ${apptsHtml}
                            </div>
                        </div>

                        <div class="pt-2">
                            <a href="/mobile/doctor-admin/calendar" class="w-full bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white rounded-xl py-2 px-3 text-xs font-black flex items-center justify-center gap-1.5 shadow-xs hover:shadow-sm transition-all active:scale-[0.98]">
                                <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('حجز موعد كشف جديد في التقويم')) }} }</span>
                            </a>
                        </div>
                    </div>
                `;

            } catch (err) {
                content.innerHTML = `
                    <div class="text-center py-6 text-rose-500 space-y-1">
                        <span class="material-symbols-outlined text-2xl">error</span>
                        <p class="text-xs font-bold">${String(err.message || '').replace(/[&<>"'`]/g, '') || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء تحميل بيانات المريض.')) }}}</p>
                    </div>
                `;
            }
        }

        function closePatientDetailsModal() {
            const modal = document.getElementById('patient-details-modal');
            const sheet = document.getElementById('patient-details-sheet');
            if (modal && sheet) {
                modal.classList.add('opacity-0', 'pointer-events-none');
                sheet.classList.add('translate-y-full');
            }
        }
    </script>
</x-mobile.layout>
