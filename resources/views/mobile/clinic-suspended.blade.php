@php
    $requestedLocale = request('lang') ?? request('locale') ?? session('locale') ?? app()->getLocale();
    $isAr = $requestedLocale !== 'en';
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ $isAr ? 'العيادة متوقفة مؤقتاً' : 'Clinic Temporarily Suspended' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg p-6 text-center" dir="rtl">
        <!-- Ambient Background Glow -->
        <div class="absolute top-1/4 start-1/2 -translate-x-1/2 w-64 h-64 bg-amber-500/10 dark:bg-amber-500/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="my-auto space-y-6 relative z-10">
            <!-- Icon Illustration -->
            <div class="relative inline-flex items-center justify-center">
                <div class="w-24 h-24 rounded-3xl bg-amber-500/10 dark:bg-amber-500/20 border border-amber-500/30 flex items-center justify-center shadow-xl shadow-amber-500/10 mx-auto">
                    <span class="material-symbols-outlined text-[48px] text-amber-500">pause_circle</span>
                </div>
            </div>

            <!-- Header Titles -->
            <div class="space-y-2">
                <h1 class="text-xl font-black text-clinic-text">
                    {{ $isAr ? 'العيادة متوقفة مؤقتاً لمراجعة الحساب' : 'Clinic Temporarily Suspended for Account Review' }}
                </h1>
                <p class="text-xs font-semibold text-clinic-muted max-w-[300px] mx-auto leading-relaxed">
                    {{ $isAr 
                        ? 'عذراً، خدمات هذه العيادة متوقفة مؤقتاً لمراجعة الحساب والاشتراك أو الصيانة الدورية. يمكنك اختيار عيادة أخرى أو العودة لاحقاً.' 
                        : 'Sorry, this clinic is temporarily suspended for account review or maintenance. You can choose another clinic or check back later.' }}
                </p>
                @if(isset($clinic) && $clinic)
                    <div class="inline-block mt-2 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                        {{ $clinic->name }}
                    </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 max-w-[280px] mx-auto pt-4">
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
