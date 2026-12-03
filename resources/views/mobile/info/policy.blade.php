@php
    $type = $data['type'] ?? 'terms';
    $iconMap = [
        'terms'   => 'gavel',
        'refund'  => 'currency_exchange',
        'privacy' => 'privacy_tip',
        'about'   => 'info',
    ];
    $icon = $iconMap[$type] ?? 'description';
    $backUrl = auth('patient')->check() ? route('mobile.profile') : route('mobile.home');
@endphp

<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ $data['title'] }}@if (!empty($data['clinic_name'])) - {{ $data['clinic_name'] }}@endif</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="$backUrl"
            :title="$data['title']"
            :subtitle="$data['clinic_name'] ?? __('mobile.info.read_only_badge')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <main class="p-4 space-y-4 pb-28 text-start flex-1">
            @if (empty($data['clinic_id']))
                <section class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-3">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">medical_information</span>
                    <h2 class="text-sm font-black text-clinic-text">{{ __('mobile.info.no_clinic_title') }}</h2>
                    <p class="text-xs text-clinic-muted leading-relaxed">{{ __('mobile.info.no_clinic_desc') }}</p>
                    <a href="{{ route('mobile.workspaces') }}" class="inline-flex items-center justify-center rounded-xl bg-clinic-primary px-4 py-2.5 text-xs font-black text-white">
                        {{ __('mobile.info.choose_clinic_btn') }}
                    </a>
                </section>
            @else
                <section class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">{{ $icon }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-black text-clinic-text leading-snug">{{ $data['title'] }}</h2>
                            <p class="text-[10.5px] text-clinic-muted font-bold mt-0.5 truncate">
                                {{ $data['clinic_name'] }}@if (!empty($data['doctor_name'])) • {{ $data['doctor_name'] }}@endif
                            </p>
                        </div>
                    </div>

                    @if (!empty($data['updated_at']))
                        <div class="flex items-center justify-between pt-2 border-t border-clinic-border/60 text-[10px] text-clinic-muted font-bold">
                            <span>{{ __('mobile.info.last_updated') }}</span>
                            <span class="font-mono text-clinic-text" dir="ltr">{{ $data['updated_at'] }}</span>
                        </div>
                    @endif
                </section>

                <article class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs">
                    <div class="whitespace-pre-line text-xs leading-relaxed text-clinic-text/90 font-medium">
                        {{ $data['content'] }}
                    </div>
                </article>
            @endif
        </main>
    </div>
</x-mobile.layout>
