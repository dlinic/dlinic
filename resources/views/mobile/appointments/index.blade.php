<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>مواعيدي وكشوفاتي - {{ $clinicName }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/home"
                title="مواعيدي وكشوفاتي"
                subtitle="{{ $doctorName }} • {{ $clinicName }}"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-36 text-right" id="appointments-main-container">

            <!-- 🌟 2.1 شريط التبويبات الفاخر (Segmented Control Tabs) -->
            <x-mobile.appointments.tab-nav :counts="$data['counts']"/>

            <!-- 🌟 2.2 التبويب 1: المواعيد القادمة والنشطة -->
            <div id="tab-upcoming" class="tab-pane space-y-3.5">
                @forelse ($data['upcoming'] as $apt)
                    <x-mobile.appointments.upcoming-card :apt="$apt"/>
                @empty
                    <x-mobile.appointments.empty-state
                        tab="upcoming"
                        title="لا توجد مواعيد قادمة"
                        message="ليس لديك أي كشوفات أو مواعيد مجدولة حالياً. احجز موعدك الطبي الآن بكل سهولة."
                        icon="calendar_today"
                        :showButton="true"
                        buttonText="احجز موعدك الآن"
                        buttonUrl="{{ route('mobile.booking') }}"
                    />
                @endforelse
            </div>

            <!-- 🌟 2.3 التبويب 2: الكشوفات السابقة والمكتملة -->
            <div id="tab-past" class="tab-pane space-y-3.5 hidden">
                @forelse ($data['past'] as $pastApt)
                    <x-mobile.appointments.past-card :apt="$pastApt"/>
                @empty
                    <x-mobile.appointments.empty-state
                        tab="past"
                        title="لا توجد زيارات سابقة"
                        message="سجل زياراتك واستشاراتك السابقة سيكون متاحاً هنا بعد إتمام كشفك الأول بالعيادة."
                        icon="history"
                        :showButton="true"
                        buttonText="احجز موعدك الآن"
                        buttonUrl="{{ route('mobile.booking') }}"
                    />
                @endforelse
            </div>

            <!-- 🌟 2.4 التبويب 3: المواعيد الملغاة والاعتذارات -->
            <div id="tab-cancelled" class="tab-pane space-y-3.5 hidden">
                @forelse ($data['cancelled'] as $cnl)
                    <x-mobile.appointments.cancelled-card :apt="$cnl"/>
                @empty
                    <x-mobile.appointments.empty-state
                        tab="cancelled"
                        title="سجل نظيف"
                        message="لا توجد أي مواعيد ملغاة أو معتذر عنها في سجلك الطبي بفضل الله."
                        icon="check_circle"
                        :showButton="false"
                    />
                @endforelse
            </div>

        </div>
    </div>

    <!-- 🔹 3. Tab Switcher Logic -->
    @push('scripts')
        <script>
            (function () {
                function initAppointmentsTabs() {
                    const root = document.getElementById('mobile-main-viewport') || document;
                    const buttons = root.querySelectorAll('.tab-btn');
                    const panes = root.querySelectorAll('.tab-pane');

                    if (!buttons.length) return;

                    buttons.forEach(btn => {
                        btn.onclick = function () {
                            const target = btn.getAttribute('data-tab-target');

                            // Hide all panes
                            panes.forEach(pane => pane.classList.add('hidden'));

                            // Show selected pane
                            const activePane = root.querySelector('#tab-' + target);
                            if (activePane) {
                                activePane.classList.remove('hidden');
                            }

                            // Reset all button styles
                            buttons.forEach(b => {
                                b.className = 'tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-blue-600 font-bold flex items-center justify-center gap-1.5';
                                const countSpan = b.querySelector('.tab-count');
                                if (countSpan) {
                                    countSpan.className = 'tab-count bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/50 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center';
                                }
                            });

                            // Set active button style (Vibrant Blue)
                            btn.className = 'tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer bg-blue-600 text-white shadow-sm shadow-blue-500/25 font-black flex items-center justify-center gap-1.5';
                            const activeCountSpan = btn.querySelector('.tab-count');
                            if (activeCountSpan) {
                                activeCountSpan.className = 'tab-count bg-white/20 text-white text-[10px] font-mono font-black px-2 py-0.5 rounded-full min-w-[20px] text-center';
                            }
                        };
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initAppointmentsTabs);
                } else {
                    initAppointmentsTabs();
                }
                document.addEventListener('mobile:navigated', initAppointmentsTabs);
            })();
        </script>
    @endpush
</x-mobile.layout>
