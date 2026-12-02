<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.booking.waitlist_title_with_doctor', ['doctor' => $data['doctor_name'] ?? __('mobile.common.treating_doctor')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/appointments"
                :title="__('mobile.booking.waitlist_header_title')"
                :subtitle="__('mobile.booking.waitlist_header_subtitle')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-start" id="waitlist-container">

            @if (session('success'))
                <div class="p-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 rounded-2xl text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('info'))
                <div class="p-3 bg-sky-500/10 border border-sky-500/20 text-sky-600 dark:text-sky-400 rounded-2xl text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">info</span>
                    <span>{{ session('info') }}</span>
                </div>
            @endif
            @if (session('warning'))
                <div class="p-3 bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 rounded-2xl text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">warning</span>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if ($data['registered'] ?? false)
                <x-mobile.booking.waitlist.status-card
                    :doctorName="$data['doctor_name'] ?? __('mobile.booking.not_specified')"
                    :requestedDate="$data['requested_date'] ?? __('mobile.booking.not_specified')"
                    :waitlistPosition="$data['waitlist_position'] ?? '—'"
                    :status="$data['status'] ?? __('mobile.booking.registered_status')"
                />
                <x-mobile.booking.waitlist.action-footer
                    :waitlistPosition="$data['waitlist_position'] ?? '—'"
                    :cancelUrl="'/mobile/appointments'"
                />
            @else
                <div class="bg-clinic-card rounded-3xl border border-clinic-border p-5 space-y-4 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-xl">event_available</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-clinic-text">{{ __('mobile.booking.waitlist_join_title') }}</h3>
                            <p class="text-[11px] text-clinic-muted font-medium">{{ __('mobile.booking.waitlist_join_desc') }}</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('mobile.booking.waitlist.join') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-clinic-text mb-1.5">{{ __('mobile.booking.waitlist_preferred_date') }}</label>
                            <input type="date" name="preferred_date" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}"
                                class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                        </div>

                        @if(!empty($data['doctors']) && count($data['doctors']) > 0)
                            <div>
                                <label class="block text-xs font-bold text-clinic-text mb-1.5">{{ __('mobile.booking.waitlist_doctor_optional') }}</label>
                                <select name="doctor_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                                    <option value="">{{ __('mobile.booking.waitlist_any_doctor') }}</option>
                                    @foreach($data['doctors'] as $doc)
                                        <option value="{{ $doc->id }}">{{ $doc->localized('name') }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if(!empty($data['services']) && count($data['services']) > 0)
                            <div>
                                <label class="block text-xs font-bold text-clinic-text mb-1.5">{{ __('mobile.booking.waitlist_service_optional') }}</label>
                                <select name="service_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                                    <option value="">{{ __('mobile.booking.waitlist_general_visit') }}</option>
                                    @foreach($data['services'] as $svc)
                                        <option value="{{ $svc->id }}">{{ $svc->localized('title') }} ({{ number_format((float) $svc->price, 0) }} {{ __('mobile.common.egp') }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-clinic-text mb-1.5">{{ __('mobile.booking.waitlist_notes_optional') }}</label>
                            <input type="text" name="notes" placeholder="{{ __('mobile.booking.waitlist_notes_placeholder') }}" maxlength="500"
                                class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                        </div>

                        <button type="submit"
                            class="w-full bg-clinic-primary hover:bg-clinic-primary/90 text-white py-3 px-4 rounded-xl text-xs font-black flex items-center justify-center gap-2 shadow-md active:scale-[0.99] transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
                            <span>{{ __('mobile.booking.waitlist_join_btn') }}</span>
                        </button>
                    </form>
                </div>
            @endif

            <x-mobile.booking.waitlist.info-card :alertPolicy="$data['alert_policy'] ?? __('mobile.booking.waitlist_no_policy')" />

        </div>
    </div>
</x-mobile.layout>
