@props([
    'genderName' => 'gender',
    'birthDateName' => 'birth_date',
    'selectedGender' => '',
    'defaultBirthDate' => '',
])

@php
    $isAr = app()->getLocale() === 'ar';
@endphp

{{--
    ==============================================================================
    🌟 Patient Gender & Birth Date 2-Column Row Component
    ==============================================================================
--}}
<div class="grid grid-cols-2 gap-2.5 text-start select-none">
    <!-- 🔹 Custom Gender Dropdown -->
    <div class="space-y-1 relative" id="gender-dropdown-wrapper">
        <label class="text-xs font-bold text-clinic-text block">
            {{ __('mobile.register.gender_label') }} *
        </label>
        
        <!-- Hidden Input for Form Submission -->
        <input type="hidden" id="register-gender-input" name="{{ $genderName }}" value="{{ $selectedGender }}" />

        <!-- Custom Select Trigger Button -->
        <button type="button"
                id="register-gender-trigger"
                data-input-wrapper="true"
                class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus:border-clinic-primary focus:ring-0 transition-all cursor-pointer text-start @error($genderName) input-field-error @enderror">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="material-symbols-outlined text-[17px] text-clinic-muted shrink-0" aria-hidden="true">wc</span>
                <span id="register-gender-label" class="text-xs font-bold text-clinic-text truncate">
                    @if ($selectedGender === 'female')
                        {{ __('mobile.register.gender_female') }}
                    @elseif ($selectedGender === 'male')
                        {{ __('mobile.register.gender_male') }}
                    @else
                        {{ $isAr ? 'اختر النوع' : 'Select gender' }}
                    @endif
                </span>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0" id="register-gender-chevron">expand_more</span>
        </button>

        <p id="register-gender-error" data-field-error="{{ $genderName }}" class="@error($genderName) flex @else hidden @enderror text-[11px] font-bold text-clinic-danger text-start select-none transition-all items-center gap-1 mt-1">
            <span class="material-symbols-outlined text-[14px] shrink-0" aria-hidden="true">error</span>
            <span class="error-text">@error($genderName){{ $message }}@enderror</span>
        </p>

        <!-- Custom Dropdown Menu -->
        <div id="register-gender-menu" 
             class="hidden absolute right-0 left-0 top-full mt-1.5 bg-clinic-card border border-clinic-border rounded-2xl shadow-xl p-1.5 z-50 space-y-1 animate-fadeIn text-start select-none">
            
            <!-- Male Option -->
            <div data-gender-val="male" 
                 data-value="male"
                class="gender-option-item flex items-center justify-between p-2 px-3 rounded-xl hover:bg-clinic-primary-light hover:text-clinic-primary cursor-pointer transition-colors text-xs font-bold {{ $selectedGender === 'male' ? 'bg-clinic-primary-light text-clinic-primary' : 'text-clinic-text' }}">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px]">male</span>
                    <span>{{ __('mobile.register.gender_male') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] {{ $selectedGender === 'male' ? 'opacity-100' : 'opacity-0' }} gender-check-icon">check</span>
            </div>

            <!-- Female Option -->
            <div data-gender-val="female" 
                 data-value="female"
                 class="gender-option-item flex items-center justify-between p-2 px-3 rounded-xl hover:bg-clinic-primary-light hover:text-clinic-primary cursor-pointer transition-colors text-xs font-bold {{ $selectedGender === 'female' ? 'bg-clinic-primary-light text-clinic-primary' : 'text-clinic-text' }}">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px]">female</span>
                    <span>{{ __('mobile.register.gender_female') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] {{ $selectedGender === 'female' ? 'opacity-100' : 'opacity-0' }} gender-check-icon">check</span>
            </div>
        </div>
    </div>

    <!-- 🔹 Custom Birth Date Picker -->
    <div class="space-y-1 relative" id="birthdate-picker-wrapper">
        <label class="text-xs font-bold text-clinic-text block">
            {{ $isAr ? 'تاريخ الميلاد *' : 'Birth Date *' }}
        </label>

        <!-- Hidden Input for Form Submission -->
        <input type="hidden" id="register-birth-date-input" name="{{ $birthDateName }}" value="{{ $defaultBirthDate }}" />

        <!-- Custom Date Trigger Button -->
        <button type="button"
                id="register-birthdate-trigger"
                data-input-wrapper="true"
                class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus:border-clinic-primary focus:ring-0 transition-all cursor-pointer text-start @error($birthDateName) input-field-error @enderror">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="material-symbols-outlined text-[17px] text-clinic-muted shrink-0" aria-hidden="true">calendar_month</span>
                <span id="register-birthdate-label" class="text-xs font-bold text-clinic-text font-mono truncate" dir="ltr">
                    {{ $defaultBirthDate ?: ($isAr ? 'اختر تاريخ الميلاد' : 'Select birth date') }}
                </span>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0" id="register-birthdate-chevron">expand_more</span>
        </button>

        <p id="register-birthdate-error" data-field-error="{{ $birthDateName }}" class="@error($birthDateName) flex @else hidden @enderror text-[11px] font-bold text-clinic-danger text-start select-none transition-all items-center gap-1 mt-1">
            <span class="material-symbols-outlined text-[14px] shrink-0" aria-hidden="true">error</span>
            <span class="error-text">@error($birthDateName){{ $message }}@enderror</span>
        </p>

        <!-- Custom Date Picker Popover Card -->
        <div id="register-birthdate-menu"
             class="hidden absolute end-0 top-full mt-1.5 w-[300px] max-w-[calc(100vw-2.5rem)] bg-clinic-card border border-clinic-border rounded-2xl shadow-2xl p-3.5 z-50 animate-fadeIn select-none text-start">
            
            <!-- Calendar Navigation Header -->
            <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border">
                <button type="button" id="cal-next-month-btn" title="{{ $isAr ? 'الشهر القادم' : 'Next Month' }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60">
                    <span class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180">chevron_right</span>
                </button>
                
                <!-- Month & Year Title Toggle Button -->
                <button type="button" id="cal-toggle-view-btn" class="px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-text text-xs font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-border/60">
                    <span id="cal-header-title">—</span>
                    <span class="material-symbols-outlined text-[15px] text-clinic-muted" id="cal-toggle-icon">unfold_more</span>
                </button>

                <button type="button" id="cal-prev-month-btn" title="{{ $isAr ? 'الشهر السابق' : 'Previous Month' }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60">
                    <span class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180">chevron_left</span>
                </button>
            </div>

            <!-- 1. Primary View: Days Calendar Grid -->
            <div id="cal-days-view" class="space-y-2 pt-2">
                <!-- Days of Week Headers -->
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-clinic-muted py-1 bg-clinic-bg-subtle/50 rounded-xl">
                    <span>{{ $isAr ? 'سبت' : 'Sat' }}</span>
                    <span>{{ $isAr ? 'أحد' : 'Sun' }}</span>
                    <span>{{ $isAr ? 'إثنين' : 'Mon' }}</span>
                    <span>{{ $isAr ? 'ثلاثاء' : 'Tue' }}</span>
                    <span>{{ $isAr ? 'أربعاء' : 'Wed' }}</span>
                    <span>{{ $isAr ? 'خميس' : 'Thu' }}</span>
                    <span>{{ $isAr ? 'جمعة' : 'Fri' }}</span>
                </div>

                <!-- Calendar Days Grid -->
                <div id="cal-days-grid" class="grid grid-cols-7 gap-1 text-center text-xs font-bold">
                    <!-- Dynamically generated days -->
                </div>
            </div>

            <!-- 2. Secondary View: Month & Year Selector View -->
            <div id="cal-month-year-view" class="hidden space-y-3 pt-2">
                <div class="flex items-center justify-between px-1">
                    <button type="button" id="cal-year-prev" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light flex items-center justify-center text-clinic-muted cursor-pointer">
                        <span class="material-symbols-outlined text-[16px] rtl:rotate-0 ltr:rotate-180">chevron_right</span>
                    </button>
                    <span id="cal-view-year-label" class="text-sm font-black text-clinic-text font-mono">1995</span>
                    <button type="button" id="cal-year-next" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light flex items-center justify-center text-clinic-muted cursor-pointer">
                        <span class="material-symbols-outlined text-[16px] rtl:rotate-0 ltr:rotate-180">chevron_left</span>
                    </button>
                </div>
                <div id="cal-months-grid" class="grid grid-cols-3 gap-1.5 text-center">
                    <!-- 12 Months Buttons Dynamically Injected -->
                </div>
            </div>

            <!-- Bottom Actions -->
            <div class="pt-2.5 mt-2 border-t border-clinic-border flex items-center justify-between text-xs">
                <button type="button" id="cal-today-btn" class="text-clinic-muted hover:text-clinic-primary font-bold transition-colors cursor-pointer text-[11px]">
                    {{ $isAr ? 'اليوم' : 'Today' }}
                </button>
                <button type="button" id="cal-confirm-btn" class="px-3 py-1 bg-clinic-primary text-white rounded-xl font-bold shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer text-[11px]">
                    {{ __('mobile.common.confirm') }}
                </button>
            </div>
        </div>
    </div>
</div>
