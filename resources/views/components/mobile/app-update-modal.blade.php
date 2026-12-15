{{--
    ==============================================================================
    🚀 App Update & Force Upgrade Modal (RTL, Pure Tailwind CSS)
    Seamlessly presents required or recommended mobile app updates from AppVersion API.
    ==============================================================================
--}}
<div id="app-update-modal"
     role="dialog"
     aria-modal="true"
     aria-hidden="true"
     class="fixed inset-0 z-[999] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md opacity-0 pointer-events-none transition-all duration-300"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <div id="app-update-modal-card"
         class="w-full max-w-sm bg-clinic-card border border-clinic-border rounded-3xl p-6 shadow-2xl text-center space-y-4 transform scale-95 transition-all duration-300 relative overflow-hidden">

        <!-- Ambient Glow -->
        <div class="absolute -top-12 start-1/2 -translate-x-1/2 w-40 h-40 bg-clinic-primary/15 rounded-full blur-2xl pointer-events-none"></div>

        <!-- Update Icon -->
        <div class="relative inline-flex items-center justify-center">
            <div id="app-update-icon-wrapper" class="w-20 h-20 rounded-3xl bg-clinic-primary/10 border border-clinic-primary/20 flex items-center justify-center shadow-lg shadow-clinic-primary/10 mx-auto">
                <span id="app-update-icon" class="material-symbols-outlined text-[42px] text-clinic-primary animate-pulse">system_update</span>
            </div>
            <span id="app-update-force-badge" class="hidden absolute -bottom-1 -end-1 px-2 py-0.5 rounded-full bg-rose-500 text-white text-[9px] font-black shadow-xs">
                {{ __('mobile.updates.mandatory_badge') }}
            </span>
        </div>

        <!-- Titles & Content -->
        <div class="space-y-1.5 relative z-10">
            <h3 id="app-update-modal-title" class="text-base font-black text-clinic-text">
                {{ __('mobile.updates.new_update_title') }}
            </h3>
            <p id="app-update-modal-msg" class="text-xs font-semibold text-clinic-muted leading-relaxed max-w-[280px] mx-auto">
                {{ __('mobile.updates.default_update_msg') }}
            </p>
        </div>

        <!-- Versions Details -->
        <div class="flex items-center justify-center gap-2 py-2 px-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 text-[11px] font-bold text-clinic-muted">
            <span>{{ __('mobile.updates.current_version') }} <span id="app-update-client-version" class="font-mono text-clinic-text">1.0.0</span></span>
            <span>{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
            <span>{{ __('mobile.updates.new_version') }} <span id="app-update-latest-version" class="font-mono text-clinic-primary font-black">1.1.0</span></span>
        </div>

        <!-- Actions -->
        <div class="space-y-2.5 pt-2">
            <a id="app-update-modal-store-btn"
               href="#"
               target="_blank"
               rel="noopener noreferrer"
               class="w-full py-3 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span id="app-update-btn-label">{{ __('mobile.updates.update_now') }}</span>
            </a>

            <button id="app-update-modal-dismiss-btn"
                    type="button"
                    class="w-full py-2.5 px-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-transparent text-clinic-muted hover:text-clinic-text text-xs font-bold transition-all cursor-pointer">
                {{ __('mobile.updates.remind_later') }}
            </button>
        </div>

        <p id="app-update-force-notice" class="hidden text-[10px] text-rose-500 font-bold">
            {{ __('mobile.updates.force_notice') }}
        </p>
    </div>
</div>

{{-- 🚀 Standalone Auto-Boot Version Check Runner --}}
<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    function resolveClientPlatform() {
        if (typeof navigator === 'undefined') return 'android';
        var ua = navigator.userAgent || '';
        if (/android/i.test(ua)) return 'android';
        if (/iPad|iPhone|iPod/.test(ua) && !window.MSStream) return 'ios';
        return 'android';
    }

    function resolveAppIdentity() {
        var versionMeta = document.querySelector('meta[name="app-version"]');
        var buildMeta = document.querySelector('meta[name="app-build-id"]');
        return {
            appVersion: versionMeta ? versionMeta.content : '1.0.0',
            buildId: buildMeta ? buildMeta.content : '1'
        };
    }

    async function executeVersionCheck() {
        var modal = document.getElementById('app-update-modal');
        if (!modal) return;

        try {
            var identity = resolveAppIdentity();
            var platform = resolveClientPlatform();
            var appType = window.location.pathname.indexOf('/doctor-admin') !== -1 ? 'doctor' : 'patient';

            var checkUrl = '/api/v1/app/version-check?platform=' + encodeURIComponent(platform) +
                           '&version=' + encodeURIComponent(identity.appVersion) +
                           '&app_type=' + encodeURIComponent(appType);

            var res = await fetch(checkUrl, {
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) return;
            var json = await res.json();
            if (!json || !json.success || !json.data) return;

            var data = json.data;
            var isForce = Boolean(data.force_update);
            var isAvailable = Boolean(data.update_available);
            var latestVer = data.latest_version || identity.appVersion;
            var clientVer = data.client_version || identity.appVersion;
            var storeUrl = data.store_url || '#';
            var title = data.title || (isForce ? @js(__('mobile.updates.mandatory_update_title')) : @js(__('mobile.updates.new_update_title')));
            var message = data.message || (isForce
                ? @js(__('mobile.updates.mandatory_update_msg'))
                : @js(__('mobile.updates.optional_update_msg')));

            if (!isAvailable && !isForce) {
                return;
            }

            // For optional updates, "later" snoozes this version for a day. localStorage survives the
            // full reloads the app shell does (language/theme change), sessionStorage does not.
            var snoozeKey = 'myclinic_update_snoozed_until_' + latestVer;
            var snoozedUntil = 0;
            try { snoozedUntil = parseInt(localStorage.getItem(snoozeKey) || '0', 10) || 0; } catch (e) {}
            if (!isForce && snoozedUntil > Date.now()) {
                return;
            }

            // Populate UI elements
            var titleEl = document.getElementById('app-update-modal-title');
            var msgEl = document.getElementById('app-update-modal-msg');
            var clientVerEl = document.getElementById('app-update-client-version');
            var latestVerEl = document.getElementById('app-update-latest-version');
            var storeBtn = document.getElementById('app-update-modal-store-btn');
            var dismissBtn = document.getElementById('app-update-modal-dismiss-btn');
            var forceBadge = document.getElementById('app-update-force-badge');
            var forceNotice = document.getElementById('app-update-force-notice');
            var icon = document.getElementById('app-update-icon');

            if (titleEl) titleEl.textContent = title;
            if (msgEl) msgEl.textContent = message;
            if (clientVerEl) clientVerEl.textContent = clientVer;
            if (latestVerEl) latestVerEl.textContent = latestVer;

            if (storeBtn) {
                storeBtn.href = storeUrl;
                if (!storeUrl || storeUrl === '#') {
                    storeBtn.onclick = function(e) {
                        e.preventDefault();
                        window.appAlert(@js(__('mobile.updates.store_url_unavailable')));
                    };
                }
            }

            if (isForce) {
                if (forceBadge) forceBadge.classList.remove('hidden');
                if (forceNotice) forceNotice.classList.remove('hidden');
                if (dismissBtn) dismissBtn.classList.add('hidden');
                if (icon) {
                    icon.classList.remove('text-clinic-primary');
                    icon.classList.add('text-rose-500');
                }
                // Prevent escape or backdrop dismiss
                modal.onclick = function(e) {
                    e.stopPropagation();
                };
            } else {
                if (forceBadge) forceBadge.classList.add('hidden');
                if (forceNotice) forceNotice.classList.add('hidden');
                if (dismissBtn) {
                    dismissBtn.classList.remove('hidden');
                    dismissBtn.onclick = function() {
                        try { localStorage.setItem(snoozeKey, String(Date.now() + 24 * 60 * 60 * 1000)); } catch (e) {}
                        modal.classList.remove('opacity-100', 'pointer-events-auto');
                        modal.classList.add('opacity-0', 'pointer-events-none');
                        modal.setAttribute('aria-hidden', 'true');
                    };
                }
            }

            // Display modal
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            modal.setAttribute('aria-hidden', 'false');

            var card = document.getElementById('app-update-modal-card');
            if (card) {
                card.classList.remove('scale-95');
                card.classList.add('scale-100');
            }

        } catch (err) {
            console.warn('[AppVersionCheck] Background check skipped:', err);
        }
    }

    window.checkAppVersion = executeVersionCheck;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(executeVersionCheck, 600);
        });
    } else {
        setTimeout(executeVersionCheck, 600);
    }
})();
</script>
