<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('أفراد العائلة') }}</x-slot:title>

    @php
        $relations = [
            'father' => __('أب'), 'mother' => __('أم'), 'son' => __('ابن'), 'daughter' => __('ابنة'),
            'husband' => __('زوج'), 'wife' => __('زوجة'), 'brother' => __('أخ'), 'sister' => __('أخت'),
            'grandfather' => __('جد'), 'grandmother' => __('جدة'), 'other' => __('آخر'),
        ];
        $inputClass = 'w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text font-bold focus:outline-none focus:border-clinic-primary transition-colors';
    @endphp

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile')"
            :title="__('mobile.family.title')"
            :subtitle="__('mobile.family.subtitle')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-start" id="family-members-list">
            @if (session('info'))
                <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3 text-[11px] font-bold text-clinic-text leading-relaxed">{{ session('info') }}</div>
            @endif
            @if (! $available)
                <div class="rounded-2xl border border-clinic-border bg-clinic-card p-5 text-center text-xs font-bold text-clinic-muted">
                    {{ __('أفراد العائلة غير متاحين لهذا الحساب.') }}
                </div>
            @else
                <div class="rounded-2xl border border-clinic-primary/20 bg-clinic-primary-light p-3 flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0">info</span>
                    <p class="text-[11px] font-bold text-clinic-text leading-relaxed">
                        {{ __('كل فرد له ملف طبي خاص باسمه. تقدر تحجزله وتتابع روشتاته ومواعيده، ولو عمل حساب لنفسه بعدين بيستلم نفس ملفه.') }}
                    </p>
                </div>

                @foreach ($guardians ?? [] as $g)
                    {{-- This account was added by a family member and is now independent: the member decides. --}}
                    <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs p-3.5 space-y-2.5" data-guardian-link="{{ $g['link_id'] }}">
                        <p class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[17px] text-clinic-primary">shield_person</span>
                            {{ __(':name ضايفك في عيلته ويقدر يحجزلك', ['name' => $g['name']]) }}
                        </p>
                        <label class="flex items-center justify-between gap-3 text-[11px] font-bold text-clinic-text">
                            <span>{{ __('أسمح له يشوف ملفي الطبي وروشتاتي') }}</span>
                            <input type="checkbox" class="w-5 h-5 rounded-md text-clinic-primary focus:ring-clinic-primary border-clinic-border bg-clinic-bg cursor-pointer" @checked($g['sees_medical'])
                                   data-on-change="familyGuardianAccess({{ $g['link_id'] }}, { sees_medical: this.checked })">
                        </label>
                        <button type="button" data-on-click="familyGuardianAccess({{ $g['link_id'] }}, { remove: true }, true)"
                                class="text-[11px] font-black text-rose-600 cursor-pointer">{{ __('مايقدرش يحجزلي تاني') }}</button>
                    </div>
                @endforeach

                @forelse ($members as $member)
                    <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs p-3.5 space-y-3" data-family-member="{{ $member['link_id'] }}">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/15 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">{{ ($member['age'] ?? 99) < 16 ? 'child_care' : 'person' }}</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-clinic-text truncate">{{ $member['name'] }}</p>
                                    <p class="text-[10.5px] font-bold text-clinic-muted mt-0.5">
                                        {{ $member['relationship_label'] }}
                                        @if ($member['age'] !== null) • {{ __(':age سنة', ['age' => $member['age']]) }} @endif
                                        @if ($member['independent']) • <span class="text-emerald-600 dark:text-emerald-400">{{ __('له حساب مستقل') }}</span> @endif
                                    </p>
                                </div>
                            </div>
                            <button type="button" data-on-click="familyAskRemove({{ $member['link_id'] }}, @js($member['name']))"
                                    class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border flex items-center justify-center shrink-0 cursor-pointer active:scale-95"
                                    aria-label="{{ __('حذف') }}">
                                <span class="material-symbols-outlined text-[17px]">delete</span>
                            </button>
                        </div>

                        @if ($member['sees_medical'])
                            <div class="grid grid-cols-3 gap-1.5">
                                @foreach (['medical-history' => ['history', __('mobile.family.medical_history')], 'prescriptions' => ['prescriptions', __('mobile.family.prescriptions')], 'lab-reports' => ['science', __('mobile.family.lab_reports')]] as $section => [$icon, $label])
                                    <a href="{{ route('mobile.profile.family-members.file', ['link' => $member['link_id'], 'section' => $section]) }}"
                                       class="py-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-text text-[10.5px] font-black flex flex-col items-center gap-0.5 active:scale-95">
                                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">{{ $icon }}</span>
                                        {{ $label }}
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="text-[10.5px] font-bold text-clinic-muted flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px]">lock</span>
                                {{ __('ملفه الطبي خاص بيه بعد ما عمل حسابه.') }}
                            </p>
                        @endif
                        @if ($member['has_national_id'])
                            <p class="text-[10.5px] font-bold text-clinic-muted flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px] text-emerald-600">verified_user</span>
                                {{ __('الرقم القومي') }}: <span class="font-mono" dir="ltr">{{ $member['national_id_masked'] }}</span>
                            </p>
                        @elseif (! $member['independent'])
                            <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 space-y-2">
                                <p class="text-[11px] font-black text-amber-800 dark:text-amber-300 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px]">badge</span>
                                    {{ __('أضف الرقم القومي لـ:name', ['name' => \Illuminate\Support\Str::before($member['name'], ' ')]) }}
                                </p>
                                <p class="text-[10.5px] font-bold text-clinic-text leading-relaxed">
                                    {{ __('الطفل له رقم قومي من يوم ولادته: رقم من 14 رقماً مكتوب في شهادة الميلاد (المميكنة / الكمبيوتر). إضافته بتحمي ملفه الطبي من إنه يتلخبط مع طفل تاني، وبتخليه يستلم ملفه بنفسه لما يكبر.') }}
                                </p>
                                <div class="flex items-center gap-2">
                                    <input type="text" inputmode="numeric" maxlength="14" dir="ltr" id="family-id-{{ $member['link_id'] }}"
                                           placeholder="{{ __('الرقم القومي من شهادة الميلاد') }}"
                                           class="{{ $inputClass }} font-mono placeholder:font-sans placeholder:tracking-normal">
                                    <button type="button" data-on-click="familySaveId({{ $member['link_id'] }})"
                                            class="shrink-0 px-3 py-2.5 rounded-xl bg-clinic-primary text-white text-[11px] font-black cursor-pointer active:scale-95">
                                        {{ __('حفظ') }}
                                    </button>
                                </div>
                                <p class="hidden text-[10.5px] font-bold text-clinic-danger" id="family-id-error-{{ $member['link_id'] }}"></p>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-3xl border border-dashed border-clinic-border bg-clinic-card p-6 text-center space-y-2">
                        <span class="material-symbols-outlined text-3xl text-clinic-muted">groups</span>
                        <p class="text-xs font-bold text-clinic-muted">{{ __('لسه مضفتش حد من عيلتك.') }}</p>
                    </div>
                @endforelse
            @endif
        </div>

        @if ($available)
            <div class="absolute bottom-0 inset-x-0 p-4 bg-clinic-bg/95 border-t border-clinic-border">
                <button type="button" data-on-click="familyOpenAdd()"
                        class="w-full py-3 rounded-2xl bg-clinic-primary text-white text-sm font-black flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99] shadow-xs">
                    <span class="material-symbols-outlined text-[20px]">person_add</span>
                    {{ __('إضافة فرد من العائلة') }}
                </button>
            </div>
        @endif
    </div>

    <x-slot:modals>
        {{-- Add member --}}
        <div id="family-add-sheet" class="hidden absolute inset-0 z-[100] flex items-end justify-center" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs" data-on-click="familyCloseAdd()"></div>
            <form id="family-add-form" data-on-submit="familySubmitAdd(event)"
                  class="relative w-full max-h-[92%] bg-clinic-card border-t border-clinic-border rounded-t-[28px] p-5 space-y-3.5 overflow-y-auto hide-scrollbar text-start animate-slideUp">
                <div class="w-12 h-1.5 bg-clinic-border rounded-full mx-auto -mt-1"></div>
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black text-clinic-text">{{ __('إضافة فرد من العائلة') }}</h3>
                    <button type="button" data-on-click="familyCloseAdd()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[11px] font-black text-clinic-text block">{{ __('صلة القرابة') }} *</label>
                    <input type="hidden" name="relationship" id="family-relationship">
                    <div class="grid grid-cols-4 gap-1.5">
                        @foreach ($relations as $key => $label)
                            <button type="button" data-family-relation="{{ $key }}" data-on-click="familyPickRelation({{ Js::from((string) ($key)) }})"
                                    class="family-relation-btn py-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-text text-[11px] font-bold cursor-pointer transition-all">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <p class="hidden text-[10.5px] font-bold text-clinic-danger" data-family-error="relationship"></p>
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-black text-clinic-text block">{{ __('الاسم رباعي كما في البطاقة أو شهادة الميلاد') }} *</label>
                    <input type="text" name="name" maxlength="160" class="{{ $inputClass }}" placeholder="{{ __('مثال: محمد أحمد محمود علي') }}">
                    <p class="hidden text-[10.5px] font-bold text-clinic-danger" data-family-error="name"></p>
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-black text-clinic-text block">{{ __('الرقم القومي') }} <span class="text-clinic-muted font-bold" id="family-id-optional">({{ __('مطلوب من 16 سنة') }})</span></label>
                    <input type="text" name="national_id" inputmode="numeric" maxlength="14" dir="ltr" data-on-input="familyCheckId(this.value)"
                           class="{{ $inputClass }} font-mono placeholder:font-sans placeholder:tracking-normal" placeholder="{{ __('14 رقماً') }}">
                    <p class="text-[10.5px] font-bold text-clinic-muted" id="family-id-hint">{{ __('للأطفال: الرقم القومي مكتوب في شهادة الميلاد المميكنة.') }}</p>
                    <p class="hidden text-[10.5px] font-bold text-clinic-danger" data-family-error="national_id"></p>
                </div>

                {{-- Only without a national ID (a child): the ID already says these --}}
                <div id="family-no-id-fields" class="space-y-3.5">
                    <div class="space-y-1">
                        <label class="text-[11px] font-black text-clinic-text block">{{ __('تاريخ الميلاد') }} *</label>
                        <div class="grid grid-cols-3 gap-2" dir="ltr">
                            <input type="text" inputmode="numeric" maxlength="2" id="family-birth-day" placeholder="{{ __('يوم') }}" class="{{ $inputClass }} text-center font-mono placeholder:font-sans">
                            <input type="text" inputmode="numeric" maxlength="2" id="family-birth-month" placeholder="{{ __('شهر') }}" class="{{ $inputClass }} text-center font-mono placeholder:font-sans">
                            <input type="text" inputmode="numeric" maxlength="4" id="family-birth-year" placeholder="{{ __('سنة') }}" class="{{ $inputClass }} text-center font-mono placeholder:font-sans">
                        </div>
                        <p class="hidden text-[10.5px] font-bold text-clinic-danger" data-family-error="birth_date"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-clinic-text block">{{ __('النوع') }} *</label>
                        <input type="hidden" name="gender" id="family-gender">
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" data-family-gender="male" data-on-click="familyPickGender('male')" class="family-gender-btn py-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-text text-xs font-bold cursor-pointer">{{ __('ذكر') }}</button>
                            <button type="button" data-family-gender="female" data-on-click="familyPickGender('female')" class="family-gender-btn py-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle text-clinic-text text-xs font-bold cursor-pointer">{{ __('أنثى') }}</button>
                        </div>
                        <p class="hidden text-[10.5px] font-bold text-clinic-danger" data-family-error="gender"></p>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-black text-clinic-text block">{{ __('رقم موبايل الفرد نفسه') }} <span class="text-clinic-muted font-bold">({{ __('اختياري') }})</span></label>
                    <input type="tel" name="phone" dir="ltr" maxlength="15" class="{{ $inputClass }} font-mono placeholder:font-sans" placeholder="01xxxxxxxxx">
                    <p class="text-[10.5px] font-bold text-clinic-muted">{{ __('لو ملوش رقم سيبها فاضية، والعيادة هتكلمك إنت.') }}</p>
                    <p class="hidden text-[10.5px] font-bold text-clinic-danger" data-family-error="phone"></p>
                </div>

                <button type="submit" id="family-add-submit" class="w-full py-3 rounded-2xl bg-clinic-primary text-white text-sm font-black cursor-pointer active:scale-[0.99] disabled:opacity-60">
                    {{ __('إضافة') }}
                </button>
            </form>
        </div>

        {{-- Remove member --}}
        <div id="family-remove-sheet" class="hidden absolute inset-0 z-[100] flex items-end justify-center" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs" data-on-click="familyCloseRemove()"></div>
            <div class="relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[28px] p-5 space-y-3 text-start animate-slideUp">
                <h3 class="text-sm font-black text-clinic-text">{{ __('حذف من قائمة العائلة؟') }}</h3>
                <p class="text-xs font-bold text-clinic-muted leading-relaxed" id="family-remove-text"></p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-on-click="familyCloseRemove()" class="py-3 rounded-2xl border border-clinic-border bg-clinic-bg-subtle text-clinic-text text-xs font-black cursor-pointer">{{ __('إلغاء') }}</button>
                    <button type="button" id="family-remove-confirm" class="py-3 rounded-2xl bg-rose-600 text-white text-xs font-black cursor-pointer">{{ __('حذف') }}</button>
                </div>
            </div>
        </div>
    </x-slot:modals>

    @push('scripts')
        <script nonce="{{ $cspNonce ?? '' }}">
            (() => {
                const L = @js([
                    'added' => __('تمت إضافة الفرد.'),
                    'saved' => __('تم حفظ الرقم القومي.'),
                    'removed' => __('تم الحذف.'),
                    'error' => __('حدث خطأ، حاول مرة أخرى.'),
                    'invalid_id' => __('mobile.family.invalid_id'),
                    'born' => __('مواليد'),
                    'male' => __('ذكر'),
                    'female' => __('أنثى'),
                    'years' => __('سنة'),
                    'remove_text' => __('mobile.family.remove_text'),
                ]);
                const urls = { store: @js(route('mobile.profile.family-members.store')), base: @js(url('/mobile/profile/family-members')) };
                const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());
                const toast = (message, type = 'success') => window.showToast ? window.showToast({ type, message, duration: 3500 }) : (window.appAlert || window.alert)(message);
                const digits = (v) => String(v || '').replace(/[\u0660-\u0669]/g, d => d.charCodeAt(0) - 0x0660).replace(/[\u06F0-\u06F9]/g, d => d.charCodeAt(0) - 0x06F0).replace(/\D/g, '');

                async function send(url, method, body) {
                    const res = await fetch(url, {
                        method,
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                        body: body ? JSON.stringify(body) : undefined,
                    });
                    let data = {};
                    try { data = await res.json(); } catch (_) {}
                    return { ok: res.ok, data };
                }

                function parseId(raw) {
                    const v = digits(raw);
                    const m = /^([23])(\d{2})(\d{2})(\d{2})(\d{2})\d{3}(\d)\d$/.exec(v);
                    if (!m) return null;
                    const year = (m[1] === '2' ? 1900 : 2000) + Number(m[2]);
                    const d = new Date(Date.UTC(year, Number(m[3]) - 1, Number(m[4])));
                    if (d.getUTCMonth() !== Number(m[3]) - 1 || d > new Date()) return null;
                    const age = Math.floor((Date.now() - d.getTime()) / (365.2425 * 864e5));
                    return { date: `${m[4]}-${m[3]}-${year}`, age, gender: Number(m[6]) % 2 ? 'male' : 'female' };
                }

                function showErrors(errors) {
                    document.querySelectorAll('[data-family-error]').forEach(el => { el.classList.add('hidden'); el.textContent = ''; });
                    Object.entries(errors || {}).forEach(([k, msg]) => {
                        const el = document.querySelector(`[data-family-error="${k}"]`);
                        if (el) { el.textContent = msg; el.classList.remove('hidden'); }
                    });
                }

                window.familyOpenAdd = () => document.getElementById('family-add-sheet').classList.remove('hidden');
                window.familyCloseAdd = () => document.getElementById('family-add-sheet').classList.add('hidden');

                window.familyPickRelation = (key) => {
                    document.getElementById('family-relationship').value = key;
                    document.querySelectorAll('.family-relation-btn').forEach(b => {
                        const on = b.dataset.familyRelation === key;
                        b.classList.toggle('bg-clinic-primary', on); b.classList.toggle('text-white', on); b.classList.toggle('border-clinic-primary', on);
                        b.classList.toggle('bg-clinic-bg-subtle', !on); b.classList.toggle('text-clinic-text', !on);
                    });
                };
                window.familyPickGender = (g) => {
                    document.getElementById('family-gender').value = g;
                    document.querySelectorAll('.family-gender-btn').forEach(b => {
                        const on = b.dataset.familyGender === g;
                        b.classList.toggle('bg-clinic-primary', on); b.classList.toggle('text-white', on); b.classList.toggle('border-clinic-primary', on);
                        b.classList.toggle('bg-clinic-bg-subtle', !on); b.classList.toggle('text-clinic-text', !on);
                    });
                };

                window.familyCheckId = (raw) => {
                    const hint = document.getElementById('family-id-hint');
                    const noIdFields = document.getElementById('family-no-id-fields');
                    const v = digits(raw);
                    if (!v) {
                        hint.textContent = @js(__('mobile.family.child_id_hint'));
                        hint.className = 'text-[10.5px] font-bold text-clinic-muted';
                        noIdFields.classList.remove('hidden');
                        return;
                    }
                    const p = v.length === 14 ? parseId(v) : null;
                    if (v.length === 14 && !p) {
                        hint.textContent = L.invalid_id;
                        hint.className = 'text-[10.5px] font-bold text-clinic-danger';
                        noIdFields.classList.remove('hidden');
                        return;
                    }
                    if (p) {
                        hint.textContent = `${L.born} ⁦${p.date}⁩ • ${p.age} ${L.years} • ${L[p.gender]}`;
                        hint.className = 'text-[10.5px] font-bold text-emerald-600 dark:text-emerald-400';
                        noIdFields.classList.add('hidden'); // the ID already gives birth date and gender
                    }
                };

                window.familySubmitAdd = async (e) => {
                    e.preventDefault();
                    const f = e.target;
                    const btn = document.getElementById('family-add-submit');
                    const id = digits(f.national_id.value);
                    const day = digits(document.getElementById('family-birth-day').value);
                    const month = digits(document.getElementById('family-birth-month').value);
                    const year = digits(document.getElementById('family-birth-year').value);
                    const body = {
                        name: f.name.value.trim(),
                        relationship: document.getElementById('family-relationship').value,
                        national_id: id || null,
                        phone: digits(f.phone.value) || null,
                    };
                    if (!id) {
                        body.birth_date = (day && month && year.length === 4) ? `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}` : null;
                        body.gender = document.getElementById('family-gender').value || null;
                    }
                    btn.disabled = true;
                    try {
                        const { ok, data } = await send(urls.store, 'POST', body);
                        if (!ok) { showErrors(data.errors); if (!data.errors) toast(data.message || L.error, 'error'); return; }
                        toast(L.added);
                        setTimeout(() => location.reload(), 600);
                    } catch (_) {
                        toast(L.error, 'error');
                    } finally {
                        btn.disabled = false;
                    }
                };

                window.familySaveId = async (linkId) => {
                    const input = document.getElementById(`family-id-${linkId}`);
                    const err = document.getElementById(`family-id-error-${linkId}`);
                    err.classList.add('hidden');
                    const v = digits(input.value);
                    if (!parseId(v)) { err.textContent = L.invalid_id; err.classList.remove('hidden'); return; }
                    const { ok, data } = await send(`${urls.base}/${linkId}`, 'POST', { national_id: v });
                    if (!ok) { err.textContent = (data.errors && data.errors.national_id) || data.message || L.error; err.classList.remove('hidden'); return; }
                    toast(L.saved);
                    setTimeout(() => location.reload(), 600);
                };

                window.familyAskRemove = (linkId, name) => {
                    document.getElementById('family-remove-text').textContent = L.remove_text.replace(':name', name);
                    document.getElementById('family-remove-confirm').onclick = async () => {
                        const { ok, data } = await send(`${urls.base}/${linkId}`, 'DELETE');
                        if (!ok) { toast(data.message || L.error, 'error'); return; }
                        toast(L.removed);
                        setTimeout(() => location.reload(), 500);
                    };
                    document.getElementById('family-remove-sheet').classList.remove('hidden');
                };
                window.familyGuardianAccess = async (linkId, body, reload = false) => {
                    const { ok, data } = await send(`${urls.base}/guardians/${linkId}`, 'POST', body);
                    toast(ok ? (data.message || L.saved) : (data.message || L.error), ok ? 'success' : 'error');
                    if (ok && reload) setTimeout(() => location.reload(), 500);
                };
                window.familyCloseRemove = () => document.getElementById('family-remove-sheet').classList.add('hidden');
            })();
        </script>
    @endpush
</x-mobile.layout>
