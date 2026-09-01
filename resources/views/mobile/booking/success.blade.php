<x-mobile.layout :activeTab="'booking'">
    <x-slot:title>تم تأكيد الحجز بنجاح - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="false" 
            title="تأكيد الحجز" 
            subtitle="تم اعتماد موعدك الطبي بنجاح" 
            :showMenu="false" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-center">
            
            <!-- أيقونة النجاح المتحركة -->
            <div class="pt-2 flex flex-col items-center space-y-2">
                <div class="w-16 h-16 rounded-3xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center justify-center shadow-xs">
                    <span class="material-symbols-outlined text-[36px]">task_alt</span>
                </div>
                <h3 class="text-base font-black text-clinic-text">تم حجز موعدك بنجاح!</h3>
                <p class="text-xs text-clinic-muted font-medium">رقم الحجز المرجعي: <span class="font-mono font-bold text-clinic-primary">{{ $data['booking_id'] }}</span></p>
            </div>

            <!-- بطاقة التذكرة والباركود -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border p-5 shadow-xs space-y-4 text-right">
                
                <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{{ $data['doctor_name'] }}</h4>
                        <span class="text-[10px] text-clinic-muted font-medium">{{ $data['service'] }}</span>
                    </div>
                    <span class="text-[9px] font-black text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                        مؤكد رسمياً
                    </span>
                </div>

                <!-- تفاصيل الزيارة -->
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>الموعد والتاريخ:</span>
                        <span class="font-bold text-clinic-text">{{ $data['date'] }} • <span class="font-mono text-clinic-primary font-black">{{ $data['time'] }}</span></span>
                    </div>
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>الفرع:</span>
                        <span class="font-bold text-clinic-text">{{ $data['branch'] }}</span>
                    </div>
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>حالة الدفع:</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $data['payment_method'] }}</span>
                    </div>
                </div>

                <!-- رمز QR Code للدخول الفوري -->
                <div class="pt-3 border-t border-dashed border-clinic-border/60 flex flex-col items-center space-y-2 text-center">
                    <div class="p-3 bg-white rounded-2xl shadow-xs border border-slate-200">
                        <img src="{{ $data['qr_code_sample'] }}" alt="QR Code" class="w-32 h-32" />
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold">أظهر هذا الرمز لموظف الاستقبال عند الوصول لتسجيل حضورك فوراً</span>
                </div>
            </div>

            <!-- أزرار الإجراءات -->
            <div class="space-y-2 pt-1">
                <a href="{{ route('mobile.booking.appointment-details') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">confirmation_number</span>
                    <span>عرض التفاصيل الكاملة للتذكرة</span>
                </a>

                <a href="{{ route('mobile.appointments') }}" class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border text-xs font-bold py-2.5 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">event_note</span>
                    <span>الذهاب إلى سجل مواعيدي</span>
                </a>
            </div>

        </div>
    </div>
</x-mobile.layout>
