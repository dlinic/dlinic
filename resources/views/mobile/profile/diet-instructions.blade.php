<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.diet_page_title', ['clinic' => $data['doctor']['clinic_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile')"
            :title="__('mobile.profile.diet_header_title')"
            :subtitle="__('mobile.profile.diet_header_subtitle')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-start">
            @if (!empty($data['instructions']))
                <x-mobile.profile.diet-instructions.doctor-card :doctor="$data['doctor']"/>
            @endif

            <x-mobile.profile.diet-instructions.category-tabs :categories="$data['categories'] ?? []"/>

            <div id="diet-instructions-list" class="space-y-3.5">
                @foreach ($data['instructions'] as $plan)
                    <x-mobile.profile.diet-instructions.instruction-card :plan="$plan"/>
                @endforeach
            </div>
            @if (empty($data['instructions']))
                <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center text-xs text-clinic-muted">{{ __('mobile.profile.no_diet_instructions') }}</div>
            @endif

            @if (!empty($data['instructions']))<x-mobile.profile.diet-instructions.quick-actions-bar/>@endif
        </div>

        @if (!empty($data['instructions']))<x-mobile.profile.diet-instructions.ask-doctor-modal :doctor="$data['doctor']"/>@endif
    </div>

    @push('scripts')
        <script nonce="{{ $cspNonce ?? '' }}">
            (function () {
                const dietLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.profile'));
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
                                counter.textContent = dietLabels.diet_tap_to_check;
                            } else if (completed === total) {
                                counter.textContent = String(dietLabels.diet_all_done || '').replace(':completed', completed).replace(':total', total);
                            } else {
                                counter.textContent = String(dietLabels.diet_progress_count || '').replace(':completed', completed).replace(':total', total);
                            }
                        }
                    }
                };

                function notifyUser(msg, type = 'info') {
                    if (typeof window.showToast === 'function') {
                        window.showToast(msg, type);
                    } else {
                        window.appAlert(msg);
                    }
                }

                // 🌟 3. تفعيل التنبيه والتذكير اليومي
                window.toggleDietReminder = function (btn) {
                    const isActive = btn.classList.contains('bg-clinic-primary');

                    if (isActive) {
                        btn.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary');
                        btn.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border-clinic-border');
                        notifyUser(dietLabels.diet_reminder_off, 'info');
                    } else {
                        btn.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border-clinic-border');
                        btn.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary');
                        notifyUser(dietLabels.diet_reminder_on, 'success');
                    }
                };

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
                        notifyUser(dietLabels.diet_enter_question, 'warning');
                        return;
                    }
                    window.closeAskDoctorModal();
                    notifyUser(dietLabels.diet_question_sent, 'success');
                    if (textEl) textEl.value = '';
                };

                window.downloadPlanPdf = function () {
                    notifyUser(dietLabels.diet_pdf_preparing, 'info');
                };

                window.sharePlanInstructions = function () {
                    if (navigator.share) {
                        navigator.share({
                            title: @js(__('mobile.profile.diet_share_title', ['doctor' => $data['doctor_name'] ?? __('mobile.booking.doctor_mini_hero.default_name')])),
                            text: @js(__('mobile.profile.diet_share_text', ['doctor' => $data['doctor_name'] ?? __('mobile.booking.doctor_mini_hero.default_name')])),
                            url: window.location.href,
                        }).catch(() => {
                        });
                    } else {
                        window.appAlert(dietLabels.diet_link_copied);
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
