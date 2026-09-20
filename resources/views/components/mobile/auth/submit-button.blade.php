@props([
    'id' => 'submit-btn',
    'textId' => 'submit-text',
    'iconId' => 'submit-icon',
    'text' => 'تأكيد والمتابعة',
    'icon' => 'check_circle',
    'type' => 'submit',
])

{{--
    ==============================================================================
    🌟 Master Shared Auth Submit Button Component
    ==============================================================================
--}}
<button type="{{ $type }}"
        id="{{ $id }}"
    {{ $attributes->merge(['class' => 'w-full py-3.5 px-4 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer']) }}>
    <span id="{{ $textId }}">{{ $text }}</span>
    <span class="material-symbols-outlined text-[18px]" id="{{ $iconId }}" aria-hidden="true">{{ $icon }}</span>
</button>
