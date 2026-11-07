{{--
    ==============================================================================
    💓 Full-Screen Frosted Medical Blue Pulse Loader
    ==============================================================================
    بلور كامل على كامل الشاشة مع نبض طبي أزرق احترافي وبدون كارت محدد.
--}}
<div id="mobile-pulse-loader"
     class="fixed inset-0 z-[99999] flex flex-col items-center justify-center opacity-0 pointer-events-none transition-all duration-300 select-none"
     role="status"
     aria-live="polite"
     aria-hidden="true">

    <!-- مركز اللودينج الطبي العائم مباشرة فوق الشاشة المبلورة بالكامل -->
    <div class="flex flex-col items-center text-center">

        <!-- أيقونة القلب مع هالات النبض الزرقاء المتسعة -->
        <div class="relative w-20 h-20 flex items-center justify-center">
            <!-- موجات النبض الدائرية الزرقاء -->
            <span class="absolute inset-0 rounded-full bg-blue-500/25 animate-ping duration-1000"></span>
            <span class="absolute -inset-2.5 rounded-full border border-blue-400/30 animate-pulse duration-1000"></span>

            <!-- دائرة القلب الزجاجية الناعمة -->
            <div class="relative w-16 h-16 rounded-full bg-white/80 dark:bg-slate-900/80 border-2 border-blue-500/40 shadow-[0_8px_30px_rgba(37,99,235,0.35)] flex items-center justify-center backdrop-blur-md">
                <span class="material-symbols-outlined text-[34px] text-blue-600 dark:text-blue-400 animate-medical-heartbeat select-none drop-shadow-[0_2px_8px_rgba(37,99,235,0.4)]">
                    ecg_heart
                </span>
            </div>
        </div>

        <!-- مسار رسم نبض القلب الأزرق (ECG Waveform) -->
        <div class="w-36 h-7 flex items-center justify-center overflow-hidden mt-3 mb-1">
            <svg class="w-full h-full text-blue-600 dark:text-blue-400" viewBox="0 0 120 28" fill="none">
                <!-- خط الأساس الهادئ باللون الأزرق الشفاف -->
                <path d="M0 14 H120" stroke="currentColor" stroke-width="1.5" stroke-opacity="0.2" stroke-linecap="round" />
                <!-- نبضة رسم القلب المتدفقة -->
                <path class="ecg-pulse-path" d="M0 14 H35 L40 6 L45 22 L52 2 L58 26 L64 10 L68 18 L73 14 H120" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </div>

        <!-- نص التحميل مع نقاط نابضة زرقاء -->
        <div class="flex items-center gap-1.5 text-sm font-black text-slate-800 dark:text-slate-100 tracking-wide mt-1">
            <span id="mobile-pulse-loader-text">جارٍ التحميل</span>
            <span class="inline-flex gap-1 items-center pb-0.5">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600 dark:bg-blue-400 animate-bounce [animation-delay:-0.3s]"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600 dark:bg-blue-400 animate-bounce [animation-delay:-0.15s]"></span>
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600 dark:bg-blue-400 animate-bounce"></span>
            </span>
        </div>
    </div>
</div>

<style>
    /* بلور كامل حقيقي على كامل الشاشة (Full-Screen Frosted Glass) */
    #mobile-pulse-loader:not(.opacity-0) {
        -webkit-backdrop-filter: blur(22px) saturate(160%);
        backdrop-filter: blur(22px) saturate(160%);
        background-color: rgba(255, 255, 255, 0.72);
    }

    html.dark #mobile-pulse-loader:not(.opacity-0) {
        background-color: rgba(8, 14, 28, 0.78);
        -webkit-backdrop-filter: blur(24px) saturate(180%);
        backdrop-filter: blur(24px) saturate(180%);
    }

    @keyframes medical-pulse-beat {
        0% { transform: scale(1); }
        14% { transform: scale(1.24); }
        28% { transform: scale(1); }
        42% { transform: scale(1.14); }
        70% { transform: scale(1); }
        100% { transform: scale(1); }
    }

    .animate-medical-heartbeat {
        animation: medical-pulse-beat 1.3s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        transform-origin: center;
    }

    .ecg-pulse-path {
        stroke-dasharray: 140;
        stroke-dashoffset: 140;
        animation: ecg-trace 1.3s linear infinite;
        filter: drop-shadow(0 0 5px rgba(37, 99, 235, 0.5));
    }

    @keyframes ecg-trace {
        0% { stroke-dashoffset: 140; }
        50% { stroke-dashoffset: 0; }
        100% { stroke-dashoffset: -140; }
    }
</style>

<script>
    (function () {
        let safetyTimeout = null;

        function getLoader() {
            return document.getElementById('mobile-pulse-loader');
        }

        window.showPulseLoader = function (text) {
            const loader = getLoader();
            if (!loader) return;

            const textEl = document.getElementById('mobile-pulse-loader-text');
            if (textEl) {
                textEl.textContent = text || 'جارٍ التحميل';
            }

            if (safetyTimeout) clearTimeout(safetyTimeout);

            loader.classList.remove('opacity-0', 'pointer-events-none');
            loader.classList.add('opacity-100', 'pointer-events-auto');
            loader.setAttribute('aria-hidden', 'false');

            // مؤقت أمان ذاتي للإخفاء بعد 7 ثوانٍ كحد أقصى في حال تعطل الاتصال
            safetyTimeout = setTimeout(function () {
                window.hidePulseLoader();
            }, 7000);
        };

        window.hidePulseLoader = function () {
            const loader = getLoader();
            if (!loader) return;

            if (safetyTimeout) {
                clearTimeout(safetyTimeout);
                safetyTimeout = null;
            }

            loader.classList.remove('opacity-100', 'pointer-events-auto');
            loader.classList.add('opacity-0', 'pointer-events-none');
            loader.setAttribute('aria-hidden', 'true');

            setTimeout(function () {
                const textEl = document.getElementById('mobile-pulse-loader-text');
                if (textEl) textEl.textContent = 'جارٍ التحميل';
            }, 300);
        };

        window.addEventListener('pageshow', function () {
            window.hidePulseLoader();
        });

        document.addEventListener('mobile:navigated', function () {
            window.hidePulseLoader();
        });

        // تفعيل اللودر فقط للعناصر التي تطلبه صراحة عبر data-pulse-loader
        document.addEventListener('click', function (e) {
            const trigger = e.target.closest('[data-pulse-loader]');
            if (!trigger) return;
            const customText = trigger.getAttribute('data-pulse-loader');
            window.showPulseLoader(customText && customText !== 'true' ? customText : 'جارٍ التحميل');
        }, true);

    })();
</script>
