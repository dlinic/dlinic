@props([
    'name' => 'allergies',
    'value' => 'حساسية خفيفة من البنسلين',
    'label' => 'هل لديك حساسية من أي دواء؟',
    'placeholder' => 'مثال: حساسية البنسلين، حساسية الأسبرين (أو اكتب لا يوجد)',
])

{{--
    ==============================================================================
    🌟 Drug Allergies Input Field Component
    ==============================================================================
--}}
<div class="space-y-1.5 text-right select-none">
    <label for="medical-allergies-input" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
        <span class="material-symbols-outlined text-[16px] text-amber-500" aria-hidden="true">warning</span>
        <span>{{ $label }}</span>
    </label>
    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-2xs transition-all">
        <input type="text"
               id="medical-allergies-input"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right placeholder:text-clinic-muted" />
    </div>

    <!-- Quick Fill Options -->
    <div class="flex items-center gap-1.5 pt-0.5 overflow-x-auto hide-scrollbar">
        <span class="text-[10px] text-clinic-muted font-bold shrink-0">اختيار سريع:</span>
        <button type="button" data-allergy-val="لا أعاني من أي حساسية دوائية" class="allergy-quick-fill px-2 py-0.5 rounded-lg bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 text-clinic-muted hover:text-clinic-primary text-[11px] font-bold transition-all cursor-pointer shrink-0 shadow-2xs">
            ✅ لا يوجد حساسية
        </button>
        <button type="button" data-allergy-val="حساسية البنسلين ومشتقاته" class="allergy-quick-fill px-2 py-0.5 rounded-lg bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 text-clinic-muted hover:text-clinic-primary text-[11px] font-bold transition-all cursor-pointer shrink-0 shadow-2xs">
            بنسلين
        </button>
        <button type="button" data-allergy-val="حساسية الأسبرين والمسكنات" class="allergy-quick-fill px-2 py-0.5 rounded-lg bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 text-clinic-muted hover:text-clinic-primary text-[11px] font-bold transition-all cursor-pointer shrink-0 shadow-2xs">
            مسكنات وأسبرين
        </button>
    </div>
</div>
