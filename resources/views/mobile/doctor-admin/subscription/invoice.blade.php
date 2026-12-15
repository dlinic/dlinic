<x-mobile.layout :activeTab="'subscription'">
    <x-slot:title>{{ __('فاتورة رقم #INV-') }}{{ str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT) }} | Dlinic</x-slot:title>

    @php
        $invNumber = '#INV-'.str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT);
        $grossAmount = (float) ($subscription->gross_amount > 0
            ? $subscription->gross_amount
            : ($subscription->isAddon() ? $subscription->amount : $subscription->amount * $subscription->months_count));
        $netAmount = (float) (($subscription->net_amount > 0 || $subscription->discount_amount > 0 || $subscription->discount_percent > 0)
            ? $subscription->net_amount
            : $subscription->amount);
        $discountValue = max(0, round($grossAmount - $netAmount, 2));
        $statusBadge = match ($subscription->payment_status) {
            'paid' => ['label' => __('مدفوعة (Paid)'), 'cls' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30'],
            'pending' => ['label' => __('معلقة (Pending)'), 'cls' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30'],
            'refunded', 'partially_refunded' => ['label' => __('مسترجعة (Refunded)'), 'cls' => 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border-indigo-500/30'],
            default => ['label' => __('فشلت (Failed)'), 'cls' => 'bg-rose-500/15 text-rose-600 dark:text-rose-400 border-rose-500/30'],
        };
    @endphp

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="print:hidden">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.doctor-admin.subscription')"
                :title="__('الفاتورة الرسمية')"
                subtitle="{{ __('فاتورة اشتراك منصة Dlinic رقم :number', ['number' => $invNumber]) }}"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar">
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-4">
                <!-- رأس الفاتورة -->
                <div class="flex items-start justify-between border-b border-clinic-border/60 pb-3">
                    <div>
                        <span class="text-[10px] font-bold text-clinic-primary block">{{ __('منصة Dlinic الطبية') }}</span>
                        <h2 class="text-base font-black text-clinic-text font-mono">{{ $invNumber }}</h2>
                        <span class="text-[10px] text-clinic-muted font-mono">{{ __('تاريخ الإصدار:') }} {{ $subscription->created_at?->format('Y-m-d') ?? date('Y-m-d') }}</span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full border text-[10px] font-black {{ $statusBadge['cls'] }}">
                        {{ $statusBadge['label'] }}
                    </span>
                </div>

                <!-- بيانات المورد والعيادة -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-[11px]">
                    <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-1">
                        <span class="text-[9.5px] font-black text-clinic-muted block">{{ __('المنصة الموردة') }}</span>
                        @php
                            // Same contact details the admin sets for the landing page.
                            $landing = app(\App\Services\LandingPageService::class)->getSettings();
                            $isAr = app()->getLocale() === 'ar';
                            $platformName = ($isAr ? $landing['landing_brand_name_ar'] : $landing['landing_brand_name_en']) ?: config('app.name', 'Dlinic');
                            $platformAddress = $isAr ? $landing['landing_contact_address_ar'] : $landing['landing_contact_address_en'];
                            $platformEmail = $landing['landing_contact_email'] ?? null;
                            // The built-in phone is a placeholder: show a phone only once the admin saved one.
                            $platformPhone = \App\Models\PlatformSetting::get('landing_contact_phone');
                        @endphp
                        <strong class="text-xs font-black text-clinic-text block">{{ $platformName }}</strong>
                        @if ($platformAddress)
                            <span class="text-clinic-muted block">{{ $platformAddress }}</span>
                        @endif
                        @if ($platformEmail)
                            <span class="text-clinic-muted block font-mono">{{ $platformEmail }}</span>
                        @endif
                        @if ($platformPhone)
                            <span class="text-clinic-muted block font-mono" dir="ltr">{{ $platformPhone }}</span>
                        @endif
                    </div>

                    <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-1">
                        <span class="text-[9.5px] font-black text-clinic-muted block">{{ __('إلى العيادة العميل') }}</span>
                        <strong class="text-xs font-black text-clinic-text block">{{ $clinic->name }}</strong>
                        <span class="text-clinic-muted block">{{ __('الطبيب:') }} {{ $clinic->doctor_name ?? '-' }}</span>
                        <span class="text-clinic-muted block">{{ __('التخصص:') }} {{ $clinic->specialty?->name ?? '-' }}</span>
                    </div>
                </div>

                <!-- تفاصيل الخدمة -->
                <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border/70 space-y-2 text-xs">
                    <div class="flex items-center justify-between border-b border-clinic-border/40 pb-2">
                        <span class="text-clinic-muted font-bold">{{ __('البيان / الخدمة') }}</span>
                        <strong class="font-black text-clinic-text">
                            @if ($subscription->isAddon() || $subscription->feature_id)
                                {{ __('ميزة إضافية:') }} {{ $subscription->feature?->name ?? '-' }}
                            @else
                                {{ __('اشتراك باقة:') }} {{ $subscription->package?->name ?? '-' }}
                            @endif
                        </strong>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted font-bold">{{ __('فترة الفاتورة') }}</span>
                        <span class="font-bold font-mono text-clinic-text">
                            @if ($subscription->isAddon() && !$subscription->ends_at)
                                {{ $subscription->starts_at?->format('Y-m-d') ?? '-' }} {{ __('(دائمة)') }}
@else

                                {{ $subscription->starts_at?->format('Y-m-d') ?? '-' }} {{ __('إلى') }} {{ $subscription->ends_at?->format('Y-m-d') ?? '-' }}
                            @endif
                        </span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted font-bold">{{ __('المدة / الدورية') }}</span>
                        <span class="font-bold text-clinic-text">
                            @if ($subscription->isAddon() && $subscription->billing_cycle === 'one_time')
                                {{ __('دفعة واحدة') }}
@else

                                {{ $subscription->months_count }} {{ __('شهر (') }}{{ number_format((float) $subscription->amount, 2) }} {{ __('ج.م/شهر)') }}
@endif

                        </span>
                    </div>

                    <div class="flex items-center justify-between border-t border-clinic-border/40 pt-2">
                        <span class="text-clinic-muted font-bold">{{ __('المبلغ الإجمالي') }}</span>
                        <span class="font-black font-mono text-clinic-text">{{ number_format($grossAmount, 2) }} {{ __('ج.م') }}</span>
                    </div>

                    @if ($discountValue > 0)
                        <div class="flex items-center justify-between text-amber-600 dark:text-amber-400">
                            <span class="font-bold">{{ __('الخصم المطبق') }}</span>
                            <span class="font-black font-mono">- {{ number_format($discountValue, 2) }} {{ __('ج.م') }}</span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between border-t border-clinic-border pt-2">
                        <span class="font-black text-clinic-text">{{ __('الصافي المستحق') }}</span>
                        <strong class="text-base font-black font-mono text-emerald-600 dark:text-emerald-400">{{ number_format($netAmount, 2) }} {{ __('ج.م') }}</strong>
                    </div>
                </div>

                <!-- ملاحظات -->
                <div class="bg-clinic-primary-soft rounded-2xl p-3 border border-clinic-primary/20 text-[10px] font-bold text-clinic-primary leading-relaxed">
                    {{ __('هذه الفاتورة صادرة إلكترونياً وتعتبر إشعاراً رسمياً بالاشتراك في منصة Dlinic.') }}
                    @if (!empty($subscription->paymob_transaction_id))
                        <span class="block mt-1 font-mono">{{ __('رقم معاملة Paymob:') }} {{ $subscription->paymob_transaction_id }}</span>
                    @endif
                </div>

                <!-- أزرار الطباعة والرجوع -->
                <div class="print:hidden grid grid-cols-2 gap-2.5 pt-1">
                    <a href="{{ route('mobile.doctor-admin.subscription.invoice.pdf', $subscription->id) }}"
                       class="py-2.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">picture_as_pdf</span>
                        <span>{{ __('تحميل الفاتورة PDF') }}</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.subscription') }}"
                       class="py-2.5 px-4 rounded-2xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px]">{{ app()->getLocale() === 'ar' ? 'arrow_forward' : 'arrow_back' }}</span>
                        <span>{{ __('رجوع للاشتراك') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-mobile.layout>
