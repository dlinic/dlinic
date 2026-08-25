@props([
    'name' => 'password',
    'value' => '',
    'label' => 'كلمة المرور *',
    'placeholder' => '8 أحرف على الأقل تحتوي أرقام ورموز',
])

{{--
    ==============================================================================
    🌟 Patient Registration Password Input Field Component
    ==============================================================================
--}}
<div class="space-y-1.5 text-right select-none">
    <label for="register-password-input" class="text-xs font-black text-clinic-text block">
        {{ $label }}
    </label>
    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-2xs transition-all">
        <button type="button"
                id="toggle-register-password-btn"
                title="إظهار/إخفاء كلمة المرور"
                aria-label="إظهار أو إخفاء كلمة المرور"
                class="text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors cursor-pointer p-0.5">
            <span class="material-symbols-outlined text-[18px]" id="register-password-icon">visibility</span>
        </button>
        <input type="password"
               id="register-password-input"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="new-password"
               required
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden focus:ring-0 p-0 text-right px-2" />
        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0" aria-hidden="true">lock</span>
    </div>
</div>
