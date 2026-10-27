<x-mobile.layout :activeTab="'settings'">
    <x-slot:title>إعدادات وتحكم العيادة | {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 1. Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="التحكم وإعدادات العيادة" subtitle="إدارة حالة الكشف، التنبيهات، وقواعد العمل" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 2. Main Scrollable Container -->
        <div class="p-4 space-y-4 pb-32 text-right">

            <!-- رسالة نجاح الحفظ -->
            @if (session('status'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-3 text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-xs">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <!-- 🌟 0. Doctor Identity & Clinic Hero Card (Matching Section 2 Profile Hero Card) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5 relative overflow-hidden transition-all text-right">
                <div class="flex items-center gap-3.5">
                    <!-- صورة الطبيب مع شارة التعديل -->
                    <div class="relative shrink-0">
                        <div class="w-16 h-16 rounded-2xl overflow-hidden border-2 border-clinic-primary/25 shadow-xs bg-clinic-bg">
                            <img src="{{ $data['doctor_avatar'] ?? '/images/default-doctor.svg' }}"
                                 alt="{{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}"
                                 class="w-full h-full object-cover"/>
                        </div>
                        <a href="{{ route('mobile.doctor-admin.clinic-profile') }}"
                           title="الملف التعريفي للعيادة"
                           class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-clinic-primary text-white flex items-center justify-center shadow-xs cursor-pointer active:scale-90 transition-transform">
                            <span class="material-symbols-outlined text-[13px]">edit</span>
                        </a>
                    </div>

                    <!-- بيانات الطبيب والعيادة -->
                    <div class="flex-1 min-w-0">
                        <div class="space-y-0.5 mb-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h2 class="text-sm font-black text-clinic-text">{{ $data['doctor_name'] ?? 'طبيب العيادة المعالج' }}</h2>
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                                    طبيب معتمد ✔
                                </span>
                            </div>
                            <p class="text-[11px] text-clinic-muted font-bold truncate">{{ $data['doctor_title'] ?? 'استشاري ورئيس قسم' }}</p>
                        </div>

                        <!-- الشارات الطبية (الخبرة، الفروع، الدرجة) -->
                        <div class="inline-flex items-center gap-1.5 mt-1.5 px-2.5 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/60 text-[10px] font-bold text-clinic-text">
                            <span class="text-clinic-primary font-black">16+ سنة خبرة</span>
                            <span class="text-clinic-border">•</span>
                            <span>فرعان نشطان</span>
                            <span class="text-clinic-border">•</span>
                            <span>زمالة بريطانية</span>
                        </div>
                    </div>
                </div>

                <!-- التبديل السريع للملف التعريفي -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between">
                    <a href="{{ route('mobile.doctor-admin.clinic-profile') }}"
                       class="w-full flex items-center justify-between p-2 rounded-xl bg-clinic-bg-subtle/70 hover:bg-clinic-primary-soft/40 active:scale-[0.99] border border-clinic-border/40 transition-all group cursor-pointer">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="material-symbols-outlined text-clinic-primary text-[18px]">verified_user</span>
                            <span class="text-[11px] font-bold text-clinic-text group-hover:text-clinic-primary transition-colors">الملف التعريفي الشامل للعيادة والباقة السارية</span>
                        </div>
                        <span class="material-symbols-outlined text-clinic-muted group-hover:text-clinic-primary text-[16px] transition-colors">chevron_left</span>
                    </a>
                </div>
            </div>

            <form action="{{ route('mobile.doctor-admin.settings.update') }}" method="POST" id="doctor-settings-form" class="space-y-4">
                @csrf

                <!-- 🌟 1. التحكم في حالة الطبيبة وجلسة اليوم (Live Status & Clinic Presence) -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">stethoscope</span>
                            </span>
                            <div>
                                <h4 class="text-xs font-black text-clinic-text">حالة الكشف اللحظية</h4>
                                <span class="text-[9px] text-clinic-muted font-bold block">تحدد للمرضى إمكانية الدخول للكشف الآن</span>
                            </div>
                        </div>

                        <span class="text-[9px] font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2.5 py-0.5 rounded-full border border-emerald-500/20">
                            محدث الآن
                        </span>
                    </div>

                    <!-- أزرار اختيار الحالة اللحظية -->
                    <div class="grid grid-cols-3 gap-1.5 text-center" id="live-status-selector">
                        <label class="p-2.5 rounded-2xl border-2 transition-all cursor-pointer {{ $data['live_status'] === 'available' ? 'border-emerald-500 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'border-clinic-border bg-clinic-bg-subtle text-clinic-muted' }}">
                            <input type="radio" name="live_status" value="available" {{ $data['live_status'] === 'available' ? 'checked' : '' }} class="sr-only" />
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 mx-auto block mb-1 animate-pulse"></span>
                            <span class="text-[10px] font-black block">متاح للكشف</span>
                        </label>

                        <label class="p-2.5 rounded-2xl border-2 transition-all cursor-pointer {{ $data['live_status'] === 'break' ? 'border-amber-500 bg-amber-500/10 text-amber-600 dark:text-amber-400' : 'border-clinic-border bg-clinic-bg-subtle text-clinic-muted' }}">
                            <input type="radio" name="live_status" value="break" {{ $data['live_status'] === 'break' ? 'checked' : '' }} class="sr-only" />
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 mx-auto block mb-1"></span>
                            <span class="text-[10px] font-black block">استراحة 15 د</span>
                        </label>

                        <label class="p-2.5 rounded-2xl border-2 transition-all cursor-pointer {{ $data['live_status'] === 'closed' ? 'border-rose-500 bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'border-clinic-border bg-clinic-bg-subtle text-clinic-muted' }}">
                            <input type="radio" name="live_status" value="closed" {{ $data['live_status'] === 'closed' ? 'checked' : '' }} class="sr-only" />
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 mx-auto block mb-1"></span>
                            <span class="text-[10px] font-black block">انتهت الجلسة</span>
                        </label>
                    </div>

                    <!-- مفاتيح التحكم السريعة -->
                    <div class="space-y-2 pt-1 border-t border-clinic-border/50">
                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">استقبال الحجوزات الفورية لليوم</span>
                                <span class="text-[9px] text-clinic-muted block">السماح للمرضى بحجز كشف في نفس اليوم</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="instant_booking" value="1" {{ $data['instant_booking'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ !empty($data['is_pediatric']) ? 'استقبال طوارئ وحالات الأطفال الحرجة' : 'استقبال الحالات الطارئة والحرجة' }}</span>
                                <span class="text-[9px] text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'إعطاء تنبيه أولوية قصوى لحالات التشنج وضيق التنفس' : 'إعطاء تنبيه أولوية قصوى للحالات العاجلة وطوارئ العيادة' }}</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="emergency_sos" value="1" {{ $data['emergency_sos'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-500"></div>
                            </label>
                        </div>
                    </div>

                    <!-- وضع الإجازات والعطلات -->
                    <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px] text-amber-500">beach_access</span>
                                <span class="text-xs font-bold text-clinic-text">وضع الإجازات السنوية والعطلات</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="vacation_mode" value="1" {{ $data['vacation_mode'] ? 'checked' : '' }} class="sr-only peer" onchange="document.getElementById('vacation-box').classList.toggle('hidden', !this.checked)" />
                                <div class="w-9 h-5 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
                            </label>
                        </div>

                        <div id="vacation-box" class="{{ $data['vacation_mode'] ? '' : 'hidden' }} space-y-1 pt-1">
                            <label class="text-[9px] font-black text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'رسالة التنبيه التي تظهر لأولياء الأمور:' : 'رسالة التنبيه التي تظهر للمرضى والمراجعين:' }}</label>
                            <textarea name="vacation_message" rows="2" class="w-full bg-clinic-card border border-clinic-border rounded-xl p-2 text-[11px] font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right leading-relaxed">{{ $data['vacation_message'] }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- 🌟 2. قواعد وإعدادات الكشف والطابور (Consultation & Queue Rules) -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">timer</span>
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">قواعد الكشف وإدارة الطابور</h4>
                            <span class="text-[9px] text-clinic-muted font-bold block">ضبط وقت فحص {{ !empty($data['is_pediatric']) ? 'الطفل' : 'المريض' }} وتنظيم أوقات الانتظار</span>
                        </div>
                    </div>

                    <!-- مدة الكشف -->
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-clinic-muted block">مدة الكشف الافتراضية لكل {{ !empty($data['is_pediatric']) ? 'طفل' : 'مريض / كشف' }}:</label>
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <label class="p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer transition-colors text-xs font-bold text-clinic-text has-[:checked]:bg-clinic-primary has-[:checked]:text-white has-[:checked]:border-clinic-primary">
                                <input type="radio" name="slot_duration" value="15" {{ $data['slot_duration'] === 15 ? 'checked' : '' }} class="sr-only" />
                                <span>15 دقيقة</span>
                            </label>
                            <label class="p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer transition-colors text-xs font-bold text-clinic-text has-[:checked]:bg-clinic-primary has-[:checked]:text-white has-[:checked]:border-clinic-primary">
                                <input type="radio" name="slot_duration" value="20" {{ $data['slot_duration'] === 20 ? 'checked' : '' }} class="sr-only" />
                                <span>20 دقيقة</span>
                            </label>
                            <label class="p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer transition-colors text-xs font-bold text-clinic-text has-[:checked]:bg-clinic-primary has-[:checked]:text-white has-[:checked]:border-clinic-primary">
                                <input type="radio" name="slot_duration" value="30" {{ $data['slot_duration'] === 30 ? 'checked' : '' }} class="sr-only" />
                                <span>30 دقيقة</span>
                            </label>
                        </div>
                    </div>

                    <!-- سعة الانتظار القصوى والتأكيد التلقائي -->
                    <div class="space-y-2 pt-1 border-t border-clinic-border/40">
                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">الحد الأقصى لطابور الانتظار بالعيادة</span>
                                <span class="text-[9px] text-clinic-muted block">إيقاف الحجز التلقائي عند اكتمال العدد</span>
                            </div>
                            <input type="number" name="max_queue_capacity" value="{{ $data['max_queue_capacity'] }}" class="w-16 bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2 py-1 text-xs font-mono font-bold text-center text-clinic-text" />
                        </div>

                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">تأكيد المواعيد تلقائياً (Auto-Confirm)</span>
                                <span class="text-[9px] text-clinic-muted block">إصدار التذكرة للمريض فور الحجز دون انتظار المراجعة</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="auto_confirm_booking" value="1" {{ $data['auto_confirm_booking'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 🌟 3. إعدادات الاستشارات والـ Telehealth -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">video_camera_front</span>
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">الاستشارات عن بُعد (Telehealth)</h4>
                            <span class="text-[9px] text-clinic-muted font-bold block">مكالمات الفيديو والمحادثة والرد التلقائي</span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">تفعيل استشارات الفيديو الطبية</span>
                                <span class="text-[9px] text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'السماح للأمهات بطلب مكالمة فيديو لمناظرة الحالة' : 'السماح للمرضى بطلب مكالمة فيديو لمناظرة الحالة' }}</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="video_calls_enabled" value="1" {{ $data['video_calls_enabled'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">تفعيل الشات الطبي ومراجعة التحاليل</span>
                                <span class="text-[9px] text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'استقبال الرسائل النصية وصور الطفح الجلدي والتحاليل' : 'استقبال الرسائل النصية وصور التقارير والتحاليل الطبية' }}</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="chat_consultation_enabled" value="1" {{ $data['chat_consultation_enabled'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <!-- الرد الآلي للعيادة -->
                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-2 mt-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-clinic-text">الرد التلقائي الفوري على الشات</span>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="checkbox" name="auto_reply_enabled" value="1" {{ $data['auto_reply_enabled'] ? 'checked' : '' }} class="sr-only peer" />
                                    <div class="w-9 h-5 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                                </label>
                            </div>
                            <textarea name="auto_reply_text" rows="2" class="w-full bg-clinic-card border border-clinic-border rounded-xl p-2 text-[11px] font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right leading-relaxed">{{ $data['auto_reply_text'] }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- 🌟 4. التنبيهات والأمان (Notifications & Security) -->
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                    <div class="flex items-center gap-2 border-b border-clinic-border/60 pb-2">
                        <span class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                        </span>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">التنبيهات والأمان والخصوصية</h4>
                            <span class="text-[9px] text-clinic-muted font-bold block">إشعارات الحجز الجديد وتسجيل الدخول بالبصمة</span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">نغمات وتنبيهات صوتية فورية</span>
                                <span class="text-[9px] text-clinic-muted block">تشغيل صوت تنبيه مميز عند وصول حجز جديد</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="sound_alerts" value="1" {{ $data['sound_alerts'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">تسجيل الدخول بالبصمة / Face ID</span>
                                <span class="text-[9px] text-clinic-muted block">تسجيل دخول سريع ومؤمّن لحساب الطبيب لحماية ملفات المرضى</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="biometrics_enabled" value="1" {{ $data['biometrics_enabled'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>

                        <div class="flex items-center justify-between text-xs py-1">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">ملخص الخزينة اليومي عبر واتساب</span>
                                <span class="text-[9px] text-clinic-muted block">إرسال تقرير إغلاق اليوم المالي وعدد الكشوفات تلقائياً</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" name="daily_summary_whatsapp" value="1" {{ $data['daily_summary_whatsapp'] ? 'checked' : '' }} class="sr-only peer" />
                                <div class="w-10 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-clinic-primary"></div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 🌟 5. روابط التحكم المتقدم بالعيادة (Advanced Control Hub) -->
                <div class="space-y-2">
                    <h5 class="text-xs font-black text-clinic-text px-1">إعدادات العيادة المتقدمة</h5>

                    <div class="bg-clinic-card rounded-3xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs overflow-hidden">
                        <a href="{{ route('mobile.doctor-admin.branding') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-clinic-primary">palette</span>
                                <span class="text-xs font-bold text-clinic-text">تخصيص هوية وألوان التطبيق والشعار</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.features-toggle') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400">toggle_on</span>
                                <span class="text-xs font-bold text-clinic-text">التحكم في تفعيل خدمات وميزات التطبيق للمرضى</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.schedules') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400">schedule</span>
                                <span class="text-xs font-bold text-clinic-text">مواعيد فروع العيادة وساعات العمل</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>

                        <a href="{{ route('mobile.doctor-admin.clinic-profile') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[18px] text-indigo-600 dark:text-indigo-400">workspace_premium</span>
                                <span class="text-xs font-bold text-clinic-text">الملف التعريفي للعيادة وحالة باقة الاشتراك</span>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>
                    </div>
                </div>

                <!-- زر حفظ الإعدادات الرئيسي -->
                <div class="pt-2">
                    <button type="submit" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">save</span>
                        <span>حفظ وتطبيق جميع الإعدادات فوراً</span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-mobile.layout>