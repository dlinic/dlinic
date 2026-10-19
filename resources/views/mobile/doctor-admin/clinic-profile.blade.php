<x-mobile.layout :activeTab="'home'">
    <x-slot:title>الملف الشخصي للعيادة - {{ $data['name'] ?? 'عيادة الطبيب' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="الملف الشخصي للعيادة" subtitle="البيانات الأساسية، حالة الاشتراك والميزات" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-5 pb-28 text-right">

            {{-- رسالة النجاح عند التحديث --}}
            @if (session('status'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            {{-- أخطاء الـ Validation إن وُجدت --}}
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

            {{-- 1. كارت هوية وبيانات العيادة الأساسية --}}
            <form action="{{ route('mobile.doctor-admin.clinic-profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-clinic-primary text-lg">local_hospital</span>
                            <h3 class="text-xs font-black text-clinic-text">بيانات العيادة الأساسية والهوية</h3>
                        </div>
                        <span class="text-[9px] font-bold bg-clinic-primary/10 text-clinic-primary px-2 py-0.5 rounded-md">وفق الصلاحية</span>
                    </div>

                    {{-- اسم العيادة --}}
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">اسم العيادة الرسمي <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $data['name']) }}" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>

                    {{-- الوصف التعريفي --}}
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">الوصف التعريفي للعيادة (Bio / Description)</label>
                        <textarea name="description" rows="2" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary">{{ old('description', $data['description']) }}</textarea>
                    </div>

                    {{-- شعار العيادة --}}
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">شعار العيادة (Logo)</label>
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center shrink-0 overflow-hidden">
                                @if ($data['logo_url'])
                                    <img src="{{ $data['logo_url'] }}" alt="Logo" class="w-full h-full object-cover" />
                                @else
                                    <span class="material-symbols-outlined text-clinic-muted text-2xl">image</span>
                                @endif
                            </div>
                            <div class="flex-1">
                                <input type="file" name="logo" accept="image/*" class="w-full text-[10px] text-clinic-muted file:ml-2 file:py-1 file:px-2.5 file:rounded-xl file:border-0 file:text-[10px] file:font-bold file:bg-clinic-primary/10 file:text-clinic-primary hover:file:bg-clinic-primary/20 cursor-pointer" />
                                <span class="text-[9px] text-clinic-muted block mt-0.5">صيغ الصور المسموحة: PNG, JPG, WEBP (بحد أقصى 2MB)</span>
                            </div>
                        </div>
                    </div>

                    {{-- الألوان الأساسية والثانوية --}}
                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">اللون الأساسي (Primary)</label>
                            <div class="flex items-center gap-2">
                                <input type="color" id="primary_picker" value="{{ old('primary_color', $data['primary_color'] ?? '#0d9488') }}" oninput="document.getElementById('primary_color_hex').value = this.value" class="w-8 h-8 rounded-xl border border-clinic-border cursor-pointer bg-transparent" />
                                <input type="text" name="primary_color" id="primary_color_hex" value="{{ old('primary_color', $data['primary_color'] ?? '#0d9488') }}" oninput="document.getElementById('primary_picker').value = this.value" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1.5 text-xs font-mono font-bold text-clinic-text text-left" dir="ltr" />
                            </div>
                        </div>

                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">اللون الثانوي (Secondary)</label>
                            <div class="flex items-center gap-2">
                                <input type="color" id="secondary_picker" value="{{ old('secondary_color', $data['secondary_color'] ?? '#f0fdfa') }}" oninput="document.getElementById('secondary_color_hex').value = this.value" class="w-8 h-8 rounded-xl border border-clinic-border cursor-pointer bg-transparent" />
                                <input type="text" name="secondary_color" id="secondary_color_hex" value="{{ old('secondary_color', $data['secondary_color'] ?? '#f0fdfa') }}" oninput="document.getElementById('secondary_picker').value = this.value" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1.5 text-xs font-mono font-bold text-clinic-text text-left" dir="ltr" />
                            </div>
                        </div>
                    </div>

                    {{-- تنبيه المزامنة مع Master Dashboard --}}
                    <div class="bg-amber-500/10 border border-amber-500/20 rounded-2xl p-2.5 flex items-start gap-2 text-amber-700 dark:text-amber-400">
                        <span class="material-symbols-outlined text-sm shrink-0 mt-0.5">sync</span>
                        <p class="text-[10px] font-medium leading-relaxed">
                            <strong>تنبيه الهوية:</strong> أي تعديل جوهري في الاسم أو الألوان أو الشعار يُسجّل ويتم مزامنته تلقائياً مع Master Dashboard لتحديث إعدادات التطبيق والمتاجر.
                        </p>
                    </div>

                    {{-- زر الحفظ --}}
                    @if ($data['can_edit'] ?? true)
                        <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-base">save</span>
                            <span>حفظ التعديلات ومزامنة الهوية</span>
                        </button>
                    @endif
                </div>
            </form>

            {{-- 2. حالة الاشتراك (قراءة فقط) --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-500 text-lg">workspace_premium</span>
                        <h3 class="text-xs font-black text-clinic-text">حالة اشتراك العيادة</h3>
                    </div>
                    <span class="text-[9px] font-bold bg-slate-500/10 text-clinic-muted px-2 py-0.5 rounded-md">قراءة فقط من داخل التطبيق</span>
                </div>

                <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[9px] font-bold text-clinic-muted block">الباقة المشترك بها</span>
                            <h4 class="text-xs font-black text-clinic-text">{{ $data['subscription']['package_name'] }}</h4>
                        </div>
                        <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full {{ $data['subscription']['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/10 text-rose-600' }}">
                            {{ $data['subscription']['status_label'] }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[10px] pt-1 border-t border-clinic-border/40">
                        <div>
                            <span class="text-clinic-muted block font-medium">الدورية والمبلغ:</span>
                            <span class="font-bold text-clinic-text font-mono">{{ $data['subscription']['billing_cycle'] }} — {{ number_format($data['subscription']['amount']) }} ج.م</span>
                        </div>
                        <div>
                            <span class="text-clinic-muted block font-medium">المدة المتبقية:</span>
                            <span class="font-bold text-clinic-text font-mono">{{ $data['subscription']['days_remaining'] }} يوم</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div>
                            <span class="text-clinic-muted block font-medium">تاريخ البداية:</span>
                            <span class="font-mono text-clinic-text font-bold" dir="ltr">{{ $data['subscription']['starts_at'] }}</span>
                        </div>
                        <div>
                            <span class="text-clinic-muted block font-medium">تاريخ الانتهاء:</span>
                            <span class="font-mono text-clinic-text font-bold" dir="ltr">{{ $data['subscription']['ends_at'] }}</span>
                        </div>
                    </div>
                </div>

                <p class="text-[9px] text-clinic-muted font-medium leading-relaxed">
                    * ملاحظة: ترقية الباقة وتجديد الفواتير يتم إدارتها بالكامل من خلال لوحة إدارة المنصة (Master Dashboard).
                </p>
            </div>

            {{-- 3. الميزات المفعّلة للعيادة (Features - قراءة فقط) --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-emerald-600 text-lg">verified</span>
                        <h3 class="text-xs font-black text-clinic-text">الميزات المفعّلة للعيادة (Features)</h3>
                    </div>
                    <span class="text-[9px] font-bold bg-slate-500/10 text-clinic-muted px-2 py-0.5 rounded-md">قراءة فقط</span>
                </div>

                <div class="space-y-2">
                    @forelse ($data['features'] as $feat)
                        <div class="bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/60 flex items-start justify-between gap-2.5">
                            <div class="space-y-0.5 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <h4 class="text-[11px] font-black text-clinic-text">{{ $feat['name'] }}</h4>
                                </div>
                                <p class="text-[9px] text-clinic-muted font-medium leading-relaxed pr-3">{{ $feat['description'] }}</p>
                            </div>
                            <span class="text-[9px] font-mono font-bold bg-clinic-card text-clinic-muted border border-clinic-border/70 px-2 py-0.5 rounded-md shrink-0">
                                {{ $feat['key'] }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-clinic-muted text-center py-3">لا توجد ميزات نشطة حالياً.</p>
                    @endforelse
                </div>

                <p class="text-[9px] text-clinic-muted font-medium leading-relaxed">
                    * تفعيل أو إضافة ميزات جديدة لعيادتك متاح للتعديل حصرياً من قبل مسؤولي المنصة عبر Master Dashboard.
                </p>
            </div>

        </div>
    </div>
</x-mobile.layout>
