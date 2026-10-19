<x-mobile.layout :activeTab="'home'">
    <x-slot:title>إرسال إشعار جماعي للمرضى - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="الإشعارات الجماعية (Broadcast)" subtitle="إرسال تنبيهات لجميع المرضى" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text">إرسال إشعار جديد</span>
                    <span class="text-[9px] font-bold text-clinic-primary font-mono bg-clinic-primary-soft px-2.5 py-0.5 rounded-full">{{ $data['audience_count'] }}</span>
                </div>

                <div class="space-y-2.5">
                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">عنوان التنبيه</label>
                        <input type="text" placeholder="مثال: تنبيه هام بشأن مواعيد العيادة" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-clinic-muted block mb-1">نص الرسالة</label>
                        <textarea rows="3" placeholder="اكتب نص الإشعار هنا..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-3 text-xs font-medium text-clinic-text focus:outline-none focus:border-clinic-primary"></textarea>
                    </div>
                </div>

                <button type="button" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>إرسال الإشعار فوراً للمرضى</span>
                </button>
            </div>

            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">الإشعارات المرسلة سابقاً</h5>
                <div class="space-y-2">
                    @foreach ($data['recent_broadcasts'] as $b)
                        <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1">
                            <h6 class="text-xs font-black text-clinic-text">{{ $b['title'] }}</h6>
                            <div class="flex items-center justify-between text-[9px] text-clinic-muted">
                                <span>المرسل إليهم: {{ $b['sent_to'] }}</span>
                                <span class="font-mono">{{ $b['date'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-mobile.layout>
