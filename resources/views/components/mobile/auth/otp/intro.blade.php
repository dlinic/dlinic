@props([
    'phone' => '010 1234 5678',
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
<div class="space-y-3 pt-1 text-center select-none">
    <!-- Doctor Avatar Header -->
    <div class="space-y-1.5">
        <div class="w-16 h-16 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs mx-auto bg-clinic-bg">
            <img src="{{ $doctorImage }}" alt="{{ $doctorName }}" class="w-full h-full object-cover rounded-full" />
        </div>
        <div>
            <h3 class="text-xs font-black text-clinic-text">{{ $doctorName }}</h3>
            <p class="text-[10px] text-clinic-primary font-bold mt-0.5">{{ $doctorSpecialty }}</p>
        </div>
    </div>

    <!-- OTP Title & Phone Hint -->
    <div class="space-y-2">
        <h2 class="text-2xl font-black text-clinic-text leading-tight tracking-tight">رمز التحقق الطبي 🔐</h2>
        
        <!-- Elegant Unified Phone Badge -->
        <div class="pt-0.5">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-clinic-card border border-clinic-border shadow-2xs text-xs">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0" aria-hidden="true">sms</span>
                <span class="text-clinic-muted font-bold text-[11px]">تم الإرسال إلى</span>
                <span class="font-black text-clinic-text font-mono text-xs tracking-wider" dir="ltr">{{ $phone }}</span>
                <a href="{{ $changePhoneUrl }}" 
                   title="تعديل رقم الهاتف"
                   class="text-clinic-primary hover:text-clinic-primary-hover font-black text-[11px] hover:underline inline-flex items-center gap-0.5 mr-1 pr-2 border-r border-clinic-border cursor-pointer">
                    <span>تعديل</span>
                    <span class="material-symbols-outlined text-[12px]" aria-hidden="true">edit</span>
                </a>
            </div>
        </div>
    </div>
</div>
