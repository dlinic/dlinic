@props([
    'title' => null,
    'services' => null,
])
@php
    $title = $title ?? __('mobile.doctor_components.services_list_title');
    $services = $services ?? \Illuminate\Support\Facades\Lang::get('mobile.doctor_components.default_services');
@endphp

<section class="space-y-3 text-start">
    <x-mobile.section-title
        :title="$title"
        icon="stethoscope"
        :actionText="__('mobile.doctor_components.view_all')"
        actionHref="/mobile/services"
    />

    <div class="space-y-3">
        @foreach ($services as $service)
            <div
                class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:border-clinic-primary/40 cursor-pointer"
                data-service-card
                data-service-json="{{ json_encode($service, JSON_UNESCAPED_UNICODE) }}"
                role="button"
                tabindex="0">
                <div class="flex justify-between items-start gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div
                            class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 shadow-2xs mt-0.5">
                            <span class="material-symbols-outlined text-[20px]">{{ $service['icon'] ?? 'medical_services' }}</span>
                        </div>
                        <div class="text-start min-w-0">
                            <h3 class="text-xs font-black text-clinic-text hover:text-clinic-primary transition-colors tracking-tight">{{ $service['title'] }}</h3>
                            <p class="text-[11px] text-clinic-muted mt-0.5 leading-relaxed line-clamp-2 font-medium">{{ $service['description'] }}</p>
                        </div>
                    </div>

                    <div class="text-end shrink-0">
                        <span class="text-sm font-black text-clinic-primary font-mono block">{{ $service['price'] }}</span>
                        @if (!empty($service['duration']))
                            <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">{{ $service['duration'] }}</span>
                        @endif
                    </div>
                </div>

                <div
                    class="bg-clinic-bg-subtle/70 dark:bg-clinic-bg-subtle/40 p-2.5 rounded-xl flex items-center justify-between text-xs border border-clinic-border/60">
                    <span class="text-clinic-muted flex items-center gap-1.5 text-[11px] font-medium">
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary">check_circle</span>
                        <span>{{ __('mobile.doctor_components.includes_instant_report') }}</span>
                    </span>
                    <a href="{{ $service['booking_url'] ?? '/mobile/booking' }}"
                       onclick="event.stopPropagation()"
                       class="px-3.5 py-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer">
                        {{ __('mobile.doctor_components.book_appointment') }}
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>
