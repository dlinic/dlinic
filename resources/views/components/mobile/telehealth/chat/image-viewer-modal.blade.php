{{--
    ==============================================================================
    🖼️ Messenger-Style Full-Screen Image Viewer (Lightbox) Component
    ==============================================================================
--}}
<div id="chat-lightbox-wrapper"
     class="hidden fixed inset-0 z-[100] bg-black/95 backdrop-blur-md flex flex-col justify-between select-none animate-fadeIn"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
     role="dialog"
     aria-modal="true">

    <!-- شريط التحكم العلوي -->
    <div class="px-4 py-3 flex items-center justify-between z-10 bg-gradient-to-b from-black/80 to-transparent">
        <button type="button"
                id="lightbox-btn-close"
                class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer"
                title="{{ __('mobile.common.close') }}">
            <span class="material-symbols-outlined text-[20px]">close</span>
        </button>

        <div class="text-center min-w-0 px-2">
            <h4 id="lightbox-image-title" class="text-xs font-bold text-white truncate max-w-[200px]">{{ __('mobile.telehealth.chat.lightbox_title') }}</h4>
            <span id="lightbox-image-subtitle" class="text-[10px] text-white/60 font-mono block"></span>
        </div>

        <a id="lightbox-btn-download"
           href="#"
           download="medical-image"
           target="_blank"
           rel="noopener"
           class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer"
           title="{{ __('mobile.telehealth.chat.lightbox_download') }}">
            <span class="material-symbols-outlined text-[20px]">download</span>
        </a>
    </div>

    <!-- حاوية الصورة المكبرة -->
    <div class="flex-1 flex items-center justify-center p-2 relative overflow-hidden" id="lightbox-image-container">
        <img id="lightbox-main-image"
             src=""
             alt="{{ __('mobile.telehealth.chat.lightbox_alt') }}"
             class="max-h-[80vh] max-w-full object-contain rounded-lg transition-transform duration-200 cursor-zoom-in" />
    </div>

    <!-- شريط التعليق التوضيحي والتاريخ السفلي -->
    <div id="lightbox-footer" class="p-4 bg-gradient-to-t from-black/80 to-transparent text-white space-y-1 z-10 text-start">
        <p id="lightbox-caption" class="text-xs font-medium leading-relaxed whitespace-pre-wrap"></p>
        <span id="lightbox-time" class="text-[9px] text-white/60 font-mono block text-end"></span>
    </div>
</div>
