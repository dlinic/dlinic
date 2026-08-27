@props([
    'title' => 'هل نسيت كلمة المرور؟ 🔒',
    'description' => 'أدخل رقم هاتفك المسجل وسنرسل لك كود تحقق (OTP) لتتمكن من تعيين كلمة مرور جديدة لحسابك.',
])

{{--
    ==============================================================================
    🌟 Forgot Password Intro Heading Component
    ==============================================================================
--}}
<div class="space-y-1 pt-1 text-right select-none">
    <h2 class="text-xl font-black text-clinic-text leading-tight">{{ $title }}</h2>
    <p class="text-xs text-clinic-muted font-bold leading-relaxed">{{ $description }}</p>
</div>
