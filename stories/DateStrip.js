/**
 * 📅 DateStrip Component for Storybook
 * شريط اختيار الأيام والتقويم التفاعلي الأفقي بتصميم فخم
 */
export const createDateStrip = ({
    selectedDate = '2026-10-20',
    days = [
        { date: '2026-10-19', dayName: 'الأحد', dayNum: '19', isAvailable: true },
        { date: '2026-10-20', dayName: 'الإثنين', dayNum: '20', isAvailable: true },
        { date: '2026-10-21', dayName: 'الثلاثاء', dayNum: '21', isAvailable: true },
        { date: '2026-10-22', dayName: 'الأربعاء', dayNum: '22', isAvailable: false },
        { date: '2026-10-23', dayName: 'الخميس', dayNum: '23', isAvailable: true },
        { date: '2026-10-24', dayName: 'الجمعة', dayNum: '24', isAvailable: false },
        { date: '2026-10-25', dayName: 'السبت', dayNum: '25', isAvailable: true },
    ]
} = {}) => {
    return `
    <div class="w-full space-y-2.5 text-right">
        <div class="flex items-center justify-between px-0.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[16px]">calendar_month</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">اختر اليوم المناسب</h4>
            </div>
            <div class="inline-flex items-center gap-1 text-[10px] text-clinic-primary bg-clinic-primary-soft border border-clinic-primary/20 px-2 py-0.5 rounded-lg font-bold">
                <span class="material-symbols-outlined text-[12px]">schedule</span>
                <span>أكتوبر 2026</span>
            </div>
        </div>

        <!-- شريط الأيام الأفقي القابل للتمرير بنمط العيادة الفخم -->
        <div class="flex gap-2 overflow-x-auto pb-2 hide-scrollbar select-none" id="date-strip-container">
            ${days.map(day => {
                const isSelected = day.date === selectedDate;
                const isAvailable = day.isAvailable;
                
                let classes = 'flex-shrink-0 w-16 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all duration-200 cursor-pointer border active:scale-95 ';
                
                if (!isAvailable) {
                    classes += 'bg-clinic-card/40 border-dashed border-clinic-border/60 opacity-40 cursor-not-allowed';
                } else if (isSelected) {
                    classes += 'bg-gradient-to-b from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs font-bold';
                } else {
                    classes += 'bg-clinic-card border-clinic-border hover:border-clinic-primary/50 text-clinic-text hover:bg-clinic-bg-subtle/60 shadow-2xs';
                }

                return `
                <button type="button" 
                    data-date="${day.date}" 
                    ${!isAvailable ? 'disabled' : ''} 
                    class="${classes}">
                    <span class="text-[10px] font-bold ${isSelected ? 'text-white/90' : 'text-clinic-muted'}">${day.dayName}</span>
                    <span class="text-base font-black ${isSelected ? 'text-white' : 'text-clinic-text'} font-mono">${day.dayNum}</span>
                    ${isSelected ? '<span class="w-1.5 h-1.5 rounded-full bg-white mt-0.5"></span>' : '<span class="w-1.5 h-1.5 mt-0.5"></span>'}
                </button>
                `;
            }).join('')}
        </div>
    </div>
    `;
};
