<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.lab_page_title', ['doctor' => $data['doctor_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                :backUrl="isset($member) ? route('mobile.profile.family-members') : route('mobile.profile')" 
                :title="isset($member) ? __('mobile.family.file_of', ['name' => \Illuminate\Support\Str::before($member['name'].' ', ' ')]) : __('mobile.profile.lab_header_title')" 
                :subtitle="__('mobile.profile.lab_header_subtitle')" 
                :showMenu="true" 
                :showThemeToggle="false" 
            />
        <x-mobile.profile.member-file-banner :member="$member ?? null"/>
        </div>

        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-start" id="lab-reports-container">
            
            <x-mobile.profile.lab-reports.header-stats 
                :totalFiles="$data['total_files'] ?? 0"
            />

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
                        <h4 class="text-sm font-black text-clinic-text">{{ __('mobile.profile.no_lab_reports_title') }}</h4>
                        <p class="text-xs text-clinic-muted max-w-xs mx-auto leading-relaxed">
                            {{ __('mobile.profile.no_lab_reports_desc') }}
                        </p>
                    </div>
                    <div class="pt-2 flex items-center justify-center">
                        <button type="button" 
                                data-on-click="window.openLabUploadModal && window.openLabUploadModal()"
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white text-xs font-black shadow-xs transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">upload_file</span>
                            <span>{{ __('mobile.profile.upload_report_btn') }}</span>
                        </button>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <x-slot:modals>
        <x-mobile.profile.lab-reports.upload-modal/>
        <x-mobile.profile.lab-reports.preview-modal/>
    </x-slot:modals>

    @push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}" data-page-script>
        (function() {
            // Messages show as the app's toast, not a browser alert box. A success message
            // is kept across the reload that refreshes the list, then shown.
            const notify = (message, type) => {
                if (window.showToast) { window.showToast(message, type); } else { window.appAlert(message); }
            };
            const pendingToastKey = 'dlinic_pending_toast';
            try {
                const pending = JSON.parse(sessionStorage.getItem(pendingToastKey) || 'null');
                if (pending && pending.message) {
                    sessionStorage.removeItem(pendingToastKey);
                    setTimeout(() => notify(pending.message, pending.type || 'success'), 300);
                }
            } catch (e) {}
            const notifyAfterReload = (message) => {
                try { sessionStorage.setItem(pendingToastKey, JSON.stringify({ message, type: 'success' })); } catch (e) {}
                window.location.reload();
            };
            const labLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.profile'));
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
                    notify(labLabels.lab_select_file_alert, 'warning');
                    return;
                }

                const title = titleInput ? titleInput.value.trim() : '';
                if (!title) {
                    notify(labLabels.lab_enter_title_alert, 'warning');
                    if (titleInput) titleInput.focus();
                    return;
                }

                const labName = labNameInput ? labNameInput.value.trim() : '';
                if (!labName) {
                    notify(labLabels.lab_enter_lab_alert, 'warning');
                    if (labNameInput) labNameInput.focus();
                    return;
                }

                const reportDate = dateInput ? dateInput.value : '';
                if (!reportDate) {
                    notify(labLabels.lab_enter_date_alert, 'warning');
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
                        submitBtn.innerHTML = `<span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span><span>${labLabels.lab_uploading}</span>`;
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
                        notifyAfterReload(result.message || labLabels.lab_upload_success);
                    } else {
                        const errMsg = (result && result.message) ? result.message : labLabels.lab_upload_failed;
                        notify(errMsg, 'error');
                    }
                } catch (error) {
                    console.error('Lab upload error:', error);
                    notify(labLabels.lab_network_error, 'error');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = `<span class="material-symbols-outlined text-[18px]">check_circle</span><span>${labLabels.lab_confirm_save_btn}</span>`;
                    }
                }
            };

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
                if (modalSource) modalSource.textContent = labName || labLabels.lab_source_default;
                if (modalDate) modalDate.textContent = (labLabels.lab_exam_date_prefix || '') + (date || '');
                if (modalStatus) modalStatus.textContent = status || labLabels.lab_recorded_status;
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
