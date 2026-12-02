<x-mobile.layout :activeTab="'home'">
    <x-slot:title>
        {{ $clinic ? __('mobile.services.clinic_services_with_name', ['clinic' => $clinic->localized('name')]) : __('mobile.services.page_title') }}
    </x-slot:title>

    <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 pb-3 pt-safe-header flex items-center justify-between flex-shrink-0 z-40 sticky top-0" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
        <div class="flex items-center gap-3">
            <a href="{{ route('mobile.home') }}"
               class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text"
               aria-label="{{ __('mobile.services.back_home_aria') }}">
                <span class="material-symbols-outlined text-[20px] rtl:rotate-180">arrow_back</span>
            </a>
            <div class="text-start">
                <h1 class="text-sm font-extrabold text-clinic-text leading-tight">
                    {{ $clinic?->localized('name') ? __('mobile.services.title_with_name', ['clinic' => $clinic->localized('name')]) : __('mobile.services.page_title') }}
                </h1>
                <p class="text-[10px] text-clinic-muted font-bold mt-0.5">{{ __('mobile.services.subtitle') }}</p>
            </div>
        </div>
    </header>

    <main class="p-4 space-y-3.5 pb-20 text-start">
        @if (! $clinic)
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-5 text-center">
                <span class="material-symbols-outlined text-3xl text-clinic-muted">medical_services</span>
                <h2 class="mt-2 text-sm font-bold text-clinic-text">{{ __('mobile.services.select_clinic_title') }}</h2>
                <p class="mt-1 text-xs text-clinic-muted">{{ __('mobile.services.select_clinic_desc') }}</p>
                <a href="{{ route('mobile.workspaces') }}" class="inline-flex mt-4 px-4 py-2 rounded-xl bg-clinic-primary text-white text-xs font-bold">
                    {{ __('mobile.services.choose_clinic_btn') }}
                </a>
            </div>
        @elseif (empty($services))
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-5 text-center">
                <span class="material-symbols-outlined text-3xl text-clinic-muted">inventory_2</span>
                <h2 class="mt-2 text-sm font-bold text-clinic-text">{{ __('mobile.services.empty_title') }}</h2>
                <p class="mt-1 text-xs text-clinic-muted">{{ __('mobile.services.empty_desc') }}</p>
            </div>
        @else
            @foreach ($services as $service)
                @if (!isset($service['is_active']) || $service['is_active'])
                    <x-mobile.services.service-card :service="$service" />
                @endif
            @endforeach
        @endif
    </main>

    @if (! empty($services))
        <x-slot:modals>
            <x-mobile.doctor.service-modal />
        </x-slot:modals>
    @endif

    @push('scripts')
        @vite(['resources/js/mobile/pages/servicesPage.js'])
    @endpush
</x-mobile.layout>
