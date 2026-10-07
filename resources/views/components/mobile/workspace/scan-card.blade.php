@props([
    'scanUrl' => '/mobile/scan-qr',
    'label' => null,
])

@php
    $displayLabel = $label ?? __('mobile.workspaces.scan_add_doctor');
@endphp

{{--
    ==============================================================================
    🌟 Workspace QR Scanner Card Component
    Dashed interactive card prompting user to scan workspace QR code.
    ==============================================================================
--}}
<a href="{{ $scanUrl }}"
   class="w-full py-3.5 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light/50 border-2 border-dashed border-clinic-primary/30 hover:border-clinic-primary text-clinic-primary text-xs font-black flex items-center justify-center gap-2 transition-all shadow-2xs active:scale-[0.98] cursor-pointer">
    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_2</span>
    <span>{{ $displayLabel }}</span>
</a>
