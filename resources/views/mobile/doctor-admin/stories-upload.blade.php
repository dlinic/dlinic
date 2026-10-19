<x-mobile.layout :activeTab="'home'">
    <x-slot:title>فيديوهات العيادة التعريفية القصيرة (SRS 2.9)</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="فيديوهات العيادة التعريفية" subtitle="الفيديوهات التعريفية القصيرة (2.9)" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">

            <!-- 1. شريط سياسة وقواعد النظام (SRS 2.9) -->
            <div class="bg-clinic-primary-soft/60 border border-clinic-primary/30 rounded-2xl p-3 text-xs text-clinic-text space-y-1">
                <div class="flex items-center gap-1.5 font-bold text-clinic-primary">
                    <span class="material-symbols-outlined text-[16px]">info</span>
                    <span>ضوابط نشر فيديوهات العيادة:</span>
                </div>
                <p class="text-[10px] text-clinic-muted leading-relaxed">
                    • الحد الأقصى: 3 فيديوهات لكل عيادة خلال 7 أيام.<br>
                    • الحد الأقصى لكل فيديو: 60 ثانية.<br>
                    • حذف تلقائي بعد انتهاء الصلاحية (7 أيام من الرفع).
                </p>
            </div>

            <!-- 2. عداد الفيديوهات خلال 7 أيام -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border flex items-center justify-between shadow-2xs">
                <div>
                    <h3 class="text-xs font-bold text-clinic-text">الفيديوهات المرفوعة خلال 7 أيام</h3>
                    <span class="text-[10px] text-clinic-muted">
                        @if(($data['recent_count'] ?? 0) >= ($data['max_allowed'] ?? 3))
                            <span class="text-rose-500 font-bold">تم استهلاك الحد الأسبوعي بالكامل</span>
                        @else
                            متبقي لك {{ ($data['max_allowed'] ?? 3) - ($data['recent_count'] ?? 0) }} فيديو هذا الأسبوع
                        @endif
                    </span>
                </div>
                <span class="text-xs font-black {{ ($data['recent_count'] ?? 0) >= 3 ? 'text-rose-600 bg-rose-50' : 'text-clinic-primary bg-clinic-primary-soft' }} font-mono px-2.5 py-1 rounded-xl">
                    {{ $data['recent_count'] ?? 0 }} / {{ $data['max_allowed'] ?? 3 }} فيديوهات
                </span>
            </div>

            <!-- 3. نموذج رفع الفيديو (Form Inputs) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5">
                <h4 class="text-xs font-extrabold text-clinic-text">رفع فيديو تعريفي جديد</h4>

                <!-- اختيار ملف الفيديو -->
                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text flex items-center justify-between">
                        <span>ملف الفيديو (إجباري - أقصى مدة 60 ثانية) <span class="text-rose-500">*</span></span>
                        <span id="detected-duration-badge" class="hidden text-[10px] bg-clinic-primary-soft text-clinic-primary px-1.5 py-0.5 rounded font-mono">00:00</span>
                    </label>
                    <div class="border-2 border-dashed border-clinic-border rounded-2xl p-5 flex flex-col items-center justify-center space-y-2 cursor-pointer hover:border-clinic-primary/50 transition-colors relative">
                        <input type="file" id="video-file-input" accept="video/mp4,video/quicktime,video/webm" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">
                        <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[22px]">video_call</span>
                        </div>
                        <span id="video-filename" class="text-xs font-bold text-clinic-text">اضغط لاختيار ملف الفيديو</span>
                        <span class="text-[9px] text-clinic-muted font-mono">MP4, MOV, WebM (حد أقصى 50MB و 60 ثانية)</span>
                    </div>
                </div>

                <!-- الفرع المستهدف -->
                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text">الفرع (اختياري)</label>
                    <select id="branch-select" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary">
                        <option value="">جميع الفروع (فيديو عام للعيادة)</option>
                        @foreach ($data['branches'] ?? [] as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- الوصف -->
                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text">الوصف (اختياري)</label>
                    <textarea id="video-description" rows="2" placeholder="وصف موجز لمحتوى الفيديو أو النصيحة الطبية..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none"></textarea>
                </div>

                <!-- تاريخ الانتهاء التلقائي (Read-only DateTime) -->
                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text">تاريخ الانتهاء التلقائي (محسوب تلقائياً)</label>
                    <div class="w-full bg-clinic-bg-subtle/50 border border-clinic-border rounded-xl p-2.5 text-xs text-clinic-muted font-mono flex items-center justify-between">
                        <span>{{ now()->addDays(7)->format('Y-m-d H:i') }} (بعد 7 أيام)</span>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">schedule</span>
                    </div>
                </div>

                <!-- زر النشر -->
                <button type="button" id="upload-video-btn" class="w-full py-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold shadow-xs flex items-center justify-center gap-1.5 transition-colors {{ ($data['recent_count'] ?? 0) >= ($data['max_allowed'] ?? 3) ? 'opacity-50 cursor-not-allowed' : '' }}">
                    <span class="material-symbols-outlined text-[18px]">publish</span>
                    <span>نشر الفيديو للعيادة</span>
                </button>
            </div>

            <!-- 4. الفيديوهات النشطة حالياً -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">الفيديوهات النشطة حالياً</h5>
                    <span class="text-[10px] text-clinic-muted font-mono">{{ count($data['active_videos'] ?? []) }} فيديو</span>
                </div>

                @if(isset($data['active_videos']) && count($data['active_videos']) > 0)
                    <div class="space-y-2">
                        @foreach ($data['active_videos'] as $video)
                            <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 overflow-hidden">
                                    <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">smart_display</span>
                                    </div>
                                    <div class="overflow-hidden">
                                        <h6 class="text-xs font-bold text-clinic-text truncate">{{ $video->description ?: 'فيديو تعريفي للعيادة' }}</h6>
                                        <div class="text-[9px] text-clinic-muted font-mono flex items-center gap-2 mt-0.5">
                                            <span>⏱ {{ $video->duration_seconds }} ثانية</span>
                                            @if($video->branch)
                                                <span>🏢 {{ $video->branch->name }}</span>
                                            @else
                                                <span>🏢 عام</span>
                                            @endif
                                            <span>ينتهي: {{ optional($video->expires_at)->format('m/d') }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if($video->video_url)
                                        <a href="{{ $video->video_url }}" target="_blank" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-text flex items-center justify-center hover:bg-clinic-primary-soft hover:text-clinic-primary">
                                            <span class="material-symbols-outlined text-[16px]">play_circle</span>
                                        </a>
                                    @endif
                                    <button type="button" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center hover:bg-rose-100">
                                        <span class="material-symbols-outlined text-[16px]">delete</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="bg-clinic-card rounded-2xl p-6 border border-clinic-border text-center space-y-1">
                        <span class="material-symbols-outlined text-[28px] text-clinic-muted">videocam_off</span>
                        <p class="text-xs font-bold text-clinic-text">لا توجد فيديوهات نشطة حالياً</p>
                        <p class="text-[10px] text-clinic-muted">يمكنك رفع حتى 3 فيديوهات تثقيفية للعيادة أسبوعياً.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-mobile.layout>
