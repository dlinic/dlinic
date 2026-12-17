<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('تسعير وإدارة الخدمات الطبية - عيادة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col select-none relative bg-clinic-bg" id="services-pricing-root">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('تسعير وإدارة الخدمات')" :subtitle="__('الخدمات الطبية والأسعار وفروع العيادة')" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-28 text-start">

            {{-- رسالة النجاح عند الحفظ أو التعديل (SSR Fallback) --}}
            @if (session('status'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            {{-- عرض أخطاء الـ Validation إن وُجدت (SSR Fallback) --}}
            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- شريط الإحصائيات السريع --}}
            <div class="grid grid-cols-2 gap-2.5">
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-lg">medical_services</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-clinic-muted block font-medium">{{ __('إجمالي الخدمات') }}</span>
                        <span class="text-sm font-black text-clinic-text" id="stat-total-services">{{ count($data['services'] ?? []) }}</span>
                    </div>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-lg">check_circle</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-clinic-muted block font-medium">{{ __('الخدمات المفعّلة') }}</span>
                        <span class="text-sm font-black text-clinic-text" id="stat-active-services">
                            {{ ($data['services'] ?? collect())->where('is_active', true)->count() }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- شريط البحث وتحديث الـ API --}}
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <input type="text" id="services-search-input" data-on-input="filterServices()" placeholder="{{ __('ابحث باسم الخدمة، الوصف، أو التصنيف...') }}" class="w-full bg-clinic-card border border-clinic-border rounded-2xl pl-9 pr-3 py-2.5 text-xs font-bold text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary shadow-2xs transition-all" />
                    <span class="material-symbols-outlined absolute left-3 top-2.5 text-clinic-muted text-base pointer-events-none">search</span>
                </div>
                <button type="button" data-on-click="fetchServicesFromApi(true)" title="{{ __('تحديث من API') }}" class="w-10 h-10 rounded-2xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary hover:border-clinic-primary/40 flex items-center justify-center transition-all cursor-pointer shadow-2xs shrink-0 active:scale-95">
                    <span class="material-symbols-outlined text-lg transition-transform" id="refresh-icon">sync</span>
                </button>
            </div>

            {{-- قائمة تصنيفات سريعة للفلترة (Pills) --}}
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none" id="category-filter-pills">
                <a href="{{ route('mobile.doctor-admin.service-categories') }}" class="px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer shrink-0 bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 hover:bg-amber-500 hover:text-white flex items-center gap-1" title="{{ __('إدارة تصنيفات الخدمات') }}">
                    <span class="material-symbols-outlined text-[13px]">category</span>
                    <span>{{ __('تصنيفات الخدمات') }}</span>
                </a>
                <button type="button" data-on-click="selectCategoryFilter('all')" data-cat-id="all" class="cat-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer shrink-0 bg-clinic-primary text-white shadow-2xs">
                    {{ __('الكل (') }}<span id="count-cat-all">{{ count($data['services'] ?? []) }}</span>)
                </button>
                @foreach ($data['categories'] ?? [] as $cat)
                    <button type="button" data-on-click="selectCategoryFilter({{ $cat->id }})" data-cat-id="{{ $cat->id }}" class="cat-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-bold transition-all cursor-pointer shrink-0 bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text hover:border-clinic-primary/30">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>

            {{-- حاوية قائمة الخدمات --}}
            <div class="space-y-3" id="services-container">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-clinic-primary">receipt_long</span>
                        <span>{{ __('قائمة الخدمات الطبية') }}</span>
                    </h3>
                    <span class="text-[10px] font-bold text-clinic-muted" id="services-counter-badge">{{ __('مرتبة بالأحدث') }}</span>
                </div>

                {{-- الحاوية الديناميكية للبطاقات --}}
                <div id="services-cards-wrapper" class="space-y-3">
                    @forelse ($data['services'] ?? [] as $srv)
                        <div class="service-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-all" data-id="{{ $srv->id }}" data-category-id="{{ $srv->category_id ?? '' }}" data-branch-id="{{ $srv->branch_id ?? '' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="space-y-1.5 flex-1 min-w-0">
                                    <h4 class="text-xs font-black text-clinic-text truncate">{{ $srv->title }}</h4>
                                    
                                    {{-- الشارات: الفرع، التصنيف، المدة التقديرية، حالة النشاط --}}
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        {{-- شارة الفرع --}}
                                        @if ($srv->branch_id && $srv->branch)
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-text border border-clinic-border">
                                                <span class="material-symbols-outlined text-[12px] text-clinic-primary">location_on</span>
                                                <span>{{ $srv->branch->name }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                                                <span class="material-symbols-outlined text-[12px]">domain</span>
                                                <span>{{ __('جميع الفروع') }}</span>
                                            </span>
                                        @endif

                                        {{-- شارة التصنيف --}}
                                        @if ($srv->category)
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                                <span class="material-symbols-outlined text-[12px]">category</span>
                                                <span>{{ $srv->category->name }}</span>
                                            </span>
                                        @endif

                                        {{-- شارة المدة التقديرية للكشف --}}
                                        @if ($srv->estimated_duration)
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                                <span class="material-symbols-outlined text-[12px]">schedule</span>
                                                <span>{{ $srv->estimated_duration }}</span>
                                            </span>
                                        @endif

                                        {{-- شارة حالة النشاط --}}
                                        @if ($srv->is_active)
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>{{ __('مفعّلة') }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                <span>{{ __('معطّلة') }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- سعر الخدمة --}}
                                <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1.5 rounded-xl shrink-0">
                                    {{ number_format((float) $srv->price, 0) }} {{ __('ج.م') }}
                                </span>
                            </div>

                            {{-- وصف الخدمة إن وجد --}}
                            @if (!empty($srv->description))
                                <div class="text-[10px] font-medium text-clinic-muted leading-relaxed pt-1 border-t border-clinic-border/40">
                                    {{ $srv->description }}
                                </div>
                            @endif

                            {{-- تعليمات المريض إن وجدت --}}
                            @if (!empty($srv->instructions))
                                <div class="p-2 rounded-xl bg-clinic-bg-subtle/80 border border-clinic-border/60 text-[9px] text-clinic-text flex items-start gap-1.5">
                                    <span class="material-symbols-outlined text-[13px] text-amber-500 shrink-0 mt-0.5">info</span>
                                    <span class="leading-relaxed"><strong class="font-bold text-clinic-primary">{{ __('إرشادات التحضير:') }}</strong> {{ $srv->instructions }}</span>
                                </div>
                            @endif

                            {{-- أزرار الإجراءات السريعة (تعديل / تفعيل / حذف) --}}
                            <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-clinic-border/60">
                                {{-- زر تبديل الحالة --}}
                                <button type="button" 
                                    data-on-click="handleToggleServiceStatus({{ $srv->id }})" 
                                    class="px-2.5 py-1 rounded-xl text-[10px] font-bold transition-all flex items-center gap-1 cursor-pointer {{ $srv->is_active ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/20' }}" 
                                    title="{{ $srv->is_active ? __('تعطيل الخدمة') : __('تفعيل الخدمة') }}">
                                    <span class="material-symbols-outlined text-[14px]">{{ $srv->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                                    <span>{{ $srv->is_active ? __('تعطيل') : __('تفعيل') }}</span>
                                </button>

                                {{-- زر التعديل --}}
                                <button type="button" 
                                    data-on-click="prepareEditModalFromElement(this)"
                                    data-id="{{ $srv->id }}"
                                    data-title="{{ $srv->title }}"
                                    data-price="{{ (float) $srv->price }}"
                                    data-branch-id="{{ $srv->branch_id ?? '' }}"
                                    data-category-id="{{ $srv->category_id ?? '' }}"
                                    data-estimated-duration="{{ $srv->estimated_duration ?? '' }}"
                                    data-description="{{ $srv->description ?? '' }}"
                                    data-instructions="{{ $srv->instructions ?? '' }}"
                                    data-is-active="{{ $srv->is_active ? '1' : '0' }}"
                                    class="px-2.5 py-1 rounded-xl text-[10px] font-bold bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text border border-clinic-border transition-all flex items-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary">edit</span>
                                    <span>{{ __('تعديل') }}</span>
                                </button>

                                {{-- زر الحذف --}}
                                <button type="button" 
                                    data-on-click="promptDeleteService({{ $srv->id }}, {{ Js::from((string) ($srv->title)) }})" 
                                    class="px-2.5 py-1 rounded-xl text-[10px] font-bold bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 transition-all flex items-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-[14px]">delete</span>
                                    <span>{{ __('حذف') }}</span>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div id="no-services-placeholder" class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                            <span class="material-symbols-outlined text-4xl text-clinic-muted">medical_services</span>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('لا توجد خدمات مضافة حتى الآن') }}</h4>
                            <p class="text-[10px] text-clinic-muted">{{ __('أضف خدمات العيادة الطبية وأسعارها وحدد التصنيف والمدة والفروع التابعة لها.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- زر فتح نافذة إضافة خدمة جديدة --}}
            <button type="button" data-on-click="openAddModal()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>{{ __('إضافة خدمة طبية جديدة') }}</span>
            </button>
        </div>

        {{-- 1. نافذة (Modal) إضافة خدمة جديدة (Create Popup) --}}
        <div id="add-service-modal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-200">
            <div class="bg-clinic-card border border-clinic-border rounded-t-3xl sm:rounded-3xl w-full max-w-lg p-5 space-y-4 shadow-xl transform translate-y-full sm:translate-y-0 transition-transform duration-200 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3 sticky top-0 bg-clinic-card z-10">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-clinic-primary text-xl">add_circle</span>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('إضافة خدمة طبية جديدة') }}</h3>
                    </div>
                    <button type="button" data-on-click="closeAddModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                {{-- رسالة أخطاء الـ API --}}
                <div id="add-modal-errors" class="hidden bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1"></div>

                <form id="add-service-form" action="{{ route('mobile.doctor-admin.services.store') }}" method="POST" data-on-submit="handleCreateService(event)" class="space-y-3.5 text-start">
                    @csrf
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('اسم الخدمة الطبية') }} <span class="text-rose-500">*</span></label>
                        <input type="text" id="add_title" name="title" required placeholder="{{ __('مثال: كشف استشاري تخصصي / جلسة فحص وتشخيص شامل') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="add_title_en" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('اسم الخدمة الطبية') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="add_title_en" name="title_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('سعر الخدمة (ج.م)') }} <span class="text-rose-500">*</span></label>
                            <input type="number" id="add_price" name="price" step="0.5" min="0" required placeholder="{{ __('مثال: 450') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text font-mono focus:outline-none focus:border-clinic-primary" />
                        </div>

                        {{-- المدة التقديرية للكشف --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('المدة التقديرية للكشف') }}</label>
                            <div class="relative">
                                <input type="text" id="add_estimated_duration" name="estimated_duration" placeholder="{{ __('مثال: 30 دقيقة / 45 دقيقة') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pl-8" />
                                <span class="material-symbols-outlined absolute left-2 top-2 text-clinic-muted text-base pointer-events-none">schedule</span>
                            </div>
                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="add_estimated_duration_en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('المدة التقديرية للكشف') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <input type="text" id="add_estimated_duration_en" name="estimated_duration_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- تصنيف الخدمة --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('تصنيف الخدمة') }}</label>
                            <select id="add_category_id" name="category_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option value="">{{ __('بدون تصنيف (عام)') }}</option>
                                @foreach ($data['categories'] ?? [] as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- الفرع المتاح به الخدمة --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الفرع المتاح به الخدمة') }}</label>
                            <select id="add_branch_id" name="branch_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option value="">{{ __('جميع فروع العيادة (خدمة عامة)') }}</option>
                                @foreach ($data['branches'] ?? [] as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- وصف الخدمة --}}
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('وصف الخدمة الطبية') }}</label>
                        <textarea id="add_description" name="description" rows="2" placeholder="{{ __('أدخل تفاصيل ومحتوى الخدمة وما تشمله من فحوصات طبية...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="add_description_en" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('وصف الخدمة الطبية') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="add_description_en" name="description_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        @endif
                    </div>

                    {{-- تعليمات وإرشادات المريض --}}
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('تعليمات وإرشادات المريض قبل الخدمة') }}</label>
                        <textarea id="add_instructions" name="instructions" rows="2" placeholder="{{ __('مثال: الصيام 6 ساعات، إحضار التحاليل السابقة، الحضور قبل الموعد بـ 15 دقيقة...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="add_instructions_en" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('تعليمات وإرشادات المريض') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="add_instructions_en" name="instructions_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" id="add_is_active" value="1" checked class="rounded border-clinic-border text-clinic-primary focus:ring-clinic-primary cursor-pointer" />
                        <label for="add_is_active" class="text-xs font-bold text-clinic-text select-none cursor-pointer">{{ __('تفعيل الخدمة فور الإضافة') }}</label>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-clinic-border/60">
                        <button type="button" data-on-click="closeAddModal()" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-muted hover:bg-clinic-bg-subtle cursor-pointer">
                            {{ __('إلغاء') }}
                        </button>
                        <button type="submit" id="add-service-submit-btn" class="flex-1 py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-xs font-black text-white shadow-xs cursor-pointer flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">save</span>
                            <span>{{ __('حفظ الخدمة') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. نافذة (Modal) تعديل الخدمة (Edit Popup) --}}
        <div id="edit-service-modal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-200">
            <div class="bg-clinic-card border border-clinic-border rounded-t-3xl sm:rounded-3xl w-full max-w-lg p-5 space-y-4 shadow-xl transform translate-y-full sm:translate-y-0 transition-transform duration-200 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3 sticky top-0 bg-clinic-card z-10">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-clinic-primary text-xl">edit_note</span>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('تعديل بيانات الخدمة الطبية') }}</h3>
                    </div>
                    <button type="button" data-on-click="closeEditModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                {{-- رسالة أخطاء الـ API --}}
                <div id="edit-modal-errors" class="hidden bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1"></div>

                <form id="edit-service-form" action="" method="POST" data-on-submit="handleUpdateService(event)" class="space-y-3.5 text-start">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit_service_id" name="service_id" value="" />

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('اسم الخدمة الطبية') }} <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit_title" name="title" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="edit_title_en" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('اسم الخدمة الطبية') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="edit_title_en" name="title_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('سعر الخدمة (ج.م)') }} <span class="text-rose-500">*</span></label>
                            <input type="number" id="edit_price" name="price" step="0.5" min="0" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text font-mono focus:outline-none focus:border-clinic-primary" />
                        </div>

                        {{-- المدة التقديرية للكشف --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('المدة التقديرية للكشف') }}</label>
                            <div class="relative">
                                <input type="text" id="edit_estimated_duration" name="estimated_duration" placeholder="{{ __('مثال: 30 دقيقة / 45 دقيقة') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary pl-8" />
                                <span class="material-symbols-outlined absolute left-2 top-2 text-clinic-muted text-base pointer-events-none">schedule</span>
                            </div>
                            @if ($bilingualContentEnabled ?? false)
                                <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                    <label for="edit_estimated_duration_en" class="text-[10px] font-black text-clinic-muted block">
                                        {{ __('المدة التقديرية للكشف') }}
                                        <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                    </label>
                                    <input type="text" id="edit_estimated_duration_en" name="estimated_duration_en" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary" />
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- تصنيف الخدمة --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('تصنيف الخدمة') }}</label>
                            <select id="edit_category_id" name="category_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option value="">{{ __('بدون تصنيف (عام)') }}</option>
                                @foreach ($data['categories'] ?? [] as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- الفرع المتاح به الخدمة --}}
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الفرع المتاح به الخدمة') }}</label>
                            <select id="edit_branch_id" name="branch_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option value="">{{ __('جميع فروع العيادة (خدمة عامة)') }}</option>
                                @foreach ($data['branches'] ?? [] as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- وصف الخدمة --}}
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('وصف الخدمة الطبية') }}</label>
                        <textarea id="edit_description" name="description" rows="2" placeholder="{{ __('أدخل تفاصيل ومحتوى الخدمة الطبية...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="edit_description_en" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('وصف الخدمة الطبية') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="edit_description_en" name="description_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        @endif
                    </div>

                    {{-- تعليمات وإرشادات المريض --}}
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('تعليمات وإرشادات المريض قبل الخدمة') }}</label>
                        <textarea id="edit_instructions" name="instructions" rows="2" placeholder="{{ __('مثال: الصيام 6 ساعات، إحضار التحاليل السابقة، إلخ...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                        @if ($bilingualContentEnabled ?? false)
                            <div class="mt-2 space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
                                <label for="edit_instructions_en" class="text-[10px] font-black text-clinic-muted block">
                                    {{ __('تعليمات وإرشادات المريض') }}
                                    <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="edit_instructions_en" name="instructions_en" rows="2" dir="ltr" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" id="edit_is_active" value="1" class="rounded border-clinic-border text-clinic-primary focus:ring-clinic-primary cursor-pointer" />
                        <label for="edit_is_active" class="text-xs font-bold text-clinic-text select-none cursor-pointer">{{ __('الخدمة نشطة ومتاحة للحجز') }}</label>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-clinic-border/60">
                        <button type="button" data-on-click="closeEditModal()" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-muted hover:bg-clinic-bg-subtle cursor-pointer">
                            {{ __('إلغاء') }}
                        </button>
                        <button type="submit" id="edit-service-submit-btn" class="flex-1 py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-xs font-black text-white shadow-xs cursor-pointer flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">check</span>
                            <span>{{ __('حفظ التعديلات') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 3. نافذة (Modal) تأكيد حذف الخدمة --}}
        <div id="delete-service-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-200">
            <div class="bg-clinic-card border border-clinic-border rounded-3xl w-full max-w-sm p-5 space-y-4 shadow-xl transform scale-95 transition-transform duration-200 text-center">
                <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 mx-auto flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl">delete_forever</span>
                </div>
                <div class="space-y-1">
                    <h3 class="text-xs font-black text-clinic-text">{{ __('تأكيد حذف الخدمة الطبية') }}</h3>
                    <p class="text-[11px] text-clinic-muted" id="delete-service-message">{{ __('هل أنت متأكد من رغبتك في حذف هذه الخدمة؟') }}</p>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="button" data-on-click="closeDeleteModal()" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-muted hover:bg-clinic-bg-subtle cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                    <button type="button" id="confirm-delete-btn" data-on-click="executeDeleteService()" class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black shadow-xs cursor-pointer flex items-center justify-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                        <span>{{ __('نعم، حذف الخدمة') }}</span>
                    </button>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        // إعداد بيانات العميل وترويسات الـ API
        var clinicId = {{ (int) ($data['clinic_id'] ?? 0) }};
        var csrfToken = '{{ csrf_token() }}';
        var authToken = '{{ $data['api_token'] ?? '' }}' || localStorage.getItem('myclinic_auth_token') || localStorage.getItem('token') || '';
        if ('{{ $data['api_token'] ?? '' }}') {
            localStorage.setItem('myclinic_auth_token', '{{ $data['api_token'] ?? '' }}');
        }

        // بيانات الخدمات والتصنيفات في الواجهة (Client State)
        var loadedServices = @json($data['services'] ?? []);
        var loadedCategories = @json($data['categories'] ?? []);
        var loadedBranches = @json($data['branches'] ?? []);
        var activeCategoryFilter = 'all';
        var servicePendingDeleteId = null;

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

        // نظام الإشعارات العائمة Toast
        function showToastNotification(message, type = 'info') {
            if (typeof window.showToast === 'function') {
                window.showToast(message, type);
                return;
            }
            const toastId = 'services-floating-toast';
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

        // 🔹 1. API: GET /api/v1/services (عرض وجلب قائمة الخدمات)
        async function fetchServicesFromApi(showToast = false) {
            const refreshIcon = document.getElementById('refresh-icon');
            if (refreshIcon) refreshIcon.classList.add('animate-spin');

            try {
                const response = await fetch('/api/v1/services', {
                    method: 'GET',
                    headers: getApiHeaders(),
                    credentials: 'same-origin'
                });

                if (!response.ok) {
                    throw new Error({{ \Illuminate\Support\Js::from(__('فشل جلب الخدمات من الخادم (كود: ')) }} + response.status + ')');
                }

                const result = await response.json();
                if (result.success !== false && Array.isArray(result.data)) {
                    loadedServices = result.data;
                    renderServicesCards();
                    updateStats();
                    if (showToast) {
                        showToastNotification({{ \Illuminate\Support\Js::from(__('تم تحديث قائمة الخدمات بنجاح من API')) }}, 'success');
                    }
                }
            } catch (err) {
                console.warn('API fetchServicesFromApi error:', err);
                if (showToast) {
                    showToastNotification(err.message || {{ \Illuminate\Support\Js::from(__('تعذر تحديث الخدمات من API')) }}, 'error');
                }
            } finally {
                if (refreshIcon) refreshIcon.classList.remove('animate-spin');
            }
        }

        // 🔹 جلب التصنيفات من API: GET /api/v1/categories
        async function fetchCategoriesFromApi() {
            try {
                const response = await fetch('/api/v1/categories', {
                    method: 'GET',
                    headers: getApiHeaders(),
                    credentials: 'same-origin'
                });

                if (!response.ok) return;
                const result = await response.json();
                if (result.success !== false && Array.isArray(result.data) && result.data.length > 0) {
                    loadedCategories = result.data;
                    populateCategoryDropdowns();
                    renderCategoryFilterPills();
                }
            } catch (err) {
                console.warn('API fetchCategories error:', err);
            }
        }

        // 🔹 جلب الفروع من API: GET /api/v1/branches (من جدول branches في الداتا بيز الفرعية)
        async function fetchBranchesFromApi() {
            try {
                const response = await fetch('/api/v1/branches', {
                    method: 'GET',
                    headers: getApiHeaders(),
                    credentials: 'same-origin'
                });

                if (!response.ok) return;
                const result = await response.json();
                if (result.success !== false && Array.isArray(result.data) && result.data.length > 0) {
                    loadedBranches = result.data;
                    populateBranchDropdowns();
                }
            } catch (err) {
                console.warn('API fetchBranches error:', err);
            }
        }

        // تحديث خيارات الـ Select Box للتصنيفات
        function populateCategoryDropdowns() {
            const addSelect = document.getElementById('add_category_id');
            const editSelect = document.getElementById('edit_category_id');

            const makeOptionsHtml = (selectedId = null) => {
                let html = {{ \Illuminate\Support\Js::from(__('<option value="">بدون تصنيف (عام)</option>')) }};
                loadedCategories.forEach(cat => {
                    const isSel = selectedId && String(selectedId) === String(cat.id);
                    html += `<option value="${cat.id}" ${isSel ? 'selected' : ''}>${escapeHtml(cat.name)}</option>`;
                });
                return html;
            };

            if (addSelect) {
                const currentVal = addSelect.value;
                addSelect.innerHTML = makeOptionsHtml(currentVal);
            }
            if (editSelect) {
                const currentVal = editSelect.value;
                editSelect.innerHTML = makeOptionsHtml(currentVal);
            }
        }

        // تحديث خيارات الـ Select Box للفروع ديناميكياً من بيانات جدول branches في الداتا بيز الفرعية
        function populateBranchDropdowns(selectedId = null) {
            const addSelect = document.getElementById('add_branch_id');
            const editSelect = document.getElementById('edit_branch_id');

            const makeOptionsHtml = (selId = null) => {
                let html = {{ \Illuminate\Support\Js::from(__('<option value="">جميع فروع العيادة (خدمة عامة)</option>')) }};
                loadedBranches.forEach(branch => {
                    const isSel = selId && String(selId) === String(branch.id);
                    html += `<option value="${branch.id}" ${isSel ? 'selected' : ''}>${escapeHtml(branch.name)}</option>`;
                });
                return html;
            };

            if (addSelect) {
                const currentVal = selectedId !== null ? selectedId : addSelect.value;
                addSelect.innerHTML = makeOptionsHtml(currentVal);
            }
            if (editSelect) {
                const currentVal = selectedId !== null ? selectedId : editSelect.value;
                editSelect.innerHTML = makeOptionsHtml(currentVal);
            }
        }

        // تحديث أزرار فلترة التصنيفات
        function renderCategoryFilterPills() {
            const container = document.getElementById('category-filter-pills');
            if (!container) return;

            let html = `
                <button type="button" data-on-click="selectCategoryFilter('all')" data-cat-id="all" class="cat-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer shrink-0 ${activeCategoryFilter === 'all' ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text'}">
                    ${ {{ \Illuminate\Support\Js::from(__('الكل (')) }} }<span id="count-cat-all">${loadedServices.length}</span>)
                </button>
            `;

            loadedCategories.forEach(cat => {
                const isSelected = String(activeCategoryFilter) === String(cat.id);
                const count = loadedServices.filter(s => String(s.category_id) === String(cat.id)).length;
                html += `
                    <button type="button" data-on-click="selectCategoryFilter(${cat.id})" data-cat-id="${cat.id}" class="cat-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-bold transition-all cursor-pointer shrink-0 ${isSelected ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text'}">
                        ${escapeHtml(cat.name)} (${count})
                    </button>
                `;
            });

            container.innerHTML = html;
        }

        function selectCategoryFilter(catId) {
            activeCategoryFilter = catId === 'all' ? 'all' : Number(catId);
            renderCategoryFilterPills();
            filterServices();
        }

        function filterServices() {
            const searchTerm = (document.getElementById('services-search-input')?.value || '').trim().toLowerCase();
            const cards = document.querySelectorAll('.service-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardCatId = card.getAttribute('data-category-id');
                const text = card.textContent.toLowerCase();

                const matchesCat = activeCategoryFilter === 'all' || (cardCatId && String(cardCatId) === String(activeCategoryFilter));
                const matchesSearch = !searchTerm || text.includes(searchTerm);

                if (matchesCat && matchesSearch) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            const placeholder = document.getElementById('no-services-placeholder');
            if (placeholder) {
                placeholder.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        }

        // تحديث العدادات والإحصائيات
        function updateStats() {
            const total = loadedServices.length;
            const active = loadedServices.filter(s => s.is_active).length;

            const statTotal = document.getElementById('stat-total-services');
            const statActive = document.getElementById('stat-active-services');
            const countAll = document.getElementById('count-cat-all');

            if (statTotal) statTotal.textContent = total;
            if (statActive) statActive.textContent = active;
            if (countAll) countAll.textContent = total;

            renderCategoryFilterPills();
        }

        // رسم بطاقات الخدمات ديناميكياً
        function renderServicesCards() {
            const wrapper = document.getElementById('services-cards-wrapper');
            if (!wrapper) return;

            if (loadedServices.length === 0) {
                wrapper.innerHTML = `
                    <div id="no-services-placeholder" class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                        <span class="material-symbols-outlined text-4xl text-clinic-muted">medical_services</span>
                        <h4 class="text-xs font-black text-clinic-text">${ {{ \Illuminate\Support\Js::from(__('لا توجد خدمات مضافة حتى الآن')) }} }</h4>
                        <p class="text-[10px] text-clinic-muted">${ {{ \Illuminate\Support\Js::from(__('أضف خدمات العيادة الطبية وأسعارها وحدد التصنيف والمدة والفروع التابعة لها.')) }} }</p>
                    </div>
                `;
                return;
            }

            let html = '';
            loadedServices.forEach(srv => {
                const categoryName = srv.category ? (srv.category.name || '') : getCategoryName(srv.category_id);
                const branchName = srv.branch ? (srv.branch.name || '') : getBranchName(srv.branch_id);

                html += `
                    <div class="service-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-all" data-id="${srv.id}" data-category-id="${srv.category_id || ''}" data-branch-id="${srv.branch_id || ''}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-1.5 flex-1 min-w-0">
                                <h4 class="text-xs font-black text-clinic-text truncate">${escapeHtml(srv.title)}</h4>
                                
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    ${srv.branch_id && branchName ? `
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-text border border-clinic-border">
                                            <span class="material-symbols-outlined text-[12px] text-clinic-primary">location_on</span>
                                            <span>${escapeHtml(branchName)}</span>
                                        </span>
                                    ` : `
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                                            <span class="material-symbols-outlined text-[12px]">domain</span>
                                            <span>${ {{ \Illuminate\Support\Js::from(__('جميع الفروع')) }} }</span>
                                        </span>
                                    `}

                                    ${categoryName ? `
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                            <span class="material-symbols-outlined text-[12px]">category</span>
                                            <span>${escapeHtml(categoryName)}</span>
                                        </span>
                                    ` : ''}

                                    ${srv.estimated_duration ? `
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                            <span class="material-symbols-outlined text-[12px]">schedule</span>
                                            <span>${escapeHtml(srv.estimated_duration)}</span>
                                        </span>
                                    ` : ''}

                                    ${srv.is_active ? `
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>${ {{ \Illuminate\Support\Js::from(__('مفعّلة')) }} }</span>
                                        </span>
                                    ` : `
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <span>${ {{ \Illuminate\Support\Js::from(__('معطّلة')) }} }</span>
                                        </span>
                                    `}
                                </div>
                            </div>

                            <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1.5 rounded-xl shrink-0">
                                ${formatPrice(srv.price)} ${ {{ \Illuminate\Support\Js::from(__('ج.م')) }} }
                            </span>
                        </div>

                        ${srv.description ? `
                            <div class="text-[10px] font-medium text-clinic-muted leading-relaxed pt-1 border-t border-clinic-border/40">
                                ${escapeHtml(srv.description)}
                            </div>
                        ` : ''}

                        ${srv.instructions ? `
                            <div class="p-2 rounded-xl bg-clinic-bg-subtle/80 border border-clinic-border/60 text-[9px] text-clinic-text flex items-start gap-1.5">
                                <span class="material-symbols-outlined text-[13px] text-amber-500 shrink-0 mt-0.5">info</span>
                                <span class="leading-relaxed"><strong class="font-bold text-clinic-primary">${ {{ \Illuminate\Support\Js::from(__('إرشادات التحضير:')) }} }</strong> ${escapeHtml(srv.instructions)}</span>
                            </div>
                        ` : ''}

                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-clinic-border/60">
                            <button type="button" 
                                data-on-click="handleToggleServiceStatus(${srv.id})" 
                                class="px-2.5 py-1 rounded-xl text-[10px] font-bold transition-all flex items-center gap-1 cursor-pointer ${srv.is_active ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/20'}" 
                                title="${srv.is_active ? {{ \Illuminate\Support\Js::from(__('تعطيل الخدمة')) }} : {{ \Illuminate\Support\Js::from(__('تفعيل الخدمة')) }}}">
                                <span class="material-symbols-outlined text-[14px]">${srv.is_active ? 'toggle_on' : 'toggle_off'}</span>
                                <span>${srv.is_active ? {{ \Illuminate\Support\Js::from(__('تعطيل')) }} : {{ \Illuminate\Support\Js::from(__('تفعيل')) }}}</span>
                            </button>

                            <button type="button" 
                                data-on-click="openEditModalById(${srv.id})"
                                class="px-2.5 py-1 rounded-xl text-[10px] font-bold bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text border border-clinic-border transition-all flex items-center gap-1 cursor-pointer">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">edit</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('تعديل')) }} }</span>
                            </button>

                            <button type="button" 
                                data-on-click="promptDeleteService(${srv.id}, '${escapeJs(srv.title)}')" 
                                class="px-2.5 py-1 rounded-xl text-[10px] font-bold bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 transition-all flex items-center gap-1 cursor-pointer">
                                <span class="material-symbols-outlined text-[14px]">delete</span>
                                <span>${ {{ \Illuminate\Support\Js::from(__('حذف')) }} }</span>
                            </button>
                        </div>
                    </div>
                `;
            });

            wrapper.innerHTML = html;
            filterServices();
        }

        function getCategoryName(categoryId) {
            if (!categoryId) return '';
            const cat = loadedCategories.find(c => String(c.id) === String(categoryId));
            return cat ? cat.name : '';
        }

        function getBranchName(branchId) {
            if (!branchId) return '';
            const br = loadedBranches.find(b => String(b.id) === String(branchId));
            return br ? br.name : '';
        }

        // 🔹 2. API: POST /api/v1/services (إنشاء وحفظ خدمة طبية)
        async function handleCreateService(event) {
            event.preventDefault();
            const submitBtn = document.getElementById('add-service-submit-btn');
            const errorBox = document.getElementById('add-modal-errors');
            errorBox.classList.add('hidden');
            errorBox.innerHTML = '';

            const title = document.getElementById('add_title').value.trim();
            const titleEn = document.getElementById('add_title_en')?.value.trim() || null;
            const price = parseFloat(document.getElementById('add_price').value);
            const categoryId = document.getElementById('add_category_id').value;
            const branchId = document.getElementById('add_branch_id').value;
            const estimatedDuration = document.getElementById('add_estimated_duration').value.trim();
            const estimatedDurationEn = document.getElementById('add_estimated_duration_en')?.value.trim() || null;
            const description = document.getElementById('add_description').value.trim();
            const descriptionEn = document.getElementById('add_description_en')?.value.trim() || null;
            const instructions = document.getElementById('add_instructions').value.trim();
            const instructionsEn = document.getElementById('add_instructions_en')?.value.trim() || null;
            const isActive = document.getElementById('add_is_active').checked;

            if (!title) {
                showModalError(errorBox, {{ \Illuminate\Support\Js::from(__('يرجى إدخال اسم الخدمة الطبية.')) }});
                return;
            }
            if (isNaN(price) || price < 0) {
                showModalError(errorBox, {{ \Illuminate\Support\Js::from(__('يرجى إدخال سعر صحيح للخدمة.')) }});
                return;
            }

            const payload = {
                title: title,
                title_en: titleEn,
                price: price,
                category_id: categoryId ? parseInt(categoryId) : null,
                branch_id: branchId ? parseInt(branchId) : null,
                estimated_duration: estimatedDuration || null,
                estimated_duration_en: estimatedDurationEn,
                description: description || null,
                description_en: descriptionEn,
                instructions: instructions || null,
                instructions_en: instructionsEn,
                is_active: isActive
            };

            const originalBtnHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جاري الحفظ...')) }} }</span>`;

            try {
                const response = await fetch('/api/v1/services', {
                    method: 'POST',
                    headers: getApiHeaders(),
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                const result = await response.json();

                if (response.status === 201 || (response.ok && result.success !== false)) {
                    showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تمت إضافة الخدمة الطبية بنجاح')) }}, 'success');
                    closeAddModal();
                    document.getElementById('add-service-form').reset();
                    document.getElementById('add_is_active').checked = true;

                    // تحديث الحالة المحلية
                    if (result.data) {
                        loadedServices.unshift(result.data);
                        renderServicesCards();
                        updateStats();
                    } else {
                        fetchServicesFromApi();
                    }
                    return;
                }

                if (response.status === 422) {
                    const errorMsgs = [];
                    if (result.errors) {
                        Object.values(result.errors).forEach(errArray => {
                            if (Array.isArray(errArray)) errorMsgs.push(...errArray);
                            else if (typeof errArray === 'string') errorMsgs.push(errArray);
                        });
                    }
                    showModalError(errorBox, errorMsgs.length > 0 ? errorMsgs.join('<br>') : (result.message || {{ \Illuminate\Support\Js::from(__('خطأ في صحة البيانات المدخلة')) }}));
                } else if (response.status === 401 || response.status === 403) {
                    // Fallback إلى إرسال الفورم العادي
                    document.getElementById('add-service-form').submit();
                } else {
                    showModalError(errorBox, result.message || {{ \Illuminate\Support\Js::from(__('تعذر إضافة الخدمة (كود: ')) }} + response.status + ')');
                }
            } catch (err) {
                console.warn('API storeService error:', err);
                // Fallback إلى Submit العادي إذا حدث خطأ اتصال
                document.getElementById('add-service-form').submit();
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
        }

        // 🔹 3. API: PUT/PATCH /api/v1/services/{id} (تعديل بيانات الخدمة)
        async function handleUpdateService(event) {
            event.preventDefault();
            const submitBtn = document.getElementById('edit-service-submit-btn');
            const errorBox = document.getElementById('edit-modal-errors');
            errorBox.classList.add('hidden');
            errorBox.innerHTML = '';

            const serviceId = document.getElementById('edit_service_id').value;
            const title = document.getElementById('edit_title').value.trim();
            const titleEn = document.getElementById('edit_title_en')?.value.trim() || null;
            const price = parseFloat(document.getElementById('edit_price').value);
            const categoryId = document.getElementById('edit_category_id').value;
            const branchId = document.getElementById('edit_branch_id').value;
            const estimatedDuration = document.getElementById('edit_estimated_duration').value.trim();
            const estimatedDurationEn = document.getElementById('edit_estimated_duration_en')?.value.trim() || null;
            const description = document.getElementById('edit_description').value.trim();
            const descriptionEn = document.getElementById('edit_description_en')?.value.trim() || null;
            const instructions = document.getElementById('edit_instructions').value.trim();
            const instructionsEn = document.getElementById('edit_instructions_en')?.value.trim() || null;
            const isActive = document.getElementById('edit_is_active').checked;

            if (!serviceId) return;

            if (!title) {
                showModalError(errorBox, {{ \Illuminate\Support\Js::from(__('يرجى إدخال اسم الخدمة الطبية.')) }});
                return;
            }
            if (isNaN(price) || price < 0) {
                showModalError(errorBox, {{ \Illuminate\Support\Js::from(__('يرجى إدخال سعر صحيح للخدمة.')) }});
                return;
            }

            const payload = {
                title: title,
                title_en: titleEn,
                price: price,
                category_id: categoryId ? parseInt(categoryId) : null,
                branch_id: branchId ? parseInt(branchId) : null,
                estimated_duration: estimatedDuration || null,
                estimated_duration_en: estimatedDurationEn,
                description: description || null,
                description_en: descriptionEn,
                instructions: instructions || null,
                instructions_en: instructionsEn,
                is_active: isActive
            };

            const originalBtnHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جاري حفظ التعديلات...')) }} }</span>`;

            try {
                const response = await fetch(`/api/v1/services/${serviceId}`, {
                    method: 'PUT',
                    headers: getApiHeaders(),
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                const result = await response.json();

                if (response.ok && result.success !== false) {
                    showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم تحديث بيانات الخدمة بنجاح')) }}, 'success');
                    closeEditModal();

                    if (result.data) {
                        const idx = loadedServices.findIndex(s => String(s.id) === String(serviceId));
                        if (idx !== -1) {
                            loadedServices[idx] = result.data;
                        }
                        renderServicesCards();
                        updateStats();
                    } else {
                        fetchServicesFromApi();
                    }
                    return;
                }

                if (response.status === 422) {
                    const errorMsgs = [];
                    if (result.errors) {
                        Object.values(result.errors).forEach(errArray => {
                            if (Array.isArray(errArray)) errorMsgs.push(...errArray);
                            else if (typeof errArray === 'string') errorMsgs.push(errArray);
                        });
                    }
                    showModalError(errorBox, errorMsgs.length > 0 ? errorMsgs.join('<br>') : (result.message || {{ \Illuminate\Support\Js::from(__('خطأ في صحة البيانات')) }}));
                } else if (response.status === 401 || response.status === 403) {
                    document.getElementById('edit-service-form').submit();
                } else {
                    showModalError(errorBox, result.message || {{ \Illuminate\Support\Js::from(__('تعذر تعديل الخدمة (كود: ')) }} + response.status + ')');
                }
            } catch (err) {
                console.warn('API updateService error:', err);
                document.getElementById('edit-service-form').submit();
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
        }

        // 🔹 4. API: DELETE /api/v1/services/{id} (حذف خدمة طبية)
        function promptDeleteService(id, title) {
            servicePendingDeleteId = id;
            const msg = document.getElementById('delete-service-message');
            if (msg) {
                msg.textContent = `${ {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من رغبتك في حذف خدمة')) }} } "${title}" ${ {{ \Illuminate\Support\Js::from(__('نهائياً من العيادة؟')) }} }`;
            }

            const modal = document.getElementById('delete-service-modal');
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100');
            modal.querySelector('div').classList.remove('scale-95');
            modal.querySelector('div').classList.add('scale-100');
        }

        function closeDeleteModal() {
            servicePendingDeleteId = null;
            const modal = document.getElementById('delete-service-modal');
            modal.querySelector('div').classList.remove('scale-100');
            modal.querySelector('div').classList.add('scale-95');
            setTimeout(() => {
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 200);
        }

        async function executeDeleteService() {
            if (!servicePendingDeleteId) return;
            const deleteBtn = document.getElementById('confirm-delete-btn');
            const originalBtnHtml = deleteBtn.innerHTML;
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جاري الحذف...')) }} }</span>`;

            const idToDelete = servicePendingDeleteId;

            try {
                const response = await fetch(`/api/v1/services/${idToDelete}`, {
                    method: 'DELETE',
                    headers: getApiHeaders(),
                    credentials: 'same-origin'
                });

                const result = await response.json();

                if (response.ok && result.success !== false) {
                    showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم حذف الخدمة بنجاح')) }}, 'success');
                    closeDeleteModal();

                    loadedServices = loadedServices.filter(s => String(s.id) !== String(idToDelete));
                    renderServicesCards();
                    updateStats();
                    return;
                }

                if (response.status === 401 || response.status === 403) {
                    submitLegacyDeleteForm(idToDelete);
                } else {
                    showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تعذر حذف الخدمة')) }}, 'error');
                }
            } catch (err) {
                console.warn('API deleteService error:', err);
                submitLegacyDeleteForm(idToDelete);
            } finally {
                deleteBtn.disabled = false;
                deleteBtn.innerHTML = originalBtnHtml;
            }
        }

        function submitLegacyDeleteForm(id) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/mobile/doctor-admin/services/${id}`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="${csrfToken}">
                <input type="hidden" name="_method" value="DELETE">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        // 🔹 5. API: PATCH /api/v1/services/{id}/toggle-status (تبديل حالة التفعيل)
        async function handleToggleServiceStatus(id) {
            try {
                const response = await fetch(`/api/v1/services/${id}/toggle-status`, {
                    method: 'PATCH',
                    headers: getApiHeaders(),
                    credentials: 'same-origin'
                });

                const result = await response.json();

                if (response.ok && result.success !== false) {
                    const srv = loadedServices.find(s => String(s.id) === String(id));
                    if (srv) {
                        srv.is_active = !srv.is_active;
                    }
                    renderServicesCards();
                    updateStats();
                    showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم تحديث حالة الخدمة بنجاح')) }}, 'success');
                    return;
                }

                if (response.status === 401 || response.status === 403) {
                    submitLegacyToggleForm(id);
                } else {
                    showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تعذر تحديث حالة الخدمة')) }}, 'error');
                }
            } catch (err) {
                console.warn('API toggleStatus error:', err);
                submitLegacyToggleForm(id);
            }
        }

        function submitLegacyToggleForm(id) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/mobile/doctor-admin/services/${id}/toggle-status`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="${csrfToken}">
                <input type="hidden" name="_method" value="PATCH">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        // دوال فتح وإغلاق النوافذ المنبثقة Modals
        function openAddModal() {
            populateCategoryDropdowns();
            populateBranchDropdowns();
            const errorBox = document.getElementById('add-modal-errors');
            errorBox.classList.add('hidden');
            errorBox.innerHTML = '';

            ['add_title_en', 'add_estimated_duration_en', 'add_description_en', 'add_instructions_en'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });

            const modal = document.getElementById('add-service-modal');
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100');
            modal.querySelector('div').classList.remove('translate-y-full');
            modal.querySelector('div').classList.add('translate-y-0');
        }

        function closeAddModal() {
            const modal = document.getElementById('add-service-modal');
            modal.querySelector('div').classList.remove('translate-y-0');
            modal.querySelector('div').classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 200);
        }

        function openEditModalById(id) {
            const srv = loadedServices.find(s => String(s.id) === String(id));
            if (!srv) return;

            openEditModal(
                srv.id,
                srv.title,
                srv.price,
                srv.branch_id,
                srv.category_id,
                srv.estimated_duration,
                srv.description,
                srv.instructions,
                srv.is_active,
                srv.title_en,
                srv.estimated_duration_en,
                srv.description_en,
                srv.instructions_en
            );
        }

        function prepareEditModalFromElement(el) {
            const id = el.getAttribute('data-id');
            if (id && loadedServices.some(s => String(s.id) === String(id))) {
                openEditModalById(id);
                return;
            }

            const title = el.getAttribute('data-title');
            const price = parseFloat(el.getAttribute('data-price') || 0);
            const branchId = el.getAttribute('data-branch-id');
            const categoryId = el.getAttribute('data-category-id');
            const estimatedDuration = el.getAttribute('data-estimated-duration');
            const description = el.getAttribute('data-description');
            const instructions = el.getAttribute('data-instructions');
            const isActive = el.getAttribute('data-is-active') === '1';

            openEditModal(id, title, price, branchId, categoryId, estimatedDuration, description, instructions, isActive);
        }

        function openEditModal(id, title, price, branchId, categoryId, estimatedDuration, description, instructions, isActive, titleEn, estimatedDurationEn, descriptionEn, instructionsEn) {
            populateCategoryDropdowns();
            populateBranchDropdowns(branchId);
            const form = document.getElementById('edit-service-form');
            form.action = `/mobile/doctor-admin/services/${id}`;
            document.getElementById('edit_service_id').value = id;
            document.getElementById('edit_title').value = title || '';
            document.getElementById('edit_price').value = price !== null && price !== undefined ? price : '';
            document.getElementById('edit_category_id').value = categoryId !== null && categoryId !== undefined && categoryId !== '' ? categoryId : '';
            document.getElementById('edit_branch_id').value = branchId !== null && branchId !== undefined && branchId !== '' ? branchId : '';
            document.getElementById('edit_estimated_duration').value = estimatedDuration || '';
            document.getElementById('edit_description').value = description || '';
            document.getElementById('edit_instructions').value = instructions || '';
            const editTitleEn = document.getElementById('edit_title_en');
            if (editTitleEn) editTitleEn.value = titleEn || '';
            const editEstimatedDurationEn = document.getElementById('edit_estimated_duration_en');
            if (editEstimatedDurationEn) editEstimatedDurationEn.value = estimatedDurationEn || '';
            const editDescriptionEn = document.getElementById('edit_description_en');
            if (editDescriptionEn) editDescriptionEn.value = descriptionEn || '';
            const editInstructionsEn = document.getElementById('edit_instructions_en');
            if (editInstructionsEn) editInstructionsEn.value = instructionsEn || '';
            document.getElementById('edit_is_active').checked = Boolean(isActive);

            const errorBox = document.getElementById('edit-modal-errors');
            errorBox.classList.add('hidden');
            errorBox.innerHTML = '';

            const modal = document.getElementById('edit-service-modal');
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100');
            modal.querySelector('div').classList.remove('translate-y-full');
            modal.querySelector('div').classList.add('translate-y-0');
        }

        function closeEditModal() {
            const modal = document.getElementById('edit-service-modal');
            modal.querySelector('div').classList.remove('translate-y-0');
            modal.querySelector('div').classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 200);
        }

        function showModalError(container, message) {
            container.innerHTML = `
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm shrink-0">error</span>
                    <span>${dlEsc(message)}</span>
                </div>
            `;
            container.classList.remove('hidden');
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

        function escapeJs(str) {
            if (!str) return '';
            return String(str).replace(/'/g, "\\'").replace(/"/g, '\\"');
        }

        function formatPrice(val) {
            const num = parseFloat(val);
            if (isNaN(num)) return '0';
            return num.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        }

        // عند تحميل الصفحة، نقوم بجلب أحدث البيانات من API
        document.addEventListener('DOMContentLoaded', function () {
            fetchCategoriesFromApi();
            fetchBranchesFromApi();
            fetchServicesFromApi(false);
        });
    </script>
    @endpush
</x-mobile.layout>
