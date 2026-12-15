@props([
    'methods' => [],
    'selectedMethodId' => 'card',
    'name' => 'payment_method',
    'onlineConsultation' => false,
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
        'title' => __('mobile.booking.payment_components.cash_default_title'),
        'icon' => 'payments',
        'badge' => __('mobile.booking.payment_components.default_badge'),
        'provider' => 'clinic',
        'is_online' => false,
        'subtitle' => __('mobile.booking.payment_components.cash_default_subtitle'),
    ];

    $paymobMethods = $allMethods->filter(fn($m) => $m['id'] !== 'cash')->values();

    // An online consultation has no clinic visit to pay at: "cash" means a transfer outside the
    // app (InstaPay, a wallet) that the clinic confirms before the booking counts.
    if ($onlineConsultation) {
        $allMethods = $allMethods->map(fn ($m) => ($m['id'] ?? null) === 'cash'
            ? array_merge($m, [
                'title' => __('mobile.booking.payment_components.transfer_title'),
                'subtitle' => __('mobile.booking.payment_components.transfer_subtitle'),
                'icon' => 'send_money',
                'badge' => null,
            ])
            : $m);
    }
@endphp

<div class="space-y-3" id="payment-methods-group">
    <div class="flex items-center justify-between px-1">
        <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">account_balance_wallet</span>
            <span>{{ __('mobile.booking.payment_components.payment_methods_title') }}</span>
        </h4>
        <span class="text-[9.5px] text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
            <span class="material-symbols-outlined text-[12px]">verified_user</span>
            <span>{{ __('mobile.booking.payment_components.encrypted_guaranteed') }}</span>
        </span>
    </div>

    @if($paymobMethods->isEmpty())
        <div class="p-3 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-start space-y-1">
            <div class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400 text-xs font-black">
                <span class="material-symbols-outlined text-[16px]">info</span>
                <span>{{ __('mobile.booking.payment_components.cash_only_title') }}</span>
            </div>
            <p class="text-[10px] text-clinic-muted leading-relaxed font-semibold">
                {{ __('mobile.booking.payment_components.cash_only_desc') }}
            </p>
        </div>
    @endif

    @if ($onlineConsultation && $allMethods->contains(fn ($m) => ($m['id'] ?? null) === 'cash'))
        <div class="p-3 rounded-2xl bg-sky-500/10 border border-sky-500/20 text-start space-y-1">
            <div class="flex items-center gap-1.5 text-sky-700 dark:text-sky-300 text-xs font-black">
                <span class="material-symbols-outlined text-[16px]">info</span>
                <span>{{ __('mobile.booking.payment_components.transfer_title') }}</span>
            </div>
            <p class="text-[10px] text-clinic-muted leading-relaxed font-semibold">
                {{ __('mobile.booking.payment_components.transfer_notice') }}
            </p>
        </div>
    @endif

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

                    <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0 mt-1 me-1 ltr:rotate-180">chevron_left</span>
                </label>

                @if ($method['id'] === 'paymob_wallet')
                    <div id="wallet-input-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-3 bg-clinic-card rounded-2xl border border-clinic-primary/30 space-y-2 shadow-xs">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">phone_iphone</span>
                            <span>{{ __('mobile.booking.payment_components.wallet_phone_label') }}</span>
                        </label>
                        <input type="tel"
                               id="wallet-phone-number"
                               placeholder="01XXXXXXXXX"
                               dir="ltr"
                               value="{{ auth('patient')->user()?->phone ?? '' }}"
                               class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold font-mono text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-all text-center tracking-widest" />
                        <p class="text-[9.5px] text-clinic-muted leading-relaxed">{{ __('mobile.booking.payment_components.wallet_phone_note') }}</p>
                    </div>
                @endif

                @if ($method['id'] === 'paymob_kiosk')
                    <div id="kiosk-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-2.5 bg-amber-500/10 rounded-2xl border border-amber-500/20 text-[10.5px] text-amber-800 dark:text-amber-300 flex items-start gap-2 leading-relaxed">
                        <span class="material-symbols-outlined text-[16px] shrink-0 text-amber-600 mt-0.5">info</span>
                        <span>{{ __('mobile.booking.payment_components.kiosk_note') }}</span>
                    </div>
                @endif

                @if ($method['id'] === 'paymob_valu')
                    <div id="valu-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-2.5 bg-blue-500/10 rounded-2xl border border-blue-500/20 text-[10.5px] text-blue-800 dark:text-blue-300 flex items-start gap-2 leading-relaxed">
                        <span class="material-symbols-outlined text-[16px] shrink-0 text-blue-600 mt-0.5">credit_score</span>
                        <span>{{ __('mobile.booking.payment_components.valu_note') }}</span>
                    </div>
                @endif

                @if ($method['id'] === 'moyasar_stcpay')
                    <div id="stcpay-input-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-3 bg-clinic-card rounded-2xl border border-clinic-primary/30 space-y-2 shadow-xs">
                        <label class="text-[11px] font-bold text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">phone_iphone</span>
                            <span>{{ __('mobile.booking.payment_components.stc_phone_label') }}</span>
                        </label>
                        <input type="tel"
                               id="stcpay-phone-number"
                               placeholder="05XXXXXXXX"
                               dir="ltr"
                               value="{{ auth('patient')->user()?->phone ?? '' }}"
                               class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold font-mono text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-all text-center tracking-widest" />
                        <p class="text-[9.5px] text-clinic-muted leading-relaxed">{{ __('mobile.booking.payment_components.stc_phone_note') }}</p>
                    </div>
                @endif

                @if ($method['id'] === 'moyasar_applepay')
                    <div id="applepay-info-container" class="{{ $isSelected ? 'block' : 'hidden' }} px-3.5 py-2.5 bg-slate-900 text-white rounded-2xl flex items-center justify-between text-xs font-bold shadow-xs">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-slate-200">phone_iphone</span>
                            <span class="text-[11px]">{{ __('mobile.booking.payment_components.apple_pay_ready') }}</span>
                        </div>
                        <span class="text-[9.5px] text-emerald-400 font-mono">Face ID / Touch ID</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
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
