@props([
    'doctorName' => 'عيادة د. أحمد خليل',
])

{{--
    ==============================================================================
    🌟 Patient Terms & Medical Consent Checkbox Component
    ==============================================================================
--}}
<div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/70 space-y-1.5 text-xs text-right select-none">
    <label class="flex items-start gap-2.5 cursor-pointer">
        <input type="checkbox"
               id="terms-checkbox"
               name="agree_terms"
               value="1"
               checked
               class="w-4 h-4 rounded text-clinic-primary focus:ring-clinic-primary border-clinic-border mt-0.5 cursor-pointer">
        <span class="text-[11px] text-clinic-text leading-relaxed">
            أوافق على
            <button type="button" id="open-terms-btn" class="text-clinic-primary font-bold hover:underline cursor-pointer">الشروط والأحكام</button> و
            <button type="button" id="open-consent-btn" class="text-clinic-primary font-bold hover:underline cursor-pointer">الموافقة الطبية المستنيرة</button>
            الخاصة بإدارة ملفي الصحي وسجلاتي {{ $doctorName ? 'لدى ' . $doctorName : 'بالعيادة' }}.
        </span>
    </label>
</div>
