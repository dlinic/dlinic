<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إدارة بنك الأسئلة والاستشارات الطبية | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="بنك الأسئلة والاستشارات" subtitle="الرد على استفسارات الأمهات وإدارة الأسئلة الشائعة" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Sticky Tab Switcher -->
        <div class="px-4 pt-3 pb-2 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <div class="flex items-center gap-1.5 p-1 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60">
                <button type="button" onclick="switchQATab('pending')" id="tab-btn-pending" class="qa-tab-btn flex-1 py-2 text-xs font-black rounded-xl bg-clinic-primary text-white shadow-xs transition-all flex items-center justify-center gap-1.5">
                    <span>أسئلة بانتظار الإجابة</span>
                    <span class="w-5 h-5 rounded-full bg-rose-500 text-white font-mono text-[10px] font-extrabold flex items-center justify-center">2</span>
                </button>
                <button type="button" onclick="switchQATab('published')" id="tab-btn-published" class="qa-tab-btn flex-1 py-2 text-xs font-black rounded-xl text-clinic-muted hover:text-clinic-text transition-all flex items-center justify-center gap-1.5">
                    <span>الأسئلة الشائعة المنشورة</span>
                    <span class="text-[10px] font-mono text-clinic-muted font-bold">(14)</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Main Scrollable Content Area -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- 🌟 SECTION 1: PENDING QUESTIONS (أسئلة بانتظار الإجابة) -->
            <div id="section-pending" class="space-y-4">
                <div class="flex items-center justify-between px-1">
                    <span class="text-[11px] font-bold text-clinic-muted">استفسارات واردة من تطبيق الأمهات</span>
                    <span class="text-[10px] font-mono font-bold text-amber-600 bg-amber-500/10 px-2 py-0.5 rounded-lg">متوسط وقت الرد: ساعتان</span>
                </div>

                @foreach ($data['pending_questions'] as $q)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5 hover:border-clinic-primary/40 transition-all text-right" id="card-{{ $q['id'] }}">
                        <!-- Question Header -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">help</span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="font-extrabold text-xs text-clinic-text">{{ $q['mother_name'] }}</h4>
                                        <span class="text-[8px] font-mono font-bold text-clinic-muted bg-clinic-bg-subtle px-1.5 py-0.5 rounded border border-clinic-border/60">{{ $q['id'] }}</span>
                                    </div>
                                    <p class="text-[9px] text-clinic-muted font-bold mt-0.5">{{ $q['child_info'] }}</p>
                                </div>
                            </div>

                            <span class="text-[9px] font-extrabold px-2.5 py-1 rounded-full bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20 whitespace-nowrap">
                                {{ $q['category'] }}
                            </span>
                        </div>

                        <!-- Question Text -->
                        <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                            <span class="text-[9px] font-bold text-clinic-muted block">نص سؤال الأم:</span>
                            <p class="text-xs text-clinic-text font-bold leading-relaxed">"{{ $q['question'] }}"</p>
                            <span class="text-[8px] font-mono text-clinic-muted block pt-1 text-left">{{ $q['time'] }}</span>
                        </div>

                        <!-- Doctor Reply Box -->
                        <div class="space-y-2">
                            <label class="text-[10px] font-bold text-clinic-text block">إجابتك الطبية المعتمدة للأم:</label>
                            <textarea id="reply-{{ $q['id'] }}" rows="3" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed text-right">{{ $q['suggested_answer'] }}</textarea>

                            <!-- Quick Presets -->
                            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1">
                                <button type="button" onclick="insertReplySnippet('{{ $q['id'] }}', 'ممنوع تماماً قبل سن سنة لتجنب التسمم السجقي (Botulism).')" class="text-[9px] font-bold px-2 py-1 rounded-xl bg-clinic-card hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border whitespace-nowrap">
                                    ⛔ ممنوع قبل سن سنة
                                </button>
                                <button type="button" onclick="insertReplySnippet('{{ $q['id'] }}', 'هذا التطور طبيعي وشائع جداً في هذه المرحلة العمرية ولا يدعو للقلق.')" class="text-[9px] font-bold px-2 py-1 rounded-xl bg-clinic-card hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border whitespace-nowrap">
                                    ✅ تطور طبيعي
                                </button>
                                <button type="button" onclick="insertReplySnippet('{{ $q['id'] }}', 'يرجى حجز كشف بالعيادة لمعاينة الحالة سريرياً وسماع الصدر.')" class="text-[9px] font-bold px-2 py-1 rounded-xl bg-clinic-card hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border whitespace-nowrap">
                                    🏥 يرجى الحضور للعيادة
                                </button>
                            </div>
                        </div>

                        <!-- Publish to FAQ Toggle & Action Button -->
                        <div class="pt-2 border-t border-clinic-border/60 space-y-2.5">
                            <label class="flex items-center justify-between cursor-pointer p-2 rounded-xl bg-clinic-bg-subtle/50 border border-clinic-border/40">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-clinic-primary text-[18px]">public</span>
                                    <div>
                                        <span class="text-[10px] font-bold text-clinic-text block">نشر في بنك الأسئلة الشائعة العامة (FAQ)</span>
                                        <span class="text-[8px] text-clinic-muted block">يتم إخفاء اسم وبيانات الطفل تلقائياً لخصوصية المريض</span>
                                    </div>
                                </div>
                                <input type="checkbox" checked class="w-4 h-4 rounded text-clinic-primary accent-clinic-primary cursor-pointer" />
                            </label>

                            <div class="flex items-center gap-2">
                                <button type="button" onclick="submitDoctorAnswer('{{ $q['id'] }}', '{{ $q['mother_name'] }}')" class="flex-1 py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl flex items-center justify-center gap-1.5 shadow-xs hover:opacity-90 transition-all cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">send</span>
                                    <span>إرسال الرد واعتماده</span>
                                </button>
                                <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="py-2.5 px-3 bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-text text-xs font-bold rounded-2xl flex items-center justify-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">chat</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 🌟 SECTION 2: PUBLISHED FAQS (الأسئلة الشائعة المنشورة) -->
            <div id="section-published" class="hidden space-y-3.5">
                <div class="flex items-center justify-between px-1">
                    <span class="text-[11px] font-bold text-clinic-muted">الأسئلة الظاهرة لجميع الأمهات بالتطبيق</span>
                    <button type="button" onclick="openAddFaqModal()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary/20 px-2.5 py-1 rounded-xl flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">add</span>
                        <span>إضافة سؤال شائع</span>
                    </button>
                </div>

                <div class="space-y-3">
                    @foreach ($data['published_faqs'] as $faq)
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2.5 hover:border-clinic-primary/40 transition-all text-right">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <h4 class="font-extrabold text-xs text-clinic-text leading-tight">{{ $faq['question'] }}</h4>
                                </div>
                                <span class="text-[8px] font-mono text-clinic-muted bg-clinic-bg-subtle px-1.5 py-0.5 rounded">{{ $faq['id'] }}</span>
                            </div>

                            <p class="text-[11px] text-clinic-muted leading-relaxed bg-clinic-bg-subtle/60 p-2.5 rounded-2xl border border-clinic-border/40">
                                {{ $faq['answer'] }}
                            </p>

                            <div class="flex items-center justify-between pt-1 border-t border-clinic-border/50 text-[10px]">
                                <div class="flex items-center gap-3 text-clinic-muted font-mono text-[9px]">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]">visibility</span>
                                        <span>{{ $faq['views'] }} مشاهدة</span>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px] text-rose-500">favorite</span>
                                        <span>{{ $faq['likes'] }} إعجاب</span>
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="window.showToast('تم تحديث السؤال في مكتبة المعرفة', 'success')" class="text-[9px] font-bold text-clinic-primary hover:underline">
                                        تعديل
                                    </button>
                                    <span class="text-clinic-muted">•</span>
                                    <button type="button" onclick="window.showToast('تم إخفاء السؤال مؤقتاً من التطبيق', 'info')" class="text-[9px] font-bold text-rose-500 hover:underline">
                                        إخفاء
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        <!-- 🔹 Add FAQ Modal -->
        <div id="add-faq-modal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card rounded-t-3xl border-t border-clinic-border p-4 space-y-3 transform translate-y-full transition-transform duration-300 text-right overflow-hidden shadow-2xl">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <h3 class="font-extrabold text-sm text-clinic-text">إضافة سؤال طبي شائع جديد</h3>
                    <button type="button" onclick="closeAddFaqModal()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">صيغة السؤال الطبي *</label>
                        <input type="text" id="new-faq-q" placeholder="مثال: كيف أتعامل مع القيء المتكرر عند الرضيع؟" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">التصنيف الطبي *</label>
                        <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                            <option>تغذية ورضاعة</option>
                            <option>حساسية وصدر</option>
                            <option>تطعيمات ونمو</option>
                            <option>حديثو الولادة</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">الإجابة والتوصية الطبية المعتمدة *</label>
                        <textarea id="new-faq-a" rows="3" placeholder="اكتب التوجيه الطبي الدقيق هنا..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed"></textarea>
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" onclick="saveNewFaq()" class="flex-1 py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl shadow-xs">
                        نشر السؤال للجميع
                    </button>
                    <button type="button" onclick="closeAddFaqModal()" class="px-4 py-2.5 bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold rounded-2xl">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 Toast Feedback Notification -->
        <div id="toast-notification" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-2xl bg-clinic-card border border-clinic-border shadow-xl text-xs font-extrabold text-clinic-text flex items-center gap-2 transform -translate-y-12 opacity-0 transition-all duration-300 pointer-events-none">
            <span class="material-symbols-outlined text-clinic-primary text-[18px]">check_circle</span>
            <span id="toast-text">تمت العملية بنجاح</span>
        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script>
        function switchQATab(tab) {
            const btnPending = document.getElementById('tab-btn-pending');
            const btnPub = document.getElementById('tab-btn-published');
            const secPending = document.getElementById('section-pending');
            const secPub = document.getElementById('section-published');

            if (tab === 'pending') {
                btnPending.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnPending.classList.remove('text-clinic-muted');
                btnPub.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnPub.classList.add('text-clinic-muted');

                secPending.classList.remove('hidden');
                secPub.classList.add('hidden');
            } else {
                btnPub.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnPub.classList.remove('text-clinic-muted');
                btnPending.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnPending.classList.add('text-clinic-muted');

                secPub.classList.remove('hidden');
                secPending.classList.add('hidden');
            }
        }

        function insertReplySnippet(id, text) {
            const textarea = document.getElementById('reply-' + id);
            textarea.value = text + ' ' + textarea.value;
            textarea.focus();
        }

        function submitDoctorAnswer(id, motherName) {
            const card = document.getElementById('card-' + id);
            card.style.opacity = '0.5';
            card.style.pointerEvents = 'none';

            window.showToast('تم إرسال الرد الطبي المعتمد إلى ' + motherName + ' ونشره في بنك الأسئلة الشائعة بنجاح 💬', 'success');

            setTimeout(() => {
                card.remove();
            }, 800);
        }

        // Add FAQ Modal Logic
        const addModal = document.getElementById('add-faq-modal');
        const addBody = addModal.querySelector('div');

        function openAddFaqModal() {
            addModal.classList.remove('pointer-events-none', 'opacity-0');
            addBody.classList.remove('translate-y-full');
        }

        function closeAddFaqModal() {
            addBody.classList.add('translate-y-full');
            setTimeout(() => {
                addModal.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        }

        function saveNewFaq() {
            const q = document.getElementById('new-faq-q').value.trim();
            const a = document.getElementById('new-faq-a').value.trim();
            if (!q || !a) {
                window.showToast('يرجى كتابة السؤال والإجابة أولاً', 'warning');
                return;
            }
            closeAddFaqModal();
            window.showToast('تمت إضافة السؤال الطبي ونشره بنجاح في بنك المعرفة 📚', 'success');
        }
    </script>
</x-mobile.layout>
