<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('الأدوار والصلاحيات | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('الأدوار والصلاحيات')" :subtitle="__('إدارة مجموعات الصلاحيات وأدوار طاقم العيادة')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Top Action & Summary Bar -->
        <div class="px-4 pt-3 pb-2 flex items-center justify-between gap-2 border-b border-clinic-border/60 bg-clinic-card/80 backdrop-blur-md z-30 flex-shrink-0 text-start">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20">
                    <span class="material-symbols-outlined text-[18px]">security</span>
                </div>
                <div>
                    <h3 class="font-black text-xs text-clinic-text leading-tight">{{ __('سجل الأدوار والصلاحيات') }}</h3>
                    <p class="text-[9.5px] text-clinic-muted">{{ __('تخصيص مجموعات الصلاحيات للعيادة') }}</p>
                </div>
            </div>

            <button type="button" data-on-click="openAddRoleModal()" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black px-3.5 py-1.5 rounded-xl shadow-xs transition-all flex items-center gap-1 active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add_circle</span>
                <span>{{ __('إضافة دور') }}</span>
            </button>
        </div>

        <!-- 🔹 Filter Chips & Search Bar -->
        <div class="px-4 py-2.5 bg-clinic-card/50 border-b border-clinic-border/40 space-y-2">
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar" id="roles-filter-tabs">
                <span class="hidden">25_RolesAndPermissionsScreen</span>
                <button type="button" data-filter="all" class="role-filter-btn text-[10px] font-bold px-3 py-1 rounded-xl whitespace-nowrap transition-all bg-clinic-primary text-white shadow-xs">
                    {{ __('الكل (') }}<span id="count-all">0</span>)
                </button>
                <button type="button" data-filter="custom" class="role-filter-btn text-[10px] font-bold px-3 py-1 rounded-xl whitespace-nowrap transition-all bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    {{ __('أدوار مخصصة (') }}<span id="count-custom">0</span>)
                </button>
                <button type="button" data-filter="default" class="role-filter-btn text-[10px] font-bold px-3 py-1 rounded-xl whitespace-nowrap transition-all bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    {{ __('أدوار النظام (') }}<span id="count-default">0</span>)
                </button>
            </div>

            <!-- Search Input -->
            <div class="relative">
                <input type="text" id="roles-search-input" data-on-input="handleRolesSearch(this.value)" placeholder="{{ __('ابحث باسم الدور أو اسم الصلاحية...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl pl-3 pr-8 py-1.5 text-[11px] font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-start" />
                <span class="material-symbols-outlined text-clinic-muted text-[16px] absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
            </div>
        </div>

        <!-- 🔹 Roles Cards List -->
        <div class="flex-1 p-4 space-y-3.5 pb-28 text-start">
            <div class="flex items-center justify-between px-1 text-[11px] text-clinic-muted font-bold">
                <span id="roles-visible-summary">{{ __('جارٍ تحميل الأدوار والصلاحيات...') }}</span>
                <span class="text-[10px] text-clinic-primary font-bold flex items-center gap-1 cursor-pointer hover:underline" data-on-click="fetchRolesFromApi()">
                    <span class="material-symbols-outlined text-[13px] animate-spin" id="roles-refresh-spinner" style="display: none;">sync</span>
                    <span>{{ __('تحديث القائمة') }}</span>
                </span>
            </div>

            <!-- Roles Container -->
            <div class="space-y-3" id="roles-cards-container">
                <!-- Rendered dynamically via JavaScript with fallback from SSR data -->
                @if (!empty($data['roles']))
                    @foreach ($data['roles'] as $role)
                        <div class="role-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-start"
                             data-id="{{ $role['id'] }}"
                             data-is-default="{{ !empty($role['is_default']) ? '1' : '0' }}"
                             data-name="{{ $role['name'] }}">
                            <!-- Role Header -->
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-10 h-10 rounded-2xl {{ !empty($role['is_default']) ? 'bg-amber-500/10 text-amber-600 border-amber-500/20' : 'bg-clinic-primary-light text-clinic-primary border-clinic-primary/20' }} flex items-center justify-center border shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">{{ !empty($role['is_default']) ? 'verified_user' : 'admin_panel_settings' }}</span>
                                    </div>
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-xs font-black text-clinic-text leading-tight">{{ $role['name'] }}</h4>
                                            @if (!empty($role['is_default']))
                                                <span class="bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 text-[9px] font-bold px-2 py-0.5 rounded-full">{{ __('نظام أساسي') }}</span>
                                            @else
                                                <span class="bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 text-[9px] font-bold px-2 py-0.5 rounded-full">{{ __('مخصص للعيادة') }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2 text-[10px]">
                                            @if (($role['staff_count'] ?? 0) > 0)
                                                <span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-0.5">
                                                    <span class="material-symbols-outlined text-[13px]">people</span>
                                                    <span>{{ $role['staff_count'] }} {{ __('موظف مسجل') }}</span>
                                                </span>
                                            @else
                                                <span class="text-clinic-muted font-medium flex items-center gap-0.5">
                                                    <span class="material-symbols-outlined text-[13px]">person_off</span>
                                                    <span>{{ __('لا يوجد موظفون بهذا الدور') }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Permissions Section -->
                            <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 space-y-1.5 text-[10px]">
                                <div class="flex items-center justify-between text-[9px] font-black text-clinic-muted">
                                    <span>{{ __('الصلاحيات الممنوحة (') }}{{ count($role['permissions'] ?? []) }}):</span>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    @php $perms = $role['permissions'] ?? []; @endphp
                                    @forelse (array_slice($perms, 0, 5) as $perm)
                                        <span class="bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border/60 text-[9px] font-medium text-clinic-text flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[11px] text-emerald-500">check_circle</span>
                                            <span>{{ is_array($perm) ? ($perm['name'] ?? $perm['key'] ?? '') : $perm }}</span>
                                        </span>
                                    @empty
                                        <span class="text-[9px] text-clinic-muted">{{ __('لا توجد صلاحيات مخصصة') }}</span>
                                    @endforelse

                                    @if (count($perms) > 5)
                                        <span class="bg-clinic-primary/10 text-clinic-primary px-2 py-0.5 rounded-lg border border-clinic-primary/20 text-[9px] font-bold">
                                            +{{ count($perms) - 5 }} {{ __('صلاحيات إضافية') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Actions Footer -->
                            <div class="pt-1 flex items-center justify-end gap-1.5 border-t border-clinic-border/50 text-[10px]">
                                @if (empty($role['is_default']))
                                    <button type="button" data-on-click="openEditRoleModal({{ Js::from((string) ($role['id'])) }})" class="text-clinic-primary hover:text-clinic-primary-hover hover:bg-clinic-primary/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-primary/20" title="{{ __('تعديل الدور والصلاحيات') }}">
                                        <span class="material-symbols-outlined text-[14px]">edit</span>
                                        <span>{{ __('تعديل') }}</span>
                                    </button>

                                    @if (($role['staff_count'] ?? 0) > 0)
                                        <button type="button" data-on-click="showCannotDeleteStaffToast({{ Js::from((string) ($role['staff_count'])) }})" class="text-clinic-muted hover:text-clinic-text bg-clinic-bg-subtle px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-not-allowed border border-clinic-border/60" title="{{ __('لا يمكن حذف الدور لأنه مرتبط بموظفين') }}">
                                            <span class="material-symbols-outlined text-[14px]">lock</span>
                                            <span>{{ __('مرتبط بموظفين') }}</span>
                                        </button>
                                    @else
                                        <button type="button" data-on-click="confirmDeleteRole({{ Js::from((string) ($role['id'])) }}, {{ Js::from((string) ($role['name'])) }})" class="text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-rose-500/20" title="{{ __('حذف الدور') }}">
                                            <span class="material-symbols-outlined text-[14px]">delete</span>
                                            <span>{{ __('حذف') }}</span>
                                        </button>
                                    @endif
                                @else
                                    <span class="text-amber-600 bg-amber-500/10 px-2.5 py-1 rounded-xl font-bold text-[9px] flex items-center gap-1 border border-amber-500/20">
                                        <span class="material-symbols-outlined text-[13px]">lock</span>
                                        <span>{{ __('دور افتراضي للنظام') }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Empty State -->
            <div id="no-roles-found" class="hidden text-center py-10 space-y-2.5 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">security</span>
                </div>
                <h4 class="font-extrabold text-xs text-clinic-text">{{ __('لم يتم العثور على أي أدوار تطابق البحث') }}</h4>
                <p class="text-[10px] text-clinic-muted">{{ __('يمكنك إضافة دور جديد وتعيين صلاحياته أو مسح فلتر البحث.') }}</p>
                <div class="flex items-center justify-center gap-2 pt-1">
                    <button type="button" data-on-click="resetRolesFilter()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl cursor-pointer">
                        {{ __('عرض جميع الأدوار') }}
                    </button>
                    <button type="button" data-on-click="openAddRoleModal()" class="text-[10px] font-bold text-white bg-clinic-primary px-3 py-1 rounded-xl cursor-pointer">
                        {{ __('إضافة دور جديد') }}
                    </button>
                </div>
            </div>

            <!-- Bottom Add Role Button -->
            <div class="pt-2">
                <button type="button" data-on-click="openAddRoleModal()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_moderator</span>
                    <span>{{ __('إضافة دور وظيفي جديد') }}</span>
                </button>
            </div>
        </div>

        <!-- 🔹 مودال إضافة / تعديل دور (Add / Edit Role Modal) -->
        <div id="role-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="role-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 max-h-[90vh] overflow-y-auto text-start">
                
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[18px]" id="role-modal-icon">add_moderator</span>
                        </div>
                        <div>
                            <h3 class="font-black text-xs text-clinic-text" id="role-modal-title">{{ __('إضافة دور جديد') }}</h3>
                            <p class="text-[10px] text-clinic-muted" id="role-modal-subtitle">{{ __('حدد اسم الدور ومجموعة الصلاحيات الممنوحة') }}</p>
                        </div>
                    </div>
                    <button type="button" data-on-click="closeRoleModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <!-- Hidden Input for Editing ID -->
                <input type="hidden" id="role-form-id" value="" />

                <!-- Role Name Input -->
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-black text-clinic-text">
                        {{ __('اسم الدور الوظيفي') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="role-name-input" placeholder="{{ __('مثال: سكرتارية واستقبال، تمريض ورعاية، محاسب عيادة') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-start" />
                    <span class="text-[9.5px] text-clinic-muted block">{{ __('يجب أن يكون اسم الدور فريداً داخل عيادتك.') }}</span>

                    @if ($bilingualContentEnabled ?? false)
                        <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                            <label for="role-name-en-input" class="text-[10px] font-black text-clinic-muted block">
                                {{ __('اسم الدور الوظيفي') }}
                                <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                            </label>
                            <input type="text" id="role-name-en-input" name="name_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                        </div>
                    @endif
                </div>

                <!-- Permissions Multi-Select Section -->
                <div class="space-y-2 pt-1 border-t border-clinic-border/50">
                    <div class="flex items-center justify-between">
                        <label class="block text-[11px] font-black text-clinic-text">
                            {{ __('الصلاحيات المتاحة') }} <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[10px] font-bold text-clinic-primary" id="selected-permissions-counter">
                            {{ __('تم تحديد 0 صلاحية') }}
                        </span>
                    </div>

                    <!-- Search & Quick Selection Controls -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="relative flex-1">
                            <input type="text" id="permissions-search-input" data-on-input="filterModalPermissions(this.value)" placeholder="{{ __('بحث سريع في الصلاحيات...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl pl-2 pr-7 py-1 text-[10px] font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-start" />
                            <span class="material-symbols-outlined text-clinic-muted text-[14px] absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
                        </div>
                        <button type="button" data-on-click="selectAllPermissions(true)" class="text-[9.5px] font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary/20 px-2 py-1 rounded-lg cursor-pointer">
                            {{ __('تحديد الكل') }}
                        </button>
                        <button type="button" data-on-click="selectAllPermissions(false)" class="text-[9.5px] font-bold text-clinic-muted bg-clinic-bg-subtle hover:text-clinic-text px-2 py-1 rounded-lg cursor-pointer">
                            {{ __('إلغاء التحديد') }}
                        </button>
                    </div>

                    <!-- Permissions Checklist Container -->
                    <div class="max-h-56 overflow-y-auto space-y-1.5 p-1 rounded-2xl border border-clinic-border/60 bg-clinic-bg-subtle/40" id="permissions-checklist-container">
                        <div class="p-4 text-center text-clinic-muted text-[11px]">{{ __('جارٍ جلب الصلاحيات...') }}</div>
                    </div>
                    <span class="text-[9.5px] text-clinic-muted block">{{ __('اختر صلاحية واحدة على الأقل لتمكين الطاقم من ممارسة مهام هذا الدور.') }}</span>
                </div>

                <!-- Modal Actions -->
                <div class="pt-2 flex items-center gap-2">
                    <button type="button" id="submit-role-btn" data-on-click="submitRoleForm()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">save</span>
                        <span id="submit-role-btn-label">{{ __('حفظ الدور') }}</span>
                    </button>
                    <button type="button" data-on-click="closeRoleModal()" class="bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-muted hover:text-clinic-text text-xs font-bold py-2.5 px-4 rounded-xl transition-all cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                </div>

            </div>
        </div>

        <!-- 🔹 مودال تأكيد الحذف (Delete Confirmation Modal) -->
        <div id="delete-role-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-center justify-center p-4">
            <div id="delete-role-card" class="w-full max-w-sm bg-clinic-card border border-clinic-border rounded-3xl p-5 space-y-4 text-start transform scale-95 transition-transform duration-300">
                <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center mx-auto border border-rose-500/20">
                    <span class="material-symbols-outlined text-[26px]">delete_forever</span>
                </div>
                <div class="text-center space-y-1">
                    <h3 class="font-black text-sm text-clinic-text">{{ __('تأكيد حذف الدور') }}</h3>
                    <p class="text-[11px] text-clinic-muted leading-relaxed" id="delete-role-confirm-text">
                        {{ __('هل أنت متأكد من رغبتك في حذف هذا الدور نهائياً من العيادة؟') }}
                    </p>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <button type="button" id="confirm-delete-role-btn" data-on-click="executeDeleteRole()" class="flex-1 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                        <span>{{ __('نعم، حذف الدور') }}</span>
                    </button>
                    <button type="button" data-on-click="closeDeleteRoleModal()" class="flex-1 bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-muted hover:text-clinic-text text-xs font-bold py-2.5 rounded-xl transition-all cursor-pointer text-center">
                        {{ __('إلغاء') }}
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- 🔹 Client Logic & API Integration -->
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            // بيانات الاعتماد والعزل
            const clinicId = {{ (int) ($data['clinic_id'] ?? 0) }};
            const csrfToken = '{{ csrf_token() }}';
            let authToken = '{{ $data['api_token'] ?? '' }}' || localStorage.getItem('myclinic_auth_token') || localStorage.getItem('token') || '';

            const serverToken = '{{ $data['api_token'] ?? '' }}';
            if (serverToken) {
                localStorage.setItem('myclinic_auth_token', serverToken);
            }

            // إعداد الترويسات مع هيدر العيادة الإجباري X-Clinic-ID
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

            // إشعار عائم Toast
            function showToastNotification(message, type = 'info') {
                if (typeof window.showToast === 'function') {
                    window.showToast(message, type);
                    return;
                }
                const toastId = 'roles-floating-toast';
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

                toast.className = `fixed top-5 left-1/2 -translate-x-1/2 z-[9999] px-4 py-2.5 rounded-2xl shadow-xl text-xs font-bold transition-all duration-300 flex items-center gap-2 max-w-[90vw] text-start pointer-events-none opacity-100 translate-y-0 ${colors[type] || colors.info}`;
                toast.innerHTML = `<span class="material-symbols-outlined text-[18px]">${icons[type] || 'info'}</span><span>${dlEsc(message)}</span>`;

                setTimeout(() => {
                    toast.classList.add('opacity-0', '-translate-y-2');
                }, 3500);
            }
            window.showToastNotification = showToastNotification;

            // الحالة المحلية
            let allLoadedRoles = @json($data['roles'] ?? []);
            let systemPermissionsCatalog = @json($data['permissions'] ?? []);
            let selectedPermissionKeys = new Set();
            let rolePendingDeleteId = null;
            let currentFilter = 'all';
            let currentSearchTerm = '';

            // 🔹 1. جلب الصلاحيات من API: GET http://127.0.0.1:8000/api/v1/doctor/permissions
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
                        renderPermissionsChecklist();
                    }
                } catch (err) {
                    console.warn('Permissions fetch skipped or running on SSR catalog.', err);
                }
            }

            // 🔹 2. جلب الأدوار من API: GET http://127.0.0.1:8000/api/v1/doctor/roles
            async function fetchRolesFromApi() {
                const spinner = document.getElementById('roles-refresh-spinner');
                if (spinner) spinner.style.display = 'inline-block';

                try {
                    const response = await fetch('/api/v1/doctor/roles', {
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });
                    if (!response.ok) return;
                    const result = await response.json();
                    const list = result.data || result.roles;
                    if (result.success !== false && Array.isArray(list)) {
                        allLoadedRoles = list;
                        renderRolesCards();
                        updateRoleCounts();
                    }
                } catch (err) {
                    console.warn('Roles fetch skipped or running on SSR data.', err);
                } finally {
                    if (spinner) spinner.style.display = 'none';
                }
            }
            window.fetchRolesFromApi = fetchRolesFromApi;

            // 🔹 3. رسم كروت الأدوار في الواجهة
            function renderRolesCards() {
                const container = document.getElementById('roles-cards-container');
                const emptyState = document.getElementById('no-roles-found');
                const summaryEl = document.getElementById('roles-visible-summary');
                if (!container) return;

                let filtered = allLoadedRoles.slice();

                // تطبيق الفلتر
                if (currentFilter === 'custom') {
                    filtered = filtered.filter(r => !r.is_default);
                } else if (currentFilter === 'default') {
                    filtered = filtered.filter(r => !!r.is_default);
                }

                // تطبيق البحث
                if (currentSearchTerm.trim()) {
                    const term = currentSearchTerm.trim().toLowerCase();
                    filtered = filtered.filter(r => {
                        const matchName = (r.name || '').toLowerCase().includes(term);
                        const matchPerms = Array.isArray(r.permissions) && r.permissions.some(p => {
                            const pName = (typeof p === 'object' ? (p.name || p.key || '') : p).toLowerCase();
                            return pName.includes(term);
                        });
                        return matchName || matchPerms;
                    });
                }

                if (summaryEl) {
                    summaryEl.textContent = `${ {{ \Illuminate\Support\Js::from(__('إجمالي الأدوار المعروضة:')) }} } ${filtered.length} ${ {{ \Illuminate\Support\Js::from(__('من أصل')) }} } ${allLoadedRoles.length}`;
                }

                if (filtered.length === 0) {
                    container.innerHTML = '';
                    if (emptyState) emptyState.classList.remove('hidden');
                    return;
                }

                if (emptyState) emptyState.classList.add('hidden');

                container.innerHTML = filtered.map(role => {
                    const isDefault = !!role.is_default;
                    const staffCount = role.staff_count || 0;
                    const perms = Array.isArray(role.permissions) ? role.permissions : [];

                    const badgesHtml = perms.slice(0, 5).map(p => {
                        const label = typeof p === 'object' ? (p.name || p.key || '') : p;
                        return `
                            <span class="bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border/60 text-[9px] font-medium text-clinic-text flex items-center gap-1">
                                <span class="material-symbols-outlined text-[11px] text-emerald-500">check_circle</span>
                                <span>${escapeHtml(label)}</span>
                            </span>
                        `;
                    }).join('');

                    const moreBadge = perms.length > 5
                        ? `<button type="button" data-on-click="toggleExpandRolePerms(${role.id})" class="bg-clinic-primary/10 text-clinic-primary px-2 py-0.5 rounded-lg border border-clinic-primary/20 text-[9px] font-bold cursor-pointer hover:bg-clinic-primary/20">
                               +${perms.length - 5} ${ {{ \Illuminate\Support\Js::from(__('صلاحيات إضافية')) }} }
                           </button>`
                        : '';

                    const hiddenPermsHtml = perms.slice(5).map(p => {
                        const label = typeof p === 'object' ? (p.name || p.key || '') : p;
                        return `
                            <span class="bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border/60 text-[9px] font-medium text-clinic-text flex items-center gap-1">
                                <span class="material-symbols-outlined text-[11px] text-emerald-500">check_circle</span>
                                <span>${escapeHtml(label)}</span>
                            </span>
                        `;
                    }).join('');

                    let actionButtons = '';
                    if (!isDefault) {
                        const deleteBtn = staffCount > 0
                            ? `<button type="button" data-on-click="showCannotDeleteStaffToast(${staffCount})" class="text-clinic-muted hover:text-clinic-text bg-clinic-bg-subtle px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-not-allowed border border-clinic-border/60" title="${ {{ \Illuminate\Support\Js::from(__('لا يمكن حذف الدور لأنه مرتبط بموظفين')) }} }">
                                   <span class="material-symbols-outlined text-[14px]">lock</span>
                                   <span>${ {{ \Illuminate\Support\Js::from(__('مرتبط بموظفين')) }} }</span>
                               </button>`
                            : `<button type="button" data-on-click="confirmDeleteRole(${role.id}, '${escapeForJs(role.name)}')" class="text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-rose-500/20" title="${ {{ \Illuminate\Support\Js::from(__('حذف الدور')) }} }">
                                   <span class="material-symbols-outlined text-[14px]">delete</span>
                                   <span>${ {{ \Illuminate\Support\Js::from(__('حذف')) }} }</span>
                               </button>`;

                        actionButtons = `
                            <button type="button" data-on-click="openEditRoleModal(${role.id})" class="text-clinic-primary hover:text-clinic-primary-hover hover:bg-clinic-primary/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-primary/20" title="${ {{ \Illuminate\Support\Js::from(__('تعديل الدور والصلاحيات')) }} }">
                                <span class="material-symbols-outlined text-[14px]">edit</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('تعديل')) }} }</span>
                            </button>
                            ${deleteBtn}
                        `;
                    } else {
                        actionButtons = `
                            <span class="text-amber-600 bg-amber-500/10 px-2.5 py-1 rounded-xl font-bold text-[9px] flex items-center gap-1 border border-amber-500/20">
                                <span class="material-symbols-outlined text-[13px]">lock</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('دور افتراضي للنظام')) }} }</span>
                            </span>
                        `;
                    }

                    return `
                        <div class="role-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-start"
                             data-id="${role.id}"
                             data-is-default="${isDefault ? '1' : '0'}">
                            <!-- Role Header -->
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-10 h-10 rounded-2xl ${isDefault ? 'bg-amber-500/10 text-amber-600 border-amber-500/20' : 'bg-clinic-primary-light text-clinic-primary border-clinic-primary/20'} flex items-center justify-center border shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">${isDefault ? 'verified_user' : 'admin_panel_settings'}</span>
                                    </div>
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-xs font-black text-clinic-text leading-tight">${escapeHtml(role.name)}</h4>
                                            ${isDefault ? {{ \Illuminate\Support\Js::from(__('<span class="bg-amber-500/10 text-amber-600 border border-amber-500/20 text-[9px] font-bold px-2 py-0.5 rounded-full">نظام أساسي</span>')) }} : {{ \Illuminate\Support\Js::from(__('<span class="bg-indigo-500/10 text-indigo-600 border border-indigo-500/20 text-[9px] font-bold px-2 py-0.5 rounded-full">مخصص للعيادة</span>')) }}}
                                        </div>
                                        <div class="flex items-center gap-2 text-[10px]">
                                            ${staffCount > 0
                                                ? `<span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-0.5">
                                                       <span class="material-symbols-outlined text-[13px]">people</span>
                                                       <span>${staffCount} ${ {{ \Illuminate\Support\Js::from(__('موظف مسجل')) }} }</span>
                                                   </span>`
                                                : `<span class="text-clinic-muted font-medium flex items-center gap-0.5">
                                                       <span class="material-symbols-outlined text-[13px]">person_off</span>
                                                       <span>${ {{ \Illuminate\Support\Js::from(__('لا يوجد موظفون بهذا الدور')) }} }</span>
                                                   </span>`
                                            }
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Permissions Section -->
                            <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 space-y-1.5 text-[10px]">
                                <div class="flex items-center justify-between text-[9px] font-black text-clinic-muted">
                                    <span>${ {{ \Illuminate\Support\Js::from(__('الصلاحيات الممنوحة (')) }} }${perms.length}):</span>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    ${perms.length > 0 ? badgesHtml : {{ \Illuminate\Support\Js::from(__('<span class="text-[9px] text-clinic-muted">لا توجد صلاحيات مخصصة</span>')) }}}
                                    ${moreBadge}
                                </div>
                                <div id="role-extra-perms-${role.id}" class="hidden flex flex-wrap gap-1 pt-1 border-t border-clinic-border/40">
                                    ${hiddenPermsHtml}
                                </div>
                            </div>

                            <!-- Actions Footer -->
                            <div class="pt-1 flex items-center justify-end gap-1.5 border-t border-clinic-border/50 text-[10px]">
                                ${actionButtons}
                            </div>
                        </div>
                    `;
                }).join('');
            }

            // Expand / Collapse extra permissions on card
            window.toggleExpandRolePerms = function (roleId) {
                const el = document.getElementById(`role-extra-perms-${roleId}`);
                if (!el) return;
                el.classList.toggle('hidden');
            };

            // 🔹 4. تحديث عدادات التبويبات
            function updateRoleCounts() {
                const countAll = allLoadedRoles.length;
                const countCustom = allLoadedRoles.filter(r => !r.is_default).length;
                const countDefault = allLoadedRoles.filter(r => !!r.is_default).length;

                const cAll = document.getElementById('count-all');
                const cCust = document.getElementById('count-custom');
                const cDef = document.getElementById('count-default');

                if (cAll) cAll.textContent = countAll;
                if (cCust) cCust.textContent = countCustom;
                if (cDef) cDef.textContent = countDefault;
            }

            // 🔹 5. البحث والفلترة
            window.handleRolesSearch = function (value) {
                currentSearchTerm = value || '';
                renderRolesCards();
            };

            window.resetRolesFilter = function () {
                currentFilter = 'all';
                currentSearchTerm = '';
                const searchInput = document.getElementById('roles-search-input');
                if (searchInput) searchInput.value = '';

                const filterButtons = document.querySelectorAll('.role-filter-btn');
                filterButtons.forEach(btn => {
                    const isAll = btn.getAttribute('data-filter') === 'all';
                    btn.className = `role-filter-btn text-[10px] font-bold px-3 py-1 rounded-xl whitespace-nowrap transition-all ${isAll ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60'}`;
                });

                renderRolesCards();
            };

            // 🔹 6. بناء قائمة الصلاحيات Multi-Select داخل المودال
            function renderPermissionsChecklist(filterText = '') {
                const container = document.getElementById('permissions-checklist-container');
                if (!container) return;

                const term = (filterText || '').trim().toLowerCase();
                let list = systemPermissionsCatalog;
                if (term) {
                    list = list.filter(p => {
                        const name = (p.name || '').toLowerCase();
                        const key = (p.key || '').toLowerCase();
                        const desc = (p.description || '').toLowerCase();
                        return name.includes(term) || key.includes(term) || desc.includes(term);
                    });
                }

                if (list.length === 0) {
                    container.innerHTML = `
                        <div class="p-3 text-center text-clinic-muted text-[10px]">
                            ${ {{ \Illuminate\Support\Js::from(__('لا توجد صلاحيات تطابق كلمة البحث')) }} }
                        </div>
                    `;
                    return;
                }

                container.innerHTML = list.map(p => {
                    const isChecked = selectedPermissionKeys.has(p.key);
                    return `
                        <div data-on-click="togglePermissionSelection('${p.key}')" class="permission-item-row p-2 rounded-xl border transition-all cursor-pointer flex items-start gap-2.5 ${isChecked ? 'bg-clinic-primary/10 border-clinic-primary/40 text-clinic-text' : 'bg-clinic-card border-clinic-border/60 hover:border-clinic-border text-clinic-muted'}">
                            <div class="pt-0.5 shrink-0">
                                <div class="w-4 h-4 rounded-md border flex items-center justify-center transition-colors ${isChecked ? 'bg-clinic-primary border-clinic-primary text-white' : 'border-clinic-border bg-clinic-bg-subtle'}">
                                    <span class="material-symbols-outlined text-[12px] ${isChecked ? '' : 'hidden'}">check</span>
                                </div>
                            </div>
                            <div class="space-y-0.5 flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <h5 class="text-[11px] font-bold text-clinic-text leading-tight truncate">${escapeHtml(p.name || p.key)}</h5>
                                    <span class="text-[8.5px] font-mono px-1.5 py-0.2 rounded bg-clinic-bg-subtle text-clinic-muted shrink-0">${escapeHtml(p.key)}</span>
                                </div>
                                ${p.description ? `<p class="text-[9.5px] text-clinic-muted line-clamp-2 leading-relaxed">${escapeHtml(p.description)}</p>` : ''}
                            </div>
                        </div>
                    `;
                }).join('');

                updateSelectedCounter();
            }

            window.togglePermissionSelection = function (key) {
                if (selectedPermissionKeys.has(key)) {
                    selectedPermissionKeys.delete(key);
                } else {
                    selectedPermissionKeys.add(key);
                }
                renderPermissionsChecklist(document.getElementById('permissions-search-input')?.value || '');
            };

            window.selectAllPermissions = function (select) {
                if (select) {
                    systemPermissionsCatalog.forEach(p => selectedPermissionKeys.add(p.key));
                } else {
                    selectedPermissionKeys.clear();
                }
                renderPermissionsChecklist(document.getElementById('permissions-search-input')?.value || '');
            };

            window.filterModalPermissions = function (term) {
                renderPermissionsChecklist(term);
            };

            function updateSelectedCounter() {
                const counter = document.getElementById('selected-permissions-counter');
                if (counter) {
                    counter.textContent = `${ {{ \Illuminate\Support\Js::from(__('تم تحديد')) }} } ${selectedPermissionKeys.size} ${ {{ \Illuminate\Support\Js::from(__('من أصل')) }} } ${systemPermissionsCatalog.length} ${ {{ \Illuminate\Support\Js::from(__('صلاحية')) }} }`;
                }
            }

            // 🔹 7. فتح وإغلاق مودال الدور (Add / Edit)
            window.openAddRoleModal = function () {
                document.getElementById('role-form-id').value = '';
                document.getElementById('role-name-input').value = '';
                const roleNameEnInput = document.getElementById('role-name-en-input');
                if (roleNameEnInput) roleNameEnInput.value = '';
                document.getElementById('role-modal-title').textContent = {{ \Illuminate\Support\Js::from(__('إضافة دور جديد')) }};
                document.getElementById('role-modal-subtitle').textContent = {{ \Illuminate\Support\Js::from(__('حدد اسم الدور ومجموعة الصلاحيات الممنوحة')) }};
                document.getElementById('role-modal-icon').textContent = 'add_moderator';
                document.getElementById('submit-role-btn-label').textContent = {{ \Illuminate\Support\Js::from(__('حفظ الدور الجديد')) }};

                selectedPermissionKeys.clear();
                renderPermissionsChecklist();

                // The keyboard opens only when the doctor taps the field.
                openModalUI('role-modal', 'role-card');
            };

            window.openEditRoleModal = function (roleId) {
                const role = allLoadedRoles.find(r => String(r.id) === String(roleId));
                if (!role) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('تعذر العثور على بيانات الدور المحدد.')) }}, 'error');
                    return;
                }

                if (role.is_default) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('لا يمكن تعديل الأدوار الافتراضية للنظام.')) }}, 'warning');
                    return;
                }

                document.getElementById('role-form-id').value = role.id;
                document.getElementById('role-name-input').value = role.name || '';
                const roleNameEnInput = document.getElementById('role-name-en-input');
                if (roleNameEnInput) roleNameEnInput.value = role.name_en || '';
                document.getElementById('role-modal-title').textContent = `${ {{ \Illuminate\Support\Js::from(__('تعديل دور:')) }} } ${role.name}`;
                document.getElementById('role-modal-subtitle').textContent = {{ \Illuminate\Support\Js::from(__('تعديل اسم الدور والصلاحيات الممنوحة له')) }};
                document.getElementById('role-modal-icon').textContent = 'edit';
                document.getElementById('submit-role-btn-label').textContent = {{ \Illuminate\Support\Js::from(__('حفظ التعديلات')) }};

                selectedPermissionKeys.clear();
                if (Array.isArray(role.permissions)) {
                    role.permissions.forEach(p => {
                        const k = typeof p === 'object' ? p.key : p;
                        if (k) selectedPermissionKeys.add(k);
                    });
                }
                renderPermissionsChecklist();

                openModalUI('role-modal', 'role-card');
            };

            window.closeRoleModal = function () {
                closeModalUI('role-modal', 'role-card');
            };

            // 🔹 8. إرسال فورم إنشاء / تعديل الدور عبر API
            window.submitRoleForm = async function () {
                const roleId = document.getElementById('role-form-id')?.value;
                const nameInput = document.getElementById('role-name-input');
                const roleNameEnInput = document.getElementById('role-name-en-input');
                const submitBtn = document.getElementById('submit-role-btn');
                const name = nameInput ? nameInput.value.trim() : '';

                if (!name) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى كتابة اسم الدور الوظيفي أولاً')) }}, 'warning');
                    nameInput && nameInput.focus();
                    return;
                }

                if (selectedPermissionKeys.size === 0) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يجب اختيار صلاحية واحدة على الأقل لهذا الدور')) }}, 'warning');
                    return;
                }

                const payload = {
                    name: name,
                    name_en: roleNameEnInput ? roleNameEnInput.value.trim() || null : null,
                    permissions: Array.from(selectedPermissionKeys)
                };

                const isEdit = !!roleId;
                const url = isEdit ? `/api/v1/doctor/roles/${roleId}` : '/api/v1/doctor/roles';
                const method = isEdit ? 'PUT' : 'POST';

                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                        <span>${ {{ \Illuminate\Support\Js::from(__('جارٍ الحفظ...')) }} }</span>
                    `;
                }

                try {
                    const response = await fetch(url, {
                        method: method,
                        headers: getApiHeaders(),
                        credentials: 'same-origin',
                        body: JSON.stringify(payload)
                    });

                    const result = await response.json();

                    if ((response.ok || response.status === 200 || response.status === 201) && (result.success !== false)) {
                        showToastNotification(result.message || (isEdit ? {{ \Illuminate\Support\Js::from(__('تم تحديث الدور بنجاح')) }} : {{ \Illuminate\Support\Js::from(__('تم إنشاء الدور الجديد بنجاح')) }}), 'success');
                        closeRoleModal();

                        // تحديث القائمة فوراً
                        if (isEdit) {
                            const idx = allLoadedRoles.findIndex(r => String(r.id) === String(roleId));
                            if (idx !== -1) {
                                if (result.data) {
                                    allLoadedRoles[idx] = { ...allLoadedRoles[idx], ...result.data };
                                } else {
                                    allLoadedRoles[idx].name = name;
                                    allLoadedRoles[idx].permissions = Array.from(selectedPermissionKeys).map(k => {
                                        const p = systemPermissionsCatalog.find(item => item.key === k);
                                        return p || { key: k, name: k };
                                    });
                                }
                            }
                        } else {
                            if (result.data) {
                                allLoadedRoles.unshift(result.data);
                            } else {
                                allLoadedRoles.unshift({
                                    id: Date.now(),
                                    name: name,
                                    is_default: false,
                                    staff_count: 0,
                                    permissions: Array.from(selectedPermissionKeys).map(k => {
                                        const p = systemPermissionsCatalog.find(item => item.key === k);
                                        return p || { key: k, name: k };
                                    })
                                });
                            }
                        }

                        renderRolesCards();
                        updateRoleCounts();

                        // جلب أحدث نسخة موثقة من الخادم
                        fetchRolesFromApi();
                    } else {
                        let errorMessage = result.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ الدور.')) }};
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

            // 🔹 9. حذف الدور
            window.showCannotDeleteStaffToast = function (count) {
                showToastNotification(`${ {{ \Illuminate\Support\Js::from(__('لا يمكن حذف هذا الدور لأنه مرتبط حالياً بـ')) }} } ${count} ${ {{ \Illuminate\Support\Js::from(__('من الموظفين في العيادة.')) }} }`, 'warning');
            };

            window.confirmDeleteRole = function (roleId, roleName) {
                rolePendingDeleteId = roleId;
                const textEl = document.getElementById('delete-role-confirm-text');
                if (textEl) {
                    textEl.textContent = `${ {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من رغبتك في حذف دور')) }} } "${roleName}" ${ {{ \Illuminate\Support\Js::from(__('نهائياً من العيادة؟ لن يمكن التراجع عن هذا الإجراء.')) }} }`;
                }
                openModalUI('delete-role-modal', 'delete-role-card');
            };

            window.closeDeleteRoleModal = function () {
                rolePendingDeleteId = null;
                closeModalUI('delete-role-modal', 'delete-role-card');
            };

            window.executeDeleteRole = async function () {
                if (!rolePendingDeleteId) return;

                const deleteBtn = document.getElementById('confirm-delete-role-btn');
                const originalHtml = deleteBtn ? deleteBtn.innerHTML : '';
                if (deleteBtn) {
                    deleteBtn.disabled = true;
                    deleteBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                        <span>${ {{ \Illuminate\Support\Js::from(__('جارٍ الحذف...')) }} }</span>
                    `;
                }

                try {
                    const response = await fetch(`/api/v1/doctor/roles/${rolePendingDeleteId}`, {
                        method: 'DELETE',
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });

                    const result = await response.json();

                    if ((response.ok || response.status === 200) && (result.success !== false)) {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم حذف الدور بنجاح.')) }}, 'success');
                        const deletedId = rolePendingDeleteId;
                        closeDeleteRoleModal();

                        // إزالة الكارت من القائمة فوراً
                        allLoadedRoles = allLoadedRoles.filter(r => String(r.id) !== String(deletedId));
                        renderRolesCards();
                        updateRoleCounts();
                    } else {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تعذر حذف الدور المطلوب.')) }}, 'error');
                    }
                } catch (error) {
                    showToastNotification(error.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                } finally {
                    if (deleteBtn) {
                        deleteBtn.disabled = false;
                        deleteBtn.innerHTML = originalHtml;
                    }
                }
            };

            // 🔹 10. أدوات التحكم بالواجهة وتأثيرات المودال
            function openModalUI(modalId, cardId) {
                const modal = document.getElementById(modalId);
                const card = document.getElementById(cardId);
                if (!modal || !card) return;
                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    if (cardId.includes('delete')) {
                        card.classList.remove('scale-95');
                        card.classList.add('scale-100');
                    } else {
                        card.classList.remove('translate-y-full');
                        card.classList.add('translate-y-0');
                    }
                }, 10);
            }

            function closeModalUI(modalId, cardId) {
                const modal = document.getElementById(modalId);
                const card = document.getElementById(cardId);
                if (!modal || !card) return;
                if (cardId.includes('delete')) {
                    card.classList.remove('scale-100');
                    card.classList.add('scale-95');
                } else {
                    card.classList.remove('translate-y-0');
                    card.classList.add('translate-y-full');
                }
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                }, 300);
            }

            // إغلاق المودال عند النقر خارج الكارت
            document.addEventListener('click', function (e) {
                const roleModal = document.getElementById('role-modal');
                if (e.target === roleModal) closeRoleModal();

                const delModal = document.getElementById('delete-role-modal');
                if (e.target === delModal) closeDeleteRoleModal();
            });

            // 🔹 11. تهيئة الصفحة عند التحميل والتنقل
            function initRolesScreen() {
                // فلتر التبويبات
                const filterBtns = document.querySelectorAll('.role-filter-btn');
                filterBtns.forEach(btn => {
                    btn.onclick = function () {
                        filterBtns.forEach(b => {
                            b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                        currentFilter = this.getAttribute('data-filter') || 'all';
                        renderRolesCards();
                    };
                });

                updateRoleCounts();
                renderRolesCards();
                fetchPermissionsFromApi();
                fetchRolesFromApi();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initRolesScreen);
            } else {
                initRolesScreen();
            }
            document.addEventListener('mobile:navigated', initRolesScreen);

            // دوال تنظيف النصوص ضد XSS
            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function escapeForJs(str) {
                if (!str) return '';
                return String(str).replace(/'/g, "\\'").replace(/"/g, '&quot;');
            }

        })();
    </script>
</x-mobile.layout>
