<!-- 🌟 مودال طلبات الطبيب للفحوصات والتحاليل المطلوبة -->
<div id="doctor-lab-requests-modal" class="hidden absolute inset-0 z-[90] flex items-end justify-center" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" 
         onclick="window.closeDoctorLabRequestModal && window.closeDoctorLabRequestModal()"></div>

    <!-- نافذة المودال -->
    <div class="relative w-full max-w-sm bg-clinic-card rounded-t-3xl sm:rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-start z-10 transition-all select-none">
        
        <!-- الرأس -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">assignment</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.lab_requests_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.lab_requests_subtitle') }}</p>
                </div>
            </div>
            <button type="button" 
                    onclick="window.closeDoctorLabRequestModal && window.closeDoctorLabRequestModal()"
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- قائمة الطلبات -->
        <div class="space-y-2.5">
            <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/70 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.lab_req_sample_1_title') }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">{{ __('mobile.profile.components.lab_req_sample_1_badge') }}</span>
                </div>
                <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.lab_req_sample_1_note', ['doctor' => $doctorName ?? __('mobile.booking.doctor_mini_hero.default_name')]) }}</p>
            </div>

            <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/70 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.lab_req_sample_2_title') }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-md bg-blue-500/10 text-clinic-primary border border-blue-500/20">{{ __('mobile.profile.components.lab_req_sample_2_badge') }}</span>
                </div>
                <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.lab_req_sample_2_note', ['doctor' => $doctorName ?? __('mobile.booking.doctor_mini_hero.default_name')]) }}</p>
            </div>
        </div>

        <!-- إجراء سريع لرفع نتيجة هذا الفحص -->
        <div class="pt-2 border-t border-clinic-border/60">
            <button type="button" 
                    onclick="window.closeDoctorLabRequestModal(); window.openLabUploadModal();"
                    class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">upload_file</span>
                <span>{{ __('mobile.profile.components.lab_req_upload_btn') }}</span>
            </button>
        </div>
    </div>
</div>
