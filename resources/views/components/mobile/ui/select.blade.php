@props([
    'name',
    'id' => null,
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'icon' => null,
    'required' => false,
    'disabled' => false,
    'error' => null,
    'hint' => null,
    'triggerClass' => '',
])

@php
    $placeholder = $placeholder ?? __('mobile.common.select_placeholder');
    $selectId = $id ?? ($name ?? 'select_' . uniqid());

    // Normalize options into [['value' => ..., 'label' => ...]] format
    $normalizedOptions = [];
    foreach ($options as $key => $opt) {
        if (is_array($opt)) {
            $normalizedOptions[] = [
                'value' => $opt['value'] ?? $key,
                'label' => $opt['label'] ?? $opt['value'] ?? $key,
            ];
        } elseif (is_string($key)) {
            $normalizedOptions[] = ['value' => $key, 'label' => $opt];
        } else {
            $normalizedOptions[] = ['value' => $opt, 'label' => $opt];
        }
    }

    $selectedValue = old($name, $value ?? ($normalizedOptions[0]['value'] ?? ''));
    $selectedLabel = $placeholder;
    foreach ($normalizedOptions as $opt) {
        if ((string)$opt['value'] === (string)$selectedValue) {
            $selectedLabel = $opt['label'];
            break;
        }
    }
@endphp

<div class="space-y-1 text-right select-none relative ui-select-container" id="{{ $selectId }}-wrapper">
    @if($label)
        <label for="{{ $selectId }}-trigger" class="text-xs font-bold text-clinic-text block">
            {{ $label }}
            @if($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <!-- Hidden Input for Native Form Submission -->
    <input type="hidden"
           id="{{ $selectId }}"
           name="{{ $name }}"
           value="{{ $selectedValue }}" />

    <!-- Custom Select Trigger Button (1px border strictly) -->
    <button type="button"
            id="{{ $selectId }}-trigger"
            aria-haspopup="listbox"
            aria-expanded="false"
            @disabled($disabled)
            class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus:border-clinic-primary shadow-xs transition-all cursor-pointer text-right disabled:opacity-50 disabled:cursor-not-allowed {{ $triggerClass }}">
        <div class="flex items-center gap-2 min-w-0">
            @if($icon)
                <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0" aria-hidden="true">{{ $icon }}</span>
            @endif
            <span id="{{ $selectId }}-label" class="text-xs font-bold text-clinic-text truncate">
                {{ $selectedLabel }}
            </span>
        </div>
        <!-- Single chevron arrow without duplicate native indicator -->
        <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0 ui-select-chevron"
              id="{{ $selectId }}-chevron"
              aria-hidden="true">expand_more</span>
    </button>

    <!-- Custom Floating Dropdown Menu -->
    <div id="{{ $selectId }}-menu"
         role="listbox"
         tabindex="-1"
         class="hidden absolute right-0 left-0 top-full mt-1.5 bg-clinic-card border border-clinic-border rounded-2xl shadow-xl p-1.5 z-50 space-y-1 text-right select-none max-h-56 overflow-y-auto hide-scrollbar">
        @foreach ($normalizedOptions as $opt)
            @php $isActive = (string)$opt['value'] === (string)$selectedValue; @endphp
            <div role="option"
                 aria-selected="{{ $isActive ? 'true' : 'false' }}"
                 data-val="{{ $opt['value'] }}"
                 class="ui-select-option flex items-center justify-between p-2.5 rounded-xl text-xs font-bold cursor-pointer transition-all hover:bg-clinic-bg-subtle active:scale-[0.99] {{ $isActive ? 'bg-clinic-primary-light text-clinic-primary' : 'text-clinic-text' }}">
                <span class="truncate">{{ $opt['label'] }}</span>
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0 ui-select-check {{ $isActive ? 'opacity-100' : 'opacity-0' }}"
                      aria-hidden="true">check</span>
            </div>
        @endforeach
    </div>

    @if($error)
        <p class="text-[10px] text-rose-500 font-bold flex items-center gap-1 pt-0.5">
            <span class="material-symbols-outlined text-[12px]">error</span>
            <span>{{ $error }}</span>
        </p>
    @elseif($hint)
        <span class="text-[9px] text-clinic-muted block font-medium">{{ $hint }}</span>
    @endif
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        const wrapper = document.getElementById('{{ $selectId }}-wrapper');
        if (!wrapper) return;

        const trigger = document.getElementById('{{ $selectId }}-trigger');
        const menu = document.getElementById('{{ $selectId }}-menu');
        const chevron = document.getElementById('{{ $selectId }}-chevron');
        const label = document.getElementById('{{ $selectId }}-label');
        const input = document.getElementById('{{ $selectId }}');

        if (!trigger || !menu) return;

        function toggleMenu(open) {
            const shouldOpen = open !== undefined ? open : menu.classList.contains('hidden');
            if (shouldOpen) {
                menu.classList.remove('hidden');
                chevron.classList.add('rotate-180');
                trigger.setAttribute('aria-expanded', 'true');
            } else {
                menu.classList.add('hidden');
                chevron.classList.remove('rotate-180');
                trigger.setAttribute('aria-expanded', 'false');
            }
        }

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            toggleMenu();
        });

        menu.querySelectorAll('.ui-select-option').forEach(function (item) {
            item.addEventListener('click', function (e) {
                e.stopPropagation();
                const val = this.getAttribute('data-val');
                const text = this.querySelector('span')?.textContent?.trim() || val;

                input.value = val;
                label.textContent = text;
                input.dispatchEvent(new Event('change', {bubbles: true}));

                menu.querySelectorAll('.ui-select-option').forEach(function (opt) {
                    opt.classList.remove('bg-clinic-primary-light', 'text-clinic-primary');
                    opt.classList.add('text-clinic-text');
                    opt.setAttribute('aria-selected', 'false');
                    const chk = opt.querySelector('.ui-select-check');
                    if (chk) chk.classList.replace('opacity-100', 'opacity-0');
                });

                this.classList.add('bg-clinic-primary-light', 'text-clinic-primary');
                this.classList.remove('text-clinic-text');
                this.setAttribute('aria-selected', 'true');
                const activeChk = this.querySelector('.ui-select-check');
                if (activeChk) activeChk.classList.replace('opacity-0', 'opacity-100');

                toggleMenu(false);
            });
        });

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                toggleMenu(false);
            }
        });
    })();
</script>
