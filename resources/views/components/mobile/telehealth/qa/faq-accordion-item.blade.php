@props([
    'faq' => [],
    'doctorName' => '',
    'avatar' => '',
])

@php
    $id = $faq['id'] ?? uniqid();
    $catId = $faq['category_id'] ?? 'all';
    $question = $faq['q'] ?? '';
    $answer = $faq['a'] ?? '';
    $doctorNote = $faq['doctor_note'] ?? null;
    $views = $faq['views'] ?? '0';
    $likes = $faq['likes'] ?? 0;
    $date = $faq['date'] ?? '—';
    $tags = $faq['tags'] ?? [];
    $status = $faq['status'] ?? 'answered';
    $isPublic = $status === 'answered' && ($faq['is_published'] ?? true);
    $rejectionReason = $faq['rejection_reason'] ?? null;
@endphp

<!-- 🌟 بطاقة السؤال والإجابة بنمط بطاقات العيادة الموحدة -->
<div class="qa-faq-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 relative overflow-hidden transition-all text-start hover:border-clinic-primary/40"
     data-faq-id="{{ $id }}"
     data-category-id="{{ $catId }}"
     data-search-text="{{ mb_strtolower($question . ' ' . $answer . ' ' . implode(' ', $tags)) }}">
    
    <!-- الرأس: السؤال والشارة وتفاصيل المشاهدات والتاريخ -->
    <div class="border-b border-clinic-border/60 pb-3 space-y-2">
        <div class="flex items-center justify-between">
            @if ($status === 'pending')
                <span class="qa-status-pending inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                    <span class="material-symbols-outlined text-[13px]">hourglass_top</span>
                    {{ __('mobile.telehealth.qa.status_pending') }}
                </span>
            @elseif ($status === 'rejected')
                <span class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                    <span class="material-symbols-outlined text-[13px]">block</span>
                    {{ __('mobile.telehealth.qa.status_rejected') }}
                </span>
            @elseif (! $isPublic)
                <span class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[13px]">lock</span>
                    {{ __('mobile.telehealth.qa.status_private') }}
                </span>
            @else
                <span class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                    <span class="material-symbols-outlined text-[13px]">verified</span>
                    {{ __('mobile.telehealth.qa.published_answer') }}
                </span>
            @endif

            <div class="flex items-center gap-2 text-[9px] text-clinic-muted font-medium">
                <span class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-[12px]">schedule</span>
                    <span>{{ $date }}</span>
                </span>
                <span class="text-clinic-border">•</span>
                <span class="font-mono flex items-center gap-1">
                    <span class="material-symbols-outlined text-[12px]">visibility</span>
                    <span>{{ $views }}</span>
                </span>
            </div>
        </div>

        <div class="flex items-start gap-2.5">
            <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 mt-0.5 border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[16px]">quiz</span>
            </div>
            <h4 class="text-xs font-black text-clinic-text leading-snug flex-1">{{ $question }}</h4>
        </div>
    </div>

    @if ($status === 'pending')
    <p class="text-[10px] text-clinic-muted font-bold bg-amber-500/5 border border-amber-500/20 rounded-2xl p-3">{{ __('mobile.telehealth.qa.status_pending_hint') }}</p>
    @elseif ($status === 'rejected')
    @if ($rejectionReason)<p class="text-[11px] text-clinic-text bg-rose-500/5 border border-rose-500/20 rounded-2xl p-3">{{ $rejectionReason }}</p>@endif
    @else
    <!-- نص الإجابة الواضحة والمباشرة -->
    <div class="bg-clinic-bg-subtle/80 p-3.5 rounded-2xl border border-clinic-border/50 text-[11px] text-clinic-text/90 font-medium leading-relaxed space-y-2.5">
        <p>{{ $answer }}</p>

        @if($doctorNote)
            <div class="bg-amber-500/10 border-s-2 border-amber-500 rounded-xl p-2.5 flex items-start gap-1.5 text-[10px] text-amber-700 dark:text-amber-300">
                <span class="material-symbols-outlined text-[14px] shrink-0 mt-0.5 text-amber-500">lightbulb</span>
                <p class="leading-normal font-bold">
                    <span class="font-black">{{ __('mobile.telehealth.qa.doctor_note_prefix') }}</span> {{ $doctorNote }}
                </p>
            </div>
        @endif
    </div>
    @endif

    <!-- 🔹 الوسوم فوق الخط بلون كحلي/أزرق ناعم مميز غير الرصاصي -->
    @if(count($tags) > 0)
        <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
            @foreach ($tags as $tag)
                <span class="px-2.5 py-0.5 rounded-lg bg-clinic-primary-soft text-[9.5px] font-bold text-clinic-primary border border-clinic-primary/20 shadow-2xs">
                    #{{ $tag }}
                </span>
            @endforeach
        </div>
    @endif

    @if ($isPublic)
    <!-- 🔹 خط فاصل وتحته أزرار التفاعل: اللايك والعدد فقط + زر مشاركة فقط -->
    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between">
        <!-- زر الإعجاب والعدد فقط (يتحول للأزرق عند النقر) -->
        <button type="button" 
                class="btn-faq-like {{ !empty($faq['is_liked']) ? 'is-liked text-clinic-primary bg-clinic-primary-soft border-clinic-primary/40' : 'text-clinic-muted bg-clinic-bg-subtle border-clinic-border' }} px-3 py-1.5 rounded-xl border hover:text-clinic-primary hover:border-clinic-primary/30 flex items-center gap-1.5 font-bold transition-all cursor-pointer group active:scale-95"
                data-likes="{{ $likes }}">
            <span class="material-symbols-outlined text-[15px] group-hover:scale-110 transition-transform {{ !empty($faq['is_liked']) ? 'fill' : '' }}">thumb_up</span>
            <span class="like-counter font-mono text-[11px]">{{ $likes }}</span>
        </button>

        <!-- زر مشاركة فقط -->
        <button type="button" 
                class="btn-copy-answer px-3 py-1.5 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-primary hover:border-clinic-primary/30 flex items-center gap-1.5 font-bold cursor-pointer transition-all active:scale-95"
                title="{{ __('mobile.telehealth.qa.share_btn') }}">
            <span class="material-symbols-outlined text-[15px]">share</span>
            <span class="text-[11px] font-bold">{{ __('mobile.telehealth.qa.share_btn') }}</span>
        </button>
    </div>
    @endif

</div>
