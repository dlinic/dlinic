<x-mobile.layout :activeTab="'schedules'">
    <x-slot:title>{{ __('مواعيد العمل والفروع | لوحة إدارة الطبيب') }}</x-slot:title>

    @php
        // A nurse (or anyone) with "view own schedule" only sees the hours; saving needs manage_branch_schedule (the API refuses otherwise).
        $scheduleStaff = auth('staff')->user();
        $canEditSchedule = $scheduleStaff && ($scheduleStaff->staff_type === 'doctor'
            || $scheduleStaff->hasPermission('manage_branch_schedule')
            || $scheduleStaff->hasPermission('manage_clinic_settings'));
    @endphp
    @unless ($canEditSchedule)
        <style>
            .schedules-readonly [onclick*="openAddBranchModal"], .schedules-readonly #save-schedules-btn,
            .schedules-readonly [onclick*="openAddExceptionModal"], .schedules-readonly #save-online-hours-btn,
            .schedules-readonly .exception-item button, .schedules-readonly .week-editor button { display: none !important; }
            .schedules-readonly .week-editor input, .schedules-readonly .week-editor select { pointer-events: none; }
        </style>
    @endunless
    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg {{ $canEditSchedule ? '' : 'schedules-readonly' }}">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('مواعيد العمل والفروع')" :subtitle="__('إدارة أيام وساعات الكشف وفترات الانتظار')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Branch Tabs Switcher -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-2 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-start">
            <div id="branch-tabs-container" class="flex items-center gap-2 overflow-x-auto hide-scrollbar w-full">
                @foreach ($data['branches'] as $idx => $b)
                    <button type="button" data-branch-index="{{ $idx }}" class="branch-tab-btn flex-1 text-xs font-black py-2.5 px-3 rounded-2xl whitespace-nowrap transition-all cursor-pointer {{ $idx === 0 ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60' }}">
                        {{ $b['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- 🔹 Main Schedules Content -->
        <div class="p-4 space-y-4 pb-32 text-start">

            <!-- شريط العنوان وزر الإضافة السريع -->
            <div class="flex items-center justify-between px-1">
                <div>
                    <h4 class="text-xs font-black text-clinic-text">{{ __('فروع ومواعيد العيادة') }}</h4>
                    <span class="text-[10px] text-clinic-muted font-bold block">{{ __('إدارة الجداول الزمنية لكل فرع') }}</span>
                </div>
                <button type="button" data-on-click="openAddBranchModal()" class="flex items-center gap-1 text-xs font-black text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary/20 px-3 py-1.5 rounded-xl border border-clinic-primary/20 shadow-2xs transition-all cursor-pointer active:scale-95">
                    <span class="material-symbols-outlined text-[15px]">add</span>
                    <span>{{ __('إضافة فرع جديد') }}</span>
                </button>
            </div>

            @unless ($canEditSchedule)
                <div class="flex items-center gap-2 bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3 py-2.5 text-[11px] font-bold text-clinic-muted">
                    <span class="material-symbols-outlined text-[17px] text-clinic-primary">visibility</span>
                    <span>{{ __('المواعيد للعرض بس. تعديلها من حساب الدكتور.') }}</span>
                </div>
            @endunless

            <div id="branch-panels-wrapper" class="space-y-4">
                @foreach ($data['branches'] as $idx => $currentBranch)
                    <div class="branch-panel space-y-4 {{ $idx === 0 ? '' : 'hidden' }}" id="branch-panel-{{ $idx }}" data-branch-id="{{ $currentBranch['id'] }}">
                        <!-- كارت ملخص الفرع -->
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2.5">
                            <div class="flex items-start justify-between">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[18px]">domain</span>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-black text-clinic-text">{{ $currentBranch['name'] }}</h4>
                                            <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $currentBranch['address'] }}</p>
                                        </div>
                                    </div>
                                    
                                    @if(!empty($currentBranch['phone']))
                                        <div class="flex items-center gap-1 text-[10px] text-clinic-muted font-mono font-bold pt-0.5">
                                            <span class="material-symbols-outlined text-[13px] text-clinic-primary">call</span>
                                            <span dir="ltr">{{ $currentBranch['phone'] }}</span>
                                        </div>
                                    @endif
                                </div>

                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                                    {{ __('مفتوح للعمل') }}
                                </span>
                            </div>

                            @if(!empty($currentBranch['google_maps_url']) || (!empty($currentBranch['latitude']) && !empty($currentBranch['longitude'])))
                                <div class="flex items-center gap-2 pt-1 border-t border-clinic-border/40">
                                    @if(!empty($currentBranch['google_maps_url']))
                                        <a href="{{ $currentBranch['google_maps_url'] }}" target="_blank" rel="noopener noreferrer" class="text-[10px] font-bold text-clinic-primary hover:underline flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">map</span>
                                            <span>{{ __('خرائط جوجل') }}</span>
                                        </a>
                                    @endif
                                    @if(!empty($currentBranch['latitude']) && !empty($currentBranch['longitude']))
                                        <span class="text-[9px] font-mono text-clinic-muted" dir="ltr">
                                            ({{ $currentBranch['latitude'] }}, {{ $currentBranch['longitude'] }})
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- جدول أيام الأسبوع: كل يوم بفتراته، تتعدل من هنا وتتحفظ بزر الحفظ -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between px-1">
                                <h5 class="text-xs font-black text-clinic-text">{{ __('جدول مواعيد الأسبوع') }}</h5>
                                <span class="text-[9px] text-clinic-muted font-bold">{{ __('فتح أو قفل الأيام وتعديل الفترات') }}</span>
                            </div>
                            <div class="week-editor space-y-2" data-days='@json($currentBranch['working_days'] ?? [])'></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- زر الحفظ والتطبيق -->
            <div class="-mt-1">
                <button type="button" id="save-schedules-btn" data-on-click="saveCurrentBranchSchedule()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span id="save-schedules-btn-text">{{ __('حفظ وتطبيق مواعيد العمل') }}</span>
                </button>
            </div>

            <!-- 🔹 قسم الاستثناءات والإجازات الطارئة (متوافق مع /api/v1/schedules/exceptions) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">event_busy</span>
                        </div>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">{{ __('الإجازات والاستثناءات الطارئة') }}</h5>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('إيقاف الحجز في تواريخ معينة أو تعديل أوقات الدوام') }}</span>
                        </div>
                    </div>

                    <!-- زر إضافة استثناء جديد -->
                    <button type="button" data-on-click="openAddExceptionModal()" class="flex items-center gap-1 text-[11px] font-black text-amber-600 dark:text-amber-400 bg-amber-500/10 hover:bg-amber-500/20 px-2.5 py-1.5 rounded-xl border border-amber-500/20 transition-all cursor-pointer active:scale-95 shrink-0">
                        <span class="material-symbols-outlined text-[15px]">add</span>
                        <span>{{ __('إضافة استثناء') }}</span>
                    </button>
                </div>

                <!-- قائمة الاستثناءات -->
                <div id="exceptions-list" class="space-y-2 pt-1">
                    @forelse ($data['exceptions'] ?? [] as $exc)
                        <div class="exception-item bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/70 flex items-start justify-between gap-2.5 transition-all" data-exception-id="{{ $exc['id'] }}">
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-[18px] {{ $exc['is_closed'] ? 'text-rose-500' : 'text-amber-500' }} mt-0.5">
                                    {{ $exc['is_closed'] ? 'cancel' : 'schedule' }}
                                </span>
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-xs font-black text-clinic-text">{{ $exc['reason'] ?: __('إجازة طارئة') }}</span>
                                        @if($exc['is_closed'])
                                            <span class="text-[9px] font-bold px-2 py-0.2 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                                {{ __('إغلاق كامل / إيقاف الحجز') }}
                                            </span>
                                        @else
                                            <span class="text-[9px] font-bold px-2 py-0.2 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                {{ __('مواعيد معدّلة') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 text-[10px] text-clinic-muted font-bold flex-wrap">
                                        @if(!empty($exc['branch_name']))
                                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-card border border-clinic-border/60 text-clinic-primary">
                                                {{ $exc['branch_name'] }}
                                            </span>
                                            <span>•</span>
                                        @endif
                                        <span class="flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[13px]">calendar_today</span>
                                            <span class="font-mono" dir="ltr">{{ $exc['date'] }}</span>
                                        </span>
                                        @if(!$exc['is_closed'] && !empty($exc['start_time']))
                                            <span>•</span>
                                            <span class="font-mono text-clinic-primary" dir="ltr">
                                                {{ $exc['start_time'] }} - {{ $exc['end_time'] }}
                                            </span>
                                        @endif
                                        @if(!empty($exc['capacity']))
                                            <span>•</span>
                                            <span>{{ __('سعة') }} {{ $exc['capacity'] }} {{ __('كشف') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <button type="button" data-on-click="deleteException(this)" class="w-7 h-7 rounded-lg bg-clinic-card hover:bg-rose-500/10 text-clinic-muted hover:text-rose-500 border border-clinic-border/60 flex items-center justify-center transition-colors cursor-pointer shrink-0" title="{{ __('حذف الاستثناء') }}">
                                <span class="material-symbols-outlined text-[15px]">delete</span>
                            </button>
                        </div>
                    @empty
                        <div id="no-exceptions-msg" class="text-center py-4 bg-clinic-bg-subtle rounded-2xl border border-dashed border-clinic-border/70 text-clinic-muted">
                            <span class="material-symbols-outlined text-[24px] text-clinic-muted/60 block mb-1">event_available</span>
                            <p class="text-xs font-bold">{{ __('لا توجد إجازات أو استثناءات مسجلة حالياً') }}</p>
                            <p class="text-[10px] text-clinic-muted/80 mt-0.5">{{ __('يمكنك إضافة إجازة مؤقتة أو ساعات عمل مخصصة ليوم محدد') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

            @if (!empty($data['online']))
                <!-- مواعيد الاستشارات الأونلاين: جدول منفصل عن مواعيد الفروع، بأيامه وفتراته -->
                <div class="online-panel bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3"
                     data-clinic-staff-id="{{ $data['online']['clinic_staff_id'] ?? '' }}"
                     data-slot-duration="{{ $data['online']['slot_duration'] ?? 30 }}">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">video_camera_front</span>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-black text-clinic-text">{{ __('مواعيد الاستشارات الأونلاين') }}</h4>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('أيام وساعات منفصلة عن مواعيد الفروع. مدة الاستشارة من الإعدادات: :minutes دقيقة', ['minutes' => $data['online']['slot_duration'] ?? 30]) }}</span>
                        </div>
                    </div>
                    <div class="week-editor space-y-2" data-days='@json($data['online']['working_days'] ?? [])'></div>
                    <button type="button" id="save-online-hours-btn" data-on-click="saveOnlineHours()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span id="save-online-hours-btn-text">{{ __('حفظ مواعيد الأونلاين') }}</span>
                    </button>
                </div>
            @endif

        </div>

        <!-- 🔹 مودال إضافة فرع جديد (Add Branch Modal Popup) -->
        <div id="add-branch-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div id="add-branch-card" class="w-full max-w-md bg-clinic-card border-t sm:border border-clinic-border rounded-t-[32px] sm:rounded-3xl p-5 space-y-4 transform translate-y-full sm:translate-y-0 transition-transform duration-300 max-h-[90vh] overflow-y-auto text-start shadow-2xl">
                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">add_business</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('إضافة فرع جديد') }}</h3>
                            <p class="text-[9px] text-clinic-muted font-bold mt-0.5">{{ __('تسجيل بيانات وموقع الفرع الجديد') }}</p>
                        </div>
                    </div>
                    <button type="button" data-on-click="closeAddBranchModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <!-- نموذج إضافة الفرع -->
                <form id="add-branch-form" data-on-submit="handleAddBranchSubmit(event)" class="space-y-3.5 text-start">
                    @csrf

                    <!-- 1. اسم الفرع -->
                    <div>
                        <label for="branch-name-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                            {{ __('اسم الفرع') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="text" id="branch-name-input" name="name" required placeholder="{{ __('مثال: فرع مدينة نصر (شارع عباس العقاد)') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9" />
                            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">business</span>
                        </div>
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="branch-name-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('اسم الفرع') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="branch-name-en-input" name="name_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <!-- 2. رقم تليفون الفرع -->
                    <div>
                        <label for="branch-phone-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                            {{ __('رقم تليفون الفرع') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="tel" id="branch-phone-input" name="phone" required placeholder="{{ __('01xxxxxxxxx أو 02xxxxxxxx') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-start pr-9" />
                            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">call</span>
                        </div>
                    </div>

                    <!-- 3. العنوان التفصيلي -->
                    <div>
                        <label for="branch-address-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                            {{ __('العنوان بالتفصيل') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <textarea id="branch-address-input" name="address" rows="2" required placeholder="{{ __('مثال: شارع النصر، أمام جراند مول، الدور الرابع، عيادة 402') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9 resize-none"></textarea>
                            <span class="material-symbols-outlined absolute right-2.5 top-2.5 text-clinic-muted text-[18px]">location_on</span>
                        </div>
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="branch-address-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('العنوان بالتفصيل') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="branch-address-en-input" name="address_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        @endif
                    </div>

                    <!-- 4. رابط خرائط جوجل -->
                    <div>
                        <label for="branch-maps-url-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                            {{ __('رابط خرائط جوجل (Google Maps URL)') }}
                        </label>
                        <div class="relative">
                            <input type="url" id="branch-maps-url-input" name="google_maps_url" placeholder="{{ __('https://maps.app.goo.gl/... أو https://goo.gl/maps/...') }}" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left pl-9" />
                            <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">map</span>
                        </div>
                    </div>

                    <!-- 5. خط الطول وخط العرض -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="branch-lat-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                                {{ __('خط العرض (Latitude)') }}
                            </label>
                            <div class="relative">
                                <input type="number" step="any" id="branch-lat-input" name="latitude" placeholder="30.0444" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left pl-8" />
                                <span class="material-symbols-outlined absolute left-2 top-1/2 -translate-y-1/2 text-clinic-muted text-[16px]">my_location</span>
                            </div>
                        </div>
                        <div>
                            <label for="branch-lng-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                                {{ __('خط الطول (Longitude)') }}
                            </label>
                            <div class="relative">
                                <input type="number" step="any" id="branch-lng-input" name="longitude" placeholder="31.2357" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left pl-8" />
                                <span class="material-symbols-outlined absolute left-2 top-1/2 -translate-y-1/2 text-clinic-muted text-[16px]">explore</span>
                            </div>
                        </div>
                    </div>

                    <!-- أزرار الحفظ والإلغاء -->
                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" id="submit-branch-btn" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                            <span>{{ __('حفظ وإضافة الفرع') }}</span>
                        </button>
                        <button type="button" data-on-click="closeAddBranchModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text border border-clinic-border/60 transition-colors cursor-pointer">
                            {{ __('إلغاء') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 🔹 مودال إضافة إجازة أو استثناء طارئ (Add Exception Modal Popup) متوافق مع /api/v1/schedules/exceptions -->
        <div id="add-exception-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div id="add-exception-card" class="w-full max-w-md bg-clinic-card border-t sm:border border-clinic-border rounded-t-[32px] sm:rounded-3xl p-5 space-y-4 transform translate-y-full sm:translate-y-0 transition-transform duration-300 max-h-[90vh] overflow-y-auto text-start shadow-2xl">
                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">event_busy</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('إضافة إجازة أو استثناء طارئ') }}</h3>
                            <p class="text-[9px] text-clinic-muted font-bold mt-0.5">{{ __('إيقاف الحجز في موعد محدد أو تعديل ساعات العمل') }}</p>
                        </div>
                    </div>
                    <button type="button" data-on-click="closeAddExceptionModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <!-- نموذج إضافة الاستثناء -->
                <form id="add-exception-form" data-on-submit="handleAddExceptionSubmit(event)" class="space-y-3.5 text-start">
                    <!-- 1. الفرع المستهدف -->
                    <div>
                        <label for="exception-branch-id" class="text-[10px] font-black text-clinic-muted block mb-1">
                            {{ __('الفرع المستهدف') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select id="exception-branch-id" name="branch_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9 appearance-none">
                                <option value="">{{ __('كل الفروع (عام للعيادة)') }}</option>
                                @foreach($data['branches'] ?? [] as $b)
                                    <option value="{{ $b['id'] }}">{{ $b['name'] }}</option>
                                @endforeach
                            </select>
                            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px] pointer-events-none">domain</span>
                            <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[16px] pointer-events-none">expand_more</span>
                        </div>
                    </div>

                    <!-- 2. تاريخ الإجازة / الاستثناء -->
                    <div>
                        <label for="exception-date-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                            {{ __('التاريخ') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="date" id="exception-date-input" name="date" required value="{{ date('Y-m-d') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9" />
                            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">calendar_today</span>
                        </div>
                    </div>

                    <!-- 3. نوع الاستثناء (إغلاق كامل / ساعات عمل خاصة) -->
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1.5">
                            {{ __('طبيعة الاستثناء') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/50 transition-all has-[:checked]:border-rose-500 has-[:checked]:bg-rose-500/10">
                                <input type="radio" name="is_closed" value="1" checked data-on-change="toggleCustomTimesWrapper(true)" class="accent-rose-500" />
                                <div>
                                    <span class="text-xs font-black text-clinic-text block">{{ __('إغلاق كامل') }}</span>
                                    <span class="text-[9px] text-clinic-muted font-bold block">{{ __('إيقاف الحجز كلياً') }}</span>
                                </div>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/50 transition-all has-[:checked]:border-amber-500 has-[:checked]:bg-amber-500/10">
                                <input type="radio" name="is_closed" value="0" data-on-change="toggleCustomTimesWrapper(false)" class="accent-amber-500" />
                                <div>
                                    <span class="text-xs font-black text-clinic-text block">{{ __('ساعات مخصصة') }}</span>
                                    <span class="text-[9px] text-clinic-muted font-bold block">{{ __('تعديل الدوام والسعة') }}</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- 4. أوقات وسعة العمل الاستثنائية (تظهر فقط عند اختيار ساعات مخصصة) -->
                    <div id="exception-custom-times-wrapper" class="hidden space-y-3 p-3 rounded-2xl bg-amber-500/5 border border-amber-500/20">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="exception-start-time" class="text-[10px] font-black text-clinic-muted block mb-1">
                                    {{ __('من الساعة') }}
                                </label>
                                <input type="time" id="exception-start-time" name="start_time" value="17:00" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center" />
                            </div>
                            <div>
                                <label for="exception-end-time" class="text-[10px] font-black text-clinic-muted block mb-1">
                                    {{ __('إلى الساعة') }}
                                </label>
                                <input type="time" id="exception-end-time" name="end_time" value="21:00" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center" />
                            </div>
                        </div>
                        <div>
                            <label for="exception-capacity" class="text-[10px] font-black text-clinic-muted block mb-1">
                                {{ __('الحد الأقصى للكشوفات (السعة)') }}
                            </label>
                            <input type="number" id="exception-capacity" name="capacity" min="1" max="100" placeholder="{{ __('مثال: 10') }}" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-1.5 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>
                    </div>

                    <!-- 5. سبب الإجازة أو الاستثناء -->
                    <div>
                        <label for="exception-reason-input" class="text-[10px] font-black text-clinic-muted block mb-1">
                            {{ __('سبب الاستثناء / الإجازة') }}
                        </label>
                        <div class="relative">
                            <input type="text" id="exception-reason-input" name="reason" placeholder="{{ __('مثال: حضور مؤتمر طبي، إجازة رسمية، ظرف طارئ...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pr-9" />
                            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">info</span>
                        </div>
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="exception-reason-input-en" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('سبب الاستثناء / الإجازة') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="exception-reason-input-en" name="reason_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <!-- أزرار الحفظ والإلغاء -->
                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" id="submit-exception-btn" class="flex-1 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer text-xs">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            <span>{{ __('حفظ الاستثناء') }}</span>
                        </button>
                        <button type="button" data-on-click="closeAddExceptionModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text border border-clinic-border/60 transition-colors cursor-pointer">
                            {{ __('إلغاء') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 🔹 مودال تأكيد حذف الاستثناء (Delete Confirmation Modal Popup) -->
        <div id="delete-confirm-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div id="delete-confirm-card" class="w-full max-w-sm bg-clinic-card border-t sm:border border-clinic-border rounded-t-[32px] sm:rounded-3xl p-5 space-y-4 transform translate-y-full sm:translate-y-0 transition-transform duration-300 text-start shadow-2xl">
                <!-- رأس ورسالة التأكيد -->
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[24px]">delete_forever</span>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-xs font-black text-clinic-text">{{ __('تأكيد حذف الاستثناء') }}</h3>
                        <p class="text-[11px] text-clinic-muted font-bold leading-relaxed">
                            {{ __('هل أنت متأكد من حذف هذا الاستثناء؟ سيتم إلغاء الإجازة أو التعديل واستعادة جدول مواعيد العمل الطبيعي.') }}
                        </p>
                    </div>
                </div>

                <!-- أزرار الإجراء -->
                <div class="pt-2 flex items-center gap-2">
                    <button type="button" id="confirm-delete-btn" data-on-click="executeDeleteException()" class="flex-1 bg-rose-500 hover:bg-rose-600 text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">delete</span>
                        <span id="confirm-delete-btn-text">{{ __('نعم، حذف الاستثناء') }}</span>
                    </button>
                    <button type="button" data-on-click="closeDeleteConfirmModal()" class="bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text text-xs font-bold py-3 px-4 rounded-2xl border border-clinic-border/60 transition-colors cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            // إعدادات وبيانات المصادقة لربط الـ APIs
            const clinicId = '{{ $data["clinic_id"] ?? 0 }}';
            const serverToken = '{{ $data["api_token"] ?? session("auth_token") ?? session("token") ?? "" }}';
            const csrfToken = '{{ csrf_token() }}';
            const storedToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('sanctum_token') || localStorage.getItem('auth_token') || localStorage.getItem('token');
            const authToken = serverToken || storedToken || '';

            if (serverToken && !localStorage.getItem('myclinic_auth_token')) {
                localStorage.setItem('myclinic_auth_token', serverToken);
            }

            // ترويسات الطلبات الموحدة لكافة الـ APIs
            function getApiHeaders() {
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Clinic-ID': String(clinicId),
                    'X-CSRF-TOKEN': csrfToken
                };
                if (authToken) {
                    headers['Authorization'] = 'Bearer ' + authToken;
                }
                return headers;
            }

            // إشعار التنبيه الموحد
            function toast(msg, type = 'info') {
                if (typeof window.showToast === 'function') {
                    window.showToast(msg, type);
                } else if (typeof showToast === 'function') {
                    showToast(msg, type);
                } else {
                    console.log(`[Toast ${type}]: ${msg}`);
                }
            }

            // 1. تهيئة وتفعيل التبديل بين تبويبات الفروع
            function initBranchTabs() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabButtons = root.querySelectorAll('.branch-tab-btn');
                const panels = root.querySelectorAll('.branch-panel');

                if (!tabButtons || tabButtons.length === 0) return;

                tabButtons.forEach(btn => {
                    btn.onclick = function () {
                        const idx = this.getAttribute('data-branch-index');
                        tabButtons.forEach(b => {
                            b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted');

                        panels.forEach(p => p.classList.add('hidden'));
                        const targetPanel = root.querySelector('#branch-panel-' + idx);
                        if (targetPanel) targetPanel.classList.remove('hidden');
                    };
                });
            }

            // 2. دوال فتح وإغلاق مودال إضافة فرع جديد
            window.openAddBranchModal = function () {
                const modal = document.getElementById('add-branch-modal');
                const card = document.getElementById('add-branch-card');
                if (!modal || !card) return;

                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    card.classList.remove('translate-y-full');
                    card.classList.add('translate-y-0');
                }, 10);
            };

            window.closeAddBranchModal = function () {
                const modal = document.getElementById('add-branch-modal');
                const card = document.getElementById('add-branch-card');
                if (!modal || !card) return;

                card.classList.remove('translate-y-0');
                card.classList.add('translate-y-full');
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                }, 300);
            };

            const branchModalEl = document.getElementById('add-branch-modal');
            if (branchModalEl) {
                branchModalEl.addEventListener('click', function (e) {
                    if (e.target === branchModalEl) closeAddBranchModal();
                });
            }

            // 3. دوال فتح وإغلاق مودال إضافة استثناء طارئ
            window.openAddExceptionModal = function () {
                const modal = document.getElementById('add-exception-modal');
                const card = document.getElementById('add-exception-card');
                if (!modal || !card) return;

                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    card.classList.remove('translate-y-full');
                    card.classList.add('translate-y-0');
                }, 10);
            };

            window.closeAddExceptionModal = function () {
                const modal = document.getElementById('add-exception-modal');
                const card = document.getElementById('add-exception-card');
                if (!modal || !card) return;

                card.classList.remove('translate-y-0');
                card.classList.add('translate-y-full');
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                }, 300);
            };

            window.toggleCustomTimesWrapper = function (isClosed) {
                const wrapper = document.getElementById('exception-custom-times-wrapper');
                if (!wrapper) return;
                if (isClosed) {
                    wrapper.classList.add('hidden');
                } else {
                    wrapper.classList.remove('hidden');
                }
            };

            const excModalEl = document.getElementById('add-exception-modal');
            if (excModalEl) {
                excModalEl.addEventListener('click', function (e) {
                    if (e.target === excModalEl) closeAddExceptionModal();
                });
            }

            // 4. دوال فتح وإغلاق مودال تأكيد حذف الاستثناء
            let pendingDeleteException = { item: null, btn: null, id: null };

            window.openDeleteConfirmModal = function () {
                const modal = document.getElementById('delete-confirm-modal');
                const card = document.getElementById('delete-confirm-card');
                if (!modal || !card) return;

                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    card.classList.remove('translate-y-full');
                    card.classList.add('translate-y-0');
                }, 10);
            };

            window.closeDeleteConfirmModal = function () {
                const modal = document.getElementById('delete-confirm-modal');
                const card = document.getElementById('delete-confirm-card');
                if (!modal || !card) return;

                card.classList.remove('translate-y-0');
                card.classList.add('translate-y-full');
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                }, 300);
            };

            const delModalEl = document.getElementById('delete-confirm-modal');
            if (delModalEl) {
                delModalEl.addEventListener('click', function (e) {
                    if (e.target === delModalEl) closeDeleteConfirmModal();
                });
            }

            // 5. Weekly hours: each day with its shifts. The editor is built from the data the
            // server sent (data-days on .week-editor) and saved through POST /api/v1/schedules,
            // which replaces the branch's shifts and keeps each shift's slot length and capacity.
            const WEEK_DAYS = {{ \Illuminate\Support\Js::from([
                ['key' => 'saturday', 'label' => __('السبت')],
                ['key' => 'sunday', 'label' => __('الأحد')],
                ['key' => 'monday', 'label' => __('الإثنين')],
                ['key' => 'tuesday', 'label' => __('الثلاثاء')],
                ['key' => 'wednesday', 'label' => __('الأربعاء')],
                ['key' => 'thursday', 'label' => __('الخميس')],
                ['key' => 'friday', 'label' => __('الجمعة')],
            ]) }};
            const WEEK_TEXT = {{ \Illuminate\Support\Js::from([
                'am' => __('ص'),
                'pm' => __('م'),
                'closed' => __('عطلة العيادة'),
                'online_closed' => __('لا يوجد استشارة أونلاين اليوم'),
                'from' => __('من الساعة'),
                'to' => __('إلى الساعة'),
                'add_shift' => __('إضافة فترة'),
                'remove_shift' => __('حذف الفترة'),
                'shift_start' => __('بداية الفترة'),
                'shift_end' => __('نهاية الفترة'),
                'end_after_start' => __('نهاية الفترة لازم تكون بعد بدايتها.'),
                'overlap' => __('فيه فترتين متداخلين في نفس اليوم.'),
                'one_day_open' => __('لازم يكون فيه يوم واحد مفتوح على الأقل.'),
            ]) }};

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            }

            function timeLabel(hhmm) {
                const [h, m] = String(hhmm).split(':').map(Number);
                const h12 = ((h + 11) % 12) + 1;
                return String(h12).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ' ' + (h < 12 ? WEEK_TEXT.am : WEEK_TEXT.pm);
            }

            // Every 15 minutes, plus the value itself if it is off that grid.
            function timeOptions(selected) {
                const values = [];
                for (let mins = 0; mins < 24 * 60; mins += 15) {
                    values.push(String(Math.floor(mins / 60)).padStart(2, '0') + ':' + String(mins % 60).padStart(2, '0'));
                }
                if (selected && !values.includes(selected)) {
                    values.push(selected);
                    values.sort();
                }
                return values.map(v => `<option value="${v}" ${v === selected ? 'selected' : ''}>${timeLabel(v)}</option>`).join('');
            }

            function addMinutes(hhmm, minutes) {
                const [h, m] = hhmm.split(':').map(Number);
                const total = Math.min(h * 60 + m + minutes, 23 * 60 + 45);
                return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
            }

            function shiftHtml(shift, dayLabel) {
                const selectClass = 'w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary';
                return `
                    <div class="shift-row flex items-center gap-2"
                         data-slot-duration="${shift.slot_duration ?? ''}"
                         data-capacity="${shift.capacity ?? ''}">
                        <div class="flex-1 min-w-0">
                            <span class="text-[9px] text-clinic-muted font-bold block mb-0.5">${escapeHtml(WEEK_TEXT.from)}</span>
                            <select class="shift-start ${selectClass}" data-sheet-title="${escapeHtml(WEEK_TEXT.shift_start + ' - ' + dayLabel)}" data-on-change="refreshDaySummary(this)">${timeOptions(shift.start_time)}</select>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="text-[9px] text-clinic-muted font-bold block mb-0.5">${escapeHtml(WEEK_TEXT.to)}</span>
                            <select class="shift-end ${selectClass}" data-sheet-title="${escapeHtml(WEEK_TEXT.shift_end + ' - ' + dayLabel)}" data-on-change="refreshDaySummary(this)">${timeOptions(shift.end_time)}</select>
                        </div>
                        <button type="button" data-on-click="removeShift(this)" aria-label="${escapeHtml(WEEK_TEXT.remove_shift)}"
                                class="mt-3.5 w-9 h-9 shrink-0 rounded-xl bg-rose-500/10 text-rose-500 border border-rose-500/20 flex items-center justify-center cursor-pointer active:scale-95">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                        </button>
                    </div>`;
            }

            function dayHtml(dayKey, dayLabel, shifts) {
                const isOpen = shifts.length > 0;
                return `
                    <div class="day-schedule-row bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-2.5" data-day-key="${dayKey}" data-day-label="${escapeHtml(dayLabel)}">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="day-dot w-2.5 h-2.5 rounded-full shrink-0 ${isOpen ? 'bg-emerald-500' : 'bg-slate-400'}"></span>
                                <div class="min-w-0">
                                    <h6 class="day-title text-xs font-black ${isOpen ? 'text-clinic-text' : 'text-clinic-muted'}">${escapeHtml(dayLabel)}</h6>
                                    <span class="day-time-text text-[10px] block ${isOpen ? 'text-clinic-primary font-bold' : 'text-clinic-muted font-medium'}"></span>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" ${isOpen ? 'checked' : ''} data-on-change="handleDayToggle(this)" class="day-active-toggle sr-only peer" />
                                <div class="w-9 h-5 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>
                        <div class="day-shifts-body space-y-2 pt-2 border-t border-clinic-border/50 ${isOpen ? '' : 'hidden'}">
                            <div class="day-shifts space-y-2">${shifts.map(s => shiftHtml(s, dayLabel)).join('')}</div>
                            <button type="button" data-on-click="addShift(this)" class="w-full flex items-center justify-center gap-1 text-[11px] font-black text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary/20 py-2 rounded-xl border border-clinic-primary/20 cursor-pointer active:scale-[0.98]">
                                <span class="material-symbols-outlined text-[15px]">add</span>
                                <span>${escapeHtml(WEEK_TEXT.add_shift)}</span>
                            </button>
                        </div>
                    </div>`;
            }

            window.renderWeekEditor = function (editor, days) {
                const byKey = {};
                (Array.isArray(days) ? days : []).forEach(d => { if (d && d.day_key) byKey[d.day_key] = d; });
                editor.innerHTML = WEEK_DAYS.map(({ key, label }) => {
                    const d = byKey[key];
                    const shifts = d && d.is_open ? (Array.isArray(d.shifts) && d.shifts.length ? d.shifts : (d.start_time ? [{
                        start_time: String(d.start_time).slice(0, 5),
                        end_time: String(d.end_time).slice(0, 5),
                        slot_duration: d.slot_duration,
                        capacity: d.capacity,
                    }] : [])) : [];
                    return dayHtml(key, label, shifts);
                }).join('');
                editor.querySelectorAll('.day-schedule-row').forEach(updateDaySummary);
            };

            function updateDaySummary(row) {
                const open = row.querySelector('.day-active-toggle').checked;
                const text = row.querySelector('.day-time-text');
                const shifts = [...row.querySelectorAll('.shift-row')];
                if (!open || shifts.length === 0) {
                    text.textContent = row.closest('.online-panel') ? WEEK_TEXT.online_closed : WEEK_TEXT.closed;
                    return;
                }
                text.textContent = shifts.map(s => timeLabel(s.querySelector('.shift-start').value) + ' - ' + timeLabel(s.querySelector('.shift-end').value)).join('، ');
            }

            window.refreshDaySummary = function (el) {
                const row = el.closest('.day-schedule-row');
                if (row) updateDaySummary(row);
            };

            function setDayOpen(row, open) {
                row.querySelector('.day-active-toggle').checked = open;
                row.querySelector('.day-dot').classList.toggle('bg-emerald-500', open);
                row.querySelector('.day-dot').classList.toggle('bg-slate-400', !open);
                const title = row.querySelector('.day-title');
                title.classList.toggle('text-clinic-text', open);
                title.classList.toggle('text-clinic-muted', !open);
                const text = row.querySelector('.day-time-text');
                text.classList.toggle('text-clinic-primary', open);
                text.classList.toggle('font-bold', open);
                text.classList.toggle('text-clinic-muted', !open);
                text.classList.toggle('font-medium', !open);
                row.querySelector('.day-shifts-body').classList.toggle('hidden', !open);
                updateDaySummary(row);
            }

            // A new shift copies the slot length and capacity of a shift already in this branch.
            function newShiftFor(row) {
                const list = row.querySelector('.day-shifts');
                const last = [...list.querySelectorAll('.shift-row')].pop();
                const panel = row.closest('.branch-panel, .online-panel');
                const template = last || (panel ? panel.querySelector('.shift-row') : null);
                // Online calls last the length set in the online settings.
                const onlineSlot = panel && panel.classList.contains('online-panel') ? panel.dataset.slotDuration : '';
                const start = last ? addMinutes(last.querySelector('.shift-end').value, 60) : (template ? template.querySelector('.shift-start').value : '17:00');
                const end = last ? addMinutes(start, 180) : (template ? template.querySelector('.shift-end').value : '21:00');
                return {
                    start_time: start,
                    end_time: end,
                    slot_duration: onlineSlot || (template ? template.dataset.slotDuration : ''),
                    capacity: template ? template.dataset.capacity : '',
                };
            }

            window.handleDayToggle = function (checkbox) {
                const row = checkbox.closest('.day-schedule-row');
                if (!row) return;
                if (checkbox.checked && !row.querySelector('.shift-row')) {
                    row.querySelector('.day-shifts').insertAdjacentHTML('beforeend', shiftHtml(newShiftFor(row), row.dataset.dayLabel));
                }
                setDayOpen(row, checkbox.checked);
            };

            window.addShift = function (btn) {
                const row = btn.closest('.day-schedule-row');
                row.querySelector('.day-shifts').insertAdjacentHTML('beforeend', shiftHtml(newShiftFor(row), row.dataset.dayLabel));
                updateDaySummary(row);
            };

            window.removeShift = function (btn) {
                const row = btn.closest('.day-schedule-row');
                btn.closest('.shift-row').remove();
                if (!row.querySelector('.shift-row')) {
                    setDayOpen(row, false);
                } else {
                    updateDaySummary(row);
                }
            };

            document.querySelectorAll('.week-editor').forEach(editor => {
                let days = [];
                try { days = JSON.parse(editor.getAttribute('data-days') || '[]'); } catch (e) {}
                renderWeekEditor(editor, days);
            });

            window.saveCurrentBranchSchedule = async function () {
                const activePanel = document.querySelector('.branch-panel:not(.hidden)');
                if (!activePanel) {
                    toast({{ \Illuminate\Support\Js::from(__('يرجى اختيار فرع أولاً.')) }}, 'error');
                    return;
                }

                const branchId = activePanel.getAttribute('data-branch-id');
                if (!branchId) {
                    toast({{ \Illuminate\Support\Js::from(__('تعذر تحديد معرف الفرع النشط.')) }}, 'error');
                    return;
                }

                const schedules = [];
                for (const row of activePanel.querySelectorAll('.day-schedule-row')) {
                    if (!row.querySelector('.day-active-toggle').checked) continue;
                    const shifts = [...row.querySelectorAll('.shift-row')].map(s => {
                        const shift = {
                            start_time: s.querySelector('.shift-start').value,
                            end_time: s.querySelector('.shift-end').value,
                        };
                        if (s.dataset.slotDuration) shift.slot_duration = parseInt(s.dataset.slotDuration, 10);
                        if (s.dataset.capacity) shift.capacity = parseInt(s.dataset.capacity, 10);
                        return shift;
                    });
                    if (shifts.length === 0) continue;

                    shifts.sort((a, b) => a.start_time.localeCompare(b.start_time));
                    for (let i = 0; i < shifts.length; i++) {
                        if (shifts[i].end_time <= shifts[i].start_time) {
                            toast(row.dataset.dayLabel + ': ' + WEEK_TEXT.end_after_start, 'error');
                            return;
                        }
                        if (i > 0 && shifts[i].start_time < shifts[i - 1].end_time) {
                            toast(row.dataset.dayLabel + ': ' + WEEK_TEXT.overlap, 'error');
                            return;
                        }
                    }
                    schedules.push({ day_of_week: row.dataset.dayKey, shifts });
                }

                if (schedules.length === 0) {
                    toast(WEEK_TEXT.one_day_open, 'error');
                    return;
                }

                const btn = document.getElementById('save-schedules-btn');
                const btnText = document.getElementById('save-schedules-btn-text');
                const originalText = btnText ? btnText.textContent : {{ \Illuminate\Support\Js::from(__('حفظ وتطبيق مواعيد العمل')) }};

                if (btn) btn.disabled = true;
                if (btnText) btnText.textContent = {{ \Illuminate\Support\Js::from(__('جاري الحفظ والتطبيق...')) }};

                try {
                    const response = await fetch('/api/v1/schedules', {
                        method: 'POST',
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify({ branch_id: parseInt(branchId, 10), schedules })
                    });

                    const result = await response.json().catch(() => ({}));
                    if (response.ok && result.success) {
                        toast({{ \Illuminate\Support\Js::from(__('تم حفظ وتحديث جدول مواعيد العمل بنجاح')) }}, 'success');
                    } else {
                        const firstError = result.errors ? Object.values(result.errors).flat()[0] : null;
                        toast(firstError || result.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ مواعيد العمل')) }}, 'error');
                    }
                } catch (err) {
                    console.error('Error saving schedule:', err);
                    toast({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم لحفظ المواعيد')) }}, 'error');
                } finally {
                    if (btn) btn.disabled = false;
                    if (btnText) btnText.textContent = originalText;
                }
            };

            // Online consultation hours: saved as the doctor's whole online week
            // (POST /api/v1/video-calls/schedules with replace_week), apart from the branches.
            window.saveOnlineHours = async function () {
                const panel = document.querySelector('.online-panel');
                if (!panel) return;

                const schedules = [];
                for (const row of panel.querySelectorAll('.day-schedule-row')) {
                    if (!row.querySelector('.day-active-toggle').checked) continue;
                    const shifts = [...row.querySelectorAll('.shift-row')].map(s => ({
                        start_time: s.querySelector('.shift-start').value,
                        end_time: s.querySelector('.shift-end').value,
                        slot_duration: parseInt(s.dataset.slotDuration || panel.dataset.slotDuration || '30', 10),
                    })).sort((a, b) => a.start_time.localeCompare(b.start_time));
                    for (let i = 0; i < shifts.length; i++) {
                        if (shifts[i].end_time <= shifts[i].start_time) {
                            toast(row.dataset.dayLabel + ': ' + WEEK_TEXT.end_after_start, 'error');
                            return;
                        }
                        if (i > 0 && shifts[i].start_time < shifts[i - 1].end_time) {
                            toast(row.dataset.dayLabel + ': ' + WEEK_TEXT.overlap, 'error');
                            return;
                        }
                        schedules.push({ day_of_week: row.dataset.dayKey, ...shifts[i] });
                    }
                }

                const btn = document.getElementById('save-online-hours-btn');
                const btnText = document.getElementById('save-online-hours-btn-text');
                const originalText = btnText ? btnText.textContent : '';
                if (btn) btn.disabled = true;
                if (btnText) btnText.textContent = {{ \Illuminate\Support\Js::from(__('جاري الحفظ والتطبيق...')) }};

                try {
                    const body = { replace_week: true, schedules };
                    if (panel.dataset.clinicStaffId) body.clinic_staff_id = parseInt(panel.dataset.clinicStaffId, 10);
                    const response = await fetch('/api/v1/video-calls/schedules', {
                        method: 'POST',
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify(body)
                    });
                    const result = await response.json().catch(() => ({}));
                    if (response.ok && result.success) {
                        toast(result.message || {{ \Illuminate\Support\Js::from(__('تم حفظ مواعيد الاستشارات الأونلاين.')) }}, 'success');
                    } else {
                        const firstError = result.errors ? Object.values(result.errors).flat()[0] : null;
                        toast(firstError || result.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ مواعيد العمل')) }}, 'error');
                    }
                } catch (err) {
                    console.error('Error saving online hours:', err);
                    toast({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم لحفظ المواعيد')) }}, 'error');
                } finally {
                    if (btn) btn.disabled = false;
                    if (btnText) btnText.textContent = originalText;
                }
            };

            // 🌟 6. ربط API إضافة فرع جديد
            // POST /api/v1/doctor/branches
            window.handleAddBranchSubmit = async function (e) {
                e.preventDefault();

                const nameInput = document.getElementById('branch-name-input');
                const nameEnInput = document.getElementById('branch-name-en-input');
                const phoneInput = document.getElementById('branch-phone-input');
                const addressInput = document.getElementById('branch-address-input');
                const addressEnInput = document.getElementById('branch-address-en-input');
                const mapsUrlInput = document.getElementById('branch-maps-url-input');
                const latInput = document.getElementById('branch-lat-input');
                const lngInput = document.getElementById('branch-lng-input');
                const submitBtn = document.getElementById('submit-branch-btn');

                const name = nameInput ? nameInput.value.trim() : '';
                const phone = phoneInput ? phoneInput.value.trim() : '';
                const address = addressInput ? addressInput.value.trim() : '';
                const mapsUrl = mapsUrlInput ? mapsUrlInput.value.trim() : '';
                const lat = latInput ? latInput.value.trim() : '';
                const lng = lngInput ? lngInput.value.trim() : '';

                if (!name || !address) {
                    toast({{ \Illuminate\Support\Js::from(__('يرجى كتابة اسم الفرع والعنوان بالتفصيل.')) }}, 'error');
                    return;
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span><span>جاري حفظ الفرع...</span>')) }};
                }

                try {
                    const payload = {
                        name: name,
                        name_en: nameEnInput ? nameEnInput.value.trim() || null : null,
                        phone: phone,
                        address: address,
                        address_en: addressEnInput ? addressEnInput.value.trim() || null : null,
                        google_maps_url: mapsUrl || null,
                        latitude: lat ? parseFloat(lat) : null,
                        longitude: lng ? parseFloat(lng) : null,
                    };

                    const response = await fetch('/api/v1/doctor/branches', {
                        method: 'POST',
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });

                    const result = await response.json();

                    if (response.ok && result.success && result.data) {
                        const newBranch = result.data;
                        const branchId = newBranch.id;

                        // إضافة تبويب جديد إلى شريط الفروع
                        const tabsContainer = document.getElementById('branch-tabs-container');
                        const panelsWrapper = document.getElementById('branch-panels-wrapper');
                        const newIdx = tabsContainer ? tabsContainer.querySelectorAll('.branch-tab-btn').length : 0;

                        if (tabsContainer && panelsWrapper) {
                            // 1. إنشاء زر التبويب
                            const newTabBtn = document.createElement('button');
                            newTabBtn.type = 'button';
                            newTabBtn.setAttribute('data-branch-index', newIdx);
                            newTabBtn.className = 'branch-tab-btn flex-1 text-xs font-black py-2.5 px-3 rounded-2xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60';
                            newTabBtn.textContent = newBranch.name;
                            tabsContainer.appendChild(newTabBtn);

                            // 2. إنشاء لوحة الفرع الجديد مع جدول افتراضي
                            // A new branch has no hours yet: every day starts closed until the doctor adds shifts.
                            const workingDays = newBranch.working_days || [];

                            let mapsHtml = '';
                            if (newBranch.google_maps_url || (newBranch.latitude && newBranch.longitude)) {
                                mapsHtml = `
                                    <div class="flex items-center gap-2 pt-1 border-t border-clinic-border/40">
                                        ${dlSafeUrl(newBranch.google_maps_url) ? `<a href="${dlEsc(dlSafeUrl(newBranch.google_maps_url))}" target="_blank" rel="noopener noreferrer" class="text-[10px] font-bold text-clinic-primary hover:underline flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">map</span><span>${ {{ \Illuminate\Support\Js::from(__('خرائط جوجل')) }} }</span></a>` : ''}
                                        ${(newBranch.latitude && newBranch.longitude) ? `<span class="text-[9px] font-mono text-clinic-muted" dir="ltr">(${dlEsc(newBranch.latitude)}, ${dlEsc(newBranch.longitude)})</span>` : ''}
                                    </div>
                                `;
                            }

                            const newPanel = document.createElement('div');
                            newPanel.id = 'branch-panel-' + newIdx;
                            newPanel.setAttribute('data-branch-id', branchId);
                            newPanel.className = 'branch-panel space-y-4 hidden';
                            newPanel.innerHTML = `
                                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2.5">
                                    <div class="flex items-start justify-between">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                                    <span class="material-symbols-outlined text-[18px]">domain</span>
                                                </div>
                                                <div>
                                                    <h4 class="text-xs font-black text-clinic-text">${dlEsc(newBranch.name)}</h4>
                                                    <p class="text-[10px] text-clinic-muted font-medium mt-0.5">${dlEsc(newBranch.address)}</p>
                                                </div>
                                            </div>
                                            ${newBranch.phone ? `
                                                <div class="flex items-center gap-1 text-[10px] text-clinic-muted font-mono font-bold pt-0.5">
                                                    <span class="material-symbols-outlined text-[13px] text-clinic-primary">call</span>
                                                    <span dir="ltr">${dlEsc(newBranch.phone)}</span>
                                                </div>
                                            ` : ''}
                                        </div>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                                            ${ {{ \Illuminate\Support\Js::from(__('مفتوح للعمل')) }} }
                                        </span>
                                    </div>
                                    ${mapsHtml}
                                </div>

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between px-1">
                                        <h5 class="text-xs font-black text-clinic-text">${ {{ \Illuminate\Support\Js::from(__('جدول مواعيد الأسبوع')) }} }</h5>
                                        <span class="text-[9px] text-clinic-muted font-bold">${ {{ \Illuminate\Support\Js::from(__('فتح أو قفل الأيام وتعديل الفترات')) }} }</span>
                                    </div>
                                    <div class="week-editor space-y-2"></div>
                                </div>
                            `;
                            panelsWrapper.appendChild(newPanel);
                            renderWeekEditor(newPanel.querySelector('.week-editor'), workingDays);

                            // إضافة خيار الفرع إلى قائمة الفروع في مودال الاستثناءات
                            const excBranchSelect = document.getElementById('exception-branch-id');
                            if (excBranchSelect) {
                                const opt = document.createElement('option');
                                opt.value = branchId;
                                opt.textContent = newBranch.name;
                                excBranchSelect.appendChild(opt);
                            }

                            initBranchTabs();
                            newTabBtn.click();
                        }

                        toast({{ \Illuminate\Support\Js::from(__('تمت إضافة الفرع بنجاح')) }}, 'success');
                        closeAddBranchModal();
                        document.getElementById('add-branch-form').reset();
                    } else {
                        toast(result.message || {{ \Illuminate\Support\Js::from(__('فشل إضافة الفرع، يرجى مراجعة البيانات')) }}, 'error');
                    }
                } catch (err) {
                    console.error('Error adding branch:', err);
                    toast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء الاتصال بالخادم لإضافة الفرع')) }}, 'error');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px]">check_circle</span><span>حفظ وإضافة الفرع</span>')) }};
                    }
                }
            };

            // 🌟 7. ربط API إضافة استثناء جديد
            // POST /api/v1/schedules/exceptions
            window.handleAddExceptionSubmit = async function (e) {
                e.preventDefault();

                const branchSelect = document.getElementById('exception-branch-id');
                const dateInput = document.getElementById('exception-date-input');
                const isClosedRadio = document.querySelector('input[name="is_closed"]:checked');
                const startTimeInput = document.getElementById('exception-start-time');
                const endTimeInput = document.getElementById('exception-end-time');
                const capacityInput = document.getElementById('exception-capacity');
                const reasonInput = document.getElementById('exception-reason-input');
                const reasonEnInput = document.getElementById('exception-reason-input-en');
                const submitBtn = document.getElementById('submit-exception-btn');

                let branchId = branchSelect ? branchSelect.value : '';
                if (!branchId) {
                    const activePanel = document.querySelector('.branch-panel:not(.hidden)');
                    branchId = activePanel ? activePanel.getAttribute('data-branch-id') : '1';
                }

                const branchText = (branchSelect && branchSelect.selectedIndex >= 0) ? branchSelect.options[branchSelect.selectedIndex].text : '';
                const date = dateInput ? dateInput.value : '';
                const isClosed = isClosedRadio ? isClosedRadio.value === '1' : true;
                const startTime = startTimeInput ? startTimeInput.value : null;
                const endTime = endTimeInput ? endTimeInput.value : null;
                const capacity = (capacityInput && capacityInput.value) ? parseInt(capacityInput.value) : null;
                const reason = (reasonInput && reasonInput.value.trim()) ? reasonInput.value.trim() : (isClosed ? {{ \Illuminate\Support\Js::from(__('إجازة طارئة / إيقاف الحجز')) }} : {{ \Illuminate\Support\Js::from(__('ساعات عمل معدّلة')) }});

                if (!date) {
                    toast({{ \Illuminate\Support\Js::from(__('يرجى تحديد التاريخ.')) }}, 'error');
                    return;
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span><span>جاري حفظ الاستثناء...</span>')) }};
                }

                try {
                    const payload = {
                        branch_id: parseInt(branchId),
                        date: date,
                        is_closed: isClosed,
                        start_time: !isClosed ? startTime : null,
                        end_time: !isClosed ? endTime : null,
                        capacity: !isClosed ? capacity : null,
                        reason: reason || null,
                        reason_en: reasonEnInput ? reasonEnInput.value.trim() || null : null,
                    };

                    const response = await fetch('/api/v1/schedules/exceptions', {
                        method: 'POST',
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });

                    const result = await response.json();

                    if (response.ok && result.success) {
                        const excData = result.data || payload;
                        const excId = excData.id || Date.now();

                        const list = document.getElementById('exceptions-list');
                        const emptyMsg = document.getElementById('no-exceptions-msg');
                        if (emptyMsg) emptyMsg.remove();

                        if (list) {
                            const newItem = document.createElement('div');
                            newItem.className = 'exception-item bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/70 flex items-start justify-between gap-2.5 transition-all';
                            newItem.setAttribute('data-exception-id', excId);
                            newItem.innerHTML = `
                                <div class="flex items-start gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] ${isClosed ? 'text-rose-500' : 'text-amber-500'} mt-0.5">
                                        ${isClosed ? 'cancel' : 'schedule'}
                                    </span>
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-black text-clinic-text">${dlEsc(reason)}</span>
                                            ${isClosed ? `
                                                <span class="text-[9px] font-bold px-2 py-0.2 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                                    ${ {{ \Illuminate\Support\Js::from(__('إغلاق كامل / إيقاف الحجز')) }} }
                                                </span>
                                            ` : `
                                                <span class="text-[9px] font-bold px-2 py-0.2 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                    ${ {{ \Illuminate\Support\Js::from(__('مواعيد معدّلة')) }} }
                                                </span>
                                            `}
                                        </div>
                                        <div class="flex items-center gap-2 text-[10px] text-clinic-muted font-bold flex-wrap">
                                            ${branchText ? `
                                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-card border border-clinic-border/60 text-clinic-primary">
                                                    ${dlEsc(branchText)}
                                                </span>
                                                <span>•</span>
                                            ` : ''}
                                            <span class="flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[13px]">calendar_today</span>
                                                <span class="font-mono" dir="ltr">${date}</span>
                                            </span>
                                            ${!isClosed && startTime && endTime ? `
                                                <span>•</span>
                                                <span class="font-mono text-clinic-primary" dir="ltr">
                                                    ${startTime} - ${endTime}
                                                </span>
                                            ` : ''}
                                            ${!isClosed && capacity ? `
                                                <span>•</span>
                                                <span>${ {{ \Illuminate\Support\Js::from(__('سعة')) }} } ${capacity} ${ {{ \Illuminate\Support\Js::from(__('كشف')) }} }</span>
                                            ` : ''}
                                        </div>
                                    </div>
                                </div>

                                <button type="button" data-on-click="deleteException(this)" class="w-7 h-7 rounded-lg bg-clinic-card hover:bg-rose-500/10 text-clinic-muted hover:text-rose-500 border border-clinic-border/60 flex items-center justify-center transition-colors cursor-pointer shrink-0" title="${ {{ \Illuminate\Support\Js::from(__('حذف الاستثناء')) }} }">
                                    <span class="material-symbols-outlined text-[15px]">delete</span>
                                </button>
                            `;

                            list.insertBefore(newItem, list.firstChild);
                        }

                        toast({{ \Illuminate\Support\Js::from(__('تمت إضافة الاستثناء وإيقاف الحجز بنجاح')) }}, 'success');
                        closeAddExceptionModal();
                        document.getElementById('add-exception-form').reset();
                        toggleCustomTimesWrapper(true);
                    } else {
                        toast(result.message || {{ \Illuminate\Support\Js::from(__('فشل حفظ الاستثناء، تحقق من البيانات')) }}, 'error');
                    }
                } catch (err) {
                    console.error('Error adding exception:', err);
                    toast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ الاستثناء')) }}, 'error');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px]">save</span><span>حفظ الاستثناء</span>')) }};
                    }
                }
            };

            // 🌟 8. فتح مودال تأكيد الحذف بدلاً من alert المتصفح
            window.deleteException = function (btn) {
                const item = btn.closest('.exception-item');
                if (!item) return;

                const exceptionId = item.getAttribute('data-exception-id');
                pendingDeleteException = {
                    item: item,
                    btn: btn,
                    id: exceptionId
                };

                openDeleteConfirmModal();
            };

            // 🌟 9. ربط API حذف استثناء بعد تأكيد المستخدم في الـ Popup
            // DELETE /api/v1/schedules/exceptions/{id}
            window.executeDeleteException = async function () {
                const { item, btn, id } = pendingDeleteException;
                if (!item) {
                    closeDeleteConfirmModal();
                    return;
                }

                const confirmBtn = document.getElementById('confirm-delete-btn');
                const confirmBtnText = document.getElementById('confirm-delete-btn-text');
                const originalText = confirmBtnText ? confirmBtnText.textContent : {{ \Illuminate\Support\Js::from(__('نعم، حذف الاستثناء')) }};

                if (confirmBtn) confirmBtn.disabled = true;
                if (confirmBtnText) confirmBtnText.textContent = {{ \Illuminate\Support\Js::from(__('جاري الحذف...')) }};

                try {
                    if (id && !isNaN(id)) {
                        const response = await fetch(`/api/v1/schedules/exceptions/${id}`, {
                            method: 'DELETE',
                            headers: getApiHeaders(),
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) {
                            console.warn('Exception deletion warning:', result);
                        }
                    }

                    closeDeleteConfirmModal();

                    item.classList.add('opacity-0', 'scale-95');
                    setTimeout(() => {
                        item.remove();
                        const list = document.getElementById('exceptions-list');
                        if (list && list.querySelectorAll('.exception-item').length === 0) {
                            list.innerHTML = `
                                <div id="no-exceptions-msg" class="text-center py-4 bg-clinic-bg-subtle rounded-2xl border border-dashed border-clinic-border/70 text-clinic-muted">
                                    <span class="material-symbols-outlined text-[24px] text-clinic-muted/60 block mb-1">event_available</span>
                                    <p class="text-xs font-bold">${ {{ \Illuminate\Support\Js::from(__('لا توجد إجازات أو استثناءات مسجلة حالياً')) }} }</p>
                                    <p class="text-[10px] text-clinic-muted/80 mt-0.5">${ {{ \Illuminate\Support\Js::from(__('يمكنك إضافة إجازة مؤقتة أو ساعات عمل مخصصة ليوم محدد')) }} }</p>
                                </div>
                            `;
                        }
                        toast({{ \Illuminate\Support\Js::from(__('تم حذف الاستثناء بنجاح')) }}, 'info');
                    }, 200);
                } catch (err) {
                    console.error('Error deleting exception:', err);
                    toast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حذف الاستثناء')) }}, 'error');
                } finally {
                    if (confirmBtn) confirmBtn.disabled = false;
                    if (confirmBtnText) confirmBtnText.textContent = originalText;
                    pendingDeleteException = { item: null, btn: null, id: null };
                }
            };

            // تشغيل التهيئة عند تحميل الصفحة والتنقل في تطبيق الموبايل
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initBranchTabs);
            } else {
                initBranchTabs();
            }
            document.addEventListener('mobile:navigated', initBranchTabs);
        })();
    </script>
</x-mobile.layout>
