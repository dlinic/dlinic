<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.mh_page_title', ['clinic' => $data['clinic_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="isset($member) ? route('mobile.profile.family-members') : route('mobile.profile')"
            :title="isset($member) ? __('mobile.family.file_of', ['name' => \Illuminate\Support\Str::before($member['name'].' ', ' ')]) : __('mobile.profile.mh_header_title')"
            :subtitle="__('mobile.profile.mh_header_subtitle')"
            :showMenu="true"
            :showThemeToggle="false"
        />
        <x-mobile.profile.member-file-banner :member="$member ?? null"/>

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-start">
            <x-mobile.profile.medical-history.patient-summary-card :patient="$data['patient']"/>
            <x-mobile.profile.medical-history.category-tabs :categories="$data['categories'] ?? []"/>
            <x-mobile.profile.medical-history.allergies-card :allergies="$data['allergies'] ?? []"/>
            <x-mobile.profile.medical-history.chronic-diseases-card :diseases="$data['chronic_diseases'] ?? []"/>
            <x-mobile.profile.medical-history.surgeries-card :surgeries="$data['surgeries'] ?? []"/>
            <x-mobile.profile.medical-history.family-history-card :familyHistory="$data['family_history'] ?? []"/>

            <div class="pt-1 pb-4">
                <button type="button"
                        data-on-click="window.openAddMedicalRecordModal && window.openAddMedicalRecordModal()"
                        class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 text-white font-black text-xs py-3.5 rounded-2xl shadow-md shadow-clinic-primary/25 transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>{{ __('mobile.profile.add_diagnosis_btn') }}</span>
                </button>
            </div>
        </div>

        <x-mobile.profile.medical-history.add-record-modal/>
    </div>

    @push('scripts')
        <script nonce="{{ $cspNonce ?? '' }}">
            (function () {
                const mhLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.profile'));
                let selectedType = 'allergy';

                window.openAddMedicalRecordModal = function () {
                    const addModal = document.getElementById('add-record-modal');
                    if (addModal) addModal.classList.remove('hidden');
                };

                window.closeAddMedicalRecordModal = function () {
                    const addModal = document.getElementById('add-record-modal');
                    if (addModal) addModal.classList.add('hidden');
                };

                window.submitNewMedicalRecord = function () {
                    const nameInput = document.getElementById('record-input-name');
                    const name = nameInput ? nameInput.value.trim() : '';
                    const notesInput = document.getElementById('record-input-notes');
                    const notes = notesInput ? notesInput.value.trim() : '';

                    if (!name) {
                        window.showToast && window.showToast(mhLabels.mh_enter_name_warning, 'warning');
                        return;
                    }
                    const token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                    fetch('{{ route('mobile.profile.medical-history.store') }}', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', ...(token ? {'Authorization': `Bearer ${token}`} : {})},
                        body: JSON.stringify({type: selectedType, name, notes})
                    }).then(async response => {
                        const result = await response.json();
                        if (!response.ok || !result.success) throw new Error(result.message || mhLabels.mh_save_failed);
                        window.location.reload();
                    }).catch(error => window.showToast && window.showToast(error.message || mhLabels.mh_save_failed, 'error'));
                };

                function initMedicalHistory() {
                    const root = document.getElementById('mobile-main-viewport') || document;
                    const filterButtons = root.querySelectorAll('.history-filter-btn');
                    const sectionCards = root.querySelectorAll('.medical-history-card');

                    if (!filterButtons.length) return;

                    filterButtons.forEach(btn => {
                        btn.onclick = function () {
                            const filter = this.getAttribute('data-filter');

                            filterButtons.forEach(b => {
                                b.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-2xs');
                                b.classList.add('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                            });
                            this.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                            this.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-2xs');

                            sectionCards.forEach(card => {
                                const section = card.getAttribute('data-section');
                                if (filter === 'all' || section === filter) {
                                    card.style.display = 'block';
                                    card.classList.add('animate-fadeIn');
                                } else {
                                    card.style.display = 'none';
                                }
                            });
                        };
                    });

                    // اختيار نوع السجل داخل المودال
                    const typeBtns = document.querySelectorAll('.rec-type-btn');
                    typeBtns.forEach(btn => {
                        btn.onclick = function () {
                            typeBtns.forEach(b => {
                                b.classList.remove('bg-rose-500', 'bg-clinic-primary', 'text-white', 'shadow-2xs');
                                b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                            });
                            this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                            this.classList.add('bg-clinic-primary', 'text-white', 'shadow-2xs');
                            selectedType = this.getAttribute('data-type');
                        };
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initMedicalHistory);
                } else {
                    initMedicalHistory();
                }
                document.addEventListener('mobile:navigated', initMedicalHistory);
            })();
        </script>
    @endpush
</x-mobile.layout>
