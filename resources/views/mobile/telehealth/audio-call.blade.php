<x-mobile.layout :activeTab="'chat'" :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.telehealth.audio.title') }}</x-slot:title>
    <div class="h-full flex flex-col bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header :showBack="true" :backUrl="$data['back_url'] ?? route('mobile.telehealth.chat')" :title="__('mobile.telehealth.audio.title')" :subtitle="__('mobile.telehealth.audio.subtitle')" :showMenu="false" :showThemeToggle="false" />
        <div class="flex-1 p-5 flex items-center justify-center">
            <div class="w-full bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-4">
                <div class="mx-auto w-24 h-24 rounded-full bg-clinic-primary/10 flex items-center justify-center">
                    <span class="material-symbols-outlined text-4xl text-clinic-primary">support_agent</span>
                </div>
                <h2 class="text-base font-black text-clinic-text">{{ __('mobile.telehealth.audio.active_heading') }}</h2>
                <p class="text-xs text-clinic-muted">{{ $data['status'] ?? __('mobile.telehealth.audio.status_fallback') }}</p>
                <p class="text-xs text-clinic-muted">{{ $data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback') }} · {{ $data['specialty'] ?? __('mobile.telehealth.specialty_fallback') }}</p>
                <div class="flex items-center justify-center gap-2 text-xs text-clinic-muted" id="audioCallTimer" aria-live="polite">00:00</div>
                <div id="audioEqualizerBars" class="flex justify-center gap-1" aria-label="{{ __('mobile.telehealth.audio.eq_aria') }}">
                    @for($i = 0; $i < 8; $i++)<span class="w-1 rounded-full bg-clinic-primary" style="height: {{ 8 + (($i % 4) * 5) }}px"></span>@endfor
                </div>
                <div class="grid grid-cols-3 gap-2 pt-2">
                    <button type="button" id="toggleAudioMicBtn" class="rounded-xl border border-clinic-border py-3 text-xs font-bold">{{ __('mobile.telehealth.audio.mute_mic') }}</button>
                    <button type="button" id="toggleAudioSpeakerBtn" class="rounded-xl border border-clinic-border py-3 text-xs font-bold">{{ __('mobile.telehealth.audio.speaker') }}</button>
                    <button type="button" id="endAudioCallBtn" class="rounded-xl bg-rose-600 text-white py-3 text-xs font-bold">{{ __('mobile.telehealth.audio.end_call') }}</button>
                </div>
                <p class="text-[11px] text-clinic-muted">{{ __('mobile.telehealth.audio.encrypted_note') }}</p>
                <a href="{{ route('mobile.telehealth.video-call') }}" class="inline-flex text-clinic-primary text-xs font-black px-4 py-2.5 rounded-xl">{{ __('mobile.telehealth.audio.go_video') }}</a>
                <div class="sr-only" aria-hidden="true">{{ __('mobile.telehealth.audio.end_call') }} {{ __('mobile.telehealth.audio.confirm_end_btn') }} {{ __('mobile.telehealth.audio.stay_btn') }}</div>
            </div>
        </div>
    </div>
</x-mobile.layout>
