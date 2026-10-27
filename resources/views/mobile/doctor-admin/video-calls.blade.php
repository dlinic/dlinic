<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>استشارات الفيديو الطبية (Telehealth) | لوحة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" data-api-endpoint="/api/v1/video-calls">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="مكالمات الفيديو الطبية" subtitle="مواعيد اليوم ومناظرة الحالات أونلاين" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Telehealth Container -->
        <div class="p-4 space-y-4 pb-32 text-right">

            <!-- 1. كارت حالة الاستعداد لغرفة الكشف المرئي (Mesh Gradient Section 2 Style) -->
            <div class="mesh-gradient text-white rounded-3xl p-5 shadow-lg border border-white/15 space-y-3.5 relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>
                <div class="relative z-10 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <h3 class="text-xs font-black">غرفة الاستشارات المرئية جاهزة ومؤمنة</h3>
                        </div>
                        <span class="text-[9px] font-mono font-bold bg-white/15 px-2.5 py-0.5 rounded-full border border-white/20">
                            تشفير طبي WebRTC
                        </span>
                    </div>

                    <p class="text-[10px] text-white/90 font-medium leading-relaxed">
                        يتم الربط التلقائي بالصوت والصورة عالي الدقة مع {{ !empty($data['is_pediatric']) ? 'أولياء الأمور' : 'المرضى والمراجعين' }} عند حلول موعد الاستشارة.
                    </p>

                    <div class="pt-2 border-t border-white/15 flex items-center justify-between text-[10px] text-white/95">
                        <span class="flex items-center gap-1.5 font-bold">
                            <span class="material-symbols-outlined text-[16px] text-emerald-300">videocam</span>
                            <span>الكاميرا والميكروفون: جاهزون للاتصال</span>
                        </span>
                        <a href="{{ route('mobile.telehealth.pre-call-check') }}" class="bg-white/20 hover:bg-white/30 text-white text-[11px] font-bold px-3 py-1 rounded-xl transition-colors border border-white/25">
                            فحص المعدات
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. قائمة مواعيد الفيديو المؤكدة اليوم -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <h4 class="text-xs font-black text-clinic-text">مكالمات اليوم المؤكدة</h4>
                        <span class="w-5 h-5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-mono font-bold flex items-center justify-center">
                            {{ count($data['calls']) }}
                        </span>
                    </div>

                    <span class="text-[10px] text-clinic-primary font-bold">2 مريض بانتظار الاتصال</span>
                </div>

                <div class="space-y-3">
                    @foreach ($data['calls'] as $call)
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all">
                            <!-- رأس المكالمة -->
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="space-y-0.5 flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h5 class="text-xs font-black text-clinic-text truncate">{{ $call['patient_name'] }}</h5>
                                        <span class="text-[9px] font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-0.2 rounded-md">
                                            {{ $call['patient_age'] }}
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-bold">{{ $call['reason'] }}</p>
                                </div>

                                <span class="text-[9px] font-black px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                                    {{ $call['status_label'] }}
                                </span>
                            </div>

                            <!-- وقت المكالمة ومدتها -->
                            <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 flex items-center justify-between text-[10px]">
                                <div class="flex items-center gap-1.5 text-clinic-primary font-bold">
                                    <span class="material-symbols-outlined text-[15px]">schedule</span>
                                    <span>الموعد: <strong class="font-mono text-clinic-text font-black">{{ $call['time'] }}</strong></span>
                                </div>

                                <span class="text-clinic-muted font-mono">المدة: {{ $call['duration'] }}</span>
                            </div>

                            <!-- أزرار الإجراءات ودخول الكشف -->
                            <div class="pt-1 flex items-center gap-2">
                                <a href="{{ $call['call_url'] }}" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black py-2.5 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5">
                                    <span class="material-symbols-outlined text-[18px]">video_call</span>
                                    <span>دخول الكشف وبدء الاتصال المرئي</span>
                                </a>

                                <a href="https://wa.me/2{{ $call['phone'] }}?text={{ urlencode('السلام عليكم، معكم ' . ($data['doctor_name'] ?? 'طبيب العيادة') . '. جاهزون لبدء استشارة الفيديو الطبية.') }}" target="_blank" class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center justify-center hover:bg-emerald-500/20 transition-colors" title="تذكير المريض بالواتساب">
                                    <span class="material-symbols-outlined text-[18px]">chat</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 3. زر العودة السريعة للوحة التحكم -->
            <div class="pt-2">
                <a href="{{ route('mobile.doctor-admin.dashboard') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold py-3 rounded-2xl hover:bg-clinic-primary/10 flex items-center justify-center gap-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    <span>العودة للوحة تحكم العيادة</span>
                </a>
            </div>

        </div>
    </div>
</x-mobile.layout>