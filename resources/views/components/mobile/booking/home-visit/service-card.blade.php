@props([
    'fee' => '1,200 ج.م',
    'duration' => '45 - 60 دقيقة',
    'includes' => [],
])

{{--
    ==============================================================================
    🌟 Home Visit Service Details & Inclusions Card Component
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border/80 shadow-xs space-y-3.5 relative overflow-hidden">
    <!-- خلفية إضاءة ناعمة -->
    <div class="absolute -top-10 -left-10 w-28 h-28 bg-clinic-primary/5 rounded-full blur-2xl pointer-events-none"></div>

    <div class="flex items-center justify-between gap-3 relative">
        <div class="flex items-center gap-3 min-w-0">
            <div
                class="w-12 h-12 rounded-2xl bg-gradient-to-br from-clinic-primary to-blue-600 text-white flex items-center justify-center shadow-md shadow-clinic-primary/20 shrink-0">
                <span class="material-symbols-outlined text-[24px]">home_health</span>
            </div>
            <div class="min-w-0">
                <h2 class="text-xs font-black text-clinic-text leading-tight truncate">استشارة وزيارة منزلية خاصة</h2>
                <div class="flex items-center gap-1.5 mt-1">
                    <span
                        class="inline-flex items-center gap-1 text-[9px] font-bold text-clinic-primary bg-clinic-primary-light dark:bg-clinic-primary/15 px-2 py-0.5 rounded-full border border-clinic-primary/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary animate-pulse"></span>
                        <span>طاقم استشاري + تمريض مجهز</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- كبسولة السعر والمدة -->
        <div class="text-left bg-clinic-bg-subtle px-3 py-1.5 rounded-2xl border border-clinic-border/60 shrink-0">
            <span class="text-sm font-black text-clinic-primary font-mono tracking-tight block">{{ $fee }}</span>
            <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">{{ $duration }}</span>
        </div>
    </div>

    <!-- قائمة الفحوصات المشمولة في الزيارة -->
    @if(count($includes) > 0)
        <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">medical_services</span>
                    <span class="text-xs font-black text-clinic-text truncate">الفحوصات المشمولة في الزيارة</span>
                </div>
                <span
                    class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20 shrink-0">
                    شاملة الأجهزة
                </span>
            </div>

            <div class="space-y-1.5">
                @foreach ($includes as $item)
                    <div class="flex items-center gap-2 bg-clinic-card p-2 rounded-xl border border-clinic-border/40 text-[11px] text-clinic-text font-bold">
                        <span class="material-symbols-outlined text-[16px] text-emerald-500 shrink-0">check_circle</span>
                        <span class="leading-relaxed">{{ $item }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
