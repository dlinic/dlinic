/**
 * 💬 LiveChatScreen Component for Storybook
 * شاشة المحادثة المباشرة مع العيادة المعتمدة من مواصفات Stitch (Screen 4)
 */
export const createLiveChatScreen = ({
    clinicName = 'سكرتارية عيادة د. أحمد',
    responseTime = 'متصل الآن • متوسط الرد 5 دقائق',
    contextNotice = 'محادثة خاصة بموعدك يوم الخميس 19 أكتوبر - فرع المعادي',
    doctorAvatar = 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80'
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-clinic-text font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Top Chat App Bar (Stitch Spec) -->
        <header class="bg-clinic-card border-b border-clinic-border px-3.5 py-2.5 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-2.5">
                <button type="button" data-nav-back class="w-8 h-8 rounded-lg bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
                
                <!-- صورة العيادة مع نقطة الأونلاين الخضراء -->
                <div class="relative">
                    <img src="${doctorAvatar}" alt="Clinic Staff" class="w-10 h-10 rounded-full object-cover border border-clinic-primary/20" />
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card"></span>
                </div>

                <div class="text-right">
                    <h2 class="text-xs font-bold text-clinic-text leading-tight">${clinicName}</h2>
                    <span class="text-[10px] text-clinic-success font-medium">${responseTime}</span>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <a href="tel:01012345678" class="w-8 h-8 rounded-lg bg-clinic-bg-subtle text-clinic-primary flex items-center justify-center border border-clinic-border">
                    <span class="material-symbols-outlined text-[18px]">call</span>
                </a>
                <button type="button" data-nav="video_waiting_room" class="w-8 h-8 rounded-lg bg-clinic-bg-subtle text-clinic-primary flex items-center justify-center border border-clinic-border cursor-pointer hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">videocam</span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Pinned Context Banner (Stitch Spec) -->
        <div class="bg-clinic-primary-light/70 border-b border-clinic-primary/20 px-3.5 py-2 flex items-center justify-between text-[11px] text-clinic-text flex-shrink-0 z-30">
            <div class="flex items-center gap-1.5 truncate">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary flex-shrink-0">event_note</span>
                <span class="truncate font-medium">${contextNotice}</span>
            </div>
            <button type="button" class="text-clinic-muted hover:text-clinic-text flex-shrink-0 mr-2">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- 🔹 4. Chat Messages Stream -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 text-xs pb-4">
            
            <!-- فاصل اليوم -->
            <div class="flex justify-center my-1">
                <span class="bg-clinic-card border border-clinic-border text-clinic-muted px-3 py-0.5 rounded-full text-[10px] font-medium shadow-2xs">اليوم</span>
            </div>

            <!-- رسالة السكرتارية (جهة اليمين) -->
            <div class="flex items-end gap-2 max-w-[85%] text-right">
                <div class="bg-clinic-card border border-clinic-border rounded-2xl rounded-tr-xs p-3.5 shadow-xs space-y-1">
                    <p class="text-clinic-text leading-relaxed">
                        أهلاً بك يا أستاذ محمد، كيف يمكننا مساعدتك اليوم بخصوص استشارتك القادمة؟ 👋
                    </p>
                    <span class="text-[9px] text-clinic-muted block text-left">10:15 ص</span>
                </div>
            </div>

            <!-- رسالة المريض (جهة اليسار) -->
            <div class="flex items-end gap-2 max-w-[85%] mr-auto text-right flex-row-reverse">
                <div class="bg-clinic-primary text-white rounded-2xl rounded-tl-xs p-3.5 shadow-md shadow-clinic-primary/20 space-y-1">
                    <p class="leading-relaxed">
                        أهلاً بك، أود التأكيد هل يلزم إحضار رسم القلب الأخير معي للعيادة؟
                    </p>
                    <div class="flex items-center justify-start gap-1 text-[9px] text-white/80">
                        <span>10:16 ص</span>
                        <span class="material-symbols-outlined text-[13px]">done_all</span>
                    </div>
                </div>
            </div>

            <!-- رسالة السكرتارية مع مرفق تقرير -->
            <div class="flex items-end gap-2 max-w-[85%] text-right">
                <div class="bg-clinic-card border border-clinic-border rounded-2xl rounded-tr-xs p-3.5 shadow-xs space-y-2">
                    <p class="text-clinic-text leading-relaxed">
                        نعم يُفضل جداً، ويمكنك أيضاً إرفاق صورة التقرير هنا مباشرة للاطلاع عليه مسبقاً من قِبل الدكتور أحمد.
                    </p>
                    
                    <!-- كارت معاينة المرفق الموصى به -->
                    <div data-nav="reports" class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border flex items-center gap-2.5 cursor-pointer hover:border-clinic-primary/40 transition-all">
                        <div class="w-8 h-8 rounded-lg bg-clinic-primary/10 text-clinic-primary flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-[18px]">description</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-[11px] font-bold text-clinic-text truncate">تقرير رسم قلب ECG.pdf</div>
                            <div class="text-[9px] text-clinic-muted">1.4 MB • جاهز للمعاينة</div>
                        </div>
                    </div>

                    <span class="text-[9px] text-clinic-muted block text-left">10:18 ص</span>
                </div>
            </div>

        </div>

        <!-- 🔹 5. Bottom Floating Message Input Dock (Stitch Spec) -->
        <div class="p-3 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex-shrink-0 z-40">
            <div class="flex items-center gap-2">
                <button type="button" class="w-9 h-9 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors">
                    <span class="material-symbols-outlined text-[19px]">attach_file</span>
                </button>
                
                <button type="button" class="w-9 h-9 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors">
                    <span class="material-symbols-outlined text-[19px]">photo_camera</span>
                </button>

                <div class="flex-1 relative">
                    <input type="text" 
                        placeholder="اكتب استفسارك هنا..." 
                        class="w-full bg-clinic-bg border border-clinic-border rounded-full py-2.5 px-4 text-xs text-clinic-text placeholder:text-clinic-muted/60 focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary">
                </div>

                <button type="button" class="w-10 h-10 rounded-full bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white flex items-center justify-center shadow-md shadow-clinic-primary/25 transition-all">
                    <span class="material-symbols-outlined text-[19px] -rotate-90">send</span>
                </button>
            </div>
        </div>

    </div>
    `;
};
