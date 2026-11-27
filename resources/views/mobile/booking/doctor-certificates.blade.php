<x-mobile.layout :activeTab="'home'" :hideBottomNav="false">
    <x-slot:title>{{ __('mobile.booking.certificates_page_title') }}</x-slot:title>

    <div class="h-full flex flex-col overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header :showBack="true" backUrl="/mobile/booking" :title="__('mobile.booking.certificates_header_title')" :subtitle="__('mobile.booking.certificates_header_subtitle')" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-start">
            <section class="bg-clinic-card rounded-3xl p-4 border border-clinic-border space-y-3">
                @if ($data['doctor_name'] ?? false)
                    <div class="flex items-center gap-3">
                        <img src="{{ $data['avatar'] ?: asset('images/default-doctor.svg') }}" alt="" class="w-14 h-14 rounded-2xl object-cover border border-clinic-border">
                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-clinic-text">{{ $data['doctor_name'] }}</h2>
                            @if ($data['doctor_title'])
                                <p class="text-xs text-clinic-muted mt-1">{{ $data['doctor_title'] }}</p>
                            @endif
                            @if ($data['clinic_name'])
                                <p class="text-[10px] text-clinic-muted mt-1">{{ $data['clinic_name'] }}</p>
                            @endif
                        </div>
                    </div>
                    @if ($data['experience_years'])
                        <p class="text-xs text-clinic-muted border-t border-clinic-border pt-3">{{ __('mobile.booking.experience_recorded') }} <strong class="text-clinic-text">{{ __('mobile.booking.years_suffix', ['years' => $data['experience_years']]) }}</strong></p>
                    @endif
                    @if (!empty($data['featured_certificate']))
                        <p class="text-xs text-clinic-muted border-t border-clinic-border pt-2.5">{{ __('mobile.booking.featured_fellowship') }} <strong class="text-clinic-primary">{{ $data['featured_certificate'] }}</strong></p>
                    @endif
                    @if (!empty($data['bio']))
                        <div class="border-t border-clinic-border pt-2.5">
                            <p class="text-xs text-clinic-muted leading-relaxed">{{ $data['bio'] }}</p>
                        </div>
                    @endif
                @else
                    <p class="text-xs text-clinic-muted">{{ __('mobile.booking.no_doctor_data') }}</p>
                @endif
            </section>

            <section class="bg-clinic-card rounded-3xl p-4 border border-clinic-border space-y-3">
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.registered_degrees') }}</h3>
                @forelse ($data['degrees'] as $degree)
                    <article class="border-t border-clinic-border pt-3">
                        <h4 class="text-xs font-bold text-clinic-text">{{ $degree['title'] }}</h4>
                        <p class="text-[10px] text-clinic-muted mt-1">{{ $degree['institution'] }} @if ($degree['year']) • {{ $degree['year'] }} @endif</p>
                    </article>
                @empty
                    <p class="text-xs text-clinic-muted border-t border-clinic-border pt-3">{{ __('mobile.booking.no_degrees') }}</p>
                @endforelse
            </section>

            @if (!empty($data['memberships']))
                <section class="bg-clinic-card rounded-3xl p-4 border border-clinic-border space-y-3">
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.memberships_title') }}</h3>
                    <div class="space-y-2 border-t border-clinic-border pt-3">
                        @foreach ($data['memberships'] as $membership)
                            <div class="flex items-center gap-2 text-xs font-bold text-clinic-text">
                                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">verified</span>
                                <span>{{ $membership }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="bg-clinic-card rounded-3xl p-4 border border-clinic-border space-y-3">
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.awards_title') }}</h3>
                @forelse ($data['awards'] as $award)
                    <article class="border-t border-clinic-border pt-3">
                        <h4 class="text-xs font-bold text-clinic-text">{{ $award['title'] }}</h4>
                        <p class="text-[10px] text-clinic-muted mt-1">{{ $award['giver'] }} @if ($award['year']) • {{ $award['year'] }} @endif</p>
                    </article>
                @empty
                    <p class="text-xs text-clinic-muted border-t border-clinic-border pt-3">{{ __('mobile.booking.no_awards') }}</p>
                @endforelse
            </section>

            @if ($data['clinic_name'])
                <a href="{{ route('mobile.booking', ['clinic_id' => $data['clinic_id']]) }}" class="block rounded-2xl bg-clinic-primary px-4 py-3 text-center text-xs font-black text-white">{{ __('mobile.booking.view_clinic_slots') }}</a>
            @endif
        </div>
    </div>
</x-mobile.layout>
