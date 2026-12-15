<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('التحكم في ميزات التطبيق | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('التحكم في ميزات التطبيق')" :subtitle="__('تفعيل أو تعطيل الخدمات المتاحة للمرضى')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Features List by Category -->
        <div class="p-4 space-y-4 pb-32 text-start">

            <!-- شريط تنبيه توضيحي -->
            <div class="bg-clinic-primary-soft rounded-2xl p-3 border border-clinic-primary/25 flex items-center gap-2.5 text-clinic-primary">
                <span class="material-symbols-outlined text-[20px] shrink-0">info</span>
                <p class="text-[10px] font-bold leading-relaxed">
                    {{ __('التحكم الفوري في الخدمات المتاحة في تطبيق المرضى. التغييرات تنعكس مباشرة دون الحاجة لتحديث التطبيق.') }}
                </p>
            </div>

            @php
                $anyFeatureVisible = false;
            @endphp
            @foreach ($data['sections'] as $sec)
                @php
                    $visibleFeatures = collect($sec['features'] ?? [])->reject(function ($feat) {
                        return in_array($feat['key'] ?? '', ['qa_bank', 'clinic_store']);
                    });
                @endphp
                @if ($visibleFeatures->isEmpty())
                    @continue
                @endif
                @php
                    $anyFeatureVisible = true;
                @endphp
                <div class="space-y-2.5">
                    <div class="flex items-center gap-2 px-1 text-clinic-text">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">{{ $sec['icon'] }}</span>
                        <h4 class="text-xs font-black">{{ $sec['category'] }}</h4>
                    </div>

                    <div class="bg-clinic-card rounded-3xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs overflow-hidden">
                        @foreach ($visibleFeatures as $feat)
                            <div class="p-3.5 flex items-center justify-between gap-3">
                                <div class="space-y-0.5 flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h5 class="text-xs font-black text-clinic-text">{{ $feat['title'] }}</h5>
                                        <span class="text-[9px] font-bold px-2 py-0.2 rounded-md {{ $feat['enabled'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-slate-500/10 text-slate-500' }}">
                                            {{ $feat['enabled'] ? __('مفعل') : __('معطل') }}
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-medium leading-relaxed">{{ $feat['desc'] }}</p>
                                </div>

                                <!-- سويتش التفعيل الفاخر -->
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="checkbox" data-key="{{ $feat['key'] }}" {{ $feat['enabled'] ? 'checked' : '' }} class="sr-only peer feature-toggle-input" />
                                    <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if (!$anyFeatureVisible)
                <div class="bg-clinic-card rounded-3xl border border-clinic-border p-8 text-center space-y-2">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">tune</span>
                    <p class="text-xs font-bold text-clinic-muted">{{ __('لا توجد ميزات مفعلة لهذه العيادة حالياً في باقة الاشتراك.') }}</p>
                </div>
            @endif

            <!-- زر الحفظ العائم -->
            @if ($anyFeatureVisible)
                <div class="pt-2">
                    <button type="button" data-on-click="saveAllFeatures()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        <span>{{ __('حفظ الميزات المحدثة') }}</span>
                    </button>
                </div>
            @endif

        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        function saveAllFeatures() {
            const inputs = document.querySelectorAll('.feature-toggle-input');
            const data = {};
            inputs.forEach(input => {
                const key = input.getAttribute('data-key');
                if (key) {
                    data[key] = input.checked;
                }
            });

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const clinicId = '{{ $data["clinic_id"] ?? session("active_clinic_id") ?? request()->header("X-Clinic-ID") ?? "" }}';
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token || ''
            };
            if (clinicId) {
                headers['X-Clinic-ID'] = clinicId;
            }

            fetch('/mobile/doctor-admin/features-toggle', {
                method: 'POST',
                headers: headers,
                body: JSON.stringify(data)
            }).then(r => r.json().then(res => ({ ok: r.ok, res }))).then(({ ok, res }) => {
                if (!ok || !res || res.success === false) {
                    if (window.showToast) window.showToast((res && res.message) || {{ \Illuminate\Support\Js::from(__('تعذر حفظ الإعدادات، حاول مرة أخرى.')) }}, 'error');
                    return;
                }
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم حفظ وتحديث إعدادات الميزات بنجاح وتوثيقها ⚙️')) }}, 'success');
            }).catch(() => {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تعذر حفظ الإعدادات، حاول مرة أخرى.')) }}, 'error');
            });
        }
    </script>
</x-mobile.layout>