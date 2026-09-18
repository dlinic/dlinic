<aside class="hidden lg:flex flex-col w-[350px] h-[880px] bg-white/95 text-slate-800 border border-slate-200/90 rounded-[36px] shadow-[0_15px_45px_rgba(8,117,209,0.08)] p-5 overflow-hidden flex-shrink-0 space-y-4 backdrop-blur-xl select-none text-right font-['Cairo']">

    <!-- 1. Dlinic Brand Header -->
    <div class="space-y-3 pb-4 border-b border-slate-100 flex-shrink-0">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#0759A8] to-[#00A6B5] p-1.5 flex items-center justify-center shadow-md shadow-blue-500/20">
                    <img src="/images/dlinic/symbol.png" alt="Dlinic Symbol" class="w-full h-full object-contain" />
                </div>
                <div class="text-right">
                    <div class="flex items-center gap-1.5">
                        <span class="text-base font-black text-[#12233F] tracking-tight font-['Inter']">Dlinic</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[9px] font-bold border border-emerald-100">v1.0 جديد</span>
                    </div>
                    <span class="text-[10px] text-[#64748B]">Doctor + Clinic • Design System</span>
                </div>
            </div>

            <!-- Version Switcher / Comparison -->
            <a href="/mobile/home" title="الرجوع للنسخة الكلاسيكية للمقارنة" class="px-2.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-[10px] font-bold text-[#64748B] hover:text-[#12233F] flex items-center gap-1 transition-all border border-slate-200">
                <span class="material-symbols-outlined text-[13px]">history</span>
                <span>النسخة القديمة</span>
            </a>
        </div>

        <!-- Progress Overview -->
        <div class="bg-[#F0F7FD] p-3 rounded-2xl border border-[#E1EEFA] space-y-2">
            <div class="flex items-center justify-between text-xs font-bold">
                <span class="text-[#12233F] flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>الواجهات المحولة</span>
                </span>
                <span class="text-[#0875D1] font-mono font-black">3 / 3 (الرئيسية، البروفايل، والـ UI Kit)</span>
            </div>
            <div class="w-full h-2 rounded-full bg-white overflow-hidden p-0.5 border border-[#E1EEFA]">
                <div class="h-full bg-gradient-to-l from-[#0759A8] to-[#00A6B5] rounded-full transition-all duration-500 w-full"></div>
            </div>
        </div>
    </div>

    <!-- 2. Screens Navigation List -->
    <div class="flex-1 overflow-y-auto space-y-3 text-right font-medium hide-scrollbar">
        <div class="space-y-1.5">
            <span class="text-[10px] font-bold uppercase tracking-wider text-[#94A3B8] px-2 block">الشاشات المتاحة بالنظام الجديد</span>
            
            <!-- Home Screen -->
            <a href="/dlinic/home" class="flex items-center justify-between p-3 rounded-2xl {{ request()->routeIs('dlinic.home') ? 'bg-[#EBF5FD] border border-[#0875D1]/30 text-[#0875D1]' : 'bg-slate-50 hover:bg-slate-100 border border-slate-200/60 text-slate-700' }} transition-all">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl {{ request()->routeIs('dlinic.home') ? 'bg-[#0875D1] text-white' : 'bg-white text-slate-600 border border-slate-200' }} flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[18px]">home</span>
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs font-black block truncate {{ request()->routeIs('dlinic.home') ? 'text-[#0875D1]' : 'text-[#12233F]' }}">01. الصفحة الرئيسية (Home)</span>
                        <span class="text-[10px] text-[#64748B] block mt-0.5">كارت المريض، الخدمات، والمواعيد</span>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[9px] font-bold shrink-0 border border-emerald-100">معتمدة</span>
            </a>

            <!-- Doctor Profile Screen -->
            <a href="/dlinic/doctor-profile" class="flex items-center justify-between p-3 rounded-2xl {{ request()->routeIs('dlinic.doctor-profile') ? 'bg-[#EBF5FD] border border-[#0875D1]/30 text-[#0875D1]' : 'bg-slate-50 hover:bg-slate-100 border border-slate-200/60 text-slate-700' }} transition-all">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl {{ request()->routeIs('dlinic.doctor-profile') ? 'bg-[#0875D1] text-white' : 'bg-white text-slate-600 border border-slate-200' }} flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[18px]">person</span>
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs font-black block truncate {{ request()->routeIs('dlinic.doctor-profile') ? 'text-[#0875D1]' : 'text-[#12233F]' }}">02. بروفايل الطبيب والفروع</span>
                        <span class="text-[10px] text-[#64748B] block mt-0.5">السيرة، الخدمات الطبية، والفروع ومواعيدها</span>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-[#0875D1] text-[9px] font-bold shrink-0 border border-blue-100">معتمدة</span>
            </a>

            <!-- UI Kit Showcase Screen -->
            <a href="/dlinic/ui-kit" class="flex items-center justify-between p-3 rounded-2xl {{ request()->routeIs('dlinic.ui-kit') ? 'bg-[#EBF5FD] border border-[#0875D1]/30 text-[#0875D1]' : 'bg-slate-50 hover:bg-slate-100 border border-slate-200/60 text-slate-700' }} transition-all">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl {{ request()->routeIs('dlinic.ui-kit') ? 'bg-[#0875D1] text-white' : 'bg-white text-slate-600 border border-slate-200' }} flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[18px]">widgets</span>
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs font-black block truncate {{ request()->routeIs('dlinic.ui-kit') ? 'text-[#0875D1]' : 'text-[#12233F]' }}">03. مكتبة المكونات (UI Kit)</span>
                        <span class="text-[10px] text-[#64748B] block mt-0.5">رموز التصميم، الأزرار، الكروت، والنماذج</span>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 text-[9px] font-bold shrink-0 border border-purple-100">جديد</span>
            </a>
        </div>

        <!-- Brand Details Card -->
        <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-200 space-y-2 text-[11px] text-[#475569]">
            <span class="font-bold text-[#12233F] block text-xs flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-[#0875D1]">palette</span>
                <span>نظام Dlinic v1.0 المعتمد</span>
            </span>
            <p class="text-[10px] text-[#64748B] leading-relaxed">
                تم اعتماد باليتة الألوان الطبية النقية (Bright Blue `#0875D1` و Teal `#00A6B5` وخلفيات ناصعة `#F8FBFD`) الخالية تماماً من الكتل السوداء المعتمة.
            </p>
        </div>
    </div>

    <!-- 3. Footer Branding -->
    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[10px] text-[#94A3B8]">
        <span>Dlinic Healthcare Platform</span>
        <span class="font-mono text-[#0875D1] font-bold">v1.0.0</span>
    </div>

</aside>
