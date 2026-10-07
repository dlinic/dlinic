{{--
    ==============================================================================
    🌟 Dynamic Password Strength Meter Component
    ==============================================================================
--}}
<div class="space-y-2 bg-clinic-bg-subtle p-3.5 rounded-2xl border border-clinic-border/70 select-none shadow-2xs">
    <div class="flex items-center justify-between text-xs">
        <span id="strength-label" class="text-clinic-muted font-bold">{{ __('mobile.new_password.strength_needs_improvement') }}</span>
        <span id="strength-percent" class="text-clinic-muted font-mono font-bold" dir="ltr">0%</span>
    </div>

    <!-- Multi-segment Strength Bar -->
    <div class="w-full h-1.5 bg-clinic-border rounded-full overflow-hidden flex gap-1">
        <div id="strength-bar-1" class="flex-1 h-full bg-clinic-border rounded-full transition-all duration-300"></div>
        <div id="strength-bar-2" class="flex-1 h-full bg-clinic-border rounded-full transition-all duration-300"></div>
        <div id="strength-bar-3" class="flex-1 h-full bg-clinic-border rounded-full transition-all duration-300"></div>
        <div id="strength-bar-4" class="flex-1 h-full bg-clinic-border rounded-full transition-all duration-300"></div>
    </div>

    <!-- Criteria Checklist -->
    <div class="grid grid-cols-2 gap-1.5 pt-1 text-[10px] text-clinic-muted font-bold">
        <div id="rule-length" class="flex items-center gap-1 transition-colors">
            <span class="material-symbols-outlined text-[13px]" id="rule-length-icon">radio_button_unchecked</span>
            <span>{{ __('mobile.new_password.rule_min_length') }}</span>
        </div>
        <div id="rule-number" class="flex items-center gap-1 transition-colors">
            <span class="material-symbols-outlined text-[13px]" id="rule-number-icon">radio_button_unchecked</span>
            <span>{{ __('mobile.new_password.rule_has_number') }}</span>
        </div>
        <div id="rule-case" class="flex items-center gap-1 transition-colors">
            <span class="material-symbols-outlined text-[13px]" id="rule-case-icon">radio_button_unchecked</span>
            <span>{{ __('mobile.new_password.rule_has_case') }}</span>
        </div>
        <div id="rule-special" class="flex items-center gap-1 transition-colors">
            <span class="material-symbols-outlined text-[13px]" id="rule-special-icon">radio_button_unchecked</span>
            <span>{{ __('mobile.new_password.rule_has_special') }}</span>
        </div>
    </div>
</div>
