<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>فيديوهات العيادة التعريفية القصيرة (SRS 2.9)</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="فيديوهات العيادة التعريفية" subtitle="الفيديوهات التوعوية والتعريفية القصيرة" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Content (relies on layout scroll, no nested scroll) -->
        <div class="p-4 space-y-4 pb-28 text-right">

            <!-- 1. شريط سياسة وقواعد النظام (SRS 2.9) -->
            <div class="bg-clinic-primary-soft/70 border border-clinic-primary/30 rounded-2xl p-3.5 text-xs text-clinic-text space-y-1.5">
                <div class="flex items-center gap-1.5 font-bold text-clinic-primary">
                    <span class="material-symbols-outlined text-[18px]">info</span>
                    <span class="text-xs">ضوابط نشر فيديوهات العيادة:</span>
                </div>
                <p class="text-[11px] text-clinic-muted leading-relaxed">
                    • الحد الأقصى: 3 فيديوهات لكل عيادة خلال 7 أيام.<br>
                    • الحد الأقصى لكل فيديو: 60 ثانية بحجم لا يتجاوز 50 ميجابايت.<br>
                    • حذف تلقائي بعد انتهاء الصلاحية (24 ساعة من النشر).
                </p>
            </div>

            <!-- 2. عداد الفيديوهات خلال 7 أيام -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border flex items-center justify-between shadow-2xs">
                <div>
                    <h3 class="text-xs font-bold text-clinic-text">الفيديوهات المرفوعة هذا الأسبوع</h3>
                    <span class="text-[11px] text-clinic-muted">
                        @if(($data['recent_count'] ?? 0) >= ($data['max_allowed'] ?? 3))
                            <span class="text-rose-500 font-bold">تم استهلاك الحد الأسبوعي بالكامل</span>
                        @else
                            متبقي لك {{ ($data['max_allowed'] ?? 3) - ($data['recent_count'] ?? 0) }} فيديو هذا الأسبوع
                        @endif
                    </span>
                </div>
                <span class="text-xs font-black {{ ($data['recent_count'] ?? 0) >= 3 ? 'text-rose-600 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50' : 'text-clinic-primary bg-clinic-primary-soft border border-clinic-primary/20' }} font-mono px-3 py-1.5 rounded-xl">
                    {{ $data['recent_count'] ?? 0 }} / {{ $data['max_allowed'] ?? 3 }} فيديوهات
                </span>
            </div>

            <!-- 3. نموذج رفع الفيديو (Form Inputs) -->
            <div class="bg-clinic-card rounded-3xl p-4.5 border border-clinic-border shadow-xs space-y-4">
                <h4 class="text-sm font-black text-clinic-text">رفع فيديو تعريفي جديد</h4>

                <!-- اختيار ملف الفيديو -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-clinic-text flex items-center justify-between">
                        <span>ملف الفيديو (إجباري - أقصى مدة 60 ثانية) <span class="text-rose-500">*</span></span>
                        <span id="detected-duration-badge" class="hidden text-[11px] bg-clinic-primary-soft text-clinic-primary px-2 py-0.5 rounded-lg font-mono font-bold">00:00</span>
                    </label>

                    <div id="dropzone-box" class="border-2 border-dashed border-clinic-border rounded-2xl p-5 flex flex-col items-center justify-center space-y-2 cursor-pointer hover:border-clinic-primary/50 transition-colors relative">
                        <input type="file" id="video-file-input" accept="video/mp4,video/quicktime,video/webm" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">
                        <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">video_call</span>
                        </div>
                        <span id="video-filename" class="text-xs font-bold text-clinic-text">اضغط لاختيار ملف الفيديو</span>
                        <span class="text-[11px] text-clinic-muted font-mono">MP4, MOV, WebM (أقصى حجم 50MB و 60 ثانية)</span>
                    </div>

                    <!-- Video Preview Player (Hidden until selected) -->
                    <div id="video-preview-wrapper" class="hidden space-y-2 pt-2">
                        <div class="flex items-center justify-between text-xs text-clinic-muted font-bold px-1">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">play_circle</span>
                                <span>معاينة الفيديو قبل النشر:</span>
                            </span>
                            <button type="button" onclick="clearSelectedVideo()" class="text-rose-500 hover:text-rose-700 text-xs cursor-pointer">
                                إلغاء الملف
                            </button>
                        </div>
                        <video id="video-preview-player" class="w-full max-h-56 rounded-2xl bg-black border border-slate-700 shadow-md" controls preload="metadata"></video>
                    </div>

                    <div id="file-error-msg" class="hidden text-xs font-bold text-rose-500 flex items-center gap-1 pt-1">
                        <span class="material-symbols-outlined text-[16px]">error</span>
                        <span id="file-error-text">الملف غير صالح</span>
                    </div>
                </div>

                <!-- الفرع المستهدف -->
                <div class="space-y-1.5">
                    <label for="branch-select" class="text-xs font-bold text-clinic-text">الفرع التابع له الفيديو (اختياري)</label>
                    <select id="branch-select" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        <option value="">جميع الفروع (فيديو عام للعيادة)</option>
                        @foreach ($data['branches'] ?? [] as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- الوصف -->
                <div class="space-y-1.5">
                    <label for="video-description" class="text-xs font-bold text-clinic-text">نص الرسالة أو الوصف (اختياري)</label>
                    <textarea id="video-description" rows="2" placeholder="وصف موجز لمحتوى الفيديو أو النصيحة الطبية المقدمة..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                </div>

                <!-- تاريخ الانتهاء التلقائي (Read-only DateTime) -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text">تاريخ الانتهاء التلقائي (محسوب من النظام)</label>
                    <div class="w-full bg-clinic-bg-subtle/60 border border-clinic-border rounded-xl p-3 text-xs text-clinic-muted font-mono flex items-center justify-between">
                        <span>{{ now()->addHours(24)->format('Y-m-d H:i') }} (بعد 24 ساعة من النشر)</span>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">schedule</span>
                    </div>
                </div>

                <!-- زر النشر -->
                <button type="button" id="upload-video-btn" class="w-full min-h-[44px] py-3 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black shadow-xs flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer {{ ($data['recent_count'] ?? 0) >= ($data['max_allowed'] ?? 3) ? 'opacity-50 cursor-not-allowed' : '' }}">
                    <span class="material-symbols-outlined text-[18px]">publish</span>
                    <span>نشر الفيديو للعيادة وتوثيقه</span>
                </button>
            </div>

            <!-- 4. الفيديوهات النشطة حالياً -->
            <div class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">الفيديوهات النشطة حالياً</h5>
                    <span class="text-[11px] text-clinic-muted font-mono font-bold">{{ count($data['active_videos'] ?? []) }} فيديو</span>
                </div>

                @if(isset($data['active_videos']) && count($data['active_videos']) > 0)
                    <div class="space-y-2.5">
                        @foreach ($data['active_videos'] as $video)
                            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 overflow-hidden">
                                    <div class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[22px]">smart_display</span>
                                    </div>
                                    <div class="overflow-hidden space-y-0.5">
                                        <h6 class="text-xs font-bold text-clinic-text truncate">{{ $video->title ?: ($video->description ?: 'فيديو تعريفي للعيادة') }}</h6>
                                        <div class="text-[10px] text-clinic-muted font-mono flex items-center gap-2">
                                            <span>⏱ {{ $video->duration_seconds }} ثانية</span>
                                            <span>•</span>
                                            @if($video->branch)
                                                <span>🏢 {{ $video->branch->name }}</span>
                                            @else
                                                <span>🏢 عام</span>
                                            @endif
                                            <span>•</span>
                                            <span>ينتهي: {{ optional($video->expires_at)->format('m/d') }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if($video->video_url)
                                        <a href="{{ $video->video_url }}" target="_blank" aria-label="تشغيل الفيديو" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-text flex items-center justify-center hover:bg-clinic-primary-soft hover:text-clinic-primary transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">play_circle</span>
                                        </a>
                                    @endif
                                    <button type="button" onclick="confirmDeleteVideo({{ $video->id ?? 0 }})" aria-label="حذف الفيديو" class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center hover:bg-rose-100 dark:hover:bg-rose-900/60 transition-colors cursor-pointer">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bg-clinic-card rounded-2xl p-6 border border-clinic-border text-center space-y-1.5">
                        <span class="material-symbols-outlined text-[32px] text-clinic-muted">videocam_off</span>
                        <p class="text-xs font-bold text-clinic-text">لا توجد فيديوهات نشطة حالياً</p>
                        <p class="text-[11px] text-clinic-muted">يمكنك رفع حتى 3 فيديوهات تثقيفية للعيادة أسبوعياً لمشاركتها مع المراجعين.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>

    <!-- 🛑 Confirmation Modal for Story Deletion -->
    <div id="delete-story-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-right">
            <div class="w-12 h-12 rounded-2xl bg-rose-500/15 text-rose-600 mx-auto flex items-center justify-center">
                <span class="material-symbols-outlined text-[28px]">delete_forever</span>
            </div>

            <div class="text-center space-y-1.5">
                <h4 class="text-sm font-black text-clinic-text">حذف الفيديو التوعوي؟</h4>
                <p class="text-xs text-clinic-muted leading-relaxed">
                    هل أنت متأكد من حذف هذا الفيديو؟ سيتم إزالته فوراً من العرض في تطبيق المرضى.
                </p>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="closeDeleteModal()" class="flex-1 min-h-[44px] py-2.5 rounded-xl border border-clinic-border text-clinic-muted hover:text-clinic-text font-bold text-xs transition-colors cursor-pointer">
                    إلغاء
                </button>
                <button type="button" id="confirm-delete-btn" onclick="executeDeleteVideo()" class="flex-1 min-h-[44px] py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">delete</span>
                    <span>تأكيد الحذف</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        let selectedVideoFile = null;
        let deleteTargetId = null;

        function clearSelectedVideo() {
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
            if (fileNameLabel) fileNameLabel.textContent = 'اضغط لاختيار ملف الفيديو';
        }

        function confirmDeleteVideo(id) {
            deleteTargetId = id;
            document.getElementById('delete-story-modal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            deleteTargetId = null;
            document.getElementById('delete-story-modal').classList.add('hidden');
        }

        async function executeDeleteVideo() {
            if (!deleteTargetId) return;
            const targetId = deleteTargetId;
            closeDeleteModal();

            try {
                const response = await fetch(`/mobile/doctor-admin/stories/${targetId}/delete`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ id: targetId })
                });

                const data = await response.json();
                if (response.ok && data.success) {
                    if (window.showToast) window.showToast(data.message || 'تم حذف الفيديو بنجاح من العرض 🗑️', 'success');
                    setTimeout(() => location.reload(), 500);
                } else {
                    if (window.showToast) window.showToast(data.message || 'حدث خطأ أثناء محاولة الحذف', 'error');
                }
            } catch (err) {
                if (window.showToast) window.showToast('تعذر الاتصال بالخادم لحذف الفيديو', 'error');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const fileInput = document.getElementById('video-file-input');
            const fileNameLabel = document.getElementById('video-filename');
            const durationBadge = document.getElementById('detected-duration-badge');
            const uploadBtn = document.getElementById('upload-video-btn');
            const descInput = document.getElementById('video-description');
            const branchSelect = document.getElementById('branch-select');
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
                                fileErrorText.textContent = 'حجم الفيديو يتجاوز 50 ميجابايت المسموح بها.';
                            }
                            if (window.showToast) window.showToast('حجم الفيديو يتجاوز 50 ميجابايت', 'error');
                            clearSelectedVideo();
                            return;
                        }

                        // Load video object to check duration & preview
                        const objectUrl = URL.createObjectURL(file);
                        const tempVideo = document.createElement('video');
                        tempVideo.preload = 'metadata';
                        tempVideo.src = objectUrl;

                        tempVideo.onloadedmetadata = function () {
                            const duration = Math.round(tempVideo.duration);
                            if (duration > 60) {
                                if (fileError) {
                                    fileError.classList.remove('hidden');
                                    fileErrorText.textContent = `مدة الفيديو (${duration} ثانية) تتجاوز الحد الأقصى المسموح (60 ثانية).`;
                                }
                                if (window.showToast) window.showToast(`مدة الفيديو (${duration} ثانية) تتجاوز 60 ثانية`, 'error');
                                clearSelectedVideo();
                                return;
                            }

                            selectedVideoFile = file;
                            fileNameLabel.textContent = file.name + ' (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB)';
                            if (durationBadge) {
                                durationBadge.classList.remove('hidden');
                                durationBadge.textContent = `${duration} ثانية`;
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
                uploadBtn.addEventListener('click', function () {
                    const recentCount = {{ $data['recent_count'] ?? 0 }};
                    const maxAllowed = {{ $data['max_allowed'] ?? 3 }};

                    if (recentCount >= maxAllowed) {
                        if (window.showToast) window.showToast('تم استهلاك الحد الأسبوعي للفيديوهات (3 فيديوهات أسبوعياً) ⚠️', 'warning');
                        return;
                    }

                    if (!selectedVideoFile) {
                        if (window.showToast) window.showToast('يرجى اختيار ملف فيديو صالح أولاً 🎬', 'warning');
                        return;
                    }

                    const desc = descInput ? descInput.value.trim() : '';
                    const title = desc ? (desc.length > 50 ? desc.substring(0, 50) + '...' : desc) : 'فيديو تعريفي للعيادة';

                    uploadBtn.disabled = true;
                    uploadBtn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span><span>جاري رفع ونشر الفيديو...</span>';

                    const formData = new FormData();
                    formData.append('title', title);
                    formData.append('caption', desc);
                    formData.append('type', 'video');
                    if (selectedVideoFile) {
                        formData.append('video', selectedVideoFile);
                    }
                    if (branchSelect && branchSelect.value) {
                        formData.append('branch_id', branchSelect.value);
                    }

                    fetch('{{ route('mobile.doctor-admin.stories-upload.store') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: formData
                    })
                    .then(async r => {
                        const data = await r.json();
                        if (!r.ok || !data.success) {
                            throw new Error(data.message || 'حدث خطأ أثناء رفع الفيديو.');
                        }
                        return data;
                    })
                    .then(data => {
                        if (window.showToast) window.showToast(data.message || 'تم نشر الفيديو بنجاح ومشاركته مع المرضى 🎬', 'success');
                        setTimeout(() => location.reload(), 700);
                    })
                    .catch(err => {
                        uploadBtn.disabled = false;
                        uploadBtn.innerHTML = '<span class="material-symbols-outlined text-[18px]">publish</span><span>نشر الفيديو للعيادة وتوثيقه</span>';
                        if (window.showToast) window.showToast(err.message || 'فشل نشر الفيديو، يرجى المحاولة لاحقاً', 'error');
                    });
                });
            }
        });
    </script>
</x-mobile.layout>
