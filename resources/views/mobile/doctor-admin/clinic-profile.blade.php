<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('الملف الشخصي للعيادة -') }} {{ $data['name'] ?? __('عيادة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" id="clinic-profile-root">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/settings" :title="__('الملف الشخصي للعيادة')" :subtitle="__('البيانات الأساسية، الفروع، حالة الاشتراك والميزات')" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-32 text-start">

            {{-- رسالة النجاح عند التحديث --}}
            @if (session('status'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            {{-- أخطاء الـ Validation إن وُجدت --}}
            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1 shadow-2xs">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- 🌟 1. Clinic Hero Showcase Card (بطاقة هوية العيادة الشاملة) -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-clinic-card to-clinic-bg-subtle border border-clinic-border shadow-xs p-4 space-y-3.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="relative w-14 h-14 rounded-2xl bg-clinic-primary/10 border-2 border-clinic-primary/30 flex items-center justify-center shrink-0 overflow-hidden shadow-2xs group">
                            @if (!empty($data['logo_url']))
                                <img src="{{ $data['logo_url'] }}" id="hero-logo-preview" alt="{{ __('شعار العيادة') }}" class="w-full h-full object-cover" />
                            @else
                                <div id="hero-logo-fallback" class="w-full h-full flex items-center justify-center text-clinic-primary">
                                    <span class="material-symbols-outlined text-[28px]">local_hospital</span>
                                </div>
                            @endif
                            <button type="button" data-on-click="document.getElementById('clinic-logo-input').click()" title="{{ __('تغيير الشعار') }}" class="absolute inset-0 bg-slate-950/40 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                <span class="material-symbols-outlined text-[18px]">photo_camera</span>
                            </button>
                        </div>

                        <div class="space-y-1.5 min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h2 class="text-sm font-black text-clinic-text leading-snug">{{ $data['name'] ?? __('بيانات العيادة غير متاحة') }}</h2>
                                <span class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-full {{ ($data['status'] ?? 'unavailable') === 'active' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-600 border border-rose-500/20' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ ($data['status'] ?? 'unavailable') === 'active' ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                                    <span>{{ ($data['status'] ?? 'unavailable') === 'active' ? __('نشطة ومفعلة') : __('البيانات غير متاحة') }}</span>
                                </span>
                            </div>

                            <p class="text-xs font-bold text-clinic-muted flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">stethoscope</span>
                                <span>{{ $data['doctor_name'] ?? __('الطبيب المسؤول غير مسجل') }}</span>
                            </p>

                            <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                <span class="text-[9px] font-bold bg-clinic-primary-soft text-clinic-primary px-2 py-0.5 rounded-lg border border-clinic-primary/20">
                                    {{ $data['specialty_name'] ?? __('التخصص غير مسجل') }}
                                </span>
                                <span class="text-[9px] font-mono font-bold bg-clinic-bg-subtle text-clinic-muted px-2 py-0.5 rounded-lg border border-clinic-border">
                                    {{ __('كود:') }} {{ $data['workspace_short_code'] ?? __('غير متاح') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- شريط الروابط السريعة للعيادة -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between gap-2 text-xs">
                    <a href="/mobile/doctor-profile" target="_blank" class="flex-1 min-h-[36px] bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-text hover:text-clinic-primary border border-clinic-border rounded-xl px-2.5 py-1.5 text-[11px] font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary">visibility</span>
                        <span>{{ __('معاينة صفحة المرضى') }}</span>
                    </a>

                        <button type="button" data-on-click="copyClinicShortLink({{ Js::from((string) ($data['workspace_short_code'] ?? '')) }})" @disabled(empty($data['workspace_short_code'])) class="min-h-[36px] bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border rounded-xl px-3 py-1.5 text-[11px] font-bold flex items-center gap-1.5 transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <span class="material-symbols-outlined text-[15px]">share</span>
                        <span>{{ __('مشاركة الكود') }}</span>
                    </button>
                </div>
            </div>

            <!-- 🔹 2. Interactive Navigation Tabs Bar -->
            <div class="flex items-center gap-1.5 p-1 bg-clinic-card rounded-2xl border border-clinic-border shadow-2xs text-xs font-black" id="clinic-profile-tabs">
                <button type="button" data-on-click="switchClinicTab('identity')" id="tab-btn-identity" class="flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1 transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                    <span class="material-symbols-outlined text-[16px]">domain</span>
                    <span>{{ __('البيانات والهوية') }}</span>
                </button>
                <button type="button" data-on-click="switchClinicTab('contact')" id="tab-btn-contact" class="flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1 transition-all cursor-pointer text-clinic-muted hover:text-clinic-text">
                    <span class="material-symbols-outlined text-[16px]">pin_drop</span>
                    <span>{{ __('الاتصال والفروع') }}</span>
                </button>
                <button type="button" data-on-click="switchClinicTab('subscription')" id="tab-btn-subscription" class="flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1 transition-all cursor-pointer text-clinic-muted hover:text-clinic-text">
                    <span class="material-symbols-outlined text-[16px]">verified</span>
                    <span>{{ __('الاشتراك والميزات') }}</span>
                </button>
            </div>

            {{-- 🔹 Form: Update Clinic Profile --}}
            <form action="{{ route('mobile.doctor-admin.clinic-profile.update') }}" method="POST" enctype="multipart/form-data" id="clinic-profile-form" class="space-y-4">
                @csrf

                <!-- ==================== TAB 1: البيانات الأساسية والهوية ==================== -->
                <div id="tab-content-identity" class="space-y-4">
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5">
                        <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-clinic-primary text-lg">badge</span>
                                <h3 class="text-xs font-black text-clinic-text">{{ __('بيانات العيادة الأساسية والهوية') }}</h3>
                            </div>
                            <span class="text-[9px] font-bold bg-clinic-primary/10 text-clinic-primary px-2 py-0.5 rounded-md">{{ __('وفق الصلاحية') }}</span>
                        </div>

                        {{-- اسم العيادة الرسمي --}}
                        <div>
                            <label for="clinic-name-input" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('اسم العيادة الرسمي') }} <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="text" id="clinic-name-input" name="name" value="{{ old('name', $data['name']) }}" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9" />
                                <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute right-2.5 top-2.5">local_hospital</span>
                            </div>

                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="clinic-name-en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('اسم العيادة الرسمي') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <input type="text" id="clinic-name-en" name="name_en" value="{{ old('name_en', $data['name_en'] ?? '') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                </div>
                            @endif
                        </div>

                        {{-- الطبيب المسؤول / الاستشاري --}}
                        <div>
                            <label for="clinic-doctor-name" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الطبيب المسؤول / الاستشاري المعتمد') }} <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="text" id="clinic-doctor-name" name="doctor_name" value="{{ old('doctor_name', $data['doctor_name']) }}" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9" />
                                <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute right-2.5 top-2.5">stethoscope</span>
                            </div>

                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="clinic-doctor-name-en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('الطبيب المسؤول / الاستشاري المعتمد') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <input type="text" id="clinic-doctor-name-en" name="doctor_name_en" value="{{ old('doctor_name_en', $data['doctor_name_en'] ?? '') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                </div>
                            @endif
                        </div>

                        {{-- التخصص الطبي --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('التخصص الطبي المعتمد للعيادة') }}</label>
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-clinic-bg-subtle border border-clinic-border">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-clinic-primary text-[18px]">medical_information</span>
                                    <span class="text-xs font-black text-clinic-text">{{ $data['specialty_name'] }}</span>
                                </div>
                                <span class="text-[9px] text-clinic-muted font-bold">{{ __('يُدار عبر Master Dashboard') }}</span>
                            </div>
                        </div>

                        {{-- الوصف التعريفي --}}
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="clinic-desc" class="text-[10px] font-black text-clinic-muted block">{{ __('الوصف التعريفي للعيادة (Bio / Description)') }}</label>
                                <span class="text-[9px] text-clinic-muted font-mono" id="desc-char-count">1500 / 0</span>
                            </div>
                            <textarea id="clinic-desc" name="description" rows="3" data-on-input="updateCharCount(this)" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary resize-none leading-relaxed">{{ old('description', $data['description']) }}</textarea>

                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="clinic-desc-en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('الوصف التعريفي للعيادة') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <textarea id="clinic-desc-en" name="description_en" rows="3" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ old('description_en', $data['description_en'] ?? '') }}</textarea>
                                </div>
                            @endif
                        </div>

                        {{-- شعار العيادة (Custom Upload Dropzone) --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('شعار العيادة الرسمي (Logo)') }}</label>
                            <div class="flex items-center gap-3 p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/80">
                                <div class="w-14 h-14 rounded-2xl bg-clinic-card border border-clinic-border flex items-center justify-center shrink-0 overflow-hidden shadow-2xs">
                                    @if ($data['logo_url'])
                                        <img src="{{ $data['logo_url'] }}" id="logo-preview-img" alt="Logo" class="w-full h-full object-cover" />
                                    @else
                                        <div id="logo-preview-placeholder" class="text-clinic-muted flex items-center justify-center">
                                            <span class="material-symbols-outlined text-[24px]">image</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 space-y-1">
                                    <input type="file" id="clinic-logo-input" name="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-on-change="previewLogoFile(this)" class="hidden" />
                                    <button type="button" data-on-click="document.getElementById('clinic-logo-input').click()" class="min-h-[32px] px-3 py-1.5 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary text-xs font-bold flex items-center gap-1.5 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-[16px]">upload_file</span>
                                        <span>{{ __('اختيار صورة الشعار') }}</span>
                                    </button>
                                    <span class="text-[9px] text-clinic-muted block leading-tight">{{ __('PNG, JPG, WEBP أو SVG (بحد أقصى 2MB)') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- صورة الطبيب الشخصية (Doctor Photo / Avatar) --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('صورة الطبيب الشخصية (تظهر للمريض في صفحته وبروفايل الطبيب)') }}</label>
                            <div class="flex items-center gap-3 p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/80">
                                <div class="w-14 h-14 rounded-2xl bg-clinic-card border border-clinic-border flex items-center justify-center shrink-0 overflow-hidden shadow-2xs">
                                    @if (!empty($data['doctor_avatar_url']))
                                        <img src="{{ $data['doctor_avatar_url'] }}" id="doctor-avatar-preview-img" alt="Doctor" class="w-full h-full object-cover" />
                                    @else
                                        <div id="doctor-avatar-placeholder" class="text-clinic-muted flex items-center justify-center">
                                            <span class="material-symbols-outlined text-[24px]">account_circle</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 space-y-1">
                                    <input type="file" id="doctor-photo-input" name="doctor_photo" accept="image/png,image/jpeg,image/webp" data-on-change="previewDoctorPhotoFile(this)" class="hidden" />
                                    <button type="button" data-on-click="document.getElementById('doctor-photo-input').click()" class="min-h-[32px] px-3 py-1.5 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary text-xs font-bold flex items-center gap-1.5 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-[16px]">add_a_photo</span>
                                        <span>{{ __('اختيار صورة الطبيب') }}</span>
                                    </button>
                                    <span class="text-[9px] text-clinic-muted block leading-tight">{{ __('PNG, JPG أو WEBP (بحد أقصى 2MB)') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- ألوان الهوية البصرية (Branding Colors) --}}
                        <div class="space-y-2 pt-1 border-t border-clinic-border/40">
                            <label class="text-[10px] font-black text-clinic-muted block">{{ __('ألوان الهوية البصرية (Custom Palette)') }}</label>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <span class="text-[9px] font-bold text-clinic-muted block mb-1">{{ __('اللون الأساسي (Primary)') }}</span>
                                    <div class="flex items-center gap-2 bg-clinic-bg-subtle border border-clinic-border rounded-xl p-1.5">
                                        <input type="color" id="primary_picker" value="{{ old('primary_color', $data['primary_color'] ?? '#0284c7') }}" data-on-input="syncColorInput(this, 'primary')" class="w-7 h-7 rounded-lg border-0 cursor-pointer bg-transparent p-0" />
                                        <input type="text" name="primary_color" id="primary_color_hex" value="{{ old('primary_color', $data['primary_color'] ?? '#0284c7') }}" data-on-input="syncHexInput(this, 'primary')" class="w-full bg-transparent border-0 text-xs font-mono font-bold text-clinic-text focus:outline-none text-left" dir="ltr" />
                                    </div>
                                </div>

                                <div>
                                    <span class="text-[9px] font-bold text-clinic-muted block mb-1">{{ __('اللون الثانوي (Secondary)') }}</span>
                                    <div class="flex items-center gap-2 bg-clinic-bg-subtle border border-clinic-border rounded-xl p-1.5">
                                        <input type="color" id="secondary_picker" value="{{ old('secondary_color', $data['secondary_color'] ?? '#e0f2fe') }}" data-on-input="syncColorInput(this, 'secondary')" class="w-7 h-7 rounded-lg border-0 cursor-pointer bg-transparent p-0" />
                                        <input type="text" name="secondary_color" id="secondary_color_hex" value="{{ old('secondary_color', $data['secondary_color'] ?? '#e0f2fe') }}" data-on-input="syncHexInput(this, 'secondary')" class="w-full bg-transparent border-0 text-xs font-mono font-bold text-clinic-text focus:outline-none text-left" dir="ltr" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- تنبيه المزامنة مع Master Dashboard --}}
                        <div class="bg-amber-500/10 border border-amber-500/20 rounded-2xl p-2.5 flex items-start gap-2 text-amber-700 dark:text-amber-400">
                            <span class="material-symbols-outlined text-[16px] shrink-0 mt-0.5">sync</span>
                            <p class="text-[10px] font-medium leading-relaxed">
                                <strong>{{ __('تنبيه الهوية:') }}</strong> {{ __('أي تعديل جوهري في الاسم أو الألوان أو الشعار يُسجّل ويتم مزامنته تلقائياً مع Master Dashboard لتحديث إعدادات التطبيق والمتاجر.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- ==================== TAB 2: الاتصال والفروع والموقع ==================== -->
                <div id="tab-content-contact" class="space-y-4 hidden">
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5">
                        <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-clinic-primary text-lg">contact_phone</span>
                                <h3 class="text-xs font-black text-clinic-text">{{ __('قنوات الاتصال والمقر الرئيسي') }}</h3>
                            </div>
                            <span class="text-[9px] font-bold bg-clinic-primary/10 text-clinic-primary px-2 py-0.5 rounded-md">{{ __('بيانات التواصل') }}</span>
                        </div>

                        {{-- هاتف العيادة --}}
                        <div>
                            <label for="clinic-phone" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('رقم هاتف العيادة والحجوزات') }} <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="text" id="clinic-phone" name="doctor_phone" value="{{ old('doctor_phone', $data['doctor_phone']) }}" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono text-left pr-9" dir="ltr" />
                                <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute right-2.5 top-2.5">call</span>
                            </div>
                        </div>

                        {{-- البريد الإلكتروني --}}
                        <div>
                            <label for="clinic-email" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('البريد الإلكتروني الرسمي للعيادة') }}</label>
                            <div class="relative">
                                <input type="email" id="clinic-email" name="doctor_email" value="{{ old('doctor_email', $data['doctor_email']) }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono text-left pr-9" dir="ltr" />
                                <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute right-2.5 top-2.5">mail</span>
                            </div>
                        </div>

                        {{-- عنوان المقر الرئيسي --}}
                        <div>
                            <label for="clinic-address" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('عنوان ومقر العيادة الرئيسي') }}</label>
                            <div class="relative">
                                <input type="text" id="clinic-address" name="address" value="{{ old('address', $data['address'] ?? '') }}" placeholder="{{ __('مثال: الجيزة - الدقي - شارع مصدق أمام البنك الأهلي') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9" />
                                <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute right-2.5 top-2.5">location_on</span>
                            </div>

                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="clinic-address-en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('عنوان ومقر العيادة الرئيسي') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <input type="text" id="clinic-address-en" name="address_en" value="{{ old('address_en', $data['address_en'] ?? '') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                </div>
                            @endif
                        </div>

                        {{-- رابط خرائط جوجل --}}
                        <div>
                            <label for="clinic-maps" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('رابط خريطة الموقع (Google Maps URL)') }}</label>
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1">
                                    <input type="url" id="clinic-maps" name="google_maps_url" value="{{ old('google_maps_url', $data['google_maps_url'] ?? '') }}" placeholder="https://maps.google.com/?q=..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono text-left pr-9" dir="ltr" />
                                    <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute right-2.5 top-2.5">map</span>
                                </div>
                                @if (!empty($data['google_maps_url']))
                                    <a href="{{ $data['google_maps_url'] }}" target="_blank" title="{{ __('فتح الخريطة') }}" class="w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary hover:bg-clinic-primary/20 flex items-center justify-center shrink-0 border border-clinic-primary/20 transition-colors">
                                        <span class="material-symbols-outlined text-[18px]">open_in_new</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- جدول ساعات ومواعيد العمل --}}
                        <div class="pt-2 border-t border-clinic-border/50">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">schedule</span>
                                    <h4 class="text-xs font-black text-clinic-text">{{ __('ساعات العمل واستقبال الحجوزات') }}</h4>
                                </div>
                                <a href="{{ route('mobile.doctor-admin.schedules') }}" class="text-[10px] font-bold text-clinic-primary hover:underline flex items-center gap-0.5">
                                    <span>{{ __('تعديل الجدول') }}</span>
                                    <span class="material-symbols-outlined text-[12px]">chevron_left</span>
                                </a>
                            </div>

                            <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 text-xs space-y-1.5">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="text-clinic-muted font-bold">{{ __('الأيام الرسمية:') }}</span>
                                    <span class="text-clinic-text font-black">{{ __('السبت إلى الخميس') }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="text-clinic-muted font-bold">{{ __('فترة العمل:') }}</span>
                                    <span class="text-clinic-text font-black font-mono">{{ __('03:00 م — 10:00 م') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- قائمة الفروع المسجلة --}}
                        @if (!empty($data['branches']))
                            <div class="pt-2 border-t border-clinic-border/50 space-y-2">
                                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">apartment</span>
                                    <span>{{ __('فروع العيادة المسجلة (') }}{{ count($data['branches']) }})</span>
                                </h4>

                                <div class="space-y-2">
                                    @foreach ($data['branches'] as $branch)
                                        <div class="p-2.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 space-y-1 text-xs">
                                            <div class="flex items-center justify-between">
                                                <strong class="text-clinic-text font-black text-xs">{{ $branch['name'] }}</strong>
                                                <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full">{{ __('نشط') }}</span>
                                            </div>
                                            <p class="text-[10px] text-clinic-muted font-medium flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">location_on</span>
                                                <span>{{ $branch['address'] }}</span>
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- ==================== TAB 3: حالة الاشتراك والميزات ==================== -->
                <div id="tab-content-subscription" class="space-y-4 hidden">
                    <!-- 1. كارت حالة اشتراك العيادة (Required Test Anchor) -->
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5">
                        <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-amber-500 text-lg">workspace_premium</span>
                                <h3 class="text-xs font-black text-clinic-text">{{ __('حالة اشتراك العيادة') }}</h3>
                            </div>
                            <span class="text-[9px] font-bold bg-slate-500/10 text-clinic-muted px-2 py-0.5 rounded-md">{{ __('قراءة فقط من داخل التطبيق') }}</span>
                        </div>

                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-2.5">
                            <div class="flex items-start justify-between">
                                <div>
                                    <span class="text-[9px] text-clinic-muted block font-bold">{{ __('الباقة المشترك بها') }}</span>
                                    <h4 class="text-xs font-black text-clinic-text">{{ $data['subscription']['package_name'] ?? __('غير مسجل') }}</h4>
                                </div>
                                <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full {{ $data['subscription']['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-600' }}">
                                    {{ $data['subscription']['status_label'] }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-[10px] pt-1 border-t border-clinic-border/40">
                                <div>
                                    <span class="text-clinic-muted block font-medium">{{ __('الدورية والمبلغ:') }}</span>
                                    <span class="font-bold text-clinic-text font-mono">{{ $data['subscription']['billing_cycle'] ?? __('غير مسجل') }} — {{ isset($data['subscription']['amount']) ? number_format($data['subscription']['amount']) . __(' ج.م') : __('غير مسجل') }}</span>
                                </div>
                                <div>
                                    <span class="text-clinic-muted block font-medium">{{ __('المدة المتبقية:') }}</span>
                                    <span class="font-bold text-clinic-text font-mono text-clinic-primary">{{ isset($data['subscription']['days_remaining']) ? $data['subscription']['days_remaining'] . __(' يوم') : __('غير معروف') }}</span>
                                </div>
                            </div>

                            <!-- مؤشر شريط التقدم الزمني للاشتراك -->
                            @if (!empty($data['subscription']['starts_at']) && !empty($data['subscription']['ends_at']))
                                @php
                                    $subscriptionStart = \Carbon\Carbon::parse($data['subscription']['starts_at']);
                                    $subscriptionEnd = \Carbon\Carbon::parse($data['subscription']['ends_at']);
                                    $subscriptionDuration = max(1, $subscriptionStart->diffInDays($subscriptionEnd));
                                    $subscriptionElapsed = min($subscriptionDuration, max(0, $subscriptionStart->diffInDays(now())));
                                    $progressPercent = min(100, max(0, ($subscriptionElapsed / $subscriptionDuration) * 100));
                                @endphp
                                <div class="space-y-1 pt-1" aria-label="{{ __('استهلاك مدة الاشتراك') }}">
                                    <div class="w-full h-1.5 rounded-full bg-clinic-card overflow-hidden border border-clinic-border/60">
                                        <div class="h-full bg-clinic-primary rounded-full transition-all" style="width: {{ $progressPercent }}%;"></div>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-2 gap-2 text-[10px]">
                                <div>
                                    <span class="text-clinic-muted block font-medium">{{ __('تاريخ البداية:') }}</span>
                                    <span class="font-mono text-clinic-text font-bold" dir="ltr">{{ $data['subscription']['starts_at'] ?? __('غير مسجل') }}</span>
                                </div>
                                <div>
                                    <span class="text-clinic-muted block font-medium">{{ __('تاريخ الانتهاء:') }}</span>
                                    <span class="font-mono text-clinic-text font-bold" dir="ltr">{{ $data['subscription']['ends_at'] ?? __('غير مسجل') }}</span>
                                </div>
                            </div>
                        </div>

                        <p class="text-[9px] text-clinic-muted font-medium leading-relaxed">
                            {{ __('* ملاحظة: ترقية الباقة وتجديد الفواتير يتم إدارتها بالكامل من خلال لوحة إدارة المنصة (Master Dashboard).') }}
                        </p>
                    </div>

                    <!-- 2. الميزات المفعّلة للعيادة (Required Test Anchor) -->
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                        <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-emerald-600 text-lg">verified</span>
                                <h3 class="text-xs font-black text-clinic-text">{{ __('الميزات المفعّلة للعيادة') }}</h3>
                            </div>
                            <span class="text-[9px] font-bold bg-slate-500/10 text-clinic-muted px-2 py-0.5 rounded-md">{{ __('الميزات المتاحة') }}</span>
                        </div>

                        <div class="space-y-2">
                            @forelse ($data['features'] as $feat)
                                <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/60 flex items-start justify-between gap-2.5">
                                    <div class="space-y-0.5 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                            <h4 class="text-[11px] font-black text-clinic-text">{{ $feat['name'] }}</h4>
                                        </div>
                                        <p class="text-[9px] text-clinic-muted font-medium leading-relaxed pr-3">{{ $feat['description'] }}</p>
                                    </div>
                                    <span class="text-[9px] font-mono font-bold bg-clinic-card text-clinic-muted border border-clinic-border/70 px-2 py-0.5 rounded-md shrink-0">
                                        {{ $feat['key'] }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-xs text-clinic-muted text-center py-3">{{ __('لا توجد ميزات نشطة حالياً.') }}</p>
                            @endforelse
                        </div>

                        <p class="text-[9px] text-clinic-muted font-medium leading-relaxed">
                            {{ __('* تفعيل أو إضافة ميزات جديدة لعيادتك متاح للتعديل حصرياً من قبل مسؤولي المنصة عبر Master Dashboard.') }}
                        </p>
                    </div>
                </div>

                <!-- 🔹 4. Sticky Bottom Save Actions -->
                <div class="pt-2 sticky bottom-4 z-20">
                    <button type="submit" id="save-clinic-profile-btn" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-lg shadow-clinic-primary/20 transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span>{{ __('حفظ وتحديث بيانات العيادة') }}</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- 🔹 Client-side Scripts for Profile Tabs & Live Previews -->
    <script nonce="{{ $cspNonce ?? '' }}">
        function switchClinicTab(tabKey) {
            const tabs = ['identity', 'contact', 'subscription'];
            tabs.forEach(t => {
                const btn = document.getElementById('tab-btn-' + t);
                const content = document.getElementById('tab-content-' + t);
                if (t === tabKey) {
                    if (btn) {
                        btn.className = 'flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1 transition-all cursor-pointer bg-clinic-primary text-white shadow-xs';
                    }
                    if (content) content.classList.remove('hidden');
                } else {
                    if (btn) {
                        btn.className = 'flex-1 min-h-[38px] rounded-xl text-center flex items-center justify-center gap-1 transition-all cursor-pointer text-clinic-muted hover:text-clinic-text';
                    }
                    if (content) content.classList.add('hidden');
                }
            });
        }

        function previewLogoFile(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const heroLogo = document.getElementById('hero-logo-preview');
                    const heroFallback = document.getElementById('hero-logo-fallback');
                    const tabLogo = document.getElementById('logo-preview-img');
                    const tabPlaceholder = document.getElementById('logo-preview-placeholder');

                    if (heroLogo) {
                        heroLogo.src = e.target.result;
                    } else if (heroFallback) {
                        heroFallback.innerHTML = '<img src="' + e.target.result + '" class="w-full h-full object-cover" />';
                    }

                    if (tabLogo) {
                        tabLogo.src = e.target.result;
                    } else if (tabPlaceholder) {
                        tabPlaceholder.innerHTML = '<img src="' + e.target.result + '" class="w-full h-full object-cover" />';
                    }

                    if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم اختيار الشعار بنجاح، اضغط حفظ للتأكيد')) }}, 'info');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewDoctorPhotoFile(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const avatarImg = document.getElementById('doctor-avatar-preview-img');
                    const placeholder = document.getElementById('doctor-avatar-placeholder');

                    if (avatarImg) {
                        avatarImg.src = e.target.result;
                    } else if (placeholder) {
                        placeholder.innerHTML = '<img src="' + e.target.result + '" class="w-full h-full object-cover" />';
                    }

                    if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم اختيار صورة الطبيب بنجاح، اضغط حفظ لتطبيقها فوراً')) }}, 'info');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function syncColorInput(picker, type) {
            const hexInput = document.getElementById(type + '_color_hex');
            if (hexInput) hexInput.value = picker.value;
        }

        function syncHexInput(textInput, type) {
            const picker = document.getElementById(type + '_picker');
            if (picker && /^#[0-9A-F]{6}$/i.test(textInput.value)) {
                picker.value = textInput.value;
            }
        }

        function updateCharCount(textarea) {
            const counter = document.getElementById('desc-char-count');
            if (counter) {
                counter.textContent = '1500 / ' + textarea.value.length;
            }
        }

        function copyClinicShortLink(code) {
            const shareText = window.location.origin + '/mobile/booking?clinic=' + code;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(shareText).then(() => {
                    if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم نسخ رابط حجز العيادة بنجاح')) }}, 'success');
                }).catch(() => {
                    if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('كود العيادة: ')) }} + code, 'info');
                });
            } else {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('كود العيادة: ')) }} + code, 'info');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const desc = document.getElementById('clinic-desc');
            if (desc) updateCharCount(desc);
        });
    </script>
</x-mobile.layout>
