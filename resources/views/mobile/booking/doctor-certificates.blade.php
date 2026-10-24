<x-mobile.layout :activeTab="'home'" :hideBottomNav="false">
    <x-slot:title>الاعتمادات والخبرات الطبية - {{ $data['doctor_name'] ?? 'د. سارة أحمد حسن' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard In-App Header with Back Action -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/doctor-profile" 
            title="الاعتمادات والخبرات" 
            subtitle="السيرة الذاتية والدرجات العلمية" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 2. Scrollable Content Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-5 pb-32 text-right">
            
            <!-- 🌟 Grand Doctor Identity Hero Card (Mesh Gradient + ECG Pulse Pattern) -->
            <div class="mesh-gradient rounded-3xl p-5 text-white relative overflow-hidden shadow-lg border border-white/20 space-y-4">
                <!-- Subtle ECG background line -->
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

                <div class="relative z-10 flex items-center justify-between gap-3.5">
                    <!-- Right: Doctor Avatar with Glowing Border -->
                    <div class="relative shrink-0">
                        <div class="w-18 h-18 rounded-2xl overflow-hidden p-1 bg-white/20 backdrop-blur-md border border-white/30 shadow-md">
                            <img src="{{ $data['avatar'] ?? 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80' }}" 
                                 alt="{{ $data['doctor_name'] }}" 
                                 class="w-full h-full object-cover rounded-xl bg-slate-900" />
                        </div>
                        <div class="absolute -bottom-1 -left-1 w-6 h-6 rounded-full bg-white dark:bg-slate-900 shadow-xs flex items-center justify-center" title="استشاري موثق">
                            <span class="material-symbols-outlined text-[16px] text-clinic-primary fill">verified</span>
                        </div>
                    </div>

                    <!-- Middle: Doctor Bio Meta -->
                    <div class="flex-1 min-w-0 space-y-1 text-right">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>استشاري أول معتمد • قصر العيني</span>
                        </div>
                        <h2 class="text-base font-black text-white tracking-tight truncate">
                            {{ $data['doctor_name'] ?? 'د. سارة أحمد حسن' }}
                        </h2>
                        <p class="text-[11px] text-white/80 font-medium leading-tight line-clamp-2">
                            {{ $data['doctor_title'] ?? 'استشاري أول طب الأطفال وحديثي الولادة' }}
                        </p>
                    </div>
                </div>

                <!-- Doctor Trust Micro Badges inside Hero -->
                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center">
                    @foreach ($data['stats'] as $stat)
                        <div class="bg-white/10 backdrop-blur-xs rounded-xl py-2 px-1 border border-white/15">
                            <span class="text-sm font-black text-white font-mono tracking-tight block">
                                {{ $stat['value'] }}
                            </span>
                            <span class="text-[9px] text-white/80 font-bold block truncate mt-0.5">
                                {{ $stat['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 Professional Degrees & Fellowships Timeline (المسيرة الأكاديمية والزمالات) -->
            <div class="space-y-3 pt-1">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">school</span>
                        <span>المسيرة الأكاديمية والزمالات الدولية</span>
                    </h3>
                    <span class="text-[10px] font-bold text-clinic-muted font-mono bg-clinic-bg-subtle px-2 py-0.5 rounded-full border border-clinic-border">
                        4 مؤهلات
                    </span>
                </div>

                <!-- Modern Timeline Card Container -->
                <div class="space-y-3">
                    @foreach ($data['degrees'] as $index => $degree)
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-4 shadow-xs relative overflow-hidden transition-all hover:border-clinic-primary/40 hover:shadow-sm group">
                            
                            <!-- Subtle Color Pill Accent on the Right Edge -->
                            <div class="absolute top-0 right-0 bottom-0 w-1.5 {{ str_contains($degree['color'], 'sky') ? 'bg-sky-500' : (str_contains($degree['color'], 'amber') ? 'bg-amber-500' : (str_contains($degree['color'], 'emerald') ? 'bg-emerald-500' : 'bg-rose-500')) }}"></div>

                            <div class="flex items-start justify-between gap-3 pr-1">
                                <!-- Styled Degree Icon Box -->
                                <div class="w-12 h-12 rounded-2xl {{ $degree['color'] ?? 'bg-sky-500/10 text-sky-600' }} flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
                                    <span class="material-symbols-outlined text-[24px] {{ ($degree['icon'] ?? '') === 'cardiology' ? 'text-rose-500 fill' : '' }}">
                                        {{ $degree['icon'] ?? 'school' }}
                                    </span>
                                </div>

                                <!-- Degree Title & Institution Details -->
                                <div class="flex-1 min-w-0 text-right space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="text-xs font-black text-clinic-text leading-snug group-hover:text-clinic-primary transition-colors">
                                            {{ $degree['title'] }}
                                        </h4>
                                        <!-- Year Capsule Badge -->
                                        <span class="text-[10px] font-black text-clinic-primary font-mono bg-clinic-primary-light dark:bg-clinic-primary/15 px-2.5 py-0.5 rounded-full border border-clinic-primary/20 shrink-0">
                                            {{ $degree['year'] }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-clinic-muted font-medium flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px] text-clinic-muted/70 shrink-0">account_balance</span>
                                        <span class="truncate">{{ $degree['institution'] }}</span>
                                    </p>
                                </div>
                            </div>

                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 Prestigious Medical Honors & Awards (الأوسمة والجوائز الطبية) -->
            <div class="space-y-3 pt-1">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-amber-500">military_tech</span>
                        <span>الجوائز والتكريمات الشرفية</span>
                    </h3>
                    <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400 bg-amber-500/10 px-2.5 py-0.5 rounded-full border border-amber-500/20">
                        معتمدة رسميّاً
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3">
                    @foreach ($data['awards'] as $award)
                        <div class="bg-gradient-to-r from-amber-500/[0.07] via-clinic-card to-clinic-card rounded-2xl border border-amber-500/25 p-3.5 shadow-2xs flex items-center justify-between gap-3 hover:border-amber-500/50 transition-all">
                            
                            <!-- Golden Trophy Icon Box -->
                            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-amber-500 to-amber-400 text-white flex items-center justify-center shrink-0 shadow-xs shadow-amber-500/20">
                                <span class="material-symbols-outlined text-[22px]">military_tech</span>
                            </div>

                            <!-- Award Meta -->
                            <div class="flex-1 min-w-0 text-right space-y-0.5">
                                <h4 class="text-xs font-black text-clinic-text truncate">
                                    {{ $award['title'] }}
                                </h4>
                                <p class="text-[10px] text-clinic-muted font-bold flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px] text-amber-500">verified</span>
                                    <span class="truncate">{{ $award['giver'] }}</span>
                                </p>
                            </div>

                            <!-- Year Pill -->
                            <span class="text-[10px] font-black text-amber-700 dark:text-amber-300 font-mono bg-amber-500/15 px-2.5 py-1 rounded-lg border border-amber-500/20 shrink-0">
                                {{ $award['year'] }}
                            </span>

                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 Direct Consultation Booking Banner (حجز استشارة مباشرة) -->
            <div class="bg-clinic-primary/[0.04] border border-clinic-primary/20 rounded-2xl p-4 flex items-center justify-between gap-3 shadow-2xs">
                <div class="space-y-1 text-right">
                    <h4 class="text-xs font-black text-clinic-text">هل ترغب في حجز كشف مع الطبيب؟</h4>
                    <p class="text-[10px] text-clinic-muted font-medium">مواعيد اليوم والأسبوع متاحة في الفروع الرئيسية</p>
                </div>
                <a href="/mobile/booking" 
                   class="py-2 px-3.5 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white text-xs font-black rounded-xl shadow-sm shadow-clinic-primary/20 flex items-center gap-1 transition-all shrink-0">
                    <span>احجز الآن</span>
                    <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                </a>
            </div>

        </div>
    </div>
</x-mobile.layout>
