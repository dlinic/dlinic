<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>طلب تكرار الروشتة وصرف الدواء - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile.prescriptions')"
            title="طلب تكرار وصرف الروشتة"
            subtitle="إعادة صرف أدويتك الدورية من صيدلية العيادة"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
            <!-- 1. بطاقة تفاصيل الروشتة النشطة -->
            <x-mobile.profile.refill-request.prescription-card :data="$data"/>

            <!-- 2. تحديد الأدوية المطلوب صرفها -->
            <x-mobile.profile.refill-request.medications-list :medications="$data['medications'] ?? []"/>

            <!-- 3. طريقة الاستلام والتوصيل -->
            <x-mobile.profile.refill-request.delivery-options :options="$data['delivery_options'] ?? []"/>

            <!-- 4. زر إرسال الطلب -->
            <x-mobile.profile.refill-request.bottom-action/>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const toggleAllBtn = document.getElementById('toggle-select-all-btn');
                const medCheckboxes = Array.from(document.querySelectorAll('.med-checkbox'));
                const submitBtn = document.getElementById('btn-submit-refill');

                function updateSelectAllLabel() {
                    if (!toggleAllBtn || medCheckboxes.length === 0) return;
                    const allChecked = medCheckboxes.every(cb => cb.checked);
                    toggleAllBtn.textContent = allChecked ? 'إلغاء التحديد' : 'تحديد الكل';
                }

                if (toggleAllBtn) {
                    toggleAllBtn.addEventListener('click', () => {
                        const allChecked = medCheckboxes.every(cb => cb.checked);
                        medCheckboxes.forEach(cb => {
                            cb.checked = !allChecked;
                            cb.dispatchEvent(new Event('change', {bubbles: true}));
                        });
                        updateSelectAllLabel();
                    });
                }

                medCheckboxes.forEach(cb => {
                    cb.addEventListener('change', updateSelectAllLabel);
                });

                updateSelectAllLabel();

                if (submitBtn) {
                    submitBtn.addEventListener('click', () => {
                        const selectedMeds = medCheckboxes.filter(cb => cb.checked);
                        if (selectedMeds.length === 0) {
                            if (typeof window.showToast === 'function') {
                                window.showToast({
                                    type: 'warning',
                                    title: 'تنبيه',
                                    message: 'يرجى اختيار دواء واحد على الأقل لصرفه'
                                });
                            }
                            return;
                        }

                        // Button loading state
                        const originalContent = submitBtn.innerHTML;
                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
                        submitBtn.innerHTML = `
                        <span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
                        <span>جاري إرسال الطلب...</span>
                    `;

                        setTimeout(() => {
                            if (typeof window.showToast === 'function') {
                                window.showToast({
                                    type: 'success',
                                    title: 'تم استلام طلبك بنجاح',
                                    message: 'سيتم تجهيز الروشتة والتواصل معك من الصيدلية فوراً'
                                });
                            }
                            setTimeout(() => {
                                window.location.href = "{{ route('mobile.profile.prescriptions') }}";
                            }, 1200);
                        }, 600);
                    });
                }
            });
        </script>
    @endpush
</x-mobile.layout>
