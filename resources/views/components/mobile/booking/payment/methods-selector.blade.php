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
                'provider' => 'card',
                'is_online' => true,
                'subtitle' => 'دفع إلكتروني مباشر ومحمي بأعلى معايير التشفير والأمان المصرفي (3D Secure)',
            ],
            [
                'id' => 'paymob_wallet',
                'title' => 'المحافظ الإلكترونية (فودافون، أورنج، اتصالات، WE)',
                'icon' => 'account_balance_wallet',
                'badge' => 'سداد لحظي عبر الهاتف',
                'provider' => 'wallet',
                'is_online' => true,
                'subtitle' => 'خصم مباشر من رصيد محفظتك الرقمية برقم الهاتف',
            ],
            [
                'id' => 'paymob_instapay',
                'title' => 'إنستاباي (InstaPay - شبكة المدفوعات اللحظية)',
                'icon' => 'bolt',
                'badge' => 'تحويل بنكي لحظي IPA',
                'provider' => 'instapay',
                'is_online' => true,
                'subtitle' => 'الدفع المباشر عبر حسابك البنكي وتطبيق InstaPay بدون رسوم إضافية',
            ],
            [
                'id' => 'paymob_kiosk',
                'title' => 'فوري وأمان ومنافذ التحصيل (Fawry / Aman Code)',
                'icon' => 'storefront',
                'badge' => 'كود سداد 24 ساعة',
                'provider' => 'kiosk',
                'is_online' => true,
                'subtitle' => 'استخراج كود دفع رقمي صالح للسداد في أي منفذ تجاري أو كشك',
            ],
            [
                'id' => 'paymob_valu',
                'title' => 'التقسيط الطبي الميسر (ValU / البنوك المتعاقدة)',
                'icon' => 'calendar_month',
                'badge' => 'تقسيط حتى 12 شهراً',
                'provider' => 'valu',
                'is_online' => true,
                'subtitle' => 'قسّط قيمة الكشف والخدمات الطبية على دفعات شهرية ميسرة',
            ],
        ]);
    }
@endphp

<div class="space-y-3" id="payment-methods-group">
    <!-- 🔹 Unified Section Header -->
    <div class="flex items-center justify-between px-1">
        <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">account_balance_wallet</span>
            <span>طرق الدفع وسداد الموعد</span>
        </h4>
        <span class="text-[9.5px] text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
            <span class="material-symbols-outlined text-[12px]">verified_user</span>
            <span>سداد مشفر ومضمون</span>
        </span>
    </div>

    <!-- 🔹 Unified Single Vertical List (تحت بعض) -->
    <div class="space-y-2.5" id="payment-methods-list">
        @php
            $unifiedMethods = $allMethods->sortBy(fn($m) => $m['id'] === 'cash' ? 0 : 1)->values();
        @endphp

        @foreach ($unifiedMethods as $method)
            @php
                $isSelected = $method['id'] === $selectedMethodId;
                $isCash = $method['id'] === 'cash';
                $iconBg = $isCash 
                    ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' 
                    : 'bg-clinic-primary-light text-clinic-primary';
                $badgeStyle = $isCash
                    ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 border-emerald-500/20'
                    : 'text-clinic-primary bg-clinic-primary-light border-clinic-primary/20';
            @endphp
            <div class="payment-method-wrapper space-y-2">
                <label
                    class="payment-method-card bg-clinic-card rounded-2xl p-3.5 flex items-start justify-between cursor-pointer transition-all duration-200 select-none {{ $isSelected ? 'border border-clinic-primary bg-clinic-primary-light/30 dark:bg-clinic-primary/10 shadow-xs' : 'border border-clinic-border hover:border-clinic-primary/40' }}"
                    data-method-id="{{ $method['id'] }}"
                    data-provider="{{ $method['provider'] ?? 'electronic' }}">

                    <div class="flex items-start gap-3 min-w-0 flex-1">
                        <!-- Custom Radio Indicator -->
                        <div class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 mt-0.5 transition-colors payment-radio-circle {{ $isSelected ? 'border-clinic-primary bg-clinic-primary' : 'border-slate-300 dark:border-slate-600 bg-transparent' }}">
                            <div class="w-2 h-2 rounded-full bg-white transition-opacity payment-radio-dot {{ $isSelected ? 'opacity-100' : 'opacity-0' }}"></div>
                        </div>

                        <!-- Native Radio Input -->
                        <input type="radio"
                               name="{{ $name }}"
                               value="{{ $method['id'] }}"
                               class="sr-only payment-native-radio"
                               @checked($isSelected) />

                        <!-- Icon Box -->
                        <div class="w-10 h-10 rounded-2xl {{ $iconBg }} flex items-center justify-center shrink-0 shadow-2xs mt-0.5">
                            <span class="material-symbols-outlined text-[20px]">{{ $method['icon'] }}</span>
                        </div>

                        <!-- Info with Complete Uncut Text Wrapping -->
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap justify-between">
                                <h5 class="text-xs font-black text-clinic-text leading-snug break-words">{{ $method['title'] }}</h5>
                                @if(!empty($method['badge']))
                                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md border shrink-0 {{ $badgeStyle }}">
                                        {{ $method['badge'] }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[10px] text-clinic-muted font-normal mt-1 leading-relaxed break-words">
                                {{ $method['subtitle'] ?? '' }}
                            </p>
                        </div>
                    </div>

                    <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0 mt-1 mr-1">chevron_left</span>
                </label>

                <!-- Interactive Sub-Input: Mobile Wallet Number -->
                @if ($method['id'] === 'paymob_wallet')
                    <div id="wallet-input-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-3 bg-clinic-card rounded-2xl border border-clinic-primary/30 space-y-2 shadow-xs">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">phone_iphone</span>
                            <span>رقم المحفظة الإلكترونية (فودافون كاش، أورنج، اتصالات، WE Pay):</span>
                        </label>
                        <input type="tel"
                               id="wallet-phone-number"
                               placeholder="01XXXXXXXXX"
                               dir="ltr"
                               value="{{ auth('patient')->user()?->phone ?? '' }}"
                               class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold font-mono text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-all text-center tracking-widest" />
                        <p class="text-[9.5px] text-clinic-muted leading-relaxed">سيتم إرسال طلب سداد فوري لهاتفك، افتح تطبيق المحفظة أو أدخل الرقم السري للتأكيد.</p>
                    </div>
                @endif

                <!-- Interactive Note: Fawry & Kiosk Code -->
                @if ($method['id'] === 'paymob_kiosk')
                    <div id="kiosk-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-2.5 bg-amber-500/10 rounded-2xl border border-amber-500/20 text-[10.5px] text-amber-800 dark:text-amber-300 flex items-start gap-2 leading-relaxed">
                        <span class="material-symbols-outlined text-[16px] shrink-0 text-amber-600 mt-0.5">info</span>
                        <span>سيتم إصدار كود دفع رقمي فوري يظهر أمامك على الشاشة ويصلك برسالة نصية، صالح للسداد خلال 24 ساعة من أي كشك أو فرع يحمل علامة فوري، أمان، أو مصاري.</span>
                    </div>
                @endif

                <!-- Interactive Note: ValU Installments -->
                @if ($method['id'] === 'paymob_valu')
                    <div id="valu-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-2.5 bg-blue-500/10 rounded-2xl border border-blue-500/20 text-[10.5px] text-blue-800 dark:text-blue-300 flex items-start gap-2 leading-relaxed">
                        <span class="material-symbols-outlined text-[16px] shrink-0 text-blue-600 mt-0.5">credit_score</span>
                        <span>إمكانية تقسيط الكشف الطبي والعمليات حتى 12 شهراً بدون فوائد عبر حسابك في فاليو أو البطاقات الائتمانية للبنوك المتعاقدة.</span>
                    </div>
                @endif

                <!-- Interactive Sub-Input: Moyasar STC Pay -->
                @if ($method['id'] === 'moyasar_stcpay')
                    <div id="stcpay-input-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-3 bg-clinic-card rounded-2xl border border-clinic-primary/30 space-y-2 shadow-xs">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">phone_iphone</span>
                            <span>رقم جوال محفظة STC Pay:</span>
                        </label>
                        <input type="tel"
                               id="stcpay-phone-number"
                               placeholder="05XXXXXXXX"
                               dir="ltr"
                               value="{{ auth('patient')->user()?->phone ?? '' }}"
                               class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold font-mono text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-all text-center tracking-widest" />
                        <p class="text-[9.5px] text-clinic-muted leading-relaxed">سيصلك رمز تأكيد (OTP) عبر رسالة نصية من STC Pay لإتمام السداد فوراً.</p>
                    </div>
                @endif

                <!-- Interactive Note: Moyasar Apple Pay -->
                @if ($method['id'] === 'moyasar_applepay')
                    <div id="applepay-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-2.5 bg-slate-900 text-white rounded-2xl flex items-center justify-between text-xs font-bold shadow-xs">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-slate-200">phone_iphone</span>
                            <span class="text-[11px]">جاهز للسداد المباشر عبر Apple Pay</span>
                        </div>
                        <span class="text-[9.5px] text-emerald-400 font-mono">Face ID / Touch ID</span>
                    </div>
                @endif
            </div>
        @endforeach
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
        const stcpayContainer = document.getElementById('stcpay-input-container');
        const applepayContainer = document.getElementById('applepay-info-container');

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
                if (stcpayContainer) {
                    stcpayContainer.classList.toggle('hidden', methodId !== 'moyasar_stcpay');
                    stcpayContainer.classList.toggle('block', methodId === 'moyasar_stcpay');
                }
                if (applepayContainer) {
                    applepayContainer.classList.toggle('hidden', methodId !== 'moyasar_applepay');
                    applepayContainer.classList.toggle('block', methodId === 'moyasar_applepay');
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
