<x-mobile.layout :activeTab="'schedules'">
    <x-slot:title>{{ __('اعتمادات الحجوزات المعلقة -') }} {{ $data['clinic_name'] ?? __('العيادة') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. رأس الصفحة القياسي -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.doctor-admin.dashboard')"
                :title="__('اعتمادات الحجوزات المعلقة')"
                :subtitle="__('مراجعة وتأكيد طلبات الحجز الجديدة')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. المحتوى القابل للتمرير -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-8 text-start" id="pending-approvals-container">

            <!-- 🌟 2.1 كروت إحصائيات المعلقات -->
            <div class="grid grid-cols-4 gap-2 text-center">
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-amber-500/20 bg-amber-500/5 space-y-0.5">
                    <span class="text-[10px] text-amber-600 dark:text-amber-400 font-bold block">{{ __('إجمالي المعلق') }}</span>
                    <span class="text-sm font-black text-amber-600 dark:text-amber-400 font-mono block" id="stat-total">{{ $data['stats']['total'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('طلب حجز') }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border/70 space-y-0.5">
                    <span class="text-[10px] text-clinic-text font-bold block">{{ __('حجوزات اليوم') }}</span>
                    <span class="text-sm font-black text-clinic-text font-mono block" id="stat-today">{{ $data['stats']['today'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('عاجل اليوم') }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border/70 space-y-0.5">
                    <span class="text-[10px] text-clinic-text font-bold block">{{ __('بالعيادة') }}</span>
                    <span class="text-sm font-black text-clinic-text font-mono block" id="stat-clinic">{{ $data['stats']['clinic'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('كشف حضوري') }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border/70 space-y-0.5">
                    <span class="text-[10px] text-clinic-text font-bold block">{{ __('فيديو أونلاين') }}</span>
                    <span class="text-sm font-black text-clinic-text font-mono block" id="stat-telehealth">{{ $data['stats']['telehealth'] ?? 0 }}</span>
                    <span class="text-[9px] text-clinic-muted font-medium block">{{ __('عن بُعد') }}</span>
                </div>
            </div>

            <!-- 🌟 2.2 شريط البحث والفلترة السريعة -->
            <div class="space-y-2">
                <!-- حقل البحث اللحظي -->
                <div class="relative">
                    <input type="text"
                           id="pending-search-input"
                           placeholder="{{ __('ابحث بالاسم، الهاتف، أو كود الحجز...') }}"
                           class="w-full bg-clinic-card text-clinic-text text-xs rounded-2xl py-2.5 pe-9 ps-3 border border-clinic-border/80 focus:border-clinic-primary focus:outline-hidden transition-colors"
                           data-on-input="filterPendingCards()"
                    />
                    <span class="material-symbols-outlined absolute end-3 top-2.5 text-clinic-muted text-[18px]">search</span>
                </div>

                <!-- أزرار الفلترة -->
                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-xs">
                    <a href="{{ route('mobile.doctor-admin.pending-approvals') }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ empty($data['filters']['type']) && empty($data['filters']['date_scope']) ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('الكل (') }}{{ $data['stats']['total'] ?? 0 }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.pending-approvals', ['date_scope' => 'today']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ ($data['filters']['date_scope'] ?? '') === 'today' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('اليوم فقط (') }}{{ $data['stats']['today'] ?? 0 }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.pending-approvals', ['type' => 'clinic']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ ($data['filters']['type'] ?? '') === 'clinic' ? 'bg-clinic-primary text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('كشف بالعيادة (') }}{{ $data['stats']['clinic'] ?? 0 }})
                    </a>
                    <a href="{{ route('mobile.doctor-admin.pending-approvals', ['type' => 'video']) }}"
                       class="px-3 py-1.5 rounded-xl font-bold whitespace-nowrap transition-all {{ ($data['filters']['type'] ?? '') === 'video' ? 'bg-sky-600 text-white shadow-2xs' : 'bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text' }}">
                        {{ __('استشارة فيديو (') }}{{ $data['stats']['telehealth'] ?? 0 }})
                    </a>
                </div>
            </div>

            <!-- 🌟 2.3 قائمة بطاقات الحجوزات المعلقة -->
            <div id="pending-cards-list" class="space-y-3">
                @forelse ($data['pending_appointments'] as $apt)
                    <div id="appointment-card-{{ $apt['id'] }}"
                         data-card-id="{{ $apt['id'] }}"
                         data-search-text="{{ mb_strtolower($apt['patient_name'] . ' ' . $apt['patient_phone'] . ' ' . $apt['booking_code']) }}"
                         class="pending-appointment-card bg-clinic-card rounded-2xl border border-clinic-border/80 p-3.5 space-y-3 shadow-xs hover:border-clinic-primary/40 transition-all text-start">
                        
                        <!-- رأس البطاقة: كود الحجز + وقت الطلب + نوع الاستشارة -->
                        <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2.5">
                            <div class="flex items-center gap-1.5">
                                <span class="bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 text-[10px] font-black px-2 py-0.5 rounded-lg font-mono">
                                    {{ $apt['booking_code'] }}
                                </span>
                                @if (!empty($apt['is_today']))
                                    <span class="bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 text-[9px] font-bold px-1.5 py-0.5 rounded-md flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                        <span>{{ __('موعد اليوم') }}</span>
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-1.5">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-lg {{ $apt['consultation_type'] === 'video' ? 'bg-sky-500/10 text-sky-600 border border-sky-500/20' : 'bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20' }}">
                                    <span class="material-symbols-outlined text-[13px]">{{ $apt['consultation_type_icon'] }}</span>
                                    <span>{{ $apt['consultation_type_label'] }}</span>
                                </span>
                                <span class="text-[9px] text-clinic-muted font-medium">{{ $apt['time_ago'] }}</span>
                            </div>
                        </div>

                        <!-- تفاصيل المريض والخدمة -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-2xl bg-clinic-bg-subtle text-clinic-primary flex items-center justify-center font-black text-xs shrink-0 border border-clinic-border">
                                    {{ mb_substr($apt['patient_name'], 0, 1) }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-black text-clinic-text truncate">{{ $apt['patient_name'] }}</h4>
@if (!empty($apt['patient_family_label']))<span class="inline-flex items-center gap-0.5 text-[9.5px] font-black text-clinic-primary bg-clinic-primary-light border border-clinic-primary/15 rounded-md px-1.5 py-0.5 mt-0.5"><span class="material-symbols-outlined text-[12px]">family_restroom</span>{{ $apt['patient_family_label'] }}</span>@endif
                                    <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">
                                        {{ $apt['service_name'] }} • <span class="text-clinic-primary font-mono">{{ $apt['service_duration'] }}</span>
                                        @if (!empty($apt['patient_age']))
                                            • <span class="font-mono">{{ $apt['patient_age'] }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <!-- السعر وطريقة الدفع -->
                            <div class="text-left shrink-0">
                                <span class="text-xs font-black text-clinic-primary font-mono block">{{ $apt['fee_formatted'] }}</span>
                                <span class="text-[9px] text-clinic-muted font-bold block">{{ $apt['payment_method_label'] }}</span>
                            </div>
                        </div>

                        <!-- التاريخ والوقت والفرع -->
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2.5 border border-clinic-border/50 grid grid-cols-2 gap-2 text-[10px]">
                            <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                                <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">calendar_month</span>
                                <span class="truncate">{{ $apt['appointment_date_formatted'] }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                                <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">schedule</span>
                                <span class="truncate font-mono">{{ $apt['time_formatted'] }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-clinic-muted font-medium col-span-2">
                                <span class="material-symbols-outlined text-[15px] text-clinic-muted shrink-0">location_on</span>
                                <span class="truncate">{{ $apt['branch_name'] }} {{ __('• المعالج:') }} {{ $apt['doctor_name'] }}</span>
                            </div>
                        </div>

                        <!-- حالة الطلب: موافقة / محجوز مؤقتاً لحد الدفع / مستني تأكيد التحويل -->
                        @if (($apt['stage'] ?? '') === 'awaiting_payment')
                            <div class="bg-sky-500/10 border border-sky-500/25 rounded-xl p-2 text-[10px] space-y-0.5">
                                <span class="text-[10px] font-black text-sky-700 dark:text-sky-300 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">hourglass_top</span>
                                    {{ __('تمت الموافقة — الميعاد محجوز مؤقتاً لحد ما المريض يدفع') }}
                                </span>
                                <p class="text-clinic-text/90 leading-relaxed">
                                    @if (!empty($apt['payment_deadline_formatted']))
                                        {{ __('مهلة الدفع تنتهي :time. لو مادفعش قبلها الحجز هيتلغي لوحده والميعاد يرجع متاح.', ['time' => $apt['payment_deadline_formatted']]) }}
                                    @else
                                        {{ __('لو مادفعش في المهلة الحجز هيتلغي لوحده والميعاد يرجع متاح.') }}
                                    @endif
                                </p>
                            </div>
                        @elseif (($apt['stage'] ?? '') === 'awaiting_move')
                            <div class="bg-violet-500/10 border border-violet-500/25 rounded-xl p-2 text-[10px] space-y-0.5">
                                <span class="text-[10px] font-black text-violet-700 dark:text-violet-300 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">event_repeat</span>
                                    {{ __('المريض طالب يغيّر ميعاده للميعاد اللي فوق') }}
                                </span>
                                <p class="text-clinic-text/90 leading-relaxed">
                                    {{ __('ميعاده القديم: :slot. لو وافقت الحجز يتأكد على الميعاد الجديد، ولو رفضت يرجع لميعاده القديم.', ['slot' => $apt['previous_slot_formatted'] ?? '—']) }}
                                </p>
                            </div>
                        @elseif (($apt['stage'] ?? '') === 'awaiting_transfer')
                            <div class="bg-amber-500/10 border border-amber-500/25 rounded-xl p-2 text-[10px] space-y-0.5">
                                <span class="text-[10px] font-black text-amber-700 dark:text-amber-300 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">send_money</span>
                                    {{ __('المريض هيحوّل المبلغ خارج التطبيق (إنستاباي أو محفظة)') }}
                                </span>
                                <p class="text-clinic-text/90 leading-relaxed">
                                    {{ __('الميعاد محجوز له. اتأكد إن المبلغ وصل حساب العيادة، وبعدها اضغط «تأكيد استلام المبلغ» عشان الحجز يتأكد. لو المبلغ ماوصلش ارفض الطلب.') }}
                                </p>
                            </div>
                        @endif

                        <!-- ملاحظات المريض (إن وجدت) -->
                        @if (!empty($apt['notes']))
                            <div class="bg-amber-500/5 border border-amber-500/20 rounded-xl p-2 text-[10px] space-y-0.5">
                                <span class="text-[9px] font-black text-amber-600 dark:text-amber-400 block">{{ __('ملاحظات وشكوى المريض:') }}</span>
                                <p class="text-clinic-text/90 leading-relaxed">{{ $apt['notes'] }}</p>
                            </div>
                        @endif

                        <!-- إجراءات التواصل السريع وأزرار الاعتماد / الرفض -->
                        <div class="pt-1 flex items-center justify-between gap-2">
                            <!-- إجراءات الاتصال بالمريض -->
                            @if (!empty($apt['patient_phone']))
                                <div class="flex items-center gap-1">
                                    <a href="tel:{{ $apt['patient_phone'] }}"
                                       title="{{ __('اتصال هاتفي') }}"
                                       class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border/70 flex items-center justify-center transition-colors">
                                        <span class="material-symbols-outlined text-[16px]">call</span>
                                    </a>
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $apt['patient_phone']) }}"
                                       target="_blank"
                                       rel="noopener"
                                       title="{{ __('مراسلة واتساب') }}"
                                       class="w-8 h-8 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 border border-emerald-500/20 flex items-center justify-center transition-colors">
                                        <span class="material-symbols-outlined text-[16px]">chat</span>
                                    </a>
                                </div>
                            @else
                                <div></div>
                            @endif

                            <!-- أزرار القرار الطبي والإداري -->
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        data-on-click="openRejectModal({{ $apt['id'] }}, {{ Js::from((string) ($apt['patient_name'])) }}, {{ Js::from((string) ($apt['booking_code'])) }})"
                                        class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-500/10 border border-rose-500/30 transition-all active:scale-95 cursor-pointer flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[15px]">close</span>
                                    <span>{{ __('رفض') }}</span>
                                </button>
                                @if (($apt['stage'] ?? '') !== 'awaiting_payment')
                                <button type="button"
                                        id="approve-btn-{{ $apt['id'] }}"
                                        data-on-click="approveAppointment({{ $apt['id'] }})"
                                        class="px-4 py-2 rounded-xl text-xs font-black text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-xs hover:shadow-sm transition-all active:scale-95 cursor-pointer flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                    <span>{{ match ($apt['stage'] ?? '') { 'awaiting_transfer' => __('تأكيد استلام المبلغ'), 'awaiting_move' => __('موافقة على التغيير'), default => __('موافقة واعتماد') } }}</span>
                                </button>
                                @endif
                            </div>
                        </div>

                    </div>
                @empty
                    <!-- 🌟 حالة عدم وجود حجوزات معلقة (Empty State) -->
                    <div id="empty-state" class="bg-clinic-card rounded-3xl border border-clinic-border p-8 text-center space-y-3.5 my-4">
                        <div class="w-16 h-16 rounded-3xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 flex items-center justify-center mx-auto shadow-2xs">
                            <span class="material-symbols-outlined text-[32px]">verified</span>
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-sm font-black text-clinic-text">{{ __('لا توجد حجوزات معلقة حالياً') }}</h3>
                            <p class="text-[11px] text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                {{ __('جميع مواعيد العيادة معتمدة ومحدثة أولاً بأول. سيظهر هنا أي حجز جديد يحتاج إلى موافقة الطبيب أو إدارة العيادة.') }}
                            </p>
                        </div>
                        <a href="{{ route('mobile.doctor-admin.calendar') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-clinic-primary bg-clinic-primary/10 hover:bg-clinic-primary/15 transition-colors">
                            <span class="material-symbols-outlined text-[16px]">calendar_month</span>
                            <span>{{ __('استعراض رزنامة المواعيد المستقبلية') }}</span>
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- رسالة عدم وجود نتائج في البحث -->
            <div id="no-search-results" class="hidden bg-clinic-card rounded-2xl border border-clinic-border p-6 text-center space-y-2">
                <span class="material-symbols-outlined text-clinic-muted text-[28px]">search_off</span>
                <p class="text-xs text-clinic-muted font-bold">{{ __('لم يتم العثور على أي حجز مطابق لكلمات البحث.') }}</p>
            </div>

        </div>

        {{-- The layout already renders the doctor bottom bar. --}}
    </div>

    <!-- 🌟 مودال تأكيد رفض الحجز مع السبب -->
    <div id="reject-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="bg-clinic-card w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl border border-clinic-border p-5 space-y-4 shadow-xl transform transition-all text-start animate-slide-up">
            
            <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center border border-rose-500/20">
                        <span class="material-symbols-outlined text-[18px]">cancel</span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('رفض طلب الحجز') }}</h4>
                        <span id="reject-modal-booking-code" class="text-[10px] text-clinic-muted font-mono block"></span>
                    </div>
                </div>
                <button type="button" data-on-click="closeRejectModal()" class="w-7 h-7 rounded-lg text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <p class="text-xs text-clinic-text/80 leading-relaxed">
                {{ __('هل أنت متأكد من الاعتذار عن قبول حجز المريض') }} <span id="reject-modal-patient-name" class="font-black text-clinic-text"></span>{{ __('؟ سيتم إشعار المريض فوراً بالاعتذار وإتاحة الموعد مجدداً.') }}
            </p>

            <!-- خيارات الأسباب السريعة -->
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-clinic-text block">{{ __('اختر سبب الرفض (أو اكتب سبباً مخصصاً):') }}</label>
                <div class="grid grid-cols-2 gap-1.5 text-[10px]">
                    <button type="button" data-on-click="selectReason({{ json_encode(__('الموعد غير متاح في هذا التوقيت'), JSON_UNESCAPED_UNICODE) }})" class="reason-pill p-2 rounded-xl border border-clinic-border/70 hover:border-clinic-primary bg-clinic-bg-subtle text-clinic-text text-start font-medium transition-colors">
                        {{ __('الموعد غير متاح') }}
                    </button>
                    <button type="button" data-on-click="selectReason({{ json_encode(__('خارج أوقات العمل الرسمية للعيادة'), JSON_UNESCAPED_UNICODE) }})" class="reason-pill p-2 rounded-xl border border-clinic-border/70 hover:border-clinic-primary bg-clinic-bg-subtle text-clinic-text text-start font-medium transition-colors">
                        {{ __('خارج أوقات العمل') }}
                    </button>
                    <button type="button" data-on-click="selectReason({{ json_encode(__('الطبيب في إجازة أو مهمة طبية خارجية'), JSON_UNESCAPED_UNICODE) }})" class="reason-pill p-2 rounded-xl border border-clinic-border/70 hover:border-clinic-primary bg-clinic-bg-subtle text-clinic-text text-start font-medium transition-colors">
                        {{ __('الطبيب في إجازة') }}
                    </button>
                    <button type="button" data-on-click="selectReason({{ json_encode(__('يرجى اختيار فرع أو موعد بديل'), JSON_UNESCAPED_UNICODE) }})" class="reason-pill p-2 rounded-xl border border-clinic-border/70 hover:border-clinic-primary bg-clinic-bg-subtle text-clinic-text text-start font-medium transition-colors">
                        {{ __('يرجى اختيار بديل') }}
                    </button>
                </div>
                <textarea id="reject-reason-input"
                          rows="2"
                          placeholder="{{ __('اكتب سبب الرفض ليظهر في إشعار المريض...') }}"
                          class="w-full bg-clinic-bg-subtle text-clinic-text text-xs rounded-xl p-2.5 border border-clinic-border/80 focus:border-rose-500 focus:outline-hidden transition-colors mt-2"
                ></textarea>
            </div>

            <!-- أزرار الإجراء بالمودال -->
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-clinic-border/60">
                <button type="button" data-on-click="closeRejectModal()" class="px-3.5 py-2 rounded-xl text-xs font-bold text-clinic-muted hover:text-clinic-text transition-colors">
                    {{ __('إلغاء') }}
                </button>
                <button type="button"
                        id="confirm-reject-btn"
                        data-on-click="confirmReject()"
                        class="px-4 py-2 rounded-xl text-xs font-black text-white bg-rose-600 hover:bg-rose-700 transition-all active:scale-95 flex items-center gap-1.5 shadow-xs">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                    <span>{{ __('تأكيد الرفض') }}</span>
                </button>
            </div>

        </div>
    </div>

    <!-- 🌟 حاوية إشعارات التوست (Toast) -->
    <div id="toast-container" class="fixed top-5 start-1/2 -translate-x-1/2 z-50 flex flex-col items-center gap-2 pointer-events-none w-11/12 max-w-sm" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"></div>

    <script nonce="{{ $cspNonce ?? '' }}">
        var currentTargetAppointmentId = null;

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            const isSuccess = (type === 'success');
            toast.className = `w-full p-3 rounded-2xl shadow-lg border text-xs font-black flex items-center gap-2 transform transition-all duration-300 pointer-events-auto ${
                isSuccess 
                ? 'bg-emerald-600 text-white border-emerald-500' 
                : 'bg-rose-600 text-white border-rose-500'
            }`;
            toast.innerHTML = `
                <span class="material-symbols-outlined text-[18px]">${isSuccess ? 'check_circle' : 'error'}</span>
                <span class="flex-1">${dlEsc(message)}</span>
            `;
            container.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('opacity-0', '-translate-y-2');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        async function approveAppointment(id) {
            const btn = document.getElementById(`approve-btn-${id}`);
            if (!btn || btn.disabled) return;

            btn.disabled = true;
            const originalHtml = btn.innerHTML;
            btn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جارٍ الاعتماد...')) }} }</span>`;

            try {
                const response = await fetch(`/mobile/doctor-admin/appointments/${id}/approve`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    showToast(data.message || {{ \Illuminate\Support\Js::from(__('تم اعتماد الحجز بنجاح!')) }}, 'success');
                    removeAppointmentCard(id);
                } else {
                    showToast(data.message || {{ \Illuminate\Support\Js::from(__('تعذر اعتماد الحجز.')) }}, 'error');
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            } catch (err) {
                showToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء الاتصال بالخادم.')) }}, 'error');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }

        function openRejectModal(id, patientName, bookingCode) {
            currentTargetAppointmentId = id;
            document.getElementById('reject-modal-patient-name').textContent = patientName;
            document.getElementById('reject-modal-booking-code').textContent = bookingCode;
            document.getElementById('reject-reason-input').value = '';
            document.getElementById('reject-modal').classList.remove('hidden');
        }

        function closeRejectModal() {
            document.getElementById('reject-modal').classList.add('hidden');
            currentTargetAppointmentId = null;
        }

        function selectReason(reason) {
            document.getElementById('reject-reason-input').value = reason;
        }

        async function confirmReject() {
            if (!currentTargetAppointmentId) return;

            const btn = document.getElementById('confirm-reject-btn');
            const reason = document.getElementById('reject-reason-input').value.trim();
            const id = currentTargetAppointmentId;

            btn.disabled = true;
            btn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جارٍ الرفض...')) }} }</span>`;

            try {
                const response = await fetch(`/mobile/doctor-admin/appointments/${id}/reject`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ reason: reason })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    showToast(data.message || {{ \Illuminate\Support\Js::from(__('تم رفض الحجز وإخطار المريض.')) }}, 'success');
                    closeRejectModal();
                    removeAppointmentCard(id);
                } else {
                    showToast(data.message || {{ \Illuminate\Support\Js::from(__('تعذر رفض الحجز.')) }}, 'error');
                }
            } catch (err) {
                showToast({{ \Illuminate\Support\Js::from(__('حدث خطأ في الاتصال بالخادم.')) }}, 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = `<span class="material-symbols-outlined text-[16px]">check</span><span>${ {{ \Illuminate\Support\Js::from(__('تأكيد الرفض')) }} }</span>`;
            }
        }

        function removeAppointmentCard(id) {
            const card = document.getElementById(`appointment-card-${id}`);
            if (card) {
                card.style.transition = 'all 0.35s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    card.remove();
                    updateCounters();
                }, 350);
            }
        }

        function updateCounters() {
            const remainingCards = document.querySelectorAll('.pending-appointment-card');
            const totalEl = document.getElementById('stat-total');
            if (totalEl) {
                totalEl.textContent = remainingCards.length;
            }

            if (remainingCards.length === 0) {
                const list = document.getElementById('pending-cards-list');
                if (list) {
                    list.innerHTML = `
                        <div id="empty-state" class="bg-clinic-card rounded-3xl border border-clinic-border p-8 text-center space-y-3.5 my-4">
                            <div class="w-16 h-16 rounded-3xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 flex items-center justify-center mx-auto shadow-2xs">
                                <span class="material-symbols-outlined text-[32px]">verified</span>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-sm font-black text-clinic-text">${ {{ \Illuminate\Support\Js::from(__('لا توجد حجوزات معلقة حالياً')) }} }</h3>
                                <p class="text-[11px] text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                    ${ {{ \Illuminate\Support\Js::from(__('جميع مواعيد العيادة معتمدة ومحدثة أولاً بأول. سيظهر هنا أي حجز جديد يحتاج إلى موافقة الطبيب أو إدارة العيادة.')) }} }
                                </p>
                            </div>
                        </div>
                    `;
                }
            }
        }

        function filterPendingCards() {
            const query = (document.getElementById('pending-search-input')?.value || '').toLowerCase().trim();
            const cards = document.querySelectorAll('.pending-appointment-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const searchData = card.getAttribute('data-search-text') || '';
                if (!query || searchData.includes(query)) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            const noResults = document.getElementById('no-search-results');
            if (noResults) {
                if (visibleCount === 0 && query && cards.length > 0) {
                    noResults.classList.remove('hidden');
                } else {
                    noResults.classList.add('hidden');
                }
            }
        }
    </script>
</x-mobile.layout>
