<x-mobile.layout :activeTab="'home'" :hideBottomNav="false">
    <x-slot:title>استوري وفيديوهات الطبيب - {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. In-App Header with Back Action -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/home" 
            title="فيديوهات واستوري الطبيب" 
            subtitle="نصائح طبية وإرشادات موثوقة" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <!-- 🔹 2. Scrollable Content Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- 🌟 Grand Doctor Identity Hero Card (Mesh Gradient + Pulse Pattern) -->
            <div class="mesh-gradient rounded-3xl p-5 text-white relative overflow-hidden shadow-lg border border-white/20 space-y-3.5">
                <!-- Subtle ECG background line -->
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

                <div class="relative z-10 flex items-center justify-between gap-3">
                    <!-- Right: Doctor Avatar with Glowing Border -->
                    <div class="relative shrink-0">
                        <div class="w-16 h-16 rounded-2xl overflow-hidden p-1 bg-white/20 backdrop-blur-md border border-white/30 shadow-md">
                            <img src="{{ $data['doctor_avatar'] ?? 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80' }}" 
                                 alt="{{ $data['doctor_name'] }}" 
                                 class="w-full h-full object-cover rounded-xl bg-slate-900" />
                        </div>
                        <div class="absolute -bottom-1 -left-1 w-5 h-5 rounded-full bg-white dark:bg-slate-900 shadow-xs flex items-center justify-center">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                        </div>
                    </div>

                    <!-- Middle: Doctor Bio Meta -->
                    <div class="flex-1 min-w-0 space-y-1 text-right">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[9px] font-bold text-white/95 border border-white/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>محتوى طبي معتمد • استشاري أول</span>
                        </div>
                        <h2 class="text-sm font-black text-white tracking-tight truncate">
                            {{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}
                        </h2>
                        <p class="text-[10px] text-white/80 font-medium leading-tight line-clamp-1">
                            {{ $data['doctor_title'] ?? 'استشاري التخصص والرعاية الطبية' }}
                        </p>
                    </div>
                </div>

                <!-- Doctor Trust Micro Badges inside Hero -->
                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center">
                    @foreach ($data['stats'] as $stat)
                        <div class="bg-white/10 backdrop-blur-xs rounded-xl py-1.5 px-1 border border-white/15">
                            <span class="text-xs font-black text-white font-mono tracking-tight block">
                                {{ $stat['value'] }}
                            </span>
                            <span class="text-[8px] text-white/80 font-bold block truncate mt-0.5">
                                {{ $stat['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 3. Instagram / TikTok Reels Stories Bar (استوري العيادة اليومي) -->
            <div class="space-y-2 pt-1">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-rose-500">play_circle</span>
                        <span>استوري الطبيب اليومي</span>
                    </h3>
                    <span class="text-[9px] font-bold text-clinic-primary bg-clinic-primary-light dark:bg-clinic-primary/15 px-2 py-0.5 rounded-full border border-clinic-primary/20">
                        شاهد الآن ⚡
                    </span>
                </div>

                <!-- Horizontal Reels Scroller -->
                <div class="flex items-center gap-3 overflow-x-auto hide-scrollbar py-1 px-1">
                    @foreach ($data['reels'] as $reel)
                        <button type="button" 
                                onclick="openStoryViewer({{ $reel['id'] }})"
                                class="flex flex-col items-center gap-1.5 shrink-0 group cursor-pointer focus:outline-none"
                                title="{{ $reel['title'] }}">
                            <!-- Outer Gradient Ring -->
                            <div class="w-16 h-16 rounded-full p-[2.5px] bg-gradient-to-tr {{ $reel['color'] }} shadow-sm group-hover:scale-105 transition-transform relative">
                                <div class="w-full h-full rounded-full overflow-hidden border-2 border-clinic-card bg-slate-900 relative">
                                    <img src="{{ $reel['image'] }}" alt="{{ $reel['title'] }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" />
                                    <!-- Inner gradient -->
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                    <!-- Play mini icon -->
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[18px] text-white drop-shadow-md">play_arrow</span>
                                    </div>
                                </div>
                                <!-- Badge Icon -->
                                <div class="absolute -bottom-0.5 -right-0.5 w-5 h-5 rounded-full bg-clinic-card border border-clinic-border shadow-xs flex items-center justify-center text-clinic-primary">
                                    <span class="material-symbols-outlined text-[12px]">{{ $reel['icon'] }}</span>
                                </div>
                            </div>
                            <!-- Story Label -->
                            <span class="text-[10px] font-bold text-clinic-text max-w-[64px] truncate text-center group-hover:text-clinic-primary transition-colors">
                                {{ $reel['title'] }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 4. Category Filter Pills (أقسام وتصنيفات الفيديوهات) -->
            <div class="space-y-2 pt-1">
                <div class="flex items-center gap-2 overflow-x-auto hide-scrollbar py-1">
                    @foreach ($data['categories'] as $cat)
                        <button type="button" 
                                data-filter="{{ $cat['id'] }}"
                                onclick="filterCategory('{{ $cat['id'] }}', this)"
                                class="category-filter-btn px-3 py-1.5 rounded-xl text-[11px] font-bold flex items-center gap-1.5 shrink-0 transition-all cursor-pointer border {{ $cat['id'] === 'all' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:border-clinic-primary/40 hover:text-clinic-text' }}">
                            <span class="material-symbols-outlined text-[14px]">{{ $cat['icon'] }}</span>
                            <span>{{ $cat['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 5. Main Video Feed Cards (قائمة الفيديوهات الإرشادية) -->
            <div class="space-y-4 pt-1" id="videos-container">
                @foreach ($data['stories'] as $story)
                    <div class="video-card bg-clinic-card rounded-3xl border border-clinic-border/80 overflow-hidden shadow-xs hover:shadow-md hover:border-clinic-primary/40 transition-all duration-300 space-y-3"
                         data-category="{{ $story['category_slug'] }}">
                        
                        <!-- Video Thumbnail Container with Gradient Overlay -->
                        <div class="relative h-48 sm:h-52 w-full bg-slate-950 overflow-hidden group cursor-pointer"
                             onclick="openVideoModal({{ $story['id'] }})">
                            <img src="{{ $story['thumbnail'] }}" 
                                 alt="{{ $story['title'] }}" 
                                 class="w-full h-full object-cover opacity-85 group-hover:scale-105 transition-transform duration-500" />
                            
                            <!-- Dark Vignette Overlay -->
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-black/40 pointer-events-none"></div>

                            <!-- Top Badges Row -->
                            <div class="absolute top-3 inset-x-3 flex items-center justify-between z-10">
                                <!-- Category Pill (Right in RTL) -->
                                <span class="px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md text-white text-[10px] font-bold border border-white/20 flex items-center gap-1 shadow-sm">
                                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                    <span>{{ $story['category'] }}</span>
                                </span>

                                <!-- Quality / Highlight Pill (Left in RTL) -->
                                <span class="px-2.5 py-1 rounded-full bg-clinic-primary/80 backdrop-blur-md text-white text-[9px] font-black border border-white/20 shadow-sm">
                                    {{ $story['badge'] ?? 'HD 1080p' }}
                                </span>
                            </div>

                            <!-- Centered Glowing Play Button -->
                            <div class="absolute inset-0 flex items-center justify-center z-10">
                                <div class="w-14 h-14 rounded-full bg-clinic-primary/95 text-white flex items-center justify-center shadow-xl backdrop-blur-md ring-4 ring-white/30 group-hover:scale-110 group-hover:ring-clinic-primary/50 transition-all duration-300">
                                    <span class="material-symbols-outlined text-[30px] pr-0.5">play_arrow</span>
                                </div>
                            </div>

                            <!-- Bottom Duration Pill (Left in RTL) -->
                            <div class="absolute bottom-3 left-3 z-10">
                                <span class="px-2 py-0.5 rounded-lg bg-black/70 backdrop-blur-md text-white text-[10px] font-mono font-bold border border-white/15 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[12px] text-slate-400">schedule</span>
                                    <span>{{ $story['duration'] }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- Video Meta & Details Body -->
                        <div class="p-4 pt-0 space-y-2.5">
                            
                            <!-- Doctor Mini Tag & Timestamp -->
                            <div class="flex items-center justify-between text-[10px] text-clinic-muted font-medium pt-1">
                                <div class="flex items-center gap-1.5">
                                    <img src="{{ $data['doctor_avatar'] }}" alt="{{ $data['doctor_name'] ?? 'الطبيب' }}" class="w-4 h-4 rounded-full object-cover" />
                                    <span class="font-bold text-clinic-text">{{ $data['doctor_name'] }}</span>
                                    <span class="material-symbols-outlined text-[12px] text-clinic-primary fill">verified</span>
                                </div>
                                <span class="font-mono text-slate-400">{{ $story['time_ago'] }}</span>
                            </div>

                            <!-- Video Title -->
                            <h4 class="text-xs font-black text-clinic-text leading-relaxed hover:text-clinic-primary transition-colors cursor-pointer"
                                onclick="openVideoModal({{ $story['id'] }})">
                                {{ $story['title'] }}
                            </h4>

                            <!-- Video Brief Synopsis -->
                            <p class="text-[11px] text-clinic-muted leading-relaxed line-clamp-2">
                                {{ $story['synopsis'] }}
                            </p>

                            <!-- Tags Row -->
                            @if (!empty($story['tags']))
                                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                    @foreach ($story['tags'] as $tag)
                                        <span class="text-[9px] font-bold text-clinic-primary bg-clinic-bg-subtle px-2 py-0.5 rounded-md border border-clinic-border/60">
                                            #{{ $tag }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <!-- Interactions & Actions Footer -->
                            <div class="flex items-center justify-between pt-2.5 border-t border-clinic-border/60 text-[11px]">
                                <!-- Right Stats & Interactions (Views & Likes) -->
                                <div class="flex items-center gap-3.5">
                                    <span class="flex items-center gap-1 text-clinic-muted font-medium" title="عدد المشاهدات">
                                        <span class="material-symbols-outlined text-[17px]">visibility</span>
                                        <span class="font-mono font-bold">{{ $story['views'] }}</span>
                                    </span>

                                    <!-- Interactive Like Button -->
                                    <button type="button" 
                                            onclick="toggleLike(this, {{ $story['id'] }})"
                                            class="like-btn flex items-center gap-1 text-clinic-muted hover:text-rose-500 font-bold transition-all cursor-pointer group/like">
                                        <span class="material-symbols-outlined text-[17px] group-hover/like:scale-125 transition-transform text-slate-400 like-icon">favorite</span>
                                        <span class="font-mono like-count">{{ $story['likes'] }}</span>
                                    </button>
                                </div>

                                <!-- Left Actions (Save & Share as clean standalone icons) -->
                                <div class="flex items-center gap-3">
                                    <!-- Bookmark Icon Button -->
                                    <button type="button" 
                                            onclick="toggleSave(this)"
                                            class="text-clinic-muted hover:text-clinic-primary transition-all active:scale-90 cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-clinic-bg-subtle"
                                            title="حفظ الفيديو">
                                        <span class="material-symbols-outlined text-[19px]">bookmark_border</span>
                                    </button>

                                    <!-- Share Icon Button -->
                                    <button type="button" 
                                            onclick="shareVideo('{{ $story['title'] }}')"
                                            class="text-clinic-muted hover:text-clinic-primary transition-all active:scale-90 cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-clinic-bg-subtle"
                                            title="مشاركة الفيديو">
                                        <span class="material-symbols-outlined text-[19px]">share</span>
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 🌟 6. Fast Consultation & Booking CTA Card -->
            <div class="bg-gradient-to-br from-clinic-primary/10 via-clinic-card to-clinic-bg-subtle rounded-3xl p-5 border border-clinic-primary/25 shadow-sm space-y-3.5">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-clinic-primary text-white flex items-center justify-center shrink-0 shadow-md shadow-clinic-primary/20">
                        <span class="material-symbols-outlined text-[20px]">medical_information</span>
                    </div>
                    <div class="flex-1 min-w-0 space-y-0.5 text-right">
                        <h4 class="text-xs font-black text-clinic-text">هل لديك أعراض أو استفسار طبي؟</h4>
                        <p class="text-[10px] text-clinic-muted leading-relaxed">
                            يمكنك حجز كشف فوري بالعيادة مع {{ $data['doctor_name'] ?? 'الطبيب المعالج' }} أو بدء استشارة طبية مباشرة.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="/mobile/booking" 
                       class="py-2.5 px-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-md shadow-clinic-primary/25 transition-all active:scale-98">
                        <span class="material-symbols-outlined text-[16px]">calendar_month</span>
                        <span>احجز كشفاً الآن</span>
                    </a>

                    <a href="/mobile/doctor-profile" 
                       class="py-2.5 px-3 rounded-xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-xs font-bold flex items-center justify-center gap-1.5 transition-all active:scale-98">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">account_circle</span>
                        <span>بروفايل الطبيب</span>
                    </a>
                </div>
            </div>

        </div>

        <!-- 🌟 7. Interactive Full-Screen Story & Video Player Modal -->
        <div id="story-player-modal" 
             class="fixed inset-0 z-50 bg-black/95 backdrop-blur-md flex flex-col justify-between hidden select-none" 
             dir="rtl">
            
            <!-- Modal Background / Video Mock -->
            <div class="absolute inset-0 z-0 overflow-hidden">
                <img id="modal-video-bg" 
                     src="https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=800&auto=format&fit=crop&q=80" 
                     alt="Video Playing" 
                     class="w-full h-full object-cover opacity-85" />
                <div class="absolute inset-0 bg-gradient-to-b from-black/80 via-transparent to-black/90 pointer-events-none"></div>
            </div>

            <!-- Top Header & Progress Segments -->
            <div class="relative z-20 p-4 space-y-3">
                <!-- Multi-segment Story Progress Bars -->
                <div class="flex items-center gap-1.5 px-1">
                    <div class="flex-1 h-1 bg-white rounded-full overflow-hidden">
                        <div id="modal-progress-fill" class="h-full bg-clinic-primary w-2/3 transition-all duration-300"></div>
                    </div>
                    <div class="flex-1 h-1 bg-white/30 rounded-full"></div>
                    <div class="flex-1 h-1 bg-white/30 rounded-full"></div>
                </div>

                <!-- Top Doctor Bar & Close Action -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5 bg-black/40 backdrop-blur-md py-1 px-3 rounded-full border border-white/20">
                        <img src="{{ $data['doctor_avatar'] }}" alt="{{ $data['doctor_name'] ?? 'الطبيب' }}" class="w-7 h-7 rounded-full object-cover border border-white/40" />
                        <div class="text-right">
                            <span class="text-xs font-bold text-white flex items-center gap-1">
                                {{ $data['doctor_name'] }}
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary fill">verified</span>
                            </span>
                            <span id="modal-story-category" class="text-[9px] text-blue-200 block">نصائح طبية موثوقة</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Sound Toggle -->
                        <button type="button" 
                                onclick="toggleSound(this)"
                                class="w-8 h-8 rounded-full bg-black/40 backdrop-blur-md text-white border border-white/20 flex items-center justify-center cursor-pointer">
                            <span class="material-symbols-outlined text-[17px] sound-icon">volume_up</span>
                        </button>

                        <!-- Close Modal -->
                        <button type="button" 
                                onclick="closeStoryViewer()"
                                class="w-8 h-8 rounded-full bg-black/40 backdrop-blur-md text-white border border-white/20 flex items-center justify-center cursor-pointer hover:bg-white/20 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Center Simulated Play/Pause Tap Target -->
            <div class="relative z-10 flex-1 flex items-center justify-center cursor-pointer" onclick="togglePlayPause()">
                <div id="modal-play-indicator" class="w-16 h-16 rounded-full bg-black/40 backdrop-blur-md border border-white/30 text-white flex items-center justify-center opacity-0 transition-opacity duration-300">
                    <span class="material-symbols-outlined text-[36px] indicator-icon">play_arrow</span>
                </div>
            </div>

            <!-- Bottom Content & Floating Interactions -->
            <div class="relative z-20 p-4 pb-8 flex items-end justify-between gap-3">
                <!-- Caption & Booking CTA -->
                <div class="flex-1 max-w-[78%] text-right space-y-2.5">
                    <h3 id="modal-video-title" class="text-sm font-black text-white leading-relaxed drop-shadow-md">
                        أهم 5 علامات لسلامة نمو الطفل ومتابعة منحنيات الوزن والطول
                    </h3>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md bg-white/20 backdrop-blur-md text-[10px] text-blue-100">#صحة_الطفل</span>
                        <span class="px-2 py-0.5 rounded-md bg-white/20 backdrop-blur-md text-[10px] text-blue-100">#منحنيات_النمو</span>
                    </div>
                    <a href="/mobile/booking" 
                       class="w-full py-2.5 px-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-lg shadow-clinic-primary/40 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                        <span>احجز كشفاً مع الدكتور</span>
                    </a>
                </div>

                <!-- Right Vertical Interactions Bar -->
                <div class="flex flex-col items-center gap-3.5 text-center shrink-0">
                    <button type="button" onclick="toggleModalLike(this)" class="flex flex-col items-center gap-0.5 cursor-pointer">
                        <div class="w-10 h-10 rounded-full bg-black/40 backdrop-blur-md border border-white/25 flex items-center justify-center text-white modal-like-btn">
                            <span class="material-symbols-outlined text-[22px] modal-like-icon">favorite</span>
                        </div>
                        <span class="text-[9px] font-mono font-bold text-white/90 modal-like-count">1.2K</span>
                    </button>

                    <a href="/mobile/telehealth/chat" class="flex flex-col items-center gap-0.5 cursor-pointer">
                        <div class="w-10 h-10 rounded-full bg-black/40 backdrop-blur-md border border-white/25 flex items-center justify-center text-white">
                            <span class="material-symbols-outlined text-[20px]">chat_bubble</span>
                        </div>
                        <span class="text-[9px] font-mono font-bold text-white/90">استفسار</span>
                    </a>

                    <button type="button" onclick="shareVideo('فيديو {{ $data['doctor_name'] ?? 'العيادة' }}')" class="flex flex-col items-center gap-0.5 cursor-pointer">
                        <div class="w-10 h-10 rounded-full bg-black/40 backdrop-blur-md border border-white/25 flex items-center justify-center text-white">
                            <span class="material-symbols-outlined text-[20px]">share</span>
                        </div>
                        <span class="text-[9px] text-white/90">مشاركة</span>
                    </button>
                </div>
            </div>

        </div>

        <!-- 🌟 8. Toast Feedback Popup -->
        <div id="clinic-toast" 
             class="fixed top-6 left-1/2 -translate-x-1/2 bg-slate-900/95 text-white px-4 py-2.5 rounded-2xl shadow-2xl border border-white/20 text-xs font-bold flex items-center gap-2 transition-all duration-300 pointer-events-none opacity-0 -translate-y-4 z-50">
            <span class="material-symbols-outlined text-emerald-400 text-[18px]">check_circle</span>
            <span id="toast-message">تمت العملية بنجاح!</span>
        </div>

    </div>

    <!-- 🔹 Client-Side Interactive Scripts -->
    <script>
        // Story Viewer Modal Data
        var storiesData = @json($data['stories']);
        var reelsData = @json($data['reels']);

        window.filterCategory = function (catId, btn) {
            // Update active pill styling
            document.querySelectorAll('.category-filter-btn').forEach(b => {
                b.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');
                b.classList.add('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
            });

            if (btn) {
                btn.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');
                btn.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
            }

            // Filter video cards
            const cards = document.querySelectorAll('.video-card');
            cards.forEach(card => {
                if (catId === 'all' || card.getAttribute('data-category') === catId) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        };

        window.toggleLike = function (btn, id) {
            const icon = btn.querySelector('.like-icon');
            const countSpan = btn.querySelector('.like-count');
            const isLiked = icon.classList.contains('fill');

            if (isLiked) {
                icon.classList.remove('fill', 'text-rose-500');
                icon.classList.add('text-slate-400');
                icon.textContent = 'favorite';
                if (window.showToast) window.showToast('تم إلغاء الإعجاب', 'info');
            } else {
                icon.classList.add('fill', 'text-rose-500');
                icon.classList.remove('text-slate-400');
                icon.textContent = 'favorite';
                btn.classList.add('scale-110');
                setTimeout(() => btn.classList.remove('scale-110'), 200);
                if (window.showToast) window.showToast('شكراً لتفاعلك! ❤️', 'success');
            }
        };

        window.toggleSave = function (btn) {
            const icon = btn.querySelector('.material-symbols-outlined');
            if (icon.textContent === 'bookmark_border') {
                icon.textContent = 'bookmark';
                icon.classList.add('fill', 'text-clinic-primary');
                if (window.showToast) window.showToast('تم حفظ الفيديو في قائمتك 📌', 'success');
            } else {
                icon.textContent = 'bookmark_border';
                icon.classList.remove('fill', 'text-clinic-primary');
                if (window.showToast) window.showToast('تم إزالة الفيديو من المحفوظات', 'info');
            }
        };

        window.shareVideo = function (title) {
            if (navigator.share) {
                navigator.share({
                    title: title,
                    text: 'شاهد هذا المحتوى الطبي الهام من عيادة {{ $data['doctor_name'] ?? 'طبيب العيادة' }}',
                    url: window.location.href,
                }).catch(() => {});
            } else {
                navigator.clipboard.writeText(window.location.href);
                if (window.showToast) window.showToast('تم نسخ رابط الفيديو إلى الحافظة! 📋', 'success');
            }
        };

        window.openVideoModal = function (id) {
            const story = (storiesData || []).find(s => s.id === id);
            if (!story) return;

            document.getElementById('modal-video-bg').src = story.thumbnail;
            document.getElementById('modal-video-title').textContent = story.title;
            document.getElementById('modal-story-category').textContent = story.category;
            document.getElementById('story-player-modal').classList.remove('hidden');
        };

        window.openStoryViewer = function (reelId) {
            const reel = (reelsData || []).find(r => r.id === reelId);
            if (!reel) return;

            document.getElementById('modal-video-bg').src = reel.image;
            document.getElementById('modal-video-title').textContent = reel.title + ' - نصيحة طبية مباشرة من العيادة';
            document.getElementById('modal-story-category').textContent = reel.category;
            document.getElementById('story-player-modal').classList.remove('hidden');
        };

        window.closeStoryViewer = function () {
            const modal = document.getElementById('story-player-modal');
            if (modal) modal.classList.add('hidden');
        };

        var isPlayingStories = true;
        window.togglePlayPause = function () {
            isPlayingStories = !isPlayingStories;
            const indicator = document.getElementById('modal-play-indicator');
            if (!indicator) return;
            const icon = indicator.querySelector('.indicator-icon');
            if (icon) icon.textContent = isPlayingStories ? 'play_arrow' : 'pause';
            indicator.classList.remove('opacity-0');
            setTimeout(() => indicator.classList.add('opacity-0'), 500);
        };

        window.toggleSound = function (btn) {
            const icon = btn.querySelector('.sound-icon');
            if (icon.textContent === 'volume_up') {
                icon.textContent = 'volume_off';
                if (window.showToast) window.showToast('تم كتم الصوت 🔇', 'info');
            } else {
                icon.textContent = 'volume_up';
                if (window.showToast) window.showToast('تم تشغيل الصوت 🔊', 'info');
            }
        };

        window.toggleModalLike = function (btn) {
            const icon = btn.querySelector('.modal-like-icon');
            if (icon.classList.contains('text-rose-500')) {
                icon.classList.remove('text-rose-500', 'fill');
            } else {
                icon.classList.add('text-rose-500', 'fill');
                if (window.showToast) window.showToast('تم الإعجاب بالاستوري! ❤️', 'success');
            }
        };
    </script>
</x-mobile.layout>
