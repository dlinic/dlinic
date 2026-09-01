<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>تفاصيل التذكرة والباركود - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/appointments" 
            title="تذكرة الكشف والباركود" 
            subtitle="بيانات الحجز ورمز تسجيل الحضور" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- بطاقة التذكرة الرقمية الفاخرة -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border overflow-hidden shadow-xs relative">
                
                <!-- الشريط العلوي للتذكرة -->
                <div class="bg-clinic-primary p-4 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">confirmation_number</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-white/80 block">رقم التذكرة الإلكترونية</span>
                            <span class="text-xs font-mono font-black tracking-wider">{{ $data['booking_id'] }}</span>
                        </div>
                    </div>

                    <span class="bg-emerald-500 text-white text-[9px] font-black px-2.5 py-1 rounded-full shadow-2xs">
                        {{ $data['status'] }}
                    </span>
                </div>

                <!-- جسم التذكرة -->
                <div class="p-4 space-y-3.5">
                    
                    <!-- بيانات الطبيب والمريض -->
                    <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $data['avatar'] }}" alt="{{ $data['doctor_name'] }}" class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shadow-2xs" />
                            <div>
                                <h4 class="text-xs font-black text-clinic-text">{{ $data['doctor_name'] }}</h4>
                                <span class="text-[10px] text-clinic-muted font-medium">{{ $data['doctor_specialty'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- شبكة بيانات الموعد -->
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9px] text-clinic-muted font-bold block">التاريخ واليوم:</span>
                            <span class="font-bold text-clinic-text text-[11px] block">{{ $data['date'] }}</span>
                        </div>

                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9px] text-clinic-muted font-bold block">التوقيت المحدد:</span>
                            <span class="font-mono font-black text-clinic-primary text-xs block">{{ $data['time'] }}</span>
                        </div>
                    </div>

                    <!-- مكان الفرع -->
                    <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/40 flex items-center gap-2 text-[10px] text-clinic-muted font-medium">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">location_on</span>
                        <span>{{ $data['branch'] }}</span>
                    </div>

                    <!-- الباركود / QR Code -->
                    <div class="pt-2 border-t border-dashed border-clinic-border/60 flex flex-col items-center space-y-2 text-center">
                        <div class="p-3 bg-white rounded-2xl shadow-2xs border border-slate-200">
                            <img src="{{ $data['qr_code'] }}" alt="QR Code" class="w-36 h-36" />
                        </div>
                        <span class="text-[10px] text-clinic-muted font-bold">امسح الرمز في كشك الاستقبال بالعيادة للدخول فوراً</span>
                    </div>
                </div>
            </div>

            <!-- أزرار الإجراءات -->
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('mobile.booking.queue-tracker') }}" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">hourglass_top</span>
                    <span>شاشة الطابور الحي</span>
                </a>

                <a href="{{ route('mobile.booking.reschedule-cancel') }}" class="bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border text-xs font-bold py-3 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">edit_calendar</span>
                    <span>تعديل الموعد</span>
                </a>
            </div>

        </div>
    </div>
</x-mobile.layout>
