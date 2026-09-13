@props([
    'relName' => 'emergency_relation',
    'phoneName' => 'emergency_phone',
    'defaultRel' => 'الزوجة / سارة',
    'defaultPhone' => '01223456789',
])

{{--
    ==============================================================================
    🌟 Emergency Contact Row Component
    ==============================================================================
--}}
<div class="space-y-1.5 text-right select-none">
    <label class="text-xs font-black text-clinic-text flex items-center gap-1.5">
        <span class="material-symbols-outlined text-[16px] text-clinic-primary" aria-hidden="true">emergency</span>
        <span>جهة اتصال للطوارئ (شخص مقرب)</span>
    </label>

    <div class="grid grid-cols-2 gap-2">
        <div class="flex items-center gap-1.5 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-2xs transition-all">
            <input type="text"
                   id="emergency-relation-input"
                   name="{{ $relName }}"
                   placeholder="صلة القرابة والاسم"
                   value="{{ $defaultRel }}"
                   class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right" />
        </div>

        <div class="flex items-center gap-1.5 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus-within:border-clinic-primary focus-within:ring-2 focus-within:ring-clinic-primary/20 shadow-2xs transition-all">
            <input type="tel"
                   id="emergency-phone-input"
                   name="{{ $phoneName }}"
                   placeholder="رقم الهاتف"
                   value="{{ $defaultPhone }}"
                   class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-none focus:ring-0 p-0 font-mono text-right placeholder:text-right"
                   dir="rtl" />
        </div>
    </div>
</div>
