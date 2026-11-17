@props([
    'id' => 'phone-input',
    'name' => 'phone',
    'value' => '',
    'label' => null,
    'hideLabel' => false,
    'placeholder' => '01012345678',
    'required' => false,
])

@php
    $displayLabel = $hideLabel ? null : ($label ?? (__('mobile.login.phone_label') . ($required ? ' *' : '')));
@endphp

{{--
    ==============================================================================
    🌟 Master Shared Auth Phone Input Field Component
    ==============================================================================
--}}
<div class="space-y-1 text-start select-none w-full">
    @if($displayLabel)
        <label for="{{ $id }}" class="text-xs font-bold text-clinic-text block">
            {{ $displayLabel }}
        </label>
    @endif
    <div id="{{ $id }}-wrapper" data-input-wrapper="true" class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-0 transition-all @error($name) input-field-error @enderror">
        <!-- Country Flag & Prefix -->
        <div class="flex items-center gap-1.5 text-xs font-bold text-clinic-muted border-e border-clinic-border pe-2.5 shrink-0 select-none whitespace-nowrap">
            <span class="inline-flex items-center justify-center shrink-0 w-5 h-3.5 rounded-xs overflow-hidden shadow-2xs border border-clinic-border/40">
                <svg viewBox="0 0 24 16" class="w-full h-full block" aria-hidden="true">
                    <rect width="24" height="5.33" fill="#c8102e"/>
                    <rect y="5.33" width="24" height="5.34" fill="#ffffff"/>
                    <rect y="10.67" width="24" height="5.33" fill="#000000"/>
                    <ellipse cx="12" cy="8" rx="2" ry="1.6" fill="#c69214"/>
                </svg>
            </span>
            <span dir="ltr" class="font-mono text-clinic-text font-bold">+20</span>
        </div>

        <input type="tel"
               id="{{ $id }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               autocomplete="tel"
               inputmode="numeric"
               maxlength="11"
               pattern="01[0125][0-9]{8}"
               oninput="let v=this.value; const ar=['٠','١','٢','٣','٤','٥','٦','٧','٨','٩','۰','۱','۲','۳','۴','۵','۶','۷','۸','۹']; for(let i=0;i<ar.length;i++) v=v.split(ar[i]).join(i%10); this.value = v.replace(/[^0-9]/g, '').slice(0, 11);"
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start placeholder:text-start rtl:text-right rtl:placeholder:text-right ltr:text-left ltr:placeholder:text-left font-mono"
               dir="ltr" />
    </div>
    <p id="{{ $id }}-error" data-field-error="{{ $name }}" class="@error($name) flex @else hidden @enderror text-[11px] font-bold text-clinic-danger text-start select-none transition-all items-center gap-1 mt-1">
        <span class="material-symbols-outlined text-[14px] shrink-0" aria-hidden="true">error</span>
        <span class="error-text">@error($name){{ $message }}@enderror</span>
    </p>
</div>
