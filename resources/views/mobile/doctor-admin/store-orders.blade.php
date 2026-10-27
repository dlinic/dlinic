<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>إدارة طلبات وشحن المتجر | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="طلبات وتوصيل المتجر" subtitle="متابعة مراحل شحن المستلزمات والأدوية" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Interactive Status Tabs Bar -->
        @php
            $ordersCol = collect($data['orders'] ?? []);
            $preparingCount = $ordersCol->where('status_key', 'preparing')->count();
            $shippingCount = $ordersCol->where('status_key', 'shipping')->count();
            $deliveredCount = $ordersCol->where('status_key', 'delivered')->count();
        @endphp
        <div class="px-4 pt-3 pb-2 flex items-center gap-2 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right" id="order-status-tabs">
            <button type="button" data-filter="all" class="order-tab-btn min-h-[36px] text-xs font-bold px-3.5 py-1.5 rounded-xl whitespace-nowrap bg-clinic-primary text-white shadow-xs cursor-pointer transition-all">
                الكل (<span class="font-mono" id="count-all">{{ count($data['orders']) }}</span>)
            </button>
            <button type="button" data-filter="preparing" class="order-tab-btn min-h-[36px] text-xs font-bold px-3.5 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                قيد التجهيز ({{ $preparingCount }})
            </button>
            <button type="button" data-filter="shipping" class="order-tab-btn min-h-[36px] text-xs font-bold px-3.5 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                خرج للشحن ({{ $shippingCount }})
            </button>
            <button type="button" data-filter="delivered" class="order-tab-btn min-h-[36px] text-xs font-bold px-3.5 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer transition-all">
                تم التسليم ({{ $deliveredCount }})
            </button>
        </div>

        <!-- 🔹 Main Orders Content (No nested scroll) -->
        <div class="p-4 space-y-4 pb-28 text-right">

            <div class="flex items-center justify-between px-1 text-xs text-clinic-muted font-bold">
                <span id="orders-visible-summary">عرض <strong class="text-clinic-text font-black">{{ count($data['orders']) }}</strong> شحنات</span>
                <span class="text-clinic-primary font-bold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">local_shipping</span>
                    <span>خدمة توصيل العيادة السريعة</span>
                </span>
            </div>

            <!-- بطاقات الطلبات -->
            <div class="space-y-3" id="orders-cards-container">
                @foreach ($data['orders'] as $ord)
                    @php
                        $statusKey = $ord['status_key'] ?? 'preparing';
                        $phone = $ord['phone'] ?? '01012345678';
                    @endphp
                    <div class="order-card-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right"
                         data-status="{{ $statusKey }}"
                         data-id="{{ $ord['id'] }}"
                         data-customer="{{ $ord['customer'] }}"
                         data-phone="{{ $phone }}">
                        <!-- رأس الطلب -->
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl border border-clinic-primary/20">
                                    {{ $ord['id'] }}
                                </span>
                                <span class="text-[11px] text-clinic-muted font-bold">طلب فوري</span>
                            </div>

                            <span class="status-pill text-xs font-black px-3 py-1 rounded-full
                                @if($statusKey === 'shipping') bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20
                                @elseif($statusKey === 'preparing') bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20
                                @elseif($statusKey === 'cancelled') bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20
                                @else bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 @endif">
                                {{ $ord['status'] }}
                            </span>
                        </div>

                        <!-- بيانات العميل والعنوان -->
                        <div class="space-y-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <h5 class="font-black text-clinic-text text-sm">العميل: {{ $ord['customer'] }}</h5>
                                <span class="text-xs font-mono font-black text-clinic-text bg-clinic-bg-subtle px-2.5 py-1 rounded-lg">{{ $ord['total'] }}</span>
                            </div>
                            <p class="text-[11px] text-clinic-muted font-medium flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">location_on</span>
                                <span>{{ $ord['address'] }}</span>
                            </p>
                        </div>

                        <!-- محتويات الطلب -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/40 text-xs space-y-1">
                            <span class="text-[11px] text-clinic-muted font-bold block">محتويات الشحنة:</span>
                            <strong class="text-clinic-text font-black block leading-relaxed">{{ $ord['items'] }}</strong>
                        </div>

                        <!-- أزرار الإجراءات والتوصيل -->
                        <div class="pt-2 flex items-center justify-between border-t border-clinic-border/50 text-xs">
                            <div class="order-action-container">
                                @if($statusKey !== 'delivered' && $statusKey !== 'cancelled')
                                    <button type="button" onclick="openStatusChangeModal('{{ $ord['id'] }}', '{{ $statusKey }}', '{{ $ord['customer'] }}')" class="min-h-[36px] bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black px-3.5 py-1.5 rounded-xl transition-all shadow-xs flex items-center gap-1.5 cursor-pointer">
                                        <span class="material-symbols-outlined text-[16px]">local_shipping</span>
                                        <span>تحديث مرحلة الشحنة</span>
                                    </button>
                                @elseif($statusKey === 'delivered')
                                    <span class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                        <span>تم تسليم الشحنة للعميل</span>
                                    </span>
                                @else
                                    <span class="text-xs font-extrabold text-rose-500 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[18px]">cancel</span>
                                        <span>تم إلغاء الشحنة</span>
                                    </span>
                                @endif
                            </div>

                            <a href="tel:{{ $phone }}" aria-label="اتصال هاتفي بالعميل" class="min-h-[36px] text-clinic-text hover:text-clinic-primary font-bold flex items-center gap-1.5 cursor-pointer bg-clinic-bg-subtle px-3 py-1.5 rounded-xl border border-clinic-border/60 transition-colors">
                                <span class="material-symbols-outlined text-[16px] text-clinic-primary">call</span>
                                <span>اتصال بالعميل</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- حالة عدم وجود نتائج عند الفلترة -->
            <div id="no-orders-found" class="hidden text-center py-10 space-y-3 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[26px]">inventory_2</span>
                </div>
                <h4 class="font-extrabold text-xs text-clinic-text">لا توجد طلبات في هذا القسم حالياً</h4>
                <p class="text-[11px] text-clinic-muted">اختر قسماً آخر أو اضغط "الكل" لعرض جميع الشحنات.</p>
                <button type="button" onclick="resetOrderFilter()" class="min-h-[36px] text-xs font-bold text-clinic-primary bg-clinic-primary-soft px-4 py-1.5 rounded-xl cursor-pointer">
                    عرض جميع الطلبات
                </button>
            </div>

        </div>
    </div>

    <!-- 📦 Modal: تحديث مرحلة شحن الطلب -->
    <div id="order-status-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right">
            <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                <div>
                    <h4 class="text-sm font-black text-clinic-text">تحديث حالة شحنة المتجر</h4>
                    <span id="modal-order-subtitle" class="text-xs text-clinic-muted font-bold font-mono">ORD-0000</span>
                </div>
                <button type="button" onclick="closeStatusModal()" aria-label="إغلاق النافذة" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="space-y-2.5">
                <label class="text-xs font-bold text-clinic-muted block">اختر المرحلة الجديدة للشحنة:</label>

                <div class="space-y-2">
                    <label class="status-option-label border border-clinic-border/60 rounded-2xl p-3 flex items-center justify-between cursor-pointer hover:border-clinic-primary transition-all">
                        <div class="flex items-center gap-2.5">
                            <input type="radio" name="target_order_status" value="preparing" class="w-4 h-4 text-clinic-primary" />
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">قيد التجهيز (بالمخزن)</span>
                                <span class="text-[10px] text-clinic-muted">تجميع المنتجات والتغليف بالعيادة</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-amber-500">inventory</span>
                    </label>

                    <label class="status-option-label border border-clinic-border/60 rounded-2xl p-3 flex items-center justify-between cursor-pointer hover:border-clinic-primary transition-all">
                        <div class="flex items-center gap-2.5">
                            <input type="radio" name="target_order_status" value="shipping" class="w-4 h-4 text-clinic-primary" />
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">خرج للشحن (مع المندوب)</span>
                                <span class="text-[10px] text-clinic-muted">الشحنة في الطريق إلى عنوان المريض</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">local_shipping</span>
                    </label>

                    <label class="status-option-label border border-clinic-border/60 rounded-2xl p-3 flex items-center justify-between cursor-pointer hover:border-clinic-primary transition-all">
                        <div class="flex items-center gap-2.5">
                            <input type="radio" name="target_order_status" value="delivered" class="w-4 h-4 text-clinic-primary" />
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">تم التسليم (للمريض بنجاح)</span>
                                <span class="text-[10px] text-clinic-muted">استلام العميل للشحنة وسداد القيمة</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-emerald-500">task_alt</span>
                    </label>

                    <label class="status-option-label border border-clinic-border/60 rounded-2xl p-3 flex items-center justify-between cursor-pointer hover:border-rose-400 transition-all">
                        <div class="flex items-center gap-2.5">
                            <input type="radio" name="target_order_status" value="cancelled" class="w-4 h-4 text-rose-600" />
                            <div>
                                <span class="text-xs font-bold text-rose-600 block">إلغاء الطلب</span>
                                <span class="text-[10px] text-clinic-muted">بناءً على رغبة العميل أو تعذر التوصيل</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-rose-500">cancel</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="button" onclick="closeStatusModal()" class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    تراجع
                </button>
                <button type="button" id="confirm-status-update-btn" onclick="executeStatusUpdate()" class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                    <span>تأكيد التحديث</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script>
        let currentTargetOrderId = null;

        function openStatusChangeModal(ordId, currentStatus, customerName) {
            currentTargetOrderId = ordId;
            document.getElementById('modal-order-subtitle').textContent = `${ordId} • ${customerName}`;

            // Pre-select radio matching next logical status
            const radios = document.querySelectorAll('input[name="target_order_status"]');
            radios.forEach(r => {
                if (currentStatus === 'preparing' && r.value === 'shipping') r.checked = true;
                else if (currentStatus === 'shipping' && r.value === 'delivered') r.checked = true;
                else if (r.value === currentStatus) r.checked = true;
            });

            document.getElementById('order-status-modal').classList.remove('hidden');
        }

        function closeStatusModal() {
            currentTargetOrderId = null;
            document.getElementById('order-status-modal').classList.add('hidden');
        }

        function executeStatusUpdate() {
            if (!currentTargetOrderId) return;
            const ordId = currentTargetOrderId;
            const selectedRadio = document.querySelector('input[name="target_order_status"]:checked');
            const newStatus = selectedRadio ? selectedRadio.value : 'delivered';
            const btn = document.getElementById('confirm-status-update-btn');

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="material-symbols-outlined text-[16px] animate-spin">refresh</span> جاري التحديث...';
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/store-orders/' + ordId + '/status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ status: newStatus })
            })
            .then(async r => {
                const res = await r.json();
                if (!r.ok || !res.success) throw new Error(res.message || 'فشل تحديث حالة الطلب.');
                return res;
            })
            .then(res => {
                closeStatusModal();

                // Update specific card in DOM safely after API success
                const card = document.querySelector(`.order-card-item[data-id="${ordId}"]`);
                if (card) {
                    card.setAttribute('data-status', newStatus);
                    const pill = card.querySelector('.status-pill');
                    const actionContainer = card.querySelector('.order-action-container');

                    if (pill) {
                        if (newStatus === 'shipping') {
                            pill.className = 'status-pill text-xs font-black px-3 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20';
                            pill.textContent = 'خرج للشحن';
                        } else if (newStatus === 'preparing') {
                            pill.className = 'status-pill text-xs font-black px-3 py-1 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20';
                            pill.textContent = 'قيد التجهيز';
                        } else if (newStatus === 'cancelled') {
                            pill.className = 'status-pill text-xs font-black px-3 py-1 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20';
                            pill.textContent = 'ملغي';
                        } else {
                            pill.className = 'status-pill text-xs font-black px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20';
                            pill.textContent = 'تم التسليم';
                        }
                    }

                    if (actionContainer) {
                        if (newStatus === 'delivered') {
                            actionContainer.innerHTML = `
                                <span class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                    <span>تم تسليم الشحنة للعميل</span>
                                </span>
                            `;
                        } else if (newStatus === 'cancelled') {
                            actionContainer.innerHTML = `
                                <span class="text-xs font-extrabold text-rose-500 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[18px]">cancel</span>
                                    <span>تم إلغاء الشحنة</span>
                                </span>
                            `;
                        }
                    }
                }

                if (window.showToast) window.showToast(res.message || 'تم تحديث حالة الشحنة بنجاح 📦', 'success');
            })
            .catch(err => {
                closeStatusModal();
                if (window.showToast) window.showToast(err.message || 'تعذر تحديث حالة الشحنة', 'error');
            })
            .finally(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<span class="material-symbols-outlined text-[16px]">check</span><span>تأكيد التحديث</span>';
                }
            });
        }

        (function () {
            function initStoreOrders() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const tabs = root.querySelectorAll('.order-tab-btn');
                const cards = root.querySelectorAll('.order-card-item');
                const noFound = root.querySelector('#no-orders-found');
                const summaryText = root.querySelector('#orders-visible-summary');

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
                            const status = card.getAttribute('data-status');
                            if (filter === 'all' || status === filter) {
                                card.classList.remove('hidden');
                                visibleCount++;
                            } else {
                                card.classList.add('hidden');
                            }
                        });

                        if (summaryText) {
                            summaryText.innerHTML = 'عرض <strong class="text-clinic-text font-black">' + visibleCount + '</strong> شحنات';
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

                window.resetOrderFilter = function () {
                    if (tabs.length > 0) {
                        tabs[0].click();
                    }
                };
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initStoreOrders);
            } else {
                initStoreOrders();
            }
            document.addEventListener('mobile:navigated', initStoreOrders);
        })();
    </script>
</x-mobile.layout>
