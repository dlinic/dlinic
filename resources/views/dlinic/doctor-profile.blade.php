<x-dlinic.layout :activeTab="'home'" :hideBottomNav="true">
    <x-slot:title>الملف المهني والعيادة التخصصية | Dlinic</x-slot:title>

    <div class="flex flex-col min-h-full bg-white select-none relative">
        <!-- 1. Hero Doctor Portrait Showcase with Floating Nav -->
        <x-dlinic.doctor.hero-portrait />

        <!-- 2. Main Identity Sheet Card (No Public Rating) -->
        <x-dlinic.doctor.profile-card />

        <!-- 3. Key Metrics & Stats Row (3 Squircles with Home Palette) -->
        <x-dlinic.doctor.stats-row />

        <!-- 4. Sticky Minimalist Tab Navigation (3 Clinical Tabs) -->
        <x-dlinic.doctor.tabs-nav />

        <!-- 5. Dynamic Tab Content Panels -->
        <div class="flex-1 pb-4 bg-white">
            <!-- Tab 1: About & Specialties (Default) -->
            <x-dlinic.doctor.tab-about />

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
    <script nonce="{{ $cspNonce ?? '' }}">
        function switchDoctorTab(tabName) {
            // Hide all tab panels
            document.querySelectorAll('.doctor-tab-panel').forEach(panel => {
                panel.classList.add('hidden');
            });

            // Reset tab button states
            document.querySelectorAll('.doctor-tab-btn').forEach(btn => {
                btn.classList.remove('border-[#0875D1]', 'text-[#0875D1]', 'font-black');
                btn.classList.add('border-transparent', 'text-[#64748B]', 'font-bold');
            });

            // Show selected tab panel
            const activePanel = document.getElementById('tab-panel-' + tabName);
            if (activePanel) {
                activePanel.classList.remove('hidden');
            }

            // Highlight selected tab button
            const activeBtn = document.getElementById('tab-btn-' + tabName);
            if (activeBtn) {
                activeBtn.classList.remove('border-transparent', 'text-[#64748B]', 'font-bold');
                activeBtn.classList.add('border-[#0875D1]', 'text-[#0875D1]', 'font-black');
            }
        }

        // Enable smooth mouse drag-to-scroll on tabs
        document.addEventListener('DOMContentLoaded', () => {
            const slider = document.getElementById('doctor-tabs-container');
            if (slider) {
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
        });
    </script>
    @endpush
</x-dlinic.layout>
