{{-- Delete my account (required by Google Play and the App Store): sends a deletion request
     that the platform reviews; once a request is waiting, the button shows that instead. --}}
@php($deletionPending = \App\Http\Controllers\Mobile\PatientProfileController::hasPendingDeletion(auth('patient')->user()))

<div class="text-center">
    @if ($deletionPending)
        <div class="w-full py-3 px-4 rounded-2xl border border-amber-500/30 bg-amber-500/5 text-amber-700 dark:text-amber-400 font-black text-[11px] flex items-center justify-center gap-2">
            <span class="material-symbols-outlined text-[17px]">hourglass_top</span>
            <span>{{ __('طلب حذف حسابك قيد المراجعة.') }}</span>
        </div>
    @else
        <button type="button" data-on-click="document.getElementById('delete-account-sheet').classList.remove('hidden')"
                class="w-full py-2.5 px-4 rounded-2xl text-clinic-muted hover:text-red-600 font-bold text-[11px] flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">person_remove</span>
            <span>{{ __('حذف حسابي') }}</span>
        </button>
    @endif
</div>
