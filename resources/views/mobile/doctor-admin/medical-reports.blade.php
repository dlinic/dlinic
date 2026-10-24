<x-mobile.layout :activeTab="'home'">
    <x-slot:title>مُولّد التقارير والشهادات الطبية | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="التقارير والشهادات الطبية" subtitle="إصدار الإجازات المدرسية وشهادات اللياقة والسفر" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Template Selector Bar -->
        <div class="px-4 pt-3 pb-2 space-y-2 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <span class="text-[10px] font-bold text-clinic-muted block">اختر نوع التقرير أو الشهادة الطبية:</span>
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-right" id="template-pills">
                <button type="button" onclick="selectTemplate('school_leave')" id="btn-tpl-school_leave" class="tpl-btn text-[10px] font-extrabold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                    <span>🏫 إجازة مدرسية وعذر غياب</span>
                </button>
                <button type="button" onclick="selectTemplate('fitness')" id="btn-tpl-fitness" class="tpl-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>🏊 شهادة لياقة للنادي والسباحة</span>
                </button>
                <button type="button" onclick="selectTemplate('fit_to_fly')" id="btn-tpl-fit_to_fly" class="tpl-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>✈️ تصريح سفر جوي للرضيع</span>
                </button>
                <button type="button" onclick="selectTemplate('general_report')" id="btn-tpl-general_report" class="tpl-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>📑 تقرير طبي علاجي شامل</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Scrollable Editor & Live Preview Area -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">
            
            <!-- 1. Live Certificate Paper Visual Preview (A5 Canvas Simulation) -->
            <div class="bg-white text-slate-900 rounded-3xl p-4 border border-amber-200/80 shadow-md relative overflow-hidden select-text text-right space-y-3 font-sans" id="certificate-canvas">
                <!-- Background subtle watermark -->
                <div class="absolute inset-0 flex items-center justify-center opacity-4 pointer-events-none">
                    <span class="material-symbols-outlined text-[180px] text-sky-800">local_hospital</span>
                </div>

                <!-- Clinic & Doctor Header -->
                <div class="flex items-center justify-between border-b-2 border-sky-600/30 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-10 h-10 rounded-xl bg-sky-700 text-white flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[24px]">medical_services</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-black text-sky-950 font-cairo">عيادة د. سارة أحمد حسن</h4>
                            <p class="text-[8px] text-sky-800 font-bold">استشاري طب الأطفال وحديثي الولادة</p>
                            <p class="text-[7px] text-slate-500 font-mono">عضو الجمعية المصرية لطب الأطفال • دكتوراه جامعة القاهرة</p>
                        </div>
                    </div>
                    <div class="text-left font-mono">
                        <span class="text-[8px] text-slate-500 block">رقم الشهادة:</span>
                        <span class="text-[10px] font-extrabold text-sky-900 block" id="preview-report-id">REP-2026-088</span>
                        <span class="text-[8px] text-slate-500 block">25 أكتوبر 2026</span>
                    </div>
                </div>

                <!-- Report Title Banner -->
                <div class="text-center py-1 bg-sky-50 rounded-xl border border-sky-200">
                    <h3 class="text-xs font-extrabold text-sky-900 font-cairo" id="preview-title">تقرير إجازة مرضية وعذر غياب مدرسي</h3>
                </div>

                <!-- Recipient Entity -->
                <div class="text-[10px] text-slate-700 font-bold">
                    <span>إلى السادة إدراة: </span>
                    <strong class="text-sky-950 underline font-cairo" id="preview-destination">مدرسة النيل الدولية - قسم رياض الأطفال</strong>
                    <span>المحترمين،،</span>
                </div>

                <!-- Medical Statement Content -->
                <div class="text-[10px] text-slate-800 leading-relaxed space-y-2 bg-slate-50/70 p-3 rounded-2xl border border-slate-200">
                    <p id="preview-body-text">
                        تشهد العيادة بأن الطفل: <strong class="text-sky-950 font-cairo" id="preview-child-name">آدم حسام الدين</strong> (العمر: 4 سنوات)، قد خضع للكشف الطبي بالعيادة بتاريخ 25 أكتوبر 2026، وقد تبيّن إصابته بـ: <strong class="text-rose-700 font-cairo" id="preview-diagnosis">التهاب شعبي حاد وارتفاع بدرجة الحرارة</strong>.
                    </p>
                    <p id="preview-recommendation" class="font-bold text-sky-950">
                        وبناءً على التقييم السريري يوصى بمنح الطفل راحة تامة بالمنزل لمدة: <span class="bg-amber-100 text-amber-900 px-2 py-0.5 rounded-md font-mono" id="preview-duration">3 أيام (حتى الثلاثاء 27 أكتوبر)</span> لمنع انتقال العدوى وسرعة تماثله للشفاء.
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
                        <div class="w-16 h-16 rounded-full border-2 border-dashed border-sky-800/40 flex flex-col items-center justify-center text-[7px] text-sky-900 p-1 bg-sky-50/40 rotate-[-8deg]">
                            <span class="font-extrabold text-[8px]">ختم العيادة الرسمي</span>
                            <span class="material-symbols-outlined text-[14px] text-sky-700 my-0.5">verified_user</span>
                            <span class="font-mono text-[6px]">DR. SARA HASSAN</span>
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

                <!-- Child Select -->
                <div>
                    <label class="block text-[10px] font-bold text-clinic-muted mb-1">اسم الطفل المريض *</label>
                    <select id="input-child-select" onchange="updateCertificateLive()" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary">
                        <option value="آدم حسام الدين|4 سنوات|التهاب شعبي حاد وارتفاع بدرجة الحرارة">الطفل آدم حسام الدين (4 سنوات)</option>
                        <option value="ليلى محمود شريف|6 أشهر|متابعة روتينية وإدخال طعام صلب">الطفلة ليلى محمود شريف (6 أشهر)</option>
                        <option value="كريم وليد سامي|8 أشهر|حساسية جلدية وطفح تحسسي حاد">الطفل كريم وليد سامي (8 أشهر)</option>
                        <option value="يوسف رامي قنديل|سنتان ونصف|نزلة معوية حادة وتعافٍ تام">الطفل يوسف رامي قنديل (سنتان ونصف)</option>
                    </select>
                </div>

                <!-- Diagnosis Input -->
                <div>
                    <label class="block text-[10px] font-bold text-clinic-muted mb-1">التشخيص الطبي والحالة السريرية *</label>
                    <input type="text" id="input-diagnosis" oninput="updateCertificateLive()" value="التهاب شعبي حاد وارتفاع بدرجة الحرارة" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
                </div>

                <!-- Destination School / Club -->
                <div>
                    <label class="block text-[10px] font-bold text-clinic-muted mb-1">الجهة الموجه إليها التقرير *</label>
                    <input type="text" id="input-destination" oninput="updateCertificateLive()" value="مدرسة النيل الدولية - قسم رياض الأطفال" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary" />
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
                        <span>واتساب للأم</span>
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
                    @foreach ($data['recent_reports'] as $rep)
                        <div class="p-3 bg-clinic-card rounded-2xl border border-clinic-border flex items-center justify-between hover:border-clinic-primary/40 transition-all">
                            <div class="space-y-1">
                                <div class="flex items-center gap-1.5">
                                    <h5 class="text-xs font-extrabold text-clinic-text">{{ $rep['child_name'] }}</h5>
                                    <span class="text-[8px] font-mono font-bold text-clinic-muted bg-clinic-bg-subtle px-1.5 py-0.5 rounded">{{ $rep['id'] }}</span>
                                </div>
                                <p class="text-[10px] text-clinic-primary font-bold">{{ $rep['type_label'] }} • <span class="text-clinic-muted">{{ $rep['destination'] }}</span></p>
                                <span class="text-[9px] text-clinic-muted font-mono block">{{ $rep['date'] }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" onclick="window.showToast('تمت إعادة تحميل التقرير للمعاينة', 'info')" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-primary flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                </button>
                                <button type="button" onclick="window.showToast('جاري إرسال نسخة PDF المعتمدة للأم', 'success')" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-emerald-600 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[16px]">share</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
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
        let currentTemplate = 'school_leave';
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
                title.textContent = 'تقرير إجازة مرضية وعذر غياب مدرسي';
                destInput.value = 'مدرسة النيل الدولية - قسم رياض الأطفال';
                diagInput.value = 'التهاب شعبي حاد وارتفاع بدرجة الحرارة';
                currentDuration = '3 أيام';
            } else if (tpl === 'fitness') {
                title.textContent = 'شهادة كشف طبي ولياقة بدنية للنوادي الرياضية';
                destInput.value = 'نادي وادي دجلة الرياضي (أكاديمية السباحة والجمباز)';
                diagInput.value = 'لائق طبياً تماماً وخالٍ من أي موانع صدرية أو قلبية لممارسة الرياضة';
                currentDuration = 'صلاحية 6 أشهر';
            } else if (tpl === 'fit_to_fly') {
                title.textContent = 'تصريح سفر جوي وشهادة لياقة طيران للرضيع (Fit to Fly)';
                destInput.value = 'سلطة الطيران المدني / شركة الطيران الناقلة';
                diagInput.value = 'حالة الرضيع مستقرة والأذن الوسطى سليمة ولائق للسفر الجوي التجاري';
                currentDuration = 'رحلة طيران مباشرة';
            } else {
                title.textContent = 'تقرير طبي علاجي مفصل للحالة السريرية';
                destInput.value = 'إلى من يهمه الأمر / شركة التأمين الصحي';
                diagInput.value = 'متابعة دورية لحساسية الصدر والتغذية التكميلية للأطفال';
                currentDuration = 'مستمر وفق الخطة العلاجية';
            }

            updateCertificateLive();
        }

        function setDuration(dur) {
            currentDuration = dur;
            updateCertificateLive();
        }

        function updateCertificateLive() {
            const childData = document.getElementById('input-child-select').value.split('|');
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

            if (currentTemplate === 'fitness') {
                bodyText.innerHTML = `تشهد العيادة بأن الطفل: <strong class="text-sky-950 font-cairo">${childName}</strong> (العمر: ${childAge})، قد تم توقيع الفحص الإكلينيكي الشامل عليه وسماع الصدر والقلب، وتبيّن أنه: <strong class="text-emerald-700 font-cairo">${diagnosis}</strong>.`;
                recText.innerHTML = `ولذلك لا مانع طبياً من ممارسة التمارين الرياضية المناسبة لعمره، والشهادة سارية لمدة: <span class="bg-amber-100 text-amber-900 px-2 py-0.5 rounded-md font-mono">${currentDuration}</span>.`;
            } else if (currentTemplate === 'fit_to_fly') {
                bodyText.innerHTML = `تشهد عيادة طب الأطفال بأن الطفل: <strong class="text-sky-950 font-cairo">${childName}</strong> (العمر: ${childAge})، بحالة صحية جيدة وفحص طبلة الأذن مستقر: <strong class="text-sky-900 font-cairo">${diagnosis}</strong>.`;
                recText.innerHTML = `لا يوجد أي مانع طبي من صعود الطائرة والسفر الجوي على الرحلات المنتظمة، مع مراعاة الرضاعة أثناء الإقلاع والهبوط لمعادلة ضغط الأذن.`;
            } else {
                bodyText.innerHTML = `تشهد العيادة بأن الطفل: <strong class="text-sky-950 font-cairo">${childName}</strong> (العمر: ${childAge})، قد خضع للكشف الطبي بالعيادة، وقد تبيّن إصابته بـ: <strong class="text-rose-700 font-cairo">${diagnosis}</strong>.`;
                recText.innerHTML = `وبناءً على التقييم السريري يوصى بمنح الطفل راحة تامة بالمنزل لمدة: <span class="bg-amber-100 text-amber-900 px-2 py-0.5 rounded-md font-mono">${currentDuration}</span> لمنع انتقال العدوى وسرعة تماثله للشفاء.`;
            }
        }

        function printReport() {
            window.showToast('جاري تجهيز الشهادة بصيغة A5 وتوجيهها للطابعة 🖨️', 'success');
        }

        function sendViaWhatsApp() {
            const childName = document.getElementById('preview-child-name').textContent;
            window.showToast('تم إرسال رابط التقرير الطبي المعتمد إلى هاتف والدة ' + childName + ' عبر واتساب 📲', 'success');
        }
    </script>
</x-mobile.layout>
