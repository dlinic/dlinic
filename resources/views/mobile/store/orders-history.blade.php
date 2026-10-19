<x-mobile.layout :activeTab="'home'">
    <x-slot:title>سجل طلباتي السابقة - متجر {{ $clinicName }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            title="سجل طلباتي ومشترياتي" 
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <div class="space-y-3">
                @foreach ($data['orders'] as $order)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2.5">
                            <span class="text-xs font-mono font-black text-clinic-primary">{{ $order['id'] }}</span>
                            <span class="text-[9px] font-black px-2.5 py-1 rounded-full {{ $order['status_class'] }} border">
                                {{ $order['status'] }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-xs text-clinic-muted">
                            <span>تاريخ الطلب: <strong class="text-clinic-text">{{ $order['date'] }}</strong></span>
                            <span>العدد: <strong class="text-clinic-text font-mono">{{ $order['items_count'] }}</strong></span>
                        </div>

                        <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-clinic-muted block">الإجمالي المدفوع:</span>
                                <span class="text-xs font-black text-clinic-primary font-mono">{{ $order['total'] }}</span>
                            </div>

                            <a href="{{ route('mobile.store.order-tracking', array_filter(['order_id' => $order['id'], 'clinic_id' => $clinic?->id])) }}" class="bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary text-[10px] font-black px-3 py-1.5 rounded-xl border border-clinic-primary/20 transition-all">
                                تتبع الشحنة والفاتورة
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </div>
</x-mobile.layout>
