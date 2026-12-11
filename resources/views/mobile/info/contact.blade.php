@php
    $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
    $email = trim((string) ($meta['email'] ?? ''));
    $phone = trim((string) ($meta['phone'] ?? ''));
    $address = trim((string) ($meta['address'] ?? ''));
    $whatsapp = trim((string) ($meta['whatsapp'] ?? ''));
    $workingHoursLines = array_values(array_filter(array_map('trim', (array) ($meta['working_hours_lines'] ?? []))));
    $googleMapsUrl = trim((string) ($meta['google_maps_url'] ?? ''));

    $waDigits = preg_replace('/[^0-9]/', '', $whatsapp ?: $phone);
    if ($waDigits !== '' && str_starts_with($waDigits, '01')) {
        $waDigits = '2' . $waDigits;
    }
    $waHref = $waDigits !== '' ? 'https://wa.me/' . $waDigits : null;
    $backUrl = auth('patient')->check() ? route('mobile.profile') : route('mobile.home');
@endphp

<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ $data['title'] }}@if (!empty($data['clinic_name'])) - {{ $data['clinic_name'] }}@endif</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="$backUrl"
            :title="$data['title']"
            :subtitle="$data['clinic_name'] ?? __('mobile.info.contact_subtitle')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <main class="p-4 space-y-4 pb-28 text-start flex-1">
            @if (empty($data['clinic_id']))
                <section class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-3">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">contact_support</span>
                    <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.info.no_clinic_title') }}</h2>
                    <p class="text-xs text-clinic-muted leading-relaxed">{{ __('mobile.info.no_clinic_desc') }}</p>
                    <a href="{{ route('mobile.workspaces') }}" class="inline-flex items-center justify-center rounded-xl bg-clinic-primary px-4 py-2.5 text-xs font-black text-white">
                        {{ __('mobile.info.choose_clinic_btn') }}
                    </a>
                </section>
            @else
                <section class="bg-gradient-to-br from-clinic-card via-clinic-card to-clinic-primary/5 rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2.5">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">contact_support</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-black text-clinic-text leading-snug">{{ $data['title'] }}</h2>
                            <p class="text-[10.5px] text-clinic-muted font-bold mt-0.5 truncate">
                                {{ $data['clinic_name'] }}@if (!empty($data['doctor_name'])) • {{ $data['doctor_name'] }}@endif
                            </p>
                        </div>
                    </div>

                    @if (!empty($data['content']))
                        <p class="text-xs text-clinic-muted leading-relaxed pt-2 border-t border-clinic-border/60">
                            {{ $data['content'] }}
                        </p>
                    @endif
                </section>

                <section class="space-y-3">
                    <!-- Phone Card -->
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">call</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.info.phone_label') }}</span>
                                <strong class="text-xs font-mono font-black text-clinic-text block truncate" dir="ltr">
                                    {{ $phone !== '' ? $phone : __('mobile.info.not_provided') }}
                                </strong>
                            </div>
                        </div>
                        @if ($phone !== '')
                            <a href="tel:{{ $phone }}" class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black flex items-center gap-1 shrink-0 transition-colors">
                                <span class="material-symbols-outlined text-[15px]">call</span>
                                <span>{{ __('mobile.info.call_now') }}</span>
                            </a>
                        @endif
                    </div>

                    <!-- Email Card -->
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">mail</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.info.email_label') }}</span>
                                <strong class="text-xs font-mono font-black text-clinic-text block truncate" dir="ltr">
                                    {{ $email !== '' ? $email : __('mobile.info.not_provided') }}
                                </strong>
                            </div>
                        </div>
                        @if ($email !== '')
                            <a href="mailto:{{ $email }}" class="px-3 py-2 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black flex items-center gap-1 shrink-0 transition-colors">
                                <span class="material-symbols-outlined text-[15px]">send</span>
                                <span>{{ __('mobile.info.send_email') }}</span>
                            </a>
                        @endif
                    </div>

                    <!-- Address Card -->
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">location_on</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.info.address_label') }}</span>
                                <strong class="text-xs font-bold text-clinic-text block leading-relaxed mt-0.5">
                                    {{ $address !== '' ? $address : __('mobile.info.not_provided') }}
                                </strong>
                            </div>
                        </div>

                        @if ($googleMapsUrl !== '')
                            <a href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer" class="w-full py-2.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/25 text-xs font-black flex items-center justify-center gap-1.5 transition-colors">
                                <span class="material-symbols-outlined text-[16px]">map</span>
                                <span>{{ __('mobile.info.open_maps') }}</span>
                            </a>
                        @endif
                    </div>

                    @if ($workingHoursLines !== [])
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">schedule</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.info.working_hours_label') }}</span>
                                @foreach ($workingHoursLines as $line)
                                    <strong class="text-xs font-bold text-clinic-text block mt-0.5 leading-relaxed">{{ $line }}</strong>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($waHref)
                        <a href="{{ $waHref }}" target="_blank" rel="noopener noreferrer" class="w-full py-3.5 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center justify-center gap-2 shadow-sm transition-all">
                            <span class="material-symbols-outlined text-[18px]">chat</span>
                            <span>{{ __('mobile.info.whatsapp_contact') }}</span>
                        </a>
                    @endif
                </section>
            @endif
        </main>
    </div>
</x-mobile.layout>
