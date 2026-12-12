{{--
    National ID (default) or passport for a non-Egyptian. With a national ID the birth date and
    gender come from the number (the row with them is hidden); with a passport they are typed.
--}}
<div class="space-y-1.5 text-start select-none" id="register-identity">
    <input type="hidden" id="register-id-type-input" name="id_document_type" value="national_id" />
    <div class="flex items-center justify-between gap-2">
        <label for="register-national-id-input" id="register-national-id-label" class="text-xs font-bold text-clinic-text block">{{ __('الرقم القومي') }} *</label>
        <div class="flex items-center gap-1 bg-clinic-bg-subtle border border-clinic-border rounded-xl p-0.5" role="tablist">
            <button type="button" data-id-type="national_id" class="register-id-type-btn text-[10.5px] font-black px-2.5 py-1 rounded-lg bg-clinic-primary text-white cursor-pointer">{{ __('مصري') }}</button>
            <button type="button" data-id-type="passport" class="register-id-type-btn text-[10.5px] font-black px-2.5 py-1 rounded-lg text-clinic-muted cursor-pointer">{{ __('غير مصري') }}</button>
        </div>
    </div>
    <div id="register-national-id-input-wrapper" data-input-wrapper="true" class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary transition-all">
        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0" aria-hidden="true">badge</span>
        <input type="text" id="register-national-id-input" name="national_id" inputmode="numeric" maxlength="14" autocomplete="off"
               data-placeholder-national="{{ __('14 رقماً كما في البطاقة') }}" data-placeholder-passport="{{ __('رقم جواز السفر') }}"
               placeholder="{{ __('14 رقماً كما في البطاقة') }}"
               class="placeholder:font-sans placeholder:tracking-normal w-full bg-transparent border-0 text-xs font-bold font-mono text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start" dir="ltr" />
    </div>
    <p id="register-national-id-input-error" data-field-error="national_id" class="hidden text-[11px] font-bold text-clinic-danger text-start items-center gap-1 mt-1">
        <span class="material-symbols-outlined text-[14px] shrink-0" aria-hidden="true">error</span>
        <span class="error-text"></span>
    </p>
    <p id="register-national-id-derived" class="hidden text-[10.5px] font-bold text-emerald-600 dark:text-emerald-400"></p>
    <p class="text-[10px] font-bold text-clinic-muted leading-relaxed">{{ __('بيحمي ملفك الطبي: العيادات اللي اتكشفت فيها قبل كده بتتربط بحسابك بالرقم القومي، مش برقم الموبايل بس. بيتحفظ مشفّر.') }}</p>
</div>
