<div class="pt-1 text-center">
    <a href="/mobile/logout" 
       id="logout-btn"
       data-mobile-logout
       data-no-spa
       data-on-click="return dlLogout(true)"
       class="w-full py-3 px-4 rounded-2xl border border-red-500/30 bg-red-500/5 hover:bg-red-500/10 text-red-600 dark:text-red-400 font-black text-xs flex items-center justify-center gap-2 transition-all active:scale-[0.98] shadow-2xs cursor-pointer">
        <span class="material-symbols-outlined text-[18px]">logout</span>
        <span>{{ __('mobile.profile.components.logout_account_btn') }}</span>
    </a>
    <x-mobile.app-version class="text-[10px] text-clinic-muted font-medium mt-2" />
</div>
