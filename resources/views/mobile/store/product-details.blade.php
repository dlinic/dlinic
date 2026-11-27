<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ __('mobile.store.product.title', ['clinic' => $clinicName]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            :title="__('mobile.store.product.header')" 
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-start">
            
            <!-- صورة المنتج الكبيرة -->
            <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border shadow-xs flex items-center justify-center relative">
                @if (!empty($data['image']))
                    <img src="{{ $data['image'] }}" alt="{{ $data['name'] }}" loading="lazy" onerror="this.onerror=null; this.src='/images/store/medical-supplies.svg';" class="h-48 object-contain" />
                @else
                    <img src="/images/store/medical-supplies.svg" alt="{{ $data['name'] }}" loading="lazy" class="h-48 object-contain" />
                @endif
                <span class="absolute top-3 end-3 bg-clinic-primary-soft text-clinic-primary text-[10px] font-black px-2.5 py-1 rounded-full border border-clinic-primary/20">
                    {{ $data['category'] }}
                </span>
            </div>

            <!-- تفاصيل الاسم والسعر -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-base font-black text-clinic-primary font-mono">{{ $data['price'] }}</span>
                    @if (!empty($data['rating']))
                    <div class="flex items-center gap-1 text-amber-500 text-xs font-black">
                        <span class="material-symbols-outlined text-[16px] fill">star</span>
                        <span>{{ $data['rating'] }}</span>
                        <span class="text-[10px] text-clinic-muted font-normal">{{ __('mobile.store.product.reviews_count', ['count' => $data['reviews_count']]) }}</span>
                    </div>
                    @endif
                </div>

                <h2 class="text-sm font-black text-clinic-text leading-snug">{{ $data['name'] }}</h2>
            </div>

            <!-- توصية الطبيب الخاصة -->
            @if (!empty($data['doctor_recommendation']))
            <div class="bg-clinic-primary-soft border border-clinic-primary/30 rounded-2xl p-3.5 space-y-1 text-xs">
                <div class="flex items-center gap-1.5 text-clinic-primary font-black">
                    <span class="material-symbols-outlined text-[16px]">verified</span>
                    <span>{{ __('mobile.store.product.doctor_recommendation', ['doctor' => $doctorName]) }}</span>
                </div>
                <p class="text-[11px] text-clinic-text leading-relaxed font-medium">
                    {{ $data['doctor_recommendation'] }}
                </p>
            </div>
            @endif

            <!-- المواصفات والمميزات -->
            @if (!empty($data['features']))
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <h5 class="text-xs font-black text-clinic-text">{{ __('mobile.store.product.highlights_title') }}</h5>
                <ul class="space-y-1.5 text-[11px] text-clinic-muted font-medium">
                    @foreach ($data['features'] as $feat)
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[14px] text-emerald-500 shrink-0">check_circle</span>
                            <span>{{ $feat }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- زر إضافة للسلة والشراء -->
            <form action="{{ route('mobile.store.cart.add') }}" method="POST" id="product-detail-cart-form" class="pt-2 flex items-center gap-2">
                @csrf
                <input type="hidden" name="product_id" value="{{ $data['id'] }}">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                <button type="submit" @disabled(empty($data['in_stock'])) class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                    <span class="material-symbols-outlined text-[18px]">shopping_cart</span>
                    <span>{{ __('mobile.store.product.add_to_cart') }}</span>
                </button>
            </form>

            <form action="{{ route('mobile.store.wishlist.toggle') }}" method="POST" class="pt-1">
                @csrf <input type="hidden" name="product_id" value="{{ $data['id'] }}"><input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                <button type="submit" class="w-full rounded-2xl border border-clinic-border bg-clinic-card py-3 text-xs font-black text-rose-600">
                    <span class="material-symbols-outlined align-middle text-[18px]">{{ !empty($data['is_favorite']) ? 'favorite' : 'favorite_border' }}</span>
                    {{ !empty($data['is_favorite']) ? __('mobile.store.product.remove_favorite') : __('mobile.store.product.add_favorite') }}
                </button>
            </form>

            <div class="space-y-2 pt-2">
                <h5 class="text-xs font-black text-clinic-text">{{ __('mobile.store.product.patient_reviews') }}</h5>
                @forelse (($data['reviews'] ?? []) as $review)
                    <div class="rounded-2xl border border-clinic-border bg-clinic-card p-3 text-xs">
                        <p class="font-black text-amber-500">{{ str_repeat('★', (int) $review['rating']) }}</p>
                        @if (!empty($review['comment']))<p class="mt-1 text-clinic-muted">{{ $review['comment'] }}</p>@endif
                    </div>
                @empty
                    <p class="text-[11px] text-clinic-muted">{{ __('mobile.store.product.no_reviews') }}</p>
                @endforelse
            </div>
            @if (!empty($data['can_review']))
                <form action="{{ route('mobile.store.reviews.store') }}" method="POST" class="space-y-2 rounded-2xl border border-clinic-border bg-clinic-card p-3">
                    @csrf <input type="hidden" name="product_id" value="{{ $data['id'] }}"><input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                    <label class="block text-xs font-bold">{{ __('mobile.store.product.your_rating') }} <select name="rating" required class="mt-1 w-full rounded-xl border border-clinic-border bg-clinic-bg p-2"><option value="5">{{ __('mobile.store.product.stars_5') }}</option><option value="4">{{ __('mobile.store.product.stars_4') }}</option><option value="3">{{ __('mobile.store.product.stars_3') }}</option><option value="2">{{ __('mobile.store.product.stars_2') }}</option><option value="1">{{ __('mobile.store.product.stars_1') }}</option></select></label>
                    <textarea name="comment" maxlength="1000" class="w-full rounded-xl border border-clinic-border bg-clinic-bg p-2 text-xs" placeholder="{{ __('mobile.store.product.review_placeholder') }}"></textarea>
                    <button class="w-full rounded-xl bg-clinic-primary py-2.5 text-xs font-black text-white">{{ __('mobile.store.product.save_review_btn') }}</button>
                </form>
            @endif

        </div>
    </div>

    <script>
        (function () {
            const PRODUCT_I18N = {
                adding: @json(__('mobile.store.product.adding')),
                addedCheck: @json(__('mobile.store.product.added_check')),
                addToCart: @json(__('mobile.store.product.add_to_cart')),
                addedSuccess: @json(__('mobile.store.added_to_cart_success')),
                addFailed: @json(__('mobile.store.add_to_cart_failed')),
                networkError: @json(__('mobile.store.add_to_cart_network_error')),
            };

            function initProductDetails() {
                const form = document.getElementById('product-detail-cart-form');
                if (!form || form.__bound) return;
                form.__bound = true;

                function getDetailsHeaders() {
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

                form.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const btn = form.querySelector('button[type="submit"]');
                    const btnText = btn?.querySelector('span:last-child');
                    if (btn) btn.disabled = true;
                    if (btnText) btnText.textContent = PRODUCT_I18N.adding;

                    const productId = parseInt(form.querySelector('[name="product_id"]')?.value, 10);
                    const quantity = parseInt(form.querySelector('[name="quantity"]')?.value || '1', 10);
                    const clinicIdVal = form.querySelector('[name="clinic_id"]')?.value;

                    const payload = {
                        product_id: productId,
                        quantity: quantity,
                        clinic_id: clinicIdVal ? parseInt(clinicIdVal, 10) : undefined,
                        _token: form.querySelector('[name="_token"]')?.value || '{{ csrf_token() }}'
                    };

                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: getDetailsHeaders(),
                            credentials: 'same-origin',
                            body: JSON.stringify(payload)
                        });
                        const json = await res.json().catch(() => ({}));

                        if (res.ok && json.success) {
                            if (typeof json.cart_count !== 'undefined') {
                                window.dispatchEvent(new CustomEvent('cart:updated', { detail: { count: json.cart_count } }));
                            }
                            if (window.showToast) {
                                window.showToast(json.message || PRODUCT_I18N.addedSuccess, 'success');
                            }
                            if (btnText) btnText.textContent = PRODUCT_I18N.addedCheck;
                            if (btn) {
                                btn.classList.add('bg-emerald-600');
                                setTimeout(() => {
                                    btn.classList.remove('bg-emerald-600');
                                    if (btnText) btnText.textContent = PRODUCT_I18N.addToCart;
                                    btn.disabled = false;
                                }, 1200);
                            }
                        } else {
                            let errorMsg = json.message || PRODUCT_I18N.addFailed;
                            if (json.errors && typeof json.errors === 'object') {
                                const firstKey = Object.keys(json.errors)[0];
                                if (firstKey && json.errors[firstKey] && json.errors[firstKey][0]) {
                                    errorMsg = json.errors[firstKey][0];
                                }
                            }
                            if (window.showToast) {
                                window.showToast(errorMsg, 'error');
                            }
                            if (btnText) btnText.textContent = PRODUCT_I18N.addToCart;
                            if (btn) btn.disabled = false;
                        }
                    } catch (err) {
                        console.error('Detail add to cart error:', err);
                        if (window.showToast) {
                            window.showToast(PRODUCT_I18N.networkError, 'error');
                        }
                        if (btnText) btnText.textContent = PRODUCT_I18N.addToCart;
                        if (btn) btn.disabled = false;
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initProductDetails);
            } else {
                initProductDetails();
            }
            document.addEventListener('mobile:navigated', initProductDetails);
        })();
    </script>
</x-mobile.layout>
