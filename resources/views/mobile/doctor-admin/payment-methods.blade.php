<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>وسائل الدفع ومستحقات العيادة | {{ $data['clinic_name'] ?? 'لوحة إدارة الطبيب' }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" dir="rtl"
         x-data="{ 
            showPayoutModal: false, 
            payoutMethod: 'bank_transfer',
            payoutAmount: {{ (float) ($data['balance']['available_balance'] ?? 0) > 50 ? min(500, (float) ($data['balance']['available_balance'] ?? 0)) : 50 }},
            maxBalance: {{ (float) ($data['balance']['available_balance'] ?? 0) }}
         }">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.dashboard')" 
            title="وسائل الدفع ومستحقات العيادة" 
            subtitle="طرق السداد المعتمدة، محفظة الإيرادات، وسحب الأرباح" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-right flex-1 overflow-y-auto hide-scrollbar">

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

            <!-- 💰 1. بطاقة محفظة الأرباح وسحب المستحقات الإلكترونية -->
            <div class="bg-gradient-to-br from-clinic-card via-clinic-card to-clinic-primary/5 rounded-3xl p-4 border border-clinic-border shadow-xs space-y-4 relative overflow-hidden">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">account_balance_wallet</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">محفظة المستحقات الإلكترونية</h3>
                            <span class="text-[10px] text-clinic-muted font-medium">إيرادات الكشوفات عبر البطاقات والمحافظ الرقمية</span>
                        </div>
                    </div>

                    @if (($data['balance']['available_balance'] ?? 0) >= 50)
                        <button type="button" 
                                @click="showPayoutModal = true"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-[11px] font-black shadow-xs hover:shadow-md transition-all active:scale-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">outbox</span>
                            <span>طلب سحب أرباح</span>
                        </button>
                    @else
                        <button type="button" 
                                @click="showPayoutModal = true"
                                title="الحد الأدنى للسحب 50 ج.م"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[11px] font-bold transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">outbox</span>
                            <span>طلب سحب أرباح</span>
                        </button>
                    @endif
                </div>

                <!-- رصيد السحب المتاح -->
                <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3.5 border border-clinic-border/80 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-clinic-muted font-bold block mb-0.5">الرصيد المتاح للسحب الفوري</span>
                        <div class="text-lg font-black font-mono text-emerald-600 dark:text-emerald-400">
                            {{ $data['balance']['available_balance_formatted'] ?? '0.00 ج.م' }}
                        </div>
                    </div>
                    <div class="text-start">
                        <span class="text-[9px] text-clinic-muted font-medium block">رسوم المنصة</span>
                        <span class="text-[11px] font-black text-clinic-text font-mono">{{ $data['balance']['platform_fee_percent'] ?? 0 }}%</span>
                    </div>
                </div>

                <!-- تفاصيل وإحصائيات التسوية -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-start">
                    <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-medium block">إجمالي الدفع الإلكتروني</span>
                        <strong class="text-[11px] font-black font-mono text-clinic-text">{{ $data['balance']['gross_electronic_revenue_formatted'] ?? '0.00 ج.م' }}</strong>
                    </div>

                    <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-medium block">صافي الإيرادات</span>
                        <strong class="text-[11px] font-black font-mono text-clinic-primary">{{ $data['balance']['net_electronic_revenue_formatted'] ?? '0.00 ج.م' }}</strong>
                    </div>

                    <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-medium block">قيد المراجعة والتحويل</span>
                        <strong class="text-[11px] font-black font-mono text-amber-500">{{ $data['balance']['pending_amount_formatted'] ?? '0.00 ج.م' }}</strong>
                    </div>

                    <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/60">
                        <span class="text-[9px] text-clinic-muted font-medium block">إجمالي المسحوبات</span>
                        <strong class="text-[11px] font-black font-mono text-slate-500">{{ $data['balance']['withdrawn_amount_formatted'] ?? '0.00 ج.م' }}</strong>
                    </div>
                </div>
            </div>

            <!-- 📋 2. سجل طلبات سحب الأرباح (Payout Requests History) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">history</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">سجل طلبات التحويل والتسوية</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">متابعة حالة التحويل للحسابات البنكية والمحافظ</span>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold text-clinic-muted bg-clinic-bg-subtle px-2 py-0.5 rounded-lg border border-clinic-border">
                        {{ count($data['payout_requests'] ?? []) }} طلب
                    </span>
                </div>

                @if (!empty($data['payout_requests']) && count($data['payout_requests']) > 0)
                    <div class="space-y-2.5">
                        @foreach ($data['payout_requests'] as $req)
                            <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/70 space-y-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center text-clinic-primary bg-clinic-primary/10 text-sm">
                                            @if ($req['payout_method'] === 'bank_transfer')
                                                <span class="material-symbols-outlined text-[16px]">account_balance</span>
                                            @elseif ($req['payout_method'] === 'mobile_wallet')
                                                <span class="material-symbols-outlined text-[16px]">smartphone</span>
                                            @else
                                                <span class="material-symbols-outlined text-[16px]">currency_exchange</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-mono text-clinic-muted font-bold block">{{ $req['reference_number'] }}</span>
                                            <h5 class="text-xs font-black text-clinic-text">{{ $req['payout_method_name'] }}</h5>
                                        </div>
                                    </div>

                                    <div class="text-start">
                                        <div class="text-xs font-black font-mono text-clinic-text">{{ $req['amount_formatted'] }}</div>
                                        <span class="text-[9px] text-clinic-muted font-medium">{{ $req['created_at_human'] }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between pt-1 border-t border-clinic-border/40 text-[10px]">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-clinic-muted font-medium">الحالة:</span>
                                        <span class="px-2 py-0.5 rounded-md font-bold text-[9px]
                                            @if ($req['status'] === 'pending') bg-amber-500/10 text-amber-600 border border-amber-500/20
                                            @elseif ($req['status'] === 'approved') bg-emerald-500/10 text-emerald-600 border border-emerald-500/20
                                            @elseif ($req['status'] === 'cancelled') bg-slate-500/10 text-slate-500 border border-slate-500/20
                                            @else bg-rose-500/10 text-rose-600 border border-rose-500/20 @endif">
                                            {{ $req['status_name'] }}
                                        </span>
                                    </div>

                                    @if ($req['status'] === 'pending')
                                        <form action="{{ route('mobile.doctor-admin.payout-requests.cancel', $req['id']) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في إلغاء طلب السحب واستعادة الرصيد؟')">
                                            @csrf
                                            <button type="submit" class="text-rose-500 hover:text-rose-600 font-bold text-[10px] inline-flex items-center gap-0.5 hover:underline cursor-pointer">
                                                <span class="material-symbols-outlined text-[14px]">cancel</span>
                                                <span>إلغاء الطلب</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if (!empty($req['admin_note']))
                                    <div class="p-2 rounded-xl bg-clinic-card border border-clinic-border/60 text-[10px] text-clinic-muted font-medium">
                                        <strong class="text-clinic-text font-bold">ملاحظة الإدارة:</strong> {{ $req['admin_note'] }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-6 px-4 bg-clinic-bg-subtle/50 rounded-2xl border border-dashed border-clinic-border">
                        <span class="material-symbols-outlined text-3xl text-clinic-muted block mb-1">receipt_long</span>
                        <p class="text-xs font-bold text-clinic-text">لا توجد طلبات سحب أرباح سابقة</p>
                        <p class="text-[10px] text-clinic-muted mt-0.5">يمكنك طلب تحويل الأرباح عند توفر رصيد بحد أدنى 50 ج.م</p>
                    </div>
                @endif
            </div>

            <!-- ⚙️ 3. نموذج إعدادات وسائل الدفع وحسابات التحويل المعتمدة -->
            <form action="{{ route('mobile.doctor-admin.payment-methods.save') }}" method="POST" class="space-y-4">
                @csrf

                {{-- طرق الدفع المتاحة للمرضى عند الحجز --}}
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

                {{-- بيانات استلام أرباح ومستحقات العيادة الافتراضية --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">account_balance</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">بيانات استلام أرباح ومستحقات العيادة الافتراضية</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">الحساب البنكي والمحافظ المعتمدة لتلقي تحويلات الأرباح</span>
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

                {{-- إعدادات بوابة الدفع الإلكتروني (Paymob Gateway) --}}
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

        <!-- 🌟 Modal: نموذج طلب سحب وتحويل الأرباح (Payout Withdrawal Modal) -->
        <div x-show="showPayoutModal" 
             x-cloak
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
             @keydown.escape.window="showPayoutModal = false">
            <div class="w-full sm:max-w-md bg-clinic-card border border-clinic-border rounded-t-3xl sm:rounded-3xl p-5 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto"
                 @click.away="showPayoutModal = false">
                
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">payments</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">طلب تحويل وسحب أرباح</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">الرصيد المتاح: {{ $data['balance']['available_balance_formatted'] ?? '0.00 ج.م' }}</span>
                        </div>
                    </div>
                    <button type="button" @click="showPayoutModal = false" class="p-1 rounded-lg text-clinic-muted hover:text-clinic-text">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form action="{{ route('mobile.doctor-admin.payout-requests.store') }}" method="POST" class="space-y-3.5">
                    @csrf

                    <!-- المبلغ المطلوب -->
                    <div class="space-y-1.5">
                        <label for="payout_amount" class="text-[11px] font-black text-clinic-text block">المبلغ المراد سحبه (ج.م):</label>
                        <div class="relative">
                            <input type="number" 
                                   name="amount" 
                                   id="payout_amount"
                                   x-model="payoutAmount"
                                   min="50" 
                                   :max="maxBalance" 
                                   step="10" 
                                   required
                                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2.5 text-sm font-black font-mono text-clinic-text focus:outline-hidden focus:border-clinic-primary ps-14" />
                            <span class="absolute start-3 top-1/2 -translate-y-1/2 text-xs font-bold text-clinic-muted font-mono">ج.م</span>
                        </div>
                        <div class="flex items-center gap-1.5 pt-1">
                            <button type="button" @click="payoutAmount = 50" class="px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-card text-[10px] font-bold text-clinic-muted border border-clinic-border">50 ج.م</button>
                            <button type="button" @click="payoutAmount = Math.max(50, Math.floor(maxBalance * 0.25))" class="px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-card text-[10px] font-bold text-clinic-muted border border-clinic-border">25%</button>
                            <button type="button" @click="payoutAmount = Math.max(50, Math.floor(maxBalance * 0.5))" class="px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-card text-[10px] font-bold text-clinic-muted border border-clinic-border">50%</button>
                            <button type="button" @click="payoutAmount = Math.max(50, Math.floor(maxBalance))" class="px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-card text-[10px] font-bold text-clinic-primary border border-clinic-primary/30">كامل الرصيد</button>
                        </div>
                    </div>

                    <!-- وسيلة التحويل المطلوبة -->
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-clinic-text block">طريقة التحويل:</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="payout_method" value="bank_transfer" x-model="payoutMethod" class="sr-only peer">
                                <div class="p-2 text-center rounded-xl border border-clinic-border peer-checked:border-clinic-primary peer-checked:bg-clinic-primary/10 transition-colors">
                                    <span class="material-symbols-outlined text-[18px] block mb-0.5 text-clinic-text peer-checked:text-clinic-primary">account_balance</span>
                                    <span class="text-[10px] font-bold block text-clinic-text">تحويل بنكي</span>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="payout_method" value="mobile_wallet" x-model="payoutMethod" class="sr-only peer">
                                <div class="p-2 text-center rounded-xl border border-clinic-border peer-checked:border-clinic-primary peer-checked:bg-clinic-primary/10 transition-colors">
                                    <span class="material-symbols-outlined text-[18px] block mb-0.5 text-clinic-text peer-checked:text-clinic-primary">smartphone</span>
                                    <span class="text-[10px] font-bold block text-clinic-text">محفظة كاش</span>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="payout_method" value="instapay" x-model="payoutMethod" class="sr-only peer">
                                <div class="p-2 text-center rounded-xl border border-clinic-border peer-checked:border-clinic-primary peer-checked:bg-clinic-primary/10 transition-colors">
                                    <span class="material-symbols-outlined text-[18px] block mb-0.5 text-clinic-text peer-checked:text-clinic-primary">currency_exchange</span>
                                    <span class="text-[10px] font-bold block text-clinic-text">إنستاباي</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- حقول مخصصة حسب الطريقة (تستخدم البيانات الافتراضية إذا تُرِكت فارغة) -->
                    <div x-show="payoutMethod === 'bank_transfer'" class="space-y-2 p-3 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-text block">اسم البنك:</label>
                            <input type="text" name="bank_name" placeholder="{{ $data['methods']['payout_bank_name'] ?: 'البنك الأهلي / CIB...' }}"
                                   value="{{ $data['methods']['payout_bank_name'] ?? '' }}"
                                   class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-1.5 text-xs text-clinic-text">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-text block">اسم صاحب الحساب:</label>
                            <input type="text" name="account_holder" placeholder="{{ $data['methods']['payout_account_holder'] ?: 'اسم المستفيد' }}"
                                   value="{{ $data['methods']['payout_account_holder'] ?? '' }}"
                                   class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-1.5 text-xs text-clinic-text">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-text block">رقم الآيبان (IBAN):</label>
                            <input type="text" name="iban" placeholder="{{ $data['methods']['payout_iban'] ?: 'EG...' }}"
                                   value="{{ $data['methods']['payout_iban'] ?? '' }}"
                                   class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-1.5 text-xs font-mono text-clinic-text text-left" dir="ltr">
                        </div>
                    </div>

                    <div x-show="payoutMethod === 'mobile_wallet'" class="space-y-2 p-3 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-text block">رقم محفظة الكاش:</label>
                            <input type="tel" name="wallet_phone" placeholder="{{ $data['methods']['payout_wallet_phone'] ?: '01xxxxxxxxx' }}"
                                   value="{{ $data['methods']['payout_wallet_phone'] ?? '' }}"
                                   class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-1.5 text-xs font-mono text-clinic-text text-left" dir="ltr">
                        </div>
                    </div>

                    <div x-show="payoutMethod === 'instapay'" class="space-y-2 p-3 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-text block">عنوان الدفع إنستاباي (IPA):</label>
                            <input type="text" name="instapay_ipa" placeholder="{{ $data['methods']['payout_instapay_ipa'] ?: 'name@instapay' }}"
                                   value="{{ $data['methods']['payout_instapay_ipa'] ?? '' }}"
                                   class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-1.5 text-xs font-mono text-clinic-text text-left" dir="ltr">
                        </div>
                    </div>

                    <!-- ملاحظات إضافية -->
                    <div class="space-y-1">
                        <label for="doctor_note" class="text-[10px] font-bold text-clinic-text block">ملاحظات للإدارة المالية (اختياري):</label>
                        <textarea name="doctor_note" id="doctor_note" rows="2" placeholder="أي ملاحظات خاصة بطلب التحويل..."
                                  class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-hidden focus:border-clinic-primary"></textarea>
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-colors cursor-pointer">
                            تأكيد وإرسال طلب السحب
                        </button>
                        <button type="button" @click="showPayoutModal = false" class="px-4 py-2.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-card border border-clinic-border text-xs font-bold text-clinic-muted cursor-pointer">
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile.layout>