@props([
    'title' => 'اختر كلمة مرور قوية 🛡️',
    'description' => 'تأكد من اختيار كلمة مرور يصعب تخمينها لحماية ملفك الطبي وسجلاتك الصحية.',
])

{{--
    ==============================================================================
    🌟 New Password Intro Heading Component
    ==============================================================================
--}}
<div class="space-y-1 pt-1 text-right select-none">
    <h2 class="text-xl font-black text-clinic-text leading-tight">{{ $title }}</h2>
    <p class="text-xs text-clinic-muted font-bold leading-relaxed">{{ $description }}</p>
</div>
