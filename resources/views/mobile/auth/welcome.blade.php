<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>بوابة الدخول وإنشاء حساب - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        
        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            avatarImage="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80"
            title="عيادة د. أحمد خليل"
            subtitle="استشاري أمراض القلب والأوعية الدموية"
        />

        <!-- 🔹 2. Main Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 flex flex-col justify-between text-center">
            
            <!-- Hero Graphic & Doctor Brand -->
            <div class="space-y-5 pt-4">
                <!-- Branding Card -->
                <div class="relative mx-auto w-20 h-20 rounded-3xl bg-gradient-to-tr from-clinic-primary to-clinic-primary-hover p-1 shadow-md shadow-clinic-primary/20 flex items-center justify-center">
                    <div class="w-full h-full bg-clinic-card rounded-[22px] flex items-center justify-center text-clinic-primary">
                        <span class="material-symbols-outlined text-[40px]">cardiology</span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        العيادة الرقمية التخصصية
                    </div>
                    <h1 class="text-xl font-black text-clinic-text">عيادة د. أحمد خليل</h1>
                    <p class="text-xs text-clinic-muted leading-relaxed px-2 font-medium">
                        بوابتك الطبية الذكية لمتابعة صحة القلب، حجز المواعيد، واستشارات الفيديو المباشرة بكل أمان.
                    </p>

                    <!-- Doctor / Workspace Quick Switcher -->
                    <div class="pt-1">
                        <a href="/mobile/workspaces" class="inline-flex items-center gap-1.5 py-1.5 px-3.5 rounded-full bg-clinic-card border border-clinic-primary/30 hover:border-clinic-primary shadow-2xs text-[11px] font-bold text-clinic-text hover:text-clinic-primary transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">hub</span>
                            <span>العيادة النشطة: د. أحمد خليل</span>
                            <span class="text-[10px] text-clinic-primary font-black">(تغيير)</span>
                            <span class="material-symbols-outlined text-[13px]">chevron_left</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Group -->
            <div class="space-y-3 pt-6">
                <!-- Login Button -->
                <a href="/mobile/login" class="w-full py-3.5 px-4 bg-gradient-to-r from-clinic-primary to-clinic-primary-hover hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">login</span>
                    <span>تسجيل الدخول بالهاتف</span>
                </a>

                <!-- Register Button -->
                <a href="/mobile/register" class="w-full py-3.5 px-4 bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-primary border-2 border-clinic-primary/30 font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-2xs transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">person_add</span>
                    <span>إنشاء حساب مريض جديد</span>
                </a>

                <!-- Guest Booking Link -->
                <div class="pt-2">
                    <a href="/mobile/booking" class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors flex items-center justify-center gap-1 mx-auto cursor-pointer">
                        <span>المتابعة كزائر لحجز موعد سريع</span>
                        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                    </a>
                </div>
            </div>

            <!-- Footer Compliance -->
            <div class="pt-4 pb-2 text-[10px] text-clinic-muted">
                بمتابعتك فإنك توافق على 
                <a href="#" class="text-clinic-primary font-bold hover:underline">شروط الاستخدام</a> و
                <a href="#" class="text-clinic-primary font-bold hover:underline">سياسة الخصوصية الطبية</a>
            </div>

        </div>

    </div>
</x-mobile.layout>
