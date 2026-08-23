/**
 * ⏰ TimeSlots Component for Storybook
 * شبكة اختيار المواعيد الصباحية والمسائية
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
        
        let classes = 'py-2.5 px-3 rounded-xl text-xs font-bold transition-all duration-200 flex items-center justify-center gap-1.5 border ';
        
        if (!isAvailable) {
            classes += 'bg-clinic-card/40 border-clinic-border/40 text-clinic-muted/40 line-through cursor-not-allowed opacity-50';
        } else if (isSelected) {
            classes += 'bg-clinic-primary text-white border-clinic-primary shadow-md shadow-clinic-primary/20 scale-[1.02]';
        } else {
            classes += 'bg-clinic-card border-clinic-border text-clinic-text hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle';
        }

        return `
        <button type="button" 
            data-slot-id="${slot.id}" 
            data-time="${slot.time}"
            ${!isAvailable ? 'disabled' : ''} 
            class="${classes}">
            <span class="material-symbols-outlined text-[15px] ${isSelected ? 'text-white' : 'text-clinic-muted'}">${slot.time.includes('ص') ? 'wb_sunny' : 'nights_stay'}</span>
            <span>${slot.time}</span>
        </button>
        `;
    };

    return `
    <div class="w-full max-w-sm flex flex-col gap-4">
        <!-- الفترة الصباحية -->
        <div>
            <div class="flex items-center justify-between mb-2.5 px-1">
                <span class="text-xs font-bold text-clinic-muted flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-amber-500">wb_sunny</span>
                    الفترة الصباحية
                </span>
                <span class="text-[11px] text-clinic-muted">09:00 ص - 12:00 م</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
                ${morningSlots.map(renderSlotButton).join('')}
            </div>
        </div>

        <!-- الفترة المسائية -->
        <div>
            <div class="flex items-center justify-between mb-2.5 px-1">
                <span class="text-xs font-bold text-clinic-muted flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-indigo-500">nights_stay</span>
                    الفترة المسائية
                </span>
                <span class="text-[11px] text-clinic-muted">05:00 م - 08:00 م</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
                ${eveningSlots.map(renderSlotButton).join('')}
            </div>
        </div>
    </div>
    `;
};
