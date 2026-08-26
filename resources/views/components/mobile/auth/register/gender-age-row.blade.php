@props([
    'genderName' => 'gender',
    'ageName' => 'age',
    'selectedGender' => 'male',
    'defaultAge' => '32',
])

{{--
    ==============================================================================
    🌟 Patient Gender & Age 2-Column Row Component
    ==============================================================================
--}}
<div class="grid grid-cols-2 gap-2.5 text-right select-none">
    <!-- Gender Dropdown -->
    <div class="space-y-1.5">
        <label for="register-gender-select" class="text-xs font-black text-clinic-text block">
            النوع *
        </label>
        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-2xs transition-all">
            <span class="material-symbols-outlined text-[16px] text-clinic-muted shrink-0" aria-hidden="true">wc</span>
            <select id="register-gender-select"
                    name="{{ $genderName }}"
                    class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden focus:ring-0 p-0 cursor-pointer">
                <option value="male" {{ $selectedGender === 'male' ? 'selected' : '' }}>ذكر</option>
                <option value="female" {{ $selectedGender === 'female' ? 'selected' : '' }}>أنثى</option>
            </select>
        </div>
    </div>

    <!-- Age Number Input -->
    <div class="space-y-1.5">
        <label for="register-age-input" class="text-xs font-black text-clinic-text block">
            العمر بالسنين *
        </label>
        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-2xs transition-all">
            <span class="material-symbols-outlined text-[16px] text-clinic-muted shrink-0" aria-hidden="true">calendar_month</span>
            <input type="number"
                   id="register-age-input"
                   name="{{ $ageName }}"
                   placeholder="العمر"
                   value="{{ $defaultAge }}"
                   min="1"
                   max="120"
                   required
                   class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden focus:ring-0 p-0 text-right" />
        </div>
    </div>
</div>
