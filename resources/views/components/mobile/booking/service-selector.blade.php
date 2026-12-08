@props([
    'services' => [],
    'selectedServiceId' => '',
])

{{-- 
    ==============================================================================
    🌟 Service Selector Component (Mobile Booking)
    Signature medical cards with interactive glow styling & pricing tokens.
    ==============================================================================
--}}
<section class="space-y-3" id="step-service-container">
    <div class="flex items-center justify-between">
        <x-mobile.section-title 
            :title="__('mobile.booking.service_selector.title')" 
            icon="medical_services" 
        />
        <span class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft/40 px-2 py-0.5 rounded-full border border-clinic-primary/20">
            {{ __('mobile.booking.service_selector.choose_exam_type') }}
        </span>
    </div>

    <div class="grid grid-cols-1 gap-3" id="services-selector-list">
        @foreach ($services as $service)
            @php
                $isSelected = ((string) $service['id'] === (string) $selectedServiceId || ($service['slug'] ?? '') === (string) $selectedServiceId);
                $glowClass = $isSelected ? 'clinic-glow-primary ring-2 ring-clinic-primary/30' : 'hover:border-clinic-primary/40';
                $iconBg = 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20';
                $badgeBg = 'bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/30';
            @endphp
            <div class="booking-service-card relative bg-clinic-card border-2 {{ $isSelected ? 'border-clinic-primary bg-clinic-primary-soft/10 shadow-xs' : 'border-clinic-border' }} {{ $glowClass }} rounded-2xl p-3.5 transition-all duration-200 cursor-pointer select-none active:scale-[0.98] group"
                 data-service-id="{{ $service['id'] }}"
                 data-service-title="{{ $service['title'] }}"
                 data-service-price="{{ $service['price'] }}"
                 data-service-price-formatted="{{ $service['price_formatted'] }}"
                 data-service-description="{{ $service['description'] ?? '' }}"
                 role="radio"
                 aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                 tabindex="0">
                
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl {{ $iconBg }} flex items-center justify-center shrink-0 border shadow-2xs group-hover:scale-105 transition-transform mt-0.5">
                            <span class="material-symbols-outlined text-[22px]">{{ $service['icon'] ?? 'stethoscope' }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-xs font-black text-clinic-text leading-tight group-hover:text-clinic-primary transition-colors">
                                    {{ $service['title'] }}
                                </h3>
                                @if (!empty($service['badge']))
                                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $badgeBg }} border">
                                        {{ $service['badge'] }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-clinic-muted font-medium mt-1 leading-relaxed line-clamp-2">
                                {{ $service['description'] }}
                            </p>
                        </div>
                    </div>

                    <!-- Custom Radio Indicator Checkmark -->
                    <div class="service-radio-check w-6 h-6 rounded-full border-2 {{ $isSelected ? 'border-clinic-primary bg-clinic-primary text-white shadow-xs' : 'border-clinic-subtle/40 bg-clinic-bg-subtle text-transparent' }} flex items-center justify-center shrink-0 transition-all mt-0.5">
                        <span class="material-symbols-outlined text-[14px] font-black">check</span>
                    </div>
                </div>

                <!-- Footer: Duration Tag & Price Badge -->
                <div class="mt-3 pt-2.5 border-t border-clinic-border/60 flex items-center justify-between">
                    @if (! empty($service['duration']))
                        <div class="flex items-center gap-1.5 text-[10px] text-clinic-muted">
                            <span class="material-symbols-outlined text-[14px] text-clinic-subtle">timer</span>
                            <span>{{ __('mobile.booking.service_selector.estimated_duration') }} <strong class="text-clinic-text font-bold">{{ $service['duration'] }}</strong></span>
                        </div>
                    @else
                        <span></span>
                    @endif
                    <div class="text-xs font-black text-clinic-primary bg-clinic-primary-soft/50 px-3 py-1 rounded-xl border border-clinic-primary/25 shadow-2xs">
                        {{ $service['price_formatted'] }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
