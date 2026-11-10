<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>برنامج الإحالة ونقاط المكافآت | {{ $data['clinic_name'] ?? 'لوحة إدارة الطبيب' }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" dir="rtl"
         x-data="{
            settingsOpen: false,
            adjustModalOpen: false,
            selectedPatientId: null,
            selectedPatientName: '',
            adjustPoints: 50,
            adjustReason: 'مكافأة ولاء إضافية من العيادة',
            openAdjust(id, name) {
                this.selectedPatientId = id;
                this.selectedPatientName = name;
                this.adjustModalOpen = true;
            }
         }">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.dashboard')" 
            title="برنامج الإحالة والمكافآت" 
            subtitle="إدارة نقاط الولاء ونظام دعوة الأصدقاء للعيادة" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-right flex-1 overflow-y-auto hide-scrollbar">

            {{-- 1. كروت المؤشرات الإحصائية --}}
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">الدعوات الناجحة</span>
                    <span class="text-base font-black font-mono text-clinic-primary block">{{ $data['summary']['total_referrals'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 inline-block">مريض جديد</span>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">النقاط الموزعة</span>
                    <span class="text-base font-black font-mono text-amber-600 dark:text-amber-400 block">{{ $data['summary']['total_points'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 border border-amber-500/20 inline-block">نقطة ولاء</span>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">المرضى المشاركون</span>
                    <span class="text-base font-black font-mono text-emerald-600 dark:text-emerald-400 block">{{ $data['summary']['active_advocates'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 inline-block">سفراء العيادة</span>
                </div>
            </div>

            {{-- 2. إعدادات وقواعد برنامج الإحالة (قابل للطي) --}}
            <div class="bg-clinic-card rounded-3xl border border-clinic-border shadow-2xs overflow-hidden">
                <button type="button" 
                        @click="settingsOpen = !settingsOpen"
                        class="w-full p-4 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">tune</span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">قواعد وسياسة برنامج الإحالة</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">تحديد نقاط المكافأة ونسبة الخصم للمرضى الجدد</span>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform" :class="settingsOpen ? 'rotate-180' : ''">expand_more</span>
                </button>

                <div x-show="settingsOpen" x-transition class="p-4 border-t border-clinic-border/60 bg-clinic-bg-subtle/50 space-y-3.5">
                    <form action="{{ route('mobile.doctor-admin.referrals.settings') }}" method="POST" class="space-y-3">
                        @csrf

                        <div class="flex items-center justify-between bg-clinic-card p-3 rounded-2xl border border-clinic-border/70">
                            <div>
                                <span class="text-xs font-black text-clinic-text block">تفعيل برنامج الإحالة والمكافآت</span>
                                <span class="text-[10px] text-clinic-muted font-medium">السماح للمرضى بمشاركة أكوادهم وكسب النقاط</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_enabled" value="1" {{ !empty($data['settings']['is_enabled']) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label for="points_per_referral" class="text-[11px] font-bold text-clinic-text block">النقاط لكل دعوة ناجحة:</label>
                                <input type="number" 
                                       name="points_per_referral" 
                                       id="points_per_referral"
                                       value="{{ $data['settings']['points_per_referral'] ?? 100 }}" 
                                       class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="space-y-1">
                                <label for="point_cash_value" class="text-[11px] font-bold text-clinic-text block">قيمة النقطة النقدية (ج.م):</label>
                                <input type="number" 
                                       name="point_cash_value" 
                                       id="point_cash_value"
                                       step="0.05"
                                       value="{{ $data['settings']['point_cash_value'] ?? 0.5 }}" 
                                       class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label for="patient_discount_percent" class="text-[11px] font-bold text-clinic-text block">خصم المريض المحال (%):</label>
                                <input type="number" 
                                       name="patient_discount_percent" 
                                       id="patient_discount_percent"
                                       value="{{ $data['settings']['patient_discount_percent'] ?? 15 }}" 
                                       class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                            </div>

                            <div class="space-y-1">
                                <label for="min_spend_for_reward" class="text-[11px] font-bold text-clinic-text block">الحد الأدنى للكشف (ج.م):</label>
                                <input type="number" 
                                       name="min_spend_for_reward" 
                                       id="min_spend_for_reward"
                                       value="{{ $data['settings']['min_spend_for_reward'] ?? 150 }}" 
                                       class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                            </div>
                        </div>

                        <div class="pt-1">
                            <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 px-4 rounded-xl shadow-xs transition-all active:scale-98 cursor-pointer">
                                حفظ وتحديث قواعد الإحالة
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- 3. قائمة المرضى وسجلات الإحالة والنقاط --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h4 class="text-xs font-black text-clinic-text">سجلات المرضى وأكواد الدعوة</h4>
                    <span class="text-[10px] text-clinic-muted font-bold">{{ count($data['referral_list']) }} مريض</span>
                </div>

                <div class="space-y-2.5">
                    @forelse ($data['referral_list'] as $ref)
                        <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                            <div class="flex items-start justify-between border-b border-clinic-border/50 pb-2">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <h5 class="text-xs font-black text-clinic-text">{{ $ref['patient_name'] }}</h5>
                                        <span class="text-[9px] font-mono text-clinic-muted">{{ $ref['patient_phone'] }}</span>
                                    </div>
                                    <span class="text-[10px] font-mono font-bold text-clinic-primary inline-block" dir="ltr">
                                        {{ $ref['referral_code'] }}
                                    </span>
                                </div>

                                <div class="text-left shrink-0">
                                    <span class="text-xs font-black font-mono text-amber-600 dark:text-amber-400 block">{{ $ref['points'] }} نقطة</span>
                                    <span class="text-[9px] text-clinic-muted block font-medium">قيمة: {{ $ref['cash_value'] }}</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-0.5">
                                <span class="font-bold">دعوات ناجحة: <strong class="text-clinic-text font-mono">{{ $ref['successful_referrals'] }}</strong></span>
                                <button type="button" 
                                        @click="openAdjust('{{ $ref['patient_id'] }}', '{{ $ref['patient_name'] }}')" 
                                        class="px-2.5 py-1 rounded-lg bg-clinic-primary-soft hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 text-[10px] font-black transition-all cursor-pointer">
                                    تعديل النقاط ±
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="bg-clinic-card rounded-2xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                            لا يوجد مرضى مسجلين بالعيادة حالياً.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 4. مودال تعديل نقاط المريض --}}
        <div x-show="adjustModalOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-end justify-center p-0"
             style="display: none;">
            <div @click.away="adjustModalOpen = false" 
                 class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 text-right max-h-[85%] overflow-y-auto hide-scrollbar">
                <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto -mt-1 mb-1"></div>

                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div>
                        <h3 class="text-xs font-black text-clinic-text">تعديل رصيد نقاط المكافآت</h3>
                        <span class="text-[10px] text-clinic-muted font-bold block" x-text="'المريض: ' + selectedPatientName"></span>
                    </div>
                    <button type="button" @click="adjustModalOpen = false" class="text-clinic-muted hover:text-clinic-text cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form action="{{ route('mobile.doctor-admin.referrals.adjust-points') }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="hidden" name="patient_id" :value="selectedPatientId">

                    <div class="space-y-1">
                        <label for="points_to_add" class="text-[11px] font-bold text-clinic-text block">النقاط المراد إضافتها أو خصمها (اكتب بالسالب للخصم):</label>
                        <input type="number" 
                               name="points" 
                               id="points_to_add"
                               x-model="adjustPoints" 
                               required 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                    </div>

                    <div class="space-y-1">
                        <label for="adjust_reason_input" class="text-[11px] font-bold text-clinic-text block">سبب تعديل الرصيد:</label>
                        <input type="text" 
                               name="reason" 
                               id="adjust_reason_input"
                               x-model="adjustReason" 
                               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary" />
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black py-2.5 px-4 rounded-xl shadow-xs transition-all active:scale-98 cursor-pointer text-xs">
                            تحديث رصيد النقاط
                        </button>
                        <button type="button" @click="adjustModalOpen = false" class="px-4 py-2.5 bg-clinic-card border border-clinic-border text-clinic-muted rounded-xl text-xs font-bold cursor-pointer">
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile.layout>
