@props([
    'prescription' => []
])

@php
    $rx = $prescription;
    $rawId = $rx['raw_id'] ?? (int) str_replace('RX-', '', $rx['id'] ?? '0');
    $downloadUrl = !empty($rx['file_url']) ? $rx['file_url'] : route('mobile.profile.prescriptions.download', ['id' => $rawId]);
@endphp

<div class="prescription-item-card bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden transition-all text-start" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <!-- الرأس: العنوان وتاريخ الروشتة والكود -->
    <div class="flex items-start justify-between border-b border-clinic-border/60 pb-2.5">
        <div class="space-y-1 min-w-0">
            <h4 class="text-xs font-black text-clinic-text leading-relaxed truncate">{{ $rx['title'] }}</h4>
            <div class="flex items-center gap-1.5 text-[10px] text-clinic-muted font-medium">
                <span class="material-symbols-outlined text-[14px] text-clinic-primary">calendar_today</span>
                <span>{{ $rx['date'] }}</span>
            </div>
        </div>

        <div class="text-end shrink-0">
            <span class="text-[10px] font-mono font-bold text-clinic-primary block">{{ $rx['id'] }}</span>
            @if(!empty($rx['file_size']))
                <span class="text-[9px] font-mono text-clinic-muted block" dir="ltr">{{ $rx['file_size'] }}</span>
            @endif
        </div>
    </div>

    {{-- Medicines of a clinic-written prescription, so the patient need not open the file. --}}
    @if (! empty($rx['medications']))
        <div class="space-y-2">
            <span class="text-[10px] font-black text-clinic-muted block">{{ __('mobile.profile.components.rx_medications') }}</span>
            @foreach ($rx['medications'] as $med)
                <div class="flex items-start gap-2 bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/60">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0 mt-0.5">medication</span>
                    <div class="min-w-0 space-y-0.5">
                        <span class="text-xs font-black text-clinic-text block"><bdi>{{ $med['name'] }}@if ($med['dose'] !== '') <span class="font-medium text-clinic-muted">({{ $med['dose'] }})</span>@endif</bdi></span>
                        @php
                            // Each part is escaped HTML; the duration value is isolated so "لمدة 30 days" keeps its order.
                            $medDetails = array_filter([
                                $med['frequency'] !== '' ? '<bdi>'.e($med['frequency']).'</bdi>' : '',
                                $med['duration'] !== ''
                                    ? str_replace('__DURATION__', '<bdi>'.e($med['duration']).'</bdi>', e(__('mobile.profile.components.rx_for_duration', ['duration' => '__DURATION__'])))
                                    : '',
                            ]);
                        @endphp
                        @if (! empty($medDetails))
                            <span class="text-[11px] text-clinic-text/80 font-medium block">
                                @foreach ($medDetails as $detail){!! $detail !!}@if (! $loop->last) · @endif @endforeach
                            </span>
                        @endif
                        @if ($med['instructions'] !== '')
                            <span class="text-[11px] text-clinic-muted font-medium block"><bdi>{{ $med['instructions'] }}</bdi></span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- زر تحميل الروشتة -->
    <div>
        <a href="{{ $downloadUrl }}" 
           class="w-full bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black py-2.5 px-3 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer"
           download>
            <span class="material-symbols-outlined text-[16px]">download</span>
            <span>{{ __('mobile.profile.components.rx_download_btn') }}</span>
        </a>
    </div>
</div>
