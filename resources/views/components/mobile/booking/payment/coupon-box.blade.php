<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3" id="coupon-box-wrapper">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">sell</span>
            <span>كوبون الخصم أو كود التخفيض</span>
        </h4>
        <span id="coupon-status-badge" class="hidden text-[9px] text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">
            مفعل 🎉
        </span>
    </div>

    <!-- Input Row -->
    <div class="flex items-center gap-2">
        <div class="relative flex-1">
            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-[18px] text-clinic-muted pointer-events-none">
                local_activity
            </span>
            <input type="text"
                   id="coupon-input"
                   placeholder="أدخل كود الكوبون (مثال DLINIC50)"
                   class="w-full bg-clinic-bg-subtle/80 border border-clinic-border rounded-2xl py-2.5 pr-9 pl-3 text-xs font-bold text-clinic-text placeholder:text-clinic-muted placeholder:font-normal focus:outline-hidden focus:border-clinic-primary transition-all font-mono uppercase tracking-wider text-right" />
        </div>
        <button type="button"
                id="apply-coupon-btn"
                class="px-4 py-2.5 bg-clinic-primary text-white text-xs font-black rounded-2xl hover:bg-clinic-primary-hover active:scale-95 transition-all shadow-xs cursor-pointer shrink-0">
            تطبيق
        </button>
    </div>

    <!-- Quick Sample Suggestions -->
    <div class="flex items-center gap-1.5 pt-0.5 text-[10px]" id="coupon-suggestions">
        <span class="text-clinic-muted font-bold">كوبونات متاحة:</span>
        <button type="button" class="coupon-chip px-2 py-0.5 bg-clinic-primary-light/60 dark:bg-clinic-primary/10 text-clinic-primary font-mono font-bold rounded-lg border border-clinic-primary/20 hover:border-clinic-primary active:scale-95 transition-all cursor-pointer" data-code="DLINIC50">
            DLINIC50 — خصم 50 ج.م
        </button>
    </div>
</div>

<script>
(function() {
    const couponInput = document.getElementById('coupon-input');
    const applyBtn = document.getElementById('apply-coupon-btn');
    const statusBadge = document.getElementById('coupon-status-badge');
    const chips = document.querySelectorAll('.coupon-chip');

    let isApplied = false;

    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            if (couponInput) {
                couponInput.value = chip.dataset.code;
                applyCoupon();
            }
        });
    });

    if (applyBtn) {
        applyBtn.addEventListener('click', () => {
            if (isApplied) {
                removeCoupon();
            } else {
                applyCoupon();
            }
        });
    }

    function applyCoupon() {
        const code = (couponInput?.value || '').trim().toUpperCase();
        if (!code) {
            if (window.showToast) window.showToast('يرجى كتابة كود الكوبون أولاً', 'warning');
            return;
        }

        if (code === 'DLINIC50' || code === 'SAVE50' || code === 'HEALTH20') {
            isApplied = true;
            if (statusBadge) statusBadge.classList.remove('hidden');
            if (couponInput) {
                couponInput.disabled = true;
                couponInput.classList.add('border-emerald-500', 'bg-emerald-500/5');
            }
            if (applyBtn) {
                applyBtn.textContent = 'إلغاء';
                applyBtn.className = 'px-4 py-2.5 bg-rose-500 text-white text-xs font-black rounded-2xl hover:bg-rose-600 active:scale-95 transition-all shadow-xs cursor-pointer shrink-0';
            }

            window.dispatchEvent(new CustomEvent('payment:coupon-applied', {
                detail: { code: code, discountAmount: 50 }
            }));

            if (window.showToast) window.showToast('تم تطبيق كود الخصم بنجاح! تم خصم 50 ج.م 🎉', 'success');
        } else {
            if (window.showToast) window.showToast('كود الكوبون غير صحيح أو منتهي الصلاحية', 'error');
        }
    }

    function removeCoupon() {
        isApplied = false;
        if (statusBadge) statusBadge.classList.add('hidden');
        if (couponInput) {
            couponInput.disabled = false;
            couponInput.value = '';
            couponInput.classList.remove('border-emerald-500', 'bg-emerald-500/5');
        }
        if (applyBtn) {
            applyBtn.textContent = 'تطبيق';
            applyBtn.className = 'px-4 py-2.5 bg-clinic-primary text-white text-xs font-black rounded-2xl hover:bg-clinic-primary-hover active:scale-95 transition-all shadow-xs cursor-pointer shrink-0';
        }

        window.dispatchEvent(new CustomEvent('payment:coupon-removed', {
            detail: { discountAmount: 50 }
        }));

        if (window.showToast) window.showToast('تم إلغاء كود الخصم', 'info');
    }
})();
</script>
