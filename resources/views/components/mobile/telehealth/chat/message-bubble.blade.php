@props([
    'msg' => []
])

{{--
    ==============================================================================
    💬 Chat Message Bubble Component (Clinic vs Patient & Attachments)
    ==============================================================================
--}}
@php
    $isPatient = ($msg['sender'] ?? 'clinic') === 'patient';
    $type = $msg['type'] ?? 'text';
    $attachmentUrl = $msg['attachment_url'] ?? null;
    $filename = $msg['filename'] ?? '';
    $isImage = !empty($filename) && preg_match('/\.(jpg|jpeg|png|webp|gif|svg)$/i', $filename);
@endphp
<div class="flex items-end {{ $isPatient ? 'justify-start mr-auto' : 'justify-end ml-auto' }} gap-2 max-w-[88%] select-none animate-fadeIn" id="patient-msg-{{ $msg['id'] ?? uniqid() }}">
    <div class="{{ $isPatient ? 'bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white rounded-2xl rounded-bl-xs shadow-xs shadow-clinic-primary/20' : 'bg-clinic-card text-clinic-text rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs' }} p-3 space-y-2 min-w-0 max-w-full">
        @if ($type === 'voice' && !empty($attachmentUrl))
            <div class="space-y-1">
                <audio controls preload="metadata" class="max-w-full h-8" src="{{ $attachmentUrl }}">المتصفح لا يدعم تشغيل الصوت.</audio>
                @if(!empty($msg['duration']))
                    <span class="text-[9px] opacity-75 block text-left font-mono">مدة التسجيل: {{ $msg['duration'] }} ثانية</span>
                @endif
            </div>
        @elseif ($type === 'attachment' && !empty($attachmentUrl))
            @if ($isImage)
                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="block rounded-xl overflow-hidden border border-white/20">
                    <img src="{{ $attachmentUrl }}" alt="{{ $filename ?: 'صورة مرفقة' }}" class="max-w-full max-h-52 object-cover rounded-xl" loading="lazy" />
                </a>
            @else
                <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="{{ $isPatient ? 'bg-white/15 hover:bg-white/20 text-white' : 'bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-primary' }} p-2.5 rounded-xl flex items-center justify-between gap-3 border border-current/10 transition-colors">
                    <span class="material-symbols-outlined text-xl shrink-0">description</span>
                    <span class="min-w-0 text-right flex-1">
                        <span class="text-[11px] font-bold block truncate max-w-[190px]">{{ $filename ?: 'مستند طبي' }}</span>
                        <span dir="ltr" class="text-[9px] font-mono opacity-75 block text-right">{{ $msg['filesize'] ?? '' }}</span>
                    </span>
                    <span class="material-symbols-outlined text-base shrink-0">download</span>
                </a>
            @endif
        @endif

        @if (!empty($msg['text']))
            <p class="text-xs font-medium leading-relaxed whitespace-pre-wrap break-words {{ $isPatient ? 'text-white' : 'text-clinic-text' }}">{{ $msg['text'] }}</p>
        @endif

        <span class="text-[9px] {{ $isPatient ? 'text-white/80' : 'text-clinic-muted' }} font-mono block text-left">{{ $msg['time'] ?? '' }}</span>
    </div>
</div>
