@props([
    'title' => 'بيانات الملف الطبي والشخصي 🩺',
    'description' => 'أدخل بياناتك بدقة لربطها بملفك الصحي وكشوفات العيادة.',
])

{{--
    ==============================================================================
    🌟 Register Intro Heading Component
    ==============================================================================
--}}
<div class="space-y-1 pt-1 text-center select-none">
    <h2 class="text-xl font-black text-clinic-text leading-tight">{{ $title }}</h2>
    <p class="text-xs text-clinic-muted font-bold leading-relaxed">{{ $description }}</p>
</div>
