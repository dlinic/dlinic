{{--
    ==============================================================================
    🌟 Chronic Diseases Selector Grid Component
    ==============================================================================
--}}
<div class="space-y-2 text-start select-none">
    <label class="text-xs font-black text-clinic-text block">
        {{ __('mobile.complete_profile.conditions_question') }}
    </label>

    <div class="grid grid-cols-2 gap-2">
        <!-- 1. ارتفاع ضغط الدم -->
        <label class="condition-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.condition_hypertension') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="conditions[]" value="hypertension" class="condition-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 2. مرض السكري -->
        <label class="condition-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.condition_diabetes') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="conditions[]" value="diabetes" class="condition-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 3. ارتفاع الكوليسترول -->
        <label class="condition-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.condition_cholesterol') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="conditions[]" value="cholesterol" class="condition-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 4. قصور الشرايين -->
        <label class="condition-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.condition_coronary') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="conditions[]" value="coronary" class="condition-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 5. حساسية الصدر / الربو -->
        <label class="condition-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.condition_asthma') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="conditions[]" value="asthma" class="condition-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>

        <!-- 6. أمراض الكلى أو الكبد -->
        <label class="condition-card flex items-center justify-between p-3 px-3.5 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-2xs transition-all select-none">
            <span class="text-xs font-bold text-clinic-text">{{ __('mobile.complete_profile.condition_kidney_liver') }}</span>
            <div class="relative flex items-center justify-center shrink-0">
                <input type="checkbox" name="conditions[]" value="kidney_liver" class="condition-checkbox sr-only">
                <div class="custom-checkbox w-[19px] h-[19px] rounded-[5px] border-2 border-slate-300 dark:border-slate-600 bg-clinic-card flex items-center justify-center transition-all">
                    <svg class="w-3 h-3 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>
        </label>
    </div>

    <!-- Optional other condition field matching exact input design pattern -->
    <div class="pt-0.5">
        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-2xs transition-all">
            <span class="material-symbols-outlined text-[16px] text-clinic-muted shrink-0" aria-hidden="true">add_circle</span>
            <input type="text"
                   id="other-condition-input"
                   name="other_condition"
                   placeholder="{{ __('mobile.complete_profile.condition_other_placeholder') }}"
                   class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start placeholder:text-clinic-muted" />
        </div>
    </div>
</div>
