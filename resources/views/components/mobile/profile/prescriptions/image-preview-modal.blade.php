<!-- 🌟 مودال معاينة صورة الروشتة الورقية بالحجم الكامل -->
<div id="prescription-image-modal" class="hidden absolute inset-0 z-[95] flex items-center justify-center p-3">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/85 backdrop-blur-md transition-opacity" 
         data-on-click="window.closePrescriptionImageModal && window.closePrescriptionImageModal()"></div>

    <!-- حاوية الصورة -->
    <div class="relative w-full max-w-sm bg-slate-900 rounded-3xl p-3 border border-slate-700 shadow-2xl space-y-3 z-10 transition-all select-none text-start">
        
        <!-- الرأس -->
        <div class="flex items-center justify-between px-1">
            <span class="text-xs font-bold text-slate-200" id="rx-modal-title">{{ __('mobile.profile.components.rx_preview_title') }}</span>
            <button type="button" 
                    data-on-click="window.closePrescriptionImageModal && window.closePrescriptionImageModal()"
                    class="w-7 h-7 rounded-full bg-slate-800 text-slate-300 hover:text-white flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- الصورة -->
        <div class="rounded-2xl overflow-hidden border border-slate-800 bg-black flex items-center justify-center max-h-[60vh]">
            <img id="rx-modal-image" src="" alt="{{ __('mobile.profile.components.rx_full_img_alt') }}" class="w-full h-auto object-contain" />
        </div>

        <!-- أزرار الإجراء -->
        <div class="flex items-center justify-between gap-2 pt-1">
            <button type="button" 
                    data-on-click="window.downloadCurrentPrescriptionImage && window.downloadCurrentPrescriptionImage()"
                    class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black py-2 rounded-xl flex items-center justify-center gap-1.5 transition-all">
                <span class="material-symbols-outlined text-[15px]">download</span>
                <span>{{ __('mobile.profile.components.rx_save_device') }}</span>
            </button>
            <button type="button" 
                    data-on-click="window.closePrescriptionImageModal && window.closePrescriptionImageModal()"
                    class="py-2 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-colors">
                {{ __('mobile.common.close') }}
            </button>
        </div>

    </div>
</div>
