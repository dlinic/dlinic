<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>{{ __('mobile.profile.family_page_title', ['clinic' => $data['clinic_name'] ?? __('mobile.profile.clinic_default')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile')"
            :title="__('mobile.profile.family_header_title')"
            :subtitle="__('mobile.profile.family_header_subtitle')"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-start">
            <x-mobile.profile.family-members.summary-card
                :summary="$data['summary'] ?? []"
                :membersCount="count($data['members'] ?? [])"
            />

            @php
                $allMembers = $data['members'] ?? [];
                $adultCount = count(array_filter($allMembers, fn($m) => ($m['category'] ?? '') === 'adult'));
                $childCount = count(array_filter($allMembers, fn($m) => ($m['category'] ?? '') === 'child'));
            @endphp
            <x-mobile.profile.family-members.category-tabs
                :totalCount="count($allMembers)"
                :adultCount="$adultCount"
                :childCount="$childCount"
            />

            <div class="space-y-3" id="family-members-container">
                @foreach ($allMembers as $member)
                    <x-mobile.profile.family-member-card :member="$member"/>
                @endforeach
                @if (empty($allMembers))
                    <div class="rounded-3xl border border-dashed border-clinic-border bg-clinic-card p-6 text-center space-y-2">
                        <span class="material-symbols-outlined text-3xl text-clinic-muted">groups</span>
                        <p class="text-xs font-bold text-clinic-muted">{{ __('mobile.profile.no_family_members') }}</p>
                    </div>
                @endif
            </div>

            <x-mobile.profile.family-members.bottom-action/>
        </div>
    </div>

    <x-slot:modals>
        <x-mobile.profile.family-members.add-member-modal/>
        <x-mobile.profile.family-members.member-actions-modal/>
        <x-mobile.profile.family-members.remove-member-modal/>
    </x-slot:modals>

    @push('scripts')
        <script>
            const profileFamilyLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.profile'));
            const commonLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.common'));
            let selectedRelation = profileFamilyLabels.relation_other;

            function notify(message, type = 'info', title = '') {
                if (typeof window.showToast === 'function') {
                    window.showToast({
                        type: type,
                        title: title || (type === 'success' ? commonLabels.success : (type === 'error' ? commonLabels.warning : commonLabels.info)),
                        message: message,
                        duration: 3500
                    });
                    return;
                }

                let container = document.getElementById('toast-container');
                if (!container) {
                    const mobileShell = document.querySelector('.relative.w-full.sm\\:w-\\[412px\\]') || document.body;
                    container = document.createElement('div');
                    container.id = 'toast-container';
                    container.className = 'absolute top-12 left-3 right-3 z-[110] pointer-events-none flex flex-col gap-2 items-center';
                    mobileShell.appendChild(container);
                }

                const toast = document.createElement('div');
                const borderColor = type === 'success' ? 'border-emerald-500' : (type === 'error' ? 'border-rose-500' : (type === 'warning' ? 'border-amber-500' : 'border-clinic-primary'));
                const iconName = type === 'success' ? 'check_circle' : (type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'info'));
                const iconColor = type === 'success' ? 'bg-emerald-500' : (type === 'error' ? 'bg-rose-500' : (type === 'warning' ? 'bg-amber-500' : 'bg-clinic-primary'));

                toast.className = `w-full max-w-[370px] bg-clinic-card border-2 ${borderColor} rounded-2xl p-3 shadow-2xl flex items-center gap-3 pointer-events-auto transition-all duration-300 z-[110]`;
                toast.innerHTML = `
                    <div class="w-7 h-7 rounded-xl ${iconColor} text-white flex items-center justify-center shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[16px]">${iconName}</span>
                    </div>
                    <div class="flex-1 min-w-0 text-right">
                        ${title ? `<h4 class="text-xs font-black text-clinic-text leading-tight">${title}</h4>` : ''}
                        <p class="text-[11px] text-clinic-muted font-bold mt-0.5 leading-tight">${message}</p>
                    </div>
                `;

                container.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-10px)';
                    setTimeout(() => toast.remove(), 300);
                }, 3500);
            }

            // مساعد ضبط قيمة وتسمية قائمة فصائل الدم
            function setBloodSelectValue(val) {
                const input = document.getElementById('member-input-blood');
                const label = document.getElementById('member-input-blood-label');
                const menu = document.getElementById('member-input-blood-menu');
                const targetVal = val || '';
                if (input) input.value = targetVal;
                if (menu) {
                    const opt = menu.querySelector(`[data-val="${targetVal}"]`);
                    if (opt) {
                        const optText = opt.querySelector('span')?.textContent?.trim() || targetVal;
                        if (label) label.textContent = optText;
                        menu.querySelectorAll('.ui-select-option').forEach(o => {
                            o.classList.remove('bg-clinic-primary-light', 'text-clinic-primary');
                            o.classList.add('text-clinic-text');
                            o.setAttribute('aria-selected', 'false');
                            const chk = o.querySelector('.ui-select-check');
                            if (chk) chk.classList.replace('opacity-100', 'opacity-0');
                        });
                        opt.classList.add('bg-clinic-primary-light', 'text-clinic-primary');
                        opt.classList.remove('text-clinic-text');
                        opt.setAttribute('aria-selected', 'true');
                        const chk = opt.querySelector('.ui-select-check');
                        if (chk) chk.classList.replace('opacity-0', 'opacity-100');
                    } else if (label) {
                        label.textContent = targetVal;
                    }
                } else if (label) {
                    label.textContent = targetVal;
                }
            }

            // إضافة تابع جديد؛ لا تظهر إجراءات تعديل أو حذف قبل توفر مسارات تحفظها فعلياً.
            window.openAddFamilyMemberModal = function () {
                const modal = document.getElementById('add-family-member-modal');
                if (!modal) return;

                const nameInput = document.getElementById('member-input-name');
                const ageInput = document.getElementById('member-input-age');
                const nidInput = document.getElementById('member-input-nid');
                const notesInput = document.getElementById('member-input-notes');
                const titleEl = document.getElementById('add-modal-title');
                const subtitleEl = document.getElementById('add-modal-subtitle');
                const submitBtnText = document.getElementById('add-modal-submit-btn-text');
                const nameError = document.getElementById('member-name-error');

                if (nameError) nameError.classList.add('hidden');
                if (nameInput) nameInput.classList.remove('border-rose-500');

                if (titleEl) titleEl.textContent = profileFamilyLabels.add_family_title;
                if (subtitleEl) subtitleEl.textContent = profileFamilyLabels.register_dependent_subtitle;
                if (submitBtnText) submitBtnText.textContent = profileFamilyLabels.save_and_add_dependent;
                if (nameInput) nameInput.value = '';
                if (ageInput) ageInput.value = '';
                setBloodSelectValue('');
                if (nidInput) nidInput.value = '';
                if (notesInput) notesInput.value = '';
                selectRelation(profileFamilyLabels.relation_other);

                modal.classList.remove('hidden');
            };

            window.closeAddFamilyMemberModal = function () {
                const modal = document.getElementById('add-family-member-modal');
                if (modal) {
                    modal.classList.add('hidden');
                }
                const nameError = document.getElementById('member-name-error');
                if (nameError) nameError.classList.add('hidden');
            };

            let currentMember = null;

            window.openMemberActionsModal = function (member) {
                currentMember = member;
                const modal = document.getElementById('member-actions-modal');
                if (!modal) return;

                const nameEl = document.getElementById('action-modal-name');
                const relEl = document.getElementById('action-modal-relation');
                const metaEl = document.getElementById('action-modal-meta');
                const avatarEl = document.getElementById('action-modal-avatar');

                if (nameEl) nameEl.textContent = member.name || profileFamilyLabels.dependent_name_fallback;
                if (relEl) relEl.textContent = member.relationship || profileFamilyLabels.dependent_fallback;
                if (metaEl) metaEl.textContent = String(profileFamilyLabels.medical_file_prefix || '').replace(':file', member.file_number || '#' + member.id);
                if (avatarEl) avatarEl.src = member.avatar || '{{ asset("images/default-avatar.svg") }}';

                modal.classList.remove('hidden');
            };

            window.closeMemberActionsModal = function () {
                const modal = document.getElementById('member-actions-modal');
                if (modal) modal.classList.add('hidden');
            };

            window.removeCurrentMember = function () {
                window.closeMemberActionsModal();
                const removeModal = document.getElementById('remove-member-modal');
                if (!removeModal || !currentMember) return;

                const targetName = document.getElementById('remove-modal-target-name');
                if (targetName) targetName.textContent = currentMember.name;

                removeModal.classList.remove('hidden');
            };

            window.closeRemoveMemberModal = function () {
                const removeModal = document.getElementById('remove-member-modal');
                if (removeModal) removeModal.classList.add('hidden');
            };

            window.confirmRemoveMember = function () {
                if (!currentMember || !currentMember.id) return;
                const token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                fetch(`/mobile/profile/family-members/${currentMember.id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        ...(token ? {'Authorization': `Bearer ${token}`} : {})
                    }
                }).then(async response => {
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || profileFamilyLabels.unlink_dependent_failed);
                    window.location.reload();
                }).catch(error => notify(error.message || profileFamilyLabels.unlink_dependent_failed, 'error'));
            };

            window.submitNewFamilyMember = function () {
                const nameInput = document.getElementById('member-input-name');
                const ageInput = document.getElementById('member-input-age');
                const bloodInput = document.getElementById('member-input-blood');
                const nidInput = document.getElementById('member-input-nid');
                const notesInput = document.getElementById('member-input-notes');
                const nameError = document.getElementById('member-name-error');
                const submitButton = document.getElementById('add-modal-submit-btn');
                const name = nameInput ? nameInput.value.trim() : '';

                if (!name) {
                    if (nameError) nameError.classList.remove('hidden');
                    if (nameInput) {
                        nameInput.classList.add('border-rose-500');
                        nameInput.focus();
                    }
                    notify(profileFamilyLabels.enter_dependent_full_name, 'error', profileFamilyLabels.input_error_title);
                    return;
                }

                if (nameError) nameError.classList.add('hidden');
                if (nameInput) nameInput.classList.remove('border-rose-500');

                const token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                const payload = {
                    name,
                    relation: selectedRelation,
                    age: ageInput?.value ? Number(ageInput.value) : null,
                    blood_type: bloodInput?.value || null,
                    national_id: nidInput?.value || null,
                    medical_notes: notesInput?.value || null,
                };
                if (submitButton) submitButton.disabled = true;
                fetch('{{ route('mobile.profile.family-members.store') }}', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', ...(token ? {'Authorization': `Bearer ${token}`} : {})},
                    body: JSON.stringify(payload)
                }).then(async response => {
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || profileFamilyLabels.save_dependent_failed);
                    window.location.reload();
                }).catch(error => notify(error.message || profileFamilyLabels.save_dependent_failed, 'error'))
                    .finally(() => { if (submitButton) submitButton.disabled = false; });
            };

            // مساعد تحديد صلة القرابة
            function selectRelation(rel) {
                selectedRelation = rel;
                const relBtns = document.querySelectorAll('.mem-rel-btn');
                relBtns.forEach(btn => {
                    if (btn.getAttribute('data-relation') === rel) {
                        btn.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                        btn.classList.add('bg-clinic-primary', 'text-white', 'shadow-2xs');
                    } else {
                        btn.classList.remove('bg-clinic-primary', 'text-white', 'shadow-2xs');
                        btn.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border');
                    }
                });
            }

            // 🌟 8. تهيئة المستمعين للأحداث
            function initFamilyMembersListeners() {
                // تصفية التبويبات
                const tabButtons = document.querySelectorAll('.family-tab-btn');
                const memberCards = document.querySelectorAll('.family-member-card');

                tabButtons.forEach(btn => {
                    btn.addEventListener('click', function () {
                        const filter = this.getAttribute('data-filter');

                        tabButtons.forEach(b => {
                            b.classList.remove('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-2xs');
                            b.classList.add('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                        });
                        this.classList.remove('bg-clinic-card', 'text-clinic-muted', 'border-clinic-border');
                        this.classList.add('bg-clinic-primary', 'text-white', 'border-clinic-primary', 'shadow-2xs');

                        memberCards.forEach(card => {
                            const category = card.getAttribute('data-category');
                            if (filter === 'all' || category === filter) {
                                card.style.display = 'block';
                                card.classList.add('animate-fadeIn');
                            } else {
                                card.style.display = 'none';
                            }
                        });
                    });
                });

                // اختيار صلة القرابة داخل المودال
                const relBtns = document.querySelectorAll('.mem-rel-btn');
                relBtns.forEach(btn => {
                    btn.addEventListener('click', function () {
                        selectRelation(this.getAttribute('data-relation'));
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initFamilyMembersListeners);
            } else {
                initFamilyMembersListeners();
            }
            document.addEventListener('mobile:navigated', initFamilyMembersListeners);
        </script>
    @endpush
</x-mobile.layout>

