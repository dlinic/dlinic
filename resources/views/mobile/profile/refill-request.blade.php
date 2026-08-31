<x-mobile.layout :activeTab="'profile'">
    <x-slot:title>طلب تكرار الروشتة وصرف الدواء - عيادة د. أحمد</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Standard Header -->
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.profile.prescriptions')" 
            title="طلب تكرار وصرف الروشتة" 
            subtitle="إعادة صرف أدويتك الدورية من صيدلية العيادة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 2. Scrollable Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
            <!-- 1. بطاقة تفاصيل الروشتة النشطة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2">
                    <div>
                        <h3 class="text-xs font-black text-clinic-text">{{ $data['doctor_name'] }}</h3>
                        <p class="text-[10px] text-clinic-muted font-medium">{{ $data['clinic_branch'] }}</p>
                    </div>
                    <span class="text-[10px] font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-lg border border-clinic-primary/20">
                        {{ $data['prescription_id'] }}
                    </span>
                </div>
                <div class="flex items-center justify-between text-[11px] font-bold text-clinic-muted pt-1">
                    <span>مرات التكرار المتاحة: <strong class="text-emerald-600 font-mono">{{ $data['allowed_refills'] }} مرات</strong></span>
                    <span>المستهلك: <strong class="font-mono">{{ $data['refills_used'] }}</strong></span>
                </div>
            </div>

            <!-- 2. تحديد الأدوية المطلوب صرفها -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-black text-clinic-text">اختر الأدوية المطلوبة:</span>
                    <span class="text-[10px] text-clinic-muted font-bold">تحديد الكل</span>
                </div>

                <div class="space-y-2">
                    @foreach ($data['medications'] as $med)
                        <label class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between cursor-pointer hover:border-clinic-primary/40 transition-colors">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" class="w-4 h-4 rounded text-clinic-primary focus:ring-clinic-primary" {{ $med['selected'] ? 'checked' : '' }} />
                                <div>
                                    <h4 class="text-xs font-black text-clinic-text">{{ $med['name'] }}</h4>
                                    <p class="text-[10px] text-clinic-muted font-medium">{{ $med['current_package'] }}</p>
                                </div>
                            </div>
                            <span class="text-xs font-black font-mono text-clinic-primary">{{ $med['price'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 3. طريقة الاستلام والتوصيل -->
            <div class="space-y-2 pt-1">
                <span class="text-xs font-black text-clinic-text block px-1">طريقة الاستلام:</span>
                <div class="space-y-2">
                    @foreach ($data['delivery_options'] as $index => $option)
                        <label class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between cursor-pointer hover:border-clinic-primary/40 transition-colors">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="delivery_method" value="{{ $option['id'] }}" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary" {{ $index === 0 ? 'checked' : '' }} />
                                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">{{ $option['icon'] }}</span>
                                </div>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">{{ $option['title'] }}</h5>
                                    <p class="text-[10px] text-clinic-muted font-medium">{{ $option['subtitle'] }}</p>
                                </div>
                            </div>
                            <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">{{ $option['cost'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- زر إرسال الطلب -->
            <div class="pt-3 pb-6">
                <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs py-3.5 rounded-2xl shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>تأكيد وإرسال طلب صرف الروشتة</span>
                </button>
            </div>
        </div>
    </div>
</x-mobile.layout>
