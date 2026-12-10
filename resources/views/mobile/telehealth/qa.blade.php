<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>{{ __('mobile.telehealth.qa.title', ['clinic' => $data['clinic_name'] ?? '']) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="qa-screen-root" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. Standard Header -->
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                :backUrl="request('return_url', route('mobile.telehealth.chat'))" 
                :title="__('mobile.telehealth.qa.header')" 
                :subtitle="__('mobile.telehealth.qa.subtitle')"
                :showMenu="true" 
                :showThemeToggle="false" 
            />
        </div>

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-32 text-start" id="qa-scroll-container">
            
            <!-- 1. شريط إحصائي علوي مع أزرار الإجراء السريع -->
            <x-mobile.telehealth.qa.header-stats 
                :totalFaqs="(int) ($data['stats']['total_answers'] ?? 0)"
                :answeredCount="(int) ($data['stats']['total_answers'] ?? 0)"
                :chatAvailable="$data['chat_available'] ?? true"
            />

            @if ($data['chat_available'] ?? true)
            <!-- كارت الانتقال المباشر للمحادثة الفورية -->
            <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center justify-between gap-3 text-start">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-purple-500/20">
                        <span class="material-symbols-outlined text-[18px]">chat</span>
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-xs font-black text-clinic-text truncate">{{ __('mobile.telehealth.qa.chat_promo_title') }}</h4>
                        <p class="text-[10px] text-clinic-muted truncate">{{ __('mobile.telehealth.qa.chat_promo_desc') }}</p>
                    </div>
                </div>
                <a href="{{ route('mobile.telehealth.chat') }}" class="px-3 py-1.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10.5px] font-black shrink-0 transition-all active:scale-95 shadow-xs flex items-center gap-1 cursor-pointer">
                    <span>{{ __('mobile.telehealth.qa.open_chat_btn') }}</span>
                    <span class="material-symbols-outlined text-[13px] rtl:rotate-0 ltr:rotate-180">arrow_back</span>
                </a>
            </div>
            @endif

            <!-- 2. شريط البحث السريع التفاعلي -->
            <x-mobile.telehealth.qa.qa-search-bar 
                :placeholder="__('mobile.telehealth.qa.search_placeholder')" 
            />

            <!-- 3. فلاتر التبويب السريع التفاعلية -->
            <x-mobile.telehealth.qa.category-pills 
                :categories="$data['categories'] ?? []" 
                :activeCategory="'all'" 
            />

            <!-- 4. قائمة بطاقات الأسئلة والأجوبة -->
            <div class="space-y-3" id="qa-faqs-cards-list">
                @foreach ($data['faqs'] as $faq)
                    <x-mobile.telehealth.qa.faq-accordion-item 
                        :faq="$faq" 
                        :doctorName="$data['doctor_name'] ?? ''"
                        :avatar="$data['avatar'] ?? ''" 
                    />
                @endforeach
            </div>

            @if (empty($data['faqs']))
                <!-- العيادة لم تنشر أي أسئلة بعد -->
                <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2 py-10 shadow-xs">
                    <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-[24px]">quiz</span>
                    </div>
                    <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.telehealth.qa.no_published_title') }}</h4>
                    <p class="text-[10px] text-clinic-muted font-medium max-w-[240px] mx-auto leading-relaxed">
                        {{ __('mobile.telehealth.qa.no_published_desc') }}
                    </p>
                </div>
            @endif

            <!-- حالة عدم وجود نتائج عند الفلترة أو البحث -->
            <div id="qa-empty-state" class="hidden bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2 py-10 shadow-xs">
                <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">search_off</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.telehealth.qa.empty_title') }}</h4>
                <p class="text-[10px] text-clinic-muted font-medium max-w-[240px] mx-auto leading-relaxed">
                    {{ __('mobile.telehealth.qa.empty_desc') }}
                </p>
                <button type="button" 
                        id="btn-ask-from-empty"
                        class="mt-2 px-4 py-2 rounded-xl bg-clinic-primary text-white text-xs font-black shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">contact_support</span>
                    <span>{{ __('mobile.telehealth.qa.ask_now_btn') }}</span>
                </button>
            </div>

        </div>
    </div>

    <!-- 🔹 3. المودالات التفاعلية داخل فريم الهاتف -->
    <x-slot:modals>
        <x-mobile.telehealth.qa.ask-doctor-modal 
            :doctorName="$data['doctor_name'] ?? ''"
            :categories="$data['categories'] ?? []" 
        />
    </x-slot:modals>

    @push('scripts')
    <script data-page-script>
        (function() {
            const QA_I18N = {
                answerCopied: @json(__('mobile.telehealth.qa.answer_copied')),
                answerShared: @json(__('mobile.telehealth.qa.answer_shared')),
                sendError: @json(__('mobile.telehealth.qa.send_error')),
                sendSuccess: @json(__('mobile.telehealth.qa.send_success')),
            };

            // 🌟 1. عناصر الـ DOM
            const searchInput = document.getElementById('qa-search-input');
            const btnClearSearch = document.getElementById('btn-clear-qa-search');
            const categoryPills = document.querySelectorAll('.qa-category-pill');
            const faqCards = document.querySelectorAll('.qa-faq-card');
            const emptyState = document.getElementById('qa-empty-state');

            let currentCategory = 'all';
            let currentSearchTerm = '';

            // 🌟 2. فلترة التصنيفات والبحث المدمج
            function filterFaqs() {
                let matchCount = 0;
                const term = currentSearchTerm.trim().toLowerCase();

                faqCards.forEach(card => {
                    const cardCat = card.getAttribute('data-category-id');
                    const cardText = card.getAttribute('data-search-text') || '';

                    const matchesCategory = (currentCategory === 'all' || cardCat === currentCategory);
                    const matchesSearch = (!term || cardText.includes(term));

                    if (matchesCategory && matchesSearch) {
                        card.classList.remove('hidden');
                        matchCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });

                if (matchCount === 0) {
                    emptyState.classList.remove('hidden');
                } else {
                    emptyState.classList.add('hidden');
                }
            }

            // فلاتر التصنيفات
            categoryPills.forEach(pill => {
                pill.addEventListener('click', function() {
                    categoryPills.forEach(p => {
                        p.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');
                        p.classList.add('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                    });
                    this.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                    this.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-xs');

                    currentCategory = this.getAttribute('data-category-id') || 'all';
                    filterFaqs();
                });
            });

            // البحث اللحظي
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    currentSearchTerm = this.value;
                    if (currentSearchTerm.length > 0) {
                        btnClearSearch?.classList.remove('hidden');
                        btnClearSearch?.classList.add('flex');
                    } else {
                        btnClearSearch?.classList.add('hidden');
                        btnClearSearch?.classList.remove('flex');
                    }
                    filterFaqs();
                });
            }

            if (btnClearSearch) {
                btnClearSearch.addEventListener('click', function() {
                    searchInput.value = '';
                    currentSearchTerm = '';
                    this.classList.add('hidden');
                    this.classList.remove('flex');
                    searchInput.focus();
                    filterFaqs();
                });
            }

            // 🌟 3. تفاعل زر الإعجاب والمشاهدات والمشاركة (مربوط بالباك اند)
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const viewedFaqs = new Set();

            function recordFaqView(faqId) {
                if (!faqId || viewedFaqs.has(faqId)) return;
                viewedFaqs.add(faqId);

                fetch('/mobile/telehealth/qa/faqs/' + faqId + '/view', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    }
                }).catch(() => {});
            }

            // تسجيل المشاهدة عند التفاعل مع البطاقة
            document.querySelectorAll('.qa-faq-card').forEach(card => {
                card.addEventListener('click', function() {
                    const id = this.getAttribute('data-faq-id');
                    if (id) recordFaqView(id);
                });
            });

            document.querySelectorAll('.btn-faq-like').forEach(btn => {
                btn.addEventListener('click', async function(e) {
                    e.stopPropagation();
                    const card = this.closest('.qa-faq-card');
                    const faqId = card?.getAttribute('data-faq-id');
                    if (!faqId) return;

                    const counter = this.querySelector('.like-counter');
                    const icon = this.querySelector('.material-symbols-outlined');
                    const wasLiked = this.classList.contains('is-liked');

                    // Optimistic UI update
                    let current = parseInt(this.getAttribute('data-likes') || '0');
                    if (wasLiked) {
                        current = Math.max(0, current - 1);
                        this.classList.remove('is-liked', 'text-clinic-primary', 'bg-clinic-primary-soft', 'border-clinic-primary/40');
                        this.classList.add('text-clinic-muted', 'bg-clinic-bg-subtle', 'border-clinic-border');
                        icon?.classList.remove('fill');
                    } else {
                        current++;
                        this.classList.add('is-liked', 'text-clinic-primary', 'bg-clinic-primary-soft', 'border-clinic-primary/40');
                        this.classList.remove('text-clinic-muted', 'bg-clinic-bg-subtle', 'border-clinic-border');
                        icon?.classList.add('fill');
                    }
                    this.setAttribute('data-likes', current);
                    if (counter) counter.textContent = current;

                    // Sync with backend API
                    try {
                        const response = await fetch('/mobile/telehealth/qa/faqs/' + faqId + '/like', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            }
                        });
                        const result = await response.json();
                        if (response.ok && result.success && result.data) {
                            const exactLikes = result.data.likes_count;
                            this.setAttribute('data-likes', exactLikes);
                            if (counter) counter.textContent = exactLikes;
                        }
                    } catch (err) {
                        console.error('Like sync failed:', err);
                    }
                });
            });

            // نسخ الإجابة
            document.querySelectorAll('.btn-copy-answer').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const card = this.closest('.qa-faq-card');
                    const text = card.querySelector('p')?.innerText || '';
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(text).then(() => {
                            showToast(QA_I18N.answerCopied);
                        });
                    } else {
                        showToast(QA_I18N.answerShared);
                    }
                });
            });

            // 🌟 4. مودال طرح السؤال على الطبيب
            const modalWrapper = document.getElementById('ask-doctor-modal-wrapper');
            const modalBackdrop = document.getElementById('ask-modal-backdrop');
            const modalSheet = document.getElementById('ask-modal-sheet');
            const btnOpenModalCTA = document.getElementById('btn-open-ask-modal-cta');
            const btnAskFromEmpty = document.getElementById('btn-ask-from-empty');
            const btnCloseModal = document.getElementById('btn-close-ask-modal');
            const btnCancelAsk = document.getElementById('btn-cancel-ask');
            const askForm = document.getElementById('ask-doctor-form');

            function openAskModal() {
                if (!modalWrapper || !modalBackdrop || !modalSheet) return;
                modalWrapper.classList.remove('hidden');
                setTimeout(() => {
                    modalBackdrop.classList.remove('opacity-0');
                    modalBackdrop.classList.add('opacity-100');
                    modalSheet.classList.remove('translate-y-full');
                    modalSheet.classList.add('translate-y-0');
                }, 10);
            }

            function closeAskModal() {
                if (!modalWrapper || !modalBackdrop || !modalSheet) return;
                modalBackdrop.classList.remove('opacity-100');
                modalBackdrop.classList.add('opacity-0');
                modalSheet.classList.remove('translate-y-0');
                modalSheet.classList.add('translate-y-full');
                setTimeout(() => {
                    modalWrapper.classList.add('hidden');
                }, 300);
            }

            btnOpenModalCTA?.addEventListener('click', openAskModal);
            btnAskFromEmpty?.addEventListener('click', openAskModal);
            btnCloseModal?.addEventListener('click', closeAskModal);
            btnCancelAsk?.addEventListener('click', closeAskModal);
            modalBackdrop?.addEventListener('click', closeAskModal);

            if (askForm) {
                askForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(askForm);
                    const authToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                    const clinicId = localStorage.getItem('myclinic_clinic_id') || sessionStorage.getItem('myclinic_clinic_id');
                    const headers = {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        ...(authToken ? {'Authorization': `Bearer ${authToken}`} : {}),
                        ...(clinicId && /^[1-9][0-9]*$/.test(clinicId) ? {'X-Clinic-ID': clinicId} : {}),
                    };
                    fetch('{{ route("mobile.telehealth.qa.store") }}', {
                        method: 'POST',
                        headers,
                        body: formData
                    }).then(async res => {
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            throw new Error(data.message || QA_I18N.sendError);
                        }
                        return data;
                    }).then(data => {
                        closeAskModal();
                        showToast(data.message || QA_I18N.sendSuccess);
                        askForm.reset();
                        // Reload so the new question appears in the list marked as awaiting the doctor.
                        setTimeout(() => window.location.reload(), 1200);
                    }).catch(error => {
                        showToast(error.message || QA_I18N.sendError);
                    });
                });
            }

            // Toast Helper
            function showToast(msg) {
                const toast = document.createElement('div');
                toast.className = 'fixed top-20 left-1/2 -translate-x-1/2 bg-slate-900 text-white border border-clinic-primary/50 px-4 py-2 rounded-2xl shadow-2xl text-xs font-bold z-50 transition-all duration-300 transform opacity-0 -translate-y-2 flex items-center gap-2';
                const icon = document.createElement('span');
                icon.className = 'material-symbols-outlined text-[16px] text-emerald-400';
                icon.textContent = 'check_circle';
                const message = document.createElement('span');
                message.textContent = msg;
                toast.append(icon, message);
                document.body.appendChild(toast);

                setTimeout(() => {
                    toast.classList.remove('opacity-0', '-translate-y-2');
                    toast.classList.add('opacity-100', 'translate-y-0');
                }, 10);

                setTimeout(() => {
                    toast.classList.remove('opacity-100', 'translate-y-0');
                    toast.classList.add('opacity-0', '-translate-y-2');
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            }

        })();
    </script>
    @endpush

</x-mobile.layout>
