@props([
    'id' => 1,
    'name' => '',
    'specialty' => '',
    'fileNumber' => '',
    'branches' => '',
    'appointment' => null,
    'image' => null,
    'icon' => null,
    'isSelected' => false,
    'isDefault' => false,
    'isVerified' => true,
])

{{--
    ==============================================================================
    🌟 Workspace Doctor Card Component
    Interactive radio-selectable doctor workspace card with clean circular avatar.
    ==============================================================================
--}}
<label data-doctor-id="{{ $id }}"
       class="workspace-doctor-card block bg-clinic-card rounded-2xl p-3.5 {{ $isSelected ? 'border-2 border-clinic-primary shadow-xs' : 'border border-clinic-border shadow-2xs hover:bg-clinic-bg-subtle opacity-90 hover:opacity-100' }} cursor-pointer transition-all">
    <div class="flex items-start justify-between gap-3">
        <input type="radio"
               name="active_doctor"
               value="{{ $id }}"
               {{ $isSelected ? 'checked' : '' }}
               class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary mt-1 shrink-0 cursor-pointer">

        <div class="flex items-center gap-3 flex-1 min-w-0">
            <!-- Clean Circular Doctor Avatar -->
            <div class="relative shrink-0">
                <div class="w-12 h-12 rounded-full overflow-hidden border-2 {{ $isSelected ? 'border-clinic-primary' : 'border-clinic-border' }} shadow-xs bg-clinic-bg">
                    @if($image)
                        <img src="{{ $image }}" alt="{{ $name }}" class="w-full h-full object-cover rounded-full" />
                    @else
                        <div class="w-full h-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center font-bold">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $icon ?? 'stethoscope' }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Doctor Metadata -->
            <div class="text-right min-w-0 flex-1">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <h3 class="text-xs {{ $isSelected ? 'font-black' : 'font-bold' }} text-clinic-text truncate">{{ $name }}</h3>
                    @if($isVerified)
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary fill shrink-0" aria-hidden="true">verified</span>
                    @endif
                    @if($isDefault)
                        <span class="px-1.5 py-0.5 rounded-md bg-clinic-primary-light text-clinic-primary text-[8px] font-black border border-clinic-primary/20 shrink-0">
                            الافتراضي
                        </span>
                    @endif
                </div>

                <p class="text-[10px] {{ $isSelected ? 'text-clinic-primary font-bold' : 'text-clinic-muted font-bold' }} truncate mt-0.5">
                    {{ $specialty }}
                </p>

                <div class="flex items-center gap-2 text-[9px] text-clinic-muted font-semibold mt-1">
                    @if($fileNumber)
                        <span>ملف طبي #{{ $fileNumber }}</span>
                        <span>•</span>
                    @endif
                    @if($appointment)
                        <span class="text-clinic-success font-bold truncate">{{ $appointment }}</span>
                    @else
                        <span class="{{ $isSelected ? 'text-clinic-primary font-bold' : '' }} truncate">{{ $branches }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</label>
