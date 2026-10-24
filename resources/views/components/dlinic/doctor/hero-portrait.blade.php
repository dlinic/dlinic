@props([
    'name' => 'د. سارة أحمد حسن',
    'avatar' => '/images/doctors/dr_sara_portrait.png',
    'backUrl' => '/mobile/home',
])

<div class="relative w-full bg-clinic-primary-soft overflow-hidden">
    <!-- Floating Header Actions -->
    <div class="absolute top-0 inset-x-0 z-30 flex items-center justify-between p-4 pt-5">
        <!-- Back Button (Points right in RTL) -->
        <a href="{{ $backUrl }}" 
           class="w-10 h-10 rounded-full bg-clinic-card/90 backdrop-blur-md shadow-xs border border-clinic-border flex items-center justify-center text-clinic-text hover:text-clinic-primary hover:bg-clinic-card active:scale-95 transition-all">
            <span class="material-symbols-outlined text-[20px] rtl:rotate-180">arrow_back</span>
        </a>

        <!-- Top Actions: Favorite & Share -->
        <div class="flex items-center gap-2">
            <button type="button" 
                    id="doctor-favorite-btn"
                    onclick="this.classList.toggle('text-rose-500'); this.querySelector('.material-symbols-outlined').classList.toggle('fill');"
                    class="w-10 h-10 rounded-full bg-clinic-card/90 backdrop-blur-md shadow-xs border border-clinic-border flex items-center justify-center text-clinic-text hover:text-rose-500 active:scale-95 transition-all">
                <span class="material-symbols-outlined text-[20px]">favorite</span>
            </button>

            <button type="button"
                    onclick="if (navigator.share) { navigator.share({ title: 'عيادة {{ $name }}', url: window.location.href }); } else { alert('تم نسخ رابط بروفايل الطبيب بنجاح'); }"
                    class="w-10 h-10 rounded-full bg-clinic-card/90 backdrop-blur-md shadow-xs border border-clinic-border flex items-center justify-center text-clinic-text hover:text-clinic-primary active:scale-95 transition-all">
                <span class="material-symbols-outlined text-[20px]">share</span>
            </button>
        </div>
    </div>

    <!-- Doctor Image Showcase (Smooth Top-Center Fit) -->
    <div class="relative w-full h-[280px] flex items-end justify-center overflow-hidden bg-gradient-to-b from-clinic-primary-soft/60 to-clinic-primary-soft">
        <img src="{{ $avatar }}" 
             alt="{{ $name }}" 
             class="w-full h-full object-cover object-top" />

        <!-- Soft Live Indicator Badge -->
        <div class="absolute bottom-7 start-4 z-20">
            <div class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-card/95 text-clinic-success text-[11px] font-bold shadow-xs border border-clinic-border backdrop-blur-md">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>متواجد بالعيادة</span>
            </div>
        </div>
    </div>
</div>
