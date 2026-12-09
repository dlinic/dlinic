@props([
    'data',
    'pageTitle',
    'headerTitle',
    'headerSubtitle',
    'icon' => 'gavel',
    'badgeText' => 'سجل واحد معتمد للعيادة',
    'updateRoute',
    'publicPreviewUrl' => null,
    'extraHint' => null,
    'extraLinkUrl' => null,
    'extraLinkLabel' => null,
])

@php
    $clinicId = $data['clinic_id'] ?? (session('active_clinic_id') ?? '');
    $canEdit = (bool) ($data['can_edit'] ?? false);
    $updatedBy = $data['updated_by']['name'] ?? null;
    $updatedAt = $data['updated_at'] ?? null;
@endphp

<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ $pageTitle }} | {{ $data['clinic_name'] ?? __('لوحة تحكم الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/doctor-admin/settings"
            :title="$headerTitle"
            :subtitle="$headerSubtitle"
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

            <div id="policy-ajax-feedback" class="hidden rounded-2xl p-3 text-xs font-bold flex items-center gap-2 shadow-2xs"></div>

            <!-- Single-record info banner -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">{{ $icon }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 mb-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                <span>{{ $badgeText }}</span>
                            </span>
                            <h2 class="text-sm font-black text-clinic-text truncate">{{ $data['clinic_name'] ?? __('العيادة') }}</h2>
                        </div>
                    </div>

                    @if ($publicPreviewUrl)
                        <a href="{{ $publicPreviewUrl }}" target="_blank" class="min-h-[34px] px-3 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-text hover:text-clinic-primary border border-clinic-border text-[11px] font-bold flex items-center gap-1.5 shrink-0 transition-colors">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">visibility</span>
                            <span>{{ __('معاينة المريض') }}</span>
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-clinic-border/60 text-[10px]">
                    <div class="bg-clinic-bg-subtle rounded-xl p-2 border border-clinic-border/60">
                        <span class="text-clinic-muted block font-bold">{{ __('آخر تحديث') }}</span>
                        <strong id="policy-updated-at" class="text-clinic-text font-mono font-black block mt-0.5 truncate" dir="ltr">
                            {{ $updatedAt ?? __('النسخة الافتراضية') }}
                        </strong>
                    </div>
                    <div class="bg-clinic-bg-subtle rounded-xl p-2 border border-clinic-border/60">
                        <span class="text-clinic-muted block font-bold">{{ __('بواسطة') }}</span>
                        <strong id="policy-updated-by" class="text-clinic-text font-black block mt-0.5 truncate">
                            {{ $updatedBy ?? __('النظام الافتراضي') }}
                        </strong>
                    </div>
                </div>
            </div>

            @if ($extraHint)
                <div class="bg-amber-500/10 border border-amber-500/25 rounded-2xl p-3 flex items-start justify-between gap-2 text-amber-700 dark:text-amber-300">
                    <div class="flex items-start gap-2 text-[11px] font-bold leading-relaxed">
                        <span class="material-symbols-outlined text-[17px] shrink-0 mt-0.5">info</span>
                        <span>{{ $extraHint }}</span>
                    </div>
                    @if ($extraLinkUrl && $extraLinkLabel)
                        <a href="{{ $extraLinkUrl }}" class="shrink-0 text-[10px] font-black underline whitespace-nowrap mt-0.5">{{ $extraLinkLabel }}</a>
                    @endif
                </div>
            @endif

            <!-- View & Edit Single Record Form (No Create / No Delete) -->
            <form action="{{ $updateRoute }}" method="POST" id="policy-editor-form" class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-4">
                @csrf
                <input type="hidden" name="clinic_id" value="{{ $clinicId }}" />

                <div>
                    <label for="policy-title-input" class="text-[11px] font-black text-clinic-muted block mb-1.5">{{ __('عنوان الصفحة') }}</label>
                    <input
                        type="text"
                        id="policy-title-input"
                        name="title"
                        value="{{ old('title', $data['title'] ?? '') }}"
                        maxlength="255"
                        @readonly(! $canEdit)
                        class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary"
                    />
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="policy-content-input" class="text-[11px] font-black text-clinic-muted block">{{ __('النص والمحتوى المعتمد للمرضى') }} <span class="text-rose-500">*</span></label>
                        <span id="policy-char-counter" class="text-[10px] text-clinic-muted font-mono">{{ __('0 حرف') }}</span>
                    </div>
                    <textarea
                        id="policy-content-input"
                        name="content"
                        rows="12"
                        required
                        @readonly(! $canEdit)
                        class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed resize-y"
                    >{{ old('content', $data['content'] ?? '') }}</textarea>
                </div>

                @if ($canEdit)
                    <button
                        type="submit"
                        id="policy-save-btn"
                        class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[19px]">save</span>
                        <span id="policy-save-label">{{ __('حفظ وتحديث المحتوى') }}</span>
                    </button>
                @endif
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('policy-editor-form');
            const contentInput = document.getElementById('policy-content-input');
            const titleInput = document.getElementById('policy-title-input');
            const counterEl = document.getElementById('policy-char-counter');
            const feedbackEl = document.getElementById('policy-ajax-feedback');
            const saveBtn = document.getElementById('policy-save-btn');
            const saveLabel = document.getElementById('policy-save-label');
            const clinicId = @json((string) ($clinicId ?? ''));
            const apiToken = @json($data['api_token'] ?? '');

            const updateCounter = () => {
                if (contentInput && counterEl) {
                    counterEl.textContent = `${contentInput.value.length} ${ {{ \Illuminate\Support\Js::from(__('حرف')) }} }`;
                }
            };
            updateCounter();
            contentInput?.addEventListener('input', updateCounter);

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
                            title: titleInput?.value ?? '',
                            content: contentInput?.value ?? '',
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (response.ok && payload.success) {
                        if (feedbackEl) {
                            feedbackEl.className = 'bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs';
                            feedbackEl.innerHTML = `<span class="material-symbols-outlined text-[18px] shrink-0">check_circle</span><span>${payload.message || {{ \Illuminate\Support\Js::from(__('تم حفظ التعديلات بنجاح.')) }}}</span>`;
                        }
                        if (payload.data?.updated_at) {
                            const updatedAtEl = document.getElementById('policy-updated-at');
                            if (updatedAtEl) updatedAtEl.textContent = payload.data.updated_at;
                        }
                        if (payload.data?.updated_by?.name) {
                            const updatedByEl = document.getElementById('policy-updated-by');
                            if (updatedByEl) updatedByEl.textContent = payload.data.updated_by.name;
                        }
                    } else {
                        const firstErr = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                        if (feedbackEl) {
                            feedbackEl.className = 'bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2 shadow-2xs';
                            feedbackEl.innerHTML = `<span class="material-symbols-outlined text-[18px] shrink-0">error</span><span>${firstErr || payload.message || {{ \Illuminate\Support\Js::from(__('تعذر حفظ التعديلات.')) }}}</span>`;
                        }
                    }
                } catch {
                    if (feedbackEl) {
                        feedbackEl.className = 'bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2 shadow-2xs';
                        feedbackEl.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px] shrink-0">error</span><span>تعذر الاتصال بالخادم، يرجى المحاولة مرة أخرى.</span>')) }};
                    }
                } finally {
                    saveBtn.disabled = false;
                    if (saveLabel) saveLabel.textContent = {{ \Illuminate\Support\Js::from(__('حفظ وتحديث المحتوى')) }};
                }
            });
        });
    </script>
    @endpush
</x-mobile.layout>
