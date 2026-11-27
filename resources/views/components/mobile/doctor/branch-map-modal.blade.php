{{-- 
    ==============================================================================
    🌟 Doctor Branch Interactive Google Map & Directions Modal Component
    Expandable / Draggable Bottom Sheet with Snap Points (Half & Fullscreen Modes).
    ==============================================================================
--}}
<div id="branch-map-modal" 
     class="absolute inset-0 z-50 flex items-end justify-center pointer-events-none opacity-0 overflow-hidden transition-opacity duration-300"
     role="dialog"
     aria-modal="true"
     aria-labelledby="branch-map-title"
     aria-hidden="true">
    
    <!-- 1. Backdrop Blur Overlay -->
    <div id="branch-map-backdrop" 
         class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"></div>

    <!-- 2. Expandable Bottom Sheet Container (Supports Snap Points: Half & Fullscreen) -->
    <div id="branch-map-sheet" 
         class="relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[28px] p-4 sm:p-5 shadow-[0_-15px_40px_rgba(0,0,0,0.35)] transform transition-all duration-300 ease-out translate-y-full h-[62%] flex flex-col pointer-events-auto select-none">
        
        <!-- Pull Handle & Snap Bar -->
        <div id="branch-map-drag-handle" 
             class="w-full flex flex-col items-center justify-center pb-2 cursor-grab active:cursor-grabbing touch-none group">
            <div class="w-12 h-1.5 bg-clinic-border/90 group-hover:bg-clinic-primary rounded-full transition-colors"></div>
        </div>

        <!-- Sheet Header -->
        <div class="flex items-start justify-between gap-3 border-b border-clinic-border pb-3 flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div id="branch-map-icon-container" class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shrink-0 shadow-2xs">
                    <span id="branch-map-icon" class="material-symbols-outlined text-[22px]">apartment</span>
                </div>
                <div class="min-w-0">
                    <h3 id="branch-map-title" class="text-xs sm:text-sm font-black text-clinic-text leading-tight truncate">{{ __('mobile.doctor_components.branch_map_default_name') }}</h3>
                    <span id="branch-map-address" class="text-[10px] text-clinic-muted font-medium block mt-0.5 truncate">{{ __('mobile.doctor_components.branch_map_default_addr') }}</span>
                </div>
            </div>

            <!-- Controls (Expand Toggle & Close Button) -->
            <div class="flex items-center gap-1.5 shrink-0">
                <button id="branch-map-expand-btn" 
                        type="button" 
                        title="{{ __('mobile.doctor_components.toggle_fullscreen') }}"
                        aria-label="{{ __('mobile.doctor_components.toggle_fullscreen') }}"
                        class="w-7 h-7 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                    <span id="branch-map-expand-icon" class="material-symbols-outlined text-[16px]">open_in_full</span>
                </button>

                <button id="branch-map-close-btn" 
                        type="button" 
                        aria-label="{{ __('mobile.doctor_components.close') }}" 
                        class="w-7 h-7 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
            </div>
        </div>

        <!-- Scrollable / Flexible Content Body -->
        <div class="flex-1 overflow-y-auto space-y-2.5 pt-2.5 hide-scrollbar flex flex-col">
            
            <!-- Embedded Google Map Container -->
            <div id="branch-map-frame-wrapper" class="relative w-full flex-1 min-h-[190px] rounded-2xl overflow-hidden border border-clinic-border shadow-inner bg-slate-900">
                <div id="branch-map-loader" class="absolute inset-0 flex flex-col items-center justify-center bg-clinic-card/90 z-10 gap-2 transition-opacity duration-300">
                    <span class="material-symbols-outlined text-[26px] text-clinic-primary animate-spin">progress_activity</span>
                    <span class="text-[10px] font-bold text-clinic-muted">{{ __('mobile.doctor_components.loading_map') }}</span>
                </div>

                <iframe id="branch-map-iframe" 
                        title="{{ __('mobile.doctor_components.branch_location_title') }}"
                        class="w-full h-full border-0 relative z-0" 
                        loading="lazy" 
                        allowfullscreen 
                        referrerpolicy="no-referrer-when-downgrade" 
                        src="about:blank">
                </iframe>

                <!-- Floating Directions Button on Google Map -->
                <div class="absolute top-2.5 right-2.5 left-2.5 z-20 flex items-center gap-1.5 pointer-events-auto">
                    <button id="branch-map-gps-btn" 
                            type="button" 
                            class="flex-1 py-2 px-3 bg-clinic-card/95 backdrop-blur-md hover:bg-clinic-card text-clinic-primary font-black text-xs rounded-xl flex items-center justify-center gap-2 border border-clinic-primary/20 shadow-md active:scale-95 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary animate-pulse">directions</span>
                        <span id="branch-map-gps-btn-text">{{ __('mobile.doctor_components.gps_directions_btn') }}</span>
                    </button>
                    <button id="branch-map-reset-btn"
                            type="button"
                            title="{{ __('mobile.doctor_components.reset_branch_title') }}"
                            class="hidden w-8 h-8 rounded-xl bg-clinic-card/95 backdrop-blur-md hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary border border-clinic-border flex items-center justify-center shadow-md transition-colors shrink-0 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">restart_alt</span>
                    </button>
                </div>
            </div>

            <!-- Live Route Details Card (Appears after calculating directions) -->
            <div id="branch-map-route-info" class="hidden bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border space-y-2 flex-shrink-0 animate-fadeIn">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 text-xs font-black">
                        <span class="material-symbols-outlined text-[17px]">alt_route</span>
                        <span>{{ __('mobile.doctor_components.route_drawn') }}</span>
                    </div>
                    <span id="branch-map-distance-text" class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px] font-black border border-emerald-500/20">
                        {{ __('mobile.doctor_components.approx_distance') }}
                    </span>
                </div>
                
                <div class="grid grid-cols-2 gap-2 text-[10px] pt-1 border-t border-clinic-border/60">
                    <div class="flex items-center gap-1.5 text-clinic-muted">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate">{{ __('mobile.doctor_components.origin_current') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-clinic-muted">
                        <span class="w-2 h-2 rounded-full bg-clinic-primary shrink-0"></span>
                        <span class="truncate">{{ __('mobile.doctor_components.dest_branch') }}</span>
                    </div>
                </div>
            </div>

            <!-- Bottom Action CTAs -->
            <div class="space-y-2 pt-1 flex-shrink-0">
                <!-- 1. Primary Booking CTA -->
                <a id="branch-map-booking-btn" 
                   href="/mobile/booking" 
                   class="w-full py-2.5 px-3 bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs rounded-xl flex items-center justify-center gap-2 shadow-[0_4px_15px_-3px_rgba(30,107,255,0.4)] active:scale-[0.98] transition-all">
                    <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                    <span>{{ __('mobile.doctor_components.book_this_branch') }}</span>
                </a>

                <!-- 2. Google Maps Navigation CTA -->
                <a id="branch-map-native-btn" 
                   href="#" 
                   target="_blank" 
                   rel="noopener noreferrer" 
                   class="w-full py-2 px-3 bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary font-bold text-xs rounded-xl flex items-center justify-center gap-2 border border-clinic-border transition-all active:scale-[0.98]">
                    <span class="material-symbols-outlined text-[15px]">near_me</span>
                    <span>{{ __('mobile.doctor_components.open_gmaps') }}</span>
                </a>
            </div>

        </div>

    </div>
</div>
