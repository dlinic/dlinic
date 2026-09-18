@props([
    'experience' => '15+ سنة',
    'branchesCount' => '2 فرع',
    'degree' => 'البورد الأمريكي',
])

<div class="px-5 py-2.5 bg-white">
    <div class="grid grid-cols-3 gap-2.5">
        <!-- 1. Experience (Blue Icon) -->
        <div class="bg-[#F8FAFC] rounded-2xl p-3 text-center border border-slate-100 flex flex-col items-center justify-between gap-1.5 shadow-2xs hover:bg-[#F0F7FD] transition-all">
            <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">medical_services</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-xs font-black text-[#12233F] block">الخبرة الطبية</span>
                <span class="text-xs font-bold text-[#64748B] font-mono block">{{ $experience }}</span>
            </div>
        </div>

        <!-- 2. Branches Count (Teal Icon) -->
        <div class="bg-[#F8FAFC] rounded-2xl p-3 text-center border border-slate-100 flex flex-col items-center justify-between gap-1.5 shadow-2xs hover:bg-[#F0FDF4] transition-all">
            <div class="w-8 h-8 rounded-xl bg-teal-50 text-[#00A6B5] flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">location_on</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-xs font-black text-[#12233F] block">فروع العيادة</span>
                <span class="text-xs font-bold text-[#64748B] block">{{ $branchesCount }}</span>
            </div>
        </div>

        <!-- 3. Qualifications (Amber Icon) -->
        <div class="bg-[#F8FAFC] rounded-2xl p-3 text-center border border-slate-100 flex flex-col items-center justify-between gap-1.5 shadow-2xs hover:bg-[#FFF7ED] transition-all">
            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">workspace_premium</span>
            </div>
            <div class="space-y-0.5">
                <span class="text-xs font-black text-[#12233F] block">الدرجة العلمية</span>
                <span class="text-xs font-bold text-[#64748B] block">{{ $degree }}</span>
            </div>
        </div>
    </div>
</div>
