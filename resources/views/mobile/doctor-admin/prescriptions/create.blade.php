<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('كتابة روشتة إلكترونية |') }} {{ $data['clinic_name'] ?? __('لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.prescriptions')" 
            :title="__('كتابة روشتة إلكترونية')" 
            :subtitle="__('إصدار وتوثيق وصفة علاجية رقمية للمريض')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar"
             x-data="{
                medications: [
                    { name: '', dose: '', frequency: 'كل 12 ساعة بعد الأكل', duration: '5 أيام', instructions: '' }
                ],
                isRefillable: false,
                refillsAllowed: 1,
                selectedPatientId: '{{ $data['selected_patient']['id'] ?? '' }}',
                patientAllergies: '{{ is_array($data['selected_patient']['allergies'] ?? null) ? implode(__('، '), $data['selected_patient']['allergies']) : ($data['selected_patient']['allergies'] ?? '') }}',
                addMedication() {
                    this.medications.push({ name: '', dose: '', frequency: 'مرتين يومياً', duration: 'أسبوع', instructions: '' });
                },
                removeMedication(index) {
                    if (this.medications.length > 1) {
                        this.medications.splice(index, 1);
                    }
                },
                onPatientChange(event) {
                    const sel = event.target;
                    const opt = sel.options[sel.selectedIndex];
                    this.selectedPatientId = sel.value;
                    this.patientAllergies = opt.dataset.allergies || '';
                }
             }">

            <form action="{{ route('mobile.doctor-admin.prescriptions.store') }}" method="POST" class="space-y-4">
                @csrf

                {{-- 1. كارت اختيار المريض وبيانات الكشف --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-clinic-primary">person_search</span>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('بيانات المريض المستفيد') }}</h4>
                        </div>
                        <span class="text-[10px] font-mono text-clinic-muted">{{ $data['today_date'] }}</span>
                    </div>

                    <div class="space-y-1.5">
                        <label for="patient_id" class="text-[11px] font-bold text-clinic-text block">{{ __('اختر المريض:') }}</label>
                        <select name="patient_id" 
                                id="patient_id" 
                                required
                                @change="onPatientChange"
                                class="w-full bg-clinic-bg border border-clinic-border rounded-2xl px-3.5 py-2.5 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-colors">
                            <option value="">{{ __('-- اضغط لاختيار المريض من السجل --') }}</option>
                            @foreach ($data['patients'] as $p)
                                <option value="{{ $p['id'] }}" 
                                        data-allergies="{{ is_array($p['allergies'] ?? null) ? implode(__('، '), $p['allergies']) : ($p['allergies'] ?? '') }}"
                                        {{ ($data['selected_patient']['id'] ?? null) == $p['id'] ? 'selected' : '' }}>
                                    {{ $p['name'] }} ({{ $p['phone'] }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- تنبيه الحساسية السريري الذكي --}}
                    <div x-show="patientAllergies && patientAllergies !== 'لا توجد' && patientAllergies !== 'سليم'" 
                         x-transition
                         class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 flex items-start gap-2.5 text-rose-700 dark:text-rose-400">
                        <span class="material-symbols-outlined text-[18px] shrink-0 text-rose-600 mt-0.5">warning</span>
                        <div class="space-y-0.5 text-xs">
                            <strong class="font-black block">{{ __('تنبيه سريري هام (حساسية دوائية):') }}</strong>
                            <p class="text-[11px] font-medium leading-relaxed" x-text="'المريض يعاني من: ' + patientAllergies"></p>
                        </div>
                    </div>

                    {{-- تشخيص الحالة / عنوان الروشتة --}}
                    <div class="space-y-1.5">
                        <label for="title" class="text-[11px] font-bold text-clinic-text block">{{ __('التشخيص أو موضوع الروشتة:') }}</label>
                        <input type="text" 
                               name="title" 
                               id="title" 
                               required 
                               placeholder="{{ __('مثال: التهاب اللوزتين الحاد، متابعة ضغط الدم، فحص دوري...') }}"
                               class="w-full bg-clinic-bg border border-clinic-border rounded-2xl px-3.5 py-2.5 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-colors" />
                    </div>

                    {{-- تاريخ الروشتة --}}
                    <div class="space-y-1.5">
                        <label for="prescription_date" class="text-[11px] font-bold text-clinic-text block">{{ __('تاريخ الروشتة:') }}</label>
                        <input type="date" 
                               name="prescription_date" 
                               id="prescription_date" 
                               value="{{ $data['today_date'] }}"
                               class="w-full bg-clinic-bg border border-clinic-border rounded-2xl px-3.5 py-2.5 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary transition-colors" />
                    </div>
                </div>

                {{-- 2. مكرر قائمة الأدوية والجرعات (Medications Repeater) --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-clinic-primary">medication</span>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('قائمة الأدوية والجرعات') }}</h4>
                        </div>
                        <button type="button" 
                                @click="addMedication()" 
                                class="inline-flex items-center gap-1 bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/25 text-[11px] font-black px-3 py-1.5 rounded-xl transition-all cursor-pointer active:scale-95">
                            <span class="material-symbols-outlined text-[15px]">add</span>
                            <span>{{ __('إضافة دواء') }}</span>
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(med, idx) in medications" :key="idx">
                            <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/70 space-y-2.5 relative">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-black font-mono text-clinic-primary px-2 py-0.5 rounded-md bg-clinic-card border border-clinic-border" 
                                          x-text="'صنف #' + (idx + 1)"></span>
                                    <button type="button" 
                                            @click="removeMedication(idx)" 
                                            x-show="medications.length > 1"
                                            class="text-rose-500 hover:text-rose-700 text-xs flex items-center gap-0.5 font-bold cursor-pointer transition-colors">
                                        <span class="material-symbols-outlined text-[15px]">delete</span>
                                        <span>{{ __('حذف') }}</span>
                                    </button>
                                </div>

                                <div class="space-y-1.5">
                                    <input type="text" 
                                           :name="'medications[' + idx + '][name]'" 
                                           x-model="med.name"
                                           required
                                           placeholder="{{ __('اسم الدواء التجاري أو العلمي (مثال: Augmentin 1g)') }}" 
                                           class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" 
                                           :name="'medications[' + idx + '][dose]'" 
                                           x-model="med.dose"
                                           placeholder="{{ __('الجرعة (مثال: قرص، 5ml)') }}" 
                                           class="bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary" />

                                    <input type="text" 
                                           :name="'medications[' + idx + '][frequency]'" 
                                           x-model="med.frequency"
                                           placeholder="{{ __('التكرار (مثال: كل 12 ساعة)') }}" 
                                           class="bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" 
                                           :name="'medications[' + idx + '][duration]'" 
                                           x-model="med.duration"
                                           placeholder="{{ __('المدة (مثال: 7 أيام)') }}" 
                                           class="bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary" />

                                    <input type="text" 
                                           :name="'medications[' + idx + '][instructions]'" 
                                           x-model="med.instructions"
                                           placeholder="{{ __('تعليمات (مثال: بعد الأكل)') }}" 
                                           class="bg-clinic-card border border-clinic-border rounded-xl px-2.5 py-1.5 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- 3. تكرار الصرف وملاحظات الطبيب السريرية --}}
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-clinic-primary">autorenew</span>
                            <h4 class="text-xs font-black text-clinic-text">{{ __('إعادة الصرف (Refill Policy)') }}</h4>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" 
                                   name="is_refillable" 
                                   value="1" 
                                   x-model="isRefillable"
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                        </label>
                    </div>

                    <div x-show="isRefillable" x-transition class="space-y-1.5 bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/70">
                        <label for="refills_allowed" class="text-[11px] font-bold text-clinic-text block">{{ __('عدد مرات تكرار الصرف المسموحة للمريض:') }}</label>
                        <select name="refills_allowed" 
                                id="refills_allowed"
                                x-model="refillsAllowed"
                                class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary">
                            <option value="1">{{ __('مرة واحدة (1 تكرار)') }}</option>
                            <option value="2">{{ __('مرتان (2 تكرار)') }}</option>
                            <option value="3">{{ __('ثلاث مرات (3 تكرار)') }}</option>
                            <option value="4">{{ __('أربع مرات (4 تكرار - حالات مزمنة)') }}</option>
                        </select>
                        <p class="text-[10px] text-clinic-muted font-medium mt-1">{{ __('يستطيع المريض طلب تجديد الدواء عبر تطبيقه وفقاً لهذا العدد، وتخضع الطلبات لموافقة الطبيب.') }}</p>
                    </div>

                    {{-- تعليمات عامة وملاحظات للمريض --}}
                    <div class="space-y-1.5">
                        <label for="general_notes" class="text-[11px] font-bold text-clinic-text block">{{ __('تعليمات إضافية وموعد المتابعة:') }}</label>
                        <textarea name="general_notes" 
                                  id="general_notes" 
                                  rows="3" 
                                  placeholder="{{ __('مثال: الراحة التامة، الإكثار من السوائل، إعادة الفحص بعد 5 أيام في حال استمرار الأعراض...') }}"
                                  class="w-full bg-clinic-bg border border-clinic-border rounded-2xl p-3 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none"></textarea>
                    </div>
                </div>

                {{-- زر الحفظ والإصدار النهائي --}}
                <div class="pt-2">
                    <button type="submit" 
                            class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 text-white font-black py-3.5 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98]">
                        <span class="material-symbols-outlined text-[20px]">assignment_turned_in</span>
                        <span>{{ __('إصدار وتوثيق الروشتة للمريض') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-mobile.layout>
