<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>وسائل الدفع ومستحقات العيادة | {{ $data['clinic_name'] ?? 'لوحة إدارة الطبيب' }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" dir="rtl">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.dashboard')" 
            title="وسائل الدفع ومستحقات العيادة" 
            subtitle="طرق السداد المعتمدة وحسابات التحويل البنكي والمحافظ" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-right flex-1 overflow-y-auto hide-scrollbar">

            <form action="{{ route('mobile.doctor-admin.payment-methods.save') }}" method="POST" class="space-y-4">
                @csrf

                {{-- 1. طرق الدفع المتاحة للمرضى عند الحجز --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">payments</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">وسائل الدفع المفعلة للمرضى</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">حدد طرق السداد المتاحة عند حجز الكشوفات والاستشارات</span>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        {{-- بطاقات ائتمانية --}}
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[20px] text-indigo-600">credit_card</span>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">البطاقات البنكية (Visa / Mastercard / ميزة)</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">سداد إلكتروني فوري ومؤمن عبر بطاقات الدفع</p>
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
                                    <h5 class="text-xs font-black text-clinic-text">المحافظ الإلكترونية (فودافون كاش، أورنج، وي، اتصالات)</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">سداد عبر رقم محفظة الهاتف الذكي</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="vodafone_cash_enabled" value="1" {{ !empty($data['methods']['vodafone_cash_enabled']) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        {{-- إنستاباي --}}
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[20px] text-emerald-600">currency_exchange</span>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">شبكة المدفوعات اللحظية (InstaPay)</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">تحويل بنكي لحظي عبر عنوان الدفع IPA</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="instapay_enabled" value="1" {{ !empty($data['methods']['instapay_enabled']) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        {{-- نقداً بالعيادة --}}
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[20px] text-amber-600">point_of_sale</span>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">الدفع نقداً عند الحضور للعيادة (Cash)</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">السداد لموظف الاستقبال قبل الدخول للكشف</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="cash_on_arrival_enabled" value="1" {{ !empty($data['methods']['cash_on_arrival_enabled']) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- 2. بيانات استلام أرباح ومستحقات العيادة (Payout Destination) --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">account_balance</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">بيانات استلام مستحقات وأرباح العيادة</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">الحساب البنكي والمحافظ المعتمدة لتحويل إيرادات الكشوفات</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label for="payout_bank_name" class="text-[11px] font-bold text-clinic-text block">اسم البنك:</label>
                            <input type="text" 
                                   name="payout_bank_name" 
                                   id="payout_bank_name"
                                   value="{{ $data['methods']['payout_bank_name'] ?? '' }}" 
                                   placeholder="مثال: البنك الأهلي المصري"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        </div>

                        <div class="space-y-1">
                            <label for="payout_account_holder" class="text-[11px] font-bold text-clinic-text block">اسم صاحب الحساب:</label>
                            <input type="text" 
                                   name="payout_account_holder" 
                                   id="payout_account_holder"
                                   value="{{ $data['methods']['payout_account_holder'] ?? '' }}" 
                                   placeholder="الاسم الرسمي بالبنك"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="payout_iban" class="text-[11px] font-bold text-clinic-text block">رقم الآيبان البنكي (IBAN):</label>
                        <input type="text" 
                               name="payout_iban" 
                               id="payout_iban"
                               value="{{ $data['methods']['payout_iban'] ?? '' }}" 
                               placeholder="EG..."
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label for="payout_wallet_phone" class="text-[11px] font-bold text-clinic-text block">رقم محفظة الكاش:</label>
                            <input type="tel" 
                                   name="payout_wallet_phone" 
                                   id="payout_wallet_phone"
                                   value="{{ $data['methods']['payout_wallet_phone'] ?? '' }}" 
                                   placeholder="01xxxxxxxxx"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                        </div>

                        <div class="space-y-1">
                            <label for="payout_instapay_ipa" class="text-[11px] font-bold text-clinic-text block">عنوان إنستاباي (IPA):</label>
                            <input type="text" 
                                   name="payout_instapay_ipa" 
                                   id="payout_instapay_ipa"
                                   value="{{ $data['methods']['payout_instapay_ipa'] ?? '' }}" 
                                   placeholder="username@instapay"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                    </div>
                </div>

                {{-- 3. إعدادات بوابة الدفع الإلكتروني (Paymob Gateway) --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-clinic-primary">key</span>
                            <div>
                                <h4 class="text-xs font-black text-clinic-text">بوابة الدفع الإلكتروني (Paymob)</h4>
                                <span class="text-[10px] text-clinic-muted font-medium">مفاتيح الربط ومعرفات التكامل المباشر</span>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="gateway_active" value="1" {{ !empty($data['gateway']['is_active']) ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                        </label>
                    </div>

                    <div class="space-y-2.5">
                        <div class="space-y-1">
                            <label for="gateway_api_key" class="text-[11px] font-bold text-clinic-text block">مفتاح الـ API للعيادة (API Key):</label>
                            <input type="password" 
                                   name="gateway_api_key" 
                                   id="gateway_api_key"
                                   placeholder="{{ $data['gateway']['api_key'] ?: 'ZXlKaGJHY2lPaUpJVXpVeE1pSXNJ...' }}" 
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label for="gateway_integration_card" class="text-[11px] font-bold text-clinic-text block">معرف تكامل البطاقات:</label>
                                <input type="text" 
                                       name="gateway_integration_card" 
                                       id="gateway_integration_card"
                                       value="{{ $data['gateway']['integration_id_card'] ?? '' }}" 
                                       placeholder="Integration ID (Card)"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                            </div>

                            <div class="space-y-1">
                                <label for="gateway_integration_wallet" class="text-[11px] font-bold text-clinic-text block">معرف تكامل المحافظ:</label>
                                <input type="text" 
                                       name="gateway_integration_wallet" 
                                       id="gateway_integration_wallet"
                                       value="{{ $data['gateway']['integration_id_wallet'] ?? '' }}" 
                                       placeholder="Integration ID (Wallet)"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label for="gateway_iframe_id" class="text-[11px] font-bold text-clinic-text block">معرف الـ Iframe:</label>
                            <input type="text" 
                                   name="gateway_iframe_id" 
                                   id="gateway_iframe_id"
                                   value="{{ $data['gateway']['iframe_id'] ?? '' }}" 
                                   placeholder="Iframe ID"
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                    </div>
                </div>

                {{-- زر حفظ الإعدادات --}}
                <div class="pt-2">
                    <button type="submit" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white font-black py-3.5 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg transition-all active:scale-[0.98] cursor-pointer text-xs">
                        حفظ إعدادات وسائل الدفع ومستحقات العيادة
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-mobile.layout>
