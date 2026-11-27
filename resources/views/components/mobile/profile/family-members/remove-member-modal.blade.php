<!-- 🔹 مودال تأكيد إلغاء ربط التابع (In-App Confirmation Modal - No Native Alert) -->
<div id="remove-member-modal"
     class="hidden absolute inset-0 z-[105] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         onclick="window.closeRemoveMemberModal && window.closeRemoveMemberModal()"></div>

    <!-- نافذة المحتوى السفلية -->
    <div class="relative w-full max-h-[85%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start animate-slideUp">

        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 bg-clinic-border rounded-full mx-auto -mt-1 mb-2"></div>

        <!-- رأس التنبيه -->
        <div class="flex items-center gap-3 pb-2 border-b border-clinic-border/60">
            <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center border border-rose-500/20 shrink-0">
                <span class="material-symbols-outlined text-[20px]">person_remove</span>
            </div>
            <div>
                <h3 class="text-xs font-black text-rose-600 dark:text-rose-400">{{ __('mobile.profile.components.family_remove_title') }}</h3>
                <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.family_remove_subtitle') }}</p>
            </div>
        </div>

        <!-- نص التوضيح -->
        <div class="bg-clinic-bg-subtle rounded-2xl p-4 border border-clinic-border space-y-2">
            <p class="text-xs font-black text-clinic-text">
                {{ __('mobile.profile.components.family_remove_confirm_prefix') }} (<span id="remove-modal-target-name" class="text-rose-600 dark:text-rose-400">...</span>){{ app()->getLocale() === 'ar' ? '؟' : '?' }}
            </p>
            <p class="text-[10px] text-clinic-muted font-medium leading-relaxed">
                {{ __('mobile.profile.components.family_remove_warning') }}
            </p>
        </div>

        <!-- أزرار الإجراء -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <button type="button"
                    onclick="window.confirmRemoveMember && window.confirmRemoveMember()"
                    class="h-11 bg-rose-600 hover:bg-rose-700 active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-md shadow-rose-600/25 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">delete</span>
                <span>{{ __('mobile.profile.components.family_remove_confirm_btn') }}</span>
            </button>

            <button type="button"
                    onclick="window.closeRemoveMemberModal && window.closeRemoveMemberModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.common.back') }}</span>
            </button>
        </div>

    </div>
</div>
