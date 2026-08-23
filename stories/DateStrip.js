/**
 * 📅 DateStrip Component for Storybook
 * شريط اختيار الأيام والتقويم التفاعلي الأفقي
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
    <div class="w-full max-w-sm">
        <div class="flex items-center justify-between mb-3 px-1">
            <h4 class="text-sm font-bold text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary">calendar_month</span>
                اختر اليوم المناسب
            </h4>
            <span class="text-xs text-clinic-muted font-medium">أكتوبر 2026</span>
        </div>

        <!-- شريط الأيام الأفقي القابل للتمرير -->
        <div class="flex gap-2.5 overflow-x-auto pb-2 hide-scrollbar select-none" id="date-strip-container">
            ${days.map(day => {
                const isSelected = day.date === selectedDate;
                const isAvailable = day.isAvailable;
                
                let classes = 'flex-shrink-0 w-16 py-3 rounded-2xl flex flex-col items-center justify-center gap-1 transition-all duration-200 cursor-pointer border ';
                
                if (!isAvailable) {
                    classes += 'bg-clinic-card/40 border-clinic-border/30 opacity-40 cursor-not-allowed';
                } else if (isSelected) {
                    classes += 'bg-clinic-primary text-white border-clinic-primary shadow-lg shadow-clinic-primary/25 scale-[1.03] font-bold';
                } else {
                    classes += 'bg-clinic-card border-clinic-border hover:border-clinic-primary/50 text-clinic-text hover:bg-clinic-bg-subtle';
                }

                return `
                <button type="button" 
                    data-date="${day.date}" 
                    ${!isAvailable ? 'disabled' : ''} 
                    class="${classes}">
                    <span class="text-[11px] ${isSelected ? 'text-white/80' : 'text-clinic-muted'}">${day.dayName}</span>
                    <span class="text-lg font-extrabold ${isSelected ? 'text-white' : 'text-clinic-text'}">${day.dayNum}</span>
                    ${isSelected ? '<span class="w-1.5 h-1.5 rounded-full bg-white mt-0.5"></span>' : '<span class="w-1.5 h-1.5"></span>'}
                </button>
                `;
            }).join('')}
        </div>
    </div>
    `;
};
