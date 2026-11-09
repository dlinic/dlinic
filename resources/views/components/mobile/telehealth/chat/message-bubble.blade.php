@props([
    'msg' => []
])

@php
    $isPatient = ($msg['sender'] ?? 'clinic') === 'patient';
    $type = $msg['type'] ?? 'text';
    $attachmentUrl = $msg['attachment_url'] ?? null;
    $filename = $msg['filename'] ?? '';
    $isVideo = ($type === 'video') || (!empty($filename) && preg_match('/\.(mp4|webm|mov|3gp|mkv)$/i', $filename));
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
--}}
<div class="flex items-end {{ $isPatient ? 'justify-start mr-auto' : 'justify-end ml-auto' }} gap-2 max-w-[88%] select-none animate-fadeIn"
     id="patient-msg-{{ $msg['id'] ?? uniqid() }}">

    @if (! $isPatient)
        <!-- صورة العيادة/الطبيب بجوار الرسالة الواردة -->
        <div class="w-7 h-7 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 text-xs shadow-2xs mb-0.5">
            <span class="material-symbols-outlined text-[15px]">health_and_safety</span>
        </div>
    @endif

    <div class="{{ $isPatient ? 'bg-gradient-to-r from-[#0084FF] via-[#0091FF] to-[#00A3FF] text-white rounded-2xl rounded-bl-xs shadow-xs shadow-blue-500/20' : 'bg-[#F0F2F5] dark:bg-[#3A3B3C] text-slate-900 dark:text-slate-100 rounded-2xl rounded-br-xs border border-clinic-border/40 shadow-2xs' }} p-3 space-y-2 min-w-0 max-w-full">

        {{-- 🎙️ 1. تسجيل صوتي بنمط ماسنجر --}}
        @if ($type === 'sticker' && !empty($text))
            <div class="text-5xl leading-none text-center py-1" role="img" aria-label="ملصق">{{ $text }}</div>

        {{-- 🎙️ 1. تسجيل صوتي بنمط ماسنجر --}}
        @elseif ($type === 'voice' && !empty($attachmentUrl))
            <div class="custom-voice-player flex items-center gap-2.5 py-1 min-w-[210px] max-w-full"
                 data-voice-player="true"
                 data-audio-src="{{ $attachmentUrl }}">

                <!-- زر التشغيل / الإيقاف المؤقت -->
                <button type="button"
                        class="btn-voice-toggle w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-transform active:scale-90 cursor-pointer shadow-xs {{ $isPatient ? 'bg-white text-[#0084FF] hover:bg-white/95' : 'bg-[#0084FF] text-white hover:bg-blue-600' }}"
                        title="تشغيل التسجيل">
                    <span class="material-symbols-outlined text-[20px] voice-play-icon">play_arrow</span>
                </button>

                <!-- خط الموجات الصوتية والمؤقت السريع -->
                <div class="flex-1 flex flex-col justify-center gap-1 min-w-0">
                    <div class="voice-waveform-track flex items-center gap-0.5 h-5 cursor-pointer select-none py-0.5" title="انقر للتقديم أو التأخير">
                        @foreach([30, 55, 90, 40, 75, 100, 45, 80, 60, 95, 35, 70, 85, 50, 100, 65, 40, 80, 55, 30] as $h)
                            <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: {{ $h }}%"></span>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between text-[9.5px] font-mono opacity-85">
                        <span class="voice-timer-current">00:00</span>
                        <div class="flex items-center gap-1.5">
                            <span class="voice-timer-total">{{ $formattedDuration !== '00:00' ? $formattedDuration : '00:00' }}</span>
                            <button type="button" class="btn-voice-rate px-1.5 py-0.5 rounded-md bg-black/10 dark:bg-white/10 font-bold hover:bg-black/20 transition-colors" title="سرعة التشغيل">1x</button>
                        </div>
                    </div>
                </div>
            </div>

        {{-- 📎 2. فيديو طبي بنمط ماسنجر --}}
        @elseif ($isVideo && !empty($attachmentUrl))
            <div class="relative rounded-2xl overflow-hidden max-w-full bg-black/80 my-1 shadow-xs border border-white/10">
                <video data-chat-attachment-src="{{ $attachmentUrl }}"
                       controls
                       playsinline
                       preload="metadata"
                       class="max-h-72 w-full rounded-2xl object-contain"></video>
            </div>

        {{-- 📎 3. صورة أو مستند طبي --}}
        @elseif (($type === 'attachment' || !empty($attachmentUrl)) && !empty($attachmentUrl))
            @if ($isImage)
                <!-- كارت الصورة بنمط ماسنجر يفتح في عارض الصور المكبرة -->
                <div class="relative group rounded-xl overflow-hidden border border-white/20 cursor-pointer max-w-full bg-black/10"
                     data-chat-lightbox-url="{{ $attachmentUrl }}"
                     data-chat-lightbox-title="{{ $filename ?: 'صورة طبية' }}"
                     data-chat-lightbox-caption="{{ $text ?? '' }}"
                     data-chat-lightbox-time="{{ $time }}">
                    <img data-chat-attachment-src="{{ $attachmentUrl }}"
                         alt="{{ $filename ?: 'صورة مرفقة' }}"
                         class="max-w-full max-h-56 object-cover rounded-xl transition-transform duration-200 group-hover:scale-102"
                         loading="lazy" />
                    <!-- علامة فتح المكبر -->
                    <span class="absolute bottom-2 left-2 w-6 h-6 rounded-lg bg-black/50 text-white flex items-center justify-center opacity-80 group-hover:opacity-100 transition-opacity">
                        <span class="material-symbols-outlined text-[15px]">zoom_in</span>
                    </span>
                </div>
            @else
                <!-- كارت مستند تقرير / تحليل PDF أو DOC مع تنزيل فوري بنمط ماسنجر -->
                <div class="chat-doc-card {{ $isPatient ? 'bg-white/20 hover:bg-white/25 text-white' : 'bg-clinic-card hover:bg-clinic-primary/10 text-clinic-text' }} p-3 rounded-2xl flex items-center justify-between gap-3 border border-current/15 transition-all active:scale-98 cursor-pointer shadow-xs"
                     data-chat-download-url="{{ $attachmentUrl }}"
                     data-chat-download-filename="{{ $filename ?: 'medical-document.pdf' }}"
                     title="انقر لتنزيل وحفظ المستند">
                    <div class="w-10 h-10 rounded-xl {{ $isPdf ? 'bg-rose-500 text-white' : ($isDoc ? 'bg-blue-600 text-white' : ($isXls ? 'bg-emerald-600 text-white' : 'bg-clinic-primary text-white')) }} flex flex-col items-center justify-center shrink-0 shadow-2xs">
                        <span class="text-[9px] font-black uppercase tracking-wider leading-none">{{ $isPdf ? 'PDF' : ($isDoc ? 'DOC' : ($isXls ? 'XLS' : 'FILE')) }}</span>
                        <span class="material-symbols-outlined text-[14px] mt-0.5">{{ $isPdf ? 'picture_as_pdf' : 'description' }}</span>
                    </div>
                    <span class="min-w-0 text-right flex-1">
                        <span class="text-xs font-bold block truncate max-w-[190px]">{{ $filename ?: 'مستند طبي' }}</span>
                        <span dir="ltr" class="text-[9.5px] font-mono opacity-80 block text-right mt-0.5">{{ $msg['filesize'] ?? '' }} • انقر للتنزيل</span>
                    </span>
                    <button type="button" class="w-8 h-8 rounded-xl {{ $isPatient ? 'bg-white/25 hover:bg-white/35 text-white' : 'bg-clinic-primary text-white hover:bg-clinic-primary-hover' }} flex items-center justify-center shrink-0 transition-colors cursor-pointer shadow-2xs" title="تنزيل المستند">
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
                <span class="inline-flex items-center gap-0.5" title="تم التسليم">
                    <span class="material-symbols-outlined text-[13px] text-white">done_all</span>
                </span>
            @endif
        </div>
    </div>
</div>
