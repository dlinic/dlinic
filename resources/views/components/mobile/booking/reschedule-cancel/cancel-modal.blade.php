@props([
    'bookingCode' => '',
    'appointmentId' => null,
])

{{--
    ==============================================================================
    🌟 Cancel Appointment Confirmation Modal Component
    ==============================================================================
--}}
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
         dir="rtl">
        <div @click.outside="showCancelModal = false"
             x-show="showCancelModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="scale-95 opacity-0"
             x-transition:enter-end="scale-100 opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="scale-100 opacity-100"
             x-transition:leave-end="scale-95 opacity-0"
             class="bg-clinic-card border border-clinic-border rounded-3xl p-5 max-w-sm w-full space-y-3.5 text-start shadow-2xl">
            <!-- Modal Warning Icon & Header -->
            <div class="flex items-center gap-3 border-b border-clinic-border/50 pb-2.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 flex items-center justify-center shrink-0 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]">event_busy</span>
                </div>
                <div class="min-w-0">
                    <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.reschedule_comp.modal_title') }}</h4>
                    <span class="text-[10px] font-mono text-clinic-muted font-bold block">{{ $bookingCode }}</span>
                </div>
            </div>

            <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
                {{ __('mobile.booking.reschedule_comp.modal_desc') }}
            </p>

            <!-- Categorized Reasons Selector -->
            <div class="space-y-1.5 text-xs text-start">
                <label class="text-[11px] font-bold text-clinic-text block">{{ __('mobile.booking.reschedule_comp.reason_label') }}</label>
                <div class="space-y-1 text-[11px]">
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                        <input type="radio" x-model="cancellationCategory" value="emergency" class="text-clinic-primary focus:ring-clinic-primary"/>
                        <span class="text-clinic-text font-medium">{{ __('mobile.booking.appointment_details.cancel_reasons.emergency') }}</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                        <input type="radio" x-model="cancellationCategory" value="schedule_conflict" class="text-clinic-primary focus:ring-clinic-primary"/>
                        <span class="text-clinic-text font-medium">{{ __('mobile.booking.appointment_details.cancel_reasons.schedule_conflict') }}</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                        <input type="radio" x-model="cancellationCategory" value="health_improved" class="text-clinic-primary focus:ring-clinic-primary"/>
                        <span class="text-clinic-text font-medium">{{ __('mobile.booking.appointment_details.cancel_reasons.health_improved') }}</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                        <input type="radio" x-model="cancellationCategory" value="financial" class="text-clinic-primary focus:ring-clinic-primary"/>
                        <span class="text-clinic-text font-medium">{{ __('mobile.booking.appointment_details.cancel_reasons.financial') }}</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                        <input type="radio" x-model="cancellationCategory" value="distance_traffic" class="text-clinic-primary focus:ring-clinic-primary"/>
                        <span class="text-clinic-text font-medium">{{ __('mobile.booking.appointment_details.cancel_reasons.distance_traffic') }}</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                        <input type="radio" x-model="cancellationCategory" value="other" class="text-clinic-primary focus:ring-clinic-primary"/>
                        <span class="text-clinic-text font-medium">{{ __('mobile.booking.appointment_details.cancel_reasons.other') }}</span>
                    </label>
                </div>

                <!-- Custom Reason Input -->
                <div class="pt-1">
                    <input type="text"
                           x-model="cancellationReason"
                           placeholder="{{ __('mobile.booking.reschedule_comp.details_placeholder') }}"
                           maxlength="200"
                           class="w-full text-[11px] p-2.5 rounded-xl border border-clinic-border/80 bg-clinic-card text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary">
                </div>
            </div>

            <div class="space-y-2 pt-1 text-xs font-black">
                <button type="button"
                        @click="showCancelModal = false"
                        :disabled="isCancelling"
                        class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/70 py-2.5 px-4 rounded-xl transition-all cursor-pointer">
                    {{ __('mobile.booking.reschedule_comp.keep_appt_btn') }}
                </button>
                <button type="button"
                        @click="handleCancel()"
                        :disabled="isCancelling"
                        class="w-full bg-rose-600 hover:bg-rose-700 text-white py-2.5 px-4 rounded-xl flex items-center justify-center gap-1.5 transition-all shadow-md active:scale-95 cursor-pointer disabled:opacity-50">
                    <span x-show="!isCancelling" class="material-symbols-outlined text-[16px]">check</span>
                    <span x-show="isCancelling" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span x-text="isCancelling ? @js(__('mobile.booking.reschedule_comp.cancelling')) : @js(__('mobile.booking.reschedule_comp.confirm_yes_cancel'))"></span>
                </button>
            </div>
        </div>
    </div>
</template>
