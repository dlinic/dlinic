@php
    $doctor = $doctor ?? \App\Models\ClinicStaff::where('staff_type', 'doctor')->first();
    $clinic = $clinic ?? ($doctor?->clinic ?? \App\Models\Clinic::first());
    $doctorName = $doctor?->name ?? $clinic?->doctor_name ?? 'طبيب العيادة المعالج';
    $doctorAvatar = $doctor?->avatar ?? $clinic?->doctor_avatar ?? '/images/default-doctor.svg';
    $doctorSpecialty = $doctor?->specialty ?? $clinic?->specialty?->name ?? 'الاستشارات والرعاية الطبية المتخصصة';
    $doctorLicense = $doctor?->title ?? 'طبيب استشاري معتمد';
    $doctorExperience = ($doctor?->experience_years ?? 12) . '+ سنة';
    $clinicName = $clinic?->name ?? 'المركز الطبي التخصصي';
    $branchesCount = ($clinic?->branches()->count() ?? 1) . ' فروع';
    $degree = $doctor?->featured_certificate ?? 'شهادة البورد والزمالة التخصصية';
@endphp

<x-mobile.layout :activeTab="'home'" :hideBottomNav="true">
    <x-slot:title>عيادة {{ $doctorName }} - {{ $doctorSpecialty }} | MyClinic</x-slot:title>

    <div class="flex flex-col min-h-full bg-clinic-bg select-none relative">
        <!-- 1. Hero Doctor Portrait Showcase with Floating Nav -->
        <x-dlinic.doctor.hero-portrait 
            :name="$doctorName"
            :avatar="$doctorAvatar"
            :backUrl="route('mobile.home')"
        />

        <!-- 2. Main Identity Sheet Card (No Public Rating) -->
        <x-dlinic.doctor.profile-card 
            :name="$doctorName"
            :specialty="$doctorSpecialty"
            :doctorCode="'#' . str_pad((string)($doctor?->id ?? 1), 4, '0', STR_PAD_LEFT)"
            :license="$doctorLicense"
            :clinicName="$clinicName"
        />

        <!-- 3. Key Metrics & Stats Row (3 Squircles with Home Palette) -->
        <x-dlinic.doctor.stats-row 
            :experience="$doctorExperience"
            :branchesCount="$branchesCount"
            :degree="$degree"
        />

        <!-- 4. Sticky Minimalist Tab Navigation (3 Clinical Tabs) -->
        <x-dlinic.doctor.tabs-nav />

        <!-- 5. Dynamic Tab Content Panels -->
        <div class="flex-1 pb-4 bg-clinic-bg">
            <!-- Tab 1: About & Specialties (Default) -->
            <x-dlinic.doctor.tab-about :doctor="$doctor" />

            <!-- Tab 2: Services & Pricing -->
            <x-dlinic.doctor.tab-services />

            <!-- Tab 3: Clinic Branches & Hours -->
            <x-dlinic.doctor.tab-branches />
        </div>

        <!-- 6. Sticky Bottom Booking Action Bar -->
        <x-dlinic.doctor.sticky-action-bar />
    </div>

    <!-- 7. Interactive Bottom Sheet Modals -->
    <x-dlinic.doctor.service-modal />
    <x-dlinic.doctor.branch-map-modal />

    @push('scripts')
    <script>
        window.switchDoctorTab = function (tabName) {
            const root = document.getElementById('mobile-main-viewport') || document;
            root.querySelectorAll('.doctor-tab-panel').forEach(panel => {
                panel.classList.add('hidden');
            });

            root.querySelectorAll('.doctor-tab-btn').forEach(btn => {
                btn.classList.remove('border-clinic-primary', 'text-clinic-primary', 'font-black');
                btn.classList.add('border-transparent', 'text-clinic-muted', 'font-bold');
            });

            const activePanel = root.querySelector('#tab-panel-' + tabName);
            if (activePanel) {
                activePanel.classList.remove('hidden');
            }

            const activeBtn = root.querySelector('#tab-btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.remove('border-transparent', 'text-clinic-muted', 'font-bold');
                activeBtn.classList.add('border-clinic-primary', 'text-clinic-primary', 'font-black');
            }
        };

        // Enable smooth mouse drag-to-scroll on tabs
        (function () {
            function initDoctorTabsScroll() {
                const slider = document.getElementById('doctor-tabs-container');
                if (slider && !slider._hasDragScroll) {
                    slider._hasDragScroll = true;
                    let isDown = false;
                    let startX;
                    let scrollLeft;

                    slider.addEventListener('mousedown', (e) => {
                        isDown = true;
                        slider.classList.add('cursor-grabbing');
                        slider.classList.remove('cursor-grab');
                        startX = e.pageX - slider.offsetLeft;
                        scrollLeft = slider.scrollLeft;
                    });

                    slider.addEventListener('mouseleave', () => {
                        isDown = false;
                        slider.classList.remove('cursor-grabbing');
                        slider.classList.add('cursor-grab');
                    });

                    slider.addEventListener('mouseup', () => {
                        isDown = false;
                        slider.classList.remove('cursor-grabbing');
                        slider.classList.add('cursor-grab');
                    });

                    slider.addEventListener('mousemove', (e) => {
                        if (!isDown) return;
                        e.preventDefault();
                        const x = e.pageX - slider.offsetLeft;
                        const walk = (x - startX) * 1.5;
                        slider.scrollLeft = scrollLeft - walk;
                    });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initDoctorTabsScroll);
            } else {
                initDoctorTabsScroll();
            }
            document.addEventListener('mobile:navigated', initDoctorTabsScroll);
        })();
    </script>
    @endpush
</x-mobile.layout>
