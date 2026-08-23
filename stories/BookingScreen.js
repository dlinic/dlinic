import { createDoctorCard } from './DoctorCard.js';
import { createConsultationType } from './ConsultationType.js';
import { createDateStrip } from './DateStrip.js';
import { createTimeSlots } from './TimeSlots.js';
import { createBookingSummary } from './BookingSummary.js';

/**
 * 📱 BookingScreen Component for Storybook
 * الشاشة الكاملة لحجز موعد داخل محاكي الموبايل
 */
export const createBookingScreen = ({
    doctorName = 'د. أحمد خليل',
    selectedType = 'in_clinic',
    selectedDate = '2026-10-20',
    selectedSlotId = 'slot_4',
    selectedTime = '10:30 صباحاً',
    price = '450 ج.م',
    isLoading = false
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Wrapper -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island / Header Bar -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-clinic-text font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. App Navigation Top Bar -->
        <div class="px-5 py-3 bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h2 class="text-sm font-extrabold text-clinic-text">حجز موعد كشف</h2>
                    <p class="text-[10px] text-clinic-muted">اختر الموعد المناسب لك بسهولة</p>
                </div>
            </div>

            <!-- زر سريع للاتصال بالطوارئ -->
            <button type="button" class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">support_agent</span>
            </button>
        </div>

        <!-- 🔹 3. Scrollable Screen Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28">
            
            <!-- بطاقة الطبيب -->
            ${createDoctorCard({ doctorName, consultationFee: price })}

            <!-- اختيار نوع الاستشارة -->
            ${createConsultationType({ selectedType })}

            <!-- اختيار اليوم -->
            ${createDateStrip({ selectedDate })}

            <!-- اختيار الوقت والـ Slot -->
            ${createTimeSlots({ selectedSlotId })}

            <!-- ملاحظة تنبيهية طبية -->
            <div class="bg-clinic-primary-light/60 border border-clinic-primary/20 rounded-2xl p-3.5 flex items-start gap-2.5">
                <span class="material-symbols-outlined text-[20px] text-clinic-primary flex-shrink-0 mt-0.5">info</span>
                <p class="text-[11px] text-clinic-text leading-relaxed">
                    يرجى الحضور قبل الموعد بـ 10 دقائق لتسجيل القياسات الحيوية في الاستقبال. الإلغاء مجاني حتى 3 ساعات قبل الموعد.
                </p>
            </div>

        </div>

        <!-- 🔹 4. Sticky Bottom Action Bar -->
        <div class="absolute bottom-0 inset-x-0 z-50">
            ${createBookingSummary({ 
                selectedDate: 'الثلاثاء 20 أكتوبر', 
                selectedTime: selectedTime, 
                price: price, 
                isLoading: isLoading 
            })}
        </div>

    </div>
    `;
};
