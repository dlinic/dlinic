@props([
    'title' => 'أهلاً بعودتك! 👋',
    'description' => 'سجل دخولك لمتابعة خطتك العلاجية والتواصل مع الطبيب.',
])

{{--
    ==============================================================================
    🌟 Login Intro Heading Component
    ==============================================================================
--}}
<div class="space-y-1.5 pt-1 text-center select-none">
    <h2 class="text-2xl font-black text-clinic-text leading-tight tracking-tight">{{ $title }}</h2>
    <p class="text-xs text-clinic-muted font-bold leading-relaxed px-2">{{ $description }}</p>
</div>
