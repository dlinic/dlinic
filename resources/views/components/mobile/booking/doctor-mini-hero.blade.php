@props([
    'doctorName' => 'د. سارة أحمد حسن',
    'title' => 'استشاري أمراض القلب والأوعية الدموية والقسطرة',
    'rating' => '4.9',
    'reviewsCount' => '142 تقييم',
    'experienceYears' => '15 سنة خبرة',
    'consultationFee' => '450 ج.م',
    'duration' => '30 دقيقة',
    'avatarUrl' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80'
])

<div class="w-full bg-clinic-card rounded-3xl p-4 border border-clinic-border/70 shadow-xs relative overflow-hidden transition-all text-right group">
    <!-- Subtle Ambient Accent -->
    <div class="absolute top-0 right-0 left-0 h-1 bg-gradient-to-r from-clinic-primary via-clinic-accent to-clinic-primary/20"></div>

    <div class="flex items-center gap-3.5 pt-1">
        <!-- صورة الطبيب الدائرية مع شارة التواجد الحي -->
        <div class="relative shrink-0 w-16 h-16">
            <div class="w-16 h-16 rounded-2xl overflow-hidden border border-clinic-border/80 shadow-2xs bg-clinic-bg-subtle p-0.5">
                <img src="{{ $avatarUrl }}" alt="{{ $doctorName }}" class="w-full h-full object-cover rounded-xl" />
            </div>
            <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 rounded-full ring-2 ring-clinic-card flex items-center justify-center z-10" title="متاح للحجز الفوري">
                <span class="w-1.5 h-1.5 bg-white rounded-full"></span>
            </span>
        </div>

        <!-- بيانات الطبيب والاعتماد -->
        <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-1.5 mb-0.5">
                <h3 class="text-sm font-black text-clinic-text truncate">{{ $doctorName }}</h3>
                <!-- شارة الاستشاري المعتمد -->
                <div class="inline-flex items-center gap-1 bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 px-2 py-0.5 rounded-full text-[10px] font-black shrink-0">
                    <span class="material-symbols-outlined text-[13px] fill">verified</span>
                    <span>استشاري معتمد</span>
                </div>
            </div>
            <p class="text-[11px] text-clinic-muted font-medium line-clamp-1 leading-relaxed">{{ $title }}</p>
        </div>
    </div>

    <!-- شريط القياسات والميتا المدمج بانسيابية -->
    <div class="flex items-center justify-between bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/40 text-center divide-x divide-x-reverse divide-clinic-border/60 mt-3">
        <div class="flex-1 px-1">
            <span class="text-[10px] text-clinic-muted block font-medium">الخبرة</span>
            <span class="text-[11px] font-black text-clinic-text block mt-0.5">{{ $experienceYears }}</span>
        </div>
        <div class="flex-1 px-1">
            <span class="text-[10px] text-clinic-muted block font-medium">المدة</span>
            <span class="text-[11px] font-black text-clinic-text block mt-0.5">{{ $duration }}</span>
        </div>
        <div class="flex-1 px-1">
            <span class="text-[10px] text-clinic-primary block font-bold">سعر الكشف</span>
            <span id="doctor-card-fee" class="text-[12px] font-black text-clinic-primary block font-mono mt-0.5">{{ $consultationFee }}</span>
        </div>
    </div>
</div>
