@props([
    'methods' => [],
    'selectedMethodId' => 'card',
    'name' => 'payment_method',
])

{{--
    ==============================================================================
    🌟 Booking Payment Methods Selector Component (1px Border strictly)
    Custom animated radio indicator, brand-aligned icons, and active styling.
    ==============================================================================
--}}
@php
    $allMethods = collect($methods);
    $cashMethod = $allMethods->firstWhere('id', 'cash') ?? [
        'id' => 'cash',
        'title' => 'الدفع عند الوصول في مقر العيادة (كاش)',
        'icon' => 'payments',
        'badge' => 'الافتراضي',
        'provider' => 'clinic',
        'is_online' => false,
        'subtitle' => 'سداد القيمة نقداً لموظف الاستقبال عند الحضور لمقر العيادة',
    ];

    $paymobMethods = $allMethods->filter(fn($m) => $m['id'] !== 'cash')->values();
    if ($paymobMethods->isEmpty()) {
        $paymobMethods = collect([
            [
                'id' => 'paymob_card',
                'title' => 'بطاقة بنكية وكروت ميزة (Visa / Mastercard / Meeza)',
                'icon' => 'credit_card',
                'badge' => 'سداد فوري ومؤكد',
                'provider' => 'paymob',
                'is_online' => true,
                'subtitle' => 'دفع إلكتروني مباشر ومحمي عبر خوادم Paymob المشفرة (3D Secure)',
            ],
            [
                'id' => 'paymob_wallet',
                'title' => 'المحافظ الإلكترونية (فودافون، أورنج، اتصالات، WE)',
                'icon' => 'account_balance_wallet',
                'badge' => 'سداد لحظي عبر الهاتف',
                'provider' => 'paymob',
                'is_online' => true,
                'subtitle' => 'خصم مباشر من رصيد محفظتك الرقمية برقم الهاتف',
            ],
            [
                'id' => 'paymob_instapay',
                'title' => 'إنستاباي (InstaPay - شبكة المدفوعات اللحظية)',
                'icon' => 'bolt',
                'badge' => 'تحويل بنكي لحظي IPA',
                'provider' => 'paymob',
                'is_online' => true,
                'subtitle' => 'الدفع المباشر عبر حسابك البنكي وتطبيق InstaPay بدون رسوم إضافية',
            ],
            [
                'id' => 'paymob_kiosk',
                'title' => 'فوري وأمان ومنافذ التحصيل (Fawry / Aman Code)',
                'icon' => 'storefront',
                'badge' => 'كود سداد 24 ساعة',
                'provider' => 'paymob',
                'is_online' => true,
                'subtitle' => 'استخراج كود دفع رقمي صالح للسداد في أي منفذ تجاري أو كشك',
            ],
            [
                'id' => 'paymob_valu',
                'title' => 'التقسيط الطبي الميسر (ValU / البنوك المتعاقدة)',
                'icon' => 'calendar_month',
                'badge' => 'تقسيط حتى 12 شهراً',
                'provider' => 'paymob',
                'is_online' => true,
                'subtitle' => 'قسّط قيمة الكشف والخدمات الطبية على دفعات شهرية ميسرة',
            ],
        ]);
    }
@endphp

<div class="space-y-4" id="payment-methods-group">
    <!-- 🔹 1. Cash On Arrival Card (الخيار الافتراضي المباشر) -->
    <div class="space-y-2">
        <div class="flex items-center justify-between px-1">
            <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">local_atm</span>
                <span>الدفع النقدي المباشر</span>
            </h4>
            <span class="text-[9px] text-clinic-muted font-bold">بدون بطاقة</span>
        </div>

        @php
            $isCashSelected = $selectedMethodId === 'cash';
        @endphp
        <label
            class="payment-method-card bg-clinic-card rounded-2xl p-3.5 flex items-center justify-between cursor-pointer transition-all duration-200 select-none {{ $isCashSelected ? 'border border-clinic-primary bg-clinic-primary-light/30 dark:bg-clinic-primary/10 shadow-xs' : 'border border-clinic-border hover:border-clinic-primary/40' }}"
            data-method-id="cash"
            data-provider="clinic">

            <div class="flex items-center gap-3 min-w-0">
                <div class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 transition-colors payment-radio-circle {{ $isCashSelected ? 'border-clinic-primary bg-clinic-primary' : 'border-slate-300 dark:border-slate-600 bg-transparent' }}">
                    <div class="w-2 h-2 rounded-full bg-white transition-opacity payment-radio-dot {{ $isCashSelected ? 'opacity-100' : 'opacity-0' }}"></div>
                </div>

                <input type="radio"
                       name="{{ $name }}"
                       value="cash"
                       class="sr-only payment-native-radio"
                       @checked($isCashSelected) />

                <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 shadow-2xs">
                    <span class="material-symbols-outlined text-[20px]">{{ $cashMethod['icon'] }}</span>
                </div>

                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h5 class="text-xs font-black text-clinic-text truncate leading-tight">{{ $cashMethod['title'] }}</h5>
                        <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-500/10 px-1.5 py-0.2 rounded-md border border-emerald-500/20">
                            {{ $cashMethod['badge'] }}
                        </span>
                    </div>
                    <span class="text-[9.5px] text-clinic-muted font-normal block mt-0.5 line-clamp-1">{{ $cashMethod['subtitle'] ?? 'سداد نقدي عند الوصول' }}</span>
                </div>
            </div>

            <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">chevron_left</span>
        </label>
    </div>

    <!-- 🔹 2. Paymob Showcase Suite Header & Channels (بوابة باي موب وقنواتها المتنوعة) -->
    <div class="space-y-2.5">
        <!-- Paymob Brand Header -->
        <div class="bg-gradient-to-r from-blue-900/10 via-sky-800/5 to-transparent dark:from-sky-950/30 dark:via-blue-900/20 border border-sky-500/20 rounded-2xl p-2.5 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-blue-600 text-white flex items-center justify-center font-black text-[11px] shadow-xs">
                    P
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h4 class="text-xs font-black text-clinic-text">بوابة باي موب الإلكترونية</h4>
                        <span class="text-[9px] font-bold text-sky-600 dark:text-sky-400 font-mono">Paymob</span>
                    </div>
                    <p class="text-[9px] text-clinic-muted">اختر القناة الإلكترونية الأنسب لك</p>
                </div>
            </div>
            <span class="text-[9px] text-sky-700 dark:text-sky-300 font-bold bg-sky-500/10 px-2 py-0.5 rounded-full border border-sky-500/20 flex items-center gap-1">
                <span class="material-symbols-outlined text-[11px]">verified_user</span>
                <span>معتمد 100%</span>
            </span>
        </div>

        <!-- Paymob Sub-Channels List -->
        <div class="space-y-2" id="payment-methods-list">
            @foreach ($paymobMethods as $method)
                @php
                    $isSelected = $method['id'] === $selectedMethodId;
                @endphp
                <div class="payment-method-wrapper space-y-2">
                    <label
                        class="payment-method-card bg-clinic-card rounded-2xl p-3.5 flex items-center justify-between cursor-pointer transition-all duration-200 select-none {{ $isSelected ? 'border border-clinic-primary bg-clinic-primary-light/30 dark:bg-clinic-primary/10 shadow-xs' : 'border border-clinic-border hover:border-clinic-primary/40' }}"
                        data-method-id="{{ $method['id'] }}"
                        data-provider="paymob">

                        <div class="flex items-center gap-3 min-w-0">
                            <!-- Custom Radio Indicator -->
                            <div class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 transition-colors payment-radio-circle {{ $isSelected ? 'border-clinic-primary bg-clinic-primary' : 'border-slate-300 dark:border-slate-600 bg-transparent' }}">
                                <div class="w-2 h-2 rounded-full bg-white transition-opacity payment-radio-dot {{ $isSelected ? 'opacity-100' : 'opacity-0' }}"></div>
                            </div>

                            <!-- Native Radio Input -->
                            <input type="radio"
                                   name="{{ $name }}"
                                   value="{{ $method['id'] }}"
                                   class="sr-only payment-native-radio"
                                   @checked($isSelected) />

                            <!-- Icon Box -->
                            <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 shadow-2xs">
                                <span class="material-symbols-outlined text-[20px]">{{ $method['icon'] }}</span>
                            </div>

                            <!-- Info -->
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h5 class="text-xs font-black text-clinic-text truncate leading-tight">{{ $method['title'] }}</h5>
                                </div>
                                <span class="text-[9.5px] text-clinic-muted font-normal block mt-0.5 line-clamp-1">
                                    {{ $method['subtitle'] ?? $method['badge'] }}
                                </span>
                            </div>
                        </div>

                        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">chevron_left</span>
                    </label>

                    <!-- Interactive Sub-Input: Mobile Wallet Number -->
                    @if ($method['id'] === 'paymob_wallet')
                        <div id="wallet-input-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3 py-2.5 bg-clinic-bg-subtle/80 rounded-2xl border border-clinic-border/80 space-y-1.5">
                            <label class="text-[10px] font-bold text-clinic-text flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary">phone_iphone</span>
                                <span>رقم المحفظة الإلكترونية (فودافون كاش، أورنج، اتصالات، WE):</span>
                            </label>
                            <input type="tel"
                                   id="wallet-phone-number"
                                   placeholder="010XXXXXXXX"
                                   dir="ltr"
                                   class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold font-mono text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-all text-center tracking-widest" />
                            <p class="text-[9px] text-clinic-muted">سيصلك إشعار فوري على هاتفك لتأكيد الخصم بالرقم السري للمحفظة.</p>
                        </div>
                    @endif

                    <!-- Interactive Note: Fawry & Kiosk Code -->
                    @if ($method['id'] === 'paymob_kiosk')
                        <div id="kiosk-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3 py-2 bg-amber-500/10 rounded-2xl border border-amber-500/20 text-[10px] text-amber-800 dark:text-amber-300 flex items-start gap-1.5">
                            <span class="material-symbols-outlined text-[15px] shrink-0 text-amber-600">info</span>
                            <span>سيتم استخراج كود دفع رقمي فوري يظهر على الشاشة ويُرسل برسالة SMS، صالح للسداد خلال 24 ساعة من أي كشك أو فرع يحمل علامة فوري أو أمان.</span>
                        </div>
                    @endif

                    <!-- Interactive Note: ValU Installments -->
                    @if ($method['id'] === 'paymob_valu')
                        <div id="valu-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3 py-2 bg-blue-500/10 rounded-2xl border border-blue-500/20 text-[10px] text-blue-800 dark:text-blue-300 flex items-start gap-1.5">
                            <span class="material-symbols-outlined text-[15px] shrink-0 text-blue-600">credit_score</span>
                            <span>إمكانية تقسيط الكشف الطبي والعمليات حتى 12 شهراً بدون مقدم عبر حسابك في فاليو أو البطاقات الائتمانية للبنوك المصرية المتعاقدة.</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

<script>
    (function () {
        const rootGroup = document.getElementById('payment-methods-group');
        if (!rootGroup) return;

        const allCards = rootGroup.querySelectorAll('.payment-method-card');
        const walletContainer = document.getElementById('wallet-input-container');
        const kioskContainer = document.getElementById('kiosk-info-container');
        const valuContainer = document.getElementById('valu-info-container');

        allCards.forEach(function (card) {
            card.addEventListener('click', function () {
                const methodId = this.dataset.methodId;
                const provider = this.dataset.provider;

                // Deactivate all cards
                allCards.forEach(function (c) {
                    c.classList.remove('border-clinic-primary', 'bg-clinic-primary-light/30', 'dark:bg-clinic-primary/10', 'shadow-xs');
                    c.classList.add('border-clinic-border');

                    const circle = c.querySelector('.payment-radio-circle');
                    if (circle) {
                        circle.classList.remove('border-clinic-primary', 'bg-clinic-primary');
                        circle.classList.add('border-slate-300', 'dark:border-slate-600', 'bg-transparent');
                    }

                    const dot = c.querySelector('.payment-radio-dot');
                    if (dot) dot.classList.replace('opacity-100', 'opacity-0');

                    const radio = c.querySelector('.payment-native-radio');
                    if (radio) radio.checked = false;
                });

                // Activate selected card
                this.classList.remove('border-clinic-border');
                this.classList.add('border-clinic-primary', 'bg-clinic-primary-light/30', 'dark:bg-clinic-primary/10', 'shadow-xs');

                const activeCircle = this.querySelector('.payment-radio-circle');
                if (activeCircle) {
                    activeCircle.classList.remove('border-slate-300', 'dark:border-slate-600', 'bg-transparent');
                    activeCircle.classList.add('border-clinic-primary', 'bg-clinic-primary');
                }

                const activeDot = this.querySelector('.payment-radio-dot');
                if (activeDot) activeDot.classList.replace('opacity-0', 'opacity-100');

                const activeRadio = this.querySelector('.payment-native-radio');
                if (activeRadio) {
                    activeRadio.checked = true;
                    activeRadio.dispatchEvent(new Event('change', { bubbles: true }));
                }

                // Toggle sub-containers
                if (walletContainer) {
                    walletContainer.classList.toggle('hidden', methodId !== 'paymob_wallet');
                    walletContainer.classList.toggle('block', methodId === 'paymob_wallet');
                }
                if (kioskContainer) {
                    kioskContainer.classList.toggle('hidden', methodId !== 'paymob_kiosk');
                    kioskContainer.classList.toggle('block', methodId === 'paymob_kiosk');
                }
                if (valuContainer) {
                    valuContainer.classList.toggle('hidden', methodId !== 'paymob_valu');
                    valuContainer.classList.toggle('block', methodId === 'paymob_valu');
                }

                // Dispatch event with rich detail
                window.dispatchEvent(new CustomEvent('payment:method-changed', {
                    detail: {
                        methodId: methodId,
                        provider: provider,
                        title: this.querySelector('h5')?.textContent || ''
                    }
                }));
            });
        });

        // Initial broadcast
        const initiallySelected = rootGroup.querySelector('.payment-method-card.border-clinic-primary');
        if (initiallySelected) {
            window.dispatchEvent(new CustomEvent('payment:method-changed', {
                detail: {
                    methodId: initiallySelected.dataset.methodId,
                    provider: initiallySelected.dataset.provider,
                    title: initiallySelected.querySelector('h5')?.textContent || ''
                }
            }));
        }
    })();
</script>
