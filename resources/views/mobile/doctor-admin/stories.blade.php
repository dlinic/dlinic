<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>{{ __('الحالات والفيديوهات القصيرة - WhatsApp Stories') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" id="stories-page-container">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('الحالات والفيديوهات القصيرة')" :subtitle="__('قصص العيادة اليومية التثقيفية (24 ساعة)')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Content -->
        <div class="p-4 space-y-4 pb-28 text-start">

            <!-- 1. شريط سياسة وقواعد الحالات اليومية -->
            <div class="bg-clinic-primary-soft/70 border border-clinic-primary/30 rounded-2xl p-3.5 text-xs text-clinic-text space-y-1.5 shadow-2xs">
                <div class="flex items-center gap-1.5 font-bold text-clinic-primary">
                    <span class="material-symbols-outlined text-[18px]">history_toggle_off</span>
                    <span class="text-xs">{{ __('ضوابط نشر الحالات والقصص اليومية:') }}</span>
                </div>
                <p class="text-[11px] text-clinic-muted leading-relaxed">
                    {{ __('• الحد الأقصى لكل حالة:') }} <strong>{{ __('60 ثانية') }}</strong> {{ __('بحجم لا يتجاوز 50 ميجابايت.') }}<br>
                    • <strong>{{ __('حذف تلقائي بعد انتهاء الصلاحية (24 ساعة من النشر)') }}</strong> {{ __('لضمان محتوى يومي متجدد.') }}<br>
                    {{ __('• يمكنك رفع') }} <strong>{{ __('أكثر من قصة متتالية') }}</strong>{{ __('، وستعرض تلقائياً للمرضى كشريط تشغيل متسلسل مثل الواتساب.') }}<br>
                    {{ __('• تُحتسب مشاهدة فور فتح المريض للستوري حتى ولو لثانية واحدة.') }}
                </p>
            </div>

            <!-- 2. بطاقات إحصائيات الحالات النشطة -->
            <div class="grid grid-cols-3 gap-2.5">
                <!-- عدد القصص النشطة -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border text-center shadow-2xs">
                    <div class="w-8 h-8 mx-auto rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center mb-1">
                        <span class="material-symbols-outlined text-[18px]">amp_stories</span>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold block">{{ __('الحالات النشطة') }}</span>
                    <span class="text-base font-black text-clinic-text font-mono" id="stat-stories-count">{{ $data['stories_count'] ?? 0 }}</span>
                </div>

                <!-- إجمالي المشاهدات -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border text-center shadow-2xs">
                    <div class="w-8 h-8 mx-auto rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center mb-1">
                        <span class="material-symbols-outlined text-[18px]">visibility</span>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold block">{{ __('المشاهدات') }}</span>
                    <span class="text-base font-black text-emerald-600 dark:text-emerald-400 font-mono" id="stat-views-count">{{ $data['total_views'] ?? 0 }}</span>
                </div>

                <!-- إجمالي الإعجابات -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border text-center shadow-2xs">
                    <div class="w-8 h-8 mx-auto rounded-xl bg-rose-500/10 text-rose-500 flex items-center justify-center mb-1">
                        <span class="material-symbols-outlined text-[18px]">favorite</span>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold block">{{ __('الإعجابات') }}</span>
                    <span class="text-base font-black text-rose-600 dark:text-rose-400 font-mono" id="stat-likes-count">{{ $data['total_likes'] ?? 0 }}</span>
                </div>
            </div>

            <!-- 3. شريط المعاينة السريعة لستوريز الواتساب (WhatsApp Header Preview) -->
            @if(!empty($data['stories']) && count($data['stories']) > 0)
            <div class="bg-gradient-to-r from-emerald-950/40 via-slate-900 to-clinic-card rounded-2xl p-3.5 border border-emerald-500/30 shadow-xs flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="relative cursor-pointer" data-on-click="openStoryPlayer(0)">
                        <div class="w-12 h-12 rounded-full p-0.5 bg-gradient-to-tr from-emerald-400 via-teal-500 to-clinic-primary animate-pulse">
                            <div class="w-full h-full rounded-full bg-slate-950 flex items-center justify-center overflow-hidden">
                                <span class="material-symbols-outlined text-emerald-400 text-[24px]">play_arrow</span>
                            </div>
                        </div>
                        <span class="absolute -bottom-1 -left-1 bg-emerald-500 text-white text-[9px] font-black font-mono px-1.5 py-0.2 rounded-full border border-slate-900">
                            {{ count($data['stories']) }}
                        </span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                            <span>{{ __('معاينة شريط الواتساب للمرضى') }}</span>
                            <span class="px-1.5 py-0.5 text-[9px] bg-emerald-500/20 text-emerald-400 rounded-md font-bold">{{ __('مباشر') }}</span>
                        </h4>
                        <p class="text-[10px] text-clinic-muted mt-0.5">{{ __('شاهد كيف تظهر الحالات المتتالية للمرضى مع شريط التقدم') }}</p>
                    </div>
                </div>
                <button type="button" data-on-click="openStoryPlayer(0)" class="px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-xs font-bold transition-all flex items-center gap-1 shadow-sm active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">play_circle</span>
                    <span>{{ __('تشغيل') }}</span>
                </button>
            </div>
            @endif

            <!-- 4. نموذج رفع ونشر ستوري جديدة (Form Inputs) -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-clinic-primary text-[20px]">add_circle</span>
                        <span>{{ __('رفع حالة / ستوري جديدة') }}</span>
                    </h4>
                    <span class="text-[10px] bg-amber-500/15 text-amber-500 px-2 py-0.5 rounded-full font-bold border border-amber-500/20">
                        {{ __('صلاحية 24 ساعة فقط') }}
                    </span>
                </div>

                <!-- اختيار ملف الفيديو -->
                <div class="space-y-2">
                    <label class="text-xs font-bold text-clinic-text flex items-center justify-between">
                        <span>{{ __('فيديو أو صورة الستوري (إجباري - الفيديو أقصى مدة 60 ثانية)') }} <span class="text-rose-500">*</span></span>
                        <span id="story-duration-badge" class="hidden text-[11px] bg-emerald-500/20 text-emerald-400 px-2 py-0.5 rounded-lg font-mono font-bold">00:00</span>
                    </label>

                    <div id="story-dropzone-box" class="border-2 border-dashed border-clinic-border rounded-2xl p-5 flex flex-col items-center justify-center space-y-2 cursor-pointer hover:border-emerald-500/50 transition-colors relative">
                        <input type="file" id="story-file-input" accept="video/mp4,video/quicktime,video/webm,image/jpeg,image/png,image/webp" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[26px]">video_call</span>
                        </div>
                        <span id="story-filename" class="text-xs font-bold text-clinic-text">{{ __('اضغط لاختيار فيديو أو صورة الحالة') }}</span>
                        <span class="text-[11px] text-clinic-muted font-mono">{{ __('فيديو MP4, MOV, WebM (حتى 50MB و 60 ثانية) أو صورة JPG, PNG (حتى 10MB)') }}</span>
                    </div>

                    <!-- Video Preview Player (Hidden until selected) -->
                    <div id="story-preview-wrapper" class="hidden space-y-2 pt-2">
                        <div class="flex items-center justify-between text-xs text-clinic-muted font-bold px-1">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">play_circle</span>
                                <span>{{ __('معاينة قبل النشر:') }}</span>
                            </span>
                            <button type="button" data-on-click="clearSelectedStoryFile()" class="text-rose-500 hover:text-rose-700 text-xs cursor-pointer">
                                {{ __('إلغاء الملف') }}
                            </button>
                        </div>
                        <video id="story-preview-player" class="w-full max-h-56 rounded-2xl bg-black border border-slate-700 shadow-md" controls preload="metadata"></video>
                        <img id="story-preview-image" alt="" class="hidden w-full max-h-56 object-contain rounded-2xl bg-black border border-slate-700 shadow-md">
                    </div>

                    <div id="story-file-error-msg" class="hidden text-xs font-bold text-rose-500 flex items-center gap-1 pt-1">
                        <span class="material-symbols-outlined text-[16px]">error</span>
                        <span id="story-file-error-text">{{ __('الملف غير صالح') }}</span>
                    </div>
                </div>

                <!-- عنوان الستوري -->
                <div class="space-y-1.5">
                    <label for="story-title" class="text-xs font-bold text-clinic-text">{{ __('عنوان الستوري (اختياري)') }}</label>
                    <input type="text" id="story-title" maxlength="255" placeholder="{{ __('مثال: نصيحة سريعة لسلامة أسنان طفلك، تنويه هام...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                @if ($bilingualContentEnabled ?? false)
                    <div class="space-y-1.5">
                        <label for="story-title-en" class="text-xs font-bold text-clinic-text flex items-center justify-between">
                            <span>{{ __('عنوان الستوري بالإنجليزية (اختياري)') }}</span>
                            <span class="text-[9px] font-normal text-clinic-muted">{{ __('اختياري — English') }}</span>
                        </label>
                        <input type="text" id="story-title-en" dir="ltr" maxlength="255" placeholder="English story title" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>
                @endif

                <!-- الفرع المستهدف -->
                <div class="space-y-1.5">
                    <label for="story-branch-select" class="text-xs font-bold text-clinic-text">{{ __('الفرع التابع له (اختياري)') }}</label>
                    <select id="story-branch-select" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        <option value="">{{ __('جميع الفروع (حالة عامة للعيادة)') }}</option>
                        @foreach ($data['branches'] ?? [] as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- تنبيه الحذف بعد 24 ساعة -->
                <div class="bg-amber-500/10 border border-amber-500/20 rounded-xl p-3 flex items-start gap-2 text-amber-500 text-xs font-medium">
                    <span class="material-symbols-outlined text-[18px] shrink-0">schedule</span>
                    <span>{{ __('تنبيه: سيتم نشر هذه الستوري في شريط قصص العيادة وتظل متاحة للمرضى لمدة') }} <strong>{{ __('24 ساعة') }}</strong> {{ __('من الآن، ثم تحذف تلقائياً من النظام ووحدة التخزين.') }}</span>
                </div>

                <!-- زر النشر -->
                <button type="button" id="btn-submit-story" data-on-click="submitStoryUpload()" class="w-full py-3.5 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white rounded-2xl font-black text-xs transition-all shadow-md active:scale-98 flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">publish</span>
                    <span id="btn-submit-story-text">{{ __('نشر الحالة الآن (24 ساعة)') }}</span>
                    <div id="btn-submit-story-spinner" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                </button>
            </div>

            <!-- 5. قائمة الحالات النشطة حالياً -->
            <div class="space-y-3 pt-2">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-emerald-500 text-[20px]">amp_stories</span>
                        <span>{{ __('الحالات المنشورة حالياً (آخر 24 ساعة)') }}</span>
                    </h4>
                    <span class="text-xs font-mono font-bold text-clinic-muted" id="active-stories-badge">
                        {{ count($data['stories'] ?? []) }} {{ __('حالات') }}
                    </span>
                </div>

                <div id="stories-list-container" class="space-y-3">
                    @forelse ($data['stories'] ?? [] as $index => $story)
                        <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3 story-card" id="story-card-{{ $story->id }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <!-- Play Thumbnail -->
                                    <div class="w-14 h-14 rounded-xl bg-slate-900 border border-slate-700 flex items-center justify-center relative overflow-hidden shrink-0 cursor-pointer group" data-on-click="openStoryPlayer({{ $index }})">
                                        @if($story->video_url && $story->media_type === 'image')
                                            <img src="{{ $story->video_url }}" alt="" class="w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform">
                                        @elseif($story->video_url)
                                            <video src="{{ $story->video_url }}" class="w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform" preload="metadata"></video>
                                        @endif
                                        <div class="absolute inset-0 bg-black/40 flex items-center justify-center">
                                            <span class="material-symbols-outlined text-white text-[20px] group-hover:scale-110 transition-transform">play_arrow</span>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h5 class="text-xs font-black text-clinic-text">{{ $story->title ?: __('حالة يومية بدون عنوان') }}</h5>
                                            <span class="text-[10px] bg-slate-800 text-slate-300 font-mono px-1.5 py-0.2 rounded-md">
                                                {{ $story->duration_seconds }}{{ __('ث') }}
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2 text-[11px] text-clinic-muted font-bold">
                                            <span class="flex items-center gap-0.5">
                                                <span class="material-symbols-outlined text-[13px]">location_on</span>
                                                <span>{{ $story->branch?->name ?? __('جميع الفروع') }}</span>
                                            </span>
                                            <span>•</span>
                                            <span class="text-amber-500 flex items-center gap-0.5 font-mono">
                                                <span class="material-symbols-outlined text-[13px]">timer</span>
                                                <span>{{ __('متبقي') }} {{ $story->remaining_hours }}{{ __('س') }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- زر الحذف -->
                                <button type="button" data-on-click="confirmDeleteStory({{ $story->id }}, {{ Js::from((string) ($story->title ?: __('هذه الستوري'))) }})" class="w-8 h-8 rounded-xl bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white flex items-center justify-center transition-colors cursor-pointer shrink-0" title="{{ __('حذف الستوري') }}">
                                    <span class="material-symbols-outlined text-[17px]">delete</span>
                                </button>
                            </div>

                            <!-- تفاصيل المشاهدات والإعجابات وشريط التقدم الزمني -->
                            <div class="bg-clinic-bg-subtle/70 rounded-xl p-2.5 flex items-center justify-between text-[11px] font-bold text-clinic-muted border border-clinic-border/60">
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center gap-1 text-emerald-500">
                                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                                        <span class="font-mono">{{ $story->views_count ?? 0 }}</span>
                                        <span>{{ __('مشاهدة') }}</span>
                                    </span>
                                    <button type="button" data-likers-type="story" data-likers-id="{{ $story->id }}" class="flex items-center gap-1 text-rose-500 underline decoration-dotted underline-offset-2">
                                        <span class="material-symbols-outlined text-[15px]">favorite</span>
                                        <span class="font-mono">{{ $story->likes_count ?? 0 }}</span>
                                        <span>{{ __('إعجاب') }}</span>
                                    </button>
                                </div>
                                <span class="text-[10px] text-clinic-muted font-mono">
                                    {{ __('نُشرت:') }} {{ $story->uploaded_at ? $story->uploaded_at->format('h:i A') : '' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div id="no-stories-box" class="bg-clinic-card rounded-2xl p-8 border border-clinic-border text-center space-y-2">
                            <div class="w-12 h-12 mx-auto rounded-full bg-slate-800 text-slate-400 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[24px]">amp_stories</span>
                            </div>
                            <h5 class="text-xs font-bold text-clinic-text">{{ __('لا توجد حالات منشورة حالياً') }}</h5>
                            <p class="text-[11px] text-clinic-muted">{{ __('قم برفع أول حالة لعيادتك لتظهر فوراً للمرضى في شريط قصص التطبيق كشريط الواتساب.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- 🔹 مودال تأكيد حذف الستوري (Delete Confirmation Modal) -->
        <div id="delete-story-modal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-clinic-card border border-clinic-border rounded-3xl p-5 w-full max-w-sm space-y-4 shadow-2xl text-start">
                <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[28px]">delete_forever</span>
                </div>
                <div class="text-center space-y-1">
                    <h4 class="text-sm font-black text-clinic-text">{{ __('تأكيد حذف الحالة') }}</h4>
                    <p class="text-xs text-clinic-muted" id="delete-story-modal-text">{{ __('هل أنت متأكد من حذف هذه الستوري نهائياً؟ سيتم إزالتها من شريط الواتساب للمرضى وحذف ملف الفيديو فوراً.') }}</p>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" data-on-click="closeDeleteStoryModal()" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-text hover:bg-clinic-bg-subtle transition-colors cursor-pointer">
                        {{ __('تراجع') }}
                    </button>
                    <button type="button" id="confirm-delete-story-btn" data-on-click="executeDeleteStory()" class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black transition-colors shadow-md cursor-pointer flex items-center justify-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">check</span>
                        <span id="confirm-delete-btn-text">{{ __('تأكيد الحذف') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 مشغل ستوريز الواتساب التفاعلي (WhatsApp Story Player Modal) -->
        <div id="story-player-modal" class="hidden fixed inset-0 z-50 bg-black/95 flex flex-col justify-between p-3 select-none">
            <!-- Top Progress Bars -->
            <div class="w-full space-y-2 z-20">
                <div id="story-progress-bars" class="flex items-center gap-1 w-full h-1">
                    <!-- Progress segments dynamically injected -->
                </div>

                <!-- Story Header Info -->
                <div class="flex items-center justify-between text-white px-1 pt-1">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-600 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px] text-emerald-400">local_hospital</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold" id="player-story-title">{{ __('عنوان الحالة') }}</h4>
                            <span class="text-[10px] text-slate-300 font-mono" id="player-story-branch">{{ __('الفرع الرئيسي') }}</span>
                        </div>
                    </div>
                    <button type="button" data-on-click="closeStoryPlayer()" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center text-white cursor-pointer transition-colors">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>
            </div>

            <!-- Video Player Area with Touch Tap Nav (Next/Prev) -->
            <div class="relative flex-1 flex items-center justify-center my-2 overflow-hidden rounded-2xl bg-black">
                <video id="player-active-video" class="w-full max-h-full object-contain rounded-2xl" playsinline preload="auto"></video>
                <img id="player-active-image" alt="" class="hidden w-full max-h-full object-contain rounded-2xl">

                <!-- Left Tap Zone (Previous Story) -->
                <div class="absolute left-0 top-0 w-1/3 h-full z-10 cursor-pointer" data-on-click="prevStoryInPlayer()"></div>
                <!-- Right Tap Zone (Next Story) -->
                <div class="absolute right-0 top-0 w-1/3 h-full z-10 cursor-pointer" data-on-click="nextStoryInPlayer()"></div>
            </div>

            <!-- Bottom Stats Bar -->
            <div class="bg-black/60 backdrop-blur-md rounded-2xl p-2.5 flex items-center justify-between text-white text-xs z-20">
                <div class="flex items-center gap-3">
                    <span class="flex items-center gap-1 text-emerald-400">
                        <span class="material-symbols-outlined text-[16px]">visibility</span>
                        <span id="player-story-views" class="font-mono">0</span>
                    </span>
                    <span class="flex items-center gap-1 text-rose-400">
                        <span class="material-symbols-outlined text-[16px]">favorite</span>
                        <span id="player-story-likes" class="font-mono">0</span>
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <span id="player-story-time" class="text-[10px] text-slate-400 font-mono">{{ __('منذ ساعتين') }}</span>
                </div>
            </div>
        </div>

    </div>

    <!-- 🔹 Client Side Script -->
    <script nonce="{{ $cspNonce ?? '' }}">
        var CLINIC_ID = {{ $data['clinic_id'] ?? 0 }};
        var API_TOKEN = '{{ $data['api_token'] ?? '' }}';
        var detectedDuration = 15;
        var storyToDeleteId = null;

        // Active stories data for WhatsApp Player
        var storiesPlaylist = [
            @foreach($data['stories'] ?? [] as $s)
            {
                id: {{ $s->id }},
                title: '{{ addslashes($s->title ?: __('حالة العيادة اليومية')) }}',
                branch: '{{ addslashes($s->branch?->name ?? __('جميع الفروع')) }}',
                duration: {{ (int) $s->duration_seconds }},
                video_url: '{{ $s->video_url }}',
                media_type: '{{ $s->media_type }}',
                views: {{ (int) $s->views_count }},
                likes: {{ (int) $s->likes_count }},
                remaining_hours: {{ \Illuminate\Support\Js::from(__(':hours س', ['hours' => $s->remaining_hours])) }}
            },
            @endforeach
        ];

        var currentPlayIndex = 0;
        var progressInterval = null;

        // Video selection and client-side duration detection
        var fileInput = document.getElementById('story-file-input');
        var filenameDisplay = document.getElementById('story-filename');
        var durationBadge = document.getElementById('story-duration-badge');
        var previewWrapper = document.getElementById('story-preview-wrapper');
        var previewPlayer = document.getElementById('story-preview-player');
        var previewImage = document.getElementById('story-preview-image');
        var IMAGE_STORY_SECONDS = {{ \Modules\ClinicVideo\Services\StoryService::IMAGE_DURATION_SECONDS }};
        var errorBox = document.getElementById('story-file-error-msg');
        var errorText = document.getElementById('story-file-error-text');

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) {
                clearSelectedStoryFile();
                return;
            }

            // Check size (50MB)
            if (file.size > 50 * 1024 * 1024) {
                showStoryError({{ \Illuminate\Support\Js::from(__('حجم ملف الفيديو يتجاوز 50 ميجابايت.')) }});
                clearSelectedStoryFile();
                return;
            }

            hideStoryError();
            filenameDisplay.textContent = file.name + ' (' + (file.size / (1024 * 1024)).toFixed(1) + 'MB)';

            const objectUrl = URL.createObjectURL(file);

            // A photo story: show the photo; it plays for a fixed time.
            if ((file.type || '').startsWith('image/')) {
                if (file.size > 10 * 1024 * 1024) {
                    showStoryError({{ \Illuminate\Support\Js::from(__('حجم صورة الستوري يجب ألا يتجاوز 10 ميجابايت.')) }});
                    clearSelectedStoryFile();
                    return;
                }
                previewPlayer.pause();
                previewPlayer.removeAttribute('src');
                previewPlayer.classList.add('hidden');
                previewImage.src = objectUrl;
                previewImage.classList.remove('hidden');
                previewWrapper.classList.remove('hidden');
                detectedDuration = IMAGE_STORY_SECONDS;
                durationBadge.textContent = {{ \Illuminate\Support\Js::from(__('المدة: ')) }} + IMAGE_STORY_SECONDS + {{ \Illuminate\Support\Js::from(__(' ثانية')) }};
                durationBadge.classList.remove('hidden');
                return;
            }

            previewImage.classList.add('hidden');
            previewImage.removeAttribute('src');
            previewPlayer.classList.remove('hidden');
            previewPlayer.src = objectUrl;
            previewWrapper.classList.remove('hidden');

            previewPlayer.onloadedmetadata = function() {
                const dur = Math.round(previewPlayer.duration);
                if (dur > 60) {
                    showStoryError({{ \Illuminate\Support\Js::from(__('مدة الستوري (')) }} + dur +{{ \Illuminate\Support\Js::from(__(' ثانية) تتجاوز الحد الأقصى المسموح به (60 ثانية).')) }});
                    clearSelectedStoryFile();
                    return;
                }
                detectedDuration = dur || 15;
                durationBadge.textContent = {{ \Illuminate\Support\Js::from(__('المدة: ')) }} + dur + {{ \Illuminate\Support\Js::from(__(' ثانية')) }};
                durationBadge.classList.remove('hidden');
            };
        });

        function clearSelectedStoryFile() {
            fileInput.value = '';
            filenameDisplay.textContent = {{ \Illuminate\Support\Js::from(__('اضغط لاختيار فيديو أو صورة الحالة')) }};
            previewImage.classList.add('hidden');
            previewImage.removeAttribute('src');
            previewPlayer.classList.remove('hidden');
            durationBadge.classList.add('hidden');
            previewWrapper.classList.add('hidden');
            previewPlayer.pause();
            previewPlayer.removeAttribute('src');
            previewPlayer.load();
            detectedDuration = 15;
        }

        function showStoryError(msg) {
            errorText.textContent = msg;
            errorBox.classList.remove('hidden');
        }

        function hideStoryError() {
            errorBox.classList.add('hidden');
        }

        // Submit Story Upload via API with Web Fallback
        async function submitStoryUpload() {
            const file = fileInput.files[0];
            if (!file) {
                showStoryError({{ \Illuminate\Support\Js::from(__('يرجى اختيار فيديو أو صورة أولاً.')) }});
                return;
            }

            hideStoryError();
            const title = document.getElementById('story-title').value.trim();
            const titleEnEl = document.getElementById('story-title-en');
            const titleEn = titleEnEl ? titleEnEl.value.trim() : undefined;
            const branchId = document.getElementById('story-branch-select').value;

            const btn = document.getElementById('btn-submit-story');
            const btnText = document.getElementById('btn-submit-story-text');
            const spinner = document.getElementById('btn-submit-story-spinner');

            btn.disabled = true;
            btnText.textContent = {{ \Illuminate\Support\Js::from(__('جارٍ رفع ونشر الستوري...')) }};
            spinner.classList.remove('hidden');

            const formData = new FormData();
            formData.append('video', file);
            if (title) formData.append('title', title);
            if (titleEn !== undefined) formData.append('title_en', titleEn);
            if (branchId) formData.append('branch_id', branchId);
            formData.append('duration_seconds', detectedDuration);

            const headers = {
                'X-Clinic-ID': CLINIC_ID,
                'Accept': 'application/json'
            };
            if (API_TOKEN) {
                headers['Authorization'] = 'Bearer ' + API_TOKEN;
            }

            try {
                // Try API route first
                let response = await fetch('/api/v1/doctor/stories', {
                    method: 'POST',
                    headers: headers,
                    body: formData
                });

                if (response.status === 401 || response.status === 404) {
                    // Fallback to web route
                    formData.append('_token', '{{ csrf_token() }}');
                    response = await fetch('{{ route("mobile.doctor-admin.stories.store") }}', {
                        method: 'POST',
                        headers: {
                            'X-Clinic-ID': CLINIC_ID,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });
                }

                const result = await response.json();

                if (response.ok && (result.success || result.data)) {
                    btnText.textContent = {{ \Illuminate\Support\Js::from(__('تم النشر بنجاح!')) }};
                    setTimeout(() => {
                        window.location.reload();
                    }, 800);
                } else {
                    const errorMsg = result.message || (result.errors ? Object.values(result.errors).flat().join(' ') : {{ \Illuminate\Support\Js::from(__('تعذر نشر الستوري')) }});
                    showStoryError(errorMsg);
                    btn.disabled = false;
                    btnText.textContent = {{ \Illuminate\Support\Js::from(__('نشر الحالة الآن (24 ساعة)')) }};
                    spinner.classList.add('hidden');
                }
            } catch (err) {
                showStoryError({{ \Illuminate\Support\Js::from(__('حدث خطأ في الاتصال بالخادم أثناء رفع الفيديو.')) }});
                btn.disabled = false;
                btnText.textContent = {{ \Illuminate\Support\Js::from(__('نشر الحالة الآن (24 ساعة)')) }};
                spinner.classList.add('hidden');
            }
        }

        // Delete Story Modal
        function confirmDeleteStory(id, title) {
            storyToDeleteId = id;
            document.getElementById('delete-story-modal-text').textContent = {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من رغبتك في حذف "')) }} + title + {{ \Illuminate\Support\Js::from(__('"؟ سيتم حذفها نهائياً من العيادة والسيرفر.')) }};
            document.getElementById('delete-story-modal').classList.remove('hidden');
        }

        function closeDeleteStoryModal() {
            storyToDeleteId = null;
            document.getElementById('delete-story-modal').classList.add('hidden');
        }

        async function executeDeleteStory() {
            if (!storyToDeleteId) return;

            const btn = document.getElementById('confirm-delete-story-btn');
            const btnText = document.getElementById('confirm-delete-btn-text');
            btn.disabled = true;
            btnText.textContent = {{ \Illuminate\Support\Js::from(__('جارٍ الحذف...')) }};

            const headers = {
                'X-Clinic-ID': CLINIC_ID,
                'Accept': 'application/json'
            };
            if (API_TOKEN) {
                headers['Authorization'] = 'Bearer ' + API_TOKEN;
            }

            try {
                let response = await fetch('/api/v1/doctor/stories/' + storyToDeleteId, {
                    method: 'DELETE',
                    headers: headers
                });

                if (response.status === 401 || response.status === 404) {
                    response = await fetch('/mobile/doctor-admin/stories/' + storyToDeleteId, {
                        method: 'DELETE',
                        headers: {
                            'X-Clinic-ID': CLINIC_ID,
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                }

                if (response.ok) {
                    const card = document.getElementById('story-card-' + storyToDeleteId);
                    if (card) {
                        card.remove();
                    }
                    closeDeleteStoryModal();
                    // Reload if no cards left to show empty state
                    const remaining = document.querySelectorAll('.story-card');
                    if (remaining.length === 0) {
                        window.location.reload();
                    }
                } else {
                    window.appAlert({{ \Illuminate\Support\Js::from(__('تعذر حذف الستوري، يرجى المحاولة مرة أخرى.')) }});
                }
            } catch (e) {
                window.appAlert({{ \Illuminate\Support\Js::from(__('حدث خطأ في الاتصال بالخادم.')) }});
            } finally {
                btn.disabled = false;
                btnText.textContent = {{ \Illuminate\Support\Js::from(__('تأكيد الحذف')) }};
            }
        }

        // 🔹 WhatsApp Stories Player Implementation
        var playerModal = document.getElementById('story-player-modal');
        var playerVideo = document.getElementById('player-active-video');
        var playerImage = document.getElementById('player-active-image');
        var playerTitle = document.getElementById('player-story-title');
        var playerBranch = document.getElementById('player-story-branch');
        var playerViews = document.getElementById('player-story-views');
        var playerLikes = document.getElementById('player-story-likes');
        var playerTime = document.getElementById('player-story-time');
        var progressBarsBox = document.getElementById('story-progress-bars');

        function openStoryPlayer(index) {
            if (!storiesPlaylist || storiesPlaylist.length === 0) return;
            currentPlayIndex = index || 0;
            playerModal.classList.remove('hidden');
            renderProgressBars();
            loadAndPlayStory(currentPlayIndex);
        }

        function closeStoryPlayer() {
            playerModal.classList.add('hidden');
            playerVideo.pause();
            playerVideo.removeAttribute('src');
            playerImage.removeAttribute('src');
            if (progressInterval) clearInterval(progressInterval);
        }

        function renderProgressBars() {
            progressBarsBox.innerHTML = '';
            storiesPlaylist.forEach((s, idx) => {
                const seg = document.createElement('div');
                seg.className = 'flex-1 h-1 bg-white/30 rounded-full overflow-hidden';
                seg.innerHTML = '<div id="prog-fill-' + idx + '" class="h-full bg-emerald-400 w-0 transition-all duration-100"></div>';
                progressBarsBox.appendChild(seg);
            });
        }

        function loadAndPlayStory(idx) {
            if (idx < 0 || idx >= storiesPlaylist.length) {
                closeStoryPlayer();
                return;
            }

            currentPlayIndex = idx;
            const story = storiesPlaylist[idx];

            playerTitle.textContent = story.title;
            playerBranch.textContent = story.branch;
            playerViews.textContent = story.views;
            playerLikes.textContent = story.likes;
            playerTime.textContent = {{ \Illuminate\Support\Js::from(__('متبقي ')) }} + story.remaining_hours;

            // Reset progress bars
            storiesPlaylist.forEach((_, i) => {
                const fill = document.getElementById('prog-fill-' + i);
                if (fill) {
                    if (i < idx) fill.style.width = '100%';
                    else if (i > idx) fill.style.width = '0%';
                    else fill.style.width = '0%';
                }
            });

            if (progressInterval) clearInterval(progressInterval);

            // A photo story shows for its set time, then moves on.
            if (story.media_type === 'image') {
                playerVideo.pause();
                playerVideo.removeAttribute('src');
                playerVideo.ontimeupdate = null;
                playerVideo.onended = null;
                playerVideo.classList.add('hidden');
                playerImage.src = story.video_url;
                playerImage.classList.remove('hidden');
                const totalMs = Math.max(1, story.duration || IMAGE_STORY_SECONDS) * 1000;
                const startedAt = Date.now();
                progressInterval = setInterval(() => {
                    const pct = Math.min(100, ((Date.now() - startedAt) / totalMs) * 100);
                    const activeFill = document.getElementById('prog-fill-' + currentPlayIndex);
                    if (activeFill) activeFill.style.width = pct + '%';
                    if (pct >= 100) {
                        clearInterval(progressInterval);
                        nextStoryInPlayer();
                    }
                }, 100);
                return;
            }

            playerImage.classList.add('hidden');
            playerImage.removeAttribute('src');
            playerVideo.classList.remove('hidden');
            playerVideo.src = story.video_url;
            playerVideo.currentTime = 0;
            playerVideo.play().catch(() => {});

            playerVideo.ontimeupdate = function() {
                if (playerVideo.duration > 0) {
                    const pct = (playerVideo.currentTime / playerVideo.duration) * 100;
                    const activeFill = document.getElementById('prog-fill-' + currentPlayIndex);
                    if (activeFill) activeFill.style.width = pct + '%';
                }
            };

            playerVideo.onended = function() {
                nextStoryInPlayer();
            };
        }

        function nextStoryInPlayer() {
            if (currentPlayIndex + 1 < storiesPlaylist.length) {
                loadAndPlayStory(currentPlayIndex + 1);
            } else {
                closeStoryPlayer();
            }
        }

        function prevStoryInPlayer() {
            if (currentPlayIndex > 0) {
                loadAndPlayStory(currentPlayIndex - 1);
            } else {
                loadAndPlayStory(0);
            }
        }
    </script>
    <x-mobile.doctor-admin.likers-sheet />
</x-mobile.layout>
