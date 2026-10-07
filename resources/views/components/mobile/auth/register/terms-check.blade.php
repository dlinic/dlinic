@props([
    'doctorName' => null,
])

{{--
    ==============================================================================
    🌟 Patient Terms & Medical Consent Checkbox Component
    ==============================================================================
--}}
<div id="terms-checkbox-wrapper" data-input-wrapper="true" class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/70 space-y-1.5 text-xs text-start select-none @error('terms_accepted') input-field-error @enderror">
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
    <p id="terms-checkbox-error" data-field-error="terms_accepted" class="@error('terms_accepted') flex @else hidden @enderror text-[11px] font-bold text-clinic-danger text-start select-none transition-all items-center gap-1 mt-1 pt-1 border-t border-clinic-border/50">
        <span class="material-symbols-outlined text-[14px] shrink-0" aria-hidden="true">error</span>
        <span class="error-text">@error('terms_accepted'){{ $message }}@enderror</span>
    </p>
</div>
