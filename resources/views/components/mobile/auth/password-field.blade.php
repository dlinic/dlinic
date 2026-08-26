@props([
    'id' => 'password-input',
    'toggleBtnId' => 'toggle-password-btn',
    'toggleIconId' => 'password-icon',
    'name' => 'password',
    'value' => '',
    'label' => 'كلمة المرور *',
    'placeholder' => '••••••••',
    'forgotPasswordUrl' => null,
    'icon' => 'lock',
    'required' => true,
    'autocomplete' => 'current-password',
])

{{--
    ==============================================================================
    🌟 Master Shared Auth Password Input Field Component
    ==============================================================================
--}}
<div class="space-y-1.5 text-right select-none">
    <div class="flex items-center justify-between">
        <label for="{{ $id }}" class="text-xs font-black text-clinic-text">
            {{ $label }}
        </label>
        @if($forgotPasswordUrl)
            <a href="{{ $forgotPasswordUrl }}"
               class="text-[11px] font-black text-clinic-primary hover:text-clinic-primary-hover hover:underline transition-colors cursor-pointer">
                نسيت كلمة المرور؟
            </a>
        @endif
    </div>

    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-2xs transition-all">
        <!-- Visibility Toggle Button -->
        <button type="button"
                id="{{ $toggleBtnId }}"
                title="إظهار/إخفاء كلمة المرور"
                aria-label="إظهار أو إخفاء كلمة المرور"
                class="text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors cursor-pointer p-0.5">
            <span class="material-symbols-outlined text-[18px]" id="{{ $toggleIconId }}">visibility</span>
        </button>

        <!-- Password Input -->
        <input type="password"
               id="{{ $id }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="{{ $autocomplete }}"
               @if($required) required @endif
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden focus:ring-0 p-0 text-right px-2" />

        <!-- Field Icon -->
        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0" aria-hidden="true">{{ $icon }}</span>
    </div>
</div>
