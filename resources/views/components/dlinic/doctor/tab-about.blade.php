<div id="tab-panel-about" class="doctor-tab-panel p-4 sm:p-5 space-y-4 text-right">
    <!-- 1. Doctor Bio Card -->
    <div class="bg-white rounded-[24px] p-4 sm:p-5 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">person</span>
                </div>
                <h2 class="text-xs font-black text-[#12233F]">السيرة المهنية للعيادة</h2>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-[#EBF5FD] text-[#0875D1] text-[10px] font-bold">
                استشاري أول
            </span>
        </div>

        <div class="text-xs text-[#475569] leading-relaxed">
            <p id="doctor-bio-text" class="line-clamp-3 transition-all">
                د. أحمد خليل استشاري أول ورائد في أمراض القلب والأوعية الدموية والقسطرة التداخلية بخبرة تتجاوز 15 عاماً في كبرى المستشفيات والمراكز التخصصية بمصر والخارج. متخصص في التشخيص الدقيق وعلاج قصور عضلة القلب، قسطرة وتوسيع الشرايين، متابعة ضغط الدم المزمن، وفحوصات الصدى المتقدمة وفق أحدث البروتوكولات الإكلينيكية العالمية.
            </p>
            <button type="button" 
                    id="bio-read-more-btn"
                    onclick="const p = document.getElementById('doctor-bio-text'); p.classList.toggle('line-clamp-3'); this.innerText = p.classList.contains('line-clamp-3') ? 'قراءة المزيد' : 'عرض أقل';"
                    class="text-[#0875D1] font-bold text-xs mt-1.5 inline-flex items-center gap-0.5 hover:underline cursor-pointer">
                قراءة المزيد
            </button>
        </div>
    </div>

    <!-- 2. Clinical Specialties Grid (Home-like Squircles) -->
    <div class="bg-white rounded-[24px] p-4 sm:p-5 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-teal-50 text-[#00A6B5] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">vital_signs</span>
                </div>
                <h2 class="text-xs font-black text-[#12233F]">مجالات التميز والتخصص الدقيق</h2>
            </div>
            <span class="text-[10px] font-bold text-[#94A3B8]">بروتوكولات متطورة</span>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <!-- 1 -->
            <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">cardiology</span>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-[11px] font-bold text-[#12233F] leading-tight">قسطرة الشرايين</h3>
                    <p class="text-[9px] text-[#64748B] mt-0.5">تشخيص وتوسيع دقيق</p>
                </div>
            </div>

            <!-- 2 -->
            <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0FDF4] border border-slate-100 transition-all flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-teal-50 text-[#00A6B5] flex items-center justify-center shrink-0 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">ecg_heart</span>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-[11px] font-bold text-[#12233F] leading-tight">قصور عضلة القلب</h3>
                    <p class="text-[9px] text-[#64748B] mt-0.5">برامج علاجية حديثة</p>
                </div>
            </div>

            <!-- 3 -->
            <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#FDF4FF] border border-slate-100 transition-all flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">monitor_heart</span>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-[11px] font-bold text-[#12233F] leading-tight">إيكو القلب المتقدم</h3>
                    <p class="text-[9px] text-[#64748B] mt-0.5">تخطيط صدى 4D ملون</p>
                </div>
            </div>

            <!-- 4 -->
            <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#FFF7ED] border border-slate-100 transition-all flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">speed</span>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-[11px] font-bold text-[#12233F] leading-tight">اضطراب النبض</h3>
                    <p class="text-[9px] text-[#64748B] mt-0.5">وضغط الدم المقاوم</p>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Academic Qualifications & Board -->
    <div class="bg-white rounded-[24px] p-4 sm:p-5 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">workspace_premium</span>
                </div>
                <h2 class="text-xs font-black text-[#12233F]">الشهادات والاعتمادات الأكاديمية</h2>
            </div>
            <span class="material-symbols-outlined text-[#0875D1] text-[18px]">verified</span>
        </div>

        <div class="space-y-2">
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-[#F8FAFC] border border-slate-100">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[17px]">military_tech</span>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-xs font-bold text-[#12233F]">البورد الأمريكي في أمراض القلب (ABIM)</h3>
                    <p class="text-[10px] text-[#64748B]">المجلس الأمريكي للطب الباطني والتخصصات الدقيقة</p>
                </div>
            </div>

            <div class="flex items-center gap-3 p-3 rounded-2xl bg-[#F8FAFC] border border-slate-100">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[17px]">school</span>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-xs font-bold text-[#12233F]">الزمالة الكندية في القسطرة التداخلية (RCPSC)</h3>
                    <p class="text-[10px] text-[#64748B]">الكلية الملكية للأطباء والجراحين بكندا</p>
                </div>
            </div>
        </div>

        <a href="/mobile/booking/doctor-certificates" 
           class="w-full py-2.5 px-3 rounded-xl bg-[#F0F7FD] hover:bg-[#E1EFFC] text-[#0875D1] text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
            <span class="material-symbols-outlined text-[16px]">description</span>
            <span>عرض السجل الأكاديمي والشهادات الرسمية</span>
        </a>
    </div>

    <!-- 4. Video Consultation Hero Banner (Matching Home Page) -->
    <x-dlinic.home.consultation-banner />
</div>
