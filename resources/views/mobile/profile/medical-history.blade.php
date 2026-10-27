<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>السجل المرضي والتاريخ العلاجي - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Mobile Header -->
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile')"
            title="السجل المرضي والتاريخ العلاجي"
            subtitle="التاريخ الصحي وملف المريض الموحد"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">
            <!-- 1. بطاقة ملخص المريض وفصيلة الدم -->
            <x-mobile.profile.medical-history.patient-summary-card :patient="$data['patient']"/>

            <!-- 2. شريط تصنيفات وتبويبات السجل -->
            <x-mobile.profile.medical-history.category-tabs/>

            <!-- 3. الحساسية الدوائية والغذائية (تنبيه حرج) -->
            <x-mobile.profile.medical-history.allergies-card :allergies="$data['allergies'] ?? []"/>

            <!-- 4. الأمراض المزمنة المسجلة والمتابعة -->
            <x-mobile.profile.medical-history.chronic-diseases-card :diseases="$data['chronic_diseases'] ?? []"/>

            <!-- 5. العمليات الجراحية والإجراءات السابقة -->
            <x-mobile.profile.medical-history.surgeries-card :surgeries="$data['surgeries'] ?? []"/>

            <!-- 6. التاريخ المرضي العائلي -->
            <x-mobile.profile.medical-history.family-history-card :familyHistory="$data['family_history'] ?? []"/>

            <!-- 7. زر الإضافة السريع بالأسفل -->
            <div class="pt-1 pb-4">
                <button type="button"
                        onclick="window.openAddMedicalRecordModal && window.openAddMedicalRecordModal()"
                        class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 text-white font-black text-xs py-3.5 rounded-2xl shadow-md shadow-clinic-primary/25 transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>إضافة تشخيص أو حساسية جديدة بالملف</span>
                </button>
            </div>
        </div>

        <!-- 🔹 3. مودال إضافة سجل طبي جديد السفلي (Bottom Sheet Modal) -->
        <x-mobile.profile.medical-history.add-record-modal/>
    </div>

    <!-- 🌟 JavaScript Interactions -->
    @push('scripts')
        <script>
            (function () {
                let selectedType = 'حساسية';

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

                    if (!name) {
                        alert('يرجى إدخال اسم الحساسية أو التشخيص الطبي أولاً');
                        return;
                    }

                    window.closeAddMedicalRecordModal();
                    alert('تمت إضافة (' + name + ') كـ ' + selectedType + ' بنجاح إلى ملفك الطبي الموحد!');
                    if (nameInput) nameInput.value = '';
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
