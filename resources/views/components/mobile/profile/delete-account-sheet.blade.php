<div id="delete-account-sheet" class="hidden absolute inset-0 z-[100] flex items-end justify-center" role="dialog" aria-modal="true" aria-labelledby="delete-account-title">
    <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs" data-on-click="document.getElementById('delete-account-sheet').classList.add('hidden')"></div>
    <div class="relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[28px] p-5 space-y-3 text-start animate-slideUp">
        <div class="flex items-center gap-2">
            <div class="w-9 h-9 rounded-xl bg-red-500/10 text-red-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px]">warning</span>
            </div>
            <h3 id="delete-account-title" class="text-sm font-black text-clinic-text">{{ __('حذف حسابك نهائياً؟') }}</h3>
        </div>
        <p class="text-xs font-bold text-clinic-muted leading-relaxed">
            {{ __('سيتم حذف حسابك وبياناتك الشخصية من التطبيق بعد مراجعة الطلب، ولن تتمكن من استرجاعها. قد تحتفظ العيادة ببعض السجلات الطبية والمالية للمدة التي يفرضها القانون.') }}
        </p>
        <div class="grid grid-cols-2 gap-2">
            <button type="button" data-on-click="document.getElementById('delete-account-sheet').classList.add('hidden')"
                    class="py-3 rounded-2xl border border-clinic-border bg-clinic-bg-subtle text-clinic-text text-xs font-black cursor-pointer">{{ __('إلغاء') }}</button>
            <button type="button" id="delete-account-confirm"
                    class="py-3 rounded-2xl bg-rose-600 text-white text-xs font-black cursor-pointer disabled:opacity-60">{{ __('حذف حسابي') }}</button>
        </div>
    </div>
</div>

@push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        (() => {
            const btn = document.getElementById('delete-account-confirm');
            if (!btn) return;
            const toast = (message, type = 'success') => window.showToast ? window.showToast({ type, message, duration: 4000 }) : (window.appAlert || window.alert)(message);
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                try {
                    const res = await fetch(@js(route('mobile.profile.delete-account')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token()),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    let data = {};
                    try { data = await res.json(); } catch (_) {}
                    if (!res.ok) {
                        toast(data.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ، حاول مرة أخرى.')) }}, 'error');
                        btn.disabled = false;
                        return;
                    }
                    toast(data.message);
                    setTimeout(() => location.reload(), 900);
                } catch (_) {
                    toast({{ \Illuminate\Support\Js::from(__('حدث خطأ، حاول مرة أخرى.')) }}, 'error');
                    btn.disabled = false;
                }
            });
        })();
    </script>
@endpush
