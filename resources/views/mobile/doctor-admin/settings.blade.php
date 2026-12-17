<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('إعدادات وتحكم العيادة |') }} {{ $data['doctor_name'] ?? __('طبيب العيادة') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <!-- 🔹 1. Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('التحكم وإعدادات العيادة')" :subtitle="__('إدارة حالة الكشف، التنبيهات، وقواعد العمل')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 2. Main Scrollable Container -->
        <div class="p-4 space-y-4 pb-32 text-start">

            <!-- رسالة نجاح الحفظ -->
            @if (session('status'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-start gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-base">error</span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <!-- 🌟 0. Doctor Identity & Clinic Hero Card (Matching Section 2 Profile Hero Card) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5 relative overflow-hidden transition-all text-start">
                <div class="flex items-center gap-3.5">
                    <!-- صورة الطبيب مع شارة التعديل -->
                    <div class="relative shrink-0">
                        <div class="w-16 h-16 rounded-2xl overflow-hidden border-2 border-clinic-primary/25 shadow-xs bg-clinic-bg">
                            <img id="doctor-hero-avatar"
                                 src="{{ $data['doctor_avatar'] ?? '/images/default-doctor.svg' }}"
                                 alt="{{ $data['doctor_name'] ?? __('طبيب العيادة المعالج') }}"
                                 class="w-full h-full object-cover"/>
                        </div>
                        <a href="{{ route('mobile.doctor-admin.clinic-profile') }}"
                           title="{{ __('الملف التعريفي للعيادة') }}"
                           class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-clinic-primary text-white flex items-center justify-center shadow-xs cursor-pointer active:scale-90 transition-transform">
                            <span class="material-symbols-outlined text-[13px]">edit</span>
                        </a>
                    </div>

                    <!-- بيانات الطبيب والعيادة -->
                    <div class="flex-1 min-w-0">
                        <div class="space-y-0.5 mb-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h2 id="doctor-hero-name" class="text-sm font-black text-clinic-text">{{ $data['doctor_name'] ?? __('طبيب العيادة المعالج') }}</h2>
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                                    {{ __('طبيب معتمد ✔') }}
                                </span>
                            </div>
                            <p id="doctor-hero-title" class="text-[11px] text-clinic-muted font-bold truncate">{{ $data['doctor_title'] ?? '' }}</p>
                        </div>

                        <!-- الشارات الطبية (الخبرة، الفروع، الدرجة) -->
                        <div class="inline-flex items-center gap-1.5 mt-1.5 px-2.5 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/60 text-[10px] font-bold text-clinic-text">
                            <span id="doctor-hero-experience" class="text-clinic-primary font-black">{{ isset($data['experience_years']) ? $data['experience_years'].__('+ سنة خبرة') : __('سنوات الخبرة غير متاحة') }}</span>
                            <span class="text-clinic-border">•</span>
                            @php
                            $bCount = (int) ($data['branches_count'] ?? 0);
                                $bText = $bCount === 1 ? __('فرع واحد نشط') : ($bCount === 2 ? __('فرعان نشطان') : __(':count فروع نشطة', ['count' => $bCount]));
                            @endphp
                            <span id="doctor-hero-branches">{{ $bText }}</span>
                            <span class="text-clinic-border">•</span>
                            <span id="doctor-hero-specialty">{{ $data['specialty'] ?? '' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @if (! empty($webDashboardUrl))
                <!-- 🌐 Clinic web dashboard link (shown only when the clinic has the feature) -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3 text-start" id="web-dashboard-card">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">computer</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-black text-clinic-text">{{ __('لوحة تحكم العيادة على الكمبيوتر') }}</h3>
                            <p class="text-[11px] text-clinic-muted leading-relaxed">{{ __('افتح هذا الرابط من أي كمبيوتر وسجّل الدخول برقم هاتفك وكلمة المرور نفسها.') }}</p>
                        </div>
                    </div>
                    <div class="bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3 py-2.5 text-[12px] font-bold text-clinic-text break-all text-left" dir="ltr" id="web-dashboard-url">{{ $webDashboardUrl }}</div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" data-on-click="copyWebDashboardUrl()" class="min-h-[40px] bg-clinic-primary text-white rounded-2xl text-xs font-bold flex items-center justify-center gap-1.5 active:scale-[0.98] transition-transform cursor-pointer">
                            <span class="material-symbols-outlined text-[17px]">content_copy</span>
                            <span>{{ __('نسخ الرابط') }}</span>
                        </button>
                        <button type="button" data-on-click="shareWebDashboardUrl()" class="min-h-[40px] bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-2xl text-xs font-bold flex items-center justify-center gap-1.5 active:scale-[0.98] transition-transform cursor-pointer">
                            <span class="material-symbols-outlined text-[17px]">share</span>
                            <span>{{ __('مشاركة') }}</span>
                        </button>
                    </div>
                </div>
            @endif

            <form action="{{ route('mobile.doctor-admin.settings.update') }}" method="POST" id="doctor-settings-form" class="space-y-4">
                @csrf

                <!-- 🌟 1. وضع الإجازة المؤقتة وحجب الحجوزات (Vacation Mode) -->
                <div class="bg-clinic-card rounded-3xl p-4 border {{ !empty($data['vacation_mode']) ? 'border-amber-500/40 bg-amber-500/5' : 'border-clinic-border' }} shadow-xs space-y-3" id="clinic-vacation-settings-card">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl {{ !empty($data['vacation_mode']) ? 'bg-amber-500/20 text-amber-600' : 'bg-clinic-bg-subtle text-clinic-muted' }} flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">beach_access</span>
                            </span>
                            <div>
                                <h4 class="text-xs font-black text-clinic-text">{{ __('وضع الإجازة المؤقتة وحجب الحجوزات') }}</h4>
                                <span class="text-[9px] text-clinic-muted font-bold block">{{ __('إيقاف استقبال مواعيد جديدة برمجياً فور التفعيل') }}</span>
                            </div>
                        </div>

                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" 
                                   id="doctor-vacation-mode-toggle"
                                   name="vacation_mode" 
                                   value="1" 
                                   {{ !empty($data['vacation_mode']) ? 'checked' : '' }} 
                                   class="sr-only peer" />
                            <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500"></div>
                        </label>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center gap-2">
                            @if (!empty($data['vacation_mode']))
                                <span class="inline-flex items-center gap-1 text-[10px] font-black px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                                    <span>{{ __('وضع الإجازة نشط حالياً — الحجوزات محجوبة تماماً عن المرضى') }}</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[10px] font-black px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ __('العيادة في وضع العمل الطبيعي — الحجوزات متاحة') }}</span>
                                </span>
                            @endif
                        </div>

                        <div class="space-y-1 pt-1">
                            <label for="doctor-vacation-message" class="text-[10px] font-black text-clinic-muted block">{{ __('رسالة تنبيه المرضى أثناء فترة الإجازة:') }}</label>
                            <textarea id="doctor-vacation-message" name="vacation_message" rows="2" 
                                      placeholder="{{ __('مثال: العيادة في إجازة مؤقتة حتى يوم الأحد القادم. للحالات الطارئة يرجى التواصل مع الطوارئ.') }}"
                                      class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ old('vacation_message', $data['vacation_message'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Bilingual Content Support Card -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3" id="clinic-bilingual-content-card">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">translate</span>
                            </span>
                            <div>
                                <h4 class="text-xs font-black text-clinic-text">{{ __('دعم المحتوى باللغتين (عربي / إنجليزي)') }}</h4>
                                <span class="text-[9px] text-clinic-muted font-bold block">{{ __('تفعيل حقول إدخال اختيارية باللغة الإنجليزية لبيانات العيادة والمحتوى') }}</span>
                            </div>
                        </div>

                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="hidden" name="bilingual_content_enabled" value="0" />
                            <input type="checkbox"
                                   id="doctor-bilingual-content-toggle"
                                   name="bilingual_content_enabled"
                                   value="1"
                                   {{ !empty($data['bilingual_content_enabled']) ? 'checked' : '' }}
                                   class="sr-only peer" />
                            <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:start-auto peer-checked:end-[2px] peer-checked:bg-indigo-500"></div>
                        </label>
                    </div>

                    <p class="text-[10px] text-clinic-muted font-bold leading-relaxed">
                        {{ __('تظل الترجمة الإنجليزية اختيارية بالكامل. عند ترك أي حقل إنجليزي فارغاً، يظهر النص العربي تلقائياً للمرضى.') }}
                    </p>

                    @if (!empty($data['bilingual_content_enabled']) && empty($data['multi_language_enabled']))
                        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3 text-[10px] font-bold text-amber-700 dark:text-amber-400 leading-relaxed" id="bilingual-content-platform-notice">
                            {{ __('وضع الإدخال ثنائي اللغة مُفعل — يمكنك إدخال الترجمة الإنجليزية وحفظها الآن، وسيظهر للمرضى فور تفعيل تعدد اللغات على مستوى المنصة.') }}
                        </div>
                    @endif

                    @if (!empty($data['bilingual_content_enabled']))
                        <div class="space-y-1 pt-1" id="bilingual-vacation-message-en-wrapper">
                            <label for="doctor-vacation-message-en" class="text-[10px] font-black text-clinic-muted block">
                                {{ __('رسالة الإجازة بالإنجليزية') }} <span class="text-clinic-primary">{{ __('(اختياري — English)') }}</span>
                            </label>
                            <textarea id="doctor-vacation-message-en"
                                      name="vacation_message_en"
                                      rows="2"
                                      dir="ltr"
                                      placeholder="Example: The clinic is temporarily closed. For emergencies, please contact the nearest medical center."
                                      class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed">{{ old('vacation_message_en', $data['vacation_message_en'] ?? '') }}</textarea>
                            <p class="text-[9px] text-clinic-muted font-bold">{{ __('يُترك فارغاً لاستخدام النص العربي تلقائياً.') }}</p>
                        </div>
                    @endif
                </div>

                <!-- 🌟 2. قواعد وإعدادات المواعيد والكشف (Appointment & Booking Settings) -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3" id="clinic-appointment-settings-card">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">timer</span>
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('قواعد الحجز الحضوري في العيادة') }}</h4>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('للكشف في العيادة فقط: فترات المواعيد أو السعة، الموافقة، المهل، إعادة الكشف والعربون. الأونلاين له إعداداته في القسم الخاص به.') }}</span>
                        </div>
                    </div>

                    @php
                        $apt = $data['appointment_settings'] ?? [];
                    @endphp

                    <div class="space-y-2 pt-1 divide-y divide-clinic-border/30">
                        <!-- 1. تفعيل فترات المواعيد المحددة (Time Slots) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('تفعيل فترات المواعيد (Time Slots)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('حجز فترات زمنية دقيقة بدلاً من رقم انتظار عام') }}</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" 
                                       id="apt-is-time-slot-enabled"
                                       name="is_time_slot_enabled" 
                                       value="1" 
                                       {{ !empty($apt['is_time_slot_enabled']) ? 'checked' : '' }} 
                                       class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <!-- 2. شرط الموافقة المسبقة قبل التأكيد -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('اشتراط الموافقة المسبقة للحجز') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('مراجعة الحجز واعتماده يدوياً قبل تأكيده للمريض') }}</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" 
                                       id="apt-requires-approval"
                                       name="requires_approval" 
                                       value="1" 
                                       {{ !empty($apt['requires_approval']) ? 'checked' : '' }} 
                                       class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <!-- 3. نافذة الحجز المسبق المتاحة (بالأيام) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('أقصى نافذة للحجز المسبق') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('أقصى مدة مستقبلية لاختيار موعد (بالأيام)') }}</span>
                            </div>
                            <input type="number" 
                                   id="apt-booking-window-days"
                                   name="booking_window_days" 
                                   value="{{ $apt['booking_window_days'] ?? 30 }}" 
                                   min="1" 
                                   max="365"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 4. مهلة سداد رسوم الحجز (بالساعات) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('مهلة سداد الرسوم (بالساعات)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('المهلة الممنوحة للدفع قبل إلغاء الحجز تلقائياً') }}</span>
                            </div>
                            <input type="number" 
                                   id="apt-payment-timeout-hours"
                                   name="payment_timeout_hours" 
                                   value="{{ $apt['payment_timeout_hours'] ?? 10 }}" 
                                   min="1" 
                                   max="168"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 5. نافذة الاستشارة / كشف الإعادة (بالأيام) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('فترة كشف الإعادة / الاستشارة') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('الفترة المسموحة للمريض لحجز الاستشارة (بالأيام)') }}</span>
                            </div>
                            <input type="number" 
                                   id="apt-followup-window-days"
                                   name="followup_window_days" 
                                   value="{{ $apt['followup_window_days'] ?? 14 }}" 
                                   min="1" 
                                   max="365"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 6. رسوم كشف الإعادة / الاستشارة (ج.م) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('رسوم الاستشارة (ج.م)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('قيمة كشف الإعادة بالجنيه (0 = مجاناً)') }}</span>
                            </div>
                            <input type="number" 
                                   id="apt-followup-fee"
                                   name="followup_fee" 
                                   value="{{ $apt['followup_fee'] ?? 150 }}" 
                                   min="0" 
                                   step="0.5"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 7. نوع العربون المطلوب -->
                        <div class="flex items-center justify-between text-xs py-1.5 relative">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('نوع العربون المطلوب') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('اشتراط عربون مسبق لتثبيت الحجز') }}</span>
                            </div>
                            @php
                                $selectedDepositType = $apt['deposit_type'] instanceof \Modules\Appointment\Enums\DepositType
                                    ? $apt['deposit_type']->value
                                    : ($apt['deposit_type'] ?? 'none');
                                $selectedDepositLabel = \Modules\Appointment\Enums\DepositType::tryFrom($selectedDepositType)?->label() ?? __('بدون عربون');
                            @endphp
                            <div class="relative select-none" id="apt-deposit-type-container">
                                <!-- Hidden input for form and API integration -->
                                <input type="hidden" 
                                       id="apt-deposit-type" 
                                       name="deposit_type" 
                                       value="{{ $selectedDepositType }}">

                                <!-- Custom Trigger Button (Matches Front-end Design System) -->
                                <button type="button" 
                                        id="apt-deposit-type-trigger"
                                        aria-haspopup="listbox"
                                        aria-expanded="false"
                                        class="w-36 flex items-center justify-between bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-bold text-clinic-text shadow-xs transition-all hover:border-clinic-primary/50 focus:outline-none focus:border-clinic-primary cursor-pointer">
                                    <span id="apt-deposit-type-label" class="truncate">{{ $selectedDepositLabel }}</span>
                                    <span id="apt-deposit-type-chevron" class="material-symbols-outlined text-[16px] text-clinic-muted transition-transform duration-200 shrink-0">
                                        expand_more
                                    </span>
                                </button>

                                <!-- Custom Floating Dropdown Menu (Dark theme, rounded-2xl, shadow, primary check) -->
                                <div id="apt-deposit-type-menu"
                                     role="listbox"
                                     class="hidden absolute left-0 top-full mt-1.5 w-44 bg-clinic-card border border-clinic-border rounded-2xl shadow-xl shadow-black/50 p-1.5 z-50 space-y-1 text-start backdrop-blur-md">
                                    @foreach(\Modules\Appointment\Enums\DepositType::cases() as $depositCase)
                                        @php $isActive = $selectedDepositType === $depositCase->value; @endphp
                                        <div role="option"
                                             aria-selected="{{ $isActive ? 'true' : 'false' }}"
                                             data-val="{{ $depositCase->value }}"
                                             data-label="{{ $depositCase->label() }}"
                                             class="deposit-type-option flex items-center justify-between px-2.5 py-2 rounded-xl text-xs font-bold cursor-pointer transition-all active:scale-[0.98] {{ $isActive ? 'bg-clinic-primary/15 text-clinic-primary font-black' : 'text-clinic-text hover:bg-clinic-bg-subtle' }}">
                                            <span class="truncate">{{ $depositCase->label() }}</span>
                                            <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0 deposit-type-check {{ $isActive ? 'opacity-100' : 'opacity-0' }}" aria-hidden="true">
                                                check
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- 8. قيمة أو نسبة العربون -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('قيمة / نسبة العربون') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('المبلغ الثابت أو النسبة المئوية للعربون') }}</span>
                            </div>
                            <input type="number" 
                                   id="apt-deposit-amount"
                                   name="deposit_amount" 
                                   value="{{ $apt['deposit_amount'] ?? 0 }}" 
                                   min="0" 
                                   step="0.5"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 9. مهلة استرداد الرسوم عند الإلغاء (بالأيام) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('مهلة الاسترداد عند الإلغاء (أيام)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('الحد الأدنى للأيام قبل الموعد لاستحقاق الاسترداد') }}</span>
                            </div>
                            <input type="number" 
                                   id="apt-cancellation-refund-days"
                                   name="cancellation_refund_days" 
                                   value="{{ $apt['cancellation_refund_days'] ?? 0 }}" 
                                   min="0" 
                                   max="365"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 10. مهلة استرداد الرسوم عند الإلغاء (بالساعات) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('مهلة الاسترداد عند الإلغاء (ساعات)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('الساعات الإضافية قبل الموعد لاستحقاق الاسترداد') }}</span>
                            </div>
                            <input type="number" 
                                   id="apt-cancellation-refund-hours"
                                   name="cancellation_refund_hours" 
                                   value="{{ $apt['cancellation_refund_hours'] ?? 0 }}" 
                                   min="0" 
                                   max="23"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>
                    </div>
                </div>

                <!-- 🌟 3. إعدادات استشارات الفيديو عن بُعد (Clinic Video Settings) -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3" id="clinic-video-settings-card">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">video_camera_front</span>
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('إعدادات الاستشارات الأونلاين (فيديو)') }}</h4>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('منفصلة عن الحجز الحضوري: الحجز بالمواعيد فقط، بسعر كامل بدون عربون أو إعادة كشف') }}</span>
                        </div>
                    </div>

                    @php
                        $vid = $data['video_settings'] ?? [];
                        $selectedBookingMode = $vid['booking_mode'] ?? 'require_approval';
                        $bookingModeLabel = $selectedBookingMode === 'auto_confirm' ? __('تأكيد فوري بعد الدفع') : __('تتطلب موافقة العيادة أولاً');
                    @endphp

                    <div class="space-y-2 pt-1 divide-y divide-clinic-border/30">
                        <!-- 1. تفعيل استشارات الفيديو الطبية -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('تفعيل استشارات الفيديو الطبية') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('السماح للمرضى بحجز واستقبال مكالمات فيديو كشف طبي') }}</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" 
                                       id="vid-is-enabled"
                                       name="video_is_enabled" 
                                       value="1" 
                                       {{ !empty($vid['is_enabled']) ? 'checked' : '' }} 
                                       class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <!-- 2. نمط تأكيد الحجز (Booking Mode) -->
                        <div class="flex items-center justify-between text-xs py-1.5 relative">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('نمط تأكيد حجز الفيديو') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('تأكيد مباشر بعد الدفع أو اشتراط موافقة العيادة') }}</span>
                            </div>
                            <div class="relative select-none" id="vid-booking-mode-container">
                                <!-- Hidden input for form and API integration -->
                                <input type="hidden" 
                                       id="vid-booking-mode" 
                                       name="video_booking_mode" 
                                       value="{{ $selectedBookingMode }}">

                                <!-- Custom Trigger Button (Matches Front-end Design System) -->
                                <button type="button" 
                                        id="vid-booking-mode-trigger"
                                        aria-haspopup="listbox"
                                        aria-expanded="false"
                                        class="w-44 flex items-center justify-between bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-bold text-clinic-text shadow-xs transition-all hover:border-clinic-primary/50 focus:outline-none focus:border-clinic-primary cursor-pointer">
                                    <span id="vid-booking-mode-label" class="truncate">{{ $bookingModeLabel }}</span>
                                    <span id="vid-booking-mode-chevron" class="material-symbols-outlined text-[16px] text-clinic-muted transition-transform duration-200 shrink-0">
                                        expand_more
                                    </span>
                                </button>

                                <!-- Custom Floating Dropdown Menu -->
                                <div id="vid-booking-mode-menu"
                                     role="listbox"
                                     class="hidden absolute left-0 top-full mt-1.5 w-48 bg-clinic-card border border-clinic-border rounded-2xl shadow-xl shadow-black/50 p-1.5 z-50 space-y-1 text-start backdrop-blur-md">
                                    <div role="option"
                                         aria-selected="{{ $selectedBookingMode === 'require_approval' ? 'true' : 'false' }}"
                                         data-val="require_approval"
                                         data-label="{{ __('تتطلب موافقة العيادة أولاً') }}"
                                         class="vid-booking-mode-option flex items-center justify-between px-2.5 py-2 rounded-xl text-xs font-bold cursor-pointer transition-all active:scale-[0.98] {{ $selectedBookingMode === 'require_approval' ? 'bg-clinic-primary/15 text-clinic-primary font-black' : 'text-clinic-text hover:bg-clinic-bg-subtle' }}">
                                        <span class="truncate">{{ __('تتطلب موافقة العيادة أولاً') }}</span>
                                        <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0 vid-booking-check {{ $selectedBookingMode === 'require_approval' ? 'opacity-100' : 'opacity-0' }}" aria-hidden="true">
                                            check
                                        </span>
                                    </div>
                                    <div role="option"
                                         aria-selected="{{ $selectedBookingMode === 'auto_confirm' ? 'true' : 'false' }}"
                                         data-val="auto_confirm"
                                         data-label="{{ __('تأكيد فوري بعد الدفع') }}"
                                         class="vid-booking-mode-option flex items-center justify-between px-2.5 py-2 rounded-xl text-xs font-bold cursor-pointer transition-all active:scale-[0.98] {{ $selectedBookingMode === 'auto_confirm' ? 'bg-clinic-primary/15 text-clinic-primary font-black' : 'text-clinic-text hover:bg-clinic-bg-subtle' }}">
                                        <span class="truncate">{{ __('تأكيد فوري بعد الدفع') }}</span>
                                        <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0 vid-booking-check {{ $selectedBookingMode === 'auto_confirm' ? 'opacity-100' : 'opacity-0' }}" aria-hidden="true">
                                            check
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. سعر استشارة الفيديو (ج.م) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('سعر استشارة الفيديو (ج.م)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('رسوم الكشف عبر مكالمة الفيديو بالجنيه المصري') }}</span>
                            </div>
                            <input type="number" 
                                   id="vid-consultation-fee"
                                   name="video_consultation_fee" 
                                   value="{{ $vid['consultation_fee'] ?? 300 }}" 
                                   min="0" 
                                   step="0.5"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 4. مدة مكالمة الفيديو (بالدقائق) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('مدة جلسة الفيديو (دقيقة)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('مدة كل موعد أونلاين، وتتطبق على كل مواعيد الأونلاين') }}</span>
                            </div>
                            <input type="number" 
                                   id="vid-duration-minutes"
                                   name="video_duration_minutes" 
                                   value="{{ $vid['duration_minutes'] ?? 30 }}" 
                                   min="5" 
                                   max="180"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 5. مهلة سداد رسوم الاستشارة (بالساعات) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('مهلة سداد الرسوم (ساعات)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('أقصى وقت لإتمام السداد الإلكتروني قبل إلغاء الحجز') }}</span>
                            </div>
                            <input type="number" 
                                   id="vid-payment-window-hours"
                                   name="video_payment_window_hours" 
                                   value="{{ $vid['payment_window_hours'] ?? 3 }}" 
                                   min="1" 
                                   max="72"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 6. مهلة تأجيل أو إلغاء الاستشارة (بالأيام) -->
                        <div class="flex items-center justify-between text-xs py-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('مهلة التأجيل أو الإلغاء (أيام)') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('المريض يقدر يغيّر ميعاده أو يلغيه ويسترد فلوسه لحد قبل الاستشارة بالمدة دي. صفر = في أي وقت قبل الميعاد') }}</span>
                            </div>
                            <input type="number"
                                   id="vid-change-window-days"
                                   name="video_change_window_days"
                                   value="{{ $vid['change_window_days'] ?? 1 }}"
                                   min="0"
                                   max="30"
                                   class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <!-- 7. لما وقت الاستشارة يخلص: المكالمة تكمل أو تقفل -->
                        @php $onTimeUp = ($vid['on_time_up'] ?? 'continue') === 'end' ? 'end' : 'continue'; @endphp
                        <div class="text-xs py-1.5 space-y-1.5">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ __('لما وقت الاستشارة يخلص') }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ __('في الحالتين الطرفين بيشوفوا عدّاد آخر دقيقة قبل ما الوقت يخلص') }}</span>
                            </div>
                            <input type="hidden" id="vid-on-time-up" name="video_on_time_up" value="{{ $onTimeUp }}">
                            <div class="grid grid-cols-2 gap-1.5 bg-clinic-bg-subtle border border-clinic-border rounded-xl p-1" id="vid-on-time-up-group">
                                <button type="button" data-val="continue" class="vid-on-time-up-opt py-1.5 rounded-lg text-[11px] font-black transition-all {{ $onTimeUp === 'continue' ? 'bg-clinic-primary text-white shadow-xs' : 'text-clinic-muted' }}">{{ __('المكالمة تكمل') }}</button>
                                <button type="button" data-val="end" class="vid-on-time-up-opt py-1.5 rounded-lg text-[11px] font-black transition-all {{ $onTimeUp === 'end' ? 'bg-clinic-primary text-white shadow-xs' : 'text-clinic-muted' }}">{{ __('المكالمة تقفل') }}</button>
                            </div>
                            <div id="vid-extension-row" class="flex items-center justify-between pt-1 {{ $onTimeUp === 'continue' ? '' : 'hidden' }}">
                                <div class="space-y-0.5">
                                    <span class="font-bold text-clinic-text block">{{ __('تطوّل لحد كام دقيقة') }}</span>
                                    <span class="text-[9px] text-clinic-muted block">{{ __('لو فيه ميعاد محجوز بعدها المكالمة مش هتطوّل وهتقفل في ميعادها. بعد المدة دي المكالمة بتقفل لوحدها') }}</span>
                                </div>
                                <input type="number"
                                       id="vid-extension-minutes"
                                       name="video_extension_minutes"
                                       value="{{ $vid['extension_minutes'] ?? 10 }}"
                                       min="1"
                                       max="30"
                                       class="w-20 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text transition-colors focus:outline-none focus:border-clinic-primary" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 🌟 5. روابط التحكم المتقدم بالعيادة (Advanced Control Hub) -->
                <div class="space-y-2">
                    <h5 class="text-xs font-black text-clinic-text px-1">{{ __('إعدادات العيادة المتقدمة') }}</h5>

                    <div class="bg-clinic-card rounded-3xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs overflow-hidden">
                        <button type="button" data-on-click="window.openBackgroundGuide && window.openBackgroundGuide()" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors text-start bg-transparent border-0 cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400">notifications_active</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('mobile.background_guide.settings_title') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </button>

                        <a href="{{ route('mobile.doctor-admin.branding') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-clinic-primary">palette</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('تخصيص هوية وألوان التطبيق والشعار') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.features-toggle') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400">toggle_on</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('التحكم في تفعيل خدمات وميزات التطبيق للمرضى') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.schedules') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400">schedule</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('مواعيد فروع العيادة وساعات العمل') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.clinic-profile') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-indigo-600 dark:text-indigo-400">workspace_premium</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('الملف التعريفي للعيادة وحالة باقة الاشتراك') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.doctor-certificates') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-sky-600 dark:text-sky-400">school</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('الشهادات والمؤهلات الأكاديمية والاعتمادات') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        @php
                            $settingsClinic = null;
                            try {
                                $settingsClinic = app(\App\Services\Mobile\DoctorAdminHubService::class)->getActiveClinic();
                            } catch (\Throwable $e) {}
                            if (! $settingsClinic) {
                                $settingsClinic = app(\App\Services\Tenancy\TenantManager::class)->getTenant();
                            }
                            $settingsMediaEnabled = $settingsClinic ? $settingsClinic->hasFeature('clinic-stories-video') : true;
                        @endphp

                        @if ($settingsMediaEnabled)
                        <a href="{{ route('mobile.doctor-admin.stories') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-emerald-500">amp_stories</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('الحالات والفيديوهات القصيرة (WhatsApp Stories)') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.videos-upload') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-blue-500">smart_display</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('محتوى التطبيق وفيديوهات العيادة التعريفية') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ url('/mobile/doctor-admin/video-categories') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-purple-500">category</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('إدارة تصنيفات الفيديوهات') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>
                        @endif

                        <a href="{{ route('mobile.doctor-admin.service-categories') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-amber-500">category</span>
                                <span class="text-xs font-bold text-clinic-text">{{ __('إدارة تصنيفات الخدمات الطبية') }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>
                    </div>
                </div>

                @php
                    $actingStaffForPolicies = auth('staff')->user();
                    $canViewPoliciesLinks = ! $actingStaffForPolicies
                        || $actingStaffForPolicies->staff_type === 'doctor'
                        || (method_exists($actingStaffForPolicies, 'hasPermission')
                            && ($actingStaffForPolicies->hasPermission('manage_terms_and_policies') || $actingStaffForPolicies->hasPermission('manage_clinic_settings')));
                @endphp

                @if ($canViewPoliciesLinks)
                    <div class="space-y-2" id="clinic-policies-info-links">
                        <h5 class="text-xs font-black text-clinic-text px-1">{{ __('السياسات والمعلومات القانونية والتواصل') }}</h5>

                        <div class="bg-clinic-card rounded-3xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs overflow-hidden">
                            <a href="{{ route('mobile.doctor-admin.terms') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">gavel</span>
                                    <span class="text-xs font-bold text-clinic-text">{{ __('الشروط والأحكام (Terms & Conditions)') }}</span>
                                </div>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                            </a>

                            <a href="{{ route('mobile.doctor-admin.refund-policy') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400">currency_exchange</span>
                                    <span class="text-xs font-bold text-clinic-text">{{ __('سياسة الاسترداد (Refund Policy)') }}</span>
                                </div>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                            </a>

                            <a href="{{ route('mobile.doctor-admin.privacy-policy') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400">privacy_tip</span>
                                    <span class="text-xs font-bold text-clinic-text">{{ __('سياسة الخصوصية (Privacy Policy)') }}</span>
                                </div>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                            </a>

                            <a href="{{ route('mobile.doctor-admin.contact-us') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-sky-600 dark:text-sky-400">contact_support</span>
                                    <span class="text-xs font-bold text-clinic-text">{{ __('تواصل معنا (Contact Us)') }}</span>
                                </div>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                            </a>

                            <a href="{{ route('mobile.doctor-admin.about-us') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-indigo-600 dark:text-indigo-400">info</span>
                                    <span class="text-xs font-bold text-clinic-text">{{ __('من نحن (About Us)') }}</span>
                                </div>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                            </a>
                        </div>
                    </div>
                @endif

                <!-- زر حفظ الإعدادات الرئيسي -->
                <div class="pt-2">
                    <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">save</span>
                        <span>{{ __('حفظ وتطبيق جميع الإعدادات فوراً') }}</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        function webDashboardUrlText() {
            const el = document.getElementById('web-dashboard-url');
            return el ? el.textContent.trim() : '';
        }

        function copyWebDashboardUrl() {
            const url = webDashboardUrlText();
            if (!url) return;
            const done = () => window.showToast && window.showToast({{ \Illuminate\Support\Js::from(__('تم نسخ رابط لوحة العيادة')) }}, 'success');
            const fallback = () => {
                const area = document.createElement('textarea');
                area.value = url;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                try { document.execCommand('copy'); done(); } catch (e) { window.showToast && window.showToast(url, 'info'); }
                area.remove();
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done).catch(fallback);
            } else {
                fallback();
            }
        }

        function shareWebDashboardUrl() {
            const url = webDashboardUrlText();
            if (!url) return;
            if (navigator.share) {
                navigator.share({ title: {{ \Illuminate\Support\Js::from(__('لوحة تحكم العيادة على الكمبيوتر')) }}, url: url }).catch(() => {});
            } else {
                copyWebDashboardUrl();
            }
        }

        document.addEventListener('DOMContentLoaded', async () => {
            const clinicId = '{{ session('active_clinic_id') ?? ($data['clinic_id'] ?? 0) }}';
            const sessionToken = '{{ $data['api_token'] ?? '' }}';
            const storedToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('sanctum_token') || localStorage.getItem('auth_token') || localStorage.getItem('token');
            const token = sessionToken || storedToken;

            if (token && !localStorage.getItem('myclinic_auth_token')) {
                localStorage.setItem('myclinic_auth_token', token);
            }
            if (clinicId && !localStorage.getItem('myclinic_clinic_id')) {
                localStorage.setItem('myclinic_clinic_id', clinicId);
            }

            const headers = {
                'Accept': 'application/json',
                'X-Clinic-ID': String(clinicId)
            };
            if (token) {
                headers['Authorization'] = `Bearer ${token}`;
            }

            // 🌟 1. استدعاء وعرض بيانات الطبيب من API: GET /api/v1/doctor/settings
            try {
                const response = await fetch('/api/v1/doctor/settings', {
                    headers: headers,
                    credentials: 'same-origin'
                });

                if (response.ok) {
                    const result = await response.json();
                    if (result && result.success && result.data) {
                        const d = result.data;

                        // 1. صورة الطبيب
                        if (d.doctor_avatar) {
                            const avatarEl = document.getElementById('doctor-hero-avatar');
                            if (avatarEl && avatarEl.getAttribute('src') !== d.doctor_avatar) {
                                avatarEl.src = d.doctor_avatar;
                            }
                        }

                        // 2. اسم الطبيب
                        if (d.doctor_name) {
                            const nameEl = document.getElementById('doctor-hero-name');
                            if (nameEl) nameEl.textContent = d.doctor_name;
                        }

                        // 3. التخصص / المسمى الوظيفي للطبيب
                        if (d.doctor_title) {
                            const titleEl = document.getElementById('doctor-hero-title');
                            if (titleEl) titleEl.textContent = d.doctor_title;
                        }

                        // 4. سنوات الخبرة
                        if (d.experience_years !== undefined && d.experience_years !== null) {
                            const expEl = document.getElementById('doctor-hero-experience');
                            if (expEl) expEl.textContent = `${d.experience_years}` + {{ \Illuminate\Support\Js::from(__('+ سنة خبرة')) }};
                        }

                        // 5. عدد الفروع النشطة
                        if (d.branches_count !== undefined && d.branches_count !== null) {
                            const count = parseInt(d.branches_count, 10);
                            let branchesText = {{ \Illuminate\Support\Js::from(__(':count فروع نشطة')) }}.replace(':count', count);
                            if (count === 1) branchesText = {{ \Illuminate\Support\Js::from(__('فرع واحد نشط')) }};
                            else if (count === 2) branchesText = {{ \Illuminate\Support\Js::from(__('فرعان نشطان')) }};
                            const branchEl = document.getElementById('doctor-hero-branches');
                            if (branchEl) branchEl.textContent = branchesText;
                        }

                        // 6. الدرجة العلمية أو التخصص
                        if (d.specialty) {
                            const specEl = document.getElementById('doctor-hero-specialty');
                            if (specEl) specEl.textContent = d.specialty;
                        }
                    }
                }
            } catch (err) {
                console.debug('Doctor settings API hydrate note:', err);
            }

            // 🌟 2. استدعاء وعرض إعدادات المواعيد بالكامل من API: GET /api/v1/clinic/appointment-settings
            try {
                const aptRes = await fetch('/api/v1/clinic/appointment-settings', {
                    headers: headers,
                    credentials: 'same-origin'
                });

                if (aptRes.ok) {
                    const aptJson = await aptRes.json();
                    if (aptJson && aptJson.success && aptJson.data) {
                        const d = aptJson.data;

                        const setVal = (id, val) => {
                            if (id === 'apt-deposit-type') {
                                syncDepositTypeDropdown(val);
                                return;
                            }
                            const el = document.getElementById(id);
                            if (el && val !== undefined && val !== null) el.value = val;
                        };
                        const setChecked = (id, val) => {
                            const el = document.getElementById(id);
                            if (el && val !== undefined && val !== null) el.checked = Boolean(val);
                        };

                        setChecked('apt-is-time-slot-enabled', d.is_time_slot_enabled);
                        setChecked('apt-requires-approval', d.requires_approval);
                        setVal('apt-booking-window-days', d.booking_window_days);
                        setVal('apt-payment-timeout-hours', d.payment_timeout_hours);
                        setVal('apt-followup-window-days', d.followup_window_days);
                        setVal('apt-followup-fee', d.followup_fee);
                        setVal('apt-deposit-type', d.deposit_type || 'none');
                        setVal('apt-deposit-amount', d.deposit_amount || 0);
                        setVal('apt-cancellation-refund-days', d.cancellation_refund_days || 0);
                        setVal('apt-cancellation-refund-hours', d.cancellation_refund_hours || 0);
                    }
                }
            } catch (err) {
                console.debug('Appointment settings GET note:', err);
            }

            // 🌟 إدارة تفاعل القائمة المنسدلة المخصصة لنوع العربون (Custom Dropdown UI)
            function syncDepositTypeDropdown(val) {
                const hiddenInput = document.getElementById('apt-deposit-type');
                const label = document.getElementById('apt-deposit-type-label');
                const menu = document.getElementById('apt-deposit-type-menu');
                if (!hiddenInput) return;
                
                hiddenInput.value = val;
                
                if (menu) {
                    menu.querySelectorAll('.deposit-type-option').forEach(opt => {
                        const optVal = opt.getAttribute('data-val');
                        const isMatch = optVal === val;
                        opt.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                        const chk = opt.querySelector('.deposit-type-check');
                        if (isMatch) {
                            opt.classList.add('bg-clinic-primary/15', 'text-clinic-primary', 'font-black');
                            opt.classList.remove('text-clinic-text');
                            if (chk) chk.classList.replace('opacity-0', 'opacity-100');
                            if (label) {
                                label.textContent = opt.getAttribute('data-label') || opt.textContent.trim();
                            }
                        } else {
                            opt.classList.remove('bg-clinic-primary/15', 'text-clinic-primary', 'font-black');
                            opt.classList.add('text-clinic-text');
                            if (chk) chk.classList.replace('opacity-100', 'opacity-0');
                        }
                    });
                }
            }

            const depositContainer = document.getElementById('apt-deposit-type-container');
            const depositTrigger = document.getElementById('apt-deposit-type-trigger');
            const depositMenu = document.getElementById('apt-deposit-type-menu');
            const depositChevron = document.getElementById('apt-deposit-type-chevron');
            const depositHidden = document.getElementById('apt-deposit-type');

            if (depositTrigger && depositMenu) {
                function toggleDepositMenu(open) {
                    const shouldOpen = open !== undefined ? open : depositMenu.classList.contains('hidden');
                    if (shouldOpen) {
                        depositMenu.classList.remove('hidden');
                        if (depositChevron) depositChevron.classList.add('rotate-180', 'text-clinic-primary');
                        depositTrigger.setAttribute('aria-expanded', 'true');
                        depositTrigger.classList.add('border-clinic-primary');
                    } else {
                        depositMenu.classList.add('hidden');
                        if (depositChevron) depositChevron.classList.remove('rotate-180', 'text-clinic-primary');
                        depositTrigger.setAttribute('aria-expanded', 'false');
                        depositTrigger.classList.remove('border-clinic-primary');
                    }
                }

                depositTrigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleDepositMenu();
                });

                depositMenu.querySelectorAll('.deposit-type-option').forEach(opt => {
                    opt.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const val = opt.getAttribute('data-val');
                        syncDepositTypeDropdown(val);
                        toggleDepositMenu(false);
                        if (depositHidden) {
                            depositHidden.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                });

                document.addEventListener('click', (e) => {
                    if (depositContainer && !depositContainer.contains(e.target)) {
                        toggleDepositMenu(false);
                    }
                });
            }

            // 🌟 3. تعديل وتحديث إعدادات المواعيد بالكامل عبر API: PUT /api/v1/clinic/appointment-settings
            async function saveAppointmentSettingsViaApi() {
                const payload = {
                    is_time_slot_enabled: document.getElementById('apt-is-time-slot-enabled')?.checked ?? false,
                    requires_approval: document.getElementById('apt-requires-approval')?.checked ?? false,
                    booking_window_days: parseInt(document.getElementById('apt-booking-window-days')?.value, 10) || 30,
                    payment_timeout_hours: parseInt(document.getElementById('apt-payment-timeout-hours')?.value, 10) || 10,
                    followup_window_days: parseInt(document.getElementById('apt-followup-window-days')?.value, 10) || 14,
                    followup_fee: parseFloat(document.getElementById('apt-followup-fee')?.value) || 0,
                    deposit_type: document.getElementById('apt-deposit-type')?.value || 'none',
                    deposit_amount: parseFloat(document.getElementById('apt-deposit-amount')?.value) || 0,
                    cancellation_refund_days: parseInt(document.getElementById('apt-cancellation-refund-days')?.value, 10) || 0,
                    cancellation_refund_hours: parseInt(document.getElementById('apt-cancellation-refund-hours')?.value, 10) || 0,
                };

                try {
                    const res = await fetch('/api/v1/clinic/appointment-settings', {
                        method: 'PUT',
                        headers: {
                            ...headers,
                            'Content-Type': 'application/json'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });
                    const resData = await res.json();
                    return res.ok && resData && resData.success;
                } catch (e) {
                    console.debug('Appointment settings PUT note:', e);
                    return false;
                }
            }

            // الاستماع لتغيير أي من حقول إعدادات المواعيد وتحديثها فوراً عبر PUT
            const aptFieldIds = [
                'apt-is-time-slot-enabled',
                'apt-requires-approval',
                'apt-booking-window-days',
                'apt-payment-timeout-hours',
                'apt-followup-window-days',
                'apt-followup-fee',
                'apt-deposit-type',
                'apt-deposit-amount',
                'apt-cancellation-refund-days',
                'apt-cancellation-refund-hours'
            ];

            aptFieldIds.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('change', () => {
                        saveAppointmentSettingsViaApi();
                    });
                }
            });

            // التزامن عند إرسال النموذج الرئيسي
            const settingsForm = document.getElementById('doctor-settings-form');
            if (settingsForm) {
                settingsForm.addEventListener('submit', () => {
                    saveAppointmentSettingsViaApi();
                    saveVideoSettingsViaApi();
                });
            }

            // 🌟 4. استدعاء وعرض إعدادات استشارات الفيديو بالكامل من API: GET /api/v1/clinic/video-settings
            try {
                const vidRes = await fetch('/api/v1/clinic/video-settings', {
                    headers: headers,
                    credentials: 'same-origin'
                });

                if (vidRes.ok) {
                    const vidJson = await vidRes.json();
                    if (vidJson && vidJson.success && vidJson.data) {
                        const vd = vidJson.data;

                        const setVidChecked = (id, val) => {
                            const el = document.getElementById(id);
                            if (el && val !== undefined && val !== null) el.checked = Boolean(val);
                        };
                        const setVidVal = (id, val) => {
                            if (id === 'vid-booking-mode') {
                                syncVideoBookingModeDropdown(val);
                                return;
                            }
                            const el = document.getElementById(id);
                            if (el && val !== undefined && val !== null) el.value = val;
                        };

                        setVidChecked('vid-is-enabled', vd.is_enabled);
                        setVidVal('vid-booking-mode', vd.booking_mode || 'require_approval');
                        setVidVal('vid-consultation-fee', vd.consultation_fee);
                        setVidVal('vid-duration-minutes', vd.duration_minutes);
                        setVidVal('vid-payment-window-hours', vd.payment_window_hours);
                        setVidVal('vid-change-window-days', vd.change_window_days);
                        setVidVal('vid-extension-minutes', vd.extension_minutes);
                    }
                }
            } catch (err) {
                console.debug('Video settings GET note:', err);
            }

            // 🌟 إدارة تفاعل القائمة المنسدلة المخصصة لنمط حجز الفيديو (Custom Dropdown UI)
            function syncVideoBookingModeDropdown(val) {
                const hiddenInput = document.getElementById('vid-booking-mode');
                const label = document.getElementById('vid-booking-mode-label');
                const menu = document.getElementById('vid-booking-mode-menu');
                if (!hiddenInput) return;
                
                hiddenInput.value = val;
                
                if (menu) {
                    menu.querySelectorAll('.vid-booking-mode-option').forEach(opt => {
                        const optVal = opt.getAttribute('data-val');
                        const isMatch = optVal === val;
                        opt.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                        const chk = opt.querySelector('.vid-booking-check');
                        if (isMatch) {
                            opt.classList.add('bg-clinic-primary/15', 'text-clinic-primary', 'font-black');
                            opt.classList.remove('text-clinic-text');
                            if (chk) chk.classList.replace('opacity-0', 'opacity-100');
                            if (label) {
                                label.textContent = opt.getAttribute('data-label') || opt.textContent.trim();
                            }
                        } else {
                            opt.classList.remove('bg-clinic-primary/15', 'text-clinic-primary', 'font-black');
                            opt.classList.add('text-clinic-text');
                            if (chk) chk.classList.replace('opacity-100', 'opacity-0');
                        }
                    });
                }
            }

            const vidBookingContainer = document.getElementById('vid-booking-mode-container');
            const vidBookingTrigger = document.getElementById('vid-booking-mode-trigger');
            const vidBookingMenu = document.getElementById('vid-booking-mode-menu');
            const vidBookingChevron = document.getElementById('vid-booking-mode-chevron');
            const vidBookingHidden = document.getElementById('vid-booking-mode');

            if (vidBookingTrigger && vidBookingMenu) {
                function toggleVidBookingMenu(open) {
                    const shouldOpen = open !== undefined ? open : vidBookingMenu.classList.contains('hidden');
                    if (shouldOpen) {
                        vidBookingMenu.classList.remove('hidden');
                        if (vidBookingChevron) vidBookingChevron.classList.add('rotate-180', 'text-clinic-primary');
                        vidBookingTrigger.setAttribute('aria-expanded', 'true');
                        vidBookingTrigger.classList.add('border-clinic-primary');
                    } else {
                        vidBookingMenu.classList.add('hidden');
                        if (vidBookingChevron) vidBookingChevron.classList.remove('rotate-180', 'text-clinic-primary');
                        vidBookingTrigger.setAttribute('aria-expanded', 'false');
                        vidBookingTrigger.classList.remove('border-clinic-primary');
                    }
                }

                vidBookingTrigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    toggleVidBookingMenu();
                });

                vidBookingMenu.querySelectorAll('.vid-booking-mode-option').forEach(opt => {
                    opt.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const val = opt.getAttribute('data-val');
                        syncVideoBookingModeDropdown(val);
                        toggleVidBookingMenu(false);
                        if (vidBookingHidden) {
                            vidBookingHidden.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                });

                document.addEventListener('click', (e) => {
                    if (vidBookingContainer && !vidBookingContainer.contains(e.target)) {
                        toggleVidBookingMenu(false);
                    }
                });
            }

            // 🌟 5. تعديل وتحديث إعدادات استشارات الفيديو بالكامل عبر API: PUT /api/v1/clinic/video-settings
            async function saveVideoSettingsViaApi() {
                const payload = {
                    is_enabled: document.getElementById('vid-is-enabled')?.checked ?? true,
                    booking_mode: document.getElementById('vid-booking-mode')?.value || 'require_approval',
                    consultation_fee: parseFloat(document.getElementById('vid-consultation-fee')?.value) || 0,
                    duration_minutes: parseInt(document.getElementById('vid-duration-minutes')?.value, 10) || 30,
                    payment_window_hours: parseInt(document.getElementById('vid-payment-window-hours')?.value, 10) || 3,
                    change_window_days: Math.max(0, parseInt(document.getElementById('vid-change-window-days')?.value, 10) || 0),
                    on_time_up: document.getElementById('vid-on-time-up')?.value === 'end' ? 'end' : 'continue',
                    extension_minutes: Math.min(30, Math.max(1, parseInt(document.getElementById('vid-extension-minutes')?.value, 10) || 10)),
                };

                try {
                    const res = await fetch('/api/v1/clinic/video-settings', {
                        method: 'PUT',
                        headers: {
                            ...headers,
                            'Content-Type': 'application/json'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });
                    const resData = await res.json();
                    return res.ok && resData && resData.success;
                } catch (e) {
                    console.debug('Video settings PUT note:', e);
                    return false;
                }
            }

            const vidFieldIds = [
                'vid-is-enabled',
                'vid-booking-mode',
                'vid-consultation-fee',
                'vid-duration-minutes',
                'vid-payment-window-hours',
                'vid-change-window-days',
                'vid-extension-minutes'
            ];

            // When the consultation time is up: continue / end (two-button switch).
            document.querySelectorAll('.vid-on-time-up-opt').forEach(btn => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById('vid-on-time-up');
                    if (!input || input.value === btn.dataset.val) return;
                    input.value = btn.dataset.val;
                    document.querySelectorAll('.vid-on-time-up-opt').forEach(b => {
                        const on = b === btn;
                        b.classList.toggle('bg-clinic-primary', on);
                        b.classList.toggle('text-white', on);
                        b.classList.toggle('shadow-xs', on);
                        b.classList.toggle('text-clinic-muted', !on);
                    });
                    document.getElementById('vid-extension-row')?.classList.toggle('hidden', btn.dataset.val !== 'continue');
                    saveVideoSettingsViaApi();
                });
            });

            vidFieldIds.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('change', () => {
                        saveVideoSettingsViaApi();
                    });
                }
            });
        });
    </script>
    @endpush
</x-mobile.layout>
