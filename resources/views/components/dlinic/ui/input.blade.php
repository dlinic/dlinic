@props([
    'type' => 'text',
    'icon' => null,
    'iconPosition' => 'start',
    'placeholder' => null,
    'value' => null,
    'name' => null,
    'id' => null,
    'disabled' => false,
    'size' => 'md',
])

@php
    $inputId = $id ?? ($name ?? 'dlinic_input_' . uniqid());

    $sizeClasses = match($size) {
        'sm' => 'py-2 text-xs rounded-xl',
        default => 'py-2.5 text-sm rounded-2xl',
    };

    $paddingClasses = match(true) {
        $icon && $iconPosition === 'start' => 'ps-10 pe-4',
        $icon && $iconPosition === 'end' => 'ps-4 pe-10',
        default => 'px-4',
    };
@endphp

<div class="relative w-full">
    @if($icon && $iconPosition === 'start')
        <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none text-slate-400">
            <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
        </div>
    @endif

    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $inputId }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        @disabled($disabled)
        {{ $attributes->merge([
            'class' => "w-full bg-[#F8FBFD] border border-slate-200 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0875D1]/20 focus:border-[#0875D1] focus:bg-white transition-all font-['Cairo'] disabled:opacity-50 disabled:bg-slate-100 {$sizeClasses} {$paddingClasses}"
        ]) }}
    />

    @if($icon && $iconPosition === 'end')
        <div class="absolute inset-y-0 end-0 flex items-center pe-3 pointer-events-none text-slate-400">
            <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
        </div>
    @endif
</div>
