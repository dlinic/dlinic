<div id="tab-panel-services" class="doctor-tab-panel p-5 space-y-3.5 text-right hidden">
    <!-- Header Banner -->
    <div class="bg-gradient-to-l from-[#EBF5FD] via-white to-white p-3.5 rounded-[22px] border border-[#DCEFFF] flex items-center justify-between">
        <div>
            <h2 class="text-xs font-black text-[#12233F]">الخدمات الطبية والتسعير الشفاف</h2>
            <p class="text-[10px] text-[#64748B] mt-0.5">تشمل الخدمة الكشف السريري والتقرير الطبي المعتمد</p>
        </div>
        <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shadow-2xs">
            <span class="material-symbols-outlined text-[18px]">medical_information</span>
        </div>
    </div>

    <!-- Service 1: Clinic Exam -->
    <div class="bg-white rounded-[24px] p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 border border-blue-100 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">stethoscope</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-[#12233F]">كشف عيادة وفحص سريري شامل</h3>
                    <p class="text-[10px] text-[#64748B] mt-0.5">قياس الضغط، فحص النبض، ووضع الخطة العلاجية</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-[#0875D1] font-mono">500</span>
                <span class="text-[10px] font-bold text-[#64748B]">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-[11px]">
            <span class="text-[#64748B] flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-[#0875D1]">schedule</span>
                <span>المدة: 30 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=clinic" 
               class="px-4 py-1.5 rounded-xl bg-[#0875D1] hover:bg-[#0759A8] text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الكشف
            </a>
        </div>
    </div>

    <!-- Service 2: ECG -->
    <div class="bg-white rounded-[24px] p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-teal-50 text-[#00A6B5] flex items-center justify-center shrink-0 border border-teal-100 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">ecg</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-[#12233F]">رسم قلب كهربائي رقمي (ECG)</h3>
                    <p class="text-[10px] text-[#64748B] mt-0.5">تسجيل فوري للنبضات وتقرير فوري مطبوع</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-[#00A6B5] font-mono">250</span>
                <span class="text-[10px] font-bold text-[#64748B]">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-[11px]">
            <span class="text-[#64748B] flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-[#00A6B5]">schedule</span>
                <span>المدة: 15 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=ecg" 
               class="px-4 py-1.5 rounded-xl bg-[#00A6B5] hover:bg-[#008A96] text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الفحص
            </a>
        </div>
    </div>

    <!-- Service 3: Echocardiogram -->
    <div class="bg-white rounded-[24px] p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-100 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">monitor_heart</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-[#12233F]">إيكو وتخطيط صدى صمامات القلب</h3>
                    <p class="text-[10px] text-[#64748B] mt-0.5">دوبلر متقدم لقياس كفاءة العضلة والصمامات</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-purple-600 font-mono">800</span>
                <span class="text-[10px] font-bold text-[#64748B]">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-[11px]">
            <span class="text-[#64748B] flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-purple-600">schedule</span>
                <span>المدة: 30 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=echo" 
               class="px-4 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الإيكو
            </a>
        </div>
    </div>

    <!-- Service 4: Online Video Consultation -->
    <div class="bg-white rounded-[24px] p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-sky-50 text-[#0284C7] flex items-center justify-center shrink-0 border border-sky-100 shadow-2xs">
                    <span class="material-symbols-outlined text-[24px]">videocam</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-[#12233F]">استشارة فيديو طبية عن بُعد</h3>
                    <p class="text-[10px] text-[#64748B] mt-0.5">مكالمة فيديو HD مباشرة مع الطبيب وروشتة رقمية</p>
                </div>
            </div>
            <div class="text-left shrink-0">
                <span class="text-base font-black text-[#0284C7] font-mono">400</span>
                <span class="text-[10px] font-bold text-[#64748B]">ج.م</span>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-[11px]">
            <span class="text-[#64748B] flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px] text-[#0284C7]">schedule</span>
                <span>المدة: 25 دقيقة</span>
            </span>
            <a href="/mobile/booking?service=video" 
               class="px-4 py-1.5 rounded-xl bg-[#0284C7] hover:bg-sky-700 text-white text-xs font-bold shadow-xs active:scale-95 transition-all">
                حجز الاستشارة
            </a>
        </div>
    </div>
</div>
