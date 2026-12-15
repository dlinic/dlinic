<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('تصنيفات الخدمات | لوحة تحكم الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/services-pricing" :title="__('تصنيفات الخدمات')" :subtitle="__('تنظيم وتصنيف الخدمات الطبية بالعيادة')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Top Action & Summary Bar -->
        <div class="px-4 pt-3 pb-2 flex items-center justify-between gap-2 border-b border-clinic-border/60 bg-clinic-card/80 backdrop-blur-md z-30 flex-shrink-0 text-start">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[18px]">category</span>
                </div>
                <div>
                    <h3 class="font-black text-xs text-clinic-text leading-tight">{{ __('سجل تصنيفات الخدمات') }}</h3>
                    <p class="text-[9.5px] text-clinic-muted">{{ __('تنظيم خدمات الكشف والعمليات في أقسام') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                <a href="{{ route('mobile.doctor-admin.services-pricing') }}" class="bg-clinic-bg-subtle hover:bg-clinic-border/40 text-clinic-text text-[11px] font-bold px-2.5 py-1.5 rounded-xl border border-clinic-border transition-all flex items-center gap-1" title="{{ __('دليل الخدمات والأسعار') }}">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary">sell</span>
                    <span class="hidden sm:inline">{{ __('الخدمات') }}</span>
                </a>

                <button type="button" data-on-click="openAddCategoryModal()" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black px-3 py-1.5 rounded-xl shadow-xs transition-all flex items-center gap-1 active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">add_circle</span>
                    <span>{{ __('إضافة تصنيف') }}</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Search & Filter Bar -->
        <div class="px-4 py-2.5 bg-clinic-card/50 border-b border-clinic-border/40 space-y-2">
            <div class="relative">
                <input type="text" id="category-search-input" data-on-input="handleCategorySearch(this.value)" placeholder="{{ __('ابحث باسم تصنيف الخدمة...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl pl-3 pr-8 py-1.5 text-[11px] font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-start" />
                <span class="material-symbols-outlined text-clinic-muted text-[16px] absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
            </div>
        </div>

        <!-- 🔹 Categories Cards List -->
        <div class="flex-1 p-4 space-y-3.5 pb-28 text-start">
            <div class="flex items-center justify-between px-1 text-[11px] text-clinic-muted font-bold">
                <span id="categories-visible-summary">{{ __('جارٍ تحميل تصنيفات الخدمات...') }}</span>
                <span class="text-[10px] text-clinic-primary font-bold flex items-center gap-1 cursor-pointer hover:underline" data-on-click="fetchCategoriesFromApi()">
                    <span class="material-symbols-outlined text-[13px] animate-spin" id="categories-refresh-spinner" style="display: none;">sync</span>
                    <span>{{ __('تحديث القائمة') }}</span>
                </span>
            </div>

            <!-- Categories Container -->
            <div class="space-y-3" id="categories-cards-container">
                @if (!empty($data['categories']))
                    @foreach ($data['categories'] as $cat)
                        <div class="category-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-start"
                             data-id="{{ $cat['id'] }}"
                             data-name="{{ $cat['name'] }}">
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">medical_services</span>
                                    </div>
                                    <div class="space-y-0.5">
                                        <h4 class="text-xs font-black text-clinic-text leading-tight">{{ $cat['name'] }}</h4>
                                        <div class="flex items-center gap-2 text-[10px]">
                                            @if (($cat['services_count'] ?? 0) > 0)
                                                <span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-0.5">
                                                    <span class="material-symbols-outlined text-[13px]">check_circle</span>
                                                    <span>{{ $cat['services_count'] }} {{ __('خدمة مرتبطة') }}</span>
                                                </span>
                                            @else
                                                <span class="text-clinic-muted font-medium flex items-center gap-0.5">
                                                    <span class="material-symbols-outlined text-[13px]">info</span>
                                                    <span>{{ __('لا توجد خدمات مرتبطة بعد') }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 text-[10px]">
                                    <button type="button" data-on-click="openEditCategoryModal({{ $cat['id'] }})" class="text-clinic-primary hover:text-clinic-primary-hover hover:bg-clinic-primary/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-primary/20" title="{{ __('تعديل التصنيف') }}">
                                        <span class="material-symbols-outlined text-[14px]">edit</span>
                                        <span>{{ __('تعديل') }}</span>
                                    </button>
                                    <button type="button" data-on-click="confirmDeleteCategory({{ $cat['id'] }}, {{ Js::from((string) ($cat['name'])) }}, {{ $cat['services_count'] ?? 0 }})" class="text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-rose-500/20" title="{{ __('حذف التصنيف') }}">
                                        <span class="material-symbols-outlined text-[14px]">delete</span>
                                        <span>{{ __('حذف') }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Empty State -->
            <div id="no-categories-found" class="{{ !empty($data['categories']) && count($data['categories']) > 0 ? 'hidden' : '' }} text-center py-12 px-4 space-y-3 bg-clinic-card/40 rounded-3xl border border-dashed border-clinic-border">
                <div class="w-14 h-14 mx-auto rounded-3xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center border border-clinic-border">
                    <span class="material-symbols-outlined text-[28px]">folder_off</span>
                </div>
                <div class="space-y-1">
                    <h4 class="text-xs font-black text-clinic-text">{{ __('لا توجد تصنيفات خدمات حالياً') }}</h4>
                    <p class="text-[10px] text-clinic-muted max-w-xs mx-auto">{{ __('أضف تصنيفات مثل "كشوفات واستشارات"، "عمليات صغرى"، أو "فحوصات وأجهزة" لتنظيم دليل الخدمات للمرضى.') }}</p>
                </div>
                <button type="button" data-on-click="openAddCategoryModal()" class="inline-flex items-center gap-1.5 bg-clinic-primary text-white text-[11px] font-bold px-4 py-2 rounded-xl shadow-xs active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">add_circle</span>
                    <span>{{ __('إضافة أول تصنيف') }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 🌟 Popup 1: Add / Edit Category Modal -->
    <div id="category-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
        <div id="category-modal-card" class="bg-clinic-card border border-clinic-border rounded-3xl w-full max-w-sm shadow-2xl p-5 space-y-4 text-start transform scale-95 transition-all duration-300">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                        <span class="material-symbols-outlined text-[20px]" id="category-modal-icon">add_circle</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-black text-clinic-text leading-tight" id="category-modal-title">{{ __('إضافة تصنيف خدمة جديد') }}</h3>
                        <p class="text-[9.5px] text-clinic-muted" id="category-modal-subtitle">{{ __('أدخل اسم التصنيف المراد إضافته في جدول categories') }}</p>
                    </div>
                </div>
                <button type="button" data-on-click="closeCategoryModal()" class="w-7 h-7 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
            </div>

            <!-- Modal Form -->
            <form id="category-form" data-on-submit="event.preventDefault(); submitCategoryForm();" class="space-y-3.5">
                <input type="hidden" id="category-form-id" value="" />

                <div class="space-y-1.5">
                    <label for="category-name-input" class="text-xs font-bold text-clinic-text flex items-center justify-between">
                        <span>{{ __('اسم التصنيف') }} <span class="text-rose-500">*</span></span>
                        <span class="text-[10px] text-clinic-muted font-normal">{{ __('الحقل: name') }}</span>
                    </label>
                    <input type="text" id="category-name-input" name="name" required maxlength="255" placeholder="{{ __('مثال: كشوفات عامة، جراحات صغرى، استشارات أونلاين...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3.5 py-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-start" />

                    @if ($bilingualContentEnabled ?? false)
                        <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                            <label for="category-name-en-input" class="text-[10px] font-black text-clinic-muted block">
                                {{ __('اسم التصنيف') }}
                                <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                            </label>
                            <input type="text" id="category-name-en-input" name="name_en" dir="ltr" maxlength="255" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                        </div>
                    @endif
                </div>

                <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 text-[10px] text-clinic-muted flex items-center gap-1.5 leading-relaxed">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">info</span>
                    <span>{{ __('يُستخدم هذا التصنيف لتقسيم الخدمات الطبية في شاشة حجز المواعيد ودليل خدمات العيادة للمرضى.') }}</span>
                </div>

                <!-- Modal Actions -->
                <div class="pt-2 flex items-center justify-end gap-2 border-t border-clinic-border/60">
                    <button type="button" data-on-click="closeCategoryModal()" class="bg-clinic-bg-subtle hover:bg-clinic-border/40 text-clinic-muted hover:text-clinic-text text-xs font-bold px-4 py-2 rounded-xl transition-colors cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                    <button type="submit" id="submit-category-btn" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black px-5 py-2 rounded-xl shadow-xs transition-all flex items-center gap-1.5 active:scale-95 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">check</span>
                        <span id="submit-category-btn-label">{{ __('حفظ التصنيف') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 🌟 Popup 2: Delete Confirmation Modal -->
    <div id="delete-category-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
        <div id="delete-category-card" class="bg-clinic-card border border-rose-500/30 rounded-3xl w-full max-w-sm shadow-2xl p-5 space-y-4 text-start transform scale-95 transition-all duration-300">
            <!-- Modal Header -->
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center border border-rose-500/20 shrink-0">
                    <span class="material-symbols-outlined text-[22px]">delete_forever</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text leading-tight">{{ __('تأكيد حذف تصنيف الخدمة') }}</h3>
                    <p class="text-[9.5px] text-rose-500 font-bold">{{ __('إجراء نهائي من قاعدة البيانات') }}</p>
                </div>
            </div>

            <p class="text-xs text-clinic-text leading-relaxed font-medium" id="delete-category-confirm-text">
                {{ __('هل أنت متأكد من رغبتك في حذف هذا التصنيف نهائياً؟') }}
            </p>

            <div class="bg-rose-500/10 border border-rose-500/20 rounded-2xl p-2.5 text-[10px] text-rose-600 dark:text-rose-400 space-y-1">
                <div class="font-bold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">info</span>
                    <span>{{ __('قواعد الحذف والأمان:') }}</span>
                </div>
                <p class="leading-relaxed">{{ __('لا يمكن حذف التصنيف إذا كان مرتبطاً بخدمات طبية حالية. يجب نقل الخدمات إلى تصنيف آخر أو حذفها أولاً لمنع فقدان البيانات.') }}</p>
            </div>

            <!-- Modal Actions -->
            <div class="pt-2 flex items-center justify-end gap-2 border-t border-clinic-border/60">
                <button type="button" data-on-click="closeDeleteCategoryModal()" class="bg-clinic-bg-subtle hover:bg-clinic-border/40 text-clinic-muted hover:text-clinic-text text-xs font-bold px-4 py-2 rounded-xl transition-colors cursor-pointer">
                    {{ __('تراجع') }}
                </button>
                <button type="button" id="confirm-delete-category-btn" data-on-click="executeDeleteCategory()" class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-black px-5 py-2 rounded-xl shadow-xs transition-all flex items-center gap-1.5 active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">delete</span>
                    <span>{{ __('نعم، حذف التصنيف') }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 🔹 JavaScript State & API Handlers -->
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const clinicId = {{ $data['clinic_id'] ?? 0 }};
            const authToken = @json($data['api_token'] ?? null);
            const csrfToken = '{{ csrf_token() }}';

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
                const toastId = 'service-categories-toast';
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
                toast.innerHTML = `<span class="material-symbols-outlined text-[18px]">${icons[type] || 'info'}</span><span>${message}</span>`;

                setTimeout(() => {
                    toast.classList.add('opacity-0', '-translate-y-2');
                }, 3500);
            }
            window.showToastNotification = showToastNotification;

            // الحالة المحلية
            let allCategories = @json($data['categories'] ?? []);
            let categoryPendingDeleteId = null;
            let currentSearchTerm = '';

            // 🔹 1. جلب التصنيفات من API: GET /api/v1/clinic-service-categories مع تمرير X-Clinic-ID
            async function fetchCategoriesFromApi() {
                const spinner = document.getElementById('categories-refresh-spinner');
                if (spinner) spinner.style.display = 'inline-block';

                try {
                    const response = await fetch('/api/v1/clinic-service-categories', {
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });
                    if (!response.ok) {
                        // Fallback to /api/v1/categories
                        const res2 = await fetch('/api/v1/categories', {
                            headers: getApiHeaders(),
                            credentials: 'same-origin'
                        });
                        if (!res2.ok) return;
                        const result2 = await res2.json();
                        const list2 = result2.data;
                        if (result2.success !== false && Array.isArray(list2)) {
                            allCategories = list2.map(c => ({
                                id: c.id,
                                clinic_id: c.clinic_id,
                                name: c.name,
                                services_count: c.services_count ?? (Array.isArray(c.services) ? c.services.length : 0),
                                created_at: c.created_at
                            }));
                            renderCategoryCards();
                        }
                        return;
                    }
                    const result = await response.json();
                    const list = result.data;
                    if (result.success !== false && Array.isArray(list)) {
                        allCategories = list.map(c => ({
                            id: c.id,
                            clinic_id: c.clinic_id,
                            name: c.name,
                            services_count: c.services_count ?? (Array.isArray(c.services) ? c.services.length : 0),
                            created_at: c.created_at
                        }));
                        renderCategoryCards();
                    }
                } catch (err) {
                    console.warn('Service categories fetch error:', err);
                } finally {
                    if (spinner) spinner.style.display = 'none';
                }
            }
            window.fetchCategoriesFromApi = fetchCategoriesFromApi;

            // 🔹 2. رسم كروت التصنيفات في الواجهة
            function renderCategoryCards() {
                const container = document.getElementById('categories-cards-container');
                const emptyState = document.getElementById('no-categories-found');
                const summaryEl = document.getElementById('categories-visible-summary');
                if (!container) return;

                let filtered = allCategories.slice();

                if (currentSearchTerm.trim()) {
                    const term = currentSearchTerm.trim().toLowerCase();
                    filtered = filtered.filter(c => (c.name || '').toLowerCase().includes(term));
                }

                if (summaryEl) {
                    summaryEl.textContent = `${ {{ \Illuminate\Support\Js::from(__('إجمالي التصنيفات المعروضة:')) }} } ${filtered.length} ${ {{ \Illuminate\Support\Js::from(__('من أصل')) }} } ${allCategories.length}`;
                }

                if (filtered.length === 0) {
                    container.innerHTML = '';
                    if (emptyState) emptyState.classList.remove('hidden');
                    return;
                }

                if (emptyState) emptyState.classList.add('hidden');

                container.innerHTML = filtered.map(cat => {
                    const servicesCount = cat.services_count || 0;
                    return `
                        <div class="category-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-start"
                             data-id="${cat.id}"
                             data-name="${escapeHtml(cat.name)}">
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">medical_services</span>
                                    </div>
                                    <div class="space-y-0.5">
                                        <h4 class="text-xs font-black text-clinic-text leading-tight">${escapeHtml(cat.name)}</h4>
                                        <div class="flex items-center gap-2 text-[10px]">
                                            ${servicesCount > 0
                                                ? `<span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-0.5">
                                                       <span class="material-symbols-outlined text-[13px]">check_circle</span>
                                                       <span>${servicesCount} ${ {{ \Illuminate\Support\Js::from(__('خدمة مرتبطة')) }} }</span>
                                                   </span>`
                                                : `<span class="text-clinic-muted font-medium flex items-center gap-0.5">
                                                       <span class="material-symbols-outlined text-[13px]">info</span>
                                                       <span>${ {{ \Illuminate\Support\Js::from(__('لا توجد خدمات مرتبطة بعد')) }} }</span>
                                                   </span>`
                                            }
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 text-[10px]">
                                    <button type="button" data-on-click="openEditCategoryModal(${cat.id})" class="text-clinic-primary hover:text-clinic-primary-hover hover:bg-clinic-primary/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-primary/20" title="${ {{ \Illuminate\Support\Js::from(__('تعديل التصنيف')) }} }">
                                        <span class="material-symbols-outlined text-[14px]">edit</span>
                                        <span>${ {{ \Illuminate\Support\Js::from(__('تعديل')) }} }</span>
                                    </button>
                                    <button type="button" data-on-click="confirmDeleteCategory(${cat.id}, '${escapeForJs(cat.name)}', ${servicesCount})" class="text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 transition-colors cursor-pointer border border-rose-500/20" title="${ {{ \Illuminate\Support\Js::from(__('حذف التصنيف')) }} }">
                                        <span class="material-symbols-outlined text-[14px]">delete</span>
                                        <span>${ {{ \Illuminate\Support\Js::from(__('حذف')) }} }</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            // 🔹 3. البحث
            window.handleCategorySearch = function (value) {
                currentSearchTerm = value || '';
                renderCategoryCards();
            };

            // 🔹 4. فتح وإغلاق مودال الإضافة / التعديل (Popup 1)
            window.openAddCategoryModal = function () {
                document.getElementById('category-form-id').value = '';
                document.getElementById('category-name-input').value = '';
                const categoryNameEnInput = document.getElementById('category-name-en-input');
                if (categoryNameEnInput) categoryNameEnInput.value = '';
                document.getElementById('category-modal-title').textContent = {{ \Illuminate\Support\Js::from(__('إضافة تصنيف خدمة جديد')) }};
                document.getElementById('category-modal-subtitle').textContent = {{ \Illuminate\Support\Js::from(__('أدخل اسم التصنيف في جدول categories')) }};
                document.getElementById('category-modal-icon').textContent = 'add_circle';
                document.getElementById('submit-category-btn-label').textContent = {{ \Illuminate\Support\Js::from(__('حفظ التصنيف')) }};

                openModalUI('category-modal', 'category-modal-card');
                setTimeout(() => document.getElementById('category-name-input')?.focus(), 200);
            };

            window.openEditCategoryModal = function (catId) {
                const cat = allCategories.find(c => String(c.id) === String(catId));
                if (!cat) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('تعذر العثور على بيانات التصنيف المحدد.')) }}, 'error');
                    return;
                }

                document.getElementById('category-form-id').value = cat.id;
                document.getElementById('category-name-input').value = cat.name || '';
                const categoryNameEnInput = document.getElementById('category-name-en-input');
                if (categoryNameEnInput) categoryNameEnInput.value = cat.name_en || '';
                document.getElementById('category-modal-title').textContent = `${ {{ \Illuminate\Support\Js::from(__('تعديل تصنيف:')) }} } ${cat.name}`;
                document.getElementById('category-modal-subtitle').textContent = {{ \Illuminate\Support\Js::from(__('تعديل اسم التصنيف الحالي في جدول categories')) }};
                document.getElementById('category-modal-icon').textContent = 'edit';
                document.getElementById('submit-category-btn-label').textContent = {{ \Illuminate\Support\Js::from(__('حفظ التعديلات')) }};

                openModalUI('category-modal', 'category-modal-card');
                setTimeout(() => document.getElementById('category-name-input')?.focus(), 200);
            };

            window.closeCategoryModal = function () {
                closeModalUI('category-modal', 'category-modal-card');
            };

            // 🔹 5. إرسال الفورم (Create / Update) عبر API مع X-Clinic-ID
            window.submitCategoryForm = async function () {
                const catId = document.getElementById('category-form-id')?.value;
                const nameInput = document.getElementById('category-name-input');
                const nameEnInput = document.getElementById('category-name-en-input');
                const submitBtn = document.getElementById('submit-category-btn');
                const name = nameInput ? nameInput.value.trim() : '';

                if (!name) {
                    showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى كتابة اسم التصنيف أولاً')) }}, 'warning');
                    nameInput && nameInput.focus();
                    return;
                }

                const payload = {
                    name: name,
                    name_en: nameEnInput ? nameEnInput.value.trim() || null : null
                };
                const isEdit = !!catId;
                const url = isEdit ? `/api/v1/clinic-service-categories/${catId}` : '/api/v1/clinic-service-categories';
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
                    let response = await fetch(url, {
                        method: method,
                        headers: getApiHeaders(),
                        body: JSON.stringify(payload),
                        credentials: 'same-origin'
                    });

                    // Fallback to mobile route if 404
                    if (response.status === 404 || !response.ok && response.status !== 422) {
                        const fallbackUrl = isEdit ? `/mobile/doctor-admin/service-categories/${catId}` : '/mobile/doctor-admin/service-categories';
                        response = await fetch(fallbackUrl, {
                            method: method,
                            headers: getApiHeaders(),
                            body: JSON.stringify(payload),
                            credentials: 'same-origin'
                        });
                    }

                    const result = await response.json();

                    if ((response.ok || response.status === 200 || response.status === 201) && (result.success !== false)) {
                        showToastNotification(result.message || (isEdit ? {{ \Illuminate\Support\Js::from(__('تم تحديث التصنيف بنجاح.')) }} : {{ \Illuminate\Support\Js::from(__('تم إضافة التصنيف بنجاح.')) }}), 'success');
                        closeCategoryModal();

                        const savedCat = result.data;
                        if (savedCat) {
                            if (isEdit) {
                                const idx = allCategories.findIndex(c => String(c.id) === String(catId));
                                if (idx !== -1) {
                                    allCategories[idx] = { ...allCategories[idx], ...savedCat };
                                }
                            } else {
                                allCategories.unshift(savedCat);
                            }
                        }

                        renderCategoryCards();
                        fetchCategoriesFromApi();
                    } else {
                        let errorMessage = result.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ التصنيف.')) }};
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

            // 🔹 6. حذف التصنيف (Popup 2)
            window.confirmDeleteCategory = function (catId, catName, servicesCount) {
                categoryPendingDeleteId = catId;
                const textEl = document.getElementById('delete-category-confirm-text');
                if (textEl) {
                    textEl.textContent = `${ {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من رغبتك في حذف تصنيف')) }} } "${catName}" ${ {{ \Illuminate\Support\Js::from(__('نهائياً من العيادة؟')) }} }`;
                }
                openModalUI('delete-category-modal', 'delete-category-card');
            };

            window.closeDeleteCategoryModal = function () {
                categoryPendingDeleteId = null;
                closeModalUI('delete-category-modal', 'delete-category-card');
            };

            window.executeDeleteCategory = async function () {
                if (!categoryPendingDeleteId) return;

                const deleteBtn = document.getElementById('confirm-delete-category-btn');
                const originalHtml = deleteBtn ? deleteBtn.innerHTML : '';
                if (deleteBtn) {
                    deleteBtn.disabled = true;
                    deleteBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
                        <span>${ {{ \Illuminate\Support\Js::from(__('جارٍ الحذف...')) }} }</span>
                    `;
                }

                try {
                    let response = await fetch(`/api/v1/clinic-service-categories/${categoryPendingDeleteId}`, {
                        method: 'DELETE',
                        headers: getApiHeaders(),
                        credentials: 'same-origin'
                    });

                    // Fallback to mobile route if 404
                    if (response.status === 404) {
                        response = await fetch(`/mobile/doctor-admin/service-categories/${categoryPendingDeleteId}`, {
                            method: 'DELETE',
                            headers: getApiHeaders(),
                            credentials: 'same-origin'
                        });
                    }

                    const result = await response.json();

                    if ((response.ok || response.status === 200) && (result.success !== false)) {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم حذف التصنيف بنجاح.')) }}, 'success');
                        const deletedId = categoryPendingDeleteId;
                        closeDeleteCategoryModal();

                        allCategories = allCategories.filter(c => String(c.id) !== String(deletedId));
                        renderCategoryCards();
                    } else {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تعذر حذف التصنيف المطلوب.')) }}, 'error');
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

            // 🔹 7. أدوات التحكم بالواجهة وتأثيرات المودال
            function openModalUI(modalId, cardId) {
                const modal = document.getElementById(modalId);
                const card = document.getElementById(cardId);
                if (!modal || !card) return;
                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    card.classList.remove('scale-95');
                    card.classList.add('scale-100');
                }, 10);
            }

            function closeModalUI(modalId, cardId) {
                const modal = document.getElementById(modalId);
                const card = document.getElementById(cardId);
                if (!modal || !card) return;
                card.classList.remove('scale-100');
                card.classList.add('scale-95');
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                }, 250);
            }

            // إغلاق المودال عند النقر على الخلفية
            document.addEventListener('click', function (e) {
                const catModal = document.getElementById('category-modal');
                if (e.target === catModal) closeCategoryModal();

                const delModal = document.getElementById('delete-category-modal');
                if (e.target === delModal) closeDeleteCategoryModal();
            });

            // 🔹 8. تهيئة الصفحة
            function initCategoriesScreen() {
                renderCategoryCards();
                fetchCategoriesFromApi();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initCategoriesScreen);
            } else {
                initCategoriesScreen();
            }
            document.addEventListener('mobile:navigated', initCategoriesScreen);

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
