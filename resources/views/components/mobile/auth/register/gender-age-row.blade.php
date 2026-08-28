@props([
    'genderName' => 'gender',
    'birthDateName' => 'birth_date',
    'selectedGender' => 'male',
    'defaultBirthDate' => '1995-05-15',
])

{{--
    ==============================================================================
    🌟 Patient Gender & Birth Date 2-Column Row Component
    ==============================================================================
--}}
<div class="grid grid-cols-2 gap-2.5 text-right select-none">
    <!-- 🔹 Custom Gender Dropdown -->
    <div class="space-y-1 relative" id="gender-dropdown-wrapper">
        <label class="text-xs font-bold text-clinic-text block">
            الجنس *
        </label>
        
        <!-- Hidden Input for Form Submission -->
        <input type="hidden" id="register-gender-input" name="{{ $genderName }}" value="{{ $selectedGender }}" />

        <!-- Custom Select Trigger Button -->
        <button type="button"
                id="register-gender-trigger"
                class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus:border-clinic-primary focus:ring-3 focus:ring-clinic-primary-ring shadow-xs transition-all cursor-pointer text-right">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="material-symbols-outlined text-[17px] text-clinic-muted shrink-0" aria-hidden="true">wc</span>
                <span id="register-gender-label" class="text-xs font-bold text-clinic-text truncate">
                    {{ $selectedGender === 'female' ? 'أنثى' : 'ذكر' }}
                </span>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0" id="register-gender-chevron">expand_more</span>
        </button>

        <!-- Custom Dropdown Menu -->
        <div id="register-gender-menu" 
             class="hidden absolute right-0 left-0 top-full mt-1.5 bg-clinic-card border border-clinic-border rounded-2xl shadow-xl p-1.5 z-50 space-y-1 animate-fadeIn text-right select-none">
            
            <!-- Male Option -->
            <div data-gender-val="male" 
                 class="gender-option-item flex items-center justify-between p-2 px-3 rounded-xl hover:bg-clinic-primary-light hover:text-clinic-primary cursor-pointer transition-colors text-xs font-bold {{ $selectedGender === 'male' ? 'bg-clinic-primary-light text-clinic-primary' : 'text-clinic-text' }}">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px]">male</span>
                    <span>ذكر</span>
                </div>
                <span class="material-symbols-outlined text-[16px] {{ $selectedGender === 'male' ? 'opacity-100' : 'opacity-0' }} gender-check-icon">check</span>
            </div>

            <!-- Female Option -->
            <div data-gender-val="female" 
                 class="gender-option-item flex items-center justify-between p-2 px-3 rounded-xl hover:bg-clinic-primary-light hover:text-clinic-primary cursor-pointer transition-colors text-xs font-bold {{ $selectedGender === 'female' ? 'bg-clinic-primary-light text-clinic-primary' : 'text-clinic-text' }}">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px]">female</span>
                    <span>أنثى</span>
                </div>
                <span class="material-symbols-outlined text-[16px] {{ $selectedGender === 'female' ? 'opacity-100' : 'opacity-0' }} gender-check-icon">check</span>
            </div>
        </div>
    </div>

    <!-- 🔹 Custom Arabic Birth Date Picker -->
    <div class="space-y-1 relative" id="birthdate-picker-wrapper">
        <label class="text-xs font-bold text-clinic-text block">
            تاريخ الميلاد *
        </label>

        <!-- Hidden Input for Form Submission -->
        <input type="hidden" id="register-birth-date-input" name="{{ $birthDateName }}" value="{{ $defaultBirthDate }}" />

        <!-- Custom Date Trigger Button -->
        <button type="button"
                id="register-birthdate-trigger"
                class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus:border-clinic-primary focus:ring-3 focus:ring-clinic-primary-ring shadow-xs transition-all cursor-pointer text-right">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="material-symbols-outlined text-[17px] text-clinic-muted shrink-0" aria-hidden="true">calendar_month</span>
                <span id="register-birthdate-label" class="text-xs font-bold text-clinic-text font-mono truncate" dir="ltr">
                    {{ $defaultBirthDate }}
                </span>
            </div>
            <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0" id="register-birthdate-chevron">expand_more</span>
        </button>

        <!-- Custom Arabic Date Picker Popover Card -->
        <div id="register-birthdate-menu"
             class="hidden absolute left-0 top-full mt-1.5 w-[300px] max-w-[calc(100vw-2.5rem)] bg-clinic-card border border-clinic-border rounded-2xl shadow-2xl p-3.5 z-50 animate-fadeIn select-none text-right">
            
            <!-- Calendar Navigation Header -->
            <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border">
                <button type="button" id="cal-next-month-btn" title="الشهر القادم" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60">
                    <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                </button>
                
                <!-- Month & Year Title Toggle Button -->
                <button type="button" id="cal-toggle-view-btn" class="px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-text text-xs font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-border/60">
                    <span id="cal-header-title">مايو 1995</span>
                    <span class="material-symbols-outlined text-[15px] text-clinic-muted" id="cal-toggle-icon">unfold_more</span>
                </button>

                <button type="button" id="cal-prev-month-btn" title="الشهر السابق" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60">
                    <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                </button>
            </div>

            <!-- 1. Primary View: Days Calendar Grid -->
            <div id="cal-days-view" class="space-y-2 pt-2">
                <!-- Days of Week Headers -->
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-clinic-muted py-1 bg-clinic-bg-subtle/50 rounded-xl">
                    <span>سبت</span>
                    <span>أحد</span>
                    <span>إثنين</span>
                    <span>ثلاثاء</span>
                    <span>أربعاء</span>
                    <span>خميس</span>
                    <span>جمعة</span>
                </div>

                <!-- Calendar Days Grid -->
                <div id="cal-days-grid" class="grid grid-cols-7 gap-1 text-center text-xs font-bold">
                    <!-- Dynamically generated days -->
                </div>
            </div>

            <!-- 2. Fast Month & Year Selector View -->
            <div id="cal-month-year-view" class="hidden pt-2 space-y-3">
                <!-- Year Selector Controller -->
                <div class="flex items-center justify-between bg-clinic-bg-subtle p-1.5 rounded-xl border border-clinic-border">
                    <button type="button" id="cal-year-next" class="w-7 h-7 rounded-lg hover:bg-clinic-card flex items-center justify-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                    </button>
                    <span id="cal-view-year-label" class="text-xs font-black text-clinic-text font-mono">1995</span>
                    <button type="button" id="cal-year-prev" class="w-7 h-7 rounded-lg hover:bg-clinic-card flex items-center justify-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                    </button>
                </div>

                <!-- 12 Months Grid -->
                <div class="grid grid-cols-3 gap-1.5 text-center text-xs font-bold" id="cal-months-grid">
                    <!-- Months generated by JS -->
                </div>
            </div>

            <!-- Bottom Actions Footer -->
            <div class="pt-3 mt-2.5 border-t border-clinic-border flex items-center justify-between">
                <button type="button" id="cal-today-btn" class="px-2.5 py-1 text-[11px] font-bold text-clinic-primary hover:bg-clinic-primary-light rounded-lg transition-colors cursor-pointer">
                    اليوم
                </button>
                <button type="button" id="cal-confirm-btn" class="px-3.5 py-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl transition-colors cursor-pointer shadow-xs shadow-clinic-primary/25">
                    تأكيد التاريخ
                </button>
            </div>
        </div>
    </div>
</div>
