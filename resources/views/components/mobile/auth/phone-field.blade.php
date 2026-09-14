@props([
    'id' => 'phone-input',
    'name' => 'phone',
    'value' => '',
    'label' => 'رقم الهاتف المحمول *',
    'placeholder' => '01012345678',
    'required' => true,
])

{{--
    ==============================================================================
    🌟 Master Shared Auth Phone Input Field Component
    ==============================================================================
--}}
<div class="space-y-1 text-right select-none">
    <label for="{{ $id }}" class="text-xs font-bold text-clinic-text block">
        {{ $label }}
    </label>
    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
        <!-- Country Flag & Prefix (Flag on right before +20) -->
        <div class="flex items-center gap-1.5 text-xs font-bold text-clinic-muted pl-2.5 border-l border-clinic-border shrink-0 select-none whitespace-nowrap">
            <span class="text-sm">🇪🇬</span>
            <span class="font-mono text-clinic-text font-bold" dir="ltr">+20</span>
        </div>

        <input type="tel"
               id="{{ $id }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="tel"
               @if($required) required @endif
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right placeholder:text-right font-mono"
               dir="rtl" />
    </div>
</div>
