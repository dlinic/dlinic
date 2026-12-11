<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('إدارة طلبات المتجر والشحن | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 Top Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/doctor-admin/dashboard" 
            :title="__('طلبات المتجر والمستلزمات')" 
            :subtitle="__('متابعة طلبات المرضى وتحديث حالات الشحن والتسليم')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Quick Navigation Switcher between Orders & Products -->
        <div class="px-4 pt-3 pb-2 flex items-center justify-between gap-2 border-b border-clinic-border/60 bg-clinic-card/70 backdrop-blur-md z-30">
            <div class="flex items-center gap-1.5 p-1 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60 w-full">
                <a href="{{ route('mobile.doctor-admin.store-orders') }}" 
                   class="flex-1 py-2 px-3 text-center text-xs font-black rounded-xl bg-clinic-primary text-white shadow-xs transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">local_shipping</span>
                    <span>{{ __('طلبات الشحن (') }}{{ count($data['orders'] ?? []) }})</span>
                </a>
                <a href="{{ route('mobile.doctor-admin.store-products') }}" 
                   class="flex-1 py-2 px-3 text-center text-xs font-bold rounded-xl text-clinic-muted hover:text-clinic-text transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">inventory_2</span>
                    <span>{{ __('المنتجات والمخزون') }}</span>
                </a>
            </div>
        </div>

        <!-- 🔹 Status Filter Tabs -->
        @php
            $orders = $data['orders'] ?? [];
            $pendingCount = count(array_filter($orders, fn ($o) => in_array($o['status_key'] ?? '', ['pending', 'confirmed'], true)));
            $preparingCount = count(array_filter($orders, fn ($o) => ($o['status_key'] ?? '') === 'preparing'));
            $shippingCount = count(array_filter($orders, fn ($o) => ($o['status_key'] ?? '') === 'shipping'));
            $deliveredCount = count(array_filter($orders, fn ($o) => ($o['status_key'] ?? '') === 'delivered'));
            $cancelledCount = count(array_filter($orders, fn ($o) => ($o['status_key'] ?? '') === 'cancelled'));
        @endphp
        <div class="px-4 pt-2.5 pb-2 flex items-center gap-2 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-20 shrink-0 text-start" id="order-status-tabs">
            <button type="button" data-status-filter="all" class="order-tab-btn min-h-[34px] text-xs font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-primary text-white shadow-xs cursor-pointer transition-all">
                {{ __('الكل (') }}{{ count($orders) }})
            </button>
            <button type="button" data-status-filter="pending" class="order-tab-btn min-h-[34px] text-xs font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                {{ __('جديد بانتظار التأكيد (') }}{{ $pendingCount }})
            </button>
            <button type="button" data-status-filter="preparing" class="order-tab-btn min-h-[34px] text-xs font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                {{ __('قيد التجهيز (') }}{{ $preparingCount }})
            </button>
            <button type="button" data-status-filter="shipping" class="order-tab-btn min-h-[34px] text-xs font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                {{ __('خرج للشحن (') }}{{ $shippingCount }})
            </button>
            <button type="button" data-status-filter="delivered" class="order-tab-btn min-h-[34px] text-xs font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                {{ __('تم التسليم (') }}{{ $deliveredCount }})
            </button>
            <button type="button" data-status-filter="cancelled" class="order-tab-btn min-h-[34px] text-xs font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                {{ __('ملغي (') }}{{ $cancelledCount }})
            </button>
        </div>

        <!-- 🔹 Main Orders Container -->
        <div class="p-4 space-y-3.5 pb-28 text-start">
            
            <div class="flex items-center justify-between px-1 text-xs text-clinic-muted font-bold">
                <span id="orders-visible-summary">{{ __('عرض') }} <strong class="text-clinic-text font-black">{{ count($orders) }})</strong> {{ __('طلبات') }}</span>
                @if ($pendingCount > 0)
                    <span class="text-amber-600 dark:text-amber-400 flex items-center gap-1 font-bold">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <span>{{ $pendingCount }} {{ __('طلبات بحاجة للمراجعة') }}</span>
                    </span>
                @endif
            </div>

            <!-- Orders Cards List -->
            <div class="space-y-3.5" id="orders-cards-container">
                @forelse ($orders as $order)
                    @php
                        $statusKey = $order['status_key'] ?? 'pending';
                        $statusBadgeClass = match($statusKey) {
                            'confirmed' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                            'preparing' => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/20',
                            'shipping' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
                            'delivered' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                            'cancelled' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                            default => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                        };
                        $statusLabel = match($statusKey) {
                            'confirmed' => __('تم التأكيد'),
                            'preparing' => __('قيد التجهيز'),
                            'shipping' => __('خرج للشحن'),
                            'delivered' => __('تم التسليم بنجاح'),
                            'cancelled' => __('طلب ملغي'),
                            default => __('بانتظار التأكيد'),
                        };
                    @endphp
                    <div class="order-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3 hover:border-clinic-primary/40 transition-all text-start"
                         data-status="{{ $statusKey }}"
                         data-order-id="{{ $order['id'] }}">

                        <!-- رأس بطاقة الطلب -->
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                    </span>
                                    <div>
                                        <h4 class="text-xs sm:text-sm font-black font-mono text-clinic-text tracking-wide">{{ $order['id'] }}</h4>
                                        <p class="text-[10px] text-clinic-muted font-bold">{{ $order['date'] ?? __('مؤخراً') }}</p>
                                    </div>
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1.5 text-[10px] font-black px-2.5 py-1 rounded-xl border {{ $statusBadgeClass }} shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full {{ in_array($statusKey, ['pending', 'preparing', 'shipping']) ? 'animate-pulse' : '' }} bg-current"></span>
                                <span>{{ $statusLabel }}</span>
                            </span>
                        </div>

                        <!-- بيانات العميل والتواصل -->
                        <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/50 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-clinic-muted font-bold flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[15px] text-clinic-primary">person</span>
                                    <span>{{ __('العميل:') }}</span>
                                </span>
                                <strong class="text-clinic-text font-black truncate">{{ $order['customer'] }}</strong>
                            </div>

                            @if (!empty($order['phone']))
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-clinic-muted font-bold flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[15px] text-clinic-primary">call</span>
                                        <span>{{ __('الهاتف:') }}</span>
                                    </span>
                                    <a href="tel:{{ $order['phone'] }}" class="font-mono font-bold text-clinic-primary hover:underline" dir="ltr">{{ $order['phone'] }}</a>
                                </div>
                            @endif

                            <div class="flex items-start justify-between gap-2 pt-1 border-t border-clinic-border/40">
                                <span class="text-clinic-muted font-bold flex items-center gap-1 shrink-0">
                                    <span class="material-symbols-outlined text-[15px] text-clinic-primary">location_on</span>
                                    <span>{{ __('العنوان:') }}</span>
                                </span>
                                <p class="text-clinic-text font-medium text-left line-clamp-2 leading-relaxed" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">{{ $order['address'] }}</p>
                            </div>
                        </div>

                        <!-- أصناف الطلب والإجمالي -->
                        <div class="bg-clinic-bg-subtle/40 rounded-2xl p-3 border border-clinic-border/30 space-y-1.5 text-xs">
                            <span class="text-[10.5px] font-black text-clinic-muted block">{{ __('الأصناف المشتراة:') }}</span>
                            <p class="text-xs font-bold text-clinic-text leading-relaxed">{{ $order['items'] }}</p>
                            <div class="flex items-center justify-between pt-1 border-t border-clinic-border/30">
                                <span class="text-[11px] font-bold text-clinic-muted">{{ __('إجمالي الفاتورة:') }}</span>
                                <strong class="text-xs sm:text-sm font-black font-mono text-clinic-primary">{{ $order['total'] }}</strong>
                            </div>
                        </div>

                        <!-- أزرار تحديث حالة الطلب وفق دورة الحياة -->
                        <div class="pt-1 flex items-center gap-2">
                            @if ($statusKey === 'pending')
                                <button type="button" 
                                        onclick="updateOrderStatus('{{ $order['id'] }}', 'confirmed')" 
                                        class="flex-1 py-2 px-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white text-xs font-black shadow-2xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                    <span>{{ __('تأكيد الطلب') }}</span>
                                </button>
                                <button type="button" 
                                        onclick="updateOrderStatus('{{ $order['id'] }}', 'cancelled')" 
                                        class="py-2 px-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/25 active:scale-95 text-xs font-bold transition-all flex items-center justify-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                                    <span>{{ __('إلغاء') }}</span>
                                </button>
                            @elseif ($statusKey === 'confirmed')
                                <button type="button" 
                                        onclick="updateOrderStatus('{{ $order['id'] }}', 'preparing')" 
                                        class="flex-1 py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs font-black shadow-2xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">inventory</span>
                                    <span>{{ __('بدء التجهيز') }}</span>
                                </button>
                                <button type="button" 
                                        onclick="updateOrderStatus('{{ $order['id'] }}', 'cancelled')" 
                                        class="py-2 px-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/25 active:scale-95 text-xs font-bold transition-all flex items-center justify-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                                    <span>{{ __('إلغاء') }}</span>
                                </button>
                            @elseif ($statusKey === 'preparing')
                                <button type="button" 
                                        onclick="updateOrderStatus('{{ $order['id'] }}', 'shipping')" 
                                        class="flex-1 py-2 px-3 rounded-xl bg-purple-600 hover:bg-purple-700 active:scale-95 text-white text-xs font-black shadow-2xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">local_shipping</span>
                                    <span>{{ __('تسليم للشحن') }}</span>
                                </button>
                                <button type="button" 
                                        onclick="updateOrderStatus('{{ $order['id'] }}', 'cancelled')" 
                                        class="py-2 px-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/25 active:scale-95 text-xs font-bold transition-all flex items-center justify-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                                    <span>{{ __('إلغاء') }}</span>
                                </button>
                            @elseif ($statusKey === 'shipping')
                                <button type="button" 
                                        onclick="updateOrderStatus('{{ $order['id'] }}', 'delivered')" 
                                        class="w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-xs font-black shadow-2xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[17px]">task_alt</span>
                                    <span>{{ __('تأكيد التسليم للمريض وتحصيل المبلغ') }}</span>
                                </button>
                            @else
                                <div class="w-full py-1.5 px-3 rounded-xl bg-clinic-bg-subtle/80 border border-clinic-border/50 text-center text-[10.5px] font-bold text-clinic-muted">
                                    <span>{{ __('هذا الطلب في حالة نهائية (') }}{{ $statusLabel }}{{ __(') ولا يمكن تعديله.') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-6 border border-dashed border-clinic-border text-center space-y-3 py-10">
                        <div class="w-14 h-14 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center mx-auto border border-clinic-primary/20 shadow-xs">
                            <span class="material-symbols-outlined text-[28px]">shopping_bag</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-black text-clinic-text">{{ __('لا توجد طلبات واردة في المتجر حالياً') }}</h4>
                            <p class="text-xs text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                {{ __('ستظهر هنا كافة طلبات المرضى الجديدة للمستلزمات الطبية والأجهزة بمجرد اعتمادها من المتجر.') }}
                            </p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- 🔹 JavaScript تفاعل الطلبات وتغيير الحالات -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabButtons = document.querySelectorAll('.order-tab-btn');
        const orderCards = document.querySelectorAll('.order-card-item');
        const summaryText = document.getElementById('orders-visible-summary');

        tabButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                const targetFilter = this.getAttribute('data-status-filter');

                tabButtons.forEach(b => {
                    b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                    b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted');
                });
                this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted');
                this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');

                let visibleCount = 0;
                orderCards.forEach(card => {
                    const cardStatus = card.getAttribute('data-status');
                    if (targetFilter === 'all' || cardStatus === targetFilter || (targetFilter === 'pending' && cardStatus === 'confirmed')) {
                        card.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });

                if (summaryText) {
                    summaryText.innerHTML = `${ {{ \Illuminate\Support\Js::from(__('عرض')) }} } <strong class="text-clinic-text font-black">${visibleCount}</strong> ${ {{ \Illuminate\Support\Js::from(__('طلبات')) }} }`;
                }
            });
        });

        window.updateOrderStatus = async function (orderId, newStatus) {
            const confirmMsg = newStatus === 'cancelled' 
                ? {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من إلغاء هذا الطلب وإعادة أصنافه إلى مخزون المتجر؟')) }}
                : {{ \Illuminate\Support\Js::from(__('هل تريد تحديث حالة الطلب الآن؟')) }};

            if (!await window.appConfirm(confirmMsg, { danger: newStatus === 'cancelled' })) return;

            try {
                const response = await fetch(`/mobile/doctor-admin/store-orders/${encodeURIComponent(orderId)}/status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ status: newStatus })
                });

                const result = await response.json();
                if (response.ok && result.success) {
                    await window.appAlert(result.message || {{ \Illuminate\Support\Js::from(__('تم تحديث حالة الطلب بنجاح.')) }});
                    window.location.reload();
                } else {
                    window.appAlert(result.message || {{ \Illuminate\Support\Js::from(__('تعذر تحديث حالة الطلب. تحقق من صحة الانتقال وحاول مرة أخرى.')) }});
                }
            } catch (err) {
                window.appAlert({{ \Illuminate\Support\Js::from(__('حدث خطأ في الاتصال. يرجى إعادة المحاولة.')) }});
            }
        };
    });
    </script>
</x-mobile.layout>
