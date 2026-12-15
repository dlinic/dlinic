<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('إرسال إشعار جماعي | لوحة إدارة العيادة') }}</x-slot:title>

    <meta name="clinic-id" content="{{ $data['clinic_id'] ?? '' }}">

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('الإشعارات الجماعية (Broadcast)')" :subtitle="__('إرسال تنبيهات لحظية ومباشرة لطاقم العيادة والمرضى')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Container -->
        <div class="p-4 space-y-4 pb-28 text-start">

            <!-- 1. بطاقة إنشاء وبث إشعار فوري جديد -->
            <div class="bg-clinic-card rounded-3xl p-5 sm:p-5 border border-clinic-border shadow-xs space-y-5">
                
                <!-- رأس البطاقة -->
                <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60 gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">campaign</span>
                        </span>
                        <div class="min-w-0">
                            <h4 class="text-xs sm:text-sm font-black text-clinic-text truncate">{{ __('إنشاء وبث إشعار فوري') }}</h4>
                            <span class="text-[10px] sm:text-[11px] text-clinic-muted font-medium block truncate">
                                {{ $data['clinic_name'] ?? __('العيادة الطبية') }} • Push Notification
                            </span>
                        </div>
                    </div>

                    <span id="active-audience-badge" class="text-[11px] font-black text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-full border border-clinic-primary/20 shrink-0">
                        {{ __('جميع المرضى (') }}{{ number_format($data['patients_count'] ?? 0) }})
                    </span>
                </div>

                <!-- 🔹 اختيار الفئة المستهدفة (قائمة مريحة 100% ولا تسبب أي تداخل) -->
                <div class="space-y-2">
                    <label class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-clinic-primary text-[18px]">target</span>
                        <span>{{ __('الفئة المستهدفة من الإشعار:') }}</span>
                    </label>

                    <div class="space-y-2">
                        <!-- الخيار 1: جميع المرضى -->
                        <label class="audience-option cursor-pointer block rounded-2xl border-2 border-clinic-primary bg-clinic-primary-soft/30 p-3 transition-all" data-target="patients">
                            <input type="radio" name="audience" value="patients" checked data-on-change="updateAudienceSelection(this, 'patients', {{ json_encode(__('جميع المرضى'), JSON_UNESCAPED_UNICODE) }}, {{ (int) ($data['patients_count'] ?? 0) }})" class="sr-only" />
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="audience-icon w-9 h-9 rounded-xl bg-clinic-primary text-white flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[19px]">groups</span>
                                    </span>
                                    <div class="min-w-0 text-start">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-black text-clinic-text">{{ __('جميع المرضى') }}</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary/15 text-clinic-primary whitespace-nowrap">
                                                {{ number_format($data['patients_count'] ?? 0) }} {{ __('مسجل') }}
                                            </span>
                                        </div>
                                        <p class="text-[10px] text-clinic-muted font-medium truncate mt-0.5">
                                            {{ __('إرسال الإشعار لجميع المرضى والمراجعين المسجلين بالعيادة') }}
                                        </p>
                                    </div>
                                </div>
                                <!-- Radio indicator -->
                                <div class="audience-radio-indicator w-5 h-5 rounded-full border-2 border-clinic-primary flex items-center justify-center shrink-0 bg-clinic-primary">
                                    <span class="w-2 h-2 rounded-full bg-white"></span>
                                </div>
                            </div>
                        </label>

                        <!-- الخيار 2: طاقم التمريض -->
                        <label class="audience-option cursor-pointer block rounded-2xl border border-clinic-border bg-clinic-card p-3 transition-all hover:border-clinic-border/90" data-target="nurse">
                            <input type="radio" name="audience" value="nurse" data-on-change="updateAudienceSelection(this, 'nurse', {{ json_encode(__('طاقم التمريض'), JSON_UNESCAPED_UNICODE) }}, {{ (int) ($data['nurses_count'] ?? 0) }})" class="sr-only" />
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="audience-icon w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center shrink-0 border border-clinic-border/60">
                                        <span class="material-symbols-outlined text-[19px]">medical_services</span>
                                    </span>
                                    <div class="min-w-0 text-start">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-black text-clinic-text">{{ __('طاقم التمريض') }}</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60 whitespace-nowrap">
                                                {{ number_format($data['nurses_count'] ?? 0) }} {{ __('موظف') }}
                                            </span>
                                        </div>
                                        <p class="text-[10px] text-clinic-muted font-medium truncate mt-0.5">
                                            {{ __('المساعدون الطبيون وهيئة التمريض المسجلين بالعيادة') }}
                                        </p>
                                    </div>
                                </div>
                                <!-- Radio indicator -->
                                <div class="audience-radio-indicator w-5 h-5 rounded-full border-2 border-clinic-border flex items-center justify-center shrink-0 bg-transparent">
                                    <span class="w-2 h-2 rounded-full bg-transparent"></span>
                                </div>
                            </div>
                        </label>

                        <!-- الخيار 3: طاقم السكرتاريا -->
                        <label class="audience-option cursor-pointer block rounded-2xl border border-clinic-border bg-clinic-card p-3 transition-all hover:border-clinic-border/90" data-target="secretary">
                            <input type="radio" name="audience" value="secretary" data-on-change="updateAudienceSelection(this, 'secretary', {{ json_encode(__('طاقم السكرتاريا'), JSON_UNESCAPED_UNICODE) }}, {{ (int) ($data['secretaries_count'] ?? 0) }})" class="sr-only" />
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="audience-icon w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center shrink-0 border border-clinic-border/60">
                                        <span class="material-symbols-outlined text-[19px]">support_agent</span>
                                    </span>
                                    <div class="min-w-0 text-start">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-black text-clinic-text">{{ __('طاقم السكرتاريا') }}</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60 whitespace-nowrap">
                                                {{ number_format($data['secretaries_count'] ?? 0) }} {{ __('موظف') }}
                                            </span>
                                        </div>
                                        <p class="text-[10px] text-clinic-muted font-medium truncate mt-0.5">
                                            {{ __('فريق الاستقبال والإدارة المسجلين في جدول الطاقم') }}
                                        </p>
                                    </div>
                                </div>
                                <!-- Radio indicator -->
                                <div class="audience-radio-indicator w-5 h-5 rounded-full border-2 border-clinic-border flex items-center justify-center shrink-0 bg-transparent">
                                    <span class="w-2 h-2 rounded-full bg-transparent"></span>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- 🔹 حقول الإدخال (Title & Description) -->
                <div class="space-y-3 pt-1">
                    <!-- حقل Title -->
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label for="broadcast-title-input" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[17px] text-clinic-primary">title</span>
                                <span>{{ __('عنوان الإشعار (Title)') }}</span>
                            </label>
                            <span id="title-counter" class="text-[11px] font-mono font-bold text-clinic-muted">0/80</span>
                        </div>
                        <input type="text" id="broadcast-title-input" maxlength="80" data-on-input="updateLivePreview()" placeholder="{{ __('مثال: تنبيه هام بشأن مواعيد العمل أو تنظيم العيادة...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3.5 py-2.5 text-xs font-bold text-clinic-text placeholder:text-clinic-muted/60 focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-start transition-all" />
                    </div>

                    <!-- حقل Description -->
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label for="broadcast-description-input" class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[17px] text-clinic-primary">notes</span>
                                <span>{{ __('تفاصيل الإشعار (Description)') }}</span>
                            </label>
                            <span id="desc-counter" class="text-[11px] font-mono font-bold text-clinic-muted">0/500</span>
                        </div>
                        <textarea rows="3" id="broadcast-description-input" maxlength="500" data-on-input="updateLivePreview()" placeholder="{{ __('اكتب نص وتفاصيل الإشعار الذي سيظهر للمستهدفين في شريط التنبيهات...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 text-xs font-medium text-clinic-text placeholder:text-clinic-muted/60 focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-start leading-relaxed transition-all resize-none"></textarea>
                    </div>
                </div>

                <!-- 🔹 📱 Live Smartphone Lockscreen Notification Preview -->
                <div class="rounded-2xl border border-clinic-border/80 bg-clinic-bg-subtle/80 p-3 space-y-2">
                    <div class="flex items-center justify-between text-[11px] text-clinic-muted font-bold px-0.5">
                        <span class="flex items-center gap-1 text-clinic-text">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">smartphone</span>
                            <span>{{ __('معاينة حية على شاشة القفل:') }}</span>
                        </span>
                        <span id="preview-target-pill" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20">
                            {{ __('موجه إلى: جميع المرضى') }}
                        </span>
                    </div>

                    <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-5 h-5 rounded-md bg-clinic-primary text-white flex items-center justify-center text-[10px] font-bold">
                                    <span class="material-symbols-outlined text-[13px]">local_hospital</span>
                                </div>
                                <span class="text-xs font-black text-clinic-text">{{ $data['clinic_name'] ?? __('العيادة الطبية') }}</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted font-mono">{{ __('الآن') }}</span>
                        </div>
                        <h6 id="preview-title" class="text-xs font-black text-clinic-text line-clamp-1">{{ __('عنوان الإشعار التجريبي') }}</h6>
                        <p id="preview-desc" class="text-xs text-clinic-muted leading-relaxed line-clamp-2">{{ __('سيظهر هنا نص وتفاصيل الإشعار الذي سيصل للمستهدفين مباشرة في شريط تنبيهات هواتفهم...') }}</p>
                    </div>
                </div>

                <!-- حالة الخطأ عند تعذر الإرسال (Error Banner) -->
                <div id="broadcast-error-banner" class="hidden bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 rounded-2xl p-3 text-rose-800 dark:text-rose-300 text-xs font-bold space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px] text-rose-600">error</span>
                        <span id="broadcast-error-msg">{{ __('تعذر إرسال الإشعار. يرجى التحقق من الشبكة وإعادة المحاولة.') }}</span>
                    </div>
                </div>

                <!-- زر الإرسال -->
                <button type="button" id="broadcast-submit-btn" data-on-click="openConfirmationModal()" class="w-full min-h-[46px] bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.99] text-white text-xs font-black py-2.5 px-4 rounded-2xl shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">send</span>
                    <span>{{ __('مراجعة وتأكيد إرسال الإشعار (Push Notification)') }}</span>
                </button>
            </div>

            <!-- 2. سجل الإشعارات المرسلة سابقاً -->
            <div class="space-y-3 pt-1">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-clinic-primary text-[18px]">history</span>
                        <h5 class="text-xs font-black text-clinic-text">{{ __('سجل الإشعارات المرسلة') }}</h5>
                    </div>
                    <span class="text-[11px] text-clinic-muted font-bold">{{ __('آخر 30 يوماً') }}</span>
                </div>

                <!-- بطاقة نتيجة الإرسال الأخير -->
                <div id="latest-delivery-result" class="hidden bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 rounded-2xl p-3.5 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[13px]">check</span>
                            </span>
                            <span class="text-xs font-black text-emerald-900 dark:text-emerald-200">{{ __('تقرير تسليم الإشعار الأخير:') }}</span>
                        </div>
                        <span class="text-[10px] font-mono text-emerald-700 dark:text-emerald-400 font-bold">{{ __('الآن') }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs pt-1">
                        <div class="bg-clinic-card rounded-xl p-2 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ __('تم الإرسال') }}</span>
                            <strong id="result-sent-count" class="text-emerald-600 font-mono text-sm font-black">0</strong>
                        </div>
                        <div class="bg-clinic-card rounded-xl p-2 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ __('تعذر التسليم') }}</span>
                            <strong id="result-failed-count" class="text-rose-500 font-mono text-sm font-black">0</strong>
                        </div>
                        <div class="bg-clinic-card rounded-xl p-2 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ __('إجمالي المستهدفين') }}</span>
                            <strong id="result-total-count" class="text-clinic-text font-mono text-sm font-black">0</strong>
                        </div>
                    </div>
                </div>

                <!-- قائمة الإشعارات السابقة -->
                <div id="recent-broadcasts-list" class="space-y-2">
                    @forelse ($data['recent_broadcasts'] ?? [] as $b)
                        <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <h6 class="text-xs font-black text-clinic-text truncate">{{ $b['title'] ?? '' }}</h6>
                                <span class="text-[10px] font-mono text-clinic-muted shrink-0">{{ $b['date'] ?? '' }}</span>
                            </div>
                            @if (!empty($b['description']))
                                <p class="text-[11px] text-clinic-muted leading-relaxed line-clamp-2">
                                    {{ $b['description'] }}
                                </p>
                            @endif
                            <div class="flex items-center justify-between text-xs text-clinic-muted pt-2 border-t border-clinic-border/40">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[11px]">{{ __('المستهدفون:') }}</span>
                                    <span class="text-[11px] font-black text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-md">
                                        {{ $b['sent_to'] ?? __('جميع المرضى') }}
                                    </span>
                                </div>
                                <span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 text-[11px]">
                                    <span class="material-symbols-outlined text-[14px]">done_all</span>
                                    <span>{{ $b['delivery_label'] ?? __('محفوظ داخل التطبيق') }} ({{ $b['dispatched_count'] ?? '0' }})</span>
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="bg-clinic-card rounded-2xl p-5 border border-clinic-border text-center text-clinic-muted space-y-1.5">
                            <span class="material-symbols-outlined text-[28px] text-clinic-muted/50 block">notifications_paused</span>
                            <p class="text-xs font-bold">{{ __('لا يوجد إشعارات جماعية سابقة في هذا الشهر.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- 🛑 Confirmation Modal Before Sending Broadcast -->
    <div id="broadcast-confirm-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-start">
            <div class="w-11 h-11 rounded-2xl bg-amber-500/15 text-amber-600 mx-auto flex items-center justify-center">
                <span class="material-symbols-outlined text-[26px]">notification_important</span>
            </div>

            <div class="text-center space-y-1.5">
                <h4 class="text-sm font-black text-clinic-text">{{ __('تأكيد إرسال الإشعار الفوري؟') }}</h4>
                <p class="text-xs text-clinic-muted leading-relaxed">
                    {{ __('سيتم إرسال تنبيه Push Notification فوري ومباشر إلى:') }}
                    <strong id="modal-audience-label" class="text-clinic-primary font-bold">{{ __('جميع المرضى') }}</strong>{{ __('. لا يمكن التراجع عن التنبيه بعد إرساله.') }}
                </p>
            </div>

            <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 text-xs space-y-1">
                <div class="text-clinic-muted font-bold">{{ __('العنوان:') }} <span id="modal-title-summary" class="text-clinic-text font-black">--</span></div>
                <div class="text-clinic-muted font-bold">{{ __('التفاصيل:') }} <span id="modal-desc-summary" class="text-clinic-text font-medium block mt-0.5 line-clamp-2">--</span></div>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" data-on-click="closeConfirmationModal()" class="flex-1 min-h-[42px] py-2 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    {{ __('تراجع') }}
                </button>
                <button type="button" id="modal-confirm-btn" data-on-click="executeSendBroadcast()" class="flex-1 min-h-[42px] py-2 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-black text-xs transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-2xs">
                    <span class="material-symbols-outlined text-[16px]">send</span>
                    <span>{{ __('تأكيد وإرسال') }}</span>
                </button>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        var selectedAudienceKey = 'patients';
        var selectedAudienceLabel = {{ \Illuminate\Support\Js::from(__('جميع المرضى')) }};
        var selectedAudienceCount = {{ (int) ($data['patients_count'] ?? 0) }};

        function updateAudienceSelection(radio, key, label, count) {
            selectedAudienceKey = key;
            selectedAudienceLabel = label;
            selectedAudienceCount = count;

            // Reset all options to unselected style
            document.querySelectorAll('.audience-option').forEach(el => {
                el.classList.remove('border-2', 'border-clinic-primary', 'bg-clinic-primary-soft/30');
                el.classList.add('border', 'border-clinic-border', 'bg-clinic-card');

                const icon = el.querySelector('.audience-icon');
                if (icon) {
                    icon.classList.remove('bg-clinic-primary', 'text-white');
                    icon.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted');
                }

                const indicator = el.querySelector('.audience-radio-indicator');
                if (indicator) {
                    indicator.classList.remove('border-clinic-primary', 'bg-clinic-primary');
                    indicator.classList.add('border-clinic-border', 'bg-transparent');
                    const dot = indicator.querySelector('span');
                    if (dot) dot.classList.replace('bg-white', 'bg-transparent');
                }
            });

            // Set active option style
            const parentCard = radio.closest('.audience-option');
            if (parentCard) {
                parentCard.classList.remove('border', 'border-clinic-border', 'bg-clinic-card');
                parentCard.classList.add('border-2', 'border-clinic-primary', 'bg-clinic-primary-soft/30');

                const icon = parentCard.querySelector('.audience-icon');
                if (icon) {
                    icon.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted');
                    icon.classList.add('bg-clinic-primary', 'text-white');
                }

                const indicator = parentCard.querySelector('.audience-radio-indicator');
                if (indicator) {
                    indicator.classList.remove('border-clinic-border', 'bg-transparent');
                    indicator.classList.add('border-clinic-primary', 'bg-clinic-primary');
                    const dot = indicator.querySelector('span');
                    if (dot) dot.classList.replace('bg-transparent', 'bg-white');
                }
            }

            const badge = document.getElementById('active-audience-badge');
            if (badge) {
                badge.innerText = `${label} (${Number(count).toLocaleString('en-US')})`;
            }

            const previewPill = document.getElementById('preview-target-pill');
            if (previewPill) {
                previewPill.innerText = `${ {{ \Illuminate\Support\Js::from(__('موجه إلى:')) }} } ${label}`;
            }
        }

        function updateLivePreview() {
            const title = document.getElementById('broadcast-title-input')?.value.trim() || {{ \Illuminate\Support\Js::from(__('عنوان الإشعار التجريبي')) }};
            const desc = document.getElementById('broadcast-description-input')?.value.trim() || {{ \Illuminate\Support\Js::from(__('سيظهر هنا نص وتفاصيل الإشعار الذي سيصل للمستهدفين مباشرة في شريط تنبيهات هواتفهم...')) }};

            const previewTitle = document.getElementById('preview-title');
            const previewDesc = document.getElementById('preview-desc');
            const titleCounter = document.getElementById('title-counter');
            const descCounter = document.getElementById('desc-counter');

            if (previewTitle) previewTitle.innerText = title;
            if (previewDesc) previewDesc.innerText = desc;
            if (titleCounter) titleCounter.innerText = `${document.getElementById('broadcast-title-input')?.value.length || 0}/80`;
            if (descCounter) descCounter.innerText = `${document.getElementById('broadcast-description-input')?.value.length || 0}/500`;
        }

        function openConfirmationModal() {
            const title = document.getElementById('broadcast-title-input')?.value.trim();
            const desc = document.getElementById('broadcast-description-input')?.value.trim();

            if (!title || !desc) {
                if (window.showToast) {
                    window.showToast({{ \Illuminate\Support\Js::from(__('يرجى إدخال عنوان الإشعار وتفاصيله أولاً')) }}, 'warning');
                } else {
                    window.appAlert({{ \Illuminate\Support\Js::from(__('يرجى إدخال عنوان الإشعار وتفاصيله أولاً')) }});
                }
                return;
            }

            document.getElementById('modal-audience-label').innerText = `${selectedAudienceLabel} (${Number(selectedAudienceCount).toLocaleString('en-US')})`;
            document.getElementById('modal-title-summary').innerText = title;
            document.getElementById('modal-desc-summary').innerText = desc;
            document.getElementById('broadcast-confirm-modal').classList.remove('hidden');
        }

        function closeConfirmationModal() {
            document.getElementById('broadcast-confirm-modal').classList.add('hidden');
        }

        function executeSendBroadcast() {
            const titleInput = document.getElementById('broadcast-title-input');
            const descInput = document.getElementById('broadcast-description-input');
            const submitBtn = document.getElementById('modal-confirm-btn');
            const errBanner = document.getElementById('broadcast-error-banner');
            const title = titleInput?.value.trim() || '';
            const desc = descInput?.value.trim() || '';

            if (errBanner) errBanner.classList.add('hidden');
            closeConfirmationModal();

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span> جاري الإرسال...')) }};
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch('/mobile/doctor-admin/broadcast', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    title: title,
                    description: desc,
                    target_audience: selectedAudienceKey
                })
            }).then(async r => {
                const res = await r.json();
                if (!r.ok || !res.success) {
                    throw new Error(res.message || {{ \Illuminate\Support\Js::from(__('فشل إرسال الإشعار الجماعي.')) }});
                }
                return res;
            }).then(res => {
                // Clear inputs
                if (titleInput) titleInput.value = '';
                if (descInput) descInput.value = '';
                updateLivePreview();

                // Show delivery report card
                const reportCard = document.getElementById('latest-delivery-result');
                if (reportCard) {
                    reportCard.classList.remove('hidden');
                    document.getElementById('result-sent-count').innerText = res.sent ?? res.dispatched_count ?? 0;
                    document.getElementById('result-failed-count').innerText = res.failed ?? res.failed_count ?? 0;
                    document.getElementById('result-total-count').innerText = res.total ?? res.targeted_count ?? 0;
                }

                // Add to recent list with safe DOM creation
                const list = document.getElementById('recent-broadcasts-list');
                if (list) {
                    const card = document.createElement('div');
                    card.className = 'bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2';

                    const headerRow = document.createElement('div');
                    headerRow.className = 'flex items-center justify-between gap-2';

                    const titleEl = document.createElement('h6');
                    titleEl.className = 'text-xs font-black text-clinic-text truncate';
                    titleEl.textContent = title;

                    const timeEl = document.createElement('span');
                    timeEl.className = 'text-[10px] font-mono text-clinic-muted shrink-0';
                    timeEl.textContent = {{ \Illuminate\Support\Js::from(__('الآن')) }};

                    headerRow.appendChild(titleEl);
                    headerRow.appendChild(timeEl);

                    const descEl = document.createElement('p');
                    descEl.className = 'text-[11px] text-clinic-muted leading-relaxed line-clamp-2';
                    descEl.textContent = desc;

                    const footerRow = document.createElement('div');
                    footerRow.className = 'flex items-center justify-between text-xs text-clinic-muted pt-2 border-t border-clinic-border/40';

                    const audienceWrapper = document.createElement('div');
                    audienceWrapper.className = 'flex items-center gap-1.5';
                    const audiencePrefix = document.createElement('span');
                    audiencePrefix.className = 'text-[11px]';
                    audiencePrefix.textContent = {{ \Illuminate\Support\Js::from(__('المستهدفون:')) }};
                    const audienceBadge = document.createElement('span');
                    audienceBadge.className = 'text-[11px] font-black text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-md';
                    audienceBadge.textContent = selectedAudienceLabel;
                    audienceWrapper.appendChild(audiencePrefix);
                    audienceWrapper.appendChild(audienceBadge);

                    const statusSpan = document.createElement('span');
                    statusSpan.className = 'text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 text-[11px]';
                    const iconSpan = document.createElement('span');
                    iconSpan.className = 'material-symbols-outlined text-[14px]';
                    iconSpan.textContent = 'done_all';
                    const statusText = document.createElement('span');
                    const resultCount = Number(res.persisted_count) > 0 ? res.persisted_count : (res.sent ?? res.dispatched_count ?? 0);
                    statusText.textContent = `${res.delivery_label || {{ \Illuminate\Support\Js::from(__('محفوظ داخل التطبيق')) }}} (${resultCount})`;
                    statusSpan.appendChild(iconSpan);
                    statusSpan.appendChild(statusText);

                    footerRow.appendChild(audienceWrapper);
                    footerRow.appendChild(statusSpan);

                    card.appendChild(headerRow);
                    card.appendChild(descEl);
                    card.appendChild(footerRow);
                    list.prepend(card);
                }

                if (window.showToast) {
                    window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('تم إرسال الإشعار الفوري بنجاح')) }}, 'success');
                }
            }).catch(err => {
                if (errBanner) {
                    errBanner.classList.remove('hidden');
                    document.getElementById('broadcast-error-msg').innerText = err.message || {{ \Illuminate\Support\Js::from(__('تعذر إرسال الإشعار الجماعي، يرجى المحاولة لاحقاً.')) }};
                }
                if (window.showToast) {
                    window.showToast(err.message || {{ \Illuminate\Support\Js::from(__('فشل إرسال الإشعار الجماعي')) }}, 'error');
                }
            }).finally(() => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[16px]">send</span><span>تأكيد وإرسال</span>')) }};
                }
            });
        }
    </script>
</x-mobile.layout>
