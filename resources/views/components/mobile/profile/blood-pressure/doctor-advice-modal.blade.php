@props([
    'advice' => []
])

@php
    $doctorName = $advice['doctor_name'] ?? __('mobile.booking.doctor_mini_hero.default_name');
    $specialty = $advice['doctor_specialty'] ?? __('mobile.profile.components.bp_advice_default_specialty');
    $summary = $advice['advice_summary'] ?? __('mobile.profile.components.bp_advice_default_summary');
    $rules = $advice['rules'] ?? \Illuminate\Support\Facades\Lang::get('mobile.profile.components.bp_advice_default_rules');
@endphp

<!-- 🌟 مودال أسفل الشاشة (Bottom Sheet) لإرشادات ونصائح قياس ضغط الدم -->
<div id="doctor-advice-modal" 
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300" 
     role="dialog" 
     aria-modal="true" 
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    
    <!-- خلفية معتمة -->
    <div id="doctor-advice-backdrop" 
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer" 
         onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"></div>

    <!-- نافذة البوتوم شيت -->
    <div id="doctor-advice-sheet" 
         class="relative w-full max-h-[90%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start">
        
        <!-- مقبض السحب بالأعلى -->
        <div class="w-12 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto cursor-pointer transition-colors" 
             onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/25">
                    <span class="material-symbols-outlined text-[20px]">health_and_safety</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.bp_advice_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.bp_advice_subtitle', ['doctor' => $doctorName]) }}</p>
                </div>
            </div>
            <button type="button" 
                    onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- بطاقة توصية الطبيب المباشرة -->
        <div class="bg-clinic-primary-soft/40 border border-clinic-primary/20 rounded-2xl p-3.5 space-y-2">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-clinic-primary text-[18px]">verified</span>
                <span class="text-xs font-black text-clinic-primary">{{ __('mobile.profile.components.bp_advice_box_title') }}</span>
            </div>
            <p class="text-[11px] text-clinic-text font-medium leading-relaxed">{{ $summary }}</p>
        </div>

        <!-- القواعد الذهبية لقياس دقيق -->
        <div class="space-y-2">
            <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.bp_golden_rules_title') }}</h4>
            
            <div class="space-y-2">
                @foreach ($rules as $index => $rule)
                    <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center text-[10px] font-black shrink-0 mt-0.5">
                            {{ $index + 1 }}
                        </span>
                        <p class="text-[11px] text-clinic-text font-medium leading-relaxed">{{ $rule }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- زر الإغلاق -->
        <div class="pt-1">
            <button type="button" 
                    onclick="window.closeDoctorAdviceModal && window.closeDoctorAdviceModal()"
                    class="w-full h-11 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span>{{ __('mobile.profile.components.understood_btn') }}</span>
            </button>
        </div>

    </div>
</div>
