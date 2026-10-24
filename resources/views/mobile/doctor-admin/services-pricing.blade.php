<x-mobile.layout :activeTab="'home'">
    <x-slot:title>تسعير وإدارة الخدمات الطبية - عيادة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="تسعير وإدارة الخدمات" subtitle="الخدمات الطبية والأسعار وفروع العيادة" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">

            {{-- رسالة النجاح عند الحفظ أو التعديل --}}
            @if (session('status'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            {{-- عرض أخطاء الـ Validation إن وُجدت --}}
            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- شريط الإحصائيات السريع --}}
            <div class="grid grid-cols-2 gap-2.5">
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-lg">medical_services</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-clinic-muted block font-medium">إجمالي الخدمات</span>
                        <span class="text-sm font-black text-clinic-text">{{ count($data['services']) }}</span>
                    </div>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-lg">check_circle</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-clinic-muted block font-medium">الخدمات المفعّلة</span>
                        <span class="text-sm font-black text-clinic-text">
                            {{ $data['services']->where('is_active', true)->count() }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- قائمة الخدمات --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-clinic-primary">receipt_long</span>
                        <span>قائمة الخدمات الطبية</span>
                    </h3>
                    <span class="text-[10px] font-bold text-clinic-muted">مرتبة بالأحدث</span>
                </div>

                @forelse ($data['services'] as $srv)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-all">
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-1 flex-1 min-w-0">
                                <h4 class="text-xs font-black text-clinic-text truncate">{{ $srv->title }}</h4>
                                
                                {{-- شارة الفرع (كل الفروع أو فرع محدد) --}}
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if ($srv->branch_id && $srv->branch)
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-clinic-bg-subtle text-clinic-text border border-clinic-border">
                                            <span class="material-symbols-outlined text-[12px] text-clinic-primary">location_on</span>
                                            <span>{{ $srv->branch->name }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                                            <span class="material-symbols-outlined text-[12px]">domain</span>
                                            <span>جميع فروع العيادة</span>
                                        </span>
                                    @endif

                                    {{-- شارة حالة النشاط --}}
                                    @if ($srv->is_active)
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>مفعّلة</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-0.5 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <span>معطّلة</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- سعر الخدمة --}}
                            <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-primary-soft px-3 py-1.5 rounded-xl shrink-0">
                                {{ number_format((float) $srv->price, 0) }} ج.م
                            </span>
                        </div>

                        {{-- أزرار الإجراءات السريعة (تعديل / تفعيل / حذف) --}}
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-clinic-border/60">
                            {{-- زر تبديل الحالة (Toggle Status) --}}
                            <form action="{{ route('mobile.doctor-admin.services.toggle-status', $srv->id) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-2.5 py-1 rounded-xl text-[10px] font-bold transition-all flex items-center gap-1 cursor-pointer {{ $srv->is_active ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/20' }}" title="{{ $srv->is_active ? 'تعطيل الخدمة' : 'تفعيل الخدمة' }}">
                                    <span class="material-symbols-outlined text-[14px]">{{ $srv->is_active ? 'toggle_on' : 'toggle_off' }}</span>
                                    <span>{{ $srv->is_active ? 'تعطيل' : 'تفعيل' }}</span>
                                </button>
                            </form>

                            {{-- زر التعديل (Edit) --}}
                            <button type="button" 
                                onclick="openEditModal({{ $srv->id }}, '{{ addslashes($srv->title) }}', {{ (float) $srv->price }}, {{ $srv->branch_id ? (int) $srv->branch_id : 'null' }}, {{ $srv->is_active ? 'true' : 'false' }})"
                                class="px-2.5 py-1 rounded-xl text-[10px] font-bold bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text border border-clinic-border transition-all flex items-center gap-1 cursor-pointer">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">edit</span>
                                <span>تعديل</span>
                            </button>

                            {{-- زر الحذف (Delete) --}}
                            <form action="{{ route('mobile.doctor-admin.services.delete', $srv->id) }}" method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف خدمة ({{ addslashes($srv->title) }})؟');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-xl text-[10px] font-bold bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 transition-all flex items-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-[14px]">delete</span>
                                    <span>حذف</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                        <span class="material-symbols-outlined text-4xl text-clinic-muted">medical_services</span>
                        <h4 class="text-xs font-black text-clinic-text">لا توجد خدمات مضافة حتى الآن</h4>
                        <p class="text-[10px] text-clinic-muted">أضف خدمات العيادة الطبية وأسعارها وحدد الفروع التابعة لها.</p>
                    </div>
                @endforelse
            </div>

            {{-- زر فتح نافذة إضافة خدمة جديدة --}}
            <button type="button" onclick="openAddModal()" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>إضافة خدمة طبية جديدة</span>
            </button>
        </div>

        {{-- 1. نافذة (Modal) إضافة خدمة جديدة --}}
        <div id="add-service-modal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-200">
            <div class="bg-clinic-card border border-clinic-border rounded-t-3xl sm:rounded-3xl w-full max-w-md p-5 space-y-4 shadow-xl transform translate-y-full sm:translate-y-0 transition-transform duration-200">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-clinic-primary text-xl">add_circle</span>
                        <h3 class="text-xs font-black text-clinic-text">إضافة خدمة طبية جديدة</h3>
                    </div>
                    <button type="button" onclick="closeAddModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                <form action="{{ route('mobile.doctor-admin.services.store') }}" method="POST" class="space-y-3.5 text-right">
                    @csrf
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">اسم الخدمة الطبية <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required placeholder="مثال: كشف استشاري أطفال / جلسة استنشاق نيبولايزر" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">سعر الخدمة (بالجنيه المصري) <span class="text-rose-500">*</span></label>
                        <input type="number" name="price" step="0.5" min="0" required placeholder="مثال: 450" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text font-mono focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">الفرع المتاح به الخدمة</label>
                        <select name="branch_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                            <option value="">جميع فروع العيادة (خدمة عامة)</option>
                            @foreach ($data['branches'] as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        <span class="text-[9px] text-clinic-muted block mt-1">ترك هذا الحقل على (جميع الفروع) يجعل الخدمة متاحة في كل الفروع.</span>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" id="add_is_active" value="1" checked class="rounded border-clinic-border text-clinic-primary focus:ring-clinic-primary" />
                        <label for="add_is_active" class="text-xs font-bold text-clinic-text select-none cursor-pointer">تفعيل الخدمة فور الإضافة</label>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="button" onclick="closeAddModal()" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-muted hover:bg-clinic-bg-subtle cursor-pointer">
                            إلغاء
                        </button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-xs font-black text-white shadow-xs cursor-pointer">
                            حفظ الخدمة
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. نافذة (Modal) تعديل الخدمة --}}
        <div id="edit-service-modal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-200">
            <div class="bg-clinic-card border border-clinic-border rounded-t-3xl sm:rounded-3xl w-full max-w-md p-5 space-y-4 shadow-xl transform translate-y-full sm:translate-y-0 transition-transform duration-200">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-clinic-primary text-xl">edit_note</span>
                        <h3 class="text-xs font-black text-clinic-text">تعديل بيانات الخدمة</h3>
                    </div>
                    <button type="button" onclick="closeEditModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                <form id="edit-service-form" action="" method="POST" class="space-y-3.5 text-right">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">اسم الخدمة الطبية <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit_title" name="title" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">سعر الخدمة (بالجنيه المصري) <span class="text-rose-500">*</span></label>
                        <input type="number" id="edit_price" name="price" step="0.5" min="0" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text font-mono focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">الفرع المتاح به الخدمة</label>
                        <select id="edit_branch_id" name="branch_id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                            <option value="">جميع فروع العيادة (خدمة عامة)</option>
                            @foreach ($data['branches'] as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_active" id="edit_is_active" value="1" class="rounded border-clinic-border text-clinic-primary focus:ring-clinic-primary" />
                        <label for="edit_is_active" class="text-xs font-bold text-clinic-text select-none cursor-pointer">الخدمة نشطة ومتاحة للحجز</label>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="button" onclick="closeEditModal()" class="flex-1 py-2.5 rounded-xl border border-clinic-border text-xs font-bold text-clinic-muted hover:bg-clinic-bg-subtle cursor-pointer">
                            إلغاء
                        </button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-xs font-black text-white shadow-xs cursor-pointer">
                            حفظ التعديلات
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // دالة فتح نافذة إضافة خدمة
        function openAddModal() {
            const modal = document.getElementById('add-service-modal');
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100');
            modal.querySelector('div').classList.remove('translate-y-full');
            modal.querySelector('div').classList.add('translate-y-0');
        }

        function closeAddModal() {
            const modal = document.getElementById('add-service-modal');
            modal.querySelector('div').classList.remove('translate-y-0');
            modal.querySelector('div').classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 200);
        }

        // دالة فتح وتعبئة نافذة تعديل خدمة
        function openEditModal(id, title, price, branchId, isActive) {
            const form = document.getElementById('edit-service-form');
            form.action = `/mobile/doctor-admin/services/${id}`;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_branch_id').value = branchId !== null ? branchId : '';
            document.getElementById('edit_is_active').checked = Boolean(isActive);

            const modal = document.getElementById('edit-service-modal');
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100');
            modal.querySelector('div').classList.remove('translate-y-full');
            modal.querySelector('div').classList.add('translate-y-0');
        }

        function closeEditModal() {
            const modal = document.getElementById('edit-service-modal');
            modal.querySelector('div').classList.remove('translate-y-0');
            modal.querySelector('div').classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 200);
        }
    </script>
    @endpush
</x-mobile.layout>
