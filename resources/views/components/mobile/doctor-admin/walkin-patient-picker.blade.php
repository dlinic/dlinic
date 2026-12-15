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
                        <input type="text" inputmode="search" enterkeyhint="search" id="{{ $prefix }}-search" autocomplete="off" data-on-input="walkinPickerSearch({{ Js::from((string) ($prefix)) }}, this.value)" placeholder="{{ __('اكتب اسم المريض أو رقم هاتفه') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl pr-9 pl-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px] pointer-events-none">search</span>
        </div>
        <div id="{{ $prefix }}-results" class="space-y-1.5 max-h-56 overflow-y-auto hide-scrollbar" role="listbox" aria-label="{{ __('نتائج البحث عن المرضى') }}"></div>
        <button type="button" data-on-click="walkinPickerNewPatient({{ Js::from((string) ($prefix)) }})" class="w-full flex items-center justify-center gap-1.5 text-[11px] font-black text-clinic-primary bg-clinic-primary/10 border border-dashed border-clinic-primary/30 rounded-xl py-2 active:scale-[0.98] transition-all cursor-pointer">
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
        <button type="button" data-on-click="walkinPickerReset({{ Js::from((string) ($prefix)) }}, true)" class="shrink-0 text-[10px] font-black text-clinic-primary px-2 py-1 rounded-lg bg-clinic-card border border-clinic-border cursor-pointer">{{ __('تغيير') }}</button>
    </div>

    {{-- 3) New patient / no app: the form's own name and phone fields --}}
    <div id="{{ $prefix }}-manual" class="hidden space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-black text-clinic-text">{{ __('بيانات مريض جديد') }}</span>
            <button type="button" data-on-click="walkinPickerReset({{ Js::from((string) ($prefix)) }}, true)" class="text-[10px] font-black text-clinic-primary cursor-pointer">{{ __('اختيار مريض مسجل') }}</button>
        </div>
        {{ $slot }}
        {{-- Optional national ID: checked as typed; fills the age. Shown masked nowhere else. --}}
        <div class="space-y-1">
            <label for="{{ $prefix }}-national-id" class="text-[11px] font-bold text-clinic-text block">{{ __('الرقم القومي') }} <span class="text-clinic-muted font-bold">({{ __('اختياري') }})</span></label>
            <input type="text" inputmode="numeric" maxlength="14" autocomplete="off" id="{{ $prefix }}-national-id" data-on-input="walkinPickerCheckId({{ Js::from((string) ($prefix)) }})" placeholder="{{ __('14 رقماً من البطاقة أو شهادة الميلاد') }}" class="placeholder:font-sans placeholder:tracking-normal w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden dir-ltr text-start" />
            <p id="{{ $prefix }}-national-id-hint" class="hidden text-[10px] font-bold"></p>
        </div>
        <p class="text-[10px] font-bold text-clinic-muted">{{ __('رقم الهاتف اختياري لطفل أقل من 16 سنة: اكتب سنه أو رقمه القومي.') }}</p>
        {{-- Filled when the typed number already has patients in this clinic (one phone, several patients). --}}
        <div id="{{ $prefix }}-phone-matches" class="hidden space-y-1.5 bg-amber-500/10 border border-amber-500/30 rounded-xl p-2.5"></div>
    </div>
</div>

@once
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const state = {};
            const extra = {};
            const timers = {};
            const texts = {
                searching: {{ \Illuminate\Support\Js::from(__('جارٍ البحث...')) }},
                none: {{ \Illuminate\Support\Js::from(__('لا يوجد مريض مسجل بهذا الاسم أو الرقم. سجّله كمريض جديد.')) }},
                failed: {{ \Illuminate\Support\Js::from(__('تعذر البحث الآن، حاول مرة أخرى.')) }},
                hasApp: {{ \Illuminate\Support\Js::from(__('لديه التطبيق')) }},
                phoneTaken: {{ \Illuminate\Support\Js::from(__('هذا الرقم مسجل عليه بالفعل. هل هو نفس المريض؟')) }},
                family: {{ \Illuminate\Support\Js::from(__('لا، فرد من نفس العائلة (ملف جديد بنفس الرقم)')) }},
                numberMoved: {{ \Illuminate\Support\Js::from(__('لا، الرقم أصبح لشخص آخر')) }},
                idTaken: {{ \Illuminate\Support\Js::from(__('الرقم القومي ده مسجل لمريض بالعيادة:')) }},
                accountAsk: {{ \Illuminate\Support\Js::from(__('الرقم ده عليه حساب على التطبيق باسم:')) }},
                accountQuestion: {{ \Illuminate\Support\Js::from(__('هل هو نفس المريض؟')) }},
                familyAsk: {{ \Illuminate\Support\Js::from(__('مضاف كفرد عائلة على التطبيق باسم:')) }},
                accountYes: {{ \Illuminate\Support\Js::from(__('أيوه، هو نفس الشخص')) }},
                accountNo: {{ \Illuminate\Support\Js::from(__('لا، شخص آخر')) }},
                idInvalid: {{ \Illuminate\Support\Js::from(__('الرقم القومي غير صحيح')) }},
                born: {{ \Illuminate\Support\Js::from(__('مواليد')) }},
                male: {{ \Illuminate\Support\Js::from(__('ذكر')) }},
                female: {{ \Illuminate\Support\Js::from(__('أنثى')) }},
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

            /** Extra fields for the walk-in request: national ID, age, and reception's answers. */
            window.walkinPickerPayload = (prefix) => {
                const manual = el(prefix, 'manual');
                const ageText = manual?.querySelector('[data-walkin-age]')?.value || '';
                const ageDigits = ageText.replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).match(/\d+/);
                return Object.assign({
                    national_id: (el(prefix, 'national-id')?.value || '').trim() || null,
                    patient_age: ageDigits ? Number(ageDigits[0]) : null,
                }, extra[prefix] || {});
            };

            /** Egyptian national ID read on the device (the server checks it again). */
            const parseNationalId = (raw) => {
                const id = (raw || '').replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\s|-/g, '');
                const m = id.match(/^([23])(\d{2})(\d{2})(\d{2})(\d{2})\d{3}(\d)\d$/);
                if (!m) return null;
                const year = (m[1] === '2' ? 1900 : 2000) + Number(m[2]);
                const month = Number(m[3]), day = Number(m[4]);
                const d = new Date(year, month - 1, day);
                if (d.getFullYear() !== year || d.getMonth() !== month - 1 || d.getDate() !== day || d > new Date()) return null;
                const now = new Date();
                let age = now.getFullYear() - year;
                if (now.getMonth() < month - 1 || (now.getMonth() === month - 1 && now.getDate() < day)) age--;
                return { birth: `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`, age, male: Number(m[6]) % 2 === 1 };
            };

            window.walkinPickerCheckId = (prefix) => {
                const input = el(prefix, 'national-id');
                const hint = el(prefix, 'national-id-hint');
                if (!input || !hint) return;
                const value = input.value.trim();
                if (!value) { hint.classList.add('hidden'); return; }
                if (value.replace(/\D/g, '').length < 14) { hint.classList.add('hidden'); return; }
                const parsed = parseNationalId(value);
                hint.classList.remove('hidden');
                if (!parsed) {
                    hint.className = 'text-[10px] font-bold text-rose-500';
                    hint.textContent = texts.idInvalid;
                    return;
                }
                hint.className = 'text-[10px] font-bold text-emerald-600 dark:text-emerald-400';
                hint.textContent = `${texts.born} \u2066${parsed.birth}\u2069 • ${parsed.age}${texts.years} • ${parsed.male ? texts.male : texts.female}`;
                const ageInput = el(prefix, 'manual')?.querySelector('[data-walkin-age]');
                if (ageInput) ageInput.value = String(parsed.age);
            };

            window.walkinPickerReset = (prefix, focusSearch = false) => {
                state[prefix] = null;
                extra[prefix] = {};
                hidePhoneMatches(prefix);
                const idInput = el(prefix, 'national-id');
                if (idInput) { idInput.value = ''; walkinPickerCheckId(prefix); }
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
                extra[prefix] = {};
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

            const choiceButton = (label, onClick) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-[11px] font-black text-clinic-primary bg-clinic-card border border-dashed border-clinic-primary/40 rounded-xl py-2 px-2 cursor-pointer';
                btn.textContent = label;
                btn.addEventListener('click', onClick);
                return btn;
            };
            const boxTitle = (text) => {
                const p = document.createElement('p');
                p.className = 'text-[10.5px] font-black text-amber-700 dark:text-amber-300';
                p.textContent = text;
                return p;
            };

            /**
             * The server needs reception to say who this is; returns true when it showed the question.
             * - PHONE_HAS_PATIENTS: one of the patients on the number, a family member on the same
             *   number, or the number now belongs to someone else.
             * - NATIONAL_ID_EXISTS: that ID is already a patient here: pick them.
             * - PHONE_HAS_APP_ACCOUNT: the number has an app account: is it this person?
             * Each answer sends the form again.
             */
            window.walkinPickerHandleConflict = (prefix, res, resubmit) => {
                const code = res?.code;
                if (!['PHONE_HAS_PATIENTS', 'NATIONAL_ID_EXISTS', 'PHONE_HAS_APP_ACCOUNT'].includes(code)) return false;
                const box = el(prefix, 'phone-matches');
                if (!box) return false;
                box.innerHTML = '';
                const answer = (values) => { extra[prefix] = Object.assign({}, extra[prefix] || {}, values); hidePhoneMatches(prefix); resubmit(); };

                if (code === 'PHONE_HAS_APP_ACCOUNT') {
                    const acc = res.data?.account || {};
                    box.appendChild(boxTitle(acc.family_label
                        ? `${texts.familyAsk} ${acc.name || ''} (${acc.family_label}) — ${texts.accountQuestion}`
                        : `${texts.accountAsk} ${acc.name || ''} — ${texts.accountQuestion}`));
                    box.appendChild(choiceButton(texts.accountYes, () => answer({ link_account: true })));
                    box.appendChild(choiceButton(texts.accountNo, () => answer({ link_account: false })));
                } else {
                    box.appendChild(boxTitle(code === 'NATIONAL_ID_EXISTS' ? texts.idTaken : texts.phoneTaken));
                    (res.data?.patients || []).forEach((p) => {
                        const btn = patientRow(p);
                        btn.addEventListener('click', () => { pick(prefix, p); resubmit(); });
                        box.appendChild(btn);
                    });
                    if (code === 'PHONE_HAS_PATIENTS') {
                        box.appendChild(choiceButton(texts.family, () => answer({ new_patient: 'family' })));
                        box.appendChild(choiceButton(texts.numberMoved, () => answer({ new_patient: 'number_moved' })));
                    }
                }
                box.classList.remove('hidden');
                box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                return true;
            };

            const pick = (prefix, patient) => {
                state[prefix] = patient;
                extra[prefix] = {};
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
