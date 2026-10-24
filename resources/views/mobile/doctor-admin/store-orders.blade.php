<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إدارة طلبات وشحن المتجر | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="طلبات وتوصيل المتجر" subtitle="متابعة شحن المستلزمات والأجهزة الطبية" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Status Tabs -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-primary text-white shadow-xs cursor-pointer">
                الكل (2)
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                قيد التجهيز (1)
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                خرج للشحن (1)
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                تم التسليم
            </button>
        </div>

        <!-- 🔹 Main Orders List -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-32 text-right">

            <div class="flex items-center justify-between px-1 text-[11px] text-clinic-muted font-bold">
                <span>طلبات اليوم: <strong>{{ count($data['orders']) }}</strong> شحنات</span>
                <span class="text-sky-600 dark:text-sky-400">توصيل سريع لنفس اليوم</span>
            </div>

            <!-- بطاقات الطلبات -->
            <div class="space-y-3">
                @foreach ($data['orders'] as $ord)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all">
                        <!-- رأس الطلب -->
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-2.5 py-0.5 rounded-lg border border-clinic-primary/20">
                                    {{ $ord['id'] }}
                                </span>
                                <span class="text-[9px] text-clinic-muted font-bold">طلب فوري</span>
                            </div>

                            <span class="text-[9px] font-black px-2.5 py-1 rounded-full {{ str_contains($ord['status'], 'شحن') ? 'bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20' }}">
                                {{ $ord['status'] }}
                            </span>
                        </div>

                        <!-- بيانات العميل والعنوان -->
                        <div class="space-y-1 text-xs">
                            <div class="flex items-center justify-between">
                                <h5 class="font-black text-clinic-text">العميل: {{ $ord['customer'] }}</h5>
                                <span class="text-xs font-mono font-black text-clinic-text">{{ $ord['total'] }}</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted font-medium flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary">location_on</span>
                                <span>{{ $ord['address'] }}</span>
                            </p>
                        </div>

                        <!-- محتويات الطلب -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 text-[10px] space-y-1">
                            <span class="text-clinic-muted font-bold block">محتويات الشحنة:</span>
                            <strong class="text-clinic-text font-black block leading-relaxed">{{ $ord['items'] }}</strong>
                        </div>

                        <!-- أزرار الإجراءات والتوصيل -->
                        <div class="pt-1 flex items-center justify-between border-t border-clinic-border/50 text-[10px]">
                            <button type="button" onclick="window.showToast('تم تحديث حالة الشحنة إلى: تم التسليم بنجاح! 📦', 'success')" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10px] font-black px-3.5 py-1.5 rounded-xl transition-all shadow-xs flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px]">local_shipping</span>
                                <span>تحديث حالة الشحنة</span>
                            </button>

                            <button type="button" class="text-clinic-text hover:text-clinic-primary font-bold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">call</span>
                                <span>اتصال بالعميل</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </div>
</x-mobile.layout>