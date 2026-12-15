{{-- The list of patients who liked a story or a video. Opens from any button with
     data-likers-type (story|video) and data-likers-id. --}}
<div id="likers-sheet" class="hidden fixed inset-0 z-[120]" aria-hidden="true" role="dialog" aria-modal="true">
    <div data-likers-close class="absolute inset-0 bg-black/50"></div>
    <div class="absolute bottom-0 inset-x-0 bg-clinic-card rounded-t-3xl border-t border-clinic-border max-h-[70vh] flex flex-col pb-[env(safe-area-inset-bottom)]">
        <div class="p-4 flex items-center justify-between border-b border-clinic-border">
            <h3 class="text-sm font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-rose-500 text-[20px]" style="font-variation-settings:'FILL' 1">favorite</span>
                <span>{{ __('المعجبون') }}</span>
            </h3>
            <button type="button" data-likers-close class="w-9 h-9 rounded-xl bg-clinic-bg-subtle flex items-center justify-center text-clinic-text" aria-label="{{ __('إغلاق') }}">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>
        <ul id="likers-list" class="overflow-y-auto p-3 space-y-2"></ul>
    </div>
</div>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const sheet = document.getElementById('likers-sheet');
    const list = document.getElementById('likers-list');
    if (!sheet || sheet.dataset.ready) return;
    sheet.dataset.ready = '1';
    const texts = { loading: @json(__('جاري التحميل...')), empty: @json(__('لا توجد إعجابات بعد.')), failed: @json(__('تعذر تحميل القائمة. حاول مرة أخرى.')) };
    const base = @json(url('/mobile/doctor-admin/media-likers'));
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const note = (t) => { list.innerHTML = `<li class="text-center text-xs text-clinic-muted py-6">${esc(t)}</li>`; };
    const close = () => { sheet.classList.add('hidden'); sheet.setAttribute('aria-hidden', 'true'); };
    sheet.querySelectorAll('[data-likers-close]').forEach((el) => el.addEventListener('click', close));
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-likers-type]');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        sheet.classList.remove('hidden');
        sheet.setAttribute('aria-hidden', 'false');
        note(texts.loading);
        try {
            const res = await fetch(`${base}/${btn.dataset.likersType}/${btn.dataset.likersId}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error();
            if (!json.data.length) return note(texts.empty);
            list.innerHTML = json.data.map((p) => `
                <li class="flex items-center gap-3 bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/60">
                    <span class="w-9 h-9 rounded-full bg-rose-500/10 text-rose-500 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]" style="font-variation-settings:'FILL' 1">favorite</span></span>
                    <span class="flex-1 min-w-0 text-xs font-black text-clinic-text truncate">${esc(p.name)}</span>
                    <span class="text-[10px] text-clinic-muted font-bold shrink-0">${esc(p.when)}</span>
                </li>`).join('');
        } catch {
            note(texts.failed);
        }
    }, true);
})();
</script>
