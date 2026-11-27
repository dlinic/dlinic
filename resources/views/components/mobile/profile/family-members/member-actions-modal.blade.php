<!-- 🔹 مودال خيارات وإدارة التابع (Member Actions Sheet Modal - 3 Dots) -->
<div id="member-actions-modal"
     class="hidden absolute inset-0 z-[100] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         onclick="window.closeMemberActionsModal && window.closeMemberActionsModal()"></div>

    <!-- نافذة المحتوى السفلية -->
    <div
        class="relative w-full max-h-[85%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start animate-slideUp">

        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 bg-clinic-border rounded-full mx-auto -mt-1 mb-2"></div>

        <!-- معلومات التابع -->
        <div class="flex items-center gap-3 pb-3 border-b border-clinic-border/60">
            <div class="w-12 h-12 rounded-2xl overflow-hidden border border-clinic-border bg-clinic-bg shrink-0 shadow-2xs">
                <img id="action-modal-avatar" src="" alt="avatar" class="w-full h-full object-cover"/>
            </div>
            <div class="space-y-0.5 min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <h3 id="action-modal-name" class="text-xs font-black text-clinic-text truncate">{{ __('mobile.profile.components.family_action_name_fallback') }}</h3>
                    <span id="action-modal-relation"
                          class="text-[9px] font-black px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 border border-amber-500/20 shrink-0">{{ __('mobile.profile.components.family_actions_relation_badge') }}</span>
                </div>
                <p id="action-modal-meta" class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.medical_file_prefix', ['file' => '#8473']) }}</p>
            </div>
            <button type="button"
                    onclick="window.closeMemberActionsModal && window.closeMemberActionsModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- قائمة الخيارات والإجراءات -->
        <div class="space-y-2">
            <!-- 1. حجز كشف -->
            <a href="{{ route('mobile.booking') }}"
               class="w-full p-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-border/50 border border-clinic-border text-clinic-text flex items-center justify-between transition-colors">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">calendar_add_on</span>
                    <span class="text-xs font-bold">{{ __('mobile.profile.components.family_book_for_member') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted ltr:rotate-180">chevron_left</span>
            </a>

            <!-- 2. السجل الطبي -->
            <a href="{{ route('mobile.profile.medical-history') }}"
               class="w-full p-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-border/50 border border-clinic-border text-clinic-text flex items-center justify-between transition-colors">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">clinical_notes</span>
                    <span class="text-xs font-bold">{{ __('mobile.profile.components.family_medical_record') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted ltr:rotate-180">chevron_left</span>
            </a>

            <!-- 3. تعديل بيانات التابع -->
            <button type="button"
                    onclick="window.editCurrentMember && window.editCurrentMember()"
                    class="w-full p-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-border/50 border border-clinic-border text-clinic-text flex items-center justify-between transition-colors cursor-pointer">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-amber-500">edit</span>
                    <span class="text-xs font-bold">{{ __('mobile.profile.components.family_edit_member') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted ltr:rotate-180">chevron_left</span>
            </button>

            <!-- 4. مشاركة البطاقة الصحية -->
            <button type="button"
                    onclick="window.shareMemberCard && window.shareMemberCard()"
                    class="w-full p-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-border/50 border border-clinic-border text-clinic-text flex items-center justify-between transition-colors cursor-pointer">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px] text-sky-500">share</span>
                    <span class="text-xs font-bold">{{ __('mobile.profile.components.family_share_health_card') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-clinic-muted ltr:rotate-180">chevron_left</span>
            </button>

            <!-- 5. حذف أو إلغاء ربط التابع -->
            <button type="button"
                    onclick="window.removeCurrentMember && window.removeCurrentMember()"
                    class="w-full p-3 rounded-2xl bg-rose-500/5 hover:bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 flex items-center justify-between transition-colors cursor-pointer">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[18px]">person_remove</span>
                    <span class="text-xs font-black">{{ __('mobile.profile.components.family_unlink_member') }}</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-rose-400 ltr:rotate-180">chevron_left</span>
            </button>
        </div>

        <!-- زر الإلغاء -->
        <button type="button"
                onclick="window.closeMemberActionsModal && window.closeMemberActionsModal()"
                class="w-full h-11 bg-clinic-bg-subtle hover:bg-clinic-border/60 text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer mt-1">
            <span>{{ __('mobile.common.close') }}</span>
        </button>

    </div>
</div>
