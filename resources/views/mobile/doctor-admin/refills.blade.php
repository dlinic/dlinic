<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('مراجعة طلبات إعادة صرف الدواء |') }} {{ $data['clinic_name'] ?? __('لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
         x-data="{
            approveModalOpen: false,
            rejectModalOpen: false,
            selectedRefillId: null,
            selectedPatientName: '',
            doctorNote: '',
            rejectReason: '',
            openApprove(id, name) {
                this.selectedRefillId = id;
                this.selectedPatientName = name;
                this.doctorNote = 'تمت الموافقة على تجديد الروشتة وتأكيد نفس الجرعة الدوائية.';
                this.approveModalOpen = true;
            },
            openReject(id, name) {
                this.selectedRefillId = id;
                this.selectedPatientName = name;
                this.rejectReason = 'يتطلب تقييم سريري جديد وتعديل الجرعة - يرجى حجز موعد كشف للمتابعة.';
                this.rejectModalOpen = true;
            }
         }">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.dashboard')" 
            :title="__('طلبات إعادة صرف الدواء')" 
            :subtitle="__('مراجعة وتجديد الروشتات المصرح بتكرارها')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar">

            {{-- 1. كروت المؤشرات الإحصائية --}}
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('بانتظار المراجعة') }}</span>
                    <span class="text-base font-black font-mono text-amber-600 dark:text-amber-400 block">{{ $data['summary']['pending'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 border border-amber-500/20 inline-block">{{ __('تتطلب قرارك') }}</span>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('تمت الموافقة') }}</span>
                    <span class="text-base font-black font-mono text-emerald-600 dark:text-emerald-400 block">{{ $data['summary']['approved'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 inline-block">{{ __('صرف مجدد') }}</span>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('مرفوضة / كشف') }}</span>
                    <span class="text-base font-black font-mono text-rose-600 dark:text-rose-400 block">{{ $data['summary']['rejected'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 border border-rose-500/20 inline-block">{{ __('مطلوب زيارة') }}</span>
                </div>
            </div>

            {{-- 2. شريط البحث وفلاتر التبويب --}}
            <div class="space-y-2">
                <form method="GET" action="{{ route('mobile.doctor-admin.refills') }}" class="relative">
                    <input type="text" 
                           name="search" 
                           value="{{ $data['search'] ?? '' }}"
                           placeholder="{{ __('ابحث باسم المريض أو الروشتة...') }}" 
                           class="w-full bg-clinic-card border border-clinic-border rounded-2xl ps-10 pe-4 py-2.5 text-xs font-bold text-clinic-text placeholder:text-clinic-muted focus:outline-hidden focus:border-clinic-primary transition-colors shadow-2xs" />
                    <button type="submit" class="absolute start-3 top-1/2 -translate-y-1/2 text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">search</span>
                    </button>
                    @if (!empty($data['current_status']))
                        <input type="hidden" name="status" value="{{ $data['current_status'] }}">
                    @endif
                </form>

                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-[11px] font-bold">
                    <a href="{{ route('mobile.doctor-admin.refills', ['status' => 'pending', 'search' => $data['search'] ?? '']) }}" 
                       class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap {{ ($data['current_status'] ?? 'pending') === 'pending' ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle' }}">
                        {{ __('بانتظار المراجعة (') }}{{ $data['summary']['pending'] }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.refills', ['status' => 'approved', 'search' => $data['search'] ?? '']) }}" 
                       class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap {{ ($data['current_status'] ?? '') === 'approved' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle' }}">
                        {{ __('معتمدة (') }}{{ $data['summary']['approved'] }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.refills', ['status' => 'rejected', 'search' => $data['search'] ?? '']) }}" 
                       class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap {{ ($data['current_status'] ?? '') === 'rejected' ? 'bg-rose-600 text-white border-rose-600 shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle' }}">
                        {{ __('مرفوضة (') }}{{ $data['summary']['rejected'] }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.refills', ['status' => 'all', 'search' => $data['search'] ?? '']) }}" 
                       class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap {{ ($data['current_status'] ?? '') === 'all' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle' }}">
                        {{ __('الكل (') }}{{ $data['summary']['total'] }})
                    </a>
                </div>
            </div>

            {{-- 3. قائمة طلبات إعادة الصرف --}}
            <div class="space-y-3">
                @forelse ($data['requests'] as $req)
                    @php
                        $statusBadge = match($req['status']) {
                            'pending' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/25',
                            'approved' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/25',
                            'rejected' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/25',
                            default => 'bg-clinic-bg-subtle text-clinic-muted border-clinic-border',
                        };
                    @endphp
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-all hover:border-clinic-primary/40">
                        {{-- رأس الطلب: اسم المريض والحالة --}}
                        <div class="flex items-start justify-between border-b border-clinic-border/60 pb-2.5">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-xs font-black text-clinic-text">{{ $req['patient_name'] }}</h4>
                                    <span class="text-[9px] font-mono text-clinic-muted">{{ $req['patient_phone'] }}</span>
                                </div>
                                <p class="text-[11px] font-bold text-clinic-primary">{{ $req['prescription_title'] }}</p>
                            </div>

                            <span class="text-[9px] font-black px-2.5 py-1 rounded-full border {{ $statusBadge }}">
                                {{ $req['status_ar'] }}
                            </span>
                        </div>

                        {{-- تفاصيل الروشتة ورصيد التكرار وطريقة الاستلام --}}
                        <div class="grid grid-cols-2 gap-2 text-[10px]">
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/50 space-y-0.5">
                                <span class="text-clinic-muted font-bold block">{{ __('رصيد تكرار الصرف:') }}</span>
                                <span class="font-mono font-black text-clinic-text">
                                    {{ __('تم صرف') }} {{ $req['refills_used'] }} {{ __('من') }} {{ $req['refills_allowed'] }}
                                    @if ($req['refills_remaining'] > 0)
                                        <span class="text-emerald-600 font-bold">({{ $req['refills_remaining'] }} {{ __('متبقي)') }}</span>
                                    @else
                                        <span class="text-rose-500 font-bold">{{ __('(انتهى الرصيد)') }}</span>
                                    @endif
                                </span>
                            </div>

                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/50 space-y-0.5">
                                <span class="text-clinic-muted font-bold block">{{ __('طريقة الاستلام:') }}</span>
                                <span class="font-bold text-clinic-text inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px] text-clinic-primary">
                                        {{ $req['delivery_method'] === 'delivery' ? 'local_shipping' : 'storefront' }}
                                    </span>
                                    <span>{{ $req['delivery_method_ar'] }}</span>
                                </span>
                            </div>
                        </div>

                        @if (!empty($req['delivery_address']))
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/50 text-[10px] text-clinic-muted">
                                <strong class="text-clinic-text">{{ __('عنوان التوصيل:') }}</strong> {{ $req['delivery_address'] }}
                            </div>
                        @endif

                        @if (!empty($req['patient_note']))
                            <div class="bg-amber-500/5 p-2.5 rounded-xl border border-amber-500/20 text-xs text-amber-800 dark:text-amber-300">
                                <span class="text-[10px] font-bold block text-amber-700 dark:text-amber-400">{{ __('ملاحظة المريض:') }}</span>
                                <p class="text-[11px] font-medium leading-relaxed">{{ $req['patient_note'] }}</p>
                            </div>
                        @endif

                        {{-- ملاحظة الطبيب بعد المراجعة إن وجدت --}}
                        @if (!empty($req['review_note']))
                            <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/60 text-[11px] space-y-0.5">
                                <span class="text-[10px] font-bold text-clinic-muted block">{{ __('قرار الطبيب (') }}{{ $req['reviewed_by_name'] ?? __('الطبيب المعالج') }} - {{ $req['reviewed_at'] }}):</span>
                                <p class="font-bold text-clinic-text">{{ $req['review_note'] }}</p>
                            </div>
                        @endif

                        {{-- أزرار الإجراء السريع للطبيب --}}
                        <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between gap-2">
                            <a href="{{ route('mobile.doctor-admin.patients.emr', ['id' => $req['patient_id']]) }}" 
                               class="text-[11px] font-black text-clinic-primary hover:underline inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">folder_shared</span>
                                <span>{{ __('الملف السريري EMR') }}</span>
                            </a>

                            @if ($req['status'] === 'pending')
                                <div class="flex items-center gap-2">
                                    <button type="button" 
                                            @click="openReject('{{ $req['id'] }}', '{{ $req['patient_name'] }}')" 
                                            class="px-3 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 border border-rose-500/25 text-xs font-black transition-all active:scale-95 cursor-pointer">
                                        {{ __('رفض ومطالبة بكشف') }}
                                    </button>

                                    <button type="button" 
                                            @click="openApprove('{{ $req['id'] }}', '{{ $req['patient_name'] }}')" 
                                            class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-xs transition-all active:scale-95 cursor-pointer flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[15px]">check</span>
                                        <span>{{ __('موافقة وتجديد') }}</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-8 border border-dashed border-clinic-border text-center space-y-3">
                        <div class="w-14 h-14 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center mx-auto border border-amber-500/20 shadow-xs">
                            <span class="material-symbols-outlined text-[28px]">autorenew</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-black text-clinic-text">{{ __('لا توجد طلبات إعادة صرف في هذا القسم') }}</h4>
                            <p class="text-xs text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                {{ __('عندما يطلب المرضى تجديد أدويتهم المصرح بتكرارها ستظهر الطلبات هنا للبت فيها بالموافقة أو طلب كشف جديد.') }}
                            </p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- 4. مودال تأكيد الموافقة على إعادة الصرف --}}
        <div x-show="approveModalOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-end justify-center p-0"
             style="display: none;">
            <div @click.away="approveModalOpen = false" 
                 class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 text-start max-h-[85%] overflow-y-auto hide-scrollbar">
                <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto -mt-1 mb-1"></div>

                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">check_circle</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('تأكيد الموافقة على إعادة الصرف') }}</h3>
                            <span class="text-[10px] text-clinic-muted font-bold block" x-text="'المريض: ' + selectedPatientName"></span>
                        </div>
                    </div>
                    <button type="button" @click="approveModalOpen = false" class="text-clinic-muted hover:text-clinic-text cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form :action="'/mobile/doctor-admin/refills/' + selectedRefillId + '/approve'" method="POST" class="space-y-3">
                    @csrf
                    <div class="space-y-1">
                        <label for="doctor_note" class="text-[11px] font-bold text-clinic-text block">{{ __('ملاحظات الطبيب السريرية أو الصيدلانية (تظهر للمريض):') }}</label>
                        <textarea name="doctor_note" 
                                  id="doctor_note"
                                  x-model="doctorNote" 
                                  rows="3" 
                                  class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-clinic-primary resize-none"></textarea>
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-black py-3 px-4 rounded-xl shadow-xs transition-all active:scale-98 cursor-pointer">
                            {{ __('تأكيد الموافقة وتجديد الروشتة ✅') }}
                        </button>
                        <button type="button" @click="approveModalOpen = false" class="px-4 py-3 bg-clinic-card border border-clinic-border text-clinic-muted rounded-xl text-xs font-bold cursor-pointer">
                            {{ __('إلغاء') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 5. مودال الرفض والمطالبة بكشف سريري جديد --}}
        <div x-show="rejectModalOpen" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-end justify-center p-0"
             style="display: none;">
            <div @click.away="rejectModalOpen = false" 
                 class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 text-start max-h-[85%] overflow-y-auto hide-scrollbar">
                <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto -mt-1 mb-1"></div>

                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-600 border border-rose-500/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">event_busy</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ __('رفض التكرار والمطالبة بكشف جديد') }}</h3>
                            <span class="text-[10px] text-clinic-muted font-bold block" x-text="'المريض: ' + selectedPatientName"></span>
                        </div>
                    </div>
                    <button type="button" @click="rejectModalOpen = false" class="text-clinic-muted hover:text-clinic-text cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <form :action="'/mobile/doctor-admin/refills/' + selectedRefillId + '/reject'" method="POST" class="space-y-3">
                    @csrf
                    <div class="space-y-1">
                        <label for="reject_reason" class="text-[11px] font-bold text-clinic-text block">{{ __('سبب الرفض وتوجيه المريض للحجز:') }}</label>
                        <textarea name="reason" 
                                  id="reject_reason"
                                  x-model="rejectReason" 
                                  rows="3" 
                                  class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-hidden focus:border-rose-500 resize-none"></textarea>
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" class="flex-1 bg-rose-600 hover:bg-rose-700 text-white font-black py-3 px-4 rounded-xl shadow-xs transition-all active:scale-98 cursor-pointer">
                            {{ __('تأكيد الرفض وتوجيه المريض للحجز ⚠️') }}
                        </button>
                        <button type="button" @click="rejectModalOpen = false" class="px-4 py-3 bg-clinic-card border border-clinic-border text-clinic-muted rounded-xl text-xs font-bold cursor-pointer">
                            {{ __('إلغاء') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile.layout>
