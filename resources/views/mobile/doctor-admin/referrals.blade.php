<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('برنامج الإحالة والمكافآت |') }} {{ $data['clinic_name'] ?? __('لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
         x-data="{
            showAdjustModal: false,
            selectedPatientId: '',
            selectedPatientName: '',
            adjustPoints: 50,
            adjustReason: 'مكافأة ولاء إضافية'
         }">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.dashboard')" 
            :title="__('برنامج الإحالة والمكافآت')" 
            :subtitle="__('نقاط الولاء، رموز الدعوة، وتوزيع المكافآت على المرضى')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar">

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

            @if ($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1 shadow-2xs">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- 🎁 ملخص برنامج الإحالة والنقاط -->
            <div class="grid grid-cols-3 gap-2.5">
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border text-center shadow-2xs">
                    <span class="text-[10px] text-clinic-muted font-bold block mb-1">{{ __('إجمالي الإحالات') }}</span>
                    <span class="text-base font-black text-clinic-primary font-mono">{{ $data['summary']['total_referrals'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted block mt-0.5">{{ __('حالة ناجحة') }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border text-center shadow-2xs">
                    <span class="text-[10px] text-clinic-muted font-bold block mb-1">{{ __('النقاط الموزعة') }}</span>
                    <span class="text-base font-black text-amber-500 font-mono">{{ number_format($data['summary']['total_points'] ?? 0) }}</span>
                    <span class="text-[9px] text-clinic-muted block mt-0.5">{{ __('نقطة ولاء') }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border text-center shadow-2xs">
                    <span class="text-[10px] text-clinic-muted font-bold block mb-1">{{ __('المرضى النشطون') }}</span>
                    <span class="text-base font-black text-emerald-500 font-mono">{{ $data['summary']['active_advocates'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted block mt-0.5">{{ __('مريض') }}</span>
                </div>
            </div>

            <!-- ⚙️ بطاقة إعدادات برنامج الإحالة والمكافآت -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">tune</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('إعدادات برنامج الإحالة') }}</h3>
                            <span class="text-[10px] text-clinic-muted font-medium">{{ __('التحكم في تفعيل البرنامج وقيمة النقاط والخصومات') }}</span>
                        </div>
                    </div>
                </div>

                <form action="{{ route('mobile.doctor-admin.referrals.settings') }}" method="POST" class="space-y-3.5">
                    @csrf

                    <div class="flex items-center justify-between p-3 rounded-2xl bg-clinic-bg border border-clinic-border">
                        <div class="space-y-0.5">
                            <span class="text-xs font-black text-clinic-text">{{ __('تفعيل برنامج الإحالة') }}</span>
                            <p class="text-[10px] text-clinic-muted">{{ __('إتاحة رموز الدعوة وكسب النقاط لكافة مرضى العيادة') }}</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="is_enabled" value="0">
                            <input type="checkbox" name="is_enabled" value="1" class="sr-only peer" {{ ($data['settings']['is_enabled'] ?? true) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[11px] font-black text-clinic-text block">{{ __('نقاط الإحالة الناجحة') }}</label>
                            <input type="number" name="points_per_referral" value="{{ $data['settings']['points_per_referral'] ?? 100 }}" min="1" max="10000" required class="w-full h-11 px-3 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center">
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-black text-clinic-text block">{{ __('قيمة النقطة (ج.م)') }}</label>
                            <input type="number" step="0.1" name="point_cash_value" value="{{ $data['settings']['point_cash_value'] ?? 0.5 }}" min="0.01" max="100" required class="w-full h-11 px-3 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[11px] font-black text-clinic-text block">{{ __('خصم الصديق المُحال (%)') }}</label>
                            <input type="number" name="patient_discount_percent" value="{{ $data['settings']['patient_discount_percent'] ?? 15 }}" min="0" max="100" required class="w-full h-11 px-3 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center">
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-black text-clinic-text block">{{ __('الحد الأدنى للاستبدال (نقطة)') }}</label>
                            <input type="number" name="min_spend_for_reward" value="{{ $data['settings']['min_spend_for_reward'] ?? 150 }}" min="0" max="10000" class="w-full h-11 px-3 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center">
                        </div>
                    </div>

                    <button type="submit" class="w-full h-11 rounded-2xl bg-clinic-primary text-white text-xs font-black shadow-xs hover:bg-clinic-primary/90 transition-all flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span>{{ __('حفظ إعدادات البرنامج') }}</span>
                    </button>
                </form>
            </div>

            <!-- 👥 قائمة رصيد نقاط المرضى ورموز الدعوة -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center border border-amber-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">loyalty</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('سجل نقاط المرضى ورموز الإحالة') }}</h3>
                            <span class="text-[10px] text-clinic-muted font-medium">{{ __('عرض رصيد النقاط، الرموز، وإمكانية التعديل اليدوي') }}</span>
                        </div>
                    </div>
                </div>

                @if (empty($data['referral_list']))
                    <div class="text-center py-8 space-y-2">
                        <span class="material-symbols-outlined text-4xl text-clinic-muted">group_off</span>
                        <p class="text-xs font-bold text-clinic-muted">{{ __('لا يوجد مرضى مسجلون في العيادة حالياً') }}</p>
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($data['referral_list'] as $item)
                            <div class="p-3 rounded-2xl bg-clinic-bg border border-clinic-border/80 flex items-center justify-between gap-2">
                                <div class="space-y-1 flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-black text-clinic-text truncate">{{ $item['patient_name'] }}</span>
                                        <span class="text-[9px] font-mono px-2 py-0.5 rounded-full bg-clinic-primary/10 text-clinic-primary font-bold">
                                            {{ $item['referral_code'] }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-3 text-[10px] text-clinic-muted">
                                        <span class="font-mono">{{ $item['patient_phone'] }}</span>
                                        <span>•</span>
                                        <span>{{ $item['successful_referrals'] }} {{ __('إحالة ناجحة') }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="text-left">
                                        <span class="text-xs font-black text-amber-500 font-mono block">{{ $item['points'] }} {{ __('نقطة') }}</span>
                                        <span class="text-[9px] text-clinic-muted font-medium block">{{ __('يعادل') }} {{ $item['cash_value'] }}</span>
                                    </div>

                                    <button type="button" 
                                            @click="selectedPatientId = '{{ $item['patient_id'] }}'; selectedPatientName = '{{ $item['patient_name'] }}'; showAdjustModal = true"
                                            class="w-8 h-8 rounded-xl bg-clinic-card border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary hover:text-white transition-all shadow-2xs">
                                        <span class="material-symbols-outlined text-[16px]">edit</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 📝 نافذة / مودال تعديل نقاط المريض اليدوية -->
            <div x-show="showAdjustModal" 
                 x-cloak 
                 class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-clinic-card w-full max-w-sm rounded-3xl p-5 border border-clinic-border shadow-xl space-y-4 text-start"
                     @click.away="showAdjustModal = false">
                    
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-clinic-primary text-[20px]">stars</span>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('تعديل رصيد النقاط') }}</h3>
                        </div>
                        <button type="button" @click="showAdjustModal = false" class="text-clinic-muted hover:text-clinic-text">
                            <span class="material-symbols-outlined text-[20px]">close</span>
                        </button>
                    </div>

                    <form action="{{ route('mobile.doctor-admin.referrals.adjust-points') }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="hidden" name="patient_id" :value="selectedPatientId">

                        <div class="p-3 rounded-2xl bg-clinic-bg border border-clinic-border">
                            <span class="text-[10px] text-clinic-muted block mb-0.5">{{ __('المريض المحدد:') }}</span>
                            <span class="text-xs font-black text-clinic-text" x-text="selectedPatientName"></span>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-black text-clinic-text block">{{ __('قيمة النقاط (موجب للإضافة أو سالب للخصم)') }}</label>
                            <input type="number" name="points" x-model="adjustPoints" required class="w-full h-11 px-3 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-bold text-clinic-text focus:outline-hidden focus:border-clinic-primary text-center font-mono">
                            <span class="text-[9px] text-clinic-muted block">{{ __('مثال: 50 للإضافة، أو -50 للخصم') }}</span>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-black text-clinic-text block">{{ __('سبب التعديل') }}</label>
                            <input type="text" name="reason" x-model="adjustReason" placeholder="{{ __('مثال: مكافأة ولاء إضافية') }}" class="w-full h-11 px-3 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary">
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <button type="submit" class="flex-1 h-11 rounded-2xl bg-clinic-primary text-white text-xs font-black shadow-xs hover:bg-clinic-primary/90 transition-all flex items-center justify-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px]">check</span>
                                <span>{{ __('تأكيد التعديل') }}</span>
                            </button>
                            <button type="button" @click="showAdjustModal = false" class="px-4 h-11 rounded-2xl bg-clinic-bg border border-clinic-border text-xs font-bold text-clinic-muted hover:text-clinic-text transition-all">
                                {{ __('إلغاء') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-mobile.layout>
