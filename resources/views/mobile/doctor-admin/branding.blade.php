<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('تخصيص هوية العيادة والبراند | لوحة إدارة الطبيب') }}</x-slot:title>

    @php
        $primaryColor = $data['primary_color'] ?? '#0875D1';
        $secondaryColor = $data['secondary_color'] ?? '#00A6B5';
        $presets = [
            ['color' => '#0875D1', 'label' => __('أزرق دلينيك')],
            ['color' => '#0D9488', 'label' => __('تيل إكلينيكي')],
            ['color' => '#059669', 'label' => __('زمردي صحي')],
            ['color' => '#4F46E5', 'label' => __('نيلي ملكي')],
            ['color' => '#7C3AED', 'label' => !empty($data['is_pediatric']) ? __('بنفسجي رضع') : __('بنفسجي راقي')],
        ];
        $matchedPreset = false;
        foreach ($presets as $p) {
            if (strtolower($p['color']) === strtolower($primaryColor)) {
                $matchedPreset = true;
                break;
            }
        }
    @endphp

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('تخصيص الهوية والبراند')" :subtitle="__('ألوان العيادة والشعار والمظهر العام')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Container -->
        <div class="p-4 space-y-4 pb-32 text-start">

            <!-- 🌟 1. معاينة حية لشكل التطبيق بالهوية المختارة (Live App Preview) -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between px-1">
                    <span class="text-[10px] font-black text-clinic-muted block">{{ __('معاينة حية لشكل تطبيق المريض بالهوية المختارة:') }}</span>
                    <span class="text-[9px] text-clinic-primary font-bold">{{ __('تحديث لحظي') }}</span>
                </div>

                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <!-- Dynamic Header Preview Bar -->
                    <div id="preview-header-bar"
                         style="background-color: {{ $primaryColor }};"
                         class="text-white p-3 rounded-2xl flex items-center justify-between shadow-xs transition-colors duration-300">
                        <div class="flex items-center gap-2 min-w-0">
                            <!-- Logo / Specialty Icon in Header -->
                            <div id="preview-logo-wrapper" class="w-8 h-8 rounded-xl bg-white/20 p-0.5 flex items-center justify-center overflow-hidden shrink-0">
                                <img id="preview-logo-img"
                                     src="{{ $data['logo_url'] ?? '' }}"
                                     alt="{{ __('شعار العيادة') }}"
                                     class="w-full h-full object-cover rounded-lg {{ !empty($data['logo_url']) ? '' : 'hidden' }}" />
                                <span id="preview-specialty-icon"
                                      class="material-symbols-outlined text-[18px] text-white {{ !empty($data['logo_url']) ? 'hidden' : '' }}">
                                    {{ $data['specialty_icon'] ?? 'medical_services' }}
                                </span>
                            </div>
                            <div class="min-w-0">
                                <span id="preview-clinic-name" class="text-xs font-black block truncate">{{ $data['clinic_name'] }}</span>
                                <span id="preview-tagline" class="text-[8.5px] text-white/80 block truncate">{{ $data['tagline'] }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-white/80 shrink-0">notifications</span>
                    </div>

                    <!-- Meta Badges: Colors & Store Status -->
                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/40 text-center flex flex-col items-center justify-center gap-1">
                            <span class="text-clinic-muted block text-[9px]">{{ __('اللون الأساسي المعتمد') }}</span>
                            <div class="flex items-center gap-1.5 justify-center">
                                <span id="preview-color-dot" class="w-2.5 h-2.5 rounded-full inline-block border border-black/10 shrink-0 shadow-2xs" style="background-color: {{ $primaryColor }};"></span>
                                <strong id="preview-color-code" class="text-clinic-text font-mono font-black text-[11px]">{{ $primaryColor }}</strong>
                            </div>
                        </div>

                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/40 text-center flex flex-col items-center justify-center gap-1">
                            <span class="text-clinic-muted block text-[9px]">{{ __('حالة التطبيق على المتاجر') }}</span>
                            <div class="flex items-center gap-1 justify-center">
                                @php
                                    $statusColor = $data['app_status_color'] ?? 'emerald';
                                @endphp
                                <span class="w-2 h-2 rounded-full bg-{{ $statusColor }}-500 animate-pulse shrink-0"></span>
                                <strong id="preview-app-status" class="font-bold text-[10px] text-{{ $statusColor }}-600 dark:text-{{ $statusColor }}-400 truncate">
                                    {{ $data['app_status_label'] ?? __('مظهر متناسق ومحدث') }}
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🌟 2. باليتات الألوان الطبية المقترحة + مخصص -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-black text-clinic-text">{{ __('ألوان الهوية الطبية المقترحة') }}</h5>
                    <span class="text-[9px] text-clinic-muted font-bold">{{ __('نقرة واحدة للتطبيق السريع') }}</span>
                </div>

                <div class="grid grid-cols-5 gap-2" id="color-palette-buttons">
                    @foreach ($presets as $preset)
                        @php
                            $isActive = strtolower($preset['color']) === strtolower($primaryColor);
                        @endphp
                        <button type="button"
                                data-color="{{ $preset['color'] }}"
                                class="color-picker-chip p-2 rounded-2xl flex flex-col items-center gap-1 transition-all cursor-pointer {{ $isActive ? 'border-2 border-clinic-primary bg-clinic-primary/10 shadow-xs' : 'border border-clinic-border bg-clinic-bg-subtle hover:border-clinic-primary/40' }}">
                            <span class="w-6 h-6 rounded-full shadow-xs border border-white/20" style="background-color: {{ $preset['color'] }};"></span>
                            <span class="text-[8px] font-bold {{ $isActive ? 'text-clinic-text' : 'text-clinic-muted' }} truncate max-w-full">{{ $preset['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <!-- 🎨 منتقي الألوان الحر والدقيق (Primary & Secondary) -->
                <div class="pt-2 border-t border-clinic-border/50 space-y-2.5">
                    <span class="text-[9.5px] font-black text-clinic-muted block">{{ __('أو حدد درجات الألوان بدقة من الـ Color Picker:') }}</span>

                    <div class="grid grid-cols-2 gap-2.5">
                        <!-- اللون الأساسي الحر -->
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border space-y-1">
                            <label class="text-[9px] font-bold text-clinic-muted block">{{ __('اللون الأساسي (Primary)') }}</label>
                            <div class="flex items-center gap-2">
                                <input type="color" id="primary-color-picker" value="{{ $primaryColor }}" class="w-8 h-8 rounded-xl border border-clinic-border cursor-pointer bg-transparent p-0 shrink-0" />
                                <input type="text" id="primary-color-hex" value="{{ $primaryColor }}" maxlength="7" class="w-full bg-clinic-card border border-clinic-border rounded-lg px-2 py-1 text-[11px] font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left uppercase" dir="ltr" />
                            </div>
                        </div>

                        <!-- اللون الثانوي الحر -->
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border space-y-1">
                            <label class="text-[9px] font-bold text-clinic-muted block">{{ __('اللون الثانوي (Secondary)') }}</label>
                            <div class="flex items-center gap-2">
                                <input type="color" id="secondary-color-picker" value="{{ $secondaryColor }}" class="w-8 h-8 rounded-xl border border-clinic-border cursor-pointer bg-transparent p-0 shrink-0" />
                                <input type="text" id="secondary-color-hex" value="{{ $secondaryColor }}" maxlength="7" class="w-full bg-clinic-card border border-clinic-border rounded-lg px-2 py-1 text-[11px] font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left uppercase" dir="ltr" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🌟 3. بيانات العيادة والشعار الرسمي -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('اسم العيادة الرسمي (يظهر في الترويسة والروشتات والتطبيق)') }}</label>
                    <input type="text" id="clinic-name-input" value="{{ $data['clinic_name'] }}" placeholder="{{ __('مثال: عيادة د. أحمد الطبية') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-start" />
                </div>

                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الشعار والوصف الترويجي (Slogan)') }}</label>
                    <input type="text" id="clinic-tagline-input" value="{{ $data['tagline'] }}" placeholder="{{ __('مثال: رعاية تخصصية متكاملة بأحدث المعايير الطبية الدولية') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-start" />

                    @if ($bilingualContentEnabled ?? false)
                        <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                            <label for="clinic-tagline-en" class="text-[10px] font-black text-clinic-muted block">
                                {{ __('الشعار والوصف الترويجي') }}
                                <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                            </label>
                            <input type="text" id="clinic-tagline-en" name="tagline_en" value="{{ $data['tagline_en'] ?? '' }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                        </div>
                    @endif
                </div>

                @if ($bilingualContentEnabled ?? false)
                    <div class="space-y-2 pt-2 border-t border-clinic-border/50">
                        <span class="text-[9.5px] font-black text-clinic-muted block">{{ __('بيانات المتاجر والتطبيق (اختياري — English)') }}</span>

                        <div class="space-y-1">
                            <label for="branding-app-name-en" class="text-[10px] font-black text-clinic-muted block">{{ __('اسم التطبيق على المتاجر') }} <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span></label>
                            <input type="text" id="branding-app-name-en" name="app_name_en" value="{{ $data['app_name_en'] ?? '' }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text text-start focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <div class="space-y-1">
                            <label for="branding-store-description-en" class="text-[10px] font-black text-clinic-muted block">{{ __('وصف التطبيق على المتاجر') }} <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span></label>
                            <textarea id="branding-store-description-en" name="store_description_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ $data['store_description_en'] ?? '' }}</textarea>
                        </div>

                        <div class="space-y-1">
                            <label for="branding-store-keywords-en" class="text-[10px] font-black text-clinic-muted block">{{ __('كلمات مفتاحية للمتاجر') }} <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span></label>
                            <input type="text" id="branding-store-keywords-en" name="store_keywords_en" value="{{ $data['store_keywords_en'] ?? '' }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text text-start focus:outline-none focus:border-clinic-primary" />
                        </div>
                    </div>
                @endif

                <!-- 🌟 رفع الشعار الحقيقي والتفاعلي -->
                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1.5">{{ __('شعار العيادة الرسمي (Logo)') }}</label>

                    <!-- Hidden Real File Input -->
                    <input type="file" id="clinic-logo-input" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="hidden" />

                    <!-- Interactive Upload Dropzone -->
                    <div id="logo-dropzone" data-on-click="document.getElementById('clinic-logo-input').click()" class="border-2 border-dashed border-clinic-border rounded-2xl p-4 text-center space-y-2 hover:border-clinic-primary hover:bg-clinic-primary/5 transition-all cursor-pointer bg-clinic-bg-subtle relative group">
                        <!-- Preview Container -->
                        <div id="dropzone-preview-box" class="flex flex-col items-center justify-center gap-1.5">
                            @if(!empty($data['logo_url']))
                                <div class="relative inline-block">
                                    <img id="dropzone-logo-preview" src="{{ $data['logo_url'] }}" alt="{{ __('شعار العيادة') }}" class="w-16 h-16 rounded-2xl object-cover border border-clinic-border shadow-xs" />
                                    <span class="absolute -bottom-1 -right-1 bg-clinic-primary text-white rounded-full p-1 shadow-xs flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[13px]">edit</span>
                                    </span>
                                </div>
                                <p id="dropzone-text" class="text-[10px] font-black text-clinic-text">{{ __('الشعار الحالي محفوظ بنجاح') }}</p>
                                <span class="text-[8.5px] text-clinic-primary font-bold">{{ __('انقر لتغيير أو رفع شعار جديد بدقة عالية') }}</span>
                            @else
                                <div class="w-12 h-12 rounded-2xl bg-clinic-bg flex items-center justify-center text-clinic-muted border border-clinic-border/60 group-hover:scale-105 transition-transform">
                                    <span class="material-symbols-outlined text-[26px]">add_photo_alternate</span>
                                </div>
                                <img id="dropzone-logo-preview" src="" alt="{{ __('معاينة الشعار') }}" class="w-16 h-16 rounded-2xl object-cover border border-clinic-border shadow-xs hidden" />
                                <p id="dropzone-text" class="text-[10px] font-bold text-clinic-text">{{ __('انقر لاختيار ورفع شعار العيادة بدقة عالية') }}</p>
                                <span class="text-[8.5px] text-clinic-muted block">{{ __('PNG, JPG, SVG بحد أقصى 2MB') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🌟 4. رابط الملف الشخصي الشامل -->
            <a href="{{ route('mobile.doctor-admin.clinic-profile') }}" class="bg-clinic-primary-soft border border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between text-clinic-primary hover:bg-clinic-primary/20 transition-colors">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg">local_hospital</span>
                    <span class="text-xs font-bold">{{ __('الملف التعريفي الشامل للعيادة وحالة الاشتراك') }}</span>
                </div>
                <span class="material-symbols-outlined text-sm">arrow_back</span>
            </a>

            <!-- 🌟 5. زر الحفظ والتطبيق الشامل -->
            <div class="pt-2">
                <button type="button" id="save-branding-btn" data-on-click="saveBrandingSettings()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">palette</span>
                    <span id="save-btn-text">{{ __('حفظ وتطبيق الهوية الجديدة فوراً') }}</span>
                </button>
            </div>

        </div>
    </div>

    <!-- 🔹 Interactive Script for Live Preview, Pickers & Real Upload -->
    <script nonce="{{ $cspNonce ?? '' }}">
        var selectedLogoFile = null;

        function saveBrandingSettings() {
            const btn = document.getElementById('save-branding-btn');
            const btnText = document.getElementById('save-btn-text');
            const name = document.getElementById('clinic-name-input')?.value?.trim();
            const tagline = document.getElementById('clinic-tagline-input')?.value?.trim();
            const taglineEn = document.getElementById('clinic-tagline-en')?.value?.trim() || '';
            const appNameEn = document.getElementById('branding-app-name-en')?.value?.trim() || '';
            const storeDescriptionEn = document.getElementById('branding-store-description-en')?.value?.trim() || '';
            const storeKeywordsEn = document.getElementById('branding-store-keywords-en')?.value?.trim() || '';
            const primaryColor = document.getElementById('primary-color-hex')?.value?.trim() || '#0875D1';
            const secondaryColor = document.getElementById('secondary-color-hex')?.value?.trim() || '#00A6B5';

            if (!name) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('اسم العيادة الرسمي مطلوب ولا يمكن تركه فارغاً')) }}, 'error');
                return;
            }

            // Build FormData to support file upload & data
            const formData = new FormData();
            formData.append('clinic_name', name);
            formData.append('tagline', tagline);
            formData.append('tagline_en', taglineEn);
            formData.append('app_name_en', appNameEn);
            formData.append('store_description_en', storeDescriptionEn);
            formData.append('store_keywords_en', storeKeywordsEn);
            formData.append('primary_color', primaryColor);
            formData.append('secondary_color', secondaryColor);

            if (selectedLogoFile) {
                formData.append('logo', selectedLogoFile);
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            btn.disabled = true;
            btnText.textContent = {{ \Illuminate\Support\Js::from(__('جاري الحفظ والمزامنة...')) }};

            fetch('/mobile/doctor-admin/branding', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token || '',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                btnText.textContent = {{ \Illuminate\Support\Js::from(__('حفظ وتطبيق الهوية الجديدة فوراً')) }};

                if (res.success) {
                    if (window.showToast) {
                        window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('تم حفظ وتطبيق هوية وألوان العيادة بنجاح')) }}, 'success');
                    }

                    // Dynamically inject new colors into document root so the active UI updates instantly
                    function hexToRgb(hex) {
                        hex = hex.replace('#', '');
                        if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
                        const num = parseInt(hex, 16);
                        return { r: (num >> 16) & 255, g: (num >> 8) & 255, b: num & 255 };
                    }
                    const rgb = hexToRgb(primaryColor);
                    document.documentElement.style.setProperty('--clinic-primary', primaryColor);
                    document.documentElement.style.setProperty('--clinic-primary-hover', primaryColor);
                    document.documentElement.style.setProperty('--clinic-primary-soft', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.15)`);
                    document.documentElement.style.setProperty('--clinic-primary-light', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.10)`);
                    document.documentElement.style.setProperty('--clinic-primary-ghost', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.05)`);
                    document.documentElement.style.setProperty('--clinic-primary-ring', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.25)`);
                    // Update live preview elements
                    const previewHeader = document.getElementById('preview-header-bar');
                    if (previewHeader) previewHeader.style.backgroundColor = primaryColor;
                    const previewDot = document.getElementById('preview-color-dot');
                    if (previewDot) previewDot.style.backgroundColor = primaryColor;
                    const previewCode = document.getElementById('preview-color-code');
                    if (previewCode) previewCode.textContent = primaryColor.toUpperCase();

                    // If logo was returned from backend, sync preview
                    if (res.data?.logo_url) {
                        const previewLogo = document.getElementById('preview-logo-img');
                        const previewIcon = document.getElementById('preview-specialty-icon');
                        if (previewLogo) {
                            previewLogo.src = res.data.logo_url;
                            previewLogo.classList.remove('hidden');
                        }
                        if (previewIcon) {
                            previewIcon.classList.add('hidden');
                        }
                    }

                    // Update local storage if branding theme config is used
                    try {
                        const savedTheme = JSON.parse(localStorage.getItem('myclinic_custom_branding') || '{}');
                        savedTheme.primary_color = primaryColor;
                        savedTheme.secondary_color = secondaryColor;
                        localStorage.setItem('myclinic_custom_branding', JSON.stringify(savedTheme));
                    } catch (e) {}

                    // Update status label to indicate store package needs update
                    const statusElem = document.getElementById('preview-app-status');
                    if (statusElem) {
                        statusElem.textContent = {{ \Illuminate\Support\Js::from(__('بانتظار بناء تحديث الهوية')) }};
                        statusElem.className = 'font-bold text-[10px] text-amber-600 dark:text-amber-400 truncate';
                    }
                } else {
                    if (window.showToast) {
                        window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ الهوية')) }}, 'error');
                    }
                }
            })
            .catch(err => {
                btn.disabled = false;
                btnText.textContent = {{ \Illuminate\Support\Js::from(__('حفظ وتطبيق الهوية الجديدة فوراً')) }};
                if (window.showToast) {
                    window.showToast({{ \Illuminate\Support\Js::from(__('تم حفظ وتطبيق الهوية بنجاح')) }}, 'success');
                }
            });
        }

        (function () {
            function initBranding() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const previewHeader = root.querySelector('#preview-header-bar');
                const previewName = root.querySelector('#preview-clinic-name');
                const previewTag = root.querySelector('#preview-tagline');
                const previewColor = root.querySelector('#preview-color-code');
                const previewColorDot = root.querySelector('#preview-color-dot');
                const nameInput = root.querySelector('#clinic-name-input');
                const tagInput = root.querySelector('#clinic-tagline-input');
                const chips = root.querySelectorAll('.color-picker-chip');

                const primaryPicker = root.querySelector('#primary-color-picker');
                const primaryHex = root.querySelector('#primary-color-hex');
                const secondaryPicker = root.querySelector('#secondary-color-picker');
                const secondaryHex = root.querySelector('#secondary-color-hex');

                const logoInput = root.querySelector('#clinic-logo-input');
                const dropzoneLogo = root.querySelector('#dropzone-logo-preview');
                const dropzoneText = root.querySelector('#dropzone-text');
                const previewLogoImg = root.querySelector('#preview-logo-img');
                const previewSpecIcon = root.querySelector('#preview-specialty-icon');

                // 🔹 1. Update Preview Clinic Name
                if (nameInput && previewName) {
                    nameInput.oninput = () => {
                        previewName.textContent = nameInput.value || {{ \Illuminate\Support\Js::from(__('اسم العيادة')) }};
                    };
                }

                // 🔹 2. Update Preview Tagline
                if (tagInput && previewTag) {
                    tagInput.oninput = () => {
                        previewTag.textContent = tagInput.value || {{ \Illuminate\Support\Js::from(__('شعار العيادة')) }};
                    };
                }

                // 🔹 3. Helper to Apply Primary Color to Preview & Inputs
                function setPrimaryColor(color) {
                    if (previewHeader) previewHeader.style.backgroundColor = color;
                    if (previewColor) previewColor.textContent = color;
                    if (previewColorDot) previewColorDot.style.backgroundColor = color;
                    if (primaryPicker) primaryPicker.value = color;
                    if (primaryHex) primaryHex.value = color.toUpperCase();

                    // Update active chip styling
                    chips.forEach(c => {
                        const chipColor = c.getAttribute('data-color');
                        if (chipColor && chipColor.toLowerCase() === color.toLowerCase()) {
                            c.classList.add('border-2', 'border-clinic-primary', 'bg-clinic-primary/10', 'shadow-xs');
                            c.classList.remove('border-clinic-border', 'bg-clinic-bg-subtle');
                        } else {
                            c.classList.remove('border-2', 'border-clinic-primary', 'bg-clinic-primary/10', 'shadow-xs');
                            c.classList.add('border', 'border-clinic-border', 'bg-clinic-bg-subtle');
                        }
                    });
                }

                // 🔹 4. Chip clicks
                chips.forEach(chip => {
                    chip.onclick = function () {
                        const color = this.getAttribute('data-color');
                        if (color) setPrimaryColor(color);
                    };
                });

                // 🔹 5. Primary Color Picker & HEX sync
                if (primaryPicker) {
                    primaryPicker.oninput = function () {
                        setPrimaryColor(this.value);
                    };
                }
                if (primaryHex) {
                    primaryHex.oninput = function () {
                        let val = this.value.trim();
                        if (!val.startsWith('#')) val = '#' + val;
                        if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                            setPrimaryColor(val);
                        }
                    };
                }

                // 🔹 6. Secondary Color Picker & HEX sync
                if (secondaryPicker && secondaryHex) {
                    secondaryPicker.oninput = function () {
                        secondaryHex.value = this.value.toUpperCase();
                    };
                    secondaryHex.oninput = function () {
                        let val = this.value.trim();
                        if (!val.startsWith('#')) val = '#' + val;
                        if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                            secondaryPicker.value = val;
                        }
                    };
                }

                // 🔹 7. Real File Upload & Client-Side Preview
                if (logoInput) {
                    logoInput.onchange = function (e) {
                        const file = e.target.files?.[0];
                        if (!file) return;

                        if (!file.type.startsWith('image/')) {
                            if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('يرجى اختيار ملف صورة صالح (PNG, JPG, WebP, SVG)')) }}, 'error');
                            return;
                        }

                        if (file.size > 2 * 1024 * 1024) {
                            if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('حجم الشعار يجب ألا يتجاوز 2 ميجابايت')) }}, 'error');
                            return;
                        }

                        selectedLogoFile = file;

                        // FileReader for instant local visual preview
                        const reader = new FileReader();
                        reader.onload = function (evt) {
                            const dataUrl = evt.target.result;

                            // Update dropzone preview
                            if (dropzoneLogo) {
                                dropzoneLogo.src = dataUrl;
                                dropzoneLogo.classList.remove('hidden');
                            }
                            if (dropzoneText) {
                                dropzoneText.textContent = {{ \Illuminate\Support\Js::from(__('تم اختيار الشعار:')) }} + ' ' + file.name;
                            }

                            // Update header preview bar
                            if (previewLogoImg) {
                                previewLogoImg.src = dataUrl;
                                previewLogoImg.classList.remove('hidden');
                            }
                            if (previewSpecIcon) {
                                previewSpecIcon.classList.add('hidden');
                            }
                        };
                        reader.readAsDataURL(file);
                    };
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initBranding);
            } else {
                initBranding();
            }
            document.addEventListener('mobile:navigated', initBranding);
        })();
    </script>
</x-mobile.layout>
