@props([
    'msg' => []
])

{{--
    ==============================================================================
    💬 Chat Message Bubble Component (Clinic vs Patient & Attachments)
    ==============================================================================
--}}
@if (($msg['sender'] ?? 'clinic') === 'clinic')
    <div class="flex items-end gap-2 max-w-[85%] select-none">
        <div class="bg-clinic-card text-clinic-text p-3 rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs space-y-1">
            <p class="text-xs font-medium leading-relaxed text-clinic-text">{{ $msg['text'] }}</p>
            <span class="text-[9px] text-clinic-muted font-mono block text-left pt-0.5">{{ $msg['time'] }}</span>
        </div>
    </div>
@else
    <div class="flex items-end justify-start gap-2 max-w-[85%] mr-auto select-none">
        <div class="bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white p-3 rounded-2xl rounded-bl-xs shadow-xs shadow-clinic-primary/20 space-y-1">
            @if (($msg['type'] ?? '') === 'attachment')
                <div class="bg-white/15 hover:bg-white/20 transition-colors p-2.5 rounded-xl flex items-center justify-between gap-3 border border-white/25">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center text-white shrink-0">
                            <span class="material-symbols-outlined text-[20px]">description</span>
                        </div>
                        <div class="text-right min-w-0">
                            <span class="text-[11px] font-bold block truncate max-w-[150px]">{{ $msg['filename'] }}</span>
                            <span dir="ltr" class="text-[9px] font-mono opacity-85 block text-right">{{ $msg['filesize'] }}</span>
                        </div>
                    </div>
                    <button type="button"
                            title="معاينة الملف"
                            onclick="window.showToast && window.showToast('جاري فتح التقرير الطبي...', 'info')"
                            class="w-7 h-7 rounded-lg bg-white/20 hover:bg-white/30 flex items-center justify-center text-white shrink-0 transition-transform active:scale-90 cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                    </button>
                </div>
            @else
                <p class="text-xs font-medium leading-relaxed text-white">{{ $msg['text'] }}</p>
            @endif

            <div class="flex items-center justify-between text-[9px] text-white/85 font-mono pt-0.5">
                <span>{{ $msg['time'] }}</span>
                <span class="material-symbols-outlined text-[13px] text-white/95" title="تمت القراءة">done_all</span>
            </div>
        </div>
    </div>
@endif
