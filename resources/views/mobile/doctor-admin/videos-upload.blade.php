<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('فيديوهات العيادة التعريفية القصيرة (SRS 2.9)') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('فيديوهات العيادة التعريفية')" :subtitle="__('الفيديوهات التوعوية والتعريفية القصيرة')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Content -->
        <div class="p-4 space-y-4 pb-28 text-start">

            <!-- 1. شريط سياسة وقواعد النظام (SRS 2.9) -->
            <div class="bg-clinic-primary-soft/70 border border-clinic-primary/30 rounded-2xl p-3.5 text-xs text-clinic-text space-y-1.5">
                <div class="flex items-center gap-1.5 font-bold text-clinic-primary">
                    <span class="material-symbols-outlined text-[18px]">info</span>
                    <span class="text-xs">{{ __('ضوابط نشر فيديوهات العيادة:') }}</span>
                </div>
                <p class="text-[11px] text-clinic-muted leading-relaxed">
                    {{ __('• الحد الأقصى: 3 فيديوهات لكل عيادة خلال 7 أيام.') }}<br>
                    {{ __('• الحد الأقصى لكل فيديو: 60 ثانية بحجم لا يتجاوز 50 ميجابايت.') }}<br>
                    {{ __('• تصنيف الفيديوهات لتسهيل تصفحها وعرضها للمرضى عبر التبويبات.') }}
                </p>
            </div>

            <!-- 2. عداد الفيديوهات خلال 7 أيام -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border flex items-center justify-between shadow-2xs">
                <div>
                    <h3 class="text-xs font-bold text-clinic-text">{{ __('الفيديوهات المرفوعة هذا الأسبوع') }}</h3>
                    <span class="text-[11px] text-clinic-muted">
                        @if(($data['recent_count'] ?? 0) >= ($data['max_allowed'] ?? 3))
                            <span class="text-rose-500 font-bold">{{ __('تم استهلاك الحد الأسبوعي بالكامل') }}</span>
                        @else
                            {{ __('متبقي لك :count فيديو هذا الأسبوع', ['count' => ($data['max_allowed'] ?? 3) - ($data['recent_count'] ?? 0)]) }}
@endif

                    </span>
                </div>
                <span class="text-xs font-black {{ ($data['recent_count'] ?? 0) >= 3 ? 'text-rose-600 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50' : 'text-clinic-primary bg-clinic-primary-soft border border-clinic-primary/20' }} font-mono px-3 py-1.5 rounded-xl">
                    {{ $data['recent_count'] ?? 0 }} / {{ $data['max_allowed'] ?? 3 }} {{ __('فيديوهات') }}
                </span>
            </div>

            <!-- 3. نموذج رفع الفيديو (Form Inputs) -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-4">
                <h4 class="text-sm font-black text-clinic-text">{{ __('رفع فيديو تعريفي جديد') }}</h4>

                <!-- اختيار ملف الفيديو -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-clinic-text flex items-center justify-between">
                        <span>{{ __('ملف الفيديو (إجباري - أقصى مدة 60 ثانية)') }} <span class="text-rose-500">*</span></span>
                        <span id="detected-duration-badge" class="hidden text-[11px] bg-clinic-primary-soft text-clinic-primary px-2 py-0.5 rounded-lg font-mono font-bold">00:00</span>
                    </label>

                    <div id="dropzone-box" class="border-2 border-dashed border-clinic-border rounded-2xl p-5 flex flex-col items-center justify-center space-y-2 cursor-pointer hover:border-clinic-primary/50 transition-colors relative">
                        <input type="file" id="video-file-input" accept="video/mp4,video/quicktime,video/webm" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">
                        <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">video_call</span>
                        </div>
                        <span id="video-filename" class="text-xs font-bold text-clinic-text">{{ __('اضغط لاختيار ملف الفيديو') }}</span>
                        <span class="text-[11px] text-clinic-muted font-mono">{{ __('MP4, MOV, WebM (أقصى حجم 50MB و 60 ثانية)') }}</span>
                    </div>

                    <!-- Video Preview Player (Hidden until selected) -->
                    <div id="video-preview-wrapper" class="hidden space-y-2 pt-2">
                        <div class="flex items-center justify-between text-xs text-clinic-muted font-bold px-1">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">play_circle</span>
                                <span>{{ __('معاينة الفيديو قبل النشر:') }}</span>
                            </span>
                            <button type="button" onclick="clearSelectedVideo()" class="text-rose-500 hover:text-rose-700 text-xs cursor-pointer">
                                {{ __('إلغاء الملف') }}
                            </button>
                        </div>
                        <video id="video-preview-player" class="w-full max-h-56 rounded-2xl bg-black border border-slate-700 shadow-md" controls preload="metadata"></video>
                    </div>

                    <div id="file-error-msg" class="hidden text-xs font-bold text-rose-500 flex items-center gap-1 pt-1">
                        <span class="material-symbols-outlined text-[16px]">error</span>
                        <span id="file-error-text">{{ __('الملف غير صالح') }}</span>
                    </div>
                </div>

                <!-- عنوان الفيديو -->
                <div class="space-y-1.5">
                    <label for="video-title" class="text-xs font-bold text-clinic-text">{{ __('عنوان الفيديو (اختياري)') }}</label>
                    <input type="text" id="video-title" maxlength="255" placeholder="{{ __('اكتب عنواناً جذاباً للفيديو (مثال: جولة تعريفية بأحدث وحدات التعقيم)...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                @if ($bilingualContentEnabled ?? false)
                    <div class="space-y-1.5">
                        <label for="video-title-en" class="text-xs font-bold text-clinic-text flex items-center justify-between">
                            <span>{{ __('عنوان الفيديو بالإنجليزية (اختياري)') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <input type="text" id="video-title-en" dir="ltr" maxlength="255" placeholder="English video title" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                @endif

                <!-- تصنيف الفيديو (Input لتصنيفات الفيديوهات) -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="category-select" class="text-xs font-bold text-clinic-text">{{ __('تصنيف الفيديو') }}</label>
                        <a href="{{ url('/mobile/doctor-admin/video-categories') }}" class="text-[10px] text-clinic-primary hover:underline font-bold flex items-center gap-0.5">
                            <span class="material-symbols-outlined text-[13px]">add_circle</span>
                            <span>{{ __('إدارة التصنيفات') }}</span>
                        </a>
                    </div>
                    <select id="category-select" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        <option value="">{{ __('بدون تصنيف (فيديو عام للعيادة)') }}</option>
                        @foreach ($data['categories'] ?? [] as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- الفرع المستهدف -->
                <div class="space-y-1.5">
                    <label for="branch-select" class="text-xs font-bold text-clinic-text">{{ __('الفرع التابع له الفيديو (اختياري)') }}</label>
                    <select id="branch-select" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        <option value="">{{ __('جميع الفروع (فيديو عام للعيادة)') }}</option>
                        @foreach ($data['branches'] ?? [] as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- الوصف -->
                <div class="space-y-1.5">
                    <label for="video-description" class="text-xs font-bold text-clinic-text">{{ __('نص الرسالة أو الوصف (اختياري)') }}</label>
                    <textarea id="video-description" rows="2" placeholder="{{ __('وصف موجز لمحتوى الفيديو أو النصيحة الطبية المقدمة...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                </div>

                @if ($bilingualContentEnabled ?? false)
                    <div class="space-y-1.5">
                        <label for="video-description-en" class="text-xs font-bold text-clinic-text flex items-center justify-between">
                            <span>{{ __('الوصف بالإنجليزية (اختياري)') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <textarea id="video-description-en" dir="ltr" rows="2" maxlength="1000" placeholder="English video description" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                    </div>
                    <div class="space-y-1.5">
                        <label for="video-hashtags-en" class="text-xs font-bold text-clinic-text flex items-center justify-between">
                            <span>{{ __('الهاشتاجات بالإنجليزية (كل سطر = وسم)') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <textarea id="video-hashtags-en" dir="ltr" rows="2" placeholder="One hashtag per line" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                    </div>
                @endif

                <!-- تاريخ الصلاحية التلقائي -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text">{{ __('تاريخ انتهاء صلاحية النشر') }}</label>
                    <div class="w-full bg-clinic-bg-subtle/60 border border-clinic-border rounded-xl p-3 text-xs text-clinic-muted font-mono flex items-center justify-between">
                        <span>{{ now()->addDays(7)->format('Y-m-d H:i') }} {{ __('(صلاحية النشر أسبوع كامل)') }}</span>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">event_available</span>
                    </div>
                </div>

                <!-- زر النشر -->
                <button type="button" id="upload-video-btn" class="w-full min-h-[44px] py-3 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black shadow-xs flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer {{ ($data['recent_count'] ?? 0) >= ($data['max_allowed'] ?? 3) ? 'opacity-50 cursor-not-allowed' : '' }}">
                    <span class="material-symbols-outlined text-[18px]">publish</span>
                    <span>{{ __('نشر الفيديو للعيادة وتوثيقه') }}</span>
                </button>
            </div>

            <!-- 4. الفيديوهات النشطة حالياً مع زر الحذف لكل فيديو -->
            <div class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">{{ __('فيديوهات العيادة الحالية') }}</h5>
                    <span class="text-[11px] text-clinic-muted font-mono font-bold" id="videos-count-badge">{{ count($data['active_videos'] ?? []) }} {{ __('فيديو') }}</span>
                </div>

                <div class="space-y-2.5" id="videos-list-container">
                    @if(isset($data['active_videos']) && count($data['active_videos']) > 0)
                        @foreach ($data['active_videos'] as $video)
                            <div class="video-card-item bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5 text-start" id="video-card-{{ $video->id }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 overflow-hidden">
                                        <div class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[22px]">smart_display</span>
                                        </div>
                                        <div class="overflow-hidden space-y-0.5">
                                            <h6 class="text-xs font-bold text-clinic-text truncate">{{ $video->title ?: ($video->description ?: __('فيديو تعريفي للعيادة')) }}</h6>
                                            <div class="text-[10px] text-clinic-muted flex items-center gap-2 flex-wrap">
                                                @if($video->category)
                                                    <span class="bg-clinic-primary/10 text-clinic-primary px-2 py-0.5 rounded-md font-bold">{{ $video->category->name }}</span>
                                                @endif
                                                <span>{{ $video->duration_seconds }} {{ __('ثانية') }}</span>
                                                <span>•</span>
                                                @if($video->branch)
                                                    <span>{{ $video->branch->name }}</span>
                                                @else
                                                    <span>{{ __('عام') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- أزرار الإجراءات (تشغيل وحذف) -->
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($video->video_url)
                                            <a href="{{ $video->video_url }}" target="_blank" aria-label="{{ __('تشغيل الفيديو') }}" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-text flex items-center justify-center hover:bg-clinic-primary-soft hover:text-clinic-primary transition-colors">
                                                <span class="material-symbols-outlined text-[18px]">play_circle</span>
                                            </a>
                                        @endif
                                        <button type="button" onclick="confirmDeleteVideo({{ $video->id }}, '{{ addslashes($video->title ?: __('هذا الفيديو')) }}')" aria-label="{{ __('حذف الفيديو') }}" class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center hover:bg-rose-100 dark:hover:bg-rose-900/60 transition-colors cursor-pointer border border-rose-500/20" title="{{ __('حذف الفيديو') }}">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- إحصائيات المشاهدات والإعجابات -->
                                <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-[10px] text-clinic-muted font-mono">
                                    <div class="flex items-center gap-3">
                                        <span class="flex items-center gap-0.5 text-emerald-600 dark:text-emerald-400 font-bold">
                                            <span class="material-symbols-outlined text-[13px]">visibility</span>
                                            <span>{{ $video->views_count ?? 0 }} {{ __('مشاهدة') }}</span>
                                        </span>
                                        <span class="flex items-center gap-0.5 text-rose-500 font-bold">
                                            <span class="material-symbols-outlined text-[13px]">favorite</span>
                                            <span>{{ $video->likes_count ?? 0 }} {{ __('إعجاب') }}</span>
                                        </span>
                                        <span class="flex items-center gap-0.5 text-indigo-500 font-bold">
                                            <span class="material-symbols-outlined text-[13px]">bookmark</span>
                                            <span>{{ $video->saves_count ?? 0 }} {{ __('حفظ') }}</span>
                                        </span>
                                    </div>
                                    <span class="text-[9px]">{{ __('ينتهي:') }} {{ optional($video->expires_at)->format('Y-m-d') }}</span>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div id="no-videos-placeholder" class="bg-clinic-card rounded-2xl p-6 border border-clinic-border text-center space-y-1.5">
                            <span class="material-symbols-outlined text-[32px] text-clinic-muted">videocam_off</span>
                            <p class="text-xs font-bold text-clinic-text">{{ __('لا توجد فيديوهات نشطة حالياً') }}</p>
                            <p class="text-[11px] text-clinic-muted">{{ __('يمكنك رفع حتى 3 فيديوهات تثقيفية للعيادة أسبوعياً لمشاركتها مع المراجعين.') }}</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    <!-- 🛑 Confirmation Modal for Video Deletion -->
    <div id="delete-video-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-start">
            <div class="w-12 h-12 rounded-2xl bg-rose-500/15 text-rose-600 mx-auto flex items-center justify-center">
                <span class="material-symbols-outlined text-[28px]">delete_forever</span>
            </div>

            <div class="text-center space-y-1.5">
                <h4 class="text-sm font-black text-clinic-text">{{ __('حذف الفيديو التعريفي؟') }}</h4>
                <p class="text-xs text-clinic-muted leading-relaxed" id="delete-confirm-message">
                    {{ __('هل أنت متأكد من حذف هذا الفيديو؟ سيتم إزالته فوراً من العرض في تطبيق المرضى.') }}
                </p>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="closeDeleteModal()" class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    {{ __('إلغاء') }}
                </button>
                <button type="button" id="confirm-delete-btn" onclick="executeDeleteVideo()" class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">delete</span>
                    <span>{{ __('تأكيد الحذف') }}</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const clinicId = {{ $data['clinic_id'] ?? 0 }};
            const authToken = @json($data['api_token'] ?? null);
            const csrfToken = '{{ csrf_token() }}';

            let selectedVideoFile = null;
            let deleteTargetId = null;

            function getApiHeaders(isMultipart = false) {
                const headers = {
                    'Accept': 'application/json',
                    'X-Clinic-ID': String(clinicId),
                    'X-CSRF-TOKEN': csrfToken
                };
                if (!isMultipart) {
                    headers['Content-Type'] = 'application/json';
                }
                if (authToken) {
                    headers['Authorization'] = 'Bearer ' + authToken;
                }
                return headers;
            }

            function showToastNotification(message, type = 'info') {
                if (typeof window.showToast === 'function') {
                    window.showToast(message, type);
                    return;
                }
                const toastId = 'videos-floating-toast';
                let toast = document.getElementById(toastId);
                if (!toast) {
                    toast = document.createElement('div');
                    toast.id = toastId;
                    document.body.appendChild(toast);
                }

                const colors = {
                    success: 'bg-emerald-600 text-white',
                    error: 'bg-rose-600 text-white',
                    warning: 'bg-amber-500 text-white',
                    info: 'bg-clinic-primary text-white'
                };

                const icons = {
                    success: 'check_circle',
                    error: 'error',
                    warning: 'warning',
                    info: 'info'
                };

                toast.className = `fixed top-5 left-1/2 -translate-x-1/2 z-[9999] px-4 py-2.5 rounded-2xl shadow-xl text-xs font-bold transition-all duration-300 flex items-center gap-2 max-w-[90vw] text-start pointer-events-none opacity-100 translate-y-0 ${colors[type] || colors.info}`;
                toast.innerHTML = `<span class="material-symbols-outlined text-[18px]">${icons[type] || 'info'}</span><span>${message}</span>`;

                setTimeout(() => {
                    toast.classList.add('opacity-0', '-translate-y-2');
                }, 3500);
            }
            window.showToastNotification = showToastNotification;

            window.clearSelectedVideo = function () {
                selectedVideoFile = null;
                const fileInput = document.getElementById('video-file-input');
                const previewWrapper = document.getElementById('video-preview-wrapper');
                const previewPlayer = document.getElementById('video-preview-player');
                const durationBadge = document.getElementById('detected-duration-badge');
                const fileNameLabel = document.getElementById('video-filename');
                const errorMsg = document.getElementById('file-error-msg');

                if (fileInput) fileInput.value = '';
                if (previewPlayer) {
                    previewPlayer.pause();
                    previewPlayer.src = '';
                }
                if (previewWrapper) previewWrapper.classList.add('hidden');
                if (durationBadge) durationBadge.classList.add('hidden');
                if (errorMsg) errorMsg.classList.add('hidden');
                if (fileNameLabel) fileNameLabel.textContent = {{ \Illuminate\Support\Js::from(__('اضغط لاختيار ملف الفيديو')) }};
            };

            window.confirmDeleteVideo = function (id, title) {
                deleteTargetId = id;
                const msg = document.getElementById('delete-confirm-message');
                if (msg) {
                    msg.textContent = `${ {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من حذف فيديو')) }} } "${title}"${ {{ \Illuminate\Support\Js::from(__('؟ سيتم إزالته فوراً من العرض في تطبيق المرضى.')) }} }`;
                }
                document.getElementById('delete-video-modal').classList.remove('hidden');
            };

            window.closeDeleteModal = function () {
                deleteTargetId = null;
                document.getElementById('delete-video-modal').classList.add('hidden');
            };

            // حذف الفيديو عبر API مع X-Clinic-ID في الهيدر
            window.executeDeleteVideo = async function () {
                if (!deleteTargetId) return;
                const targetId = deleteTargetId;
                const deleteBtn = document.getElementById('confirm-delete-btn');
                const originalHtml = deleteBtn ? deleteBtn.innerHTML : '';
                if (deleteBtn) {
                    deleteBtn.disabled = true;
                    deleteBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[16px] animate-spin">refresh</span><span>جارٍ الحذف...</span>')) }};
                }

                try {
                    // نطلب الـ API مع الهيدر X-Clinic-ID
                    const response = await fetch(`/api/v1/clinic-videos/${targetId}`, {
                        method: 'DELETE',
                        headers: getApiHeaders()
                    });

                    const result = await response.json();

                    if (response.ok && (result.success !== false)) {
                        showToastNotification(result.message || {{ \Illuminate\Support\Js::from(__('تم حذف الفيديو بنجاح من العرض')) }}, 'success');
                        closeDeleteModal();
                        const card = document.getElementById(`video-card-${targetId}`);
                        if (card) {
                            card.remove();
                        }
                        const container = document.getElementById('videos-list-container');
                        const remainingCards = container ? container.querySelectorAll('.video-card-item') : [];
                        const countBadge = document.getElementById('videos-count-badge');
                        if (countBadge) countBadge.textContent = `${remainingCards.length} ${ {{ \Illuminate\Support\Js::from(__('فيديو')) }} }`;
                        if (remainingCards.length === 0 && container) {
                            container.innerHTML = `
                                <div id="no-videos-placeholder" class="bg-clinic-card rounded-2xl p-6 border border-clinic-border text-center space-y-1.5">
                                    <span class="material-symbols-outlined text-[32px] text-clinic-muted">videocam_off</span>
                                    <p class="text-xs font-bold text-clinic-text">${ {{ \Illuminate\Support\Js::from(__('لا توجد فيديوهات نشطة حالياً')) }} }</p>
                                    <p class="text-[11px] text-clinic-muted">${ {{ \Illuminate\Support\Js::from(__('يمكنك رفع حتى 3 فيديوهات تثقيفية للعيادة أسبوعياً لمشاركتها مع المراجعين.')) }} }</p>
                                </div>
                            `;
                        }
                    } else {
                        // محاولة ثانية عبر fallback route
                        const fallbackRes = await fetch(`/mobile/doctor-admin/videos-upload/${targetId}/delete`, {
                            method: 'POST',
                            headers: getApiHeaders(),
                            body: JSON.stringify({ id: targetId })
                        });
                        const fbData = await fallbackRes.json();
                        if (fallbackRes.ok && fbData.success) {
                            showToastNotification(fbData.message || {{ \Illuminate\Support\Js::from(__('تم حذف الفيديو بنجاح')) }}, 'success');
                            closeDeleteModal();
                            setTimeout(() => location.reload(), 500);
                        } else {
                            showToastNotification(result.message || fbData.message || {{ \Illuminate\Support\Js::from(__('تعذر حذف الفيديو')) }}, 'error');
                        }
                    }
                } catch (err) {
                    showToastNotification(err.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم لحذف الفيديو')) }}, 'error');
                } finally {
                    if (deleteBtn) {
                        deleteBtn.disabled = false;
                        deleteBtn.innerHTML = originalHtml;
                    }
                }
            };

            document.addEventListener('DOMContentLoaded', function () {
                const fileInput = document.getElementById('video-file-input');
                const fileNameLabel = document.getElementById('video-filename');
                const durationBadge = document.getElementById('detected-duration-badge');
                const uploadBtn = document.getElementById('upload-video-btn');
                const titleInput = document.getElementById('video-title');
                const categorySelect = document.getElementById('category-select');
                const branchSelect = document.getElementById('branch-select');
                const descInput = document.getElementById('video-description');
                const previewWrapper = document.getElementById('video-preview-wrapper');
                const previewPlayer = document.getElementById('video-preview-player');
                const fileError = document.getElementById('file-error-msg');
                const fileErrorText = document.getElementById('file-error-text');

                if (fileInput) {
                    fileInput.addEventListener('change', function () {
                        if (fileError) fileError.classList.add('hidden');

                        if (this.files && this.files[0]) {
                            const file = this.files[0];
                            const maxSizeBytes = 50 * 1024 * 1024; // 50MB

                            if (file.size > maxSizeBytes) {
                                if (fileError) {
                                    fileError.classList.remove('hidden');
                                    fileErrorText.textContent = {{ \Illuminate\Support\Js::from(__('حجم الفيديو يتجاوز 50 ميجابايت المسموح بها.')) }};
                                }
                                showToastNotification({{ \Illuminate\Support\Js::from(__('حجم الفيديو يتجاوز 50 ميجابايت')) }}, 'error');
                                clearSelectedVideo();
                                return;
                            }

                            // فحص المدة والمعاينة
                            const objectUrl = URL.createObjectURL(file);
                            const tempVideo = document.createElement('video');
                            tempVideo.preload = 'metadata';
                            tempVideo.src = objectUrl;

                            tempVideo.onloadedmetadata = function () {
                                const duration = Math.round(tempVideo.duration);
                                if (duration > 60) {
                                    if (fileError) {
                                        fileError.classList.remove('hidden');
                                        fileErrorText.textContent = `${ {{ \Illuminate\Support\Js::from(__('مدة الفيديو (')) }} }${duration} ${ {{ \Illuminate\Support\Js::from(__('ثانية) تتجاوز الحد الأقصى المسموح (60 ثانية).')) }} }`;
                                    }
                                    showToastNotification(`${ {{ \Illuminate\Support\Js::from(__('مدة الفيديو (')) }} }${duration} ${ {{ \Illuminate\Support\Js::from(__('ثانية) تتجاوز 60 ثانية')) }} }`, 'error');
                                    clearSelectedVideo();
                                    return;
                                }

                                selectedVideoFile = file;
                                fileNameLabel.textContent = file.name + ' (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB)';
                                if (durationBadge) {
                                    durationBadge.classList.remove('hidden');
                                    durationBadge.textContent = `${duration} ${ {{ \Illuminate\Support\Js::from(__('ثانية')) }} }`;
                                }
                                if (previewPlayer && previewWrapper) {
                                    previewPlayer.src = objectUrl;
                                    previewWrapper.classList.remove('hidden');
                                }
                            };
                        }
                    });
                }

                if (uploadBtn) {
                    uploadBtn.addEventListener('click', async function () {
                        const recentCount = {{ $data['recent_count'] ?? 0 }};
                        const maxAllowed = {{ $data['max_allowed'] ?? 3 }};

                        if (recentCount >= maxAllowed) {
                            showToastNotification({{ \Illuminate\Support\Js::from(__('تم استهلاك الحد الأسبوعي للفيديوهات (3 فيديوهات أسبوعياً)')) }}, 'warning');
                            return;
                        }

                        if (!selectedVideoFile) {
                            showToastNotification({{ \Illuminate\Support\Js::from(__('يرجى اختيار ملف فيديو صالح أولاً')) }}, 'warning');
                            return;
                        }

                        const title = titleInput ? titleInput.value.trim() : '';
                        const desc = descInput ? descInput.value.trim() : '';
                        const titleEnInput = document.getElementById('video-title-en');
                        const descEnInput = document.getElementById('video-description-en');
                        const hashtagsEnInput = document.getElementById('video-hashtags-en');
                        const titleEn = titleEnInput ? titleEnInput.value.trim() : undefined;
                        const descEn = descEnInput ? descEnInput.value.trim() : undefined;
                        const hashtagsEn = hashtagsEnInput ? hashtagsEnInput.value.trim() : undefined;
                        const categoryId = categorySelect ? categorySelect.value : '';
                        const branchId = branchSelect ? branchSelect.value : '';

                        uploadBtn.disabled = true;
                        uploadBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span><span>جاري رفع ونشر الفيديو للعيادة...</span>')) }};

                        const formData = new FormData();
                        formData.append('video', selectedVideoFile);
                        if (title) formData.append('title', title);
                        if (titleEn !== undefined) formData.append('title_en', titleEn);
                        if (desc) formData.append('description', desc);
                        if (descEn !== undefined) formData.append('description_en', descEn);
                        if (hashtagsEn !== undefined) formData.append('hashtags_en', hashtagsEn);
                        if (categoryId) formData.append('video_category_id', categoryId);
                        if (branchId) formData.append('branch_id', branchId);

                        try {
                            // إرسال عبر API المعتمد: POST /api/v1/clinic-videos مع هيدر X-Clinic-ID
                            const response = await fetch('/api/v1/clinic-videos', {
                                method: 'POST',
                                headers: getApiHeaders(true),
                                body: formData
                            });

                            const data = await response.json();

                            if ((response.ok || response.status === 201) && data.success) {
                                showToastNotification(data.message || {{ \Illuminate\Support\Js::from(__('تم نشر الفيديو بنجاح ومشاركته مع المرضى')) }}, 'success');
                                setTimeout(() => location.reload(), 700);
                            } else {
                                // محاولة ثانية عبر Fallback Web route
                                const fbResponse = await fetch('{{ url('/mobile/doctor-admin/videos-upload') }}', {
                                    method: 'POST',
                                    headers: getApiHeaders(true),
                                    body: formData
                                });
                                const fbData = await fbResponse.json();
                                if (fbResponse.ok && fbData.success) {
                                    showToastNotification(fbData.message || {{ \Illuminate\Support\Js::from(__('تم نشر الفيديو بنجاح ومشاركته مع المرضى')) }}, 'success');
                                    setTimeout(() => location.reload(), 700);
                                } else {
                                    let errorMsg = data.message || fbData.message || {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء رفع الفيديو.')) }};
                                    if (data.errors) {
                                        const firstErr = Object.values(data.errors).flat()[0];
                                        if (firstErr) errorMsg = firstErr;
                                    }
                                    showToastNotification(errorMsg, 'error');
                                    uploadBtn.disabled = false;
                                    uploadBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px]">publish</span><span>نشر الفيديو للعيادة وتوثيقه</span>')) }};
                                }
                            }
                        } catch (err) {
                            showToastNotification(err.message || {{ \Illuminate\Support\Js::from(__('فشل نشر الفيديو، يرجى المحاولة لاحقاً')) }}, 'error');
                            uploadBtn.disabled = false;
                            uploadBtn.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="material-symbols-outlined text-[18px]">publish</span><span>نشر الفيديو للعيادة وتوثيقه</span>')) }};
                        }
                    });
                }
            });
        })();
    </script>
</x-mobile.layout>
