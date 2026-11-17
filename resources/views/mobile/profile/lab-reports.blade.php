<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>التحاليل والأشعة الطبية - عيادة {{ $data['doctor_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                :backUrl="route('mobile.profile')" 
                title="التحاليل والأشعة الطبية" 
                subtitle="أرشيف المختبرات والتقارير والفحوصات" 
                :showMenu="true" 
                :showThemeToggle="false" 
            />
        </div>

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right" id="lab-reports-container">
            
            <!-- 1. شريط إحصائي علوي مع زر رفع التقرير -->
            <x-mobile.profile.lab-reports.header-stats 
                :totalFiles="$data['total_files'] ?? 0"
            />

            <!-- 2. قائمة بطاقات التحاليل والأشعة المباشرة بدون فلاتر تصنيف معقدة -->
            <div class="space-y-3" id="lab-reports-cards-list">
                @foreach ($data['reports'] as $report)
                    <x-mobile.profile.lab-reports.report-card :report="$report" />
                @endforeach
            </div>

            @if (empty($data['reports']))
                <div class="bg-clinic-card rounded-3xl p-6 border border-dashed border-clinic-border text-center space-y-3 py-8">
                    <div class="w-14 h-14 rounded-2xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center mx-auto border border-purple-500/20 shadow-xs">
                        <span class="material-symbols-outlined text-[28px]">science</span>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-sm font-black text-clinic-text">لا توجد تقارير مختبر أو أشعة مسجلة حالياً</h4>
                        <p class="text-xs text-clinic-muted max-w-xs mx-auto leading-relaxed">
                            يمكنك رفع نتائج الفحوصات والتحاليل لمشاركتها فوراً مع طبيبك المعالج.
                        </p>
                    </div>
                    <div class="pt-2 flex items-center justify-center">
                        <button type="button" 
                                onclick="window.openLabUploadModal && window.openLabUploadModal()"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white text-xs font-black shadow-xs transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">upload_file</span>
                            <span>رفع تقرير / تحليل</span>
                        </button>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <!-- 🔹 3. المودالات التفاعلية داخل فريم الهاتف -->
    <x-slot:modals>
        <x-mobile.profile.lab-reports.upload-modal/>
        <x-mobile.profile.lab-reports.preview-modal/>
    </x-slot:modals>

    @push('scripts')
    <script data-page-script>
        (function() {
            // 🌟 1. التحكم بمودال رفع التقرير
            const uploadModal = document.getElementById('lab-upload-modal');
            const fileInput = document.getElementById('lab-file-input');
            const cameraInput = document.getElementById('lab-camera-input');
            const titleInput = document.getElementById('lab-title-input');
            const labNameInput = document.getElementById('lab-name-input');
            const dateInput = document.getElementById('lab-date-input');
            const notesInput = document.getElementById('lab-notes-input');
            const previewBox = document.getElementById('lab-upload-preview-box');
            const previewFilename = document.getElementById('lab-upload-filename');
            const previewFilesize = document.getElementById('lab-upload-filesize');
            const submitBtn = document.getElementById('lab-upload-submit-btn');

            window.openLabUploadModal = function() {
                if (uploadModal) uploadModal.classList.remove('hidden');
            };

            window.closeLabUploadModal = function() {
                if (uploadModal) uploadModal.classList.add('hidden');
                window.resetLabUploadFile && window.resetLabUploadFile();
            };

            window.handleLabFileSelected = function(input) {
                if (input.files && input.files[0]) {
                    const file = input.files[0];
                    if (previewFilename) previewFilename.textContent = file.name;
                    if (previewFilesize) previewFilesize.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
                    if (previewBox) {
                        previewBox.classList.remove('hidden');
                        previewBox.classList.add('flex');
                    }
                    if (titleInput && !titleInput.value.trim()) {
                        titleInput.value = file.name.replace(/\.[^/.]+$/, "");
                    }
                }
            };

            window.resetLabUploadFile = function() {
                if (fileInput) fileInput.value = '';
                if (cameraInput) cameraInput.value = '';
                if (previewBox) {
                    previewBox.classList.add('hidden');
                    previewBox.classList.remove('flex');
                }
                if (titleInput) titleInput.value = '';
                if (labNameInput) labNameInput.value = '';
                if (notesInput) notesInput.value = '';
            };

            window.submitLabReport = async function() {
                const file = (cameraInput && cameraInput.files && cameraInput.files[0])
                    ? cameraInput.files[0]
                    : (fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null);

                if (!file) {
                    alert('يرجى التقاط صورة بالكاميرا أو اختيار ملف PDF / صورة من الاستوديو أولاً.');
                    return;
                }

                const title = titleInput ? titleInput.value.trim() : '';
                if (!title) {
                    alert('يرجى كتابة اسم أو نوع التحليل / الفحص.');
                    if (titleInput) titleInput.focus();
                    return;
                }

                const labName = labNameInput ? labNameInput.value.trim() : '';
                if (!labName) {
                    alert('يرجى إدخال اسم المعمل أو المركز الطبي.');
                    if (labNameInput) labNameInput.focus();
                    return;
                }

                const reportDate = dateInput ? dateInput.value : '';
                if (!reportDate) {
                    alert('يرجى تحديد تاريخ الفحص.');
                    if (dateInput) dateInput.focus();
                    return;
                }

                const formData = new FormData();
                formData.append('file', file);
                formData.append('title', title);
                formData.append('lab_name', labName);
                formData.append('report_date', reportDate);
                if (notesInput && notesInput.value.trim()) {
                    formData.append('notes', notesInput.value.trim());
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    || '{{ csrf_token() }}';

                try {
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span><span>جاري رفع التقرير الطبي...</span>';
                    }

                    const response = await fetch('{{ route('mobile.profile.lab-reports.upload') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    const result = await response.json();

                    if (response.ok && result.success) {
                        alert(result.message || 'تم رفع التقرير بنجاح وحفظه في ملفك الطبي.');
                        window.location.reload();
                    } else {
                        const errMsg = (result && result.message) ? result.message : 'حدث خطأ أثناء رفع الملف. يرجى التحقق من الملف والمحاولة مرة أخرى.';
                        alert(errMsg);
                    }
                } catch (error) {
                    console.error('Lab upload error:', error);
                    alert('تعذر إرسال التقرير الطبي. يرجى التحقق من اتصالك بالإنترنت ثم إعادة المحاولة.');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<span class="material-symbols-outlined text-[18px]">check_circle</span><span>تأكيد الحفظ في الملف الطبي</span>';
                    }
                }
            };

            // 🌟 2. التحكم بمودال المعاينة (Bottom Sheet)
            const previewModal = document.getElementById('lab-preview-modal');
            const modalTitle = document.getElementById('lab-modal-title');
            const modalSubtitle = document.getElementById('lab-modal-subtitle');
            const modalImg = document.getElementById('lab-modal-image');
            const modalId = document.getElementById('lab-modal-id');
            const modalSource = document.getElementById('lab-modal-source');
            const modalDate = document.getElementById('lab-modal-date');
            const modalStatus = document.getElementById('lab-modal-status-badge');
            let currentDownloadId = '';

            window.previewLabReport = function(id, title, imageUrl, labName, date, status) {
                if (modalTitle) modalTitle.textContent = title;
                if (modalSubtitle) modalSubtitle.textContent = (labName || '') + ' • ' + (id || '');
                if (modalImg) modalImg.src = imageUrl || '';
                if (modalId) modalId.textContent = id;
                if (modalSource) modalSource.textContent = labName || 'المختبر المعتمد';
                if (modalDate) modalDate.textContent = 'تاريخ الفحص: ' + (date || '');
                if (modalStatus) modalStatus.textContent = status || 'مسجل';
                currentDownloadId = id;

                if (previewModal) previewModal.classList.remove('hidden');
            };

            window.closeLabPreviewModal = function() {
                if (previewModal) previewModal.classList.add('hidden');
            };
        })();
    </script>
    @endpush
</x-mobile.layout>
