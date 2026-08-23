/**
 * 🏥 DoctorCard Component for Storybook
 * بطاقة عرض بيانات الطبيب والعيادة
 */
export const createDoctorCard = ({
    doctorName = 'د. أحمد خليل',
    title = 'استشاري أمراض القلب والأوعية الدموية - القصر العيني',
    rating = '4.9',
    reviewsCount = '142',
    experienceYears = '15',
    consultationFee = '450 ج.م',
    duration = '30 دقيقة',
    avatarUrl = 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80'
} = {}) => {
    return `
    <div class="w-full max-w-sm bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm transition-all duration-200 hover:shadow-md">
        <div class="flex items-center gap-3.5">
            <!-- صورة الطبيب مع مؤشر التوفر النشط -->
            <div class="relative flex-shrink-0">
                <img src="${avatarUrl}" alt="${doctorName}" class="w-16 h-16 rounded-2xl object-cover border-2 border-clinic-primary/20 shadow-sm" />
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-clinic-success rounded-full border-2 border-clinic-card flex items-center justify-center" title="متاح للحجز">
                    <span class="w-1.5 h-1.5 bg-white rounded-full animate-ping"></span>
                </span>
            </div>

            <!-- تفاصيل الطبيب والتخصص -->
            <div class="flex-1 min-w-0 text-right">
                <div class="flex items-center justify-between gap-1 mb-1">
                    <h3 class="text-base font-bold text-clinic-text truncate">${doctorName}</h3>
                    <!-- شارة الاستشاري المعتمد -->
                    <div class="flex items-center gap-1 bg-clinic-primary-soft text-clinic-primary px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0">
                        <span class="material-symbols-outlined text-[13px]">verified</span>
                        <span>استشاري</span>
                    </div>
                </div>
                <p class="text-xs text-clinic-muted line-clamp-2 leading-relaxed mb-2">${title}</p>
                
                <!-- بيانات الخبرة والمدة والكشفية -->
                <div class="flex items-center gap-3 text-[11px] text-clinic-muted border-t border-clinic-border/50 pt-2 font-medium">
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">workspace_premium</span>
                        ${experienceYears} سنة خبرة
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">schedule</span>
                        ${duration}
                    </span>
                    <span class="flex items-center gap-1 text-clinic-primary font-bold mr-auto">
                        <span class="material-symbols-outlined text-[13px]">payments</span>
                        ${consultationFee}
                    </span>
                </div>
            </div>
        </div>
    </div>
    `;
};
