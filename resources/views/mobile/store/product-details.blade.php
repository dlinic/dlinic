<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تفاصيل المنتج - {{ $clinicName }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            title="تفاصيل المنتج" 
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- صورة المنتج الكبيرة -->
            <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border shadow-xs flex items-center justify-center relative">
                <img src="{{ $data['image'] }}" alt="{{ $data['name'] }}" class="h-48 object-contain" />
                <span class="absolute top-3 right-3 bg-clinic-primary-soft text-clinic-primary text-[10px] font-black px-2.5 py-1 rounded-full border border-clinic-primary/20">
                    {{ $data['category'] }}
                </span>
            </div>

            <!-- تفاصيل الاسم والسعر -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-base font-black text-clinic-primary font-mono">{{ $data['price'] }}</span>
                    <div class="flex items-center gap-1 text-amber-500 text-xs font-black">
                        <span class="material-symbols-outlined text-[16px] fill">star</span>
                        <span>{{ $data['rating'] }}</span>
                        <span class="text-[10px] text-clinic-muted font-normal">({{ $data['reviews_count'] }} تقييم)</span>
                    </div>
                </div>

                <h2 class="text-sm font-black text-clinic-text leading-snug">{{ $data['name'] }}</h2>
            </div>

            <!-- توصية الطبيب الخاصة -->
            <div class="bg-clinic-primary-soft border border-clinic-primary/30 rounded-2xl p-3.5 space-y-1 text-xs">
                <div class="flex items-center gap-1.5 text-clinic-primary font-black">
                    <span class="material-symbols-outlined text-[16px]">verified</span>
                    <span>توصية {{ $doctorName }}:</span>
                </div>
                <p class="text-[11px] text-clinic-text leading-relaxed font-medium">
                    {{ $data['doctor_recommendation'] }}
                </p>
            </div>

            <!-- المواصفات والمميزات -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <h5 class="text-xs font-black text-clinic-text">أبرز المواصفات:</h5>
                <ul class="space-y-1.5 text-[11px] text-clinic-muted font-medium">
                    @foreach ($data['features'] as $feat)
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[14px] text-emerald-500 shrink-0">check_circle</span>
                            <span>{{ $feat }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- زر إضافة للسلة والشراء -->
            <div class="pt-2 flex items-center gap-2">
                <a href="{{ route('mobile.store.cart', array_filter(['clinic_id' => $clinic?->id])) }}" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">shopping_cart</span>
                    <span>إضافة إلى سلة المشتريات وإتمام الطلب</span>
                </a>
                <a href="{{ route('mobile.store.wishlist-reviews', array_filter(['clinic_id' => $clinic?->id])) }}" class="w-12 h-12 rounded-2xl bg-clinic-card hover:bg-rose-50 dark:hover:bg-rose-950/20 text-rose-500 border border-clinic-border flex items-center justify-center transition-all active:scale-95 shadow-2xs" title="حفظ بالمفضلة">
                    <span class="material-symbols-outlined text-[20px] fill">favorite</span>
                </a>
            </div>

        </div>
    </div>
</x-mobile.layout>
