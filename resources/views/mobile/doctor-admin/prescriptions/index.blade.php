<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('الروشتات الطبية الإلكترونية |') }} {{ $data['clinic_name'] ?? __('لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.dashboard')" 
            :title="__('الروشتات الطبية الإلكترونية')" 
            :subtitle="__('أرشيف الروشتات والوصفات السريرية الصادرة')" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-start flex-1 overflow-y-auto hide-scrollbar">

            {{-- ملخص المؤشرات الإحصائية --}}
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('إجمالي الروشتات') }}</span>
                    <span class="text-base font-black font-mono text-clinic-text block">{{ $data['summary']['total'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 inline-block">{{ __('سجل معتمد') }}</span>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('قابلة للتكرار') }}</span>
                    <span class="text-base font-black font-mono text-emerald-600 dark:text-emerald-400 block">{{ $data['summary']['refillable'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 inline-block">{{ __('صرف متكرر') }}</span>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold text-clinic-muted block">{{ __('خلال هذا الشهر') }}</span>
                    <span class="text-base font-black font-mono text-clinic-text block">{{ $data['summary']['this_month'] }}</span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 border border-indigo-500/20 inline-block">{{ __('حديثة') }}</span>
                </div>
            </div>

            {{-- زر إصدار روشتة جديدة --}}
            <a href="{{ route('mobile.doctor-admin.prescriptions.create') }}" 
               class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white font-black py-3 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98]">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>{{ __('كتابة روشتة إلكترونية جديدة') }}</span>
            </a>

            {{-- شريط البحث والفلترة السريعة --}}
            <div class="space-y-2">
                <form method="GET" action="{{ route('mobile.doctor-admin.prescriptions') }}" class="relative">
                    <input type="text" 
                           name="search" 
                           value="{{ $data['search'] ?? '' }}"
                           placeholder="{{ __('ابحث باسم المريض أو التشخيص أو رقم الهاتف...') }}" 
                           class="w-full bg-clinic-card border border-clinic-border rounded-2xl pe-10 ps-4 py-2.5 text-xs font-bold text-clinic-text placeholder:text-clinic-muted focus:outline-hidden focus:border-clinic-primary transition-colors shadow-2xs" />
                    <button type="submit" class="absolute start-3 top-1/2 -translate-y-1/2 text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">search</span>
                    </button>
                    @if (!empty($data['current_filter']))
                        <input type="hidden" name="filter" value="{{ $data['current_filter'] }}">
                    @endif
                </form>

                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-[11px] font-bold">
                    <a href="{{ route('mobile.doctor-admin.prescriptions', ['filter' => 'all', 'search' => $data['search'] ?? '']) }}" 
                       class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap {{ ($data['current_filter'] ?? 'all') === 'all' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle' }}">
                        {{ __('الكل (') }}{{ $data['summary']['total'] }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.prescriptions', ['filter' => 'refillable', 'search' => $data['search'] ?? '']) }}" 
                       class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap {{ ($data['current_filter'] ?? '') === 'refillable' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle' }}">
                        {{ __('قابلة للتكرار (') }}{{ $data['summary']['refillable'] }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.prescriptions', ['filter' => 'recent', 'search' => $data['search'] ?? '']) }}" 
                       class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap {{ ($data['current_filter'] ?? '') === 'recent' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle' }}">
                        {{ __('أحدث الروشتات') }}
                    </a>
                </div>
            </div>

            {{-- قائمة كروت الروشتات --}}
            <div class="space-y-3">
                @forelse ($data['prescriptions'] as $rx)
                    <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 transition-all hover:border-clinic-primary/40">
                        <div class="flex items-start justify-between border-b border-clinic-border/60 pb-2.5">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-xs font-black text-clinic-text">{{ $rx['patient_name'] }}</h4>
                                    <span class="text-[9px] font-mono text-clinic-muted">{{ $rx['patient_phone'] }}</span>
                                </div>
                                <p class="text-[11px] font-bold text-clinic-primary">{{ $rx['title'] }}</p>
                            </div>

                            <div class="text-left shrink-0 space-y-0.5">
                                <span class="text-[10px] font-mono font-bold text-clinic-primary block">{{ $rx['code'] }}</span>
                                <span class="text-[9px] text-clinic-muted block font-medium">{{ $rx['date'] }}</span>
                            </div>
                        </div>

                        {{-- شارات وتفاصيل الروشتة --}}
                        <div class="flex items-center justify-between text-[10px] flex-wrap gap-1.5">
                            <div class="flex items-center gap-1.5">
                                @if ($rx['is_refillable'])
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 font-black inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px]">autorenew</span>
                                        <span>{{ __('تكرار متاح:') }} {{ $rx['refills_used'] }}/{{ $rx['refills_allowed'] }}</span>
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-slate-500/10 text-slate-600 dark:text-slate-400 border border-slate-500/20 font-bold">
                                        {{ __('غير قابلة للتكرار') }}
                                    </span>
                                @endif

                                <span class="px-2 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted border border-clinic-border font-bold">
                                    {{ $rx['medications_count'] }} {{ __('أصناف علاجية') }}
                                </span>
                            </div>

                            <span class="text-[9px] text-clinic-muted font-medium">{{ __('الطبيب:') }} {{ $rx['doctor_name'] }}</span>
                        </div>

                        {{-- معاينة الأدوية والتعليمات --}}
                        <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 text-xs text-clinic-text font-medium leading-relaxed whitespace-pre-line">
                            {{ $rx['notes'] }}
                        </div>

                        {{-- أزرار الإجراء السريع --}}
                        <div class="pt-1 flex items-center justify-end gap-2 border-t border-clinic-border/40">
                            <a href="{{ route('mobile.doctor-admin.patients.emr', ['id' => $rx['patient_id']]) }}" 
                               class="text-[11px] font-black text-clinic-primary hover:underline inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">folder_shared</span>
                                <span>{{ __('فتح الملف السريري EMR') }}</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-8 border border-dashed border-clinic-border text-center space-y-3">
                        <div class="w-14 h-14 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center mx-auto border border-clinic-primary/20 shadow-xs">
                            <span class="material-symbols-outlined text-[28px]">prescriptions</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-black text-clinic-text">{{ __('لا توجد روشتات مسجلة في هذا القسم') }}</h4>
                            <p class="text-xs text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                {{ __('يمكنك البدء بإصدار روشتة إلكترونية فورية للمريض وربطها بملفه الطبي الموحد.') }}
                            </p>
                        </div>
                        <div class="pt-2">
                            <a href="{{ route('mobile.doctor-admin.prescriptions.create') }}" 
                               class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-2xl bg-clinic-primary text-white text-xs font-black shadow-xs transition-all active:scale-95">
                                <span class="material-symbols-outlined text-[16px]">add_circle</span>
                                <span>{{ __('إصدار روشتة أولى') }}</span>
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-mobile.layout>
