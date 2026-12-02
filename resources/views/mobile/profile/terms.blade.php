<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.terms_page_title', ['clinic' => $data['clinic_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile')"
            :title="__('mobile.profile.terms_header_title')"
            :subtitle="__('mobile.profile.terms_header_subtitle')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-start">
            @if (! empty($data['terms']))
                <section class="bg-clinic-card rounded-3xl border border-clinic-border p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">gavel</span>
                        <h2 class="text-sm font-black text-clinic-text">{{ $data['terms']['title'] ?: __('mobile.profile.terms_terms_heading') }}</h2>
                    </div>
                    @if (! empty($data['terms']['updated_at']))
                        <p class="text-[10px] font-bold text-clinic-muted">{{ __('mobile.profile.terms_updated_at', ['date' => $data['terms']['updated_at']]) }}</p>
                    @endif
                    <div class="text-xs leading-relaxed text-clinic-muted whitespace-pre-line">{!! nl2br(e($data['terms']['content'] ?? '')) !!}</div>
                </section>
            @endif

            @if (! empty($data['privacy']))
                <section class="bg-clinic-card rounded-3xl border border-clinic-border p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">shield</span>
                        <h2 class="text-sm font-black text-clinic-text">{{ $data['privacy']['title'] ?: __('mobile.profile.terms_privacy_heading') }}</h2>
                    </div>
                    @if (! empty($data['privacy']['updated_at']))
                        <p class="text-[10px] font-bold text-clinic-muted">{{ __('mobile.profile.terms_updated_at', ['date' => $data['privacy']['updated_at']]) }}</p>
                    @endif
                    <div class="text-xs leading-relaxed text-clinic-muted whitespace-pre-line">{!! nl2br(e($data['privacy']['content'] ?? '')) !!}</div>
                </section>
            @endif

            @if (empty($data['terms']) && empty($data['privacy']))
                <div class="bg-clinic-card rounded-3xl border border-clinic-border p-6 text-center text-xs text-clinic-muted">
                    {{ __('mobile.profile.terms_empty') }}
                </div>
            @endif
        </div>
    </div>
</x-mobile.layout>
