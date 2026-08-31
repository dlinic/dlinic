/**
 * 🩺 ConsultationType Component for Storybook
 * محدد نوع الاستشارة (كشف عيادة / استشارة فيديو عن بعد) بتصميم راقي
 */
export const createConsultationType = ({
    selectedType = 'in_clinic', // in_clinic | video_call
    types = [
        {
            id: 'in_clinic',
            title: 'كشف حضوري بالعيادة',
            subtitle: 'الفرع الرئيسي - المعادي',
            icon: 'apartment',
            price: '450 ج.م',
            badge: 'موصى به'
        },
        {
            id: 'video_call',
            title: 'استشارة فيديو عن بُعد',
            subtitle: 'مكالمة فيديو مشفرة عبر التطبيق',
            icon: 'videocam',
            price: '350 ج.م',
            badge: 'وفر 100 ج.م'
        }
    ]
} = {}) => {
    return `
    <div class="w-full space-y-2.5 text-right">
        <div class="flex items-center justify-between px-0.5">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[16px]">medical_services</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">نوع الكشف الطبي</h4>
            </div>
            <span class="text-[10px] text-clinic-muted font-bold">حدد الطريقة المفضلة</span>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            ${types.map(t => {
                const isSelected = t.id === selectedType;
                
                return `
                <button type="button" 
                    data-type-id="${t.id}" 
                    class="relative text-right p-3.5 rounded-2xl border transition-all duration-200 flex flex-col justify-between cursor-pointer active:scale-[0.98] ${
                        isSelected 
                        ? 'bg-clinic-primary-soft/60 border-2 border-clinic-primary shadow-xs' 
                        : 'bg-clinic-card border-clinic-border hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/50'
                    }">
                    ${t.badge ? `
                        <span class="absolute top-2.5 left-2.5 text-[9px] font-black px-2 py-0.5 rounded-lg ${
                            isSelected ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60'
                        }">${t.badge}</span>
                    ` : ''}

                    <div class="w-9 h-9 rounded-xl flex items-center justify-center mb-3 border ${
                        isSelected 
                        ? 'bg-clinic-primary text-white border-clinic-primary shadow-2xs' 
                        : 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20'
                    }">
                        <span class="material-symbols-outlined text-[20px]">${t.icon}</span>
                    </div>

                    <div class="space-y-0.5">
                        <h5 class="text-xs font-black text-clinic-text">${t.title}</h5>
                        <p class="text-[10px] text-clinic-muted leading-tight line-clamp-1">${t.subtitle}</p>
                    </div>

                    <div class="mt-3 pt-2 border-t border-clinic-border/60 flex items-center justify-between">
                        <span class="text-[9px] text-clinic-muted font-bold">التكلفة:</span>
                        <span class="text-xs font-black ${isSelected ? 'text-clinic-primary' : 'text-clinic-text'} font-mono">${t.price}</span>
                    </div>
                </button>
                `;
            }).join('')}
        </div>
    </div>
    `;
};
