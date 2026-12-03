@props([
    'name',
    'label',
    'type' => 'text',
    'valueAr' => null,
    'valueEn' => null,
    'required' => false,
    'placeholderAr' => null,
    'placeholderEn' => null,
    'bilingual' => null,
    'maxlength' => null,
    'rows' => 3,
    'id' => null,
])

@php
    $inputId = $id ?? $name;
    $isBilingual = $bilingual ?? ($bilingualContentEnabled ?? false);
    $arabicValue = old($name, $valueAr);
    $englishValue = old($name . '_en', $valueEn);
@endphp

<div class="space-y-2">
    <div class="space-y-1">
        <label for="{{ $inputId }}" class="text-[10px] font-black text-clinic-muted block">
            {{ $label }}
            <span class="inline-flex items-center rounded-md bg-clinic-primary/10 px-1.5 py-0.5 text-[8px] font-black text-clinic-primary">AR</span>
            @if ($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>

        @if ($type === 'textarea')
            <textarea
                id="{{ $inputId }}"
                name="{{ $name }}"
                rows="{{ $rows }}"
                dir="rtl"
                @if ($required) required @endif
                @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                placeholder="{{ $placeholderAr }}"
                class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"
            >{{ $arabicValue }}</textarea>
        @else
            <input
                type="text"
                id="{{ $inputId }}"
                name="{{ $name }}"
                value="{{ $arabicValue }}"
                dir="rtl"
                @if ($required) required @endif
                @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                placeholder="{{ $placeholderAr }}"
                class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary"
            />
        @endif
    </div>

    @if ($isBilingual)
        <div class="space-y-1 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle/50 p-2.5">
            <label for="{{ $inputId }}-en" class="text-[10px] font-black text-clinic-muted block">
                {{ $label }}
                <span class="inline-flex items-center rounded-md bg-indigo-500/10 px-1.5 py-0.5 text-[8px] font-black text-indigo-600 dark:text-indigo-400">{{ __('mobile.common.optional_english') }}</span>
            </label>

            @if ($type === 'textarea')
                <textarea
                    id="{{ $inputId }}-en"
                    name="{{ $name }}_en"
                    rows="{{ $rows }}"
                    dir="ltr"
                    @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                    placeholder="{{ $placeholderEn }}"
                    class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"
                >{{ $englishValue }}</textarea>
            @else
                <input
                    type="text"
                    id="{{ $inputId }}-en"
                    name="{{ $name }}_en"
                    value="{{ $englishValue }}"
                    dir="ltr"
                    @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                    placeholder="{{ $placeholderEn }}"
                    class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text text-start focus:outline-hidden focus:border-clinic-primary"
                />
            @endif

            <p class="text-[9px] text-clinic-muted font-bold">{{ __('mobile.common.english_fallback_hint') }}</p>
        </div>
    @endif
</div>
