@props([
    'waitlistPosition' => 2,
    'cancelUrl' => '/mobile/appointments',
])

{{--
    ==============================================================================
    🌟 Waitlist Action Footer & Cancel Registration Modal Component
    ==============================================================================
--}}
<div class="space-y-3 pt-1 select-none text-start" x-data="{ showCancelModal: false }">
    <!-- 1. Trigger Button matching media_1790035873876.png exactly -->
    <button type="button"
            @click="showCancelModal = true"
            class="w-full bg-rose-500/10 hover:bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/25 rounded-2xl py-3.5 px-4 text-center font-black text-xs transition-all cursor-pointer active:scale-[0.98] shadow-2xs">
        {{ __('mobile.booking.waitlist_comp.cancel_registration_btn') }}
    </button>

    <!-- 2. Interactive Cancel Confirmation Modal -->
    <template x-teleport="body">
        <div x-show="showCancelModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs select-none"
             style="display: none;"
             dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
            <div @click.outside="showCancelModal = false"
                 x-show="showCancelModal"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="scale-95 opacity-0"
                 x-transition:enter-end="scale-100 opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="scale-100 opacity-100"
                 x-transition:leave-end="scale-95 opacity-0"
                 class="bg-clinic-card border border-clinic-border rounded-3xl p-5 max-w-xs w-full space-y-4 text-center shadow-2xl">
                <!-- Modal Warning Icon -->
                <div
                    class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 flex items-center justify-center mx-auto shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">event_busy</span>
                </div>

                <!-- Text explanation -->
                <div class="space-y-1 text-center">
                    <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.waitlist_comp.confirm_cancel_title') }}</h4>
                    <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
                        {{ __('mobile.booking.waitlist_comp.confirm_cancel_desc_prefix') }} <span class="font-bold text-clinic-primary font-mono">(#{{ $waitlistPosition }})</span>.
                    </p>
                </div>

                <!-- Action Buttons -->
                <div class="space-y-2 pt-1 text-xs font-black">
                    <form method="POST" action="{{ route('mobile.booking.waitlist.cancel') }}" class="w-full">
                        @csrf
                        <button type="submit"
                                class="w-full bg-rose-600 hover:bg-rose-700 text-white py-2.5 px-4 rounded-xl flex items-center justify-center gap-1.5 transition-all shadow-md active:scale-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">check</span>
                            <span>{{ __('mobile.booking.waitlist_comp.yes_confirm_cancel') }}</span>
                        </button>
                    </form>
                    <button type="button"
                            @click="showCancelModal = false"
                            class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/70 py-2 px-4 rounded-xl transition-all cursor-pointer">
                        {{ __('mobile.booking.waitlist_comp.keep_my_turn') }}
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
