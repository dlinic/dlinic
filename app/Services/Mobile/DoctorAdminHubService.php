<?php

namespace App\Services\Mobile;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Services\ActivityLogService;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DoctorAdminHubService
{
    protected function getActiveDoctor(): ?\App\Models\ClinicStaff
    {
        return \App\Models\ClinicStaff::where('staff_type', 'doctor')->first();
    }

    protected function getActiveClinic(): ?Clinic
    {
        return $this->getActiveDoctor()?->clinic ?? Clinic::first();
    }

    protected function getActiveDoctorName(): string
    {
        return $this->getActiveDoctor()?->name ?? 'د. سارة أحمد حسن';
    }

    protected function getActiveDoctorTitle(): string
    {
        return $this->getActiveDoctor()?->title ?? 'استشاري أول طب الأطفال وحديثي الولادة';
    }

    protected function getActiveClinicName(): string
    {
        return $this->getActiveClinic()?->name ?? 'مجمع الأمل الطبي للأطفال';
    }

    public function getSettingsData(): array
    {
        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_name' => $this->getActiveClinicName(),
            'live_status' => session('doctor_live_status', 'available'),
            'instant_booking' => (bool) session('doctor_instant_booking', true),
            'emergency_sos' => (bool) session('doctor_emergency_sos', true),
            'vacation_mode' => (bool) session('doctor_vacation_mode', false),
            'vacation_message' => session('doctor_vacation_message', 'العيادة في إجازة مؤقتة حتى يوم السبت القادم. للحالات الطارئة يرجى التوجه لمستشفى الأطفال التخصصي.'),
            'slot_duration' => (int) session('doctor_slot_duration', 20),
            'max_queue_capacity' => (int) session('doctor_queue_capacity', 16),
            'auto_confirm_booking' => (bool) session('doctor_auto_confirm', true),
            'parent_reminder_hours' => (int) session('doctor_reminder_hours', 2),
            'video_calls_enabled' => (bool) session('doctor_video_enabled', true),
            'chat_consultation_enabled' => (bool) session('doctor_chat_enabled', true),
            'auto_reply_enabled' => (bool) session('doctor_auto_reply_enabled', true),
            'auto_reply_text' => session('doctor_auto_reply_text', 'تم استلام استشارتكم الطبية، وستقوم الدكتورة سارة بمراجعتها والرد فور انتهاء الكشف الحالي.'),
            'sound_alerts' => (bool) session('doctor_sound_alerts', true),
            'new_booking_notification' => (bool) session('doctor_booking_notify', true),
            'payment_notification' => (bool) session('doctor_payment_notify', true),
            'daily_summary_whatsapp' => (bool) session('doctor_summary_whatsapp', true),
            'biometrics_enabled' => (bool) session('doctor_biometrics', true),
            'app_lock_timeout' => session('doctor_app_lock_timeout', '5'),
        ];
    }

    public function updateSettings(array $input): void
    {
        foreach ($input as $key => $val) {
            session(["doctor_{$key}" => $val]);
        }
    }

    public function getDashboardData(): array
    {
        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_name' => $this->getActiveClinicName(),
            'clinic_status' => 'العيادة مفتوحة وتستقبل الكشوفات',
            'session_schedule' => '05:00 م - 10:00 م (الفرع الرئيسي)',
            'kpis' => [
                ['label' => 'كشوفات اليوم', 'value' => '18', 'unit' => 'كشف', 'icon' => 'medical_services', 'trend' => '+12%'],
                ['label' => 'إجمالي الإيراد', 'value' => '7,450', 'unit' => 'ج.م', 'icon' => 'payments', 'trend' => '+18%'],
                ['label' => 'الطابور الحالي', 'value' => '3', 'unit' => 'بالانتظار', 'icon' => 'hourglass_top', 'trend' => 'منتظم'],
                ['label' => 'طلبات المتجر', 'value' => '5', 'unit' => 'طلب جديد', 'icon' => 'shopping_bag', 'trend' => '+2'],
            ],
            'live_queue' => [
                'current_patient' => 'الطفل آدم أحمد (4 سنوات)',
                'current_service' => 'كشف استشاري وتحديد جرعة',
                'current_ticket' => '12',
                'next_patient' => 'الطفلة فريدة هاني (6 أشهر)',
                'next_ticket' => '13',
                'waiting_count' => 3,
                'completed_count' => 15,
                'queue_patients' => [
                    [
                        'ticket' => '12',
                        'name' => 'الطفل آدم أحمد محمود',
                        'age' => '4 سنوات',
                        'service' => 'كشف استشاري وحساسية صدر',
                        'status' => 'inside',
                        'status_label' => 'داخل الغرفة الآن',
                        'arrival_time' => '05:15 م',
                        'mother_phone' => '01012345678',
                    ],
                    [
                        'ticket' => '13',
                        'name' => 'الطفلة فريدة هاني كريم',
                        'age' => '6 أشهر',
                        'service' => 'متابعة نمو وتطعيم نصف سنوي',
                        'status' => 'waiting',
                        'status_label' => 'التالي بالدور (12 د)',
                        'arrival_time' => '05:35 م',
                        'mother_phone' => '01123456789',
                    ],
                    [
                        'ticket' => '14',
                        'name' => 'الطفل كنان مصطفى عثمان',
                        'age' => 'عامين',
                        'service' => 'جلسة استنشاق نيبولايزر وسعال',
                        'status' => 'waiting',
                        'status_label' => 'بالانتظار (25 د)',
                        'arrival_time' => '05:40 م',
                        'mother_phone' => '01234567890',
                    ],
                    [
                        'ticket' => '15',
                        'name' => 'الطفل يوسف رامي سعيد',
                        'age' => '3 سنوات',
                        'service' => 'فحص دوري ونزلة برد',
                        'status' => 'scheduled',
                        'status_label' => 'متوقع 06:15 م',
                        'arrival_time' => 'حجز مسبق',
                        'mother_phone' => '01512345678',
                    ],
                ],
            ],
            'telehealth_summary' => [
                'today_video_calls' => 2,
                'unanswered_qa' => 2,
                'pending_refills' => 1,
            ],
            'quick_actions' => [
                ['label' => 'روشتة ذكية جديدة', 'url' => '/mobile/doctor-admin/rx-builder', 'icon' => 'edit_document', 'color' => 'bg-clinic-primary text-white'],
                ['label' => 'نداء الدور التالي', 'url' => '/mobile/booking/queue-tracker', 'icon' => 'notifications_active', 'color' => 'bg-emerald-600 text-white'],
                ['label' => 'مكالمات الفيديو اليوم', 'url' => '/mobile/doctor-admin/video-calls', 'icon' => 'video_call', 'color' => 'bg-sky-600 text-white'],
                ['label' => 'إرسال إشعار للمرضى', 'url' => '/mobile/doctor-admin/broadcast', 'icon' => 'campaign', 'color' => 'bg-amber-600 text-white'],
                ['label' => 'مدفوعات اليوم', 'url' => '/mobile/doctor-admin/payments', 'icon' => 'payments', 'color' => 'bg-indigo-600 text-white'],
                ['label' => 'بنك الأدوية والجرعات', 'url' => '/mobile/doctor-admin/medicines-bank', 'icon' => 'medication_liquid', 'color' => 'bg-teal-700 text-white'],
            ],
        ];
    }

    public function getVideoCallsData(): array
    {
        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'calls' => [
                [
                    'id' => 101,
                    'patient_name' => 'الطفل عمر طارق (الأم: نيرة حسن)',
                    'patient_age' => '8 أشهر',
                    'reason' => 'متابعة صفراء وطفح جلدي خلف الأذن',
                    'time' => '06:30 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'call_url' => '/mobile/telehealth/call',
                    'duration' => '15 دقيقة',
                    'phone' => '01099887766',
                ],
                [
                    'id' => 102,
                    'patient_name' => 'الطفلة ريم أحمد (الأم: إيمان محمود)',
                    'patient_age' => '3 سنوات',
                    'reason' => 'متابعة نوبة حساسية الصدر بعد البخاخ',
                    'time' => '07:15 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'call_url' => '/mobile/telehealth/call',
                    'duration' => '15 دقيقة',
                    'phone' => '01155443322',
                ],
            ],
        ];
    }

    public function getStaffData(): array
    {
        return [
            'total_staff' => 3,
            'roles' => ['الكل', 'سكرتارية واستقبال', 'تمريض ورعاية حديثي الولادة', 'أطباء مقيمين'],
            'staff' => [
                [
                    'id' => 1,
                    'name' => 'أ/ سارة محمود',
                    'role' => 'سكرتيرة الاستقبال والمواعيد',
                    'category' => 'reception',
                    'phone' => '01011122233',
                    'shift' => '02:00 م - 10:00 م (يومياً)',
                    'status' => 'نشط الآن',
                    'is_online' => true,
                    'permissions' => ['تنظيم المواعيد', 'تسجيل المرضى', 'تحصيل الرسوم'],
                    'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=120&auto=format&fit=crop&q=80',
                ],
                [
                    'id' => 2,
                    'name' => 'أ/ مروة يوسف',
                    'role' => 'تمريض العيادة ورعاية حديثي الولادة',
                    'category' => 'nursing',
                    'phone' => '01233344455',
                    'shift' => '04:00 م - 10:00 م (السبت، الإثنين، الأربعاء)',
                    'status' => 'نشط الآن',
                    'is_online' => true,
                    'permissions' => ['قياس العلامات الحيوية', 'إعطاء التطعيمات', 'جلسات النيبولايزر'],
                    'avatar' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=120&auto=format&fit=crop&q=80',
                ],
                [
                    'id' => 3,
                    'name' => 'د/ هاني فوزي',
                    'role' => 'طبيب مقيم مساعد أطفال',
                    'category' => 'resident',
                    'phone' => '01122233344',
                    'shift' => '05:00 م - 09:00 م (فترات مسائية)',
                    'status' => 'إجازة اليوم',
                    'is_online' => false,
                    'permissions' => ['فحص أولي', 'مراجعة تحاليل', 'صلاحيات كاملة تحت الإشراف'],
                    'avatar' => 'https://images.unsplash.com/photo-1537368910025-700350fe46c7?w=120&auto=format&fit=crop&q=80',
                ],
            ],
        ];
    }

    public function getRxBuilderData(): array
    {
        return [
            'patient_name' => 'الطفل آدم أحمد محمود',
            'patient_age' => '4 سنوات',
            'patient_weight' => '16.5 كجم',
            'temperature' => '38.4 °C',
            'allergies' => 'حساسية من مركبات السلفا (Sulfa)',
            'diagnosis_suggestions' => [
                'التهاب اللوزتين والشعب الهوائية الحاد',
                'حساسية الصدر ونزلة ربوية ونباح كحة',
                'نزلة معوية فيروسية مع بوادر جفاف',
                'التهاب الأذن الوسطى الحاد والرشح',
                'نوازل البرد وارتفاع الحرارة المفاجئ',
            ],
            'dosage_calculator' => [
                'base_weight' => 16.5,
                'formula_note' => 'حساب الجرعة تلقائي بناءً على وزن الطفل بالكيلوجرام (mg/kg/day)',
            ],
            'popular_medicines' => [
                [
                    'id' => 1,
                    'name' => 'Cetal Suspension 250mg/5ml',
                    'scientific' => 'Paracetamol',
                    'dose' => '5.5 مل كل 6 ساعات عند ارتفاع الحرارة',
                    'type' => 'شراب خافض ومسكن',
                    'duration' => '3 - 5 أيام',
                    'instructions' => 'يُرج جيداً قبل الاستعمال، لا يُعطى على معدة فارغة تماماً',
                ],
                [
                    'id' => 2,
                    'name' => 'Augmentin ES 600mg/5ml',
                    'scientific' => 'Amoxicillin / Clavulanate',
                    'dose' => '4 مل كل 12 ساعة بعد الرضاعة/الوجبة',
                    'type' => 'مضاد حيوي واسع المجال',
                    'duration' => '7 أيام متواصلة',
                    'instructions' => 'يُحفظ في الثلاجة بعد التحضير ويُرج جيداً قبل كل جرعة',
                ],
                [
                    'id' => 3,
                    'name' => 'Ventolin Syrup 2mg/5ml',
                    'scientific' => 'Salbutamol',
                    'dose' => '2.5 مل كل 8 ساعات لتوسيع الشعب',
                    'type' => 'موسع شعب هوائية',
                    'duration' => '5 أيام عند اللزوم',
                    'instructions' => 'عند وجود أزيز بالصدر، يوقف عند هدوء نوبة السعال',
                ],
            ],
        ];
    }

    public function getBrandingData(): array
    {
        return [
            'clinic_name' => $this->getActiveClinicName(),
            'tagline' => 'رعاية تخصصية متكاملة بأحدث المعايير الطبية الدولية',
            'primary_color' => '#0d9488',
            'branches_count' => 2,
        ];
    }

    public function getClinicProfileData(?Clinic $clinic = null): array
    {
        if (! $clinic) {
            $clinic = Clinic::with(['activeSubscription.package', 'clinicFeatures.feature'])->first();
        }

        if ($clinic) {
            $clinic->loadMissing(['activeSubscription.package', 'clinicFeatures.feature']);
            $activeSub = $clinic->activeSubscription;
            $package = $activeSub?->package;
            $startsAt = $clinic->starts_at ?? $activeSub?->starts_at;
            $endsAt = $clinic->ends_at ?? $activeSub?->ends_at;

            $daysRemaining = null;
            $statusKey = 'active';
            $statusLabel = 'نشط';

            if ($endsAt) {
                $endDate = Carbon::parse($endsAt)->endOfDay();
                $now = Carbon::now();
                $daysRemaining = (int) $now->diffInDays($endDate, false);

                if ($daysRemaining < 0) {
                    $statusKey = 'expired';
                    $statusLabel = 'منتهي';
                    $daysRemaining = 0;
                } elseif ($daysRemaining <= 7) {
                    $statusKey = 'expiring_soon';
                    $statusLabel = 'ينتهي قريباً';
                } else {
                    $statusKey = 'active';
                    $statusLabel = 'نشط';
                }
            }

            $enabledFeatures = $clinic->clinicFeatures()
                ->where('is_enabled', true)
                ->whereHas('feature', fn ($q) => $q->where('is_active', true))
                ->with('feature')
                ->get()
                ->map(fn ($cf) => [
                    'id' => $cf->feature->id,
                    'key' => $cf->feature->key,
                    'name' => $cf->feature->name,
                    'description' => $cf->feature->description,
                    'price_type' => $cf->feature->price_type,
                    'is_read_only' => true,
                ])
                ->values()
                ->all();

            return [
                'clinic_id' => $clinic->id,
                'name' => $clinic->name,
                'description' => $clinic->description,
                'logo' => $clinic->logo,
                'logo_url' => $clinic->logo ? asset('storage/'.$clinic->logo) : null,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color ?? '#f0fdfa',
                'doctor_name' => $clinic->doctor_name,
                'status' => $clinic->status,
                'can_edit' => true,
                'subscription' => [
                    'package_name' => $package ? $package->name : 'الباقة المتقدمة',
                    'billing_cycle' => ($activeSub?->billing_cycle === 'yearly') ? 'سنوي' : 'شهري',
                    'amount' => (float) ($activeSub?->net_amount ?: ($activeSub?->amount ?: 1500)),
                    'starts_at' => $startsAt ? Carbon::parse($startsAt)->format('Y-m-d') : '2026-01-01',
                    'ends_at' => $endsAt ? Carbon::parse($endsAt)->format('Y-m-d') : '2026-12-31',
                    'days_remaining' => $daysRemaining ?? 115,
                    'status' => $statusKey,
                    'status_label' => $statusLabel,
                    'auto_renew' => (bool) ($activeSub?->auto_renew ?? true),
                    'is_read_only' => true,
                ],
                'features' => ! empty($enabledFeatures) ? $enabledFeatures : $this->getDefaultFeaturesMock(),
            ];
        }

        // Fallback mock data when DB has no clinic records
        return [
            'clinic_id' => 1,
            'name' => $this->getActiveClinicName(),
            'description' => 'رعاية طبية تخصصية متكاملة لحديثي الولادة والأطفال وفق أعلى المعايير الإكلينيكية.',
            'logo' => null,
            'logo_url' => null,
            'primary_color' => '#0d9488',
            'secondary_color' => '#f0fdfa',
            'doctor_name' => $this->getActiveDoctorName(),
            'status' => 'active',
            'can_edit' => true,
            'subscription' => [
                'package_name' => 'باقة النخبة (Enterprise Clinic)',
                'billing_cycle' => 'سنوي',
                'amount' => 12000,
                'starts_at' => '2026-01-01',
                'ends_at' => '2026-12-31',
                'days_remaining' => 115,
                'status' => 'active',
                'status_label' => 'نشط',
                'auto_renew' => true,
                'is_read_only' => true,
            ],
            'features' => $this->getDefaultFeaturesMock(),
        ];
    }

    protected function getDefaultFeaturesMock(): array
    {
        return [
            ['id' => 1, 'key' => 'telehealth', 'name' => 'الاستشارات المرئية عن بُعد (Telehealth)', 'description' => 'استقبال مكالمات الفيديو وحجز الكشوفات الأونلاين', 'price_type' => 'monthly', 'is_read_only' => true],
            ['id' => 2, 'key' => 'online-payments', 'name' => 'المدفوعات الإلكترونية المباشرة', 'description' => 'بوابات دفع Visa, Mastercard وفوري ومحافظ الموبايل', 'price_type' => 'monthly', 'is_read_only' => true],
            ['id' => 3, 'key' => 'smart_queue', 'name' => 'شاشة الطابور اللحظي الذكي', 'description' => 'تنظيم ترتيب دخول المرضى بالعيادة وشاشة الانتظار', 'price_type' => 'free', 'is_read_only' => true],
            ['id' => 4, 'key' => 'clinic-stories-video', 'name' => 'فيديوهات وقصص العيادة القصيرة', 'description' => 'محتوى توعوي وفيديوهات تعريفية للمرضى داخل التطبيق', 'price_type' => 'free', 'is_read_only' => true],
        ];
    }

    public function updateClinicProfileData(Clinic $clinic, array $data, $logoFile = null): Clinic
    {
        if ($logoFile) {
            $uploadService = app(FileUploadService::class);
            if ($clinic->logo) {
                $uploadService->delete($clinic->logo);
            }
            $clinic->logo = $uploadService->upload($logoFile, 'clinics/logos');
        }

        $identityChanged = false;
        if (isset($data['name']) && $data['name'] !== $clinic->name) {
            $clinic->name = $data['name'];
            $identityChanged = true;
        }
        if (isset($data['description'])) {
            $clinic->description = $data['description'];
        }
        if (isset($data['primary_color']) && $data['primary_color'] !== $clinic->primary_color) {
            $clinic->primary_color = $data['primary_color'];
            $identityChanged = true;
        }
        if (isset($data['secondary_color']) && $data['secondary_color'] !== $clinic->secondary_color) {
            $clinic->secondary_color = $data['secondary_color'];
            $identityChanged = true;
        }

        if ($identityChanged) {
            $clinicApp = ClinicApp::where('clinic_id', $clinic->id)->first();
            if ($clinicApp) {
                $clinicApp->update([
                    'app_name' => $clinic->name,
                    'primary_color' => $clinic->primary_color,
                    'secondary_color' => $clinic->secondary_color,
                ]);
            }

            if ($clinic->app_store_status === 'published') {
                $clinic->app_store_status = 'needs_update';
            }
            if ($clinic->google_play_status === 'published') {
                $clinic->google_play_status = 'needs_update';
            }

            Cache::forget("api_clinic_app_config_{$clinic->id}");
            Cache::forget("clinic_{$clinic->id}_features_matrix");
            Cache::forget("clinic_{$clinic->id}_active_features");

            app(ActivityLogService::class)->log(
                $clinic->id,
                'update_clinic_profile',
                "تم تحديث هوية وبيانات العيادة '{$clinic->name}' من واجهة الموبايل وتمت المزامنة مع Master Dashboard.",
                $clinic
            );
        }

        $clinic->save();

        return $clinic;
    }

    public function getFeaturesToggleData(): array
    {
        return [
            'sections' => [
                [
                    'category' => 'خدمات الكشف والحجوزات',
                    'icon' => 'calendar_month',
                    'features' => [
                        ['key' => 'online_booking', 'title' => 'الحجز الإلكتروني المباشر', 'desc' => 'إتاحة اختيار المواعيد وفترات الكشف من التطبيق', 'enabled' => true],
                        ['key' => 'home_visit', 'title' => 'طلب الكشف والزيارات المنزلية', 'desc' => 'إتاحة حجز الكشف المنزلي لحديثي الولادة والطفل', 'enabled' => true],
                        ['key' => 'smart_queue', 'title' => 'شاشة الطابور اللحظي الذكي', 'desc' => 'إظهار ترتيب المريض التقديري وزمن الانتظار المتوقع', 'enabled' => true],
                    ],
                ],
                [
                    'category' => 'الاستشارات عن بُعد (Telehealth)',
                    'icon' => 'video_call',
                    'features' => [
                        ['key' => 'video_consultations', 'title' => 'مكالمات الفيديو الطبية', 'desc' => 'استقبال استشارات الفيديو ومناظرة الحالات أونلاين', 'enabled' => true],
                        ['key' => 'medical_chat', 'title' => 'المحادثة الطبية السريعة', 'desc' => 'تواصل أولياء الأمور للشات وإرسال صور الطفح والتحاليل', 'enabled' => true],
                        ['key' => 'qa_bank', 'title' => 'بنك استشارات وأسئلة العيادة', 'desc' => 'نشر الإجابات الطبية الشائعة لجميع المرضى', 'enabled' => true],
                    ],
                ],
                [
                    'category' => 'متجر العيادة والمدفوعات',
                    'icon' => 'shopping_bag',
                    'features' => [
                        ['key' => 'clinic_store', 'title' => 'متجر المستلزمات والأجهزة', 'desc' => 'عرض وبيع أجهزة النيبولايزر والفيتامينات ومحاليل الجفاف', 'enabled' => true],
                        ['key' => 'electronic_payments', 'title' => 'بوابات الدفع الإلكتروني (Paymob)', 'desc' => 'قبول الدفع بالفيزا والمحافظ الإلكترونية وفوري', 'enabled' => true],
                        ['key' => 'discount_coupons', 'title' => 'كوبونات الخصم والعروض الترويجية', 'desc' => 'إتاحة تطبيق أكواد الخصم عند تأكيد الحجز', 'enabled' => true],
                    ],
                ],
            ],
        ];
    }

    public function getSchedulesData(): array
    {
        return [
            'branches' => [
                [
                    'id' => 1,
                    'name' => 'فرع المعادي الرئيسي (مجمع الأمل)',
                    'address' => 'برج الأطباء - شارع النصر',
                    'slot_duration' => '20 دقيقة',
                    'slots_per_day' => 16,
                    'is_active' => true,
                    'working_days' => [
                        ['day' => 'السبت', 'is_open' => true, 'from' => '05:00 م', 'to' => '10:00 م', 'slots' => 16],
                        ['day' => 'الأحد', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                        ['day' => 'الإثنين', 'is_open' => true, 'from' => '05:00 م', 'to' => '10:00 م', 'slots' => 16],
                        ['day' => 'الثلاثاء', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                        ['day' => 'الأربعاء', 'is_open' => true, 'from' => '05:00 م', 'to' => '10:00 م', 'slots' => 16],
                        ['day' => 'الخميس', 'is_open' => true, 'from' => '04:00 م', 'to' => '08:00 م', 'slots' => 12],
                        ['day' => 'الجمعة', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                    ],
                ],
                [
                    'id' => 2,
                    'name' => 'فرع التجمع الخامس (كايرو فيستيفال)',
                    'address' => 'المركز الطبي التخصصي - عيادة 204',
                    'slot_duration' => '20 دقيقة',
                    'slots_per_day' => 12,
                    'is_active' => true,
                    'working_days' => [
                        ['day' => 'السبت', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                        ['day' => 'الأحد', 'is_open' => true, 'from' => '06:00 م', 'to' => '10:00 م', 'slots' => 12],
                        ['day' => 'الإثنين', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                        ['day' => 'الثلاثاء', 'is_open' => true, 'from' => '06:00 م', 'to' => '10:00 م', 'slots' => 12],
                        ['day' => 'الأربعاء', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                        ['day' => 'الخميس', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                        ['day' => 'الجمعة', 'is_open' => false, 'from' => '-', 'to' => '-', 'slots' => 0],
                    ],
                ],
            ],
        ];
    }

    public function getServicesPricingData(?Clinic $clinic = null): array
    {
        if (! $clinic) {
            $clinic = Clinic::first();
        }

        if (! $clinic) {
            return [
                'clinic' => null,
                'services' => collect(),
                'branches' => collect(),
            ];
        }

        // إذا لم توجد أي خدمات بعد، نقوم بتهيئة خدمات أساسية للعيادة
        if (\App\Models\Service::where('clinic_id', $clinic->id)->count() === 0) {
            $initialServices = [
                ['title' => 'كشف استشاري أطفال وحديثي الولادة', 'price' => 350.00, 'branch_id' => null, 'is_active' => true],
                ['title' => 'متابعة نمو وفحص حديثي الولادة والمبتسرين', 'price' => 300.00, 'branch_id' => null, 'is_active' => true],
                ['title' => 'جلسة استنشاق ورعاية حساسية الصدر', 'price' => 200.00, 'branch_id' => null, 'is_active' => true],
                ['title' => 'كشف وزيارة منزلية لرعاية الطفل', 'price' => 800.00, 'branch_id' => null, 'is_active' => true],
            ];

            foreach ($initialServices as $srv) {
                \App\Models\Service::create([
                    'clinic_id' => $clinic->id,
                    'branch_id' => $srv['branch_id'],
                    'title' => $srv['title'],
                    'price' => $srv['price'],
                    'is_active' => $srv['is_active'],
                ]);
            }
        }

        $services = \App\Models\Service::where('clinic_id', $clinic->id)
            ->with('branch:id,name')
            ->orderBy('id', 'desc')
            ->get();

        $branches = \App\Models\Branch::where('clinic_id', $clinic->id)
            ->where('status', 'active')
            ->get(['id', 'name']);

        return [
            'clinic' => $clinic,
            'services' => $services,
            'branches' => $branches,
        ];
    }

    public function getMedicinesBankData(): array
    {
        return [
            'total_medicines' => 148,
            'categories' => [
                ['id' => 'all', 'label' => 'الكل', 'count' => 148],
                ['id' => 'antipyretic', 'label' => 'خافض ومسكن', 'count' => 24],
                ['id' => 'antibiotic', 'label' => 'مضادات حيوية', 'count' => 38],
                ['id' => 'respiratory', 'label' => 'صدر وحساسية', 'count' => 32],
                ['id' => 'gastro', 'label' => 'جهاز هضمي وجفاف', 'count' => 28],
                ['id' => 'vitamins', 'label' => 'فيتامينات ورضع', 'count' => 26],
            ],
            'medicines' => [
                [
                    'id' => 1,
                    'name' => 'Cetal Suspension',
                    'scientific' => 'Paracetamol 250mg/5ml',
                    'category_id' => 'antipyretic',
                    'category' => 'خافض حرارة ومسكن للأطفال',
                    'forms' => 'شراب 250mg/5ml، شراب 120mg/5ml، نقط فموية 100mg/ml',
                    'dosage_rule' => '15 مجم / كجم / جرعة (كل 4 - 6 ساعات)',
                    'max_dose' => '60 مجم / كجم / 24 ساعة',
                    'icon' => 'thermostat',
                    'is_favorite' => true,
                ],
                [
                    'id' => 2,
                    'name' => 'Augmentin ES',
                    'scientific' => 'Amoxicillin + Clavulanate 600mg/5ml',
                    'category_id' => 'antibiotic',
                    'category' => 'مضاد حيوي واسع المجال',
                    'forms' => 'معلق 600mg/5ml، 457mg/5ml، 312mg/5ml، 156mg/5ml',
                    'dosage_rule' => '45 - 90 مجم / كجم / يوم مقسمة على جرعتين (كل 12 ساعة)',
                    'max_dose' => '2000 مجم / يوم',
                    'icon' => 'medication',
                    'is_favorite' => true,
                ],
                [
                    'id' => 3,
                    'name' => 'Ventolin Syrup & Nebules',
                    'scientific' => 'Salbutamol 2mg/5ml',
                    'category_id' => 'respiratory',
                    'category' => 'موسع شعب هوائية واستنشاق',
                    'forms' => 'شراب 2mg/5ml، أمبولات نيبولايزر 2.5mg/2.5ml، بخاخ 100mcg',
                    'dosage_rule' => '0.15 مجم / كجم / جرعة (شراب كل 8 ساعات) أو جلسة نيبولايزر بمحلول ملح',
                    'max_dose' => '0.3 مجم / كجم / جرعة كحد أقصى للطوارئ',
                    'icon' => 'air',
                    'is_favorite' => true,
                ],
                [
                    'id' => 4,
                    'name' => 'Zyrtec Oral Drops',
                    'scientific' => 'Cetirizine HCl 10mg/ml',
                    'category_id' => 'respiratory',
                    'category' => 'مضاد حساسية ورشح للرضع',
                    'forms' => 'نقط بالفم 10mg/ml، شراب 5mg/5ml',
                    'dosage_rule' => '5 نقاط مرة يومياً للرضع من 6 أشهر إلى عامين، 10 نقاط فوق عامين',
                    'max_dose' => '10 مجم / يوم',
                    'icon' => 'water_drop',
                    'is_favorite' => false,
                ],
                [
                    'id' => 5,
                    'name' => 'Hydrasafe ORS Sachets',
                    'scientific' => 'Oral Rehydration Salts',
                    'category_id' => 'gastro',
                    'category' => 'محلول معالجة الجفاف التراكيبي',
                    'forms' => 'أكياس تذاب في 200 مل ماء نقي مغلي ومبرد',
                    'dosage_rule' => '10 مل / كجم بعد كل نوبة إسهال أو ترجيع بالملعقة بالتدريج',
                    'max_dose' => 'حسب تعويض الفاقد الإكلينيكي',
                    'icon' => 'humidity_percentage',
                    'is_favorite' => true,
                ],
                [
                    'id' => 6,
                    'name' => 'Vi-Drop Pediatric Drops',
                    'scientific' => 'Vitamin D3 (Cholecalciferol) 2800 IU/ml',
                    'category_id' => 'vitamins',
                    'category' => 'فيتامين د3 وقائي لحديثي الولادة',
                    'forms' => 'قطارة فموية (القطرة = 100 وحدة دولية)',
                    'dosage_rule' => '4 نقاط يومياً (400 وحدة) من عمر يوم إلى تمام العام الأول',
                    'max_dose' => '1000 وحدة وقائية / يوم',
                    'icon' => 'wb_sunny',
                    'is_favorite' => true,
                ],
            ],
        ];
    }

    public function getStoriesUploadData(): array
    {
        $clinic = Clinic::first();
        $branches = $clinic ? $clinic->branches()->where('status', 'active')->get() : collect();
        $activeVideos = $clinic ? $clinic->videos()->active()->with('branch')->latest('uploaded_at')->get() : collect();
        $recentCount = $clinic ? $clinic->videos()->where('uploaded_at', '>=', now()->subDays(7))->count() : 0;

        return [
            'clinic' => $clinic,
            'branches' => $branches,
            'active_videos' => $activeVideos,
            'recent_count' => $recentCount,
            'max_allowed' => 3,
            'published_stories' => [
                ['title' => 'نصائح رعاية حديثي الولادة والمغص في الشهور الأولى', 'views' => '5.8K', 'date' => '25 أغسطس 2026'],
                ['title' => 'كيفية التعامل الصحيح مع ارتفاع حرارة الطفل المفاجئ', 'views' => '11.4K', 'date' => '18 أغسطس 2026'],
            ],
        ];
    }

    public function getPaymentsData(): array
    {
        return [
            'summary' => [
                ['label' => 'مدفوع', 'value' => '112,350', 'unit' => 'ج.م', 'color' => 'emerald'],
                ['label' => 'قيد الانتظار', 'value' => '14,200', 'unit' => 'ج.م', 'color' => 'amber'],
                ['label' => 'مسترد', 'value' => '2,100', 'unit' => 'ج.م', 'color' => 'blue'],
                ['label' => 'فشل', 'value' => '850', 'unit' => 'ج.م', 'color' => 'red'],
            ],
            'payments' => [
                [
                    'ref' => 'PAY-2026-0182',
                    'patient' => 'الطفل آدم أحمد (الأم: ندى)',
                    'service' => 'كشف استشاري أطفال',
                    'amount' => '350 ج.م',
                    'status' => 'paid',
                    'status_ar' => 'مدفوع',
                    'date' => 'اليوم 03:15 م',
                    'branch' => 'الفرع الرئيسي',
                ],
                [
                    'ref' => 'PAY-2026-0181',
                    'patient' => 'الطفلة مريم كريم',
                    'service' => 'متابعة مبتسرين وصفراء',
                    'amount' => '400 ج.م',
                    'status' => 'pending',
                    'status_ar' => 'قيد الانتظار',
                    'date' => 'اليوم 02:40 م',
                    'branch' => 'الفرع الرئيسي',
                ],
                [
                    'ref' => 'PAY-2026-0180',
                    'patient' => 'الطفل عمر طارق',
                    'service' => 'جلسة استنشاق نيبولايزر',
                    'amount' => '200 ج.م',
                    'status' => 'paid',
                    'status_ar' => 'مدفوع',
                    'date' => 'اليوم 01:55 م',
                    'branch' => 'الفرع الرئيسي',
                ],
                [
                    'ref' => 'PAY-2026-0178',
                    'patient' => 'الطفل حمزة وائل',
                    'service' => 'زيارة منزلية لرعاية الطفل',
                    'amount' => '800 ج.م',
                    'status' => 'refunded',
                    'status_ar' => 'مسترد',
                    'date' => 'أمس 11:00 ص',
                    'branch' => 'الفرع الرئيسي',
                ],
                [
                    'ref' => 'PAY-2026-0177',
                    'patient' => 'الطفلة ليلى حسام',
                    'service' => 'كشف استشاري أطفال',
                    'amount' => '350 ج.م',
                    'status' => 'failed',
                    'status_ar' => 'فشل الدفع',
                    'date' => 'أمس 09:30 ص',
                    'branch' => 'الفرع الرئيسي',
                ],
            ],
        ];
    }

    public function getRevenueReportData(): array
    {
        return [
            'period' => 'سبتمبر 2026',
            'branches' => ['الكل', 'الفرع الرئيسي', 'فرع المهندسين'],
            'totals' => [
                'revenue' => '132,300 ج.م',
                'paid' => '112,350 ج.م',
                'pending' => '14,200 ج.م',
                'refunded' => '2,100 ج.م',
                'failed' => '850 ج.م',
                'appointments' => 375,
            ],
            'by_service' => [
                ['service' => 'كشف استشاري أطفال وحديثي الولادة', 'count' => 174, 'revenue' => '60,900 ج.م'],
                ['service' => 'فحص وتقييم حديثي الولادة والمبتسرين', 'count' => 96,  'revenue' => '38,400 ج.م'],
                ['service' => 'جلسة استنشاق ورعاية حساسية الصدر', 'count' => 85,  'revenue' => '17,000 ج.م'],
                ['service' => 'زيارة منزلية خاصة لرعاية الطفل',   'count' => 20,  'revenue' => '16,000 ج.م'],
            ],
            'by_branch' => [
                ['branch' => 'الفرع الرئيسي - مجمع الأمل',    'revenue' => '85,400 ج.م', 'pct' => 65],
                ['branch' => 'فرع المهندسين',                 'revenue' => '46,900 ج.م', 'pct' => 35],
            ],
        ];
    }

    public function getBroadcastData(): array
    {
        return [
            'audience_count' => '3,420 مريض نشط',
            'recent_broadcasts' => [
                ['title' => 'تنبيه: إجازة العيادة يوم الأحد القادم', 'sent_to' => 'جميع المرضى', 'date' => '28 أغسطس 2026'],
                ['title' => 'حملة قياس منحنيات النمو ومكافحة أنيميا الأطفال', 'sent_to' => 'أولياء أمور الأطفال تحت سن 5 سنوات', 'date' => '15 أغسطس 2026'],
            ],
        ];
    }

    public function getAuditLogsData(): array
    {
        return [
            'logs' => [
                ['user' => 'أ/ سارة محمود', 'action' => 'تأكيد حجز كشف للمريض محمد صابر', 'ip' => '192.168.1.104', 'time' => 'اليوم 04:15 م'],
                ['user' => $this->getActiveDoctorName(), 'action' => 'إصدار روشتة إلكترونية رقم RX-712', 'ip' => '192.168.1.101', 'time' => 'اليوم 03:40 م'],
                ['user' => 'النظام التلقائي', 'action' => 'تحديث حالة طابور الانتظار للرقم 12', 'ip' => '127.0.0.1', 'time' => 'اليوم 03:30 م'],
            ],
        ];
    }

    public function getCouponsData(): array
    {
        return [
            'coupons' => [
                ['code' => 'KIDS2026', 'discount' => 'خصم 50 ج.م على كشف الأطفال', 'used' => '94 مرة', 'status' => 'نشط', 'expires' => '31 ديسمبر 2026', 'type' => 'fixed'],
                ['code' => 'BABY20', 'discount' => 'خصم 20% على باقة المبتسرين', 'used' => '41 مرة', 'status' => 'نشط', 'expires' => '15 نوفمبر 2026', 'type' => 'percent'],
                ['code' => 'NEBULIZER10', 'discount' => 'خصم 10% على جلسات الاستنشاق', 'used' => '18 مرة', 'status' => 'نشط', 'expires' => '30 نوفمبر 2026', 'type' => 'percent'],
            ],
        ];
    }

    public function getPrintableRxData(): array
    {
        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'doctor_subspecialty' => 'عضو الجمعية المصرية لطب الأطفال وحديثي الولادة',
            'clinic_header' => $this->getActiveClinicName(),
            'clinic_phone' => '01012345678',
            'clinic_address' => 'مجمع الأمل الطبي - برج الأطباء - الدور الثالث',
            'rx_code' => 'RX-2026-908',
            'patient_name' => 'الطفل آدم أحمد محمود',
            'patient_age' => '4 سنوات',
            'patient_weight' => '16.5 كجم',
            'temperature' => '38.4 °C',
            'diagnosis' => 'التهاب الشعب الهوائية الحاد ونزلة معوية خفيفة',
            'date' => Carbon::now()->translatedFormat('d F Y'),
            'medicines' => [
                [
                    'num' => 1,
                    'name' => 'Cetal Suspension 250mg/5ml',
                    'scientific' => 'Paracetamol',
                    'dose' => '5.5 مل عن طريق الفم كل 6 ساعات عند ارتفاع درجة الحرارة عن 38°C',
                    'note' => 'يُرج جيداً قبل الاستعمال، مع عمل كمادات ماء فاتر.',
                ],
                [
                    'num' => 2,
                    'name' => 'Augmentin ES 600mg/5ml Oral Suspension',
                    'scientific' => 'Amoxicillin / Clavulanate Potassium',
                    'dose' => '4 مل كل 12 ساعة بانتظام بعد الأكل لمدة 7 أيام متواصلة',
                    'note' => 'يُحفظ في الثلاجة بعد التحضير ويكمل الكورس حتى نهايته.',
                ],
                [
                    'num' => 3,
                    'name' => 'Ventolin Syrup 2mg/5ml',
                    'scientific' => 'Salbutamol',
                    'dose' => '2.5 مل كل 8 ساعات لتوسيع الشعب الهوائية وتخفيف السعال الليلي',
                    'note' => 'يوقف بمجرد تحسن الأزيز وهدوء نوبة السعال.',
                ],
                [
                    'num' => 4,
                    'name' => 'Hydrasafe ORS (Oral Rehydration Solution)',
                    'scientific' => 'Rehydration Salts',
                    'dose' => 'كيس على 200 مل ماء نقي، يُعطى 50 مل بالملعقة بعد كل إسهال/ترجيع',
                    'note' => 'يُشرب ببطء على رشفات صغيرة لمنع القيء.',
                ],
            ],
            'instructions' => [
                'الراحة التامة وتناول السوائل الدافئة والشوربة.',
                'الابتعاد تماماً عن التيارات الهوائية الباردة ورائحة البخور والعطور والتدخين.',
                'مراجعة العيادة لإعادة التقييم وسماع الصدر بعد 5 أيام.',
            ],
            'emergency_note' => 'في حال حدوث ضيق تنفس شديد أو استمرار القئ المتكرر يرجى التوجه لطوارئ العيادة فوراً.',
        ];
    }

    public function getStoreProductsAdminData(): array
    {
        return [
            'products_count' => 18,
            'products' => [
                ['name' => 'جهاز استنشاق نيبولايزر شبكي محمول (Mesh Nebulizer)', 'category' => 'أجهزة تنفسية', 'stock' => 14, 'price' => '1,450 ج.م', 'sales' => 45],
                ['name' => 'نقط فيتامين د3 للأطفال Vi-Drop 2800 IU/ml', 'category' => 'فيتامينات ومكملات', 'stock' => 42, 'price' => '45 ج.م', 'sales' => 180],
                ['name' => 'محلول معالجة الجفاف بنكهة التفاح (ORS Sachets)', 'category' => 'رعاية هضمية', 'stock' => 60, 'price' => '35 ج.م', 'sales' => 125],
                ['name' => 'ترمومتر رقمي دقيق يعمل بالأشعة تحت الحمراء للجبهة', 'category' => 'أجهزة قياس الحرارة', 'stock' => 8, 'price' => '650 ج.م', 'sales' => 74],
            ],
        ];
    }

    public function getStoreOrdersAdminData(): array
    {
        return [
            'pending_orders' => 3,
            'orders' => [
                ['id' => 'ORD-9482', 'customer' => 'أم آدم (ندى أحمد)', 'items' => 'جهاز نيبولايزر محمول + في-دروب', 'total' => '1,495 ج.م', 'status' => 'خرج للشحن', 'address' => 'مدينة نصر - الحي السابع'],
                ['id' => 'ORD-9480', 'customer' => 'أم مريم (سلوى كريم)', 'items' => 'محلول جفاف + ترمومتر رقمي', 'total' => '685 ج.م', 'status' => 'تم التجهيز', 'address' => 'التجمع الخامس - حي اللوتس'],
            ],
        ];
    }

    public function getPatientsDirectoryData(): array
    {
        return [
            'total_patients' => 284,
            'new_this_month' => 36,
            'vaccine_due_count' => 12,
            'chronic_followup_count' => 19,
            'patients' => [
                [
                    'id' => 'PT-2026-089',
                    'name' => 'آدم حسام الدين',
                    'parent_name' => 'م. حسام الدين عبد الله',
                    'phone' => '01012345678',
                    'gender' => 'boy',
                    'age' => '4 سنوات و 3 أشهر',
                    'dob' => '2022-01-14',
                    'weight' => '16.5 كجم',
                    'height' => '104 سم',
                    'head_circ' => '50 سم',
                    'blood_type' => 'O+',
                    'allergies' => ['سلفا (Sulfa Drugs)'],
                    'chronic_condition' => 'حساسية صدرية تحسسية (Pediatric Asthma)',
                    'tag' => 'متابعة حساسية',
                    'tag_color' => 'amber',
                    'last_visit' => 'اليوم - 24 أكتوبر 2026 (التهاب شعبي حاد)',
                    'prescriptions_count' => 8,
                    'vaccines_status' => 'مكتمل حتى عمر 4 سنوات',
                    'next_vaccine' => 'جرعة منشطة مدرسي (عمر 5 سنوات)',
                    'notes' => 'يتحسن سريعاً مع جلسات البلميكورت والفنتولين. ممنوع إعطاء مركبات السلفا نهائياً.',
                ],
                [
                    'id' => 'PT-2026-114',
                    'name' => 'ليلى محمود شريف',
                    'parent_name' => 'د. محمود شريف',
                    'phone' => '01198765432',
                    'gender' => 'girl',
                    'age' => '6 أشهر',
                    'dob' => '2026-04-10',
                    'weight' => '7.8 كجم',
                    'height' => '66 سم',
                    'head_circ' => '42.5 سم',
                    'blood_type' => 'A+',
                    'allergies' => ['لا يوجد حتى الآن'],
                    'chronic_condition' => 'لا يوجد - متابعة نمو دورية',
                    'tag' => 'تطعيم مستحق',
                    'tag_color' => 'blue',
                    'last_visit' => '12 أكتوبر 2026 (متابعة إدخال الطعام الصلب)',
                    'prescriptions_count' => 2,
                    'vaccines_status' => 'مستحق تطعيم الـ 6 أشهر (الخماسي وشلل الأطفال والروتا)',
                    'next_vaccine' => 'تطعيم الشهر السادس (مستحق هذا الأسبوع)',
                    'notes' => 'الوزن ممتاز مع الرضاعة الطبيعية وبدء الخضار المسلوق (كوسة وجزر).',
                ],
                [
                    'id' => 'PT-2026-042',
                    'name' => 'كريم وليد سامي',
                    'parent_name' => 'أ. منى سامي (الأم)',
                    'phone' => '01234567890',
                    'gender' => 'boy',
                    'age' => '8 أشهر',
                    'dob' => '2026-02-18',
                    'weight' => '8.9 كجم',
                    'height' => '70 سم',
                    'head_circ' => '44 سم',
                    'blood_type' => 'B+',
                    'allergies' => ['اشتباه حساسية بيض (Egg Allergy)'],
                    'chronic_condition' => 'إكزيما تأتبية جلدية (Atopic Dermatitis)',
                    'tag' => 'استشارة عاجلة',
                    'tag_color' => 'rose',
                    'last_visit' => '02 أكتوبر 2026 (نوبة إكزيما حادة بالخدين)',
                    'prescriptions_count' => 4,
                    'vaccines_status' => 'مكتمل حتى عمر 6 أشهر',
                    'next_vaccine' => 'تطعيم الشهر التاسع (الحصبة المنفردة)',
                    'notes' => 'احمرار جلدي بالوجه بعد أول تجربة لصفار البيض. تجنب الأطعمة المحتوية على ألبومين البيض.',
                ],
                [
                    'id' => 'PT-2026-005',
                    'name' => 'فريدة أحمد عصام',
                    'parent_name' => 'أحمد عصام الدين',
                    'phone' => '01511223344',
                    'gender' => 'girl',
                    'age' => 'حديث ولادة (21 يوم)',
                    'dob' => '2026-10-03',
                    'weight' => '3.4 كجم',
                    'height' => '51 سم',
                    'head_circ' => '35 سم',
                    'blood_type' => 'O+',
                    'allergies' => ['لا يوجد'],
                    'chronic_condition' => 'صفراء فسيولوجية متابعة (Neonatal Jaundice)',
                    'tag' => 'حديث ولادة',
                    'tag_color' => 'teal',
                    'last_visit' => '18 أكتوبر 2026 (قياس البليروبين بالجهاز الجلدي: 9.2 mg/dl)',
                    'prescriptions_count' => 1,
                    'vaccines_status' => 'تطعيم كعب القدم والدرن والتهاب كبدي B مكتمل',
                    'next_vaccine' => 'تطعيم الشهرين (3 ديسمبر 2026)',
                    'notes' => 'نسبة الصفراء في هبوط تدريجي والرضاعة الطبيعية ممتازة ومعدل التبول طبيعي.',
                ],
                [
                    'id' => 'PT-2026-150',
                    'name' => 'يوسف رامي قنديل',
                    'parent_name' => 'رامي قنديل',
                    'phone' => '01055667788',
                    'gender' => 'boy',
                    'age' => 'سنتان',
                    'dob' => '2024-09-12',
                    'weight' => '12.2 كجم',
                    'height' => '87 سم',
                    'head_circ' => '48 سم',
                    'blood_type' => 'A-',
                    'allergies' => ['بنسلين (Penicillin Allergy)'],
                    'chronic_condition' => 'لا يوجد',
                    'tag' => 'متابعة روتينية',
                    'tag_color' => 'emerald',
                    'last_visit' => '28 سبتمبر 2026 (نزلة معوية حادة - تعافى تماماً)',
                    'prescriptions_count' => 5,
                    'vaccines_status' => 'مكتمل تطعيم السنة ونصف',
                    'next_vaccine' => 'منشط شلل الأطفال والجديري المائي',
                    'notes' => 'تاريخ عائلي لحساسية البنسلين، استخدام الماكروليد والسيفالوسبورين بحذر.',
                ],
            ],
        ];
    }

    public function getChatInboxData(): array
    {
        return [
            'unread_total' => 3,
            'active_chats_count' => 8,
            'conversations' => [
                [
                    'id' => 'chat_1',
                    'parent_name' => 'أم كريم (منى سامي)',
                    'child_name' => 'كريم وليد (8 شهور)',
                    'avatar' => 'baby_boy',
                    'last_message' => 'يا دكتورة ظهر طفح جلدي أحمر مفاجئ حول الفم بعد ربع ساعة من صفار البيض!',
                    'time' => 'منذ 10 دقائق',
                    'unread' => 2,
                    'is_urgent' => true,
                    'urgency_label' => 'استشارة طارئة',
                    'has_attachment' => true,
                    'attachment_label' => 'صورة طفح جلدي (JPG)',
                    'last_sender' => 'parent',
                ],
                [
                    'id' => 'chat_2',
                    'parent_name' => 'م. حسام الدين (والد آدم)',
                    'child_name' => 'آدم حسام (4 سنوات)',
                    'avatar' => 'child_boy',
                    'last_message' => 'الحمد لله يا دكتورة الحرارة نزلت لـ 37.2 بعد جرعة السيتال، ومستمرين على جلسات البخار.',
                    'time' => 'منذ 35 دقيقة',
                    'unread' => 1,
                    'is_urgent' => false,
                    'urgency_label' => 'متابعة حالة',
                    'has_attachment' => false,
                    'attachment_label' => null,
                    'last_sender' => 'parent',
                ],
                [
                    'id' => 'chat_3',
                    'parent_name' => 'أم فريدة (سارة عاطف)',
                    'child_name' => 'فريدة عصام (21 يوم)',
                    'avatar' => 'baby_girl',
                    'last_message' => 'مساء الخير دكتورة، بعت لحضرتك نتيجة تحليل صورة الدم والصفراء الكلية من معمل البرج.',
                    'time' => 'منذ ساعتين',
                    'unread' => 0,
                    'is_urgent' => false,
                    'urgency_label' => 'نتيجة تحاليل',
                    'has_attachment' => true,
                    'attachment_label' => 'تقرير معمل (PDF)',
                    'last_sender' => 'parent',
                ],
                [
                    'id' => 'chat_4',
                    'parent_name' => 'د. محمود شريف',
                    'child_name' => 'ليلى محمود (6 أشهر)',
                    'avatar' => 'baby_girl',
                    'last_message' => 'تمام يا دكتورة سارة، هنحضر للعيادة بكرة الأحد الساعة 6 مساءً لتطعيم الشهر السادس بإذن الله.',
                    'time' => 'أمس 08:45 م',
                    'unread' => 0,
                    'is_urgent' => false,
                    'urgency_label' => 'تأكيد موعد',
                    'has_attachment' => false,
                    'attachment_label' => null,
                    'last_sender' => 'doctor',
                ],
            ],
            'selected_chat' => [
                'id' => 'chat_1',
                'parent_name' => 'أم كريم (منى سامي)',
                'parent_phone' => '01234567890',
                'child_name' => 'كريم وليد',
                'child_age' => '8 أشهر',
                'child_weight' => '8.9 كجم',
                'known_allergy' => 'اشتباه حساسية بيض',
                'messages' => [
                    [
                        'sender' => 'parent',
                        'time' => '07:15 م',
                        'type' => 'text',
                        'text' => 'مساء الخير يا دكتورة سارة، محتاجة رأي حضرتك ضروري لو سمحتي.',
                    ],
                    [
                        'sender' => 'parent',
                        'time' => '07:16 م',
                        'type' => 'image',
                        'image_url' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=500&auto=format&fit=crop&q=60',
                        'text' => 'أكلته ربع صفار بيضة مسلوقة لأول مرة النهاردة، وبعد ربع ساعة وشه احمر وظهرت الحبوب دي وبيهرش جامد.',
                    ],
                    [
                        'sender' => 'parent',
                        'time' => '07:18 م',
                        'type' => 'audio',
                        'duration' => '0:34 ثانية',
                        'text' => 'تسجيل صوتي يشرح تنفس الطفل ونبرة بكائه.',
                    ],
                    [
                        'sender' => 'doctor',
                        'time' => '07:21 م',
                        'type' => 'text',
                        'text' => 'أهلاً يا أم كريم. أولاً أوقفي تقديم البيض أو أي طعام جديد فوراً، ولا تقلقي الحالة شائعة وبسيطة بإذن الله طالما لا يوجد نهجان أو تورم بالشفتين.',
                    ],
                    [
                        'sender' => 'parent',
                        'time' => '07:23 م',
                        'type' => 'text',
                        'text' => 'الحمد لله التنفس طبيعي ومفيش تورم شفايف بس عمال يدعك في وشه.. أديله إيه دلوقتي يخفف الحكة؟',
                    ],
                ],
                'quick_replies' => [
                    'أعطيه 2.5 مل زيرتك شراب (Zyrtec) بالفم الآن مع كمادات ماء بارد.',
                    'إذا لاحظتِ أي صفير بالتنفس أو انتفاخ بالجفون توجهي لطوارئ العيادة فوراً.',
                    'سأبدأ معكِ مكالمة فيديو سريعة الآن لمعاينة الطفح بالبث المباشر.',
                    'الحمد لله طالما التنفس مستقر.. تابعي معي بعد ساعتين من جرعة مضاد الهيستامين.',
                ],
            ],
        ];
    }

    public function getRefillApprovalsData(): array
    {
        return [
            'pending_count' => 3,
            'approved_today' => 5,
            'declined_today' => 1,
            'requests' => [
                [
                    'id' => 'REF-2026-031',
                    'child_name' => 'آدم حسام الدين',
                    'parent_name' => 'م. حسام الدين عبد الله',
                    'phone' => '01012345678',
                    'age' => '4 سنوات',
                    'weight' => '16.5 كجم',
                    'diagnosis' => 'التهاب شعبي وحساسية صدرية',
                    'requested_at' => 'منذ ساعتين',
                    'medicine_name' => 'Ventolin Syrup 2mg/5ml (فنتولين شراب)',
                    'scientific_name' => 'Salbutamol 2mg/5ml',
                    'original_rx_code' => 'RX-8942',
                    'original_rx_date' => '18 أكتوبر 2026 (منذ 6 أيام)',
                    'current_dose' => '2.5 مل كل 8 ساعات عند نوبات السعال',
                    'reason' => 'زجاجة الشراب انتهت، والطفل ما زال يعاني من كحة خفيفة قبل النوم فقط.',
                    'status' => 'pending',
                    'safety_check' => 'آمن - لم يتجاوز الجرعة القصوى المسموحة لوزن 16.5 كجم.',
                ],
                [
                    'id' => 'REF-2026-032',
                    'child_name' => 'يوسف رامي قنديل',
                    'parent_name' => 'رامي قنديل',
                    'phone' => '01055667788',
                    'age' => 'سنتان',
                    'weight' => '12.2 كجم',
                    'diagnosis' => 'نقص فيتامين د ولين عظام وقائي',
                    'requested_at' => 'منذ 4 ساعات',
                    'medicine_name' => 'Vi-Drop Oral Drops 2800 IU/ml (في-دروب نقط)',
                    'scientific_name' => 'Cholecalciferol (Vitamin D3)',
                    'original_rx_code' => 'RX-7712',
                    'original_rx_date' => '10 سبتمبر 2026 (منذ شهر ونصف)',
                    'current_dose' => '4 نقط بالفم يومياً كجرعة وقائية مستمرة',
                    'reason' => 'مكمل وقائي يومي روتيني انتهت العبوة ونريد صرف عبوة جديدة للشهر القادم.',
                    'status' => 'pending',
                    'safety_check' => 'موصى به - مكمل روتيني مطابق لبروتوكول طب الأطفال حتى عمر سنتين.',
                ],
                [
                    'id' => 'REF-2026-033',
                    'child_name' => 'عمر طارق زيدان',
                    'parent_name' => 'طارق زيدان',
                    'phone' => '01122334455',
                    'age' => '3 سنوات ونصف',
                    'weight' => '15 كجم',
                    'diagnosis' => 'التهاب الأذن الوسطى الحاد',
                    'requested_at' => 'منذ 5 ساعات',
                    'medicine_name' => 'Augmentin ES 600mg/5ml (أوجمنتين إي إس)',
                    'scientific_name' => 'Amoxicillin / Clavulanate',
                    'original_rx_code' => 'RX-8104',
                    'original_rx_date' => '14 أكتوبر 2026 (منذ 10 أيام)',
                    'current_dose' => '3.5 مل كل 12 ساعة لمدة 7 أيام',
                    'reason' => 'الأم تطلب تكرار المضاد الحيوي لأن الطفل بدأ يشتكي من أذنه مرة أخرى أمس.',
                    'status' => 'pending',
                    'safety_check' => 'تنبيه سريري ⚠️: لا يجوز تكرار المضاد الحيوي تلقائياً دون فحص طبلة الأذن بالأوتوسكوب في العيادة.',
                ],
            ],
        ];
    }

    public function getMedicalReportsData(): array
    {
        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_name' => $this->getActiveClinicName(),
            'total_issued_month' => 42,
            'recent_reports' => [
                [
                    'id' => 'REP-2026-081',
                    'type' => 'school_leave',
                    'type_label' => 'عذر غياب وإجازة مدرسية',
                    'child_name' => 'آدم حسام الدين',
                    'child_age' => '4 سنوات',
                    'diagnosis' => 'التهاب حاد بالشعب الهوائية مع ارتفاع في درجات الحرارة',
                    'leave_duration' => '3 أيام (من الأحد 25 أكتوبر إلى الثلاثاء 27 أكتوبر 2026)',
                    'destination' => 'مدرسة النيل الدولية - قسم رياض الأطفال (KG2)',
                    'date' => '24 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
                [
                    'id' => 'REP-2026-079',
                    'type' => 'fitness',
                    'type_label' => 'شهادة لياقة بدنية للنادي',
                    'child_name' => 'يوسف رامي قنديل',
                    'child_age' => 'سنتان ونصف',
                    'diagnosis' => 'لائق طبياً وخالٍ من أي أمراض صدرية أو قلبية تمنع ممارسة رياضة السباحة',
                    'leave_duration' => 'صلاحية الشهادة 6 أشهر',
                    'destination' => 'نادي وادي دجلة الرياضي (أكاديمية السباحة)',
                    'date' => '20 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
                [
                    'id' => 'REP-2026-075',
                    'type' => 'fit_to_fly',
                    'type_label' => 'تقرير سفر جوي للرضيع',
                    'child_name' => 'فريدة أحمد عصام',
                    'child_age' => 'حديث ولادة (21 يوم)',
                    'diagnosis' => 'حالة الرضيع مستقرة ولا يوجد ما يمنع السفر على متن رحلات الطيران التجاري',
                    'leave_duration' => 'رحلة ذهاب للقاهرة - دبي',
                    'destination' => 'شركة مصر للطيران',
                    'date' => '19 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
            ],
            'templates' => [
                ['id' => 'school_leave', 'name' => 'عذر غياب وإجازة مرضية مدرسية', 'icon' => 'school'],
                ['id' => 'fitness', 'name' => 'شهادة لياقة بدنية للنوادي الرياضية', 'icon' => 'fitness_center'],
                ['id' => 'fit_to_fly', 'name' => 'شهادة سفر جوي للأطفال والرضع', 'icon' => 'flight_takeoff'],
                ['id' => 'general_report', 'name' => 'تقرير طبي شامل لجهة تأمينية/مستشفى', 'icon' => 'clinical_notes'],
            ],
        ];
    }

    public function getQAManagementData(): array
    {
        return [
            'unanswered_count' => 2,
            'published_count' => 14,
            'categories' => ['الكل', 'تغذية ورضاعة', 'حساسية وصدر', 'تطعيمات ونمو', 'حديثو الولادة'],
            'pending_questions' => [
                [
                    'id' => 'QA-2026-101',
                    'mother_name' => 'أم عمر (نيرة حسن)',
                    'child_info' => 'عمر طارق • 8 أشهر • 8.5 كجم',
                    'category' => 'تغذية ورضاعة',
                    'time' => 'منذ ساعتين',
                    'question' => 'يا دكتورة هل ينفع أبدأ أدي ابني عسل نحل مع الزبادي عشان يقوي مناعته في الشتاء؟ ولا ده ممنوع قبل سن سنة؟',
                    'suggested_answer' => 'ممنوع تماماً يا أم عمر إعطاء عسل النحل للأطفال الرضع قبل إتمام السنة الأولى من العمر، نظراً لاحتمالية احتوائه على أبواغ بكتيريا (Botulism) التي تفرز سموماً خطيرة في أمعاء الرضيع لعدم اكتمال مناعته الهضمية. يمكنك التحلية بالتمر المهروس أو الفواكه الطبيعية.',
                ],
                [
                    'id' => 'QA-2026-102',
                    'mother_name' => 'أم ليان (رانيا كمال)',
                    'child_info' => 'ليان محمود • 3 أشهر • 5.8 كجم',
                    'category' => 'حديثو الولادة',
                    'time' => 'منذ 4 ساعات',
                    'question' => 'بنتي ريقها بينزل كتير وبتحط إيدها في بقها علطول، هل ده معناه بداية تسنين مبكر ولا دي علامة جوع؟',
                    'suggested_answer' => 'سيلان اللعاب ووضع اليد في الفم في عمر 3 أشهر هو تطور عصبي حركي واكتشاف طبيعي للبيئة عبر الفم (Oral Phase) وتنشيط للغدد اللعابية، وليس بالضرورة تسنيناً أو جوعاً. طالما الرضاعة طبيعية والوزن يزداد فلا داعي للقلق.',
                ],
            ],
            'published_faqs' => [
                [
                    'id' => 'FAQ-01',
                    'question' => 'متى يجب إعطاء خافض الحرارة للطفل وما هي الإسعافات الأولية لحمى الأطفال؟',
                    'answer' => 'نبدأ الخافض عند ارتفاع الحرارة فوق 38.2°C بالباراسيتامول (سيتال)، مع كمادات ماء فاتر على جانبي الرقبة وتحت الإبطين، وتجنب الماء المثلج أو الخل تماماً.',
                    'views' => 342,
                    'likes' => 88,
                    'is_featured' => true,
                ],
                [
                    'id' => 'FAQ-02',
                    'question' => 'ما هو الوقت المناسب لإدخال الطعام الصلب للرضيع؟',
                    'answer' => 'توصي الأكاديمية الأمريكية لطب الأطفال ببدء إدخال الطعام عند إتمام الشهر الرابع إلى السادس، بشرط ثبات الرأس واهتمام الطفل برؤية الطعام مع استمرار الرضاعة كغذاء أساسي.',
                    'views' => 520,
                    'likes' => 145,
                    'is_featured' => true,
                ],
            ],
        ];
    }

    public function getVaccinesTrackerData(): array
    {
        return [
            'fridge_temperature' => '4.2°C',
            'fridge_status' => 'سلسلة التبريد آمنة ومثالية (Cold Chain 100%)',
            'total_stock_doses' => 57,
            'low_stock_alerts_count' => 1,
            'due_this_week_count' => 12,
            'due_patients' => [
                [
                    'child_name' => 'ليلى محمود شريف',
                    'parent_name' => 'د. محمود شريف',
                    'phone' => '01198765432',
                    'age' => '6 أشهر',
                    'vaccine_name' => 'الخماسي وشلل الأطفال + روتا 2 + مكورات 2',
                    'due_date' => 'اليوم - 25 أكتوبر 2026',
                    'status' => 'مستحق اليوم',
                    'is_today' => true,
                ],
                [
                    'child_name' => 'كريم وليد سامي',
                    'parent_name' => 'أ. منى سامي',
                    'phone' => '01234567890',
                    'age' => '9 أشهر',
                    'vaccine_name' => 'الحصبة المنفردة (Measles) + كبسولة فيتامين أ',
                    'due_date' => '28 أكتوبر 2026',
                    'status' => 'بعد 3 أيام',
                    'is_today' => false,
                ],
                [
                    'child_name' => 'آدم حسام الدين',
                    'parent_name' => 'م. حسام الدين عبد الله',
                    'phone' => '01012345678',
                    'age' => '4 سنوات',
                    'vaccine_name' => 'لقاح الإنفلونزا الموسمية الرباعي (Vaxigrip Tetra)',
                    'due_date' => '30 أكتوبر 2026',
                    'status' => 'بعد 5 أيام',
                    'is_today' => false,
                ],
                [
                    'child_name' => 'فريدة أحمد عصام',
                    'parent_name' => 'أحمد عصام الدين',
                    'phone' => '01511223344',
                    'age' => 'حديث ولادة (21 يوم)',
                    'vaccine_name' => 'تطعيم الشهرين (الخماسي والروتا والمكورات)',
                    'due_date' => '03 ديسمبر 2026',
                    'status' => 'قادم بعد شهر',
                    'is_today' => false,
                ],
            ],
            'fridge_inventory' => [
                [
                    'name' => 'Rotarix Oral Vaccine (روتا روتاريكس)',
                    'type' => 'تطعيم فيروس الروتا الفموي',
                    'stock' => 2,
                    'expiry' => '2027-08',
                    'price' => '650 ج.م',
                    'is_low' => true,
                ],
                [
                    'name' => 'Prevnar 13 (بكتيريا المكورات الرئوية بريفنار)',
                    'type' => 'تطعيم الالتهاب الرئوي والسحائي',
                    'stock' => 14,
                    'expiry' => '2027-11',
                    'price' => '950 ج.م',
                    'is_low' => false,
                ],
                [
                    'name' => 'Varilrix (الجديري المائي فاريلريكس)',
                    'type' => 'تطعيم الجديري المائي',
                    'stock' => 8,
                    'expiry' => '2027-05',
                    'price' => '720 ج.م',
                    'is_low' => false,
                ],
                [
                    'name' => 'Vaxigrip Tetra (الإنفلونزا الموسمية الرباعي)',
                    'type' => 'مصل الإنفلونزا للأطفال فوق 6 أشهر',
                    'stock' => 21,
                    'expiry' => '2027-03',
                    'price' => '320 ج.م',
                    'is_low' => false,
                ],
                [
                    'name' => 'Infanrix Hexa (السداسي المدمج إنفانريكس)',
                    'type' => 'خماسي + كبدي ب وشلل الأطفال المعطل',
                    'stock' => 12,
                    'expiry' => '2027-09',
                    'price' => '1,100 ج.م',
                    'is_low' => false,
                ],
            ],
        ];
    }
}
