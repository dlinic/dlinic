<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إنشاء روشتة ذكية - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="الروشتة الذكية السريعة" subtitle="إصدار وإرسال الروشتة للمريض" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            <!-- بيانات المريض -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text">{{ $data['patient_name'] }}</span>
                    <span class="text-[10px] text-clinic-muted font-bold font-mono">{{ $data['patient_age'] }}</span>
                </div>
                
                <div class="pt-2 border-t border-clinic-border/50">
                    <label class="text-[10px] text-clinic-muted font-bold block mb-1">التشخيص الطبي المقترح:</label>
                    <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        @foreach ($data['diagnosis_suggestions'] as $diag)
                            <option value="{{ $diag }}">{{ $diag }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- قائمة الأدوية المضافة -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">الأدوية المحددة للروشتة</h5>
                    <button type="button" class="text-[11px] font-black text-clinic-primary flex items-center gap-0.5">
                        <span class="material-symbols-outlined text-[15px]">add</span>
                        <span>إضافة دواء</span>
                    </button>
                </div>

                <div class="space-y-2">
                    @foreach ($data['popular_medicines'] as $med)
                        <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center justify-between">
                            <div class="space-y-0.5">
                                <h6 class="text-xs font-mono font-black text-clinic-primary">{{ $med['name'] }}</h6>
                                <p class="text-[10px] text-clinic-muted font-medium">{{ $med['dose'] }}</p>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-rose-500 hover:text-rose-600 cursor-pointer">delete</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- زر اعتماد وإصدار الروشتة -->
            <a href="{{ route('mobile.doctor-admin.printable-rx') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">verified</span>
                <span>اعتماد وإصدار الروشتة فوراً (QR & PDF)</span>
            </a>
        </div>
    </div>
</x-mobile.layout>
