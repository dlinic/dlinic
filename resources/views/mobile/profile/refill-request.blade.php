<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.refill_page_title', ['clinic' => $data['clinic_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile.prescriptions')"
            :title="__('mobile.profile.refill_header_title')"
            :subtitle="__('mobile.profile.refill_header_subtitle')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-start">
            @if (empty($data['medications']))
                <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                    <span class="material-symbols-outlined text-4xl text-clinic-muted">medication</span>
                    <h3 class="text-sm font-black text-clinic-text">{{ __('mobile.profile.refill_unavailable_title') }}</h3>
                    <p class="text-xs text-clinic-muted">{{ $data['message'] ?? __('mobile.profile.refill_unavailable_default') }}</p>
                </div>
            @else
                <form id="refill-request-form" action="{{ route('mobile.profile.refill-request.store') }}" method="POST" class="space-y-4">
                @csrf <input type="hidden" name="clinic_id" value="{{ $data['clinic_id'] ?? '' }}">
                <x-mobile.profile.refill-request.prescription-card :data="$data"/>
                <x-mobile.profile.refill-request.medications-list :medications="$data['medications']"/>
                <x-mobile.profile.refill-request.delivery-options :options="$data['delivery_options'] ?? []"/>
                <label class="block space-y-1 text-xs font-bold text-clinic-text">{{ __('mobile.profile.refill_delivery_address') }}
                    <textarea name="delivery_address" maxlength="1000" class="w-full rounded-xl border border-clinic-border bg-clinic-card p-3 text-xs" placeholder="{{ __('mobile.profile.refill_address_placeholder') }}"></textarea>
                </label>
                <label class="block space-y-1 text-xs font-bold text-clinic-text">{{ __('mobile.profile.refill_clinic_note') }}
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
                const refillLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.profile'));
                const toggleAllBtn = document.getElementById('toggle-select-all-btn');
                const medCheckboxes = Array.from(document.querySelectorAll('.med-checkbox'));
                const submitBtn = document.getElementById('btn-submit-refill');

                function updateSelectAllLabel() {
                    if (!toggleAllBtn || medCheckboxes.length === 0) return;
                    const allChecked = medCheckboxes.every(cb => cb.checked);
                    toggleAllBtn.textContent = allChecked ? refillLabels.refill_deselect_all : refillLabels.refill_select_all;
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
                                    title: @js(__('mobile.common.warning')),
                                    message: refillLabels.refill_choose_med_warning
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
