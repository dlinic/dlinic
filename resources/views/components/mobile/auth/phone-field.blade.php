@props([
    'id' => 'phone-input',
    'name' => 'phone',
    'value' => '',
    'label' => null,
    'placeholder' => '01012345678',
    'required' => true,
])

@php
    $displayLabel = $label ?? (__('mobile.login.phone_label') . ($required ? ' *' : ''));
@endphp

{{--
    ==============================================================================
    🌟 Master Shared Auth Phone Input Field Component
    ==============================================================================
--}}
<div class="space-y-1 text-start select-none">
    <label for="{{ $id }}" class="text-xs font-bold text-clinic-text block">
        {{ $displayLabel }}
    </label>
    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
        <!-- Country Flag & Prefix (Always LTR formatted) -->
        <div class="flex items-center gap-1.5 text-xs font-bold text-clinic-muted rtl:pl-2.5 rtl:border-l ltr:pr-2.5 ltr:border-r border-clinic-border shrink-0 select-none whitespace-nowrap" dir="ltr">
            <span class="text-sm">🇪🇬</span>
            <span class="font-mono text-clinic-text font-bold">+20</span>
        </div>

        <input type="tel"
               id="{{ $id }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="tel"
               @if($required) required @endif
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start placeholder:text-start font-mono"
               dir="ltr" />
    </div>
</div>
