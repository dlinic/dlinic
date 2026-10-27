<x-mobile.layout :activeTab="'rx'">
    <x-slot:title>بنك الأدوية والبروتوكولات | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="بنك الأدوية والبروتوكولات" subtitle="إدارة الأدوية المعتمدة والبروتوكولات العلاجية" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Fixed Search & Filter Section -->
        <div class="px-4 pt-3 pb-2 space-y-2.5 bg-clinic-card/80 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <!-- شريط البحث -->
            <div class="relative">
                <input type="text" id="medicines-search-input" placeholder="ابحث باسم الدواء التجاري أو العلمي..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl pr-10 pl-4 py-2.5 text-xs font-bold text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary transition-all text-right" />
                <span class="material-symbols-outlined absolute right-3.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">search</span>
            </div>

            <!-- شريط الفلاتر والتصنيفات -->
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-right" id="category-filter-bar">
                @foreach ($data['categories'] as $cat)
                    <button type="button" data-cat="{{ $cat['id'] }}" class="cat-pill text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer {{ $cat['id'] === 'all' ? 'bg-clinic-primary text-white shadow-xs' : 'bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60' }}">
                        <span>{{ $cat['label'] }}</span>
                        <span class="font-mono text-[9px] opacity-80 mr-1">({{ $cat['count'] }})</span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- 🔹 Scrollable Medicines List -->
        <div class="p-4 space-y-3 pb-32 text-right">
            <!-- شريط إحصائي مصغر -->
            <div class="flex items-center justify-between px-1 text-[11px] text-clinic-muted font-bold">
                <span id="visible-count-text">عرض <strong>{{ count($data['medicines']) }}</strong> دواء معتمد</span>
                <span class="text-clinic-primary font-medium">{{ !empty($data['is_pediatric']) ? 'جرعات محسوبة حسب الوزن' : 'بروتوكولات علاجية معتمدة' }}</span>
            </div>

            <!-- بطاقات الأدوية -->
            <div class="space-y-3" id="medicines-cards-container">
                @foreach ($data['medicines'] as $med)
                    <div class="medicine-item bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all" data-category="{{ $med['category_id'] }}" data-name="{{ strtolower($med['name']) }}" data-scientific="{{ strtolower($med['scientific']) }}">
                        <!-- رأس الكارت -->
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">{{ $med['icon'] }}</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-mono font-black text-clinic-text leading-tight">{{ $med['name'] }}</h4>
                                    <span class="text-[10px] text-clinic-muted font-mono block mt-0.5">{{ $med['scientific'] }}</span>
                                </div>
                            </div>

                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60 shrink-0">
                                {{ $med['category'] }}
                            </span>
                        </div>

                        <!-- التركيزات والأشكال الدوائية -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/40 space-y-1.5 text-[10px]">
                            <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">vaccines</span>
                                <span>الأشكال: <strong class="font-normal">{{ $med['forms'] }}</strong></span>
                            </div>
                            <div class="flex items-center gap-1.5 text-clinic-primary font-bold">
                                <span class="material-symbols-outlined text-[14px]">scale</span>
                                <span>قاعدة الجرعة: <strong class="font-mono">{{ $med['dosage_rule'] }}</strong></span>
                            </div>
                        </div>

                        <!-- تذييل الكارت والإجراءات السريعة -->
                        <div class="pt-1 flex items-center justify-between border-t border-clinic-border/50 text-[10px]">
                            <span class="text-clinic-muted font-mono font-medium">الحد الأقصى: {{ $med['max_dose'] }}</span>

                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10px] font-black px-3 py-1.5 rounded-xl shadow-xs transition-transform active:scale-95 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px]">add</span>
                                    <span>إدراج بالروشتة</span>
                                </a>
                                <button type="button" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors" title="تعديل">
                                    <span class="material-symbols-outlined text-[15px]">edit</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- كارت الحالة الفارغة عند عدم مطابقة البحث -->
            <div id="no-medicines-found" class="hidden bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                <span class="material-symbols-outlined text-[36px] text-clinic-muted">search_off</span>
                <h5 class="text-xs font-black text-clinic-text">لم يتم العثور على أدوية مطابقة</h5>
                <p class="text-[10px] text-clinic-muted font-medium">يرجى التأكد من كتابة الاسم بصورة صحيحة أو إضافة الدواء للبنك.</p>
            </div>

            <!-- زر إضافة دواء جديد -->
            <div class="pt-2">
                <button type="button" onclick="openAddMedicineModal()" class="w-full bg-clinic-card hover:bg-clinic-bg-subtle border-2 border-dashed border-clinic-primary/50 text-clinic-primary text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>إضافة دواء جديد لبنك العيادة</span>
                </button>
            </div>
        </div>

        <!-- 🔹 مودال إضافة دواء جديد (Add Medicine Bottom Sheet) -->
        <div id="add-medicine-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="add-medicine-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 text-right">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">medication</span>
                        <h3 class="text-xs font-black text-clinic-text">إضافة دواء جديد لبنك العيادة</h3>
                    </div>
                    <button type="button" onclick="closeAddMedicineModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">الاسم التجاري للدواء (Trade Name)</label>
                        <input type="text" id="new-med-name" placeholder="مثال: Cetal 250mg/5ml" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">الاسم العلمي والمادة الفعالة (Generic)</label>
                        <input type="text" id="new-med-scientific" placeholder="مثال: Paracetamol" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">التصنيف الطبي</label>
                            <select id="new-med-cat" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                <option value="antipyretic">خافض ومسكن</option>
                                <option value="antibiotic">مضاد حيوي</option>
                                <option value="respiratory">صدر وحساسية</option>
                                <option value="gastro">جهاز هضمي</option>
                                <option value="vitamins">فيتامينات ورضع</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">الشكل والتركيز</label>
                            <input type="text" id="new-med-form" placeholder="شراب / نقط" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">{{ !empty($data['is_pediatric']) ? 'قاعدة حساب الجرعة للأطفال' : 'قاعدة الجرعة المعيارية والبروتوكول' }}</label>
                        <input type="text" id="new-med-dose" placeholder="{{ !empty($data['is_pediatric']) ? 'مثال: 15 مجم / كجم / جرعة كل 6 ساعات' : 'مثال: قرص كل 12 ساعة بعد الأكل' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" onclick="saveNewMedicine()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98">
                        حفظ الدواء بالبنك
                    </button>
                    <button type="button" onclick="closeAddMedicineModal()" class="bg-clinic-bg-subtle text-clinic-muted text-xs font-bold py-3 px-4 rounded-2xl hover:text-clinic-text">
                        إلغاء
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 🔹 Client-Side Filter & Modal Script -->
    <script>
        // Modal Functions globally exposed
        window.openAddMedicineModal = function () {
            const modal = document.getElementById('add-medicine-modal');
            const card = document.getElementById('add-medicine-card');
            if (!modal || !card) return;
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
            }, 10);
        };

        window.closeAddMedicineModal = function () {
            const modal = document.getElementById('add-medicine-modal');
            const card = document.getElementById('add-medicine-card');
            if (!modal || !card) return;
            card.classList.remove('translate-y-0');
            card.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        };

        window.saveNewMedicine = function () {
            const name = document.getElementById('new-med-name')?.value?.trim();
            const scientific = document.getElementById('new-med-scientific')?.value?.trim();
            const cat = document.getElementById('new-med-cat')?.value;
            const form = document.getElementById('new-med-form')?.value?.trim();
            const dose = document.getElementById('new-med-dose')?.value?.trim();

            if (!name) {
                if (window.showToast) window.showToast('يرجى كتابة اسم الدواء التجاري أولاً', 'warning');
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/medicines', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    name: name,
                    scientific_name: scientific,
                    category: cat,
                    form: form,
                    default_dose: dose
                })
            }).then(r => r.json()).catch(() => {});

            window.closeAddMedicineModal();
            if (window.showToast) window.showToast('تمت إضافة دواء (' + name + ') بنجاح إلى بنك أدوية العيادة 💊', 'success');
        };

        (function () {
            function initMedicinesBank() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const searchInput = root.querySelector('#medicines-search-input');
                const items = root.querySelectorAll('.medicine-item');
                const pills = root.querySelectorAll('.cat-pill');
                const noFound = root.querySelector('#no-medicines-found');
                let activeCategory = 'all';

                if (!items.length && !pills.length) return;

                function filterMedicines() {
                    const query = (searchInput && searchInput.value ? searchInput.value : '').trim().toLowerCase();
                    let matchCount = 0;

                    items.forEach(item => {
                        const name = item.getAttribute('data-name') || '';
                        const scientific = item.getAttribute('data-scientific') || '';
                        const cat = item.getAttribute('data-category') || '';

                        const matchesCategory = (activeCategory === 'all' || cat === activeCategory);
                        const matchesSearch = (!query || name.includes(query) || scientific.includes(query));

                        if (matchesCategory && matchesSearch) {
                            item.classList.remove('hidden');
                            matchCount++;
                        } else {
                            item.classList.add('hidden');
                        }
                    });

                    if (noFound) {
                        if (matchCount === 0) {
                            noFound.classList.remove('hidden');
                        } else {
                            noFound.classList.add('hidden');
                        }
                    }
                }

                if (searchInput) {
                    searchInput.oninput = filterMedicines;
                }

                pills.forEach(pill => {
                    pill.onclick = function () {
                        pills.forEach(p => {
                            p.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            p.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted');

                        activeCategory = this.getAttribute('data-cat') || 'all';
                        filterMedicines();
                    };
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMedicinesBank);
            } else {
                initMedicinesBank();
            }
            document.addEventListener('mobile:navigated', initMedicinesBank);
        })();
    </script>
</x-mobile.layout>
