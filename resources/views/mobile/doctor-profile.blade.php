<x-mobile.layout :activeTab="'home'" :hideBottomNav="true">
    @php
        $doc = $doctor ?? null;
        $localizedDoctorName = $doc?->localized('name');
        $localizedClinicName = ($clinic ?? null)?->localized('name');
        $cleanDoctorName = $localizedDoctorName ? preg_replace('/^(دكتور|د\.|Dr\.)\s+/u', '', $localizedDoctorName) : null;
        $doctorFallbackTitle = __('mobile.doctor_profile.fallback_title');
        $doctorDisplayTitle = $cleanDoctorName ? __('mobile.doctor_profile.doctor_prefix_short') . $cleanDoctorName : $doctorFallbackTitle;
    @endphp
    <x-slot:title>
        {{ $doctorDisplayTitle }}@if ($localizedClinicName) - {{ $localizedClinicName }}@endif
    </x-slot:title>

    @if (! ($doctor ?? null) || ! ($clinic ?? null))
        <main class="min-h-full bg-clinic-bg p-5 flex flex-col items-center justify-center text-center">
            <span class="material-symbols-outlined text-4xl text-clinic-muted">medical_information</span>
            <h1 class="mt-3 text-base font-black text-clinic-text">{{ __('mobile.doctor_profile.unavailable_title') }}</h1>
            <p class="mt-1 max-w-xs text-xs leading-relaxed text-clinic-muted">
                {{ __('mobile.doctor_profile.unavailable_desc') }}
            </p>
            <a href="{{ route('mobile.workspaces') }}"
               class="mt-5 rounded-xl bg-clinic-primary px-4 py-2.5 text-xs font-bold text-white">
                {{ __('mobile.doctor_profile.choose_clinic_btn') }}
            </a>
        </main>
    @else
        <main class="min-h-full bg-clinic-bg pb-6">
            <header class="relative">
                <div class="absolute inset-x-0 top-0 z-10 flex items-center justify-between p-4">
                    <a href="{{ route('mobile.home', ['clinic_id' => $clinic->id]) }}"
                       aria-label="{{ __('mobile.common.back') }}"
                       class="flex h-10 w-10 items-center justify-center rounded-full border border-clinic-border bg-clinic-card/90 text-clinic-text">
                        <span class="material-symbols-outlined ltr:rotate-0 rtl:rotate-180">arrow_back</span>
                    </a>
                </div>
                <div class="flex h-64 items-end justify-center overflow-hidden bg-clinic-primary-soft">
                    <img src="{{ $doctor->avatar_url }}"
                         alt="{{ $localizedDoctorName }}"
                         class="h-full w-full object-cover object-top">
                </div>
            </header>

            <section class="relative -mt-5 rounded-t-[28px] border-t border-clinic-border bg-clinic-card px-5 pb-5 pt-5">
                <h1 class="text-xl font-black text-clinic-text">{{ $doctorDisplayTitle !== $doctorFallbackTitle ? $doctorDisplayTitle : $localizedDoctorName }}</h1>
                @if ($doctor->localized('specialty') || $doctor->localized('title'))
                    <p class="mt-1 text-sm font-semibold text-clinic-muted">
                        {{ collect([$doctor->localized('title'), $doctor->localized('specialty')])->filter()->implode(' · ') }}
                    </p>
                @endif
                <p class="mt-1 text-xs text-clinic-muted">{{ $localizedClinicName }}</p>

                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($doctor->experience_years)
                        <span class="rounded-full border border-clinic-border bg-clinic-bg-subtle px-3 py-1.5 text-xs text-clinic-text">
                            {{ __('mobile.doctor_profile.experience_years', ['years' => $doctor->experience_years]) }}
                        </span>
                    @endif
                    @if ($doctor->localized('featured_certificate'))
                        <span class="rounded-full border border-clinic-border bg-clinic-bg-subtle px-3 py-1.5 text-xs text-clinic-text">
                            {{ $doctor->localized('featured_certificate') }}
                        </span>
                    @endif
                    @if ($branches->isNotEmpty())
                        <span class="rounded-full border border-clinic-border bg-clinic-bg-subtle px-3 py-1.5 text-xs text-clinic-text">
                            {{ $branches->count() }} {{ $branches->count() === 1 ? __('mobile.doctor_profile.branch_single') : __('mobile.doctor_profile.branch_plural') }}
                        </span>
                    @endif
                </div>
            </section>

            @if ($doctor->localized('bio'))
                <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                    <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.doctor_profile.about_heading') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-clinic-muted">{{ $doctor->localized('bio') }}</p>
                </section>
            @endif

            <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.doctor_profile.offers_heading') }}</h2>
                @if ($coupons->isEmpty())
                    <p class="mt-2 text-xs text-clinic-muted">{{ __('mobile.doctor_profile.no_offers') }}</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($coupons as $coupon)
                            <article class="flex items-center justify-between gap-3 rounded-xl border border-clinic-border bg-clinic-bg-subtle p-3">
                                <div><p class="text-xs font-black text-clinic-primary" dir="ltr">{{ $coupon->code }}</p><p class="mt-1 text-[11px] text-clinic-muted">{{ __('mobile.common.discount') }} {{ $coupon->discount_type === 'percentage' ? number_format((float) $coupon->discount_value, 0).'%' : number_format((float) $coupon->discount_value, 2).' '.__('mobile.common.egp') }}</p></div>
                                @if ($coupon->expires_at)<span class="text-[10px] text-clinic-muted">{{ __('mobile.common.until') }} {{ $coupon->expires_at->format('Y/m/d') }}</span>@endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.doctor_profile.services_heading') }}</h2>
                @if (empty($services))
                    <p class="mt-2 text-xs text-clinic-muted">{{ __('mobile.doctor_profile.no_services') }}</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($services as $service)
                            @if (!isset($service['is_active']) || $service['is_active'])
                            <article class="rounded-xl border border-clinic-border bg-clinic-bg-subtle p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-xs font-bold text-clinic-text">{{ $service['title'] }}</h3>
                                        @if ($service['description'])
                                            <p class="mt-1 text-[11px] leading-relaxed text-clinic-muted">{{ $service['description'] }}</p>
                                        @endif
                                        @if ($service['duration'])
                                            <p class="mt-1 text-[10px] text-clinic-muted">{{ __('mobile.doctor_profile.registered_duration', ['duration' => $service['duration']]) }}</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 text-xs font-black text-clinic-primary">{{ $service['price'] }}</span>
                                </div>
                                @if ($clinic->hasFeature('online-booking'))
                                <a href="{{ $service['booking_url'] }}"
                                   class="mt-3 inline-flex rounded-lg bg-clinic-primary px-3 py-2 text-[11px] font-bold text-white">
                                    {{ $service['button_text'] }}
                                </a>
                                @endif
                            </article>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="mx-4 mt-3 rounded-2xl border border-clinic-border bg-clinic-card p-4">
                <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.doctor_profile.branches_heading') }}</h2>
                @if ($branches->isEmpty())
                    <p class="mt-2 text-xs text-clinic-muted">{{ __('mobile.doctor_profile.no_branches') }}</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($branches as $branch)
                            <article class="rounded-xl border border-clinic-border bg-clinic-bg-subtle p-3">
                                <h3 class="text-xs font-bold text-clinic-text">{{ $branch->localized('name') }}</h3>
                                @if ($branch->localized('address'))
                                    <p class="mt-1 text-[11px] text-clinic-muted">{{ $branch->localized('address') }}</p>
                                @endif
                                @if ($branch->phone)
                                    <a href="tel:{{ $branch->phone }}" class="mt-2 inline-block text-[11px] font-semibold text-clinic-primary" dir="ltr">
                                        {{ $branch->phone }}
                                    </a>
                                @endif
                                <a href="{{ route('mobile.booking', ['clinic_id' => $clinic->id, 'doctor_id' => $doctor->id, 'branch_id' => $branch->id]) }}"
                                   class="mt-3 inline-flex rounded-lg border border-clinic-primary/30 px-3 py-2 text-[11px] font-bold text-clinic-primary">
                                    {{ __('mobile.doctor_profile.view_branch_slots') }}
                                </a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="sticky bottom-0 mt-4 border-t border-clinic-border bg-clinic-card/95 p-4 backdrop-blur">
                <a href="{{ route('mobile.booking', ['clinic_id' => $clinic->id, 'doctor_id' => $doctor->id]) }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl bg-clinic-primary px-4 py-3.5 text-sm font-black text-white">
                    <span class="material-symbols-outlined">calendar_month</span>
                    {{ __('mobile.doctor_profile.book_appointment_btn') }}
                </a>
            </div>
        </main>
    @endif
</x-mobile.layout>
