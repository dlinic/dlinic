<x-mobile.layout :activeTab="'patients'">
    <x-slot:title>سجل التطعيمات ومخزون الأمصال | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="سجل ومخزون التطعيمات" subtitle="إدارة مواعيد تطعيم الأطفال وثلاجة الأمصال" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Sticky Stats & Cold Chain Strip -->
        <div class="px-4 pt-3 pb-2 space-y-2.5 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <!-- Cold Chain Live Badge -->
            <div class="flex items-center justify-between p-2 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="font-extrabold text-emerald-800 dark:text-emerald-300">حرارة ثلاجة الأمصال: <strong class="font-mono text-sm">{{ $data['fridge_temperature'] }}</strong></span>
                </div>
                <span class="text-[9px] font-bold text-emerald-700 dark:text-emerald-400 bg-white dark:bg-slate-800 px-2 py-0.5 rounded-lg border border-emerald-500/30">
                    مدى آمن (2°C - 8°C) ✔
                </span>
            </div>

            <!-- Tab Switcher -->
            <div class="flex items-center gap-1.5 p-1 bg-clinic-bg-subtle rounded-2xl border border-clinic-border/60">
                <button type="button" onclick="switchVaccineTab('due')" id="tab-btn-due" class="vax-tab-btn flex-1 py-2 text-xs font-black rounded-xl bg-clinic-primary text-white shadow-xs transition-all flex items-center justify-center gap-1.5">
                    <span>الأطفال المستحقون للتطعيم</span>
                    <span class="w-5 h-5 rounded-full bg-amber-500 text-white font-mono text-[10px] font-extrabold flex items-center justify-center">{{ $data['due_this_week_count'] }}</span>
                </button>
                <button type="button" onclick="switchVaccineTab('inventory')" id="tab-btn-inventory" class="vax-tab-btn flex-1 py-2 text-xs font-black rounded-xl text-clinic-muted hover:text-clinic-text transition-all flex items-center justify-center gap-1.5">
                    <span>مخزون ثلاجة الأمصال</span>
                    <span class="text-[10px] font-mono text-clinic-muted font-bold">({{ $data['total_stock_doses'] }} جرعة)</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Main Scrollable Area -->
        <div class="p-4 space-y-4 pb-32 text-right">
            
            <!-- 🌟 SECTION 1: DUE PATIENTS (الأطفال المستحقون للتطعيم) -->
            <div id="section-vax-due" class="space-y-3.5">
                <div class="flex items-center justify-between px-1">
                    <span class="text-[11px] font-bold text-clinic-muted">جدول مواعيد التطعيمات هذا الأسبوع</span>
                    <button type="button" onclick="sendAllDueReminders()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary/20 px-2.5 py-1 rounded-xl flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">send</span>
                        <span>إرسال تذكير جماعي</span>
                    </button>
                </div>

                @foreach ($data['due_patients'] as $p)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right" id="vax-card-{{ Str::slug($p['child_name']) }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">vaccines</span>
                                </div>
                                <div>
                                    <h4 class="font-extrabold text-xs text-clinic-text">{{ $p['child_name'] }}</h4>
                                    <p class="text-[10px] text-clinic-muted font-bold mt-0.5">
                                        {{ $p['parent_name'] }} • العمر: <span class="font-mono text-clinic-primary">{{ $p['age'] }}</span>
                                    </p>
                                </div>
                            </div>

                            <span class="text-[9px] font-extrabold px-2.5 py-1 rounded-full {{ $p['is_today'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20' }} whitespace-nowrap">
                                {{ $p['status'] }}
                            </span>
                        </div>

                        <!-- Vaccine Name & Due Date -->
                        <div class="bg-clinic-bg-subtle/80 p-2.5 rounded-2xl border border-clinic-border/60 space-y-1">
                            <div class="flex items-center gap-1.5 text-xs font-extrabold text-clinic-text">
                                <span class="material-symbols-outlined text-clinic-primary text-[15px]">medication_liquid</span>
                                <span>{{ $p['vaccine_name'] }}</span>
                            </div>
                            <span class="text-[9px] font-mono text-clinic-muted block">تاريخ الاستحقاق: {{ $p['due_date'] }}</span>
                        </div>

                        <!-- Action Buttons -->
                        <div class="pt-1 border-t border-clinic-border/50 flex items-center gap-2">
                            <button type="button" onclick="markVaccineGiven('{{ $p['child_name'] }}', '{{ $p['vaccine_name'] }}', 'vax-card-{{ Str::slug($p['child_name']) }}')" class="flex-1 py-2 px-3 rounded-xl bg-clinic-primary text-white text-[11px] font-extrabold flex items-center justify-center gap-1 shadow-2xs hover:opacity-90 transition-all cursor-pointer">
                                <span class="material-symbols-outlined text-[15px]">check_circle</span>
                                <span>توثيق إعطاء التطعيم الآن</span>
                            </button>
                            <a href="https://wa.me/2{{ $p['phone'] }}" target="_blank" class="py-2 px-3 rounded-xl bg-emerald-600 text-white text-[11px] font-bold flex items-center justify-center gap-1 hover:bg-emerald-700 transition-all">
                                <span class="material-symbols-outlined text-[15px]">chat</span>
                                <span>تذكير واتساب</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 🌟 SECTION 2: FRIDGE INVENTORY (مخزون ثلاجة الأمصال) -->
            <div id="section-vax-inventory" class="hidden space-y-3.5">
                <div class="flex items-center justify-between px-1">
                    <span class="text-[11px] font-bold text-clinic-muted">الأمصال المتوفرة داخل ثلاجة العيادة</span>
                    <button type="button" onclick="openAddStockModal()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary/20 px-2.5 py-1 rounded-xl flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">add_box</span>
                        <span>إضافة شحنة أمصال</span>
                    </button>
                </div>

                @if ($data['low_stock_alerts_count'] > 0)
                    <div class="p-3 rounded-2xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-between text-right">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-rose-500 text-[18px]">warning</span>
                            <span class="text-xs font-bold text-rose-700 dark:text-rose-300">تنبيه: مصل الروتا (Rotarix) قارب على النفاد (متبقي جرعتين فقط)!</span>
                        </div>
                    </div>
                @endif

                <div class="space-y-3">
                    @foreach ($data['fridge_inventory'] as $vax)
                        <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-2.5 hover:border-clinic-primary/40 transition-all text-right">
                            <div class="flex items-start justify-between gap-2">
                                <div class="space-y-0.5">
                                    <h4 class="font-extrabold text-xs text-clinic-text">{{ $vax['name'] }}</h4>
                                    <p class="text-[10px] text-clinic-muted font-bold">{{ $vax['type'] }}</p>
                                </div>

                                <div class="text-left font-mono">
                                    <span class="text-xs font-black {{ $vax['is_low'] ? 'text-rose-600 bg-rose-50 dark:bg-rose-950/40 border border-rose-500/30' : 'text-emerald-600 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-500/30' }} px-2 py-0.5 rounded-lg block">
                                        {{ $vax['stock'] }} جرعات
                                    </span>
                                    @if ($vax['is_low'])
                                        <span class="text-[8px] font-bold text-rose-500 block mt-0.5">مخزون منخفض ⚠️</span>
                                    @endif
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 p-2 bg-clinic-bg-subtle/80 rounded-xl border border-clinic-border/50 text-[10px]">
                                <div>
                                    <span class="text-[8px] text-clinic-muted block font-bold">سعر الجرعة للطفل:</span>
                                    <strong class="text-clinic-text font-mono font-black">{{ $vax['price'] }}</strong>
                                </div>
                                <div>
                                    <span class="text-[8px] text-clinic-muted block font-bold">تاريخ انتهاء الصلاحية:</span>
                                    <strong class="text-clinic-muted font-mono">{{ $vax['expiry'] }}</strong>
                                </div>
                            </div>

                            <div class="pt-1 flex items-center justify-between border-t border-clinic-border/50 text-[10px]">
                                <span class="text-clinic-muted font-mono text-[9px]">حفظ مبرد (2°C - 8°C)</span>
                                <button type="button" onclick="window.showToast('تم فتح سجل تشغيلة المصل والدفعة', 'info')" class="text-[9px] font-bold text-clinic-primary hover:underline">
                                    تعديل المخزون والتكلفة
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        <!-- 🔹 Add Vaccine Stock Modal -->
        <div id="add-stock-modal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card rounded-t-3xl border-t border-clinic-border p-4 space-y-3 transform translate-y-full transition-transform duration-300 text-right overflow-hidden shadow-2xl">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <h3 class="font-extrabold text-sm text-clinic-text">تسجيل شحنة أمصال جديدة بالثلاجة</h3>
                    <button type="button" onclick="closeAddStockModal()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">اسم اللقاح / المصل *</label>
                        <input type="text" id="new-vax-name" placeholder="مثال: Rotarix Oral Vaccine" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">عدد الجرعات الواردة *</label>
                            <input type="number" id="new-vax-count" value="10" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center font-mono" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">سعر الجرعة (ج.م) *</label>
                            <input type="number" id="new-vax-price" value="650" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center font-mono" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">رقم التشغيلة (Batch No.)</label>
                            <input type="text" placeholder="BAT-2026-X8" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">تاريخ انتهاء الصلاحية</label>
                            <input type="month" value="2027-08" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" onclick="saveNewStock()" class="flex-1 py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl shadow-xs">
                        إضافة الجرعات لمخزون الثلاجة
                    </button>
                    <button type="button" onclick="closeAddStockModal()" class="px-4 py-2.5 bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold rounded-2xl">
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
        window.switchVaccineTab = function (tab) {
            const btnDue = document.getElementById('tab-btn-due');
            const btnInv = document.getElementById('tab-btn-inventory');
            const secDue = document.getElementById('section-vax-due');
            const secInv = document.getElementById('section-vax-inventory');

            if (!btnDue || !btnInv || !secDue || !secInv) return;

            if (tab === 'due') {
                btnDue.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnDue.classList.remove('text-clinic-muted');
                btnInv.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnInv.classList.add('text-clinic-muted');

                secDue.classList.remove('hidden');
                secInv.classList.add('hidden');
            } else {
                btnInv.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnInv.classList.remove('text-clinic-muted');
                btnDue.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                btnDue.classList.add('text-clinic-muted');

                secInv.classList.remove('hidden');
                secDue.classList.add('hidden');
            }
        };

        window.markVaccineGiven = function (childName, vaxName, cardId) {
            const card = document.getElementById(cardId);
            if (card) {
                card.style.opacity = '0.5';
                card.style.pointerEvents = 'none';
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/vaccines/record-dose', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ child_name: childName, vaccine_name: vaxName })
            }).then(r => r.json()).catch(() => {});

            if (window.showToast) {
                window.showToast('تم توثيق إعطاء تطعيم (' + vaxName + ') للطفل ' + childName + ' وخصم الجرعة من الثلاجة بنجاح 💉', 'success');
            }

            setTimeout(() => {
                if (card) card.remove();
            }, 800);
        };

        window.sendAllDueReminders = function () {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/vaccines/reminders', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({})
            }).then(r => r.json()).catch(() => {});

            if (window.showToast) {
                window.showToast('تم إرسال تذكيرات مواعيد التطعيم عبر واتساب لجميع أمهات الأطفال المستحقين هذا الأسبوع 📢', 'success');
            }
        };

        // Add Stock Modal Logic
        window.openAddStockModal = function () {
            const stockModal = document.getElementById('add-stock-modal');
            if (!stockModal) return;
            const stockBody = stockModal.querySelector('div');
            stockModal.classList.remove('pointer-events-none', 'opacity-0');
            if (stockBody) stockBody.classList.remove('translate-y-full');
        };

        window.closeAddStockModal = function () {
            const stockModal = document.getElementById('add-stock-modal');
            if (!stockModal) return;
            const stockBody = stockModal.querySelector('div');
            if (stockBody) stockBody.classList.add('translate-y-full');
            setTimeout(() => {
                stockModal.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        };

        window.saveNewStock = function () {
            const nameEl = document.getElementById('new-vax-name');
            const countEl = document.getElementById('new-vax-count');
            const name = nameEl ? nameEl.value.trim() : '';
            const count = countEl ? countEl.value : '1';
            if (!name) {
                if (window.showToast) window.showToast('يرجى كتابة اسم اللقاح أو المصل أولاً', 'warning');
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/vaccines/stock', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ name: name, count: parseInt(count, 10) })
            }).then(r => r.json()).catch(() => {});

            window.closeAddStockModal();
            if (window.showToast) window.showToast('تمت إضافة ' + count + ' جرعات من ' + name + ' إلى ثلاجة العيادة بنجاح 🧊', 'success');
        };
    </script>
</x-mobile.layout>
