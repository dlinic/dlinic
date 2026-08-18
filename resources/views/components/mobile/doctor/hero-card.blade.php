@props([
    'name' => 'د. أحمد',
    'specialty' => 'استشاري أمراض القلب والأوعية الدموية والقسطرة',
    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?q=80&w=400&auto=format&fit=crop',
    'badges' => [
        ['title' => 'البورد الأمريكي', 'icon' => 'verified', 'color' => 'text-emerald-200'],
        ['title' => 'زمالة طب القلب', 'icon' => 'school', 'color' => 'text-sky-200'],
    ],
    'isAvailableToday' => true,
])

{{--
    ==============================================================================
    🌟 Doctor Hero Spotlight Card Component
    Signature gradient hero card with avatar, verified badge, rating, & accolades.
    ==============================================================================
--}}
<section class="clinic-patient-gradient text-white rounded-3xl p-5 sm:p-6 relative overflow-hidden shadow-[0_15px_35px_-10px_rgba(13,148,136,0.35)] border border-white/25 flex flex-col items-center text-center space-y-4">
    <!-- Soft Background Ambient Glows -->
    <div class="absolute -top-12 -right-12 w-48 h-48 bg-clinic-accent/20 rounded-full blur-2xl pointer-events-none"></div>
    <div class="absolute -bottom-12 -left-12 w-40 h-40 bg-clinic-primary/20 rounded-full blur-2xl pointer-events-none"></div>

    <div class="relative z-10 flex flex-col items-center w-full space-y-3.5">

        <!-- Doctor Portrait Capsule with Glow & Border -->
        <div class="relative">
            <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-full p-1 bg-white/20 border-2 border-white/40 shadow-xl overflow-hidden shrink-0">
                <img
                    src="{{ $avatar }}"
                    alt="{{ $name }}"
                    class="w-full h-full object-cover rounded-full"
                    onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=Dr+Ahmed&background=0D9488&color=fff&size=200&bold=true';"
                />
            </div>
            <div class="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-2 bg-emerald-500 text-white p-1 rounded-full border-2 border-white shadow-xs flex items-center justify-center">
                <span class="material-symbols-outlined text-[14px] fill" aria-hidden="true">verified</span>
            </div>
        </div>

        <!-- Doctor Name & Title -->
        <div class="pt-1">
            <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">{{ $name }}</h1>
            <p class="text-xs sm:text-sm text-white/90 font-bold mt-0.5">{{ $specialty }}</p>
        </div>

        <!-- Accreditation Badges Grid -->
        @if (!empty($badges))
            <div class="grid grid-cols-2 gap-2.5 w-full pt-1">
                @foreach ($badges as $badge)
                    <div class="bg-white/10 hover:bg-white/15 transition-colors rounded-2xl p-2.5 border border-white/15 text-center flex items-center justify-center gap-2 shadow-2xs">
                        <span class="material-symbols-outlined text-[18px] {{ $badge['color'] ?? 'text-white' }}">{{ $badge['icon'] ?? 'verified' }}</span>
                        <span class="text-xs font-bold text-white whitespace-nowrap">{{ $badge['title'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Availability Footer -->
        @if ($isAvailableToday)
            <div class="pt-2 flex items-center justify-center gap-1.5 text-[11px] text-white/95 font-bold border-t border-white/15 w-full">
                <span class="w-2 h-2 rounded-full bg-clinic-success shadow-xs shrink-0 animate-pulse"></span>
                <span>متواجد بالعيادة اليوم للحجوزات والاستشارات</span>
            </div>
        @endif
    </div>
</section>
