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
    public function getActiveClinic(): ?Clinic
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('clinics')) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        try {
            if (auth()->guard('staff')->check()) {
                $staff = auth()->guard('staff')->user();
                if ($staff && $staff->clinic) {
                    return $staff->clinic;
                }
            }

            // 1. Check if a specialty query parameter is explicitly requested (e.g. ?specialty=dentistry or ?specialty=general)
            $specialtyParam = request()->query('specialty');
            if ($specialtyParam) {
                $clinic = Clinic::whereHas('specialty', function ($q) use ($specialtyParam) {
                    $q->where('slug', 'LIKE', "%{$specialtyParam}%")
                      ->orWhere('name', 'LIKE', "%{$specialtyParam}%");
                })->first();

                if (!$clinic && $specialtyParam === 'general') {
                    $clinic = Clinic::whereNull('specialty_id')->first();
                }

                if ($clinic) {
                    session(['active_clinic_id' => $clinic->id]);
                    session()->forget('active_doctor_id');
                    return $clinic;
                }
            }

            // 2. Check active clinic from session, query, header, or cookie
            $clinicId = session('active_clinic_id')
                ?? request()->query('clinic_id')
                ?? request()->header('X-Clinic-ID')
                ?? request()->cookie('active_clinic_id');

            if ($clinicId) {
                $clinic = Clinic::find($clinicId);
                if ($clinic) {
                    return $clinic;
                }
            }

            // 3. Neutral Universal Default Presentation:
            // When no clinic is active, prioritize General Medicine / Multi-Specialty clinic
            // so the default platform experience is 100% generic for any doctor across all specialties
            $generalClinic = Clinic::whereHas('specialty', function ($q) {
                $q->where('slug', 'general')
                  ->orWhere('slug', 'internal')
                  ->orWhere('name', 'LIKE', '%عام%');
            })->first() ?? Clinic::whereNull('specialty_id')->first();

            if ($generalClinic) {
                return $generalClinic;
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('clinic_staff')) {
                $clinic = Clinic::whereHas('staff', fn($q) => $q->where('staff_type', 'doctor'))->first();
                if ($clinic) {
                    return $clinic;
                }
            }

            return Clinic::first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getActiveDoctor(): ?\App\Models\ClinicStaff
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('clinic_staff')) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        try {
            $clinic = $this->getActiveClinic();
            if (!$clinic) {
                return null;
            }

            if (auth()->guard('staff')->check()) {
                $staff = auth()->guard('staff')->user();
                if ($staff && $staff->staff_type === 'doctor' && $staff->clinic_id === $clinic->id) {
                    return $staff;
                }
            }

            $doctorId = session('active_doctor_id') ?? request()->query('doctor_id');
            if ($doctorId) {
                $doctor = $clinic->staff()->where('id', $doctorId)->where('staff_type', 'doctor')->first();
                if ($doctor) {
                    return $doctor;
                }
            }

            return $clinic->staff()->where('staff_type', 'doctor')->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getActiveDoctorName(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && !empty($doctor->name)) {
            return $doctor->name;
        }
        $clinic = $this->getActiveClinic();
        if ($clinic && !empty($clinic->doctor_name)) {
            return $clinic->doctor_name;
        }
        return 'طبيب العيادة المعالج';
    }

    public function getClinicSpecialtySlug(): string
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && $clinic->specialty) {
            $slug = strtolower($clinic->specialty->slug ?? '');
            $name = $clinic->specialty->name ?? '';

            if (str_contains($slug, 'atfal') || str_contains($slug, 'pediatric') || str_contains($slug, 'children') || str_contains($name, 'أطفال') || str_contains($name, 'حديثي')) {
                return 'pediatrics';
            }
            if (str_contains($slug, 'asnan') || str_contains($slug, 'dental') || str_contains($slug, 'dentist') || str_contains($name, 'أسنان')) {
                return 'dentistry';
            }
            if (str_contains($slug, 'jild') || str_contains($slug, 'derma') || str_contains($name, 'جلد') || str_contains($name, 'تجميل')) {
                return 'dermatology';
            }
            if (str_contains($slug, 'nafs') || str_contains($slug, 'psych') || str_contains($name, 'نفس')) {
                return 'psychiatry';
            }
            if (str_contains($slug, 'qalb') || str_contains($slug, 'cardio') || str_contains($name, 'قلب')) {
                return 'cardiology';
            }
            if (str_contains($slug, 'ezam') || str_contains($slug, 'ortho') || str_contains($name, 'عظام') || str_contains($name, 'مفاصل')) {
                return 'orthopedics';
            }
            if (str_contains($slug, 'oyoun') || str_contains($slug, 'opht') || str_contains($slug, 'eye') || str_contains($name, 'عيون') || str_contains($name, 'رمد')) {
                return 'ophthalmology';
            }
            if (str_contains($slug, 'anf') || str_contains($slug, 'ent') || str_contains($name, 'أنف') || str_contains($name, 'أذن') || str_contains($name, 'حنجرة')) {
                return 'ent';
            }
            if (str_contains($slug, 'nesaa') || str_contains($slug, 'gyn') || str_contains($slug, 'obgyn') || str_contains($name, 'نساء') || str_contains($name, 'توليد')) {
                return 'gynecology';
            }
            if (str_contains($slug, 'batna') || str_contains($slug, 'intern') || str_contains($name, 'باطن')) {
                return 'internal';
            }

            return $slug ?: 'general';
        }
        return 'general';
    }

    public function getClinicSpecialtyName(): string
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && $clinic->specialty) {
            return $clinic->specialty->name ?? 'الطب العام والاستشارات';
        }
        return 'الطب العام والاستشارات';
    }

    public function isPediatricClinic(): bool
    {
        $slug = $this->getClinicSpecialtySlug();
        return in_array($slug, ['pediatrics', 'pediatric', 'children']);
    }

    public function getClinicCapabilities(): array
    {
        $clinic = $this->getActiveClinic();
        $isPediatric = $this->isPediatricClinic();
        $specialtySlug = $this->getClinicSpecialtySlug();
        $specialtyName = $this->getClinicSpecialtyName();

        $features = $this->getFeaturesToggleData();
        $featuresFlat = [];
        foreach ($features['sections'] ?? [] as $sec) {
            foreach ($sec['features'] ?? [] as $f) {
                $featuresFlat[$f['key']] = (bool)($f['enabled'] ?? true);
            }
        }

        return [
            'specialty_slug' => $specialtySlug,
            'specialty_name' => $specialtyName,
            'is_pediatric' => $isPediatric,
            'has_vaccines' => $isPediatric && ($featuresFlat['vaccines_tracker'] ?? true),
            'has_growth_tracker' => $isPediatric,
            'has_weight_dosing' => $isPediatric,
            'has_store' => (bool)($featuresFlat['clinic_store'] ?? true),
            'has_telehealth' => (bool)($featuresFlat['video_consultations'] ?? true),
            'has_chat' => (bool)($featuresFlat['medical_chat'] ?? true),
            'patient_label_singular' => match ($specialtySlug) {
                'pediatrics' => 'الطفل',
                'gynecology' => 'المريضة',
                default => 'المريض',
            },
            'patient_label_plural' => match ($specialtySlug) {
                'pediatrics' => 'الأطفال',
                'gynecology' => 'المريضات / المراجعات',
                default => 'المرضى',
            },
            'guardian_label' => match ($specialtySlug) {
                'pediatrics' => 'ولي الأمر / الأم',
                'gynecology' => 'الزوج / المرافق',
                default => 'المرافق / جهة الاتصال',
            },
            'vitals_type' => match ($specialtySlug) {
                'dentistry' => 'فحص الأسنان واللثة',
                'psychiatry' => 'الحالة النفسية والمزاج',
                'dermatology' => 'فحص نوع البشرة والآفات',
                'cardiology' => 'ضغط الدم ونبض القلب',
                'orthopedics' => 'فحص المفاصل والحركة',
                'ophthalmology' => 'فحص حدة الإبصار وقاع العين',
                'ent' => 'فحص الأذن والحنجرة والتنفس',
                'gynecology' => 'متابعة الحمل والنبض الجنيني',
                'internal' => 'ضغط الدم وسكر الدم والمؤشرات الحيوية',
                default => $isPediatric ? 'النمو والوزن والحرارة' : 'المؤشرات الحيوية والضغط',
            },
        ];
    }

    public function getActiveDoctorTitle(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && !empty($doctor->title)) {
            return $doctor->title;
        }

        $specialty = $this->getClinicSpecialtyName();
        return "طبيب استشاري • {$specialty}";
    }

    public function getActiveClinicName(): string
    {
        return $this->getActiveClinic()?->name ?? 'العيادة الطبية';
    }

    public function getActiveDoctorAvatar(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && !empty($doctor->avatar)) {
            return $doctor->avatar;
        }
        $clinic = $this->getActiveClinic();
        if ($clinic && !empty($clinic->logo_url)) {
            return $clinic->logo_url;
        }
        if ($this->isPediatricClinic()) {
            return '/images/doctors/dr_sara_portrait.png';
        }
        return '/images/default-doctor.svg';
    }

    protected function getClinicStorageKey(string $key): string
    {
        $clinicId = $this->getActiveClinic()?->id ?? 1;
        return "doctor_hub_c{$clinicId}_{$key}";
    }

    protected function getClinicState(string $key, $default = null)
    {
        return Cache::get($this->getClinicStorageKey($key), $default);
    }

    protected function setClinicState(string $key, $value, $ttl = null): void
    {
        Cache::put($this->getClinicStorageKey($key), $value, $ttl ?? now()->addDays(30));
    }

    public function logAction(string $actionType, string $description, $model = null): void
    {
        $clinic = $this->getActiveClinic();
        if ($clinic) {
            try {
                app(ActivityLogService::class)->log(
                    $clinic->id,
                    $actionType,
                    $description,
                    $model
                );
            } catch (\Throwable $e) {}
        }
    }

    public function getSettingsData(): array
    {
        $defaultSettings = [
            'live_status' => 'available',
            'instant_booking' => true,
            'emergency_sos' => true,
            'vacation_mode' => false,
            'vacation_message' => 'العيادة في إجازة مؤقتة حتى يوم السبت القادم. للحالات الطارئة يرجى التوجه لأقرب مركز طبي معتمد.',
            'slot_duration' => 20,
            'max_queue_capacity' => 16,
            'auto_confirm_booking' => true,
            'parent_reminder_hours' => 2,
            'video_calls_enabled' => true,
            'chat_consultation_enabled' => true,
            'auto_reply_enabled' => true,
            'auto_reply_text' => 'تم استلام استشارتكم الطبية، وسيقوم الطبيب المعالج بمراجعتها والرد فور انتهاء الكشف الحالي.',
            'sound_alerts' => true,
            'new_booking_notification' => true,
            'payment_notification' => true,
            'daily_summary_whatsapp' => true,
            'biometrics_enabled' => true,
            'app_lock_timeout' => '5',
        ];

        $persistent = $this->getClinicState('doctor_settings', $defaultSettings);

        $caps = $this->getClinicCapabilities();
        $result = [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'doctor_avatar' => $this->getActiveDoctorAvatar(),
            'clinic_name' => $this->getActiveClinicName(),
            'specialty_slug' => $caps['specialty_slug'],
            'specialty_name' => $caps['specialty_name'],
            'is_pediatric' => $caps['is_pediatric'],
        ];

        foreach ($defaultSettings as $key => $defaultVal) {
            $val = session("doctor_{$key}", $persistent[$key] ?? $defaultVal);
            if (is_bool($defaultVal)) {
                $val = (bool) $val;
            } elseif (is_int($defaultVal)) {
                $val = (int) $val;
            }
            $result[$key] = $val;
        }

        return $result;
    }

    public function updateSettings(array $input): void
    {
        $current = $this->getSettingsData();
        $filtered = [];

        $allowlist = [
            'live_status' => ['type' => 'string', 'allowed' => ['available', 'busy', 'break', 'offline']],
            'instant_booking' => ['type' => 'bool'],
            'emergency_sos' => ['type' => 'bool'],
            'vacation_mode' => ['type' => 'bool'],
            'vacation_message' => ['type' => 'string', 'max' => 500],
            'slot_duration' => ['type' => 'int', 'allowed' => [10, 15, 20, 30, 45, 60]],
            'max_queue_capacity' => ['type' => 'int', 'min' => 1, 'max' => 100],
            'auto_confirm_booking' => ['type' => 'bool'],
            'parent_reminder_hours' => ['type' => 'int', 'min' => 1, 'max' => 72],
            'video_calls_enabled' => ['type' => 'bool'],
            'chat_consultation_enabled' => ['type' => 'bool'],
            'auto_reply_enabled' => ['type' => 'bool'],
            'auto_reply_text' => ['type' => 'string', 'max' => 500],
            'sound_alerts' => ['type' => 'bool'],
            'new_booking_notification' => ['type' => 'bool'],
            'payment_notification' => ['type' => 'bool'],
            'daily_summary_whatsapp' => ['type' => 'bool'],
            'biometrics_enabled' => ['type' => 'bool'],
            'app_lock_timeout' => ['type' => 'string', 'allowed' => ['1', '5', '15', 'never']],
        ];

        foreach ($allowlist as $key => $rules) {
            if (array_key_exists($key, $input)) {
                $val = $input[$key];
                if ($rules['type'] === 'bool') {
                    $cleanVal = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                } elseif ($rules['type'] === 'int') {
                    $cleanVal = (int) $val;
                    if (isset($rules['allowed']) && !in_array($cleanVal, $rules['allowed'])) {
                        continue;
                    }
                    if (isset($rules['min']) && $cleanVal < $rules['min']) {
                        continue;
                    }
                    if (isset($rules['max']) && $cleanVal > $rules['max']) {
                        continue;
                    }
                } else {
                    $cleanVal = trim(strip_tags((string) $val));
                    if (isset($rules['max'])) {
                        $cleanVal = mb_substr($cleanVal, 0, $rules['max']);
                    }
                    if (isset($rules['allowed']) && !in_array($cleanVal, $rules['allowed'])) {
                        continue;
                    }
                }

                $filtered[$key] = $cleanVal;
                session(["doctor_{$key}" => $cleanVal]);
            }
        }

        $merged = array_merge($current, $filtered);
        $this->setClinicState('doctor_settings', $merged);

        $this->logAction(
            'doctor_settings_updated',
            'تحديث إعدادات وتحكم العيادة والطبيب وحفظها في التخزين المعتمد للعيادة.'
        );
    }

    public function getSpecialtyQueueData(string $specialtySlug = 'general', bool $isPediatric = false): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && class_exists(\App\Models\Appointment::class) && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            try {
                $today = \Carbon\Carbon::today()->toDateString();
                $doctor = $this->getActiveDoctor();

                $hasClinicAppts = \App\Models\Appointment::where('clinic_id', $clinic->id)->exists();

                $query = \App\Models\Appointment::where('clinic_id', $clinic->id);
                // Strict isolation: Logged-in doctor sees ONLY their own appointments.
                // Managers/Admins see clinic-wide appointments.
                if ($doctor && ($doctor->staff_type ?? '') === 'doctor') {
                    $query->where('clinic_staff_id', $doctor->id);
                }

                $appointments = $query->with(['patient', 'service'])
                    ->where(function($q) use ($today) {
                        $q->whereDate('appointment_date', $today)
                          ->orWhereNull('appointment_date');
                    })
                    ->orderBy('queue_number')
                    ->orderBy('id')
                    ->get();

                if ($appointments->isNotEmpty()) {
                    $queueList = [];
                    $waitingCount = 0;
                    $completedCount = 0;
                    $currentPatient = null;
                    $currentService = null;
                    $currentTicket = null;
                    $nextPatient = null;
                    $nextTicket = null;

                    foreach ($appointments as $index => $appt) {
                        $ticketNum = (string)($appt->queue_number ?: ($index + 1));
                        $pName = $appt->patient?->name ?? 'مريض بالعيادة';
                        $pAge = $appt->patient?->age ? $appt->patient->age . ' سنة' : ($isPediatric ? '4 سنوات' : '32 سنة');
                        $sName = $appt->service?->title ?? $appt->service?->name ?? ($isPediatric ? 'كشف أطفال استشاري' : 'كشف واستشارة طبية');
                        $phone = $appt->patient?->phone ?? '01000000000';
                        $status = $appt->queue_status ?: $appt->status ?: 'waiting';

                        $statusLabel = match($status) {
                            'inside', 'in_progress', 'serving' => 'داخل الغرفة الآن',
                            'waiting', 'confirmed' => 'بالانتظار الآن',
                            'completed', 'served' => 'تم الكشف',
                            default => 'حجز مجدول',
                        };

                        if (in_array($status, ['completed', 'served'])) {
                            $completedCount++;
                        } else {
                            $waitingCount++;
                        }

                        if (in_array($status, ['inside', 'in_progress', 'serving']) && !$currentPatient) {
                            $currentPatient = "{$pName} ({$pAge})";
                            $currentService = $sName;
                            $currentTicket = $ticketNum;
                        } elseif (in_array($status, ['waiting', 'confirmed']) && !$nextPatient && $currentPatient) {
                            $nextPatient = "{$pName} ({$pAge})";
                            $nextTicket = $ticketNum;
                        }

                        $queueList[] = [
                            'ticket' => $ticketNum,
                            'name' => $pName,
                            'age' => $pAge,
                            'service' => $sName,
                            'status' => $status,
                            'status_label' => $statusLabel,
                            'arrival_time' => $appt->start_time ? \Carbon\Carbon::parse($appt->start_time)->format('h:i A') : '05:00 م',
                            'mother_phone' => $phone,
                        ];
                    }

                    if (!$currentPatient && !empty($queueList[0])) {
                        $currentPatient = "{$queueList[0]['name']} ({$queueList[0]['age']})";
                        $currentService = $queueList[0]['service'];
                        $currentTicket = $queueList[0]['ticket'];
                        if (!empty($queueList[1])) {
                            $nextPatient = "{$queueList[1]['name']} ({$queueList[1]['age']})";
                            $nextTicket = $queueList[1]['ticket'];
                        }
                    }

                    return [
                        'current_patient' => $currentPatient ?? ($isPediatric ? 'الطفل آدم أحمد (4 سنوات)' : 'أحمد محمود سالم (32 سنة)'),
                        'current_service' => $currentService ?? ($isPediatric ? 'كشف استشاري وتحديد جرعة' : 'كشف واستشارة طبية'),
                        'current_ticket' => $currentTicket ?? '1',
                        'next_patient' => $nextPatient ?? ($isPediatric ? 'الطفلة فريدة هاني (6 أشهر)' : 'سارة إبراهيم الشناوي (28 سنة)'),
                        'next_ticket' => $nextTicket ?? '2',
                        'waiting_count' => $waitingCount,
                        'completed_count' => $completedCount,
                        'queue_patients' => $queueList,
                    ];
                } elseif ($hasClinicAppts) {
                    // When clinic has real appointments in DB, return strict clean empty queue
                    // for any doctor with 0 appointments rather than leaking other doctors' patients or mock data
                    return [
                        'current_patient' => 'لا يوجد مراجع بالغرفة حالياً',
                        'current_service' => 'العيادة جاهزة لاستقبال المرضى',
                        'current_ticket' => '-',
                        'next_patient' => 'لا يوجد مواعيد تالية بالانتظار',
                        'next_ticket' => '-',
                        'waiting_count' => 0,
                        'completed_count' => 0,
                        'queue_patients' => [],
                    ];
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error querying real appointment queue: ' . $e->getMessage());
            }
        }

        if ($isPediatric) {
            return [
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
            ];
        }

        if ($specialtySlug === 'dentistry') {
            return [
                'current_patient' => 'أحمد محمود سالم (32 سنة)',
                'current_service' => 'كشف وتشخيص تسوس وعلاج عصب',
                'current_ticket' => '12',
                'next_patient' => 'سارة إبراهيم الشناوي (28 سنة)',
                'next_ticket' => '13',
                'waiting_count' => 3,
                'completed_count' => 12,
                'queue_patients' => [
                    [
                        'ticket' => '12',
                        'name' => 'أحمد محمود سالم',
                        'age' => '32 سنة',
                        'service' => 'تنظيف وتلميع وإزالة جير وحشو ضوئي',
                        'status' => 'inside',
                        'status_label' => 'داخل العيادة الآن',
                        'arrival_time' => '05:15 م',
                        'mother_phone' => '01012345678',
                    ],
                    [
                        'ticket' => '13',
                        'name' => 'سارة إبراهيم الشناوي',
                        'age' => '28 سنة',
                        'service' => 'متابعة تقويم وتبييض ليزر',
                        'status' => 'waiting',
                        'status_label' => 'التالي بالدور (15 د)',
                        'arrival_time' => '05:30 م',
                        'mother_phone' => '01123456789',
                    ],
                    [
                        'ticket' => '14',
                        'name' => 'طارق نبيل عيسى',
                        'age' => '45 سنة',
                        'service' => 'زراعة أسنان وتركيبات زيركون',
                        'status' => 'waiting',
                        'status_label' => 'بالانتظار (25 د)',
                        'arrival_time' => '05:45 م',
                        'mother_phone' => '01234567890',
                    ],
                    [
                        'ticket' => '15',
                        'name' => 'ريهام مجدي فؤاد',
                        'age' => '22 سنة',
                        'service' => 'خلع جراحي لضرس العقل المدفون',
                        'status' => 'scheduled',
                        'status_label' => 'متوقع 06:15 م',
                        'arrival_time' => 'حجز مسبق',
                        'mother_phone' => '01512345678',
                    ],
                ],
            ];
        }

        if ($specialtySlug === 'dermatology') {
            return [
                'current_patient' => 'نورهان علي حسن (26 سنة)',
                'current_service' => 'كشف استشاري وعلاج حب الشباب',
                'current_ticket' => '12',
                'next_patient' => 'كريم فؤاد الشريف (35 سنة)',
                'next_ticket' => '13',
                'waiting_count' => 3,
                'completed_count' => 14,
                'queue_patients' => [
                    [
                        'ticket' => '12',
                        'name' => 'نورهان علي حسن',
                        'age' => '26 سنة',
                        'service' => 'جلسة ديرمابن ونضارة خلايا جذعية',
                        'status' => 'inside',
                        'status_label' => 'داخل العيادة الآن',
                        'arrival_time' => '05:15 م',
                        'mother_phone' => '01012345678',
                    ],
                    [
                        'ticket' => '13',
                        'name' => 'كريم فؤاد الشريف',
                        'age' => '35 سنة',
                        'service' => 'فحص إكزيما وتساقط شعر وراثي',
                        'status' => 'waiting',
                        'status_label' => 'التالي بالدور (10 د)',
                        'arrival_time' => '05:35 م',
                        'mother_phone' => '01123456789',
                    ],
                    [
                        'ticket' => '14',
                        'name' => 'ميادة أحمد كمال',
                        'age' => '30 سنة',
                        'service' => 'جلسة تقشير كيميائي وتصبغات',
                        'status' => 'waiting',
                        'status_label' => 'بالانتظار (20 د)',
                        'arrival_time' => '05:45 م',
                        'mother_phone' => '01234567890',
                    ],
                    [
                        'ticket' => '15',
                        'name' => 'زياد طارق عثمان',
                        'age' => '29 سنة',
                        'service' => 'فحص حساسية وصدفية',
                        'status' => 'scheduled',
                        'status_label' => 'متوقع 06:15 م',
                        'arrival_time' => 'حجز مسبق',
                        'mother_phone' => '01512345678',
                    ],
                ],
            ];
        }

        if ($specialtySlug === 'psychiatry') {
            return [
                'current_patient' => 'محمود حسن جلال (40 سنة)',
                'current_service' => 'جلسة استشارة وتقييم نفسي شامل',
                'current_ticket' => '12',
                'next_patient' => 'هدى سمير مراد (31 سنة)',
                'next_ticket' => '13',
                'waiting_count' => 3,
                'completed_count' => 8,
                'queue_patients' => [
                    [
                        'ticket' => '12',
                        'name' => 'محمود حسن جلال',
                        'age' => '40 سنة',
                        'service' => 'علاج سلوكي معرفي ونوبات قلق',
                        'status' => 'inside',
                        'status_label' => 'داخل الجلسة الآن',
                        'arrival_time' => '05:00 م',
                        'mother_phone' => '01012345678',
                    ],
                    [
                        'ticket' => '13',
                        'name' => 'هدى سمير مراد',
                        'age' => '31 سنة',
                        'service' => 'متابعة اضطرابات النوم وتوتر العمل',
                        'status' => 'waiting',
                        'status_label' => 'التالي بالدور (10 د)',
                        'arrival_time' => '05:40 م',
                        'mother_phone' => '01123456789',
                    ],
                    [
                        'ticket' => '14',
                        'name' => 'عمرو خالد الباجوري',
                        'age' => '27 سنة',
                        'service' => 'جلسة دعم نفسي وإرشاد أسري',
                        'status' => 'waiting',
                        'status_label' => 'بالانتظار (30 د)',
                        'arrival_time' => '05:50 م',
                        'mother_phone' => '01234567890',
                    ],
                    [
                        'ticket' => '15',
                        'name' => 'نهى مصطفى علوان',
                        'age' => '36 سنة',
                        'service' => 'متابعة وتعديل بروتوكول علاجي',
                        'status' => 'scheduled',
                        'status_label' => 'متوقع 06:30 م',
                        'arrival_time' => 'حجز مسبق',
                        'mother_phone' => '01512345678',
                    ],
                ],
            ];
        }

        if ($specialtySlug === 'gynecology') {
            return [
                'current_patient' => 'أمل محمود الشربيني (29 سنة)',
                'current_service' => 'متابعة حمل وسونار تفصيلي 4D وتخطيط نبض الجنين',
                'current_ticket' => '12',
                'next_patient' => 'نهلة عبد الله القاضي (33 سنة)',
                'next_ticket' => '13',
                'waiting_count' => 3,
                'completed_count' => 14,
                'queue_patients' => [
                    [
                        'ticket' => '12',
                        'name' => 'أمل محمود الشربيني',
                        'age' => '29 سنة',
                        'service' => 'سونار تفصيلي ثلاثي الأبعاد ومتابعة الشهر السابع',
                        'status' => 'inside',
                        'status_label' => 'داخل غرفة الكشف الآن',
                        'arrival_time' => '05:15 م',
                        'mother_phone' => '01012345678',
                    ],
                    [
                        'ticket' => '13',
                        'name' => 'نهلة عبد الله القاضي',
                        'age' => '33 سنة',
                        'service' => 'متابعة سكري الحمل وفحص المشيمة ونبض الجنين',
                        'status' => 'waiting',
                        'status_label' => 'التالي بالدور (10 د)',
                        'arrival_time' => '05:30 م',
                        'mother_phone' => '01123456789',
                    ],
                    [
                        'ticket' => '14',
                        'name' => 'مريم عادل حسني',
                        'age' => '25 سنة',
                        'service' => 'كشف روتيني أول شهور الحمل وتحاليل أولية',
                        'status' => 'waiting',
                        'status_label' => 'بالانتظار (20 د)',
                        'arrival_time' => '05:45 م',
                        'mother_phone' => '01234567890',
                    ],
                    [
                        'ticket' => '15',
                        'name' => 'شيماء طارق ممدوح',
                        'age' => '31 سنة',
                        'service' => 'استشارة متابعة ما بعد الولادة الطبيعية',
                        'status' => 'scheduled',
                        'status_label' => 'متوقع 06:15 م',
                        'arrival_time' => 'حجز مسبق',
                        'mother_phone' => '01512345678',
                    ],
                ],
            ];
        }

        if ($specialtySlug === 'internal') {
            return [
                'current_patient' => 'محمد سالم الديب (54 سنة)',
                'current_service' => 'كشف استشاري باطنة ومتابعة السكري والضغط واعتلال الكلى',
                'current_ticket' => '12',
                'next_patient' => 'سعاد حسني عبد الخالق (61 سنة)',
                'next_ticket' => '13',
                'waiting_count' => 3,
                'completed_count' => 16,
                'queue_patients' => [
                    [
                        'ticket' => '12',
                        'name' => 'محمد سالم الديب',
                        'age' => '54 سنة',
                        'service' => 'متابعة السكري التراكمي وتعديل جرعات الإنسولين وضغط الدم',
                        'status' => 'inside',
                        'status_label' => 'داخل العيادة الآن',
                        'arrival_time' => '05:15 م',
                        'mother_phone' => '01012345678',
                    ],
                    [
                        'ticket' => '13',
                        'name' => 'سعاد حسني عبد الخالق',
                        'age' => '61 سنة',
                        'service' => 'فحص وظائف الكبد والدهون الثلاثية وخشونة المفاصل',
                        'status' => 'waiting',
                        'status_label' => 'التالي بالدور (10 د)',
                        'arrival_time' => '05:35 م',
                        'mother_phone' => '01123456789',
                    ],
                    [
                        'ticket' => '14',
                        'name' => 'عصام مجدي عبد السلام',
                        'age' => '48 سنة',
                        'service' => 'شكوى اضطرابات القولون العصبي وجرثومة المعدة',
                        'status' => 'waiting',
                        'status_label' => 'بالانتظار (25 د)',
                        'arrival_time' => '05:50 م',
                        'mother_phone' => '01234567890',
                    ],
                    [
                        'ticket' => '15',
                        'name' => 'فاطمة محمود النجار',
                        'age' => '52 سنة',
                        'service' => 'متابعة كسل الغدة الدرقية وهرمون TSH',
                        'status' => 'scheduled',
                        'status_label' => 'متوقع 06:15 م',
                        'arrival_time' => 'حجز مسبق',
                        'mother_phone' => '01512345678',
                    ],
                ],
            ];
        }

        // Generic / Cardiology fallback
        return [
            'current_patient' => 'محمد سالم الديب (45 سنة)',
            'current_service' => 'كشف استشاري ومتابعة ضغط وسكر',
            'current_ticket' => '12',
            'next_patient' => 'مروة يوسف عبد الرحمن (34 سنة)',
            'next_ticket' => '13',
            'waiting_count' => 3,
            'completed_count' => 14,
            'queue_patients' => [
                [
                    'ticket' => '12',
                    'name' => 'محمد سالم الديب',
                    'age' => '45 سنة',
                    'service' => 'فحص دوري ومراجعة تحاليل وظائف الكلى',
                    'status' => 'inside',
                    'status_label' => 'داخل الغرفة الآن',
                    'arrival_time' => '05:15 م',
                    'mother_phone' => '01012345678',
                ],
                [
                    'ticket' => '13',
                    'name' => 'مروة يوسف عبد الرحمن',
                    'age' => '34 سنة',
                    'service' => 'استشارة فقر دم وصداع مزمن',
                    'status' => 'waiting',
                    'status_label' => 'التالي بالدور (12 د)',
                    'arrival_time' => '05:35 م',
                    'mother_phone' => '01123456789',
                ],
                [
                    'ticket' => '14',
                    'name' => 'حسام فتحي عبد العال',
                    'age' => '52 سنة',
                    'service' => 'رسم قلب ومتابعة ضغط الدم',
                    'status' => 'waiting',
                    'status_label' => 'بالانتظار (25 د)',
                    'arrival_time' => '05:40 م',
                    'mother_phone' => '01234567890',
                ],
                [
                    'ticket' => '15',
                    'name' => 'إيمان عادل خليل',
                    'age' => '38 سنة',
                    'service' => 'فحص كوليسترول وتحاليل غدة درقية',
                    'status' => 'scheduled',
                    'status_label' => 'متوقع 06:15 م',
                    'arrival_time' => 'حجز مسبق',
                    'mother_phone' => '01512345678',
                ],
            ],
        ];
    }

    public function getDashboardData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtySlug = $capabilities['specialty_slug'];
        $specialtyName = $capabilities['specialty_name'];

        $queueData = $this->getSpecialtyQueueData($specialtySlug, $isPediatric);

        $quickActions = [
            ['label' => 'روشتة ذكية جديدة', 'url' => '/mobile/doctor-admin/rx-builder', 'icon' => 'edit_document', 'color' => 'bg-clinic-primary text-white'],
            ['label' => 'نداء الدور التالي', 'url' => '/mobile/booking/queue-tracker', 'icon' => 'notifications_active', 'color' => 'bg-emerald-600 text-white'],
            ['label' => 'مكالمات الفيديو اليوم', 'url' => '/mobile/doctor-admin/video-calls', 'icon' => 'video_call', 'color' => 'bg-sky-600 text-white'],
            ['label' => 'إرسال إشعار للمرضى', 'url' => '/mobile/doctor-admin/broadcast', 'icon' => 'campaign', 'color' => 'bg-amber-600 text-white'],
            ['label' => 'مدفوعات اليوم', 'url' => '/mobile/doctor-admin/payments', 'icon' => 'payments', 'color' => 'bg-indigo-600 text-white'],
        ];

        if ($capabilities['has_vaccines']) {
            $quickActions[] = ['label' => 'مخزون التطعيمات', 'url' => '/mobile/doctor-admin/vaccines-tracker', 'icon' => 'vaccines', 'color' => 'bg-teal-700 text-white'];
        } else {
            $quickActions[] = ['label' => 'بنك الأدوية المعتمدة', 'url' => '/mobile/doctor-admin/medicines-bank', 'icon' => 'medication', 'color' => 'bg-teal-700 text-white'];
        }

        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_name' => $this->getActiveClinicName(),
            'clinic_status' => 'العيادة مفتوحة وتستقبل الكشوفات',
            'specialty_name' => $specialtyName,
            'specialty_slug' => $specialtySlug,
            'is_pediatric' => $isPediatric,
            'capabilities' => $capabilities,
            'patient_label' => $capabilities['patient_label_plural'],
            'guardian_label' => $capabilities['guardian_label'],
            'session_schedule' => '05:00 م - 10:00 م (الفرع الرئيسي)',
            'kpis' => [
                ['label' => 'كشوفات اليوم', 'value' => '18', 'unit' => 'كشف', 'icon' => 'medical_services', 'trend' => '+12%'],
                ['label' => 'إجمالي الإيراد', 'value' => '7,450', 'unit' => 'ج.م', 'icon' => 'payments', 'trend' => '+18%'],
                ['label' => 'الطابور الحالي', 'value' => '3', 'unit' => 'بالانتظار', 'icon' => 'hourglass_top', 'trend' => 'منتظم'],
                ['label' => 'طلبات المتجر', 'value' => '5', 'unit' => 'طلب جديد', 'icon' => 'shopping_bag', 'trend' => '+2'],
            ],
            'live_queue' => $queueData,
            'telehealth_summary' => [
                'today_video_calls' => 2,
                'unanswered_qa' => 2,
                'pending_refills' => 1,
            ],
            'quick_actions' => $quickActions,
        ];
    }

    public function getVideoCallsData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $docName = $this->getActiveDoctorName();

        if ($isPediatric) {
            $calls = [
                [
                    'id' => 101,
                    'patient_name' => 'الطفل عمر طارق (الأم: نيرة حسن)',
                    'patient_age' => '8 أشهر',
                    'reason' => 'متابعة صفراء وطفح جلدي خلف الأذن',
                    'time' => '06:30 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'call_url' => '/mobile/telehealth/video-call',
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
                    'call_url' => '/mobile/telehealth/video-call',
                    'duration' => '15 دقيقة',
                    'phone' => '01155443322',
                ],
            ];
        } else {
            $calls = [
                [
                    'id' => 101,
                    'patient_name' => 'أحمد مصطفى كامل',
                    'patient_age' => '36 سنة',
                    'reason' => 'استشارة متابعة وتعديل الخطة العلاجية',
                    'time' => '06:30 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'call_url' => '/mobile/telehealth/video-call',
                    'duration' => '20 دقيقة',
                    'phone' => '01099887766',
                ],
                [
                    'id' => 102,
                    'patient_name' => 'مريم إبراهيم سالم',
                    'patient_age' => '29 سنة',
                    'reason' => 'مناظرة نتائج الفحوصات والتحاليل الطبية',
                    'time' => '07:15 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'call_url' => '/mobile/telehealth/video-call',
                    'duration' => '20 دقيقة',
                    'phone' => '01155443322',
                ],
            ];
        }

        return [
            'doctor_name' => $docName,
            'is_pediatric' => $isPediatric,
            'calls' => $calls,
        ];
    }

    public function getStaffData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtySlug = $capabilities['specialty_slug'];

        if ($isPediatric) {
            $nurseRole = 'تمريض الأطفال والتطعيمات';
            $nursePermissions = ['قياس العلامات الحيوية', 'إعطاء التطعيمات', 'جلسات النيبولايزر'];
            $residentRole = 'طبيب مقيم مساعد أطفال';
            $rolesList = ['الكل', 'سكرتارية واستقبال', 'تمريض الأطفال والتطعيمات', 'أطباء مقيمين'];
        } elseif ($specialtySlug === 'dentistry') {
            $nurseRole = 'مساعد جراحة الأسنان والتعقيم';
            $nursePermissions = ['تعقيم الأدوات الجراحية', 'تحضير المواد والحشوات', 'تجهيز الأشعة'];
            $residentRole = 'طبيب أسنان مقيم مساعد';
            $rolesList = ['الكل', 'سكرتارية واستقبال', 'تمريض ومساعد جراحة', 'أطباء مقيمين'];
        } else {
            $nurseRole = 'التمريض والفرز السريري';
            $nursePermissions = ['قياس الضغط والسكر الحركي', 'سحب العينات وإجراء الفحوصات', 'فرز الحالات'];
            $residentRole = 'طبيب مقيم مساعد بالعيادة';
            $rolesList = ['الكل', 'سكرتارية واستقبال', 'التمريض والفرز السريري', 'أطباء مقيمين'];
        }

        return [
            'total_staff' => 3,
            'roles' => $rolesList,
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
                    'role' => $nurseRole,
                    'category' => 'nursing',
                    'phone' => '01233344455',
                    'shift' => '04:00 م - 10:00 م (السبت، الإثنين، الأربعاء)',
                    'status' => 'نشط الآن',
                    'is_online' => true,
                    'permissions' => $nursePermissions,
                    'avatar' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=120&auto=format&fit=crop&q=80',
                ],
                [
                    'id' => 3,
                    'name' => 'د/ هاني فوزي',
                    'role' => $residentRole,
                    'category' => 'resident',
                    'phone' => '01122233344',
                    'shift' => '05:00 م - 09:00 م (فترات مسائية)',
                    'status' => 'إجازة اليوم',
                    'is_online' => false,
                    'permissions' => ['فحص أولي', 'مراجعة تحاليل', 'صلاحيات سريرية بإشراف'],
                    'avatar' => 'https://images.unsplash.com/photo-1537368910025-700350fe46c7?w=120&auto=format&fit=crop&q=80',
                ],
            ],
        ];
    }

    public function getRxBuilderData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtySlug = $capabilities['specialty_slug'];

        if ($isPediatric) {
            return [
                'is_pediatric' => true,
                'has_weight_dosing' => true,
                'patient_name' => 'الطفل آدم أحمد محمود',
                'patient_age' => '4 سنوات',
                'patient_weight' => '16.5 كجم',
                'patient_bp' => null,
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

        // Adult / Non-pediatric
        return [
            'is_pediatric' => false,
            'has_weight_dosing' => false,
            'patient_name' => 'أحمد محمود سالم',
            'patient_age' => '32 سنة',
            'patient_weight' => '74 كجم',
            'patient_bp' => '120/80 mmHg',
            'temperature' => '37.1 °C',
            'allergies' => 'حساسية من مركبات البنسلين (Penicillin Allergy)',
            'diagnosis_suggestions' => match ($specialtySlug) {
                'dentistry' => [
                    'التهاب دواعم السن وتسوس عميق',
                    'خراج لثوي حاد والتهاب عصب الضرس',
                    'تآكل مينا الأسنان وحساسية مفرطة',
                    'التهاب اللثة النازف والجيوب اللثوية',
                ],
                'dermatology' => [
                    'حب الشباب الالتهابي الشائع (Acne Vulgaris)',
                    'إكزيما تلامسية والتهاب جلدي دهني',
                    'تساقط شعر وراثي وكربي (Telogen Effluvium)',
                    'صدفية لويحية موضعية وتصبغات جلدية',
                ],
                'psychiatry' => [
                    'اضطراب القلق العام والتوتر النفسي (GAD)',
                    'نوبات هلع واضطراب الهلع غير المحدد',
                    'أرق مزمن واضطراب دورة النوم',
                    'اكتئاب خفيف إلى معتدل وإرهاق وظيفي',
                ],
                default => [
                    'نزلة معوية حادة وإجهاد عام',
                    'ارتفاع ضغط دم أولي والمتابعة الدورية',
                    'التهاب حاد بالجهاز التنفسي العلوي',
                    'آلام عضلية هيكلية وإجهاد المفاصل',
                ],
            },
            'dosage_calculator' => [
                'base_weight' => 74,
                'formula_note' => 'بروتوكول الوصفات الطبية المعتمدة للبالغين وتكرار الجرعات اليومية',
            ],
            'popular_medicines' => [
                [
                    'id' => 1,
                    'name' => 'Panadol Extra Tablets 500mg',
                    'scientific' => 'Paracetamol + Caffeine',
                    'dose' => 'قرص واحد إلى قرصين كل 8 ساعات عند اللزوم',
                    'type' => 'أقراص مسكن وخافض حرارة',
                    'duration' => '3 - 5 أيام',
                    'instructions' => 'يؤخذ بعد الطعام مع كوب ماء وفير',
                ],
                [
                    'id' => 2,
                    'name' => 'Klacid 500mg Tablets',
                    'scientific' => 'Clarithromycin',
                    'dose' => 'قرص واحد كل 12 ساعة بعد الطعام',
                    'type' => 'مضاد حيوي واسع المجال',
                    'duration' => '7 أيام متواصلة',
                    'instructions' => 'يُرجى إكمال الكورس العلاجي بالكامل دون انقطاع',
                ],
                [
                    'id' => 3,
                    'name' => 'Cataflam 50mg Tablets',
                    'scientific' => 'Diclofenac Potassium',
                    'dose' => 'قرص واحد كل 8 ساعات بعد الوجبات',
                    'type' => 'مضاد للالتهاب ومسكن للآلام',
                    'duration' => 'عند اللزوم فقط (بحد أقصى 5 أيام)',
                    'instructions' => 'ممنوع لمرضى قرحة المعدة الحادة أو اضطرابات الكلى',
                ],
            ],
        ];
    }

    public function getBrandingData(): array
    {
        $clinic = $this->getActiveClinic();
        $default = [
            'clinic_name' => $clinic?->name ?? $this->getActiveClinicName(),
            'tagline' => $clinic?->description ?? 'رعاية تخصصية متكاملة بأحدث المعايير الطبية الدولية',
            'primary_color' => $clinic?->primary_color ?? '#0d9488',
            'branches_count' => $clinic?->branches()->count() ?: 2,
        ];

        return $this->getClinicState('branding_data', $default);
    }

    public function getClinicProfileData(?Clinic $clinic = null): array
    {
        if (! $clinic) {
            $clinic = $this->getActiveClinic();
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
        $isPediatric = $this->isPediatricClinic();

        $default = [
            'sections' => [
                [
                    'category' => 'خدمات الكشف والحجوزات',
                    'icon' => 'calendar_month',
                    'features' => [
                        ['key' => 'online_booking', 'title' => 'الحجز الإلكتروني المباشر', 'desc' => 'إتاحة اختيار المواعيد وفترات الكشف من التطبيق', 'enabled' => true],
                        ['key' => 'home_visit', 'title' => 'طلب الكشف والزيارات المنزلية', 'desc' => $isPediatric ? 'إتاحة حجز الكشف والزيارات المنزلية للأطفال' : 'إتاحة طلب الكشف والزيارة المنزلية للحالات الخاصة وكبار السن', 'enabled' => true],
                        ['key' => 'smart_queue', 'title' => 'شاشة الطابور اللحظي الذكي', 'desc' => 'إظهار ترتيب المريض التقديري وزمن الانتظار المتوقع', 'enabled' => true],
                    ],
                ],
                [
                    'category' => 'الاستشارات عن بُعد (Telehealth)',
                    'icon' => 'video_call',
                    'features' => [
                        ['key' => 'video_consultations', 'title' => 'مكالمات الفيديو الطبية', 'desc' => 'استقبال استشارات الفيديو ومناظرة الحالات أونلاين', 'enabled' => true],
                        ['key' => 'medical_chat', 'title' => 'المحادثة الطبية السريعة', 'desc' => $isPediatric ? 'تواصل أولياء الأمور للشات وإرسال صور التحاليل والأعراض' : 'محادثة فورية مع المريض وإرسال صور الفحوصات والتقارير الطبية', 'enabled' => true],
                        ['key' => 'qa_bank', 'title' => 'بنك استشارات وأسئلة العيادة', 'desc' => 'نشر الإجابات الطبية الشائعة لجميع المرضى', 'enabled' => true],
                    ],
                ],
                [
                    'category' => 'متجر العيادة والمدفوعات',
                    'icon' => 'shopping_bag',
                    'features' => [
                        ['key' => 'clinic_store', 'title' => 'متجر المستلزمات والأجهزة', 'desc' => $isPediatric ? 'عرض وبيع أجهزة النيبولايزر ومستلزمات رعاية الطفل' : 'عرض مستلزمات العناية الطبية والأجهزة المعتمدة بالعيادة', 'enabled' => true],
                        ['key' => 'electronic_payments', 'title' => 'بوابات الدفع الإلكتروني (Paymob)', 'desc' => 'قبول الدفع بالفيزا والمحافظ الإلكترونية وفوري', 'enabled' => true],
                        ['key' => 'discount_coupons', 'title' => 'كوبونات الخصم والعروض الترويجية', 'desc' => 'إتاحة تطبيق أكواد الخصم عند تأكيد الحجز', 'enabled' => true],
                    ],
                ],
            ],
        ];

        return $this->getClinicState('features_toggle', $default);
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
            $clinic = $this->getActiveClinic();
        }

        if (! $clinic) {
            return [
                'clinic' => null,
                'services' => collect(),
                'branches' => collect(),
            ];
        }

        // إذا لم توجد أي خدمات بعد، نقوم بتهيئة خدمات أساسية للعيادة وفق تخصصها
        if (\App\Models\Service::where('clinic_id', $clinic->id)->count() === 0) {
            $specialtySlug = $clinic->specialty?->slug ?? $this->getClinicSpecialtySlug();
            $initialServices = match ($specialtySlug) {
                'dentistry' => [
                    ['title' => 'كشف وتشخيص أسنان شامل', 'price' => 300.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'تنظيف وتلميع وإزالة الجير', 'price' => 450.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'حشو ضوئي تجميلي متطور', 'price' => 600.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'علاج جذور وسحب عصب بالمايكروسكوب', 'price' => 900.00, 'branch_id' => null, 'is_active' => true],
                ],
                'dermatology' => [
                    ['title' => 'كشف استشاري جلدية وتجميل', 'price' => 400.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'جلسة تقشير كيميائي ونضارة', 'price' => 550.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'فحص شامات وزوائد جلدية بالدرموسكوب', 'price' => 350.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'جلسة بلازما أو ميزوثيرابي للشعر', 'price' => 850.00, 'branch_id' => null, 'is_active' => true],
                ],
                'psychiatry' => [
                    ['title' => 'جلسة استشارة وتشخيص نفسي أولى', 'price' => 500.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'جلسة علاج سلوكي معرفي (CBT)', 'price' => 600.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'متابعة دورية وتعديل الخطة الدوائية', 'price' => 350.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'استشارة دعم نفسي عبر الفيديو', 'price' => 450.00, 'branch_id' => null, 'is_active' => true],
                ],
                'cardiology' => [
                    ['title' => 'كشف استشاري أمراض القلب والأوعية', 'price' => 450.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'رسم قلب كهربائي فوري (ECG)', 'price' => 250.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'فحص موجات صوتية على القلب (Echo)', 'price' => 800.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'متابعة ضغط الدم ومثبطات التجلط', 'price' => 300.00, 'branch_id' => null, 'is_active' => true],
                ],
                'pediatrics' => [
                    ['title' => 'كشف استشاري أطفال وحديثي الولادة', 'price' => 350.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'متابعة نمو وفحص حديثي الولادة والمبتسرين', 'price' => 300.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'جلسة استنشاق ورعاية حساسية الصدر', 'price' => 200.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'كشف وزيارة منزلية لرعاية الطفل', 'price' => 800.00, 'branch_id' => null, 'is_active' => true],
                ],
                default => [
                    ['title' => 'كشف استشاري تخصصي', 'price' => 350.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'استشارة ومتابعة دورية', 'price' => 250.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'فحص شامل ومراجعة التحاليل', 'price' => 400.00, 'branch_id' => null, 'is_active' => true],
                    ['title' => 'زيارة واستشارة عاجلة', 'price' => 600.00, 'branch_id' => null, 'is_active' => true],
                ],
            };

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
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $specialtySlug = $caps['specialty_slug'];

        if ($isPediatric) {
            $default = [
                'total_medicines' => 148,
                'is_pediatric' => true,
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
        } else {
            $categories = match($specialtySlug) {
                'dentistry' => [
                    ['id' => 'all', 'label' => 'الكل', 'count' => 85],
                    ['id' => 'analgesic', 'label' => 'مسكنات ومضادات التهاب', 'count' => 22],
                    ['id' => 'antibiotic', 'label' => 'مضادات حيوية للفم واللثة', 'count' => 26],
                    ['id' => 'antiseptic', 'label' => 'مضامض ومطهرات موضعية', 'count' => 19],
                    ['id' => 'hemostatic', 'label' => 'مرقئات ومخدر موضعي', 'count' => 18],
                ],
                'psychiatry' => [
                    ['id' => 'all', 'label' => 'الكل', 'count' => 64],
                    ['id' => 'ssri', 'label' => 'مضادات اكتئاب وقلق (SSRIs)', 'count' => 18],
                    ['id' => 'anxiolytic', 'label' => 'مهدئات ومضادات هلع', 'count' => 16],
                    ['id' => 'mood_stabilizer', 'label' => 'مثبتات المزاج', 'count' => 14],
                    ['id' => 'sleep', 'label' => 'محسنات النوم والأرق', 'count' => 16],
                ],
                default => [
                    ['id' => 'all', 'label' => 'الكل', 'count' => 120],
                    ['id' => 'cardio', 'label' => 'ضغط وقلب وأوعية', 'count' => 28],
                    ['id' => 'diabetes', 'label' => 'سكر وأيض', 'count' => 24],
                    ['id' => 'analgesic', 'label' => 'مسكنات ومضادات روماتيزم', 'count' => 26],
                    ['id' => 'gastro', 'label' => 'جهاز هضمي وقولون', 'count' => 22],
                    ['id' => 'antibiotic', 'label' => 'مضادات حيوية عامة', 'count' => 20],
                ],
            };

            $medicines = match($specialtySlug) {
                'dentistry' => [
                    [
                        'id' => 1,
                        'name' => 'Cataflam 50mg Tablets',
                        'scientific' => 'Diclofenac Potassium 50mg',
                        'category_id' => 'analgesic',
                        'category' => 'مسكن سريع ومضاد لالتهاب الأسنان',
                        'forms' => 'أقراص مغلفة 50 مجم',
                        'dosage_rule' => 'قرص واحد كل 8 ساعات بعد الأكل عند اللزوم',
                        'max_dose' => '150 مجم / 24 ساعة',
                        'icon' => 'medication',
                        'is_favorite' => true,
                    ],
                    [
                        'id' => 2,
                        'name' => 'Augmentin 1g Tablets',
                        'scientific' => 'Amoxicillin + Clavulanate 1000mg',
                        'category_id' => 'antibiotic',
                        'category' => 'مضاد حيوي واسع المجال لعدوى الفم والجذور',
                        'forms' => 'أقراص 1 جم',
                        'dosage_rule' => 'قرص واحد كل 12 ساعة لمدة 5-7 أيام بعد الأكل',
                        'max_dose' => '2000 مجم / 24 ساعة',
                        'icon' => 'healing',
                        'is_favorite' => true,
                    ],
                    [
                        'id' => 3,
                        'name' => 'Hexitidine Mouthwash 0.1%',
                        'scientific' => 'Hexetidine 0.1%',
                        'category_id' => 'antiseptic',
                        'category' => 'مضمضة مطهرة ومضادة للبكتيريا والفطريات',
                        'forms' => 'محلول غرغرة ومضمضة 200 مل',
                        'dosage_rule' => 'مضمضة 15 مل دون تخفيف لمدة دقيقة مرتين يومياً',
                        'max_dose' => '3 مرات يومياً بعد الوجبات',
                        'icon' => 'water_drop',
                        'is_favorite' => true,
                    ],
                    [
                        'id' => 4,
                        'name' => 'Gengigel Oral Gel',
                        'scientific' => 'Hyaluronic Acid 0.2%',
                        'category_id' => 'antiseptic',
                        'category' => 'جل تسريع التئام اللثة بعد الخلع والجراحة',
                        'forms' => 'أنبوب جل موضعي 20 مل',
                        'dosage_rule' => 'طبقة رقيقة على اللثة الملتهبة 3 مرات يومياً بعد الوجبات',
                        'max_dose' => 'حسب الحاجة الموضعية',
                        'icon' => 'healing',
                        'is_favorite' => false,
                    ],
                ],
                'psychiatry' => [
                    [
                        'id' => 1,
                        'name' => 'Cipralex 10mg Tablets',
                        'scientific' => 'Escitalopram 10mg',
                        'category_id' => 'ssri',
                        'category' => 'مضاد اكتئاب ومثبط استرداد السيروتونين',
                        'forms' => 'أقراص 10 مجم، 20 مجم',
                        'dosage_rule' => 'نصف قرص يومياً لمدة أسبوع ثم قرص كامل صباحاً بعد الإفطار',
                        'max_dose' => '20 مجم / 24 ساعة',
                        'icon' => 'psychology',
                        'is_favorite' => true,
                    ],
                    [
                        'id' => 2,
                        'name' => 'Buspar 10mg Tablets',
                        'scientific' => 'Buspirone HCl 10mg',
                        'category_id' => 'anxiolytic',
                        'category' => 'مضاد قلق غير إدماني ومعدل للمستقبلات',
                        'forms' => 'أقراص 10 مجم، 15 مجم',
                        'dosage_rule' => 'قرص مرتين إلى 3 مرات يومياً مع الوجبات',
                        'max_dose' => '60 مجم / 24 ساعة',
                        'icon' => 'self_improvement',
                        'is_favorite' => true,
                    ],
                ],
                default => [
                    [
                        'id' => 1,
                        'name' => 'Concor 5mg Tablets',
                        'scientific' => 'Bisoprolol Fumarate 5mg',
                        'category_id' => 'cardio',
                        'category' => 'مثبط مستقبلات بيتا لعلاج ضغط الدم والنبض',
                        'forms' => 'أقراص 2.5 مجم، 5 مجم، 10 مجم',
                        'dosage_rule' => 'قرص واحد صباحاً يومياً قبل أو بعد الإفطار',
                        'max_dose' => '10 مجم / 24 ساعة',
                        'icon' => 'cardiology',
                        'is_favorite' => true,
                    ],
                    [
                        'id' => 2,
                        'name' => 'Glucophage 1000mg XR',
                        'scientific' => 'Metformin HCl 1000mg',
                        'category_id' => 'diabetes',
                        'category' => 'منظم سكر ممتد المفعول وحساسية الإنسولين',
                        'forms' => 'أقراص ممتدة المفعول 500 مجم، 1000 مجم',
                        'dosage_rule' => 'قرص واحد مع وجبة العشاء يومياً مع شرب ماء كافٍ',
                        'max_dose' => '2000 مجم / 24 ساعة',
                        'icon' => 'medication',
                        'is_favorite' => true,
                    ],
                    [
                        'id' => 3,
                        'name' => 'Controloc 40mg Tablets',
                        'scientific' => 'Pantoprazole 40mg',
                        'category_id' => 'gastro',
                        'category' => 'مثبط مضخة البروتون لقرحة وحموضة المعدة',
                        'forms' => 'أقراص مقاومة لإفرازات المعدة 40 مجم',
                        'dosage_rule' => 'قرص واحد صباحاً قبل الإفطار بنصف ساعة يومياً',
                        'max_dose' => '80 مجم / 24 ساعة',
                        'icon' => 'healing',
                        'is_favorite' => true,
                    ],
                    [
                        'id' => 4,
                        'name' => 'Panadol Advance 500mg',
                        'scientific' => 'Paracetamol 500mg (Optizorb)',
                        'category_id' => 'analgesic',
                        'category' => 'مسكن ألم سريع وخافض حرارة آمن',
                        'forms' => 'أقراص 500 مجم',
                        'dosage_rule' => '1-2 قرص كل 6 - 8 ساعات عند اللزوم بعد الأكل',
                        'max_dose' => '4000 مجم / 24 ساعة',
                        'icon' => 'thermostat',
                        'is_favorite' => true,
                    ],
                ],
            };

            $default = [
                'total_medicines' => count($medicines),
                'is_pediatric' => false,
                'categories' => $categories,
                'medicines' => $medicines,
            ];
        }

        return $this->getClinicState('medicines_bank_data', $default);
    }

    public function getStoriesUploadData(): array
    {
        $clinic = $this->getActiveClinic();
        $branches = $clinic ? $clinic->branches()->where('status', 'active')->get() : collect();

        $activeVideos = collect();
        $recentCount = 0;

        if ($clinic && class_exists(\App\Models\Story::class) && \Illuminate\Support\Facades\Schema::hasTable('stories')) {
            $activeVideos = \App\Models\Story::where('clinic_id', $clinic->id)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->with('branch')
                ->latest('uploaded_at')
                ->get();

            $recentCount = \App\Models\Story::where('clinic_id', $clinic->id)
                ->where('uploaded_at', '>=', now()->subDays(7))
                ->count();
        }

        return [
            'clinic' => $clinic,
            'branches' => $branches,
            'active_videos' => $activeVideos,
            'recent_count' => $recentCount,
            'max_allowed' => 3,
            'published_stories' => [
                ['title' => 'نصائح وقائية وإرشادات عامة للمراجعين', 'views' => '5.8K', 'date' => '25 أغسطس 2026'],
                ['title' => 'كيفية التعامل الصحيح مع الأعراض المفاجئة في المنزل', 'views' => '11.4K', 'date' => '18 أغسطس 2026'],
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
        $isPediatric = $this->isPediatricClinic();
        $specialtySlug = $this->getClinicSpecialtySlug();

        if ($isPediatric) {
            $byService = [
                ['service' => 'كشف استشاري أطفال وحديثي الولادة', 'count' => 174, 'revenue' => '60,900 ج.م'],
                ['service' => 'فحص وتقييم حديثي الولادة والمبتسرين', 'count' => 96,  'revenue' => '38,400 ج.م'],
                ['service' => 'جلسة استنشاق ورعاية حساسية الصدر', 'count' => 85,  'revenue' => '17,000 ج.م'],
                ['service' => 'زيارة منزلية خاصة لرعاية الطفل',   'count' => 20,  'revenue' => '16,000 ج.م'],
            ];
        } elseif ($specialtySlug === 'dentistry') {
            $byService = [
                ['service' => 'كشف وتشخيص أسنان شامل', 'count' => 165, 'revenue' => '49,500 ج.م'],
                ['service' => 'تنظيف وتلميع وإزالة الجير', 'count' => 110, 'revenue' => '49,500 ج.م'],
                ['service' => 'حشو ضوئي تجميلي وعلاج عصب', 'count' => 80,  'revenue' => '48,000 ج.م'],
                ['service' => 'تركيبات وزراعة أسنان تخصصية', 'count' => 20, 'revenue' => '25,000 ج.م'],
            ];
        } else {
            $byService = [
                ['service' => 'كشف واستشارة طبية تخصصية', 'count' => 180, 'revenue' => '63,000 ج.م'],
                ['service' => 'فحص شامل ومراجعة التحاليل والفحوصات', 'count' => 95,  'revenue' => '38,000 ج.م'],
                ['service' => 'متابعة دورية للأمراض المزمنة وضغط الدم', 'count' => 80,  'revenue' => '20,000 ج.م'],
                ['service' => 'استشارة وتخطيط علاجي عن بُعد', 'count' => 20, 'revenue' => '11,300 ج.م'],
            ];
        }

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
            'by_service' => $byService,
            'by_branch' => [
                ['branch' => 'الفرع الرئيسي - مجمع الأمل',    'revenue' => '85,400 ج.م', 'pct' => 65],
                ['branch' => 'فرع المهندسين',                 'revenue' => '46,900 ج.م', 'pct' => 35],
            ],
        ];
    }

    public function getBroadcastData(): array
    {
        $isPediatric = $this->isPediatricClinic();

        $default = [
            'audience_count' => '3,420 مريض نشط',
            'recent_broadcasts' => [
                ['title' => 'تنبيه: إجازة العيادة يوم الأحد القادم', 'sent_to' => 'جميع المرضى', 'date' => '28 أغسطس 2026'],
                ['title' => $isPediatric ? 'حملة قياس منحنيات النمو ومكافحة أنيميا الأطفال' : 'إرشادات الفحص الدوري الشامل والوقاية الموسمية', 'sent_to' => $isPediatric ? 'أولياء أمور الأطفال تحت سن 5 سنوات' : 'جميع المرضى والمراجعين المسجلين', 'date' => '15 أغسطس 2026'],
            ],
        ];

        return $this->getClinicState('broadcast_history', $default);
    }

    public function getAuditLogsData(): array
    {
        $clinic = $this->getActiveClinic();
        $realLogs = [];
        if ($clinic && class_exists(\App\Models\ActivityLog::class)) {
            try {
                $logs = \App\Models\ActivityLog::where('clinic_id', $clinic->id)
                    ->latest()
                    ->take(15)
                    ->get();

                foreach ($logs as $log) {
                    $realLogs[] = [
                        'user' => $this->getActiveDoctorName(),
                        'category' => $log->action ?? 'clinical',
                        'action' => $log->description,
                        'ip' => request()->ip() ?? '192.168.1.101',
                        'time' => $log->created_at ? $log->created_at->diffForHumans() : 'الآن',
                    ];
                }
            } catch (\Throwable $e) {}
        }

        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $patientPrefix = $isPediatric ? 'للطفل' : 'للمريض';

        $defaultLogs = [
            ['user' => 'أ/ سارة محمود (الاستقبال)', 'category' => 'appointments', 'action' => "تعديل موعد حجز كشف {$patientPrefix} آدم حسام", 'ip' => '192.168.1.104', 'time' => 'اليوم 04:15 م'],
            ['user' => $this->getActiveDoctorName(), 'category' => 'rx', 'action' => "إصدار روشتة إلكترونية رقم RX-712 {$patientPrefix} يوسف قنديل", 'ip' => '192.168.1.101', 'time' => 'اليوم 03:40 م'],
            ['user' => 'أ/ سارة محمود (الاستقبال)', 'category' => 'payments', 'action' => 'تحصيل رسوم كشف استشاري (350 ج.م) نقداً', 'ip' => '192.168.1.104', 'time' => 'اليوم 03:30 م'],
            ['user' => $this->getActiveDoctorName(), 'category' => 'auth', 'action' => 'تسجيل دخول ناجح للوحة التحكم بالبصمة البيومترية', 'ip' => '192.168.1.101', 'time' => 'اليوم 02:00 م'],
            ['user' => 'النظام التلقائي (Security Shield)', 'category' => 'auth', 'action' => 'التحقق الأمني الدوري وتشفير النسخ الاحتياطية', 'ip' => '127.0.0.1', 'time' => 'اليوم 01:00 م'],
        ];

        return [
            'logs' => array_merge($realLogs, $defaultLogs),
        ];
    }

    public function getCouponsData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $clinicName = $this->getActiveClinicName();

        if ($isPediatric) {
            $default = [
                'clinic_name' => $clinicName,
                'is_pediatric' => true,
                'coupons' => [
                    ['code' => 'KIDS2026', 'discount' => 'خصم 50 ج.م على كشف الأطفال', 'used' => '94 مرة', 'status' => 'نشط', 'expires' => '31 ديسمبر 2026', 'type' => 'fixed'],
                    ['code' => 'BABY20', 'discount' => 'خصم 20% على باقة المبتسرين', 'used' => '41 مرة', 'status' => 'نشط', 'expires' => '15 نوفمبر 2026', 'type' => 'percent'],
                    ['code' => 'NEBULIZER10', 'discount' => 'خصم 10% على جلسات الاستنشاق', 'used' => '18 مرة', 'status' => 'نشط', 'expires' => '30 نوفمبر 2026', 'type' => 'percent'],
                ],
            ];
        } else {
            $default = [
                'clinic_name' => $clinicName,
                'is_pediatric' => false,
                'coupons' => [
                    ['code' => 'CARE2026', 'discount' => 'خصم 50 ج.م على الكشف والاستشارة', 'used' => '82 مرة', 'status' => 'نشط', 'expires' => '31 ديسمبر 2026', 'type' => 'fixed'],
                    ['code' => 'CHECKUP20', 'discount' => 'خصم 20% على باقة الفحص الشامل', 'used' => '45 مرة', 'status' => 'نشط', 'expires' => '15 نوفمبر 2026', 'type' => 'percent'],
                    ['code' => 'FAMILY10', 'discount' => 'خصم 10% لكشف أفراد العائلة', 'used' => '29 مرة', 'status' => 'نشط', 'expires' => '30 نوفمبر 2026', 'type' => 'percent'],
                ],
            ];
        }

        return $this->getClinicState('coupons_data', $default);
    }

    public function getPrintableRxData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtySlug = $capabilities['specialty_slug'];
        $specialtyName = $capabilities['specialty_name'];
        $clinic = $this->getActiveClinic();

        if ($isPediatric) {
            return [
                'doctor_name' => $this->getActiveDoctorName(),
                'doctor_title' => $this->getActiveDoctorTitle(),
                'doctor_subspecialty' => 'عضو الجمعية المصرية لطب الأطفال وحديثي الولادة',
                'clinic_header' => $this->getActiveClinicName(),
                'clinic_phone' => $clinic?->doctor_phone ?? '01012345678',
                'clinic_address' => 'مجمع الأمل الطبي - برج الأطباء - الدور الثالث',
                'specialty_name' => $specialtyName,
                'is_pediatric' => true,
                'rx_code' => 'RX-2026-908',
                'patient_name' => 'الطفل آدم أحمد محمود',
                'patient_age' => '4 سنوات',
                'patient_weight' => '16.5 كجم',
                'patient_bp' => null,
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

        // Adult Specialty Rx
        $meds = match($specialtySlug) {
            'dentistry' => [
                ['num' => 1, 'name' => 'Augmentin 1g Tablets', 'scientific' => 'Amoxicillin + Clavulanic Acid 1g', 'dose' => 'قرص واحد كل 12 ساعة بعد الأكل لمدة 5 أيام', 'note' => 'مضاد حيوي لعلاج التهاب اللثة والعصب.'],
                ['num' => 2, 'name' => 'Cataflam 50mg Tablets', 'scientific' => 'Diclofenac Potassium 50mg', 'dose' => 'قرص واحد كل 8 ساعات بعد الوجبات عند اللزوم', 'note' => 'مسكن للألم ومضاد للالتهاب والتورم.'],
                ['num' => 3, 'name' => 'Hexitidine Mouthwash 0.1%', 'scientific' => 'Oral Antiseptic Wash', 'dose' => 'مضمضة 15 مل مرتين يومياً لمدة دقيقة', 'note' => 'تجنب الأكل والشرب لمدة 30 دقيقة بعد المضمضة.'],
            ],
            'dermatology' => [
                ['num' => 1, 'name' => 'Doxycycline 100mg Capsules', 'scientific' => 'Doxycycline Hyclate 100mg', 'dose' => 'كبسولة واحدة يومياً بعد وجبة الغداء مع كوب ماء كبير', 'note' => 'تجنب الاستلقاء لمدة 30 دقيقة بعد تناول الكبسولة.'],
                ['num' => 2, 'name' => 'Fucidin 2% Cream', 'scientific' => 'Fusidic Acid 2%', 'dose' => 'دهان موضعي على الحبوب مرتين يومياً صباحاً ومساءً', 'note' => 'غسل اليدين جيداً قبل وبعد الاستعمال.'],
                ['num' => 3, 'name' => 'Cetaphil Moisturizing Lotion', 'scientific' => 'Daily Hydration Complex', 'dose' => 'دهان مرطب للبشرة الجافة والحساسة مرتين يومياً', 'note' => 'مناسب للبشرة المعرضة لحب الشباب.'],
            ],
            'psychiatry' => [
                ['num' => 1, 'name' => 'Cipralex 10mg Tablets', 'scientific' => 'Escitalopram 10mg', 'dose' => 'نصف قرص يومياً لمدة أسبوع ثم قرص كامل صباحاً', 'note' => 'الالتزام التام بالجرعة المحددة وعدم التوقف المفاجئ.'],
                ['num' => 2, 'name' => 'Deanxit Tablets', 'scientific' => 'Flupentixol + Melitracen', 'dose' => 'قرص واحد يومياً قبل النوم عند اللزوم', 'note' => 'للمساعدة على تقليل التوتر والقلق وتحسين جودة النوم.'],
            ],
            default => [
                ['num' => 1, 'name' => 'Panadol Advance 500mg', 'scientific' => 'Paracetamol 500mg', 'dose' => 'قرصين كل 8 ساعات عند اللزوم بعد الأكل', 'note' => 'مسكن للألم وخافض للحرارة.'],
                ['num' => 2, 'name' => 'Amoxicillin 500mg Capsules', 'scientific' => 'Amoxicillin 500mg', 'dose' => 'كبسولة واحدة كل 8 ساعات لمدة 7 أيام', 'note' => 'إكمال كورس المضاد الحيوي بالكامل.'],
            ],
        };

        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'doctor_subspecialty' => 'عضو نقابة الأطباء المصرية • استشاري ' . $specialtyName,
            'clinic_header' => $this->getActiveClinicName(),
            'clinic_phone' => $clinic?->doctor_phone ?? '01012345678',
            'clinic_address' => 'المركز الطبي التخصصي - الدور الثاني',
            'specialty_name' => $specialtyName,
            'is_pediatric' => false,
            'rx_code' => 'RX-2026-908',
            'patient_name' => 'أحمد محمود سالم',
            'patient_age' => '32 سنة',
            'patient_weight' => '74 كجم',
            'patient_bp' => '120/80 mmHg',
            'temperature' => '37.1 °C',
            'diagnosis' => match($specialtySlug) {
                'dentistry' => 'التهاب عصب الضرس السفلي الأيمن وتسوس عميق',
                'dermatology' => 'حب شباب التهابي متوسط الشدة بالوجه',
                'psychiatry' => 'قلق معتدل واضطراب نوم مرتبط بضغط العمل',
                default => 'كشف دوري واستشارة عامة',
            },
            'date' => Carbon::now()->translatedFormat('d F Y'),
            'medicines' => $meds,
            'instructions' => [
                'الالتزام بمواعيد تناول الأدوية والجرعات المقررة بدقة.',
                'الراحة التامة وتناول كميات وافرة من السوائل والماء.',
                'مراجعة العيادة للمتابعة بعد أسبوع أو عند حدوث أي أعراض غير معتادة.',
            ],
            'emergency_note' => 'في حال حدوث أي حساسية دوائية مفاجئة يرجى التوقف عن العلاج والتواصل مع العيادة فوراً.',
        ];
    }

    protected function getStoreProductsStorageKey(): string
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $slug = $isPediatric ? 'ped' : ($capabilities['specialty_slug'] ?: 'general');
        return 'store_products_data_' . $slug;
    }

    protected function getStoreOrdersStorageKey(): string
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $slug = $isPediatric ? 'ped' : ($capabilities['specialty_slug'] ?: 'general');
        return 'store_orders_data_' . $slug;
    }

    public function getStoreProductsAdminData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtySlug = $capabilities['specialty_slug'];

        if ($isPediatric) {
            $defaultProducts = [
                ['id' => 1, 'name' => 'جهاز استنشاق نيبولايزر شبكي محمول (Mesh Nebulizer)', 'category' => 'أجهزة تنفسية', 'stock' => 14, 'price' => '1,450 ج.م', 'sales' => 45, 'is_visible' => true],
                ['id' => 2, 'name' => 'نقط فيتامين د3 للأطفال Vi-Drop 2800 IU/ml', 'category' => 'فيتامينات ومكملات', 'stock' => 42, 'price' => '45 ج.م', 'sales' => 180, 'is_visible' => true],
                ['id' => 3, 'name' => 'محلول معالجة الجفاف بنكهة التفاح (ORS Sachets)', 'category' => 'رعاية هضمية', 'stock' => 60, 'price' => '35 ج.م', 'sales' => 125, 'is_visible' => true],
                ['id' => 4, 'name' => 'ترمومتر رقمي دقيق يعمل بالأشعة تحت الحمراء للجبهة', 'category' => 'أجهزة قياس الحرارة', 'stock' => 8, 'price' => '650 ج.م', 'sales' => 74, 'is_visible' => true],
            ];
        } elseif ($specialtySlug === 'dental') {
            $defaultProducts = [
                ['id' => 1, 'name' => 'فرشاة أسنان كهربائية سونيك الذكية (Sonic Pro)', 'category' => 'عناية بالفم والأسنان', 'stock' => 15, 'price' => '1,250 ج.م', 'sales' => 38, 'is_visible' => true],
                ['id' => 2, 'name' => 'جهاز خيط مائي محمول لتنظيف الأسنان والتقويم (Water Flosser)', 'category' => 'عناية بالفم والأسنان', 'stock' => 8, 'price' => '1,850 ج.م', 'sales' => 52, 'is_visible' => true],
                ['id' => 3, 'name' => 'معجون أسنان طبي مبيض ومقوي للمينا (Enamel Repair)', 'category' => 'معجون وغسول طبي', 'stock' => 45, 'price' => '160 ج.م', 'sales' => 110, 'is_visible' => true],
                ['id' => 4, 'name' => 'غسول فم كلورهيكسيدين معقم 0.12% (Chlorhexidine)', 'category' => 'معجون وغسول طبي', 'stock' => 30, 'price' => '85 ج.م', 'sales' => 95, 'is_visible' => true],
            ];
        } else {
            $defaultProducts = [
                ['id' => 1, 'name' => 'جهاز قياس ضغط الدم الرقمي الاحترافي للذراع', 'category' => 'أجهزة قياس وفحص', 'stock' => 12, 'price' => '1,450 ج.م', 'sales' => 64, 'is_visible' => true],
                ['id' => 2, 'name' => 'جهاز قياس السكر بالدم الذكي مع 50 شريط فحص', 'category' => 'أجهزة قياس وفحص', 'stock' => 25, 'price' => '650 ج.م', 'sales' => 140, 'is_visible' => true],
                ['id' => 3, 'name' => 'مكمل فيتامين د3 تركيز 50,000 وحدة أسبوعياً', 'category' => 'فيتامينات ومكملات', 'stock' => 50, 'price' => '120 ج.م', 'sales' => 85, 'is_visible' => true],
                ['id' => 4, 'name' => 'ترمومتر رقمي دقيق سريع القراءة', 'category' => 'أجهزة قياس وفحص', 'stock' => 20, 'price' => '180 ج.م', 'sales' => 70, 'is_visible' => true],
            ];
        }

        $default = [
            'products_count' => count($defaultProducts),
            'products' => $defaultProducts,
        ];

        return $this->getClinicState($this->getStoreProductsStorageKey(), $default);
    }

    public function storeProduct(array $input): array
    {
        $data = $this->getStoreProductsAdminData();
        $id = count($data['products']) + 1;
        $cleanPrice = str_replace([',', ' ', 'ج.م', 'EGP'], '', (string)$input['price']);
        $price = is_numeric($cleanPrice) ? number_format((float)$cleanPrice) . ' ج.م' : $input['price'];

        $newProduct = [
            'id' => $id,
            'name' => $input['name'],
            'category' => $input['category'] ?? 'مستلزمات عامة',
            'stock' => (int) ($input['stock'] ?? 10),
            'price' => $price,
            'sales' => 0,
            'is_visible' => true,
        ];

        array_unshift($data['products'], $newProduct);
        $data['products_count'] = count($data['products']);
        $this->setClinicState($this->getStoreProductsStorageKey(), $data);

        $this->logAction(
            'store_product_created',
            "إضافة منتج جديد لمتجر العيادة: '{$input['name']}' بسعر: '{$price}'."
        );

        return [
            'success' => true,
            'message' => "تمت إضافة المنتج ({$input['name']}) بنجاح إلى متجر العيادة 🛍️",
            'product' => $newProduct,
        ];
    }

    public function toggleProductVisibility(int|string $id): array
    {
        $data = $this->getStoreProductsAdminData();
        $found = false;
        $newName = '';
        $newStatus = true;

        foreach ($data['products'] as &$prod) {
            if ((string)($prod['id'] ?? '') === (string)$id || $prod['name'] === $id) {
                $prod['is_visible'] = !($prod['is_visible'] ?? true);
                $newStatus = $prod['is_visible'];
                $newName = $prod['name'];
                $found = true;
                break;
            }
        }

        if (!$found) {
            return [
                'success' => false,
                'message' => 'المنتج غير موجود أو تم حذفه.',
                'error_code' => 404,
            ];
        }

        $this->setClinicState($this->getStoreProductsStorageKey(), $data);
        $statusLabel = $newStatus ? 'إظهار بالمتجر' : 'إخفاء من المتجر';

        $this->logAction(
            'store_product_visibility_toggled',
            "تعديل حالة عرض المنتج '{$newName}' إلى: {$statusLabel}."
        );

        return [
            'success' => true,
            'message' => "تم تحديث حالة عرض المنتج بنجاح ({$statusLabel})",
            'is_visible' => $newStatus,
        ];
    }

    public function updateProduct(int|string $id, array $input): array
    {
        $data = $this->getStoreProductsAdminData();
        $found = false;
        $updatedProd = null;
        $cleanPrice = str_replace([',', ' ', 'ج.م', 'EGP'], '', (string)$input['price']);
        $price = is_numeric($cleanPrice) ? number_format((float)$cleanPrice) . ' ج.م' : $input['price'];

        foreach ($data['products'] as &$prod) {
            if ((string)($prod['id'] ?? '') === (string)$id || ($prod['name'] ?? '') === (string)$id) {
                $prod['price'] = $price;
                $prod['stock'] = (int) $input['stock'];
                $found = true;
                $updatedProd = $prod;
                break;
            }
        }

        if (!$found) {
            return [
                'success' => false,
                'message' => 'المنتج غير موجود أو تم حذفه.',
                'error_code' => 404,
            ];
        }

        $this->setClinicState($this->getStoreProductsStorageKey(), $data);

        $this->logAction(
            'store_product_updated',
            "تحديث سعر ومخزون المنتج '{$updatedProd['name']}' إلى سعر: {$price} ومخزون: {$input['stock']} قطعة."
        );

        return [
            'success' => true,
            'message' => "تم تحديث بيانات ومخزون المنتج ({$updatedProd['name']}) بنجاح 📦",
            'product' => $updatedProd,
        ];
    }

    public function getStoreOrdersAdminData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtySlug = $capabilities['specialty_slug'];

        if ($isPediatric) {
            $defaultOrders = [
                ['id' => 'ORD-9482', 'customer' => 'أم آدم (ندى أحمد)', 'items' => 'جهاز نيبولايزر محمول + في-دروب', 'total' => '1,495 ج.م', 'status' => 'خرج للشحن', 'status_key' => 'shipping', 'address' => 'مدينة نصر - الحي السابع'],
                ['id' => 'ORD-9480', 'customer' => 'أم مريم (سلوى كريم)', 'items' => 'محلول جفاف + ترمومتر رقمي', 'total' => '685 ج.م', 'status' => 'قيد التجهيز', 'status_key' => 'preparing', 'address' => 'التجمع الخامس - حي اللوتس'],
                ['id' => 'ORD-9475', 'customer' => 'أم فريدة (سارة عاطف)', 'items' => 'فيتامين د3 Vi-Drop + قطارة سيليكون', 'total' => '115 ج.م', 'status' => 'تم التسليم', 'status_key' => 'delivered', 'address' => 'المعادي - دجلة'],
                ['id' => 'ORD-9471', 'customer' => 'م. حسام الدين عبد الله', 'items' => 'جهاز قياس حرارة رقمي بالأشعة', 'total' => '650 ج.م', 'status' => 'تم التسليم', 'status_key' => 'delivered', 'address' => 'الشروق - الحي الثاني'],
            ];
        } elseif ($specialtySlug === 'dental') {
            $defaultOrders = [
                ['id' => 'ORD-9482', 'customer' => 'أحمد منصور فاروق', 'items' => 'خيط مائي للأسنان + غسول كلورهيكسيدين', 'total' => '1,935 ج.م', 'status' => 'خرج للشحن', 'status_key' => 'shipping', 'address' => 'مدينة نصر - الحي السابع'],
                ['id' => 'ORD-9480', 'customer' => 'منى عبد العزيز السيد', 'items' => 'فرشاة سونيك كهربائية + معجون طبي', 'total' => '1,410 ج.م', 'status' => 'قيد التجهيز', 'status_key' => 'preparing', 'address' => 'التجمع الخامس - حي اللوتس'],
                ['id' => 'ORD-9475', 'customer' => 'كريم ممدوح الشريف', 'items' => 'معجون أسنان طبي Enamel Repair (عبوتين)', 'total' => '320 ج.م', 'status' => 'تم التسليم', 'status_key' => 'delivered', 'address' => 'المعادي - دجلة'],
                ['id' => 'ORD-9471', 'customer' => 'م. حسام الدين عبد الله', 'items' => 'فرشاة أسنان سونيك احترافية', 'total' => '1,250 ج.م', 'status' => 'تم التسليم', 'status_key' => 'delivered', 'address' => 'الشروق - الحي الثاني'],
            ];
        } else {
            $defaultOrders = [
                ['id' => 'ORD-9482', 'customer' => 'عصام الدين توفيق', 'items' => 'جهاز قياس ضغط دم رقمي + شرائط سكر', 'total' => '2,100 ج.م', 'status' => 'خرج للشحن', 'status_key' => 'shipping', 'address' => 'مدينة نصر - الحي السابع'],
                ['id' => 'ORD-9480', 'customer' => 'نجلاء محمود حسني', 'items' => 'جهاز قياس السكر الذكي + فيتامين د3', 'total' => '770 ج.م', 'status' => 'قيد التجهيز', 'status_key' => 'preparing', 'address' => 'التجمع الخامس - حي اللوتس'],
                ['id' => 'ORD-9475', 'customer' => 'سعد عاطف رضوان', 'items' => 'مكمل فيتامين د3 تركيز 50,000 وحدة', 'total' => '120 ج.م', 'status' => 'تم التسليم', 'status_key' => 'delivered', 'address' => 'المعادي - دجلة'],
                ['id' => 'ORD-9471', 'customer' => 'م. حسام الدين عبد الله', 'items' => 'ترمومتر رقمي دقيق سريع القراءة', 'total' => '180 ج.م', 'status' => 'تم التسليم', 'status_key' => 'delivered', 'address' => 'الشروق - الحي الثاني'],
            ];
        }

        $default = [
            'pending_orders' => 2,
            'orders' => $defaultOrders,
        ];

        return $this->getClinicState($this->getStoreOrdersStorageKey(), $default);
    }

    public function getPatientsDirectoryData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtySlug = $capabilities['specialty_slug'];

        if ($isPediatric) {
            $defaultPatients = [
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
            ];

            $patients = $this->getClinicState('patients_list', $defaultPatients);

            return [
                'is_pediatric' => true,
                'specialty_slug' => $specialtySlug,
                'total_patients' => count($patients),
                'new_this_month' => 36,
                'vaccine_due_count' => 12,
                'chronic_followup_count' => 19,
                'patients' => $patients,
            ];
        }

        // Adult Patients for General, Dental, Dermatology, Psychiatry
        $defaultAdultPatients = [
            [
                'id' => 'PT-2026-089',
                'name' => 'أحمد محمود سالم',
                'parent_name' => 'محمود سالم (جهة الاتصال)',
                'phone' => '01012345678',
                'gender' => 'man',
                'age' => '32 سنة',
                'dob' => '1994-01-14',
                'weight' => '74 كجم',
                'height' => '178 سم',
                'head_circ' => '-',
                'blood_pressure' => '120/80',
                'blood_type' => 'O+',
                'allergies' => ['بنسلين (Penicillin Allergy)'],
                'chronic_condition' => match($specialtySlug) {
                    'dentistry' => 'تسوس عميق بالضرس السفلي الأيمن',
                    'dermatology' => 'حب شباب التهابي متكرر بالوجه',
                    'psychiatry' => 'قلق وتوتر نفسي مرتبط بضغط العمل',
                    default => 'متابعة دهون ثلاثية خفيفة',
                },
                'tag' => 'متابعة دورية',
                'tag_color' => 'amber',
                'last_visit' => 'اليوم - 24 أكتوبر 2026',
                'prescriptions_count' => 5,
                'vaccines_status' => 'غير منطبق (ملف بالغين)',
                'next_vaccine' => '-',
                'notes' => 'حالة عامة مستقرة، لا توجد موانع استخدام لمسكنات الألم الخفيفة.',
            ],
            [
                'id' => 'PT-2026-114',
                'name' => 'سارة إبراهيم الشناوي',
                'parent_name' => 'د. إبراهيم الشناوي',
                'phone' => '01198765432',
                'gender' => 'woman',
                'age' => '28 سنة',
                'dob' => '1998-04-10',
                'weight' => '62 كجم',
                'height' => '165 سم',
                'head_circ' => '-',
                'blood_pressure' => '115/75',
                'blood_type' => 'A+',
                'allergies' => ['لا يوجد'],
                'chronic_condition' => match($specialtySlug) {
                    'dentistry' => 'متابعة تقويم الأسنان وجير خفيف',
                    'dermatology' => 'جفاف بشرة وتصبغات شمسية',
                    'psychiatry' => 'أرق واضطراب نوم متقطع',
                    default => 'حساسية موسمية معتدلة',
                },
                'tag' => 'كشف جديد',
                'tag_color' => 'blue',
                'last_visit' => '12 أكتوبر 2026',
                'prescriptions_count' => 2,
                'vaccines_status' => 'غير منطبق (ملف بالغين)',
                'next_vaccine' => '-',
                'notes' => 'استجابة جيدة للعلاجات الأولية وجلسات المتابعة.',
            ],
            [
                'id' => 'PT-2026-042',
                'name' => 'طارق نبيل عيسى',
                'parent_name' => 'أحمد نبيل (المرافق)',
                'phone' => '01234567890',
                'gender' => 'man',
                'age' => '45 سنة',
                'dob' => '1981-02-18',
                'weight' => '84 كجم',
                'height' => '175 سم',
                'head_circ' => '-',
                'blood_type' => 'B+',
                'allergies' => ['سلفا (Sulfa Drugs)'],
                'chronic_condition' => match($specialtySlug) {
                    'dentistry' => 'فقدان ضرسين وخطة زراعة أسنان',
                    'dermatology' => 'صدفية لويحية خفيفة بالمرفقين',
                    'psychiatry' => 'توتر وإجهاد وظيفي مزمن',
                    default => 'ارتفاع ضغط دم مرحلة أولى',
                },
                'tag' => 'حالة خاصة',
                'tag_color' => 'rose',
                'last_visit' => '02 أكتوبر 2026',
                'prescriptions_count' => 6,
                'vaccines_status' => 'غير منطبق (ملف بالغين)',
                'next_vaccine' => '-',
                'notes' => 'الالتزام بقياس الضغط ومتابعة المواعيد المحددة.',
            ],
            [
                'id' => 'PT-2026-005',
                'name' => 'ريهام مجدي فؤاد',
                'parent_name' => 'مجدي فؤاد',
                'phone' => '01511223344',
                'gender' => 'woman',
                'age' => '22 سنة',
                'dob' => '2004-10-03',
                'weight' => '55 كجم',
                'height' => '162 سم',
                'head_circ' => '-',
                'blood_type' => 'O+',
                'allergies' => ['لا يوجد'],
                'chronic_condition' => match($specialtySlug) {
                    'dentistry' => 'ضرس عقل مطمور بحاجة لخلع جراحي',
                    'dermatology' => 'تساقط شعر كربي بعد امتحانات',
                    'psychiatry' => 'قلق امتحانات ودعم سلوكي',
                    default => 'أنيميا نقص حديد خفيفة',
                },
                'tag' => 'استشارة دورية',
                'tag_color' => 'teal',
                'last_visit' => '18 أكتوبر 2026',
                'prescriptions_count' => 3,
                'vaccines_status' => 'غير منطبق (ملف بالغين)',
                'next_vaccine' => '-',
                'notes' => 'تحسن الأعراض بعد الانتظام على الفيتامينات وإرشادات الطبيب.',
            ],
        ];

        $patients = $this->getClinicState('patients_list', $defaultAdultPatients);

        return [
            'is_pediatric' => false,
            'specialty_slug' => $specialtySlug,
            'total_patients' => count($patients),
            'new_this_month' => 28,
            'vaccine_due_count' => 0,
            'today_visits_count' => 12,
            'chronic_followup_count' => 14,
            'patients' => $patients,
        ];
    }

    public function getChatInboxData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $docName = $this->getActiveDoctorName();

        if ($isPediatric) {
            $conversations = [
                [
                    'id' => 'chat_1',
                    'patient_id' => 101,
                    'parent_name' => 'أم كريم (منى سامي)',
                    'patient_name' => 'أم كريم (منى سامي)',
                    'child_name' => 'كريم وليد (8 شهور)',
                    'avatar' => 'baby_boy',
                    'last_message' => 'يا دكتور ظهر طفح جلدي أحمر مفاجئ حول الفم بعد ربع ساعة من صفار البيض!',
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
                    'patient_id' => 102,
                    'parent_name' => 'م. حسام الدين (والد آدم)',
                    'patient_name' => 'م. حسام الدين (والد آدم)',
                    'child_name' => 'آدم حسام (4 سنوات)',
                    'avatar' => 'child_boy',
                    'last_message' => 'الحمد لله يا دكتور الحرارة نزلت لـ 37.2 بعد جرعة السيتال، ومستمرين على جلسات البخار.',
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
                    'patient_id' => 103,
                    'parent_name' => 'أم فريدة (سارة عاطف)',
                    'patient_name' => 'أم فريدة (سارة عاطف)',
                    'child_name' => 'فريدة عصام (21 يوم)',
                    'avatar' => 'baby_girl',
                    'last_message' => 'مساء الخير يا دكتور، بعت لحضرتك نتيجة تحليل صورة الدم والصفراء الكلية من معمل البرج.',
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
                    'patient_id' => 104,
                    'parent_name' => 'د. محمود شريف',
                    'patient_name' => 'د. محمود شريف',
                    'child_name' => 'ليلى محمود (6 أشهر)',
                    'avatar' => 'baby_girl',
                    'last_message' => 'تمام يا دكتور، هنحضر للعيادة بكرة الأحد الساعة 6 مساءً لتطعيم الشهر السادس بإذن الله.',
                    'time' => 'أمس 08:45 م',
                    'unread' => 0,
                    'is_urgent' => false,
                    'urgency_label' => 'تأكيد موعد',
                    'has_attachment' => false,
                    'attachment_label' => null,
                    'last_sender' => 'doctor',
                ],
            ];

            $selectedChat = [
                'id' => 'chat_1',
                'patient_id' => 101,
                'parent_name' => 'أم كريم (منى سامي)',
                'patient_name' => 'أم كريم (منى سامي)',
                'parent_phone' => '01234567890',
                'child_name' => 'كريم وليد',
                'child_age' => '8 أشهر',
                'child_weight' => '8.9 كجم',
                'known_allergy' => 'اشتباه حساسية بيض',
                'messages' => array_merge([
                    [
                        'sender' => 'parent',
                        'time' => '07:15 م',
                        'type' => 'text',
                        'text' => 'مساء الخير يا دكتور، محتاجة رأي حضرتك ضروري لو سمحت.',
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
                ], $this->getClinicState('chat_conversation_chat_1', [])),
                'quick_replies' => [
                    'أعطيه 2.5 مل زيرتك شراب (Zyrtec) بالفم الآن مع كمادات ماء بارد.',
                    'إذا لاحظتِ أي صفير بالتنفس أو انتفاخ بالجفون توجهي لطوارئ العيادة فوراً.',
                    'سأبدأ معكِ مكالمة فيديو سريعة الآن لمعاينة الطفح بالبث المباشر.',
                    'الحمد لله طالما التنفس مستقر.. تابعي معي بعد ساعتين من جرعة مضاد الهيستامين.',
                ],
            ];
        } else {
            $conversations = [
                [
                    'id' => 'chat_1',
                    'patient_id' => 101,
                    'parent_name' => 'أحمد عبد الله الشناوي',
                    'patient_name' => 'أحمد عبد الله الشناوي',
                    'child_name' => 'أحمد عبد الله (35 سنة)',
                    'avatar' => 'adult_male',
                    'last_message' => 'يا دكتور قياس الضغط بعد العلاج الجديد استقر على 120/80 mmHg والنبض 72.',
                    'time' => 'منذ 10 دقائق',
                    'unread' => 2,
                    'is_urgent' => false,
                    'urgency_label' => 'متابعة علاج',
                    'has_attachment' => false,
                    'attachment_label' => null,
                    'last_sender' => 'parent',
                ],
                [
                    'id' => 'chat_2',
                    'patient_id' => 102,
                    'parent_name' => 'سارة محمود الخولي',
                    'patient_name' => 'سارة محمود الخولي',
                    'child_name' => 'سارة الخولي (29 سنة)',
                    'avatar' => 'adult_female',
                    'last_message' => 'أرسلت لحضرتك صورة التحاليل الأخيرة لمراجعتها وتعديل الجرعة.',
                    'time' => 'منذ 35 دقيقة',
                    'unread' => 1,
                    'is_urgent' => false,
                    'urgency_label' => 'نتائج تحاليل',
                    'has_attachment' => true,
                    'attachment_label' => 'تقرير معمل (PDF)',
                    'last_sender' => 'parent',
                ],
                [
                    'id' => 'chat_3',
                    'patient_id' => 103,
                    'parent_name' => 'خالد إبراهيم متولي',
                    'patient_name' => 'خالد إبراهيم متولي',
                    'child_name' => 'خالد إبراهيم (44 سنة)',
                    'avatar' => 'adult_male',
                    'last_message' => 'هل يمكن تعديل ميعاد تناول الدواء ليكون بعد الإفطار بدلاً من المساء؟',
                    'time' => 'منذ ساعتين',
                    'unread' => 0,
                    'is_urgent' => false,
                    'urgency_label' => 'استفسار دوائي',
                    'has_attachment' => false,
                    'attachment_label' => null,
                    'last_sender' => 'parent',
                ],
            ];

            $selectedChat = [
                'id' => 'chat_1',
                'patient_id' => 101,
                'parent_name' => 'أحمد عبد الله الشناوي',
                'patient_name' => 'أحمد عبد الله الشناوي',
                'parent_phone' => '01012345678',
                'child_name' => 'أحمد عبد الله',
                'child_age' => '35 سنة',
                'child_weight' => '78 كجم',
                'known_allergy' => 'لا توجد حساسية دوائية مسجلة',
                'messages' => array_merge([
                    [
                        'sender' => 'parent',
                        'time' => '07:15 م',
                        'type' => 'text',
                        'text' => 'مساء الخير يا دكتور، أود مشاركة قياسات الضغط بعد أسبوع من بدء العلاج الجديد.',
                    ],
                    [
                        'sender' => 'doctor',
                        'time' => '07:20 م',
                        'type' => 'text',
                        'text' => 'أهلاً بك أ/ أحمد. القراءات ممتازة ومطمئنة جداً وتدل على استجابة سريرية ممتازة للجرعة.',
                    ],
                    [
                        'sender' => 'parent',
                        'time' => '07:23 م',
                        'type' => 'text',
                        'text' => 'الحمد لله يا دكتور. هل أستمر على نفس الجرعة للشهر القادم؟',
                    ],
                ], $this->getClinicState('chat_conversation_chat_1', [])),
                'quick_replies' => [
                    'استمر على نفس الجرعة الحالية مع تسجيل القراءات بانتظام.',
                    'يرجى إرسال نتائج التحاليل فور صدورها من المعمل.',
                    'لا مانع من تناول الجرعة بعد الإفطار مع كوب ماء وفير.',
                    'سأبدأ معك مكالمة صوتية سريعة لتوضيح تفاصيل الخطة العلاجية.',
                ],
            ];
        }

        return [
            'unread_total' => 3,
            'active_chats_count' => count($conversations),
            'is_pediatric' => $isPediatric,
            'conversations' => $conversations,
            'selected_chat' => $selectedChat,
        ];
    }

    public function getRefillApprovalsData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];

        if ($isPediatric) {
            $default = [
                'pending_count' => 3,
                'approved_today' => 5,
                'declined_today' => 1,
                'is_pediatric' => true,
                'requests' => [
                    [
                        'id' => 'REF-2026-031',
                        'child_name' => 'آدم حسام الدين',
                        'patient_name' => 'آدم حسام الدين',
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
                        'patient_name' => 'يوسف رامي قنديل',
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
                        'patient_name' => 'عمر طارق زيدان',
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
        } else {
            $default = [
                'pending_count' => 3,
                'approved_today' => 7,
                'declined_today' => 1,
                'is_pediatric' => false,
                'requests' => [
                    [
                        'id' => 'REF-2026-031',
                        'child_name' => 'محمود عبد الفتاح سالم',
                        'patient_name' => 'محمود عبد الفتاح سالم',
                        'parent_name' => null,
                        'phone' => '01012345678',
                        'age' => '52 سنة',
                        'weight' => '78 كجم',
                        'diagnosis' => 'ارتفاع ضغط الدم الشرياني المزمن',
                        'requested_at' => 'منذ ساعتين',
                        'medicine_name' => 'Concor 5mg Plus (كونكور بلس 5 مجم)',
                        'scientific_name' => 'Bisoprolol + Hydrochlorothiazide',
                        'original_rx_code' => 'RX-8942',
                        'original_rx_date' => '20 سبتمبر 2026 (منذ شهر)',
                        'current_dose' => 'قرص واحد صباحاً يومياً بعد الإفطار',
                        'reason' => 'علاج مزمن شهري منتظم والضغط مستقر 125/80 mmHg طوال الشهر الماضي.',
                        'status' => 'pending',
                        'safety_check' => 'آمن - فحص وظائف الكلى والأملاح حديث ومستقر والضغط منضبط.',
                    ],
                    [
                        'id' => 'REF-2026-032',
                        'child_name' => 'فاطمة إبراهيم الشناوي',
                        'patient_name' => 'فاطمة إبراهيم الشناوي',
                        'parent_name' => null,
                        'phone' => '01122334455',
                        'age' => '48 سنة',
                        'weight' => '69 كجم',
                        'diagnosis' => 'داء السكري من النوع الثاني',
                        'requested_at' => 'منذ 4 ساعات',
                        'medicine_name' => 'Glucophage XR 1000mg (جلوكوفاج ممتد المفعول)',
                        'scientific_name' => 'Metformin HCl 1000mg',
                        'original_rx_code' => 'RX-7712',
                        'original_rx_date' => '15 سبتمبر 2026 (منذ شهر)',
                        'current_dose' => 'قرص واحد مع وجبة العشاء يومياً',
                        'reason' => 'انتهاء العبوة الشهرية ومستوى السكر التراكمي منتظم (6.7%).',
                        'status' => 'pending',
                        'safety_check' => 'موصى به - التزام دوائي ممتاز ومؤشرات السكر التراكمي ضمن النطاق المستهدف.',
                    ],
                    [
                        'id' => 'REF-2026-033',
                        'child_name' => 'هشام كمال توفيق',
                        'patient_name' => 'هشام كمال توفيق',
                        'parent_name' => null,
                        'phone' => '01233445566',
                        'age' => '42 سنة',
                        'weight' => '84 كجم',
                        'diagnosis' => 'ارتجاع المريء والتهاب جدار المعدة',
                        'requested_at' => 'منذ 5 ساعات',
                        'medicine_name' => 'Nexium 40mg Tablets (نيكسيوم 40 مجم)',
                        'scientific_name' => 'Esomeprazole 40mg',
                        'original_rx_code' => 'RX-8104',
                        'original_rx_date' => '25 سبتمبر 2026 (منذ شهر)',
                        'current_dose' => 'قرص واحد صباحاً قبل الإفطار بنصف ساعة',
                        'reason' => 'المريض يطلب تجديد العلاج للشهر الثاني لتجنب عودة أعراض الحموضة.',
                        'status' => 'pending',
                        'safety_check' => 'تنبيه سريري ⚠️: ينصح بإجراء فحص جرثومة المعدة H. Pylori ومراجعة العيادة لتقليل الجرعة.',
                    ],
                ],
            ];
        }

        return $this->getClinicState('refill_requests', $default);
    }

    public function getMedicalReportsData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $doctorName = $this->getActiveDoctorName();
        $doctorTitle = $this->getActiveDoctorTitle();
        $clinicName = $this->getActiveClinicName();

        if ($isPediatric) {
            $recentReports = [
                [
                    'id' => 'REP-2026-081',
                    'type' => 'school_leave',
                    'type_label' => 'عذر غياب وإجازة مدرسية',
                    'child_name' => 'آدم حسام الدين',
                    'patient_name' => 'آدم حسام الدين',
                    'child_age' => '4 سنوات',
                    'patient_age' => '4 سنوات',
                    'diagnosis' => 'التهاب حاد بالشعب الهوائية مع ارتفاع في درجات الحرارة',
                    'leave_duration' => '3 أيام (من الأحد 25 أكتوبر إلى الثلاثاء 27 أكتوبر 2026)',
                    'destination' => 'إدارة المدرسة / الحضانة',
                    'date' => '24 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
                [
                    'id' => 'REP-2026-079',
                    'type' => 'fitness',
                    'type_label' => 'شهادة لياقة بدنية للنادي',
                    'child_name' => 'يوسف رامي قنديل',
                    'patient_name' => 'يوسف رامي قنديل',
                    'child_age' => 'سنتان ونصف',
                    'patient_age' => 'سنتان ونصف',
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
                    'patient_name' => 'فريدة أحمد عصام',
                    'child_age' => 'حديث ولادة (21 يوم)',
                    'patient_age' => 'حديث ولادة (21 يوم)',
                    'diagnosis' => 'حالة الرضيع مستقرة ولا يوجد ما يمنع السفر على متن رحلات الطيران التجاري',
                    'leave_duration' => 'رحلة ذهاب للقاهرة - دبي',
                    'destination' => 'شركة مصر للطيران',
                    'date' => '19 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
            ];
            $templates = [
                ['id' => 'school_leave', 'name' => 'عذر غياب وإجازة مرضية مدرسية', 'icon' => 'school'],
                ['id' => 'fitness', 'name' => 'شهادة لياقة بدنية للنوادي الرياضية', 'icon' => 'fitness_center'],
                ['id' => 'fit_to_fly', 'name' => 'شهادة سفر جوي للأطفال والرضع', 'icon' => 'flight_takeoff'],
                ['id' => 'general_report', 'name' => 'تقرير طبي شامل لجهة تأمينية/مستشفى', 'icon' => 'clinical_notes'],
            ];
            $patientOptions = [
                ['value' => 'آدم حسام الدين|4 سنوات|التهاب شعبي حاد وارتفاع بدرجة الحرارة', 'label' => 'الطفل آدم حسام الدين (4 سنوات)'],
                ['value' => 'ليلى محمود شريف|6 أشهر|متابعة روتينية وإدخال طعام صلب', 'label' => 'الطفلة ليلى محمود شريف (6 أشهر)'],
                ['value' => 'كريم وليد سامي|8 أشهر|حساسية جلدية وطفح تحسسي حاد', 'label' => 'الطفل كريم وليد سامي (8 أشهر)'],
                ['value' => 'يوسف رامي قنديل|سنتان ونصف|نزلة معوية حادة وتعافٍ تام', 'label' => 'الطفل يوسف رامي قنديل (سنتان ونصف)'],
            ];
            $defaultDestination = 'إدارة المدرسة / الحضانة';
            $defaultDiagnosis = 'التهاب شعبي حاد وارتفاع بدرجة الحرارة';
        } else {
            $recentReports = [
                [
                    'id' => 'REP-2026-081',
                    'type' => 'work_leave',
                    'type_label' => 'عذر غياب وإجازة مرضية للعمل',
                    'child_name' => 'أحمد محمود سالم',
                    'patient_name' => 'أحمد محمود سالم',
                    'child_age' => '34 سنة',
                    'patient_age' => '34 سنة',
                    'diagnosis' => 'نزلة شعبية حادة وإجهاد عضلي يستلزم الراحة التامة',
                    'leave_duration' => '3 أيام (من الأحد 25 أكتوبر إلى الثلاثاء 27 أكتوبر 2026)',
                    'destination' => 'إلى السادة جهة العمل المحترمة',
                    'date' => '24 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
                [
                    'id' => 'REP-2026-079',
                    'type' => 'fitness',
                    'type_label' => 'شهادة كشف طبي ولياقة وظيفية',
                    'child_name' => 'سارة إبراهيم الشناوي',
                    'patient_name' => 'سارة إبراهيم الشناوي',
                    'child_age' => '28 سنة',
                    'patient_age' => '28 سنة',
                    'diagnosis' => 'لائقة طبياً وخالية من أي أمراض مزمنة أو عوائق صحية لممارسة العمل',
                    'leave_duration' => 'صلاحية الشهادة سنة كاملة',
                    'destination' => 'إدارة الموارد البشرية والتوظيف',
                    'date' => '20 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
                [
                    'id' => 'REP-2026-075',
                    'type' => 'general_report',
                    'type_label' => 'تقرير طبي شامل لشركة التأمين',
                    'child_name' => 'طارق عبد العزيز حسن',
                    'patient_name' => 'طارق عبد العزيز حسن',
                    'child_age' => '42 سنة',
                    'patient_age' => '42 سنة',
                    'diagnosis' => 'متابعة دورية مستقرة مع استكمال بروتوكول العلاج الوقائي',
                    'leave_duration' => 'متابعة دورية كل 3 أشهر',
                    'destination' => 'شركة مصر للتأمين الصحي',
                    'date' => '19 أكتوبر 2026',
                    'status' => 'صادرة ومعتمدة',
                ],
            ];
            $templates = [
                ['id' => 'work_leave', 'name' => 'عذر غياب وإجازة مرضية للعمل', 'icon' => 'corporate_fare'],
                ['id' => 'fitness', 'name' => 'شهادة كشف طبي ولياقة بدنية ووظيفية', 'icon' => 'fitness_center'],
                ['id' => 'general_report', 'name' => 'تقرير طبي علاجي شامل لجهة العمل / التأمين', 'icon' => 'clinical_notes'],
            ];
            $patientOptions = [
                ['value' => 'أحمد محمود سالم|34 سنة|نزلة شعبية حادة وإجهاد يستلزم الراحة', 'label' => 'أحمد محمود سالم (34 سنة)'],
                ['value' => 'سارة إبراهيم الشناوي|28 سنة|فحص دوري واستشارة وقائية', 'label' => 'سارة إبراهيم الشناوي (28 سنة)'],
                ['value' => 'طارق عبد العزيز حسن|42 سنة|متابعة طبية واستقرار الحالة', 'label' => 'طارق عبد العزيز حسن (42 سنة)'],
                ['value' => 'مريم خالد السعيد|31 سنة|فحص إكلينيكي شامل', 'label' => 'مريم خالد السعيد (31 سنة)'],
            ];
            $defaultDestination = 'إلى السادة جهة العمل المحترمة';
            $defaultDiagnosis = 'نزلة شعبية حادة وإجهاد يستلزم الراحة التامة';
        }

        return [
            'doctor_name' => $doctorName,
            'doctor_title' => $doctorTitle,
            'clinic_name' => $clinicName,
            'total_issued_month' => 42,
            'is_pediatric' => $isPediatric,
            'recent_reports' => $recentReports,
            'templates' => $templates,
            'patient_options' => $patientOptions,
            'default_destination' => $defaultDestination,
            'default_diagnosis' => $defaultDiagnosis,
        ];
    }

    public function getQAManagementData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $specialtySlug = $caps['specialty_slug'];

        if ($isPediatric) {
            $default = [
                'unanswered_count' => 2,
                'published_count' => 14,
                'is_pediatric' => true,
                'categories' => ['الكل', 'تغذية ورضاعة', 'حساسية وصدر', 'تطعيمات ونمو', 'حديثو الولادة'],
                'pending_questions' => [
                    [
                        'id' => 'QA-2026-101',
                        'mother_name' => 'أم عمر (نيرة حسن)',
                        'patient_name' => 'أم عمر (نيرة حسن)',
                        'child_info' => 'عمر طارق • 8 أشهر • 8.5 كجم',
                        'patient_info' => 'عمر طارق • 8 أشهر • 8.5 كجم',
                        'category' => 'تغذية ورضاعة',
                        'time' => 'منذ ساعتين',
                        'question' => 'يا دكتورة هل ينفع أبدأ أدي ابني عسل نحل مع الزبادي عشان يقوي مناعته في الشتاء؟ ولا ده ممنوع قبل سن سنة؟',
                        'suggested_answer' => 'ممنوع تماماً يا أم عمر إعطاء عسل النحل للأطفال الرضع قبل إتمام السنة الأولى من العمر، نظراً لاحتمالية احتوائه على أبواغ بكتيريا (Botulism) التي تفرز سموماً خطيرة في أمعاء الرضيع لعدم اكتمال مناعته الهضمية. يمكنك التحلية بالتمر المهروس أو الفواكه الطبيعية.',
                    ],
                    [
                        'id' => 'QA-2026-102',
                        'mother_name' => 'أم ليان (رانيا كمال)',
                        'patient_name' => 'أم ليان (رانيا كمال)',
                        'child_info' => 'ليان محمود • 3 أشهر • 5.8 كجم',
                        'patient_info' => 'ليان محمود • 3 أشهر • 5.8 كجم',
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
        } else {
            $categories = match($specialtySlug) {
                'dentistry' => ['الكل', 'علاج الجذور والعصب', 'تقويم وزراعة', 'تبييض وتنظيف', 'جراحة الفم واللثة'],
                'psychiatry' => ['الكل', 'القلق ونوبات الهلع', 'الاكتئاب والمزاج', 'النوم والأرق', 'العلاج السلوكي'],
                default => ['الكل', 'ضغط الدم والقلب', 'السكري والأيض', 'الجهاز الهضمي', 'الفحوصات الشاملة'],
            };

            $pending = match($specialtySlug) {
                'dentistry' => [
                    [
                        'id' => 'QA-2026-101',
                        'mother_name' => 'م. أحمد الشناوي',
                        'patient_name' => 'م. أحمد الشناوي',
                        'child_info' => 'العمر: 35 سنة • حشو عصب ضرس سفلي',
                        'patient_info' => 'العمر: 35 سنة • حشو عصب ضرس سفلي',
                        'category' => 'علاج الجذور والعصب',
                        'time' => 'منذ ساعتين',
                        'question' => 'يا دكتور، هل طبيعي استمرار الألم الخفيف بعد جلسة حشو العصب بيومين، ولا أحتاج مضاد حيوي إضافي؟',
                        'suggested_answer' => 'الألم الخفيف أو الحساسية عند العض بعد حشو العصب طبيعي ومتوقع خلال 48-72 ساعة نتيجة التئام الأنسجة حول الجذر. يكتفى بالمسكن الموصوف فقط، ولا داعي للمضادات الحيوية إلا في حال وجود تورم أو حرارة.',
                    ],
                    [
                        'id' => 'QA-2026-102',
                        'mother_name' => 'سارة خالد',
                        'patient_name' => 'سارة خالد',
                        'child_info' => 'العمر: 26 سنة • استشارة تبييض',
                        'patient_info' => 'العمر: 26 سنة • استشارة تبييض',
                        'category' => 'تبييض وتنظيف',
                        'time' => 'منذ 4 ساعات',
                        'question' => 'هل جلسات تبييض الأسنان بالليزر بتضعف طبقة المينا أو بتسبب حساسية دائمة؟',
                        'suggested_answer' => 'تبييض الأسنان الإكلينيكي تحت إشراف الطبيب آمن تماماً ولا يضعف المينا، وأي حساسية مؤقتة تختفي خلال 24-48 ساعة باستخدام معجون الأسنان المخصص للحساسية.',
                    ],
                ],
                'psychiatry' => [
                    [
                        'id' => 'QA-2026-101',
                        'mother_name' => 'طارق عبد الرحمن',
                        'patient_name' => 'طارق عبد الرحمن',
                        'child_info' => 'العمر: 38 سنة • متابعة علاج القلق',
                        'patient_info' => 'العمر: 38 سنة • متابعة علاج القلق',
                        'category' => 'القلق ونوبات الهلع',
                        'time' => 'منذ ساعتين',
                        'question' => 'هل أدوية مضادات القلق بتسبب الإدمان لو استمريت عليها لأكثر من شهر؟',
                        'suggested_answer' => 'مضادات الاكتئاب والقلق الحديثة من فئة SSRIs لا تسبب الإدمان إطلاقاً، وتعمل على ضبط كيمياء الدماغ بصورة آمنة ومدروسة تحت الإشراف الطبي مع خطة إيقاف تدريجية عند استقرار الحالة.',
                    ],
                    [
                        'id' => 'QA-2026-102',
                        'mother_name' => 'نور الهدى إبراهيم',
                        'patient_name' => 'نور الهدى إبراهيم',
                        'child_info' => 'العمر: 30 سنة • استشارة الأرق',
                        'patient_info' => 'العمر: 30 سنة • استشارة الأرق',
                        'category' => 'النوم والأرق',
                        'time' => 'منذ 4 ساعات',
                        'question' => 'كيف أتعامل مع الاستيقاظ المتكرر ليلاً وصعوبة العودة للنوم دون الاعتماد على منومات؟',
                        'suggested_answer' => 'ينصح بتطبيق قواعد نظافة النوم المعرفية: مغادرة الفراش فوراً إذا لم تنم خلال 20 دقيقة، والقراءة تحت إضاءة خافتة، وتجنب الشاشات والكافيين بعد الساعة 4 مساءً.',
                    ],
                ],
                default => [
                    [
                        'id' => 'QA-2026-101',
                        'mother_name' => 'محمود عبد العزيز',
                        'patient_name' => 'محمود عبد العزيز',
                        'child_info' => 'العمر: 45 سنة • فحص دوري للضغط',
                        'patient_info' => 'العمر: 45 سنة • فحص دوري للضغط',
                        'category' => 'ضغط الدم والقلب',
                        'time' => 'منذ ساعتين',
                        'question' => 'يا دكتور بقيس الضغط صباحاً بيكون 135/85، هل أحتاج أبدأ علاج ضغط ولا تعديل أسلوب الحياة كافي؟',
                        'suggested_answer' => 'قراءة 135/85 تصنف كمرحلة ما قبل ارتفاع ضغط الدم. يوصى أولاً بتسجيل جدول قراءات لمدة أسبوعين متتاليين مع تقليل الملح وممارسة المشي اليومي قبل اتخاذ قرار بدء الدواء.',
                    ],
                    [
                        'id' => 'QA-2026-102',
                        'mother_name' => 'منى الشريف',
                        'patient_name' => 'منى الشريف',
                        'child_info' => 'العمر: 34 سنة • تحاليل فحص شامل',
                        'patient_info' => 'العمر: 34 سنة • تحاليل فحص شامل',
                        'category' => 'الفحوصات الشاملة',
                        'time' => 'منذ 4 ساعات',
                        'question' => 'هل تحليل السكر التراكمي (HbA1c) يحتاج صيام 8 ساعات قبل المعمل؟',
                        'suggested_answer' => 'تحليل السكر التراكمي لا يتطلب صياماً إطلاقاً ويمكن إجراؤه في أي وقت، لأنه يقيس متوسط نسبة السكر المرتبط بالهيموجلوبين على مدى الشهور الثلاثة السابقة.',
                    ],
                ],
            };

            $faqs = match($specialtySlug) {
                'dentistry' => [
                    [
                        'id' => 'FAQ-01',
                        'question' => 'كيف أتعامل مع نزيف اللثة أثناء تنظيف الأسنان بالفرشاة؟',
                        'answer' => 'نزيف اللثة مؤشر على التهاب ناتج عن تراكم الجير أو البلاك. يوصى بالاستمرار في تفريش الأسنان بفرشاة ناعمة والمضمضة بالماء والملح ومراجعة الطبيب لإزالة الجير.',
                        'views' => 285,
                        'likes' => 74,
                        'is_featured' => true,
                    ],
                    [
                        'id' => 'FAQ-02',
                        'question' => 'متى تكون زراعة الأسنان هي الخيار الأنسب مقارنة بالتركيبات الثابتة؟',
                        'answer' => 'تعتبر الزراعة الخيار الذهبي عند فقدان سن مفرد للحفاظ على سلامة الأسنان المجاورة من البرد، بشرط توفر كثافة عظمية كافية وعدم وجود أمراض مزمنة غير منضبطة.',
                        'views' => 412,
                        'likes' => 110,
                        'is_featured' => true,
                    ],
                ],
                'psychiatry' => [
                    [
                        'id' => 'FAQ-01',
                        'question' => 'ما هي أولى خطوات التعامل مع نوبة الهلع الحادة عند حدوثها فجأة؟',
                        'answer' => 'تذكر أولاً أن نوبة الهلع غير مميتة وستنتهي خلال 10 دقائق. ركز على التنفس البطني البطيء (4 ثوانٍ شهيق، 6 ثوانٍ زفير) وتثبيت الحواس بتقنية 5-4-3-2-1.',
                        'views' => 380,
                        'likes' => 95,
                        'is_featured' => true,
                    ],
                    [
                        'id' => 'FAQ-02',
                        'question' => 'كيف أفرّق بين الحزن الطبيعي العابر ونوبة الاكتئاب السريري؟',
                        'answer' => 'الحزن الطبيعي مرتبط بموقف ويزول تدريجياً، أما الاكتئاب فيستمر أكثر من أسبوعين متواصلين مصحوباً بفقدان الشغف والاضطراب في النوم والشهية وانخفاض الطاقة.',
                        'views' => 510,
                        'likes' => 135,
                        'is_featured' => true,
                    ],
                ],
                default => [
                    [
                        'id' => 'FAQ-01',
                        'question' => 'ما هي الفحوصات والتحاليل الدورية السنوية الموصى بها للبالغين بعد سن الثلاثين؟',
                        'answer' => 'يوصى سنوياً بفحص صورة الدم الكاملة (CBC)، وظائف الكبد والكلى، السكر الصائم والتراكمي، دهون الدم الكاملة (Lipid Profile)، وفيتامين د مع قياس ضغط الدم الدوري.',
                        'views' => 460,
                        'likes' => 125,
                        'is_featured' => true,
                    ],
                    [
                        'id' => 'FAQ-02',
                        'question' => 'كيف يمكن خفض مستوى الكوليسترول الضار في الدم بطرق طبيعية؟',
                        'answer' => 'اتباع حمية غنية بالألياف القابلة للذوبان مثل الشوفان والبقوليات، استبدال الدهون المشبعة بزيت الزيتون والمكسرات، ممارسة المشي 30 دقيقة يومياً والامتناع عن التدخين.',
                        'views' => 395,
                        'likes' => 98,
                        'is_featured' => true,
                    ],
                ],
            };

            $default = [
                'unanswered_count' => count($pending),
                'published_count' => 14,
                'is_pediatric' => false,
                'categories' => $categories,
                'pending_questions' => $pending,
                'published_faqs' => $faqs,
            ];
        }

        return $this->getClinicState('qa_data', $default);
    }

    public function getVaccinesTrackerData(): array
    {
        $default = [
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

        return $this->getClinicState('vaccines_data', $default);
    }

    public function actionRefillRequest(string $id, string $action, ?string $notes = null, ?string $dose = null): array
    {
        $data = $this->getRefillApprovalsData();
        $found = false;
        $childName = 'المريض';

        foreach ($data['requests'] as &$req) {
            if ($req['id'] === $id) {
                $found = true;
                $childName = $req['child_name'];
                if ($action === 'approve') {
                    $req['status'] = 'approved';
                    $data['approved_today']++;
                    $data['pending_count'] = max(0, $data['pending_count'] - 1);
                } elseif ($action === 'decline') {
                    $req['status'] = 'declined';
                    $data['declined_today']++;
                    $data['pending_count'] = max(0, $data['pending_count'] - 1);
                } elseif ($action === 'adjust') {
                    $req['status'] = 'approved';
                    if ($dose) {
                        $req['current_dose'] = $dose;
                    }
                    $data['approved_today']++;
                    $data['pending_count'] = max(0, $data['pending_count'] - 1);
                }
                break;
            }
        }

        if (! $found) {
            return [
                'success' => false,
                'message' => "طلب إعادة الصرف رقم {$id} غير موجود أو تم إلغاؤه مسبقاً.",
                'error_code' => 404,
            ];
        }

        $this->setClinicState('refill_requests', $data);

        $actionArabic = match ($action) {
            'approve' => 'اعتماد وتجديد صرف الدواء',
            'decline' => 'رفض التكرار التلقائي وإلزام الكشف',
            'adjust' => 'تعديل الجرعة واعتماد الصرف',
            default => 'مراجعة طلب الصرف',
        };

        $this->logAction(
            'refill_approval',
            "قام الطبيب بإجراء ({$actionArabic}) للطلب رقم {$id} للطفل {$childName}."
        );

        return [
            'success' => true,
            'message' => "تم تنفيذ إجراء ({$actionArabic}) للطلب {$id} بنجاح وتوثيقه في السجل الطبي.",
            'data' => $data,
        ];
    }

    public function recordVaccineDose(string $childName, string $vaxName): array
    {
        $data = $this->getVaccinesTrackerData();

        $data['due_patients'] = array_values(array_filter($data['due_patients'], function ($p) use ($childName) {
            return $p['child_name'] !== $childName;
        }));
        $data['due_this_week_count'] = max(0, count($data['due_patients']));

        foreach ($data['fridge_inventory'] as &$inv) {
            if (str_contains($inv['name'], $vaxName) || str_contains($vaxName, $inv['name'])) {
                $inv['stock'] = max(0, $inv['stock'] - 1);
                if ($inv['stock'] <= 3) {
                    $inv['is_low'] = true;
                }
                break;
            }
        }
        $data['total_stock_doses'] = max(0, $data['total_stock_doses'] - 1);

        $this->setClinicState('vaccines_data', $data);

        $this->logAction(
            'vaccine_administered',
            "توثيق إعطاء تطعيم '{$vaxName}' للطفل '{$childName}' وخصم جرعة من ثلاجة العيادة."
        );

        return [
            'success' => true,
            'message' => "تم توثيق إعطاء التطعيم للطفل {$childName} وخصم الجرعة بنجاح 💉",
            'data' => $data,
        ];
    }

    public function addVaccineStock(string $name, int $count): array
    {
        $data = $this->getVaccinesTrackerData();
        $found = false;

        foreach ($data['fridge_inventory'] as &$inv) {
            if (str_contains(mb_strtolower($inv['name']), mb_strtolower($name))) {
                $inv['stock'] += $count;
                if ($inv['stock'] > 3) {
                    $inv['is_low'] = false;
                }
                $found = true;
                break;
            }
        }

        if (!$found) {
            $data['fridge_inventory'][] = [
                'name' => $name,
                'type' => 'لقاح / مصل أطفال',
                'stock' => $count,
                'expiry' => now()->addYears(2)->format('Y-m'),
                'price' => 'غير محدد',
                'is_low' => false,
            ];
        }

        $data['total_stock_doses'] += $count;
        $this->setClinicState('vaccines_data', $data);

        $this->logAction(
            'vaccine_stock_added',
            "إضافة توريد جديد بعدد {$count} جرعات من '{$name}' إلى ثلاجة العيادة."
        );

        return [
            'success' => true,
            'message' => "تمت إضافة {$count} جرعات من {$name} إلى ثلاجة العيادة بنجاح 🧊",
            'data' => $data,
        ];
    }

    public function sendVaccineReminders(): array
    {
        $clinic = $this->getActiveClinic();
        $pushDispatchedCount = 0;
        $data = $this->getVaccinesTrackerData();
        $duePatients = $data['due_patients'] ?? [];
        $totalDue = count($duePatients);

        if ($clinic && class_exists(\App\Models\Patient::class) && class_exists(\App\Services\PushNotificationService::class)) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('patients')) {
                    $names = array_column($duePatients, 'child_name');
                    $matchedPatients = \App\Models\Patient::where('clinic_id', $clinic->id)
                        ->where(function ($q) use ($names) {
                            foreach ($names as $name) {
                                $q->orWhere('name', 'LIKE', "%{$name}%");
                            }
                        })
                        ->get();

                    if ($matchedPatients->isEmpty()) {
                        $matchedPatients = \App\Models\Patient::where('clinic_id', $clinic->id)->take(min(5, $totalDue))->get();
                    }

                    if ($matchedPatients->isNotEmpty()) {
                        $pushService = app(\App\Services\PushNotificationService::class);
                        foreach ($matchedPatients as $p) {
                            try {
                                $sent = $pushService->sendToUser($p, 'تذكير بموعد تطعيم طفلك 💉', 'نذكركم بموعد تطعيم طفلكم المستحق بعيادة الأطفال للحفاظ على مناعته وصحته.');
                                if ($sent) $pushDispatchedCount++;
                            } catch (\Throwable $e) {}
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Vaccine reminders push failed: ' . $e->getMessage());
            }
        }

        $this->logAction(
            'vaccine_reminders',
            "تجهيز وتوثيق تذكيرات مواعيد التطعيم لـ ({$totalDue}) من الحالات المستحقة (مع إرسال {$pushDispatchedCount} إشعار فوري للأجهزة المسجلة)."
        );

        $msg = $pushDispatchedCount > 0
            ? "تم إرسال تذكيرات Push Notification لـ ({$pushDispatchedCount}) مريض وتوثيق {$totalDue} حالة مستحقة 💉"
            : "تم تسجيل وتجهيز تذكيرات التطعيم لـ ({$totalDue}) من الحالات المستحقة هذا الأسبوع 💉";

        return [
            'success' => true,
            'message' => $msg,
            'total_due' => $totalDue,
            'push_dispatched' => $pushDispatchedCount,
            'dispatched_count' => $pushDispatchedCount,
        ];
    }

    public function sendBroadcast(string $title, string $message, string $sentTo = 'جميع المرضى'): array
    {
        $clinic = $this->getActiveClinic();
        $dispatchedCount = 0;
        $failedCount = 0;
        $totalTargeted = 0;

        // Normalize audience key and human label
        $audienceLabel = match ($sentTo) {
            'infants', 'أمهات الرضع' => 'أمهات الرضع (تحت سن 5)',
            'asthma', 'حساسية الصدر' => 'حساسية الصدر',
            'today_visits', 'كشوفات اليوم' => 'كشوفات اليوم',
            default => 'جميع المرضى',
        };

        if ($clinic && class_exists(\App\Models\Patient::class) && class_exists(\App\Services\PushNotificationService::class)) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('patients')) {
                    $query = \App\Models\Patient::where('clinic_id', $clinic->id);

                    // Real target audience filtering
                    $audienceLower = mb_strtolower($sentTo);
                    if ($sentTo === 'infants' || str_contains($audienceLower, 'رضع') || str_contains($audienceLower, 'تحت') || str_contains($audienceLower, 'سن 5') || str_contains($audienceLower, 'infant')) {
                        $fiveYearsAgoDate = now()->subYears(5)->format('Y-m-d');
                        $query->where(function ($q) use ($fiveYearsAgoDate) {
                            $q->where(function ($sub) use ($fiveYearsAgoDate) {
                                $sub->whereNotNull('birth_date')
                                    ->where('birth_date', '>', $fiveYearsAgoDate)
                                    ->where(function ($a) {
                                        $a->whereNull('age')->orWhere('age', '<', 5);
                                    });
                            })->orWhere(function ($sub) {
                                $sub->whereNull('birth_date')
                                    ->whereNotNull('age')
                                    ->where('age', '<', 5);
                            });
                        });
                    } elseif ($sentTo === 'today_visits' || str_contains($audienceLower, 'اليوم') || str_contains($audienceLower, 'today')) {
                        if (\Illuminate\Support\Facades\Schema::hasTable('appointments')) {
                            $query->whereHas('appointments', fn($q) => $q->whereDate('appointment_date', today()));
                        }
                    } elseif ($sentTo === 'asthma' || str_contains($audienceLower, 'صدر') || str_contains($audienceLower, 'asthma')) {
                        $query->where(function ($q) {
                            $q->where('notes', 'LIKE', '%حساسية%')
                              ->orWhere('notes', 'LIKE', '%ربو%')
                              ->orWhere('notes', 'LIKE', '%صدر%');
                        });
                    }

                    $patients = $query->get();
                    $totalTargeted = $patients->count();

                    if ($patients->isNotEmpty()) {
                        $pushService = app(\App\Services\PushNotificationService::class);
                        foreach ($patients as $p) {
                            try {
                                $sent = $pushService->sendToUser($p, $title, $message);
                                if ($sent) {
                                    $dispatchedCount++;
                                } else {
                                    $failedCount++;
                                }
                            } catch (\Throwable $e) {
                                $failedCount++;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Broadcast notification query error: ' . $e->getMessage());
            }
        }

        $data = $this->getBroadcastData();

        array_unshift($data['recent_broadcasts'], [
            'title' => $title,
            'sent_to' => $audienceLabel,
            'date' => 'اليوم - ' . Carbon::now()->format('H:i'),
            'dispatched_count' => $dispatchedCount,
            'failed_count' => $failedCount,
            'target_count' => $totalTargeted,
        ]);

        $this->setClinicState('broadcast_history', $data);

        $this->logAction(
            'broadcast_sent',
            "إرسال إشعار جماعي بعنوان: '{$title}' للمستهدفين: ({$audienceLabel}) - استهدف {$totalTargeted} مريض (نجح إرسال {$dispatchedCount} وفشل {$failedCount})."
        );

        $isSuccess = ($totalTargeted === 0) || ($dispatchedCount > 0) || ($failedCount === 0);

        if ($totalTargeted > 0 && $dispatchedCount === 0 && $failedCount > 0) {
            $isSuccess = false;
            $messageResult = "تعذر إرسال الإشعار لجميع الأجهزة المستهدفة ({$failedCount} جهاز). يرجى مراجعة خدمة الإشعارات.";
        } else {
            $messageResult = $totalTargeted > 0
                ? ($dispatchedCount > 0
                    ? "تم إرسال الإشعار بنجاح إلى {$dispatchedCount} جهاز من أصل {$totalTargeted} مستهدف 📢"
                    : "تم توجيه الإشعار لـ {$totalTargeted} مريض مستهدف في فئة ({$audienceLabel}) 📢")
                : "تم توثيق البث الجماعي وحفظه في أرشيف الإشعارات 📢";
        }

        return [
            'success' => $isSuccess,
            'message' => $messageResult,
            'sent' => $dispatchedCount,
            'failed' => $failedCount,
            'total' => $totalTargeted,
            'dispatched_count' => $dispatchedCount,
            'failed_count' => $failedCount,
            'targeted_count' => $totalTargeted,
            'data' => $data,
        ];
    }

    public function saveBranding(array $input): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic) {
            if (!empty($input['clinic_name'])) {
                $clinic->name = $input['clinic_name'];
            }
            if (!empty($input['tagline'])) {
                $clinic->description = $input['tagline'];
            }
            if (!empty($input['primary_color'])) {
                $clinic->primary_color = $input['primary_color'];
            }
            if (!empty($input['secondary_color'])) {
                $clinic->secondary_color = $input['secondary_color'];
            }
            $clinic->save();
        }

        $branding = [
            'clinic_name' => $input['clinic_name'] ?? $this->getActiveClinicName(),
            'tagline' => $input['tagline'] ?? 'رعاية تخصصية متكاملة بأحدث المعايير الطبية الدولية',
            'primary_color' => $input['primary_color'] ?? '#0d9488',
            'branches_count' => $clinic?->branches()->count() ?: 2,
        ];

        $this->setClinicState('branding_data', $branding);

        $this->logAction(
            'branding_updated',
            "تحديث هوية وألوان العيادة في واجهة الموبايل وتطبيق المرضى."
        );

        return [
            'success' => true,
            'message' => 'تم حفظ وتطبيق هوية وألوان العيادة بنجاح 🎨',
            'data' => $branding,
        ];
    }

    public function saveFeaturesToggle(array $input): array
    {
        $current = $this->getFeaturesToggleData();

        foreach ($current['sections'] as &$sec) {
            foreach ($sec['features'] as &$feat) {
                $key = $feat['key'];
                if (isset($input[$key])) {
                    $feat['enabled'] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
                }
            }
        }

        $this->setClinicState('features_toggle', $current);

        $this->logAction(
            'features_toggle_updated',
            "تحديث مصفوفة تفعيل وتعطيل ميزات التطبيق للمرضى."
        );

        return [
            'success' => true,
            'message' => 'تم حفظ وتحديث إعدادات ميزات التطبيق بنجاح ⚙️',
            'data' => $current,
        ];
    }

    public function storePatient(array $input): array
    {
        $data = $this->getPatientsDirectoryData();
        $newId = 'PT-2026-' . str_pad((string)(count($data['patients']) + 1), 3, '0', STR_PAD_LEFT);

        $newPatient = [
            'id' => $newId,
            'name' => $input['name'],
            'parent_name' => $input['parent_name'] ?? 'ولي أمر الطفل',
            'phone' => $input['phone'] ?? '01000000000',
            'gender' => $input['gender'] ?? 'boy',
            'age' => $input['age'] ?? 'عامان',
            'dob' => $input['dob'] ?? now()->subYears(2)->format('Y-m-d'),
            'weight' => $input['weight'] ?? '12.0 كجم',
            'height' => $input['height'] ?? '85 سم',
            'head_circ' => $input['head_circ'] ?? '46 سم',
            'blood_type' => $input['blood_type'] ?? 'O+',
            'allergies' => !empty($input['allergies']) ? (is_array($input['allergies']) ? $input['allergies'] : [$input['allergies']]) : ['لا يوجد حساسية معروفة'],
            'chronic_condition' => $input['chronic_condition'] ?? 'لا يوجد أمراض مزمنة',
            'tag' => 'ملف جديد',
            'tag_color' => 'emerald',
            'last_visit' => 'اليوم - افتتاح الملف الطبي',
            'prescriptions_count' => 0,
            'vaccines_status' => 'قيد المراجعة',
            'next_vaccine' => 'يحدد بعد الكشف',
            'notes' => $input['notes'] ?? 'تم فتح الملف وحفظه بنجاح من لوحة تحكم الطبيب.',
        ];

        array_unshift($data['patients'], $newPatient);
        $this->setClinicState('patients_list', $data['patients']);

        $clinic = $this->getActiveClinic();
        if ($clinic && class_exists(\App\Models\Patient::class)) {
            try {
                \App\Models\Patient::create([
                    'clinic_id' => $clinic->id,
                    'name' => $input['name'],
                    'phone' => $input['phone'] ?? null,
                    'gender' => $input['gender'] ?? 'male',
                    'birth_date' => $input['dob'] ?? null,
                ]);
            } catch (\Throwable $e) {}
        }

        $this->logAction(
            'patient_created',
            "فتح ملف طبي جديد للطفل: '{$input['name']}' (رقم الملف: {$newId})."
        );

        return [
            'success' => true,
            'message' => "تم فتح وحفظ ملف الطفل بنجاح: {$input['name']} (كود: {$newId})",
            'patient' => $newPatient,
        ];
    }

    public function replyQA(string|int $id, string $answer): array
    {
        $data = $this->getQAManagementData();
        $answeredQ = null;

        $data['pending_questions'] = array_values(array_filter($data['pending_questions'], function ($q) use ($id, &$answeredQ) {
            if ($q['id'] == $id) {
                $answeredQ = $q;
                return false;
            }
            return true;
        }));

        if (! $answeredQ) {
            return [
                'success' => false,
                'message' => "السؤال الطبي رقم {$id} غير موجود أو تمت الإجابة عليه مسبقاً.",
                'error_code' => 404,
            ];
        }

        $data['unanswered_count'] = count($data['pending_questions']);
        $data['published_count']++;

        array_unshift($data['published_faqs'], [
            'id' => 'FAQ-' . time(),
            'question' => $answeredQ['question'],
            'answer' => $answer,
            'views' => 1,
            'likes' => 0,
            'is_featured' => true,
        ]);

        $this->setClinicState('qa_data', $data);

        $this->logAction(
            'qa_replied',
            "إرسال رد طبي معتمد على السؤال رقم {$id} ونشره في بنك الأسئلة الشائعة."
        );

        return [
            'success' => true,
            'message' => 'تم إرسال الرد الطبي المعتمد ونشره في بنك الأسئلة بنجاح 💬',
            'data' => $data,
        ];
    }

    public function storeQA(array $input): array
    {
        $data = $this->getQAManagementData();

        array_unshift($data['published_faqs'], [
            'id' => 'FAQ-' . time(),
            'question' => $input['question'],
            'answer' => $input['answer'],
            'views' => 0,
            'likes' => 0,
            'is_featured' => true,
        ]);

        $data['published_count']++;
        $this->setClinicState('qa_data', $data);

        $this->logAction(
            'qa_created',
            "إضافة سؤال وإجابة جديدة لبنك المعرفة الطبي: '{$input['question']}'."
        );

        return [
            'success' => true,
            'message' => 'تمت إضافة السؤال الطبي ونشره بنجاح في بنك المعرفة 📚',
            'data' => $data,
        ];
    }

    public function sendChatMessage(array $input): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $patientId = !empty($input['patient_id']) ? (int) $input['patient_id'] : null;
        $chatId = $input['chat_id'] ?? 'chat_1';
        $messageText = $input['message'];
        $dbSaved = false;

        if ($clinic && class_exists(\Modules\Chat\Services\ChatService::class)) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('chat_conversations') && \Illuminate\Support\Facades\Schema::hasTable('chat_messages')) {
                    if (!$patientId && class_exists(\App\Models\Patient::class) && \Illuminate\Support\Facades\Schema::hasTable('patients')) {
                        $patientId = \App\Models\Patient::where('clinic_id', $clinic->id)->value('id');
                    }

                    if ($patientId) {
                        $chatService = app(\Modules\Chat\Services\ChatService::class);
                        $conversation = $chatService->getOrCreateConversation($patientId, $clinic->id);

                        $sender = $doctor;
                        if (!$sender && class_exists(\App\Models\ClinicStaff::class) && \Illuminate\Support\Facades\Schema::hasTable('clinic_staff')) {
                            $sender = $clinic->staff()->where('clinic_id', $clinic->id)->first()
                                ?? \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
                        }

                        if ($sender) {
                            $res = $chatService->sendMessage($conversation, $sender, [
                                'message' => $messageText,
                                'type' => 'text',
                            ]);
                            $dbSaved = !empty($res['success']);
                        } else {
                            // Direct creation with valid enum 'staff'
                            \App\Models\ChatMessage::create([
                                'chat_conversation_id' => $conversation->id,
                                'sender_type' => 'staff',
                                'sender_id' => 1,
                                'type' => 'text',
                                'message' => $messageText,
                                'is_read' => false,
                            ]);
                            $dbSaved = true;
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Doctor chat DB dispatch failed: ' . $e->getMessage());
            }
        }

        $chatStateKey = 'chat_conversation_' . $chatId;
        $history = $this->getClinicState($chatStateKey, []);
        $history[] = [
            'sender' => 'doctor',
            'time' => now()->format('h:i A'),
            'type' => 'text',
            'text' => $messageText,
            'created_at' => now()->toIso8601String(),
            'db_saved' => $dbSaved,
        ];
        $this->setClinicState($chatStateKey, $history);

        $this->logAction(
            'chat_message_sent',
            "إرسال رسالة طبية فورية من الطبيب للأم عبر الشات: '" . mb_substr($messageText, 0, 50) . "'."
        );

        return [
            'success' => true,
            'message' => 'تم إرسال الرد الطبي وتوثيقه بنجاح 💬',
            'db_saved' => $dbSaved,
        ];
    }

    public function updateOrderStatus(string $orderId, string $status): array
    {
        $data = $this->getStoreOrdersAdminData();
        $found = false;

        foreach ($data['orders'] as &$ord) {
            if ($ord['id'] === $orderId) {
                $ord['status_key'] = $status;
                $ord['status'] = match ($status) {
                    'delivered' => 'تم التسليم',
                    'shipping' => 'خرج للشحن',
                    'cancelled' => 'ملغي',
                    default => 'قيد التجهيز',
                };
                $found = true;
                break;
            }
        }

        if (! $found) {
            return [
                'success' => false,
                'message' => "طلب المتجر رقم {$orderId} غير موجود أو تم حذفه مسبقاً.",
                'error_code' => 404,
            ];
        }

        $this->setClinicState($this->getStoreOrdersStorageKey(), $data);

        $this->logAction(
            'store_order_updated',
            "تحديث حالة شحنة المتجر رقم {$orderId} إلى '{$status}'."
        );

        return [
            'success' => true,
            'message' => "تم تحديث حالة الشحنة {$orderId} بنجاح 📦",
            'data' => $data,
        ];
    }

    public function storeStory(array $input, ?\Illuminate\Http\UploadedFile $videoFile = null): array
    {
        $clinic = $this->getActiveClinic();

        if (!$videoFile || !$videoFile->isValid()) {
            return [
                'success' => false,
                'error_code' => 422,
                'message' => 'ملف الفيديو مطلوب ويجب أن يكون بتنسيق صالح (mp4, mov, webm).',
            ];
        }

        $branchId = !empty($input['branch_id']) ? (int) $input['branch_id'] : null;
        if ($branchId && $clinic) {
            if (class_exists(\App\Models\Branch::class) && \Illuminate\Support\Facades\Schema::hasTable('branches')) {
                $branchExists = \App\Models\Branch::where('clinic_id', $clinic->id)->where('id', $branchId)->exists();
                if (!$branchExists) {
                    return [
                        'success' => false,
                        'error_code' => 422,
                        'message' => 'الفرع المحدد غير تابع لهذه العيادة.',
                    ];
                }
            }
        }

        $durationSeconds = isset($input['duration']) && (int)$input['duration'] > 0
            ? min(60, (int)$input['duration'])
            : 45;

        try {
            $videoPath = $videoFile->store('stories', 'public');
            if (!$videoPath) {
                throw new \Exception('فشل تخزين ملف الفيديو.');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Story video upload error: ' . $e->getMessage());
            return [
                'success' => false,
                'error_code' => 500,
                'message' => 'تعذر رفع وحفظ ملف الفيديو على الخادم، يرجى المحاولة لاحقاً.',
            ];
        }

        if ($clinic && class_exists(\App\Models\Story::class) && \Illuminate\Support\Facades\Schema::hasTable('stories')) {
            try {
                \App\Models\Story::create([
                    'clinic_id' => $clinic->id,
                    'branch_id' => $branchId,
                    'title' => $input['title'],
                    'video_path' => $videoPath,
                    'duration_seconds' => $durationSeconds,
                    'views_count' => 0,
                    'likes_count' => 0,
                    'uploaded_at' => now(),
                    'expires_at' => now()->addHours(24),
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Story DB record creation error: ' . $e->getMessage());
                \Illuminate\Support\Facades\Storage::disk('public')->delete($videoPath);
                return [
                    'success' => false,
                    'error_code' => 500,
                    'message' => 'تعذر تسجيل بيانات القصة في قاعدة البيانات، يرجى المحاولة ثانية.',
                ];
            }
        }

        $this->logAction(
            'story_uploaded',
            "نشر قصة ومحتوى توعوي جديد للعيادة: '{$input['title']}'."
        );

        return [
            'success' => true,
            'message' => 'تم رفع ونشر القصة التوعوية بنجاح ومشاركتها مع أولياء الأمور 🎬',
            'video_path' => $videoPath,
        ];
    }

    public function deleteStory(int $id): array
    {
        $clinic = $this->getActiveClinic();
        if (!$clinic) {
            return [
                'success' => false,
                'error_code' => 403,
                'message' => 'غير مصرح لك بإجراء هذه العملية.',
            ];
        }

        if (!class_exists(\App\Models\Story::class) || !\Illuminate\Support\Facades\Schema::hasTable('stories')) {
            return [
                'success' => false,
                'error_code' => 404,
                'message' => 'جدول القصص غير متوفر.',
            ];
        }

        $story = \App\Models\Story::where('clinic_id', $clinic->id)->where('id', $id)->first();
        if (!$story) {
            return [
                'success' => false,
                'error_code' => 404,
                'message' => 'القصة المحددة غير موجودة أو تابعة لعيادة أخرى.',
            ];
        }

        $storyTitle = $story->title ?? 'قصة العيادة';
        $videoPath = $story->video_path;

        try {
            if ($videoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($videoPath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($videoPath);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error deleting story file: ' . $e->getMessage());
        }

        $story->delete();

        $this->logAction(
            'story_deleted',
            "حذف القصة التوعوية '{$storyTitle}' نهائياً من العيادة."
        );

        return [
            'success' => true,
            'message' => 'تم حذف القصة التوعوية بنجاح من العرض 🗑️',
        ];
    }

    public function storeMedicine(array $input): array
    {
        $data = $this->getMedicinesBankData();

        $newMed = [
            'id' => count($data['medicines']) + 1,
            'category_id' => $input['category'] ?? 'antipyretic',
            'category' => match ($input['category'] ?? 'antipyretic') {
                'antibiotic' => 'مضادات حيوية',
                'respiratory' => 'صدر وحساسية',
                'gastro' => 'جهاز هضمي وجفاف',
                'vitamins' => 'فيتامينات ورضع',
                default => 'خافض ومسكن',
            },
            'name' => $input['name'],
            'scientific' => $input['scientific_name'] ?? $input['name'],
            'dosage_rule' => $input['default_dose'] ?? 'حسب الوزن وإرشاد الطبيب',
            'forms' => $input['form'] ?? 'شراب فموي (Oral Syrup)',
            'max_dose' => $input['max_dose'] ?? 'حسب الوزن والبروتوكول',
            'icon' => 'medication',
            'is_favorite' => false,
        ];

        array_unshift($data['medicines'], $newMed);
        $data['total_medicines']++;
        $this->setClinicState('medicines_bank_data', $data);

        $this->logAction(
            'medicine_added',
            "إضافة دواء جديد لبنك الأدوية بالعيادة: '{$input['name']}'."
        );

        return [
            'success' => true,
            'message' => "تمت إضافة دواء ({$input['name']}) بنجاح إلى بنك أدوية العيادة 💊",
            'medicine' => $newMed,
        ];
    }

    public function storeCoupon(array $input): array
    {
        $data = $this->getCouponsData();

        $newCoupon = [
            'code' => strtoupper($input['code']),
            'discount' => $input['discount'],
            'used' => '0 مرة',
            'status' => 'نشط',
            'expires' => $input['expires'] ?? '31 ديسمبر 2026',
            'type' => $input['type'] ?? 'fixed',
        ];

        array_unshift($data['coupons'], $newCoupon);
        $this->setClinicState('coupons_data', $data);

        $this->logAction(
            'coupon_created',
            "إنشاء كود خصم ترويجي جديد: '{$input['code']}' بقيمة: '{$input['discount']}'."
        );

        return [
            'success' => true,
            'message' => "تم إنشاء وتفعيل كود الخصم الجديد بنجاح ({$input['code']}) 🎟️",
            'coupon' => $newCoupon,
        ];
    }
}
