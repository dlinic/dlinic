@props([
    'methods' => [],
    'selectedMethodId' => 'card',
    'name' => 'payment_method',
])

{{--
    ==============================================================================
    🌟 Booking Payment Methods Selector Component (1px Border strictly)
    Custom animated radio indicator, brand-aligned icons, and active styling.
    ==============================================================================
--}}
<div class="space-y-2.5" id="payment-methods-group">
    <div class="flex items-center justify-between px-1">
        <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">account_balance_wallet</span>
            <span>اختر طريقة السداد</span>
        </h4>
        <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
            دفع آمن 🔒
        </span>
    </div>

    <div class="space-y-2" id="payment-methods-list">
        @foreach ($methods as $method)
            @php
                $isSelected = $method['id'] === $selectedMethodId;
            @endphp
            <label
                class="payment-method-card bg-clinic-card rounded-2xl p-3.5 flex items-center justify-between cursor-pointer transition-all duration-200 select-none {{ $isSelected ? 'border border-clinic-primary bg-clinic-primary-light/30 dark:bg-clinic-primary/10 shadow-xs' : 'border border-clinic-border hover:border-clinic-primary/40' }}"
                data-method-id="{{ $method['id'] }}">

                <!-- Right side: Radio + Icon + Info -->
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Custom Radio Indicator -->
                    <div
                        class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 transition-colors payment-radio-circle {{ $isSelected ? 'border-clinic-primary bg-clinic-primary' : 'border-slate-300 dark:border-slate-600 bg-transparent' }}">
                        <div class="w-2 h-2 rounded-full bg-white transition-opacity payment-radio-dot {{ $isSelected ? 'opacity-100' : 'opacity-0' }}"></div>
                    </div>

                    <!-- Hidden native radio input for accessibility & form submission -->
                    <input type="radio"
                           name="{{ $name }}"
                           value="{{ $method['id'] }}"
                           class="sr-only payment-native-radio"
                        @checked($isSelected) />

                    <!-- Method Icon Box -->
                    <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 shadow-2xs">
                        <span class="material-symbols-outlined text-[20px]">{{ $method['icon'] }}</span>
                    </div>

                    <!-- Method Title and Subtitle -->
                    <div class="min-w-0">
                        <h5 class="text-xs font-black text-clinic-text truncate leading-tight">{{ $method['title'] }}</h5>
                        <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">{{ $method['badge'] }}</span>
                    </div>
                </div>

                <!-- Left side: Navigation Arrow -->
                <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">chevron_left</span>
            </label>
        @endforeach
    </div>
</div>

<script>
    (function () {
        const group = document.getElementById('payment-methods-list');
        if (!group) return;

        const cards = group.querySelectorAll('.payment-method-card');
        cards.forEach(function (card) {
            card.addEventListener('click', function () {
                cards.forEach(function (c) {
                    c.classList.remove('border-clinic-primary', 'bg-clinic-primary-light/30', 'dark:bg-clinic-primary/10', 'shadow-xs');
                    c.classList.add('border-clinic-border');

                    const circle = c.querySelector('.payment-radio-circle');
                    if (circle) {
                        circle.classList.remove('border-clinic-primary', 'bg-clinic-primary');
                        circle.classList.add('border-slate-300', 'dark:border-slate-600', 'bg-transparent');
                    }

                    const dot = c.querySelector('.payment-radio-dot');
                    if (dot) dot.classList.replace('opacity-100', 'opacity-0');

                    const radio = c.querySelector('.payment-native-radio');
                    if (radio) radio.checked = false;
                });

                this.classList.remove('border-clinic-border');
                this.classList.add('border-clinic-primary', 'bg-clinic-primary-light/30', 'dark:bg-clinic-primary/10', 'shadow-xs');

                const activeCircle = this.querySelector('.payment-radio-circle');
                if (activeCircle) {
                    activeCircle.classList.remove('border-slate-300', 'dark:border-slate-600', 'bg-transparent');
                    activeCircle.classList.add('border-clinic-primary', 'bg-clinic-primary');
                }

                const activeDot = this.querySelector('.payment-radio-dot');
                if (activeDot) activeDot.classList.replace('opacity-0', 'opacity-100');

                const activeRadio = this.querySelector('.payment-native-radio');
                if (activeRadio) {
                    activeRadio.checked = true;
                    activeRadio.dispatchEvent(new Event('change', {bubbles: true}));
                }
            });
        });
    })();
</script>
