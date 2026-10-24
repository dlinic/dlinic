<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إرسال إشعار جماعي للمرضى | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="الإشعارات الجماعية (Broadcast)" subtitle="إرسال تنبيهات وتوجيهات لجميع المرضى" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Main Container -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">

            <!-- 1. نموذج إنشاء إشعار فوري جديد -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">campaign</span>
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">إنشاء إشعار فوري جديد</h4>
                            <span class="text-[9px] text-clinic-muted font-bold block">إرسال Push Notification لحظي لهواتف المرضى</span>
                        </div>
                    </div>

                    <span class="text-[9px] font-bold text-clinic-primary font-mono bg-clinic-primary-soft px-2.5 py-0.5 rounded-full border border-clinic-primary/20">
                        {{ $data['audience_count'] }}
                    </span>
                </div>

                <!-- اختيار الشريحة المستهدفة (Audience Selector) -->
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-clinic-muted block">الفئة المستهدفة من المرضى:</label>
                    <div class="grid grid-cols-2 gap-1.5 text-[10px] font-bold">
                        <label class="bg-clinic-bg-subtle border border-clinic-primary/40 rounded-xl p-2 flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="audience" checked class="text-clinic-primary" />
                            <span>جميع المرضى (3,420)</span>
                        </label>
                        <label class="bg-clinic-bg-subtle border border-clinic-border/60 rounded-xl p-2 flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="audience" class="text-clinic-primary" />
                            <span>أمهات الرضع (840)</span>
                        </label>
                        <label class="bg-clinic-bg-subtle border border-clinic-border/60 rounded-xl p-2 flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="audience" class="text-clinic-primary" />
                            <span>حساسية الصدر (410)</span>
                        </label>
                        <label class="bg-clinic-bg-subtle border border-clinic-border/60 rounded-xl p-2 flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="audience" class="text-clinic-primary" />
                            <span>كشوفات اليوم (18)</span>
                        </label>
                    </div>
                </div>

                <!-- قوالب جاهزة سريعة بنقرة واحدة -->
                <div class="space-y-1">
                    <span class="text-[9px] font-black text-clinic-muted block">قوالب مقترحة سريعة:</span>
                    <div class="flex flex-wrap gap-1">
                        <button type="button" onclick="fillTemplate('تنبيه بمواعيد التطعيمات الإضافية', 'نحيطكم علماً بتوافر جرعات تطعيم الروتا والمكورات الرئوية بفرع العيادة الرئيسي.')" class="text-[9px] font-bold px-2 py-1 rounded-lg bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 transition-colors">
                            + تطعيمات إضافية
                        </button>
                        <button type="button" onclick="fillTemplate('إرشادات الوقاية من نزلات البرد', 'نظراً لتقلبات الطقس الحالية، يرجى تجنب التيارات الباردة والحرص على قطرات الأنف والتهوية الجيدة.')" class="text-[9px] font-bold px-2 py-1 rounded-lg bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 transition-colors">
                            + تقلبات الطقس
                        </button>
                        <button type="button" onclick="fillTemplate('تعديل طارئ في مواعيد العيادة', 'نعتذر عن استقبال الكشوفات يوم الأحد لظروف طارئة، وسيتم استئناف العمل الإثنين.')" class="text-[9px] font-bold px-2 py-1 rounded-lg bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 transition-colors">
                            + إجازة طارئة
                        </button>
                    </div>
                </div>

                <!-- حقول الإدخال -->
                <div class="space-y-2.5">
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">عنوان الإشعار (يظهر كعنوان رئيسي بالهاتف)</label>
                        <input type="text" id="broadcast-title-input" placeholder="مثال: تنبيه هام بشأن مواعيد التطعيمات" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">نص الرسالة</label>
                        <textarea rows="3" id="broadcast-msg-input" placeholder="اكتب نص الإشعار الموجز والمفيد للمرضى هنا..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right leading-relaxed"></textarea>
                    </div>
                </div>

                <!-- زر الإرسال الفوري -->
                <button type="button" onclick="window.showToast('تم إرسال الإشعار الجماعي الفوري بنجاح للأمهات 📢', 'success')" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>إرسال الإشعار الفوري الآن (Push Notification)</span>
                </button>
            </div>

            <!-- 2. سجل الإشعارات المرسلة سابقاً -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">سجل الإشعارات المرسلة سابقاً</h5>
                    <span class="text-[9px] text-clinic-muted font-bold">آخر 30 يوماً</span>
                </div>

                <div class="space-y-2.5">
                    @foreach ($data['recent_broadcasts'] as $b)
                        <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-1.5">
                            <div class="flex items-center justify-between">
                                <h6 class="text-xs font-black text-clinic-text">{{ $b['title'] }}</h6>
                                <span class="text-[9px] font-mono text-clinic-muted">{{ $b['date'] }}</span>
                            </div>
                            <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-1 border-t border-clinic-border/40">
                                <span>المستهدفون: <strong class="text-clinic-text">{{ $b['sent_to'] }}</strong></span>
                                <span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[13px]">done_all</span>
                                    <span>تم التسليم (98%)</span>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>

    <script>
        function fillTemplate(title, msg) {
            const titleInput = document.getElementById('broadcast-title-input');
            const msgInput = document.getElementById('broadcast-msg-input');
            if (titleInput && msgInput) {
                titleInput.value = title;
                msgInput.value = msg;
            }
        }
    </script>
</x-mobile.layout>