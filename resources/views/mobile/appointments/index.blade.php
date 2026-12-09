<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.appointments.page_title', ['clinic' => $clinicName]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/home"
                :title="__('mobile.appointments.header_title')"
                :subtitle="collect([$doctorName ?? null, $clinicName ?? null])->filter()->implode(' • ')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-36 text-start" id="appointments-main-container">

            <x-mobile.appointments.tab-nav :counts="$data['counts']"/>

            <div id="tab-upcoming" class="tab-pane space-y-3.5">
                @forelse ($data['upcoming'] as $apt)
                    <x-mobile.appointments.upcoming-card :apt="$apt"/>
                @empty
                    <x-mobile.appointments.empty-state
                        tab="upcoming"
                        :title="__('mobile.appointments.empty_upcoming_title')"
                        :message="__('mobile.appointments.empty_upcoming_msg')"
                        icon="calendar_today"
                        :showButton="true"
                        :buttonText="__('mobile.appointments.book_now_btn')"
                        buttonUrl="{{ route('mobile.booking') }}"
                    />
                @endforelse
            </div>

            <div id="tab-past" class="tab-pane space-y-3.5 hidden">
                @forelse ($data['past'] as $pastApt)
                    <x-mobile.appointments.past-card :apt="$pastApt"/>
                @empty
                    <x-mobile.appointments.empty-state
                        tab="past"
                        :title="__('mobile.appointments.empty_past_title')"
                        :message="__('mobile.appointments.empty_past_msg')"
                        icon="history"
                        :showButton="true"
                        :buttonText="__('mobile.appointments.book_now_btn')"
                        buttonUrl="{{ route('mobile.booking') }}"
                    />
                @endforelse
            </div>

            <div id="tab-cancelled" class="tab-pane space-y-3.5 hidden">
                @forelse ($data['cancelled'] as $cnl)
                    <x-mobile.appointments.cancelled-card :apt="$cnl"/>
                @empty
                    <x-mobile.appointments.empty-state
                        tab="cancelled"
                        :title="__('mobile.appointments.empty_cancelled_title')"
                        :message="__('mobile.appointments.empty_cancelled_msg')"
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
                                b.className = 'tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-primary font-bold flex items-center justify-center gap-1.5';
                                const countSpan = b.querySelector('.tab-count');
                                if (countSpan) {
                                    countSpan.className = 'tab-count bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/50 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center';
                                }
                            });

                            // Set active button style (clinic colour)
                            btn.className = 'tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer bg-clinic-primary text-white shadow-sm shadow-clinic-primary/25 font-black flex items-center justify-center gap-1.5';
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
