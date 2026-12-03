<x-mobile.layout :activeTab="'subscription'">
    <x-slot:title>نتيجة دفع الاشتراك | {{ $clinic->name }}</x-slot:title>

    @php
        $isPaid = $billing && $billing->payment_status === 'paid';
        $isPending = $billing && $billing->payment_status === 'pending';
        $invNumber = $billing ? '#INV-'.str_pad((string) $billing->id, 5, '0', STR_PAD_LEFT) : null;
    @endphp

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" dir="rtl">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.doctor-admin.subscription')"
            title="حالة عملية الدفع"
            subtitle="متابعة تأكيد السداد وتفعيل الاشتراك"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="p-4 space-y-4 pb-28 text-right flex-1 overflow-y-auto hide-scrollbar">
            <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border shadow-xs text-center space-y-4">
                @if ($isPaid)
                    <div class="w-16 h-16 rounded-2xl bg-emerald-500/15 text-emerald-500 border border-emerald-500/25 flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-[36px]">check_circle</span>
                    </div>
                    <div class="space-y-1.5">
                        <h2 class="text-base font-black text-clinic-text">تم الدفع وتفعيل الخدمة بنجاح</h2>
                        <p class="text-xs text-clinic-muted font-medium leading-relaxed">
                            تم تأكيد سداد الفاتورة <strong class="font-mono text-clinic-primary">{{ $invNumber }}</strong> بنجاح عبر Paymob، وإرسال إشعار ورسالة التأكيد.
                        </p>
                    </div>
                @elseif ($isPending && $paymobSuccess)
                    <div class="w-16 h-16 rounded-2xl bg-amber-500/15 text-amber-500 border border-amber-500/25 flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-[36px] animate-spin">sync</span>
                    </div>
                    <div class="space-y-1.5">
                        <h2 class="text-base font-black text-clinic-text">جارٍ تأكيد عملية الدفع من Paymob</h2>
                        <p class="text-xs text-clinic-muted font-medium leading-relaxed">
                            تم استلام رد البوابة للفاتورة <strong class="font-mono text-clinic-primary">{{ $invNumber }}</strong> وبانتظار إشعار التسوية النهائي لتفعيل الباقة تلقائياً.
                        </p>
                    </div>
                @else
                    <div class="w-16 h-16 rounded-2xl bg-rose-500/15 text-rose-500 border border-rose-500/25 flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-[36px]">cancel</span>
                    </div>
                    <div class="space-y-1.5">
                        <h2 class="text-base font-black text-clinic-text">لم تكتمل عملية الدفع</h2>
                        <p class="text-xs text-clinic-muted font-medium leading-relaxed">
                            لم يتم تأكيد السداد لدى Paymob. يمكنك المحاولة مرة أخرى أو اختيار وسيلة دفع أخرى.
                        </p>
                    </div>
                @endif

                @if ($billing)
                    <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border text-right space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-clinic-muted font-bold">رقم الفاتورة</span>
                            <span class="font-black font-mono text-clinic-text">{{ $invNumber }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-clinic-muted font-bold">الخدمة / الباقة</span>
                            <span class="font-black text-clinic-text">
                                {{ ($billing->isAddon() || $billing->feature_id) ? ($billing->feature?->name ?? 'ميزة إضافية') : ($billing->package?->name ?? 'اشتراك باقة') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-clinic-muted font-bold">المبلغ</span>
                            <span class="font-black font-mono text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($billing->net_amount > 0 ? $billing->net_amount : $billing->amount), 2) }} ج.م
                            </span>
                        </div>
                    </div>
                @endif

                <div class="flex flex-col gap-2.5 pt-2">
                    @if ($billing)
                        <a href="{{ route('mobile.doctor-admin.subscription.invoice', $billing->id) }}"
                           class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black flex items-center justify-center gap-2 shadow-xs">
                            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            <span>عرض الفاتورة الرسمية</span>
                        </a>
                    @endif

                    @if ($isPending)
                        <a href="{{ url()->full() }}"
                           class="w-full py-3 px-4 rounded-2xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-black flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">refresh</span>
                            <span>تحديث حالة الفاتورة</span>
                        </a>
                    @endif

                    <a href="{{ route('mobile.doctor-admin.subscription') }}"
                       class="w-full py-3 px-4 rounded-2xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                        <span>العودة لصفحة الاشتراك</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-mobile.layout>
