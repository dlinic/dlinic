@props([
    'id' => 1,
    'name' => '',
    'specialty' => '',
    'fileNumber' => '',
    'branches' => '',
    'image' => null,
    'icon' => null,
    'iconColor' => 'indigo',
    'isSelected' => false,
    'isLatest' => false,
    'isVerified' => true,
    'isOnline' => true,
])

{{--
    ==============================================================================
    🌟 Gateway Doctor Selection Card Component
    Radio-selectable doctor profile item with visual badges and branch details.
    ==============================================================================
--}}
<label data-doctor-id="{{ $id }}"
       data-clinic-id="{{ $id }}"
       class="gateway-doctor-card block bg-clinic-card rounded-2xl p-3.5 {{ $isSelected ? 'border-2 border-clinic-primary bg-clinic-primary-light/15 shadow-sm shadow-clinic-primary/10' : 'border border-clinic-border shadow-2xs hover:bg-clinic-bg-subtle/80 hover:border-clinic-primary/30' }} cursor-pointer transition-all duration-200">
    <div class="flex items-center justify-between gap-3">
        
        <!-- Doctor Info Group (RTL Right) -->
        <div class="flex items-center gap-3 flex-1 min-w-0">
            <!-- Doctor Avatar with Ring -->
            <div class="relative shrink-0">
                <div class="w-12 h-12 rounded-full overflow-hidden border-2 {{ $isSelected ? 'border-clinic-primary shadow-xs' : 'border-clinic-border' }} bg-clinic-bg">
                    @if($image)
                        <img src="{{ $image }}" alt="{{ $name }}" class="w-full h-full object-cover rounded-full" />
                    @else
                        <div class="w-full h-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center font-bold">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $icon ?? 'stethoscope' }}</span>
                        </div>
                    @endif
                </div>
                @if($isOnline)
                    <span class="absolute bottom-0 end-0 w-3.5 h-3.5 rounded-full bg-clinic-success border-2 border-clinic-card" title="{{ __('mobile.common.available_now') }}"></span>
                @endif
            </div>

            <!-- Doctor Metadata -->
            <div class="text-right min-w-0 flex-1 space-y-0.5">
                <div class="flex items-center gap-1.5">
                    <h3 class="text-xs {{ $isSelected ? 'font-black text-clinic-text' : 'font-bold text-clinic-text' }} truncate">{{ $name }}</h3>
                    @if($isVerified)
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary fill shrink-0" aria-hidden="true">verified</span>
                    @endif
                </div>

                <p class="text-[10px] {{ $isSelected ? 'text-clinic-primary font-bold' : 'text-clinic-muted font-medium' }} truncate">
                    {{ $specialty }}
                </p>

                <div class="flex items-center gap-1.5 text-[9px] pt-0.5 flex-wrap">
                    @if($fileNumber)
                        <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60">
                            #{{ $fileNumber }}
                        </span>
                    @endif
                    <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 truncate">
                        {{ $branches }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Custom Radio Indicator (RTL Left) -->
        <div class="shrink-0 flex items-center justify-center">
            <input type="radio"
                   name="gateway_doctor"
                   value="{{ $id }}"
                   {{ $isSelected ? 'checked' : '' }}
                   class="sr-only gateway-radio-input">
            <div class="gateway-radio-icon w-6 h-6 rounded-full flex items-center justify-center transition-all {{ $isSelected ? 'text-clinic-primary scale-105' : 'text-slate-300 dark:text-slate-600 hover:text-clinic-primary/60' }}">
                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">
                    {{ $isSelected ? 'radio_button_checked' : 'radio_button_unchecked' }}
                </span>
            </div>
        </div>

    </div>
</label>
