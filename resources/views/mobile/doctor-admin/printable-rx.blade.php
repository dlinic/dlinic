<x-mobile.layout :activeTab="'home'">
    <x-slot:title>قالب الروشتة القابلة للطباعة - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="معاينة الروشتة للطباعة" subtitle="نموذج الروشتة الورقية والرقمية" :showMenu="true" :showThemeToggle="false" />

        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            <!-- ورقة الروشتة الفاخرة (Printable RX Canvas) -->
            <div class="bg-white text-slate-900 rounded-3xl p-6 shadow-md border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b-2 border-teal-700 pb-3">
                    <div>
                        <h3 class="text-sm font-black text-teal-800">{{ $data['doctor_name'] }}</h3>
                        <p class="text-[9px] text-slate-600 font-bold">{{ $data['doctor_title'] }}</p>
                    </div>
                    <span class="text-xl font-serif font-black text-teal-700">℞</span>
                </div>

                <div class="flex items-center justify-between text-[10px] text-slate-700 font-bold border-b border-slate-200 pb-2">
                    <span>المريض: {{ $data['patient_name'] }}</span>
                    <span>التاريخ: <strong class="font-mono">{{ $data['date'] }}</strong></span>
                </div>

                <!-- نص الأدوية بالروشتة -->
                <div class="space-y-3 py-2 min-h-[140px] text-xs font-mono">
                    <div>
                        <strong class="text-teal-900 block text-xs">1. Concor 5mg Tab</strong>
                        <span class="text-[10px] text-slate-600 font-cairo">قرص واحد يومياً صباحاً على الريق.</span>
                    </div>
                    <div>
                        <strong class="text-teal-900 block text-xs">2. Lipitor 20mg Tab</strong>
                        <span class="text-[10px] text-slate-600 font-cairo">قرص واحد يومياً مساءً قبل النوم.</span>
                    </div>
                </div>

                <!-- تذييل الروشتة والباركود -->
                <div class="border-t border-slate-200 pt-3 flex items-center justify-between text-[9px] text-slate-500">
                    <div>
                        <span>{{ $data['clinic_header'] }}</span>
                        <span class="block font-mono">{{ $data['clinic_phone'] }}</span>
                    </div>
                    <span class="font-mono font-bold">{{ $data['rx_code'] }}</span>
                </div>
            </div>

            <!-- أزرار الطباعة والمشاركة -->
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">print</span>
                    <span>طباعة الروشتة</span>
                </button>
                <button type="button" class="bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold py-3 rounded-2xl flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">share</span>
                    <span>إرسال واتساب</span>
                </button>
            </div>
        </div>
    </div>
</x-mobile.layout>
