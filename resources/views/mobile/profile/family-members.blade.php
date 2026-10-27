<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>ملفات أفراد العائلة والأبناء - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header
            :showBack="true"
            :backUrl="route('mobile.profile')"
            title="ملفات أفراد العائلة"
            subtitle="إدارة وحجز ملفات التابعين والأبناء"
            :showMenu="true"
            :showThemeToggle="false"
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">
            <!-- 1. بطاقة ملخص الرعاية العائلية والإحصائيات -->
            <x-mobile.profile.family-members.summary-card
                :summary="$data['summary'] ?? []"
                :membersCount="count($data['members'] ?? [])"
            />

            <!-- 2. أزرار تصفية التابعين (الكل / البالغين / الأبناء) -->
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

            <!-- 3. قائمة بطاقات أفراد العائلة -->
            <div class="space-y-3" id="family-members-container">
                @foreach ($allMembers as $member)
                    <x-mobile.profile.family-member-card :member="$member"/>
                @endforeach
            </div>

            <!-- 4. زر الإضافة السريع بالأسفل -->
            <x-mobile.profile.family-members.bottom-action/>
        </div>
    </div>

    <!-- 🔹 3. نوافذ المودال الخاصة بالشاشة (Page Modals Slot) -->
    <x-slot:modals>
        <!-- مودال إضافة فرد جديد للعائلة / تعديل بيانات التابع -->
        <x-mobile.profile.family-members.add-member-modal/>

        <!-- مودال معاينة الروشتة للتابع فقط -->
        <x-mobile.profile.family-members.prescription-modal/>

        <!-- مودال خيارات وإدارة التابع (3 نقط) -->
        <x-mobile.profile.family-members.member-actions-modal/>

        <!-- مودال تفاصيل موعد كشف التابع -->
        <x-mobile.profile.family-members.appointment-details-modal/>

        <!-- مودال تأكيد إلغاء ربط التابع (بدون أي native confirm/alert) -->
        <x-mobile.profile.family-members.remove-member-modal/>
    </x-slot:modals>

    <!-- 🌟 JavaScript Interactions (معرفة مباشرة وفورية على window) -->
    @push('scripts')
        <script>
            // 🌟 المتغيرات وحفظ الحالة العامة
            let currentActiveMember = null;
            let editingMember = null;
            let selectedRelation = 'الزوجة';

            // 🌟 إشعار مخصص داخل التطبيق (In-App Toast Helper - ZERO native alert)
            function notify(message, type = 'info', title = '') {
                if (typeof window.showToast === 'function') {
                    window.showToast({
                        type: type,
                        title: title || (type === 'success' ? 'تم بنجاح' : (type === 'error' ? 'تنبيه' : 'معلومة')),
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
                const targetVal = val || 'A+';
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

            // 🌟 1. فتح وإغلاق مودال إضافة / تعديل فرد
            window.openAddFamilyMemberModal = function (memberToEdit = null) {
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

                if (memberToEdit) {
                    editingMember = memberToEdit;
                    if (titleEl) titleEl.textContent = 'تعديل بيانات التابع: ' + memberToEdit.name;
                    if (subtitleEl) subtitleEl.textContent = 'تحديث الملف الطبي ومعلومات التابع';
                    if (submitBtnText) submitBtnText.textContent = 'حفظ التعديلات';

                    if (nameInput) nameInput.value = memberToEdit.name || '';
                    if (ageInput) ageInput.value = (memberToEdit.age || '').replace(/\D/g, '') || '';
                    setBloodSelectValue(memberToEdit.blood_type || 'A+');
                    if (nidInput) nidInput.value = memberToEdit.national_id || '';
                    if (notesInput) notesInput.value = memberToEdit.notes || memberToEdit.allergies || '';

                    if (memberToEdit.relationship) {
                        selectRelation(memberToEdit.relationship);
                    }
                } else {
                    editingMember = null;
                    if (titleEl) titleEl.textContent = 'إضافة فرد جديد للملف العائلي';
                    if (subtitleEl) subtitleEl.textContent = 'تسجيل تابع جديد لمتابعة الحجوزات والسجل الصحي';
                    if (submitBtnText) submitBtnText.textContent = 'حفظ وإضافة التابع';

                    if (nameInput) nameInput.value = '';
                    if (ageInput) ageInput.value = '';
                    setBloodSelectValue('A+');
                    if (nidInput) nidInput.value = '';
                    if (notesInput) notesInput.value = '';
                    selectRelation('الزوجة');
                }

                modal.classList.remove('hidden');
            };

            window.closeAddFamilyMemberModal = function () {
                const modal = document.getElementById('add-family-member-modal');
                if (modal) {
                    modal.classList.add('hidden');
                }
                const nameError = document.getElementById('member-name-error');
                if (nameError) nameError.classList.add('hidden');
                editingMember = null;
            };

            // 🌟 2. فتح وإغلاق مودال الروشتة الخاصة بالتابع فقط
            window.openPrescriptionPreviewModal = function (member) {
                const modal = document.getElementById('prescription-preview-modal');
                if (!modal) return;

                if (member) {
                    const patEl = document.getElementById('rx-modal-patient');
                    const medEl = document.getElementById('rx-modal-med-name');
                    if (patEl) patEl.textContent = `${member.name} (${member.relationship})`;
                    if (medEl && member.active_prescription_label) {
                        medEl.textContent = member.active_prescription_label;
                    }
                }
                modal.classList.remove('hidden');
            };

            window.closePrescriptionPreviewModal = function () {
                const modal = document.getElementById('prescription-preview-modal');
                if (modal) {
                    modal.classList.add('hidden');
                }
            };

            // 🌟 3. فتح وإغلاق مودال الـ 3 نقط (خيارات وإدارة التابع)
            window.openMemberActionsModal = function (member) {
                currentActiveMember = member;
                const modal = document.getElementById('member-actions-modal');
                if (!modal) return;

                if (member) {
                    const avatarEl = document.getElementById('action-modal-avatar');
                    const nameEl = document.getElementById('action-modal-name');
                    const relEl = document.getElementById('action-modal-relation');
                    const metaEl = document.getElementById('action-modal-meta');

                    if (avatarEl && member.avatar) avatarEl.src = member.avatar;
                    if (nameEl) nameEl.textContent = member.name;
                    if (relEl) relEl.textContent = member.relationship;
                    if (metaEl) metaEl.textContent = `ملف طبي: ${member.file_number} • ${member.age}`;
                }
                modal.classList.remove('hidden');
            };

            window.closeMemberActionsModal = function () {
                const modal = document.getElementById('member-actions-modal');
                if (modal) {
                    modal.classList.add('hidden');
                }
            };

            // 🌟 4. فتح وإغلاق مودال تفاصيل الموعد
            window.openFamilyAppointmentModal = function (member) {
                const modal = document.getElementById('family-appointment-modal');
                if (!modal) return;

                if (member) {
                    const patEl = document.getElementById('appt-modal-patient');
                    const specEl = document.getElementById('appt-modal-spec');
                    if (patEl) patEl.textContent = `${member.name} (${member.relationship})`;
                    if (specEl && member.upcoming_appointment_details) {
                        specEl.textContent = member.upcoming_appointment_details;
                    }
                }
                modal.classList.remove('hidden');
            };

            window.closeFamilyAppointmentModal = function () {
                const modal = document.getElementById('family-appointment-modal');
                if (modal) {
                    modal.classList.add('hidden');
                }
            };

            // 🌟 5. مودال تأكيد إلغاء ربط التابع (بدون Confirm وبدون Alert)
            window.openRemoveMemberModal = function (member = null) {
                if (member) currentActiveMember = member;
                if (!currentActiveMember) return;

                const namePlaceholder = document.getElementById('remove-modal-target-name');
                if (namePlaceholder) {
                    namePlaceholder.textContent = currentActiveMember.name;
                }

                const modal = document.getElementById('remove-member-modal');
                if (modal) {
                    modal.classList.remove('hidden');
                }
            };

            window.closeRemoveMemberModal = function () {
                const modal = document.getElementById('remove-member-modal');
                if (modal) {
                    modal.classList.add('hidden');
                }
            };

            window.confirmRemoveMember = function () {
                if (!currentActiveMember) return;
                const targetName = currentActiveMember.name;

                // إزالة أو إخفاء البطاقة فورياً بسلاسة من الواجهة
                const cards = document.querySelectorAll('.family-member-card');
                cards.forEach(card => {
                    const cardName = card.getAttribute('data-member-name');
                    if (cardName === targetName || card.textContent.includes(targetName)) {
                        card.style.transition = 'all 0.3s ease';
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.95)';
                        setTimeout(() => card.remove(), 300);
                    }
                });

                window.closeRemoveMemberModal();
                window.closeMemberActionsModal();
                notify(`تم إرسال طلب إلغاء ربط ملف (${targetName}) لإدارة العيادة للتحقق`, 'warning', 'إلغاء الربط');
            };

            // 🌟 6. إجراءات الـ 3 نقط الفرعية (تم إلغاء prompt و alert و confirm تماماً)
            window.editCurrentMember = function () {
                if (!currentActiveMember) return;
                window.closeMemberActionsModal();
                // فتح المودال في وضع التعديل (Edit Mode) داخل التطبيق
                window.openAddFamilyMemberModal(currentActiveMember);
            };

            window.shareMemberCard = function () {
                if (!currentActiveMember) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(window.location.href);
                }
                window.closeMemberActionsModal();
                notify(`تم نسخ رابط الملف الصحي الخاص بـ (${currentActiveMember.name}) بنجاح`, 'info', 'مشاركة الملف');
            };

            window.removeCurrentMember = function () {
                if (!currentActiveMember) return;
                window.closeMemberActionsModal();
                // فتح مودال التأكيد المدمج (In-App Confirm Sheet) بدون أي dialog متصفح
                window.openRemoveMemberModal(currentActiveMember);
            };

            // 🌟 7. حفظ وإضافة / تعديل التابع (بدون alert نهائياً)
            window.submitNewFamilyMember = function () {
                const nameInput = document.getElementById('member-input-name');
                const ageInput = document.getElementById('member-input-age');
                const bloodInput = document.getElementById('member-input-blood');
                const nameError = document.getElementById('member-name-error');
                const name = nameInput ? nameInput.value.trim() : '';

                // التحقق من الاسم بدون alert متصفح
                if (!name) {
                    if (nameError) nameError.classList.remove('hidden');
                    if (nameInput) {
                        nameInput.classList.add('border-rose-500');
                        nameInput.focus();
                    }
                    notify('يرجى كتابة اسم التابع بالكامل', 'error', 'خطأ في الإدخال');
                    return;
                }

                if (nameError) nameError.classList.add('hidden');
                if (nameInput) nameInput.classList.remove('border-rose-500');

                const age = (ageInput && ageInput.value.trim()) ? (ageInput.value.trim() + ' سنة') : 'غير محدد';
                const blood = bloodInput ? bloodInput.value : 'A+';

                // إذا كنا في وضع التعديل (Edit Mode)
                if (editingMember) {
                    const oldName = editingMember.name;
                    editingMember.name = name;
                    editingMember.relationship = selectedRelation;
                    editingMember.age = age;
                    editingMember.blood_type = blood;

                    // تحديث البطاقة في DOM
                    const cards = document.querySelectorAll('.family-member-card');
                    cards.forEach(card => {
                        const cardName = card.getAttribute('data-member-name');
                        if (cardName === oldName || card.textContent.includes(oldName)) {
                            card.setAttribute('data-member-name', name);
                            const nameHeading = card.querySelector('h4');
                            if (nameHeading) nameHeading.textContent = name;
                            const bloodBadge = card.querySelector('.font-mono.text-\\[9px\\]');
                            if (bloodBadge) bloodBadge.textContent = blood;
                        }
                    });

                    window.closeAddFamilyMemberModal();
                    notify(`تم تحديث بيانات (${name}) بنجاح`, 'success', 'تحديث البيانات');
                    return;
                }

                // إذا كنا في وضع إضافة فرد جديد
                const container = document.getElementById('family-members-container');
                if (container) {
                    const newCard = document.createElement('div');
                    newCard.className = 'family-member-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5 relative overflow-hidden animate-fadeIn';
                    newCard.setAttribute('data-category', (selectedRelation === 'الابن' || selectedRelation === 'الابنة') ? 'child' : 'adult');
                    newCard.setAttribute('data-member-name', name);

                    newCard.innerHTML = `
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="relative shrink-0">
                                    <div class="w-14 h-14 rounded-2xl overflow-hidden border border-clinic-border bg-clinic-primary-soft text-clinic-primary flex items-center justify-center font-black text-sm shadow-2xs">
                                        <span>${name.substring(0, 2)}</span>
                                    </div>
                                    <span class="absolute -bottom-1 -right-1 px-1.5 py-0.5 rounded-md bg-rose-500 text-white font-mono text-[9px] font-black shadow-xs leading-none">
                                        ${blood}
                                    </span>
                                </div>
                                <div class="space-y-1 min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="text-xs font-black text-clinic-text truncate">${name}</h4>
                                        <span class="text-[9px] font-black px-2 py-0.5 rounded-full border bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20 shrink-0">
                                            ${selectedRelation}
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-mono font-medium">
                                        ملف طبي: <span class="text-clinic-primary font-black">#جديد</span> • <span class="font-sans">${age}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="pt-2 border-t border-clinic-border/60 grid grid-cols-2 gap-2">
                            <a href="{{ route('mobile.booking') }}" class="bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/30 text-xs font-black py-2.5 rounded-2xl flex items-center justify-center gap-1.5 shadow-2xs">
                                <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                                <span>حجز كشف للفرد</span>
                            </a>
                            <a href="{{ route('mobile.profile.medical-history') }}" class="bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border text-xs font-bold py-2.5 rounded-2xl flex items-center justify-center gap-1.5 shadow-2xs">
                                <span class="material-symbols-outlined text-[16px]">clinical_notes</span>
                                <span>السجل الطبي</span>
                            </a>
                        </div>
                    `;
                    container.prepend(newCard);
                }

                if (nameInput) nameInput.value = '';
                if (ageInput) ageInput.value = '';
                window.closeAddFamilyMemberModal();
                notify(`تمت إضافة (${name}) إلى الملف العائلي بنجاح`, 'success', 'إضافة فرد');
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

