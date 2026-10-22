@props([
    'bookingCode' => 'APT-2026-908',
    'appointmentId' => 1,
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
             class="bg-clinic-card border border-clinic-border rounded-3xl p-5 max-w-xs w-full space-y-4 text-center shadow-2xl">
            <!-- Modal Warning Icon -->
            <div
                class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 flex items-center justify-center mx-auto shadow-2xs">
                <span class="material-symbols-outlined text-[24px]">event_busy</span>
            </div>

            <!-- Text explanation -->
            <div class="space-y-1 text-center">
                <h4 class="text-xs font-black text-clinic-text">تأكيد إلغاء موعد الكشف</h4>
                <span class="text-[10px] font-mono text-clinic-muted font-bold block">{{ $bookingCode }}</span>
                <p class="text-[11px] text-clinic-muted font-medium leading-relaxed pt-1">
                    هل أنت متأكد من رغبتك في إلغاء هذا الموعد؟ يمكنك دائماً اختيار موعد بديل وإعادة الجدولة.
                </p>
            </div>

            <!-- Action Buttons (Swapped: تراجع أولاً ثم نعم ألغِ الموعد) -->
            <div class="space-y-2 pt-1 text-xs font-black">
                <button type="button"
                        @click="showCancelModal = false"
                        :disabled="isCancelling"
                        class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/70 py-2.5 px-4 rounded-xl transition-all cursor-pointer">
                    تراجع والاحتفاظ بالموعد
                </button>
                <button type="button"
                        @click="handleCancel()"
                        :disabled="isCancelling"
                        class="w-full bg-rose-600 hover:bg-rose-700 text-white py-2.5 px-4 rounded-xl flex items-center justify-center gap-1.5 transition-all shadow-md active:scale-95 cursor-pointer disabled:opacity-50">
                    <span x-show="!isCancelling" class="material-symbols-outlined text-[16px]">check</span>
                    <span x-show="isCancelling" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span x-text="isCancelling ? 'جاري الإلغاء...' : 'نعم، ألغِ الموعد'"></span>
                </button>
            </div>
        </div>
    </div>
</template>
