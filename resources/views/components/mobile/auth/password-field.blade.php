@props([
    'id' => 'password-input',
    'toggleBtnId' => 'toggle-password-btn',
    'toggleIconId' => 'password-icon',
    'name' => 'password',
    'value' => '',
    'label' => null,
    'placeholder' => '••••••••',
    'forgotPasswordUrl' => null,
    'icon' => 'lock',
    'required' => true,
    'autocomplete' => 'current-password',
])

@php
    $displayLabel = $label ?? (__('mobile.login.password_label') . ($required ? ' *' : ''));
@endphp

{{--
    ==============================================================================
    🌟 Master Shared Auth Password Input Field Component
    ==============================================================================
--}}
<div class="space-y-1 text-start select-none">
    <div class="flex items-center justify-between">
        <label for="{{ $id }}" class="text-xs font-bold text-clinic-text">
            {{ $displayLabel }}
        </label>
        @if($forgotPasswordUrl)
            <a href="{{ $forgotPasswordUrl }}"
               class="text-[11px] font-bold text-clinic-primary hover:text-clinic-primary-hover hover:underline transition-colors cursor-pointer">
                {{ __('mobile.login.forgot_password') }}
            </a>
        @endif
    </div>

    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
        <!-- Field Icon -->
        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0" aria-hidden="true">{{ $icon }}</span>

        <!-- Password Input -->
        <input type="password"
               id="{{ $id }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="{{ $autocomplete }}"
               @if($required) required @endif
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start px-2" />

        <!-- Visibility Toggle Button -->
        <button type="button"
                id="{{ $toggleBtnId }}"
                title="{{ __('mobile.common.toggle_password_visibility') }}"
                aria-label="{{ __('mobile.common.toggle_password_visibility') }}"
                class="text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors cursor-pointer p-0.5 shrink-0">
            <span class="material-symbols-outlined text-[18px]" id="{{ $toggleIconId }}">visibility</span>
        </button>
    </div>
</div>
