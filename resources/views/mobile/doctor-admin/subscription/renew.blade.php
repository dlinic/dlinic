<x-mobile.layout :activeTab="'subscription'">
    <x-slot:title>{{ __('تجديد اشتراك العيادة |') }} {{ $data['clinic']->name }}</x-slot:title>

    @php
        $monthlyPrice = (float) ($data['monthly_total'] ?? 0);
        $defaultMonths = (int) old('months_count', 1);
        $defaultStartsAt = old('starts_at', $data['default_starts_at']);
        $paymentMethods = $data['payment_methods'] ?? [];
        $defaultMethod = old('payment_method', $paymentMethods[0]['id'] ?? 'card');
    @endphp

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.doctor-admin.subscription')"
            :title="__('تجديد اشتراك العيادة')"
            :subtitle="__('تحديد المدة، مراجعة التواريخ، والسداد عبر Paymob')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar">

            @if (session('error'))
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- ملخص الباقة الحالية -->
            <div class="bg-gradient-to-br from-clinic-card via-clinic-card to-clinic-primary/5 rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[20px]">workspace_premium</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ __('الباقة التي سيتم تجديدها') }}</span>
                            <h3 class="text-xs font-black text-clinic-text">{{ $data['package']?->name ?? __('الباقة الحالية') }}</h3>
                        </div>
                    </div>
                    <div class="text-left">
                        <span class="text-[9.5px] text-clinic-muted font-bold block">{{ __('السعر الشهري') }}</span>
                        <strong class="text-xs font-black font-mono text-clinic-primary">{{ number_format($monthlyPrice, 2) }} {{ __('ج.م') }}</strong>
                    </div>
                </div>
                @if ($data['extra_monthly_sum'] > 0)
                    <div class="bg-clinic-bg-subtle rounded-xl px-3 py-2 border border-clinic-border/60 text-[10px] text-clinic-muted font-bold">
                        {{ __('يشمل سعر الباقة (') }}{{ number_format((float) $data['package_base_price'], 2) }} {{ __('ج.م) + الميزات الشهرية المضافة (') }}{{ number_format((float) $data['extra_monthly_sum'], 2) }} {{ __('ج.م).') }}
                    </div>
                @endif
            </div>

            <form action="{{ route('mobile.doctor-admin.subscription.renew.pay') }}" method="POST" id="renew-subscription-form" class="space-y-4">
                @csrf

                <!-- 1. اختيار المدة -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">date_range</span>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('1. مدة التجديد (بالشهور)') }}</h4>
                    </div>

                    <div class="grid grid-cols-5 gap-1.5" id="renew-duration-chips">
                        @foreach ([1 => __('شهر'), 2 => __('شهرين'), 3 => __('3 شهور'), 6 => __('6 شهور'), 12 => __('سنة')] as $mVal => $mLabel)
                            <button type="button"
                                    data-months="{{ $mVal }}"
                                    data-on-click="setRenewMonths({{ $mVal }})"
                                    class="renew-month-chip py-2 px-1 rounded-xl border text-[10.5px] font-black transition-all cursor-pointer {{ $defaultMonths === $mVal ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-bg-subtle text-clinic-text border-clinic-border hover:border-clinic-primary/40' }}">
                                {{ $mLabel }}
                            </button>
                        @endforeach
                    </div>

                    <div class="space-y-1">
                        <label for="months_count" class="text-[10.5px] font-black text-clinic-muted block">{{ __('أو أدخل عدد الشهور يدوياً (من 1 إلى 120 شهر):') }}</label>
                        <input type="number" id="months_count" name="months_count" min="1" max="120" required
                               value="{{ $defaultMonths }}"
                               data-on-input="recalculateRenewPreview()"
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-black font-mono text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                </div>

                <!-- 2. التواريخ والـ Validation -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">event</span>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('2. تاريخ بداية ونهاية التجديد') }}</h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="starts_at" class="text-[10.5px] font-black text-clinic-muted block">{{ __('من تاريخ (البداية)') }}</label>
                            <input type="date" id="starts_at" name="starts_at" required
                                   min="{{ $data['min_starts_at'] }}"
                                   value="{{ $defaultStartsAt }}"
                                   data-on-change="recalculateRenewPreview()"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold font-mono text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>

                        <div class="space-y-1">
                            <label class="text-[10.5px] font-black text-clinic-muted block">{{ __('إلى تاريخ (محسوب تلقائياً)') }}</label>
                            <div id="renew-calculated-end-date"
                                 class="w-full bg-clinic-bg-subtle/70 border border-clinic-border rounded-xl px-3 py-2 text-xs font-black font-mono text-emerald-600 dark:text-emerald-400">
                                --
                            </div>
                        </div>
                    </div>

                    <div class="bg-clinic-primary-soft rounded-xl p-2.5 border border-clinic-primary/20 flex items-start gap-2 text-[10px] font-bold text-clinic-primary">
                        <span class="material-symbols-outlined text-[15px] shrink-0 mt-0.5">info</span>
                        <span>{{ __('يبدأ التجديد تلقائياً من تاريخ نهاية الاشتراك الحالي (أو اليوم إذا كان منتهياً) مع التحقق من عدم تداخل الفترات.') }}</span>
                    </div>
                </div>

                <!-- 3. وسيلة الدفع عبر Paymob والملخص المالي -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">payments</span>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('3. وسيلة الدفع عبر Paymob للمنصة') }}</h4>
                    </div>

                    @if (count($paymentMethods) > 0)
                        <div class="space-y-2">
                            @foreach ($paymentMethods as $method)
                                <label class="flex items-center justify-between gap-3 p-3 rounded-2xl border cursor-pointer transition-all bg-clinic-bg-subtle border-clinic-border/70 has-[:checked]:bg-clinic-primary/10 has-[:checked]:border-clinic-primary">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-9 h-9 rounded-xl bg-clinic-card border border-clinic-border flex items-center justify-center text-clinic-primary shrink-0">
                                            <span class="material-symbols-outlined text-[19px]">{{ $method['icon'] }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-xs font-black text-clinic-text block">{{ $method['title'] }}</span>
                                            <span class="text-[9.5px] text-clinic-muted font-medium block truncate">{{ $method['subtitle'] }}</span>
                                        </div>
                                    </div>
                                    <input type="radio" name="payment_method" value="{{ $method['id'] }}"
                                           {{ $defaultMethod === $method['id'] ? 'checked' : '' }}
                                           class="accent-clinic-primary w-4 h-4 shrink-0" />
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-3 text-amber-700 dark:text-amber-300 text-xs font-bold flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">warning</span>
                            <span>{{ __('بوابة الدفع الإلكتروني للمنصة غير مفعّلة حالياً من قِبل الإدارة.') }}</span>
                        </div>
                    @endif

                    <!-- الإجمالي النهائي -->
                    <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border flex items-center justify-between">
                        <div>
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ __('المبلغ الإجمالي المطلوب سداده') }}</span>
                            <span id="renew-months-summary" class="text-[10px] text-clinic-muted font-medium">{{ __('عن') }} {{ $defaultMonths }} {{ __('شهر') }}</span>
                        </div>
                        <div class="text-lg font-black font-mono text-emerald-600 dark:text-emerald-400">
                            <span id="renew-total-amount">{{ number_format($monthlyPrice * $defaultMonths, 2, '.', '') }}</span> <small class="text-xs font-cairo">{{ __('ج.م') }}</small>
                        </div>
                    </div>
                </div>

                @if (count($paymentMethods) > 0)
                    <button type="submit" id="renew-submit-btn"
                            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-sm hover:shadow-md transition-all active:scale-[0.98] disabled:opacity-60 flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">lock</span>
                        <span id="renew-submit-label">{{ __('ادفع الآن عبر Paymob وأصدر الفاتورة') }}</span>
                    </button>
                @endif
            </form>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const monthlyPrice = {{ $monthlyPrice }};

            window.setRenewMonths = function (months) {
                const input = document.getElementById('months_count');
                if (input) {
                    input.value = months;
                }
                recalculateRenewPreview();
            };

            window.recalculateRenewPreview = function () {
                const input = document.getElementById('months_count');
                const startsInput = document.getElementById('starts_at');
                const endEl = document.getElementById('renew-calculated-end-date');
                const totalEl = document.getElementById('renew-total-amount');
                const summaryEl = document.getElementById('renew-months-summary');

                if (!input) return;

                let months = parseInt(input.value || '1', 10);
                if (isNaN(months) || months < 1) months = 1;
                if (months > 120) months = 120;

                document.querySelectorAll('.renew-month-chip').forEach(function (chip) {
                    const chipMonths = parseInt(chip.getAttribute('data-months') || '0', 10);
                    if (chipMonths === months) {
                        chip.className = 'renew-month-chip py-2 px-1 rounded-xl border text-[10.5px] font-black transition-all cursor-pointer bg-clinic-primary text-white border-clinic-primary shadow-xs';
                    } else {
                        chip.className = 'renew-month-chip py-2 px-1 rounded-xl border text-[10.5px] font-black transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-text border-clinic-border hover:border-clinic-primary/40';
                    }
                });

                if (totalEl) {
                    totalEl.textContent = (monthlyPrice * months).toFixed(2);
                }
                if (summaryEl) {
                    summaryEl.textContent = {{ \Illuminate\Support\Js::from(__('عن ')) }} + months + {{ \Illuminate\Support\Js::from(__(' شهر')) }};
                }

                if (endEl && startsInput && startsInput.value) {
                    const parts = startsInput.value.split('-');
                    if (parts.length === 3) {
                        const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                        if (!isNaN(d.getTime())) {
                            d.setMonth(d.getMonth() + months);
                            const y = d.getFullYear();
                            const mo = String(d.getMonth() + 1).padStart(2, '0');
                            const da = String(d.getDate()).padStart(2, '0');
                            endEl.textContent = y + '-' + mo + '-' + da;
                        }
                    }
                }
            };

            const form = document.getElementById('renew-subscription-form');
            if (form) {
                form.addEventListener('submit', function () {
                    const btn = document.getElementById('renew-submit-btn');
                    const lbl = document.getElementById('renew-submit-label');
                    if (btn) btn.disabled = true;
                    if (lbl) lbl.textContent = {{ \Illuminate\Support\Js::from(__('جارٍ التحويل لبوابة Paymob...')) }};
                });
            }

            recalculateRenewPreview();
        })();
    </script>
</x-mobile.layout>
