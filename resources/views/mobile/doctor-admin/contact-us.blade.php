@php
    $clinicId = $data['clinic_id'] ?? (session('active_clinic_id') ?? '');
    $canEdit = (bool) ($data['can_edit'] ?? false);
    $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
    $email = old('email', $meta['email'] ?? '');
    $phone = old('phone', $meta['phone'] ?? '');
    $address = old('address', $meta['address'] ?? '');
    $whatsapp = old('whatsapp', $meta['whatsapp'] ?? '');
    // The old built-in hours were never the clinic's own: show an empty field instead.
    $workingHours = old('working_hours', \Modules\Clinic\Models\ClinicPolicy::ownWorkingHours($meta));
    $googleMapsUrl = old('google_maps_url', $meta['google_maps_url'] ?? '');
    $updatedBy = $data['updated_by']['name'] ?? null;
    $updatedAt = $data['updated_at'] ?? null;
@endphp

<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('تواصل معنا |') }} {{ $data['clinic_name'] ?? __('لوحة تحكم الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/doctor-admin/settings"
            :title="__('تواصل معنا')"
            :subtitle="__('عرض وتعديل البريد والهاتف وعنوان العيادة')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="p-4 space-y-4 pb-32 text-start flex-1">
            @if (session('status'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px] shrink-0">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1 shadow-2xs">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] shrink-0">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <div id="contact-ajax-feedback" class="hidden rounded-2xl p-3 text-xs font-bold flex items-center gap-2 shadow-2xs"></div>

            <!-- Live Preview Card (Matches Patient View) -->
            <section class="bg-gradient-to-br from-clinic-card via-clinic-card to-clinic-primary/5 rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-2 border-b border-clinic-border/60 pb-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">contact_support</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[9px] font-black text-clinic-primary block">{{ __('معاينة مباشرة لبطاقة التواصل') }}</span>
                            <h2 class="text-xs font-black text-clinic-text truncate">{{ $data['clinic_name'] ?? __('العيادة') }}</h2>
                        </div>
                    </div>

                    <a href="{{ route('mobile.contact-us', ['clinic_id' => $clinicId]) }}" target="_blank" class="min-h-[32px] px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-text hover:text-clinic-primary border border-clinic-border text-[10px] font-bold flex items-center gap-1 shrink-0 transition-colors">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">visibility</span>
                        <span>{{ __('عرض المريض') }}</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-2 text-xs">
                    <div class="flex items-center gap-2.5 p-2.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">call</span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('رقم الهاتف') }}</span>
                            <strong id="preview-contact-phone" class="text-xs font-mono font-black text-clinic-text block truncate" dir="ltr">
                                {{ $phone ?: __('غير مسجل') }}
                            </strong>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 p-2.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                        <span class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">mail</span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('البريد الإلكتروني') }}</span>
                            <strong id="preview-contact-email" class="text-xs font-mono font-black text-clinic-text block truncate" dir="ltr">
                                {{ $email ?: __('غير مسجل') }}
                            </strong>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 p-2.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                        <span class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[17px]">location_on</span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('العنوان') }}</span>
                            <strong id="preview-contact-address" class="text-xs font-bold text-clinic-text block leading-relaxed">
                                {{ $address ?: __('غير مسجل') }}
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-1 border-t border-clinic-border/50">
                    <span>{{ __('آخر تحديث:') }} <strong id="contact-updated-at" class="font-mono text-clinic-text" dir="ltr">{{ $updatedAt ?? __('النسخة الافتراضية') }}</strong></span>
                    <span>{{ __('بواسطة:') }} <strong id="contact-updated-by" class="text-clinic-text">{{ $updatedBy ?? __('النظام الافتراضي') }}</strong></span>
                </div>
            </section>

            <!-- Single Record Edit Form (No Create / No Delete) -->
            <form action="{{ route('mobile.doctor-admin.contact-us.update') }}" method="POST" id="contact-us-form" class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5">
                @csrf
                <input type="hidden" name="clinic_id" value="{{ $clinicId }}" />

                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2">
                    <span class="text-xs font-black text-clinic-text">{{ __('تعديل بيانات التواصل الرسمية') }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-md bg-clinic-primary/10 text-clinic-primary">{{ __('سجل واحد') }}</span>
                </div>

                <div>
                    <label for="contact-title-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('عنوان الصفحة') }}</label>
                    <input
                        type="text"
                        id="contact-title-input"
                        name="title"
                        value="{{ old('title', $data['title'] ?? __('تواصل معنا وبيانات الاتصال')) }}"
                        maxlength="255"
                        @readonly(! $canEdit)
                        class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary"
                    />
                </div>

                <div>
                    <label for="contact-email-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('البريد الإلكتروني (Email)') }} <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none">mail</span>
                        <input
                            type="email"
                            id="contact-email-input"
                            name="email"
                            value="{{ $email }}"
                            required
                            dir="ltr"
                            placeholder="clinic@example.com"
                            @readonly(! $canEdit)
                            class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl ps-10 pe-3 py-2.5 text-xs font-mono font-bold text-clinic-text text-end focus:outline-none focus:border-clinic-primary"
                        />
                    </div>
                </div>

                <div>
                    <label for="contact-phone-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('رقم الهاتف (Phone Number)') }} <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none">call</span>
                        <input
                            type="text"
                            id="contact-phone-input"
                            name="phone"
                            value="{{ $phone }}"
                            required
                            dir="ltr"
                            placeholder="01000000000"
                            @readonly(! $canEdit)
                            class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl ps-10 pe-3 py-2.5 text-xs font-mono font-bold text-clinic-text text-end focus:outline-none focus:border-clinic-primary"
                        />
                    </div>
                </div>

                <div>
                    <label for="contact-address-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('العنوان (Address)') }} <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute start-3 rtl:left-auto rtl:right-3 top-3 pointer-events-none">location_on</span>
                        <textarea
                            id="contact-address-input"
                            name="address"
                            rows="2"
                            required
                            placeholder="{{ __('المحافظة - المنطقة - الشارع - الدور') }}"
                            @readonly(! $canEdit)
                            class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl ps-10 pe-3 py-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary resize-none leading-relaxed"
                        >{{ $address }}</textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 pt-1 border-t border-clinic-border/50">
                    <div>
                        <label for="contact-whatsapp-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('رقم الواتساب (اختياري)') }}</label>
                        <input
                            type="text"
                            id="contact-whatsapp-input"
                            name="whatsapp"
                            value="{{ $whatsapp }}"
                            dir="ltr"
                            placeholder="201000000000"
                            @readonly(! $canEdit)
                            class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text text-end focus:outline-none focus:border-clinic-primary"
                        />
                    </div>

                    <div>
                        <label for="contact-hours-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('ساعات التواصل والعمل (اختياري)') }}</label>
                        <input
                            type="text"
                            id="contact-hours-input"
                            name="working_hours"
                            value="{{ $workingHours }}"
                            placeholder="{{ __('السبت إلى الخميس • 10:00 ص - 10:00 م') }}"
                            @readonly(! $canEdit)
                            class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary"
                        />
                    </div>

                    <div>
                        <label for="contact-maps-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('رابط خرائط جوجل (اختياري)') }}</label>
                        <input
                            type="url"
                            id="contact-maps-input"
                            name="google_maps_url"
                            value="{{ $googleMapsUrl }}"
                            dir="ltr"
                            placeholder="https://maps.google.com/?q=..."
                            @readonly(! $canEdit)
                            class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text text-end focus:outline-none focus:border-clinic-primary"
                        />
                    </div>

                    <div>
                        <label for="contact-content-input" class="text-[10.5px] font-black text-clinic-muted block mb-1">{{ __('رسالة ترحيبية أعلى صفحة التواصل (اختياري)') }}</label>
                        <textarea
                            id="contact-content-input"
                            name="content"
                            rows="3"
                            @readonly(! $canEdit)
                            class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary resize-y leading-relaxed"
                        >{{ old('content', $data['content'] ?? '') }}</textarea>
                    </div>
                </div>

                @if ($canEdit)
                    <button
                        type="submit"
                        id="contact-save-btn"
                        class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[19px]">save</span>
                        <span id="contact-save-label">{{ __('حفظ وتحديث بيانات التواصل') }}</span>
                    </button>
                @endif
            </form>
        </div>
    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('contact-us-form');
            const emailInput = document.getElementById('contact-email-input');
            const phoneInput = document.getElementById('contact-phone-input');
            const addressInput = document.getElementById('contact-address-input');
            const previewEmail = document.getElementById('preview-contact-email');
            const previewPhone = document.getElementById('preview-contact-phone');
            const previewAddress = document.getElementById('preview-contact-address');
            const feedbackEl = document.getElementById('contact-ajax-feedback');
            const saveBtn = document.getElementById('contact-save-btn');
            const saveLabel = document.getElementById('contact-save-label');
            const clinicId = @json((string) ($clinicId ?? ''));
            const apiToken = @json($data['api_token'] ?? '');

            const syncPreview = () => {
                if (previewEmail && emailInput) previewEmail.textContent = emailInput.value.trim() || {{ \Illuminate\Support\Js::from(__('غير مسجل')) }};
                if (previewPhone && phoneInput) previewPhone.textContent = phoneInput.value.trim() || {{ \Illuminate\Support\Js::from(__('غير مسجل')) }};
                if (previewAddress && addressInput) previewAddress.textContent = addressInput.value.trim() || {{ \Illuminate\Support\Js::from(__('غير مسجل')) }};
            };
            emailInput?.addEventListener('input', syncPreview);
            phoneInput?.addEventListener('input', syncPreview);
            addressInput?.addEventListener('input', syncPreview);

            if (!form || !saveBtn) return;

            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                };
                if (clinicId) {
                    headers['X-Clinic-ID'] = clinicId;
                }
                if (apiToken) {
                    headers['Authorization'] = `Bearer ${apiToken}`;
                }

                saveBtn.disabled = true;
                if (saveLabel) saveLabel.textContent = {{ \Illuminate\Support\Js::from(__('جاري الحفظ...')) }};
                if (feedbackEl) feedbackEl.classList.add('hidden');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers,
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            clinic_id: clinicId || undefined,
                            title: document.getElementById('contact-title-input')?.value ?? '',
                            email: emailInput?.value ?? '',
                            phone: phoneInput?.value ?? '',
                            address: addressInput?.value ?? '',
                            whatsapp: document.getElementById('contact-whatsapp-input')?.value ?? '',
                            working_hours: document.getElementById('contact-hours-input')?.value ?? '',
                            google_maps_url: document.getElementById('contact-maps-input')?.value ?? '',
                            content: document.getElementById('contact-content-input')?.value ?? '',
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (response.ok && payload.success) {
                        syncPreview();
                        if (feedbackEl) {
                            feedbackEl.className = 'bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs';
                            feedbackEl.innerHTML = `<span class="material-symbols-outlined text-[18px] shrink-0">check_circle</span><span>${payload.message || {{ \Illuminate\Support\Js::from(__('تم حفظ بيانات التواصل بنجاح.')) }}}</span>`;
                            if (window.showToast) window.showToast((feedbackEl.lastElementChild || feedbackEl).textContent.trim(), 'success');
                        }
                        if (payload.data?.updated_at) {
                            const updatedAtEl = document.getElementById('contact-updated-at');
                            if (updatedAtEl) updatedAtEl.textContent = payload.data.updated_at;
                        }
                        if (payload.data?.updated_by?.name) {
                            const updatedByEl = document.getElementById('contact-updated-by');
                            if (updatedByEl) updatedByEl.textContent = payload.data.updated_by.name;
                        }
                    } else {
                        const firstErr = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                        if (feedbackEl) {
                            feedbackEl.className = 'bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2 shadow-2xs';
                            feedbackEl.innerHTML = `<span class="material-symbols-outlined text-[18px] shrink-0">error</span><span>${firstErr || payload.message || {{ \Illuminate\Support\Js::from(__('تعذر حفظ بيانات التواصل.')) }}}</span>`;
                            if (window.showToast) window.showToast((feedbackEl.lastElementChild || feedbackEl).textContent.trim(), 'error');
                        }
                    }
                } catch {
                    if (feedbackEl) {
                        feedbackEl.className = 'bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2 shadow-2xs';
                        feedbackEl.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px] shrink-0">error</span><span>تعذر الاتصال بالخادم، يرجى المحاولة مرة أخرى.</span>')) }};
                        if (window.showToast) window.showToast((feedbackEl.lastElementChild || feedbackEl).textContent.trim(), 'error');
                    }
                } finally {
                    saveBtn.disabled = false;
                    if (saveLabel) saveLabel.textContent = {{ \Illuminate\Support\Js::from(__('حفظ وتحديث بيانات التواصل')) }};
                }
            });
        });
    </script>
    @endpush
</x-mobile.layout>
