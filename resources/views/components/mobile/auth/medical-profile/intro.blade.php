@props([
    'title' => 'صحتك ورعايتك أولويتنا 🩺',
    'description' => 'ساعدنا في تخصيص رعايتك الطبية بالإجابة السريعة على هذه الأسئلة الصحية الأولية.',
])

{{--
    ==============================================================================
    🌟 Medical Profile Intro Heading Component
    ==============================================================================
--}}
<div class="space-y-1 pt-1 text-right select-none">
    <h2 class="text-xl font-black text-clinic-text leading-tight">{{ $title }}</h2>
    <p class="text-xs text-clinic-muted font-bold leading-relaxed">{{ $description }}</p>
</div>
