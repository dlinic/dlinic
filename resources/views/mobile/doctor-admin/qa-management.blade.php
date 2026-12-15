<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>{{ __('إدارة بنك الأسئلة والاستشارات الطبية | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('بنك الأسئلة والاستشارات')" :subtitle="__('الرد على استفسارات المرضى وإدارة الأسئلة الشائعة')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Sticky Tab Switcher -->
        <div class="px-4 pt-3 pb-2 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-start">
            <div class="flex items-center gap-1.5 p-1 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60">
                <button type="button" data-on-click="switchQATab('pending')" id="tab-btn-pending" class="qa-tab-btn flex-1 py-2 text-xs font-black rounded-xl bg-clinic-primary text-white shadow-xs transition-all flex items-center justify-center gap-1.5">
                    <span>{{ __('أسئلة بانتظار الإجابة') }}</span>
                    <span id="qa-pending-count" class="w-5 h-5 rounded-full bg-rose-500 text-white font-mono text-[10px] font-extrabold flex items-center justify-center">{{ $data['unanswered_count'] ?? count($data['pending_questions']) }}</span>
                </button>
                <button type="button" data-on-click="switchQATab('published')" id="tab-btn-published" class="qa-tab-btn flex-1 py-2 text-xs font-black rounded-xl text-clinic-muted hover:text-clinic-text transition-all flex items-center justify-center gap-1.5">
                    <span>{{ __('الأسئلة الشائعة المنشورة') }}</span>
                    <span id="qa-published-count" class="text-[10px] font-mono text-clinic-muted font-bold">({{ $data['published_count'] ?? count($data['published_faqs']) }})</span>
                </button>
                <button type="button" data-on-click="switchQATab('categories')" id="tab-btn-categories" class="qa-tab-btn flex-1 py-2 text-xs font-black rounded-xl text-clinic-muted hover:text-clinic-text transition-all flex items-center justify-center gap-1.5">
                    <span>{{ __('التصنيفات') }}</span>
                    <span class="text-[10px] font-mono text-clinic-muted font-bold">({{ count($data['category_list'] ?? []) }})</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Main Scrollable Content Area -->
        <div class="p-4 space-y-4 pb-32 text-start">
            
            <!-- 🌟 SECTION 1: PENDING QUESTIONS (أسئلة بانتظار الإجابة) -->
            <div id="section-pending" class="space-y-4">
                <div class="flex items-center justify-between px-1">
                    <span class="text-[11px] font-bold text-clinic-muted">{{ __('استفسارات واردة من تطبيق المرضى والمراجعين') }}</span>
                    @if (! empty($data['avg_response']))
                        <span class="text-[10px] font-mono font-bold text-amber-600 bg-amber-500/10 px-2 py-0.5 rounded-lg">{{ __('متوسط وقت الرد: :time', ['time' => $data['avg_response']]) }}</span>
                    @endif
                </div>

                @forelse ($data['pending_questions'] as $q)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5 hover:border-clinic-primary/40 transition-all text-start" id="card-{{ $q['id'] }}">
                        <!-- Question Header -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">help</span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="font-extrabold text-xs text-clinic-text">{{ $q['patient_name'] ?? $q['mother_name'] }}</h4>
                                        <span class="text-[8px] font-mono font-bold text-clinic-muted bg-clinic-bg-subtle px-1.5 py-0.5 rounded border border-clinic-border/60">{{ $q['id'] }}</span>
                                    </div>
                                    <p class="text-[9px] text-clinic-muted font-bold mt-0.5">{{ $q['patient_info'] ?? $q['child_info'] }}</p>
                                </div>
                            </div>

                            <span class="text-[9px] font-extrabold px-2.5 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 whitespace-nowrap">
                                {{ $q['category'] }}
                            </span>
                        </div>

                        <!-- Question Text -->
                        <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                            <span class="text-[9px] font-bold text-clinic-muted block">{{ __('نص السؤال الوارد:') }}</span>
                            <p class="text-xs text-clinic-text font-bold leading-relaxed">"{{ $q['question'] }}"</p>
                            @if (!empty($q['details']))<p class="text-[11px] text-clinic-muted leading-relaxed">{{ $q['details'] }}</p>@endif
                            <span class="text-[8px] font-mono text-clinic-muted block pt-1 text-left">{{ $q['time'] }}</span>
                        </div>

                        <!-- Doctor Reply Box -->
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold text-clinic-text block">{{ __('إجابتك الطبية المعتمدة للمريض:') }}</label>
                            <textarea id="reply-{{ $q['id'] }}" rows="4" class="w-full bg-clinic-card border border-clinic-border/80 rounded-2xl p-3 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed text-start resize-none shadow-2xs">{{ $q['suggested_answer'] }}</textarea>
                            @if ($bilingualContentEnabled ?? false)
                                <label for="reply-en-{{ $q['id'] }}" class="text-[10px] font-bold text-clinic-muted flex items-center justify-between pt-1">
                                    <span>{{ __('الإجابة بالإنجليزية') }}</span>
                                    <span class="text-[9px] font-normal">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="reply-en-{{ $q['id'] }}" dir="ltr" rows="3" maxlength="2000" placeholder="English answer (optional)" class="w-full bg-clinic-card border border-clinic-border/80 rounded-2xl p-3 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed resize-none shadow-2xs">{{ $q['suggested_answer_en'] ?? '' }}</textarea>
                            @endif
                        </div>

                        <!-- Publish to FAQ Toggle & Action Button -->
                        <div class="pt-2 border-t border-clinic-border/60 space-y-2.5">
                            <label class="flex items-center justify-between cursor-pointer p-2 rounded-xl bg-clinic-bg-subtle/50 border border-clinic-border/40">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-clinic-primary text-[18px]">public</span>
                                    <div>
                                        <span class="text-[10px] font-bold text-clinic-text block">{{ __('نشر في بنك الأسئلة الشائعة العامة (FAQ)') }}</span>
                                        <span class="text-[8px] text-clinic-muted block">{{ __('يتم إخفاء اسم وبيانات المريض تلقائياً لخصوصية الملف') }}</span>
                                    </div>
                                </div>
                                <input type="checkbox" id="publish-{{ $q['id'] }}" checked class="qa-publish-toggle w-4 h-4 rounded text-clinic-primary accent-clinic-primary cursor-pointer" />
                            </label>

                            <button type="button" data-on-click="submitDoctorAnswer({{ Js::from((string) ($q['id'])) }}, {{ Js::from((string) ($q['patient_name'] ?? $q['mother_name'])) }})" class="w-full py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl flex items-center justify-center gap-1.5 shadow-xs hover:opacity-90 transition-all cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">send</span>
                                <span>{{ __('إرسال الرد واعتماده') }}</span>
                            </button>
                            <div class="flex items-center gap-2">
                                <button type="button" data-on-click="rejectQuestion({{ Js::from((string) ($q['id'])) }})" class="flex-1 py-2 bg-clinic-bg-subtle border border-clinic-border text-amber-600 text-[11px] font-bold rounded-2xl flex items-center justify-center gap-1 hover:border-amber-500/40 transition-all cursor-pointer">
                                    <span class="material-symbols-outlined text-[15px]">block</span>
                                    <span>{{ __('رفض السؤال') }}</span>
                                </button>
                                <button type="button" data-on-click="deleteQuestion({{ Js::from((string) ($q['id'])) }})" class="flex-1 py-2 bg-clinic-bg-subtle border border-clinic-border text-rose-500 text-[11px] font-bold rounded-2xl flex items-center justify-center gap-1 hover:border-rose-500/40 transition-all cursor-pointer">
                                    <span class="material-symbols-outlined text-[15px]">delete</span>
                                    <span>{{ __('حذف') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                        <span class="material-symbols-outlined text-3xl text-emerald-500">task_alt</span>
                        <h4 class="text-xs font-bold text-clinic-text">{{ __('لا توجد استشارات معلقة') }}</h4>
                        <p class="text-[10px] text-clinic-muted">{{ __('تمت مراجعة والرد على كافة استفسارات المرضى بنجاح.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- 🌟 SECTION 2: PUBLISHED FAQS (الأسئلة الشائعة المنشورة) -->
            <div id="section-published" class="hidden space-y-3.5">
                <div class="flex items-center justify-between px-1">
                    <span class="text-[11px] font-bold text-clinic-muted">{{ __('الأسئلة الظاهرة لجميع المراجعين بالتطبيق') }}</span>
                </div>

                <div class="space-y-3">
                    @forelse ($data['published_faqs'] as $faq)
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2.5 hover:border-clinic-primary/40 transition-all text-start" id="faq-card-{{ $faq['raw_id'] ?? $faq['id'] }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <h4 class="font-extrabold text-xs text-clinic-text leading-tight">{{ $faq['question'] }}</h4>
                                </div>
                                @if (!empty($faq['category']))
                                    <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 whitespace-nowrap">
                                        {{ $faq['category'] }}
                                    </span>
                                @else
                                    <span class="text-[8px] font-mono text-clinic-muted bg-clinic-bg-subtle px-1.5 py-0.5 rounded">{{ $faq['id'] }}</span>
                                @endif
                            </div>

                            <p class="text-[11px] text-clinic-muted leading-relaxed bg-clinic-bg-subtle/60 p-2.5 rounded-2xl border border-clinic-border/40" id="faq-answer-{{ $faq['raw_id'] ?? $faq['id'] }}">
                                {{ $faq['answer'] }}
                            </p>

                            <div class="flex items-center justify-between pt-1 border-t border-clinic-border/50 text-[10px]">
                                <div class="flex items-center gap-3 text-clinic-muted font-mono text-[9px]">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]">visibility</span>
                                        <span>{{ $faq['views'] }} {{ __('مشاهدة') }}</span>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px] text-rose-500">favorite</span>
                                        <span>{{ $faq['likes'] }} {{ __('إعجاب') }}</span>
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button" data-on-click="openEditAnswerModal({{ Js::from((string) ($faq['raw_id'] ?? $faq['id'])) }}, @js($faq['question']), @js($faq['answer']), @js($faq['answer_en'] ?? ''))" class="text-[9px] font-bold text-clinic-primary hover:underline cursor-pointer">
                                        {{ __('تعديل') }}
                                    </button>
                                    <span class="text-clinic-muted">•</span>
                                    <button type="button" data-on-click="hideFaq({{ Js::from((string) ($faq['raw_id'] ?? $faq['id'])) }})" class="text-[9px] font-bold text-rose-500 hover:underline cursor-pointer">
                                        {{ __('إخفاء') }}
                                    </button>
                                    <span class="text-clinic-muted">•</span>
                                    <button type="button" data-on-click="deleteQuestion({{ Js::from((string) ($faq['raw_id'] ?? $faq['id'])) }})" class="text-[9px] font-bold text-rose-500 hover:underline cursor-pointer">
                                        {{ __('حذف') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                            <span class="material-symbols-outlined text-3xl text-clinic-muted">quiz</span>
                            <h4 class="text-xs font-bold text-clinic-text">{{ __('لا توجد استشارات منشورة حالياً') }}</h4>
                            <p class="text-[10px] text-clinic-muted">{{ __('يمكنك نشر الإجابات المعتمدة في بنك الأسئلة الشائعة بنقرة واحدة.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 🌟 SECTION 3: CATEGORIES (تصنيفات الأسئلة) -->
            <div id="section-categories" class="hidden space-y-3.5">
                <div class="px-1">
                    <span class="text-[11px] font-bold text-clinic-muted">{{ __('يختار المريض تصنيف سؤاله من التصنيفات الظاهرة، وتُستخدم لفرز الأسئلة الشائعة.') }}</span>
                </div>

                <form id="qa-category-form" data-on-submit="event.preventDefault(); saveQaCategory();" class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2.5">
                    <input type="hidden" id="qa-category-id" value="" />
                    <label for="qa-category-name" class="text-[10px] font-bold text-clinic-text block" id="qa-category-form-title">{{ __('إضافة تصنيف جديد') }}</label>
                    <input id="qa-category-name" type="text" maxlength="100" required placeholder="{{ __('مثال: التغذية') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    @if ($bilingualContentEnabled ?? false)
                        <input id="qa-category-name-en" type="text" dir="ltr" maxlength="100" placeholder="English name (optional)" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    @endif
                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 py-2 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl hover:opacity-90 transition-all cursor-pointer">{{ __('حفظ التصنيف') }}</button>
                        <button type="button" id="qa-category-cancel" data-on-click="resetQaCategoryForm()" class="hidden px-4 py-2 bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold rounded-2xl cursor-pointer">{{ __('إلغاء') }}</button>
                    </div>
                </form>

                <div class="space-y-2">
                    @forelse ($data['category_list'] ?? [] as $category)
                        <div class="bg-clinic-card rounded-2xl px-3.5 py-3 border border-clinic-border shadow-2xs flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full {{ $category['is_active'] ? 'bg-emerald-500' : 'bg-clinic-border' }}"></span>
                                    <h4 class="font-extrabold text-xs text-clinic-text truncate">{{ $category['name'] }}</h4>
                                    @if (! empty($category['name_en']))<span class="text-[10px] text-clinic-muted truncate" dir="ltr">{{ $category['name_en'] }}</span>@endif
                                </div>
                                <span class="text-[9px] text-clinic-muted font-bold">{{ __(':count سؤال', ['count' => $category['questions_count']]) }}@unless ($category['is_active']) • {{ __('مخفي عن المرضى') }}@endunless</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 text-[10px] font-bold">
                                <button type="button" data-on-click="editQaCategory({{ $category['id'] }}, @js($category['name']), @js($category['name_en'] ?? ''))" class="text-clinic-primary hover:underline cursor-pointer">{{ __('تعديل') }}</button>
                                <span class="text-clinic-muted">•</span>
                                <button type="button" data-on-click="toggleQaCategory({{ $category['id'] }}, @js($category['name']), @js($category['name_en'] ?? ''), {{ $category['is_active'] ? 'false' : 'true' }})" class="text-amber-600 hover:underline cursor-pointer">{{ $category['is_active'] ? __('إخفاء') : __('إظهار') }}</button>
                                <span class="text-clinic-muted">•</span>
                                <button type="button" data-on-click="deleteQaCategory({{ $category['id'] }})" class="text-rose-500 hover:underline cursor-pointer">{{ __('حذف') }}</button>
                            </div>
                        </div>
                    @empty
                        <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                            <span class="material-symbols-outlined text-3xl text-clinic-muted">category</span>
                            <h4 class="text-xs font-bold text-clinic-text">{{ __('لا توجد تصنيفات بعد') }}</h4>
                            <p class="text-[10px] text-clinic-muted">{{ __('أضف تصنيفات ليختار منها المريض عند إرسال سؤاله.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- 🔹 Edit Answer Modal (تعديل الإجابة الطبية) -->
        <div id="edit-answer-modal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card rounded-t-3xl border-t border-clinic-border p-4 space-y-3 transform translate-y-full transition-transform duration-300 text-start overflow-hidden shadow-2xl">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <h3 class="font-extrabold text-sm text-clinic-text">{{ __('تعديل الإجابة الطبية') }}</h3>
                    <button type="button" data-on-click="closeEditAnswerModal()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                        <span class="text-[9px] font-bold text-clinic-muted block">{{ __('السؤال الطبي:') }}</span>
                        <p id="edit-faq-question" class="text-xs font-bold text-clinic-text leading-relaxed"></p>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">{{ __('الإجابة والتوصية الطبية المعتمدة *') }}</label>
                        <textarea id="edit-faq-answer" rows="5" placeholder="{{ __('اكتب التعديل على الإجابة هنا...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed resize-none"></textarea>
                        <input type="hidden" id="edit-faq-id" value="" />
                    </div>

                    @if ($bilingualContentEnabled ?? false)
                        <div>
                            <label for="edit-faq-answer-en" class="block text-[10px] font-bold text-clinic-muted mb-1 flex items-center justify-between">
                                <span>{{ __('الإجابة بالإنجليزية') }}</span>
                                <span class="text-[9px] font-normal">{{ __('اختياري — English') }}</span>
                            </label>
                            <textarea id="edit-faq-answer-en" dir="ltr" rows="4" maxlength="2000" placeholder="English answer (optional)" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-start text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed resize-none"></textarea>
                        </div>
                    @endif
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" data-on-click="submitEditAnswer()" class="flex-1 py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl shadow-xs hover:opacity-90 transition-all cursor-pointer">
                        {{ __('حفظ التعديل') }}
                    </button>
                    <button type="button" data-on-click="closeEditAnswerModal()" class="px-4 py-2.5 bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold rounded-2xl cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 Toast Feedback Notification -->
        <div id="toast-notification" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-2xl bg-clinic-card border border-clinic-border shadow-xl text-xs font-extrabold text-clinic-text flex items-center gap-2 transform -translate-y-12 opacity-0 transition-all duration-300 pointer-events-none">
            <span class="material-symbols-outlined text-clinic-primary text-[18px]">check_circle</span>
            <span id="toast-text">{{ __('تمت العملية بنجاح') }}</span>
        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script nonce="{{ $cspNonce ?? '' }}">
        window.switchQATab = function (tab) {
            ['pending', 'published', 'categories'].forEach(function (name) {
                const btn = document.getElementById('tab-btn-' + name);
                const section = document.getElementById('section-' + name);
                if (!btn || !section) return;
                const active = name === tab;
                btn.classList.toggle('bg-clinic-primary', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('shadow-xs', active);
                btn.classList.toggle('text-clinic-muted', !active);
                section.classList.toggle('hidden', !active);
            });
            try { sessionStorage.setItem('qa-tab', tab); } catch (e) {}
        };
        try { const savedTab = sessionStorage.getItem('qa-tab'); if (savedTab) window.switchQATab(savedTab); } catch (e) {}

        window.submitDoctorAnswer = async function (id, patientName) {
            const card = document.getElementById('card-' + id);
            const textarea = document.getElementById('reply-' + id);
            const answer = textarea ? textarea.value.trim() : '';
            const answerEnEl = document.getElementById('reply-en-' + id);
            const answerEn = answerEnEl ? answerEnEl.value.trim() : undefined;
            const publishInput = document.getElementById('publish-' + id) || card?.querySelector('.qa-publish-toggle');
            const publish = publishInput ? publishInput.checked : false;

            if (!answer) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('اكتب الرد قبل الإرسال.')) }}, 'warning');
                return;
            }

            if (card) {
                card.style.opacity = '0.5';
                card.style.pointerEvents = 'none';
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            try {
                const response = await fetch('/mobile/doctor-admin/qa/' + id + '/reply', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({ answer, publish, ...(answerEn !== undefined ? { answer_en: answerEn } : {}) })
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر حفظ الرد.')) }});
                if (window.showToast) window.showToast(result.message, 'success');
                window.location.reload();
            } catch (error) {
                if (card) { card.style.opacity = '1'; card.style.pointerEvents = ''; }
                if (window.showToast) window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر حفظ الرد.')) }}, 'error');
            }
        };

        // 🔹 تعديل إجابة السؤال الطبي الشائع (Edit Answer)
        window.openEditAnswerModal = function (id, question, answer, answerEn) {
            const modal = document.getElementById('edit-answer-modal');
            if (!modal) return;
            const qEl = document.getElementById('edit-faq-question');
            const aEl = document.getElementById('edit-faq-answer');
            const aEnEl = document.getElementById('edit-faq-answer-en');
            const idEl = document.getElementById('edit-faq-id');
            if (qEl) qEl.textContent = question;
            if (aEl) aEl.value = answer;
            if (aEnEl) aEnEl.value = answerEn || '';
            if (idEl) idEl.value = id;

            const modalBody = modal.querySelector('div');
            modal.classList.remove('pointer-events-none', 'opacity-0');
            if (modalBody) modalBody.classList.remove('translate-y-full');
            // No auto-focus: the doctor reads the patient's question first; the keyboard would cover it.
        };

        window.closeEditAnswerModal = function () {
            const modal = document.getElementById('edit-answer-modal');
            if (!modal) return;
            const modalBody = modal.querySelector('div');
            if (modalBody) modalBody.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        };

        window.submitEditAnswer = async function () {
            const id = document.getElementById('edit-faq-id')?.value;
            const answer = document.getElementById('edit-faq-answer')?.value?.trim();
            const answerEnEl = document.getElementById('edit-faq-answer-en');
            const answerEn = answerEnEl ? answerEnEl.value.trim() : undefined;
            if (!answer) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('يرجى كتابة نص الإجابة قبل الحفظ.')) }}, 'warning');
                return;
            }

            const rawId = String(id).replace(/^FAQ-/, '');
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            try {
                const response = await fetch('/mobile/doctor-admin/qa/' + rawId + '/update-answer', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({ answer, ...(answerEn !== undefined ? { answer_en: answerEn } : {}) })
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر تعديل الإجابة.')) }});
                window.closeEditAnswerModal();
                if (window.showToast) window.showToast(result.message, 'success');
                window.location.reload();
            } catch (error) {
                if (window.showToast) window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر تعديل الإجابة.')) }}, 'error');
            }
        };

        // 🔹 إخفاء السؤال وإعادته إلى غير منشور (is_published = 0)
        window.hideFaq = async function (id) {
            const rawId = String(id).replace(/^FAQ-/, '');
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            try {
                const response = await fetch('/mobile/doctor-admin/qa/' + rawId + '/toggle-publish', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({ publish: false })
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر إخفاء السؤال.')) }});
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم إخفاء السؤال ونقله لغير المنشور بنجاح')) }}, 'success');
                window.location.reload();
            } catch (error) {
                if (window.showToast) window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر إخفاء السؤال.')) }}, 'error');
            }
        };
        window.qaRequest = async function (url, method, body, fallbackError) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token || '' },
                body: body ? JSON.stringify(body) : undefined
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.success) throw new Error(result.message || fallbackError);
            return result;
        };

        // Decline a waiting question; the optional reason is shown to the patient.
        window.rejectQuestion = async function (id) {
            const reason = window.prompt({{ \Illuminate\Support\Js::from(__('سبب الرفض (اختياري) — سيظهر للمريض:')) }}, '');
            if (reason === null) return;
            const rawId = String(id).replace(/^(QA|FAQ)-/, '');
            try {
                const result = await window.qaRequest('/mobile/doctor-admin/qa/' + rawId + '/reject', 'POST', { reason }, {{ \Illuminate\Support\Js::from(__('تعذر رفض السؤال.')) }});
                if (window.showToast) window.showToast(result.message, 'success');
                window.location.reload();
            } catch (error) {
                if (window.showToast) window.showToast(error.message, 'error');
            }
        };

        window.deleteQuestion = async function (id) {
            if (!await window.appConfirm({{ \Illuminate\Support\Js::from(__('حذف السؤال نهائياً؟ لن يظهر للمريض بعد ذلك.')) }}, { danger: true })) return;
            const rawId = String(id).replace(/^(QA|FAQ)-/, '');
            try {
                const result = await window.qaRequest('/mobile/doctor-admin/qa/' + rawId, 'DELETE', null, {{ \Illuminate\Support\Js::from(__('تعذر حذف السؤال.')) }});
                if (window.showToast) window.showToast(result.message, 'success');
                window.location.reload();
            } catch (error) {
                if (window.showToast) window.showToast(error.message, 'error');
            }
        };
        window.resetQaCategoryForm = function () {
            document.getElementById('qa-category-id').value = '';
            document.getElementById('qa-category-name').value = '';
            const en = document.getElementById('qa-category-name-en');
            if (en) en.value = '';
            document.getElementById('qa-category-form-title').textContent = {{ \Illuminate\Support\Js::from(__('إضافة تصنيف جديد')) }};
            document.getElementById('qa-category-cancel').classList.add('hidden');
        };

        window.editQaCategory = function (id, name, nameEn) {
            document.getElementById('qa-category-id').value = id;
            document.getElementById('qa-category-name').value = name;
            const en = document.getElementById('qa-category-name-en');
            if (en) en.value = nameEn || '';
            document.getElementById('qa-category-form-title').textContent = {{ \Illuminate\Support\Js::from(__('تعديل التصنيف')) }};
            document.getElementById('qa-category-cancel').classList.remove('hidden');
            document.getElementById('qa-category-name').focus();
        };

        window.sendQaCategory = async function (id, body) {
            const url = '/mobile/doctor-admin/qa-categories' + (id ? '/' + id : '');
            try {
                const result = await window.qaRequest(url, 'POST', body, {{ \Illuminate\Support\Js::from(__('تعذر حفظ التصنيف.')) }});
                if (window.showToast) window.showToast(result.message, 'success');
                window.location.reload();
            } catch (error) {
                if (window.showToast) window.showToast(error.message, 'error');
            }
        };

        window.saveQaCategory = function () {
            const name = document.getElementById('qa-category-name').value.trim();
            if (!name) return;
            const en = document.getElementById('qa-category-name-en');
            const body = { name, ...(en ? { name_en: en.value.trim() } : {}) };
            window.sendQaCategory(document.getElementById('qa-category-id').value, body);
        };

        window.toggleQaCategory = function (id, name, nameEn, active) {
            window.sendQaCategory(id, { name, name_en: nameEn, is_active: active });
        };

        window.deleteQaCategory = async function (id) {
            if (!await window.appConfirm({{ \Illuminate\Support\Js::from(__('حذف التصنيف؟ ستبقى أسئلته بدون تصنيف.')) }}, { danger: true })) return;
            try {
                const result = await window.qaRequest('/mobile/doctor-admin/qa-categories/' + id, 'DELETE', null, {{ \Illuminate\Support\Js::from(__('تعذر حذف التصنيف.')) }});
                if (window.showToast) window.showToast(result.message, 'success');
                window.location.reload();
            } catch (error) {
                if (window.showToast) window.showToast(error.message, 'error');
            }
        };
    </script>
</x-mobile.layout>
