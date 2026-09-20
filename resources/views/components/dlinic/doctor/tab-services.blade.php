<div id="tab-panel-services" class="doctor-tab-panel p-5 space-y-3.5 text-right hidden">
    <!-- Header Banner -->
    <div class="bg-gradient-to-l from-clinic-primary-soft via-clinic-card to-clinic-card p-3.5 rounded-[22px] border border-clinic-primary/20 flex items-center justify-between">
        <div>
            <h2 class="text-xs font-black text-clinic-text">الخدمات الطبية والتسعير الشفاف</h2>
            <p class="text-[10px] text-clinic-muted mt-0.5">تشمل الخدمة الكشف السريري والتقرير الطبي المعتمد</p>
        </div>
        <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shadow-2xs">
            <span class="material-symbols-outlined text-[18px]">medical_information</span>
        </div>
    </div>

    <!-- Service 1: Clinic Exam -->
    <div class="bg-clinic-card rounded-[24px] p-4 border border-clinic-border shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">stethoscope</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">كشف عيادة وفحص سريري شامل</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5">قياس الضغط، فحص النبض، ووضع الخطة العلاجية</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-clinic-primary font-mono">500</span>
                <span class="text-[10px] font-bold text-clinic-muted">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-clinic-border text-[11px]">
            <span class="text-clinic-muted flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary">schedule</span>
                <span>المدة: 30 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=clinic" 
               class="px-4 py-1.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الكشف
            </a>
        </div>
    </div>

    <!-- Service 2: ECG -->
    <div class="bg-clinic-card rounded-[24px] p-4 border border-clinic-border shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center shrink-0 border border-clinic-accent/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">ecg</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">رسم قلب كهربائي رقمي (ECG)</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5">تسجيل فوري للنبضات وتقرير فوري مطبوع</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-clinic-accent font-mono">250</span>
                <span class="text-[10px] font-bold text-clinic-muted">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-clinic-border text-[11px]">
            <span class="text-clinic-muted flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-clinic-accent">schedule</span>
                <span>المدة: 15 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=ecg" 
               class="px-4 py-1.5 rounded-xl bg-clinic-accent hover:bg-clinic-accent-hover text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الفحص
            </a>
        </div>
    </div>

    <!-- Service 3: Echocardiogram -->
    <div class="bg-clinic-card rounded-[24px] p-4 border border-clinic-border shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-purple-500/15 text-purple-500 flex items-center justify-center shrink-0 border border-purple-500/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">monitor_heart</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">إيكو وتخطيط صدى صمامات القلب</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5">دوبلر متقدم لقياس كفاءة العضلة والصمامات</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-purple-600 dark:text-purple-400 font-mono">800</span>
                <span class="text-[10px] font-bold text-clinic-muted">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-clinic-border text-[11px]">
            <span class="text-clinic-muted flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-purple-600 dark:text-purple-400">schedule</span>
                <span>المدة: 30 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=echo" 
               class="px-4 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الإيكو
            </a>
        </div>
    </div>

    <!-- Service 4: Online Video Consultation -->
    <div class="bg-clinic-card rounded-[24px] p-4 border border-clinic-border shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">videocam</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">استشارة فيديو طبية عن بُعد</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5">مكالمة فيديو HD مباشرة مع الطبيب وروشتة رقمية</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-clinic-primary font-mono">400</span>
                <span class="text-[10px] font-bold text-clinic-muted">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-clinic-border text-[11px]">
            <span class="text-clinic-muted flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary">schedule</span>
                <span>المدة: 25 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=video" 
               class="px-4 py-1.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الاستشارة
            </a>
        </div>
    </div>
</div>
