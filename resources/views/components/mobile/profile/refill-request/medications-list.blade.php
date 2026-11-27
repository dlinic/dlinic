@props([
    'medications' => []
])

{{--
    ==============================================================================
    🌟 Select Medications List Component with Custom Checkboxes
    ==============================================================================
--}}
<div class="space-y-2 text-start select-none" id="refill-medications-section">
    <div class="flex items-center justify-between px-1">
        <span class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.refill_select_meds_label') }}</span>
        <button type="button"
                id="toggle-select-all-btn"
                class="text-[11px] text-clinic-primary font-bold hover:underline cursor-pointer transition-colors">
            {{ __('mobile.profile.refill_select_all') }}
        </button>
    </div>

    <div class="space-y-2" id="medications-container">
        @foreach ($medications as $med)
            <label
                class="refill-med-card group bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between cursor-pointer transition-all duration-200 hover:border-clinic-primary/40 has-[:checked]:border-clinic-primary has-[:checked]:bg-clinic-primary-soft/10 select-none">
                <div class="flex items-center gap-3">
                    <div class="relative flex items-center justify-center shrink-0">
                        <input type="checkbox"
                               name="medications[]"
                               value="{{ $med['id'] ?? $loop->index }}"
                               data-name="{{ $med['name'] }}"
                               class="med-checkbox sr-only peer"
                            {{ !empty($med['selected']) ? 'checked' : '' }} />
                        <div
                            class="w-5 h-5 rounded-[6px] border border-clinic-border bg-clinic-bg group-hover:border-clinic-primary/60 peer-checked:bg-clinic-primary peer-checked:border-clinic-primary flex items-center justify-center transition-all shadow-2xs peer-checked:[&>.check-svg]:block">
                            <svg class="w-3.5 h-3.5 text-white hidden check-svg pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text leading-tight">{{ $med['name'] }}</h4>
                        <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $med['current_package'] }}</p>
                    </div>
                </div>
                <span class="text-xs font-black font-mono text-clinic-primary shrink-0">{{ $med['price'] }}</span>
            </label>
        @endforeach
    </div>
</div>

<style>
    .refill-med-card:has(input:checked) {
        border-color: var(--clinic-primary) !important;
        background-color: rgba(14, 165, 233, 0.06) !important;
    }

    .refill-med-card input:checked ~ div {
        background-color: var(--clinic-primary) !important;
        border-color: var(--clinic-primary) !important;
    }

    .refill-med-card input:checked ~ div .check-svg {
        display: block !important;
    }
</style>
