/**
 * 🏥 DoctorCard Component for Storybook
 * بطاقة عرض بيانات الطبيب والعيادة بتصميم وهوية التطبيق الفاخرة
 */
export const createDoctorCard = ({
    doctorName = 'د. أحمد خليل',
    title = 'استشاري أمراض القلب والأوعية الدموية والقسطرة',
    rating = '4.9',
    reviewsCount = '142 تقييم',
    experienceYears = '15 سنة خبرة',
    consultationFee = '450 ج.م',
    duration = '30 دقيقة',
    avatarUrl = 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80'
} = {}) => {
    return `
    <div class="w-full bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3 relative overflow-hidden transition-all text-right">
        <div class="flex items-center gap-3.5">
            <!-- صورة الطبيب الدائرية مع شارة التواجد الحي -->
            <div class="relative shrink-0">
                <div class="w-16 h-16 rounded-2xl overflow-hidden border-2 border-clinic-primary/25 shadow-xs bg-clinic-bg">
                    <img src="${avatarUrl}" alt="${doctorName}" class="w-full h-full object-cover" />
                </div>
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-clinic-success rounded-full ring-2 ring-clinic-card flex items-center justify-center" title="متاح للحجز الفوري">
                    <span class="w-1.5 h-1.5 bg-white rounded-full"></span>
                </span>
            </div>

            <!-- بيانات الطبيب والاعتماد -->
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-1.5 mb-1">
                    <h3 class="text-sm font-black text-clinic-text truncate">${doctorName}</h3>
                    <!-- شارة الاستشاري المعتمد -->
                    <div class="inline-flex items-center gap-1 bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 px-2 py-0.5 rounded-xl text-[10px] font-black shrink-0">
                        <span class="material-symbols-outlined text-[13px]">verified</span>
                        <span>استشاري</span>
                    </div>
                </div>
                <p class="text-[11px] text-clinic-muted font-medium line-clamp-1 leading-relaxed mt-0.5">${title}</p>
            </div>
        </div>

        <!-- أشرطة وميتا الفحص الطبي (أيقونات على اليمين بنمط RTL) -->
        <div class="grid grid-cols-3 gap-2 pt-1 border-t border-clinic-border/60">
            <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 text-center border border-clinic-border/40">
                <span class="text-[9px] text-clinic-muted block font-medium">الخبرة</span>
                <span class="text-[11px] font-black text-clinic-text block mt-0.5">${experienceYears}</span>
            </div>
            <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 text-center border border-clinic-border/40">
                <span class="text-[9px] text-clinic-muted block font-medium">المدة</span>
                <span class="text-[11px] font-black text-clinic-text block mt-0.5">${duration}</span>
            </div>
            <div class="bg-clinic-primary-soft/60 rounded-xl p-2 text-center border border-clinic-primary/20">
                <span class="text-[9px] text-clinic-primary block font-bold">الكشف</span>
                <span class="text-[11px] font-black text-clinic-primary block font-mono mt-0.5">${consultationFee}</span>
            </div>
        </div>
    </div>
    `;
};
