<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ __('mobile.store.cart.title', ['clinic' => $clinicName]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" 
            :title="__('mobile.store.cart.header')" 
            :subtitle="$clinicName" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-start">
            
            @if (empty($data['items']))
                <div class="bg-clinic-card rounded-3xl p-8 border border-clinic-border text-center space-y-3">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">shopping_cart</span>
                    <h3 class="text-sm font-black text-clinic-text">{{ __('mobile.store.cart.empty_title') }}</h3>
                    <p class="text-xs text-clinic-muted">{{ __('mobile.store.cart.empty_desc') }}</p>
                    <a href="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" class="inline-flex bg-clinic-primary text-white text-xs font-black px-4 py-2.5 rounded-xl">{{ __('mobile.store.cart.back_to_store') }}</a>
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($data['items'] as $item)
                        <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                            @if (!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-16 h-16 rounded-2xl object-contain bg-slate-100 dark:bg-slate-800 p-1 shrink-0 border border-clinic-border" />@endif
                            <div class="flex-1 min-w-0 space-y-1">
                                <h4 class="text-xs font-black text-clinic-text truncate">{{ $item['name'] }}</h4>
                                <span class="text-xs font-mono font-black text-clinic-primary block">{{ number_format($item['price']) }} {{ __('mobile.store.currency') }}</span>
                                <form action="{{ route('mobile.store.cart.update') }}" method="POST" class="flex items-center gap-2 text-[10px] text-clinic-muted">
                                    @csrf @method('PUT') <input type="hidden" name="clinic_id" value="{{ $clinic?->id }}"><input type="hidden" name="product_id" value="{{ $item['id'] }}">
                                    <input type="number" min="0" max="20" name="quantity" value="{{ $item['quantity'] }}" class="w-14 rounded-lg border border-clinic-border bg-clinic-bg px-2 py-1 text-center">
                                    <button class="font-bold text-clinic-primary">{{ __('mobile.store.cart.update') }}</button><button name="quantity" value="0" class="font-bold text-rose-600">{{ __('mobile.store.cart.remove') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2 text-xs">
                    <h5 class="font-black text-clinic-text">{{ __('mobile.store.cart.order_summary') }}</h5>
                    <div class="flex justify-between text-clinic-muted"><span>{{ __('mobile.store.cart.subtotal_label') }}</span><span class="font-mono font-bold">{{ number_format($data['subtotal']) }} {{ __('mobile.store.currency') }}</span></div>
                    <div class="flex justify-between text-clinic-muted"><span>{{ __('mobile.store.cart.shipping_label') }}</span><span class="font-bold">{{ __('mobile.store.cart.shipping_tbd') }}</span></div>
                    <div class="flex justify-between font-black text-clinic-text pt-2 border-t border-clinic-border"><span>{{ __('mobile.store.cart.total_label') }}</span><span class="font-mono text-clinic-primary text-sm">{{ number_format($data['total']) }} {{ __('mobile.store.currency') }}</span></div>
                </div>

                <form action="{{ route('mobile.store.checkout') }}" method="POST" class="w-full space-y-2">
                    @csrf
                    <input type="hidden" name="clinic_id" value="{{ $clinic?->id }}">
                    <input type="text" name="customer_name" required maxlength="120" value="{{ $data['customer_name'] }}" placeholder="{{ __('mobile.store.cart.recipient_name_ph') }}" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text" />
                    <input type="tel" name="customer_phone" required maxlength="30" value="{{ $data['customer_phone'] }}" placeholder="{{ __('mobile.store.cart.recipient_phone_ph') }}" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text" dir="ltr" />
                    <textarea name="delivery_address" required maxlength="500" placeholder="{{ __('mobile.store.cart.delivery_address_ph') }}" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text">{{ $data['delivery_address'] }}</textarea>
                    <textarea name="notes" maxlength="1000" placeholder="{{ __('mobile.store.cart.delivery_notes_ph') }}" class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2.5 text-xs text-clinic-text"></textarea>
                    <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">local_shipping</span>
                        <span>{{ __('mobile.store.cart.submit_order_btn', ['total' => number_format($data['total'])]) }}</span>
                    </button>
                    <a href="{{ route('mobile.store', array_filter(['clinic_id' => $clinic?->id])) }}" class="w-full text-center block text-[11px] font-bold text-clinic-muted hover:text-clinic-primary py-2 transition-colors"><span class="inline-block rtl:rotate-0 ltr:rotate-180">←</span> {{ __('mobile.store.cart.continue_shopping') }}</a>
                </form>
            @endif

        </div>
    </div>
</x-mobile.layout>
