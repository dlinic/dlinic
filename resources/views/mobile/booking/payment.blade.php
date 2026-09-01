<x-mobile.layout :activeTab="'booking'">
    <x-slot:title>سداد وحجز الكشف - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/booking" 
            title="سداد وحجز الموعد" 
            subtitle="اختر طريقة الدفع المناسبة" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- ملخص الحجز والموعد -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <h4 class="text-xs font-black text-clinic-text">ملخص الموعد المحجوز</h4>

                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/50 space-y-2 text-xs">
                    <div class="flex items-center justify-between font-bold text-clinic-text">
                        <span>{{ $data['appointment']['doctor_name'] }}</span>
                        <span class="text-clinic-primary font-black">{{ $data['appointment']['service'] }}</span>
                    </div>

                    <div class="pt-1.5 border-t border-clinic-border/40 flex items-center justify-between text-[10px] text-clinic-muted font-medium">
                        <span class="flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">event</span>
                            {{ $data['appointment']['date'] }}
                        </span>
                        <span class="font-mono font-bold text-clinic-text">{{ $data['appointment']['time'] }}</span>
                    </div>
                </div>

                <!-- تفاصيل الفاتورة والخصم -->
                <div class="space-y-1.5 pt-1 text-[11px]">
                    <div class="flex justify-between text-clinic-muted">
                        <span>قيمة الكشف الأساسية:</span>
                        <span class="font-mono font-bold">{{ $data['pricing']['consultation_fee'] }} ج.م</span>
                    </div>
                    <div class="flex justify-between text-emerald-600 dark:text-emerald-400 font-bold">
                        <span>خصم الحجز المسبق عبر التطبيق:</span>
                        <span class="font-mono">-{{ $data['pricing']['discount'] }} ج.م</span>
                    </div>
                    <div class="flex justify-between font-black text-clinic-text text-xs pt-2 border-t border-clinic-border">
                        <span>الإجمالي المستحق للدفع:</span>
                        <span class="font-mono text-clinic-primary text-sm">{{ $data['pricing']['total'] }} ج.م</span>
                    </div>
                </div>
            </div>

            <!-- طرق الدفع المتاحة -->
            <div class="space-y-2.5">
                <h4 class="text-xs font-black text-clinic-text px-1">اختر طريقة السداد</h4>

                <div class="space-y-2">
                    @foreach ($data['payment_methods'] as $index => $method)
                        <label class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-2xs flex items-center justify-between cursor-pointer hover:border-clinic-primary/40 transition-all">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="{{ $method['id'] }}" {{ $index === 0 ? 'checked' : '' }} class="w-4 h-4 text-clinic-primary accent-clinic-primary cursor-pointer" />
                                <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">{{ $method['icon'] }}</span>
                                </div>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">{{ $method['title'] }}</h5>
                                    <span class="text-[9px] text-clinic-muted font-medium">{{ $method['badge'] }}</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- زر تأكيد الدفع وإصدار التذكرة -->
            <a href="{{ route('mobile.booking.success') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span>تأكيد الحجز وسداد ({{ $data['pricing']['total'] }} ج.م)</span>
            </a>

        </div>
    </div>
</x-mobile.layout>
