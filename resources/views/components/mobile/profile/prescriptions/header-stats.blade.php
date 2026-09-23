@props([
    'activeCount' => 3,
    'totalCount' => 8,
])

<!-- 🌟 شريط إحصائي علوي مع أزرار الإضافة السريعة -->
<div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-colors text-right">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20 shrink-0">
                <span class="material-symbols-outlined text-[20px]">prescriptions</span>
            </div>
            <div>
                <h3 class="text-xs font-black text-clinic-text">الروشتات الطبية المسجلة</h3>
                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">
                    لديك <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $activeCount }} روشتات نشطة</span> من أصل {{ $totalCount }}
                </p>
            </div>
        </div>
    </div>

    <!-- أزرار إضافة الروشتة -->
    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-clinic-border/60">
        <button type="button" 
                id="btn-upload-prescription"
                onclick="window.openPrescriptionUploadModal && window.openPrescriptionUploadModal()"
                class="bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-[11px] font-black py-2.5 px-3 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">photo_camera</span>
            <span>تصوير ورفع روشتة</span>
        </button>

        <a href="{{ route('mobile.profile.refill-request') }}" 
           class="bg-clinic-primary-soft hover:bg-clinic-primary/20 active:scale-[0.98] text-clinic-primary border border-clinic-primary/30 text-[11px] font-black py-2.5 px-3 rounded-xl transition-all flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">autorenew</span>
            <span>طلب تجديد روشتة</span>
        </a>
    </div>
</div>
