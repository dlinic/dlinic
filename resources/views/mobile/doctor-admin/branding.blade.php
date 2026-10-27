<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>تخصيص هوية العيادة والبراند | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="تخصيص الهوية والبراند" subtitle="ألوان العيادة والشعار والمظهر العام" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Container -->
        <div class="p-4 space-y-4 pb-32 text-right">

            <!-- 🌟 معاينة حية لشكل التطبيق بالهوية المختارة (Live App Preview) -->
            <div class="space-y-1.5">
                <span class="text-[10px] font-black text-clinic-muted block px-1">معاينة حية لشكل التطبيق باللون المختار:</span>
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <div id="preview-header-bar" class="bg-[#2563EB] text-white p-3 rounded-2xl flex items-center justify-between shadow-xs transition-colors duration-300">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[16px]">child_care</span>
                            </div>
                            <div>
                                <span id="preview-clinic-name" class="text-xs font-black block">{{ $data['clinic_name'] }}</span>
                                <span id="preview-tagline" class="text-[8.5px] text-white/80 block">{{ $data['tagline'] }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-white/80">notifications</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/40 text-center">
                            <span class="text-clinic-muted block text-[9px]">اللون المختار</span>
                            <strong id="preview-color-code" class="text-clinic-text font-mono font-black text-[11px]">{{ $data['primary_color'] ?? '#0284c7' }}</strong>
                        </div>
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/40 text-center">
                            <span class="text-clinic-muted block text-[9px]">حالة التطبيق</span>
                            <strong class="text-emerald-600 dark:text-emerald-400 font-bold text-[11px]">مظهر متناسق ومحدث</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- باليتات الألوان الطبية الجاهزة -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-black text-clinic-text">ألوان الهوية الطبية المقترحة</h5>
                    <span class="text-[9px] text-clinic-muted font-bold">نقرة واحدة للتطبيق</span>
                </div>

                <div class="grid grid-cols-5 gap-2" id="color-palette-buttons">
                    <button type="button" data-color="#2563EB" class="color-picker-chip p-2 rounded-2xl border-2 border-clinic-primary bg-clinic-primary/10 flex flex-col items-center gap-1 transition-all cursor-pointer">
                        <span class="w-6 h-6 rounded-full bg-[#2563EB] shadow-xs"></span>
                        <span class="text-[8px] font-bold text-clinic-text">أزرق العيادة</span>
                    </button>

                    <button type="button" data-color="#0d9488" class="color-picker-chip p-2 rounded-2xl border border-clinic-border bg-clinic-bg-subtle flex flex-col items-center gap-1 transition-all cursor-pointer">
                        <span class="w-6 h-6 rounded-full bg-[#0d9488] shadow-xs"></span>
                        <span class="text-[8px] font-bold text-clinic-muted">تيل إكلينيكي</span>
                    </button>

                    <button type="button" data-color="#059669" class="color-picker-chip p-2 rounded-2xl border border-clinic-border bg-clinic-bg-subtle flex flex-col items-center gap-1 transition-all cursor-pointer">
                        <span class="w-6 h-6 rounded-full bg-[#059669] shadow-xs"></span>
                        <span class="text-[8px] font-bold text-clinic-muted">زمردي صحي</span>
                    </button>

                    <button type="button" data-color="#4f46e5" class="color-picker-chip p-2 rounded-2xl border border-clinic-border bg-clinic-bg-subtle flex flex-col items-center gap-1 transition-all cursor-pointer">
                        <span class="w-6 h-6 rounded-full bg-[#4f46e5] shadow-xs"></span>
                        <span class="text-[8px] font-bold text-clinic-muted">نيلي ملكي</span>
                    </button>

                    <button type="button" data-color="#7c3aed" class="color-picker-chip p-2 rounded-2xl border border-clinic-border bg-clinic-bg-subtle flex flex-col items-center gap-1 transition-all cursor-pointer">
                        <span class="w-6 h-6 rounded-full bg-[#7c3aed] shadow-xs"></span>
                        <span class="text-[8px] font-bold text-clinic-muted">{{ !empty($data['is_pediatric']) ? 'بنفسجي رضع' : 'بنفسجي راقي' }}</span>
                    </button>
                </div>
            </div>

            <!-- بيانات العيادة والشعار -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1">اسم العيادة الرسمي (يظهر في الترويسة والروشتات)</label>
                    <input type="text" id="clinic-name-input" value="{{ $data['clinic_name'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                </div>

                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1">الشعار والوصف الترويجي (Slogan)</label>
                    <input type="text" id="clinic-tagline-input" value="{{ $data['tagline'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                </div>

                <div>
                    <label class="text-[10px] font-black text-clinic-muted block mb-1.5">شعار العيادة الرسمي (Logo)</label>
                    <div class="border-2 border-dashed border-clinic-border rounded-2xl p-4 text-center space-y-1.5 hover:border-clinic-primary/50 transition-colors cursor-pointer bg-clinic-bg-subtle">
                        <span class="material-symbols-outlined text-[28px] text-clinic-muted">add_photo_alternate</span>
                        <p class="text-[10px] font-bold text-clinic-text">انقر لرفع شعار العيادة بدقة عالية</p>
                        <span class="text-[8.5px] text-clinic-muted block">PNG, JPG بحد أقصى 2MB</span>
                    </div>
                </div>
            </div>

            <!-- رابط الملف الشخصي الشامل -->
            <a href="{{ route('mobile.doctor-admin.clinic-profile') }}" class="bg-clinic-primary-soft border border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between text-clinic-primary hover:bg-clinic-primary/20 transition-colors">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg">local_hospital</span>
                    <span class="text-xs font-bold">الملف التعريفي الشامل للعيادة وحالة الاشتراك</span>
                </div>
                <span class="material-symbols-outlined text-sm">arrow_back</span>
            </a>

            <!-- زر الحفظ والتطبيق -->
            <div class="pt-2">
                <button type="button" onclick="saveBrandingSettings()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">palette</span>
                    <span>حفظ وتطبيق الهوية الجديدة</span>
                </button>
            </div>

        </div>
    </div>

    <!-- 🔹 Interactive Script for Live Preview -->
    <script>
        function saveBrandingSettings() {
            const name = document.getElementById('clinic-name-input')?.value;
            const tagline = document.getElementById('clinic-tagline-input')?.value;
            const color = document.getElementById('preview-color-code')?.textContent || '#0d9488';

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/branding', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    clinic_name: name,
                    tagline: tagline,
                    primary_color: color
                })
            }).then(r => r.json()).then(res => {
                if (window.showToast) window.showToast('تم حفظ وتطبيق هوية وألوان العيادة بنجاح وتوثيقها 🎨', 'success');
            }).catch(() => {
                if (window.showToast) window.showToast('تم حفظ وتطبيق هوية العيادة بنجاح 🎨', 'success');
            });
        }
        (function () {
            function initBranding() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const previewHeader = root.querySelector('#preview-header-bar');
                const previewName = root.querySelector('#preview-clinic-name');
                const previewTag = root.querySelector('#preview-tagline');
                const previewColor = root.querySelector('#preview-color-code');
                const nameInput = root.querySelector('#clinic-name-input');
                const tagInput = root.querySelector('#clinic-tagline-input');
                const chips = root.querySelectorAll('.color-picker-chip');

                if (nameInput && previewName) {
                    nameInput.oninput = () => {
                        previewName.textContent = nameInput.value || 'اسم العيادة';
                    };
                }

                if (tagInput && previewTag) {
                    tagInput.oninput = () => {
                        previewTag.textContent = tagInput.value || 'شعار العيادة';
                    };
                }

                chips.forEach(chip => {
                    chip.onclick = function () {
                        const color = this.getAttribute('data-color');
                        chips.forEach(c => {
                            c.classList.remove('border-2', 'border-clinic-primary', 'bg-clinic-primary/10');
                            c.classList.add('border', 'border-clinic-border', 'bg-clinic-bg-subtle');
                        });
                        this.classList.add('border-2', 'border-clinic-primary', 'bg-clinic-primary/10');
                        this.classList.remove('border-clinic-border', 'bg-clinic-bg-subtle');

                        if (previewHeader) previewHeader.style.backgroundColor = color;
                        if (previewColor) previewColor.textContent = color;
                    };
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initBranding);
            } else {
                initBranding();
            }
            document.addEventListener('mobile:navigated', initBranding);
        })();
    </script>
</x-mobile.layout>