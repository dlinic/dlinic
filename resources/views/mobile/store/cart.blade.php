<x-mobile.layout :activeTab="'home'">
    <x-slot:title>سلة المشتريات - متجر {{ $clinicName }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            title="سلة المشتريات" 
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- عناصر السلة -->
            <div class="space-y-2.5">
                @foreach ($data['items'] as $item)
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                        <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-16 h-16 rounded-2xl object-contain bg-slate-100 dark:bg-slate-800 p-1 shrink-0 border border-clinic-border" />
                        
                        <div class="flex-1 min-w-0 space-y-1">
                            <h4 class="text-xs font-black text-clinic-text truncate">{{ $item['name'] }}</h4>
                            <span class="text-xs font-mono font-black text-clinic-primary block">{{ $item['price'] }} ج.م</span>
                        </div>

                        <!-- عداد الكمية -->
                        <div class="flex items-center gap-2 bg-clinic-bg-subtle px-2 py-1 rounded-xl border border-clinic-border">
                            <button type="button" class="text-clinic-text font-black text-xs hover:text-clinic-primary">-</button>
                            <span class="text-xs font-mono font-black">{{ $item['quantity'] }}</span>
                            <button type="button" class="text-clinic-text font-black text-xs hover:text-clinic-primary">+</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- عنوان الشحن والتوصيل -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-1 text-xs">
                <span class="text-[10px] text-clinic-muted font-bold block">عنوان التوصيل:</span>
                <p class="font-bold text-clinic-text leading-relaxed">{{ $data['delivery_address'] }}</p>
            </div>

            <!-- ملخص الفاتورة -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2 text-xs">
                <h5 class="font-black text-clinic-text">ملخص الطلب</h5>
                
                <div class="space-y-1.5 text-[11px] pt-1 border-t border-clinic-border/50">
                    <div class="flex justify-between text-clinic-muted">
                        <span>إجمالي المنتجات:</span>
                        <span class="font-mono font-bold">{{ $data['subtotal'] }} ج.م</span>
                    </div>
                    <div class="flex justify-between text-clinic-muted">
                        <span>تكلفة التوصيل:</span>
                        <span class="font-mono font-bold">{{ $data['shipping'] }} ج.م</span>
                    </div>
                    <div class="flex justify-between text-emerald-600 dark:text-emerald-400 font-bold">
                        <span>خصم المرضى المعتمدين:</span>
                        <span class="font-mono">-{{ $data['discount'] }} ج.م</span>
                    </div>
                    <div class="flex justify-between font-black text-clinic-text text-xs pt-2 border-t border-clinic-border">
                        <span>الإجمالي النهائي:</span>
                        <span class="font-mono text-clinic-primary text-sm">{{ $data['total'] }} ج.م</span>
                    </div>
                </div>
            </div>

            <!-- زر إتمام الطلب والدفع -->
            <form action="{{ route('mobile.store.checkout') }}" method="POST" class="w-full space-y-2">
                @csrf
                <input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">local_shipping</span>
                    <span>تأكيد الطلب والشحن ({{ $data['total'] }} ج.م)</span>
                </button>
                <a href="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" class="w-full text-center block text-[11px] font-bold text-clinic-muted hover:text-clinic-primary py-2 transition-colors">
                    ← متابعة التسوق وإضافة مستلزمات أخرى
                </a>
            </form>

        </div>
    </div>
</x-mobile.layout>
