@props([
    'msg' => []
])

@php
    $isPatient = ($msg['sender'] ?? 'clinic') === 'patient';
    $type = $msg['type'] ?? 'text';
    $attachmentUrl = $msg['attachment_url'] ?? null;
    $filename = $msg['filename'] ?? '';
    $isVoice = ($type === 'voice') || str_starts_with($filename, 'voice-note-');
    $isVideo = ! $isVoice && (($type === 'video') || (!empty($filename) && preg_match('/\.(mp4|webm|mov|3gp|mkv)$/i', $filename)));
    $isImage = !empty($filename) && preg_match('/\.(jpg|jpeg|png|webp|gif|svg)$/i', $filename);
    $isPdf = !empty($filename) && preg_match('/\.pdf$/i', $filename);
    $isDoc = !empty($filename) && preg_match('/\.(doc|docx)$/i', $filename);
    $isXls = !empty($filename) && preg_match('/\.(xls|xlsx)$/i', $filename);
    $text = $msg['text'] ?? null;
    $time = $msg['time'] ?? '';
    $duration = (int) ($msg['duration'] ?? 0);
    $formattedDuration = sprintf('%02d:%02d', floor($duration / 60), $duration % 60);
@endphp

{{--
    ==============================================================================
    💬 Messenger-Style Chat Message Bubble Component
    ==============================================================================
    The row sits on its side (ms-auto / me-auto); its content must hug that same outer edge,
    or the bubble drifts back toward the middle of the screen.
--}}
<div class="flex items-end {{ $isPatient ? 'justify-end ms-auto' : 'justify-start me-auto' }} gap-2 max-w-[88%] select-none animate-fadeIn"
     id="patient-msg-{{ $msg['id'] ?? uniqid() }}"
     data-chat-message-id="{{ $msg['id'] ?? '' }}"
     data-chat-sender="{{ $msg['sender'] ?? 'clinic' }}"
     data-chat-purged="{{ !empty($msg['attachment_purged']) ? 'true' : 'false' }}">

    @if (! $isPatient)
        <!-- صورة العيادة/الطبيب بجوار الرسالة الواردة -->
        <div class="w-7 h-7 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 text-xs shadow-2xs mb-0.5">
            <span class="material-symbols-outlined text-[15px]">health_and_safety</span>
        </div>
    @endif

    <div class="{{ $isPatient ? 'bg-gradient-to-r from-[#0084FF] via-[#0091FF] to-[#00A3FF] text-white rounded-2xl rtl:rounded-bl-xs ltr:rounded-br-xs shadow-xs shadow-blue-500/20' : 'bg-[#F0F2F5] dark:bg-[#3A3B3C] text-slate-900 dark:text-slate-100 rounded-2xl rtl:rounded-br-xs ltr:rounded-bl-xs border border-clinic-border/40 shadow-2xs' }} p-3 space-y-2 min-w-0 max-w-full">

        {{-- 🎙️ 1. ملصق تعبيري بنمط ماسنجر --}}
        @if ($type === 'sticker' && !empty($text))
            <div class="text-5xl leading-none text-center py-1 sticker-bubble" role="img" aria-label="{{ __('mobile.telehealth.chat.sticker_aria') }}">{{ $text }}</div>

        {{-- 🎙️ 1. تسجيل صوتي بنمط ماسنجر --}}
        @elseif ($type === 'voice' && !empty($attachmentUrl))
            <div class="custom-voice-player flex items-center gap-2.5 py-1 min-w-[210px] max-w-full"
                 data-voice-player="true"
                 data-audio-src="{{ $attachmentUrl }}">

                <!-- زر التشغيل / الإيقاف المؤقت -->
                <button type="button"
                        class="btn-voice-toggle w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-transform active:scale-90 cursor-pointer shadow-xs {{ $isPatient ? 'bg-white text-[#0084FF] hover:bg-white/95' : 'bg-[#0084FF] text-white hover:bg-blue-600' }}"
                        title="{{ __('mobile.telehealth.chat.play_voice_title') }}">
                    <span class="material-symbols-outlined text-[20px] voice-play-icon">play_arrow</span>
                </button>

                <!-- خط الموجات الصوتية والمؤقت السريع -->
                <div class="flex-1 flex flex-col justify-center gap-1 min-w-0">
                    <div class="voice-waveform-track flex items-center gap-0.5 h-5 cursor-pointer select-none py-0.5" title="{{ __('mobile.telehealth.chat.seek_voice_title') }}">
                        @foreach([30, 55, 90, 40, 75, 100, 45, 80, 60, 95, 35, 70, 85, 50, 100, 65, 40, 80, 55, 30] as $h)
                            <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: {{ $h }}%"></span>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between text-[9.5px] font-mono opacity-85">
                        <span class="voice-timer-current">00:00</span>
                        <div class="flex items-center gap-1.5">
                            <span class="voice-timer-total">{{ $formattedDuration !== '00:00' ? $formattedDuration : '00:00' }}</span>
                            <button type="button" class="btn-voice-rate px-1.5 py-0.5 rounded-md bg-black/10 dark:bg-white/10 font-bold hover:bg-black/20 transition-colors" title="{{ __('mobile.telehealth.chat.rate_voice_title') }}">1x</button>
                        </div>
                    </div>
                </div>
            </div>

        {{-- 📎 2. فيديو طبي بنمط ماسنجر الأنيق --}}
        @elseif ($isVideo && !empty($attachmentUrl))
            <div class="chat-video-card relative group rounded-2xl overflow-hidden max-h-64 max-w-[270px] bg-slate-900/90 my-1 shadow-md border border-white/20 cursor-pointer select-none"
                 data-chat-video-url="{{ $attachmentUrl }}"
                 data-chat-video-filename="{{ $filename ?: 'video.mp4' }}">
                <video data-chat-attachment-src="{{ $attachmentUrl }}"
                       playsinline
                       preload="metadata"
                       class="w-full max-h-64 object-cover rounded-2xl block"></video>

                <!-- زر تشغيل مخصص بنمط ماسنجر في المنتصف -->
                <div class="chat-video-play-overlay absolute inset-0 flex items-center justify-center bg-black/25 group-hover:bg-black/15 transition-opacity duration-200">
                    <div class="w-12 h-12 rounded-full bg-black/55 backdrop-blur-md border border-white/30 text-white flex items-center justify-center shadow-lg group-active:scale-90 transition-transform">
                        <span class="material-symbols-outlined text-[28px] ms-0.5">play_arrow</span>
                    </div>
                </div>

                <!-- شارة مدة ونوع الفيديو في الزاوية -->
                <div class="absolute bottom-2 start-2 px-2 py-0.5 rounded-full bg-black/60 backdrop-blur-sm text-white text-[10px] font-mono flex items-center gap-1 border border-white/10 pointer-events-none">
                    <span class="material-symbols-outlined text-[13px] text-amber-400">videocam</span>
                    <span class="chat-video-duration-tag">{{ $formattedDuration !== '00:00' ? $formattedDuration : __('mobile.telehealth.chat.video_label') }}</span>
                </div>
            </div>

        {{-- 📎 3. صورة أو مستند طبي --}}
        @elseif (($type === 'attachment' || !empty($attachmentUrl)) && !empty($attachmentUrl))
            @if ($isImage)
                <!-- كارت الصورة بنمط ماسنجر يفتح في عارض الصور المكبرة -->
                <div class="relative group rounded-xl overflow-hidden border border-white/20 cursor-pointer max-w-full bg-black/10 min-h-[140px] min-w-[160px] flex items-center justify-center"
                     data-chat-lightbox-url="{{ $attachmentUrl }}"
                     data-chat-lightbox-title="{{ $filename ?: __('mobile.telehealth.chat.medical_image') }}"
                     data-chat-lightbox-caption="{{ $text ?? '' }}"
                     data-chat-lightbox-time="{{ $time }}">
                    <!-- Skeleton shimmer placeholder يمنع وميض الأيقونة المكسورة -->
                    <div class="chat-img-skeleton absolute inset-0 flex flex-col items-center justify-center text-white/60 bg-white/5 animate-pulse pointer-events-none">
                        <span class="material-symbols-outlined text-[26px] opacity-60">image</span>
                        <span class="text-[9px] font-bold mt-1 text-white/70">{{ __('mobile.telehealth.chat.image_placeholder_loading') }}</span>
                    </div>
                    <img data-chat-attachment-src="{{ $attachmentUrl }}"
                         alt="{{ $filename ?: __('mobile.telehealth.chat.attached_image_alt') }}"
                         class="relative z-10 max-w-full max-h-56 object-cover rounded-xl transition-opacity duration-300 opacity-0 group-hover:scale-102"
                         loading="lazy" />
                </div>
            @else
                <!-- كارت مستند تقرير / تحليل PDF أو DOC مع تنزيل فوري بنمط ماسنجر -->
                <div class="chat-doc-card {{ $isPatient ? 'bg-white/20 hover:bg-white/25 text-white' : 'bg-clinic-card hover:bg-clinic-primary/10 text-clinic-text' }} p-3 rounded-2xl flex items-center justify-between gap-3 border border-current/15 transition-all active:scale-98 cursor-pointer shadow-xs"
                     data-chat-download-url="{{ $attachmentUrl }}"
                     data-chat-download-filename="{{ $filename ?: 'medical-document.pdf' }}"
                     title="{{ __('mobile.telehealth.chat.tap_to_download_save') }}">
                    <div class="w-10 h-10 rounded-xl {{ $isPdf ? 'bg-rose-500 text-white' : ($isDoc ? 'bg-blue-600 text-white' : ($isXls ? 'bg-emerald-600 text-white' : 'bg-clinic-primary text-white')) }} flex flex-col items-center justify-center shrink-0 shadow-2xs">
                        <span class="text-[9px] font-black uppercase tracking-wider leading-none">{{ $isPdf ? 'PDF' : ($isDoc ? 'DOC' : ($isXls ? 'XLS' : 'FILE')) }}</span>
                        <span class="material-symbols-outlined text-[14px] mt-0.5">{{ $isPdf ? 'picture_as_pdf' : 'description' }}</span>
                    </div>
                    <span class="min-w-0 text-start flex-1">
                        <span class="text-xs font-bold block truncate max-w-[190px]">{{ $filename ?: __('mobile.telehealth.chat.medical_doc') }}</span>
                        <span dir="ltr" class="text-[9.5px] font-mono opacity-80 block text-end mt-0.5">{{ $msg['filesize'] ?? '' }} • {{ __('mobile.telehealth.chat.tap_to_download') }}</span>
                    </span>
                    <button type="button" class="w-8 h-8 rounded-xl {{ $isPatient ? 'bg-white/25 hover:bg-white/35 text-white' : 'bg-clinic-primary text-white hover:bg-clinic-primary-hover' }} flex items-center justify-center shrink-0 transition-colors cursor-pointer shadow-2xs" title="{{ __('mobile.telehealth.chat.download_doc_title') }}">
                        <span class="material-symbols-outlined text-[17px]">download</span>
                    </button>
                </div>
            @endif
        @endif

        {{-- 💬 3. النص المكتوب (مع دعم الأسطر المتعددة بنمط ماسنجر) --}}
        @if (!empty($text) && $type !== 'sticker')
            <p class="text-xs font-medium leading-relaxed whitespace-pre-wrap break-words {{ $isPatient ? 'text-white' : 'text-slate-800 dark:text-slate-100' }}">{{ $text }}</p>
        @endif

        {{-- 🕒 4. وقت الرسالة وعلامة القراءة --}}
        <div class="flex items-center justify-between gap-2 text-[9px] {{ $isPatient ? 'text-white/80' : 'text-clinic-muted' }} font-mono">
            <span>{{ $time }}</span>
            @if ($isPatient)
                @php($isRead = !empty($msg['is_read']))
                <span class="chat-tick inline-flex items-center gap-0.5" data-read="{{ $isRead ? 'true' : 'false' }}" title="{{ $isRead ? __('mobile.telehealth.chat.read_title') : __('mobile.telehealth.chat.sent_title') }}">
                    <span class="material-symbols-outlined text-[13px] {{ $isRead ? 'text-white' : 'text-white/70' }}">{{ $isRead ? 'done_all' : 'done' }}</span>
                </span>
            @endif
        </div>
    </div>
</div>
