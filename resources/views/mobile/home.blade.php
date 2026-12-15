<x-mobile.layout :activeTab="'home'">
    <x-slot:title>{{ $clinic_name ?? $clinic?->localized('name') ?? __('mobile.common.home') }}</x-slot:title>

    <!-- 1. Unified Dynamic Header -->
    <x-mobile.header />

    <!-- 2. Home Screen Content Scrollable Container -->
    <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
        <!-- 🔹 The doctor's stories (WhatsApp-style circles) -->
        <x-mobile.home.clinic-stories :stories="$clinicStories ?? []"
            :doctorName="$doctor_name ?? $clinic?->localized('doctor_name') ?: ($clinic_name ?? '')"
            :avatar="$clinic?->logo_url ?? null" />

        <!-- 🔹 In-App Hero Banners Carousel -->
        @if(isset($banners) && $banners->isNotEmpty())
            <div class="relative w-full overflow-hidden rounded-3xl shadow-sm">
                <div class="flex overflow-x-auto snap-x snap-mandatory hide-scrollbar gap-3 pb-1">
                    @foreach($banners as $banner)
                        <div class="snap-center shrink-0 w-full relative overflow-hidden rounded-3xl p-4 transition-transform active:scale-[0.99]"
                             style="background-color: {{ $banner['background_color'] ?? '#10b981' }}; min-height: 120px;">
                            <div class="flex items-center justify-between gap-3 text-white">
                                <div class="space-y-1.5 flex-1 z-10">
                                    @if($banner['badge_text'] ?? null)
                                        <span class="inline-block text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-xs text-white">
                                            {{ $banner['badge_text'] }}
                                        </span>
                                    @endif
                                    <h3 class="text-base font-bold leading-tight">{{ $banner['title'] ?? '' }}</h3>
                                    @if($banner['subtitle'] ?? null)
                                        <p class="text-xs text-white/80 line-clamp-2 leading-relaxed">{{ $banner['subtitle'] }}</p>
                                    @endif
                                    @if($banner['safe_link_url'] ?? null)
                                        <div class="pt-1">
                                            <a href="{{ $banner['safe_link_url'] }}"
                                               class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1 bg-white text-slate-800 rounded-xl shadow-xs hover:bg-slate-50 transition-colors">
                                                <span>{{ __('mobile.home.explore_offer') }}</span>
                                                <i class="fa fa-arrow-left text-[10px]"></i>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                @if($banner['image_path'] ?? null)
                                    <div class="w-24 h-24 shrink-0 rounded-2xl overflow-hidden bg-white/10 flex items-center justify-center">
                                        <img src="{{ $banner['image_url'] ?? '' }}" alt="{{ $banner['title'] ?? '' }}" class="w-full h-full object-cover">
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 🔹 3. Patient Health Cockpit Card -->
        <x-mobile.home.patient-card 
            :patientName="$patient?->name ?? __('mobile.common.valued_patient')"
            :patientAvatar="$patientAvatar"
            :patientId="'#' . ($patient?->id ?? '—')"
            :statusSummary="$healthSummary"
            :labs="$labReportCountUnavailable ? __('mobile.home.data_unavailable') : __('mobile.home.lab_reports_count', ['count' => $labReportCount])"
            :labsStatus="$labReportCountUnavailable ? __('mobile.home.data_unavailable') : ($labReportCount ? __('mobile.common.registered') : __('mobile.common.none'))"
            :rx="$prescriptionCountUnavailable ? __('mobile.home.data_unavailable') : __('mobile.home.prescriptions_count', ['count' => $prescriptionCount])"
            :rxStatus="$prescriptionCountUnavailable ? __('mobile.home.data_unavailable') : ($prescriptionCount ? __('mobile.common.registered') : __('mobile.common.none'))"
            :followUpStatus="$followUpStatus"
        />

        <!-- 🔹 4. Direct Clinical Services Grid -->
        @php
            $hasOnlineBookingEnabled = $clinic ? $clinic->hasFeature('online-booking') : true;
        @endphp
        <x-mobile.home.quick-actions
            :doctorName="$doctor_name ?? $clinic?->localized('doctor_name') ?: ($clinic_name ?? $clinic?->localized('name') ?? __('mobile.common.clinic_label'))"
            :prescriptionCount="$prescriptionCountUnavailable ? __('mobile.home.data_unavailable') : $prescriptionCount"
            :labReportCount="$labReportCountUnavailable ? __('mobile.home.data_unavailable') : $labReportCount"
            :prescriptionCountUnavailable="$prescriptionCountUnavailable"
            :labReportCountUnavailable="$labReportCountUnavailable"
            :clinicId="$clinic?->id"
            :hasBookingEnabled="$hasOnlineBookingEnabled"
            :hasVideoEnabled="$clinic ? ($clinic->hasVideoConsultationsEnabled() || $clinic->hasFeature('video-consultations')) : false"
        />

        <!-- 🔹 Money still owed on partly paid bookings (deposit, or a move to a pricier service) -->
        @if (! empty($balances))
            @php $owedTotal = collect($balances)->sum('remaining'); $egp = __('mobile.common.egp'); @endphp
            <section class="bg-amber-500/10 border border-amber-500/25 rounded-3xl p-4 space-y-3 text-start" id="home-balance-card">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.home.balance_title') }}</h3>
                        <p class="text-[11px] text-clinic-muted font-bold mt-0.5">{{ __('mobile.home.balance_total', ['amount' => number_format($owedTotal, 0).' '.$egp]) }}</p>
                    </div>
                </div>
                @foreach ($balances as $balance)
                    <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $balance['id'], 'booking_code' => $balance['bookingCode'], 'clinic_id' => $clinic?->id]) }}"
                       class="flex items-center justify-between gap-3 bg-clinic-card/70 border border-clinic-border/60 rounded-2xl p-3 active:scale-[0.99] transition-all">
                        <div class="min-w-0">
                            <span class="text-xs font-black text-clinic-text block truncate">{{ $balance['service'] }} · {{ $balance['date'] }}</span>
                            <span class="text-[11px] text-clinic-muted font-medium block mt-0.5">
                                {{ __($balance['isDeposit'] ? 'mobile.home.balance_line_deposit' : 'mobile.home.balance_line_paid', ['paid' => number_format($balance['paid'], 0).' '.$egp, 'remaining' => number_format($balance['remaining'], 0).' '.$egp]) }}
                            </span>
                        </div>
                        <span class="text-[11px] font-black text-amber-700 dark:text-amber-300 shrink-0">{{ __('mobile.home.balance_open') }}</span>
                    </a>
                @endforeach
            </section>
        @endif

        <!-- 🔹 5. Upcoming Appointment Spotlight or Interactive Empty State -->
        @if ($upcomingAppointment)
            <x-mobile.home.upcoming-appointment 
                :doctorName="$doctor_name ?? $clinic?->localized('doctor_name') ?: __('mobile.common.clinic_label')"
                :upcomingMonth="$upcomingAppointment['month']"
                :upcomingDate="$upcomingAppointment['date']"
                :upcomingType="$upcomingAppointment['type']"
                :upcomingDoctor="$upcomingAppointment['doctor']"
                :upcomingTime="$upcomingAppointment['time']"
                :upcomingBranch="$upcomingAppointment['branch']"
                :isOnline="(bool) ($upcomingAppointment['isOnline'] ?? false)"
                :status="$upcomingAppointment['status']"
                :upcomingPrep="$upcomingAppointment['prep']"
                :manageHref="route('mobile.booking.appointment-details', ['appointment_id' => $upcomingAppointment['id'], 'booking_code' => $upcomingAppointment['bookingCode'], 'clinic_id' => $clinic?->id])"
                :appointmentsHref="route('mobile.appointments', ['clinic_id' => $clinic?->id])"
                :mapHref="$upcomingAppointment['mapHref']"
                :chatHref="$clinic && $clinic->hasFeature('medical-chat') ? route('mobile.chat', ['clinic_id' => $clinic->id]) : null"
            />
        @elseif($upcomingAppointmentUnavailable)
            <section class="bg-clinic-card rounded-3xl p-4 border border-clinic-border space-y-3" role="alert" aria-live="polite">
                <p class="text-xs text-clinic-muted">{{ __('mobile.home.appointment_unavailable') }}</p>
                <a href="{{ request()->fullUrl() }}" class="inline-flex px-3 py-2 rounded-xl bg-clinic-primary text-white text-xs font-bold">
                    {{ __('mobile.common.retry') }}
                </a>
            </section>
        @else
            <!-- كارت تشجيعي عند عدم وجود موعد قادم -->
            <section class="bg-clinic-card rounded-3xl p-5 border border-clinic-border/80 shadow-2xs space-y-3 transition-all hover:border-clinic-primary/30">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                            <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.home.next_appointment') }}</h3>
                            <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ __('mobile.home.no_upcoming_appointment') }}</p>
                        </div>
                    </div>
                    <span class="text-[9px] font-bold px-2.5 py-0.5 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border">
                        {{ __('mobile.common.ready_to_book') }}
                    </span>
                </div>

                @if ($hasOnlineBookingEnabled)
                <div class="bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/60 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                            <span class="text-xs font-black text-clinic-text block truncate">{{ __('mobile.home.book_next_appointment') }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('mobile.home.choose_branch_and_time') }}</span>
                    </div>
                    <a href="{{ route('mobile.booking', ['clinic_id' => $clinic?->id]) }}"
                       class="shrink-0 px-3.5 py-2 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white text-xs font-black shadow-xs flex items-center gap-1.5 transition-all">
                        <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                        <span>{{ __('mobile.home.book_now') }}</span>
                    </a>
                </div>
                @endif
            </section>
        @endif

        <!-- 🔹 The clinic's latest videos -->
        <x-mobile.home.clinic-videos :videos="$clinicVideos ?? []" :clinicId="$clinic?->id" />

        <!-- 🔹 6. Daily Medical Tip Card -->
        @if ($healthTip)
            <x-mobile.home.daily-tip
                :tipTitle="$healthTip['title'] ?? __('mobile.common.follow_up_instructions')"
                :tipText="$healthTip['description']"
            />
        @endif

        <!-- 🔹 7. Clinic Branches & Working Hours -->
        <x-mobile.home.clinic-branches
            :doctorName="$doctor_name ?? $clinic?->localized('doctor_name') ?: ($clinic_name ?? $clinic?->localized('name') ?? __('mobile.common.clinic_label'))"
            :branches="$branches"
            :branchesUnavailable="$branchesUnavailable"
            :branchSchedulesUnavailable="$branchSchedulesUnavailable"
        />
    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/homePage.js'])
    @endpush
</x-mobile.layout>
