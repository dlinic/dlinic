<section class="relative overflow-hidden rounded-[24px] bg-gradient-to-l from-[#00A6B5] via-[#0875D1] to-[#0759A8] p-4 text-white shadow-md shadow-cyan-900/10 transition-all select-none group">
    
    <!-- Background Glow and Ambient Blur -->
    <div class="absolute -top-10 -right-10 w-36 h-36 bg-white/15 rounded-full blur-xl pointer-events-none"></div>

    <div class="relative z-10 flex items-center justify-between gap-3">
        <!-- Right side (RTL start): Typography & Action Button -->
        <div class="space-y-2 flex-1 min-w-0 pr-1">
            <div>
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-[9px] font-bold text-white/95 border border-white/20">
                    كشف مرئي مباشر
                </span>
                <h3 class="text-base sm:text-lg font-black text-white tracking-tight leading-tight mt-1">
                    استشارة أونلاين
                </h3>
                <p class="text-xs text-white/90 font-medium mt-0.5">
                    في أي وقت، ومن أي مكان
                </p>
            </div>

            <!-- Arrow Action Button Matching Mockup -->
            <a href="/mobile/telehealth/video-call" 
               aria-label="بدء الاستشارة أونلاين"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white text-[#0759A8] hover:bg-slate-50 text-xs font-black shadow-sm transition-all active:scale-95 group-hover:shadow-md">
                <span>احجز الآن</span>
                <span class="material-symbols-outlined text-[14px]">arrow_back</span>
            </a>
        </div>

        <!-- Left side (RTL end): Mini Phone Mockup with Doctor on Video Screen -->
        <div class="relative shrink-0 w-24 h-28 flex items-center justify-center">
            <div class="w-20 h-26 bg-slate-900 rounded-2xl border-2 border-white/80 shadow-xl overflow-hidden relative flex flex-col items-center justify-center rotate-2 group-hover:rotate-0 transition-transform">
                <img src="/images/dlinic/doctor_clean_portrait.png" alt="Doctor on Call" class="w-full h-full object-cover" />
                
                <!-- Live Call Green Dot Badge -->
                <div class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded-md bg-emerald-500 text-white text-[7px] font-bold flex items-center gap-0.5 shadow-xs">
                    <span class="w-1 h-1 rounded-full bg-white animate-ping"></span>
                    <span>مباشر</span>
                </div>

                <!-- Call Control Bar Mockup -->
                <div class="absolute bottom-1.5 inset-x-2 flex items-center justify-around py-0.5 px-1 bg-black/60 backdrop-blur-xs rounded-full">
                    <span class="material-symbols-outlined text-[9px] text-white">mic</span>
                    <span class="material-symbols-outlined text-[9px] text-rose-400">call_end</span>
                </div>
            </div>
        </div>
    </div>

</section>
