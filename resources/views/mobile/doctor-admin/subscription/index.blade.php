<x-mobile.layout :activeTab="'subscription'">
    <x-slot:title>{{ __('باقتي والاشتراكات |') }} {{ $data['clinic']->name }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.doctor-admin.dashboard')"
            :title="__('باقة العيادة والاشتراكات')"
            :subtitle="__('إدارة الباقة الحالية، التجديد، والميزات الإضافية')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar">

            {{-- رسائل التنبيه --}}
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

            @if (!($data['has_valid_doctor_email'] ?? false))
                <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-3 text-amber-700 dark:text-amber-300 text-[11px] font-bold flex items-start gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">mail</span>
                    <div class="space-y-1">
                        <span class="block">{{ __('لم يتم تسجيل بريد إلكتروني صالح للطبيب لاستلام إشعارات الفواتير عبر البريد.') }}</span>
                        <a href="{{ route('mobile.doctor-admin.clinic-profile') }}" class="inline-flex items-center gap-1 underline font-black">
                            <span>{{ __('تحديث البريد من ملف العيادة') }}</span>
                            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                        </a>
                    </div>
                </div>
            @endif

            <!-- 🌟 1. كارت الباقة الحالية / وضع التجربة / انتظار اعتماد الأوراق -->
            @php
                $isTrial = (bool) ($data['is_trial'] ?? false);
                $isAwaitingKyc = (bool) ($data['is_awaiting_kyc'] ?? false);
                $isExpiredTrial = (bool) ($data['is_expired_trial'] ?? false);
                $trialDaysRemaining = $data['trial_days_remaining'] ?? 0;
                $doctorKycStatus = $data['doctor_kyc_status'] ?? 'pending';
            @endphp

            @if ($isAwaitingKyc)
                <section class="bg-gradient-to-br from-amber-500/10 via-clinic-card to-clinic-card rounded-3xl p-4 border border-amber-500/35 shadow-xs space-y-4">
                    <div class="flex items-start justify-between gap-2.5 border-b border-clinic-border/60 pb-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/30 shrink-0">
                                <span class="material-symbols-outlined text-[24px]">verified_user</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] text-amber-700 dark:text-amber-300 font-black block">{{ __('تم استلام الدفع بنجاح') }}</span>
                                <h2 class="text-sm font-black text-clinic-text">{{ __('بانتظار مراجعة واعتماد أوراق النقابة') }}</h2>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 text-[10px] font-black shrink-0">
                            {{ $doctorKycStatus === 'rejected' ? __('مطلوب إعادة رفع') : __('قيد المراجعة') }}
                        </span>
                    </div>

                    <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-2xl p-3 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold leading-relaxed flex items-start gap-2">
                        <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">event_available</span>
                        <span>{{ __('اطمئن: مدة اشتراكك المدفوعة بالكامل ستبدأ من يوم موافقة الإدارة على أوراق النقابة ولن تخسر أي يوم أثناء المراجعة.') }}</span>
                    </div>

                    @if ($doctorKycStatus === 'rejected' && ! empty($data['doctor_kyc_notes']))
                        <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-700 dark:text-rose-300 text-[11px] font-bold leading-relaxed flex items-start gap-2">
                            <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">error</span>
                            <div>
                                <span class="block font-black">{{ __('سبب رفض الأوراق السابقة:') }}</span>
                                <span>{{ $data['doctor_kyc_notes'] }}</span>
                            </div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1">
                            @foreach ($errors->all() as $err)
                                <div class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[15px]">error</span>
                                    <span>{{ $err }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <!-- فورم رفع أوراق النقابة (KYC) -->
                    <form action="{{ route('mobile.doctor-admin.subscription.kyc') }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-1">
                        @csrf
                        <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-clinic-primary">upload_file</span>
                            <span>{{ __('رفع / تحديث أوراق النقابة والترخيص') }}</span>
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label class="text-[10.5px] font-black text-clinic-muted block">{{ __('رقم قيد النقابة *') }}</label>
                                <input type="text" name="medical_syndicate_number" required
                                       value="{{ old('medical_syndicate_number', $data['doctor_syndicate_number'] ?? '') }}"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text" />
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10.5px] font-black text-clinic-muted block">{{ __('رقم ترخيص مزاولة المهنة *') }}</label>
                                <input type="text" name="medical_license_number" required
                                       value="{{ old('medical_license_number', $data['doctor_license_number'] ?? '') }}"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text" />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="space-y-1">
                                <label class="text-[10.5px] font-black text-clinic-muted block">
                                    {{ __('صورة كارنيه النقابة') }} {{ ($data['has_syndicate_card'] ?? false) ? __('(مرفق حالياً — يمكنك تحديثه)') : '*' }}
                                </label>
                                <input type="file" name="syndicate_card" accept="image/*,.pdf" {{ ($data['has_syndicate_card'] ?? false) ? '' : 'required' }}
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-[11px] text-clinic-text" />
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10.5px] font-black text-clinic-muted block">
                                    {{ __('صورة ترخيص مزاولة المهنة') }} {{ ($data['has_medical_license'] ?? false) ? __('(مرفق حالياً — يمكنك تحديثه)') : '*' }}
                                </label>
                                <input type="file" name="medical_license" accept="image/*,.pdf" {{ ($data['has_medical_license'] ?? false) ? '' : 'required' }}
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-[11px] text-clinic-text" />
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10.5px] font-black text-clinic-muted block">
                                    {{ __('صورة ترخيص المنشأة (اختياري)') }} {{ ($data['has_facility_license'] ?? false) ? __('(مرفق حالياً)') : '' }}
                                </label>
                                <input type="file" name="facility_license" accept="image/*,.pdf"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-[11px] text-clinic-text" />
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">cloud_upload</span>
                            <span>{{ __('إرسال الأوراق للمراجعة والاعتماد') }}</span>
                        </button>
                    </form>
                </section>
            @elseif ($isTrial)
                <section class="bg-gradient-to-br from-sky-500/10 via-clinic-card to-clinic-primary/5 rounded-3xl p-4 border border-sky-500/30 shadow-xs space-y-4">
                    <div class="flex items-start justify-between gap-2.5 border-b border-clinic-border/60 pb-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center border border-sky-500/25 shrink-0">
                                <span class="material-symbols-outlined text-[24px]">science</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('حالة حسابك بالمنصة') }}</span>
                                <h2 class="text-sm font-black text-clinic-text">{{ __('حساب تجريبي مجاني (7 أيام)') }}</h2>
                            </div>
                        </div>
                        @if ($isExpiredTrial)
                            <span class="px-2.5 py-1 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30 text-[10px] font-black shrink-0">
                                {{ __('انتهت التجربة') }}
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/30 text-[10px] font-black shrink-0">
                                {{ __('متبقي :days يوم', ['days' => $trialDaysRemaining]) }}
                            </span>
                        @endif
                    </div>

                    <p class="text-[11.5px] font-semibold text-clinic-muted leading-relaxed">
                        {{ __('أثناء فترة التجربة يمكنك استعراض كل شاشات ومميزات المنصة وتجهيز فرعك ومواعيدك وخدماتك. لتفعيل الحجوزات والدفع والعمل الفعلي (Live)، اختر باقتك الآن (ويمكنك إضافة مميزات إضافية معها).') }}
                    </p>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/70">
                            <span class="text-[9.5px] text-clinic-muted font-bold block">{{ __('بداية التجربة') }}</span>
                            <span class="text-xs font-black font-mono text-clinic-text">{{ $data['starts_at'] ? $data['starts_at']->format('Y-m-d') : '-' }}</span>
                        </div>
                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/70">
                            <span class="text-[9.5px] text-clinic-muted font-bold block">{{ __('نهاية التجربة') }}</span>
                            <span class="text-xs font-black font-mono {{ $isExpiredTrial ? 'text-rose-500' : 'text-sky-600 dark:text-sky-400' }}">{{ $data['ends_at'] ? $data['ends_at']->format('Y-m-d') : '-' }}</span>
                        </div>
                    </div>

                    <a href="{{ route('mobile.doctor-admin.subscription.plans') }}"
                       class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-sm hover:shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">workspace_premium</span>
                        <span>{{ __('اختر باقتك واشترك الآن') }}</span>
                    </a>
                </section>
            @else
            <section class="bg-gradient-to-br from-clinic-card via-clinic-card to-clinic-primary/5 rounded-3xl p-4 border border-clinic-border shadow-xs space-y-4 relative overflow-hidden">
                @php
                    $daysRemaining = $data['days_remaining'];
                    $isExpired = $data['is_expired'];
                    $isExpiringSoon = $daysRemaining !== null && $daysRemaining >= 0 && $daysRemaining <= 7;
                @endphp

                <!-- رأس الكارت -->
                <div class="flex items-start justify-between gap-2.5 border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                            <span class="material-symbols-outlined text-[24px]">workspace_premium</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ __('باقتك الحالية بالمنصة') }}</span>
                            <h2 class="text-sm font-black text-clinic-text truncate">
                                {{ $data['package']?->name ?? __('بدون باقة محددة') }}
                            </h2>
                        </div>
                    </div>

                    @if ($isExpired)
                        <span class="px-2.5 py-1 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30 text-[10px] font-black shrink-0">
                            {{ __('منتهي منذ') }} {{ abs($daysRemaining) }} {{ __('يوم') }}
                        </span>
                    @elseif ($isExpiringSoon)
                        <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30 text-[10px] font-black shrink-0">
                            {{ __('متبقي') }} {{ $daysRemaining }} {{ __('يوم') }}
                        </span>
                    @elseif ($daysRemaining !== null)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 text-[10px] font-black shrink-0">
                            {{ __('نشط • متبقي') }} {{ $daysRemaining }} {{ __('يوم') }}
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold shrink-0">
                            {{ __('قيد التجهيز') }}
                        </span>
                    @endif
                </div>

                <!-- تفاصيل التكلفة الشهرية والتواريخ -->
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/70">
                        <span class="text-[9.5px] text-clinic-muted font-bold block">{{ __('التكلفة الشهرية الإجمالية') }}</span>
                        <strong class="text-base font-black font-mono text-clinic-primary block mt-0.5">
                            {{ number_format((float) $data['monthly_total'], 2) }} <small class="text-[10px] font-cairo">{{ __('ج.م/شهر') }}</small>
                        </strong>
                        <span class="text-[9px] text-clinic-muted font-medium block mt-0.5">
                            {{ __('الباقة:') }} {{ number_format((float) $data['package_base_price'], 2) }}
                            @if ($data['extra_monthly_sum'] > 0)
                                {{ __('+ إضافات:') }} {{ number_format((float) $data['extra_monthly_sum'], 2) }}
                            @endif
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/70 space-y-1">
                        <div>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('بداية الاشتراك') }}</span>
                            <span class="text-[11px] font-black font-mono text-clinic-text">{{ $data['starts_at'] ? $data['starts_at']->format('Y-m-d') : '-' }}</span>
                        </div>
                        <div class="border-t border-clinic-border/40 pt-1">
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('ينتهي بتاريخ') }}</span>
                            <span class="text-[11px] font-black font-mono {{ $isExpired ? 'text-rose-500' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ $data['ends_at'] ? $data['ends_at']->format('Y-m-d') : '-' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- الميزات المفعّلة حالياً -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[10.5px] font-black text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">verified</span>
                            <span>{{ __('الميزات المفعّلة في اشتراكك') }}</span>
                        </span>
                        <span class="text-[9.5px] font-bold text-clinic-muted">
                            {{ count($data['included_features']) + count($data['extra_features']) }} {{ __('ميزة') }}
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($data['included_features'] as $feat)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-clinic-card border border-clinic-border text-[10px] font-bold text-clinic-text">
                                <span class="material-symbols-outlined text-[13px] text-emerald-500">check_circle</span>
                                <span>{{ $feat['name'] }}</span>
                            </span>
                        @endforeach

                        @foreach ($data['extra_features'] as $feat)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-amber-500/10 border border-amber-500/25 text-[10px] font-bold text-amber-700 dark:text-amber-300">
                                <span class="material-symbols-outlined text-[13px]">extension</span>
                                <span>{{ $feat['name'] }}</span>
                                <span class="font-mono text-[9px] opacity-80">({{ $feat['is_one_time'] ? __('دائمة') : number_format($feat['price'], 0).__(' ج.م/ش') }})</span>
                            </span>
                        @endforeach

                        @if (empty($data['included_features']) && empty($data['extra_features']))
                            <span class="text-[10.5px] text-clinic-muted font-medium">{{ __('لا توجد ميزات مفعّلة حالياً.') }}</span>
                        @endif
                    </div>
                </div>

                <!-- 👇 الزرارين الأساسيين تحت الباقة -->
                <div class="pt-2 border-t border-clinic-border/60 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <a href="{{ route('mobile.doctor-admin.subscription.renew') }}"
                       class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black shadow-sm hover:shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">autorenew</span>
                        <span>{{ __('تجديد الباقة الحالية') }}</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.subscription.plans') }}"
                       class="w-full py-3 px-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/30 text-xs font-black transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">grid_view</span>
                        <span>{{ __('عرض الباقات والمميزات الأخرى') }}</span>
                    </a>
                </div>
            </section>
            @endif

            <!-- 📋 2. سجل فواتير اشتراك العيادة -->
            <section class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">receipt_long</span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('سجل فواتير العيادة للمنصة') }}</h3>
                            <span class="text-[10px] text-clinic-muted font-medium">{{ __('عرض وطباعة الفواتير الرسمية المعتمدة') }}</span>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold text-clinic-muted bg-clinic-bg-subtle px-2.5 py-0.5 rounded-lg border border-clinic-border">
                        {{ count($data['recent_invoices']) }} {{ __('فاتورة') }}
                    </span>
                </div>

                @forelse ($data['recent_invoices'] as $invoice)
                    @php
                        $invNum = '#INV-'.str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT);
                        $invNet = (float) ($invoice->net_amount > 0 ? $invoice->net_amount : $invoice->amount);
                        $statusMeta = match ($invoice->payment_status) {
                            'paid' => ['label' => __('مدفوعة'), 'cls' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20'],
                            'pending' => ['label' => __('معلقة'), 'cls' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20'],
                            'refunded', 'partially_refunded' => ['label' => __('مستردة'), 'cls' => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/20'],
                            default => ['label' => __('فشلت'), 'cls' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20'],
                        };
                    @endphp
                    <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/70 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[11px] font-black font-mono text-clinic-primary">{{ $invNum }}</span>
                                    <span class="px-2 py-0.5 rounded-full border text-[9px] font-black {{ $statusMeta['cls'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </div>
                                <h4 class="text-xs font-black text-clinic-text mt-1 truncate">
                                    @if ($invoice->isAddon() || $invoice->feature_id)
                                        {{ __('ميزة إضافية:') }} {{ $invoice->feature?->name ?? __('ميزة إضافية') }}
                                    @else
                                        {{ $invoice->package?->name ?? __('اشتراك باقة') }}
                                    @endif
                                </h4>
                                <span class="text-[10px] text-clinic-muted font-medium block mt-0.5">
                                    @if ($invoice->isAddon() && !$invoice->ends_at)
                                        {{ __('تفعيل دائم (دفعة واحدة)') }}
@else
{{ __('من') }} {{ $invoice->starts_at?->format('Y-m-d') ?? '-' }} {{ __('إلى') }} {{ $invoice->ends_at?->format('Y-m-d') ?? '-' }}
                                        ({{ $invoice->months_count }} {{ __('شهر)') }}
@endif

                                </span>
                            </div>

                            <div class="text-left shrink-0">
                                <strong class="text-xs font-black font-mono text-clinic-text block">{{ number_format($invNet, 2) }} {{ __('ج.م') }}</strong>
                                <span class="text-[9px] text-clinic-muted font-mono">{{ $invoice->created_at?->format('Y-m-d') }}</span>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-clinic-border/40 flex items-center justify-end">
                            <a href="{{ route('mobile.doctor-admin.subscription.invoice', $invoice->id) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-clinic-card hover:bg-clinic-primary hover:text-white text-clinic-primary border border-clinic-primary/25 text-[10.5px] font-black transition-all">
                                <span class="material-symbols-outlined text-[14px]">receipt</span>
                                <span>{{ __('عرض الفاتورة الرسمية') }}</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center space-y-1.5">
                        <span class="material-symbols-outlined text-3xl text-clinic-muted">receipt_long</span>
                        <p class="text-xs font-bold text-clinic-muted">{{ __('لا توجد فواتير مسجلة للعيادة حتى الآن.') }}</p>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
</x-mobile.layout>
