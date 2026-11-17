<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>التعليمات والإرشادات الطبية - {{ $data['doctor']['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Mobile Header -->
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile')"
            title="التعليمات والإرشادات الطبية"
            subtitle="خطة الرعاية والتوصيات الغذائية المخصصة"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">
            <!-- 1. بطاقة الطبيب المعالج -->
            @if (!empty($data['instructions']))
                <x-mobile.profile.diet-instructions.doctor-card :doctor="$data['doctor']"/>
            @endif

            <!-- 2. أشرطة التبويب والتصنيفات -->
            <x-mobile.profile.diet-instructions.category-tabs :categories="$data['categories'] ?? []"/>

            <!-- 3. كروت التوجيهات والإرشادات التفاعلية -->
            <div id="diet-instructions-list" class="space-y-3.5">
                @foreach ($data['instructions'] as $plan)
                    <x-mobile.profile.diet-instructions.instruction-card :plan="$plan"/>
                @endforeach
            </div>
            @if (empty($data['instructions']))
                <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center text-xs text-clinic-muted">لا توجد تعليمات رعاية مسجلة من العيادة لهذا الحساب.</div>
            @endif

            <!-- 4. أدوات المشاركة والطباعة -->
            @if (!empty($data['instructions']))<x-mobile.profile.diet-instructions.quick-actions-bar/>@endif
        </div>

        <!-- 🔹 3. مودال استشارة الطبيب السفلي (Bottom Sheet Modal) -->
        @if (!empty($data['instructions']))<x-mobile.profile.diet-instructions.ask-doctor-modal :doctor="$data['doctor']"/>@endif
    </div>

    <!-- 🌟 JavaScript Interactions -->
    @push('scripts')
        <script>
            (function () {
                // 🌟 2. قائمة الالتزام اليومية التفاعلية (Checklist Adherence)
                window.toggleTipItem = function (element) {
                    const box = element.querySelector('.tip-checkbox-box');
                    const svg = element.querySelector('.tip-checkbox-svg');
                    const text = element.querySelector('.tip-text');
                    const card = element.closest('.diet-instruction-item');

                    const isChecked = box.classList.contains('bg-clinic-primary');

                    if (isChecked) {
                        box.classList.remove('bg-clinic-primary', 'border-clinic-primary', 'shadow-xs');
                        box.classList.add('bg-clinic-card', 'border-clinic-border');
                        if (svg) {
                            svg.classList.remove('scale-100');
                            svg.classList.add('scale-0');
                        }
                        text.classList.remove('opacity-60', 'line-through', 'decoration-clinic-muted/40', 'text-clinic-muted');
                        text.classList.add('text-clinic-text');
                    } else {
                        box.classList.remove('bg-clinic-card', 'border-clinic-border');
                        box.classList.add('bg-clinic-primary', 'border-clinic-primary', 'shadow-xs');
                        if (svg) {
                            svg.classList.remove('scale-0');
                            svg.classList.add('scale-100');
                        }
                        text.classList.add('opacity-60', 'line-through', 'decoration-clinic-muted/40', 'text-clinic-muted');
                        text.classList.remove('text-clinic-text');
                    }

                    // تحديث عداد الالتزام في البطاقة
                    if (card) {
                        const total = card.querySelectorAll('.tip-checkbox-item').length;
                        const completed = card.querySelectorAll('.tip-checkbox-box.bg-clinic-primary').length;
                        const counter = card.querySelector('.adherence-counter');
                        if (counter) {
                            if (completed === 0) {
                                counter.textContent = 'انقر لتحديد ما التزمت به اليوم';
                            } else if (completed === total) {
                                counter.textContent = 'أحسنت! أتممت كافة التوصيات (' + completed + '/' + total + ') بنجاح';
                            } else {
                                counter.textContent = 'أتممت ' + completed + ' من ' + total + ' اليوم';
                            }
                        }
                    }
                };

                function notifyUser(msg, type = 'info') {
                    if (typeof window.showToast === 'function') {
                        window.showToast(msg, type);
                    } else {
                        alert(msg);
                    }
                }

                // 🌟 3. تفعيل التنبيه والتذكير اليومي
                window.toggleDietReminder = function (btn) {
                    const isActive = btn.classList.contains('bg-clinic-primary');

                    if (isActive) {
                        btn.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary');
                        btn.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border-clinic-border');
                        notifyUser('تم إلغاء التنبيه اليومي لهذه الخطة.', 'info');
                    } else {
                        btn.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border-clinic-border');
                        btn.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary');
                        notifyUser('تم تفعيل التنبيه اليومي بنجاح! سيتم تذكيرك بمواعيد الخطة يومياً.', 'success');
                    }
                };

                // 🌟 4. فتح وإغلاق مودال استشارة الطبيب
                window.openAskDoctorModal = function () {
                    const askModal = document.getElementById('ask-doctor-modal');
                    if (askModal) askModal.classList.remove('hidden');
                };

                window.closeAskDoctorModal = function () {
                    const askModal = document.getElementById('ask-doctor-modal');
                    if (askModal) askModal.classList.add('hidden');
                };

                window.submitDoctorInquiry = function () {
                    const textEl = document.getElementById('doctor-inquiry-text');
                    const text = textEl ? textEl.value.trim() : '';
                    if (!text) {
                        notifyUser('يرجى كتابة نص استفسارك أولاً', 'warning');
                        return;
                    }
                    window.closeAskDoctorModal();
                    notifyUser('تم إرسال استفسارك بنجاح إلى الطبيب المعالج وسيتم الرد خلال ساعات!', 'success');
                    if (textEl) textEl.value = '';
                };

                // 🌟 5. تحميل ومشاركة الخطة
                window.downloadPlanPdf = function () {
                    notifyUser('جاري تجهيز وتحميل ملف إرشادات الخطة العلاجية والتغذية (PDF)...', 'info');
                };

                window.sharePlanInstructions = function () {
                    if (navigator.share) {
                        navigator.share({
                            title: 'خطة الرعاية والتغذية - {{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}',
                            text: 'إرشادات الخطة العلاجية والغذائية المعتمدة للمريض من عيادة {{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}',
                            url: window.location.href,
                        }).catch(() => {
                        });
                    } else {
                        alert('تم نسخ رابط إرشادات الخطة لمشاركتها مع المرافق أو أفراد العائلة!');
                    }
                };

                function initDietInstructions() {
                    const root = document.getElementById('mobile-main-viewport') || document;
                    const filterButtons = root.querySelectorAll('.diet-filter-btn');
                    const instructionItems = root.querySelectorAll('.diet-instruction-item');

                    if (!filterButtons.length) return;

                    filterButtons.forEach(btn => {
                        btn.onclick = function () {
                            const filter = this.getAttribute('data-filter');

                            filterButtons.forEach(b => {
                                b.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-2xs');
                                b.classList.add('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                            });
                            this.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                            this.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-2xs');

                            instructionItems.forEach(item => {
                                const itemCategory = item.getAttribute('data-category');
                                if (filter === 'all' || itemCategory === filter) {
                                    item.style.display = 'block';
                                    item.classList.add('animate-fadeIn');
                                } else {
                                    item.style.display = 'none';
                                }
                            });
                        };
                    });

                    // اختيار موضوع السؤال
                    const topicBtns = root.querySelectorAll('.inquiry-topic-btn');
                    topicBtns.forEach(btn => {
                        btn.onclick = function () {
                            topicBtns.forEach(b => {
                                b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-2xs');
                                b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                            });
                            this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                            this.classList.add('bg-clinic-primary', 'text-white', 'shadow-2xs');
                        };
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initDietInstructions);
                } else {
                    initDietInstructions();
                }
                document.addEventListener('mobile:navigated', initDietInstructions);
            })();
        </script>
    @endpush
</x-mobile.layout>
