@props([
    'doctorId' => 2,
    'doctorCode' => 'DR-QR-88219',
    'doctorName' => 'د. طارق السعيد',
    'doctorSpecialty' => 'استشاري جراحة الكلى والمسالك البولية',
    'doctorBranches' => 'فرع المهندسين • برج الأطباء التخصصي',
    'doctorImage' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=300&auto=format&fit=crop&q=80',
    'confirmUrl' => '/mobile/home?doctor_id=2',
    'workspacesUrl' => '/mobile/workspaces',
])

{{--
    ==============================================================================
    🌟 Scanned Doctor Preview Card Component
    Shows verified doctor details detected by camera with confirmation action.
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl p-4 border-2 border-clinic-primary shadow-xs space-y-3.5 select-none transition-all">
    <!-- Status Header: Recognition Badge + Code -->
    <div class="flex items-center justify-between">
        <span class="text-[10px] font-black px-2.5 py-1 rounded-full bg-clinic-success-light text-clinic-success flex items-center gap-1.5 border border-clinic-success/20">
            <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
            <span>تم التعرف على الطبيب بنجاح</span>
        </span>
        <span class="text-[9px] text-clinic-muted font-mono font-bold bg-clinic-bg-subtle px-2 py-0.5 rounded-md border border-clinic-border">
            {{ $doctorCode }}
        </span>
    </div>

    <!-- Doctor Profile Summary -->
    <div class="flex items-center gap-3">
        <!-- Clean Circular Avatar -->
        <div class="relative shrink-0">
            <div class="w-12 h-12 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg">
                <img src="{{ $doctorImage }}" alt="{{ $doctorName }}" class="w-full h-full object-cover rounded-full" />
            </div>
        </div>

        <div class="text-right min-w-0 flex-1">
            <div class="flex items-center gap-1">
                <h3 class="text-xs font-black text-clinic-text truncate">{{ $doctorName }}</h3>
                <span class="material-symbols-outlined text-[14px] text-clinic-primary fill shrink-0" aria-hidden="true">verified</span>
            </div>
            <p class="text-[10px] text-clinic-primary font-bold mt-0.5 truncate">{{ $doctorSpecialty }}</p>
            <span class="text-[9px] text-clinic-muted font-bold block mt-0.5 truncate">{{ $doctorBranches }}</span>
        </div>
    </div>

    <!-- Sync Features Checklist -->
    <div class="p-2.5 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-[10px] text-clinic-muted space-y-1.5">
        <div class="flex items-center gap-1.5 text-clinic-text font-bold">
            <span class="material-symbols-outlined text-[14px] text-clinic-success shrink-0" aria-hidden="true">check_circle</span>
            <span>مزامنة الروشتات والمواعيد والملف الطبي تلقائياً</span>
        </div>
        <div class="flex items-center gap-1.5 text-clinic-text font-bold">
            <span class="material-symbols-outlined text-[14px] text-clinic-success shrink-0" aria-hidden="true">check_circle</span>
            <span>إمكانية التبديل بين الأطباء في أي وقت من القائمة</span>
        </div>
    </div>

    <!-- Actions Group -->
    <div class="space-y-2 pt-1">
        <!-- Confirm Addition CTA -->
        <a href="{{ $confirmUrl }}"
           id="confirm-add-doctor-btn"
           data-doctor-id="{{ $doctorId }}"
           class="w-full py-3.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black shadow-md shadow-clinic-primary/25 flex items-center justify-center gap-1.5 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_circle</span>
            <span>تأكيد إضافة الطبيب والدخول لعيادته</span>
        </a>

        <!-- Return to Workspaces List -->
        <a href="{{ $workspacesUrl }}"
           class="w-full py-2.5 rounded-xl bg-clinic-card hover:bg-clinic-primary-light text-clinic-text hover:text-clinic-primary text-xs font-bold flex items-center justify-center gap-1 transition-all cursor-pointer border border-clinic-border">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">hub</span>
            <span>العودة لقائمة الأطباء (Workspaces)</span>
        </a>
    </div>
</div>
