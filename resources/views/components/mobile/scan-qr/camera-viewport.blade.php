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
<div id="camera-viewport-container" class="relative h-72 w-full bg-slate-950 rounded-3xl overflow-hidden border border-slate-700/60 flex flex-col items-center justify-center text-center p-4 shadow-xl select-none cursor-pointer">
    <style>
        @keyframes qrLaserSweep {
            0% {
                top: 24%;
                opacity: 0.5;
            }
            50% {
                top: 74%;
                opacity: 1;
            }
            100% {
                top: 24%;
                opacity: 0.5;
            }
        }
        .qr-laser-active {
            animation: qrLaserSweep 2.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
        }
    </style>

    <!-- Live Camera Video Stream (mounted by @zxing/browser) -->
    <video id="camera-preview-video"
           class="absolute inset-0 w-full h-full object-cover hidden z-0"
           playsinline
           muted
           autoplay></video>

    <!-- Camera Overlay Controls -->
    <div class="absolute top-3.5 inset-x-3.5 flex items-center justify-between z-10">
        <button type="button"
                id="toggle-torch-btn"
                title="{{ __('mobile.scan_qr.turn_on_flash') }}"
                aria-label="{{ __('mobile.scan_qr.turn_on_flash') }}"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center backdrop-blur-md transition-all active:scale-90 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">flash_on</span>
        </button>

        <button type="button"
                id="switch-camera-btn"
                title="{{ __('mobile.scan_qr.switch_camera') }}"
                aria-label="{{ __('mobile.scan_qr.switch_camera') }}"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center backdrop-blur-md transition-all active:scale-90 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">flip_camera_ios</span>
        </button>
    </div>

    <!-- Animated Laser Scan Line (moving up and down smoothly) -->
    <div id="camera-laser-line" class="absolute inset-x-10 h-1 rounded-full bg-gradient-to-r from-transparent via-clinic-primary to-transparent shadow-[0_0_20px_rgba(8,117,209,0.9)] qr-laser-active z-10 pointer-events-none"></div>

    <!-- Lens Style Corner Viewfinder Guides (Clean curved brackets without square box-shadow) -->
    <div id="camera-corner-guides" class="absolute top-14 bottom-14 inset-x-8 pointer-events-none transition-opacity duration-300 z-10">
        <div class="absolute top-0 left-0 w-8 h-8 border-t-[3px] border-l-[3px] border-slate-300/80 rounded-tl-2xl"></div>
        <div class="absolute top-0 right-0 w-8 h-8 border-t-[3px] border-r-[3px] border-slate-300/80 rounded-tr-2xl"></div>
        <div class="absolute bottom-0 left-0 w-8 h-8 border-b-[3px] border-l-[3px] border-slate-300/80 rounded-bl-2xl"></div>
        <div class="absolute bottom-0 right-0 w-8 h-8 border-b-[3px] border-r-[3px] border-slate-300/80 rounded-br-2xl"></div>
    </div>

    <!-- Dynamic Bounding Box (Snaps smoothly to detected QR code location) -->
    <div id="qr-bounding-box"
         class="absolute pointer-events-none rounded-2xl border-2 border-clinic-primary bg-clinic-primary/20 shadow-[0_0_25px_rgba(8,117,209,0.7)] transition-all duration-300 opacity-0 scale-95 z-20 flex items-center justify-center">
        <span class="material-symbols-outlined text-clinic-primary text-3xl drop-shadow-[0_2px_8px_rgba(0,0,0,0.8)] scale-110">check_circle</span>
    </div>

    <!-- Floating Clean Instructions Pill -->
    <div class="absolute bottom-3 inset-x-4 z-10 flex flex-col items-center pointer-events-none">
        <div class="bg-black/60 backdrop-blur-md px-4 py-1.5 rounded-full border border-white/10 max-w-[92%] shadow-lg">
            <p id="camera-instructions-text" class="text-[11px] font-bold text-white leading-tight truncate">{{ $displayInstructions }}</p>
        </div>
        <span id="camera-hint-text" class="text-[9px] text-slate-400 font-medium mt-1 truncate max-w-[90%]">{{ $displayHint }}</span>
    </div>
</div>
