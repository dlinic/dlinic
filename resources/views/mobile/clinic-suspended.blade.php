@php
    $requestedLocale = request('lang') ?? request('locale') ?? session('locale') ?? app()->getLocale();
    $isAr = $requestedLocale !== 'en';
    $isStaffViewer = auth('staff')->check() || request()->is('mobile/doctor-admin*');
    $isAwaitingKyc = isset($clinic) && $clinic && $clinic->isAwaitingKycActivation();
    $isExpiredTrial = isset($clinic) && $clinic && $clinic->isExpiredTrial();
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>
        @if ($isStaffViewer && $isAwaitingKyc)
            {{ $isAr ? 'بانتظار اعتماد أوراق النقابة' : 'Awaiting License Approval' }}
        @elseif ($isStaffViewer && $isExpiredTrial)
            {{ $isAr ? 'انتهت فترة التجربة المجانية' : 'Free Trial Ended' }}
        @else
            {{ $isAr ? 'العيادة متوقفة مؤقتاً' : 'Clinic Temporarily Suspended' }}
        @endif
    </x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg p-6 text-center" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
        <!-- Ambient Background Glow -->
        <div class="absolute top-1/4 start-1/2 -translate-x-1/2 w-64 h-64 bg-amber-500/10 dark:bg-amber-500/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="my-auto space-y-6 relative z-10">
            <!-- Icon Illustration -->
            <div class="relative inline-flex items-center justify-center">
                <div class="w-24 h-24 rounded-3xl bg-amber-500/10 dark:bg-amber-500/20 border border-amber-500/30 flex items-center justify-center shadow-xl shadow-amber-500/10 mx-auto">
                    <span class="material-symbols-outlined text-[48px] text-amber-500">
                        {{ ($isStaffViewer && $isAwaitingKyc) ? 'verified_user' : (($isStaffViewer && $isExpiredTrial) ? 'hourglass_disabled' : 'pause_circle') }}
                    </span>
                </div>
            </div>

            <!-- Header Titles -->
            <div class="space-y-2">
                <h1 class="text-xl font-black text-clinic-text">
                    @if ($isStaffViewer && $isAwaitingKyc)
                        {{ $isAr ? 'تم استلام الدفع وبانتظار اعتماد أوراق النقابة' : 'Payment Received — Awaiting License Approval' }}
                    @elseif ($isStaffViewer && $isExpiredTrial)
                        {{ $isAr ? 'انتهت فترة التجربة المجانية (7 أيام)' : '7-Day Free Trial Ended' }}
                    @else
                        {{ $isAr ? 'العيادة متوقفة مؤقتاً لمراجعة الحساب' : 'Clinic Temporarily Suspended for Account Review' }}
                    @endif
                </h1>
                <p class="text-xs font-semibold text-clinic-muted max-w-[300px] mx-auto leading-relaxed">
                    @if ($isStaffViewer && $isAwaitingKyc)
                        {{ $isAr
                            ? 'شكراً لاشتراكك! عيادتك بانتظار مراجعة واعتماد أوراق النقابة من الإدارة. مدة اشتراكك المدفوعة ستبدأ بالكامل من يوم الموافقة دون خسارة أي يوم.'
                            : 'Thank you for subscribing! Your clinic is pending license review by our team. Your paid subscription period starts on the day of approval.' }}
                    @elseif ($isStaffViewer && $isExpiredTrial)
                        {{ $isAr
                            ? 'انتهت مدة التجربة المجانية لعيادتك. يمكنك الاشتراك في الباقة المناسبة الآن من شاشة باقتي والاشتراك بالمنصة لتفعيل عيادتك بالكامل.'
                            : 'Your free trial has ended. Subscribe to a plan now from My Plan & Subscription to activate your clinic.' }}
                    @else
                        {{ $isAr
                            ? 'عذراً، خدمات هذه العيادة متوقفة مؤقتاً لمراجعة الحساب والاشتراك أو الصيانة الدورية. يمكنك اختيار عيادة أخرى أو العودة لاحقاً.'
                            : 'Sorry, this clinic is temporarily suspended for account review or maintenance. You can choose another clinic or check back later.' }}
                    @endif
                </p>
                @if(isset($clinic) && $clinic)
                    <div class="inline-block mt-2 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                        {{ $clinic->name }}
                    </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 max-w-[280px] mx-auto pt-4">
                @if ($isStaffViewer && ($isAwaitingKyc || $isExpiredTrial || (isset($clinic) && $clinic && $clinic->subscription_suspended_at)))
                    <a href="{{ route('mobile.doctor-admin.subscription') }}"
                       class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">workspace_premium</span>
                        <span>{{ $isAwaitingKyc ? ($isAr ? 'رفع أوراق النقابة ومتابعة الاشتراك' : 'Upload License & View Subscription') : ($isAr ? 'باقتي والاشتراك بالمنصة' : 'My Plan & Subscription') }}</span>
                    </a>
                @endif

                <a href="{{ route('mobile.workspaces') }}"
                   class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">hub</span>
                    <span>{{ $isAr ? 'اختيار عيادة أخرى' : 'Choose Another Clinic' }}</span>
                </a>

                <a href="{{ route('mobile.choose-doctor') }}"
                   class="w-full py-3 px-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-clinic-text text-xs font-bold flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">medical_services</span>
                    <span>{{ $isAr ? 'دليل الأطباء والعيادات' : 'Browse Clinics' }}</span>
                </a>
            </div>
        </div>

        <!-- Footer / Support info -->
        <div class="pt-4 text-[10px] text-clinic-muted/70 font-semibold">
            {{ $isAr ? 'للاستفسارات والمساعدة يرجى التواصل مع الدعم الفني' : 'For inquiries and assistance, please contact support' }}
        </div>
    </div>
</x-mobile.layout>
