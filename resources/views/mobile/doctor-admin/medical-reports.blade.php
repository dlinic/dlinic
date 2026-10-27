<x-mobile.layout :activeTab="'patients'">
    <x-slot:title>مُولّد التقارير والشهادات الطبية | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="التقارير والشهادات الطبية" subtitle="إصدار الإجازات المرضية وشهادات اللياقة والتقارير المعتمدة" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Template Selector Bar -->
        <div class="px-4 pt-3 pb-2 space-y-2 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <span class="text-[10px] font-bold text-clinic-muted block">اختر نوع التقرير أو الشهادة الطبية:</span>
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-right" id="template-pills">
                @if (!empty($data['is_pediatric']))
                    <button type="button" onclick="selectTemplate('school_leave')" id="btn-tpl-school_leave" class="tpl-btn text-[10px] font-extrabold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                        <span>🏫 إجازة مدرسية وعذر غياب</span>
                    </button>
                    <button type="button" onclick="selectTemplate('fitness')" id="btn-tpl-fitness" class="tpl-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>🏊 شهادة لياقة للنادي والسباحة</span>
                    </button>
                    <button type="button" onclick="selectTemplate('fit_to_fly')" id="btn-tpl-fit_to_fly" class="tpl-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>✈️ تصريح سفر جوي للرضيع</span>
                    </button>
                @else
                    <button type="button" onclick="selectTemplate('work_leave')" id="btn-tpl-work_leave" class="tpl-btn text-[10px] font-extrabold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                        <span>🏢 إجازة مرضية وعذر عمل</span>
                    </button>
                    <button type="button" onclick="selectTemplate('fitness')" id="btn-tpl-fitness" class="tpl-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                        <span>📋 شهادة لياقة طبية عامة</span>
                    </button>
                @endif
                <button type="button" onclick="selectTemplate('general_report')" id="btn-tpl-general_report" class="tpl-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>📑 تقرير طبي علاجي شامل</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Scrollable Editor & Live Preview Area -->
        <div class="p-4 space-y-4 pb-32 text-right">
            
            <!-- 1. Live Certificate Paper Visual Preview (A5 Canvas Simulation) -->
            <div class="bg-white text-slate-900 rounded-3xl p-4 border border-amber-200/80 shadow-md relative overflow-hidden select-text text-right space-y-3 font-sans" id="certificate-canvas">
                <!-- Background subtle watermark -->
                <div class="absolute inset-0 flex items-center justify-center pointer-events-none select-none" style="opacity: 0.04;">
                    <span class="material-symbols-outlined text-blue-900" style="font-size: 160px; line-height: 1;">local_hospital</span>
                </div>

                <!-- Clinic & Doctor Header -->
                <div class="flex items-center justify-between border-b-2 border-blue-600/30 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-10 h-10 rounded-xl bg-blue-700 text-white flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[24px]">medical_services</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-black text-blue-950 font-cairo">{{ $data['doctor_name'] ?? 'عيادة الطبيب المعالج' }}</h4>
                            <p class="text-[8px] text-blue-800 font-bold">{{ $data['doctor_title'] ?? 'استشاري ورئيس قسم' }}</p>
                            <p class="text-[7px] text-slate-500 font-mono">{{ $data['clinic_name'] ?? 'المركز الطبي التخصصي' }}</p>
                        </div>
                    </div>
                    <div class="text-left font-mono">
                        <span class="text-[8px] text-slate-500 block">رقم الشهادة:</span>
                        <span class="text-[10px] font-extrabold text-blue-900 block" id="preview-report-id">REP-2026-088</span>
                        <span class="text-[8px] text-slate-500 block">25 أكتوبر 2026</span>
                    </div>
                </div>

                <!-- Report Title Banner -->
                <div class="text-center py-1 bg-blue-50 rounded-xl border border-blue-200">
                    <h3 class="text-xs font-extrabold text-blue-900 font-cairo" id="preview-title">{{ !empty($data['is_pediatric']) ? 'تقرير إجازة مرضية وعذر غياب مدرسي' : 'تقرير إجازة مرضية وعذر طبي معتمد' }}</h3>
                </div>

                <!-- Recipient Entity -->
                <div class="text-[10px] text-slate-700 font-bold">
                    <span>إلى السادة إدارة: </span>
                    <strong class="text-blue-950 underline font-cairo" id="preview-destination">{{ !empty($data['is_pediatric']) ? 'إدارة المدرسة / الحضانة' : 'جهة العمل / الشؤون الإدارية المختصة' }}</strong>
                    <span>المحترمين،،</span>
                </div>

                @php
                    $isPediaInit = !empty($data['is_pediatric']);
                    $firstReport = $data['recent_reports'][0] ?? null;
                    $initPatientName = $firstReport['patient_name'] ?? ($isPediaInit ? 'آدم حسام الدين' : 'أحمد محمود سالم');
                    $initPatientAge = $firstReport['patient_age'] ?? ($isPediaInit ? '4 سنوات' : '34 سنة');
                    $initDiagnosis = $firstReport['diagnosis'] ?? ($isPediaInit ? 'التهاب شعبي حاد وارتفاع بدرجة الحرارة' : 'نزلة شعبية حادة وإجهاد يستلزم الراحة التامة');
                    $initPersonLabel = $isPediaInit ? 'الطفل' : 'المريض';
                    $initDuration = $isPediaInit ? '3 أيام (حتى الثلاثاء 27 أكتوبر)' : '3 أيام (إجازة مرضية معتمدة للراحة)';
                @endphp
                <!-- Medical Statement Content -->
                <div class="text-[10px] text-slate-800 leading-relaxed space-y-2 bg-slate-50/70 p-3 rounded-2xl border border-slate-200">
                    <p id="preview-body-text">
                        تشهد العيادة بأن {{ $initPersonLabel }}: <strong class="text-blue-950 font-cairo" id="preview-child-name">{{ $initPatientName }}</strong> (العمر: {{ $initPatientAge }}), قد خضع للكشف الطبي بالعيادة بتاريخ 25 أكتوبر 2026، وقد تبيّن إصابته بـ: <strong class="text-rose-700 font-cairo" id="preview-diagnosis">{{ $initDiagnosis }}</strong>.
                    </p>
                    <p id="preview-recommendation" class="font-bold text-blue-950">
                        وبناءً على التقييم السريري يوصى بمنح {{ $initPersonLabel }} راحة تامة لمدة: <span class="bg-amber-100 text-amber-900 px-2 py-0.5 rounded-md font-mono" id="preview-duration">{{ $initDuration }}</span> {{ $isPediaInit ? 'لمنع انتقال العدوى وسرعة تماثله للشفاء.' : 'لاستكمال الخطة العلاجية وتماثله للشفاء التام.' }}
                    </p>
                </div>

                <!-- Official Verification Footer (Signature, Stamp, QR) -->
                <div class="flex items-end justify-between pt-2 border-t border-slate-200">
                    <!-- QR Code verification badge -->
                    <div class="flex items-center gap-1.5">
                        <div class="w-10 h-10 bg-slate-100 border border-slate-300 rounded-lg p-0.5 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[32px] text-slate-800">qr_code_2</span>
                        </div>
                        <div class="text-[7px] text-slate-500 font-mono">
                            <span>وثيقة رقمية معتمدة</span><br>
                            <span class="text-emerald-700 font-bold">تم التحقق سريرياً ✔</span>
                        </div>
                    </div>

                    <!-- Stamp & Signature Circle -->
                    <div class="relative text-center">
                        <div class="w-16 h-16 rounded-full border-2 border-dashed border-blue-800/40 flex flex-col items-center justify-center text-[7px] text-blue-900 p-1 bg-blue-50/40 rotate-[-8deg]">
                            <span class="font-extrabold text-[8px]">ختم العيادة الرسمي</span>
                            <span class="material-symbols-outlined text-[14px] text-blue-700 my-0.5">verified_user</span>
                            <span class="font-mono text-[6px] truncate max-w-[55px]">{{ strtoupper(Str::slug($data['doctor_name'] ?? 'DOCTOR CLINIC', ' ')) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Interactive Form Inputs Card -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2">
                    <span class="text-xs font-black text-clinic-text">تخصيص بيانات التقرير</span>
                    <span class="text-[9px] font-mono text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-lg">إصدار لحظي</span>
                </div>

                <!-- Child / Patient Select -->
                <div>
                    <label class="block text-[10px] font-bold text-clinic-muted mb-1">{{ !empty($data['is_pediatric']) ? 'اسم الطفل المريض *' : 'اسم المراجع / المريض *' }}</label>
                    <select id="input-child-select" onchange="updateCertificateLive()" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        @foreach ($data['patient_options'] ?? [] as $opt)
                            <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Diagnosis Input -->
                <div>
                    <label class="block text-[10px] font-bold text-clinic-muted mb-1">التشخيص الطبي والحالة السريرية *</label>
                    <input type="text" id="input-diagnosis" oninput="updateCertificateLive()" value="{{ $data['default_diagnosis'] ?? 'فحص إكلينيكي وتشخيص معتمد' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                <!-- Destination School / Club / Workplace -->
                <div>
                    <label class="block text-[10px] font-bold text-clinic-muted mb-1">الجهة الموجه إليها التقرير *</label>
                    <input type="text" id="input-destination" oninput="updateCertificateLive()" value="{{ $data['default_destination'] ?? 'إلى السادة جهة العمل المحترمة' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                <!-- Days of Rest / Recommendation -->
                <div>
                    <label class="block text-[10px] font-bold text-clinic-muted mb-1.5">مدة الراحة / التوصية الطبية</label>
                    <div class="grid grid-cols-4 gap-1.5 text-center">
                        <button type="button" onclick="setDuration('يومان (48 ساعة)')" class="py-1.5 text-[10px] font-bold rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border">يومان</button>
                        <button type="button" onclick="setDuration('3 أيام')" class="py-1.5 text-[10px] font-bold rounded-xl bg-clinic-primary text-white shadow-xs">3 أيام</button>
                        <button type="button" onclick="setDuration('5 أيام')" class="py-1.5 text-[10px] font-bold rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border">5 أيام</button>
                        <button type="button" onclick="setDuration('أسبوع كامل')" class="py-1.5 text-[10px] font-bold rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border">أسبوع</button>
                    </div>
                </div>

                <!-- Quick Action Share & Print Buttons -->
                <div class="pt-2 flex items-center gap-2">
                    <button type="button" onclick="printReport()" class="flex-1 py-3 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl flex items-center justify-center gap-1.5 shadow-xs hover:opacity-90 transition-all">
                        <span class="material-symbols-outlined text-[18px]">print</span>
                        <span>طباعة التقرير فوراً</span>
                    </button>
                    <button type="button" onclick="sendViaWhatsApp()" class="py-3 px-4 bg-emerald-600 text-white text-xs font-extrabold rounded-2xl flex items-center justify-center gap-1 shadow-xs hover:bg-emerald-700 transition-all">
                        <span class="material-symbols-outlined text-[18px]">send</span>
                        <span>{{ !empty($data['is_pediatric']) ? 'واتساب للأم' : 'واتساب للمريض' }}</span>
                    </button>
                </div>
            </div>

            <!-- 3. Archive of Previously Issued Reports -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-black text-clinic-text">الشهادات الصادرة مؤخراً بالعيادة</span>
                    <span class="text-[9px] font-mono text-clinic-muted font-bold">{{ $data['total_issued_month'] }} شهادة هذا الشهر</span>
                </div>

                <div class="space-y-2">
                    @forelse ($data['recent_reports'] as $rep)
                        <div class="p-3 bg-clinic-card rounded-2xl border border-clinic-border flex items-center justify-between hover:border-clinic-primary/40 transition-all">
                            <div class="space-y-1">
                                <div class="flex items-center gap-1.5">
                                    <h5 class="text-xs font-extrabold text-clinic-text">{{ $rep['patient_name'] ?? $rep['child_name'] }}</h5>
                                    <span class="text-[8px] font-mono font-bold text-clinic-muted bg-clinic-bg-subtle px-1.5 py-0.5 rounded">{{ $rep['id'] }}</span>
                                </div>
                                <p class="text-[10px] text-clinic-primary font-bold">{{ $rep['type_label'] }} • <span class="text-clinic-muted">{{ $rep['destination'] }}</span></p>
                                <span class="text-[9px] text-clinic-muted font-mono block">{{ $rep['date'] }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" onclick="window.showToast('تمت إعادة تحميل التقرير للمعاينة', 'info')" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-primary flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                </button>
                                <button type="button" onclick="window.showToast('{{ !empty($data['is_pediatric']) ? 'جاري إرسال نسخة PDF المعتمدة للأم' : 'جاري إرسال نسخة PDF المعتمدة للمريض' }}', 'success')" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-emerald-600 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[16px]">share</span>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 bg-clinic-card rounded-2xl border border-clinic-border text-center space-y-1">
                            <span class="material-symbols-outlined text-2xl text-clinic-muted">description</span>
                            <h5 class="text-xs font-bold text-clinic-text">لا توجد تقارير سابقة مسجلة</h5>
                            <p class="text-[9px] text-clinic-muted">يمكنك توليد أول تقرير طبي معتمد للمريض من النموذج أعلاه.</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- 🔹 Toast Feedback Notification -->
        <div id="toast-notification" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-2xl bg-clinic-card border border-clinic-border shadow-xl text-xs font-extrabold text-clinic-text flex items-center gap-2 transform -translate-y-12 opacity-0 transition-all duration-300 pointer-events-none">
            <span class="material-symbols-outlined text-clinic-primary text-[18px]">check_circle</span>
            <span id="toast-text">تمت العملية بنجاح</span>
        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script>
        const isPediatric = {{ !empty($data['is_pediatric']) ? 'true' : 'false' }};
        let currentTemplate = isPediatric ? 'school_leave' : 'work_leave';
        let currentDuration = '3 أيام';

        function selectTemplate(tpl) {
            currentTemplate = tpl;
            const buttons = document.querySelectorAll('.tpl-btn');
            buttons.forEach(b => {
                b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
            });
            const activeBtn = document.getElementById('btn-tpl-' + tpl);
            if (activeBtn) {
                activeBtn.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                activeBtn.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
            }

            const title = document.getElementById('preview-title');
            const destInput = document.getElementById('input-destination');
            const diagInput = document.getElementById('input-diagnosis');

            if (tpl === 'school_leave') {
                title.textContent = isPediatric ? 'تقرير إجازة مرضية وعذر غياب مدرسي' : 'تقرير إجازة مرضية ومستند غياب معتمد';
                destInput.value = isPediatric ? 'إدارة المدرسة / الحضانة' : 'جهة العمل / الشؤون الإدارية المختصة';
                diagInput.value = 'التهاب شعبي حاد وارتفاع بدرجة الحرارة';
                currentDuration = '3 أيام';
            } else if (tpl === 'work_leave') {
                title.textContent = 'تقرير إجازة مرضية وعذر عمل معتمد';
                destInput.value = 'إلى السادة جهة العمل المحترمة';
                diagInput.value = 'نزلة شعبية حادة وإجهاد يستلزم الراحة التامة';
                currentDuration = '3 أيام';
            } else if (tpl === 'fitness') {
                title.textContent = isPediatric ? 'شهادة كشف طبي ولياقة بدنية للنوادي الرياضية' : 'شهادة كشف طبي ولياقة وظيفية وصحية';
                destInput.value = isPediatric ? 'نادي وادي دجلة الرياضي (أكاديمية السباحة والجمباز)' : 'إدارة الموارد البشرية والتوظيف';
                diagInput.value = 'لائق طبياً تماماً وخالٍ من أي موانع صحية أو عوائق سريرية';
                currentDuration = isPediatric ? 'صلاحية 6 أشهر' : 'صلاحية سنة كاملة';
            } else if (tpl === 'fit_to_fly') {
                title.textContent = 'تصريح سفر جوي وشهادة لياقة طيران (Fit to Fly)';
                destInput.value = 'سلطة الطيران المدني / شركة الطيران الناقلة';
                diagInput.value = 'الحالة السريرية مستقرة والأذن الوسطى سليمة ولائق للسفر الجوي التجاري';
                currentDuration = 'رحلة طيران مباشرة';
            } else {
                title.textContent = 'تقرير طبي علاجي مفصل للحالة السريرية';
                destInput.value = 'إلى من يهمه الأمر / شركة التأمين الصحي';
                diagInput.value = 'متابعة دورية وتقييم الحالة السريرية وفق الخطة العلاجية';
                currentDuration = 'مستمر وفق الخطة العلاجية';
            }

            updateCertificateLive();
        }

        function setDuration(dur) {
            currentDuration = dur;
            updateCertificateLive();
        }

        function updateCertificateLive() {
            const childSelect = document.getElementById('input-child-select');
            const childData = childSelect ? childSelect.value.split('|') : ['المراجع', '30 سنة', 'حالة مستقرة'];
            const childName = childData[0];
            const childAge = childData[1];
            const diagnosis = document.getElementById('input-diagnosis').value;
            const destination = document.getElementById('input-destination').value;

            document.getElementById('preview-child-name').textContent = childName;
            document.getElementById('preview-diagnosis').textContent = diagnosis;
            document.getElementById('preview-destination').textContent = destination;
            document.getElementById('preview-duration').textContent = currentDuration;

            const bodyText = document.getElementById('preview-body-text');
            const recText = document.getElementById('preview-recommendation');
            const personLabel = isPediatric ? 'الطفل' : 'المريض';

            if (currentTemplate === 'fitness') {
                bodyText.innerHTML = `تشهد العيادة بأن ${personLabel}: <strong class="text-blue-950 font-cairo">${childName}</strong> (العمر: ${childAge})، قد تم توقيع الفحص الإكلينيكي الشامل عليه وسماع الصدر والقلب، وتبيّن أنه: <strong class="text-emerald-700 font-cairo">${diagnosis}</strong>.`;
                recText.innerHTML = `ولذلك لا مانع طبياً من ممارسة الأنشطة والتمارين المقررة، والشهادة سارية لمدة: <span class="bg-amber-100 text-amber-900 px-2 py-0.5 rounded-md font-mono">${currentDuration}</span>.`;
            } else if (currentTemplate === 'fit_to_fly') {
                bodyText.innerHTML = `تشهد العيادة بأن ${personLabel}: <strong class="text-blue-950 font-cairo">${childName}</strong> (العمر: ${childAge})، بحالة صحية جيدة وفحص طبلة الأذن مستقر: <strong class="text-blue-900 font-cairo">${diagnosis}</strong>.`;
                recText.innerHTML = `لا يوجد أي مانع طبي من صعود الطائرة والسفر الجوي على الرحلات المنتظمة.`;
            } else {
                bodyText.innerHTML = `تشهد العيادة بأن ${personLabel}: <strong class="text-blue-950 font-cairo">${childName}</strong> (العمر: ${childAge})، قد خضع للكشف الطبي بالعيادة، وقد تبيّن إصابته بـ: <strong class="text-rose-700 font-cairo">${diagnosis}</strong>.`;
                recText.innerHTML = `وبناءً على التقييم السريري يوصى بمنح ${personLabel} راحة تامة لمدة: <span class="bg-amber-100 text-amber-900 px-2 py-0.5 rounded-md font-mono">${currentDuration}</span> لمنع المضاعفات وسرعة التماثل للشفاء.`;
            }
        }

        function printReport() {
            window.showToast('جاري تجهيز الشهادة بصيغة A5 وتوجيهها للطابعة 🖨️', 'success');
        }

        function sendViaWhatsApp() {
            const childName = document.getElementById('preview-child-name').textContent;
            const targetLabel = isPediatric ? 'والدة ' : 'المريض ';
            window.showToast('تم إرسال رابط التقرير الطبي المعتمد إلى ' + targetLabel + childName + ' عبر واتساب 📲', 'success');
        }

        document.addEventListener('DOMContentLoaded', () => {
            selectTemplate(currentTemplate);
        });
    </script>
</x-mobile.layout>
