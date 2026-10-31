@props([
    'msg' => []
])

{{--
    ==============================================================================
    💬 Chat Message Bubble Component (Clinic vs Patient & Attachments)
    ==============================================================================
--}}
@php($isPatient = ($msg['sender'] ?? 'clinic') === 'patient')
<div class="flex items-end {{ $isPatient ? 'justify-start mr-auto' : '' }} gap-2 max-w-[88%] select-none">
    <div class="{{ $isPatient ? 'bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white rounded-bl-xs shadow-xs shadow-clinic-primary/20' : 'bg-clinic-card text-clinic-text rounded-br-xs border border-clinic-border shadow-2xs' }} p-3 rounded-2xl space-y-2 min-w-0">
        @if (($msg['type'] ?? 'text') === 'voice' && !empty($msg['attachment_url']))
            <audio controls preload="metadata" class="max-w-full h-9" src="{{ $msg['attachment_url'] }}">المتصفح لا يدعم تشغيل الصوت.</audio>
        @elseif (($msg['type'] ?? 'text') === 'attachment' && !empty($msg['attachment_url']))
            <a href="{{ $msg['attachment_url'] }}" target="_blank" rel="noopener" class="bg-black/5 p-2.5 rounded-xl flex items-center justify-between gap-3 border border-current/10">
                <span class="material-symbols-outlined text-xl shrink-0">description</span>
                <span class="min-w-0 text-right">
                    <span class="text-[11px] font-bold block truncate max-w-[190px]">{{ $msg['filename'] ?? 'مرفق طبي' }}</span>
                    <span dir="ltr" class="text-[9px] font-mono opacity-75 block text-right">{{ $msg['filesize'] ?? '' }}</span>
                </span>
                <span class="material-symbols-outlined text-base shrink-0">open_in_new</span>
            </a>
        @endif
        @if (!empty($msg['text']))
            <p class="text-xs font-medium leading-relaxed {{ $isPatient ? 'text-white' : 'text-clinic-text' }}">{{ $msg['text'] }}</p>
        @endif
        <span class="text-[9px] {{ $isPatient ? 'text-white/85' : 'text-clinic-muted' }} font-mono block text-left">{{ $msg['time'] ?? '' }}</span>
    </div>
</div>
