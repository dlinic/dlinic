@props([
    'options' => []
])

{{--
    ==============================================================================
    🌟 Delivery Options Choice Component with Custom Radio Indicators
    ==============================================================================
--}}
<div class="space-y-2 pt-1 text-start select-none" id="refill-delivery-section">
    <span class="text-xs font-black text-clinic-text block px-1">{{ __('mobile.profile.components.refill_delivery_method_label') }}</span>
    <div class="space-y-2" id="delivery-options-container">
        @foreach ($options as $index => $option)
            <label
                class="refill-delivery-card group bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between cursor-pointer transition-all duration-200 hover:border-clinic-primary/40 has-[:checked]:border-clinic-primary has-[:checked]:bg-clinic-primary-soft/10 select-none">
                <div class="flex items-center gap-3">
                    <div class="relative flex items-center justify-center shrink-0">
                        <input type="radio"
                               name="delivery_method"
                               value="{{ $option['id'] }}"
                               class="delivery-radio sr-only peer"
                            {{ $index === 0 ? 'checked' : '' }} />
                        <div
                            class="w-5 h-5 rounded-full border border-clinic-border bg-clinic-bg group-hover:border-clinic-primary/60 peer-checked:border-clinic-primary flex items-center justify-center transition-all peer-checked:[&>.radio-dot]:scale-100 peer-checked:[&>.radio-dot]:opacity-100">
                            <div class="radio-dot w-2.5 h-2.5 rounded-full bg-clinic-primary opacity-0 scale-0 transition-all duration-200"></div>
                        </div>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">{{ $option['icon'] }}</span>
                    </div>
                    <div>
                        <h5 class="text-xs font-black text-clinic-text leading-tight">{{ $option['title'] }}</h5>
                        <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $option['subtitle'] }}</p>
                    </div>
                </div>
                <span class="text-xs font-black text-emerald-600 dark:text-emerald-400 shrink-0">{{ $option['cost'] }}</span>
            </label>
        @endforeach
    </div>
</div>

<style>
    .refill-delivery-card:has(input:checked) {
        border-color: var(--clinic-primary) !important;
        background-color: rgba(14, 165, 233, 0.06) !important;
    }

    .refill-delivery-card input:checked ~ div {
        border-color: var(--clinic-primary) !important;
    }

    .refill-delivery-card input:checked ~ div .radio-dot {
        opacity: 1 !important;
        transform: scale(1) !important;
    }
</style>
