@props([
    'phone' => '01012345678',
    'digitsCount' => 6,
    'doctorName' => 'عيادة د. أحمد خليل',
    'doctorSpecialty' => 'استشاري أمراض القلب والأوعية الدموية',
    'doctorImage' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    'changePhoneUrl' => '/mobile/login',
])

{{--
    ==============================================================================
    🌟 OTP Intro Heading & Doctor Brand Component
    ==============================================================================
--}}
<div class="space-y-2.5 pt-1 text-center select-none">
    <!-- Intro Title & Subtitle -->
    <div class="space-y-1.5 px-2">
        <h2 class="text-lg sm:text-xl font-black text-clinic-text leading-snug">رمز التحقق الطبي 🔐</h2>
        <p class="text-xs text-clinic-muted font-medium leading-relaxed max-w-[92%] mx-auto">
            أدخل رمز التحقق المكون من {{ $digitsCount }} أرقام المرسل عبر رسالة نصية (SMS) إلى هاتفك.
        </p>
    </div>
    
    <!-- Unified Phone Badge -->
    <div class="pt-1 flex items-center justify-center">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-clinic-card border border-clinic-border shadow-2xs text-xs">
            <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0" aria-hidden="true">sms</span>
            <span class="text-clinic-muted font-bold text-[11px]">تم الإرسال إلى</span>
            <span class="font-black text-clinic-text font-mono text-xs tracking-wider" dir="ltr">{{ $phone }}</span>
        </div>
    </div>
</div>
