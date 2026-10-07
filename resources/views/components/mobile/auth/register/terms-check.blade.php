@props([
    'doctorName' => null,
])

{{--
    ==============================================================================
    🌟 Patient Terms & Medical Consent Checkbox Component
    ==============================================================================
--}}
<div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/70 space-y-1.5 text-xs text-start select-none">
    <label class="flex items-start gap-2.5 cursor-pointer">
        <input type="checkbox"
               id="terms-checkbox"
               name="agree_terms"
               value="1"
               checked
               class="w-4 h-4 rounded text-clinic-primary focus:ring-clinic-primary border-clinic-border mt-0.5 cursor-pointer">
        <span class="text-[11px] text-clinic-text leading-relaxed">
            {{ __('mobile.register.terms_agree') }}
            <button type="button" id="open-terms-btn" class="text-clinic-primary font-bold hover:underline cursor-pointer">{{ __('mobile.register.terms_link') }}</button>.
        </span>
    </label>
</div>
