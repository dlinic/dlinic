@props([
    'name' => 'allergies',
    'value' => 'حساسية خفيفة من البنسلين',
    'label' => 'هل لديك حساسية من أي دواء؟',
    'placeholder' => 'مثال: حساسية البنسلين، حساسية الأسبرين (أو اكتب لا يوجد)',
])

{{--
    ==============================================================================
    🌟 Drug Allergies Input Field Component
    ==============================================================================
--}}
<div class="space-y-1.5 text-right select-none">
    <label for="medical-allergies-input" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
        <span class="material-symbols-outlined text-[16px] text-amber-500" aria-hidden="true">warning</span>
        <span>{{ $label }}</span>
    </label>
    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-2xs transition-all">
        <input type="text"
               id="medical-allergies-input"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right" />
    </div>
</div>
