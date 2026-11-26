@props([
    'total' => 400,
    'successUrl' => null,
    'iframeUrl' => null,
])

@php
    $finalSuccessUrl = $successUrl ?? route('mobile.booking.success');
@endphp

<!-- 🌟 Electronic Payment In-App Modal Overlay -->
<div id="paymob-iframe-modal"
     class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex flex-col justify-end transition-opacity duration-300 opacity-0 pointer-events-none hidden select-none"
     dir="rtl">

    <!-- Modal Content Sheet -->
    <div id="paymob-modal-sheet"
         class="w-full h-[94%] max-h-[760px] bg-clinic-bg dark:bg-slate-900 rounded-t-[32px] border-t border-clinic-border shadow-2xl flex flex-col overflow-hidden transform translate-y-full transition-transform duration-300 ease-out">

        <!-- 🔹 1. Header: Secure Gateway, Amount, Encryption Badge & Close Button -->
        <div class="shrink-0 bg-clinic-card px-4 py-3 border-b border-clinic-border/80 flex items-center justify-between z-10">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center font-black text-xs shadow-xs">
                    <span class="material-symbols-outlined text-[18px]">verified_user</span>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h4 class="text-xs font-black text-clinic-text">بوابة الدفع الإلكتروني</h4>
                        <span id="paymob-mode-badge" class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 font-mono">سداد مشفر وآمن</span>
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

        <!-- 🔹 2. Frame Body: Live iFrame or Interactive Channel Form -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-3.5 bg-slate-50/50 dark:bg-slate-950/40 relative">
            
            <!-- Loading Indicator -->
            <div id="paymob-loading-state" class="hidden flex-col items-center justify-center h-64 space-y-3">
                <div class="w-9 h-9 border-3 border-clinic-primary border-t-transparent rounded-full animate-spin"></div>
                <div class="text-center">
                    <p class="text-xs font-black text-clinic-text">جاري فتح نافذة السداد الآمنة...</p>
                    <p class="text-[10px] text-clinic-muted font-mono mt-0.5">تشفير وتأمين بيانات المعاملة المصرفية</p>
                </div>
            </div>

            <!-- Live Payment iFrame View Container -->
            <div id="paymob-live-iframe-wrapper" class="w-full flex flex-col space-y-2 hidden">
                <div class="bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/40 p-2.5 rounded-2xl flex items-center justify-between gap-2 text-xs">
                    <span class="text-blue-700 dark:text-blue-300 font-bold text-[11px] leading-tight flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] animate-pulse">lock</span>
                        <span>بوابة سداد Paymob الرسمية</span>
                    </span>
                    <button type="button" id="paymob-manual-success-btn" class="bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black px-3 py-1.5 rounded-xl shadow-xs active:scale-95 transition-all flex items-center gap-1 shrink-0 cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">check_circle</span>
                        <span>التحقق من حالة السداد</span>
                    </button>
                </div>
                <a id="paymob-external-checkout" rel="noreferrer" data-no-spa
                   class="hidden rounded-xl bg-clinic-primary p-3 text-center text-sm font-bold text-white">
                    فتح بوابة Paymob في المتصفح
                </a>
                <iframe id="paymob-live-iframe"
                        src="about:blank"
                        class="w-full h-[460px] border-0 rounded-2xl bg-white shadow-inner"
                        allow="payment"></iframe>
            </div>

            <div id="payment-unavailable-state" class="hidden max-w-sm mx-auto rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-center text-xs text-amber-800 dark:text-amber-200">
                <span class="material-symbols-outlined mb-2 text-3xl">account_balance_wallet</span>
                <p class="font-black">بوابة الدفع الإلكتروني غير متاحة حالياً.</p>
                <p class="mt-1 leading-6">لن يتم تأكيد الحجز أو اعتباره مدفوعاً إلا بعد وصول تأكيد رسمي من بوابة الدفع.</p>
            </div>

            <!-- Interactive Payment Views (for all channels) -->
            <div class="space-y-3.5 max-w-sm mx-auto" id="paymob-simulator-content">
                
                <!-- 1. Card View -->
                <div id="sim-view-card" class="space-y-3">
                    <div class="bg-gradient-to-tr from-slate-900 via-blue-950 to-sky-900 text-white rounded-2xl p-4 shadow-lg border border-white/10 relative overflow-hidden">
                        <div class="flex items-center justify-between mb-4">
                            <span class="material-symbols-outlined text-[28px] text-amber-400">contactless</span>
                            <div class="flex items-center gap-1.5 text-[11px] font-mono tracking-wider font-bold">
                                <span class="text-blue-300">VISA</span>
                                <span class="text-slate-400">/</span>
                                <span class="text-amber-300">Mastercard</span>
                                <span class="text-slate-400">/</span>
                                <span class="text-emerald-300">Meeza</span>
                            </div>
                        </div>
                        <div class="font-mono text-sm tracking-widest mb-3 text-center text-slate-200" id="sim-card-preview-num">
                            •••• •••• ••••
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-slate-300 font-mono">
                            <div>
                                <span class="text-[8px] text-slate-400 block">CARD HOLDER</span>
                                <span id="sim-card-preview-name"></span>
                            </div>
                            <div class="text-left">
                                <span class="text-[8px] text-slate-400 block">EXPIRES</span>
                                <span></span>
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
                                       value=""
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
                                       value=""
                                       class="w-full bg-slate-50 dark:bg-slate-800/60 border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center"
                                       dir="ltr" />
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-clinic-muted block mb-1">رمز الأمان (CVV)</label>
                                <input type="password"
                                       maxlength="3"
                                       value=""
                                       class="w-full bg-slate-50 dark:bg-slate-800/60 border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center"
                                       dir="ltr" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Wallet View (مع تأكيد الـ OTP وإشعار الخصم الحقيقي) -->
                <div id="sim-view-wallet" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-600 mx-auto flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">account_balance_wallet</span>
                        </div>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">تأكيد سداد المحفظة الإلكترونية</h5>
                            <p class="text-[10.5px] text-clinic-muted mt-1 leading-relaxed">
                                تم إرسال طلب الخصم لرقم هاتفك. أدخل كود التأكيد (OTP) المرسل إليك في رسالة SMS لإتمام العملية فوراً.
                            </p>
                        </div>

                        <!-- Phone Pill -->
                        <div class="flex items-center justify-between bg-slate-100 dark:bg-slate-800/80 rounded-xl px-3 py-2 text-xs font-bold">
                            <span class="text-clinic-muted text-[10px]">رقم المحفظة:</span>
                            <span class="font-mono font-black text-clinic-primary dir-ltr" id="sim-wallet-phone-display"></span>
                        </div>

                        <!-- OTP Input Box -->
                        <div class="space-y-1.5 text-right">
                            <label class="text-[10px] font-bold text-clinic-muted block">رمز التحقق السريع (OTP):</label>
                            <div class="relative">
                                <input type="text"
                                       id="wallet-otp-input"
                                       maxlength="6"
                                       value=""
                                       placeholder="أدخل كود الـ 6 أرقام"
                                       class="w-full bg-slate-50 dark:bg-slate-800/60 border border-clinic-border focus:border-clinic-primary rounded-xl px-3 py-2 text-center text-sm font-mono font-black tracking-widest text-clinic-text focus:outline-hidden"
                                       dir="ltr" />
                                <span class="material-symbols-outlined absolute left-2.5 top-2.5 text-[16px] text-clinic-muted">pin</span>
                            </div>
                            <span class="text-[9.5px] text-emerald-600 dark:text-emerald-400 font-bold block text-center">
                                تم إرسال الكود بنجاح • صالح لمدة <span id="wallet-timer" class="font-mono">01:59</span>
                            </span>
                        </div>

                        <!-- Supported Networks Badge -->
                        <div class="grid grid-cols-4 gap-1 text-[9px] font-bold text-clinic-muted pt-1">
                            <span class="bg-rose-500/10 text-rose-600 py-1 rounded-lg">فودافون كاش</span>
                            <span class="bg-amber-500/10 text-amber-600 py-1 rounded-lg">أورنج كاش</span>
                            <span class="bg-emerald-500/10 text-emerald-600 py-1 rounded-lg">اتصالات كاش</span>
                            <span class="bg-purple-500/10 text-purple-600 py-1 rounded-lg">WE Pay</span>
                        </div>
                    </div>
                </div>

                <!-- 3. InstaPay View (تحويل حقيقي مع نسخ IPA وإدخال رقم المعاملة) -->
                <div id="sim-view-instapay" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-violet-500/10 text-violet-600 mx-auto flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">bolt</span>
                        </div>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">التحويل اللحظي عبر إنستاباي (InstaPay)</h5>
                            <p class="text-[10.5px] text-clinic-muted mt-1 leading-relaxed">
                                حوّل قيمة الكشف عبر تطبيق InstaPay، ثم اكتب الرقم المرجعي للتحويل لتأكيد الحجز فوراً.
                            </p>
                        </div>

                        <!-- Clinic IPA Account Info Box -->
                        <div class="bg-violet-50 dark:bg-violet-950/40 border border-violet-500/30 rounded-2xl p-3 text-right space-y-2">
                            <!-- IPA Row -->
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-clinic-muted font-bold text-[10px]">عنوان الدفع اللحظي (IPA):</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono font-black text-violet-700 dark:text-violet-300 text-xs dir-ltr select-all" id="instapay-ipa-address"></span>
                                    <button type="button" id="copy-instapay-ipa-btn" class="p-1 rounded-md text-violet-700 hover:bg-violet-500/10 transition-colors cursor-pointer" title="نسخ العنوان">
                                        <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Phone Row -->
                            <div class="flex items-center justify-between gap-1 pt-1 border-t border-violet-500/20">
                                <span class="text-clinic-muted font-bold text-[10px]">أو برقم الهاتف المسجل:</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono font-black text-clinic-text text-xs dir-ltr select-all" id="instapay-phone-number"></span>
                                    <button type="button" id="copy-instapay-phone-btn" class="p-1 rounded-md text-clinic-primary hover:bg-clinic-primary/10 transition-colors cursor-pointer" title="نسخ الرقم">
                                        <span class="material-symbols-outlined text-[15px]">content_copy</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Bank Name Row -->
                            <div class="flex items-center justify-between text-[10px] pt-1 border-t border-violet-500/20">
                                <span class="text-clinic-muted font-bold">الحساب البنكي:</span>
                                <span class="font-bold text-clinic-text text-[11px]">البنك الأهلي المصري (NBE)</span>
                            </div>
                        </div>

                        <!-- Reference Number Input -->
                        <div class="space-y-1.5 text-right">
                            <label class="text-[10px] font-bold text-clinic-muted block">الرقم المرجعي للتحويل (Reference / Txn ID):</label>
                            <div class="relative">
                                <input type="text"
                                       id="instapay-ref-input"
                                       value=""
                                       placeholder="مثال: IPN12345678"
                                       class="w-full bg-slate-50 dark:bg-slate-800/60 border border-clinic-border focus:border-violet-500 rounded-xl px-3 py-2 text-center text-xs font-mono font-bold text-clinic-text focus:outline-hidden"
                                       dir="ltr" />
                                <span class="material-symbols-outlined absolute left-2.5 top-2.5 text-[16px] text-clinic-muted">receipt_long</span>
                            </div>
                            <span class="text-[9.5px] text-clinic-muted block text-center">
                                ستجد هذا الرقم موضحاً في إيصال إتمام التحويل داخل تطبيق InstaPay
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 4. Fawry / Aman Kiosk View -->
                <div id="sim-view-kiosk" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-600 mx-auto flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">storefront</span>
                        </div>
                        <div>
                            <h5 class="text-xs font-black text-clinic-text">كود السداد عبر منافذ فوري وأمان</h5>
                            <p class="text-[10px] text-clinic-muted mt-1 leading-relaxed">توجّه لأي فرع أو كشك تحصيل معتمد وأعطِ الكود التالي للبائع لدفع الفاتورة</p>
                        </div>
                        <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-3">
                            <span class="text-[10px] text-amber-800 dark:text-amber-400 font-bold block mb-1">كود التحصيل الرقمي (Payment Code):</span>
                            <div class="flex items-center justify-center gap-2">
                                <span class="text-xl font-black font-mono text-amber-700 dark:text-amber-300 tracking-wider select-all" id="sim-kiosk-ref-code"></span>
                                <button type="button" id="copy-kiosk-code-btn" class="text-amber-700 hover:text-amber-900 dark:text-amber-300 p-1 rounded-lg cursor-pointer" title="نسخ الكود">
                                    <span class="material-symbols-outlined text-[16px]">content_copy</span>
                                </button>
                            </div>
                            <span class="text-[9px] text-clinic-muted block mt-1.5" id="sim-kiosk-expiry">صالح لمدة 24 ساعة من تاريخ الإصدار</span>
                        </div>
                    </div>
                </div>

                <!-- 5. ValU View -->
                <div id="sim-view-valu" class="hidden space-y-3">
                    <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border space-y-3">
                        <div class="flex items-center gap-2">
                            <div class="w-10 h-10 rounded-2xl bg-blue-500/10 text-blue-600 flex items-center justify-center font-black text-sm">
                                <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                            </div>
                            <div>
                                <h5 class="text-xs font-black text-clinic-text">تقسيط ميسر عبر فاليو (ValU)</h5>
                                <span class="text-[10px] text-clinic-muted">بدون مقدم وبدون مصاريف إدارية معتمدة</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-center">
                            <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-clinic-border">
                                <span class="text-[9px] text-clinic-muted block">القسط الشهري</span>
                                <span class="text-xs font-black text-clinic-primary font-mono" id="sim-valu-installment-amount"></span>
                            </div>
                            <div class="bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl border border-clinic-border">
                                <span class="text-[9px] text-clinic-muted block">مدة التقسيط</span>
                                <span class="text-xs font-black text-clinic-text">4 أشهر</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security Assurance Pill -->
                <div class="bg-emerald-500/10 rounded-xl p-2.5 border border-emerald-500/20 flex items-center gap-2 text-[9.5px] text-emerald-800 dark:text-emerald-300">
                    <span class="material-symbols-outlined text-[15px] shrink-0 text-emerald-600">verified</span>
                    <span>معاملة دفع مشفرة وآمنة 100% وفق أحدث المعايير المصرفية للبنك المركزي المصري.</span>
                </div>
            </div>

        </div>

        <!-- 🔹 3. Modal Actions Footer (ثابت بأسفل الشاشة) -->
        <div class="shrink-0 bg-clinic-card p-3 border-t border-clinic-border space-y-2 z-10">
            <button type="button"
                    id="paymob-confirm-payment-btn"
                    class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3 px-4 rounded-xl font-black text-xs shadow-md shadow-clinic-primary/20 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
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
    const loadingState = document.getElementById('paymob-loading-state');
    const liveWrapper = document.getElementById('paymob-live-iframe-wrapper');
    const liveIframe = document.getElementById('paymob-live-iframe');
    const externalCheckout = document.getElementById('paymob-external-checkout');
    const androidShell = navigator.userAgent.includes('NativePHP/Android DlinicApp');
    const simContent = document.getElementById('paymob-simulator-content');
    const unavailableState = document.getElementById('payment-unavailable-state');
    const modeBadge = document.getElementById('paymob-mode-badge');
    const copyKioskBtn = document.getElementById('copy-kiosk-code-btn');
    const successRedirectUrl = '{{ $finalSuccessUrl }}';

    let activeMethod = 'paymob_card';
    let activeTotal = {{ (int) $total }};
    let currentLiveUrl = null;
    let checkoutRequest = null;

    if (copyKioskBtn) {
        copyKioskBtn.addEventListener('click', function() {
            const code = document.getElementById('sim-kiosk-ref-code')?.textContent?.replace(/\s+/g, '') || '';
            if (code && navigator.clipboard) {
                navigator.clipboard.writeText(code).then(() => {
                    if (window.showToast) window.showToast('تم نسخ كود الدفع بنجاح!', 'success');
                });
            } else if (window.showToast) {
                window.showToast('كود السداد سيظهر بعد استلامه من بوابة الدفع الرسمية.', 'warning');
            }
        });
    }

    function openModal(detail) {
        if (!modal || !sheet) return;
        activeMethod = ({ card: 'paymob_card', wallet: 'paymob_wallet' }[detail.method] || detail.method || activeMethod);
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
        if (liveWrapper) liveWrapper.classList.add('hidden');
        if (simContent) simContent.classList.add('hidden');
        if (unavailableState) unavailableState.classList.add('hidden');
        if (loadingState) loadingState.classList.add('hidden');

        // The Android shell opens approved checkout in the system browser.
        if (androidShell) {
            initiatePaymentSession();
        } else if (activeMethod === 'paymob_wallet') {
            if (views.wallet) views.wallet.classList.remove('hidden');
            const walletInput = document.getElementById('wallet-phone-number');
            const display = document.getElementById('sim-wallet-phone-display');
            if (walletInput && display && walletInput.value.trim()) {
                display.textContent = walletInput.value.trim();
            }
            if (confirmBtnText) confirmBtnText.textContent = `تأكيد كود المحفظة وإتمام الحجز (${activeTotal} ج.م)`;
            if (modeBadge) modeBadge.textContent = 'محفظة إلكترونية';
            startWalletTimer();
            initiatePaymentSession();
        } else if (activeMethod === 'paymob_instapay') {
            if (views.instapay) views.instapay.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `تأكيد مرجع التحويل واعتماد الحجز (${activeTotal} ج.م)`;
            if (modeBadge) modeBadge.textContent = 'إنستاباي لحظي';
        } else if (activeMethod === 'paymob_kiosk') {
            if (views.kiosk) views.kiosk.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `حفظ كود الدفع ومتابعة الحجز`;
            if (modeBadge) modeBadge.textContent = 'منافذ التحصيل';
            initiatePaymentSession();
        } else if (activeMethod === 'paymob_valu') {
            if (views.valu) views.valu.classList.remove('hidden');
            const valUAmount = document.getElementById('sim-valu-installment-amount');
            if (valUAmount) {
                valUAmount.textContent = `${Math.round(activeTotal / 4)} ج.م / شهر`;
            }
            if (confirmBtnText) confirmBtnText.textContent = `تأكيد خطة التقسيط (${activeTotal} ج.م)`;
            if (modeBadge) modeBadge.textContent = 'تقسيط ميسر';
        } else if (activeMethod === 'moyasar_mada') {
            if (views.card) views.card.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `إتمام السداد ببطاقة مدى (${activeTotal} ر.س)`;
            if (modeBadge) modeBadge.textContent = 'مدى السعودية (Mada)';
            initiatePaymentSession();
        } else if (activeMethod === 'moyasar_applepay') {
            if (views.card) views.card.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `الدفع الفوري عبر Apple Pay (${activeTotal} ر.س)`;
            if (modeBadge) modeBadge.textContent = 'Apple Pay';
            initiatePaymentSession();
        } else if (activeMethod === 'moyasar_stcpay') {
            if (views.wallet) views.wallet.classList.remove('hidden');
            const stcInput = document.getElementById('stcpay-phone-number');
            const display = document.getElementById('sim-wallet-phone-display');
            if (stcInput && display && stcInput.value.trim()) {
                display.textContent = stcInput.value.trim();
            }
            if (confirmBtnText) confirmBtnText.textContent = `تأكيد كود STC Pay وإتمام الحجز (${activeTotal} ر.س)`;
            if (modeBadge) modeBadge.textContent = 'STC Pay';
            startWalletTimer();
            initiatePaymentSession();
        } else if (activeMethod === 'moyasar_sadad') {
            if (views.kiosk) views.kiosk.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `إصدار فاتورة سداد ومتابعة الحجز`;
            if (modeBadge) modeBadge.textContent = 'سداد للمدفوعات';
            initiatePaymentSession();
        } else if (activeMethod === 'moyasar_creditcard') {
            if (views.card) views.card.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `إتمام السداد بالبطاقة (${activeTotal} ر.س)`;
            if (modeBadge) modeBadge.textContent = 'بطاقة بنكية (Moyasar)';
            initiatePaymentSession();
        } else {
            // Card payment
            if (views.card) views.card.classList.remove('hidden');
            if (confirmBtnText) confirmBtnText.textContent = `إتمام السداد بالبطاقة (${activeTotal} ج.م)`;
            if (modeBadge) modeBadge.textContent = 'بطاقة بنكية';

            initiatePaymentSession();
        }

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0', 'pointer-events-none');
            sheet.classList.remove('translate-y-full');
        });
    }

    function initiatePaymentSession() {
        const showUnavailable = () => {
            if (loadingState) {
                loadingState.classList.add('hidden');
                loadingState.classList.remove('flex');
            }
            if (liveWrapper) liveWrapper.classList.add('hidden');
            if (simContent) simContent.classList.add('hidden');
            if (unavailableState) unavailableState.classList.remove('hidden');
            if (confirmBtn) confirmBtn.classList.add('hidden');
        };

        checkoutRequest?.abort();
        checkoutRequest = null;
        externalCheckout?.removeAttribute('href');
        externalCheckout?.classList.add('hidden');

        if (androidShell && !['paymob_card', 'paymob_wallet', 'paymob_cash'].includes(activeMethod)) {
            showUnavailable();
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const authToken = localStorage.getItem('myclinic_auth_token') || '';
        const clinicId = localStorage.getItem('myclinic_clinic_id') || '';
        const urlParams = new URLSearchParams(window.location.search);
        const paymobAppointmentId = Number.parseInt(urlParams.get('appointment_id') || '', 10);

        if (!authToken || !Number.isInteger(paymobAppointmentId) || paymobAppointmentId < 1) {
            if (loadingState) {
                loadingState.classList.add('hidden');
                loadingState.classList.remove('flex');
            }
            showUnavailable();
            return;
        }

        if (androidShell || activeMethod === 'paymob_card') {
            if (loadingState) {
                loadingState.classList.remove('hidden');
                loadingState.classList.add('flex');
            }
            if (simContent) simContent.classList.add('hidden');
        }

        const request = new AbortController();
        checkoutRequest = request;
        fetch('/mobile/booking/paymob/initiate', {
            method: 'POST',
            credentials: 'same-origin',
            signal: request.signal,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Authorization': `Bearer ${authToken}`,
                ...(clinicId ? { 'X-Clinic-ID': clinicId } : {})
            },
            body: JSON.stringify({
                method: activeMethod,
                appointment_id: paymobAppointmentId
            })
        })
        .then(res => res.json())
        .then(data => {
            if (checkoutRequest !== request || !modal.isConnected) return;
            if (loadingState) {
                loadingState.classList.add('hidden');
                loadingState.classList.remove('flex');
            }

            const hostedUrl = data.iframe_url || data.redirect_url;
            let safeHostedUrl = null;
            try {
                const parsedUrl = new URL(hostedUrl, window.location.origin);
                if (['https://eg.checkout.paymob.com', 'https://accept.paymob.com'].includes(parsedUrl.origin)
                    && !parsedUrl.username && !parsedUrl.password) {
                    safeHostedUrl = parsedUrl.href;
                }
            } catch (_) {}

            const isValidLiveSession = data.mode === 'production_live'
                && data.is_live === true
                && data.is_sandbox !== true
                && data.is_sandbox_mock !== true;
            const isValidSandboxSession = data.mode === 'sandbox_test'
                && data.is_sandbox === true
                && data.is_live === false
                && data.is_sandbox_mock === false;

            if (data.success === true && (isValidSandboxSession || (!androidShell && isValidLiveSession)) && safeHostedUrl) {
                currentLiveUrl = safeHostedUrl;
                if (androidShell && externalCheckout) {
                    liveIframe?.classList.add('hidden');
                    externalCheckout.href = safeHostedUrl;
                    externalCheckout.classList.remove('hidden');
                } else if (liveIframe) {
                    liveIframe.src = safeHostedUrl;
                }
                if (liveWrapper) liveWrapper.classList.remove('hidden');
                if (simContent) simContent.classList.add('hidden');
                if (unavailableState) unavailableState.classList.add('hidden');
                if (confirmBtn) confirmBtn.classList.add('hidden');
                if (modeBadge && isValidSandboxSession) modeBadge.textContent = 'بيئة اختبار Paymob (Sandbox)';
            } else {
                showUnavailable();
            }
        })
        .catch(() => {
            if (checkoutRequest === request && !request.signal.aborted && modal.isConnected) showUnavailable();
        });
    }

    function closeModal() {
        if (!modal || !sheet) return;
        checkoutRequest?.abort();
        checkoutRequest = null;
        currentLiveUrl = null;
        externalCheckout?.removeAttribute('href');
        sheet.classList.add('translate-y-full');
        modal.classList.add('opacity-0', 'pointer-events-none');
        setTimeout(() => {
            modal.classList.add('hidden');
            if (confirmBtn) confirmBtn.classList.remove('hidden');
            if (liveIframe) liveIframe.src = 'about:blank';
        }, 300);
    }

    window.addEventListener('paymob:open-iframe', function(e) {
        if (modal?.isConnected) openModal(e.detail || {});
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

    let timerInterval = null;
    function startWalletTimer() {
        if (timerInterval) clearInterval(timerInterval);
        let seconds = 119;
        const timerEl = document.getElementById('wallet-timer');
        if (!timerEl) return;
        timerInterval = setInterval(() => {
            if (seconds <= 0) {
                clearInterval(timerInterval);
                timerEl.textContent = '00:00 (انتهت الصلاحية)';
                return;
            }
            seconds--;
            const m = String(Math.floor(seconds / 60)).padStart(2, '0');
            const s = String(seconds % 60).padStart(2, '0');
            timerEl.textContent = `${m}:${s}`;
        }, 1000);
    }

    // InstaPay Copy Handlers
    const copyIpaBtn = document.getElementById('copy-instapay-ipa-btn');
    if (copyIpaBtn) {
        copyIpaBtn.addEventListener('click', function() {
            const ipa = document.getElementById('instapay-ipa-address')?.textContent?.trim() || '';
            if (!ipa || !navigator.clipboard) {
                if (window.showToast) window.showToast('بيانات InstaPay ستظهر بعد تهيئة بوابة الدفع للعيادة.', 'warning');
                return;
            }
            navigator.clipboard.writeText(ipa).then(() => {
                if (window.showToast) window.showToast('تم نسخ عنوان الدفع اللحظي (IPA) بنجاح', 'success');
            }).catch(() => {
                if (window.showToast) window.showToast(ipa, 'info');
            });
        });
    }

    const copyPhoneBtn = document.getElementById('copy-instapay-phone-btn');
    if (copyPhoneBtn) {
        copyPhoneBtn.addEventListener('click', function() {
            const phone = document.getElementById('instapay-phone-number')?.textContent?.trim() || '';
            if (!phone || !navigator.clipboard) {
                if (window.showToast) window.showToast('رقم الدفع سيظهر بعد تهيئة بوابة الدفع للعيادة.', 'warning');
                return;
            }
            navigator.clipboard.writeText(phone).then(() => {
                if (window.showToast) window.showToast('تم نسخ رقم الهاتف بنجاح', 'success');
            }).catch(() => {
                if (window.showToast) window.showToast(phone, 'info');
            });
        });
    }

    function navigateToBookingSuccess() {
        if (window.showToast) {
            window.showToast('تم تأكيد الدفع من بوابة العيادة.', 'success');
        }
        setTimeout(function() {
            const urlParams = new URLSearchParams(window.location.search);
            const destUrl = new URL(successRedirectUrl, window.location.origin);
            if (urlParams.has('booking_code')) destUrl.searchParams.set('booking_code', urlParams.get('booking_code'));
            if (urlParams.has('appointment_id')) destUrl.searchParams.set('appointment_id', urlParams.get('appointment_id'));

            window.location.href = destUrl.toString();
        }, 500);
    }

    async function verifyPaymentStatus() {
        const authToken = localStorage.getItem('myclinic_auth_token') || '';
        const clinicId = localStorage.getItem('myclinic_clinic_id') || '';
        const statusAppointmentId = Number.parseInt(new URLSearchParams(window.location.search).get('appointment_id') || '', 10);

        if (!authToken || !Number.isInteger(statusAppointmentId) || statusAppointmentId < 1) {
            if (window.showToast) window.showToast('تعذر التحقق من حالة السداد. أعد فتح الحجز من حسابك.', 'warning');
            return;
        }

        try {
            const response = await fetch(`/api/v1/appointments/${statusAppointmentId}/payment-status`, {
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${authToken}`,
                    ...(clinicId ? { 'X-Clinic-ID': clinicId } : {})
                }
            });
            const data = await response.json();

            if (response.ok && data?.is_paid === true) {
                navigateToBookingSuccess();
                return;
            }

            if (window.showToast) {
                window.showToast('لم تؤكد بوابة الدفع العملية بعد. سيتم عرض الحجز بحالة انتظار التأكيد.', 'warning');
            }
        } catch (error) {
            if (window.showToast) window.showToast('تعذر الاتصال بخدمة التحقق من الدفع. حاول مرة أخرى.', 'error');
        } finally {
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.classList.remove('opacity-80', 'pointer-events-none');
            }
            if (confirmBtnText) confirmBtnText.textContent = 'التحقق من حالة السداد';
        }
    }

    const manualSuccessBtn = document.getElementById('paymob-manual-success-btn');
    if (manualSuccessBtn) {
        manualSuccessBtn.addEventListener('click', function() {
            manualSuccessBtn.disabled = true;
            manualSuccessBtn.classList.add('opacity-70', 'pointer-events-none');
            verifyPaymentStatus().finally(() => {
                manualSuccessBtn.disabled = false;
                manualSuccessBtn.classList.remove('opacity-70', 'pointer-events-none');
            });
        });
    }

    // Intercept Paymob callback or completion events
    window.addEventListener('message', function(e) {
        if (androidShell || !modal?.isConnected || !currentLiveUrl || e.source !== liveIframe?.contentWindow
            || e.origin !== new URL(currentLiveUrl).origin) return;
        try {
            const dataStr = typeof e.data === 'string' ? e.data : JSON.stringify(e.data);
            if (dataStr.includes('APPROVED') || dataStr.includes('success=true') || dataStr.includes('transawy') || dataStr.includes('txn_response')) {
                verifyPaymentStatus();
            }
        } catch(err) {}
    });

    if (liveIframe) {
        liveIframe.addEventListener('load', function() {
            try {
                const cur = liveIframe.contentWindow.location.href;
                if (cur.includes('transawy') || cur.includes('success=true') || cur.includes('txn_response_code=APPROVED')) {
                    verifyPaymentStatus();
                }
            } catch(err) {}
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            if (activeMethod === 'paymob_wallet') {
                const otpInput = document.getElementById('wallet-otp-input');
                if (otpInput && otpInput.value.trim().length < 4) {
                    if (window.showToast) window.showToast('يرجى إدخال رمز التحقق OTP المكون من 6 أرقام', 'warning');
                    otpInput.focus();
                    return;
                }
            } else if (activeMethod === 'paymob_instapay') {
                const refInput = document.getElementById('instapay-ref-input');
                if (refInput && !refInput.value.trim()) {
                    if (window.showToast) window.showToast('يرجى إدخال الرقم المرجعي للتحويل لتأكيد الحجز', 'warning');
                    refInput.focus();
                    return;
                }
            }

            confirmBtn.disabled = true;
            confirmBtn.classList.add('opacity-80', 'pointer-events-none');
            if (confirmBtnText) confirmBtnText.textContent = 'جاري التحقق وتوثيق الحجز...';

            verifyPaymentStatus();
        });
    }
})();
</script>
