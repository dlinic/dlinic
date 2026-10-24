<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إدارة منتجات ومخزون المتجر | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="منتجات ومخزون المتجر" subtitle="إدارة الأجهزة الطبية والمستلزمات والمخزون" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Category Filters -->
        <div class="px-4 pt-3 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-primary text-white shadow-xs cursor-pointer">
                الكل (18)
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                أجهزة تنفسية
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                فيتامينات ومكملات
            </button>
            <button type="button" class="text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 cursor-pointer">
                رعاية هضمية
            </button>
        </div>

        <!-- 🔹 Main Products List -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-32 text-right">

            <!-- شريط تنبيه المخزون -->
            <div class="flex items-center justify-between px-1 text-[11px] text-clinic-muted font-bold">
                <span>إجمالي المنتجات: <strong>{{ count($data['products']) }}</strong> أصناف</span>
                <span class="text-amber-600 dark:text-amber-400">1 صنف بحاجة لتجديد المخزون</span>
            </div>

            <!-- بطاقات المنتجات -->
            <div class="space-y-3">
                @foreach ($data['products'] as $prod)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                    <span class="material-symbols-outlined text-[24px]">shopping_bag</span>
                                </div>
                                <div class="space-y-0.5 flex-1 min-w-0">
                                    <h4 class="text-xs font-black text-clinic-text leading-tight">{{ $prod['name'] }}</h4>
                                    <span class="text-[9px] text-clinic-muted font-bold block">{{ $prod['category'] }}</span>
                                </div>
                            </div>

                            <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl shrink-0">
                                {{ $prod['price'] }}
                            </span>
                        </div>

                        <!-- شريط حالة المخزون والمبيعات -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 flex items-center justify-between text-[10px]">
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[14px] text-clinic-muted">inventory_2</span>
                                <span>المخزون المتوفر:</span>
                                <strong class="font-mono text-xs {{ $prod['stock'] <= 10 ? 'text-rose-600 dark:text-rose-400 font-black' : 'text-clinic-text font-black' }}">
                                    {{ $prod['stock'] }} قطعة
                                    @if($prod['stock'] <= 10)
                                        <small class="text-[8px] bg-rose-500/15 text-rose-600 px-1.5 py-0.2 rounded-md font-cairo">مخزون منخفض</small>
                                    @endif
                                </strong>
                            </div>

                            <span class="text-clinic-muted font-mono">المبيعات: <strong class="text-emerald-600 dark:text-emerald-400 font-black">{{ $prod['sales'] }}</strong></span>
                        </div>

                        <!-- أزرار الإجراءات السريعة -->
                        <div class="pt-1 flex items-center justify-between border-t border-clinic-border/50 text-[10px]">
                            <button type="button" class="text-clinic-primary font-bold hover:underline flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">edit</span>
                                <span>تعديل السعر والمخزون</span>
                            </button>

                            <div class="flex items-center gap-2">
                                <span class="text-emerald-600 dark:text-emerald-400 font-bold">معروض بالمتجر</span>
                                <span>•</span>
                                <button type="button" class="text-rose-500 font-medium hover:underline">إخفاء</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- زر إضافة منتج جديد -->
            <div class="pt-2">
                <button type="button" onclick="window.showToast('فتح نموذج إضافة منتج طبي جديد للمتجر 🛍️', 'info')" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>إضافة منتج طبي جديد للمتجر</span>
                </button>
            </div>

        </div>
    </div>
</x-mobile.layout>