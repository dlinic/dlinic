@props([
    'id' => 'phone-input',
    'name' => 'phone',
    'value' => '',
    'label' => 'رقم الهاتف المحمول *',
    'placeholder' => '010 1234 5678',
    'required' => true,
])

{{--
    ==============================================================================
    🌟 Master Shared Auth Phone Input Field Component
    ==============================================================================
--}}
<div class="space-y-1.5 text-right select-none">
    <label for="{{ $id }}" class="text-xs font-black text-clinic-text block">
        {{ $label }}
    </label>
    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-2xs transition-all">
        <span class="text-xs font-bold text-clinic-muted pl-2 border-l border-clinic-border flex items-center gap-1 shrink-0" dir="ltr">
            <span>🇪🇬</span>
            <span>+20</span>
        </span>
        <input type="tel"
               id="{{ $id }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="tel"
               @if($required) required @endif
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden focus:ring-0 p-0 text-left"
               dir="ltr" />
    </div>
</div>
