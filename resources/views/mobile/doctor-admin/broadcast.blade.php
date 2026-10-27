<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>إرسال إشعار جماعي للمرضى | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="الإشعارات الجماعية (Broadcast)" subtitle="إرسال تنبيهات وتوجيهات لحظية لهواتف المرضى" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Container (No nested scroll - relies on layout viewport) -->
        <div class="p-4 space-y-4 pb-28 text-right">

            <!-- 1. نموذج إنشاء إشعار فوري جديد -->
            <div class="bg-clinic-card rounded-3xl p-4.5 border border-clinic-border shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">campaign</span>
                        </span>
                        <div>
                            <h4 class="text-sm font-black text-clinic-text">إنشاء إشعار فوري جديد</h4>
                            <span class="text-xs text-clinic-muted font-medium block">إرسال Push Notification لحظي لهواتف {{ !empty($data['is_pediatric']) ? 'أولياء الأمور' : 'المرضى' }}</span>
                        </div>
                    </div>

                    <span id="active-audience-badge" class="text-xs font-bold text-clinic-primary bg-clinic-primary-soft px-3 py-1 rounded-full border border-clinic-primary/20">
                        {{ $data['audience_count'] ?? '3,420 مريض' }}
                    </span>
                </div>

                <!-- اختيار الشريحة المستهدفة (Audience Selector) -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-clinic-muted block">الفئة المستهدفة من المرضى:</label>
                    <div class="grid grid-cols-2 gap-2 text-xs font-bold">
                        <label class="audience-option bg-clinic-bg-subtle border-2 border-clinic-primary rounded-2xl p-2.5 flex items-center gap-2.5 cursor-pointer transition-all">
                            <input type="radio" name="audience" value="all" checked onchange="updateAudienceSelection(this, 'جميع المرضى (3,420)')" class="w-4 h-4 text-clinic-primary" />
                            <span class="text-clinic-text">جميع المرضى (3,420)</span>
                        </label>
                        @if(!empty($data['is_pediatric']))
                        <label class="audience-option bg-clinic-bg-subtle border border-clinic-border/60 rounded-2xl p-2.5 flex items-center gap-2.5 cursor-pointer transition-all">
                            <input type="radio" name="audience" value="infants" onchange="updateAudienceSelection(this, 'أمهات الرضع (840)')" class="w-4 h-4 text-clinic-primary" />
                            <span class="text-clinic-text">أمهات الرضع (840)</span>
                        </label>
                        @else
                        <label class="audience-option bg-clinic-bg-subtle border border-clinic-border/60 rounded-2xl p-2.5 flex items-center gap-2.5 cursor-pointer transition-all">
                            <input type="radio" name="audience" value="infants" onchange="updateAudienceSelection(this, 'أصحاب المتابعات المزمنة (840)')" class="w-4 h-4 text-clinic-primary" />
                            <span class="text-clinic-text">المتابعات المزمنة (840)</span>
                        </label>
                        @endif
                        <label class="audience-option bg-clinic-bg-subtle border border-clinic-border/60 rounded-2xl p-2.5 flex items-center gap-2.5 cursor-pointer transition-all">
                            <input type="radio" name="audience" value="asthma" onchange="updateAudienceSelection(this, '{{ !empty($data['is_pediatric']) ? 'حساسية الصدر (410)' : 'متابعات ما بعد الجراحة (410)' }}')" class="w-4 h-4 text-clinic-primary" />
                            <span class="text-clinic-text">{{ !empty($data['is_pediatric']) ? 'حساسية الصدر (410)' : 'متابعات ما بعد الجراحة (410)' }}</span>
                        </label>
                        <label class="audience-option bg-clinic-bg-subtle border border-clinic-border/60 rounded-2xl p-2.5 flex items-center gap-2.5 cursor-pointer transition-all">
                            <input type="radio" name="audience" value="today_visits" onchange="updateAudienceSelection(this, 'كشوفات اليوم (18)')" class="w-4 h-4 text-clinic-primary" />
                            <span class="text-clinic-text">كشوفات اليوم (18)</span>
                        </label>
                    </div>
                </div>

                <!-- قوالب جاهزة سريعة بنقرة واحدة -->
                <div class="space-y-1.5">
                    <span class="text-xs font-bold text-clinic-muted block">قوالب مقترحة سريعة:</span>
                    <div class="flex flex-wrap gap-1.5">
                        @if(!empty($data['is_pediatric']))
                        <button type="button" onclick="fillTemplate('تنبيه بمواعيد التطعيمات الإضافية', 'نحيطكم علماً بتوافر جرعات تطعيم الروتا والمكورات الرئوية بفرع العيادة الرئيسي.')" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 transition-colors">
                            + تطعيمات إضافية
                        </button>
                        @else
                        <button type="button" onclick="fillTemplate('إرشادات المتابعة الدورية', 'نذكركم بأهمية الالتزام بمواعيد الفحص الدوري والخطة العلاجية المقررة للحفاظ على استقرار الحالة.')" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 transition-colors">
                            + متابعة دورية
                        </button>
                        @endif
                        <button type="button" onclick="fillTemplate('إرشادات الوقاية من نزلات البرد', 'نظراً لتقلبات الطقس الحالية، يرجى تجنب التيارات الباردة والحرص على قطرات الأنف والتهوية الجيدة.')" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 transition-colors">
                            + تقلبات الطقس
                        </button>
                        <button type="button" onclick="fillTemplate('تعديل طارئ في مواعيد العيادة', 'نعتذر عن استقبال الكشوفات يوم الأحد لظروف طارئة، وسيتم استئناف العمل الإثنين كالمعتاد.')" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 transition-colors">
                            + إجازة طارئة
                        </button>
                    </div>
                </div>

                <!-- حقول الإدخال مع عداد الحروف -->
                <div class="space-y-3">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="broadcast-title-input" class="text-xs font-bold text-clinic-muted">عنوان الإشعار (يظهر كعنوان بالهاتف)</label>
                            <span id="title-counter" class="text-[11px] font-mono text-clinic-muted">0/60</span>
                        </div>
                        <input type="text" id="broadcast-title-input" maxlength="60" oninput="updateLivePreview()" placeholder="{{ !empty($data['is_pediatric']) ? 'مثال: تنبيه هام بشأن مواعيد التطعيمات' : 'مثال: تنبيه هام بشأن مواعيد المتابعة الدورية' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3.5 py-2.5 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-right" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="broadcast-msg-input" class="text-xs font-bold text-clinic-muted">نص الإشعار</label>
                            <span id="msg-counter" class="text-[11px] font-mono text-clinic-muted">0/250</span>
                        </div>
                        <textarea rows="3" id="broadcast-msg-input" maxlength="250" oninput="updateLivePreview()" placeholder="اكتب نص الإشعار الموجز والمفيد للمرضى هنا..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary text-right leading-relaxed"></textarea>
                    </div>
                </div>

                <!-- 📱 Live Smartphone Lockscreen Notification Preview -->
                <div class="bg-slate-100 dark:bg-slate-800/60 rounded-2xl p-3 border border-slate-200 dark:border-slate-700/60 space-y-2">
                    <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 font-bold px-1">
                        <span class="flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">smartphone</span>
                            <span>معاينة الإشعار على شاشة قفل هاتف {{ !empty($data['is_pediatric']) ? 'ولي الأمر' : 'المريض' }}:</span>
                        </span>
                        <span>الآن</span>
                    </div>

                    <div class="bg-white/95 dark:bg-slate-900/90 rounded-xl p-3 shadow-xs border border-slate-200/80 dark:border-slate-800 space-y-1.5">
                        <div class="flex items-center gap-2">
                            <div class="w-5 h-5 rounded-md bg-clinic-primary text-white flex items-center justify-center text-[11px] font-bold">
                                🏥
                            </div>
                            <span class="text-xs font-black text-slate-800 dark:text-slate-100">{{ $data['clinic_name'] ?? 'العيادة الطبية' }}</span>
                            <span class="text-[10px] text-slate-400 mr-auto font-mono">الآن</span>
                        </div>
                        <h6 id="preview-title" class="text-xs font-black text-slate-900 dark:text-white line-clamp-1">عنوان الإشعار التجريبي</h6>
                        <p id="preview-msg" class="text-xs text-slate-600 dark:text-slate-300 leading-normal line-clamp-2">سيظهر هنا نص الرسالة التي ستصل {{ !empty($data['is_pediatric']) ? 'لأولياء الأمور' : 'للمرضى' }} مباشرة في شريط التنبيهات...</p>
                    </div>
                </div>

                <!-- حالة الخطأ عند فشل الإرسال (Error Banner) -->
                <div id="broadcast-error-banner" class="hidden bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 rounded-2xl p-3.5 text-rose-800 dark:text-rose-300 text-xs font-bold space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px] text-rose-600">error</span>
                        <span id="broadcast-error-msg">تعذر إرسال الإشعار. يرجى التحقق من الشبكة وإعادة المحاولة.</span>
                    </div>
                </div>

                <!-- زر فتح نافذة التأكيد -->
                <button type="button" id="broadcast-submit-btn" onclick="openConfirmationModal()" class="w-full min-h-[44px] bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>مراجعة وتأكيد الإرسال الفوري (Push Notification)</span>
                </button>
            </div>

            <!-- 2. سجل الإشعارات المرسلة سابقاً مع بطاقة النتيجة الحقيقية -->
            <div class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">سجل الإشعارات المرسلة سابقاً</h5>
                    <span class="text-[11px] text-clinic-muted font-bold">آخر 30 يوماً</span>
                </div>

                <!-- بطاقة نتيجة الإرسال الأخير إن وجدت -->
                <div id="latest-delivery-result" class="hidden bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 rounded-2xl p-3.5 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[14px]">check</span>
                            </span>
                            <span class="text-xs font-black text-emerald-900 dark:text-emerald-200">تقرير تسليم الإشعار الأخير:</span>
                        </div>
                        <span class="text-[11px] font-mono text-emerald-700 dark:text-emerald-400">الآن</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs pt-1">
                        <div class="bg-white/80 dark:bg-slate-900/60 rounded-xl p-2 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="text-[10px] text-clinic-muted block">تم الإرسال</span>
                            <strong id="result-sent-count" class="text-emerald-600 font-mono text-sm">0</strong>
                        </div>
                        <div class="bg-white/80 dark:bg-slate-900/60 rounded-xl p-2 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="text-[10px] text-clinic-muted block">تعذر التسليم</span>
                            <strong id="result-failed-count" class="text-rose-500 font-mono text-sm">0</strong>
                        </div>
                        <div class="bg-white/80 dark:bg-slate-900/60 rounded-xl p-2 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="text-[10px] text-clinic-muted block">إجمالي المستهدفين</span>
                            <strong id="result-total-count" class="text-clinic-text font-mono text-sm">0</strong>
                        </div>
                    </div>
                </div>

                <div id="recent-broadcasts-list" class="space-y-2.5">
                    @foreach ($data['recent_broadcasts'] as $b)
                        <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                            <div class="flex items-center justify-between">
                                <h6 class="text-xs font-black text-clinic-text">{{ $b['title'] }}</h6>
                                <span class="text-[10px] font-mono text-clinic-muted">{{ $b['date'] }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-clinic-muted pt-2 border-t border-clinic-border/40">
                                <span>المستهدفون: <strong class="text-clinic-text font-bold">{{ $b['sent_to'] }}</strong></span>
                                <span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 text-[11px]">
                                    <span class="material-symbols-outlined text-[14px]">done_all</span>
                                    <span>تم التوجيه ({{ $b['dispatched_count'] ?? '0' }})</span>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>

    <!-- 🛑 Confirmation Modal Before Sending Broadcast -->
    <div id="broadcast-confirm-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right">
            <div class="w-12 h-12 rounded-2xl bg-amber-500/15 text-amber-600 mx-auto flex items-center justify-center">
                <span class="material-symbols-outlined text-[28px]">notification_important</span>
            </div>

            <div class="text-center space-y-1.5">
                <h4 class="text-sm font-black text-clinic-text">تأكيد إرسال الإشعار الجماعي؟</h4>
                <p class="text-xs text-clinic-muted leading-relaxed">
                    سيتم إرسال تنبيه Push Notification فوري لهواتف
                    <strong id="modal-audience-label" class="text-clinic-primary font-bold">جميع المرضى</strong>.
                    لا يمكن التراجع عن الإرسال بعد تأكيده.
                </p>
            </div>

            <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 text-xs space-y-1">
                <div class="text-clinic-muted font-bold">العنوان: <span id="modal-title-summary" class="text-clinic-text font-black">--</span></div>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="closeConfirmationModal()" class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    تراجع
                </button>
                <button type="button" id="modal-confirm-btn" onclick="executeSendBroadcast()" class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">send</span>
                    <span>تأكيد وإرسال</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        let selectedAudienceKey = 'all';
        let selectedAudienceLabel = 'جميع المرضى (3,420)';

        function updateAudienceSelection(radio, label) {
            selectedAudienceKey = radio.value;
            selectedAudienceLabel = label;

            // Visual radio border highlight
            document.querySelectorAll('.audience-option').forEach(el => {
                el.classList.remove('border-2', 'border-clinic-primary');
                el.classList.add('border', 'border-clinic-border/60');
            });
            radio.closest('.audience-option').classList.remove('border-clinic-border/60');
            radio.closest('.audience-option').classList.add('border-2', 'border-clinic-primary');

            const badge = document.getElementById('active-audience-badge');
            if (badge) badge.innerText = label;
        }

        function fillTemplate(title, msg) {
            const titleInput = document.getElementById('broadcast-title-input');
            const msgInput = document.getElementById('broadcast-msg-input');
            if (titleInput && msgInput) {
                titleInput.value = title;
                msgInput.value = msg;
                updateLivePreview();
            }
        }

        function updateLivePreview() {
            const title = document.getElementById('broadcast-title-input')?.value.trim() || 'عنوان الإشعار التجريبي';
            const msg = document.getElementById('broadcast-msg-input')?.value.trim() || 'سيظهر هنا نص الرسالة التي ستصل للمستلمين مباشرة في شريط التنبيهات...';

            const previewTitle = document.getElementById('preview-title');
            const previewMsg = document.getElementById('preview-msg');
            const titleCounter = document.getElementById('title-counter');
            const msgCounter = document.getElementById('msg-counter');

            if (previewTitle) previewTitle.innerText = title;
            if (previewMsg) previewMsg.innerText = msg;
            if (titleCounter) titleCounter.innerText = `${document.getElementById('broadcast-title-input')?.value.length || 0}/60`;
            if (msgCounter) msgCounter.innerText = `${document.getElementById('broadcast-msg-input')?.value.length || 0}/250`;
        }

        function openConfirmationModal() {
            const title = document.getElementById('broadcast-title-input')?.value.trim();
            const msg = document.getElementById('broadcast-msg-input')?.value.trim();

            if (!title || !msg) {
                if (window.showToast) window.showToast('يرجى كتابة عنوان ونص الإشعار أولاً', 'warning');
                return;
            }

            document.getElementById('modal-audience-label').innerText = selectedAudienceLabel;
            document.getElementById('modal-title-summary').innerText = title;
            document.getElementById('broadcast-confirm-modal').classList.remove('hidden');
        }

        function closeConfirmationModal() {
            document.getElementById('broadcast-confirm-modal').classList.add('hidden');
        }

        function executeSendBroadcast() {
            const titleInput = document.getElementById('broadcast-title-input');
            const msgInput = document.getElementById('broadcast-msg-input');
            const submitBtn = document.getElementById('modal-confirm-btn');
            const errBanner = document.getElementById('broadcast-error-banner');
            const title = titleInput?.value.trim() || '';
            const msg = msgInput?.value.trim() || '';

            if (errBanner) errBanner.classList.add('hidden');
            closeConfirmationModal();

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span> جاري الإرسال...';
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/broadcast', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    title: title,
                    message: msg,
                    target_audience: selectedAudienceKey
                })
            }).then(async r => {
                const res = await r.json();
                if (!r.ok || !res.success) {
                    throw new Error(res.message || 'فشل إرسال الإشعار الجماعي.');
                }
                return res;
            }).then(res => {
                // Clear inputs
                if (titleInput) titleInput.value = '';
                if (msgInput) msgInput.value = '';
                updateLivePreview();

                // Show delivery report card
                const reportCard = document.getElementById('latest-delivery-result');
                if (reportCard) {
                    reportCard.classList.remove('hidden');
                    document.getElementById('result-sent-count').innerText = res.sent ?? res.dispatched_count ?? 0;
                    document.getElementById('result-failed-count').innerText = res.failed ?? res.failed_count ?? 0;
                    document.getElementById('result-total-count').innerText = res.total ?? res.targeted_count ?? 0;
                }

                // Add to recent list with 100% XSS-safe DOM node creation
                const list = document.getElementById('recent-broadcasts-list');
                if (list) {
                    const card = document.createElement('div');
                    card.className = 'bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2';

                    const headerRow = document.createElement('div');
                    headerRow.className = 'flex items-center justify-between';

                    const titleEl = document.createElement('h6');
                    titleEl.className = 'text-xs font-black text-clinic-text';
                    titleEl.textContent = title;

                    const timeEl = document.createElement('span');
                    timeEl.className = 'text-[10px] font-mono text-clinic-muted';
                    timeEl.textContent = 'الآن';

                    headerRow.appendChild(titleEl);
                    headerRow.appendChild(timeEl);

                    const footerRow = document.createElement('div');
                    footerRow.className = 'flex items-center justify-between text-xs text-clinic-muted pt-2 border-t border-clinic-border/40';

                    const audienceWrapper = document.createElement('span');
                    audienceWrapper.textContent = 'المستهدفون: ';
                    const audienceStrong = document.createElement('strong');
                    audienceStrong.className = 'text-clinic-text font-bold';
                    audienceStrong.textContent = selectedAudienceLabel;
                    audienceWrapper.appendChild(audienceStrong);

                    const statusSpan = document.createElement('span');
                    statusSpan.className = 'text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1 text-[11px]';
                    const iconSpan = document.createElement('span');
                    iconSpan.className = 'material-symbols-outlined text-[14px]';
                    iconSpan.textContent = 'done_all';
                    const statusText = document.createElement('span');
                    statusText.textContent = `تم الإرسال (${res.sent ?? res.dispatched_count ?? 0})`;
                    statusSpan.appendChild(iconSpan);
                    statusSpan.appendChild(statusText);

                    footerRow.appendChild(audienceWrapper);
                    footerRow.appendChild(statusSpan);

                    card.appendChild(headerRow);
                    card.appendChild(footerRow);
                    list.prepend(card);
                }

                if (window.showToast) window.showToast(res.message || 'تم إرسال الإشعار الجماعي بنجاح 📢', 'success');
            }).catch(err => {
                if (errBanner) {
                    errBanner.classList.remove('hidden');
                    document.getElementById('broadcast-error-msg').innerText = err.message || 'تعذر إرسال الإشعار الجماعي، يرجى المحاولة لاحقاً.';
                }
                if (window.showToast) window.showToast(err.message || 'فشل إرسال الإشعار الجماعي', 'error');
            }).finally(() => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<span class="material-symbols-outlined text-[16px]">send</span><span>تأكيد وإرسال</span>';
                }
            });
        }
    </script>
</x-mobile.layout>
