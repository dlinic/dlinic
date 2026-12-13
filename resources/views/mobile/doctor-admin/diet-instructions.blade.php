<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('إرشادات الرعاية والتعليمات الغذائية |') }} {{ $data['patient']['name'] }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
         x-data="{
            category: 'الحمية والتغذية',
            color: 'emerald',
            title: '',
            summary: '',
            tips: '',
            applyPreset(pTitle, pCat, pSummary, pTips, pColor) {
                this.title = pTitle;
                this.category = pCat;
                this.summary = pSummary;
                this.tips = pTips;
                this.color = pColor;
            }
         }">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.patients.emr', $data['patient']['id'])" 
            :title="__('التعليمات الغذائية والطبية')" 
            :subtitle="__('خطة الرعاية والتوصيات العلاجية الخاصة بالمريض')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-32 text-start flex-1 overflow-y-auto hide-scrollbar">

            {{-- رسائل التنبيه والنجاح --}}
            @if (session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center gap-2 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- 🌟 1. Patient Brief Profile Card -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center font-black text-lg">
                        {{ mb_substr($data['patient']['name'], 0, 1, 'UTF-8') }}
                    </div>
                    <div class="space-y-0.5">
                        <h2 class="text-xs font-black text-clinic-text">{{ $data['patient']['name'] }}</h2>
                        <div class="flex items-center gap-2 text-[10px] text-clinic-muted font-mono font-bold">
                            <span>{{ $data['patient']['age'] }}</span>
                            <span>•</span>
                            <span>{{ $data['patient']['gender_label'] }}</span>
                            <span>•</span>
                            <span>{{ $data['patient']['phone'] }}</span>
                        </div>
                    </div>
                </div>

                <a href="{{ route('mobile.doctor-admin.patients.emr', $data['patient']['id']) }}" 
                   class="px-2.5 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border text-[10px] font-bold flex items-center gap-1 transition-colors">
                    <span class="material-symbols-outlined text-[15px]">clinical_notes</span>
                    <span>{{ __('الملف السريري EMR') }}</span>
                </a>
            </div>

            @php $canWriteDiet = \App\Support\DoctorAdminAccess::canWriteDietInstructions(); @endphp

            {{-- Only the doctor writes or deletes; other staff only read. --}}
            @if ($canWriteDiet)
            <!-- 🌟 2. Form: Add Customized Care & Diet Instruction -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2.5">
                    <span class="material-symbols-outlined text-[20px] text-clinic-primary">post_add</span>
                    <div>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('كتابة نصيحة أو تعليمات غذائية جديدة') }}</h3>
                        <p class="text-[10px] text-clinic-muted font-medium">{{ __('تُحفظ في ملف المريض وتظهر له مباشرة في شاشة التغذية والرعاية') }}</p>
                    </div>
                </div>

                <!-- نماذج جاهزة وسريعة للاختيار المباشر -->
                <div class="space-y-1.5">
                    <span class="text-[10px] font-black text-clinic-muted block">{{ __('نماذج جاهزة للاستخدام السريع:') }}</span>
                    <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-[10px] font-bold">
                        <button type="button" 
                                @click="applyPreset('حمية DASH لصحة القلب وضغط الدم', 'الحمية والتغذية', 'خفض الصوديوم إلى ملعقة صغيرة يومياً والإكثار من الخضروات والفواكه الطازجة.', 'تقليل الملح في الطعام\nالامتناع عن الأغذية المحفوظة والمعلبات\nشرب 2 إلى 3 لترات ماء يومياً\nتناول حفنة مكسرات غير مملحة يومياً', 'emerald')"
                                class="px-3 py-1 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25 whitespace-nowrap hover:bg-emerald-500/20 transition-colors cursor-pointer inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">nutrition</span>
                            <span>{{ __('حمية DASH للضغط') }}</span>
                        </button>

                        <button type="button" 
                                @click="applyPreset('حمية منخفضة المؤشر الجلايسيمي لمرضى السكري', 'الحمية والتغذية', 'التحكم في نسبة الكربوهيدرات والسكريات البسيطة لمنع ارتفاع السكر التراكمي.', 'الامتناع عن المشروبات الغازية والعصائر المحلاة\nاستبدال الخبز الأبيض بالحبوب الكاملة\nتناول وجبات صغيرة منتظمة كل 4 ساعات\nقياس السكر الصائم وعشوائي بانتظام', 'purple')"
                                class="px-3 py-1 rounded-xl bg-purple-500/10 text-purple-700 dark:text-purple-400 border border-purple-500/25 whitespace-nowrap hover:bg-purple-500/20 transition-colors cursor-pointer inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">bloodtype</span>
                            <span>{{ __('حمية السكري') }}</span>
                        </button>

                        <button type="button" 
                                @click="applyPreset('برنامج المشي والنشاط البدني التدريجي', 'النشاط البدني', 'تنشيط الدورة الدموية وتحسين كفاءة عضلة القلب دون إجهاد زائد.', 'المشي السريع لمدة 30 دقيقة يومياً\nالتوقف فوراً عند الشعور بضيق تنفس أو ألم صدري\nممارسة تمارين التمدد والإحماء قبل المشي\nشرب كوب ماء قبل وبعد التمرين', 'blue')"
                                class="px-3 py-1 rounded-xl bg-blue-500/10 text-blue-700 dark:text-blue-400 border border-blue-500/25 whitespace-nowrap hover:bg-blue-500/20 transition-colors cursor-pointer inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">directions_walk</span>
                            <span>{{ __('برنامج المشي والنشاط') }}</span>
                        </button>

                        <button type="button" 
                                @click="applyPreset('إرشادات الانتظام الدوائي ومحاذير الاستخدام', 'الأدوية والمكملات', 'تناول الأدوية في مواعيدها المحددة بدقة وعدم وقف أي دواء فجأة.', 'تناول جرعة الصباح بعد الإفطار بنصف ساعة\nعدم تكرار الجرعة في حال نسيانها إذا اقترب موعد الجرعة التالية\nحفظ الأدوية بعيداً عن الرطوبة وأشعة الشمس\nإبلاغ الطبيب عند ظهور أي طفح جلدي أو أعراض تحسسية', 'amber')"
                                class="px-3 py-1 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/25 whitespace-nowrap hover:bg-amber-500/20 transition-colors cursor-pointer inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">medication</span>
                            <span>{{ __('الالتزام بالأدوية') }}</span>
                        </button>
                    </div>
                </div>

                <form action="{{ route('mobile.doctor-admin.patients.diet-instructions.store', $data['patient']['id']) }}" method="POST" class="space-y-3 pt-1">
                    @csrf

                    {{-- التصنيف ولون الشارة --}}
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-clinic-muted block">{{ __('تصنيف التوجيه:') }}</label>
                            <select name="category" x-model="category" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary">
                                @foreach ($data['categories'] as $cat)
                                    <option value="{{ $cat }}">{{ __($cat) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-clinic-muted block">{{ __('السمة اللونية:') }}</label>
                            <select name="color" x-model="color" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary">
                                <option value="emerald">{{ __('أخضر زمردي (تغذية وصحة)') }}</option>
                                <option value="blue">{{ __('أزرق مائي (نشاط وحركة)') }}</option>
                                <option value="purple">{{ __('بنفسجي (أدوية ومكملات)') }}</option>
                                <option value="amber">{{ __('كهرماني (تنبيه ومتابعة)') }}</option>
                                <option value="rose">{{ __('وردي (محاذير طبية)') }}</option>
                            </select>
                        </div>
                    </div>

                    {{-- عنوان التوجيه --}}
                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('عنوان الخطة / التوجيه الطبي:') }}</label>
                        <input type="text" name="title" x-model="title" required placeholder="{{ __('مثال: تعليمات الحمية الغذائية لمرحلة ما بعد القسطرة') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                    </div>

                    {{-- ملخص موجز --}}
                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-clinic-muted block">{{ __('الملخص العام للتوصية:') }}</label>
                        <input type="text" name="summary" x-model="summary" placeholder="{{ __('مثال: الامتناع عن الدهون المهدرجة وزيادة الألياف الذائبة.') }}" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                    </div>

                    {{-- قائمة الإرشادات التفصيلية (Checklist Items) --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="text-[10px] font-black text-clinic-muted block">{{ __('عناصر قائمة الالتزام (كل سطر = مهمة يتابعها المريض):') }}</label>
                            <span class="text-[9px] text-clinic-muted">{{ __('افصل بين البنود بسطر جديد (Enter)') }}</span>
                        </div>
                        <textarea name="tips" x-model="tips" rows="4" 
                                  placeholder="{{ __('البند الأول: شرب 2.5 لتر ماء يومياً&#10;البند الثاني: الامتناع التام عن المقليات&#10;البند الثالث: المشي 20 دقيقة عصراً') }}"
                                  class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                    </div>

                    @if ($bilingualContentEnabled ?? false)
                        <div class="space-y-2 rounded-2xl border border-dashed border-clinic-border/70 p-2.5 bg-clinic-bg-subtle/40">
                            <div class="space-y-1">
                                <label for="diet-category-en" class="text-[10px] font-black text-clinic-muted flex items-center justify-between">
                                    <span>{{ __('تصنيف التوجيه بالإنجليزية') }}</span>
                                    <span class="text-[9px] font-normal">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="diet-category-en" name="category_en" dir="ltr" maxlength="100" placeholder="English category"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-start text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                            <div class="space-y-1">
                                <label for="diet-title-en" class="text-[10px] font-black text-clinic-muted flex items-center justify-between">
                                    <span>{{ __('عنوان التوجيه بالإنجليزية') }}</span>
                                    <span class="text-[9px] font-normal">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="diet-title-en" name="title_en" dir="ltr" maxlength="255" placeholder="English title"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-start text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                            <div class="space-y-1">
                                <label for="diet-summary-en" class="text-[10px] font-black text-clinic-muted flex items-center justify-between">
                                    <span>{{ __('الملخص بالإنجليزية') }}</span>
                                    <span class="text-[9px] font-normal">{{ __('اختياري — English') }}</span>
                                </label>
                                <input type="text" id="diet-summary-en" name="summary_en" dir="ltr" maxlength="1000" placeholder="English summary"
                                       class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs text-start text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                            <div class="space-y-1">
                                <label for="diet-tips-en" class="text-[10px] font-black text-clinic-muted flex items-center justify-between">
                                    <span>{{ __('عناصر الالتزام بالإنجليزية (كل سطر = بند)') }}</span>
                                    <span class="text-[9px] font-normal">{{ __('اختياري — English') }}</span>
                                </label>
                                <textarea id="diet-tips-en" name="tips_en" dir="ltr" rows="3" placeholder="One item per line"
                                          class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs text-start text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none leading-relaxed"></textarea>
                            </div>
                        </div>
                    @endif

                    <div class="pt-2">
                        <button type="submit" 
                                class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 px-4 rounded-xl shadow-xs transition-all flex items-center justify-center gap-2 active:scale-98 cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">save</span>
                            <span>{{ __('حفظ التعليمات وإضافتها لملف المريض') }}</span>
                        </button>
                    </div>
                </form>
            </div>
            @endif

            <!-- 🌟 3. List of Active Care & Diet Instructions for Patient -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">checklist</span>
                        <h3 class="text-xs font-black text-clinic-text">{{ __('التعليمات والإرشادات المسجلة حالياً') }}</h3>
                    </div>
                    <span class="text-[10px] font-mono font-bold bg-clinic-bg-subtle text-clinic-muted px-2 py-0.5 rounded-lg border border-clinic-border">
                        {{ __('إجمالي:') }} {{ count($data['instructions']) }}
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse ($data['instructions'] as $plan)
                        <div class="p-3.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 space-y-2.5 text-start">
                            <div class="flex items-start justify-between gap-3 border-b border-clinic-border/50 pb-2">
                                <div class="space-y-0.5 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-{{ $plan['color'] ?? 'emerald' }}-500/10 text-{{ $plan['color'] ?? 'emerald' }}-700 dark:text-{{ $plan['color'] ?? 'emerald' }}-400 border border-{{ $plan['color'] ?? 'emerald' }}-500/20">
                                            {{ $plan['category'] ?? __('إرشادات عامة') }}
                                        </span>
                                        <span class="text-[9px] font-mono text-clinic-muted">{{ $plan['created_date'] ?? '' }}</span>
                                    </div>
                                    <h4 class="text-xs font-black text-clinic-text pt-0.5">{{ $plan['title'] }}</h4>
                                </div>

                                @if ($canWriteDiet)
                                <form action="{{ route('mobile.doctor-admin.patients.diet-instructions.destroy', ['id' => $data['patient']['id'], 'instructionId' => $plan['id']]) }}" 
                                      method="POST" 
                                      data-app-confirm="{{ __('هل أنت متأكد من حذف هذا التوجيه الطبي من ملف المريض؟') }}" data-app-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-500/10 transition-colors cursor-pointer" title="{{ __('حذف التوجيه') }}">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                                @endif
                            </div>

                            @if (!empty($plan['summary']))
                                <p class="text-[11px] text-clinic-muted leading-relaxed">{{ $plan['summary'] }}</p>
                            @endif

                            @if (!empty($plan['tips']) && is_array($plan['tips']))
                                <div class="space-y-1 pt-1 border-t border-clinic-border/40">
                                    <span class="text-[9px] font-bold text-clinic-muted block">{{ __('بنود الالتزام اليومي للمريض:') }}</span>
                                    <div class="space-y-1">
                                        @foreach ($plan['tips'] as $tip)
                                            <div class="flex items-center gap-2 text-[11px] font-bold text-clinic-text">
                                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">check_circle</span>
                                                <span>{{ $tip }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="text-[9px] text-clinic-muted pt-1 border-t border-clinic-border/40 flex items-center justify-between">
                                <span>{{ __('الطبيب المعالج:') }} {{ $plan['doctor_name'] ?? $data['doctor_name'] }}</span>
                                <span class="font-mono">ID: {{ $plan['id'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 rounded-2xl bg-clinic-bg-subtle border border-dashed border-clinic-border text-center text-xs text-clinic-muted space-y-1">
                            <span class="material-symbols-outlined text-[28px] text-clinic-muted/60 block">edit_note</span>
                            <span>{{ __('لا توجد تعليمات غذائية أو نصائح دوائية مخصصة لهذا المريض حتى الآن.') }}</span>
                            <span class="text-[10px] text-clinic-muted block">{{ __('استخدم النموذج أعلاه أو اضغط على أحد النماذج الجاهزة للإضافة الفورية.') }}</span>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
