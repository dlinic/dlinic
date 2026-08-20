@props([
    'name' => 'د. أحمد خليل',
    'specialty' => 'استشاري أمراض القلب والأوعية الدموية',
    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?q=80&w=400&auto=format&fit=crop',
])

{{--
    ==============================================================================
    🌟 Doctor Mini Hero Capsule (Booking Screen Header Spotlight)
    ==============================================================================
--}}
<section class="clinic-patient-gradient text-white rounded-3xl p-4 relative overflow-hidden shadow-[0_12px_30px_-8px_rgba(13,148,136,0.35)] border border-white/20">
    <!-- Ambient Background Glows -->
    <div class="absolute -top-10 -right-10 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
    <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-clinic-accent/20 rounded-full blur-xl pointer-events-none"></div>

    <div class="relative z-10 flex items-center gap-3.5">
        <!-- Doctor Avatar with Ring & Verified Badge -->
        <div class="relative shrink-0">
            <div class="w-14 h-14 rounded-2xl p-0.5 bg-white/25 border border-white/40 shadow-md overflow-hidden">
                <img src="{{ $avatar }}"
                     alt="{{ $name }}"
                     class="w-full h-full object-cover rounded-[14px]"
                     onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=Dr+Ahmed&background=0D9488&color=fff&size=100&bold=true';" />
            </div>
        </div>

        <!-- Info & Badges -->
        <div class="min-w-0 flex-1">
            <h2 class="text-sm font-black text-white leading-tight truncate">{{ $name }}</h2>

            <p class="text-[11px] text-white/90 font-medium mt-0.5 truncate">{{ $specialty }}</p>

            <!-- Live Availability Pill -->
            <div class="mt-2 flex items-center gap-2">
                <div class="inline-flex items-center gap-1.5 bg-emerald-500/25 border border-emerald-300/30 px-2.5 py-0.5 rounded-full text-[10px] font-bold text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>متاح للحجز الفوري اليوم</span>
                </div>
            </div>
        </div>
    </div>
</section>
