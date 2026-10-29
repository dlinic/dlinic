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
                @if (!empty($data['image']))
                    <img src="{{ $data['image'] }}" alt="{{ $data['name'] }}" class="h-48 object-contain" />
                @else
                    <span class="material-symbols-outlined text-6xl text-clinic-muted">inventory_2</span>
                @endif
                <span class="absolute top-3 right-3 bg-clinic-primary-soft text-clinic-primary text-[10px] font-black px-2.5 py-1 rounded-full border border-clinic-primary/20">
                    {{ $data['category'] }}
                </span>
            </div>

            <!-- تفاصيل الاسم والسعر -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-base font-black text-clinic-primary font-mono">{{ $data['price'] }}</span>
                    @if (!empty($data['rating']))
                    <div class="flex items-center gap-1 text-amber-500 text-xs font-black">
                        <span class="material-symbols-outlined text-[16px] fill">star</span>
                        <span>{{ $data['rating'] }}</span>
                        <span class="text-[10px] text-clinic-muted font-normal">({{ $data['reviews_count'] }} تقييم)</span>
                    </div>
                    @endif
                </div>

                <h2 class="text-sm font-black text-clinic-text leading-snug">{{ $data['name'] }}</h2>
            </div>

            <!-- توصية الطبيب الخاصة -->
            @if (!empty($data['doctor_recommendation']))
            <div class="bg-clinic-primary-soft border border-clinic-primary/30 rounded-2xl p-3.5 space-y-1 text-xs">
                <div class="flex items-center gap-1.5 text-clinic-primary font-black">
                    <span class="material-symbols-outlined text-[16px]">verified</span>
                    <span>توصية {{ $doctorName }}:</span>
                </div>
                <p class="text-[11px] text-clinic-text leading-relaxed font-medium">
                    {{ $data['doctor_recommendation'] }}
                </p>
            </div>
            @endif

            <!-- المواصفات والمميزات -->
            @if (!empty($data['features']))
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
            @endif

            <!-- زر إضافة للسلة والشراء -->
            <form action="{{ route('mobile.store.cart.add') }}" method="POST" class="pt-2 flex items-center gap-2">
                @csrf
                <input type="hidden" name="product_id" value="{{ $data['id'] }}">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                <button type="submit" @disabled(empty($data['in_stock'])) class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                    <span class="material-symbols-outlined text-[18px]">shopping_cart</span>
                    <span>إضافة إلى السلة</span>
                </button>
            </form>

            <form action="{{ route('mobile.store.wishlist.toggle') }}" method="POST" class="pt-1">
                @csrf <input type="hidden" name="product_id" value="{{ $data['id'] }}"><input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                <button type="submit" class="w-full rounded-2xl border border-clinic-border bg-clinic-card py-3 text-xs font-black text-rose-600">
                    <span class="material-symbols-outlined align-middle text-[18px]">{{ !empty($data['is_favorite']) ? 'favorite' : 'favorite_border' }}</span>
                    {{ !empty($data['is_favorite']) ? 'إزالة من المفضلة' : 'إضافة للمفضلة' }}
                </button>
            </form>

            <div class="space-y-2 pt-2">
                <h5 class="text-xs font-black text-clinic-text">تقييمات المرضى</h5>
                @forelse (($data['reviews'] ?? []) as $review)
                    <div class="rounded-2xl border border-clinic-border bg-clinic-card p-3 text-xs">
                        <p class="font-black text-amber-500">{{ str_repeat('★', (int) $review['rating']) }}</p>
                        @if (!empty($review['comment']))<p class="mt-1 text-clinic-muted">{{ $review['comment'] }}</p>@endif
                    </div>
                @empty
                    <p class="text-[11px] text-clinic-muted">لا توجد تقييمات منشورة بعد.</p>
                @endforelse
            </div>
            @if (!empty($data['can_review']))
                <form action="{{ route('mobile.store.reviews.store') }}" method="POST" class="space-y-2 rounded-2xl border border-clinic-border bg-clinic-card p-3">
                    @csrf <input type="hidden" name="product_id" value="{{ $data['id'] }}"><input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                    <label class="block text-xs font-bold">تقييمك <select name="rating" required class="mt-1 w-full rounded-xl border border-clinic-border bg-clinic-bg p-2"><option value="5">5 نجوم</option><option value="4">4 نجوم</option><option value="3">3 نجوم</option><option value="2">نجمتان</option><option value="1">نجمة</option></select></label>
                    <textarea name="comment" maxlength="1000" class="w-full rounded-xl border border-clinic-border bg-clinic-bg p-2 text-xs" placeholder="اكتب رأيك في المنتج"></textarea>
                    <button class="w-full rounded-xl bg-clinic-primary py-2.5 text-xs font-black text-white">حفظ التقييم</button>
                </form>
            @endif

        </div>
    </div>
</x-mobile.layout>
