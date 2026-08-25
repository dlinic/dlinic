@props([
    'name' => 'password',
    'value' => 'secret123',
    'label' => 'كلمة المرور',
    'placeholder' => '••••••••',
    'forgotPasswordUrl' => '/mobile/forgot-password',
])

{{--
    ==============================================================================
    🌟 Password Input Field Component with Visibility Toggle
    ==============================================================================
--}}
<div class="space-y-1.5 text-right select-none">
    <div class="flex items-center justify-between">
        <label for="login-password-input" class="text-xs font-black text-clinic-text">
            {{ $label }}
        </label>
        <a href="{{ $forgotPasswordUrl }}"
           class="text-[11px] font-bold text-clinic-primary hover:underline transition-colors">
            نسيت كلمة المرور؟
        </a>
    </div>
    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-3 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-2xs transition-all">
        <button type="button"
                id="toggle-password-visibility-btn"
                title="إظهار/إخفاء كلمة المرور"
                aria-label="إظهار أو إخفاء كلمة المرور"
                class="text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors cursor-pointer p-0.5">
            <span class="material-symbols-outlined text-[18px]" id="password-visibility-icon">visibility</span>
        </button>
        <input type="password"
               id="login-password-input"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="current-password"
               required
               class="w-full bg-transparent border-0 text-sm font-bold text-clinic-text focus:outline-hidden focus:ring-0 p-0 text-right px-2" />
    </div>
</div>
