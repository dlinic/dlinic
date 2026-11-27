<div class="pt-1 pb-4">
    <button type="button"
            id="btn-add-family-member-bottom"
            onclick="window.openAddFamilyMemberModal && window.openAddFamilyMemberModal()"
            class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 text-white font-black text-xs py-3.5 rounded-2xl shadow-md shadow-clinic-primary/25 transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
        <span class="material-symbols-outlined text-[18px]">person_add</span>
        <span>{{ __('mobile.profile.components.family_add_bottom_btn') }}</span>
    </button>
</div>
