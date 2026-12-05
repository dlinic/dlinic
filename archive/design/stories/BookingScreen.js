import { createDoctorCard } from './DoctorCard.js';
import { createConsultationType } from './ConsultationType.js';
import { createDateStrip } from './DateStrip.js';
import { createTimeSlots } from './TimeSlots.js';
import { createBookingSummary } from './BookingSummary.js';

/**
 * 📱 BookingScreen Component for Storybook
 * الشاشة الكاملة لحجز موعد داخل محاكي الموبايل بهوية وتصميم العيادة الفاخر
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
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island / Status Bar -->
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

        <!-- 🔹 2. App Navigation Top Bar (هيدر العيادة الشفاف والفاخر) -->
        <header class="bg-clinic-card/90 backdrop-blur-md sticky top-0 z-40 border-b border-clinic-border/60 px-4 py-3 flex items-center justify-between shadow-2xs flex-shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" data-nav-back class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary text-clinic-text border border-clinic-border/60 flex items-center justify-center transition-all active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
                <div class="text-right min-w-0">
                    <h1 class="text-xs font-black text-clinic-text">حجز موعد كشف</h1>
                    <p class="text-[9px] text-clinic-muted font-medium mt-0.5 truncate">${doctorName} • استشاري القلب</p>
                </div>
            </div>

            <!-- زر العودة للرئيسية / الدعم السريع -->
            <button type="button" data-nav="home" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary text-clinic-muted flex items-center justify-center border border-clinic-border/60 shadow-2xs transition-all active:scale-95 cursor-pointer" title="الرئيسية">
                <span class="material-symbols-outlined text-[18px]">home</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Screen Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-44 text-right">
            
            <!-- بطاقة الطبيب الفاخرة -->
            ${createDoctorCard({ doctorName, consultationFee: price })}

            <!-- اختيار نوع الاستشارة (حضوري / فيديو) -->
            ${createConsultationType({ selectedType })}

            <!-- اختيار اليوم والتقويم الأفقي -->
            ${createDateStrip({ selectedDate })}

            <!-- اختيار الوقت وميعاد الكشف -->
            ${createTimeSlots({ selectedSlotId })}

            <!-- بطاقة إرشادات وتأكيد الحضور الطبية -->
            <div class="bg-blue-500/5 dark:bg-blue-950/20 border border-blue-500/20 rounded-2xl p-3.5 flex items-start gap-2.5 text-right shadow-2xs">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5">verified_user</span>
                <div class="space-y-1">
                    <h5 class="text-[11px] font-black text-clinic-text">تعليمات الحضور وضمان الحجز</h5>
                    <p class="text-[10px] text-clinic-muted leading-relaxed font-medium">
                        يرجى التواجد بالعيادة قبل الموعد بـ 10 دقائق لإنهاء إجراءات التسجيل وقياس المؤشرات الحيوية. الإلغاء مجاني حتى ساعتين قبل موعد الكشف.
                    </p>
                </div>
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
