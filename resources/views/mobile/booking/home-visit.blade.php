<x-mobile.layout :activeTab="'booking'">
    <x-slot:title>طلب كشف منزلي - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/booking" 
            title="طلب الكشف المنزلي" 
            subtitle="زيارة طبية متكاملة في راحة منزلك" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- كارت مميزات الخدمة والتكلفة -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[20px]">home_health</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">استشارة وزيارة منزلية خاصة</h4>
                            <span class="text-[10px] text-clinic-muted font-medium">طاقم استشاري + تمريض مجهز</span>
                        </div>
                    </div>

                    <div class="text-left">
                        <span class="text-sm font-black text-clinic-primary font-mono block">{{ $data['fee'] }}</span>
                        <span class="text-[9px] text-clinic-muted font-bold block">{{ $data['duration'] }}</span>
                    </div>
                </div>

                <!-- ما تشمله الزيارة -->
                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/50 space-y-2">
                    <span class="text-[11px] font-black text-clinic-text block">تشمل الزيارة المنزلية:</span>
                    <ul class="space-y-1.5 text-[10px] text-clinic-muted font-medium">
                        @foreach ($data['includes'] as $item)
                            <li class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[15px] text-emerald-500 shrink-0">check_circle</span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <!-- نموذج حجز وتحديد العنوان -->
            <form action="{{ route('mobile.booking.payment') }}" method="GET" class="space-y-3">
                <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                    <h5 class="text-xs font-black text-clinic-text">بيانات المريض والعنوان</h5>

                    <div class="space-y-2.5">
                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">اسم المريض الكامل</label>
                            <input type="text" value="محمد صابر إبراهيم" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" required />
                        </div>

                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">رقم الهاتف للتواصل</label>
                            <input type="tel" value="01012345678" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-left" dir="ltr" required />
                        </div>

                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">المنطقة والمدينة</label>
                            <select class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                                @foreach ($data['available_zones'] as $zone)
                                    <option value="{{ $zone }}">{{ $zone }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="text-[10px] font-black text-clinic-muted block mb-1">تفاصيل العنوان ورقم العقار والشقة</label>
                            <textarea rows="2" placeholder="الشارع، رقم العمارة، الدور، الشقة، علامة مميزة..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary"></textarea>
                        </div>
                    </div>
                </div>

                <!-- زر المتابعة للدفع -->
                <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span>متابعة لتأكيد وحجز الزيارة</span>
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                </button>
            </form>

        </div>
    </div>
</x-mobile.layout>
