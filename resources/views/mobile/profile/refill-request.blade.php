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
            @if (empty($data['medications']))
                <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">medication</span>
                    <h3 class="text-sm font-black text-clinic-text">إعادة الصرف غير متاحة</h3>
                    <p class="text-xs text-clinic-muted">{{ $data['message'] ?? 'لا توجد روشتة قابلة للتجديد مسجلة.' }}</p>
                </div>
            @else
                <form id="refill-request-form" action="{{ route('mobile.profile.refill-request.store') }}" method="POST" class="space-y-4">
                @csrf <input type="hidden" name="clinic_id" value="{{ $data['clinic_id'] ?? '' }}">
                <x-mobile.profile.refill-request.prescription-card :data="$data"/>
                <x-mobile.profile.refill-request.medications-list :medications="$data['medications']"/>
                <x-mobile.profile.refill-request.delivery-options :options="$data['delivery_options'] ?? []"/>
                <label class="block space-y-1 text-xs font-bold text-clinic-text">عنوان التوصيل إذا اخترت التوصيل
                    <textarea name="delivery_address" maxlength="1000" class="w-full rounded-xl border border-clinic-border bg-clinic-card p-3 text-xs" placeholder="المدينة والشارع ورقم العقار"></textarea>
                </label>
                <label class="block space-y-1 text-xs font-bold text-clinic-text">ملاحظة للعيادة
                    <textarea name="patient_note" maxlength="1000" class="w-full rounded-xl border border-clinic-border bg-clinic-card p-3 text-xs"></textarea>
                </label>
                <x-mobile.profile.refill-request.bottom-action/>
                </form>
            @endif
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

                        document.getElementById('refill-request-form')?.requestSubmit();
                    });
                }
            });
        </script>
    @endpush
</x-mobile.layout>
