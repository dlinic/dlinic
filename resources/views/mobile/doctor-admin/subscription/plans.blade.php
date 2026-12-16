<x-mobile.layout :activeTab="'subscription'">
    <x-slot:title>{{ __('الباقات والمميزات المتاحة |') }} {{ $data['clinic']->name }}</x-slot:title>

    @php
        $paymentMethods = $data['payment_methods'] ?? [];
        $defaultMethod = $paymentMethods[0]['id'] ?? 'card';
        $afterCurrentStart = $data['suggested_renewal_start'] ?? now()->format('Y-m-d');
        $extraMonthlySum = (float) ($data['extra_monthly_sum'] ?? 0);
        $isTrial = (bool) ($data['is_trial'] ?? false);
        $isAwaitingKyc = (bool) ($data['is_awaiting_kyc'] ?? false);
        $bundleableFeatures = collect($data['features'] ?? [])->filter(fn ($f) => ! empty($f['bundleable']))->values()->all();
    @endphp

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.doctor-admin.subscription')"
            :title="__('الباقات والمميزات الإضافية')"
            :subtitle="__('اشترك في باقة جديدة أو فعّل ميزات إضافية لعيادتك')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- شريط التبويب بين الباقات والمميزات (كل واحدة لوحدها) -->
        <div class="px-4 py-2.5 bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 sticky top-0 z-20">
            <div class="grid grid-cols-2 gap-2 bg-clinic-bg-subtle p-1 rounded-2xl border border-clinic-border">
                <button type="button" id="tab-btn-packages" data-on-click="switchPlansTab('packages')"
                        class="py-2 px-3 rounded-xl text-[11px] font-black transition-all flex items-center justify-center gap-1.5 cursor-pointer bg-clinic-primary text-white shadow-xs">
                    <span class="material-symbols-outlined text-[16px]">workspace_premium</span>
                    <span>{{ __('الباقات المتاحة (') }}{{ count($data['packages']) }})</span>
                </button>
                <button type="button" id="tab-btn-features" data-on-click="switchPlansTab('features')"
                        class="py-2 px-3 rounded-xl text-[11px] font-black transition-all flex items-center justify-center gap-1.5 cursor-pointer text-clinic-muted hover:text-clinic-text">
                    <span class="material-symbols-outlined text-[16px]">extension</span>
                    <span>{{ __('المميزات الإضافية (') }}{{ count($data['features']) }})</span>
                </button>
            </div>
        </div>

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

            @if (count($paymentMethods) === 0)
                <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-3 text-amber-700 dark:text-amber-300 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">warning</span>
                    <span>{{ __('بوابة Paymob للمنصة غير مفعّلة حالياً من قِبل الإدارة، يرجى التواصل مع الدعم الفني.') }}</span>
                </div>
            @endif

            <!-- 🌟 القسم الأول: الباقات التجارية المتاحة -->
            <section id="section-packages" class="space-y-3">
                @foreach ($data['packages'] as $pkg)
                    <div class="bg-clinic-card rounded-3xl p-4 border {{ $pkg['is_current'] ? 'border-clinic-primary ring-2 ring-clinic-primary/15' : 'border-clinic-border' }} shadow-2xs space-y-3">
                        <div class="flex items-start justify-between gap-2 border-b border-clinic-border/50 pb-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-sm font-black text-clinic-text">{{ $pkg['name'] }}</h3>
                                    @if ($pkg['is_current'])
                                        <span class="px-2 py-0.5 rounded-full bg-clinic-primary/15 text-clinic-primary border border-clinic-primary/25 text-[9.5px] font-black">
                                            {{ __('باقتك الحالية') }}
                                        </span>
                                    @endif
                                </div>
                                @if (!empty($pkg['description']))
                                    <p class="text-[10.5px] text-clinic-muted font-medium leading-relaxed">{{ $pkg['description'] }}</p>
                                @endif
                            </div>

                            <div class="text-left shrink-0 bg-clinic-bg-subtle px-3 py-1.5 rounded-2xl border border-clinic-border/70">
                                <strong class="text-sm font-black font-mono text-clinic-primary block">{{ number_format($pkg['price'], 2) }}</strong>
                                <span class="text-[9px] text-clinic-muted font-bold block">{{ __('ج.م /') }} {{ $pkg['billing_cycle'] === 'yearly' ? __('سنة') : __('شهر') }}</span>
                            </div>
                        </div>

                        <!-- ميزات الباقة -->
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-black text-clinic-muted block">{{ __('المميزات المشمولة في الباقة (') }}{{ count($pkg['features']) }}):</span>
                            <div class="grid grid-cols-1 gap-1.5">
                                @forelse ($pkg['features'] as $f)
                                    <div class="flex items-center gap-2 text-[11px] font-bold text-clinic-text bg-clinic-bg-subtle/70 px-2.5 py-1.5 rounded-xl border border-clinic-border/40">
                                        <span class="material-symbols-outlined text-[15px] text-emerald-500 shrink-0">check_circle</span>
                                        <span class="truncate">{{ $f['name'] }}</span>
                                    </div>
                                @empty
                                    <span class="text-[10px] text-clinic-muted">{{ __('باقة أساسية بدون ميزات إضافية.') }}</span>
                                @endforelse
                            </div>
                        </div>

                        @if (count($paymentMethods) > 0 && $pkg['price'] > 0)
                            @if ($pkg['is_current'])
                                <a href="{{ route('mobile.doctor-admin.subscription.renew') }}"
                                   class="w-full py-2.5 px-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/30 text-xs font-black transition-all flex items-center justify-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px]">autorenew</span>
                                    <span>{{ __('تجديد الباقة الحالية') }}</span>
                                </a>
                            @else
                                <button type="button"
                                        data-package="{{ json_encode($pkg, JSON_UNESCAPED_UNICODE) }}"
                                        data-on-click="openPackageCheckoutModal(this)"
                                        class="w-full py-2.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-xs hover:shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">swap_horiz</span>
                                    <span>{{ __('اختيار والاشتراك في هذه الباقة') }}</span>
                                </button>
                            @endif
                        @endif
                    </div>
                @endforeach
            </section>

            <!-- 🧩 القسم الثاني: المميزات الإضافية المستقلة (Add-ons) -->
            <section id="section-features" class="space-y-3 hidden">
                @if ($isTrial || $isAwaitingKyc)
                    <div class="bg-amber-500/10 rounded-2xl p-3 border border-amber-500/30 flex items-start gap-2 text-amber-700 dark:text-amber-300 text-[10.5px] font-bold">
                        <span class="material-symbols-outlined text-[17px] shrink-0 mt-0.5">info</span>
                        <span>{{ __('في الحساب التجريبي لا يمكن شراء ميزة إضافية لوحدها بدون باقة. اختر باقة من تبويب «الباقات المتاحة» ويمكنك تحديد أي ميزات إضافية معها في نفس الفاتورة.') }}</span>
                    </div>
                @else
                    <div class="bg-clinic-primary-soft rounded-2xl p-3 border border-clinic-primary/25 flex items-start gap-2 text-clinic-primary text-[10.5px] font-bold">
                        <span class="material-symbols-outlined text-[17px] shrink-0 mt-0.5">info</span>
                        <span>{{ __('يمكنك إضافة أي ميزة إضافية مباشرة على باقتك الحالية، وتُفعّل تلقائياً فور إتمام الدفع عبر Paymob.') }}</span>
                    </div>
                @endif

                @foreach ($data['features'] as $feat)
                    <div class="bg-clinic-card rounded-3xl p-4 border {{ $feat['is_enabled'] ? 'border-emerald-500/30' : 'border-clinic-border' }} shadow-2xs space-y-3">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-2xl {{ $feat['is_enabled'] ? 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20' : 'bg-amber-500/10 text-amber-600 border-amber-500/20' }} flex items-center justify-center border shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">extension</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="text-xs font-black text-clinic-text">{{ $feat['name'] }}</h4>
                                        @if ($feat['is_enabled'])
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[9px] font-black">
                                                {{ $feat['in_current_package'] ? __('مشمولة في باقتك') : __('مفعّلة بعيادتك') }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 text-[9px] font-black">
                                                {{ $feat['is_one_time'] ? __('دفعة واحدة (دائمة)') : __('اشتراك شهري') }}
                                            </span>
                                        @endif
                                    </div>
                                    @if (!empty($feat['description']))
                                        <p class="text-[10.5px] text-clinic-muted font-medium leading-relaxed mt-1">{{ $feat['description'] }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="text-left shrink-0 bg-clinic-bg-subtle px-2.5 py-1.5 rounded-xl border border-clinic-border/70">
                                <strong class="text-xs font-black font-mono text-clinic-primary block">{{ number_format($feat['price'], 2) }}</strong>
                                <span class="text-[8.5px] text-clinic-muted font-bold block">{{ $feat['is_one_time'] ? __('ج.م مرة واحدة') : __('ج.م / شهر') }}</span>
                            </div>
                        </div>

                        @if ($feat['can_purchase'] && count($paymentMethods) > 0)
                            <button type="button"
                                    data-feature="{{ json_encode($feat, JSON_UNESCAPED_UNICODE) }}"
                                    data-on-click="openFeatureCheckoutModal(this)"
                                    class="w-full py-2.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-xs hover:shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">add_circle</span>
                                <span>{{ __('إضافة وتفعيل على باقتي الحالية') }}</span>
                            </button>
                        @endif
                    </div>
                @endforeach
            </section>
        </div>

        <!-- 🔹 Modals Slot (Inside Phone Shell) -->
        <x-slot:modals>
            <!-- مودال الاشتراك في باقة جديدة -->
            <div id="package-checkout-modal" class="hidden absolute inset-0 bg-slate-900/65 backdrop-blur-xs z-[70] flex items-end justify-center">
                <div class="w-full max-h-[88%] overflow-y-auto bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 text-start">
                    <div class="w-12 h-1.5 bg-slate-300 dark:bg-slate-700 rounded-full mx-auto -mt-1"></div>

                    <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                        <div>
                            <h3 id="pkg-modal-title" class="text-xs font-black text-clinic-text">{{ __('الاشتراك في باقة') }}</h3>
                            <span id="pkg-modal-subtitle" class="text-[10px] text-clinic-muted font-bold block"></span>
                        </div>
                        <button type="button" data-on-click="closePackageCheckoutModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>

                    <form action="{{ route('mobile.doctor-admin.subscription.plans.checkout') }}" method="POST" id="package-checkout-form" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="checkout_type" value="package">
                        <input type="hidden" name="package_id" id="pkg-modal-id" value="">

                        <!-- المدة -->
                        <div class="space-y-1.5">
                            <label class="text-[10.5px] font-black text-clinic-text block">{{ __('مدة الاشتراك (عدد الشهور)') }}</label>
                            <div class="grid grid-cols-4 gap-1.5">
                                @foreach ([1 => __('شهر'), 3 => __('3 شهور'), 6 => __('6 شهور'), 12 => __('سنة')] as $mVal => $mLbl)
                                    <button type="button" data-on-click="setPackageMonths({{ $mVal }})"
                                            class="pkg-month-chip py-1.5 rounded-xl border text-[10.5px] font-black cursor-pointer {{ $mVal === 1 ? 'bg-clinic-primary text-white border-clinic-primary' : 'bg-clinic-bg-subtle text-clinic-text border-clinic-border' }}"
                                            data-months="{{ $mVal }}">
                                        {{ $mLbl }}
                                    </button>
                                @endforeach
                            </div>
                            <input type="number" name="months_count" id="pkg-months-input" min="1" max="120" required value="1"
                                   data-on-input="recalculatePackageModal()"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-black font-mono text-clinic-text" />
                        </div>

                        <!-- ميزات إضافية اختيارية مع الباقة (للحساب التجريبي فقط؛ العيادة الفعلية تشتري الإضافات منفردة) -->
                        @if ($isTrial && count($bundleableFeatures) > 0)
                            <div id="pkg-addons-wrapper" class="space-y-1.5">
                                <label class="text-[10.5px] font-black text-clinic-text block">{{ __('مميزات إضافية مع الباقة (اختياري)') }}</label>
                                <div class="space-y-1.5 max-h-40 overflow-y-auto pr-0.5">
                                    @foreach ($bundleableFeatures as $bf)
                                        <label class="pkg-addon-item flex items-center justify-between gap-2 p-2.5 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer"
                                               data-feature-id="{{ $bf['id'] }}">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" name="addon_feature_ids[]" value="{{ $bf['id'] }}"
                                                       data-addon-price="{{ $bf['price'] }}"
                                                       data-addon-one-time="{{ $bf['is_one_time'] ? '1' : '0' }}"
                                                       data-on-change="recalculatePackageModal()"
                                                       class="pkg-addon-checkbox w-4 h-4 accent-clinic-primary rounded shrink-0" />
                                                <span class="text-[11px] font-bold text-clinic-text truncate">{{ $bf['name'] }}</span>
                                            </div>
                                            <span class="text-[10px] font-black font-mono text-clinic-primary shrink-0">
                                                +{{ number_format($bf['price'], 0) }} {{ $bf['is_one_time'] ? __('ج.م مرة') : __('ج.م/ش') }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- توقيت التفعيل -->
                        @if ($isTrial)
                            <input type="hidden" name="activation_mode" value="immediate">
                            <div class="bg-sky-500/10 border border-sky-500/25 rounded-2xl p-3 text-[10.5px] font-bold text-sky-700 dark:text-sky-300 leading-relaxed flex items-start gap-2">
                                <span class="material-symbols-outlined text-[17px] shrink-0 mt-0.5">verified_user</span>
                                <span>{{ __('بعد إتمام الدفع وموافقة الإدارة على أوراق النقابة، يتحول حسابك فوراً لحساب فعلي (Live) وتبدأ مدة اشتراكك المدفوعة بالكامل من يوم الموافقة.') }}</span>
                            </div>
                        @else
                        <div class="space-y-2">
                            <label class="text-[10.5px] font-black text-clinic-text block">{{ __('توقيت تفعيل الباقة الجديدة') }}</label>

                            <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition-all bg-clinic-bg-subtle border-clinic-border has-[:checked]:bg-clinic-primary/10 has-[:checked]:border-clinic-primary">
                                <input type="radio" name="activation_mode" value="after_current" checked data-on-change="toggleImmediateWarning()" class="mt-0.5 accent-clinic-primary" />
                                <div>
                                    <span class="text-xs font-black text-clinic-text block">{{ __('تبدأ بعد انتهاء الفاتورة الحالية (الموصى به)') }}</span>
                                    <span class="text-[9.5px] text-clinic-muted font-medium block">{{ __('تبدأ بتاريخ') }} {{ $afterCurrentStart }} {{ __('حفاظاً على مدتك الحالية المدفوعة.') }}</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition-all bg-clinic-bg-subtle border-clinic-border has-[:checked]:bg-amber-500/10 has-[:checked]:border-amber-500">
                                <input type="radio" name="activation_mode" value="immediate" id="pkg-mode-immediate" data-on-change="toggleImmediateWarning()" class="mt-0.5 accent-amber-500" />
                                <div>
                                    <span class="text-xs font-black text-clinic-text block">{{ __('تبدأ فوراً من تاريخ الدفع (اليوم)') }}</span>
                                    <span class="text-[9.5px] text-clinic-muted font-medium block">{{ __('تفعيل ميزات الباقة الجديدة مباشرة بمجرد سداد الفاتورة.') }}</span>
                                </div>
                            </label>

                            <!-- تنبيه وإقرار عدم المسؤولية عن فرق السعر -->
                            <div id="pkg-immediate-warning" class="hidden bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 space-y-2">
                                <div class="flex items-start gap-2 text-rose-600 dark:text-rose-400 text-[10.5px] font-black leading-relaxed">
                                    <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">warning</span>
                                    <span>{{ __('تنبيه صريح: في حالة اختيار التفعيل الفوري، المنصة غير مسؤولة عن أي فرق مالي أو تعويض عن الأيام المتبقية من الباقة الحالية.') }}</span>
                                </div>
                                <label class="flex items-center gap-2 text-[11px] font-black text-clinic-text cursor-pointer">
                                    <input type="checkbox" name="acknowledge_no_refund" id="pkg-ack-checkbox" value="1"
                                           data-on-change="updatePackageSubmitState()" class="w-4 h-4 accent-rose-600 rounded" />
                                    <span>{{ __('أقر وأوافق على بدء الباقة فوراً وعدم مطالبة المنصة بأي فرق مالي.') }}</span>
                                </label>
                            </div>
                        </div>
                        @endif

                        <!-- وسيلة الدفع -->
                        <div class="space-y-1.5">
                            <label class="text-[10.5px] font-black text-clinic-text block">{{ __('وسيلة الدفع عبر Paymob') }}</label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($paymentMethods as $method)
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer bg-clinic-bg-subtle border-clinic-border has-[:checked]:bg-clinic-primary/10 has-[:checked]:border-clinic-primary">
                                        <input type="radio" name="payment_method" value="{{ $method['id'] }}" {{ $defaultMethod === $method['id'] ? 'checked' : '' }} class="accent-clinic-primary" />
                                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">{{ $method['icon'] }}</span>
                                        <span class="text-[10.5px] font-black text-clinic-text truncate">{{ $method['id'] === 'wallet' ? __('محفظة') : __('بطاقة بنكية') }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border flex items-center justify-between">
                            <span class="text-xs font-bold text-clinic-muted">{{ __('الإجمالي المطلوب:') }}</span>
                            <strong id="pkg-modal-total" class="text-base font-black font-mono text-emerald-600 dark:text-emerald-400">{{ __('0.00 ج.م') }}</strong>
                        </div>

                        <button type="submit" id="pkg-submit-btn"
                                class="w-full py-3 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-sm disabled:opacity-50 cursor-pointer">
                            {{ __('متابعة والدفع عبر Paymob') }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- مودال شراء ميزة إضافية -->
            <div id="feature-checkout-modal" class="hidden absolute inset-0 bg-slate-900/65 backdrop-blur-xs z-[70] flex items-end justify-center">
                <div class="w-full max-h-[85%] overflow-y-auto bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 text-start">
                    <div class="w-12 h-1.5 bg-slate-300 dark:bg-slate-700 rounded-full mx-auto -mt-1"></div>

                    <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                        <div>
                            <h3 id="feat-modal-title" class="text-xs font-black text-clinic-text">{{ __('تفعيل ميزة إضافية') }}</h3>
                            <span id="feat-modal-subtitle" class="text-[10px] text-clinic-muted font-bold block"></span>
                        </div>
                        <button type="button" data-on-click="closeFeatureCheckoutModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>

                    <form action="{{ route('mobile.doctor-admin.subscription.plans.checkout') }}" method="POST" id="feature-checkout-form" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="checkout_type" value="feature">
                        <input type="hidden" name="feature_id" id="feat-modal-id" value="">

                        <div id="feat-months-wrapper" class="space-y-1.5">
                            <label class="text-[10.5px] font-black text-clinic-text block">{{ __('مدة التفعيل المبدئية (بالشهور)') }}</label>
                            <input type="number" name="months_count" id="feat-months-input" min="1" max="120" value="1"
                                   data-on-input="recalculateFeatureModal()"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-black font-mono text-clinic-text" />
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[10.5px] font-black text-clinic-text block">{{ __('وسيلة الدفع عبر Paymob') }}</label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($paymentMethods as $method)
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer bg-clinic-bg-subtle border-clinic-border has-[:checked]:bg-clinic-primary/10 has-[:checked]:border-clinic-primary">
                                        <input type="radio" name="payment_method" value="{{ $method['id'] }}" {{ $defaultMethod === $method['id'] ? 'checked' : '' }} class="accent-clinic-primary" />
                                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">{{ $method['icon'] }}</span>
                                        <span class="text-[10.5px] font-black text-clinic-text truncate">{{ $method['id'] === 'wallet' ? __('محفظة') : __('بطاقة بنكية') }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border flex items-center justify-between">
                            <span class="text-xs font-bold text-clinic-muted">{{ __('المبلغ المطلوب:') }}</span>
                            <strong id="feat-modal-total" class="text-base font-black font-mono text-emerald-600 dark:text-emerald-400">{{ __('0.00 ج.م') }}</strong>
                        </div>

                        <button type="submit" id="feat-submit-btn"
                                class="w-full py-3 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-sm disabled:opacity-50 cursor-pointer">
                            {{ __('سداد عبر Paymob وتفعيل الميزة') }}
                        </button>
                    </form>
                </div>
            </div>
        </x-slot:modals>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const defaultExtraMonthlySum = {{ $extraMonthlySum }};
            let currentPackagePrice = 0;
            let currentPackageExtraMonthly = defaultExtraMonthlySum;
            let currentFeaturePrice = 0;
            let currentFeatureOneTime = false;

            window.switchPlansTab = function (tab) {
                const pkgSec = document.getElementById('section-packages');
                const featSec = document.getElementById('section-features');
                const pkgBtn = document.getElementById('tab-btn-packages');
                const featBtn = document.getElementById('tab-btn-features');
                if (!pkgSec || !featSec || !pkgBtn || !featBtn) return;

                if (tab === 'features') {
                    pkgSec.classList.add('hidden');
                    featSec.classList.remove('hidden');
                    featBtn.className = 'py-2 px-3 rounded-xl text-[11px] font-black transition-all flex items-center justify-center gap-1.5 cursor-pointer bg-clinic-primary text-white shadow-xs';
                    pkgBtn.className = 'py-2 px-3 rounded-xl text-[11px] font-black transition-all flex items-center justify-center gap-1.5 cursor-pointer text-clinic-muted hover:text-clinic-text';
                } else {
                    featSec.classList.add('hidden');
                    pkgSec.classList.remove('hidden');
                    pkgBtn.className = 'py-2 px-3 rounded-xl text-[11px] font-black transition-all flex items-center justify-center gap-1.5 cursor-pointer bg-clinic-primary text-white shadow-xs';
                    featBtn.className = 'py-2 px-3 rounded-xl text-[11px] font-black transition-all flex items-center justify-center gap-1.5 cursor-pointer text-clinic-muted hover:text-clinic-text';
                }
            };

            window.openPackageCheckoutModal = function (btn) {
                const pkg = JSON.parse(btn.getAttribute('data-package') || '{}');
                currentPackagePrice = parseFloat(pkg.price || 0);
                currentPackageExtraMonthly = pkg.extra_monthly_sum !== undefined ? parseFloat(pkg.extra_monthly_sum) : defaultExtraMonthlySum;
                document.getElementById('pkg-modal-id').value = pkg.id || '';
                document.getElementById('pkg-modal-title').textContent = {{ \Illuminate\Support\Js::from(__('الاشتراك في: ')) }} + (pkg.name || '');
                document.getElementById('pkg-modal-subtitle').textContent = {{ \Illuminate\Support\Js::from(__('السعر الأساسي: ')) }} + currentPackagePrice.toFixed(2) + {{ \Illuminate\Support\Js::from(__(' ج.م / شهر')) }};
                document.getElementById('pkg-months-input').value = 1;

                // Hide optional add-ons that are already included inside the chosen package
                const includedIds = (pkg.features || []).map(function (f) { return parseInt(f.id, 10); });
                let visibleAddons = 0;
                document.querySelectorAll('.pkg-addon-item').forEach(function (item) {
                    const fid = parseInt(item.getAttribute('data-feature-id') || '0', 10);
                    const cb = item.querySelector('.pkg-addon-checkbox');
                    if (cb) cb.checked = false;
                    if (includedIds.indexOf(fid) !== -1) {
                        item.classList.add('hidden');
                    } else {
                        item.classList.remove('hidden');
                        visibleAddons++;
                    }
                });
                const addonsWrap = document.getElementById('pkg-addons-wrapper');
                if (addonsWrap) addonsWrap.classList.toggle('hidden', visibleAddons === 0);

                const afterRadio = document.querySelector('input[name="activation_mode"][value="after_current"]');
                if (afterRadio) afterRadio.checked = true;
                const ackEl = document.getElementById('pkg-ack-checkbox');
                if (ackEl) ackEl.checked = false;
                toggleImmediateWarning();
                recalculatePackageModal();
                document.getElementById('package-checkout-modal').classList.remove('hidden');
            };

            window.closePackageCheckoutModal = function () {
                document.getElementById('package-checkout-modal').classList.add('hidden');
            };

            window.setPackageMonths = function (months) {
                document.getElementById('pkg-months-input').value = months;
                recalculatePackageModal();
            };

            window.recalculatePackageModal = function () {
                let m = parseInt(document.getElementById('pkg-months-input').value || '1', 10);
                if (isNaN(m) || m < 1) m = 1;
                if (m > 120) m = 120;

                document.querySelectorAll('.pkg-month-chip').forEach(function (chip) {
                    const cm = parseInt(chip.getAttribute('data-months') || '0', 10);
                    chip.className = cm === m
                        ? 'pkg-month-chip py-1.5 rounded-xl border text-[10.5px] font-black cursor-pointer bg-clinic-primary text-white border-clinic-primary'
                        : 'pkg-month-chip py-1.5 rounded-xl border text-[10.5px] font-black cursor-pointer bg-clinic-bg-subtle text-clinic-text border-clinic-border';
                });

                let bundledMonthly = 0;
                let bundledOneTime = 0;
                document.querySelectorAll('.pkg-addon-checkbox:checked').forEach(function (cb) {
                    const price = parseFloat(cb.getAttribute('data-addon-price') || '0');
                    const isOneTime = cb.getAttribute('data-addon-one-time') === '1';
                    if (isOneTime) bundledOneTime += price;
                    else bundledMonthly += price;
                });

                const total = (((currentPackagePrice + currentPackageExtraMonthly + bundledMonthly) * m) + bundledOneTime).toFixed(2);
                document.getElementById('pkg-modal-total').textContent = total + {{ \Illuminate\Support\Js::from(__(' ج.م')) }};
            };

            window.toggleImmediateWarning = function () {
                const immediateEl = document.getElementById('pkg-mode-immediate');
                const warnBox = document.getElementById('pkg-immediate-warning');
                const ackBox = document.getElementById('pkg-ack-checkbox');
                if (!immediateEl || !warnBox || !ackBox) {
                    updatePackageSubmitState();
                    return;
                }
                const isImmediate = immediateEl.checked;
                if (isImmediate) {
                    warnBox.classList.remove('hidden');
                    ackBox.required = true;
                } else {
                    warnBox.classList.add('hidden');
                    ackBox.required = false;
                    ackBox.checked = false;
                }
                updatePackageSubmitState();
            };

            window.updatePackageSubmitState = function () {
                const immediateEl = document.getElementById('pkg-mode-immediate');
                const ackEl = document.getElementById('pkg-ack-checkbox');
                const submitBtn = document.getElementById('pkg-submit-btn');
                if (!submitBtn) return;
                const isImmediate = immediateEl ? immediateEl.checked : false;
                const ackChecked = ackEl ? ackEl.checked : true;
                submitBtn.disabled = isImmediate && !ackChecked;
            };

            window.openFeatureCheckoutModal = function (btn) {
                const feat = JSON.parse(btn.getAttribute('data-feature') || '{}');
                currentFeaturePrice = parseFloat(feat.price || 0);
                currentFeatureOneTime = Boolean(feat.is_one_time);
                document.getElementById('feat-modal-id').value = feat.id || '';
                document.getElementById('feat-modal-title').textContent = {{ \Illuminate\Support\Js::from(__('تفعيل ميزة: ')) }} + (feat.name || '');
                document.getElementById('feat-modal-subtitle').textContent = currentFeatureOneTime
                    ? {{ \Illuminate\Support\Js::from(__('تفعيل دائم (تُدفع مرة واحدة)')) }}
                    : {{ \Illuminate\Support\Js::from(__('ميزة باشتراك شهري تضاف لباقتك')) }};
                const monthsWrap = document.getElementById('feat-months-wrapper');
                const monthsInput = document.getElementById('feat-months-input');
                monthsInput.value = 1;
                if (currentFeatureOneTime) {
                    monthsWrap.classList.add('hidden');
                } else {
                    monthsWrap.classList.remove('hidden');
                }
                recalculateFeatureModal();
                document.getElementById('feature-checkout-modal').classList.remove('hidden');
            };

            window.closeFeatureCheckoutModal = function () {
                document.getElementById('feature-checkout-modal').classList.add('hidden');
            };

            window.recalculateFeatureModal = function () {
                let total = currentFeaturePrice;
                if (!currentFeatureOneTime) {
                    let m = parseInt(document.getElementById('feat-months-input').value || '1', 10);
                    if (isNaN(m) || m < 1) m = 1;
                    if (m > 120) m = 120;
                    total = currentFeaturePrice * m;
                }
                document.getElementById('feat-modal-total').textContent = total.toFixed(2) + {{ \Illuminate\Support\Js::from(__(' ج.م')) }};
            };
        })();
    </script>
</x-mobile.layout>
