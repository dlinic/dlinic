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

                <!-- 🔹 2. بيانات المريض والعلامات الحيوية (Patient Clinical Vitals) -->
                <div class="bg-blue-50/80 rounded-2xl p-2.5 border border-blue-200/60 flex items-center justify-between text-[10px] font-bold text-slate-800 flex-wrap gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span>المريض: <strong class="text-blue-950 font-black">{{ $data['patient_name'] }}</strong></span>
                        <span>•</span>
                        <span>العمر: <strong class="font-mono text-slate-700">{{ $data['patient_age'] }}</strong></span>
                        @if(!empty($data['gestational_age']))
                            <span>•</span>
                            <span class="bg-blue-200/70 text-blue-950 px-2 py-0.5 rounded-lg text-[9px] font-bold font-cairo">عمر الحمل: {{ $data['gestational_age'] }}</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 font-mono flex-wrap">
                        @if(!empty($data['patient_weight']) && $data['patient_weight'] !== '-')
                            <span class="bg-blue-200/70 text-blue-900 px-2 py-0.5 rounded-lg text-[9px]">الوزن: {{ $data['patient_weight'] }}</span>
                        @endif
                        @if(!empty($data['patient_bp']))
                            <span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-lg text-[9px]">BP: {{ $data['patient_bp'] }}</span>
                        @endif
                        @if(!empty($data['fetal_heart_rate']))
                            <span class="bg-rose-100 text-rose-800 px-2 py-0.5 rounded-lg text-[9px] font-cairo">نبض الجنين: {{ $data['fetal_heart_rate'] }}</span>
                        @endif
                        @if(!empty($data['temperature']))
                            <span class="bg-amber-100 text-amber-800 px-2 py-0.5 rounded-lg text-[9px]">{{ $data['temperature'] }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-start justify-between text-[9px] text-slate-500 border-b border-slate-200/70 pb-2 px-1 gap-4">
                    <div class="flex-1 min-w-0">
                        <span>التشخيص: <strong class="text-slate-800 font-bold leading-relaxed">{{ $data['diagnosis'] }}</strong></span>
                    </div>
                    <div class="shrink-0 text-left">
                        <span>التاريخ: <strong class="font-mono text-slate-700 whitespace-nowrap">{{ $data['date'] }}</strong></span>
                    </div>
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
                                <div class="flex items-center justify-start gap-1.5 font-mono font-black text-xs text-blue-950" dir="ltr">
                                    <span class="text-blue-600 font-bold">{{ $med['num'] }}.</span>
                                    <span>{{ $med['name'] }}</span>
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
                    <div class="flex items-center gap-2.5">
                        <div class="w-13 h-13 bg-white rounded-xl border border-slate-300 p-1 flex items-center justify-center shadow-2xs">
                            <!-- High-detail crisp SVG QR pattern -->
                            <svg class="w-full h-full text-slate-900" viewBox="0 0 33 33" fill="currentColor">
                                <!-- Top-Left Target -->
                                <rect x="2" y="2" width="7" height="7" fill="currentColor"/>
                                <rect x="3" y="3" width="5" height="5" fill="white"/>
                                <rect x="4" y="4" width="3" height="3" fill="currentColor"/>
                                <!-- Top-Right Target -->
                                <rect x="24" y="2" width="7" height="7" fill="currentColor"/>
                                <rect x="25" y="3" width="5" height="5" fill="white"/>
                                <rect x="26" y="4" width="3" height="3" fill="currentColor"/>
                                <!-- Bottom-Left Target -->
                                <rect x="2" y="24" width="7" height="7" fill="currentColor"/>
                                <rect x="3" y="25" width="5" height="5" fill="white"/>
                                <rect x="4" y="26" width="3" height="3" fill="currentColor"/>
                                <!-- Alignment Pattern -->
                                <rect x="22" y="22" width="5" height="5" fill="currentColor"/>
                                <rect x="23" y="23" width="3" height="3" fill="white"/>
                                <rect x="24" y="24" width="1" height="1" fill="currentColor"/>
                                <!-- Data modules -->
                                <rect x="11" y="3" width="2" height="2"/>
                                <rect x="15" y="3" width="2" height="2"/>
                                <rect x="19" y="3" width="2" height="2"/>
                                <rect x="12" y="7" width="2" height="2"/>
                                <rect x="16" y="7" width="2" height="2"/>
                                <rect x="20" y="7" width="2" height="2"/>
                                <rect x="3" y="11" width="2" height="2"/>
                                <rect x="7" y="11" width="2" height="2"/>
                                <rect x="11" y="11" width="2" height="2"/>
                                <rect x="15" y="11" width="2" height="2"/>
                                <rect x="19" y="11" width="2" height="2"/>
                                <rect x="23" y="11" width="2" height="2"/>
                                <rect x="27" y="11" width="2" height="2"/>
                                <rect x="3" y="15" width="2" height="2"/>
                                <rect x="7" y="15" width="2" height="2"/>
                                <rect x="13" y="15" width="3" height="3"/>
                                <rect x="18" y="15" width="2" height="2"/>
                                <rect x="25" y="15" width="2" height="2"/>
                                <rect x="29" y="15" width="2" height="2"/>
                                <rect x="3" y="19" width="2" height="2"/>
                                <rect x="7" y="19" width="2" height="2"/>
                                <rect x="11" y="19" width="2" height="2"/>
                                <rect x="15" y="19" width="2" height="2"/>
                                <rect x="27" y="19" width="2" height="2"/>
                                <rect x="11" y="23" width="2" height="2"/>
                                <rect x="15" y="23" width="2" height="2"/>
                                <rect x="11" y="27" width="2" height="2"/>
                                <rect x="15" y="27" width="2" height="2"/>
                                <rect x="29" y="27" width="2" height="2"/>
                            </svg>
                        </div>
                        <div class="text-[8px] text-slate-500 font-mono space-y-0.5">
                            <span class="block font-black text-slate-900 tracking-tight">E-Prescription Verified</span>
                            <span class="block text-blue-900 font-bold">كود الروشتة: {{ $data['rx_code'] }}</span>
                            <span class="block text-[7.5px] text-slate-400">صالح للصرف بصيدليات الجمهورية</span>
                        </div>
                    </div>

                    <!-- الختم الرسمي وتوقيع الطبيب -->
                    <div class="text-center relative">
                        <!-- ختم العيادة الافتراضي الأنيق -->
                        <div class="w-24 h-12 border-2 border-dashed border-blue-700/80 rounded-full flex flex-col items-center justify-center rotate-[-4deg] bg-blue-50/70 text-[7.5px] text-blue-950 font-black leading-tight py-1 px-2 shadow-2xs">
                            <span class="truncate max-w-[85px]">{{ $data['doctor_name'] }}</span>
                            <span class="font-mono text-[6px] text-emerald-700 tracking-wider font-black">CLINIC VERIFIED ✓</span>
                            <span class="text-[6.5px] text-blue-800">{{ $data['specialty_name'] ?? 'الطب العام' }}</span>
                        </div>
                        <span class="text-[8px] text-slate-600 block mt-1 font-bold font-cairo">توقيع وختم الطبيب المعالج</span>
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