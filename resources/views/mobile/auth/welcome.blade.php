@php
    $docName = $clinic->doctor_name ?? null;
    if ($docName) {
        $clinicTitle = (str_starts_with($docName, 'د.') || str_starts_with($docName, 'أ.د.'))
            ? 'عيادة ' . $docName
            : 'عيادة د. ' . $docName;
    } else {
        $clinicTitle = $clinic->name ?? 'عيادة د. أحمد خليل';
    }
    $clinicName = $clinicTitle;
    $clinicFacilityName = $clinic->name ?? $clinicTitle;
    $doctorSubtitle = $clinic->specialty->name ?? 'استشاري أمراض القلب والأوعية الدموية';
    $clinicLogo = ($clinic && $clinic->logo)
        ? asset('storage/' . $clinic->logo)
        : 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80';
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>بوابة الدخول وإنشاء حساب - {{ $clinicTitle }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            :avatarImage="$clinicLogo"
            :title="$clinicTitle"
            :subtitle="$doctorSubtitle"
        />

        <!-- 🔹 2. Main Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 flex flex-col justify-between text-center">

            <!-- Hero Graphic & Doctor Brand -->
            <div class="space-y-6 pt-2 my-auto">
                <!-- Branding Card with ambient glow -->
                <div class="relative flex items-center justify-center">
                    <div class="absolute -inset-2 bg-clinic-primary/20 rounded-[32px] blur-xl pointer-events-none"></div>
                    <div
                        class="relative w-24 h-24 rounded-[28px] p-2 bg-gradient-to-b from-clinic-primary/20 via-clinic-card to-clinic-bg-subtle border border-clinic-primary/30 shadow-xl shadow-clinic-primary/15 flex items-center justify-center">
                        <div class="w-full h-full rounded-[20px] bg-clinic-card flex items-center justify-center text-clinic-primary shadow-inner">
                            <span class="material-symbols-outlined text-[44px]">cardiology</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        العيادة الرقمية التخصصية
                    </div>
                    <h1 class="text-2xl font-black text-clinic-text leading-tight" id="auth-welcome-doctor-name">{{ $clinicName }}</h1>
                    <p class="text-xs text-clinic-muted leading-relaxed px-4 font-medium max-w-[320px] mx-auto">
                        بوابتك الطبية الذكية لمتابعة صحة القلب، حجز المواعيد، واستشارات الفيديو المباشرة بكل أمان.
                    </p>

                </div>
            </div>

            <!-- Action Buttons Group & Compliance -->
            <div class="space-y-4 pt-4 pb-2">
                <div class="space-y-3">
                    <!-- Login Button -->
                    <a href="/mobile/login"
                       class="w-full py-4 px-5 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">login</span>
                        <span>تسجيل الدخول بالهاتف</span>
                    </a>

                    <!-- Register Button -->
                    <a href="/mobile/register"
                       class="w-full py-4 px-5 bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-primary border-2 border-clinic-primary/30 font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">person_add</span>
                        <span>إنشاء حساب مريض جديد</span>
                    </a>
                </div>

                <!-- Footer Compliance -->
                <div class="pt-2 text-[10px] text-clinic-muted leading-relaxed">
                    بمتابعتك فإنك توافق على
                    <button type="button" data-open-terms-modal
                            class="text-clinic-primary font-bold hover:underline cursor-pointer bg-transparent border-0 p-0 inline">شروط الاستخدام
                    </button>
                    و
                    <button type="button" data-open-terms-modal
                            class="text-clinic-primary font-bold hover:underline cursor-pointer bg-transparent border-0 p-0 inline">سياسة الخصوصية الطبية
                    </button>
                </div>
            </div>

        </div>

    </div>

    <!-- Specialized Terms Bottom Sheet Modal -->
    <x-slot:modals>
        <x-mobile.auth.register.terms-modal :doctorName="$clinicName"/>
    </x-slot:modals>

    @push('scripts')
        @vite(['resources/js/mobile/pages/authWelcomePage.js'])
    @endpush
</x-mobile.layout>
