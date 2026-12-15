<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.rx_page_title', ['doctor' => $data['doctor_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                :backUrl="isset($member) ? route('mobile.profile.family-members') : route('mobile.profile')" 
                :title="isset($member) ? __('mobile.family.file_of', ['name' => \Illuminate\Support\Str::before($member['name'].' ', ' ')]) : __('mobile.profile.rx_header_title')" 
                :subtitle="__('mobile.profile.rx_header_subtitle')" 
                :showMenu="true" 
                :showThemeToggle="false" 
            />
        <x-mobile.profile.member-file-banner :member="$member ?? null"/>
        </div>

        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-start" id="prescriptions-container">
            
            <x-mobile.profile.prescriptions.header-stats 
                :totalCount="$data['total_count'] ?? 0"
            />

            @if (!empty($data['prescriptions_by_doctor']))
                <div class="space-y-4" id="prescriptions-doctor-groups">
                    @foreach ($data['prescriptions_by_doctor'] as $group)
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between px-1">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                                        <span class="material-symbols-outlined text-[18px]">{{ $group['is_patient_upload'] ? 'folder_shared' : 'stethoscope' }}</span>
                                    </div>
                                    <div>
                                        <h3 class="text-xs font-black text-clinic-text">{{ $group['doctor_name'] }}</h3>
                                        <p class="text-[9px] text-clinic-muted font-medium">{{ $group['doctor_specialty'] }}</p>
                                    </div>
                                </div>
                                <span class="text-[9px] font-mono font-bold px-2 py-0.5 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border">
                                    {{ __('mobile.profile.rx_count_badge', ['count' => count($group['prescriptions'])]) }}
                                </span>
                            </div>

                            <div class="space-y-2.5">
                                @foreach ($group['prescriptions'] as $prescription)
                                    <x-mobile.profile.prescriptions.prescription-card :prescription="$prescription" />
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-clinic-card rounded-3xl p-6 border border-dashed border-clinic-border text-center space-y-3 py-8">
                    <div class="w-14 h-14 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center mx-auto border border-clinic-primary/20 shadow-xs">
                        <span class="material-symbols-outlined text-[28px]">prescriptions</span>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-sm font-black text-clinic-text">{{ __('mobile.profile.no_rx_title') }}</h4>
                        <p class="text-xs text-clinic-muted max-w-xs mx-auto leading-relaxed">
                            {{ __('mobile.profile.no_rx_desc') }}
                        </p>
                    </div>
                    <div class="pt-2 flex flex-wrap items-center justify-center gap-2">
                        <a href="{{ route('mobile.booking') }}" 
                           class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white text-xs font-black shadow-xs transition-all">
                            <span class="material-symbols-outlined text-[18px]">calendar_add_on</span>
                            <span>{{ __('mobile.profile.book_first_visit') }}</span>
                        </a>
                        <button type="button" 
                                data-on-click="window.openPrescriptionUploadModal && window.openPrescriptionUploadModal()"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-clinic-bg-card border border-clinic-border hover:bg-clinic-bg-subtle active:scale-95 text-clinic-text text-xs font-bold shadow-xs transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">cloud_upload</span>
                            <span>{{ __('mobile.profile.upload_new_rx') }}</span>
                        </button>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <x-slot:modals>
        <x-mobile.profile.prescriptions.upload-modal/>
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
            const uploadModal = document.getElementById('prescription-upload-modal');
            const fileInput = document.getElementById('prescription-file-input');
            const titleInput = document.getElementById('rx-title-input');
            const noteInput = document.getElementById('rx-note-input');
            const previewBox = document.getElementById('rx-upload-preview-box');
            const previewFilename = document.getElementById('rx-upload-filename');
            const previewFilesize = document.getElementById('rx-upload-filesize');
            const submitBtn = document.getElementById('rx-submit-upload-btn');

            window.openPrescriptionUploadModal = function() {
                if (uploadModal) uploadModal.classList.remove('hidden');
            };

            window.closePrescriptionUploadModal = function() {
                if (uploadModal) uploadModal.classList.add('hidden');
                window.resetPrescriptionFile && window.resetPrescriptionFile();
            };

            window.handlePrescriptionFileSelected = function(input) {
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

            window.resetPrescriptionFile = function() {
                if (fileInput) fileInput.value = '';
                if (previewBox) {
                    previewBox.classList.add('hidden');
                    previewBox.classList.remove('flex');
                }
                if (titleInput) titleInput.value = '';
                if (noteInput) noteInput.value = '';
            };

            window.submitPrescriptionUpload = async function() {
                const rxLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.profile'));
                const file = fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;

                if (!file) {
                    notify(rxLabels.rx_select_file_alert, 'warning');
                    return;
                }

                const title = titleInput ? titleInput.value.trim() : '';
                if (!title) {
                    notify(rxLabels.rx_enter_title_alert, 'warning');
                    if (titleInput) titleInput.focus();
                    return;
                }

                const formData = new FormData();
                formData.append('file', file);
                formData.append('title', title);
                if (noteInput && noteInput.value.trim()) {
                    formData.append('notes', noteInput.value.trim());
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                try {
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = `<span class="material-symbols-outlined animate-spin text-[16px]">progress_activity</span><span>${rxLabels.rx_uploading}</span>`;
                    }

                    const response = await fetch('{{ route('mobile.profile.prescriptions.upload') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    const result = await response.json();

                    if (response.ok && result.success) {
                        notifyAfterReload(result.message || rxLabels.rx_save_success);
                    } else {
                        const errMsg = (result && result.message) ? result.message : rxLabels.rx_upload_failed;
                        notify(errMsg, 'error');
                    }
                } catch (error) {
                    console.error('Prescription upload error:', error);
                    notify(rxLabels.rx_network_error, 'error');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = `<span class="material-symbols-outlined text-[16px]">cloud_upload</span><span>${rxLabels.rx_confirm_save_btn}</span>`;
                    }
                }
            };
        })();
    </script>
    @endpush
</x-mobile.layout>
