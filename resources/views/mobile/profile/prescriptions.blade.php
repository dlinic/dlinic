<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>الروشتات وصرف الأدوية - عيادة {{ $data['doctor_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                :backUrl="route('mobile.profile')" 
                title="الروشتات وصرف الأدوية" 
                subtitle="أرشيف الروشتات الطبية والجرعات النشطة" 
                :showMenu="true" 
                :showThemeToggle="false" 
            />
        </div>

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-32 text-right" id="prescriptions-container">
            
            <!-- 1. شريط إحصائي علوي مع أزرار الإضافة السريعة -->
            <x-mobile.profile.prescriptions.header-stats 
                :activeCount="$data['active_count'] ?? 0"
                :totalCount="$data['total_count'] ?? 0"
            />

            <!-- 2. فلاتر التبويب السريع التفاعلية -->
            <x-mobile.profile.prescriptions.filter-tabs 
                :categories="$data['categories'] ?? ['الكل (0)']"
                :activeIndex="0" 
            />

            <!-- 3. قائمة بطاقات الروشتات -->
            <div class="space-y-3.5" id="prescriptions-cards-list">
                @foreach ($data['prescriptions'] as $prescription)
                    <x-mobile.profile.prescriptions.prescription-card :prescription="$prescription" />
                @endforeach
            </div>
            @if (empty($data['prescriptions']))
                <div class="bg-clinic-card rounded-3xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted">لا توجد روشتات مسجلة في ملفك حالياً.</div>
            @endif

            <!-- حالة عدم وجود نتائج عند الفلترة -->
            <div id="rx-empty-filter-state" class="hidden bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2 py-10">
                <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">prescriptions</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">لا توجد روشتات في هذا القسم</h4>
                <p class="text-[10px] text-clinic-muted font-medium">جرب التبديل لقسم آخر أو رفع روشتة جديدة للعيادة.</p>
            </div>

        </div>
    </div>

    <!-- 🔹 3. المودالات التفاعلية داخل فريم الهاتف -->
    <x-slot:modals>
    </x-slot:modals>

    @push('scripts')
    <script data-page-script>
        (function() {
            // 🌟 1. الفلترة الفورية للكروت التفاعلية
            const filterPills = document.querySelectorAll('.rx-filter-pill');
            const cards = document.querySelectorAll('.prescription-item-card');
            const emptyState = document.getElementById('rx-empty-filter-state');

            filterPills.forEach(pill => {
                pill.addEventListener('click', () => {
                    // Update active tab styles
                    filterPills.forEach(p => {
                        p.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');
                        p.classList.add('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                    });
                    pill.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                    pill.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');

                    const filter = pill.getAttribute('data-filter') || 'all';
                    let visibleCount = 0;

                    cards.forEach(card => {
                        const status = card.getAttribute('data-status');
                        const type = card.getAttribute('data-type');
                        let match = false;

                        if (filter === 'all') {
                            match = true;
                        } else if (filter === 'active') {
                            match = (status === 'active');
                        } else if (filter === 'digital') {
                            match = (type === 'digital');
                        } else if (filter === 'scanned') {
                            match = (type === 'scanned' || type === 'patient_upload');
                        }

                        if (match) {
                            card.classList.remove('hidden');
                            visibleCount++;
                        } else {
                            card.classList.add('hidden');
                        }
                    });

                    if (emptyState) {
                        emptyState.classList.toggle('hidden', visibleCount > 0);
                    }
                });
            });

        })();
    </script>
    @endpush
</x-mobile.layout>
