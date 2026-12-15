<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('كوبونات الخصم والعروض الترويجية') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('كوبونات الخصم والعروض')" :subtitle="__('إدارة أكواد الخصم والعروض الترويجية للحجوزات')" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-32 text-start">
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <span id="coupon-active-count" class="text-xs font-mono font-black text-clinic-primary block">0</span>
                    <span class="text-[9px] text-clinic-muted font-bold">{{ __('كوبونات نشطة') }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <span id="coupon-use-count" class="text-xs font-mono font-black text-emerald-600 dark:text-emerald-400 block">0</span>
                    <span class="text-[9px] text-clinic-muted font-bold">{{ __('مرة استخدام') }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <span id="coupon-total-count" class="text-xs font-mono font-black text-clinic-primary block">0</span>
                    <span class="text-[9px] text-clinic-muted font-bold">{{ __('إجمالي الكوبونات') }}</span>
                </div>
            </div>

            <div id="coupons-list" class="space-y-3" aria-live="polite">
                <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border text-center text-xs text-clinic-muted">{{ __('جاري تحميل الكوبونات...') }}</div>
            </div>

            <div class="pt-2">
                <button type="button" data-on-click="openAddCouponModal()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>{{ __('إنشاء كود خصم ترويجي جديد') }}</span>
                </button>
            </div>
        </div>

        <div id="add-coupon-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="add-coupon-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 text-start">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">redeem</span>
                        <h3 id="coupon-modal-title" class="text-xs font-black text-clinic-text">{{ __('إنشاء كود خصم جديد') }}</h3>
                    </div>
                    <button type="button" data-on-click="closeAddCouponModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center"><span class="material-symbols-outlined text-[16px]">close</span></button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="coupon-code-input" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('كود الخصم') }}</label>
                        <input id="coupon-code-input" type="text" maxlength="50" placeholder="{{ __('مثال: CARE2026') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left uppercase" dir="ltr" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="coupon-type-input" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('نوع الخصم') }}</label>
                            <select id="coupon-type-input" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option value="fixed">{{ __('مبلغ ثابت (ج.م)') }}</option>
                                <option value="percentage">{{ __('نسبة مئوية (%)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="coupon-val-input" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('قيمة الخصم') }}</label>
                            <input id="coupon-val-input" type="number" min="0.01" step="0.01" placeholder="50" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="coupon-start-input" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('تاريخ البداية') }}</label>
                            <input id="coupon-start-input" type="date" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>
                        <div>
                            <label for="coupon-exp-input" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('تاريخ الانتهاء') }}</label>
                            <input id="coupon-exp-input" type="date" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>
                    </div>
                    <div>
                        <label for="coupon-max-uses-input" class="text-[10px] font-black text-clinic-muted block mb-1">{{ __('الحد الأقصى للاستخدام (اختياري)') }}</label>
                        <input id="coupon-max-uses-input" type="number" min="1" step="1" placeholder="{{ __('بدون حد') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" />
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" id="submit-coupon-btn" data-on-click="submitCoupon()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98">{{ __('حفظ الكوبون') }}</button>
                    <button type="button" data-on-click="closeAddCouponModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text">{{ __('إلغاء') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (() => {
            const apiUrl = '/api/v1/doctor-admin/coupons';
            const clinicId = document.querySelector('meta[name="clinic-id"]')?.content || @json($data['clinic_id'] ?? session('active_clinic_id'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let coupons = [];
            let editingId = null;

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);
            const headers = () => ({ 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Clinic-ID': String(clinicId || '') });
            const showMessage = (message, type = 'error') => window.showToast?.(message, type);

            async function request(path = '', options = {}) {
                const response = await fetch(apiUrl + path, { ...options, headers: { ...headers(), ...(options.headers || {}) } });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || result.success === false) throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر تنفيذ الطلب.')) }});
                return result.data;
            }

            function render() {
                const list = document.getElementById('coupons-list');
                const active = coupons.filter((coupon) => coupon.is_active).length;
                const uses = coupons.reduce((sum, coupon) => sum + Number(coupon.used_count || 0), 0);
                document.getElementById('coupon-active-count').textContent = active;
                document.getElementById('coupon-use-count').textContent = uses;
                document.getElementById('coupon-total-count').textContent = coupons.length;

                if (!coupons.length) {
                    list.innerHTML = {{ \Illuminate\Support\Js::from(__('<div class="bg-clinic-card rounded-2xl p-5 border border-clinic-border text-center text-xs text-clinic-muted">لا توجد كوبونات حتى الآن. أنشئ أول كود خصم للعيادة.</div>')) }};
                    return;
                }

                list.innerHTML = coupons.map((coupon) => {
                    const discount = coupon.discount_type === 'percentage' ? `${ {{ \Illuminate\Support\Js::from(__('خصم')) }} } ${coupon.discount_value}%` : `${ {{ \Illuminate\Support\Js::from(__('خصم')) }} } ${coupon.discount_value} ${ {{ \Illuminate\Support\Js::from(__('ج.م')) }} }`;
                    const expiry = coupon.expires_at || {{ \Illuminate\Support\Js::from(__('بدون تاريخ انتهاء')) }};
                    const activeClass = coupon.is_active ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-slate-500/10 text-slate-500 border-slate-500/20';
                    const statusLabel = coupon.is_active ? {{ \Illuminate\Support\Js::from(__('نشط')) }} : {{ \Illuminate\Support\Js::from(__('معطل')) }};
                    const toggleLabel = coupon.is_active ? {{ \Illuminate\Support\Js::from(__('إيقاف مؤقت')) }} : {{ \Illuminate\Support\Js::from(__('تفعيل')) }};
                    const shareText = encodeURIComponent(`${ {{ \Illuminate\Support\Js::from(__('استخدم كود خصم')) }} } ${coupon.code} ${ {{ \Illuminate\Support\Js::from(__('للحصول على')) }} } ${discount}`);
                    return `<article class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all" data-coupon-id="${coupon.id}">
                        <div class="flex items-start justify-between"><div class="space-y-1"><div class="flex items-center gap-2"><span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-xl border border-clinic-primary/20 inline-block tracking-wider">${escapeHtml(coupon.code)}</span><button type="button" data-action="copy" data-id="${coupon.id}" class="w-6 h-6 rounded-lg bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary flex items-center justify-center" title="${ {{ \Illuminate\Support\Js::from(__('نسخ الكود')) }} }"><span class="material-symbols-outlined text-[14px]">content_copy</span></button></div><h5 class="text-xs font-black text-clinic-text pt-0.5">${escapeHtml(discount)}</h5></div><span class="text-[9px] font-bold px-2.5 py-1 rounded-full border shrink-0 ${activeClass}">${statusLabel}</span></div>
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 flex items-center justify-between text-[10px]"><span class="text-clinic-muted">${ {{ \Illuminate\Support\Js::from(__('الاستخدام:')) }} } <strong class="font-mono text-clinic-text">${Number(coupon.used_count || 0)}</strong></span><span class="text-clinic-muted">${ {{ \Illuminate\Support\Js::from(__('ينتهي:')) }} } <strong class="font-mono text-clinic-text">${escapeHtml(expiry)}</strong></span></div>
                        <div class="pt-1 flex items-center justify-between border-t border-clinic-border/50 text-[10px]"><a href="https://wa.me/?text=${shareText}" target="_blank" rel="noopener" class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 hover:underline"><span class="material-symbols-outlined text-[15px]">share</span><span>${ {{ \Illuminate\Support\Js::from(__('مشاركة واتساب')) }} }</span></a><div class="flex items-center gap-2"><button type="button" data-action="toggle" data-id="${coupon.id}" class="text-rose-500 font-bold hover:underline">${toggleLabel}</button><span>•</span><button type="button" data-action="edit" data-id="${coupon.id}" class="text-clinic-text font-bold hover:underline">${ {{ \Illuminate\Support\Js::from(__('تعديل')) }} }</button><span>•</span><button type="button" data-action="delete" data-id="${coupon.id}" class="text-rose-500 font-bold hover:underline">${ {{ \Illuminate\Support\Js::from(__('حذف')) }} }</button></div></div>
                    </article>`;
                }).join('');
            }

            async function loadCoupons() {
                try {
                    const data = await request();
                    coupons = Array.isArray(data) ? data : (data?.coupons || []);
                    render();
                } catch (error) {
                    document.getElementById('coupons-list').innerHTML = {{ \Illuminate\Support\Js::from(__('<div class="bg-clinic-card rounded-2xl p-4 border border-rose-500/30 text-center text-xs text-rose-500">تعذر تحميل الكوبونات. تحقق من اتصالك ثم أعد تحميل الصفحة.</div>')) }};
                    showMessage(error.message);
                }
            }

            function openModal(coupon = null) {
                editingId = coupon?.id ?? null;
                document.getElementById('coupon-modal-title').textContent = coupon ? {{ \Illuminate\Support\Js::from(__('تعديل الكوبون')) }} : {{ \Illuminate\Support\Js::from(__('إنشاء كود خصم جديد')) }};
                document.getElementById('coupon-code-input').value = coupon?.code || '';
                document.getElementById('coupon-type-input').value = coupon?.discount_type || 'fixed';
                document.getElementById('coupon-val-input').value = coupon?.discount_value ?? '';
                document.getElementById('coupon-start-input').value = coupon?.start_date || '';
                document.getElementById('coupon-exp-input').value = coupon?.expires_at || '';
                document.getElementById('coupon-max-uses-input').value = coupon?.max_uses ?? '';
                const modal = document.getElementById('add-coupon-modal');
                const card = document.getElementById('add-coupon-card');
                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => { card.classList.remove('translate-y-full'); card.classList.add('translate-y-0'); }, 10);
            }

            window.openAddCouponModal = () => openModal();
            window.closeAddCouponModal = () => {
                const modal = document.getElementById('add-coupon-modal');
                const card = document.getElementById('add-coupon-card');
                card.classList.remove('translate-y-0');
                card.classList.add('translate-y-full');
                setTimeout(() => { modal.classList.remove('opacity-100', 'pointer-events-auto'); modal.classList.add('opacity-0', 'pointer-events-none'); }, 300);
            };

            window.submitCoupon = async () => {
                const button = document.getElementById('submit-coupon-btn');
                const payload = {
                    code: document.getElementById('coupon-code-input').value.trim().toUpperCase(),
                    discount_type: document.getElementById('coupon-type-input').value,
                    discount_value: document.getElementById('coupon-val-input').value,
                    start_date: document.getElementById('coupon-start-input').value || null,
                    expires_at: document.getElementById('coupon-exp-input').value || null,
                    max_uses: document.getElementById('coupon-max-uses-input').value || null,
                };
                if (!payload.code || !payload.discount_value) return showMessage({{ \Illuminate\Support\Js::from(__('أدخل كود الخصم وقيمته.')) }}, 'warning');
                button.disabled = true;
                try {
                    const updated = await request(editingId ? `/${editingId}` : '', { method: editingId ? 'PUT' : 'POST', body: JSON.stringify(payload) });
                    showMessage(editingId ? {{ \Illuminate\Support\Js::from(__('تم تحديث الكوبون بنجاح.')) }} : {{ \Illuminate\Support\Js::from(__('تم إنشاء الكوبون بنجاح.')) }}, 'success');
                    window.closeAddCouponModal();
                    if (editingId) coupons = coupons.map((coupon) => coupon.id === editingId ? updated : coupon);
                    else coupons.unshift(updated);
                    render();
                } catch (error) {
                    showMessage(error.message);
                } finally {
                    button.disabled = false;
                }
            };

            document.getElementById('coupons-list').addEventListener('click', async (event) => {
                const button = event.target.closest('button[data-action]');
                if (!button) return;
                const id = Number(button.dataset.id);
                const coupon = coupons.find((item) => Number(item.id) === id);
                if (!coupon) return;
                if (button.dataset.action === 'copy') {
                    try { await navigator.clipboard.writeText(coupon.code); showMessage(`${ {{ \Illuminate\Support\Js::from(__('تم نسخ الكود:')) }} } ${coupon.code}`, 'success'); }
                    catch { showMessage({{ \Illuminate\Support\Js::from(__('تعذر نسخ الكود.')) }}, 'error'); }
                } else if (button.dataset.action === 'edit') {
                    openModal(coupon);
                } else if (button.dataset.action === 'toggle') {
                    try {
                        const updated = await request(`/${id}/toggle-status`, { method: 'PATCH', body: JSON.stringify({}) });
                        coupons = coupons.map((item) => item.id === id ? updated : item);
                        render();
                        showMessage({{ \Illuminate\Support\Js::from(__('تم تحديث حالة الكوبون.')) }}, 'success');
                    } catch (error) { showMessage(error.message); }
                } else if (button.dataset.action === 'delete' && await window.appConfirm({{ \Illuminate\Support\Js::from(__('هل تريد حذف هذا الكوبون؟')) }})) {
                    try {
                        await request(`/${id}`, { method: 'DELETE' });
                        coupons = coupons.filter((item) => item.id !== id);
                        render();
                        showMessage({{ \Illuminate\Support\Js::from(__('تم حذف الكوبون.')) }}, 'success');
                    } catch (error) { showMessage(error.message); }
                }
            });

            loadCoupons();
        })();
    </script>
</x-mobile.layout>
