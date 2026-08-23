/**
 * 🩺 ConsultationType Component for Storybook
 * محدد نوع الاستشارة (كشف عيادة / استشارة فيديو عن بعد)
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
    <div class="w-full max-w-sm">
        <div class="flex items-center justify-between mb-2.5 px-1">
            <h4 class="text-sm font-bold text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary">medical_services</span>
                نوع الكشف الطبي
            </h4>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            ${types.map(t => {
                const isSelected = t.id === selectedType;
                
                return `
                <button type="button" 
                    data-type-id="${t.id}" 
                    class="relative text-right p-3.5 rounded-2xl border transition-all duration-200 flex flex-col justify-between cursor-pointer ${
                        isSelected 
                        ? 'bg-clinic-primary/10 border-clinic-primary shadow-sm ring-1 ring-clinic-primary' 
                        : 'bg-clinic-card border-clinic-border hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle'
                    }">
                    ${t.badge ? `
                        <span class="absolute top-2.5 left-2.5 text-[9px] font-bold px-1.5 py-0.5 rounded-full ${
                            isSelected ? 'bg-clinic-primary text-white' : 'bg-clinic-bg-subtle text-clinic-muted'
                        }">${t.badge}</span>
                    ` : ''}

                    <div class="w-8 h-8 rounded-xl flex items-center justify-center mb-2.5 ${
                        isSelected ? 'bg-clinic-primary text-white' : 'bg-clinic-bg-subtle text-clinic-primary'
                    }">
                        <span class="material-symbols-outlined text-[18px]">${t.icon}</span>
                    </div>

                    <div>
                        <h5 class="text-xs font-bold text-clinic-text mb-0.5">${t.title}</h5>
                        <p class="text-[10px] text-clinic-muted line-clamp-1 mb-2">${t.subtitle}</p>
                        <div class="text-xs font-extrabold text-clinic-primary">${t.price}</div>
                    </div>
                </button>
                `;
            }).join('')}
        </div>
    </div>
    `;
};
