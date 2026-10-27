<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>معاينة وطباعة الروشتة الطبية A5 | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header (مخفي أثناء الطباعة) -->
        <div class="print:hidden">
            <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/rx-builder" title="الروشتة الطبية الرسمية (A5)" subtitle="معاينة نموذج الطباعة والباركود" :showMenu="true" :showThemeToggle="false" />
        </div>

        <!-- 🔹 Main Container -->
        <div class="p-3 space-y-4 pb-28 text-right print:p-0 print:overflow-visible">

            <!-- 🌟 ورقة الروشتة الطبية الفاخرة (Printable A5 Canvas) -->
            <div id="printable-rx-canvas" class="bg-white text-slate-900 rounded-3xl p-5 shadow-lg border border-slate-200/80 space-y-3.5 relative overflow-hidden select-text print:shadow-none print:border-none print:rounded-none print:p-6 print:m-0">

                <!-- 🔹 1. ترويسة الروشتة الرسمية (Header) -->
                <div class="border-b-2 border-blue-900/80 pb-3 flex items-start justify-between gap-2">
                    <!-- جهة اليمين: بيانات الطبيبة -->
                    <div class="space-y-0.5 text-right">
                        <h2 class="text-sm font-black text-blue-950 font-cairo">{{ $data['doctor_name'] }}</h2>
                        <p class="text-[10px] text-blue-800 font-bold leading-tight">{{ $data['doctor_title'] }}</p>
                        <p class="text-[8.5px] text-slate-600 font-medium">{{ $data['doctor_subspecialty'] }}</p>
                    </div>

                    <!-- جهة اليسار: بيانات العيادة والشعار -->
                    <div class="space-y-0.5 text-left text-[9px] text-slate-600 shrink-0">
                        <span class="font-black text-blue-950 block text-[10px]">{{ $data['clinic_header'] }}</span>
                        <span class="block font-mono text-slate-500">{{ $data['clinic_phone'] }}</span>
                        <span class="block text-[8px] text-slate-400 max-w-[130px] leading-tight">{{ $data['clinic_address'] }}</span>
                    </div>
                </div>

                <!-- 🔹 2. بيانات المريض والعلامات الحيوية (Patient Pediatric Vitals) -->
                <div class="bg-blue-50/80 rounded-2xl p-2.5 border border-blue-200/60 flex items-center justify-between text-[10px] font-bold text-slate-800">
                    <div class="flex items-center gap-2">
                        <span>المريض: <strong class="text-blue-950 font-black">{{ $data['patient_name'] }}</strong></span>
                        <span>•</span>
                        <span>العمر: <strong class="font-mono text-slate-700">{{ $data['patient_age'] }}</strong></span>
                    </div>

                    <div class="flex items-center gap-2 font-mono">
                        @if(!empty($data['patient_weight']) && $data['patient_weight'] !== '-')
                            <span class="bg-blue-200/70 text-blue-900 px-2 py-0.5 rounded-lg text-[9px]">الوزن: {{ $data['patient_weight'] }}</span>
                        @endif
                        @if(!empty($data['patient_bp']))
                            <span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-lg text-[9px]">BP: {{ $data['patient_bp'] }}</span>
                        @endif
                        @if(!empty($data['temperature']))
                            <span class="bg-rose-100 text-rose-800 px-2 py-0.5 rounded-lg text-[9px]">{{ $data['temperature'] }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-between text-[9px] text-slate-500 border-b border-slate-200/70 pb-2 px-1">
                    <span>التشخيص: <strong class="text-slate-800 font-bold">{{ $data['diagnosis'] }}</strong></span>
                    <span>التاريخ: <strong class="font-mono text-slate-700">{{ $data['date'] }}</strong></span>
                </div>

                <!-- 🔹 3. جسم الروشتة والأدوية (℞ Prescription List) -->
                <div class="relative min-h-[220px] py-1 text-right space-y-3">
                    <!-- علامة مائية وشعار ℞ -->
                    <div class="flex items-center justify-between pr-1">
                        <span class="text-2xl font-serif font-black text-blue-900 select-none">℞</span>
                        <span class="text-[9px] text-slate-400 font-mono">كود الروشتة: {{ $data['rx_code'] }}</span>
                    </div>

                    <!-- قائمة الأدوية بالجرعات الدقيقة -->
                    <div class="space-y-3 pr-2">
                        @foreach ($data['medicines'] as $med)
                            <div class="border-r-2 border-blue-600 pr-2.5 space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-mono font-black text-blue-950">{{ $med['num'] }}. {{ $med['name'] }}</h4>
                                </div>
                                <p class="text-[10px] font-bold text-slate-800 font-cairo leading-relaxed">
                                    {{ $med['dose'] }}
                                </p>
                                <p class="text-[8.5px] text-slate-500 font-medium italic">
                                    * ملاحظة: {{ $med['note'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- 🔹 4. نصائح وإرشادات الرعاية المنزلية -->
                <div class="bg-slate-50 rounded-2xl p-2.5 border border-slate-200 text-[9px] text-slate-700 space-y-1">
                    <span class="font-black text-blue-950 block">{{ !empty($data['is_pediatric']) ? 'إرشادات هامة لولي الأمر:' : 'إرشادات هامة للمريض:' }}</span>
                    <ul class="list-disc list-inside space-y-0.5 text-slate-600">
                        @foreach ($data['instructions'] as $inst)
                            <li>{{ $inst }}</li>
                        @endforeach
                    </ul>
                    <p class="text-[8px] text-rose-600 font-bold pt-0.5">{{ $data['emergency_note'] }}</p>
                </div>

                <!-- 🔹 5. التذييل والختم والـ QR للتحقق (Footer & Official Stamp) -->
                <div class="border-t border-slate-200 pt-3 flex items-end justify-between">
                    <!-- باركود و QR للتحقق بالصيدلية -->
                    <div class="flex items-center gap-2">
                        <div class="w-12 h-12 bg-slate-100 rounded-xl border border-slate-300 p-1 flex items-center justify-center">
                            <!-- SVG QR Placeholder -->
                            <svg class="w-full h-full text-slate-800" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M2 2h8v8H2V2zm2 2v4h4V4H4zm10-2h8v8h-8V2zm2 2v4h4V4h-4zM2 14h8v8H2v-8zm2 2v4h4v-4H4zm14 0h2v2h-2v-2zm-4 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2 2h2v2h-2v-2zm-4 0h2v2h-2v-2z"/>
                            </svg>
                        </div>
                        <div class="text-[8px] text-slate-400 font-mono">
                            <span class="block font-bold text-slate-700">Digital Rx Verification</span>
                            <span>مسح الكود للصرف الآمن</span>
                        </div>
                    </div>

                    <!-- الختم الرسمي وتوقيع الطبيب -->
                    <div class="text-center relative">
                        <!-- ختم العيادة الافتراضي الأنيق -->
                        <div class="w-20 h-10 border border-dashed border-blue-600/70 rounded-full flex flex-col items-center justify-center rotate-[-4deg] bg-blue-50/50 text-[7px] text-blue-900 font-bold leading-none py-1">
                            <span>{{ $data['doctor_name'] }}</span>
                            <span class="font-mono text-[6.5px] text-blue-700">CLINIC VERIFIED</span>
                            <span>{{ $data['specialty_name'] ?? 'الطب العام' }}</span>
                        </div>
                        <span class="text-[8px] text-slate-500 block mt-1 font-cairo">توقيع الطبيب المعالج</span>
                    </div>
                </div>

            </div>

            <!-- 🔹 6. شريط إجراءات الطباعة والمشاركة (مخفي أثناء الطباعة) -->
            <div class="space-y-2 pt-2 print:hidden">
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="window.print()" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">print</span>
                        <span>طباعة الروشتة (A5)</span>
                    </button>

                    <a href="https://wa.me/?text={{ urlencode('روشتة ' . ($data['patient_name'] ?? 'المريض') . ' - ' . ($data['clinic_header'] ?? 'العيادة') . ': ' . route('mobile.doctor-admin.printable-rx')) }}" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">send</span>
                        <span>{{ !empty($data['is_pediatric']) ? 'إرسال واتساب للأم' : 'إرسال واتساب للمريض' }}</span>
                    </a>
                </div>

                <a href="{{ route('mobile.doctor-admin.dashboard') }}" class="w-full bg-clinic-card border border-clinic-border text-clinic-text text-xs font-bold py-2.5 rounded-2xl hover:bg-clinic-bg-subtle flex items-center justify-center gap-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    <span>العودة للوحة تحكم العيادة</span>
                </a>
            </div>

        </div>
    </div>
</x-mobile.layout>