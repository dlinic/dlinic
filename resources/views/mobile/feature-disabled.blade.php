@php
    $isAr = app()->getLocale() === 'ar';
@endphp

<x-mobile.layout :hideBottomNav="false">
    <x-slot:title>{{ $isAr ? 'الخدمة غير مفعلة' : 'Feature Not Available' }}</x-slot:title>

    <div class="h-full min-h-[75vh] flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg p-6 text-center" dir="rtl">
        <!-- Ambient Background Glow -->
        <div class="absolute top-1/4 start-1/2 -translate-x-1/2 w-64 h-64 bg-slate-500/10 dark:bg-slate-500/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="my-auto space-y-6 relative z-10">
            <!-- Icon Illustration -->
            <div class="relative inline-flex items-center justify-center">
                <div class="w-24 h-24 rounded-3xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shadow-xl shadow-slate-500/5 mx-auto">
                    <span class="material-symbols-outlined text-[48px] text-slate-500 dark:text-slate-400">lock</span>
                </div>
            </div>

            <!-- Header Titles -->
            <div class="space-y-2">
                <h1 class="text-xl font-black text-clinic-text">
                    {{ $isAr ? 'هذه الميزة غير مفعلة للعيادة' : 'Feature Not Available for this Clinic' }}
                </h1>
                <p class="text-xs font-semibold text-clinic-muted max-w-[290px] mx-auto leading-relaxed">
                    {{ $isAr 
                        ? 'عذراً، هذه الخدمة غير مدرجة ضمن الباقة النشطة للعيادة حالياً. يرجى التواصل مع إدارة العيادة لتفعيلها.' 
                        : 'Sorry, this service is not included in the clinic’s currently active package. Please contact clinic administration.' }}
                </p>
                @if(!empty($featureName))
                    <div class="inline-block mt-2 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                        {{ $featureName }}
                    </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 max-w-[280px] mx-auto pt-4">
                <a href="{{ route('mobile.home') }}" 
                   class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">home</span>
                    <span>{{ $isAr ? 'العودة للرئيسية' : 'Back to Home' }}</span>
                </a>

                <button type="button" data-on-click="window.history.back()"
                   class="w-full py-3 px-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-clinic-text text-xs font-bold flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    <span>{{ $isAr ? 'الصفحة السابقة' : 'Go Back' }}</span>
                </button>
            </div>
        </div>

        <!-- Footer / Support info -->
        <div class="pt-4 text-[10px] text-clinic-muted/70 font-semibold">
            {{ $isAr ? 'يمكنك استعراض باقي الخدمات المتاحة من الصفحة الرئيسية' : 'You can browse available services from home' }}
        </div>
    </div>
</x-mobile.layout>
