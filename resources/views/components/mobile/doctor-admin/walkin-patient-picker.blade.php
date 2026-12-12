@props(['prefix'])
{{--
    Walk-in patient picker: reception searches the clinic's registered patients (name or phone) and picks one.
    The name/phone fields (the slot) are only for a new patient or someone without the app.
    The form script reads the choice with walkinPickedPatient('{{ $prefix }}') and resets it with walkinPickerReset('{{ $prefix }}').
--}}
<div id="{{ $prefix }}-picker" data-walkin-picker="{{ $prefix }}" class="space-y-2">
    {{-- 1) Search a registered patient --}}
    <div id="{{ $prefix }}-search-box" class="space-y-1.5">
        <label for="{{ $prefix }}-search" class="text-[11px] font-bold text-clinic-text block">{{ __('ابحث عن مريض مسجل بالعيادة') }}</label>
        <div class="relative">
                        <input type="text" inputmode="search" enterkeyhint="search" id="{{ $prefix }}-search" autocomplete="off" oninput="walkinPickerSearch('{{ $prefix }}', this.value)" placeholder="{{ __('اكتب اسم المريض أو رقم هاتفه') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl pr-9 pl-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px] pointer-events-none">search</span>
        </div>
        <div id="{{ $prefix }}-results" class="space-y-1.5 max-h-56 overflow-y-auto hide-scrollbar" role="listbox" aria-label="{{ __('نتائج البحث عن المرضى') }}"></div>
        <button type="button" onclick="walkinPickerNewPatient('{{ $prefix }}')" class="w-full flex items-center justify-center gap-1.5 text-[11px] font-black text-clinic-primary bg-clinic-primary/10 border border-dashed border-clinic-primary/30 rounded-xl py-2 active:scale-[0.98] transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">person_add</span>
            <span>{{ __('مريض جديد أو ليس لديه التطبيق') }}</span>
        </button>
    </div>

    {{-- 2) The picked patient --}}
    <div id="{{ $prefix }}-picked" class="hidden items-center justify-between gap-2 bg-clinic-primary/10 border border-clinic-primary/30 rounded-xl px-3 py-2.5">
        <div class="flex items-center gap-2 min-w-0">
            <span class="material-symbols-outlined text-[20px] text-clinic-primary shrink-0">how_to_reg</span>
            <div class="min-w-0">
                <p id="{{ $prefix }}-picked-name" class="text-xs font-black text-clinic-text truncate"></p>
                <p id="{{ $prefix }}-picked-meta" class="text-[10px] font-bold text-clinic-muted truncate dir-ltr text-start"></p>
            </div>
        </div>
        <button type="button" onclick="walkinPickerReset('{{ $prefix }}', true)" class="shrink-0 text-[10px] font-black text-clinic-primary px-2 py-1 rounded-lg bg-clinic-card border border-clinic-border cursor-pointer">{{ __('تغيير') }}</button>
    </div>

    {{-- 3) New patient / no app: the form's own name and phone fields --}}
    <div id="{{ $prefix }}-manual" class="hidden space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-black text-clinic-text">{{ __('بيانات مريض جديد') }}</span>
            <button type="button" onclick="walkinPickerReset('{{ $prefix }}', true)" class="text-[10px] font-black text-clinic-primary cursor-pointer">{{ __('اختيار مريض مسجل') }}</button>
        </div>
        {{ $slot }}
        {{-- Filled when the typed number already has patients in this clinic (one phone, several patients). --}}
        <div id="{{ $prefix }}-phone-matches" class="hidden space-y-1.5 bg-amber-500/10 border border-amber-500/30 rounded-xl p-2.5"></div>
    </div>
</div>

@once
    <script>
        (function () {
            const state = {};
            const forceNew = {};
            const timers = {};
            const texts = {
                searching: {{ \Illuminate\Support\Js::from(__('جارٍ البحث...')) }},
                none: {{ \Illuminate\Support\Js::from(__('لا يوجد مريض مسجل بهذا الاسم أو الرقم. سجّله كمريض جديد.')) }},
                failed: {{ \Illuminate\Support\Js::from(__('تعذر البحث الآن، حاول مرة أخرى.')) }},
                hasApp: {{ \Illuminate\Support\Js::from(__('لديه التطبيق')) }},
                phoneTaken: {{ \Illuminate\Support\Js::from(__('هذا الرقم مسجل عليه بالفعل. هل هو نفس المريض؟')) }},
                addNew: {{ \Illuminate\Support\Js::from(__('لا، أضف مريضاً جديداً بنفس الرقم')) }},
                years: {{ \Illuminate\Support\Js::from(__(' سنة')) }},
            };
            const el = (prefix, part) => document.getElementById(`${prefix}-${part}`);
            const show = (node, on, display = 'block') => {
                if (!node) return;
                node.classList.toggle('hidden', !on);
                if (display === 'flex') node.classList.toggle('flex', on);
            };
            const message = (prefix, text) => {
                const box = el(prefix, 'results');
                if (!box) return;
                box.innerHTML = '';
                if (!text) return;
                const p = document.createElement('p');
                p.className = 'text-[10.5px] font-bold text-clinic-muted text-center py-2';
                p.textContent = text;
                box.appendChild(p);
            };

            window.walkinPickedPatient = (prefix) => state[prefix] || null;

            window.walkinPickerIsNew = (prefix) => !el(prefix, 'manual')?.classList.contains('hidden');

            window.walkinPickerForceNew = (prefix) => !!forceNew[prefix];

            window.walkinPickerReset = (prefix, focusSearch = false) => {
                state[prefix] = null;
                forceNew[prefix] = false;
                hidePhoneMatches(prefix);
                show(el(prefix, 'picked'), false, 'flex');
                show(el(prefix, 'manual'), false);
                show(el(prefix, 'search-box'), true);
                const input = el(prefix, 'search');
                if (input) input.value = '';
                message(prefix, '');
                if (focusSearch && input) input.focus();
            };

            window.walkinPickerNewPatient = (prefix) => {
                state[prefix] = null;
                forceNew[prefix] = false;
                hidePhoneMatches(prefix);
                show(el(prefix, 'search-box'), false);
                show(el(prefix, 'picked'), false, 'flex');
                show(el(prefix, 'manual'), true);
                // Carry a typed phone number or name over to the new-patient fields.
                const typed = (el(prefix, 'search')?.value || '').trim();
                const manual = el(prefix, 'manual');
                if (typed && manual) {
                    const target = /^[0-9+\s]+$/.test(typed)
                        ? manual.querySelector('input[type="tel"]')
                        : manual.querySelector('input[type="text"]');
                    if (target && !target.value) target.value = typed;
                }
            };

            const hidePhoneMatches = (prefix) => {
                const box = el(prefix, 'phone-matches');
                if (!box) return;
                box.innerHTML = '';
                box.classList.add('hidden');
            };

            const patientRow = (p) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full flex items-center justify-between gap-2 text-start bg-clinic-card hover:bg-clinic-primary/10 border border-clinic-border rounded-xl px-3 py-2 transition-all active:scale-[0.99] cursor-pointer';
                const info = document.createElement('span');
                info.className = 'min-w-0';
                const name = document.createElement('span');
                name.className = 'block text-xs font-black text-clinic-text truncate';
                name.textContent = p.name;
                const meta = document.createElement('span');
                meta.className = 'block text-[10px] font-bold text-clinic-muted truncate dir-ltr text-start';
                meta.textContent = [p.phone, p.age ? `${p.age}${texts.years}` : ''].filter(Boolean).join(' • ');
                info.append(name, meta);
                btn.appendChild(info);
                if (p.has_app) {
                    const badge = document.createElement('span');
                    badge.className = 'shrink-0 text-[9px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 border border-emerald-500/25 rounded-md px-1.5 py-0.5';
                    badge.textContent = texts.hasApp;
                    btn.appendChild(badge);
                }
                return btn;
            };

            /**
             * The server answered that this number already has patients here: reception picks one of
             * them or adds a new patient on the same number; either way the form is sent again.
             */
            window.walkinPickerShowPhoneMatches = (prefix, patients, resubmit) => {
                const box = el(prefix, 'phone-matches');
                if (!box) return;
                box.innerHTML = '';
                const title = document.createElement('p');
                title.className = 'text-[10.5px] font-black text-amber-700 dark:text-amber-300';
                title.textContent = texts.phoneTaken;
                box.appendChild(title);
                (patients || []).forEach((p) => {
                    const btn = patientRow(p);
                    btn.addEventListener('click', () => { pick(prefix, p); resubmit(); });
                    box.appendChild(btn);
                });
                const addNew = document.createElement('button');
                addNew.type = 'button';
                addNew.className = 'w-full text-[11px] font-black text-clinic-primary bg-clinic-card border border-dashed border-clinic-primary/40 rounded-xl py-2 cursor-pointer';
                addNew.textContent = texts.addNew;
                addNew.addEventListener('click', () => { forceNew[prefix] = true; hidePhoneMatches(prefix); resubmit(); });
                box.appendChild(addNew);
                box.classList.remove('hidden');
            };

            const pick = (prefix, patient) => {
                state[prefix] = patient;
                forceNew[prefix] = false;
                hidePhoneMatches(prefix);
                el(prefix, 'picked-name').textContent = patient.name;
                el(prefix, 'picked-meta').textContent = [patient.phone, patient.age ? `${patient.age}${texts.years}` : ''].filter(Boolean).join(' • ');
                show(el(prefix, 'search-box'), false);
                show(el(prefix, 'manual'), false);
                show(el(prefix, 'picked'), true, 'flex');
            };

            window.walkinPickerSearch = (prefix, value) => {
                clearTimeout(timers[prefix]);
                const term = (value || '').trim();
                if (term.length < 2) { message(prefix, ''); return; }
                timers[prefix] = setTimeout(async () => {
                    message(prefix, texts.searching);
                    try {
                        const res = await fetch(`/mobile/doctor-admin/queue/walk-in/patients?q=${encodeURIComponent(term)}`, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if ((el(prefix, 'search')?.value || '').trim() !== term) return;
                        const patients = data?.data?.patients || [];
                        if (!res.ok || data?.success === false) { message(prefix, data?.message || texts.failed); return; }
                        if (!patients.length) { message(prefix, texts.none); return; }
                        const box = el(prefix, 'results');
                        box.innerHTML = '';
                        patients.forEach((p) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.setAttribute('role', 'option');
                            btn.className = 'w-full flex items-center justify-between gap-2 text-start bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border rounded-xl px-3 py-2 transition-all active:scale-[0.99] cursor-pointer';
                            const info = document.createElement('span');
                            info.className = 'min-w-0';
                            const name = document.createElement('span');
                            name.className = 'block text-xs font-black text-clinic-text truncate';
                            name.textContent = p.name;
                            const meta = document.createElement('span');
                            meta.className = 'block text-[10px] font-bold text-clinic-muted truncate dir-ltr text-start';
                            meta.textContent = [p.phone, p.age ? `${p.age}${texts.years}` : ''].filter(Boolean).join(' • ');
                            info.append(name, meta);
                            btn.appendChild(info);
                            if (p.has_app) {
                                const badge = document.createElement('span');
                                badge.className = 'shrink-0 text-[9px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 border border-emerald-500/25 rounded-md px-1.5 py-0.5';
                                badge.textContent = texts.hasApp;
                                btn.appendChild(badge);
                            }
                            btn.addEventListener('click', () => pick(prefix, p));
                            box.appendChild(btn);
                        });
                    } catch (e) {
                        message(prefix, texts.failed);
                    }
                }, 300);
            };
        })();
    </script>
@endonce
