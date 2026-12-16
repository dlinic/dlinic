@php
    $trialClinic = $clinic ?? null;
    $isDoctorHub = request()->is('mobile/doctor-admin*') || auth('staff')->check();
    $showTrialBar = $trialClinic && $isDoctorHub && ($trialClinic->isTrial() || $trialClinic->isAwaitingKycActivation());
    $trialBlockedMessage = session('trial_blocked');
    $subscriptionUrl = session('trial_subscription_url') ?: route('mobile.doctor-admin.subscription');
@endphp

@if ($showTrialBar && ! request()->routeIs('mobile.doctor-admin.subscription*'))
    <div class="dlinic-trial-bar bg-clinic-card z-50" id="dlinic-trial-bar">
    <div class="dlinic-trial-bar-inner px-3 py-2 border-b {{ $trialClinic->isAwaitingKycActivation() ? 'bg-amber-500/15 border-amber-500/30 text-amber-800 dark:text-amber-200' : 'bg-sky-500/15 border-sky-500/30 text-sky-800 dark:text-sky-200' }} flex items-center justify-between gap-2 text-[11px] font-black z-30" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="flex items-center gap-1.5 min-w-0">
            <span class="material-symbols-outlined text-[16px] shrink-0">{{ $trialClinic->isAwaitingKycActivation() ? 'verified_user' : 'science' }}</span>
            <span class="truncate">
                @if ($trialClinic->isAwaitingKycActivation())
                    {{ __('تم الدفع • بانتظار اعتماد أوراق النقابة') }}
                @elseif ($trialClinic->isExpiredTrial())
                    {{ __('انتهت التجربة المجانية — اشترك لتفعيل العيادة') }}
                @else
                    {{ __('تجربة مجانية • متبقي :days يوم', ['days' => $trialClinic->trialDaysRemaining() ?? 0]) }}
                @endif
            </span>
        </div>
        <a href="{{ route('mobile.doctor-admin.subscription') }}"
           class="px-2.5 py-1 rounded-xl bg-clinic-primary text-white text-[10px] font-black shrink-0 shadow-2xs hover:brightness-110 transition">
            {{ $trialClinic->isAwaitingKycActivation() ? __('متابعة الأوراق') : __('اشترك الآن') }}
        </a>
    </div>
    </div>
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            // The page header sticks right under the bar, so it needs the bar's height.
            var bar = document.getElementById('dlinic-trial-bar');
            var main = bar && bar.parentElement;
            if (!bar || !main) return;
            var sync = function () { main.style.setProperty('--dlinic-trial-bar-h', bar.offsetHeight + 'px'); };
            sync();
            if (window.ResizeObserver) new ResizeObserver(sync).observe(bar);
        })();
    </script>
@endif

@if ($showTrialBar || $trialBlockedMessage)
    <div id="dlinic-trial-blocked-modal"
         class="{{ $trialBlockedMessage ? '' : 'hidden' }} fixed inset-0 bg-slate-900/65 backdrop-blur-xs z-[120] flex items-center justify-center p-4"
         dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="w-full max-w-sm bg-clinic-card border border-clinic-border rounded-3xl p-5 shadow-2xl space-y-4 text-center">
            <div class="w-14 h-14 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30 flex items-center justify-center mx-auto">
                <span class="material-symbols-outlined text-[30px]">lock_clock</span>
            </div>
            <div class="space-y-1.5">
                <h3 class="text-sm font-black text-clinic-text">{{ __('متاح بعد الاشتراك الفعلي') }}</h3>
                <p id="dlinic-trial-blocked-text" class="text-xs font-semibold text-clinic-muted leading-relaxed">
                    {{ $trialBlockedMessage ?: __('هذا الإجراء غير متاح في وضع التجربة المجانية. اشترك في إحدى باقات المنصة لتفعيل عيادتك بالكامل.') }}
                </p>
            </div>
            <div class="flex flex-col gap-2 pt-1">
                <a id="dlinic-trial-blocked-cta" href="{{ $subscriptionUrl }}"
                   class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary to-clinic-accent text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-sm">
                    <span class="material-symbols-outlined text-[17px]">workspace_premium</span>
                    <span>{{ __('باقتي والاشتراك بالمنصة') }}</span>
                </a>
                <button type="button" id="dlinic-trial-blocked-close"
                        class="w-full py-2.5 px-4 rounded-2xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold cursor-pointer">
                    {{ __('متابعة التصفح') }}
                </button>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            if (window.__dlinicTrialGuardBound) return;
            window.__dlinicTrialGuardBound = true;

            var modal = document.getElementById('dlinic-trial-blocked-modal');
            var textEl = document.getElementById('dlinic-trial-blocked-text');
            var ctaEl = document.getElementById('dlinic-trial-blocked-cta');
            var closeBtn = document.getElementById('dlinic-trial-blocked-close');

            window.showDlinicTrialBlockedModal = function (message, url) {
                if (!modal) return;
                if (textEl && message) textEl.textContent = message;
                if (ctaEl && url) ctaEl.setAttribute('href', url);
                modal.classList.remove('hidden');
            };

            if (closeBtn && modal) {
                closeBtn.addEventListener('click', function () {
                    modal.classList.add('hidden');
                });
            }

            if (typeof window.fetch === 'function') {
                var origFetch = window.fetch.bind(window);
                window.fetch = function () {
                    return origFetch.apply(window, arguments).then(function (response) {
                        if (response && response.status === 403) {
                            response.clone().json().then(function (payload) {
                                if (payload && payload.code === 'TRIAL_RESTRICTED') {
                                    window.showDlinicTrialBlockedModal(payload.message, payload.subscription_url);
                                }
                            }).catch(function () {});
                        }
                        return response;
                    });
                };
            }
        })();
    </script>
@endif
