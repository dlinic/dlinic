<x-mobile.layout :activeTab="'home'">
    <x-slot:title>لوحة تحكم الطبيب الرئيسية (Doctor Hub)</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <a href="/mobile/home" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
                <div class="text-right">
                    <h1 class="text-sm font-black text-clinic-text">لوحة إدارة الطبيب</h1>
                    <p class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        <span>{{ $data['clinic_status'] }}</span>
                    </p>
                </div>
            </div>

            <a href="{{ route('mobile.doctor-admin.features-toggle') }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">tune</span>
            </a>
        </header>

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- شبكة المؤشرات الحيوية (KPIs) -->
            <div class="grid grid-cols-2 gap-2.5">
                @foreach ($data['kpis'] as $kpi)
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[16px]">{{ $kpi['icon'] }}</span>
                            </div>
                            <span class="text-[9px] font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md">{{ $kpi['trend'] }}</span>
                        </div>

                        <div>
                            <span class="text-lg font-black text-clinic-text font-mono block">{{ $kpi['value'] }} <small class="text-[10px] font-bold text-clinic-muted font-cairo">{{ $kpi['unit'] }}</small></span>
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ $kpi['label'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- إجراءات سريعة (Quick Actions) -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">إجراءات إكلينيكية سريعة</h5>

                <div class="grid grid-cols-2 gap-2">
                    @foreach ($data['quick_actions'] as $action)
                        <a href="{{ $action['url'] }}" class="{{ $action['color'] }} p-3.5 rounded-2xl shadow-xs flex items-center gap-2.5 transition-transform active:scale-98">
                            <span class="material-symbols-outlined text-[20px]">{{ $action['icon'] }}</span>
                            <span class="text-xs font-black leading-tight">{{ $action['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- روابط إدارة أقسام العيادة -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">أدوات وإعدادات العيادة</h5>

                <div class="bg-clinic-card rounded-3xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs overflow-hidden">
                    <a href="{{ route('mobile.doctor-admin.clinic-profile') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">local_hospital</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">الملف الشخصي للعيادة (Clinic Profile)</span>
                                <span class="text-[9px] text-clinic-muted block">الهوية، حالة الاشتراك والميزات</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.staff') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">group</span>
                            <span class="text-xs font-bold text-clinic-text">إدارة الطاقم والمساعدين</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.schedules') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">schedule</span>
                            <span class="text-xs font-bold text-clinic-text">مواعيد العمل والفروع</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.medicines-bank') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">vaccines</span>
                            <span class="text-xs font-bold text-clinic-text">بنك الأدوية والجرعات</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.branding') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">palette</span>
                            <span class="text-xs font-bold text-clinic-text">تخصيص هوية العيادة والشعار</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
