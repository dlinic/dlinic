<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.appointments.page_title', ['clinic' => $clinicName]) }}</x-slot:title>

    @php
        $apptsBookingEnabled = $clinic ? $clinic->hasFeature('online-booking') : true;
        $apptsQueueEnabled = $clinic ? $clinic->hasFeature('smart-queue') : true;
        $apptsVideoEnabled = $clinic ? ($clinic->hasFeature('video-consultations') || $clinic->hasVideoConsultationsEnabled()) : true;
    @endphp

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
                    <x-mobile.appointments.upcoming-card :apt="$apt" :hasQueueEnabled="$apptsQueueEnabled" :hasVideoEnabled="$apptsVideoEnabled"/>
                @empty
                    <x-mobile.appointments.empty-state
                        tab="upcoming"
                        :title="__('mobile.appointments.empty_upcoming_title')"
                        :message="__('mobile.appointments.empty_upcoming_msg')"
                        icon="calendar_today"
                        :showButton="$apptsBookingEnabled"
                        :buttonText="__('mobile.appointments.book_now_btn')"
                        buttonUrl="{{ route('mobile.booking') }}"
                    />
                @endforelse
            </div>

            <div id="tab-past" class="tab-pane space-y-3.5 hidden">
                <div data-history-list="past" class="space-y-3.5">
                    @include('mobile.appointments.partials.history-cards', ['group' => 'past', 'items' => $data['past']])
                </div>
                @if (empty($data['past']))
                    <x-mobile.appointments.empty-state
                        tab="past"
                        :title="__('mobile.appointments.empty_past_title')"
                        :message="__('mobile.appointments.empty_past_msg')"
                        icon="history"
                        :showButton="$apptsBookingEnabled"
                        :buttonText="__('mobile.appointments.book_now_btn')"
                        buttonUrl="{{ route('mobile.booking') }}"
                    />
                @endif
                @if (! empty($data['has_more']['past']))
                    <button type="button" data-history-more="past" data-next-page="2"
                            data-url="{{ route('mobile.appointments.more', ['clinic_id' => $clinic?->id, 'group' => 'past']) }}"
                            data-error="{{ __('حدث خطأ، حاول مرة أخرى.') }}"
                            class="w-full py-3 rounded-2xl border border-clinic-border bg-clinic-card text-sm font-black text-clinic-primary flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[20px]">expand_more</span>
                        <span>{{ __('عرض المزيد') }}</span>
                    </button>
                @endif
            </div>

            <div id="tab-cancelled" class="tab-pane space-y-3.5 hidden">
                <div data-history-list="cancelled" class="space-y-3.5">
                    @include('mobile.appointments.partials.history-cards', ['group' => 'cancelled', 'items' => $data['cancelled']])
                </div>
                @if (empty($data['cancelled']))
                    <x-mobile.appointments.empty-state
                        tab="cancelled"
                        :title="__('mobile.appointments.empty_cancelled_title')"
                        :message="__('mobile.appointments.empty_cancelled_msg')"
                        icon="check_circle"
                        :showButton="false"
                    />
                @endif
                @if (! empty($data['has_more']['cancelled']))
                    <button type="button" data-history-more="cancelled" data-next-page="2"
                            data-url="{{ route('mobile.appointments.more', ['clinic_id' => $clinic?->id, 'group' => 'cancelled']) }}"
                            data-error="{{ __('حدث خطأ، حاول مرة أخرى.') }}"
                            class="w-full py-3 rounded-2xl border border-clinic-border bg-clinic-card text-sm font-black text-clinic-primary flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[20px]">expand_more</span>
                        <span>{{ __('عرض المزيد') }}</span>
                    </button>
                @endif
            </div>

        </div>
    </div>

    <!-- 🔹 3. Tab Switcher Logic -->
    @push('scripts')
        <script nonce="{{ $cspNonce ?? '' }}">
            // "عرض المزيد" on the past and cancelled tabs: the next cards come ready-made.
            (function () {
                document.querySelectorAll('[data-history-more]').forEach(function (btn) {
                    btn.addEventListener('click', async function () {
                        if (btn.disabled) return;
                        btn.disabled = true;
                        btn.classList.add('opacity-60');
                        try {
                            const url = new URL(btn.dataset.url, window.location.origin);
                            url.searchParams.set('page', btn.dataset.nextPage || '2');
                            const res = await fetch(url.toString(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                            if (!res.ok) throw new Error(String(res.status));
                            const data = await res.json();
                            const list = document.querySelector('[data-history-list="' + btn.dataset.historyMore + '"]');
                            if (list && data.html) list.insertAdjacentHTML('beforeend', data.html);
                            if (data.has_more && data.next_page) btn.dataset.nextPage = String(data.next_page);
                            else btn.remove();
                        } catch (e) {
                            if (typeof window.showToast === 'function') window.showToast(btn.dataset.error, 'error');
                        } finally {
                            btn.disabled = false;
                            btn.classList.remove('opacity-60');
                        }
                    });
                });
            })();
        </script>
        <script nonce="{{ $cspNonce ?? '' }}">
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
