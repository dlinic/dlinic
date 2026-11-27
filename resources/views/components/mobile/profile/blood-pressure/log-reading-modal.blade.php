<!-- 🌟 مودال أسفل الشاشة (Bottom Sheet) لتسجيل قياس ضغط دم جديد -->
<div id="bp-log-modal"
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="bp-log-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         onclick="window.closeLogReadingModal && window.closeLogReadingModal()"></div>

    <!-- نافذة البوتوم شيت -->
    <div id="bp-log-sheet"
         class="relative w-full max-h-[92%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start">

        <!-- مقبض السحب بالأعلى -->
        <div class="w-12 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto cursor-pointer transition-colors"
             onclick="window.closeLogReadingModal && window.closeLogReadingModal()"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div
                    class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/25">
                    <span class="material-symbols-outlined text-[20px]">add_circle</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.bp_modal_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.bp_modal_subtitle') }}</p>
                </div>
            </div>
            <button type="button"
                    onclick="window.closeLogReadingModal && window.closeLogReadingModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- حقول إدخال القياس (انقباضي / انبساطي / نبض) -->
        <div class="grid grid-cols-3 gap-2">
            <!-- الانقباضي -->
            <div
                class="bg-clinic-bg-subtle/70 hover:bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/80 focus-within:border-clinic-primary focus-within:ring-2 focus-within:ring-clinic-primary/10 transition-all flex flex-col items-center justify-between text-center">
                <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('mobile.profile.components.bp_sys_label') }}</label>
                <div class="flex items-center justify-center gap-1 w-full my-0.5" dir="ltr">
                    <button type="button"
                            onclick="window.stepBpValue && window.stepBpValue('bp-input-sys', -5)"
                            class="w-6 h-6 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary hover:border-clinic-primary/50 flex items-center justify-center font-black text-sm select-none cursor-pointer transition-colors active:scale-90 shrink-0">
                        −
                    </button>
                    <input type="number"
                           id="bp-input-sys"
                           value=""
                           min="70"
                           max="220"
                           class="w-12 text-center font-mono font-black text-xl text-clinic-primary bg-transparent border-0 border-none outline-none ring-0 focus:ring-0 p-0 m-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                           placeholder="—"
                           style="border: none !important; outline: none !important; box-shadow: none !important;"/>
                    <button type="button"
                            onclick="window.stepBpValue && window.stepBpValue('bp-input-sys', 5)"
                            class="w-6 h-6 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary hover:border-clinic-primary/50 flex items-center justify-center font-black text-sm select-none cursor-pointer transition-colors active:scale-90 shrink-0">
                        +
                    </button>
                </div>
                <span class="text-[9px] text-clinic-muted font-mono block mt-0.5">mmHg</span>
            </div>

            <!-- الانبساطي -->
            <div
                class="bg-clinic-bg-subtle/70 hover:bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/80 focus-within:border-clinic-primary focus-within:ring-2 focus-within:ring-clinic-primary/10 transition-all flex flex-col items-center justify-between text-center">
                <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('mobile.profile.components.bp_dia_label') }}</label>
                <div class="flex items-center justify-center gap-1 w-full my-0.5" dir="ltr">
                    <button type="button"
                            onclick="window.stepBpValue && window.stepBpValue('bp-input-dia', -5)"
                            class="w-6 h-6 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary hover:border-clinic-primary/50 flex items-center justify-center font-black text-sm select-none cursor-pointer transition-colors active:scale-90 shrink-0">
                        −
                    </button>
                    <input type="number"
                           id="bp-input-dia"
                           value=""
                           min="40"
                           max="140"
                           class="w-12 text-center font-mono font-black text-xl text-clinic-primary bg-transparent border-0 border-none outline-none ring-0 focus:ring-0 p-0 m-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                           placeholder="—"
                           style="border: none !important; outline: none !important; box-shadow: none !important;"/>
                    <button type="button"
                            onclick="window.stepBpValue && window.stepBpValue('bp-input-dia', 5)"
                            class="w-6 h-6 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary hover:border-clinic-primary/50 flex items-center justify-center font-black text-sm select-none cursor-pointer transition-colors active:scale-90 shrink-0">
                        +
                    </button>
                </div>
                <span class="text-[9px] text-clinic-muted font-mono block mt-0.5">mmHg</span>
            </div>

            <!-- النبض -->
            <div
                class="bg-clinic-bg-subtle/70 hover:bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/80 focus-within:border-rose-500 focus-within:ring-2 focus-within:ring-rose-500/10 transition-all flex flex-col items-center justify-between text-center">
                <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('mobile.profile.components.bp_hr_label') }}</label>
                <div class="flex items-center justify-center gap-1 w-full my-0.5" dir="ltr">
                    <button type="button"
                            onclick="window.stepBpValue && window.stepBpValue('bp-input-pulse', -2)"
                            class="w-6 h-6 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted hover:text-rose-500 hover:border-rose-500/50 flex items-center justify-center font-black text-sm select-none cursor-pointer transition-colors active:scale-90 shrink-0">
                        −
                    </button>
                    <input type="number"
                           id="bp-input-pulse"
                           value=""
                           min="40"
                           max="180"
                           class="w-12 text-center font-mono font-black text-xl text-rose-500 bg-transparent border-0 border-none outline-none ring-0 focus:ring-0 p-0 m-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                           placeholder="—"
                           style="border: none !important; outline: none !important; box-shadow: none !important;"/>
                    <button type="button"
                            onclick="window.stepBpValue && window.stepBpValue('bp-input-pulse', 2)"
                            class="w-6 h-6 rounded-lg bg-clinic-card border border-clinic-border text-clinic-muted hover:text-rose-500 hover:border-rose-500/50 flex items-center justify-center font-black text-sm select-none cursor-pointer transition-colors active:scale-90 shrink-0">
                        +
                    </button>
                </div>
                <span class="text-[9px] text-clinic-muted font-mono block mt-0.5">bpm</span>
            </div>
        </div>

        <!-- نتيجة الفحص الفورية (Live Diagnostics) -->
        <div id="bp-live-diagnostics"
             class="p-2.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-between text-[11px] transition-all">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-500 text-[18px]">verified</span>
                <span class="font-black text-clinic-text" id="bp-diag-title">{{ __('mobile.profile.bp_diag_record_only') }}</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-medium" id="bp-diag-sub">{{ __('mobile.profile.bp_diag_disclaimer') }}</span>
        </div>

        <!-- توقيت وسياق القياس -->
        <div class="space-y-1.5">
            <label class="text-[10px] font-black text-clinic-text block">{{ __('mobile.profile.components.bp_context_label') }}</label>
            <div class="grid grid-cols-2 gap-2">
                <button type="button"
                        class="bp-context-chip py-2 px-3 rounded-xl bg-clinic-primary text-white text-[10px] font-bold shadow-2xs cursor-pointer text-center transition-all"
                        data-context="{{ __('mobile.profile.components.bp_context_wake') }}">{{ __('mobile.profile.components.bp_context_wake') }}
                </button>
                <button type="button"
                        class="bp-context-chip py-2 px-3 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center"
                        data-context="{{ __('mobile.profile.components.bp_context_sleep_value') }}">{{ __('mobile.profile.components.bp_context_sleep_label') }}
                </button>
                <button type="button"
                        class="bp-context-chip py-2 px-3 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center"
                        data-context="{{ __('mobile.profile.components.bp_context_meds') }}">{{ __('mobile.profile.components.bp_context_meds') }}
                </button>
                <button type="button"
                        class="bp-context-chip py-2 px-3 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center"
                        data-context="{{ __('mobile.profile.components.bp_context_effort') }}">{{ __('mobile.profile.components.bp_context_effort') }}
                </button>
            </div>
        </div>

        <!-- ملاحظة إضافية -->
        <div class="space-y-1">
            <label class="text-[10px] font-black text-clinic-text block">{{ __('mobile.profile.components.bp_notes_optional') }}</label>
            <input type="text"
                   id="bp-input-note"
                   placeholder="{{ __('mobile.profile.components.bp_notes_placeholder') }}"
                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3.5 py-2.5 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary transition-colors text-start"/>
        </div>

        <!-- أزرار الإجراء السفلية (متطابقة الحجم) -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <button type="button"
                    onclick="window.submitNewBloodPressureReading && window.submitNewBloodPressureReading()"
                    class="h-11 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-xs transition-all flex items-center justify-center gap-1.5 border border-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>{{ __('mobile.profile.components.bp_save_reading_btn') }}</span>
            </button>
            <button type="button"
                    onclick="window.closeLogReadingModal && window.closeLogReadingModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.common.cancel') }}</span>
            </button>
        </div>

    </div>
</div>
