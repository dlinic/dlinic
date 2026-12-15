{{-- Some phone makers (OPPO, Realme, OnePlus, Xiaomi, vivo, Huawei/Honor) close apps in the
     background to save battery, so pushes stop arriving once the app is swiped away. This sheet
     shows the owner, once, the steps for their phone; settings keep a link to open it again. --}}
@php($bgGuide = __('mobile.background_guide'))
<div id="bg-guide-sheet" class="fixed inset-0 z-[90] hidden" role="dialog" aria-modal="true" aria-labelledby="bg-guide-title">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-xs" data-bg-guide-close></div>
    <div class="absolute inset-x-0 bottom-0 max-w-md mx-auto bg-clinic-card rounded-t-3xl border-t border-clinic-border shadow-2xl p-5 pb-safe-action text-start max-h-[85vh] overflow-y-auto">
        <div class="w-10 h-1 rounded-full bg-clinic-border mx-auto mb-4"></div>
        <div class="flex items-start gap-3 mb-3">
            <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[22px]">notifications_active</span>
            </div>
            <h3 id="bg-guide-title" class="text-sm font-black text-clinic-text leading-snug pt-1">{{ $bgGuide['title'] }}</h3>
        </div>
        <p id="bg-guide-intro" class="text-xs text-clinic-muted leading-relaxed mb-3"></p>
        <ol id="bg-guide-steps" class="space-y-2.5 mb-3"></ol>
        <p class="text-[10px] text-clinic-muted mb-4">{{ $bgGuide['note'] }}</p>
        <div class="flex gap-2">
            <button type="button" id="bg-guide-done" class="flex-1 py-3 rounded-2xl bg-clinic-primary text-white text-xs font-black shadow-xs active:scale-[0.98] transition-transform">{{ $bgGuide['done'] }}</button>
            <button type="button" id="bg-guide-later" class="px-4 py-3 rounded-2xl bg-clinic-bg-subtle text-clinic-text text-xs font-bold border border-clinic-border active:scale-[0.98] transition-transform">{{ $bgGuide['later'] }}</button>
        </div>
    </div>
</div>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    if (window.openBackgroundGuide) return;

    const TEXT = @json($bgGuide);
    const DONE_KEY = 'dlinic_bg_guide_done_v1';
    const LATER_KEY = 'dlinic_bg_guide_later_until';

    // The app's own WebView adds "DlinicApp"; the phone model sits between "Android NN;" and "Build/".
    const ua = navigator.userAgent || '';
    const inApp = /DlinicApp|NativePHP/i.test(ua);
    const model = ((ua.match(/Android [\d.]+; ([^;)]+?)(?: Build\/|;|\))/) || [])[1] || '').trim();

    function brandOf(m) {
        if (/^(OPPO|CPH\d{4}|P[A-H][A-Z]{2}\d{2})/i.test(m)) return { key: 'oppo', name: 'OPPO' };
        if (/^(RMX\d{4}|realme)/i.test(m)) return { key: 'oppo', name: 'Realme' };
        if (/^(ONEPLUS|(LE|NE|IN|KB|HD|GM|DN)\d{4})/i.test(m)) return { key: 'oppo', name: 'OnePlus' };
        if (/^(Redmi|POCO|Xiaomi|Mi \d|MI \d|M\d{4}[A-Z]\d{1,2}[A-Z]{1,3}|2\d{3}[0-9A-Z]{4,7})$/i.test(m) || /^(Redmi|POCO|Xiaomi)/i.test(m)) return { key: 'xiaomi', name: 'Xiaomi' };
        if (/^(vivo|V\d{4}[A-Z]?|I\d{4})$/i.test(m) || /^vivo/i.test(m)) return { key: 'vivo', name: 'vivo' };
        if (/^(HUAWEI|HONOR)/i.test(m) || /^[A-Z]{3}-[A-Z]{1,2}\d{1,2}[A-Z]?$/.test(m)) return { key: 'huawei', name: 'Huawei / Honor' };
        return null;
    }
    const brand = brandOf(model);

    const sheet = document.getElementById('bg-guide-sheet');
    if (!sheet) return;

    function render() {
        const key = brand ? brand.key : 'generic';
        const intro = brand ? String(TEXT.intro).replace(':brand', brand.name) : TEXT.intro_generic;
        document.getElementById('bg-guide-intro').textContent = intro;
        const list = document.getElementById('bg-guide-steps');
        list.innerHTML = '';
        Object.values(TEXT.steps[key] || TEXT.steps.generic).forEach((step, i) => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2.5 text-xs text-clinic-text leading-relaxed';
            const num = document.createElement('span');
            num.className = 'w-6 h-6 rounded-full bg-clinic-primary text-white text-[11px] font-black flex items-center justify-center shrink-0';
            num.textContent = String(i + 1);
            const body = document.createElement('span');
            body.className = 'pt-0.5';
            body.textContent = step;
            li.append(num, body);
            list.appendChild(li);
        });
    }

    function open() {
        render();
        sheet.classList.remove('hidden');
    }
    function close() {
        sheet.classList.add('hidden');
    }

    window.openBackgroundGuide = open;

    document.getElementById('bg-guide-done').addEventListener('click', () => {
        try { localStorage.setItem(DONE_KEY, '1'); } catch (e) {}
        close();
    });
    document.getElementById('bg-guide-later').addEventListener('click', () => {
        try { localStorage.setItem(LATER_KEY, String(Date.now() + 3 * 24 * 3600 * 1000)); } catch (e) {}
        close();
    });
    sheet.querySelectorAll('[data-bg-guide-close]').forEach(el => el.addEventListener('click', close));

    // Show it by itself only in the app, only on those phones, only on the home screens, once.
    function maybeAutoOpen() {
        if (!inApp || !brand) return;
        if (!/^\/mobile\/(home|doctor-admin\/dashboard)\/?$/.test(location.pathname)) return;
        try {
            if (localStorage.getItem(DONE_KEY)) return;
            if (Number(localStorage.getItem(LATER_KEY) || 0) > Date.now()) return;
        } catch (e) {}
        setTimeout(() => {
            if (sheet.classList.contains('hidden') && !document.querySelector('[role="dialog"]:not(.hidden):not(#bg-guide-sheet)')) open();
        }, 2500);
    }
    maybeAutoOpen();
    document.addEventListener('mobile:navigated', maybeAutoOpen);
})();
</script>
