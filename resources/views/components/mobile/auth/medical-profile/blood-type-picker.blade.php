@props([
    'name' => 'blood_type',
    'default' => '', // nothing chosen: a wrong blood type in a medical file is worse than none
])

{{--
    ==============================================================================
    🌟 Blood Type Custom Selector (Unified Mobile Design Language)
    ==============================================================================
--}}
<div class="space-y-1.5 text-start select-none relative" id="bloodtype-dropdown-wrapper">
    <label class="text-xs font-black text-clinic-text flex items-center justify-between">
        <span class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-rose-500" aria-hidden="true">bloodtype</span>
            <span>{{ __('mobile.complete_profile.blood_type_label') }}</span>
        </span>
        <span class="text-[10px] text-clinic-muted font-normal">({{ __('mobile.common.optional') }})</span>
    </label>

    <!-- Hidden Input for Form Submission -->
    <input type="hidden" id="selected-blood-type-input" name="{{ $name }}" value="{{ $default }}" />

    <!-- Trigger Button matching exact input height and rounded-2xl -->
    <button type="button"
            id="bloodtype-trigger-btn"
            class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus:border-clinic-primary focus:ring-3 focus:ring-clinic-primary-ring shadow-2xs transition-all cursor-pointer text-start">
        <div class="flex items-center gap-2 min-w-0">
            <span class="material-symbols-outlined text-[17px] text-rose-500 shrink-0" aria-hidden="true">water_drop</span>
            <span id="bloodtype-selected-label" class="text-xs font-bold text-clinic-text">
                @if ($default !== '')
                    {{ $default }} ({{ __('mobile.complete_profile.blood_type_label') }})
                @else
                    <span class="text-clinic-muted">{{ __('اختر فصيلة الدم') }}</span>
                @endif
            </span>
        </div>
        <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0" id="bloodtype-chevron">expand_more</span>
    </button>

    <!-- Popover Menu with 3x3 Grid of Blood Types -->
    <div id="bloodtype-menu"
         class="hidden absolute right-0 left-0 top-full mt-1.5 bg-clinic-card border border-clinic-border rounded-2xl shadow-xl p-2 z-50 animate-fadeIn text-center select-none">
        <div class="grid grid-cols-3 gap-1.5">
            @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-', __('mobile.complete_profile.blood_type_unknown')] as $bType)
                <div data-blood-type="{{ $bType }}"
                     class="bloodtype-option-item p-2 rounded-xl border border-clinic-border/60 hover:bg-clinic-primary-light hover:text-clinic-primary hover:border-clinic-primary/40 cursor-pointer transition-all text-xs font-bold {{ $bType === $default ? 'bg-clinic-primary-light text-clinic-primary font-black border-clinic-primary' : 'text-clinic-text bg-clinic-card' }}">
                    {{ $bType }}
                </div>
            @endforeach
        </div>
    </div>
</div>
