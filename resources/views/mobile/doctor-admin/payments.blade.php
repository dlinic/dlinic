<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('مدفوعات المواعيد | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('مدفوعات المواعيد')" :subtitle="__('إدارة عمليات السداد الإلكتروني واسترداد الأموال (Paymob)')" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-28 text-start">

            {{-- تنبيهات الحالة --}}
            @if(session('status') || session('success'))
                <div class="p-3 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('status') ?? session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-3 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-600 dark:text-red-400 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            {{-- ملخص الحالات الأربع --}}
            <div class="grid grid-cols-2 gap-2.5">
                @foreach ($data['summary'] as $s)
                    @php
                        $colors = [
                            'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                            'amber'   => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                            'blue'    => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                            'red'     => 'bg-red-500/10 text-red-600 dark:text-red-400 border-red-500/20',
                        ];
                        $cls = $colors[$s['color']] ?? $colors['emerald'];
                    @endphp
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-1">
                        <span class="text-[10px] font-bold text-clinic-muted block">{{ $s['label'] }}</span>
                        <span class="text-base font-black font-mono text-clinic-text block">{{ $s['value'] }}</span>
                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full border {{ $cls }} inline-block">{{ $s['unit'] }}</span>
                    </div>
                @endforeach
            </div>

            {{-- رابط تقرير الإيرادات التفصيلي --}}
            <a href="{{ route('mobile.doctor-admin.revenue-report') }}"
               class="bg-clinic-primary-soft border border-clinic-primary/20 rounded-2xl p-3 flex items-center justify-between transition-colors hover:bg-clinic-primary/15">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">analytics</span>
                    <span class="text-xs font-black text-clinic-primary">{{ __('عرض تقرير الإيرادات التفصيلي') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">chevron_left</span>
            </a>

            {{-- قائمة المدفوعات --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">{{ __('آخر عمليات الدفع') }}</h5>
                    @if(!empty($data['user_can_refund']))
                        <span class="text-[9.5px] font-black px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[12px]">security</span>
                            {{ __('صلاحية استرداد الأموال مفعلة') }}
                        </span>
                    @endif
                </div>

                @forelse ($data['payments'] as $pay)
                    @php
                        $badge = match($pay['status']) {
                            'paid'     => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                            'pending'  => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                            'refunded' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                            'failed'   => 'bg-red-500/10 text-red-600 dark:text-red-400 border-red-500/20',
                            default    => 'bg-clinic-bg-subtle text-clinic-muted border-clinic-border',
                        };
                    @endphp
                    <div id="payment-card-{{ $pay['id'] }}" class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2.5">

                        {{-- رأس الكارت: رقم المرجع + حالة الدفع --}}
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                            <span class="text-[10px] font-mono font-black text-clinic-primary">{{ $pay['ref'] }}</span>
                            <span class="text-[9px] font-black px-2.5 py-0.5 rounded-full border {{ $badge }}">
                                {{ $pay['status_ar'] }}
                            </span>
                        </div>

                        {{-- بيانات المريض والخدمة --}}
                        <div class="space-y-0.5">
                            <h5 class="text-xs font-black text-clinic-text">{{ $pay['patient'] }}</h5>
                            <p class="text-[10px] text-clinic-muted font-medium">{{ $pay['service'] }}</p>
                        </div>

                        {{-- تنبيه وجود شكوى مرتبطة بالموعد --}}
                        @if(!empty($pay['has_dispute']))
                            <div class="p-2 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-[10px] font-bold flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px] shrink-0">warning</span>
                                <span>{{ __('شكوى قائمة من المريض:') }} {{ $pay['dispute_subject'] ?? __('طلب استرداد / شكوى') }}</span>
                            </div>
                        @endif

                        {{-- ملخص عملية الاسترداد إن تمت --}}
                        @if($pay['status'] === 'refunded' || !empty($pay['raw_refunded_amount']))
                            <div class="p-2.5 rounded-2xl bg-blue-500/10 border border-blue-500/20 text-[10px] space-y-1">
                                <div class="flex items-center justify-between font-black text-blue-600 dark:text-blue-400">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">history</span>
                                        <span>{{ __('تم الاسترداد لحساب المريض (Paymob)') }}</span>
                                    </span>
                                    <span class="font-mono font-bold">{{ $pay['refunded_amount'] ?? '' }}</span>
                                </div>
                                @if(!empty($pay['refund_reason']))
                                    <p class="text-clinic-muted font-medium">{{ __('السبب:') }} {{ $pay['refund_reason'] }}</p>
                                @endif
                                @if(!empty($pay['refunded_at']))
                                    <p class="text-clinic-muted text-[9px] font-mono">{{ $pay['refunded_at'] }}</p>
                                @endif
                            </div>
                        @endif

                        {{-- الزر التنفيذي لاسترداد الأموال للمريض --}}
                        @if(!empty($data['user_can_refund']) && !empty($pay['can_refund']))
                            <div class="pt-1.5 border-t border-clinic-border/50">
                                <button type="button"
                                        data-on-click="openRefundModal({{ Js::from($pay) }})"
                                        class="w-full py-2 px-3 rounded-2xl bg-amber-500/10 hover:bg-amber-500/20 active:scale-[0.98] text-amber-700 dark:text-amber-400 border border-amber-500/30 flex items-center justify-center gap-1.5 text-xs font-black transition-all cursor-pointer shadow-2xs">
                                    <span class="material-symbols-outlined text-[16px]">currency_exchange</span>
                                    <span>{{ __('إرجاع المبلغ لحساب المريض (Paymob)') }}</span>
                                </button>
                            </div>
                        @endif

                        {{-- التذييل: المبلغ + الفرع + التاريخ --}}
                        <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-[9px] text-clinic-muted">
                            <span class="font-mono font-black text-clinic-text text-xs">{{ $pay['amount'] }}</span>
                            <div class="flex items-center gap-2">
                                <span>{{ $pay['branch'] }}</span>
                                <span class="font-mono">{{ $pay['date'] }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-8 border border-clinic-border text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center mx-auto">
                            <span class="material-symbols-outlined text-2xl">receipt_long</span>
                        </div>
                        <div class="space-y-1">
                            <h6 class="text-xs font-black text-clinic-text">{{ __('لا توجد عمليات دفع مسجلة') }}</h6>
                            <p class="text-[10px] text-clinic-muted">{{ __('لم يتم تسجيل أي معاملات سداد مالية في العيادة حتى الآن.') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- إشعار محرك الاسترداد --}}
            <p class="text-[9px] text-clinic-muted text-center px-4 leading-relaxed">
                <span class="material-symbols-outlined text-[11px] align-middle text-emerald-500">verified_user</span>
                {{ __('محرك استرداد الأموال: يتيح للطبيب وطاقم العيادة المصرح لهم إرجاع المبالغ لحساب المريض على Paymob تلقائياً عند إلغاء الموعد أو قبول شكوى المريض.') }}
            </p>
        </div>
    </div>

    {{-- نافذة محرك استرداد الأموال التفاعلية (Executive Refund Bottom Sheet Modal) --}}
    <div id="refund-modal" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/70 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-md rounded-t-3xl sm:rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-start max-h-[90vh] overflow-y-auto">

            {{-- رأس النافذة --}}
            <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl">currency_exchange</span>
                    </div>
                    <div>
                        <h4 class="text-sm font-black text-clinic-text">{{ __('محرك استرداد الأموال') }}</h4>
                        <p class="text-[10px] text-clinic-muted font-medium">{{ __('إرجاع فوري لحساب المريض على Paymob') }}</p>
                    </div>
                </div>
                <button type="button" data-on-click="closeRefundModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>

            {{-- ملخص المعاملة المالية --}}
            <div class="bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-clinic-muted font-bold">{{ __('المريض:') }}</span>
                    <span id="refund-patient-name" class="font-black text-clinic-text">--</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-clinic-muted font-bold">{{ __('رقم المرجع (Transaction):') }}</span>
                    <span id="refund-ref-code" class="font-mono font-black text-clinic-primary text-[11px]">--</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-clinic-muted font-bold">{{ __('بوابة السداد:') }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[10px] font-black border border-emerald-500/20">{{ __('Paymob / بطاقة بنكية') }}</span>
                </div>
                <div class="flex items-center justify-between border-t border-clinic-border/50 pt-2">
                    <span class="text-clinic-muted font-bold">{{ __('المبلغ القابل للاسترداد:') }}</span>
                    <span id="refund-max-amount" class="font-mono font-black text-emerald-600 text-sm">--</span>
                </div>
                <div id="refund-dispute-alert" class="hidden mt-2 p-2 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-[10px] font-bold">
                    <span class="material-symbols-outlined text-[13px] align-middle">warning</span>
                    <span id="refund-dispute-text">{{ __('توجد شكوى مقدمة من المريض بخصوص هذا الموعد.') }}</span>
                </div>
            </div>

            {{-- نموذج استرداد الأموال التنفيذي --}}
            <form id="refund-form" data-on-submit="executeRefund(event)" class="space-y-3.5">
                <input type="hidden" id="refund-payment-id" name="payment_id" value="">

                {{-- أسباب سريعة جاهزة للاختيار --}}
                <div class="space-y-1.5">
                    <label class="text-[11px] font-black text-clinic-text block">{{ __('أسباب سريعة') }}</label>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" data-on-click="setRefundReason({{ json_encode(__('إلغاء الموعد واعتذار العيادة'), JSON_UNESCAPED_UNICODE) }})" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text transition-all">{{ __('إلغاء الموعد واعتذار العيادة') }}</button>
                        <button type="button" data-on-click="setRefundReason({{ json_encode(__('قبول شكوى المريض وتسوية المعاملة'), JSON_UNESCAPED_UNICODE) }})" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text transition-all">{{ __('قبول شكوى المريض وتسوية المعاملة') }}</button>
                        <button type="button" data-on-click="setRefundReason({{ json_encode(__('طلب المريض إلغاء الحجز لظرف طارئ'), JSON_UNESCAPED_UNICODE) }})" class="text-[10px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text transition-all">{{ __('طلب المريض لظرف طارئ') }}</button>
                    </div>
                </div>

                {{-- نص سبب الاسترداد --}}
                <div class="space-y-1">
                    <label for="refund-reason-input" class="text-[11px] font-black text-clinic-text block">{{ __('سبب الاسترداد') }} <span class="text-rose-500">*</span></label>
                    <textarea id="refund-reason-input" required rows="2" class="w-full text-xs p-3 rounded-2xl bg-clinic-bg border border-clinic-border focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-clinic-text transition-all resize-none" placeholder="{{ __('اكتب سبب الاسترداد وملاحظات الإلغاء أو تسوية الشكوى...') }}"></textarea>
                </div>

                {{-- مبلغ الاسترداد --}}
                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <label for="refund-amount-input" class="text-[11px] font-black text-clinic-text">{{ __('المبلغ المطلوب استرداده') }}</label>
                        <button type="button" data-on-click="resetToFullRefund()" class="text-[10px] font-bold text-clinic-primary hover:underline">{{ __('استرداد كامل المبلغ') }}</button>
                    </div>
                    <div class="relative">
                        <input type="number" step="0.01" min="0.01" id="refund-amount-input" required class="w-full text-xs font-mono font-bold p-3 pe-12 rounded-2xl bg-clinic-bg border border-clinic-border focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-clinic-text transition-all">
                        <span class="absolute end-3 top-1/2 -translate-y-1/2 text-[10px] font-bold text-clinic-muted">{{ __('ج.م') }}</span>
                    </div>
                    <p class="text-[9px] text-clinic-muted">{{ __('يمكن تعديل المبلغ للاسترداد الجزئي، أو تركه كما هو للاسترداد الكامل.') }}</p>
                </div>

                {{-- تنبيه الآثار التلقائية --}}
                <div class="p-2.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-[10px] text-amber-700 dark:text-amber-400 space-y-0.5">
                    <div class="font-black flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">info</span>
                        <span>{{ __('التنفيذ التلقائي لعملية الاسترداد:') }}</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 ps-1 text-[9.5px]">
                        <li>{{ __('إرجاع المبلغ فورياً لحساب وبطاقة المريض على Paymob.') }}</li>
                        <li>{{ __('تحديث حالة الموعد المرتبط إلى (ملغي / مسترد) تلقائياً.') }}</li>
                        <li>{{ __('إغلاق وتسوية شكوى المريض المرتبطة تلقائياً.') }}</li>
                    </ul>
                </div>

                {{-- أزرار التنفيذ --}}
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" data-on-click="closeRefundModal()" class="flex-1 py-2.5 rounded-2xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors">
                        {{ __('تراجع') }}
                    </button>
                    <button type="submit" id="refund-submit-btn" class="flex-2 py-2.5 rounded-2xl bg-amber-600 hover:bg-amber-700 active:scale-[0.98] text-white font-black text-xs transition-all flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                        <span id="refund-submit-label">{{ __('تأكيد الاسترداد عبر Paymob') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        var currentRefundPayment = null;

        function openRefundModal(payment) {
            currentRefundPayment = payment;
            document.getElementById('refund-payment-id').value = payment.id;
            document.getElementById('refund-patient-name').textContent = payment.patient || '--';
            document.getElementById('refund-ref-code').textContent = payment.ref || '--';
            document.getElementById('refund-max-amount').textContent = payment.refundable_amount_formatted || payment.amount;
            document.getElementById('refund-amount-input').value = payment.refundable_amount ?? payment.raw_amount;
            document.getElementById('refund-amount-input').max = payment.refundable_amount ?? payment.raw_amount;

            // Handle dispute notice
            const disputeAlert = document.getElementById('refund-dispute-alert');
            const disputeText = document.getElementById('refund-dispute-text');
            if (payment.has_dispute) {
                disputeText.textContent = {{ \Illuminate\Support\Js::from(__('توجد شكوى مقدمة من المريض: ')) }} + (payment.dispute_subject || {{ \Illuminate\Support\Js::from(__('طلب استرداد وتسوية')) }});
                disputeAlert.classList.remove('hidden');
                document.getElementById('refund-reason-input').value = {{ \Illuminate\Support\Js::from(__('قبول شكوى المريض وتسوية المعاملة: ')) }} + (payment.dispute_subject || '');
            } else {
                disputeAlert.classList.add('hidden');
                document.getElementById('refund-reason-input').value = {{ \Illuminate\Support\Js::from(__('إلغاء الموعد بناءً على طلب العيادة وإرجاع المبلغ للبطاقة.')) }};
            }

            document.getElementById('refund-modal').classList.remove('hidden');
        }

        function closeRefundModal() {
            document.getElementById('refund-modal').classList.add('hidden');
            currentRefundPayment = null;
        }

        function setRefundReason(reason) {
            document.getElementById('refund-reason-input').value = reason;
        }

        function resetToFullRefund() {
            if (currentRefundPayment) {
                document.getElementById('refund-amount-input').value = currentRefundPayment.refundable_amount ?? currentRefundPayment.raw_amount;
            }
        }

        async function executeRefund(event) {
            event.preventDefault();
            if (!currentRefundPayment) return;

            const paymentId = currentRefundPayment.id;
            const reason = document.getElementById('refund-reason-input').value.trim();
            const amount = parseFloat(document.getElementById('refund-amount-input').value);

            if (!reason) {
                window.appAlert({{ \Illuminate\Support\Js::from(__('يرجى كتابة سبب الاسترداد.')) }});
                return;
            }

            if (isNaN(amount) || amount <= 0) {
                window.appAlert({{ \Illuminate\Support\Js::from(__('يرجى إدخال مبلغ استرداد صالح.')) }});
                return;
            }

            const submitBtn = document.getElementById('refund-submit-btn');
            const submitLabel = document.getElementById('refund-submit-label');
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
            submitLabel.textContent = {{ \Illuminate\Support\Js::from(__('جاري تنفيذ الاسترداد عبر Paymob...')) }};

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch(`/mobile/doctor-admin/payments/${paymentId}/refund`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        refund_reason: reason,
                        refund_amount: amount,
                    }),
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    closeRefundModal();
                    await window.appAlert(data.message || {{ \Illuminate\Support\Js::from(__('تم استرداد المبلغ بنجاح عبر Paymob.')) }});
                    window.location.reload();
                } else {
                    window.appAlert(data.message || {{ \Illuminate\Support\Js::from(__('تعذر استرداد المبلغ عبر بوابة الدفع.')) }});
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-70', 'cursor-not-allowed');
                    submitLabel.textContent = {{ \Illuminate\Support\Js::from(__('تأكيد الاسترداد عبر Paymob')) }};
                }
            } catch (err) {
                window.appAlert({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء معالجة الاسترداد، يرجى المحاولة مرة أخرى.')) }});
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-70', 'cursor-not-allowed');
                submitLabel.textContent = {{ \Illuminate\Support\Js::from(__('تأكيد الاسترداد عبر Paymob')) }};
            }
        }

        // Close on click backdrop
        document.getElementById('refund-modal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeRefundModal();
            }
        });
    </script>
    @endpush
</x-mobile.layout>
