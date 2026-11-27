<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ __('mobile.store.wishlist.title', ['clinic' => $clinicName]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            :title="__('mobile.store.wishlist.header')" 
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-start">
            
            <!-- قائمة الرغبات المحفوظة -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">{{ __('mobile.store.wishlist.saved_products_title') }}</h5>

                @if (empty($data['wishlist']))
                    <p class="bg-clinic-card rounded-2xl p-4 text-xs text-clinic-muted border border-clinic-border">{{ __('mobile.store.wishlist.empty_wishlist') }}</p>
                @else
                <div class="space-y-2">
                    @foreach ($data['wishlist'] as $item)
                        <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-14 h-14 rounded-2xl object-contain bg-slate-100 dark:bg-slate-800 p-1 shrink-0 border border-clinic-border" />
                            
                            <div class="flex-1 min-w-0">
                                <h6 class="text-xs font-black text-clinic-text truncate">{{ $item['name'] }}</h6>
                                <span class="text-xs font-mono font-black text-clinic-primary block mt-0.5">{{ $item['price'] }}</span>
                            </div>

                            <a href="{{ route('mobile.store.product-details', ['id' => $item['id'], 'clinic_id' => $clinic?->id]) }}" class="w-8 h-8 rounded-xl bg-clinic-primary text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[16px]">visibility</span>
                            </a>
                        </div>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- تقييماتي السابقة للمنتجات -->
            <div class="space-y-2.5 pt-2">
                <h5 class="text-xs font-black text-clinic-text px-1">{{ __('mobile.store.wishlist.my_reviews_title') }}</h5>

                @if (empty($data['my_reviews']))
                    <p class="bg-clinic-card rounded-2xl p-4 text-xs text-clinic-muted border border-clinic-border">{{ __('mobile.store.wishlist.empty_reviews') }}</p>
                @else
                <div class="space-y-2">
                    @foreach ($data['my_reviews'] as $rev)
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <h6 class="font-black text-clinic-text">{{ $rev['product_name'] }}</h6>
                                <div class="flex items-center gap-0.5 text-amber-500">
                                    @for ($i = 0; $i < $rev['rating']; $i++)
                                        <span class="material-symbols-outlined text-[14px] fill">star</span>
                                    @endfor
                                </div>
                            </div>

                            <p class="text-[11px] text-clinic-muted leading-relaxed font-medium bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/40">
                                "{{ $rev['comment'] }}"
                            </p>

                            <span class="text-[9px] text-clinic-muted font-mono block">{{ $rev['date'] }}</span>
                        </div>
                    @endforeach
                </div>
                @endif
            </div>

        </div>
    </div>
</x-mobile.layout>
