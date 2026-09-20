<x-mobile.layout :hideBottomNav="true">
    @php
        $docName = $clinic->doctor_name ?? 'د. أحمد خليل';
        $specialtyName = $clinic->specialty->name ?? 'استشاري أمراض القلب والأوعية الدموية';
        $clinicTitle = (str_starts_with($docName, 'د.') || str_starts_with($docName, 'أ.د.'))
            ? 'عيادة ' . $docName 
            : 'عيادة د. ' . $docName;
        $docImage = ($clinic && $clinic->logo)
            ? asset('storage/' . $clinic->logo)
            : 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80';
        $fileNumber = '8472';
        $branchName = 'فرع المعادي والتجمع (القاهرة)';
    @endphp

    <x-slot:title>طبيبك الحالي - {{ $clinicTitle }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            avatarIcon="health_and_safety"
            title="العيادة والطبيب الحالي"
            subtitle="أهلاً بك مجدداً في عيادتك الطبية"
        />

        <!-- 🔹 2. Scrollable Active Doctor Showcase Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-6 text-right">

            <!-- Welcome Greeting Banner -->
            <div class="bg-gradient-to-l from-clinic-primary-light/60 via-clinic-card to-clinic-card p-3.5 rounded-2xl border border-clinic-primary/25 space-y-1 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span>أهلاً بك يا محمد</span>
                        <span class="text-base">👋</span>
                    </span>
                    <span class="inline-flex items-center gap-1 text-[10px] font-black px-2.5 py-0.5 rounded-full bg-clinic-success/15 text-clinic-success border border-clinic-success/25">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                        <span>متصل حالياً</span>
                    </span>
                </div>
                <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
                    أنت مسجل حالياً بعيادة طبيبك الأساسي، يمكنك الدخول مباشرة لمتابعة خطتك العلاجية أو التبديل لعيادة أخرى.
                </p>
            </div>

            <!-- Active Doctor Hero Card -->
            <div class="relative bg-clinic-card rounded-3xl border-2 border-clinic-primary/30 p-5 shadow-sm shadow-clinic-primary/10 overflow-hidden space-y-4">
                
                <!-- Background Accent Glow -->
                <div class="absolute -top-12 -left-12 w-32 h-32 rounded-full bg-clinic-primary/10 blur-2xl pointer-events-none"></div>

                <!-- Card Top Badges -->
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <!-- Active Status Badge -->
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-light text-clinic-primary text-[10px] font-black border border-clinic-primary/20 shadow-2xs">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-clinic-primary opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-clinic-primary"></span>
                        </span>
                        <span>طبيبك الحالي النشط</span>
                    </div>

                    <!-- Medical File ID Badge -->
                    <div class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted text-[10px] font-mono font-black border border-clinic-border/60">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary" aria-hidden="true">badge</span>
                        <span>ملف: #{{ $fileNumber }}</span>
                    </div>
                </div>

                <!-- Doctor Profile Details -->
                <div class="flex items-center gap-4">
                    <!-- Doctor Avatar with Ring & Verified Badge -->
                    <div class="relative shrink-0">
                        <div class="w-20 h-20 rounded-2xl overflow-hidden p-0.5 bg-gradient-to-tr from-clinic-primary to-clinic-accent shadow-md shadow-clinic-primary/20">
                            <img src="{{ $docImage }}" 
                                 alt="{{ $docName }}" 
                                 class="w-full h-full object-cover rounded-[14px] bg-clinic-bg" />
                        </div>
                        <div class="absolute -bottom-1 -left-1 w-6 h-6 rounded-full bg-white dark:bg-slate-900 shadow-xs flex items-center justify-center" title="طبيب موثق">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary fill" aria-hidden="true">verified</span>
                        </div>
                    </div>

                    <!-- Texts -->
                    <div class="flex-1 min-w-0 space-y-1">
                        <h2 class="text-sm font-black text-clinic-text truncate">
                            {{ $docName }}
                        </h2>
                        <p class="text-xs font-bold text-clinic-primary leading-tight line-clamp-2">
                            {{ $specialtyName }}
                        </p>
                        <div class="flex items-center gap-1 text-[11px] text-clinic-muted pt-0.5">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0" aria-hidden="true">location_on</span>
                            <span class="truncate">{{ $branchName }}</span>
                        </div>
                    </div>
                </div>

                <!-- Quick Clinic Status Stats -->
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div class="bg-clinic-bg-subtle/80 rounded-xl p-2.5 border border-clinic-border/50 text-right space-y-0.5">
                        <div class="flex items-center gap-1 text-[10px] font-bold text-clinic-success">
                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">event_available</span>
                            <span>العيادة اليوم</span>
                        </div>
                        <p class="text-[11px] font-bold text-clinic-text truncate">
                            متاح للكشف والاستشارة
                        </p>
                    </div>

                    <div class="bg-clinic-bg-subtle/80 rounded-xl p-2.5 border border-clinic-border/50 text-right space-y-0.5">
                        <div class="flex items-center gap-1 text-[10px] font-bold text-clinic-primary">
                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">history</span>
                            <span>آخر متابعة</span>
                        </div>
                        <p class="text-[11px] font-bold text-clinic-text truncate">
                            كشف دوري سابق
                        </p>
                    </div>
                </div>

            </div>

            <!-- Guidance Note -->
            <div class="flex items-start gap-2.5 p-3 rounded-2xl bg-clinic-bg-subtle/70 border border-clinic-border text-clinic-muted text-[11px] font-medium leading-relaxed">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5" aria-hidden="true">info</span>
                <span>
                    اضغط على <strong class="text-clinic-text">دخول للعيادة</strong> لبدء الجلسة وحجز المواعيد، أو اضغط <strong class="text-clinic-text">تغيير الطبيب</strong> للتبديل لأطبائك الآخرين أو مسح كود QR لعيادة جديدة.
                </span>
            </div>

        </div>

        <!-- 🔹 3. Sticky Bottom Action Buttons (Enter & Change) -->
        <div class="p-4 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border/80 shadow-lg space-y-2.5 z-30">
            
            <!-- Primary Action: Enter Clinic -->
            <a href="/mobile/home"
               class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black shadow-md shadow-clinic-primary/25 flex items-center justify-center gap-2 transition-all">
                <span>دخول للعيادة</span>
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            </a>

            <!-- Secondary Action: Change Doctor / Clinic -->
            <a href="/mobile/choose-doctor"
               class="w-full py-3 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-text border border-clinic-border text-xs font-bold flex items-center justify-center gap-2 transition-all shadow-2xs">
                <span class="material-symbols-outlined text-[18px] text-clinic-muted" aria-hidden="true">swap_horiz</span>
                <span>تغيير الطبيب أو العيادة</span>
            </a>

        </div>

    </div>
</x-mobile.layout>