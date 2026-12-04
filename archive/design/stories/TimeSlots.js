/**
 * ⏰ TimeSlots Component for Storybook
 * شبكة اختيار المواعيد الصباحية والمسائية بتصميم راقي
 */
export const createTimeSlots = ({
    selectedSlotId = 'slot_4',
    morningSlots = [
        { id: 'slot_1', time: '09:00 ص', isAvailable: true },
        { id: 'slot_2', time: '09:30 ص', isAvailable: true },
        { id: 'slot_3', time: '10:00 ص', isAvailable: false },
        { id: 'slot_4', time: '10:30 ص', isAvailable: true },
        { id: 'slot_5', time: '11:00 ص', isAvailable: true },
        { id: 'slot_6', time: '11:30 ص', isAvailable: true },
    ],
    eveningSlots = [
        { id: 'slot_7', time: '05:00 م', isAvailable: true },
        { id: 'slot_8', time: '05:30 م', isAvailable: false },
        { id: 'slot_9', time: '06:00 م', isAvailable: true },
        { id: 'slot_10', time: '06:30 م', isAvailable: true },
        { id: 'slot_11', time: '07:00 م', isAvailable: true },
        { id: 'slot_12', time: '07:30 م', isAvailable: false },
    ]
} = {}) => {

    const renderSlotButton = (slot) => {
        const isSelected = slot.id === selectedSlotId;
        const isAvailable = slot.isAvailable;
        
        let classes = 'py-2.5 px-3 rounded-2xl text-xs font-black transition-all duration-200 flex items-center justify-center gap-1.5 border active:scale-95 ';
        
        if (!isAvailable) {
            classes += 'bg-clinic-card/40 border-dashed border-clinic-border/60 text-clinic-muted/40 line-through cursor-not-allowed opacity-40';
        } else if (isSelected) {
            classes += 'bg-gradient-to-r from-clinic-primary to-clinic-primary-hover text-white border-clinic-primary shadow-xs';
        } else {
            classes += 'bg-clinic-card border-clinic-border text-clinic-text hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/60 shadow-2xs cursor-pointer';
        }

        return `
        <button type="button" 
            data-slot-id="${slot.id}" 
            data-time="${slot.time}"
            ${!isAvailable ? 'disabled' : ''} 
            class="${classes}">
            <span class="material-symbols-outlined text-[15px] ${isSelected ? 'text-white' : 'text-clinic-muted'}">${slot.time.includes('ص') ? 'wb_sunny' : 'nights_stay'}</span>
            <span class="font-mono">${slot.time}</span>
        </button>
        `;
    };

    return `
    <div class="w-full space-y-4 text-right">
        <!-- الفترة الصباحية -->
        <div class="space-y-2.5">
            <div class="flex items-center justify-between px-0.5">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20">
                        <span class="material-symbols-outlined text-[16px]">wb_sunny</span>
                    </div>
                    <span class="text-xs font-black text-clinic-text">الفترة الصباحية</span>
                </div>
                <span class="text-[10px] text-clinic-muted font-bold font-mono">09:00 ص - 12:00 م</span>
            </div>

            <div class="grid grid-cols-3 gap-2">
                ${morningSlots.map(renderSlotButton).join('')}
            </div>
        </div>

        <!-- الفترة المسائية -->
        <div class="space-y-2.5 pt-1">
            <div class="flex items-center justify-between px-0.5">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20">
                        <span class="material-symbols-outlined text-[16px]">nights_stay</span>
                    </div>
                    <span class="text-xs font-black text-clinic-text">الفترة المسائية</span>
                </div>
                <span class="text-[10px] text-clinic-muted font-bold font-mono">05:00 م - 08:00 م</span>
            </div>

            <div class="grid grid-cols-3 gap-2">
                ${eveningSlots.map(renderSlotButton).join('')}
            </div>
        </div>
    </div>
    `;
};
