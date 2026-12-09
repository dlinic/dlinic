<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('إدارة طاقم العمل والمساعدين | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('طاقم عمل العيادة')" :subtitle="__('إدارة السكرتارية والتمريض وحسابات الموظفين')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Filter Pills Bar (مبني على الدور الوظيفي staff_type + الكل) -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right" id="staff-role-tabs">
            @php
                $staffTypeTabs = [
                    ['slug' => 'all', 'label' => __('الكل')],
                    ['slug' => 'secretary', 'label' => __('سكرتارية واستقبال')],
                    ['slug' => 'nurse', 'label' => __('ممرض')],
                ];
            @endphp
            @foreach ($staffTypeTabs as $idx => $tab)
                <button type="button" data-filter="{{ $tab['slug'] }}" class="staff-tab-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer {{ $idx === 0 ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60' }}">
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

        <!-- 🔹 Staff Cards List -->
        <div class="flex-1 p-4 space-y-3.5 pb-32 text-right">

            <div class="flex items-center justify-between px-1 text-[11px] text-clinic-muted font-bold">
                <span id="staff-visible-summary">{{ __('إجمالي الطاقم:') }} <strong>{{ count($data['staff']) }}</strong> {{ __('أفراد') }}</span>
            </div>

            <div class="space-y-3" id="staff-cards-container">
                @foreach ($data['staff'] as $member)
                    <div class="staff-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right"
                         data-id="{{ $member['id'] ?? 0 }}"
                         data-role="{{ $member['category'] ?? 'all' }}">
                        <!-- رأس كارت الموظف -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <img src="{{ $member['avatar'] }}" alt="{{ $member['name'] }}" class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shrink-0" />
                                </div>
                                <div class="space-y-0.5">
                                    <h4 class="text-xs font-black text-clinic-text leading-tight">{{ $member['name'] }}</h4>
                                    <span class="text-[10px] text-clinic-primary font-bold block">{{ $member['role'] }}</span>
                                    <span class="text-[9px] text-clinic-muted font-mono block">{{ $member['phone'] }}</span>
                                </div>
                            </div>
                            <div>
                                @if(!empty($member['is_active']))
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 text-[9px] font-bold">{{ __('نشط') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 text-[9px] font-bold">{{ __('موقوف') }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- مواعيد العمل والفروع -->
                        <div class="bg-clinic-bg-subtle/60 rounded-2xl p-2.5 border border-clinic-border/40 space-y-1.5 text-[10px]">
                            <div class="flex items-center gap-1.5 text-clinic-muted font-bold">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">schedule</span>
                                <span>{{ __('مواعيد العمل:') }} <strong class="text-clinic-text font-normal">{{ $member['shift'] ?? __('مواعيد العمل: غير محددة') }}</strong></span>
                            </div>
                            @if(!empty($member['branches']) && count($member['branches']) > 0)
                                <div class="flex items-center gap-1.5 text-clinic-muted font-bold">
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">apartment</span>
                                    <span>{{ __('الفروع:') }} <strong class="text-clinic-text font-normal">{{ implode(__('، '), array_column($member['branches'], 'name')) }}</strong></span>
                                </div>
                            @endif
                        </div>

                        <!-- الصلاحيات الممنوحة -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 space-y-1 text-[10px]">
                            <span class="text-[9px] font-black text-clinic-muted block">{{ __('الصلاحيات الممنوحة:') }}</span>
                            <div class="flex flex-wrap gap-1 staff-permissions-badges">
                                @forelse ($member['permissions'] as $perm)
                                    <span class="bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border/60 text-[9px] font-medium text-clinic-text">
                                        {{ $perm }}
                                    </span>
                                @empty
                                    <span class="text-[9px] text-clinic-muted font-bold">{{ __('لا توجد صلاحيات ممنوحة') }}</span>
                                @endforelse
                            </div>
                        </div>

                        <!-- أزرار الإجراءات السريعة -->
                        <div class="pt-1 flex items-center justify-end gap-1.5 border-t border-clinic-border/50 text-[10px]">
                            <button type="button" onclick="openEditPermissionsModal('{{ $member['id'] ?? 0 }}')" class="text-indigo-600 hover:text-indigo-700 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-indigo-500/20" title="{{ __('تعديل الصلاحيات') }}">
                                <span class="material-symbols-outlined text-[14px]">shield_person</span>
                                <span>{{ __('الصلاحيات') }}</span>
                            </button>

                            <button type="button" onclick="openEditStaffModal('{{ $member['id'] ?? 0 }}')" class="text-clinic-primary hover:text-clinic-primary-hover hover:bg-clinic-primary/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-primary/20" title="{{ __('تعديل بيانات الموظف') }}">
                                <span class="material-symbols-outlined text-[14px]">edit</span>
                                <span>{{ __('تعديل') }}</span>
                            </button>

                            <button type="button" onclick="confirmDeleteStaff(this)" class="text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-rose-500/20" title="{{ __('حذف الموظف') }}">
                                <span class="material-symbols-outlined text-[14px]">delete</span>
                                <span>{{ __('حذف') }}</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- حالة عدم وجود نتائج عند الفلترة -->
            <div id="no-staff-found" class="{{ count($data['staff']) === 0 ? '' : 'hidden' }} text-center py-10 space-y-2.5 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">group_off</span>
                </div>
                <h4 class="font-extrabold text-xs text-clinic-text">{{ __('لا يوجد موظفون في هذا القسم') }}</h4>
                <p class="text-[10px] text-clinic-muted">اضغط على زر إضافة فرد جديد أو اختر "الكل" لعرض كامل الطاقم.</p>
                <button type="button" onclick="resetStaffFilter()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl">
                    {{ __('عرض جميع الطاقم') }}
                </button>
            </div>

            <!-- زر إضافة موظف جديد -->
            <div class="pt-2">
                <button type="button" onclick="openAddStaffModal()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">person_add</span>
                    <span>{{ __('إضافة فرد جديد لطاقم العيادة') }}</span>
                </button>
            </div>

        </div>

        <!-- 🔹 مودال إضافة موظف جديد -->
        <div id="add-staff-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="add-staff-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 max-h-[88vh] overflow-y-auto text-right">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">person_add</span>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('إضافة فرد لطاقم العيادة') }}</h3>
                    </div>
                    <button type="button" onclick="closeAddStaffModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <!-- 1. الاسم الكامل -->
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الاسم الكامل') }}</label>
                        <input type="text" id="staff-name-input" placeholder="{{ __('مثال: أ/ روان إبراهيم') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />

                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="staff-name-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('الاسم الكامل') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="staff-name-en-input" name="name_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="staff-title-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('المسمى الوظيفي') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="staff-title-en-input" name="title_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="staff-specialty-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('التخصص') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="staff-specialty-en-input" name="specialty_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="staff-bio-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('نبذة تعريفية') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="staff-bio-en-input" name="bio_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        @endif
                    </div>

                    <!-- 2. الدور الوظيفي و الدور -->
                    <div class="grid grid-cols-2 gap-2">
                        <!-- الدور الوظيفي -->
                        <div class="relative ui-dropdown-container" id="staff-type-dropdown">
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الدور الوظيفي') }}</label>
                            <input type="hidden" name="staff_type" id="staff-type-input" value="secretary" />
                            <button type="button" id="staff-type-trigger" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary flex items-center justify-between cursor-pointer transition-colors text-right shadow-2xs">
                                <span id="staff-type-label" class="truncate">{{ __('سكرتارية واستقبال') }}</span>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted transition-transform shrink-0" id="staff-type-chevron">expand_more</span>
                            </button>
                            <div id="staff-type-menu" class="hidden absolute top-full right-0 left-0 mt-1 bg-clinic-card border border-clinic-border rounded-xl shadow-xl z-50 p-1 space-y-0.5">
                                <div class="staff-type-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors bg-clinic-primary/10 text-clinic-primary" data-val="secretary" data-label="{{ __('سكرتارية واستقبال') }}">
                                    <span>{{ __('سكرتارية واستقبال') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon">check</span>
                                </div>
                                <div class="staff-type-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors text-clinic-text hover:bg-clinic-bg-subtle" data-val="nurse" data-label="{{ __('ممرض/ه') }}">
                                    <span>{{ __('ممرض/ه') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon hidden">check</span>
                                </div>
                            </div>
                        </div>

                        <!-- الدور -->
                        <div class="relative ui-dropdown-container" id="role-dropdown">
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الدور') }}</label>
                            <input type="hidden" name="role_id" id="role-input" value="1" />
                            <button type="button" id="role-trigger" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary flex items-center justify-between cursor-pointer transition-colors text-right shadow-2xs">
                                <span id="role-label" class="truncate">{{ __('سكرتارية واستقبال') }}</span>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted transition-transform shrink-0" id="role-chevron">expand_more</span>
                            </button>
                            <div id="role-menu" class="hidden absolute top-full right-0 left-0 mt-1 bg-clinic-card border border-clinic-border rounded-xl shadow-xl z-50 p-1 space-y-0.5 max-h-44 overflow-y-auto">
                                <div class="role-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors bg-clinic-primary/10 text-clinic-primary" data-val="1" data-label="{{ __('سكرتارية واستقبال') }}">
                                    <span class="truncate">{{ __('سكرتارية واستقبال') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon">check</span>
                                </div>
                                <div class="role-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors text-clinic-text hover:bg-clinic-bg-subtle" data-val="2" data-label="{{ __('تمريض ورعاية') }}">
                                    <span class="truncate">{{ __('تمريض ورعاية') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon hidden">check</span>
                                </div>
                                <div class="role-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors text-clinic-text hover:bg-clinic-bg-subtle" data-val="3" data-label="{{ __('مسؤول مواعيد') }}">
                                    <span class="truncate">{{ __('مسؤول مواعيد') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon hidden">check</span>
                                </div>
                                <div class="role-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors text-clinic-text hover:bg-clinic-bg-subtle" data-val="4" data-label="{{ __('مساعد طبيب') }}">
                                    <span class="truncate">{{ __('مساعد طبيب') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon hidden">check</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. رقم الهاتف وكلمة المرور -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('رقم الهاتف') }}</label>
                            <input type="tel" id="staff-phone-input" placeholder="01xxxxxxxxx" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('كلمة المرور') }}</label>
                            <div class="relative">
                                <input type="password" id="staff-password-input" placeholder="••••••••" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 pl-8 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                                <button type="button" onclick="togglePasswordVisibility('staff-password-input', this)" class="absolute left-2 top-1/2 -translate-y-1/2 text-clinic-muted hover:text-clinic-text transition-colors">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 4. البريد الإلكتروني (اختياري) -->
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('البريد الإلكتروني') }} <span class="text-[9px] font-normal text-clinic-muted/70">{{ __('(اختياري)') }}</span></label>
                        <input type="email" id="staff-email-input" placeholder="example@clinic.com" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                    </div>

                    <!-- 5. الفرع أو الفروع (multi select) -->
                    <div class="relative ui-dropdown-container" id="branches-multiselect-container">
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الفرع أو الفروع') }}</label>
                        <div id="branches-trigger" class="w-full min-h-[38px] bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-bold text-clinic-text flex items-center justify-between cursor-pointer focus:outline-none focus:border-clinic-primary transition-all">
                            <div class="flex items-center gap-1 flex-wrap flex-1 min-w-0" id="selected-branches-badges">
                                <!-- سيتم تعبئة الشارات ديناميكياً هنا -->
                            </div>
                            <div class="flex items-center gap-1 shrink-0 text-clinic-muted mr-1">
                                <span class="material-symbols-outlined text-[16px] transition-transform duration-200" id="branches-chevron">expand_more</span>
                            </div>
                        </div>

                        <!-- Dropdown Panel for Branches -->
                        <div id="branches-menu" class="hidden absolute top-full left-0 right-0 mt-1 bg-clinic-card border border-clinic-border rounded-xl shadow-xl z-50 p-2 space-y-1.5 max-h-48 overflow-y-auto">
                            <div class="flex items-center justify-between pb-1.5 border-b border-clinic-border/60 text-[10px]">
                                <span class="font-bold text-clinic-muted">{{ __('تحديد الفروع المسموح بها:') }}</span>
                                <button type="button" id="toggle-all-branches-btn" class="font-bold text-clinic-primary hover:underline cursor-pointer">
                                    {{ __('تحديد الكل') }}
                                </button>
                            </div>

                            <div class="space-y-1" id="branches-list-options">
                                <!-- عناصر الفروع المتاحة -->
                            </div>
                        </div>

                        <!-- Hidden Inputs for branches -->
                        <div id="branches-hidden-inputs"></div>
                    </div>

                    <!-- 6. مواعيد العمل / فترة الدوام (اختياري) -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('بداية الدوام') }} <span class="text-[8px] font-normal text-clinic-muted/70">{{ __('(اختياري)') }}</span></label>
                            <input type="time" id="staff-shift-start" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center" />
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('نهاية الدوام') }} <span class="text-[8px] font-normal text-clinic-muted/70">{{ __('(اختياري)') }}</span></label>
                            <input type="time" id="staff-shift-end" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center" />
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" id="submit-staff-btn" onclick="submitNewStaffMember()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">send</span>
                        <span>{{ __('حفظ وإرسال دعوة الانضمام') }}</span>
                    </button>
                    <button type="button" onclick="closeAddStaffModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 مودال تعديل بيانات الموظف (Edit Staff Modal) -->
        <div id="edit-staff-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="edit-staff-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 max-h-[88vh] overflow-y-auto text-right">
                <input type="hidden" id="edit-staff-id" value="" />
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">edit</span>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('تعديل بيانات الموظف') }}</h3>
                    </div>
                    <button type="button" onclick="closeEditStaffModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <!-- 1. الاسم الكامل -->
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الاسم الكامل') }}</label>
                        <input type="text" id="edit-staff-name-input" placeholder="{{ __('مثال: أ/ روان إبراهيم') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />

                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="edit-staff-name-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('الاسم الكامل') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="edit-staff-name-en-input" name="name_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="edit-staff-title-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('المسمى الوظيفي') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="edit-staff-title-en-input" name="title_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="edit-staff-specialty-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('التخصص') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="edit-staff-specialty-en-input" name="specialty_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="edit-staff-bio-en-input" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('نبذة تعريفية') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="edit-staff-bio-en-input" name="bio_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        @endif
                    </div>

                    <!-- 2. الدور الوظيفي و الدور -->
                    <div class="grid grid-cols-2 gap-2">
                        <!-- الدور الوظيفي -->
                        <div class="relative ui-dropdown-container" id="edit-staff-type-dropdown">
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الدور الوظيفي') }}</label>
                            <input type="hidden" name="staff_type" id="edit-staff-type-input" value="secretary" />
                            <button type="button" id="edit-staff-type-trigger" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary flex items-center justify-between cursor-pointer transition-colors text-right shadow-2xs">
                                <span id="edit-staff-type-label" class="truncate">{{ __('سكرتارية واستقبال') }}</span>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted transition-transform shrink-0" id="edit-staff-type-chevron">expand_more</span>
                            </button>
                            <div id="edit-staff-type-menu" class="hidden absolute top-full right-0 left-0 mt-1 bg-clinic-card border border-clinic-border rounded-xl shadow-xl z-50 p-1 space-y-0.5">
                                <div class="edit-staff-type-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors bg-clinic-primary/10 text-clinic-primary" data-val="secretary" data-label="{{ __('سكرتارية واستقبال') }}">
                                    <span>{{ __('سكرتارية واستقبال') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon">check</span>
                                </div>
                                <div class="edit-staff-type-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors text-clinic-text hover:bg-clinic-bg-subtle" data-val="nurse" data-label="{{ __('ممرض/ه') }}">
                                    <span>{{ __('ممرض/ه') }}</span>
                                    <span class="material-symbols-outlined text-[14px] check-icon hidden">check</span>
                                </div>
                            </div>
                        </div>

                        <!-- الدور -->
                        <div class="relative ui-dropdown-container" id="edit-role-dropdown">
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الدور') }}</label>
                            <input type="hidden" name="role_id" id="edit-role-input" value="1" />
                            <button type="button" id="edit-role-trigger" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary flex items-center justify-between cursor-pointer transition-colors text-right shadow-2xs">
                                <span id="edit-role-label" class="truncate">{{ __('اختر الدور...') }}</span>
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted transition-transform shrink-0" id="edit-role-chevron">expand_more</span>
                            </button>
                            <div id="edit-role-menu" class="hidden absolute top-full right-0 left-0 mt-1 bg-clinic-card border border-clinic-border rounded-xl shadow-xl z-50 p-1 space-y-0.5 max-h-44 overflow-y-auto">
                                <!-- سيتم تعبئة الأدوار ديناميكياً -->
                            </div>
                        </div>
                    </div>

                    <!-- 3. رقم الهاتف والبريد الإلكتروني -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('رقم الهاتف') }}</label>
                            <input type="tel" id="edit-staff-phone-input" placeholder="01xxxxxxxxx" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('البريد الإلكتروني') }} <span class="text-[8px] font-normal text-clinic-muted/70">{{ __('(اختياري)') }}</span></label>
                            <input type="email" id="edit-staff-email-input" placeholder="example@clinic.com" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                    </div>

                    <!-- 5. الفرع أو الفروع (multi select) -->
                    <div class="relative ui-dropdown-container" id="edit-branches-multiselect-container">
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الفرع أو الفروع') }}</label>
                        <div id="edit-branches-trigger" class="w-full min-h-[38px] bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-bold text-clinic-text flex items-center justify-between cursor-pointer focus:outline-none focus:border-clinic-primary transition-all">
                            <div class="flex items-center gap-1 flex-wrap flex-1 min-w-0" id="edit-selected-branches-badges">
                                <!-- سيتم تعبئة الشارات ديناميكياً هنا -->
                            </div>
                            <div class="flex items-center gap-1 shrink-0 text-clinic-muted mr-1">
                                <span class="material-symbols-outlined text-[16px] transition-transform duration-200" id="edit-branches-chevron">expand_more</span>
                            </div>
                        </div>

                        <!-- Dropdown Panel for Branches -->
                        <div id="edit-branches-menu" class="hidden absolute top-full left-0 right-0 mt-1 bg-clinic-card border border-clinic-border rounded-xl shadow-xl z-50 p-2 space-y-1.5 max-h-48 overflow-y-auto">
                            <div class="flex items-center justify-between pb-1.5 border-b border-clinic-border/60 text-[10px]">
                                <span class="font-bold text-clinic-muted">{{ __('تحديد الفروع المسموح بها:') }}</span>
                                <button type="button" id="edit-toggle-all-branches-btn" class="font-bold text-clinic-primary hover:underline cursor-pointer">
                                    {{ __('تحديد الكل') }}
                                </button>
                            </div>

                            <div class="space-y-1" id="edit-branches-list-options">
                                <!-- عناصر الفروع المتاحة -->
                            </div>
                        </div>

                        <!-- Hidden Inputs for branches -->
                        <div id="edit-branches-hidden-inputs"></div>
                    </div>

                    <!-- 6. مواعيد العمل / فترة الدوام (اختياري) -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('بداية الدوام') }} <span class="text-[8px] font-normal text-clinic-muted/70">{{ __('(اختياري)') }}</span></label>
                            <input type="time" id="edit-staff-shift-start" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center" />
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('نهاية الدوام') }} <span class="text-[8px] font-normal text-clinic-muted/70">{{ __('(اختياري)') }}</span></label>
                            <input type="time" id="edit-staff-shift-end" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center" />
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" id="submit-edit-staff-btn" onclick="submitUpdateStaffMember()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">save</span>
                        <span id="submit-edit-staff-btn-text">{{ __('حفظ التعديلات') }}</span>
                    </button>
                    <button type="button" onclick="closeEditStaffModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 مودال تأكيد حذف الموظف (Delete Confirmation Modal Popup) -->
        <div id="delete-confirm-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div id="delete-confirm-card" class="w-full max-w-sm bg-clinic-card border-t sm:border border-clinic-border rounded-t-[32px] sm:rounded-3xl p-5 space-y-4 transform translate-y-full sm:translate-y-0 transition-transform duration-300 text-right shadow-2xl">
                <!-- رأس ورسالة التأكيد -->
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[24px]">delete_forever</span>
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-xs font-black text-clinic-text">{{ __('تأكيد حذف الموظف') }}</h3>
                        <p class="text-[11px] text-clinic-muted font-bold leading-relaxed" id="delete-confirm-message">
                            {{ __('هل أنت متأكد من حذف هذا الموظف من طاقم العيادة؟ سيتم إيقاف صلاحياته وحسابه نهائياً.') }}
                        </p>
                    </div>
                </div>

                <!-- أزرار الإجراء -->
                <div class="pt-2 flex items-center gap-2">
                    <button type="button" id="confirm-delete-btn" onclick="executeDeleteStaff()" class="flex-1 bg-rose-500 hover:bg-rose-600 text-white font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer text-xs">
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                        <span id="confirm-delete-btn-text">{{ __('نعم، تأكيد الحذف') }}</span>
                    </button>
                    <button type="button" onclick="closeDeleteConfirmModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text border border-clinic-border/60 transition-colors cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 مودال تعديل صلاحيات الموظف (Edit Permissions Multi-select Modal Popup) -->
        <div id="edit-permissions-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div id="edit-permissions-card" class="w-full max-w-md bg-clinic-card border-t sm:border border-clinic-border rounded-t-[32px] sm:rounded-3xl p-5 space-y-3.5 transform translate-y-full sm:translate-y-0 transition-transform duration-300 max-h-[88vh] flex flex-col text-right shadow-2xl">
                <!-- Header -->
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60 shrink-0">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('تعديل صلاحيات الموظف') }}</h3>
                            <span id="edit-permissions-staff-title" class="text-[10px] text-clinic-primary font-bold block"></span>
                        </div>
                    </div>
                    <button type="button" onclick="closeEditPermissionsModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <!-- Search & Quick Selection Toolbar -->
                <div class="space-y-2 shrink-0">
                    <div class="relative">
                        <input type="text" id="permission-search-input" placeholder="{{ __('بحث في الصلاحيات المتاحة...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 pr-8 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted absolute right-2.5 top-1/2 -translate-y-1/2">search</span>
                    </div>

                    <div class="flex items-center justify-between px-1 text-[10px]">
                        <span class="text-clinic-muted font-bold" id="permissions-count-badge">{{ __('الصلاحيات المختارة: 0') }}</span>
                        <button type="button" id="toggle-all-permissions-btn" class="text-clinic-primary font-bold hover:underline cursor-pointer">
                            {{ __('تحديد الكل') }}
                        </button>
                    </div>
                </div>

                <!-- Scrollable Permissions Multi-select List -->
                <div id="permissions-options-list" class="flex-1 overflow-y-auto space-y-1.5 p-1 min-h-[160px] max-h-[45vh] hide-scrollbar">
                    <!-- سيتم تعبئة الصلاحيات بالعربي ديناميكياً هنا -->
                </div>

                <!-- Footer Actions -->
                <div class="pt-2 flex items-center gap-2 border-t border-clinic-border/60 shrink-0">
                    <button type="button" id="save-permissions-btn" onclick="saveStaffPermissions()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                        <span id="save-permissions-btn-text">{{ __('حفظ الصلاحيات') }}</span>
                    </button>
                    <button type="button" onclick="closeEditPermissionsModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text border border-clinic-border/60 transition-colors cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // بيانات الاعتماد والـ API
            const clinicId = '{{ $data["clinic_id"] ?? session("active_clinic_id") ?? 0 }}';
            const serverToken = '{{ $data["api_token"] ?? session("doctor_admin_api_token") ?? session("auth_token") ?? session("token") ?? "" }}';
            const csrfToken = '{{ csrf_token() }}';
            const storedToken = localStorage.getItem('staff_token') || localStorage.getItem('myclinic_auth_token') || localStorage.getItem('doctor_token') || localStorage.getItem('sanctum_token') || localStorage.getItem('auth_token') || localStorage.getItem('token');
            const authToken = serverToken || storedToken || '';

            if (serverToken) {
                localStorage.setItem('myclinic_auth_token', serverToken);
            }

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

            function escapeHtml(str) {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            // إشعار عائم Toast
            function showToastNotification(message, type = 'info') {
                if (typeof window.showToast === 'function') {
                    window.showToast(message, type);
                    return;
                }
                const toastId = 'staff-floating-toast';
                let toast = document.getElementById(toastId);
                if (!toast) {
                    toast = document.createElement('div');
                    toast.id = toastId;
                    document.body.appendChild(toast);
                }

                const colors = {
                    success: 'bg-emerald-600 text-white',
                    error: 'bg-rose-600 text-white',
                    warning: 'bg-amber-500 text-white',
                    info: 'bg-clinic-primary text-white'
                };

                const icons = {
                    success: 'check_circle',
                    error: 'error',
                    warning: 'warning',
                    info: 'info'
                };

                toast.className = `fixed top-5 left-1/2 -translate-x-1/2 z-[9999] px-4 py-2.5 rounded-2xl shadow-xl text-xs font-bold transition-all duration-300 flex items-center gap-2 max-w-[90vw] text-right pointer-events-none opacity-100 translate-y-0 ${colors[type] || colors.info}`;
                toast.innerHTML = `<span class="material-symbols-outlined text-[18px]">${icons[type] || 'info'}</span><span>${message}</span>`;

                setTimeout(() => {
                    toast.classList.add('opacity-0', '-translate-y-2');
                }, 3500);
            }
            window.showToastNotification = showToastNotification;

            // 🔹 كتالوج الصلاحيات الافتراضي (يتم تحديثه تلقائياً من API الصلاحيات)
            let systemPermissionsCatalog = [
                { id: 1, key: 'manage_appointments', name: {{ \Illuminate\Support\Js::from(__('إدارة وحجز المواعيد')) }}, description: {{ \Illuminate\Support\Js::from(__('عرض وحجز وتعديل وإلغاء مواعيد المرضى بالعيادة')) }} },
                { id: 2, key: 'register_patients', name: {{ \Illuminate\Support\Js::from(__('تسجيل واستقبال المرضى')) }}, description: {{ \Illuminate\Support\Js::from(__('إضافة ملفات المرضى وتحديث بيانات التواصل والتأمين')) }} },
                { id: 3, key: 'collect_payments', name: {{ \Illuminate\Support\Js::from(__('تحصيل الرسوم والفواتير')) }}, description: {{ \Illuminate\Support\Js::from(__('إصدار الفواتير وتحصيل مبالغ الكشوفات والخدمات')) }} },
                { id: 4, key: 'manage_queue', name: {{ \Illuminate\Support\Js::from(__('إدارة الطابور والانتظار')) }}, description: {{ \Illuminate\Support\Js::from(__('تنظيم دور دخول المرضى لغرفة الكشف')) }} },
                { id: 5, key: 'vital_signs', name: {{ \Illuminate\Support\Js::from(__('قياس العلامات الحيوية')) }}, description: {{ \Illuminate\Support\Js::from(__('تسجيل الضغط والنبض والحرارة والوزن للمريض')) }} },
                { id: 6, key: 'give_injections', name: {{ \Illuminate\Support\Js::from(__('إعطاء التطعيمات والحقن')) }}, description: {{ \Illuminate\Support\Js::from(__('إعطاء وتوثيق التطعيمات والجرعات المقررة')) }} },
                { id: 7, key: 'nebulizer_sessions', name: {{ \Illuminate\Support\Js::from(__('جلسات النيبولايزر')) }}, description: {{ \Illuminate\Support\Js::from(__('تنفيذ جلسات الاستنشاق والرعاية السريرية')) }} },
                { id: 8, key: 'manage_chat', name: {{ \Illuminate\Support\Js::from(__('المحادثات والتواصل')) }}, description: {{ \Illuminate\Support\Js::from(__('الرد على رسائل واستفسارات المرضى عبر التطبيق')) }} },
                { id: 9, key: 'view_medical_records', name: {{ \Illuminate\Support\Js::from(__('عرض السجلات الطبية')) }}, description: {{ \Illuminate\Support\Js::from(__('الاطلاع على الملف الطبي والتحاليل والأشعة السابقة')) }} },
                { id: 10, key: 'manage_branch_schedule', name: {{ \Illuminate\Support\Js::from(__('إدارة مواعيد الفروع')) }}, description: {{ \Illuminate\Support\Js::from(__('تنظيم جداول العمل والاستثناءات للفروع')) }} }
            ];
            let systemPermissionsMap = {};
            systemPermissionsCatalog.forEach(p => { systemPermissionsMap[p.key] = p; });

            function getPermissionArabicName(keyOrName) {
                if (systemPermissionsMap[keyOrName]) {
                    return systemPermissionsMap[keyOrName].name;
                }
                for (const k in systemPermissionsMap) {
                    if (systemPermissionsMap[k].name === keyOrName) {
                        return systemPermissionsMap[k].name;
                    }
                }
                return keyOrName;
            }

            // 🔹 قائمة الطاقم المحملة
            const initialStaffData = @json($data['staff'] ?? []);
            let allLoadedStaff = initialStaffData.map(s => ({
                id: s.id,
                name: s.name,
                phone: s.phone || '',
                email: s.email || '',
                staff_type: (s.category === 'nurse' || s.category === 'nursing' || s.role?.includes({{ \Illuminate\Support\Js::from(__('تمريض')) }})) ? 'nurse' : 'secretary',
                staff_type_label: (s.category === 'nurse' || s.category === 'nursing') ? {{ \Illuminate\Support\Js::from(__('تمريض')) }} : {{ \Illuminate\Support\Js::from(__('سكرتارية')) }},
                role_id: s.role_id,
                role_name: s.role || '',
                shift: s.shift || {{ \Illuminate\Support\Js::from(__('مواعيد العمل: غير محددة')) }},
                status: s.status || (s.is_active ? {{ \Illuminate\Support\Js::from(__('نشط')) }} : {{ \Illuminate\Support\Js::from(__('موقوف')) }}),
                is_active: s.is_active !== undefined ? Boolean(s.is_active) : true,
                permissions: Array.isArray(s.permissions) ? s.permissions : [],
                branches: Array.isArray(s.branches) ? s.branches : [],
                avatar: s.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=120&auto=format&fit=crop&q=80'
            }));

            let activeFilter = 'all';

            // 🔹 1. استدعاء الصلاحيات من API: GET http://127.0.0.1:8000/api/v1/doctor/permissions
            async function fetchPermissionsFromApi() {
                try {
                    const response = await fetch('/api/v1/doctor/permissions', {
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const result = await response.json();
                    const list = result.data || result.permissions;
                    if (result.success !== false && Array.isArray(list) && list.length > 0) {
                        systemPermissionsCatalog = list;
                        systemPermissionsMap = {};
                        list.forEach(p => {
                            systemPermissionsMap[p.key] = p;
                        });
                        // إعادة تحديث شارات الصلاحيات بالعربي في البطاقات المعروضة
                        updateAllStaffCardBadges();
                    }
                } catch (err) {
                    console.warn('Permissions API fetch error:', err);
                }
            }

            // 🔹 2. استدعاء طاقم العمل من API: GET http://127.0.0.1:8000/api/v1/doctor/staff
            async function fetchStaffFromApi() {
                try {
                    const response = await fetch('/api/v1/doctor/staff', {
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const result = await response.json();
                    const list = result.data || result.staff;
                    if (result.success !== false && Array.isArray(list)) {
                        allLoadedStaff = list.map(item => ({
                            id: item.id,
                            name: item.name,
                            phone: item.phone || '',
                            email: item.email || '',
                            staff_type: item.staff_type || (item.category === 'nurse' ? 'nurse' : 'secretary'),
                            staff_type_label: item.staff_type_label || (item.staff_type === 'nurse' ? {{ \Illuminate\Support\Js::from(__('تمريض')) }} : {{ \Illuminate\Support\Js::from(__('سكرتيرة')) }}),
                            role_id: item.role_id,
                            role_name: item.role_name || (item.role && item.role.name) || '',
                            shift: item.shift || {{ \Illuminate\Support\Js::from(__('مواعيد العمل: غير محددة')) }},
                            status: item.is_active ? {{ \Illuminate\Support\Js::from(__('نشط')) }} : {{ \Illuminate\Support\Js::from(__('موقوف')) }},
                            is_active: item.is_active !== undefined ? Boolean(item.is_active) : true,
                            permissions: Array.isArray(item.permissions) ? item.permissions : [],
                            branches: Array.isArray(item.branches) ? item.branches : [],
                            avatar: item.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=120&auto=format&fit=crop&q=80'
                        }));
                        renderStaffCards();
                    }
                } catch (err) {
                    console.warn('Staff API fetch error:', err);
                }
            }

            function renderStaffCards() {
                const container = document.getElementById('staff-cards-container');
                if (!container) return;

                if (allLoadedStaff.length === 0) {
                    container.innerHTML = '';
                    filterStaffCards(activeFilter);
                    return;
                }

                container.innerHTML = allLoadedStaff.map(member => renderStaffCardHtml(member)).join('');
                filterStaffCards(activeFilter);
            }

            function renderStaffCardHtml(member) {
                const avatar = member.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=120&auto=format&fit=crop&q=80';
                const staffType = (member.staff_type === 'nurse' || member.staff_type === 'nursing') ? 'nurse' : 'secretary';
                const roleTitle = member.role_name || member.staff_type_label || (staffType === 'nurse' ? {{ \Illuminate\Support\Js::from(__('تمريض ورعاية سريرية')) }} : {{ \Illuminate\Support\Js::from(__('سكرتارية واستقبال')) }});
                const isActive = member.is_active !== undefined ? Boolean(member.is_active) : true;
                const shiftText = member.shift || {{ \Illuminate\Support\Js::from(__('مواعيد العمل: غير محددة')) }};
                
                let branchesHtml = '';
                if (Array.isArray(member.branches) && member.branches.length > 0) {
                    const branchNames = member.branches.map(b => (typeof b === 'object' ? b.name : b)).filter(Boolean).join({{ \Illuminate\Support\Js::from(__('، ')) }});
                    if (branchNames) {
                        branchesHtml = `
                            <div class="flex items-center gap-1.5 text-clinic-muted font-bold">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">apartment</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('الفروع:')) }} } <strong class="text-clinic-text font-normal">${escapeHtml(branchNames)}</strong></span>
                            </div>
                        `;
                    }
                }

                const perms = Array.isArray(member.permissions) ? member.permissions : [];
                const badgesHtml = perms.length > 0 ? perms.map(k => {
                    const arabicName = getPermissionArabicName(k);
                    return `<span class="bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border/60 text-[9px] font-medium text-clinic-text">${escapeHtml(arabicName)}</span>`;
                }).join('') : {{ \Illuminate\Support\Js::from(__('<span class="text-[9px] text-clinic-muted font-bold">لا توجد صلاحيات ممنوحة</span>')) }};

                return `
                    <div class="staff-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right"
                         data-id="${member.id}"
                         data-role="${staffType}">
                        <!-- رأس كارت الموظف -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <img src="${avatar}" alt="${escapeHtml(member.name)}" class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shrink-0" />
                                </div>
                                <div class="space-y-0.5">
                                    <h4 class="text-xs font-black text-clinic-text leading-tight">${escapeHtml(member.name)}</h4>
                                    <span class="text-[10px] text-clinic-primary font-bold block">${escapeHtml(roleTitle)}</span>
                                    <span class="text-[9px] text-clinic-muted font-mono block">${escapeHtml(member.phone || '')}</span>
                                </div>
                            </div>
                            <div>
                                ${isActive ? {{ \Illuminate\Support\Js::from(__('<span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 text-[9px] font-bold">نشط</span>')) }} : {{ \Illuminate\Support\Js::from(__('<span class="px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 text-[9px] font-bold">موقوف</span>')) }}}
                            </div>
                        </div>

                        <!-- مواعيد العمل والفروع -->
                        <div class="bg-clinic-bg-subtle/60 rounded-2xl p-2.5 border border-clinic-border/40 space-y-1.5 text-[10px]">
                            <div class="flex items-center gap-1.5 text-clinic-muted font-bold">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">schedule</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('مواعيد العمل:')) }} } <strong class="text-clinic-text font-normal">${escapeHtml(shiftText)}</strong></span>
                            </div>
                            ${branchesHtml}
                        </div>

                        <!-- الصلاحيات الممنوحة -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 space-y-1 text-[10px]">
                            <span class="text-[9px] font-black text-clinic-muted block">${ {{ \Illuminate\Support\Js::from(__('الصلاحيات الممنوحة:')) }} }</span>
                            <div class="flex flex-wrap gap-1 staff-permissions-badges">
                                ${badgesHtml}
                            </div>
                        </div>

                        <!-- أزرار الإجراءات السريعة -->
                        <div class="pt-1 flex items-center justify-end gap-1.5 border-t border-clinic-border/50 text-[10px]">
                            <button type="button" onclick="openEditPermissionsModal('${member.id}')" class="text-indigo-600 hover:text-indigo-700 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-indigo-500/20" title="${ {{ \Illuminate\Support\Js::from(__('تعديل الصلاحيات')) }} }">
                                <span class="material-symbols-outlined text-[14px]">shield_person</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('الصلاحيات')) }} }</span>
                            </button>

                            <button type="button" onclick="openEditStaffModal('${member.id}')" class="text-clinic-primary hover:text-clinic-primary-hover hover:bg-clinic-primary/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-primary/20" title="${ {{ \Illuminate\Support\Js::from(__('تعديل بيانات الموظف')) }} }">
                                <span class="material-symbols-outlined text-[14px]">edit</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('تعديل')) }} }</span>
                            </button>

                            <button type="button" onclick="confirmDeleteStaff(this)" class="text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-rose-500/20" title="${ {{ \Illuminate\Support\Js::from(__('حذف الموظف')) }} }">
                                <span class="material-symbols-outlined text-[14px]">delete</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('حذف')) }} }</span>
                            </button>
                        </div>
                    </div>
                `;
            }

            function updateAllStaffCardBadges() {
                allLoadedStaff.forEach(member => {
                    updateStaffCardPermissionsInUI(member.id, member.permissions);
                });
            }

            function updateStaffCardPermissionsInUI(staffId, permissionKeys) {
                const card = document.querySelector(`.staff-card-item[data-id="${staffId}"]`);
                if (!card) return;

                const badgesContainer = card.querySelector('.staff-permissions-badges');
                if (!badgesContainer) return;

                const keys = Array.isArray(permissionKeys) ? permissionKeys : [];
                if (keys.length === 0) {
                    badgesContainer.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="text-[9px] text-clinic-muted font-bold">لا توجد صلاحيات ممنوحة</span>')) }};
                    return;
                }

                badgesContainer.innerHTML = keys.map(k => {
                    const arabicName = getPermissionArabicName(k);
                    return `<span class="bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border/60 text-[9px] font-medium text-clinic-text">${escapeHtml(arabicName)}</span>`;
                }).join('');
            }

            function filterStaffCards(filterSlug) {
                activeFilter = filterSlug;
                const container = document.getElementById('staff-cards-container');
                const cards = container ? container.querySelectorAll('.staff-card-item') : [];
                const noFound = document.getElementById('no-staff-found');
                const summaryText = document.getElementById('staff-visible-summary');

                let visibleCount = 0;

                cards.forEach(card => {
                    const role = (card.getAttribute('data-role') || '').toLowerCase();
                    let matches = false;

                    if (filterSlug === 'all') {
                        matches = true;
                    } else if (filterSlug === 'secretary') {
                        matches = role === 'secretary' || role === 'reception' || role.includes({{ \Illuminate\Support\Js::from(__('سكرتار')) }});
                    } else if (filterSlug === 'nurse') {
                        matches = role === 'nurse' || role === 'nursing' || role.includes({{ \Illuminate\Support\Js::from(__('تمريض')) }}) || role.includes({{ \Illuminate\Support\Js::from(__('ممرض')) }});
                    } else {
                        matches = role === filterSlug;
                    }

                    if (matches) {
                        card.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });

                if (summaryText) {
                    summaryText.innerHTML = {{ \Illuminate\Support\Js::from(__('عرض <strong>')) }} + visibleCount + {{ \Illuminate\Support\Js::from(__('</strong> أفراد من الطاقم')) }};
                }

                if (noFound) {
                    if (visibleCount === 0) {
                        noFound.classList.remove('hidden');
                    } else {
                        noFound.classList.add('hidden');
                    }
                }
            }

            // 🔹 3. إدارة مودال تعديل الصلاحيات Multi-Select
            let currentEditingStaff = null;
            let currentSelectedPermissionKeys = [];

            window.openEditPermissionsModal = function (staffId) {
                const staff = allLoadedStaff.find(s => String(s.id) === String(staffId));
                if (!staff) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('تعذر العثور على بيانات الموظف.')) }}, 'warning');
                    return;
                }

                currentEditingStaff = staff;

                // تحويل الصلاحيات الحالية إلى مفاتيح نظام موحدة
                const rawPerms = Array.isArray(staff.permissions) ? staff.permissions : [];
                currentSelectedPermissionKeys = [];

                rawPerms.forEach(p => {
                    if (systemPermissionsMap[p]) {
                        currentSelectedPermissionKeys.push(p);
                    } else {
                        // محاولة مطابقة الاسم بالعربي
                        const found = systemPermissionsCatalog.find(item => item.name === p || item.key === p);
                        if (found && !currentSelectedPermissionKeys.includes(found.key)) {
                            currentSelectedPermissionKeys.push(found.key);
                        }
                    }
                });

                const titleEl = document.getElementById('edit-permissions-staff-title');
                if (titleEl) {
                    titleEl.textContent = `${staff.name} • ${staff.role_name || staff.staff_type_label || ''}`;
                }

                const searchInput = document.getElementById('permission-search-input');
                if (searchInput) searchInput.value = '';

                renderPermissionsList();
                openEditPermissionsModalUI();
            };

            function renderPermissionsList(searchFilter = '') {
                const listContainer = document.getElementById('permissions-options-list');
                const badge = document.getElementById('permissions-count-badge');
                const toggleAllBtn = document.getElementById('toggle-all-permissions-btn');

                if (!listContainer) return;

                const q = (searchFilter || '').trim().toLowerCase();
                const filtered = systemPermissionsCatalog.filter(p => {
                    if (!q) return true;
                    return p.name.toLowerCase().includes(q) || (p.description && p.description.toLowerCase().includes(q));
                });

                if (filtered.length === 0) {
                    listContainer.innerHTML = `
                        <div class="text-center py-6 text-clinic-muted space-y-1">
                            <span class="material-symbols-outlined text-[24px]">search_off</span>
                            <p class="text-xs font-bold">${ {{ \Illuminate\Support\Js::from(__('لا توجد صلاحيات تطابق بحثك')) }} }</p>
                        </div>
                    `;
                } else {
                    listContainer.innerHTML = filtered.map(p => {
                        const isSelected = currentSelectedPermissionKeys.includes(p.key);
                        return `
                            <div class="permission-option-row flex items-start gap-2.5 p-2.5 rounded-2xl border cursor-pointer transition-all ${isSelected ? 'border-clinic-primary bg-clinic-primary/10 text-clinic-primary' : 'border-clinic-border/60 bg-clinic-bg-subtle text-clinic-text hover:border-clinic-primary/40'}" data-key="${p.key}">
                                <div class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0 mt-0.5 transition-colors ${isSelected ? 'bg-clinic-primary border-clinic-primary text-white' : 'bg-clinic-card border-clinic-border'}">
                                    <span class="material-symbols-outlined text-[13px] font-black ${isSelected ? 'block' : 'hidden'}">check</span>
                                </div>
                                <div class="flex-1 min-w-0 space-y-0.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-xs font-bold truncate">${escapeHtml(p.name)}</span>
                                    </div>
                                    ${p.description ? `<p class="text-[9px] text-clinic-muted font-normal leading-tight line-clamp-2">${escapeHtml(p.description)}</p>` : ''}
                                </div>
                            </div>
                        `;
                    }).join('');

                    listContainer.querySelectorAll('.permission-option-row').forEach(row => {
                        row.onclick = function (e) {
                            e.stopPropagation();
                            const key = this.getAttribute('data-key');
                            if (currentSelectedPermissionKeys.includes(key)) {
                                currentSelectedPermissionKeys = currentSelectedPermissionKeys.filter(k => k !== key);
                            } else {
                                currentSelectedPermissionKeys.push(key);
                            }
                            renderPermissionsList(document.getElementById('permission-search-input')?.value || '');
                        };
                    });
                }

                if (badge) {
                    badge.textContent = `${ {{ \Illuminate\Support\Js::from(__('الصلاحيات المختارة:')) }} } ${currentSelectedPermissionKeys.length} ${ {{ \Illuminate\Support\Js::from(__('من')) }} } ${systemPermissionsCatalog.length}`;
                }

                if (toggleAllBtn) {
                    const allSelected = currentSelectedPermissionKeys.length === systemPermissionsCatalog.length;
                    toggleAllBtn.textContent = allSelected ? {{ \Illuminate\Support\Js::from(__('إلغاء التحديد')) }} : {{ \Illuminate\Support\Js::from(__('تحديد الكل')) }};
                }
            }

            function openEditPermissionsModalUI() {
                const modal = document.getElementById('edit-permissions-modal');
                const card = document.getElementById('edit-permissions-card');
                if (!modal || !card) return;

                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    card.classList.remove('translate-y-full');
                    card.classList.add('translate-y-0');
                }, 10);
            }

            window.closeEditPermissionsModal = function () {
                const modal = document.getElementById('edit-permissions-modal');
                const card = document.getElementById('edit-permissions-card');
                if (!modal || !card) return;

                card.classList.remove('translate-y-0');
                card.classList.add('translate-y-full');
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                    currentEditingStaff = null;
                }, 300);
            };

            // حفظ الصلاحيات عبر PUT /api/v1/doctor/staff/{id}/permissions
            window.saveStaffPermissions = async function () {
                if (!currentEditingStaff) {
                    closeEditPermissionsModal();
                    return;
                }

                const saveBtn = document.getElementById('save-permissions-btn');
                const saveBtnText = document.getElementById('save-permissions-btn-text');
                const originalText = saveBtnText ? saveBtnText.textContent : {{ \Illuminate\Support\Js::from(__('حفظ الصلاحيات')) }};

                if (saveBtn) saveBtn.disabled = true;
                if (saveBtnText) saveBtnText.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[14px] animate-spin">progress_activity</span> جارٍ الحفظ...')) }};

                try {
                    const response = await fetch(`/api/v1/doctor/staff/${currentEditingStaff.id}/permissions`, {
                        method: 'PUT',
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            permissions: currentSelectedPermissionKeys
                        })
                    });

                    const result = await response.json();

                    if ((response.ok || response.status === 200) && result.success !== false) {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم تحديث صلاحيات الموظف بنجاح')) }}, 'success');

                        // تحديث الكائن محلياً
                        currentEditingStaff.permissions = [...currentSelectedPermissionKeys];
                        const idx = allLoadedStaff.findIndex(s => String(s.id) === String(currentEditingStaff.id));
                        if (idx !== -1) {
                            allLoadedStaff[idx].permissions = [...currentSelectedPermissionKeys];
                        }

                        // تحديث البطاقة في الشاشة لحظياً
                        updateStaffCardPermissionsInUI(currentEditingStaff.id, currentSelectedPermissionKeys);

                        closeEditPermissionsModal();
                    } else {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('فشل تحديث الصلاحيات.')) }}, 'error');
                    }
                } catch (err) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم لحفظ الصلاحيات.')) }}, 'error');
                } finally {
                    if (saveBtn) saveBtn.disabled = false;
                    if (saveBtnText) saveBtnText.textContent = originalText;
                }
            };

            // البحث وتحديد الكل في مودال الصلاحيات
            const permSearchInput = document.getElementById('permission-search-input');
            if (permSearchInput) {
                permSearchInput.oninput = function () {
                    renderPermissionsList(this.value);
                };
            }

            const toggleAllPermBtn = document.getElementById('toggle-all-permissions-btn');
            if (toggleAllPermBtn) {
                toggleAllPermBtn.onclick = function (e) {
                    e.stopPropagation();
                    if (currentSelectedPermissionKeys.length === systemPermissionsCatalog.length) {
                        currentSelectedPermissionKeys = [];
                    } else {
                        currentSelectedPermissionKeys = systemPermissionsCatalog.map(p => p.key);
                    }
                    renderPermissionsList(permSearchInput?.value || '');
                };
            }

            // 🔹 4. إدارة مودال تأكيد حذف موظف (Delete Confirmation Popup)
            let pendingStaffToDelete = null;

            window.confirmDeleteStaff = function (btn) {
                const card = btn.closest('.staff-card-item');
                if (!card) return;

                const name = card.querySelector('h4')?.textContent?.trim() || {{ \Illuminate\Support\Js::from(__('الموظف')) }};
                const staffId = card.getAttribute('data-id') || null;

                pendingStaffToDelete = { card, id: staffId, name };

                const msgEl = document.getElementById('delete-confirm-message');
                if (msgEl) {
                    msgEl.textContent = `${ {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من رغبتك في حذف')) }} } "${name}" ${ {{ \Illuminate\Support\Js::from(__('من طاقم العيادة؟ سيتم إيقاف حسابه وصلاحياته نهائياً.')) }} }`;
                }

                openDeleteConfirmModal();
            };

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
                    pendingStaffToDelete = null;
                }, 300);
            };

            // تنفيذ الحذف عبر DELETE /api/v1/doctor/staff/{id}
            window.executeDeleteStaff = async function () {
                if (!pendingStaffToDelete || !pendingStaffToDelete.card) {
                    closeDeleteConfirmModal();
                    return;
                }

                const { card, id, name } = pendingStaffToDelete;
                const confirmBtn = document.getElementById('confirm-delete-btn');
                const confirmBtnText = document.getElementById('confirm-delete-btn-text');
                const originalText = confirmBtnText ? confirmBtnText.textContent : {{ \Illuminate\Support\Js::from(__('نعم، تأكيد الحذف')) }};

                if (confirmBtn) confirmBtn.disabled = true;
                if (confirmBtnText) confirmBtnText.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[14px] animate-spin">progress_activity</span> جارٍ الحذف...')) }};

                try {
                    // إذا كان المعرف صالحاً في قاعدة البيانات، استدعاء DELETE API
                    if (id && !isNaN(parseInt(id))) {
                        const response = await fetch(`/api/v1/doctor/staff/${id}`, {
                            method: 'DELETE',
                            headers: getApiHeaders(),
                            credentials: 'same-origin'
                        });

                        const result = await response.json();
                        if (!response.ok && response.status !== 404 && result.success === false) {
                            showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('فشل حذف الموظف من الخادم.')) }}, 'error');
                            if (confirmBtn) confirmBtn.disabled = false;
                            if (confirmBtnText) confirmBtnText.textContent = originalText;
                            return;
                        }
                    }

                    // تأثير حذف البطاقة من الواجهة
                    card.style.transition = 'all 0.3s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95)';

                    setTimeout(() => {
                        card.remove();
                        allLoadedStaff = allLoadedStaff.filter(s => String(s.id) !== String(id));
                        filterStaffCards(activeFilter);

                        if (confirmBtn) confirmBtn.disabled = false;
                        if (confirmBtnText) confirmBtnText.textContent = originalText;

                        closeDeleteConfirmModal();
                        showToastNotification(`${ {{ \Illuminate\Support\Js::from(__('تم حذف')) }} } ${name} ${ {{ \Illuminate\Support\Js::from(__('من طاقم العيادة بنجاح')) }} }`, 'info');
                    }, 300);
                } catch (err) {
                    // في حال انقطاع الشبكة، إزالة البطاقة محلياً مع تنبيه
                    card.style.transition = 'all 0.3s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        card.remove();
                        allLoadedStaff = allLoadedStaff.filter(s => String(s.id) !== String(id));
                        filterStaffCards(activeFilter);
                        if (confirmBtn) confirmBtn.disabled = false;
                        if (confirmBtnText) confirmBtnText.textContent = originalText;
                        closeDeleteConfirmModal();
                        showToastNotification(`${ {{ \Illuminate\Support\Js::from(__('تم حذف')) }} } ${name} ${ {{ \Illuminate\Support\Js::from(__('بنجاح')) }} }`, 'info');
                    }, 300);
                }
            };

            // 🔹 5. الفروع والأدوار لمودال إضافة وتعديل الموظف
            let availableClinicBranches = [
                { id: 1, name: {{ \Illuminate\Support\Js::from(__('الفرع الرئيسي - المعادي')) }} },
                { id: 2, name: {{ \Illuminate\Support\Js::from(__('فرع التجمع الخامس')) }} },
                { id: 3, name: {{ \Illuminate\Support\Js::from(__('فرع المهندسين')) }} },
                { id: 4, name: {{ \Illuminate\Support\Js::from(__('فرع مدينة نصر')) }} }
            ];
            let availableClinicRoles = [
                { id: 1, name: {{ \Illuminate\Support\Js::from(__('سكرتارية واستقبال')) }} },
                { id: 2, name: {{ \Illuminate\Support\Js::from(__('تمريض ورعاية')) }} },
                { id: 3, name: {{ \Illuminate\Support\Js::from(__('مسؤول مواعيد')) }} },
                { id: 4, name: {{ \Illuminate\Support\Js::from(__('مساعد طبيب')) }} }
            ];
            let selectedBranchIds = [1];
            let selectedEditBranchIds = [1];

            function renderBranchesUI() {
                const badgesContainer = document.getElementById('selected-branches-badges');
                const listContainer = document.getElementById('branches-list-options');
                const hiddenInputsContainer = document.getElementById('branches-hidden-inputs');
                const toggleAllBtn = document.getElementById('toggle-all-branches-btn');

                if (!badgesContainer || !listContainer) return;

                if (selectedBranchIds.length === 0) {
                    badgesContainer.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="text-[11px] text-clinic-muted font-medium">اختر فرعاً أو أكثر...</span>')) }};
                } else {
                    badgesContainer.innerHTML = selectedBranchIds.map(id => {
                        const b = availableClinicBranches.find(item => item.id === id);
                        if (!b) return '';
                        return `
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 shrink-0">
                                <span>${escapeHtml(b.name)}</span>
                                <button type="button" class="remove-branch-badge-btn hover:text-rose-500 font-black cursor-pointer leading-none text-[12px]" data-branch-id="${b.id}">&times;</button>
                            </span>
                        `;
                    }).join('');

                    badgesContainer.querySelectorAll('.remove-branch-badge-btn').forEach(btn => {
                        btn.addEventListener('click', function (e) {
                            e.stopPropagation();
                            const bId = parseInt(this.getAttribute('data-branch-id'));
                            selectedBranchIds = selectedBranchIds.filter(id => id !== bId);
                            renderBranchesUI();
                        });
                    });
                }

                listContainer.innerHTML = availableClinicBranches.map(b => {
                    const isSelected = selectedBranchIds.includes(b.id);
                    return `
                        <div class="branch-opt-row flex items-center justify-between p-2 rounded-xl border cursor-pointer transition-all ${isSelected ? 'border-clinic-primary/50 bg-clinic-primary/10 text-clinic-primary' : 'border-clinic-border/60 bg-clinic-bg-subtle text-clinic-text hover:border-clinic-primary/30'}" data-branch-id="${b.id}">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-4 h-4 rounded-md border flex items-center justify-center transition-colors ${isSelected ? 'bg-clinic-primary border-clinic-primary text-white' : 'bg-clinic-card border-clinic-border'}">
                                    <span class="material-symbols-outlined text-[13px] font-black ${isSelected ? 'block' : 'hidden'}">check</span>
                                </div>
                                <span class="text-xs font-bold truncate">${escapeHtml(b.name)}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">apartment</span>
                        </div>
                    `;
                }).join('');

                listContainer.querySelectorAll('.branch-opt-row').forEach(row => {
                    row.addEventListener('click', function (e) {
                        e.stopPropagation();
                        const bId = parseInt(this.getAttribute('data-branch-id'));
                        if (selectedBranchIds.includes(bId)) {
                            selectedBranchIds = selectedBranchIds.filter(id => id !== bId);
                        } else {
                            selectedBranchIds.push(bId);
                        }
                        renderBranchesUI();
                    });
                });

                if (hiddenInputsContainer) {
                    hiddenInputsContainer.innerHTML = selectedBranchIds.map(id => `<input type="hidden" name="branch_ids[]" value="${id}">`).join('');
                }

                if (toggleAllBtn) {
                    const allSelected = selectedBranchIds.length === availableClinicBranches.length;
                    toggleAllBtn.textContent = allSelected ? {{ \Illuminate\Support\Js::from(__('إلغاء التحديد')) }} : {{ \Illuminate\Support\Js::from(__('تحديد الكل')) }};
                }
            }

            function renderEditBranchesUI() {
                const badgesContainer = document.getElementById('edit-selected-branches-badges');
                const listContainer = document.getElementById('edit-branches-list-options');
                const hiddenInputsContainer = document.getElementById('edit-branches-hidden-inputs');
                const toggleAllBtn = document.getElementById('edit-toggle-all-branches-btn');

                if (!badgesContainer || !listContainer) return;

                if (selectedEditBranchIds.length === 0) {
                    badgesContainer.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="text-[11px] text-clinic-muted font-medium">اختر فرعاً أو أكثر...</span>')) }};
                } else {
                    badgesContainer.innerHTML = selectedEditBranchIds.map(id => {
                        const b = availableClinicBranches.find(item => item.id === id);
                        if (!b) return '';
                        return `
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 shrink-0">
                                <span>${escapeHtml(b.name)}</span>
                                <button type="button" class="remove-edit-branch-badge-btn hover:text-rose-500 font-black cursor-pointer leading-none text-[12px]" data-branch-id="${b.id}">&times;</button>
                            </span>
                        `;
                    }).join('');

                    badgesContainer.querySelectorAll('.remove-edit-branch-badge-btn').forEach(btn => {
                        btn.addEventListener('click', function (e) {
                            e.stopPropagation();
                            const bId = parseInt(this.getAttribute('data-branch-id'));
                            selectedEditBranchIds = selectedEditBranchIds.filter(id => id !== bId);
                            renderEditBranchesUI();
                        });
                    });
                }

                listContainer.innerHTML = availableClinicBranches.map(b => {
                    const isSelected = selectedEditBranchIds.includes(b.id);
                    return `
                        <div class="edit-branch-opt-row flex items-center justify-between p-2 rounded-xl border cursor-pointer transition-all ${isSelected ? 'border-clinic-primary/50 bg-clinic-primary/10 text-clinic-primary' : 'border-clinic-border/60 bg-clinic-bg-subtle text-clinic-text hover:border-clinic-primary/30'}" data-branch-id="${b.id}">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-4 h-4 rounded-md border flex items-center justify-center transition-colors ${isSelected ? 'bg-clinic-primary border-clinic-primary text-white' : 'bg-clinic-card border-clinic-border'}">
                                    <span class="material-symbols-outlined text-[13px] font-black ${isSelected ? 'block' : 'hidden'}">check</span>
                                </div>
                                <span class="text-xs font-bold truncate">${escapeHtml(b.name)}</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">apartment</span>
                        </div>
                    `;
                }).join('');

                listContainer.querySelectorAll('.edit-branch-opt-row').forEach(row => {
                    row.addEventListener('click', function (e) {
                        e.stopPropagation();
                        const bId = parseInt(this.getAttribute('data-branch-id'));
                        if (selectedEditBranchIds.includes(bId)) {
                            selectedEditBranchIds = selectedEditBranchIds.filter(id => id !== bId);
                        } else {
                            selectedEditBranchIds.push(bId);
                        }
                        renderEditBranchesUI();
                    });
                });

                if (hiddenInputsContainer) {
                    hiddenInputsContainer.innerHTML = selectedEditBranchIds.map(id => `<input type="hidden" name="branch_ids[]" value="${id}">`).join('');
                }

                if (toggleAllBtn) {
                    const allSelected = selectedEditBranchIds.length === availableClinicBranches.length;
                    toggleAllBtn.textContent = allSelected ? {{ \Illuminate\Support\Js::from(__('إلغاء التحديد')) }} : {{ \Illuminate\Support\Js::from(__('تحديد الكل')) }};
                }
            }

            async function fetchBranchesFromApi() {
                try {
                    const response = await fetch(`/api/v1/branches?clinic_id=${clinicId}`, {
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const result = await response.json();
                    const list = result.data || result.branches;
                    if (result.success && Array.isArray(list) && list.length > 0) {
                        availableClinicBranches = list.map(b => ({
                            id: b.id,
                            name: b.name,
                            city: b.city || b.address || ''
                        }));
                        if (selectedBranchIds.length === 0 || !availableClinicBranches.some(b => selectedBranchIds.includes(b.id))) {
                            selectedBranchIds = [availableClinicBranches[0].id];
                        }
                        if (selectedEditBranchIds.length === 0 || !availableClinicBranches.some(b => selectedEditBranchIds.includes(b.id))) {
                            selectedEditBranchIds = [availableClinicBranches[0].id];
                        }
                        renderBranchesUI();
                        renderEditBranchesUI();
                    }
                } catch (err) {
                    console.warn('Branches API fetch skipped.', err);
                }
            }

            async function fetchRolesFromApi() {
                try {
                    const response = await fetch('/api/v1/doctor/roles', {
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const result = await response.json();
                    if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                        const assignable = result.data.filter(r => !r.is_default);
                        const rolesToUse = assignable.length > 0 ? assignable : result.data;
                        availableClinicRoles = rolesToUse;
                        renderRolesMenu(rolesToUse);
                        renderEditRolesMenu(rolesToUse);
                    }
                } catch (err) {
                    console.warn('Roles API fetch skipped.', err);
                }
            }

            function renderRolesMenu(roles) {
                const roleMenu = document.getElementById('role-menu');
                const roleLabel = document.getElementById('role-label');
                const roleInput = document.getElementById('role-input');
                if (!roleMenu || !roles || roles.length === 0) return;

                roleMenu.innerHTML = roles.map((r, idx) => {
                    const isFirst = idx === 0;
                    return `
                        <div class="role-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors ${isFirst ? 'bg-clinic-primary/10 text-clinic-primary' : 'text-clinic-text hover:bg-clinic-bg-subtle'}" data-val="${r.id}" data-label="${escapeHtml(r.name)}">
                            <span class="truncate">${escapeHtml(r.name)}</span>
                            <span class="material-symbols-outlined text-[14px] check-icon ${isFirst ? '' : 'hidden'}">check</span>
                        </div>
                    `;
                }).join('');

                if (roles.length > 0) {
                    if (roleInput) roleInput.value = roles[0].id;
                    if (roleLabel) roleLabel.textContent = roles[0].name;
                }

                roleMenu.querySelectorAll('.role-opt').forEach(opt => {
                    opt.onclick = function (e) {
                        e.stopPropagation();
                        const val = this.getAttribute('data-val');
                        const label = this.getAttribute('data-label');
                        if (roleInput) roleInput.value = val;
                        if (roleLabel) roleLabel.textContent = label;

                        roleMenu.querySelectorAll('.role-opt').forEach(o => {
                            o.classList.remove('bg-clinic-primary/10', 'text-clinic-primary');
                            o.classList.add('text-clinic-text');
                            const chk = o.querySelector('.check-icon');
                            if (chk) chk.classList.add('hidden');
                        });

                        this.classList.add('bg-clinic-primary/10', 'text-clinic-primary');
                        this.classList.remove('text-clinic-text');
                        const check = this.querySelector('.check-icon');
                        if (check) check.classList.remove('hidden');

                        roleMenu.classList.add('hidden');
                        const roleChevron = document.getElementById('role-chevron');
                        if (roleChevron) roleChevron.classList.remove('rotate-180');
                    };
                });
            }

            function renderEditRolesMenu(roles) {
                const roleMenu = document.getElementById('edit-role-menu');
                const roleLabel = document.getElementById('edit-role-label');
                const roleInput = document.getElementById('edit-role-input');
                if (!roleMenu || !roles || roles.length === 0) return;

                const currentRoleId = roleInput ? roleInput.value : '';

                roleMenu.innerHTML = roles.map((r, idx) => {
                    const isSelected = String(r.id) === String(currentRoleId) || (!currentRoleId && idx === 0);
                    return `
                        <div class="edit-role-opt flex items-center justify-between p-2 rounded-lg text-xs font-bold cursor-pointer transition-colors ${isSelected ? 'bg-clinic-primary/10 text-clinic-primary' : 'text-clinic-text hover:bg-clinic-bg-subtle'}" data-val="${r.id}" data-label="${escapeHtml(r.name)}">
                            <span class="truncate">${escapeHtml(r.name)}</span>
                            <span class="material-symbols-outlined text-[14px] check-icon ${isSelected ? '' : 'hidden'}">check</span>
                        </div>
                    `;
                }).join('');

                roleMenu.querySelectorAll('.edit-role-opt').forEach(opt => {
                    opt.onclick = function (e) {
                        e.stopPropagation();
                        const val = this.getAttribute('data-val');
                        const label = this.getAttribute('data-label');
                        if (roleInput) roleInput.value = val;
                        if (roleLabel) roleLabel.textContent = label;

                        roleMenu.querySelectorAll('.edit-role-opt').forEach(o => {
                            o.classList.remove('bg-clinic-primary/10', 'text-clinic-primary');
                            o.classList.add('text-clinic-text');
                            const chk = o.querySelector('.check-icon');
                            if (chk) chk.classList.add('hidden');
                        });

                        this.classList.add('bg-clinic-primary/10', 'text-clinic-primary');
                        this.classList.remove('text-clinic-text');
                        const check = this.querySelector('.check-icon');
                        if (check) check.classList.remove('hidden');

                        roleMenu.classList.add('hidden');
                        const roleChevron = document.getElementById('edit-role-chevron');
                        if (roleChevron) roleChevron.classList.remove('rotate-180');
                    };
                });
            }

            function initStaffModalControls() {
                const staffTypeTrigger = document.getElementById('staff-type-trigger');
                const staffTypeMenu = document.getElementById('staff-type-menu');
                const staffTypeChevron = document.getElementById('staff-type-chevron');
                const staffTypeLabel = document.getElementById('staff-type-label');
                const staffTypeInput = document.getElementById('staff-type-input');

                if (staffTypeTrigger && staffTypeMenu) {
                    staffTypeTrigger.onclick = function (e) {
                        e.stopPropagation();
                        closeAllDropdowns(staffTypeMenu);
                        const isHidden = staffTypeMenu.classList.contains('hidden');
                        staffTypeMenu.classList.toggle('hidden', !isHidden);
                        if (staffTypeChevron) staffTypeChevron.classList.toggle('rotate-180', isHidden);
                    };

                    staffTypeMenu.querySelectorAll('.staff-type-opt').forEach(opt => {
                        opt.onclick = function (e) {
                            e.stopPropagation();
                            const val = this.getAttribute('data-val');
                            const label = this.getAttribute('data-label');
                            if (staffTypeInput) staffTypeInput.value = val;
                            if (staffTypeLabel) staffTypeLabel.textContent = label;

                            staffTypeMenu.querySelectorAll('.staff-type-opt').forEach(o => {
                                o.classList.remove('bg-clinic-primary/10', 'text-clinic-primary');
                                o.classList.add('text-clinic-text');
                                const chk = o.querySelector('.check-icon');
                                if (chk) chk.classList.add('hidden');
                            });

                            this.classList.add('bg-clinic-primary/10', 'text-clinic-primary');
                            this.classList.remove('text-clinic-text');
                            const check = this.querySelector('.check-icon');
                            if (check) check.classList.remove('hidden');

                            staffTypeMenu.classList.add('hidden');
                            if (staffTypeChevron) staffTypeChevron.classList.remove('rotate-180');
                        };
                    });
                }

                const roleTrigger = document.getElementById('role-trigger');
                const roleMenu = document.getElementById('role-menu');
                const roleChevron = document.getElementById('role-chevron');
                const roleLabel = document.getElementById('role-label');
                const roleInput = document.getElementById('role-input');

                if (roleTrigger && roleMenu) {
                    roleTrigger.onclick = function (e) {
                        e.stopPropagation();
                        closeAllDropdowns(roleMenu);
                        const isHidden = roleMenu.classList.contains('hidden');
                        roleMenu.classList.toggle('hidden', !isHidden);
                        if (roleChevron) roleChevron.classList.toggle('rotate-180', isHidden);
                    };

                    roleMenu.querySelectorAll('.role-opt').forEach(opt => {
                        opt.onclick = function (e) {
                            e.stopPropagation();
                            const val = this.getAttribute('data-val');
                            const label = this.getAttribute('data-label');
                            if (roleInput) roleInput.value = val;
                            if (roleLabel) roleLabel.textContent = label;

                            roleMenu.querySelectorAll('.role-opt').forEach(o => {
                                o.classList.remove('bg-clinic-primary/10', 'text-clinic-primary');
                                o.classList.add('text-clinic-text');
                                const chk = o.querySelector('.check-icon');
                                if (chk) chk.classList.add('hidden');
                            });

                            this.classList.add('bg-clinic-primary/10', 'text-clinic-primary');
                            this.classList.remove('text-clinic-text');
                            const check = this.querySelector('.check-icon');
                            if (check) check.classList.remove('hidden');

                            roleMenu.classList.add('hidden');
                            if (roleChevron) roleChevron.classList.remove('rotate-180');
                        };
                    });
                }

                const branchesTrigger = document.getElementById('branches-trigger');
                const branchesMenu = document.getElementById('branches-menu');
                const branchesChevron = document.getElementById('branches-chevron');
                const toggleAllBtn = document.getElementById('toggle-all-branches-btn');

                if (branchesTrigger && branchesMenu) {
                    branchesTrigger.onclick = function (e) {
                        e.stopPropagation();
                        closeAllDropdowns(branchesMenu);
                        const isHidden = branchesMenu.classList.contains('hidden');
                        branchesMenu.classList.toggle('hidden', !isHidden);
                        if (branchesChevron) branchesChevron.classList.toggle('rotate-180', isHidden);
                    };

                    if (toggleAllBtn) {
                        toggleAllBtn.onclick = function (e) {
                            e.stopPropagation();
                            if (selectedBranchIds.length === availableClinicBranches.length) {
                                selectedBranchIds = [];
                            } else {
                                selectedBranchIds = availableClinicBranches.map(b => b.id);
                            }
                            renderBranchesUI();
                        };
                    }
                }

                // 🔹 عناصر تحكم مودال التعديل
                const editStaffTypeTrigger = document.getElementById('edit-staff-type-trigger');
                const editStaffTypeMenu = document.getElementById('edit-staff-type-menu');
                const editStaffTypeChevron = document.getElementById('edit-staff-type-chevron');
                const editStaffTypeLabel = document.getElementById('edit-staff-type-label');
                const editStaffTypeInput = document.getElementById('edit-staff-type-input');

                if (editStaffTypeTrigger && editStaffTypeMenu) {
                    editStaffTypeTrigger.onclick = function (e) {
                        e.stopPropagation();
                        closeAllDropdowns(editStaffTypeMenu);
                        const isHidden = editStaffTypeMenu.classList.contains('hidden');
                        editStaffTypeMenu.classList.toggle('hidden', !isHidden);
                        if (editStaffTypeChevron) editStaffTypeChevron.classList.toggle('rotate-180', isHidden);
                    };

                    editStaffTypeMenu.querySelectorAll('.edit-staff-type-opt').forEach(opt => {
                        opt.onclick = function (e) {
                            e.stopPropagation();
                            const val = this.getAttribute('data-val');
                            const label = this.getAttribute('data-label');
                            if (editStaffTypeInput) editStaffTypeInput.value = val;
                            if (editStaffTypeLabel) editStaffTypeLabel.textContent = label;

                            editStaffTypeMenu.querySelectorAll('.edit-staff-type-opt').forEach(o => {
                                o.classList.remove('bg-clinic-primary/10', 'text-clinic-primary');
                                o.classList.add('text-clinic-text');
                                const chk = o.querySelector('.check-icon');
                                if (chk) chk.classList.add('hidden');
                            });

                            this.classList.add('bg-clinic-primary/10', 'text-clinic-primary');
                            this.classList.remove('text-clinic-text');
                            const check = this.querySelector('.check-icon');
                            if (check) check.classList.remove('hidden');

                            editStaffTypeMenu.classList.add('hidden');
                            if (editStaffTypeChevron) editStaffTypeChevron.classList.remove('rotate-180');
                        };
                    });
                }

                const editRoleTrigger = document.getElementById('edit-role-trigger');
                const editRoleMenu = document.getElementById('edit-role-menu');
                const editRoleChevron = document.getElementById('edit-role-chevron');

                if (editRoleTrigger && editRoleMenu) {
                    editRoleTrigger.onclick = function (e) {
                        e.stopPropagation();
                        closeAllDropdowns(editRoleMenu);
                        const isHidden = editRoleMenu.classList.contains('hidden');
                        editRoleMenu.classList.toggle('hidden', !isHidden);
                        if (editRoleChevron) editRoleChevron.classList.toggle('rotate-180', isHidden);
                    };
                }

                const editBranchesTrigger = document.getElementById('edit-branches-trigger');
                const editBranchesMenu = document.getElementById('edit-branches-menu');
                const editBranchesChevron = document.getElementById('edit-branches-chevron');
                const editToggleAllBtn = document.getElementById('edit-toggle-all-branches-btn');

                if (editBranchesTrigger && editBranchesMenu) {
                    editBranchesTrigger.onclick = function (e) {
                        e.stopPropagation();
                        closeAllDropdowns(editBranchesMenu);
                        const isHidden = editBranchesMenu.classList.contains('hidden');
                        editBranchesMenu.classList.toggle('hidden', !isHidden);
                        if (editBranchesChevron) editBranchesChevron.classList.toggle('rotate-180', isHidden);
                    };

                    if (editToggleAllBtn) {
                        editToggleAllBtn.onclick = function (e) {
                            e.stopPropagation();
                            if (selectedEditBranchIds.length === availableClinicBranches.length) {
                                selectedEditBranchIds = [];
                            } else {
                                selectedEditBranchIds = availableClinicBranches.map(b => b.id);
                            }
                            renderEditBranchesUI();
                        };
                    }
                }

                renderBranchesUI();
                renderEditBranchesUI();

                document.addEventListener('click', function () {
                    closeAllDropdowns();
                });
            }

            function closeAllDropdowns(exceptMenu = null) {
                const menus = [
                    { menu: document.getElementById('staff-type-menu'), chevron: document.getElementById('staff-type-chevron') },
                    { menu: document.getElementById('role-menu'), chevron: document.getElementById('role-chevron') },
                    { menu: document.getElementById('branches-menu'), chevron: document.getElementById('branches-chevron') },
                    { menu: document.getElementById('edit-staff-type-menu'), chevron: document.getElementById('edit-staff-type-chevron') },
                    { menu: document.getElementById('edit-role-menu'), chevron: document.getElementById('edit-role-chevron') },
                    { menu: document.getElementById('edit-branches-menu'), chevron: document.getElementById('edit-branches-chevron') }
                ];

                menus.forEach(({ menu, chevron }) => {
                    if (menu && menu !== exceptMenu) {
                        menu.classList.add('hidden');
                        if (chevron) chevron.classList.remove('rotate-180');
                    }
                });
            }

            // 🔹 6. إضافة موظف جديد عبر API: POST /api/v1/doctor/staff
            window.submitNewStaffMember = async function () {
                const submitBtn = document.getElementById('submit-staff-btn');
                const nameInput = document.getElementById('staff-name-input');
                const nameEnInput = document.getElementById('staff-name-en-input');
                const titleEnInput = document.getElementById('staff-title-en-input');
                const specialtyEnInput = document.getElementById('staff-specialty-en-input');
                const bioEnInput = document.getElementById('staff-bio-en-input');
                const phoneInput = document.getElementById('staff-phone-input');
                const emailInput = document.getElementById('staff-email-input');
                const passwordInput = document.getElementById('staff-password-input');
                const staffTypeInput = document.getElementById('staff-type-input');
                const roleInput = document.getElementById('role-input');

                const name = nameInput ? nameInput.value.trim() : '';
                const phone = phoneInput ? phoneInput.value.trim() : '';
                const email = emailInput ? emailInput.value.trim() : '';
                const password = passwordInput ? passwordInput.value : '';
                const staffType = staffTypeInput ? staffTypeInput.value : 'secretary';
                const roleId = roleInput && roleInput.value ? parseInt(roleInput.value) : null;

                if (!name) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى كتابة الاسم الكامل للموظف')) }}, 'warning');
                    nameInput && nameInput.focus();
                    return;
                }

                if (!phone) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى إدخال رقم هاتف الموظف')) }}, 'warning');
                    phoneInput && phoneInput.focus();
                    return;
                }

                if (!password || password.length < 6) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى إدخال كلمة مرور لا تقل عن 6 أحرف')) }}, 'warning');
                    passwordInput && passwordInput.focus();
                    return;
                }

                if (!roleId) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى اختيار دور الموظف من القائمة')) }}, 'warning');
                    return;
                }

                const shiftStartTime = document.getElementById('staff-shift-start')?.value || null;
                const shiftEndTime = document.getElementById('staff-shift-end')?.value || null;

                const payload = {
                    name: name,
                    name_en: nameEnInput ? nameEnInput.value.trim() || null : null,
                    title_en: titleEnInput ? titleEnInput.value.trim() || null : null,
                    specialty_en: specialtyEnInput ? specialtyEnInput.value.trim() || null : null,
                    bio_en: bioEnInput ? bioEnInput.value.trim() || null : null,
                    phone: phone,
                    email: email || null,
                    password: password,
                    staff_type: staffType,
                    role_id: roleId,
                    branch_ids: selectedBranchIds,
                    shift_start_time: shiftStartTime,
                    shift_end_time: shiftEndTime
                };

                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                        <span>${ {{ \Illuminate\Support\Js::from(__('جارٍ حفظ وإرسال الدعوة...')) }} }</span>
                    `;
                }

                try {
                    const response = await fetch('/api/v1/doctor/staff', {
                        method: 'POST',
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });

                    const result = await response.json();

                    if ((response.ok || response.status === 201) && (result.success !== false)) {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم حفظ وإرسال دعوة الانضمام للموظف بنجاح')) }}, 'success');

                        if (nameInput) nameInput.value = '';
                        if (nameEnInput) nameEnInput.value = '';
                        if (titleEnInput) titleEnInput.value = '';
                        if (specialtyEnInput) specialtyEnInput.value = '';
                        if (bioEnInput) bioEnInput.value = '';
                        if (phoneInput) phoneInput.value = '';
                        if (emailInput) emailInput.value = '';
                        if (passwordInput) passwordInput.value = '';
                        const sStart = document.getElementById('staff-shift-start');
                        const sEnd = document.getElementById('staff-shift-end');
                        if (sStart) sStart.value = '';
                        if (sEnd) sEnd.value = '';

                        closeAddStaffModal();

                        // تحديث قائمة الموظفين
                        if (result.data) {
                            allLoadedStaff.unshift({
                                id: result.data.id || Date.now(),
                                name: result.data.name,
                                phone: result.data.phone || phone,
                                email: result.data.email || email,
                                staff_type: result.data.staff_type || staffType,
                                staff_type_label: result.data.staff_type_label || (staffType === 'nurse' ? {{ \Illuminate\Support\Js::from(__('تمريض')) }} : {{ \Illuminate\Support\Js::from(__('سكرتيرة')) }}),
                                role_id: result.data.role_id || roleId,
                                role_name: result.data.role_name || (result.data.role && result.data.role.name) || '',
                                shift: result.data.shift || {{ \Illuminate\Support\Js::from(__('مواعيد العمل: غير محددة')) }},
                                status: result.data.status || {{ \Illuminate\Support\Js::from(__('نشط')) }},
                                is_active: result.data.is_active !== undefined ? Boolean(result.data.is_active) : true,
                                permissions: Array.isArray(result.data.permissions) ? result.data.permissions : [],
                                branches: Array.isArray(result.data.branches) ? result.data.branches : [],
                                avatar: result.data.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=120&auto=format&fit=crop&q=80'
                            });
                            renderStaffCards();
                        } else {
                            fetchStaffFromApi();
                        }
                    } else {
                        let errorMessage = result.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ بيانات الموظف.')) }};
                        if (result.errors) {
                            const firstErr = Object.values(result.errors).flat()[0];
                            if (firstErr) errorMessage = firstErr;
                        }
                        showToastNotification(errorMessage, 'error');
                    }
                } catch (error) {
                    showToastNotification(error.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnHtml;
                    }
                }
            };

            // 🔹 7. تعديل موظف حالي عبر API: PUT /api/v1/doctor/staff/{id}
            window.openEditStaffModal = async function (staffId) {
                const member = allLoadedStaff.find(s => String(s.id) === String(staffId));
                
                const idInput = document.getElementById('edit-staff-id');
                const nameInput = document.getElementById('edit-staff-name-input');
                const nameEnInput = document.getElementById('edit-staff-name-en-input');
                const titleEnInput = document.getElementById('edit-staff-title-en-input');
                const specialtyEnInput = document.getElementById('edit-staff-specialty-en-input');
                const bioEnInput = document.getElementById('edit-staff-bio-en-input');
                const phoneInput = document.getElementById('edit-staff-phone-input');
                const emailInput = document.getElementById('edit-staff-email-input');
                const staffTypeInput = document.getElementById('edit-staff-type-input');
                const staffTypeLabel = document.getElementById('edit-staff-type-label');
                const roleInput = document.getElementById('edit-role-input');
                const roleLabel = document.getElementById('edit-role-label');

                if (idInput) idInput.value = staffId;
                if (nameInput) nameInput.value = member?.name || '';
                if (nameEnInput) nameEnInput.value = member?.name_en || '';
                if (titleEnInput) titleEnInput.value = member?.title_en || '';
                if (specialtyEnInput) specialtyEnInput.value = member?.specialty_en || '';
                if (bioEnInput) bioEnInput.value = member?.bio_en || '';
                if (phoneInput) phoneInput.value = member?.phone || '';
                if (emailInput) emailInput.value = member?.email || '';

                // نوع الموظف
                const currentType = (member?.staff_type === 'nurse' || member?.staff_type === 'nursing') ? 'nurse' : 'secretary';
                if (staffTypeInput) staffTypeInput.value = currentType;
                if (staffTypeLabel) staffTypeLabel.textContent = currentType === 'nurse' ? {{ \Illuminate\Support\Js::from(__('ممرض/ه')) }} : {{ \Illuminate\Support\Js::from(__('سكرتارية واستقبال')) }};
                
                const typeMenu = document.getElementById('edit-staff-type-menu');
                if (typeMenu) {
                    typeMenu.querySelectorAll('.edit-staff-type-opt').forEach(opt => {
                        const isMatch = opt.getAttribute('data-val') === currentType;
                        opt.classList.toggle('bg-clinic-primary/10', isMatch);
                        opt.classList.toggle('text-clinic-primary', isMatch);
                        opt.classList.toggle('text-clinic-text', !isMatch);
                        opt.querySelector('.check-icon')?.classList.toggle('hidden', !isMatch);
                    });
                }

                // الدور
                const currentRoleId = member?.role_id || (availableClinicRoles[0]?.id || 1);
                const roleObj = availableClinicRoles.find(r => String(r.id) === String(currentRoleId)) || availableClinicRoles[0];
                if (roleInput) roleInput.value = roleObj ? roleObj.id : currentRoleId;
                if (roleLabel) roleLabel.textContent = roleObj ? roleObj.name : (member?.role_name || {{ \Illuminate\Support\Js::from(__('اختر الدور...')) }});
                renderEditRolesMenu(availableClinicRoles);

                // الفروع
                if (member && Array.isArray(member.branches) && member.branches.length > 0) {
                    selectedEditBranchIds = member.branches.map(b => (typeof b === 'object' ? b.id : b));
                } else {
                    selectedEditBranchIds = availableClinicBranches.length > 0 ? [availableClinicBranches[0].id] : [1];
                }
                renderEditBranchesUI();

                const editShiftStart = document.getElementById('edit-staff-shift-start');
                const editShiftEnd = document.getElementById('edit-staff-shift-end');
                if (editShiftStart) editShiftStart.value = '';
                if (editShiftEnd) editShiftEnd.value = '';

                // فتح المودال فوراً
                openEditStaffModalUI();

                // استدعاء بيانات حديثة من الخادم لتحديث التفاصيل
                try {
                    const response = await fetch(`/api/v1/doctor/staff/${staffId}`, {
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });
                    if (response.ok) {
                        const result = await response.json();
                        const fresh = result.data || result;
                        if (fresh && fresh.id) {
                            if (nameInput && fresh.name) nameInput.value = fresh.name;
                            if (nameEnInput) nameEnInput.value = fresh.name_en || '';
                            if (titleEnInput) titleEnInput.value = fresh.title_en || '';
                            if (specialtyEnInput) specialtyEnInput.value = fresh.specialty_en || '';
                            if (bioEnInput) bioEnInput.value = fresh.bio_en || '';
                            if (phoneInput && fresh.phone) phoneInput.value = fresh.phone;
                            if (emailInput && fresh.email !== undefined) emailInput.value = fresh.email || '';
                            if (fresh.role_id) {
                                if (roleInput) roleInput.value = fresh.role_id;
                                const r = availableClinicRoles.find(item => String(item.id) === String(fresh.role_id));
                                if (roleLabel && r) roleLabel.textContent = r.name;
                            }
                            if (Array.isArray(fresh.branches) && fresh.branches.length > 0) {
                                selectedEditBranchIds = fresh.branches.map(b => (typeof b === 'object' ? b.id : b));
                                renderEditBranchesUI();
                            }
                        }
                    }
                } catch (err) {
                    console.warn('Fresh staff info fetch skipped.', err);
                }
            };

            function openEditStaffModalUI() {
                const modal = document.getElementById('edit-staff-modal');
                const card = document.getElementById('edit-staff-card');
                if (!modal || !card) return;
                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    card.classList.remove('translate-y-full');
                    card.classList.add('translate-y-0');
                }, 10);
            }

            window.closeEditStaffModal = function () {
                const modal = document.getElementById('edit-staff-modal');
                const card = document.getElementById('edit-staff-card');
                if (!modal || !card) return;
                card.classList.remove('translate-y-0');
                card.classList.add('translate-y-full');
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                }, 300);
            };

            window.submitUpdateStaffMember = async function () {
                const staffId = document.getElementById('edit-staff-id')?.value;
                if (!staffId) return;

                const submitBtn = document.getElementById('submit-edit-staff-btn');
                const nameInput = document.getElementById('edit-staff-name-input');
                const nameEnInput = document.getElementById('edit-staff-name-en-input');
                const titleEnInput = document.getElementById('edit-staff-title-en-input');
                const specialtyEnInput = document.getElementById('edit-staff-specialty-en-input');
                const bioEnInput = document.getElementById('edit-staff-bio-en-input');
                const phoneInput = document.getElementById('edit-staff-phone-input');
                const emailInput = document.getElementById('edit-staff-email-input');
                const staffTypeInput = document.getElementById('edit-staff-type-input');
                const roleInput = document.getElementById('edit-role-input');

                const name = nameInput ? nameInput.value.trim() : '';
                const phone = phoneInput ? phoneInput.value.trim() : '';
                const email = emailInput ? emailInput.value.trim() : '';
                const staffType = staffTypeInput ? staffTypeInput.value : 'secretary';
                const roleId = roleInput && roleInput.value ? parseInt(roleInput.value) : null;
                const shiftStartTime = document.getElementById('edit-staff-shift-start')?.value || null;
                const shiftEndTime = document.getElementById('edit-staff-shift-end')?.value || null;

                if (!name) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى كتابة الاسم الكامل للموظف')) }}, 'warning');
                    nameInput && nameInput.focus();
                    return;
                }

                if (!phone) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى إدخال رقم هاتف الموظف')) }}, 'warning');
                    phoneInput && phoneInput.focus();
                    return;
                }

                if (!roleId) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى اختيار دور الموظف من القائمة')) }}, 'warning');
                    return;
                }

                const payload = {
                    name: name,
                    name_en: nameEnInput ? nameEnInput.value.trim() || null : null,
                    title_en: titleEnInput ? titleEnInput.value.trim() || null : null,
                    specialty_en: specialtyEnInput ? specialtyEnInput.value.trim() || null : null,
                    bio_en: bioEnInput ? bioEnInput.value.trim() || null : null,
                    phone: phone,
                    email: email || null,
                    staff_type: staffType,
                    role_id: roleId,
                    branch_ids: selectedEditBranchIds,
                    shift_start_time: shiftStartTime,
                    shift_end_time: shiftEndTime
                };

                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                        <span>${ {{ \Illuminate\Support\Js::from(__('جارٍ حفظ التعديلات...')) }} }</span>
                    `;
                }

                try {
                    const response = await fetch(`/api/v1/doctor/staff/${staffId}`, {
                        method: 'PUT',
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });

                    const result = await response.json();

                    if ((response.ok || response.status === 200) && (result.success !== false)) {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم تحديث بيانات الموظف بنجاح')) }}, 'success');
                        closeEditStaffModal();

                        // تحديث بيانات الموظف في الواجهة
                        const idx = allLoadedStaff.findIndex(s => String(s.id) === String(staffId));
                        const roleObj = availableClinicRoles.find(r => String(r.id) === String(roleId));
                        if (idx !== -1) {
                            allLoadedStaff[idx].name = name;
                            allLoadedStaff[idx].phone = phone;
                            allLoadedStaff[idx].email = email;
                            allLoadedStaff[idx].staff_type = staffType;
                            allLoadedStaff[idx].staff_type_label = staffType === 'nurse' ? {{ \Illuminate\Support\Js::from(__('تمريض')) }} : {{ \Illuminate\Support\Js::from(__('سكرتيرة')) }};
                            allLoadedStaff[idx].role_id = roleId;
                            if (roleObj) allLoadedStaff[idx].role_name = roleObj.name;
                            allLoadedStaff[idx].branches = availableClinicBranches.filter(b => selectedEditBranchIds.includes(b.id));

                            if (result.data) {
                                allLoadedStaff[idx] = { ...allLoadedStaff[idx], ...result.data };
                            }
                        }
                        renderStaffCards();
                    } else {
                        let errorMessage = result.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ التعديلات.')) }};
                        if (result.errors) {
                            const firstErr = Object.values(result.errors).flat()[0];
                            if (firstErr) errorMessage = firstErr;
                        }
                        showToastNotification(errorMessage, 'error');
                    }
                } catch (error) {
                    showToastNotification(error.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnHtml;
                    }
                }
            };

            // 🔹 8. تهيئة الصفحة والتبويبات
            function initStaff() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabs = root.querySelectorAll('.staff-tab-btn');

                if (tabs && tabs.length > 0) {
                    tabs.forEach(tab => {
                        tab.onclick = function () {
                            tabs.forEach(t => {
                                t.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                                t.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                            });
                            this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                            this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                            const filter = this.getAttribute('data-filter') || 'all';
                            filterStaffCards(filter);
                        };
                    });

                    window.resetStaffFilter = function () {
                        if (tabs.length > 0) {
                            tabs[0].click();
                        }
                    };
                }

                initStaffModalControls();
                fetchBranchesFromApi();
                fetchRolesFromApi();
                fetchPermissionsFromApi();
                fetchStaffFromApi();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initStaff);
            } else {
                initStaff();
            }
            document.addEventListener('mobile:navigated', initStaff);
        })();

        // إظهار / إخفاء كلمة المرور
        window.togglePasswordVisibility = function (inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('.material-symbols-outlined');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) icon.textContent = 'visibility_off';
            } else {
                input.type = 'password';
                if (icon) icon.textContent = 'visibility';
            }
        };

        window.openAddStaffModal = function () {
            const modal = document.getElementById('add-staff-modal');
            const card = document.getElementById('add-staff-card');
            if (!modal || !card) return;

            ['staff-name-en-input', 'staff-title-en-input', 'staff-specialty-en-input', 'staff-bio-en-input'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });

            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
            }, 10);
        };

        window.closeAddStaffModal = function () {
            const modal = document.getElementById('add-staff-modal');
            const card = document.getElementById('add-staff-card');
            if (!modal || !card) return;
            card.classList.remove('translate-y-0');
            card.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        };

        // إغلاق المودالات عند النقر على الخلفية
        document.addEventListener('click', function (e) {
            const delModal = document.getElementById('delete-confirm-modal');
            if (e.target === delModal) window.closeDeleteConfirmModal && window.closeDeleteConfirmModal();

            const addModal = document.getElementById('add-staff-modal');
            if (e.target === addModal) window.closeAddStaffModal && window.closeAddStaffModal();

            const editModal = document.getElementById('edit-staff-modal');
            if (e.target === editModal) window.closeEditStaffModal && window.closeEditStaffModal();

            const permModal = document.getElementById('edit-permissions-modal');
            if (e.target === permModal) window.closeEditPermissionsModal && window.closeEditPermissionsModal();
        });
    </script>
</x-mobile.layout>
