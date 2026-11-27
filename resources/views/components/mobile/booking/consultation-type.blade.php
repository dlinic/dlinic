@props([
    'selectedType' => 'in_clinic',
    'hasVideoEnabled' => true,
    'videoFee' => null,
    'clinicFee' => null,
    'mainBranchName' => null,
    'types' => null,
])

@php
    $mainBranchName = $mainBranchName ?? __('mobile.booking.consultation_type.main_branch_default');
    $currencyEgp = __('mobile.booking.summary_bar.currency_egp');
    if ($types === null) {
        $types = [
            [
                'id' => 'in_clinic',
                'title' => __('mobile.booking.consultation_type.in_clinic_title'),
                'subtitle' => $mainBranchName ?: __('mobile.booking.consultation_type.visit_clinic_subtitle'),
                'icon' => 'apartment',
                'price' => $clinicFee !== null ? number_format((float) $clinicFee) . ' ' . $currencyEgp : '--',
                'badge' => __('mobile.booking.consultation_type.in_clinic_badge')
            ],
        ];

        if ($hasVideoEnabled) {
            $types[] = [
                'id' => 'video_call',
                'title' => __('mobile.booking.consultation_type.online_video_title'),
                'subtitle' => __('mobile.booking.consultation_type.online_video_subtitle'),
                'icon' => 'video_camera_front',
                'price' => $videoFee !== null ? number_format((float) $videoFee) . ' ' . $currencyEgp : '--',
                'badge' => __('mobile.booking.consultation_type.remote_badge')
            ];
        }
    }
@endphp

@if (count($types) > 1 || $hasVideoEnabled)
<div class="w-full space-y-2.5 text-start">
    <div class="flex items-center justify-between px-0.5">
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[16px]">medical_services</span>
            </div>
            <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.consultation_type.title') }}</h4>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold">{{ __('mobile.booking.consultation_type.subtitle') }}</span>
    </div>

    <div class="grid {{ count($types) > 1 ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5" id="consultation-types-grid">
        @foreach ($types as $type)
            @php
                $isSelected = ($type['id'] === $selectedType);
            @endphp
            <button type="button" 
                data-type-id="{{ $type['id'] }}" 
                data-price="{{ (int) preg_replace('/[^\d]/', '', $type['price']) }}"
                class="booking-type-card relative text-start p-3.5 rounded-2xl border transition-all duration-200 flex flex-col justify-between cursor-pointer active:scale-[0.98] {{ $isSelected ? 'bg-clinic-primary-soft/60 border-2 border-clinic-primary shadow-xs' : 'bg-clinic-card border-clinic-border hover:border-clinic-primary/40 hover:bg-clinic-bg-subtle/50' }}">
                @if (!empty($type['badge']))
                    <span class="type-badge absolute top-2.5 end-2.5 text-[9px] font-black px-2 py-0.5 rounded-lg {{ $isSelected ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60' }}">
                        {{ $type['badge'] }}
                    </span>
                @endif

                <div class="type-icon-box w-9 h-9 rounded-xl flex items-center justify-center mb-3 border {{ $isSelected ? 'bg-clinic-primary text-white border-clinic-primary shadow-2xs' : 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20' }}">
                    <span class="material-symbols-outlined text-[20px]">{{ $type['icon'] }}</span>
                </div>

                <div class="space-y-0.5">
                    <h5 class="text-xs font-black text-clinic-text">{{ $type['title'] }}</h5>
                    <p class="text-[10px] text-clinic-muted leading-tight line-clamp-1">{{ $type['subtitle'] }}</p>
                </div>

                <div class="mt-3 pt-2 border-t border-clinic-border/60 flex items-center justify-between w-full">
                    <span class="text-[9px] text-clinic-muted font-bold">{{ __('mobile.booking.consultation_type.cost_label') }}</span>
                    <span class="type-price-label text-xs font-black {{ $isSelected ? 'text-clinic-primary' : 'text-clinic-text' }} font-mono">{{ $type['price'] }}</span>
                </div>
            </button>
        @endforeach
    </div>
</div>
@endif
