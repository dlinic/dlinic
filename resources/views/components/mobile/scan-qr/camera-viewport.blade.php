@props([
    'instructions' => null,
    'hint' => null,
])

@php
    $displayInstructions = $instructions ?? __('mobile.scan_qr.camera_instructions');
    $displayHint = $hint ?? __('mobile.scan_qr.camera_hint');
@endphp

{{--
    ==============================================================================
    🌟 Camera Viewport Component
    Real-time scanner simulation viewport with laser line and controls.
    ==============================================================================
--}}
<div id="camera-viewport-container" class="relative h-56 w-full bg-slate-950 rounded-3xl overflow-hidden border-2 border-dashed border-clinic-primary/60 flex flex-col items-center justify-center text-center p-4 shadow-inner select-none cursor-pointer">
    <!-- Live Camera Video Stream (mounted by @zxing/browser) -->
    <video id="camera-preview-video"
           class="absolute inset-0 w-full h-full object-cover hidden z-0"
           playsinline
           muted
           autoplay></video>

    <!-- Camera Overlay Controls -->
    <div class="absolute top-3 inset-x-3 flex items-center justify-between z-10">
        <button type="button"
                id="toggle-torch-btn"
                title="{{ __('mobile.scan_qr.turn_on_flash') }}"
                aria-label="{{ __('mobile.scan_qr.turn_on_flash') }}"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center backdrop-blur-md transition-all active:scale-90 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">flash_on</span>
        </button>

        <span id="camera-status-badge" class="text-[9px] font-bold font-mono px-2 py-0.5 rounded-full bg-black/40 text-slate-300 backdrop-blur-md border border-white/10">
            AUTO-DETECT ACTIVE
        </span>

        <button type="button"
                id="switch-camera-btn"
                title="{{ __('mobile.scan_qr.switch_camera') }}"
                aria-label="{{ __('mobile.scan_qr.switch_camera') }}"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center backdrop-blur-md transition-all active:scale-90 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">flip_camera_ios</span>
        </button>
    </div>

    <!-- Animated Laser Scan Line -->
    <div id="camera-laser-line" class="absolute inset-x-6 h-0.5 bg-clinic-primary shadow-[0_0_18px_#1E6BFF] animate-pulse z-10"></div>

    <!-- Center Viewfinder Target Frame -->
    <div id="camera-viewfinder-target" class="w-24 h-24 border-2 border-white/40 rounded-2xl flex items-center justify-center mb-2 bg-white/5 backdrop-blur-2xs shadow-inner hover:border-clinic-primary transition-all z-10">
        <span class="material-symbols-outlined text-[42px] text-white/40 animate-pulse" aria-hidden="true">qr_code</span>
    </div>

    <p id="camera-instructions-text" class="text-xs font-black text-white leading-tight z-10">{{ $displayInstructions }}</p>
    <span id="camera-hint-text" class="text-[10px] text-slate-400 font-bold mt-1 z-10">{{ $displayHint }}</span>
</div>
