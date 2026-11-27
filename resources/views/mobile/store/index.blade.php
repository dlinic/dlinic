<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ __('mobile.store.page_title', ['clinic' => $clinicName]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Standard Unified Mobile Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/home" 
            :title="__('mobile.store.header_title', ['clinic' => $clinicName])" 
            :subtitle="__('mobile.store.header_subtitle')"
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 شريط الوصول السريع لأقسام المتجر -->
        <div class="px-4 py-2 bg-clinic-card/70 border-b border-clinic-border/60 flex items-center justify-between gap-2 text-start shrink-0">
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar">
                <a href="{{ route('mobile.store.orders-history', array_filter(['clinic_id' => $clinic?->id])) }}" class="flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text text-[10.5px] font-bold shrink-0 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-[15px] text-blue-500">receipt_long</span>
                    <span>{{ __('mobile.store.orders_history_btn') }}</span>
                </a>
                <a href="{{ route('mobile.store.wishlist-reviews', array_filter(['clinic_id' => $clinic?->id])) }}" class="flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text text-[10.5px] font-bold shrink-0 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-[15px] text-rose-500">favorite</span>
                    <span>{{ __('mobile.store.wishlist_btn') }}</span>
                </a>
            </div>

            <!-- زر السلة التفاعلي السريع -->
            <a href="{{ route('mobile.store.cart', array_filter(['clinic_id' => $clinic?->id])) }}" class="relative px-3 py-1.5 rounded-xl bg-clinic-primary text-white flex items-center gap-1.5 text-[11px] font-black shrink-0 shadow-xs hover:bg-clinic-primary-hover transition-all active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">shopping_bag</span>
                <span>{{ __('mobile.store.cart_btn') }}</span>
                <span id="cartBadgeCounter" class="px-1.5 py-0.2 rounded-full bg-white text-clinic-primary text-[10px] font-black font-mono leading-tight transition-transform">{{ $data['cart_count'] }}</span>
            </a>
        </div>

        <!-- 🔹 الفئات والبحث -->
        <div class="p-4 pb-2 space-y-2.5 flex-shrink-0 bg-clinic-bg text-start">
            @if (!empty($data['products']))
            <div class="relative">
                <input type="text" id="store-search-input" placeholder="{{ __('mobile.store.search_placeholder') }}" class="w-full bg-clinic-card border border-clinic-border rounded-xl py-2 ps-9 pe-3 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary transition-all text-start" />
                <span class="material-symbols-outlined absolute start-3 top-2.5 text-[16px] text-clinic-muted">search</span>
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold" id="store-categories-bar">
                @foreach ($data['categories'] as $index => $cat)
                    <button type="button" data-category="{{ $cat }}" class="store-cat-btn px-3 py-1.5 rounded-xl {{ $index === 0 ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-text' }} text-[11px] shrink-0 transition-all cursor-pointer">
                        {{ $cat }}
                    </button>
                @endforeach
            </div>
            @endif
        </div>

        <!-- 🔹 شبكة المنتجات (Product Grid) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-start">
            
            <div class="grid grid-cols-2 gap-3" id="store-products-grid">
                @foreach ($data['products'] as $product)
                    <div class="store-product-item bg-clinic-card rounded-3xl border border-clinic-border overflow-hidden shadow-2xs flex flex-col justify-between transition-all hover:border-clinic-primary/40 group"
                         data-category="{{ $product['category'] }}"
                         data-name="{{ strtolower($product['name']) }}">
                        
                        <!-- صورة المنتج وشارة التوصية -->
                        <div class="relative h-32 bg-slate-50 dark:bg-slate-800/60 flex items-center justify-center p-3">
                            @if (!empty($product['image']))
                                <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" loading="lazy" onerror="this.onerror=null; this.src='/images/store/medical-supplies.svg';" class="h-full w-full object-contain group-hover:scale-105 transition-transform" />
                            @else
                                <img src="/images/store/medical-supplies.svg" alt="{{ $product['name'] }}" loading="lazy" class="h-full w-full object-contain group-hover:scale-105 transition-transform" />
                            @endif
                        </div>

                        <!-- تفاصيل المنتج -->
                        <div class="p-3 space-y-2 flex-1 flex flex-col justify-between">
                            <div class="space-y-1">
                                <span class="text-[9px] text-clinic-muted font-bold block">{{ $product['category'] }}</span>
                                <a href="{{ route('mobile.store.product-details', ['id' => $product['id'], 'clinic_id' => $clinic?->id]) }}" class="text-xs font-black text-clinic-text hover:text-clinic-primary transition-colors line-clamp-2 leading-tight">
                                    {{ $product['name'] }}
                                </a>
                            </div>

                            <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between">
                                <div>
                                    <span class="text-xs font-black text-clinic-primary font-mono block">{{ $product['price'] }}</span>
                                    @if (!empty($product['original_price']))
                                        <span class="text-[9px] text-clinic-muted font-mono line-through block">{{ $product['original_price'] }}</span>
                                    @endif
                                </div>

                                <form action="{{ route('mobile.store.cart.add') }}" method="POST" class="add-to-cart-form">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                                    <button type="submit" aria-label="{{ __('mobile.store.add_to_cart_aria', ['name' => $product['name']]) }}" @disabled(empty($product['in_stock'])) class="w-8 h-8 rounded-xl bg-clinic-primary text-white flex items-center justify-center shadow-xs hover:bg-clinic-primary-hover transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                        <span class="material-symbols-outlined text-[16px]">add_shopping_cart</span>
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                @endforeach
            </div>

            @if (empty($data['products']))
                <div class="rounded-3xl border border-dashed border-clinic-border bg-clinic-card p-8 text-center space-y-2">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">storefront</span>
                    <h3 class="text-sm font-black text-clinic-text">{{ __('mobile.store.empty_store_title') }}</h3>
                    <p class="text-xs text-clinic-muted">{{ __('mobile.store.empty_store_desc') }}</p>
                </div>
            @endif

            <!-- حالة عدم وجود نتائج -->
            <div id="no-store-products" class="hidden text-center py-10 space-y-2.5 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">search_off</span>
                </div>
                <h4 class="font-extrabold text-xs text-clinic-text">{{ __('mobile.store.no_results_title') }}</h4>
                <p class="text-[10px] text-clinic-muted">{{ __('mobile.store.no_results_desc') }}</p>
                <button type="button" onclick="resetStoreFilter()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl">
                    {{ __('mobile.store.show_all_btn') }}
                </button>
            </div>

        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script>
        (function () {
            const STORE_I18N = {
                filterAll: @json(__('mobile.store.filter_all')),
                addedSuccess: @json(__('mobile.store.added_to_cart_success')),
                addFailed: @json(__('mobile.store.add_to_cart_failed')),
                networkError: @json(__('mobile.store.add_to_cart_network_error')),
            };

            function initStoreIndex() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabs = root.querySelectorAll('.store-cat-btn');
                const products = root.querySelectorAll('.store-product-item');
                const searchInput = root.querySelector('#store-search-input');
                const noFound = root.querySelector('#no-store-products');

                if (!tabs.length && !products.length) return;

                let currentCat = STORE_I18N.filterAll;

                function filterStoreProducts() {
                    const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
                    let visibleCount = 0;

                    products.forEach(prod => {
                        const cat = prod.getAttribute('data-category');
                        const name = prod.getAttribute('data-name');

                        const isAll = currentCat === STORE_I18N.filterAll || currentCat.startsWith(STORE_I18N.filterAll) || currentCat === 'الكل' || currentCat.startsWith('الكل') || currentCat === 'All' || currentCat.startsWith('All');
                        const matchesCat = (isAll || cat === currentCat);
                        const matchesQuery = (query === '' || name.includes(query) || cat.toLowerCase().includes(query));

                        if (matchesCat && matchesQuery) {
                            prod.classList.remove('hidden');
                            visibleCount++;
                        } else {
                            prod.classList.add('hidden');
                        }
                    });

                    if (noFound) {
                        if (visibleCount === 0) {
                            noFound.classList.remove('hidden');
                        } else {
                            noFound.classList.add('hidden');
                        }
                    }
                }

                tabs.forEach(tab => {
                    tab.onclick = function () {
                        tabs.forEach(t => {
                            t.className = 'store-cat-btn px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-text text-[11px] shrink-0 transition-all cursor-pointer';
                        });
                        this.className = 'store-cat-btn px-3 py-1.5 rounded-xl bg-clinic-primary text-white shadow-xs text-[11px] shrink-0 transition-all cursor-pointer';

                        currentCat = this.getAttribute('data-category') || STORE_I18N.filterAll;
                        filterStoreProducts();
                    };
                });

                if (searchInput) {
                    searchInput.oninput = filterStoreProducts;
                }

                window.resetStoreFilter = function () {
                    if (searchInput) searchInput.value = '';
                    if (tabs.length > 0) {
                        tabs[0].click();
                    }
                };

                // مزامنة عداد السلة اللحظي بدون إعادة تحميل الصفحة
                if (!window.__cartUpdatedListenerBound) {
                    window.__cartUpdatedListenerBound = true;
                    window.addEventListener('cart:updated', function (e) {
                        const badge = document.getElementById('cartBadgeCounter');
                        if (badge && e.detail && typeof e.detail.count !== 'undefined') {
                            badge.textContent = e.detail.count;
                            badge.classList.add('scale-125');
                            setTimeout(() => badge.classList.remove('scale-125'), 250);
                        }
                    });
                }

                function getStoreHeaders() {
                    const authToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                    const clinicId = '{{ $clinic?->id ?? "" }}' || localStorage.getItem('myclinic_clinic_id') || '';
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                    const headers = {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken
                    };
                    if (authToken) headers['Authorization'] = `Bearer ${authToken}`;
                    if (clinicId && /^[1-9][0-9]*$/.test(String(clinicId))) headers['X-Clinic-ID'] = String(clinicId);
                    return headers;
                }

                document.querySelectorAll('.add-to-cart-form').forEach(form => {
                    if (form.__bound) return;
                    form.__bound = true;
                    form.addEventListener('submit', async function (e) {
                        e.preventDefault();
                        const btn = form.querySelector('button[type="submit"]');
                        if (btn) btn.disabled = true;

                        const productId = parseInt(form.querySelector('[name="product_id"]')?.value, 10);
                        const quantity = parseInt(form.querySelector('[name="quantity"]')?.value || '1', 10);
                        const clinicIdVal = form.querySelector('[name="clinic_id"]')?.value;

                        const payload = {
                            product_id: productId,
                            quantity: quantity,
                            clinic_id: clinicIdVal ? parseInt(clinicIdVal, 10) : undefined,
                            _token: form.querySelector('[name="_token"]')?.value || '{{ csrf_token() }}'
                        };
                        const cartBadge = document.getElementById('cartBadgeCounter');
                        const previousCartCount = cartBadge ? (parseInt(cartBadge.textContent.trim(), 10) || 0) : null;
                        const updateCartBadge = count => {
                            if (cartBadge) cartBadge.textContent = String(count);
                            window.dispatchEvent(new CustomEvent('cart:updated', { detail: { count } }));
                        };
                        if (previousCartCount !== null) {
                            updateCartBadge(Math.min(20, previousCartCount + quantity));
                        }

                        try {
                            const res = await fetch(form.action, {
                                method: 'POST',
                                headers: getStoreHeaders(),
                                credentials: 'same-origin',
                                body: JSON.stringify(payload)
                            });
                            const json = await res.json().catch(() => ({}));

                            if (res.ok && json.success) {
                                if (typeof json.cart_count !== 'undefined') {
                                    updateCartBadge(json.cart_count);
                                } else if (previousCartCount !== null) {
                                    updateCartBadge(Math.min(20, previousCartCount + quantity));
                                }
                                if (window.showToast) {
                                    window.showToast(json.message || STORE_I18N.addedSuccess, 'success');
                                }
                                if (btn) {
                                    const origHtml = btn.innerHTML;
                                    btn.innerHTML = '<span class="material-symbols-outlined text-[16px] text-white">check</span>';
                                    btn.classList.add('bg-emerald-600');
                                    setTimeout(() => {
                                        btn.innerHTML = origHtml;
                                        btn.classList.remove('bg-emerald-600');
                                        btn.disabled = false;
                                    }, 900);
                                }
                            } else {
                                if (previousCartCount !== null) updateCartBadge(previousCartCount);
                                let errorMsg = json.message || STORE_I18N.addFailed;
                                if (json.errors && typeof json.errors === 'object') {
                                    const firstKey = Object.keys(json.errors)[0];
                                    if (firstKey && json.errors[firstKey] && json.errors[firstKey][0]) {
                                        errorMsg = json.errors[firstKey][0];
                                    }
                                }
                                if (window.showToast) {
                                    window.showToast(errorMsg, 'error');
                                }
                                if (btn) btn.disabled = false;
                            }
                        } catch (err) {
                            if (previousCartCount !== null) updateCartBadge(previousCartCount);
                            console.error('Add to cart error:', err);
                            if (window.showToast) {
                                window.showToast(STORE_I18N.networkError, 'error');
                            }
                            if (btn) btn.disabled = false;
                        }
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initStoreIndex);
            } else {
                initStoreIndex();
            }
            document.addEventListener('mobile:navigated', initStoreIndex);
        })();
    </script>
</x-mobile.layout>
