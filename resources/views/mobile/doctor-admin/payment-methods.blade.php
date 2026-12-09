<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('وسائل الدفع ومستحقات العيادة |') }} {{ $data['clinic_name'] ?? __('لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.doctor-admin.dashboard')"
            :title="__('وسائل الدفع ومستحقات العيادة')"
            :subtitle="__('طرق السداد المعتمدة وملخص الدفع الإلكتروني')"
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar">

            {{-- رسائل التنبيه والنجاح --}}
            @if (session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1 shadow-2xs">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- 💰 1. Online payments summary (info only: money goes from Paymob straight to the doctor) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center gap-2.5 border-b border-clinic-border/60 pb-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                        <span class="material-symbols-outlined text-[22px]">account_balance_wallet</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('ملخص الدفع الإلكتروني') }}</h3>
                        <span class="text-[10px] text-clinic-muted font-medium">{{ __('الكشوفات المدفوعة بالبطاقات والمحافظ الرقمية') }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-start">
                    <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-medium block">{{ __('إجمالي الدفع الإلكتروني') }}</span>
                        <strong class="text-[12px] font-black font-mono text-clinic-text">{{ $data['balance']['gross_electronic_revenue_formatted'] ?? __('0.00 ج.م') }}</strong>
                    </div>
                    <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-medium block">{{ __('صافي الإيرادات') }}</span>
                        <strong class="text-[12px] font-black font-mono text-clinic-primary">{{ $data['balance']['net_electronic_revenue_formatted'] ?? __('0.00 ج.م') }}</strong>
                    </div>
                </div>

                <div class="flex items-start gap-1.5 text-[10px] text-clinic-muted font-medium leading-relaxed">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">info</span>
                    <span>{{ __('تُحوَّل هذه المبالغ مباشرة إلى حساب Paymob الخاص بك، ويحوّلها Paymob إلى حسابك البنكي وفق مواعيد التسوية المتفق عليها معهم.') }}</span>
                </div>
            </div>

            <!-- ⚙️ 3. نموذج إعدادات وسائل الدفع وحسابات التحويل المعتمدة -->
            <form action="{{ route('mobile.doctor-admin.payment-methods.save') }}" method="POST" class="space-y-4">
                @csrf

                {{-- طرق الدفع المتاحة للمرضى عند الحجز --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">payments</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('وسائل الدفع المفعلة للمرضى') }}</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">{{ __('حدد طرق السداد المتاحة عند حجز الكشوفات والاستشارات') }}</span>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        {{-- بطاقات ائتمانية --}}
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[20px] text-indigo-600">credit_card</span>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">{{ __('البطاقات البنكية (Visa / Mastercard / ميزة)') }}</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('سداد إلكتروني فوري ومؤمن عبر بطاقات الدفع') }}</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="card_enabled" value="1" {{ !empty($data['methods']['card_enabled']) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        {{-- محافظ الهاتف المحمول --}}
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[20px] text-rose-600">account_balance_wallet</span>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">{{ __('المحافظ الإلكترونية (فودافون كاش، أورنج، وي، اتصالات)') }}</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('سداد عبر رقم محفظة الهاتف الذكي') }}</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="vodafone_cash_enabled" value="1" {{ !empty($data['methods']['vodafone_cash_enabled']) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>
                        {{-- نقداً بالعيادة --}}
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[20px] text-amber-600">point_of_sale</span>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">{{ __('الدفع نقداً عند الحضور للعيادة (Cash)') }}</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('السداد لموظف الاستقبال قبل الدخول للكشف') }}</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="cash_on_arrival_enabled" value="1" {{ !empty($data['methods']['cash_on_arrival_enabled']) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- بيانات استلام أرباح ومستحقات العيادة الافتراضية --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">account_balance</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('بيانات استلام أرباح ومستحقات العيادة الافتراضية') }}</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">{{ __('الحساب البنكي والمحافظ المعتمدة لتلقي تحويلات الأرباح') }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label for="payout_bank_name" class="text-[11px] font-bold text-clinic-text block">{{ __('اسم البنك:') }}</label>
                            <input type="text" 
                                   name="payout_bank_name" 
                                   id="payout_bank_name"
                                   value="{{ $data['methods']['payout_bank_name'] ?? '' }}" 
                                   placeholder="{{ __('مثال: البنك الأهلي المصري') }}"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        </div>

                        <div class="space-y-1">
                            <label for="payout_account_holder" class="text-[11px] font-bold text-clinic-text block">{{ __('اسم صاحب الحساب:') }}</label>
                            <input type="text" 
                                   name="payout_account_holder" 
                                   id="payout_account_holder"
                                   value="{{ $data['methods']['payout_account_holder'] ?? '' }}" 
                                   placeholder="{{ __('الاسم الرسمي بالبنك') }}"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="payout_iban" class="text-[11px] font-bold text-clinic-text block">{{ __('رقم الآيبان البنكي (IBAN):') }}</label>
                        <input type="text" 
                               name="payout_iban" 
                               id="payout_iban"
                               value="{{ $data['methods']['payout_iban'] ?? '' }}" 
                               placeholder="EG..."
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label for="payout_wallet_phone" class="text-[11px] font-bold text-clinic-text block">{{ __('رقم محفظة الكاش:') }}</label>
                            <input type="tel" 
                                   name="payout_wallet_phone" 
                                   id="payout_wallet_phone"
                                   value="{{ $data['methods']['payout_wallet_phone'] ?? '' }}" 
                                   placeholder="01xxxxxxxxx"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                        </div>

                        <div class="space-y-1">
                            <label for="payout_instapay_ipa" class="text-[11px] font-bold text-clinic-text block">{{ __('عنوان إنستاباي (IPA):') }}</label>
                            <input type="text" 
                                   name="payout_instapay_ipa" 
                                   id="payout_instapay_ipa"
                                   value="{{ $data['methods']['payout_instapay_ipa'] ?? '' }}" 
                                   placeholder="username@instapay"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                    </div>
                </div>

                {{-- بيانات Paymob تُدار مركزياً لكل طبيب ولا تُعرض مفاتيحها في حساب الطبيب --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">verified_user</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('حساب Paymob الخاص بالطبيب') }}</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">{{ __('تُربط بيانات Sandbox وتُختبر وتُفعّل من مسؤول النظام لهذا الطبيب فقط.') }}</span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 p-3">
                        <span class="text-xs font-bold text-clinic-text">{{ __('حالة الربط') }}</span>
                        <span class="text-[10px] font-black {{ !empty($data['gateway']['is_active']) ? 'text-emerald-600' : (!empty($data['gateway']['is_configured']) ? 'text-amber-600' : 'text-clinic-muted') }}">
                            @if (!empty($data['gateway']['is_active']))
                                {{ __('مفعّل') }}
                            @elseif (!empty($data['gateway']['is_configured']))
                                {{ __('تم الربط وينتظر التفعيل') }}
@else
{{ __('غير مربوط') }}
@endif

                        </span>
                    </div>
                </div>

                {{-- زر حفظ الإعدادات --}}
                <div class="pt-2">
                    <button type="submit" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white font-black py-3.5 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg transition-all active:scale-[0.98] cursor-pointer text-xs">
                        {{ __('حفظ إعدادات وسائل الدفع ومستحقات العيادة') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-mobile.layout>
