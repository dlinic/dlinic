<x-mobile.layout :activeTab="'video-calls'">
    <x-slot:title>استشارات الفيديو الطبية (Telehealth) | لوحة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" data-api-endpoint="/api/v1/video-calls" dir="rtl">
        <!-- 🔹 Top Header -->
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/doctor-admin/dashboard"
            title="مكالمات الفيديو الطبية"
            subtitle="مواعيد اليوم ومناظرة الحالات أونلاين"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 Main Telehealth Container -->
        <div class="p-4 space-y-4 pb-28 text-right">

            <!-- 🌟 1. كارت غرفة الكشف المرئي (Mesh Gradient Section 2 Flagship Style) -->
            <div class="mesh-gradient text-white rounded-3xl p-4 sm:p-5 shadow-lg border border-white/15 space-y-3 relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

                <div class="relative z-10 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                            <h3 class="text-xs font-black">غرفة الاستشارات المرئية</h3>
                        </div>
                        <span class="text-[9.5px] font-mono font-bold bg-white/15 px-2.5 py-0.5 rounded-full border border-white/20 shrink-0">
                            WebRTC • مشفر طبياً
                        </span>
                    </div>

                    <p class="text-[10.5px] text-white/90 font-medium leading-relaxed">
                        يتم الربط التلقائي بالصوت والصورة عالي الدقة مع {{ !empty($data['is_pediatric']) ? 'أولياء الأمور' : 'المرضى والمراجعين' }} عند حلول موعد الاستشارة.
                    </p>

                    <!-- شريط فحص وتأكيد حالة الأجهزة السريعة -->
                    <div class="pt-2 border-t border-white/15 flex items-center justify-between text-[10.5px] text-white/95 gap-2">
                        <span class="flex items-center gap-1.5 font-bold">
                            <span class="material-symbols-outlined text-[16px] text-emerald-300">videocam</span>
                            <span>الكاميرا والمايك: جاهزون للاتصال</span>
                        </span>
                        <a href="{{ route('mobile.telehealth.pre-call-check') }}" class="bg-white/20 hover:bg-white/30 text-white text-[10.5px] font-bold px-3 py-1.5 rounded-xl transition-all active:scale-95 border border-white/25 flex items-center gap-1 shrink-0 shadow-2xs">
                            <span>فحص المعدات</span>
                            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 🌟 2. قائمة مواعيد الفيديو المؤكدة اليوم -->
            <div class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                        <h4 class="text-xs font-black text-clinic-text">مكالمات اليوم المؤكدة</h4>
                        <span class="w-5 h-5 rounded-full bg-clinic-primary/10 text-clinic-primary text-[10px] font-mono font-bold flex items-center justify-center">
                            {{ count($data['calls']) }}
                        </span>
                    </div>

                    <span class="inline-flex items-center gap-1 text-[10px] text-clinic-primary font-bold bg-clinic-primary/10 px-2 py-0.5 rounded-lg border border-clinic-primary/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary animate-pulse"></span>
                        <span>{{ count($data['calls']) }} مرضى بانتظار الاتصال</span>
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse ($data['calls'] as $index => $call)
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3 hover:border-clinic-primary/40 transition-all text-right">
                            <!-- رأس الكارت: الأفاتار، الاسم الكامل، السن، والحالة -->
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center font-black text-sm shrink-0 shadow-2xs">
                                        <span class="material-symbols-outlined text-[22px]">person</span>
                                    </div>
                                    <div class="min-w-0">
                                        <h5 class="text-xs sm:text-sm font-black text-clinic-text truncate">{{ $call['patient_name'] }}</h5>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[9.5px] font-mono font-bold text-clinic-primary bg-clinic-primary/10 border border-clinic-primary/20 px-1.5 py-0.2 rounded-md shrink-0">
                                                {{ $call['patient_age'] }}
                                            </span>
                                            <p class="text-[10px] text-clinic-muted font-bold truncate">{{ $call['reason'] }}</p>
                                        </div>
                                    </div>
                                </div>

                                <span class="inline-flex items-center gap-1.5 text-[9.5px] font-black px-2.5 py-1 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0 shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>{{ $call['status_label'] }}</span>
                                </span>
                            </div>

                            <!-- تفاصيل التوقيت والمدة المحددة -->
                            <div class="bg-clinic-bg-subtle/80 rounded-2xl p-2.5 px-3 border border-clinic-border/50 flex items-center justify-between text-xs">
                                <div class="flex items-center gap-1.5 text-clinic-primary font-bold">
                                    <span class="material-symbols-outlined text-[15px]">schedule</span>
                                    <span>الموعد: <strong class="font-mono text-clinic-text font-black">{{ $call['time'] }}</strong></span>
                                    <span class="text-[9.5px] text-clinic-muted font-normal">({{ $index === 0 ? 'الموعد القادم' : 'لاحقاً' }})</span>
                                </div>

                                <div class="flex items-center gap-1 text-[10.5px] text-clinic-muted font-mono font-bold">
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary">timelapse</span>
                                    <span>{{ $call['duration'] }}</span>
                                </div>
                            </div>

                            <!-- أزرار الإجراء السريع: زر الجريديانت الرئيسي المعتمد + زر واتساب السريع -->
                            <div class="pt-0.5 flex items-center gap-2">
                                <a href="{{ $call['call_url'] }}" class="flex-1 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                                    <span class="material-symbols-outlined text-[19px]">videocam</span>
                                    <span>دخول الكشف وبدء الاتصال المرئي</span>
                                </a>

                                <a href="https://wa.me/2{{ $call['phone'] }}?text={{ urlencode('السلام عليكم، معكم ' . ($data['doctor_name'] ?? 'طبيب العيادة') . '. جاهزون لبدء استشارة الفيديو الطبية.') }}" target="_blank" class="w-11 h-11 rounded-2xl bg-emerald-500/10 hover:bg-emerald-500 text-emerald-600 hover:text-white border border-emerald-500/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0 cursor-pointer" title="تذكير المريض بالواتساب">
                                    <span class="material-symbols-outlined text-[19px]">chat</span>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="bg-clinic-card rounded-3xl p-8 border border-clinic-border text-center space-y-3">
                            <span class="w-14 h-14 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                                <span class="material-symbols-outlined text-[28px]">videocam_off</span>
                            </span>
                            <div class="space-y-1">
                                <h5 class="text-xs font-black text-clinic-text">لا توجد مكالمات فيديو مجدولة لليوم</h5>
                                <p class="text-[10px] text-clinic-muted">سيتم إشعارك فور قيام أي مريض بحجز موعد استشارة أونلاين</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
