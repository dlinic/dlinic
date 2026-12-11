<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ __('mobile.store.tracking.title', ['clinic' => $clinicName]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            :title="__('mobile.store.tracking.header')"
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-start">
            @if (empty($data['order_id']))
                <div class="bg-clinic-card rounded-3xl p-8 border border-clinic-border text-center space-y-3">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">local_shipping</span>
                    <h3 class="text-sm font-black text-clinic-text">{{ __('mobile.store.tracking.empty_title') }}</h3>
                    <p class="text-xs text-clinic-muted">{{ __('mobile.store.tracking.empty_desc') }}</p>
                    <a href="{{ route('mobile.store.cart', array_filter(['clinic_id' => $clinic?->id])) }}" class="inline-flex bg-clinic-primary text-white text-xs font-black px-4 py-2.5 rounded-xl">{{ __('mobile.store.tracking.open_cart') }}</a>
                </div>
            @else
            
            <!-- كارت رقم الشحنة والحالة -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                    <span class="text-[10px] font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-full">
                        {{ $data['order_id'] }}
                    </span>
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span>{{ $data['status'] }}</span>
                    </span>
                </div>

                <p class="rounded-xl border border-clinic-border bg-clinic-bg-subtle p-3 text-[11px] leading-relaxed text-clinic-muted">{{ __('mobile.store.tracking.status_note') }}</p>

                @if (!empty($data['items']))
                    <div class="space-y-2 border-b border-clinic-border/50 pb-3">
                        <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.store.tracking.items_title') }}</h3>
                        @foreach ($data['items'] as $item)
                            <div class="flex items-center justify-between gap-3 text-[11px]">
                                <span class="font-semibold text-clinic-text">{{ $item['name'] }} × {{ $item['quantity'] }}</span>
                                <span class="shrink-0 text-clinic-muted">{{ number_format((float) $item['price'] * (int) $item['quantity'], 2) }} {{ __('mobile.store.currency') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if (!empty($data['delivery_address']))
                <div class="space-y-1">
                    <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.store.tracking.address_label') }}</span>
                    <h3 class="text-xs font-black text-clinic-text">{{ $data['delivery_address'] }}</h3>
                </div>
                @endif

                @if (!empty($data['notes']))
                <div class="space-y-1">
                    <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.store.tracking.notes_label') }}</span>
                    <p class="text-xs text-clinic-text bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/50">{{ $data['notes'] }}</p>
                </div>
                @endif

                @if (!empty($data['estimated_delivery']))
                <div class="space-y-1">
                    <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.store.tracking.eta_label') }}</span>
                    <h3 class="text-xs font-black text-clinic-text">{{ $data['estimated_delivery'] }}</h3>
                </div>
                @endif

                <!-- بيانات مندوب التوصيل -->
                @if (!empty($data['courier_name']) && !empty($data['courier_phone']))
                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-clinic-primary text-white flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">two_wheeler</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block">{{ $data['courier_name'] }}</span>
                            <span class="text-[9px] text-clinic-muted font-mono font-bold">{{ $data['courier_phone'] }}</span>
                        </div>
                    </div>

                    <a href="tel:{{ $data['courier_phone'] }}" class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all">
                        <span class="material-symbols-outlined text-[16px]">call</span>
                    </a>
                </div>
                @else
                    <p class="text-xs text-clinic-muted">{{ __('mobile.store.tracking.no_courier_yet') }}</p>
                @endif
            </div>

            <!-- خط زمني لتتبع مراحل الطلب (Tracking Timeline) -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-2xs space-y-4">
                <h5 class="text-xs font-black text-clinic-text">{{ __('mobile.store.tracking.timeline_title') }}</h5>

                <div class="space-y-4 relative ps-2 border-s-2 border-clinic-border/60 ms-2">
                    @foreach ($data['steps'] as $step)
                        <div class="relative ps-4 space-y-0.5">
                            <span class="absolute -start-[13px] top-0.5 w-4 h-4 rounded-full {{ $step['done'] ? 'bg-emerald-500 text-white' : 'bg-slate-300 dark:bg-slate-700 text-slate-500' }} flex items-center justify-center text-[9px] font-bold">
                                ✓
                            </span>
                            <h6 class="text-xs font-black {{ $step['done'] ? 'text-clinic-text' : 'text-clinic-muted' }}">{{ $step['title'] }}</h6>
                            <span class="text-[9px] text-clinic-muted font-mono block">{{ $step['time'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (($data['status_key'] ?? '') === 'pending')
            <form action="{{ route('mobile.store.order.cancel', ['orderId' => $data['order_id'], 'clinic_id' => $clinic?->id]) }}" method="POST" data-app-confirm="{{ __('mobile.store.tracking.cancel_confirm') }}" data-app-confirm-danger class="w-full">
                @csrf
                <button type="submit" class="w-full bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 dark:bg-rose-950/20 dark:border-rose-900/40 dark:text-rose-400 text-xs font-bold py-3 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                    <span>{{ __('mobile.store.tracking.cancel_btn') }}</span>
                </button>
            </form>
            @endif

            <a href="{{ route('mobile.store.orders-history', array_filter(['clinic_id' => $clinic?->id])) }}" class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border text-xs font-bold py-3 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                <span>{{ __('mobile.store.tracking.view_orders_btn') }}</span>
            </a>
            @endif

        </div>
    </div>
</x-mobile.layout>
