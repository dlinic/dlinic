<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('إدارة منتجات ومخزون المتجر | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('منتجات ومخزون المتجر')" :subtitle="__('إدارة المستلزمات الطبية والأجهزة ومستويات المخزون')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Quick Navigation Switcher between Orders & Products -->
        <div class="px-4 pt-3 pb-2 flex items-center justify-between gap-2 border-b border-clinic-border/60 bg-clinic-card/70 backdrop-blur-md z-30">
            <div class="flex items-center gap-1.5 p-1 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60 w-full">
                <a href="{{ route('mobile.doctor-admin.store-orders') }}" 
                   class="flex-1 py-2 px-3 text-center text-xs font-bold rounded-xl text-clinic-muted hover:text-clinic-text transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">local_shipping</span>
                    <span>{{ __('طلبات الشحن') }}</span>
                </a>
                <a href="{{ route('mobile.doctor-admin.store-products') }}" 
                   class="flex-1 py-2 px-3 text-center text-xs font-black rounded-xl bg-clinic-primary text-white shadow-xs transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">inventory_2</span>
                    <span>{{ __('المنتجات والمخزون') }}</span>
                </a>
            </div>
        </div>

        <!-- 🔹 Category Filters Bar -->
        @php
            $productCategories = collect($data['products'])->pluck('category')->unique()->filter()->values();
        @endphp
        <div class="px-4 pt-3 pb-2 flex items-center gap-2 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right" id="product-category-tabs">
            <button type="button" data-filter="all" class="product-tab-btn min-h-[36px] text-xs font-bold px-3.5 py-1.5 rounded-xl whitespace-nowrap bg-clinic-primary text-white shadow-xs cursor-pointer transition-all">
                {{ __('الكل (') }}{{ count($data['products']) }})
            </button>
            @foreach ($productCategories as $pCat)
                <button type="button" data-filter="{{ $pCat }}" class="product-tab-btn min-h-[36px] text-xs font-bold px-3.5 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                    {{ $pCat }}
                </button>
            @endforeach
        </div>

        <!-- 🔹 Main Products Content (No nested scroll) -->
        <div class="p-4 space-y-4 pb-28 text-right">

            <!-- شريط ملخص المخزون وزر الإضافة السريع -->
            <div class="flex items-center justify-between px-1 text-xs text-clinic-muted font-bold">
                <span id="products-visible-summary">{{ __('عرض') }} <strong class="text-clinic-text font-black">{{ count($data['products']) }}</strong> {{ __('أصناف') }}</span>
                <span class="text-amber-600 dark:text-amber-400 flex items-center gap-1 font-bold">
                    <span class="material-symbols-outlined text-[16px]">warning</span>
                    <span>{{ __('1 صنف بحاجة لتجديد المخزون') }}</span>
                </span>
            </div>

            <!-- بطاقات المنتجات -->
            <div class="space-y-3" id="products-cards-container">
                @foreach ($data['products'] as $prod)
                    @php
                        $cat = $prod['category'] ?? '';
                        $icon = match(true) {
                            str_contains($cat, 'تنفس') => 'air',
                            str_contains($cat, 'فيتامين') => 'medication',
                            str_contains($cat, 'هضم') => 'healing',
                            str_contains($cat, 'حرارة') => 'device_thermostat',
                            str_contains($cat, 'أسنان') || str_contains($cat, 'فم') => 'dentistry',
                            str_contains($cat, 'فحص') || str_contains($cat, 'قياس') || str_contains($cat, 'ضغط') || str_contains($cat, 'سكر') => 'vital_signs',
                            str_contains($cat, 'معجون') || str_contains($cat, 'غسول') => 'clean_hands',
                            default => 'medical_services',
                        };
                        $isVisible = $prod['is_visible'] ?? true;
                    @endphp
                    <div class="product-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right"
                         data-category="{{ $prod['category'] }}"
                         data-id="{{ $prod['id'] ?? $loop->iteration }}"
                         data-name="{{ $prod['name'] }}"
                         data-name-en="{{ $prod['name_en'] ?? '' }}"
                         data-category-en="{{ $prod['category_en'] ?? '' }}"
                         data-description-en="{{ $prod['description_en'] ?? '' }}"
                         data-features-en="{{ implode("\n", $prod['features_en'] ?? []) }}"
                         data-price="{{ $prod['price'] }}"
                         data-stock="{{ $prod['stock'] }}">

                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                    <span class="material-symbols-outlined text-[24px]">{{ $icon }}</span>
                                </div>
                                <div class="space-y-1 flex-1 min-w-0">
                                    <h4 class="text-xs font-black text-clinic-text leading-snug">{{ $prod['name'] }}</h4>
                                    <span class="text-[11px] text-clinic-muted font-bold block">{{ $prod['category'] }}</span>
                                </div>
                            </div>

                            <span class="product-price-label text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl shrink-0">
                                {{ $prod['price'] }}
                            </span>
                        </div>

                        <!-- شريط حالة المخزون والمبيعات -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/40 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[16px] text-clinic-muted">inventory_2</span>
                                <span>{{ __('المخزون المتوفر:') }}</span>
                                <strong class="product-stock-label font-mono text-xs {{ $prod['stock'] <= 10 ? 'text-rose-600 dark:text-rose-400 font-black' : 'text-clinic-text font-black' }}">
                                    {{ $prod['stock'] }} {{ __('قطعة') }}
                                    @if($prod['stock'] <= 10)
                                        <span class="text-[10px] bg-rose-500/15 text-rose-600 px-2 py-0.5 rounded-md font-bold">{{ __('مخزون منخفض') }}</span>
                                    @endif
                                </strong>
                            </div>

                            <span class="text-clinic-muted font-mono text-[11px]">{{ __('المبيعات:') }} <strong class="text-emerald-600 dark:text-emerald-400 font-black">{{ $prod['sales'] ?? 0 }}</strong></span>
                        </div>

                        <!-- أزرار الإجراءات السريعة -->
                        <div class="pt-2 flex items-center justify-between border-t border-clinic-border/50 text-xs">
                            <button type="button" onclick="openEditProductModal(this)" class="min-h-[36px] text-clinic-primary font-bold hover:underline flex items-center gap-1.5 cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">edit</span>
                                <span>{{ __('تعديل السعر والمخزون') }}</span>
                            </button>

                            <div class="flex items-center gap-2">
                                <span class="visibility-status-label {{ $isVisible ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }} font-bold text-[11px]">
                                    {{ $isVisible ? __('معروض بالمتجر') : __('مخفي حالياً') }}
                                </span>
                                <span>•</span>
                                <button type="button" onclick="confirmToggleVisibility(this)" class="visibility-toggle-btn min-h-[36px] {{ $isVisible ? 'text-rose-500' : 'text-clinic-primary' }} font-bold hover:underline cursor-pointer">
                                    {{ $isVisible ? __('إخفاء') : __('إظهار') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- حالة عدم وجود نتائج عند الفلترة -->
            <div id="no-products-found" class="hidden text-center py-10 space-y-3 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[26px]">category</span>
                </div>
                <h4 class="font-extrabold text-xs text-clinic-text">{{ __('لا توجد منتجات في هذا التصنيف') }}</h4>
                <p class="text-[11px] text-clinic-muted">اختر تصنيفاً آخر أو اضغط "الكل" لعرض جميع المستلزمات الطبية.</p>
                <button type="button" onclick="resetProductFilter()" class="min-h-[36px] text-xs font-bold text-clinic-primary bg-clinic-primary-soft px-4 py-1.5 rounded-xl cursor-pointer">
                    {{ __('عرض جميع المنتجات') }}
                </button>
            </div>

            <!-- زر إضافة منتج جديد -->
            <div class="pt-2">
                <button type="button" onclick="openAddProductModal()" class="w-full min-h-[44px] bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>{{ __('إضافة منتج طبي جديد للمتجر') }}</span>
                </button>
            </div>

        </div>
    </div>

    <!-- 🛍️ Modal: إضافة منتج جديد -->
    <div id="add-product-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right">
            <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                <h4 class="text-sm font-black text-clinic-text">{{ __('إضافة منتج طبي للمتجر') }}</h4>
                <button type="button" onclick="closeAddProductModal()" aria-label="{{ __('إغلاق النافذة') }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="space-y-3">
                <div>
                    <label for="new-product-name" class="text-xs font-bold text-clinic-muted block mb-1">{{ __('اسم المنتج الطبي') }} <span class="text-rose-500">*</span></label>
                    <input type="text" id="new-product-name" placeholder="{{ __('مثال: جهاز قياس نسبة الأكسجين بالدم') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                <div>
                    <label for="new-product-cat" class="text-xs font-bold text-clinic-muted block mb-1">{{ __('التصنيف الطبي') }} <span class="text-rose-500">*</span></label>
                    <select id="new-product-cat" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        @foreach ($productCategories as $pCat)
                            <option value="{{ $pCat }}">{{ $pCat }}</option>
                        @endforeach
                        <option value="مستلزمات عامة">{{ __('مستلزمات عامة') }}</option>
                    </select>
                </div>

                @if ($bilingualContentEnabled ?? false)
                    <div>
                        <label for="new-product-name-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('اسم المنتج بالإنجليزية') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <input type="text" id="new-product-name-en" dir="ltr" maxlength="160" placeholder="English product name" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                    <div>
                        <label for="new-product-cat-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('التصنيف بالإنجليزية') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <input type="text" id="new-product-cat-en" dir="ltr" maxlength="100" placeholder="English category" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                    <div>
                        <label for="new-product-description-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('وصف المنتج بالإنجليزية') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <textarea id="new-product-description-en" dir="ltr" rows="2" maxlength="2000" placeholder="English product description" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                    </div>
                    <div>
                        <label for="new-product-features-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('المميزات بالإنجليزية (كل سطر = ميزة)') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <textarea id="new-product-features-en" dir="ltr" rows="2" placeholder="One feature per line" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="new-product-price" class="text-xs font-bold text-clinic-muted block mb-1">{{ __('السعر (ج.م)') }} <span class="text-rose-500">*</span></label>
                        <input type="number" id="new-product-price" placeholder="{{ __('مثال: 450') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono" />
                    </div>
                    <div>
                        <label for="new-product-stock" class="text-xs font-bold text-clinic-muted block mb-1">{{ __('المخزون المتوفر') }} <span class="text-rose-500">*</span></label>
                        <input type="number" id="new-product-stock" placeholder="{{ __('مثال: 20') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono" />
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="closeAddProductModal()" class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    {{ __('إلغاء') }}
                </button>
                <button type="button" id="save-new-product-btn" onclick="executeCreateProduct()" class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">save</span>
                    <span>{{ __('حفظ ونشر') }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ✏️ Modal: تعديل السعر والمخزون -->
    <div id="edit-product-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right">
            <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                <h4 class="text-sm font-black text-clinic-text">{{ __('تعديل بيانات المنتج') }}</h4>
                <button type="button" onclick="closeEditProductModal()" aria-label="{{ __('إغلاق النافذة') }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="text-xs font-bold text-clinic-muted block mb-1">{{ __('المنتج المستهدف') }}</label>
                    <div id="edit-target-name" class="w-full bg-clinic-bg-subtle/70 border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text truncate">
                        --
                    </div>
                </div>

                @if ($bilingualContentEnabled ?? false)
                    <div>
                        <label for="edit-product-name-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('اسم المنتج بالإنجليزية') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <input type="text" id="edit-product-name-en" dir="ltr" maxlength="160" placeholder="English product name" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                    <div>
                        <label for="edit-product-cat-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('التصنيف بالإنجليزية') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <input type="text" id="edit-product-cat-en" dir="ltr" maxlength="100" placeholder="English category" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                    <div>
                        <label for="edit-product-description-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('وصف المنتج بالإنجليزية') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <textarea id="edit-product-description-en" dir="ltr" rows="2" maxlength="2000" placeholder="English product description" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                    </div>
                    <div>
                        <label for="edit-product-features-en" class="text-xs font-bold text-clinic-muted flex items-center justify-between mb-1">
                            <span>{{ __('المميزات بالإنجليزية (كل سطر = ميزة)') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <textarea id="edit-product-features-en" dir="ltr" rows="2" placeholder="One feature per line" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary resize-none"></textarea>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="edit-product-price" class="text-xs font-bold text-clinic-muted block mb-1">{{ __('السعر (ج.م)') }} <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit-product-price" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono" />
                    </div>
                    <div>
                        <label for="edit-product-stock" class="text-xs font-bold text-clinic-muted block mb-1">{{ __('المخزون المتوفر') }} <span class="text-rose-500">*</span></label>
                        <input type="number" id="edit-product-stock" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono" />
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="closeEditProductModal()" class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    {{ __('إلغاء') }}
                </button>
                <button type="button" onclick="executeSaveEditProduct()" class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                    <span>{{ __('حفظ التعديلات') }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 🛑 Modal: تأكيد إخفاء/إظهار المنتج -->
    <div id="visibility-confirm-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right">
            <div class="w-12 h-12 rounded-2xl bg-amber-500/15 text-amber-600 mx-auto flex items-center justify-center">
                <span class="material-symbols-outlined text-[26px]">visibility_off</span>
            </div>

            <div class="text-center space-y-1.5">
                <h4 id="visibility-modal-title" class="text-sm font-black text-clinic-text">{{ __('تغيير حالة عرض المنتج؟') }}</h4>
                <p id="visibility-modal-desc" class="text-xs text-clinic-muted leading-relaxed">
                    {{ __('هل أنت متأكد من تغيير حالة ظهور هذا المنتج في متجر') }} {{ !empty($data['is_pediatric']) ? __('الأمهات') : __('العيادة') }}{{ __('؟') }}
                </p>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="closeVisibilityModal()" class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    {{ __('تراجع') }}
                </button>
                <button type="button" id="confirm-visibility-btn" onclick="executeToggleVisibility()" class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                    <span>{{ __('تأكيد الإجراء') }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script>
        let currentTargetCard = null;
        let currentToggleBtn = null;

        function openAddProductModal() {
            document.getElementById('new-product-name').value = '';
            document.getElementById('new-product-price').value = '';
            document.getElementById('new-product-stock').value = '';
            const nameEnEl = document.getElementById('new-product-name-en');
            const categoryEnEl = document.getElementById('new-product-cat-en');
            const descriptionEnEl = document.getElementById('new-product-description-en');
            const featuresEnEl = document.getElementById('new-product-features-en');
            if (nameEnEl) nameEnEl.value = '';
            if (categoryEnEl) categoryEnEl.value = '';
            if (descriptionEnEl) descriptionEnEl.value = '';
            if (featuresEnEl) featuresEnEl.value = '';
            document.getElementById('add-product-modal').classList.remove('hidden');
        }

        function closeAddProductModal() {
            document.getElementById('add-product-modal').classList.add('hidden');
        }

        function executeCreateProduct() {
            const name = document.getElementById('new-product-name')?.value.trim();
            const category = document.getElementById('new-product-cat')?.value;
            const price = document.getElementById('new-product-price')?.value.trim();
            const stock = document.getElementById('new-product-stock')?.value.trim();
            const nameEn = document.getElementById('new-product-name-en')?.value.trim();
            const categoryEn = document.getElementById('new-product-cat-en')?.value.trim();
            const descriptionEn = document.getElementById('new-product-description-en')?.value.trim();
            const featuresEn = document.getElementById('new-product-features-en')?.value.trim();
            const btn = document.getElementById('save-new-product-btn');

            if (!name || !price || stock === '') {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('يرجى تعبئة جميع الحقول المطلوبة للمنتج')) }}, 'warning');
                return;
            }

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[16px] animate-spin">refresh</span> جاري الحفظ...')) }};
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/store-products', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    name: name,
                    category: category,
                    price: price,
                    stock: parseInt(stock, 10),
                    ...(nameEn !== undefined ? { name_en: nameEn } : {}),
                    ...(categoryEn !== undefined ? { category_en: categoryEn } : {}),
                    ...(descriptionEn !== undefined ? { description_en: descriptionEn } : {}),
                    ...(featuresEn !== undefined ? { features_en: featuresEn } : {})
                })
            })
            .then(async r => {
                const res = await r.json();
                if (!r.ok || !res.success) throw new Error(res.message || {{ \Illuminate\Support\Js::from(__('فشل حفظ المنتج.')) }});
                return res;
            })
            .then(res => {
                closeAddProductModal();
                if (window.showToast) window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('تمت إضافة المنتج بنجاح')) }}, 'success');
                setTimeout(() => location.reload(), 700);
            })
            .catch(err => {
                if (window.showToast) window.showToast(err.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ المنتج')) }}, 'error');
            })
            .finally(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[16px]">save</span><span>حفظ ونشر</span>')) }};
                }
            });
        }

        function openEditProductModal(btn) {
            currentTargetCard = btn.closest('.product-card-item');
            if (!currentTargetCard) return;

            const name = currentTargetCard.getAttribute('data-name') || '';
            const price = currentTargetCard.getAttribute('data-price') || '';
            const stock = currentTargetCard.getAttribute('data-stock') || '';

            document.getElementById('edit-target-name').textContent = name;
            document.getElementById('edit-product-price').value = price;
            document.getElementById('edit-product-stock').value = stock;

            const nameEnEl = document.getElementById('edit-product-name-en');
            const categoryEnEl = document.getElementById('edit-product-cat-en');
            const descriptionEnEl = document.getElementById('edit-product-description-en');
            const featuresEnEl = document.getElementById('edit-product-features-en');
            if (nameEnEl) nameEnEl.value = currentTargetCard.getAttribute('data-name-en') || '';
            if (categoryEnEl) categoryEnEl.value = currentTargetCard.getAttribute('data-category-en') || '';
            if (descriptionEnEl) descriptionEnEl.value = currentTargetCard.getAttribute('data-description-en') || '';
            if (featuresEnEl) featuresEnEl.value = currentTargetCard.getAttribute('data-features-en') || '';

            document.getElementById('edit-product-modal').classList.remove('hidden');
        }

        function closeEditProductModal() {
            currentTargetCard = null;
            document.getElementById('edit-product-modal').classList.add('hidden');
        }

        function executeSaveEditProduct() {
            if (!currentTargetCard) return;

            const card = currentTargetCard;
            const productId = card.getAttribute('data-id');
            const newPrice = document.getElementById('edit-product-price')?.value.trim();
            const newStock = document.getElementById('edit-product-stock')?.value.trim();
            const nameEn = document.getElementById('edit-product-name-en')?.value.trim();
            const categoryEn = document.getElementById('edit-product-cat-en')?.value.trim();
            const descriptionEn = document.getElementById('edit-product-description-en')?.value.trim();
            const featuresEn = document.getElementById('edit-product-features-en')?.value.trim();

            if (!newPrice || newStock === '') {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('يرجى كتابة السعر والمخزون بشكل صحيح')) }}, 'warning');
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/store-products/' + productId + '/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    price: newPrice,
                    stock: parseInt(newStock, 10),
                    ...(nameEn !== undefined ? { name_en: nameEn } : {}),
                    ...(categoryEn !== undefined ? { category_en: categoryEn } : {}),
                    ...(descriptionEn !== undefined ? { description_en: descriptionEn } : {}),
                    ...(featuresEn !== undefined ? { features_en: featuresEn } : {})
                })
            })
            .then(async r => {
                const res = await r.json();
                if (!r.ok || !res.success) throw new Error(res.message || {{ \Illuminate\Support\Js::from(__('فشل تحديث بيانات المنتج.')) }});
                return res;
            })
            .then(res => {
                const prod = res.product || {};
                const displayPrice = prod.price || newPrice;
                const displayStock = prod.stock ?? newStock;

                card.setAttribute('data-price', displayPrice);
                card.setAttribute('data-stock', displayStock);

                const priceLabel = card.querySelector('.product-price-label');
                if (priceLabel) priceLabel.textContent = displayPrice;

                const stockLabel = card.querySelector('.product-stock-label');
                if (stockLabel) {
                    stockLabel.innerHTML = `${displayStock} ${ {{ \Illuminate\Support\Js::from(__('قطعة')) }} } ` + (parseInt(displayStock, 10) <= 10 ? {{ \Illuminate\Support\Js::from(__('<span class="text-[10px] bg-rose-500/15 text-rose-600 px-2 py-0.5 rounded-md font-bold">مخزون منخفض</span>')) }} : '');
                }

                closeEditProductModal();
                if (window.showToast) window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('تم تحديث بيانات المنتج ومخزونه بنجاح')) }}, 'success');
            })
            .catch(err => {
                if (window.showToast) window.showToast(err.message || {{ \Illuminate\Support\Js::from(__('تعذر تحديث بيانات المنتج')) }}, 'error');
            });
        }

        function confirmToggleVisibility(btn) {
            currentToggleBtn = btn;
            const isCurrentlyHiding = btn.textContent.trim() === {{ \Illuminate\Support\Js::from(__('إخفاء')) }};

            document.getElementById('visibility-modal-title').textContent = isCurrentlyHiding ? {{ \Illuminate\Support\Js::from(__('إخفاء المنتج من المتجر؟')) }} : {{ \Illuminate\Support\Js::from(__('إظهار المنتج في المتجر؟')) }};
            document.getElementById('visibility-modal-desc').textContent = isCurrentlyHiding
                ? {{ \Illuminate\Support\Js::from(__('سيتم إخفاء المنتج ولن يتمكن المرضى من رؤيته أو طلبه مؤقتاً.')) }}
                : ({{ !empty($data['is_pediatric']) ? 'true' : 'false' }} ? {{ \Illuminate\Support\Js::from(__('سيصبح المنتج معروضاً ومتاحاً للطلب الفوري لأولياء الأمور.')) }} : {{ \Illuminate\Support\Js::from(__('سيصبح المنتج معروضاً ومتاحاً للطلب الفوري للمرضى والمراجعين.')) }});

            document.getElementById('visibility-confirm-modal').classList.remove('hidden');
        }

        function closeVisibilityModal() {
            currentToggleBtn = null;
            document.getElementById('visibility-confirm-modal').classList.add('hidden');
        }

        function executeToggleVisibility() {
            if (!currentToggleBtn) return;
            const btn = currentToggleBtn;
            const card = btn.closest('.product-card-item');
            const productId = card ? card.getAttribute('data-id') : null;
            const confirmBtn = document.getElementById('confirm-visibility-btn');

            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[16px] animate-spin">refresh</span> جاري التحديث...')) }};
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/store-products/toggle-visibility', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ id: productId })
            })
            .then(async r => {
                const res = await r.json();
                if (!r.ok || !res.success) throw new Error(res.message || {{ \Illuminate\Support\Js::from(__('فشل تحديث حالة المنتج.')) }});
                return res;
            })
            .then(res => {
                closeVisibilityModal();
                const isNowVisible = res.is_visible;
                const statusLabel = card.querySelector('.visibility-status-label');

                if (isNowVisible) {
                    btn.textContent = {{ \Illuminate\Support\Js::from(__('إخفاء')) }};
                    btn.className = 'visibility-toggle-btn min-h-[36px] text-rose-500 font-bold hover:underline cursor-pointer';
                    if (statusLabel) {
                        statusLabel.textContent = {{ \Illuminate\Support\Js::from(__('معروض بالمتجر')) }};
                        statusLabel.className = 'visibility-status-label text-emerald-600 dark:text-emerald-400 font-bold text-[11px]';
                    }
                } else {
                    btn.textContent = {{ \Illuminate\Support\Js::from(__('إظهار')) }};
                    btn.className = 'visibility-toggle-btn min-h-[36px] text-clinic-primary font-bold hover:underline cursor-pointer';
                    if (statusLabel) {
                        statusLabel.textContent = {{ \Illuminate\Support\Js::from(__('مخفي حالياً')) }};
                        statusLabel.className = 'visibility-status-label text-slate-400 font-bold text-[11px]';
                    }
                }

                if (window.showToast) window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('تم تحديث حالة ظهور المنتج بنجاح')) }}, 'success');
            })
            .catch(err => {
                closeVisibilityModal();
                if (window.showToast) window.showToast(err.message || {{ \Illuminate\Support\Js::from(__('فشل تحديث حالة المنتج')) }}, 'error');
            })
            .finally(() => {
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[16px]">check</span><span>تأكيد الإجراء</span>')) }};
                }
            });
        }

        (function () {
            function initStoreProducts() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabs = root.querySelectorAll('.product-tab-btn');
                const cards = root.querySelectorAll('.product-card-item');
                const noFound = root.querySelector('#no-products-found');
                const summaryText = root.querySelector('#products-visible-summary');

                if (!tabs || tabs.length === 0) return;

                tabs.forEach(tab => {
                    tab.onclick = function () {
                        tabs.forEach(t => {
                            t.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            t.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                        const filter = this.getAttribute('data-filter');
                        let visibleCount = 0;

                        cards.forEach(card => {
                            const category = card.getAttribute('data-category');
                            if (filter === 'all' || category === filter) {
                                card.classList.remove('hidden');
                                visibleCount++;
                            } else {
                                card.classList.add('hidden');
                            }
                        });

                        if (summaryText) {
                            summaryText.innerHTML = {{ \Illuminate\Support\Js::from(__('عرض <strong class="text-clinic-text font-black">')) }} + visibleCount + {{ \Illuminate\Support\Js::from(__('</strong> أصناف')) }};
                        }

                        if (noFound) {
                            if (visibleCount === 0) {
                                noFound.classList.remove('hidden');
                            } else {
                                noFound.classList.add('hidden');
                            }
                        }
                    };
                });

                window.resetProductFilter = function () {
                    if (tabs.length > 0) {
                        tabs[0].click();
                    }
                };
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initStoreProducts);
            } else {
                initStoreProducts();
            }
            document.addEventListener('mobile:navigated', initStoreProducts);
        })();
    </script>
</x-mobile.layout>
