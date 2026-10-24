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

    public function getDashboardData(): array
    {
        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'clinic_status' => 'العيادة مفتوحة وتستقبل الكشوفات',
            'kpis' => [
                ['label' => 'كشوفات اليوم', 'value' => '18', 'unit' => 'كشف', 'icon' => 'medical_services', 'trend' => '+12%'],
                ['label' => 'إجمالي الإيراد', 'value' => '7,450', 'unit' => 'ج.م', 'icon' => 'payments', 'trend' => '+18%'],
                ['label' => 'الطابور الحالي', 'value' => '3', 'unit' => 'بالانتظار', 'icon' => 'hourglass_top', 'trend' => 'منتظم'],
                ['label' => 'طلبات المتجر', 'value' => '5', 'unit' => 'طلب جديد', 'icon' => 'shopping_bag', 'trend' => '+2'],
            ],
            'quick_actions' => [
                ['label' => 'مكالمات الفيديو اليوم', 'url' => '/mobile/doctor-admin/video-calls', 'icon' => 'video_call', 'color' => 'bg-sky-600 text-white'],
                ['label' => 'روشتة ذكية جديدة', 'url' => '/mobile/doctor-admin/rx-builder', 'icon' => 'medication', 'color' => 'bg-clinic-primary text-white'],
                ['label' => 'نداء الدور التالي', 'url' => '/mobile/booking/queue-tracker', 'icon' => 'notifications_active', 'color' => 'bg-emerald-600 text-white'],
                ['label' => 'إرسال إشعار للمرضى', 'url' => '/mobile/doctor-admin/broadcast', 'icon' => 'campaign', 'color' => 'bg-amber-600 text-white'],
                ['label' => 'مدفوعات اليوم', 'url' => '/mobile/doctor-admin/payments', 'icon' => 'payments', 'color' => 'bg-indigo-600 text-white'],
            ],
        ];
    }

    public function getStaffData(): array
    {
        return [
            'staff' => [
                ['name' => 'أ/ سارة محمود', 'role' => 'سكرتيرة الاستقبال والمواعيد', 'phone' => '01011122233', 'status' => 'نشط الآن', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=100&auto=format&fit=crop&q=80'],
                ['name' => 'د/ هاني فوزي', 'role' => 'طبيب مقيم مساعد', 'phone' => '01122233344', 'status' => 'نشط الآن', 'avatar' => 'https://images.unsplash.com/photo-1537368910025-700350fe46c7?w=100&auto=format&fit=crop&q=80'],
                ['name' => 'أ/ مروة يوسف', 'role' => 'تمريض العيادة ورعاية حديثي الولادة', 'phone' => '01233344455', 'status' => 'إجازة اليوم', 'avatar' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=100&auto=format&fit=crop&q=80'],
            ],
        ];
    }

    public function getRxBuilderData(): array
    {
        return [
            'patient_name' => 'يوسف محمد صابر (طفل)',
            'patient_age' => '4 سنوات',
            'diagnosis_suggestions' => ['التهاب الشعب الهوائية الحاد', 'حساسية الصدر وسعال ليلي', 'نزلة معوية حادة مع جفاف خفيف', 'التهاب الأذن الوسطى الحاد'],
            'popular_medicines' => [
                ['name' => 'Cetal 250mg/5ml Suspension', 'dose' => '5 مل كل 6 ساعات عند ارتفاع الحرارة', 'type' => 'شراب'],
                ['name' => 'Augmentin 312mg Suspension', 'dose' => '5 مل كل 12 ساعة لمدة 7 أيام', 'type' => 'شراب'],
                ['name' => 'Ventolin Syrup 2mg/5ml', 'dose' => '2.5 مل ثلاث مرات يومياً للنهجان والسعال', 'type' => 'شراب'],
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
            'features' => [
                ['key' => 'telehealth', 'title' => 'الاستشارات المرئية عن بُعد (Telehealth)', 'desc' => 'تفعيل استقبال مكالمات الفيديو وحجز الكشوفات الأونلاين', 'enabled' => true],
                ['key' => 'store', 'title' => 'متجر المستلزمات والأجهزة الطبية', 'desc' => 'عرض وبيع الأجهزة والمكملات الطبية المعتمدة', 'enabled' => true],
                ['key' => 'home_visit', 'title' => 'طلب الكشف والزيارات المنزلية', 'desc' => 'إتاحة حجز الكشف المنزلي مع الطبيب والتمريض', 'enabled' => true],
                ['key' => 'smart_queue', 'title' => 'شاشة الطابور اللحظي الذكي', 'desc' => 'إظهار ترتيب المريض التقديري في غرفة الانتظار', 'enabled' => true],
            ],
        ];
    }

    public function getSchedulesData(): array
    {
        return [
            'branches' => [
                [
                    'branch' => 'فرع المعادي الرئيسي',
                    'days' => 'السبت، الإثنين، الأربعاء (04:00 م - 09:00 م)',
                    'slots_per_day' => 15,
                ],
                [
                    'branch' => 'فرع التجمع الخامس',
                    'days' => 'الأحد، الثلاثاء، الخميس (05:00 م - 10:00 م)',
                    'slots_per_day' => 12,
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
            'total_medicines' => 142,
            'medicines' => [
                ['name' => 'Cetal (Paracetamol Suspension)', 'category' => 'خافض حرارة ومسكن للأطفال', 'forms' => '120mg/5ml, 250mg/5ml, Drops'],
                ['name' => 'Augmentin (Amoxicillin/Clavulanate)', 'category' => 'مضادات حيوية شراب للرضع والأطفال', 'forms' => '156mg, 312mg, 457mg'],
                ['name' => 'Ventolin (Salbutamol Syrup / Inhaler)', 'category' => 'موسعات الشعب وجلسات الاستنشاق', 'forms' => '2mg/5ml, Nebules, Inhaler'],
                ['name' => 'Zyrtec (Cetirizine Drops)', 'category' => 'مضادات الحساسية والرشح', 'forms' => 'Drops 10mg/ml, Syrup'],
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
                ['code' => 'HEART2026', 'discount' => 'خصم 50 ج.م', 'used' => '84 مرة', 'status' => 'نشط'],
                ['code' => 'FAMILY20', 'discount' => 'خصم 20%', 'used' => '32 مرة', 'status' => 'نشط'],
            ],
        ];
    }

    public function getPrintableRxData(): array
    {
        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_header' => $this->getActiveClinicName(),
            'clinic_phone' => '01012345678',
            'rx_code' => 'RX-2026-908',
            'patient_name' => 'محمد صابر إبراهيم',
            'date' => '01 سبتمبر 2026',
        ];
    }

    public function getStoreProductsAdminData(): array
    {
        return [
            'products_count' => 18,
            'products' => [
                ['name' => 'جهاز ضغط Omron M3 Comfort', 'stock' => 14, 'price' => '1,850 ج.م', 'sales' => 45],
                ['name' => 'أوميجا 3 نقي Triple Strength', 'stock' => 28, 'price' => '650 ج.م', 'sales' => 88],
                ['name' => 'جهاز سكر Accu-Chek Instant', 'stock' => 8, 'price' => '890 ج.م', 'sales' => 62],
            ],
        ];
    }

    public function getStoreOrdersAdminData(): array
    {
        return [
            'pending_orders' => 3,
            'orders' => [
                ['id' => 'ORD-9482', 'customer' => 'محمد صابر', 'items' => 'جهاز ضغط + أوميجا 3', 'total' => '2,450 ج.م', 'status' => 'خرج للشحن'],
                ['id' => 'ORD-9480', 'customer' => 'خالد عبد الرحمن', 'items' => 'جهاز سكر Accu-Chek', 'total' => '890 ج.م', 'status' => 'تم التجهيز'],
            ],
        ];
    }
}
