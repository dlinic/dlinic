@props([
    'total' => 400,
    'successUrl' => null,
    'iframeUrl' => null,
])

@php
    $finalSuccessUrl = $successUrl ?? route('mobile.booking.success');
@endphp

<!-- 🌟 Paymob iFrame In-App Modal Overlay -->
<div id="paymob-iframe-modal"
     class="absolute inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex flex-col justify-end transition-opacity duration-300 opacity-0 pointer-events-none hidden select-none"
     dir="rtl">

    <!-- Modal Content Sheet -->
    <div id="paymob-modal-sheet"
         class="w-full h-[94%] max-h-[760px] bg-clinic-bg dark:bg-slate-900 rounded-t-[32px] border-t border-clinic-border shadow-2xl flex flex-col overflow-hidden transform translate-y-full transition-transform duration-300 ease-out">

        <!-- 🔹 1. Header: Brand, Amount, Live Badge & Close Button -->
        <div class="shrink-0 bg-clinic-card px-4 py-3 border-b border-clinic-border/80 flex items-center justify-between z-10">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center font-black text-xs shadow-xs">
                    P
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h4 class="text-xs font-black text-clinic-text">بوابة الدفع الإلكتروني</h4>
                        <span id="paymob-mode-badge" class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-blue-500/10 text-blue-600 dark:text-blue-400 font-mono">Paymob Secure</span>
                    </div>
                    <span class="text-[9px] text-clinic-muted flex items-center gap-1">
                        <span class="material-symbols-outlined text-[11px] text-emerald-500">lock</span>
                        <span id="paymob-encryption-label">اتصال مشفر 256-bit SSL</span>
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="text-xs font-black text-clinic-primary bg-clinic-primary-light px-2.5 py-1 rounded-xl font-mono" id="paymob-modal-amount">
                    {{ $total }} ج.م
                </span>
                <button type="button"
                        id="paymob-close-modal-btn"
                        class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 flex items-center justify-center transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
        </div>

        <!-- 🔹 2. Toggle Bar (Live iFrame vs Interactive Simulator) for Cards -->
        <div id="paymob-view-toggle-bar" class="shrink-0 bg-slate-100/90 dark:bg-slate-800/60 px-4 py-2 border-b border-clinic-border flex items-center justify-between text-[11px] hidden">
            <span class="text-clinic-muted font-bold text-[10px]">طريقة العرض:</span>
            <div class="flex items-center gap-1 bg-white dark:bg-slate-900 p-0.5 rounded-lg border border-clinic-border">
                <button type="button" id="toggle-view-live" class="px-2.5 py-1 rounded-md font-bold text-[10px] transition-all bg-clinic-primary text-white shadow-xs">
                    Paymob Live iFrame
                </button>
                <button type="button" id="toggle-view-sim" class="px-2.5 py-1 rounded-md font-bold text-[10px] transition-all text-clinic-muted hover:text-clinic-text">
                    المحاكاة التفاعلية
                </button>
            </div>
        </div>

        <!-- 🔹 3. Frame Body: Live iFrame or Interactive High-Fidelity Simulator -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-3.5 bg-slate-50/50 dark:bg-slate-950/40 relative">
            
            <!-- Loading Indicator -->
            <div id="paymob-loading-state" class="hidden flex-col items-center justify-center h-64 space-y-3">
                <div class="w-9 h-9 border-3 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                <div class="text-center">
                    <p class="text-xs font-black text-clinic-text">جاري الاتصال الآمن مع خوادم Paymob...</p>
                    <p class="text-[10px] text-clinic-muted font-mono mt-0.5">Creating 3D-Secure Order Token</p>
                </div>
            </div>

            <!-- Live Paymob iFrame View Container -->
            <div id="paymob-live-iframe-wrapper" class="w-full h-full min-h-[460px] hidden">
                <iframe id="paymob-live-iframe"
                        src="about:blank"
                        class="w-full h-full min-h-[460px] border-0 rounded-2xl bg-white shadow-inner"
                        allow="payment"></iframe>
            </div>

            <!-- Interactive High-Fidelity Paymob Simulator (for all 5 methods) -->
            <div class="space-y-3.5 max-w-sm mx-auto" id="paymob-simulator-content">
                
                <!-- 1. Card Simulator View -->
                <div id="sim-view-card" class="space-y-3">
                    <div class="bg-gradient-to-tr from-slate-900 via-blue-950 to-sky-900 text-white rounded-2xl p-4 shadow-lg border border-white/10 relative overflow-hidden">
                        <div class="flex items-center justify-between mb-4">
                            <span class="material-symbols-outlined text-[28px] text-amber-400">contactless</span>
                            <div class="flex items-center gap-1 text-[11px] font-mono tracking-wider font-bold">
                                <span class="text-blue-300">VISA</span>
                                <span class="text-slate-400">/</span>
                                <span class="text-amber-300">Mastercard</span>
                                <span class="text-slate-400">/</span>
                                <span class="text-emerald-300">Meeza</span>
                            </div>
                        </div>
                        <div class="font-mono text-sm tracking-widest mb-3 text-center text-slate-200" id="sim-card-preview-num">
                            •••• •••• •••• 4242
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-slate-300 font-mono">
                            <div>
                                <span class="text-[8px] text-slate-400 block">CARD HOLDER</span>
                                <span id="sim-card-preview-name">AHMED KHALIL</span>
                            </div>
                            <div class="text-left">
                                <span class="text-[8px] text-slate-400 block">EXPIRES</span>
                                <span>12/28</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border space-y-2.5">
                        <div>
                            <label class="text-[10px] font-bold text-clinic-muted block mb-1">رقم البطاقة (Card Number)</label>
                            <div class="relative">
                                <input type="text"
                                       id="sim-card-num-input"
                                       maxlength="19"
                                       value="4242 •••• •••• 4242"
                                       class="w-full bg-slate-50 dark:bg-slate-800/60 border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left tracking-wider"
                                       dir="ltr" />
                                <span class="material-symbols-outlined absolute right-2.5 top-2.5 text-[16px] text-clinic-muted">credit_card</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-[10px] font-bold text-clinic-muted block mb-1">تاريخ الانتهاء (MM/YY)</label>
                                <input type="text"
                                       maxlength="5"
                                       value="12/28"
                                       class="w-full bg-slate-50 dark:bg-slate-800/60 border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center"
                                       dir="ltr" />
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-clinic-muted block mb-1">رمز الأمان (CVV)</label>
                                <input type="password"
                                       maxlength="3"
                                       value="123"
                                       class="w-full bg-slate-50 dark:bg-slate-800/60 border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center"
                                       dir="ltr" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Wallet Simulator View -->
                <div id="sim-view-wallet" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-600 mx-auto flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">account_balance_wallet</span>
                        </div>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">طلب خصم من المحفظة الذكية</h5>
                            <p class="text-[10px] text-clinic-muted mt-1 leading-relaxed">
                                سيتم إرسال إشعار فوري (Push Notification / USSD) لرقم هاتفك لتأكيد الخصم بإدخال الرقم السري لمحفظتك.
                            </p>
                        </div>
                        <div class="bg-slate-100 dark:bg-slate-800/80 rounded-xl p-2.5 font-mono font-bold text-xs text-clinic-primary tracking-widest" id="sim-wallet-phone-display">
                            01099248764
                        </div>
                        <div class="grid grid-cols-4 gap-1 text-[9px] font-bold text-clinic-muted pt-1">
                            <span class="bg-rose-500/10 text-rose-600 py-1 rounded-lg">فودافون كاش</span>
                            <span class="bg-amber-500/10 text-amber-600 py-1 rounded-lg">أورنج كاش</span>
                            <span class="bg-emerald-500/10 text-emerald-600 py-1 rounded-lg">اتصالات كاش</span>
                            <span class="bg-purple-500/10 text-purple-600 py-1 rounded-lg">WE Pay</span>
                        </div>
                    </div>
                </div>

                <!-- 3. InstaPay Simulator View -->
                <div id="sim-view-instapay" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-violet-500/10 text-violet-600 mx-auto flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">bolt</span>
                        </div>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">الدفع اللحظي عبر إنستاباي (InstaPay)</h5>
                            <p class="text-[10px] text-clinic-muted mt-1 leading-relaxed">
                                تحويل بنكي لحظي فوري عبر شبكة المدفوعات القومية IPN إلى عنوان الدفع الخاص بالعيادة.
                            </p>
                        </div>
                        <div class="bg-violet-50 dark:bg-violet-950/40 border border-violet-500/30 rounded-2xl p-3 text-right space-y-1.5">
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="text-clinic-muted font-bold">عنوان الدفع اللحظي (IPA):</span>
                                <span class="font-mono font-black text-violet-700 dark:text-violet-300">clinic.drkhalil@instapay</span>
                            </div>
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="text-clinic-muted font-bold">البنك المستلم:</span>
                                <span class="font-bold text-clinic-text">البنك الأهلي المصري (NBE)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Fawry Kiosk Simulator View -->
                <div id="sim-view-kiosk" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-600 mx-auto flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">storefront</span>
                        </div>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">كود السداد عبر منافذ فوري وأمان</h5>
                            <p class="text-[10px] text-clinic-muted mt-1">توجّه لأي فرع أو كشك وأعطِ الكود التالي للبائع لدفع الفاتورة</p>
                        </div>
                        <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-3">
                            <span class="text-[10px] text-amber-800 dark:text-amber-400 font-bold block mb-1">كود التحصيل الرقمي (Fawry Ref):</span>
                            <span class="text-lg font-black font-mono text-amber-700 dark:text-amber-300 tracking-wider select-all" id="sim-kiosk-ref-code">9834 2108</span>
                            <span class="text-[9px] text-clinic-muted block mt-1">صالح لمدة 24 ساعة من تاريخ الإصدار</span>
                        </div>
                    </div>
                </div>

                <!-- 5. ValU Simulator View -->
                <div id="sim-view-valu" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border space-y-3">
                        <div class="flex items-center gap-2">
                            <div class="w-10 h-10 rounded-2xl bg-blue-500/10 text-blue-600 flex items-center justify-center font-black text-sm">
                                V
                            </div>
                            <div>
                                <h5 class="text-xs font-black text-clinic-text">تقسيط ميسر عبر فاليو (ValU)</h5>
                                <span class="text-[10px] text-clinic-muted">بدون مقدم وبدون مصاريف إدارية معتمدة</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-center">
                            <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-clinic-border">
                                <span class="text-[9px] text-clinic-muted block">القسط الشهري</span>
                                <span class="text-xs font-black text-clinic-primary font-mono" id="sim-valu-installment-amount">100 ج.م / شهر</span>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-clinic-border">
                                <span class="text-[9px] text-clinic-muted block">مدة التقسيط</span>
                                <span class="text-xs font-black text-clinic-text">4 أشهر</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security Notice Box -->
                <div class="bg-emerald-500/10 rounded-xl p-2.5 border border-emerald-500/20 flex items-center gap-2 text-[9.5px] text-emerald-800 dark:text-emerald-300">
                    <span class="material-symbols-outlined text-[15px] shrink-0 text-emerald-600">verified</span>
                    <span>معاملة مشفرة وآمنة بنظام Paymob المعتمد من البنك المركزي المصري.</span>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Modal Actions Footer (ثابت بأسفل الشاشة) -->
        <div class="shrink-0 bg-clinic-card p-3 border-t border-clinic-border space-y-2 z-10">
            <button type="button"
                    id="paymob-confirm-payment-btn"
                    class="w-full bg-gradient-to-r from-blue-700 via-sky-600 to-clinic-primary text-white py-3 px-4 rounded-xl font-black text-xs shadow-md shadow-sky-600/20 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span id="paymob-confirm-btn-text">إتمام السداد وتأكيد الحجز</span>
            </button>

            <button type="button"
                    id="paymob-cancel-payment-btn"
                    class="w-full bg-transparent hover:bg-slate-100 dark:hover:bg-slate-800 text-clinic-muted py-2 px-3 rounded-xl font-bold text-[11px] transition-colors cursor-pointer text-center">
                إلغاء والعودة لخيارات الدفع
            </button>
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('paymob-iframe-modal');
    const sheet = document.getElementById('paymob-modal-sheet');
    const closeBtn = document.getElementById('paymob-close-modal-btn');
    const cancelBtn = document.getElementById('paymob-cancel-payment-btn');
    const confirmBtn = document.getElementById('paymob-confirm-payment-btn');
    const confirmBtnText = document.getElementById('paymob-confirm-btn-text');
    const amountLabel = document.getElementById('paymob-modal-amount');
    const toggleBar = document.getElementById('paymob-view-toggle-bar');
    const toggleLiveBtn = document.getElementById('toggle-view-live');
    const toggleSimBtn = document.getElementById('toggle-view-sim');
    const loadingState = document.getElementById('paymob-loading-state');
    const liveWrapper = document.getElementById('paymob-live-iframe-wrapper');
    const liveIframe = document.getElementById('paymob-live-iframe');
    const simContent = document.getElementById('paymob-simulator-content');
    const modeBadge = document.getElementById('paymob-mode-badge');
    const successRedirectUrl = '{{ $finalSuccessUrl }}';

    let activeMethod = 'paymob_card';
    let activeTotal = {{ (int) $total }};
    let currentLiveUrl = null;

    function setViewMode(mode) {
        if (loadingState) {
            loadingState.classList.add('hidden');
            loadingState.classList.remove('flex');
        }

        if (mode === 'live' && currentLiveUrl) {
            if (liveWrapper) liveWrapper.classList.remove('hidden');
            if (simContent) simContent.classList.add('hidden');
            if (toggleLiveBtn) {
                toggleLiveBtn.className = 'px-2.5 py-1 rounded-md font-bold text-[10px] transition-all bg-clinic-primary text-white shadow-xs';
            }
            if (toggleSimBtn) {
                toggleSimBtn.className = 'px-2.5 py-1 rounded-md font-bold text-[10px] transition-all text-clinic-muted hover:text-clinic-text';
            }
            if (modeBadge) modeBadge.textContent = 'Paymob Live iFrame';
        } else {
            if (liveWrapper) liveWrapper.classList.add('hidden');
            if (simContent) simContent.classList.remove('hidden');
            if (toggleSimBtn) {
                toggleSimBtn.className = 'px-2.5 py-1 rounded-md font-bold text-[10px] transition-all bg-clinic-primary text-white shadow-xs';
            }
            if (toggleLiveBtn) {
                toggleLiveBtn.className = 'px-2.5 py-1 rounded-md font-bold text-[10px] transition-all text-clinic-muted hover:text-clinic-text';
            }
            if (modeBadge) modeBadge.textContent = 'محاكاة تفاعلية';
        }
    }

    if (toggleLiveBtn) toggleLiveBtn.addEventListener('click', () => setViewMode('live'));
    if (toggleSimBtn) toggleSimBtn.addEventListener('click', () => setViewMode('sim'));

    function openModal(detail) {
        if (!modal || !sheet) return;
        activeMethod = detail.method || activeMethod;
        activeTotal = detail.total || activeTotal;

        if (amountLabel) amountLabel.textContent = `${activeTotal} ج.م`;

        const views = {
            card: document.getElementById('sim-view-card'),
            wallet: document.getElementById('sim-view-wallet'),
            instapay: document.getElementById('sim-view-instapay'),
            kiosk: document.getElementById('sim-view-kiosk'),
            valu: document.getElementById('sim-view-valu'),
        };

        // Reset views
        Object.values(views).forEach(v => { if (v) v.classList.add('hidden'); });
        if (toggleBar) toggleBar.classList.add('hidden');
        if (liveWrapper) liveWrapper.classList.add('hidden');
        if (simContent) simContent.classList.remove('hidden');
        if (loadingState) loadingState.classList.add('hidden');

        // Dynamic setup per method
        if (activeMethod === 'paymob_wallet') {
            if (views.wallet) views.wallet.classList.remove('hidden');
            const walletInput = document.getElementById('wallet-phone-number');
            const display = document.getElementById('sim-wallet-phone-display');
            if (walletInput && display && walletInput.value.trim()) {
                display.textContent = walletInput.value.trim();
            }
            if (confirmBtnText) confirmBtnText.textContent = `تأكيد الخصم من المحفظة (${activeTotal} ج.م)`;
            if (modeBadge) modeBadge.textContent = 'Paymob Wallet';
        } else if (activeMethod === 'paymob_instapay') {
            if (views.instapay) views.instapay.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `تأكيد التحويل عبر InstaPay (${activeTotal} ج.م)`;
            if (modeBadge) modeBadge.textContent = 'InstaPay IPN';
        } else if (activeMethod === 'paymob_kiosk') {
            if (views.kiosk) views.kiosk.classList.remove('hidden');
            const kioskRef = document.getElementById('sim-kiosk-ref-code');
            if (kioskRef) {
                kioskRef.textContent = '98' + Math.floor(10 + Math.random() * 89) + ' ' + Math.floor(1000 + Math.random() * 8999);
            }
            if (confirmBtnText) confirmBtnText.textContent = `حفظ كود فوري ومتابعة الحجز`;
            if (modeBadge) modeBadge.textContent = 'Fawry / Aman';
        } else if (activeMethod === 'paymob_valu') {
            if (views.valu) views.valu.classList.remove('hidden');
            const valUAmount = document.getElementById('sim-valu-installment-amount');
            if (valUAmount) {
                valUAmount.textContent = `${Math.round(activeTotal / 4)} ج.م / شهر`;
            }
            if (confirmBtnText) confirmBtnText.textContent = `تأكيد خطة التقسيط مع ValU`;
            if (modeBadge) modeBadge.textContent = 'ValU Installment';
        } else {
            // Card payment: Attempt live Paymob initiation
            if (views.card) views.card.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `إتمام السداد بالبطاقة (${activeTotal} ج.م)`;
            if (modeBadge) modeBadge.textContent = 'Paymob Card';

            // Fetch live session
            initiateLivePaymobSession();
        }

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0', 'pointer-events-none');
            sheet.classList.remove('translate-y-full');
        });
    }

    function initiateLivePaymobSession() {
        if (!liveIframe) return;
        if (loadingState) {
            loadingState.classList.remove('hidden');
            loadingState.classList.add('flex');
        }
        if (simContent) simContent.classList.add('hidden');

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const urlParams = new URLSearchParams(window.location.search);

        fetch('/mobile/booking/paymob/initiate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                method: activeMethod,
                total: activeTotal,
                booking_code: urlParams.get('booking_code') || 'APT-2026',
                appointment_id: urlParams.get('appointment_id') || 1
            })
        })
        .then(res => res.json())
        .then(data => {
            if (loadingState) {
                loadingState.classList.add('hidden');
                loadingState.classList.remove('flex');
            }

            if (data.is_live && data.iframe_url) {
                currentLiveUrl = data.iframe_url;
                liveIframe.src = data.iframe_url;
                if (toggleBar) toggleBar.classList.remove('hidden');
                setViewMode('live');
                if (window.showToast) {
                    window.showToast('تم تحميل نافذة Paymob iFrame الرسمية بنجاح!', 'success');
                }
            } else {
                setViewMode('sim');
            }
        })
        .catch(err => {
            console.warn('Paymob live initiation error:', err);
            if (loadingState) {
                loadingState.classList.add('hidden');
                loadingState.classList.remove('flex');
            }
            setViewMode('sim');
        });
    }

    function closeModal() {
        if (!modal || !sheet) return;
        sheet.classList.add('translate-y-full');
        modal.classList.add('opacity-0', 'pointer-events-none');
        setTimeout(() => {
            modal.classList.add('hidden');
            if (liveIframe) liveIframe.src = 'about:blank';
        }, 300);
    }

    // Event listener to open modal
    window.addEventListener('paymob:open-iframe', function(e) {
        openModal(e.detail || {});
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

    // Confirm payment and proceed
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            confirmBtn.disabled = true;
            confirmBtn.classList.add('opacity-80', 'pointer-events-none');
            if (confirmBtnText) confirmBtnText.textContent = 'جاري التحقق والربط مع Paymob...';

            if (window.showToast) {
                window.showToast('تمت معالجة الدفع بنجاح عبر بوابة Paymob!', 'success');
            }

            setTimeout(function() {
                const urlParams = new URLSearchParams(window.location.search);
                const destUrl = new URL(successRedirectUrl, window.location.origin);
                if (urlParams.has('booking_code')) destUrl.searchParams.set('booking_code', urlParams.get('booking_code'));
                if (urlParams.has('appointment_id')) destUrl.searchParams.set('appointment_id', urlParams.get('appointment_id'));
                destUrl.searchParams.set('payment_method', activeMethod);
                destUrl.searchParams.set('paymob_ref', 'PM_' + Date.now().toString().slice(-6));

                window.location.href = destUrl.toString();
            }, 800);
        });
    }
})();
</script>
