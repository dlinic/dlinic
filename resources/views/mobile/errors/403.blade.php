@php
    $isAr = app()->getLocale() === 'ar';
    $errorMessage = !empty($exception?->getMessage()) 
        ? $exception->getMessage() 
        : (!empty($message) ? $message : ($isAr ? 'ليس لديك الصلاحية الكافية للوصول إلى هذا المحتوى أو العيادة.' : 'You are not authorized to access this resource.'));
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ $isAr ? 'غير مصرح بالدخول (403)' : 'Access Forbidden (403)' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg p-6 text-center">
        <!-- Ambient Background Glow -->
        <div class="absolute top-1/4 left-1/2 -translate-x-1/2 w-64 h-64 bg-amber-500/10 dark:bg-amber-500/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="my-auto space-y-6 relative z-10">
            <!-- Icon Illustration -->
            <div class="relative inline-flex items-center justify-center">
                <div class="w-24 h-24 rounded-3xl bg-amber-500/10 dark:bg-amber-500/20 border border-amber-500/30 flex items-center justify-center shadow-xl shadow-amber-500/10 mx-auto">
                    <span class="material-symbols-outlined text-[48px] text-amber-500">lock</span>
                </div>
            </div>

            <!-- Header Titles -->
            <div class="space-y-2">
                <h1 class="text-xl font-black text-clinic-text">
                    {{ $isAr ? 'غير مصرح بالدخول' : 'Access Restricted' }}
                </h1>
                <p class="text-xs font-semibold text-clinic-muted max-w-[280px] mx-auto leading-relaxed">
                    {{ $errorMessage }}
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col gap-3 max-w-[280px] mx-auto pt-4">
                <a href="{{ route('mobile.login') }}" 
                   class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">login</span>
                    <span>{{ $isAr ? 'تسجيل الدخول بحساب مصرح' : 'Sign in with Authorized Account' }}</span>
                </a>

                <a href="{{ route('mobile.auth-welcome') }}" 
                   class="w-full py-3.5 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] border border-clinic-border text-clinic-text text-xs font-black flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">home</span>
                    <span>{{ $isAr ? 'العودة للرئيسية' : 'Go to Home' }}</span>
                </a>
            </div>
        </div>

        <!-- Footer / Support info -->
        <div class="pt-4 text-[10px] text-clinic-muted/70 font-semibold">
            {{ $isAr ? 'مركز رعاية المرضى والمساعدة متوفر دائماً' : 'Support is always available' }}
        </div>
    </div>
</x-mobile.layout>
