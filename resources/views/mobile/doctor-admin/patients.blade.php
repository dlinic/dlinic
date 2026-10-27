<x-mobile.layout :activeTab="'patients'">
    <x-slot:title>دليل وسجل ملفات {{ $data['is_pediatric'] ? 'الأطفال' : 'المرضى' }} | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="$data['is_pediatric'] ? 'سجل ملفات الأطفال' : 'سجل ملفات المرضى'" :subtitle="$data['is_pediatric'] ? 'دليل المرضى وسجلات النمو والتطعيمات' : 'دليل المرضى والسجلات الطبية الشاملة'" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Sticky Search & Quick Filter Bar -->
        <div class="px-4 pt-3 pb-2 space-y-2.5 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <!-- Search bar -->
            <div class="relative">
                <input type="text" id="patient-search-input" placeholder="{{ $data['is_pediatric'] ? 'ابحث باسم الطفل، رقم الهاتف، أو كود الملف (PT)...' : 'ابحث باسم المريض، رقم الهاتف، أو كود الملف (PT)...' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl pr-10 pl-10 py-2.5 text-xs font-bold text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary transition-all text-right" />
                <span class="material-symbols-outlined absolute right-3.5 top-1/2 -translate-y-1/2 text-clinic-muted text-[18px]">search</span>
                <button type="button" id="clear-search-btn" class="hidden absolute left-3 top-1/2 -translate-y-1/2 text-clinic-muted hover:text-clinic-text text-xs p-1">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
            </div>

            <!-- Filter chips -->
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-right" id="patient-filter-chips">
                <button type="button" data-filter="all" class="patient-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                    <span>{{ $data['is_pediatric'] ? 'جميع الأطفال' : 'جميع المرضى' }}</span>
                    <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['total_patients'] }})</span>
                </button>
                @if ($data['is_pediatric'])
                    <button type="button" data-filter="newborn" class="patient-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>حديثو الولادة</span>
                        <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['new_this_month'] ?? 36 }})</span>
                    </button>
                    <button type="button" data-filter="vaccine" class="patient-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>تطعيمات مستحقة</span>
                        <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['vaccine_due_count'] ?? 12 }})</span>
                    </button>
                    <button type="button" data-filter="allergy" class="patient-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>حساسية صدر وجلد</span>
                        <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['chronic_followup_count'] ?? 19 }})</span>
                    </button>
                @else
                    <button type="button" data-filter="new" class="patient-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>كشوفات جديدة</span>
                        <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['new_this_month'] ?? 28 }})</span>
                    </button>
                    <button type="button" data-filter="followup" class="patient-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>متابعات دورية</span>
                        <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['chronic_followup_count'] ?? 14 }})</span>
                    </button>
                    <button type="button" data-filter="special" class="patient-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>حالات خاصة</span>
                        <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['today_visits_count'] ?? 12 }})</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- 🔹 Main Scrollable List Area -->
        <div class="p-4 space-y-3.5 pb-32 text-right">
            <!-- Summary KPI Strip -->
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <p class="text-[9px] font-bold text-clinic-muted">إجمالي الملفات</p>
                    <p class="text-base font-extrabold text-clinic-primary font-mono mt-0.5">{{ $data['total_patients'] }}</p>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <p class="text-[9px] font-bold text-clinic-muted">{{ $data['is_pediatric'] ? 'تطعيم مستحق' : 'كشوفات جديدة' }}</p>
                    <p class="text-base font-extrabold text-amber-500 font-mono mt-0.5">{{ $data['is_pediatric'] ? $data['vaccine_due_count'] : ($data['new_this_month'] ?? 28) }}</p>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center shadow-2xs">
                    <p class="text-[9px] font-bold text-clinic-muted">{{ $data['is_pediatric'] ? 'متابعة حساسية' : 'متابعة دورية' }}</p>
                    <p class="text-base font-extrabold text-rose-500 font-mono mt-0.5">{{ $data['chronic_followup_count'] }}</p>
                </div>
            </div>

            <!-- Action Bar: Add Patient Button -->
            <div class="flex items-center justify-between px-1">
                <p class="text-[11px] font-bold text-clinic-muted">قائمة سجلات {{ $data['is_pediatric'] ? 'الأطفال المسجلين' : 'المرضى المسجلين' }}</p>
                <button type="button" onclick="openAddPatientModal()" class="flex items-center gap-1 text-[11px] font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary/20 px-3 py-1.5 rounded-xl transition-all">
                    <span class="material-symbols-outlined text-[15px]">person_add</span>
                    <span>{{ $data['is_pediatric'] ? 'ملف طفل جديد' : 'ملف مريض جديد' }}</span>
                </button>
            </div>

            <!-- Patient Cards Container -->
            <div class="space-y-3" id="patients-container">
                @foreach ($data['patients'] as $patient)
                    @php
                        $filterCat = 'all';
                        if ($data['is_pediatric']) {
                            if (str_contains($patient['tag'], 'حديث')) $filterCat = 'newborn';
                            elseif (str_contains($patient['tag'], 'تطعيم')) $filterCat = 'vaccine';
                            elseif (str_contains($patient['tag'], 'حساسية') || str_contains($patient['tag'], 'عاجلة')) $filterCat = 'allergy';
                        } else {
                            if (str_contains($patient['tag'], 'جديد')) $filterCat = 'new';
                            elseif (str_contains($patient['tag'], 'متابعة') || str_contains($patient['tag'], 'دورية')) $filterCat = 'followup';
                            elseif (str_contains($patient['tag'], 'خاصة') || str_contains($patient['tag'], 'عاجلة')) $filterCat = 'special';
                        }
                    @endphp
                    <div class="patient-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right"
                         data-category="{{ $filterCat }}"
                         data-name="{{ strtolower($patient['name']) }}"
                         data-id="{{ strtolower($patient['id']) }}"
                         data-phone="{{ $patient['phone'] }}">
                        
                        <!-- Header: Avatar, Name, Code & Tag -->
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5">
                                @php
                                    $isMale = in_array($patient['gender'], ['boy', 'man']);
                                    $avatarIcon = match($patient['gender']) {
                                        'boy' => 'boy',
                                        'girl' => 'girl',
                                        'woman' => 'female',
                                        default => 'person',
                                    };
                                    $avatarClasses = $isMale ? 'bg-clinic-primary-soft text-clinic-primary' : 'bg-pink-500/10 text-pink-600 dark:text-pink-400';
                                @endphp
                                <div class="w-11 h-11 rounded-2xl {{ $avatarClasses }} flex items-center justify-center shrink-0 border border-current/10">
                                    <span class="material-symbols-outlined text-[24px]">{{ $avatarIcon }}</span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="font-extrabold text-xs text-clinic-text">{{ $patient['name'] }}</h3>
                                        <span class="text-[9px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60">{{ $patient['id'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-[10px] text-clinic-muted font-medium mt-0.5">
                                        <span>{{ $patient['parent_name'] }}</span>
                                        <span>•</span>
                                        <span class="font-mono text-[9px]">{{ $patient['age'] }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Tag Badge -->
                            <span class="text-[9px] font-extrabold px-2.5 py-1 rounded-full whitespace-nowrap
                                @if($patient['tag_color'] === 'amber') bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20
                                @elseif($patient['tag_color'] === 'rose') bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20
                                @elseif($patient['tag_color'] === 'teal') bg-teal-500/10 text-teal-600 dark:text-teal-400 border border-teal-500/20
                                @elseif($patient['tag_color'] === 'blue') bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20
                                @else bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 @endif">
                                {{ $patient['tag'] }}
                            </span>
                        </div>

                        <!-- Vitals Grid (Weight, Height, Head Circ, Blood Type) -->
                        <div class="grid grid-cols-4 gap-1.5 p-2 bg-clinic-bg-subtle/80 rounded-2xl border border-clinic-border/60 text-center">
                            <div>
                                <span class="text-[8px] font-bold text-clinic-muted block">الوزن</span>
                                <span class="text-[10px] font-extrabold text-clinic-text font-mono">{{ $patient['weight'] }}</span>
                            </div>
                            <div>
                                <span class="text-[8px] font-bold text-clinic-muted block">الطول</span>
                                <span class="text-[10px] font-extrabold text-clinic-text font-mono">{{ $patient['height'] }}</span>
                            </div>
                            <div>
                                <span class="text-[8px] font-bold text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'محيط الرأس' : 'ضغط الدم' }}</span>
                                <span class="text-[10px] font-extrabold text-clinic-text font-mono">{{ !empty($data['is_pediatric']) ? ($patient['head_circ'] ?? '-') : ($patient['blood_pressure'] ?? '120/80') }}</span>
                            </div>
                            <div>
                                <span class="text-[8px] font-bold text-clinic-muted block">الفصيلة</span>
                                <span class="text-[10px] font-extrabold text-clinic-primary font-mono">{{ $patient['blood_type'] }}</span>
                            </div>
                        </div>

                        <!-- Allergy & Clinical Warnings -->
                        @if (!empty($patient['allergies']) && $patient['allergies'][0] !== 'لا يوجد' && $patient['allergies'][0] !== 'لا يوجد حتى الآن')
                            <div class="p-2 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-start gap-1.5 text-right">
                                <span class="material-symbols-outlined text-rose-500 text-[14px] shrink-0 mt-0.5">warning</span>
                                <div>
                                    <span class="text-[9px] font-extrabold text-rose-600 dark:text-rose-400">حساسية موثقة: </span>
                                    <span class="text-[9px] font-bold text-clinic-text">{{ implode('، ', $patient['allergies']) }}</span>
                                </div>
                            </div>
                        @endif

                        <!-- Last Visit & Clinical Summary -->
                        <div class="space-y-1 text-right">
                            <div class="flex items-center gap-1 text-[10px] text-clinic-muted">
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary">event_note</span>
                                <span class="font-bold">آخر زيارة:</span>
                                <span class="text-clinic-text">{{ $patient['last_visit'] }}</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted leading-relaxed line-clamp-2 bg-clinic-bg-subtle/50 p-2 rounded-xl border border-clinic-border/40">
                                <span class="font-bold text-clinic-text">ملاحظات الطبيب: </span>{{ $patient['notes'] }}
                            </p>
                        </div>

                        <!-- Card Action Buttons -->
                        <div class="pt-1 border-t border-clinic-border/60 flex items-center justify-between gap-1.5">
                            <button type="button" onclick="openPatientDossier('{{ $patient['id'] }}', '{{ $patient['name'] }}', '{{ $patient['age'] }}', '{{ $patient['weight'] }}', '{{ $patient['blood_type'] }}', '{{ $patient['parent_name'] }}', '{{ $patient['phone'] }}', '{{ $patient['chronic_condition'] }}', '{{ implode(',', $patient['allergies']) }}', '{{ $patient['vaccines_status'] }}', '{{ $patient['next_vaccine'] }}', '{{ $patient['notes'] }}', {{ $patient['prescriptions_count'] }})" class="flex-1 py-2 px-2.5 rounded-xl bg-clinic-primary text-white text-[10px] font-extrabold flex items-center justify-center gap-1 shadow-2xs hover:opacity-90 transition-all cursor-pointer">
                                <span class="material-symbols-outlined text-[14px]">folder_shared</span>
                                <span>السجل الشامل</span>
                            </button>

                            <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="py-2 px-2.5 rounded-xl bg-clinic-primary-soft text-clinic-primary text-[10px] font-extrabold flex items-center justify-center gap-1 hover:bg-clinic-primary/20 transition-all">
                                <span class="material-symbols-outlined text-[14px]">edit_note</span>
                                <span>روشتة</span>
                            </a>

                            <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="py-2 px-2.5 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 text-[10px] font-bold flex items-center justify-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">chat</span>
                            </a>

                            <a href="tel:{{ $patient['phone'] }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-emerald-600 dark:text-emerald-400 border border-clinic-border/60 flex items-center justify-center hover:bg-emerald-500/10 transition-all">
                                <span class="material-symbols-outlined text-[15px]">call</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Empty Search State -->
            <div id="no-patients-found" class="hidden text-center py-12 space-y-3 bg-clinic-card rounded-3xl border border-dashed border-clinic-border p-6">
                <div class="w-12 h-12 rounded-full bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">person_search</span>
                </div>
                <div class="space-y-1">
                    <h4 class="font-extrabold text-xs text-clinic-text">لم يتم العثور على أي {{ $data['is_pediatric'] ? 'طفل' : 'مريض' }} مطابق</h4>
                    <p class="text-[10px] text-clinic-muted">تأكد من كتابة الاسم أو رقم الهاتف أو كود الملف بشكل صحيح.</p>
                </div>
                <button type="button" onclick="resetFilters()" class="text-[10px] font-bold text-clinic-primary bg-clinic-primary-soft px-3 py-1.5 rounded-xl">
                    إعادة ضبط الفلاتر
                </button>
            </div>
        </div>

        <!-- 🔹 Patient Full Dossier Bottom Sheet Modal -->
        <div id="patient-dossier-modal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card rounded-t-3xl border-t border-clinic-border max-h-[92vh] flex flex-col transform translate-y-full transition-transform duration-300 text-right overflow-hidden shadow-2xl">
                <!-- Modal Drag handle & Header -->
                <div class="p-4 border-b border-clinic-border/60 flex-shrink-0 bg-clinic-card">
                    <div class="w-12 h-1 bg-clinic-muted/30 rounded-full mx-auto mb-3"></div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div id="dossier-avatar" class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[22px]">{{ $data['is_pediatric'] ? 'child_care' : 'person' }}</span>
                            </div>
                            <div>
                                <h3 id="dossier-name" class="font-extrabold text-sm text-clinic-text">{{ $data['is_pediatric'] ? 'اسم الطفل' : 'اسم المريض' }}</h3>
                                <p id="dossier-sub" class="text-[10px] text-clinic-muted font-mono">PT-2026-000</p>
                            </div>
                        </div>
                        <button type="button" onclick="closePatientDossier()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>

                    <!-- Dossier Tab Switcher -->
                    <div class="flex items-center gap-1 mt-3 bg-clinic-bg-subtle p-1 rounded-2xl border border-clinic-border/60">
                        @if ($data['is_pediatric'])
                            <button type="button" onclick="switchDossierTab('growth')" id="tab-btn-growth" class="dossier-tab-btn flex-1 py-1.5 text-[10px] font-extrabold rounded-xl bg-clinic-primary text-white shadow-xs transition-all">
                                منحنى النمو WHO
                            </button>
                            <button type="button" onclick="switchDossierTab('vaccines')" id="tab-btn-vaccines" class="dossier-tab-btn flex-1 py-1.5 text-[10px] font-extrabold rounded-xl text-clinic-muted hover:text-clinic-text transition-all">
                                جدول التطعيمات
                            </button>
                        @else
                            <button type="button" onclick="switchDossierTab('growth')" id="tab-btn-growth" class="dossier-tab-btn flex-1 py-1.5 text-[10px] font-extrabold rounded-xl bg-clinic-primary text-white shadow-xs transition-all">
                                العلامات الحيوية
                            </button>
                            <button type="button" onclick="switchDossierTab('vaccines')" id="tab-btn-vaccines" class="dossier-tab-btn flex-1 py-1.5 text-[10px] font-extrabold rounded-xl text-clinic-muted hover:text-clinic-text transition-all">
                                السجل الطبي
                            </button>
                        @endif
                        <button type="button" onclick="switchDossierTab('rx-history')" id="tab-btn-rx-history" class="dossier-tab-btn flex-1 py-1.5 text-[10px] font-extrabold rounded-xl text-clinic-muted hover:text-clinic-text transition-all">
                            الروشتات السابقة
                        </button>
                    </div>
                </div>

                <!-- Modal Tab Body -->
                <div class="flex-1 overflow-y-auto p-4 space-y-3.5 hide-scrollbar">
                    <!-- Tab 1: Growth Chart & Vitals -->
                    <div id="tab-content-growth" class="space-y-3">
                        <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-2">
                            <div class="flex items-center justify-between text-xs font-bold text-clinic-text">
                                <span>{{ $data['is_pediatric'] ? 'مؤشرات النمو الحالية (Percentiles)' : 'العلامات والمؤشرات الحيوية' }}</span>
                                <span class="text-[10px] font-mono text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md">طبيعي ومستقر</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-center pt-1">
                                <div class="p-2 rounded-xl bg-clinic-card border border-clinic-border">
                                    <span class="text-[9px] text-clinic-muted block font-bold">الوزن</span>
                                    <span id="dossier-weight" class="text-xs font-mono font-extrabold text-clinic-text">16.5 كجم</span>
                                </div>
                                <div class="p-2 rounded-xl bg-clinic-card border border-clinic-border">
                                    <span class="text-[9px] text-clinic-muted block font-bold">فصيلة الدم</span>
                                    <span id="dossier-blood" class="text-xs font-mono font-extrabold text-clinic-primary">O+</span>
                                </div>
                                <div class="p-2 rounded-xl bg-clinic-card border border-clinic-border">
                                    <span class="text-[9px] text-clinic-muted block font-bold">الحساسية</span>
                                    <span id="dossier-allergies" class="text-[9px] font-bold text-rose-500 truncate block">سلفا</span>
                                </div>
                            </div>
                        </div>

                        <!-- WHO Curve Simulation Visual (Shown for pediatric or generic health gauge) -->
                        <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border space-y-2">
                            <div class="flex items-center justify-between text-[11px] font-bold">
                                <span class="text-clinic-text">{{ $data['is_pediatric'] ? 'منحنى نمو الوزن بالنسبة للعمر (WHO Growth Standards)' : 'مؤشر كتلة الجسم واستقرار العلامات الحيوية' }}</span>
                                <span class="text-[9px] text-clinic-muted font-mono">{{ $data['is_pediatric'] ? '0 - 5 سنوات' : 'معايير منظمة الصحة' }}</span>
                            </div>
                            <div class="h-28 bg-clinic-bg-subtle/80 rounded-xl border border-clinic-border/60 relative flex items-end p-2 justify-between overflow-hidden">
                                <!-- Background curve guide lines -->
                                <div class="absolute inset-0 flex flex-col justify-between p-2 pointer-events-none opacity-20">
                                    <div class="border-b border-dashed border-clinic-text w-full"></div>
                                    <div class="border-b border-dashed border-clinic-text w-full"></div>
                                    <div class="border-b border-dashed border-clinic-text w-full"></div>
                                </div>
                                <!-- Interactive visual milestone bars -->
                                <div class="flex flex-col items-center gap-1 z-10 w-8">
                                    <div class="w-2.5 bg-blue-300 rounded-t-sm h-7"></div>
                                    <span class="text-[7px] font-mono text-clinic-muted">{{ $data['is_pediatric'] ? 'ولادة' : 'السابق' }}</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 z-10 w-8">
                                    <div class="w-2.5 bg-blue-400 rounded-t-sm h-11"></div>
                                    <span class="text-[7px] font-mono text-clinic-muted">{{ $data['is_pediatric'] ? '6 ش' : 'قبل 3ش' }}</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 z-10 w-8">
                                    <div class="w-2.5 bg-blue-500 rounded-t-sm h-14"></div>
                                    <span class="text-[7px] font-mono text-clinic-muted">{{ $data['is_pediatric'] ? 'سنة' : 'قبل شهر' }}</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 z-10 w-8">
                                    <div class="w-2.5 bg-blue-600 rounded-t-sm h-18"></div>
                                    <span class="text-[7px] font-mono text-clinic-muted">{{ $data['is_pediatric'] ? 'سنتين' : 'آخر فحص' }}</span>
                                </div>
                                <div class="flex flex-col items-center gap-1 z-10 w-8">
                                    <div class="w-2.5 bg-clinic-primary rounded-t-sm h-22 ring-2 ring-clinic-primary/30"></div>
                                    <span class="text-[7px] font-mono font-bold text-clinic-primary">الآن</span>
                                </div>
                            </div>
                            <p class="text-[9px] text-clinic-muted leading-tight">
                                {{ $data['is_pediatric'] ? 'مؤشر كتلة الجسم ونمو الوزن يتطابق مع المعايير الذهبية لمنظمة الصحة العالمية لمنطقة الشرق الأوسط.' : 'المؤشرات الحيوية وفحص القياسات العامة تتطابق مع المعايير الصحية السليمة.' }}
                            </p>
                        </div>

                        <!-- Doctor Clinical Invariants Card -->
                        <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1">
                            <span class="text-[10px] font-bold text-clinic-text block">التشخيص والملاحظات السريرية:</span>
                            <p id="dossier-condition" class="text-[10px] text-clinic-muted leading-relaxed">متابعة وقائية مستمرة.</p>
                        </div>
                    </div>

                    <!-- Tab 2: Vaccines or Health History Checklist -->
                    <div id="tab-content-vaccines" class="hidden space-y-2.5">
                        <div class="p-2.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-between text-right">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-amber-500 text-[18px]">{{ $data['is_pediatric'] ? 'vaccines' : 'calendar_month' }}</span>
                                <div>
                                    <span class="text-[10px] font-extrabold text-amber-700 dark:text-amber-300 block">{{ $data['is_pediatric'] ? 'التطعيم القادم:' : 'الإجراء / المتابعة القادمة:' }}</span>
                                    <span id="dossier-next-vaccine" class="text-[9px] text-clinic-text font-bold">جرعة منشطة</span>
                                </div>
                            </div>
                            <button type="button" onclick="showToast('تم إرسال تذكير بالموعد عبر واتساب')" class="text-[9px] font-bold bg-amber-500 text-white px-2.5 py-1 rounded-xl">
                                إرسال تذكير
                            </button>
                        </div>

                        <div class="space-y-2">
                            @if ($data['is_pediatric'])
                                <div class="flex items-center justify-between p-2.5 bg-clinic-bg-subtle/60 rounded-xl border border-clinic-border/50 text-[10px]">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-emerald-500 text-[16px]">check_circle</span>
                                        <span class="font-bold text-clinic-text">تطعيم الولادة (الدرن + شلل الأطفال 0 + كبدي B)</span>
                                    </div>
                                    <span class="text-[9px] font-mono text-clinic-muted">تم أخذها</span>
                                </div>
                                <div class="flex items-center justify-between p-2.5 bg-clinic-bg-subtle/60 rounded-xl border border-clinic-border/50 text-[10px]">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-emerald-500 text-[16px]">check_circle</span>
                                        <span class="font-bold text-clinic-text">تطعيم الشهرين (الخماسي + شلل الأطفال + الروتا 1)</span>
                                    </div>
                                    <span class="text-[9px] font-mono text-clinic-muted">تم أخذها</span>
                                </div>
                                <div class="flex items-center justify-between p-2.5 bg-clinic-bg-subtle/60 rounded-xl border border-clinic-border/50 text-[10px]">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-emerald-500 text-[16px]">check_circle</span>
                                        <span class="font-bold text-clinic-text">تطعيم 4 أشهر (الخماسي + شلل + المكورات الرئوية)</span>
                                    </div>
                                    <span class="text-[9px] font-mono text-clinic-muted">تم أخذها</span>
                                </div>
                                <div class="flex items-center justify-between p-2.5 bg-clinic-bg-subtle/60 rounded-xl border border-clinic-border/50 text-[10px]">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-amber-500 text-[16px]">pending</span>
                                        <span class="font-bold text-clinic-text">تطعيم السنة (الحصبة والنكاف MMR 1 + الجديري 1)</span>
                                    </div>
                                    <span class="text-[9px] font-bold text-amber-600 dark:text-amber-400">مطلوب توثيقه</span>
                                </div>
                            @else
                                <div class="flex items-center justify-between p-2.5 bg-clinic-bg-subtle/60 rounded-xl border border-clinic-border/50 text-[10px]">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-emerald-500 text-[16px]">check_circle</span>
                                        <span class="font-bold text-clinic-text">الفحص الشامل وتاريخ الأمراض المزمنة</span>
                                    </div>
                                    <span class="text-[9px] font-mono text-clinic-muted">موثق</span>
                                </div>
                                <div class="flex items-center justify-between p-2.5 bg-clinic-bg-subtle/60 rounded-xl border border-clinic-border/50 text-[10px]">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-emerald-500 text-[16px]">check_circle</span>
                                        <span class="font-bold text-clinic-text">تحاليل وظائف الكبد والكلى وصورة الدم الكاملة</span>
                                    </div>
                                    <span class="text-[9px] font-mono text-clinic-muted">سليم</span>
                                </div>
                                <div class="flex items-center justify-between p-2.5 bg-clinic-bg-subtle/60 rounded-xl border border-clinic-border/50 text-[10px]">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-emerald-500 text-[16px]">check_circle</span>
                                        <span class="font-bold text-clinic-text">خطة العلاج والمتابعة الدورية بالعيادة</span>
                                    </div>
                                    <span class="text-[9px] font-mono text-clinic-muted">نشط</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Tab 3: Prescriptions History -->
                    <div id="tab-content-rx-history" class="hidden space-y-2.5">
                        <div class="p-3 bg-clinic-card rounded-2xl border border-clinic-border space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-clinic-text">روشتة كشف واستشارة</span>
                                <span class="text-[9px] font-mono text-clinic-muted">24 أكتوبر 2026</span>
                            </div>
                            <div class="text-[9px] text-clinic-muted space-y-1">
                                <div>• علاج أولي ومسكنات معتمدة بالجرعة المحددة</div>
                                <div>• متابعة مستمرة وفق تعليمات الطبيب المعالج</div>
                            </div>
                            <div class="pt-1 flex items-center justify-end gap-2">
                                <a href="{{ route('mobile.doctor-admin.printable-rx') }}" class="text-[9px] font-bold text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-lg">
                                    عرض وطباعة A5
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-3 bg-clinic-bg-subtle border-t border-clinic-border/60 flex items-center justify-between gap-2 flex-shrink-0">
                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="flex-1 py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl text-center shadow-xs">
                        كتابة روشتة جديدة لهذا {{ $data['is_pediatric'] ? 'الطفل' : 'المريض' }}
                    </a>
                    <button type="button" onclick="closePatientDossier()" class="px-4 py-2.5 bg-clinic-card border border-clinic-border text-clinic-text text-xs font-bold rounded-2xl">
                        إغلاق
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 Add Patient Bottom Sheet Modal -->
        <div id="add-patient-modal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card rounded-t-3xl border-t border-clinic-border max-h-[90vh] flex flex-col transform translate-y-full transition-transform duration-300 text-right overflow-hidden shadow-2xl">
                <div class="p-4 border-b border-clinic-border/60 flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-clinic-primary text-[20px]">person_add</span>
                        <h3 class="font-extrabold text-sm text-clinic-text">فتح ملف طبي جديد {{ $data['is_pediatric'] ? 'لطفل' : 'لمريض' }}</h3>
                    </div>
                    <button type="button" onclick="closeAddPatientModal()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="p-4 space-y-3 overflow-y-auto hide-scrollbar flex-1">
                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">{{ $data['is_pediatric'] ? 'اسم الطفل ثلاثي أو رباعي *' : 'اسم المريض ثلاثي أو رباعي *' }}</label>
                        <input type="text" id="new-patient-name" placeholder="{{ $data['is_pediatric'] ? 'مثال: يحيى كريم عبد الرحمن' : 'مثال: أحمد عبد الرحمن محمود' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">النوع *</label>
                            <select id="new-patient-gender" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                @if ($data['is_pediatric'])
                                    <option value="boy">ولد 👦</option>
                                    <option value="girl">بنت 👧</option>
                                @else
                                    <option value="man">ذكر 👨</option>
                                    <option value="woman">أنثى 👩</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">تاريخ الميلاد *</label>
                            <input type="date" id="new-patient-dob" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">الوزن (كجم)</label>
                            <input type="number" step="0.1" placeholder="12.5" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center font-mono" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">الطول (سم)</label>
                            <input type="number" placeholder="85" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center font-mono" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">فصيلة الدم</label>
                            <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-center">
                                <option>O+</option>
                                <option>A+</option>
                                <option>B+</option>
                                <option>AB+</option>
                                <option>غير محدد</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">{{ $data['is_pediatric'] ? 'اسم ولي الأمر' : 'المرافق / جهة الاتصال للطوارئ' }}</label>
                            <input type="text" id="new-patient-parent" placeholder="{{ $data['is_pediatric'] ? 'اسم الأب أو الأم' : 'اسم المرافق أو صلة القرابة' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-clinic-muted mb-1">رقم الهاتف (واتساب) *</label>
                            <input type="tel" id="new-patient-phone" placeholder="01xxxxxxxxx" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary font-mono" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-rose-500 mb-1">الحساسيات الدوائية والغذائية إن وجدت ⚠️</label>
                        <input type="text" placeholder="مثال: حساسية بنسلين، حساسية أدوية..." class="w-full bg-clinic-bg-subtle border border-rose-500/30 rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-rose-500" />
                    </div>
                </div>

                <div class="p-3 bg-clinic-bg-subtle border-t border-clinic-border/60 flex items-center justify-between gap-2 flex-shrink-0">
                    <button type="button" onclick="saveNewPatient()" class="flex-1 py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl shadow-xs">
                        حفظ وإنشاء الملف الطبي
                    </button>
                    <button type="button" onclick="closeAddPatientModal()" class="px-4 py-2.5 bg-clinic-card border border-clinic-border text-clinic-text text-xs font-bold rounded-2xl">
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
        const isPediatric = {{ $data['is_pediatric'] ? 'true' : 'false' }};

        // Global Modal and Tab Functions for Patients Page
        window.openPatientDossier = function (id, name, age, weight, blood, parent, phone, condition, allergies, vaccines, nextVaccine, notes, rxCount) {
            const dossierModal = document.getElementById('patient-dossier-modal');
            if (!dossierModal) return;
            const dossierCard = dossierModal.querySelector('div');

            const nameEl = document.getElementById('dossier-name');
            if (nameEl) nameEl.textContent = name;
            const subEl = document.getElementById('dossier-sub');
            if (subEl) subEl.textContent = id + ' • ' + age;
            const weightEl = document.getElementById('dossier-weight');
            if (weightEl) weightEl.textContent = weight;
            const bloodEl = document.getElementById('dossier-blood');
            if (bloodEl) bloodEl.textContent = blood;
            const allergiesEl = document.getElementById('dossier-allergies');
            if (allergiesEl) allergiesEl.textContent = allergies || 'لا يوجد';
            const conditionEl = document.getElementById('dossier-condition');
            if (conditionEl) conditionEl.textContent = condition + ' — ' + notes;
            const vaxEl = document.getElementById('dossier-next-vaccine');
            if (vaxEl) vaxEl.textContent = nextVaccine;

            window.switchDossierTab('growth');

            dossierModal.classList.remove('pointer-events-none', 'opacity-0');
            if (dossierCard) dossierCard.classList.remove('translate-y-full');
        };

        window.closePatientDossier = function () {
            const dossierModal = document.getElementById('patient-dossier-modal');
            if (!dossierModal) return;
            const dossierCard = dossierModal.querySelector('div');
            if (dossierCard) dossierCard.classList.add('translate-y-full');
            setTimeout(() => {
                dossierModal.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        };

        window.switchDossierTab = function (tab) {
            const tabs = ['growth', 'vaccines', 'rx-history'];
            tabs.forEach(t => {
                const btn = document.getElementById('tab-btn-' + t);
                const content = document.getElementById('tab-content-' + t);
                if (btn && content) {
                    if (t === tab) {
                        btn.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        btn.classList.remove('text-clinic-muted');
                        content.classList.remove('hidden');
                    } else {
                        btn.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                        btn.classList.add('text-clinic-muted');
                        content.classList.add('hidden');
                    }
                }
            });
        };

        window.openAddPatientModal = function () {
            const addModal = document.getElementById('add-patient-modal');
            if (!addModal) return;
            const addCard = addModal.querySelector('div');
            addModal.classList.remove('pointer-events-none', 'opacity-0');
            if (addCard) addCard.classList.remove('translate-y-full');
        };

        window.closeAddPatientModal = function () {
            const addModal = document.getElementById('add-patient-modal');
            if (!addModal) return;
            const addCard = addModal.querySelector('div');
            if (addCard) addCard.classList.add('translate-y-full');
            setTimeout(() => {
                addModal.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        };

        window.saveNewPatient = function () {
            const input = document.getElementById('new-patient-name');
            const parentInput = document.getElementById('new-patient-parent');
            const phoneInput = document.getElementById('new-patient-phone');
            const name = input ? input.value.trim() : '';
            if (!name) {
                if (window.showToast) window.showToast('يرجى كتابة اسم ' + (isPediatric ? 'الطفل' : 'المريض') + ' أولاً', 'warning');
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/mobile/doctor-admin/patients', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({
                    name: name,
                    parent_name: parentInput ? parentInput.value : '',
                    phone: phoneInput ? phoneInput.value : ''
                })
            }).then(r => r.json()).catch(() => {});

            window.closeAddPatientModal();
            if (window.showToast) window.showToast('تم فتح وحفظ ملف ' + (isPediatric ? 'الطفل' : 'المريض') + ' بنجاح وتوثيقه: ' + name, 'success');
        };

        (function () {
            function initPatientsPage() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const searchInput = root.querySelector('#patient-search-input');
                const clearBtn = root.querySelector('#clear-search-btn');
                const filterBtns = root.querySelectorAll('.patient-filter-btn');
                const patientCards = root.querySelectorAll('.patient-card');
                const noFoundBox = root.querySelector('#no-patients-found');

                if (!filterBtns.length && !patientCards.length) return;

                let currentFilter = 'all';

                function applyFilters() {
                    const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
                    if (clearBtn) {
                        if (query.length > 0) {
                            clearBtn.classList.remove('hidden');
                        } else {
                            clearBtn.classList.add('hidden');
                        }
                    }

                    let visibleCount = 0;

                    patientCards.forEach(card => {
                        const name = card.getAttribute('data-name') || '';
                        const id = card.getAttribute('data-id') || '';
                        const phone = card.getAttribute('data-phone') || '';
                        const category = card.getAttribute('data-category') || '';

                        const matchesQuery = query === '' || name.includes(query) || id.includes(query) || phone.includes(query);
                        const matchesFilter = currentFilter === 'all' || category === currentFilter;

                        if (matchesQuery && matchesFilter) {
                            card.classList.remove('hidden');
                            visibleCount++;
                        } else {
                            card.classList.add('hidden');
                        }
                    });

                    if (noFoundBox) {
                        if (visibleCount === 0) {
                            noFoundBox.classList.remove('hidden');
                        } else {
                            noFoundBox.classList.add('hidden');
                        }
                    }
                }

                if (searchInput) {
                    searchInput.oninput = applyFilters;
                }

                if (clearBtn) {
                    clearBtn.onclick = function () {
                        if (searchInput) {
                            searchInput.value = '';
                            applyFilters();
                            searchInput.focus();
                        }
                    };
                }

                filterBtns.forEach(btn => {
                    btn.onclick = function () {
                        filterBtns.forEach(b => {
                            b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                        currentFilter = this.getAttribute('data-filter') || 'all';
                        applyFilters();
                    };
                });

                window.resetFilters = function () {
                    if (searchInput) searchInput.value = '';
                    currentFilter = 'all';
                    if (filterBtns.length > 0) filterBtns[0].click();
                };
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPatientsPage);
            } else {
                initPatientsPage();
            }
            document.addEventListener('mobile:navigated', initPatientsPage);
        })();
    </script>
</x-mobile.layout>
