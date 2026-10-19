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
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-32 text-right" id="lab-reports-container">
            
            <!-- 1. شريط إحصائي علوي مع زر رفع التقرير وطلبات الطبيب -->
            <x-mobile.profile.lab-reports.header-stats 
                :totalFiles="$data['total_files'] ?? 5" 
            />

            <!-- 2. فلاتر التبويب السريع التفاعلية -->
            <x-mobile.profile.lab-reports.filter-tabs 
                :categories="['الكل (5)', 'تحاليل دم (3)', 'أشعة وموجات (1)', 'رسم قلب (1)']" 
                :activeIndex="0" 
            />

            <!-- 3. قائمة بطاقات التحاليل والأشعة -->
            <div class="space-y-3" id="lab-reports-cards-list">
                @foreach ($data['reports'] as $report)
                    <x-mobile.profile.lab-reports.report-card :report="$report" />
                @endforeach
            </div>

            <!-- حالة عدم وجود نتائج عند الفلترة -->
            <div id="lab-empty-filter-state" class="hidden bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2 py-10">
                <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">science</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">لا توجد تقارير في هذا القسم</h4>
                <p class="text-[10px] text-clinic-muted font-medium">جرب التبديل لقسم آخر أو رفع تقرير وفحص جديد.</p>
            </div>

        </div>
    </div>

    <!-- 🔹 3. المودالات التفاعلية داخل فريم الهاتف -->
    <x-slot:modals>
        <x-mobile.profile.lab-reports.upload-modal />
        <x-mobile.profile.lab-reports.preview-modal />
        <x-mobile.profile.lab-reports.doctor-requests-modal />
    </x-slot:modals>

    @push('scripts')
    <script data-page-script>
        (function() {
            // 🌟 1. الفلترة الفورية للتقارير
            const filterButtons = document.querySelectorAll('.lab-filter-pill');
            const reportCards = document.querySelectorAll('.lab-report-card-item');
            const emptyState = document.getElementById('lab-empty-filter-state');

            filterButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    const filter = this.getAttribute('data-filter');

                    // تحديث مظهر الأزرار
                    filterButtons.forEach(b => {
                        b.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');
                        b.classList.add('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                    });
                    this.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                    this.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');

                    let visibleCount = 0;
                    reportCards.forEach(card => {
                        const type = card.getAttribute('data-type');
                        let match = (filter === 'all') || (type === filter);

                        if (match) {
                            card.classList.remove('hidden');
                            visibleCount++;
                        } else {
                            card.classList.add('hidden');
                        }
                    });

                    if (emptyState) {
                        if (visibleCount === 0) {
                            emptyState.classList.remove('hidden');
                        } else {
                            emptyState.classList.add('hidden');
                        }
                    }
                });
            });

            // 🌟 2. التحكم بمودال الرفع
            const uploadModal = document.getElementById('lab-upload-modal');
            const previewBox = document.getElementById('lab-upload-preview-box');
            const previewFilename = document.getElementById('lab-upload-filename');
            const fileInput = document.getElementById('lab-file-input');

            window.openLabUploadModal = function() {
                if (uploadModal) uploadModal.classList.remove('hidden');
            };

            window.closeLabUploadModal = function() {
                if (uploadModal) uploadModal.classList.add('hidden');
            };

            window.handleLabFileSelected = function(input) {
                if (input.files && input.files[0]) {
                    if (previewFilename) previewFilename.textContent = input.files[0].name;
                    if (previewBox) {
                        previewBox.classList.remove('hidden');
                        previewBox.classList.add('flex');
                    }
                }
            };

            window.resetLabUploadFile = function() {
                if (fileInput) fileInput.value = '';
                if (previewBox) {
                    previewBox.classList.add('hidden');
                    previewBox.classList.remove('flex');
                }
            };

            window.submitLabReport = function() {
                alert('تم استلام التقرير الطبي وجاري إضافته وتوثيقه في ملفك الطبي!');
                window.closeLabUploadModal();
            };

            // 🌟 3. التحكم بمودال المعاينة (Bottom Sheet)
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
                if (modalImg) modalImg.src = imageUrl || 'https://images.unsplash.com/photo-1579154204601-01588f351e67?w=1000&auto=format&fit=crop&q=80';
                if (modalId) modalId.textContent = id;
                if (modalSource) modalSource.textContent = labName || 'المختبر المعتمد';
                if (modalDate) modalDate.textContent = 'تاريخ الفحص: ' + (date || '');
                if (modalStatus) modalStatus.textContent = status || 'معتمد';
                currentDownloadId = id;
                if (previewModal) previewModal.classList.remove('hidden');
            };

            window.closeLabPreviewModal = function() {
                if (previewModal) previewModal.classList.add('hidden');
            };

            window.downloadCurrentLabReport = function() {
                alert('جاري تحميل التقرير الطبي رقم: ' + (currentDownloadId || ''));
            };

            window.downloadLabReport = function(id) {
                alert('جاري تحميل التقرير الطبي رقم: ' + id);
            };

            // 🌟 4. التحكم بمودال طلبات الطبيب
            const docReqModal = document.getElementById('doctor-lab-requests-modal');
            window.openDoctorLabRequestModal = function() {
                if (docReqModal) docReqModal.classList.remove('hidden');
            };
            window.closeDoctorLabRequestModal = function() {
                if (docReqModal) docReqModal.classList.add('hidden');
            };

            // إغلاق المودالات بزر Escape
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.closeLabUploadModal();
                    window.closeLabPreviewModal();
                    window.closeDoctorLabRequestModal();
                }
            });
        })();
    </script>
    @endpush
</x-mobile.layout>
