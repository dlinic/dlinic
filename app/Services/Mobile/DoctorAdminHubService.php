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
            // 0. Explicit X-Clinic-ID header takes highest precedence
            $headerClinicId = request()->header('X-Clinic-ID') ?? request()->header('x-clinic-id');
            if ($headerClinicId) {
                $clinic = Clinic::find($headerClinicId);
                if ($clinic) {
                    session(['active_clinic_id' => $clinic->id]);

                    return $clinic;
                }
            }

            $authUser = request()->user() ?? (auth()->guard('staff')->check() ? auth()->guard('staff')->user() : null);
            if ($authUser && isset($authUser->clinic_id) && $authUser->clinic) {
                return $authUser->clinic;
            }

            // 1. Check if a specialty query parameter is explicitly requested (e.g. ?specialty=dentistry or ?specialty=general)
            $specialtyParam = request()->query('specialty');
            if ($specialtyParam) {
                $clinic = Clinic::whereHas('specialty', function ($q) use ($specialtyParam) {
                    $q->where('slug', 'LIKE', "%{$specialtyParam}%")
                        ->orWhere('name', 'LIKE', "%{$specialtyParam}%");
                })->first();

                if (! $clinic && $specialtyParam === 'general') {
                    $clinic = Clinic::whereNull('specialty_id')->first();
                }

                if ($clinic) {
                    session(['active_clinic_id' => $clinic->id]);
                    session()->forget('active_doctor_id');

                    return $clinic;
                }
            }

            // 2. Check active clinic from session, query, input, header, or cookie
            $clinicId = session('active_clinic_id')
                ?? request()->input('clinic_id')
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
                $clinic = Clinic::whereHas('staff', fn ($q) => $q->where('staff_type', 'doctor'))->first();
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
            if (! $clinic) {
                return null;
            }

            $authUser = request()->user() ?? (auth()->guard('staff')->check() ? auth()->guard('staff')->user() : null);
            if ($authUser && isset($authUser->staff_type) && $authUser->staff_type === 'doctor' && $authUser->clinic_id === $clinic->id) {
                return $authUser;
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

    /**
     * جلب العضو المصرح له بالشات (طبيب العيادة أو موظف يحمل صلاحية manage_chat)
     */
    public function getActiveChatStaff(): ?\App\Models\ClinicStaff
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return null;
        }

        try {
            $authUser = request()->user() ?? (auth()->guard('staff')->check() ? auth()->guard('staff')->user() : null);
            if ($authUser instanceof \App\Models\ClinicStaff || $authUser instanceof \Modules\Clinic\Models\ClinicStaff) {
                if ((int) $authUser->clinic_id === (int) $clinic->id) {
                    if ($authUser->staff_type === 'doctor' || $authUser->hasPermission('manage_chat')) {
                        return $authUser;
                    }
                }
            }

            $staffId = session('active_staff_id') ?? session('active_doctor_id') ?? request()->query('staff_id') ?? request()->query('doctor_id');
            if ($staffId) {
                $staff = $clinic->staff()->where('id', $staffId)->first();
                if ($staff && ($staff->staff_type === 'doctor' || $staff->hasPermission('manage_chat'))) {
                    return $staff;
                }
            }

            return $this->getActiveDoctor();
        } catch (\Throwable $e) {
            return $this->getActiveDoctor();
        }
    }

    public function getActiveDoctorName(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && ! empty($doctor->name)) {
            return $doctor->name;
        }
        $clinic = $this->getActiveClinic();
        if ($clinic && ! empty($clinic->doctor_name)) {
            return $clinic->doctor_name;
        }

        return 'طبيب العيادة المعالج';
    }

    public function getActiveDoctorSpecialty(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && ! empty($doctor->specialty)) {
            return $doctor->specialty;
        }

        return $this->getClinicSpecialtyName();
    }

    public function getActiveDoctorExperienceYears(): int
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && isset($doctor->experience_years)) {
            return (int) $doctor->experience_years;
        }

        return 16;
    }

    public function getActiveClinicBranchesCount(): int
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return 2;
        }
        $count = $clinic->branches()->where('status', 'active')->count();
        if ($count === 0) {
            $count = $clinic->branches()->count();
        }
        if ($count === 0) {
            $doctor = $this->getActiveDoctor();
            if ($doctor) {
                $count = $doctor->branches()->count();
            }
        }

        return $count ?: 2;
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
                $featuresFlat[$f['key']] = (bool) ($f['enabled'] ?? true);
            }
        }

        return [
            'specialty_slug' => $specialtySlug,
            'specialty_name' => $specialtyName,
            'is_pediatric' => $isPediatric,
            'has_vaccines' => $isPediatric && ($featuresFlat['vaccines_tracker'] ?? true),
            'has_growth_tracker' => $isPediatric,
            'has_weight_dosing' => $isPediatric,
            'has_store' => (bool) ($featuresFlat['clinic_store'] ?? true),
            'has_telehealth' => (bool) ($featuresFlat['video_consultations'] ?? true),
            'has_chat' => (bool) ($featuresFlat['medical_chat'] ?? true),
            'patient_label_singular' => match ($specialtySlug) {
                'pediatrics' => 'الطفل',
                'gynecology' => 'المريضة',
                default => 'المريض',
            },
            'patient_label_plural' => match ($specialtySlug) {
                'pediatrics' => 'أطفال',
                'gynecology' => 'مريضات',
                default => 'مرضى',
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
        if ($doctor && ! empty($doctor->title)) {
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
        if ($doctor && ! empty($doctor->avatar)) {
            return $doctor->avatar;
        }
        $clinic = $this->getActiveClinic();
        if ($clinic && ! empty($clinic->logo_url)) {
            return $clinic->logo_url;
        }
        if ($this->isPediatricClinic()) {
            return '/images/doctors/dr_sara_portrait.png';
        }

        return '/images/default-doctor.svg';
    }

    public function getClinicStorageKey(string $key): string
    {
        $clinicId = $this->getActiveClinic()?->id ?? 1;

        return "doctor_hub_c{$clinicId}_{$key}";
    }

    public function getClinicState(string $key, $default = null)
    {
        return Cache::get($this->getClinicStorageKey($key), $default);
    }

    public function setClinicState(string $key, $value, $ttl = null): void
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
            } catch (\Throwable $e) {
            }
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

        $clinic = $this->getActiveClinic();
        $appointmentSettings = [
            'is_time_slot_enabled' => true,
            'booking_window_days' => 30,
            'requires_approval' => false,
            'payment_timeout_hours' => 10,
            'followup_window_days' => 14,
            'followup_fee' => 150.00,
            'deposit_type' => \Modules\Appointment\Enums\DepositType::NONE,
            'deposit_amount' => 0.00,
            'cancellation_refund_days' => 0,
            'cancellation_refund_hours' => 0,
        ];

        if ($clinic && class_exists(\App\Models\ClinicAppointmentSetting::class)) {
            try {
                $aptSetting = \App\Models\ClinicAppointmentSetting::firstOrCreate(
                    ['clinic_id' => $clinic->id],
                    $appointmentSettings
                );
                if ($aptSetting) {
                    $appointmentSettings = [
                        'is_time_slot_enabled' => (bool) $aptSetting->is_time_slot_enabled,
                        'booking_window_days' => (int) $aptSetting->booking_window_days,
                        'requires_approval' => (bool) $aptSetting->requires_approval,
                        'payment_timeout_hours' => (int) $aptSetting->payment_timeout_hours,
                        'followup_window_days' => (int) $aptSetting->followup_window_days,
                        'followup_fee' => (float) $aptSetting->followup_fee,
                        'deposit_type' => $aptSetting->deposit_type instanceof \Modules\Appointment\Enums\DepositType ? $aptSetting->deposit_type : \Modules\Appointment\Enums\DepositType::tryFromOrDefault(is_string($aptSetting->deposit_type) ? $aptSetting->deposit_type : null),
                        'deposit_amount' => (float) ($aptSetting->deposit_amount ?? 0.00),
                        'cancellation_refund_days' => (int) ($aptSetting->cancellation_refund_days ?? 0),
                        'cancellation_refund_hours' => (int) ($aptSetting->cancellation_refund_hours ?? 0),
                    ];
                    $defaultSettings['auto_confirm_booking'] = ! (bool) $aptSetting->requires_approval;
                }
            } catch (\Throwable $e) {
            }
        }

        $videoSettings = [
            'is_enabled' => true,
            'booking_mode' => 'require_approval',
            'consultation_fee' => 300.00,
            'duration_minutes' => 30,
            'payment_window_hours' => 3,
        ];

        if ($clinic && class_exists(\App\Models\ClinicVideoSetting::class)) {
            try {
                $vidSetting = \App\Models\ClinicVideoSetting::firstOrCreate(
                    ['clinic_id' => $clinic->id],
                    $videoSettings
                );
                if ($vidSetting) {
                    $videoSettings = [
                        'is_enabled' => (bool) $vidSetting->is_enabled,
                        'booking_mode' => (string) $vidSetting->booking_mode,
                        'consultation_fee' => (float) $vidSetting->consultation_fee,
                        'duration_minutes' => (int) $vidSetting->duration_minutes,
                        'payment_window_hours' => (int) $vidSetting->payment_window_hours,
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        $persistent = $this->getClinicState('doctor_settings', $defaultSettings);

        $caps = $this->getClinicCapabilities();
        $clinic = $this->getActiveClinic();
        $specialty = $this->getActiveDoctorSpecialty();
        $branchesCount = $this->getActiveClinicBranchesCount();
        $experienceYears = $this->getActiveDoctorExperienceYears();
        $doctor = $this->getActiveDoctor();

        $apiToken = session('doctor_admin_api_token');
        if (! $apiToken && $doctor && method_exists($doctor, 'createToken')) {
            try {
                $clinicId = $clinic?->id ?? $doctor->clinic_id;
                $token = $doctor->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
                session(['doctor_admin_api_token' => $apiToken]);
            } catch (\Throwable $e) {
            }
        }

        $result = [
            'clinic_id' => $clinic?->id,
            'doctor_name' => $this->getActiveDoctorName(),
            'name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'doctor_avatar' => $this->getActiveDoctorAvatar(),
            'clinic_name' => $this->getActiveClinicName(),
            'specialty' => $specialty,
            'specialty_slug' => $caps['specialty_slug'],
            'specialty_name' => $specialty,
            'branches_count' => (int) $branchesCount,
            'experience_years' => (int) $experienceYears,
            'is_pediatric' => $caps['is_pediatric'],
            'api_token' => $apiToken,
            'appointment_settings' => $appointmentSettings,
            'video_settings' => $videoSettings,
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
                    if (isset($rules['allowed']) && ! in_array($cleanVal, $rules['allowed'])) {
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
                    if (isset($rules['allowed']) && ! in_array($cleanVal, $rules['allowed'])) {
                        continue;
                    }
                }

                $filtered[$key] = $cleanVal;
                session(["doctor_{$key}" => $cleanVal]);
            }
        }

        $merged = array_merge($current, $filtered);
        $this->setClinicState('doctor_settings', $merged);

        $clinic = $this->getActiveClinic();
        if ($clinic && class_exists(\App\Models\ClinicAppointmentSetting::class)) {
            try {
                $aptSetting = \App\Models\ClinicAppointmentSetting::firstOrCreate(['clinic_id' => $clinic->id]);
                $aptKeys = [
                    'is_time_slot_enabled' => 'bool',
                    'booking_window_days' => 'int',
                    'requires_approval' => 'bool',
                    'payment_timeout_hours' => 'int',
                    'followup_window_days' => 'int',
                    'followup_fee' => 'float',
                    'deposit_type' => 'string',
                    'deposit_amount' => 'float',
                    'cancellation_refund_days' => 'int',
                    'cancellation_refund_hours' => 'int',
                ];
                $aptUpdates = [];
                foreach ($aptKeys as $key => $type) {
                    if (array_key_exists($key, $input)) {
                        $v = $input[$key];
                        $aptUpdates[$key] = match ($type) {
                            'bool' => filter_var($v, FILTER_VALIDATE_BOOLEAN),
                            'int' => (int) $v,
                            'float' => (float) $v,
                            'string' => $key === 'deposit_type' ? \Modules\Appointment\Enums\DepositType::tryFromOrDefault((string) $v) : (string) $v,
                            default => (string) $v,
                        };
                    }
                }
                if (array_key_exists('auto_confirm_booking', $filtered) && ! array_key_exists('requires_approval', $input)) {
                    $aptUpdates['requires_approval'] = ! (bool) $filtered['auto_confirm_booking'];
                }
                if (! empty($aptUpdates)) {
                    $aptSetting->update($aptUpdates);
                }
            } catch (\Throwable $e) {
            }
        }

        if ($clinic && class_exists(\App\Models\ClinicVideoSetting::class)) {
            try {
                $vidSetting = \App\Models\ClinicVideoSetting::firstOrCreate(['clinic_id' => $clinic->id]);
                $vidUpdates = [];
                if (array_key_exists('video_is_enabled', $input)) {
                    $vidUpdates['is_enabled'] = filter_var($input['video_is_enabled'], FILTER_VALIDATE_BOOLEAN);
                } elseif (array_key_exists('is_enabled', $input)) {
                    $vidUpdates['is_enabled'] = filter_var($input['is_enabled'], FILTER_VALIDATE_BOOLEAN);
                }
                if (array_key_exists('video_booking_mode', $input) && in_array($input['video_booking_mode'], ['require_approval', 'auto_confirm'])) {
                    $vidUpdates['booking_mode'] = (string) $input['video_booking_mode'];
                } elseif (array_key_exists('booking_mode', $input) && in_array($input['booking_mode'], ['require_approval', 'auto_confirm'])) {
                    $vidUpdates['booking_mode'] = (string) $input['booking_mode'];
                }
                if (array_key_exists('video_consultation_fee', $input)) {
                    $vidUpdates['consultation_fee'] = (float) $input['video_consultation_fee'];
                } elseif (array_key_exists('consultation_fee', $input)) {
                    $vidUpdates['consultation_fee'] = (float) $input['consultation_fee'];
                }
                if (array_key_exists('video_duration_minutes', $input)) {
                    $vidUpdates['duration_minutes'] = (int) $input['video_duration_minutes'];
                } elseif (array_key_exists('duration_minutes', $input)) {
                    $vidUpdates['duration_minutes'] = (int) $input['duration_minutes'];
                }
                if (array_key_exists('video_payment_window_hours', $input)) {
                    $vidUpdates['payment_window_hours'] = (int) $input['video_payment_window_hours'];
                } elseif (array_key_exists('payment_window_hours', $input)) {
                    $vidUpdates['payment_window_hours'] = (int) $input['payment_window_hours'];
                }
                if (! empty($vidUpdates)) {
                    $vidSetting->update($vidUpdates);
                }
            } catch (\Throwable $e) {
            }
        }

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
                    ->where(function ($q) use ($today) {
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
                        $ticketNum = (string) ($appt->queue_number ?: ($index + 1));
                        $pName = $appt->patient?->name ?? 'مريض بالعيادة';
                        $pAge = $appt->patient?->age ? $appt->patient->age.' سنة' : ($isPediatric ? '4 سنوات' : '32 سنة');
                        $sName = $appt->service?->title ?? $appt->service?->name ?? ($isPediatric ? 'كشف أطفال استشاري' : 'كشف واستشارة طبية');
                        $phone = $appt->patient?->phone ?? '01000000000';
                        $status = $appt->queue_status ?: $appt->status ?: 'waiting';

                        $statusLabel = match ($status) {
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

                        if (in_array($status, ['inside', 'in_progress', 'serving']) && ! $currentPatient) {
                            $currentPatient = "{$pName} ({$pAge})";
                            $currentService = $sName;
                            $currentTicket = $ticketNum;
                        } elseif (in_array($status, ['waiting', 'confirmed']) && ! $nextPatient && $currentPatient) {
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

                    if (! $currentPatient && ! empty($queueList[0])) {
                        $currentPatient = "{$queueList[0]['name']} ({$queueList[0]['age']})";
                        $currentService = $queueList[0]['service'];
                        $currentTicket = $queueList[0]['ticket'];
                        if (! empty($queueList[1])) {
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
                \Illuminate\Support\Facades\Log::warning('Error querying real appointment queue: '.$e->getMessage());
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
        $specialtySlug = $capabilities['specialty_slug'];
        $specialtyName = $capabilities['specialty_name'];
        $isPediatric = $capabilities['is_pediatric']
            || str_contains($specialtyName, 'أطفال')
            || str_contains($specialtyName, 'حديثي');
        $capabilities['is_pediatric'] = $isPediatric;
        $capabilities['has_vaccines'] = $isPediatric && ($capabilities['has_vaccines'] ?? true);

        $queueData = $this->getSpecialtyQueueData($specialtySlug, $isPediatric);

        $quickActions = [
            ['label' => 'جدول ومواعيد العيادة', 'url' => '/mobile/doctor-admin/schedules', 'icon' => 'calendar_month', 'color' => 'bg-clinic-primary text-white'],
            ['label' => 'نداء الدور التالي', 'url' => '/mobile/booking/queue-tracker', 'icon' => 'notifications_active', 'color' => 'bg-emerald-600 text-white'],
            ['label' => 'مكالمات الفيديو اليوم', 'url' => '/mobile/doctor-admin/video-calls', 'icon' => 'video_call', 'color' => 'bg-sky-600 text-white'],
            ['label' => 'إرسال إشعار للمرضى', 'url' => '/mobile/doctor-admin/broadcast', 'icon' => 'campaign', 'color' => 'bg-amber-600 text-white'],
            ['label' => 'مدفوعات اليوم', 'url' => '/mobile/doctor-admin/payments', 'icon' => 'payments', 'color' => 'bg-indigo-600 text-white'],
        ];

        if ($capabilities['has_vaccines']) {
            $quickActions[] = ['label' => 'مخزون التطعيمات', 'url' => '/mobile/doctor-admin/vaccines-tracker', 'icon' => 'vaccines', 'color' => 'bg-teal-700 text-white'];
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

        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        if ($clinic && $doctor && \Illuminate\Support\Facades\Schema::hasTable('video_calls')) {
            $calls = \Modules\VideoCall\Models\VideoCall::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('clinic_staff_id', $doctor->id)
                ->where('call_status', 'confirmed')
                ->whereDate('call_date', today())
                ->with(['patient', 'appointment.service'])
                ->orderBy('start_time')
                ->get()
                ->map(fn ($call) => [
                    'id' => $call->id,
                    'patient_name' => $call->patient_name ?: ($call->patient?->name ?? 'مريض'),
                    'patient_age' => $call->patient?->age ? $call->patient->age.' سنة' : 'غير مسجل',
                    'reason' => $call->appointment?->service?->title ?? 'استشارة فيديو',
                    'time' => $call->start_time ? \Carbon\Carbon::parse($call->start_time)->format('h:i A') : 'غير محدد',
                    'date' => $call->call_date?->format('Y-m-d'),
                    'status' => $call->call_status,
                    'status_label' => 'مؤكد وجاهز',
                    'call_url' => route('mobile.telehealth.video-call.room', $call->room_id),
                    'duration' => 'استشارة فيديو',
                    'phone' => $call->patient_phone ?: $call->patient?->phone,
                ])->values()->all();

            return ['doctor_name' => $docName, 'is_pediatric' => $isPediatric, 'calls' => $calls];
        }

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

        $nurseRole = 'تمريض ورعاية سريرية';
        $nursePermissions = ['قياس العلامات الحيوية', 'إعطاء التطعيمات', 'جلسات النيبولايزر'];
        $rolesList = ['الكل', 'سكرتارية واستقبال', 'ممرض'];

        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $apiToken = session('doctor_admin_api_token');
        if (! $apiToken && $staffUser && method_exists($staffUser, 'createToken')) {
            try {
                $clinicId = $clinic?->id ?? $staffUser->clinic_id;
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
                session(['doctor_admin_api_token' => $apiToken]);
            } catch (\Throwable $e) {
            }
        }

        return [
            'clinic_id' => $clinic?->id ?? $staffUser?->clinic_id ?? 1,
            'api_token' => $apiToken,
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
                    'name' => 'أ/ أحمد حسام',
                    'role' => 'سكرتير تنظيم المواعيد والحجوزات',
                    'category' => 'secretary',
                    'phone' => '01122233344',
                    'shift' => '05:00 م - 09:00 م (فترات مسائية)',
                    'status' => 'إجازة اليوم',
                    'is_online' => false,
                    'permissions' => ['تنظيم المواعيد', 'تسجيل المرضى', 'إدارة الطابور'],
                    'avatar' => 'https://images.unsplash.com/photo-1537368910025-700350fe46c7?w=120&auto=format&fit=crop&q=80',
                ],
            ],
        ];
    }

    public function getRolesData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && method_exists($staffUser, 'createToken')) {
            try {
                $clinicId = $clinic?->id ?? $staffUser->clinic_id ?? 1;
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
                session(['doctor_admin_api_token' => $apiToken, 'auth_token' => $apiToken]);
            } catch (\Throwable $e) {
            }
        }

        $roles = [];
        $permissions = [];

        try {
            $clinicId = $clinic?->id ?? $staffUser?->clinic_id;
            if ($clinicId && class_exists(\App\Models\Role::class)) {
                $rolesQuery = \App\Models\Role::where('clinic_id', $clinicId)
                    ->with(['permissions', 'staff'])
                    ->orderBy('id', 'desc')
                    ->get();

                $roles = $rolesQuery->map(function ($r) {
                    return [
                        'id' => $r->id,
                        'name' => $r->name,
                        'is_default' => (bool) $r->is_default,
                        'staff_count' => $r->staff ? $r->staff->count() : 0,
                        'permissions' => $r->permissions ? $r->permissions->map(fn ($p) => [
                            'id' => $p->id,
                            'key' => $p->key,
                            'name' => $p->name,
                            'description' => $p->description,
                        ])->values()->toArray() : [],
                    ];
                })->values()->toArray();
            }

            if (class_exists(\App\Models\Permission::class)) {
                $permissions = \App\Models\Permission::where('is_active', true)
                    ->orderBy('id', 'asc')
                    ->get(['id', 'key', 'name', 'description'])
                    ->toArray();
            }
        } catch (\Throwable $e) {
        }

        return [
            'clinic_id' => $clinic?->id ?? $staffUser?->clinic_id ?? 1,
            'api_token' => $apiToken,
            'roles' => $roles,
            'permissions' => $permissions,
        ];
    }

    public function getBrandingData(): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic) {
            $clinic->loadMissing(['specialty', 'branches', 'app']);
        }

        $capabilities = $this->getClinicCapabilities();
        $specialtySlug = $capabilities['specialty_slug'] ?? 'general';
        $specialtyName = $capabilities['specialty_name'] ?? 'الطب العام';

        $specialtyIcon = match ($specialtySlug) {
            'pediatrics' => 'child_care',
            'gynecology' => 'female',
            'dentistry' => 'dentistry',
            'ophthalmology' => 'visibility',
            'dermatology' => 'dermatology',
            'cardiology' => 'cardiology',
            'psychiatry' => 'psychology',
            'orthopedics' => 'orthopedics',
            default => 'medical_services',
        };

        $appConfig = null;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
                $appConfig = $clinic?->app;
            }
        } catch (\Throwable $e) {
        }

        $appStatus = $appConfig?->status ?? $clinic?->app_store_status ?? 'draft';
        $statusLabels = [
            'published' => ['label' => 'منشور ومحدث على المتاجر', 'color' => 'emerald'],
            'ready' => ['label' => 'جاهز للنشر على المتاجر', 'color' => 'blue'],
            'needs_update' => ['label' => 'بانتظار بناء تحديث الهوية', 'color' => 'amber'],
            'building' => ['label' => 'قيد إنشاء حزمة البناء', 'color' => 'indigo'],
            'in_review' => ['label' => 'قيد المراجعة في المتجر', 'color' => 'amber'],
            'under_review' => ['label' => 'قيد المراجعة في المتجر', 'color' => 'amber'],
            'draft' => ['label' => 'مسودة هوية العيادة', 'color' => 'slate'],
            'rejected' => ['label' => 'مرفوض - يلزم تعديل البيانات', 'color' => 'rose'],
        ];
        $appStatusInfo = $statusLabels[$appStatus] ?? ['label' => 'مظهر متناسق ومحدث', 'color' => 'emerald'];

        return [
            'clinic_name' => $clinic?->name ?? $this->getActiveClinicName(),
            'tagline' => $clinic?->description ?? 'رعاية تخصصية متكاملة بأحدث المعايير الطبية الدولية',
            'primary_color' => $clinic?->primary_color ?? '#0875D1',
            'secondary_color' => $clinic?->secondary_color ?? '#00A6B5',
            'logo' => $clinic?->logo,
            'logo_url' => $clinic?->logo ? asset('storage/'.ltrim($clinic->logo, '/')) : null,
            'branches_count' => $clinic?->branches()->count() ?: 1,
            'specialty_slug' => $specialtySlug,
            'specialty_name' => $specialtyName,
            'specialty_icon' => $specialtyIcon,
            'is_pediatric' => $capabilities['is_pediatric'] ?? false,
            'app_status_key' => $appStatus,
            'app_status_label' => $appStatusInfo['label'],
            'app_status_color' => $appStatusInfo['color'],
        ];
    }

    public function getClinicProfileData(?Clinic $clinic = null): array
    {
        if (! $clinic) {
            $clinic = $this->getActiveClinic();
        }

        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $specialtyName = $capabilities['specialty_name'];
        $specialtySlug = $capabilities['specialty_slug'];

        if ($clinic) {
            $clinic->loadMissing(['activeSubscription.package', 'clinicFeatures.feature', 'specialty', 'branches']);
            $activeSub = $clinic->activeSubscription;
            $package = $activeSub?->package;
            $specialty = $clinic->specialty;
            $mainBranch = $clinic->branches->first();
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

            $specName = $specialty?->name ?? $specialtyName;
            $specSlug = $specialty?->slug ?? $specialtySlug;

            return [
                'clinic_id' => $clinic->id,
                'name' => $clinic->name,
                'slug' => $clinic->slug,
                'description' => $clinic->description,
                'logo' => $clinic->logo,
                'logo_url' => $clinic->logo ? asset('storage/'.$clinic->logo) : null,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color ?? '#f0fdfa',
                'doctor_name' => $clinic->doctor_name,
                'doctor_phone' => $clinic->doctor_phone ?? '01012345678',
                'doctor_email' => $clinic->doctor_email ?? 'clinic@example.com',
                'specialty_name' => $specName,
                'specialty_slug' => $specSlug,
                'app_type' => $clinic->app_type ?? 'workspace',
                'app_type_label' => ($clinic->app_type === 'white_label') ? 'تطبيق مستقل (White-label)' : 'منظومة مشتركة (Workspace)',
                'workspace_short_code' => $clinic->workspace_short_code ?? ('CLINIC'.$clinic->id),
                'address' => $mainBranch?->address ?? 'شارع التحرير، الدقي، الجيزة',
                'google_maps_url' => $mainBranch?->google_maps_url,
                'branches' => $clinic->branches->map(fn ($b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'phone' => $b->phone,
                    'address' => $b->address,
                    'google_maps_url' => $b->google_maps_url,
                ])->values()->all(),
                'status' => $clinic->status,
                'can_edit' => true,
                'subscription' => [
                    'package_name' => $package ? $package->name : 'باقة التميز الطبي (Enterprise)',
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
            'slug' => 'general-clinic',
            'description' => 'عيادة تخصصية متكاملة تقدم أعلى مستويات الرعاية الطبية وفق أفضل المعايير الإكلينيكية المعتمدة.',
            'logo' => null,
            'logo_url' => null,
            'primary_color' => '#0d9488',
            'secondary_color' => '#f0fdfa',
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_phone' => '01012345678',
            'doctor_email' => 'clinic@example.com',
            'specialty_name' => $specialtyName,
            'specialty_slug' => $specialtySlug,
            'app_type' => 'workspace',
            'app_type_label' => 'منظومة مشتركة (Workspace)',
            'workspace_short_code' => 'CLINIC01',
            'address' => 'شارع التحرير، الدقي، الجيزة',
            'google_maps_url' => null,
            'branches' => [
                [
                    'id' => 1,
                    'name' => 'الفرع الرئيسي',
                    'phone' => '01012345678',
                    'address' => 'شارع التحرير، الدقي، الجيزة',
                    'google_maps_url' => null,
                ],
            ],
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
        if (isset($data['doctor_name']) && $data['doctor_name'] !== $clinic->doctor_name) {
            $clinic->doctor_name = $data['doctor_name'];
        }
        if (isset($data['doctor_phone']) && $data['doctor_phone'] !== $clinic->doctor_phone) {
            $clinic->doctor_phone = $data['doctor_phone'];
        }
        if (isset($data['doctor_email']) && $data['doctor_email'] !== $clinic->doctor_email) {
            $clinic->doctor_email = $data['doctor_email'];
        }
        if (array_key_exists('description', $data)) {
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

        // تحديث عنوان وبيانات الفرع الرئيسي إن وُجدت
        if (! empty($data['address']) || ! empty($data['google_maps_url'])) {
            $branch = $clinic->branches()->first();
            if ($branch) {
                if (! empty($data['address'])) {
                    $branch->address = $data['address'];
                }
                if (! empty($data['google_maps_url'])) {
                    $branch->google_maps_url = $data['google_maps_url'];
                }
                if (! empty($data['doctor_phone'])) {
                    $branch->phone = $data['doctor_phone'];
                }
                $branch->save();
            }
        }

        if ($identityChanged) {
            $clinicApp = ClinicApp::where('clinic_id', $clinic->id)->first();
            if ($clinicApp) {
                $clinicApp->update([
                    'app_name' => $clinic->name,
                    'primary_color' => $clinic->primary_color,
                    'secondary_color' => $clinic->secondary_color,
                    'icon' => $clinic->logo ?: $clinicApp->icon,
                ]);
            }

            if ($clinic->app_store_status === 'published') {
                $clinic->app_store_status = 'needs_update';
            }
            if ($clinic->google_play_status === 'published') {
                $clinic->google_play_status = 'needs_update';
            }

            Cache::forget("doctor_hub_c{$clinic->id}_branding_data");
            Cache::forget("api_clinic_app_config_{$clinic->id}");
            Cache::forget("api_clinic_app_config_{$clinic->id}_0");
            Cache::forget("api_clinic_app_config_{$clinic->id}_1");
            if (! empty($clinic->slug)) {
                Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
            }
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

    /**
     * Map of frontend toggle keys to immutable system feature keys in `features` table.
     */
    protected array $featureKeyMap = [
        'smart_queue' => 'smart-queue',
        'video_consultations' => 'video-consultations',
        'medical_chat' => 'medical-chat',
        'electronic_payments' => 'online-payments',
        'discount_coupons' => 'discount-coupons',
    ];

    /**
     * Check if a clinic has an active subscription/permission for a feature in `clinic_features` (Central DB).
     */
    public function clinicHasSystemFeature(string $featureKey, ?Clinic $clinic = null): bool
    {
        $clinic = $clinic ?? $this->getActiveClinic();
        if (! $clinic) {
            return false;
        }

        $connections = array_unique(array_filter([
            (new Clinic)->getConnectionName(),
            config('tenancy.central_connection'),
            config('database.default'),
        ]));

        foreach ($connections as $conn) {
            try {
                if (\Illuminate\Support\Facades\Schema::connection($conn)->hasTable('features') &&
                    \Illuminate\Support\Facades\Schema::connection($conn)->hasTable('clinic_features')) {

                    $featureId = \Illuminate\Support\Facades\DB::connection($conn)->table('features')
                        ->where('key', $featureKey)
                        ->value('id');

                    if ($featureId) {
                        return \Illuminate\Support\Facades\DB::connection($conn)->table('clinic_features')
                            ->where('clinic_id', $clinic->id)
                            ->where('feature_id', $featureId)
                            ->where('is_enabled', 1)
                            ->exists();
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return false;
    }

    /**
     * Get the doctor/clinic staff toggle state (`is_active`) from `clinic_features`.
     */
    public function getClinicFeatureIsActive(string $featureKey, ?Clinic $clinic = null, bool $default = true): bool
    {
        $clinic = $clinic ?? $this->getActiveClinic();
        if (! $clinic) {
            return false;
        }

        $connections = array_unique(array_filter([
            (new Clinic)->getConnectionName(),
            config('tenancy.central_connection'),
            config('database.default'),
        ]));

        foreach ($connections as $conn) {
            try {
                if (\Illuminate\Support\Facades\Schema::connection($conn)->hasTable('features') &&
                    \Illuminate\Support\Facades\Schema::connection($conn)->hasTable('clinic_features')) {

                    $featureId = \Illuminate\Support\Facades\DB::connection($conn)->table('features')
                        ->where('key', $featureKey)
                        ->value('id');

                    if ($featureId) {
                        $cf = \Illuminate\Support\Facades\DB::connection($conn)->table('clinic_features')
                            ->where('clinic_id', $clinic->id)
                            ->where('feature_id', $featureId)
                            ->where('is_enabled', 1)
                            ->first();

                        if ($cf) {
                            if (property_exists($cf, 'is_active') && $cf->is_active !== null) {
                                return (bool) $cf->is_active;
                            }

                            return $default;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return false;
    }

    /**
     * Update the `is_active` column in `clinic_features` when the doctor/staff toggles it.
     */
    public function setClinicFeatureIsActive(string $featureKey, bool $isActive, ?Clinic $clinic = null): void
    {
        $clinic = $clinic ?? $this->getActiveClinic();
        if (! $clinic) {
            return;
        }

        $connections = array_unique(array_filter([
            (new Clinic)->getConnectionName(),
            config('tenancy.central_connection'),
            config('database.default'),
        ]));

        foreach ($connections as $conn) {
            try {
                if (\Illuminate\Support\Facades\Schema::connection($conn)->hasTable('features') &&
                    \Illuminate\Support\Facades\Schema::connection($conn)->hasTable('clinic_features')) {

                    $featureId = \Illuminate\Support\Facades\DB::connection($conn)->table('features')
                        ->where('key', $featureKey)
                        ->value('id');

                    if ($featureId) {
                        $updateData = [];
                        if (\Illuminate\Support\Facades\Schema::connection($conn)->hasColumn('clinic_features', 'is_active')) {
                            $updateData['is_active'] = $isActive ? 1 : 0;
                        }
                        if (! empty($updateData)) {
                            \Illuminate\Support\Facades\DB::connection($conn)->table('clinic_features')
                                ->where('clinic_id', $clinic->id)
                                ->where('feature_id', $featureId)
                                ->where('is_enabled', 1)
                                ->update($updateData);
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // Feature-specific synchronization hooks
        if ($featureKey === 'video-consultations') {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_video_settings')) {
                    \Illuminate\Support\Facades\DB::table('clinic_video_settings')
                        ->where('clinic_id', $clinic->id)
                        ->update(['is_enabled' => $isActive ? 1 : 0]);
                }
            } catch (\Throwable $e) {
            }
        }

        if ($featureKey === 'online-payments') {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_payment_gateways')) {
                    \Illuminate\Support\Facades\DB::table('clinic_payment_gateways')
                        ->where('clinic_id', $clinic->id)
                        ->update(['is_active' => $isActive ? 1 : 0]);
                }
            } catch (\Throwable $e) {
            }
        }

        if ($featureKey === 'discount-coupons') {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_coupons')) {
                    \Illuminate\Support\Facades\DB::table('clinic_coupons')
                        ->where('clinic_id', $clinic->id)
                        ->update(['is_active' => $isActive ? 1 : 0]);
                }
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * Backward-compatibility aliases for video consultations
     */
    public function clinicHasVideoConsultationsFeature(?Clinic $clinic = null): bool
    {
        return $this->clinicHasSystemFeature('video-consultations', $clinic);
    }

    public function getVideoConsultationsIsActive(?Clinic $clinic = null): bool
    {
        return $this->getClinicFeatureIsActive('video-consultations', $clinic);
    }

    public function setVideoConsultationsIsActive(bool $isActive, ?Clinic $clinic = null): void
    {
        $this->setClinicFeatureIsActive('video-consultations', $isActive, $clinic);
    }

    public function getFeaturesToggleData(): array
    {
        $isPediatric = $this->isPediatricClinic();
        $clinic = $this->getActiveClinic();

        $sections = [];

        // 1. قسم خدمات الكشف والحجوزات
        $bookingFeatures = [];
        if ($this->clinicHasSystemFeature('smart-queue', $clinic)) {
            $bookingFeatures[] = [
                'key' => 'smart_queue',
                'title' => 'شاشة الطابور اللحظي الذكي',
                'desc' => 'إظهار ترتيب المريض التقديري وزمن الانتظار المتوقع',
                'enabled' => $this->getClinicFeatureIsActive('smart-queue', $clinic),
            ];
        }

        if (! empty($bookingFeatures)) {
            $sections[] = [
                'category' => 'خدمات الكشف والحجوزات',
                'icon' => 'calendar_month',
                'features' => $bookingFeatures,
            ];
        }

        // 2. قسم الاستشارات عن بُعد (Telehealth)
        $telehealthFeatures = [];
        if ($this->clinicHasSystemFeature('video-consultations', $clinic)) {
            $telehealthFeatures[] = [
                'key' => 'video_consultations',
                'title' => 'مكالمات الفيديو الطبية',
                'desc' => 'استقبال استشارات الفيديو ومناظرة الحالات أونلاين',
                'enabled' => $this->getClinicFeatureIsActive('video-consultations', $clinic),
            ];
        }

        if ($this->clinicHasSystemFeature('medical-chat', $clinic)) {
            $telehealthFeatures[] = [
                'key' => 'medical_chat',
                'title' => 'المحادثة الطبية السريعة',
                'desc' => $isPediatric ? 'تواصل أولياء الأمور للشات وإرسال صور التحاليل والأعراض' : 'محادثة فورية مع المريض وإرسال صور الفحوصات والتقارير الطبية',
                'enabled' => $this->getClinicFeatureIsActive('medical-chat', $clinic),
            ];
        }

        if (! empty($telehealthFeatures)) {
            $sections[] = [
                'category' => 'الاستشارات عن بُعد (Telehealth)',
                'icon' => 'video_call',
                'features' => $telehealthFeatures,
            ];
        }

        // 3. قسم متجر العيادة والمدفوعات
        $paymentFeatures = [];
        if ($this->clinicHasSystemFeature('online-payments', $clinic)) {
            $paymentFeatures[] = [
                'key' => 'electronic_payments',
                'title' => 'بوابات الدفع الإلكتروني (Paymob)',
                'desc' => 'قبول الدفع بالفيزا والمحافظ الإلكترونية وفوري',
                'enabled' => $this->getClinicFeatureIsActive('online-payments', $clinic),
            ];
        }

        if ($this->clinicHasSystemFeature('discount-coupons', $clinic)) {
            $paymentFeatures[] = [
                'key' => 'discount_coupons',
                'title' => 'كوبونات الخصم والعروض الترويجية',
                'desc' => 'إتاحة تطبيق أكواد الخصم عند تأكيد الحجز',
                'enabled' => $this->getClinicFeatureIsActive('discount-coupons', $clinic),
            ];
        }

        if (! empty($paymentFeatures)) {
            $sections[] = [
                'category' => 'متجر العيادة والمدفوعات',
                'icon' => 'shopping_bag',
                'features' => $paymentFeatures,
            ];
        }

        return [
            'clinic_id' => $clinic?->id,
            'sections' => $sections,
        ];
    }

    public function getSchedulesData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = $clinic?->id ?? 1;

        $branches = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('branches')) {
                $branchService = app(\Modules\Clinic\Services\ClinicBranchService::class);
                $branches = $branchService->getBranchesWithSchedules((int) $clinicId, $doctor?->id);
            }
        } catch (\Throwable $e) {
            $branches = [];
        }

        // If no branches exist in DB for this clinic, provide realistic default branches
        if (empty($branches)) {
            $branches = [
                [
                    'id' => 1,
                    'name' => 'فرع المعادي الرئيسي (مجمع الأمل)',
                    'address' => 'برج الأطباء - شارع النصر',
                    'phone' => '01012345678',
                    'google_maps_url' => 'https://maps.google.com/?q=29.9602,31.2569',
                    'latitude' => 29.9602,
                    'longitude' => 31.2569,
                    'slot_duration' => '20 دقيقة',
                    'slots_per_day' => 16,
                    'is_active' => true,
                    'working_days' => [
                        ['day' => 'السبت', 'day_key' => 'saturday', 'is_open' => true, 'from' => '05:00 م', 'to' => '10:00 م', 'start_time' => '17:00', 'end_time' => '22:00', 'slots' => 16],
                        ['day' => 'الأحد', 'day_key' => 'sunday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                        ['day' => 'الإثنين', 'day_key' => 'monday', 'is_open' => true, 'from' => '05:00 م', 'to' => '10:00 م', 'start_time' => '17:00', 'end_time' => '22:00', 'slots' => 16],
                        ['day' => 'الثلاثاء', 'day_key' => 'tuesday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                        ['day' => 'الأربعاء', 'day_key' => 'wednesday', 'is_open' => true, 'from' => '05:00 م', 'to' => '10:00 م', 'start_time' => '17:00', 'end_time' => '22:00', 'slots' => 16],
                        ['day' => 'الخميس', 'day_key' => 'thursday', 'is_open' => true, 'from' => '04:00 م', 'to' => '08:00 م', 'start_time' => '16:00', 'end_time' => '20:00', 'slots' => 12],
                        ['day' => 'الجمعة', 'day_key' => 'friday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                    ],
                ],
                [
                    'id' => 2,
                    'name' => 'فرع التجمع الخامس (كايرو فيستيفال)',
                    'address' => 'المركز الطبي التخصصي - عيادة 204',
                    'phone' => '01198765432',
                    'google_maps_url' => 'https://maps.google.com/?q=30.0270,31.4930',
                    'latitude' => 30.0270,
                    'longitude' => 31.4930,
                    'slot_duration' => '20 دقيقة',
                    'slots_per_day' => 12,
                    'is_active' => true,
                    'working_days' => [
                        ['day' => 'السبت', 'day_key' => 'saturday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                        ['day' => 'الأحد', 'day_key' => 'sunday', 'is_open' => true, 'from' => '06:00 م', 'to' => '10:00 م', 'start_time' => '18:00', 'end_time' => '22:00', 'slots' => 12],
                        ['day' => 'الإثنين', 'day_key' => 'monday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                        ['day' => 'الثلاثاء', 'day_key' => 'tuesday', 'is_open' => true, 'from' => '06:00 م', 'to' => '10:00 م', 'start_time' => '18:00', 'end_time' => '22:00', 'slots' => 12],
                        ['day' => 'الأربعاء', 'day_key' => 'wednesday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                        ['day' => 'الخميس', 'day_key' => 'thursday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                        ['day' => 'الجمعة', 'day_key' => 'friday', 'is_open' => false, 'from' => '-', 'to' => '-', 'start_time' => null, 'end_time' => null, 'slots' => 0],
                    ],
                ],
            ];
        }

        // Fetch real exceptions from database if available
        $exceptions = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('schedule_exceptions')) {
                $excModels = \Modules\Appointment\Models\ScheduleException::where(function ($q) use ($clinicId) {
                    $q->where('clinic_id', $clinicId)
                        ->orWhereHas('branch', fn ($b) => $b->where('clinic_id', $clinicId));
                })
                    ->with('branch')
                    ->orderBy('date', 'asc')
                    ->get();

                foreach ($excModels as $exc) {
                    $exceptions[] = [
                        'id' => $exc->id,
                        'branch_id' => $exc->branch_id,
                        'branch_name' => $exc->branch?->name ?? 'كل الفروع',
                        'date' => is_string($exc->date) ? $exc->date : $exc->date?->format('Y-m-d'),
                        'is_closed' => (bool) $exc->is_closed,
                        'start_time' => $exc->start_time ? substr((string) $exc->start_time, 0, 5) : null,
                        'end_time' => $exc->end_time ? substr((string) $exc->end_time, 0, 5) : null,
                        'capacity' => $exc->capacity,
                        'reason' => $exc->reason,
                    ];
                }
            }
        } catch (\Throwable $e) {
            $exceptions = [];
        }

        return [
            'branches' => $branches,
            'exceptions' => $exceptions,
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
                'categories' => collect(),
            ];
        }

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {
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

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {
        }

        $services = \App\Models\Service::where('clinic_id', $clinic->id)
            ->with(['branch:id,name', 'category:id,name'])
            ->orderBy('id', 'desc')
            ->get();

        $branchConn = (new \App\Models\Branch)->getConnectionName() ?: config('tenancy.tenant_connection', 'tenant');

        $branches = \App\Models\Branch::on($branchConn)
            ->where('clinic_id', $clinic->id)
            ->where('status', 'active')
            ->get(['id', 'name']);

        $categories = \App\Models\Category::where('clinic_id', $clinic->id)
            ->get(['id', 'name']);

        if ($categories->isEmpty()) {
            $defaultCategories = [
                'كشوفات واستشارات عامة',
                'فحوصات وتشخيص متقدم',
                'جلسات وإجراءات علاجية',
                'متابعات دورية',
            ];
            foreach ($defaultCategories as $catName) {
                \App\Models\Category::firstOrCreate([
                    'clinic_id' => $clinic->id,
                    'name' => $catName,
                ]);
            }
            $categories = \App\Models\Category::where('clinic_id', $clinic->id)
                ->get(['id', 'name']);
        }

        return [
            'clinic' => $clinic,
            'services' => $services,
            'branches' => $branches,
            'categories' => $categories,
        ];
    }

    public function getServiceCategoriesData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && method_exists($staffUser, 'createToken')) {
            try {
                $clinicId = $clinic?->id ?? $staffUser->clinic_id ?? 1;
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $categories = collect();
        $clinicId = $clinic?->id ?? 1;

        if (class_exists(\App\Models\Category::class) && \Illuminate\Support\Facades\Schema::hasTable('categories')) {
            $categories = \App\Models\Category::withCount('services')
                ->where(function ($q) use ($clinicId) {
                    $q->where('clinic_id', $clinicId)
                        ->orWhereNull('clinic_id');
                })
                ->orderBy('id', 'desc')
                ->get()
                ->map(fn ($cat) => [
                    'id' => $cat->id,
                    'clinic_id' => $cat->clinic_id,
                    'name' => $cat->name,
                    'services_count' => (int) ($cat->services_count ?? 0),
                    'created_at' => $cat->created_at?->toIso8601String(),
                ]);
        }

        return [
            'clinic' => $clinic,
            'clinic_id' => $clinicId,
            'api_token' => $apiToken,
            'categories' => $categories,
            'count' => $categories->count(),
        ];
    }

    public function getVideoCategoriesData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && method_exists($staffUser, 'createToken')) {
            try {
                $clinicId = $clinic?->id ?? $staffUser->clinic_id ?? 1;
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $categories = collect();
        $clinicId = $clinic?->id ?? 1;

        if (class_exists(\App\Models\VideoCategory::class) && \Illuminate\Support\Facades\Schema::hasTable('video_categories')) {
            $categories = \App\Models\VideoCategory::withCount('videos')
                ->where(function ($q) use ($clinicId) {
                    $q->where('clinic_id', $clinicId)
                        ->orWhereNull('clinic_id');
                })
                ->orderBy('id', 'desc')
                ->get()
                ->map(fn ($cat) => [
                    'id' => $cat->id,
                    'clinic_id' => $cat->clinic_id,
                    'name' => $cat->name,
                    'videos_count' => (int) ($cat->videos_count ?? 0),
                    'created_at' => $cat->created_at?->toIso8601String(),
                ]);
        }

        return [
            'clinic' => $clinic,
            'clinic_id' => $clinicId,
            'api_token' => $apiToken,
            'categories' => $categories,
            'count' => $categories->count(),
        ];
    }

    public function getVideosUploadData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && method_exists($staffUser, 'createToken')) {
            try {
                $clinicId = $clinic?->id ?? $staffUser->clinic_id ?? 1;
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $clinicId = $clinic?->id ?? 1;
        $branches = $clinic ? $clinic->branches()->where('status', 'active')->get() : collect();

        // Load video categories for this clinic
        $categories = collect();
        if (class_exists(\App\Models\VideoCategory::class) && \Illuminate\Support\Facades\Schema::hasTable('video_categories')) {
            $categories = \App\Models\VideoCategory::where(function ($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)->orWhereNull('clinic_id');
            })->orderBy('name')->get();
        }

        // Load clinic videos using ClinicVideoService
        $clinicVideoService = app(\App\Services\Clinic\ClinicVideoService::class);
        $activeVideos = $clinicVideoService->listVideos($clinicId, null, false);
        $recentCount = $clinicVideoService->getRecentUploadsCount($clinicId);
        $maxAllowed = \App\Services\Clinic\ClinicVideoService::MAX_VIDEOS_PER_WEEK;
        $canUpload = $recentCount < $maxAllowed;

        return [
            'clinic' => $clinic,
            'clinic_id' => $clinicId,
            'api_token' => $apiToken,
            'branches' => $branches,
            'categories' => $categories,
            'active_videos' => $activeVideos,
            'recent_count' => $recentCount,
            'max_allowed' => $maxAllowed,
            'can_upload' => $canUpload,
        ];
    }

    public function getStoriesUploadData(): array
    {
        return $this->getVideosUploadData();
    }

    public function getStoriesScreenData(): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = $clinic?->id ?? 1;

        $branches = collect();
        if ($clinic && class_exists(\App\Models\Branch::class) && \Illuminate\Support\Facades\Schema::hasTable('branches')) {
            $branches = \App\Models\Branch::where('clinic_id', $clinic->id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        $storyService = app(\App\Services\Clinic\StoryService::class);
        $activeStories = $storyService->listActiveStories($clinicId);

        $totalViews = (int) $activeStories->sum('views_count');
        $totalLikes = (int) $activeStories->sum('likes_count');

        $apiToken = session('mobile_doctor_api_token') ?? session('auth_token') ?? '';

        return [
            'clinic' => $clinic,
            'clinic_id' => $clinicId,
            'branches' => $branches,
            'stories' => $activeStories,
            'stories_count' => $activeStories->count(),
            'total_views' => $totalViews,
            'total_likes' => $totalLikes,
            'api_token' => $apiToken,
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
        $clinic = $this->getActiveClinic();
        $clinicId = $clinic?->id ?? 1;
        $clinicName = $clinic?->name ?? 'العيادة الطبية';
        $isPediatric = $this->isPediatricClinic();

        $patientsCount = 0;
        $nursesCount = 0;
        $secretariesCount = 0;

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('patients')) {
                $patientsCount = \App\Models\Patient::where('clinic_id', $clinicId)->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('clinic_staff')) {
                $nursesCount = \App\Models\ClinicStaff::where('clinic_id', $clinicId)
                    ->where('staff_type', 'nurse')
                    ->where('is_active', true)
                    ->count();
                $secretariesCount = \App\Models\ClinicStaff::where('clinic_id', $clinicId)
                    ->where('staff_type', 'secretary')
                    ->where('is_active', true)
                    ->count();
            }
        } catch (\Throwable $e) {
        }

        $default = [
            'recent_broadcasts' => [
                [
                    'title' => 'تنبيه: إجازة العيادة يوم الأحد القادم',
                    'description' => 'نحيطكم علماً بأن العيادة ستكون في عطلة رسمية يوم الأحد القادم.',
                    'sent_to' => 'جميع المرضى',
                    'target_audience' => 'patients',
                    'date' => '28 أغسطس 2026',
                    'dispatched_count' => $patientsCount > 0 ? $patientsCount : 12,
                    'failed_count' => 0,
                    'target_count' => $patientsCount > 0 ? $patientsCount : 12,
                ],
                [
                    'title' => 'تنبيه هام لطاقم التمريض بشأن تنظيم غرفة الكشف',
                    'description' => 'يرجى مراجعة تجهيزات الغرفة وجدول الفحوصات الصباحية بدقة.',
                    'sent_to' => 'طاقم التمريض',
                    'target_audience' => 'nurse',
                    'date' => '20 أغسطس 2026',
                    'dispatched_count' => $nursesCount > 0 ? $nursesCount : 3,
                    'failed_count' => 0,
                    'target_count' => $nursesCount > 0 ? $nursesCount : 3,
                ],
            ],
        ];

        $state = $this->getClinicState('broadcast_history', $default);
        $recentBroadcasts = $state['recent_broadcasts'] ?? $default['recent_broadcasts'];

        return [
            'clinic_id' => $clinicId,
            'clinic_name' => $clinicName,
            'is_pediatric' => $isPediatric,
            'patients_count' => $patientsCount,
            'nurses_count' => $nursesCount,
            'secretaries_count' => $secretariesCount,
            'audience_count' => number_format($patientsCount).' مريض',
            'recent_broadcasts' => $recentBroadcasts,
        ];
    }

    public function getCouponsData(): array
    {
        $clinic = $this->getActiveClinic();
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $clinicName = $this->getActiveClinicName();

        $couponsList = [];
        try {
            if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('clinic_coupons')) {
                $dbCoupons = \App\Models\ClinicCoupon::where('clinic_id', $clinic->id)->latest()->get();
                foreach ($dbCoupons as $c) {
                    $couponsList[] = [
                        'code' => $c->code,
                        'discount' => $c->discount_type === 'percentage'
                            ? "خصم {$c->discount_value}%"
                            : "خصم {$c->discount_value} ج.م",
                        'used' => "{$c->used_count} مرة",
                        'status' => $c->is_active ? 'نشط' : 'معطل',
                        'expires' => $c->expires_at ? $c->expires_at->translatedFormat('d F Y') : 'مستمر',
                        'type' => $c->discount_type === 'percentage' ? 'percent' : 'fixed',
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        return [
            'clinic_name' => $clinicName,
            'clinic_id' => $clinic?->id,
            'is_pediatric' => $isPediatric,
            'coupons' => $couponsList,
        ];
    }

    protected function getStoreProductsStorageKey(): string
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $slug = $isPediatric ? 'ped' : ($capabilities['specialty_slug'] ?: 'general');

        return 'store_products_data_'.$slug;
    }

    protected function getStoreOrdersStorageKey(): string
    {
        $capabilities = $this->getClinicCapabilities();
        $isPediatric = $capabilities['is_pediatric'];
        $slug = $isPediatric ? 'ped' : ($capabilities['specialty_slug'] ?: 'general');

        return 'store_orders_data_'.$slug;
    }

    public function getStoreProductsAdminData(): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic || ! \Illuminate\Support\Facades\Schema::hasTable('clinic_store_products')) {
            return ['products_count' => 0, 'products' => []];
        }

        $products = \Modules\Clinic\Models\StoreProduct::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)->orderByDesc('id')->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'description' => $product->description,
                'price' => number_format((float) $product->price, 2, '.', '').' ج.م',
                'stock' => (int) $product->stock,
                'image' => $product->image,
                'features' => $product->features ?? [],
                'is_visible' => (bool) $product->is_visible,
            ])->values()->all();

        return ['products_count' => count($products), 'products' => $products];
    }

    public function storeProduct(array $input): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic || ! \Illuminate\Support\Facades\Schema::hasTable('clinic_store_products')) {
            return ['success' => false, 'message' => 'قاعدة بيانات متجر العيادة غير جاهزة.', 'error_code' => 503];
        }
        $cleanPrice = str_replace([',', ' ', 'ج.م', 'EGP'], '', (string) $input['price']);
        $product = \Modules\Clinic\Models\StoreProduct::create([
            'clinic_id' => $clinic->id,
            'name' => $input['name'],
            'category' => $input['category'] ?? 'مستلزمات عامة',
            'description' => $input['description'] ?? null,
            'price' => (float) $cleanPrice,
            'stock' => (int) ($input['stock'] ?? 10),
            'is_visible' => true,
        ]);
        $price = number_format((float) $product->price, 2).' ج.م';
        $newProduct = ['id' => $product->id, 'name' => $product->name, 'category' => $product->category, 'price' => $price, 'stock' => $product->stock, 'is_visible' => true];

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
        $clinic = $this->getActiveClinic();
        $product = $clinic ? \Modules\Clinic\Models\StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->whereKey($id)->first() : null;
        if (! $product) {
            return [
                'success' => false,
                'message' => 'المنتج غير موجود أو تم حذفه.',
                'error_code' => 404,
            ];
        }

        $product->update(['is_visible' => ! $product->is_visible]);
        $newStatus = (bool) $product->is_visible;
        $newName = $product->name;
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
        $clinic = $this->getActiveClinic();
        $product = $clinic ? \Modules\Clinic\Models\StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->whereKey($id)->first() : null;
        if (! $product) {
            return ['success' => false, 'message' => 'المنتج غير موجود أو تم حذفه.', 'error_code' => 404];
        }
        $cleanPrice = str_replace([',', ' ', 'ج.م', 'EGP'], '', (string) $input['price']);
        $product->update(['price' => (float) $cleanPrice, 'stock' => (int) $input['stock']]);
        $price = number_format((float) $product->price, 2).' ج.م';
        $updatedProd = ['id' => $product->id, 'name' => $product->name, 'price' => $price, 'stock' => $product->stock, 'is_visible' => $product->is_visible];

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
        $clinic = $this->getActiveClinic();
        if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('clinic_store_orders')) {
            $orders = \Modules\Clinic\Models\StoreOrder::withoutGlobalScopes()->with('items')
                ->where('clinic_id', $clinic->id)->latest()->limit(100)->get()
                ->map(fn ($order) => [
                    'id' => $order->order_number,
                    'customer' => $order->customer_name,
                    'items' => $order->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->implode('، '),
                    'total' => number_format((float) $order->total, 2).' ج.م',
                    'status' => match ($order->status) {
                        'confirmed' => 'تم تأكيد الطلب', 'preparing' => 'قيد التجهيز', 'shipping' => 'خرج للتوصيل',
                        'delivered' => 'تم التسليم', 'cancelled' => 'ملغي', default => 'بانتظار التأكيد',
                    },
                    'status_key' => $order->status,
                    'address' => $order->delivery_address,
                ])->values()->all();

            return ['pending_orders' => count(array_filter($orders, fn ($order) => in_array($order['status_key'], ['pending', 'confirmed', 'preparing'], true))), 'orders' => $orders];
        }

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
        } elseif (in_array($specialtySlug, ['dental', 'dentistry'])) {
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

    public function getChatInboxData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $specialtySlug = $caps['specialty_slug'];
        $docName = $this->getActiveDoctorName();

        $clinic = $this->getActiveClinic();
        if ($clinic
            && \Illuminate\Support\Facades\Schema::hasTable('chat_conversations')
            && \Illuminate\Support\Facades\Schema::hasTable('chat_messages')) {
            $reader = $this->getActiveChatStaff() ?? $this->getActiveDoctor() ?? $clinic->staff()->first();
            if (! $reader) {
                return [
                    'clinic_id' => $clinic->id,
                    'unread_total' => 0,
                    'active_chats_count' => 0,
                    'is_pediatric' => $isPediatric,
                    'conversations' => [],
                    'selected_chat' => null,
                ];
            }

            $rows = \App\Models\ChatConversation::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->with('patient')
                ->withLastMessage()
                ->withUnreadCount($reader)
                ->withCount(['messages as attachments_count' => fn ($query) => $query->whereIn('type', ['attachment', 'voice'])])
                ->orderByDesc('last_message_at')
                ->limit(100)
                ->get();

            $conversations = $rows->map(fn ($conversation) => [
                'id' => (string) $conversation->id,
                'patient_id' => (int) $conversation->patient_id,
                'parent_name' => $conversation->patient?->name ?? 'مريض',
                'patient_name' => $conversation->patient?->name ?? 'مريض',
                'child_name' => $conversation->patient?->name ?? 'مريض',
                'parent_phone' => $conversation->patient?->phone,
                'avatar' => 'person',
                'last_message' => $conversation->last_message_text ?: ($conversation->attachments_count ? 'أرسل المريض مرفقاً' : 'محادثة جديدة'),
                'time' => $conversation->last_message_at?->diffForHumans() ?? $conversation->created_at?->diffForHumans(),
                'unread' => (int) ($conversation->unread_count ?? 0),
                'is_urgent' => false,
                'urgency_label' => 'محادثة عيادة',
                'has_attachment' => (int) $conversation->attachments_count > 0,
                'attachment_label' => (int) $conversation->attachments_count > 0 ? 'مرفقات طبية' : null,
                'last_sender' => 'patient',
            ])->values()->all();

            $selected = $rows->first();
            $selectedData = null;
            if ($selected) {
                $selectedData = [
                    'id' => (string) $selected->id,
                    'patient_id' => (int) $selected->patient_id,
                    'parent_name' => $selected->patient?->name ?? 'مريض',
                    'patient_name' => $selected->patient?->name ?? 'مريض',
                    'parent_phone' => $selected->patient?->phone,
                    'child_name' => $selected->patient?->name ?? 'مريض',
                    'child_age' => $selected->patient?->age ? $selected->patient->age.' سنة' : null,
                    'child_weight' => null,
                    'known_allergy' => null,
                    'messages' => $this->formatInboxMessages($selected->messages()->orderBy('created_at')->get()),
                    'quick_replies' => [
                        'أهلاً بك، كيف يمكنني مساعدتك اليوم؟',
                        'يرجى إرسال التحاليل السابقة والروشتة الحالية.',
                        'تم الاطلاع، الحالة مستقرة ومتابعة العلاج ضرورية.',
                        'ننصح بالحضور للعيادة لإجراء فحص سريري عاجل.',
                    ],
                ];
            }

            return [
                'clinic_id' => $clinic->id,
                'unread_total' => $rows->sum(fn ($conversation) => (int) ($conversation->unread_count ?? 0)),
                'active_chats_count' => $rows->count(),
                'is_pediatric' => $isPediatric,
                'conversations' => $conversations,
                'selected_chat' => $selectedData,
            ];
        }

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
        } elseif ($specialtySlug === 'gynecology') {
            $conversations = [
                [
                    'id' => 'chat_1',
                    'patient_id' => 12,
                    'parent_name' => 'أمل محمود الشربيني (الشهر السابع)',
                    'patient_name' => 'أمل محمود الشربيني',
                    'child_name' => 'أمل محمود (#12)',
                    'avatar' => 'adult_female',
                    'last_message' => 'يا دكتورة حركة البيبي كانت هادية الصبح، بس بعد ما أكلت وبدأت أعد لقيت 10 حركات، هل كده طبيعي؟',
                    'time' => 'منذ 10 دقائق',
                    'unread' => 2,
                    'is_urgent' => false,
                    'urgency_label' => 'اطمئنان حركة الجنين',
                    'has_attachment' => false,
                    'attachment_label' => null,
                    'last_sender' => 'parent',
                ],
                [
                    'id' => 'chat_2',
                    'patient_id' => 13,
                    'parent_name' => 'نهلة عبد الله القاضي (الأسبوع 31)',
                    'patient_name' => 'نهلة عبد الله القاضي',
                    'child_name' => 'نهلة القاضي (#13)',
                    'avatar' => 'adult_female',
                    'last_message' => 'مساء الخير يا دكتورة، بعت لحضرتك نتيجة فحص سكر الدم الصائم وبعد الأكل بساعتين.',
                    'time' => 'منذ 35 دقيقة',
                    'unread' => 1,
                    'is_urgent' => false,
                    'urgency_label' => 'نتائج تحاليل السكر',
                    'has_attachment' => true,
                    'attachment_label' => 'تقرير معمل (PDF)',
                    'last_sender' => 'parent',
                ],
                [
                    'id' => 'chat_3',
                    'patient_id' => 14,
                    'parent_name' => 'مريم عادل حسني (الأسبوع 10)',
                    'patient_name' => 'مريم عادل حسني',
                    'child_name' => 'مريم حسني (#14)',
                    'avatar' => 'adult_female',
                    'last_message' => 'يا دكتورة هل ممكن أخد جافيسكون مع نافيدوكسين لو في حموضة وحرقان بالمعدة؟',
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
                'patient_id' => 12,
                'parent_name' => 'أمل محمود الشربيني',
                'patient_name' => 'أمل محمود الشربيني',
                'parent_phone' => '01012345678',
                'child_name' => 'أمل محمود',
                'child_age' => '29 سنة',
                'child_weight' => '68 كجم',
                'known_allergy' => 'حمل الأسبوع 28 • لا توجد حساسيات مسجلة',
                'messages' => array_merge([
                    [
                        'sender' => 'parent',
                        'time' => '07:15 م',
                        'type' => 'text',
                        'text' => 'مساء الخير يا دكتورة سارة، طمنيني حركة الجنين كانت قليلة شوية النهاردة الصبح وقلقت.',
                    ],
                    [
                        'sender' => 'doctor',
                        'time' => '07:20 م',
                        'type' => 'text',
                        'text' => 'أهلاً بكِ أمل. تناولي وجبة خفيفة مع عصير طازج واستلقي على جانبك الأيسر، وابدئي بالعد.. الطبيعي لا يقل عن 10 حركات خلال ساعتين.',
                    ],
                    [
                        'sender' => 'parent',
                        'time' => '07:23 م',
                        'type' => 'text',
                        'text' => 'الحمد لله يا دكتورة بعد العصير ونمت على جنبي حسيت بالحركة وبدأت أعد وعدت الـ 10 حركات، ألف شكر ليكي.',
                    ],
                ], $this->getClinicState('chat_conversation_chat_1', [])),
                'quick_replies' => [
                    'الحمد لله، الحركة طبيعية جداً ومطمئنة، واصلي الاستلقاء على الجانب الأيسر.',
                    'في حال قلّت الحركة عن 10 حركات في 12 ساعة تواصلي معي فوراً.',
                    'لا تنسي موعد الفحص وسماع نبض الجنين في العيادة الأسبوع القادم.',
                    'سأبدأ معكِ مكالمة فيديو سريعة الآن للاطمئنان.',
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

    public function getChatConversationMessages(int $conversationId): array
    {
        $clinic = $this->getActiveClinic();
        $staff = $this->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        $chatService = app(\Modules\Chat\Services\ChatService::class);
        abort_unless($chatService->canAccess($conversation, $staff), 403);
        $chatService->markAsRead($conversation, $staff);

        return $this->formatInboxMessages($conversation->messages()->orderBy('created_at')->get());
    }

    private function formatInboxMessages($messages): array
    {
        return $messages->map(fn ($message) => [
            'id' => (int) $message->id,
            'sender' => $message->sender_type === 'staff' ? 'doctor' : 'parent',
            'type' => $message->type,
            'text' => $message->message,
            'filename' => $message->file_name,
            'filesize' => $message->file_size,
            'duration' => $message->duration,
            'attachment_url' => $message->attachment_path
                ? route('mobile.doctor-admin.chat.attachment', [$message->chat_conversation_id, $message->id, 'inline' => 1])
                : null,
            'time' => $message->created_at?->translatedFormat('h:i A'),
        ])->values()->all();
    }

    public function getQAManagementData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $specialtySlug = $caps['specialty_slug'];

        $clinic = $this->getActiveClinic();
        if ($clinic && tenant()?->id !== $clinic->id) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {
            }
        }

        $hasQaTables = false;
        try {
            $hasQaTables = \Illuminate\Support\Facades\Schema::hasTable('qa_questions')
                || \Illuminate\Support\Facades\Schema::connection(config('tenancy.tenant_connection', 'tenant'))->hasTable('qa_questions');
        } catch (\Throwable $e) {
        }

        if ($clinic && $hasQaTables) {
            $pendingRows = \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('status', 'pending')
                ->with(['patient', 'category'])
                ->latest()
                ->get();
            $publishedRows = \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('is_published', true)
                ->with('category')
                ->latest('published_at')
                ->get();
            $categories = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->pluck('name')
                ->prepend('الكل')
                ->values()
                ->all();

            return [
                'unanswered_count' => $pendingRows->count(),
                'published_count' => $publishedRows->count(),
                'is_pediatric' => $isPediatric,
                'categories' => $categories,
                'pending_questions' => $pendingRows->map(fn ($question) => [
                    'id' => (string) $question->id,
                    'patient_name' => $question->is_anonymous ? 'مريض' : ($question->patient?->name ?? 'مريض'),
                    'mother_name' => $question->is_anonymous ? 'مريض' : ($question->patient?->name ?? 'مريض'),
                    'patient_info' => $question->patient?->age ? 'العمر: '.$question->patient->age.' سنة' : 'بيانات المريض غير مكتملة',
                    'child_info' => $question->patient?->age ? 'العمر: '.$question->patient->age.' سنة' : 'بيانات المريض غير مكتملة',
                    'category' => $question->category?->name ?? 'استفسار عام',
                    'time' => $question->created_at?->diffForHumans(),
                    'question' => $question->question,
                    'details' => $question->details,
                    'suggested_answer' => $question->answer ?? '',
                ])->values()->all(),
                'published_faqs' => $publishedRows->map(fn ($question) => [
                    'id' => 'FAQ-'.$question->id,
                    'raw_id' => $question->id,
                    'question' => $question->question,
                    'answer' => $question->answer,
                    'views' => (int) $question->views_count,
                    'likes' => (int) $question->likes_count,
                    'is_featured' => false,
                    'is_published' => (bool) $question->is_published,
                    'category' => $question->category?->name,
                ])->values()->all(),
            ];
        }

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
            $categories = match ($specialtySlug) {
                'gynecology' => ['الكل', 'متابعة الحمل والسونار', 'سكري وضغط الحمل', 'تغذية ومكملات الحامل', 'الرضاعة وما بعد الولادة'],
                'dentistry' => ['الكل', 'علاج الجذور والعصب', 'تقويم وزراعة', 'تبييض وتنظيف', 'جراحة الفم واللثة'],
                'psychiatry' => ['الكل', 'القلق ونوبات الهلع', 'الاكتئاب والمزاج', 'النوم والأرق', 'العلاج السلوكي'],
                default => ['الكل', 'ضغط الدم والقلب', 'السكري والأيض', 'الجهاز الهضمي', 'الفحوصات الشاملة'],
            };

            $pending = match ($specialtySlug) {
                'gynecology' => [
                    [
                        'id' => 'QA-GYN-101',
                        'mother_name' => 'أمل محمود الشربيني',
                        'patient_name' => 'أمل محمود الشربيني',
                        'child_info' => 'العمر: 29 سنة • حمل الأسبوع 28',
                        'patient_info' => 'العمر: 29 سنة • حمل الأسبوع 28',
                        'category' => 'متابعة الحمل والسونار',
                        'time' => 'منذ ساعتين',
                        'question' => 'يا دكتورة هل نوم الحامل على الظهر في الشهر السابع بيأثر فعلاً على تدفق الدم للجنين؟ وما هو الوضع المثالي؟',
                        'suggested_answer' => 'نعم يا أمل، الاستلقاء على الظهر لفترات طويلة في الثلث الثالث يضغط بالرحم على الوريد الأجوف السفلي ويقلل التروية الدموية للمشيمة. الوضعية المثالية والموصى بها طبياً هي النوم على الجانب الأيسر مع وضع وسادة مريحة بين الركبتين.',
                    ],
                    [
                        'id' => 'QA-GYN-102',
                        'mother_name' => 'نهلة عبد الله القاضي',
                        'patient_name' => 'نهلة عبد الله القاضي',
                        'child_info' => 'العمر: 33 سنة • سكري الحمل',
                        'patient_info' => 'العمر: 33 سنة • سكري الحمل',
                        'category' => 'سكري وضغط الحمل',
                        'time' => 'منذ 4 ساعات',
                        'question' => 'هل سكري الحمل بيستمر بعد الولادة؟ وإيه هي مواعيد التحاليل التأكيدية بعد الولادة؟',
                        'suggested_answer' => 'في معظم الحالات يختفي سكري الحمل تلقائياً بعد خروج المشيمة والولادة بأيام معدودة. ومع ذلك، نوصي دائماً بإجراء تحليل تحمل الجلوكوز بعد 6 إلى 12 أسبوعاً من الولادة للتأكد التام من عودة سكر الدم للمعدل الطبيعي.',
                    ],
                ],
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

            $faqs = match ($specialtySlug) {
                'gynecology' => [
                    [
                        'id' => 'FAQ-01',
                        'question' => 'ما هي أعراض طوارئ الحمل التي تستدعي التوجه الفوري للمستشفى؟',
                        'answer' => 'نزول قطرات دم أو نزيف، نزول سوائل مائية مفاجئة، صداع شديد مستمر مصحوب بزغللة بالعين وتورم مفاجئ بالوجه، أو انخفاض ملحوظ في حركة الجنين (أقل من 10 حركات في 12 ساعة).',
                        'views' => 480,
                        'likes' => 125,
                        'is_featured' => true,
                    ],
                    [
                        'id' => 'FAQ-02',
                        'question' => 'ما هي الفيتامينات الأساسية الواجب الالتزام بها خلال فترات الحمل المختلفة؟',
                        'answer' => 'حمض الفوليك في الشهور الثلاثة الأولى لمنع تشوهات الأنبوب العصبي، ويليه الحديد والكالسيوم وفيتامين د وأوميجا 3 بدءاً من الشهر الرابع بفاصل ساعتين بين الكالسيوم والحديد لضمان أفضل امتصاص.',
                        'views' => 610,
                        'likes' => 190,
                        'is_featured' => true,
                    ],
                ],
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

        if (! $found) {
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
                                if ($sent) {
                                    $pushDispatchedCount++;
                                }
                            } catch (\Throwable $e) {
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Vaccine reminders push failed: '.$e->getMessage());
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

    public function sendBroadcast(string $title, string $message, string $sentTo = 'patients'): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = $clinic?->id ?? 1;
        $dispatchedCount = 0;
        $failedCount = 0;
        $totalTargeted = 0;

        // Normalize audience key and human label
        $targetAudienceKey = 'patients';
        $audienceLabel = 'جميع المرضى';

        if (in_array($sentTo, ['infants', 'under5', 'children_under_5', 'تحت سن 5', 'الرضع'], true)) {
            $targetAudienceKey = 'infants';
            $audienceLabel = 'الأطفال تحت سن 5';
        } elseif (in_array($sentTo, ['nurse', 'nurses', 'تمريض', 'طاقم التمريض'])) {
            $targetAudienceKey = 'nurse';
            $audienceLabel = 'طاقم التمريض';
        } elseif (in_array($sentTo, ['secretary', 'secretaries', 'سكرتاريا', 'السكرتارية', 'طاقم السكرتاريا'])) {
            $targetAudienceKey = 'secretary';
            $audienceLabel = 'طاقم السكرتاريا';
        } else {
            $targetAudienceKey = 'patients';
            $audienceLabel = 'جميع المرضى';
        }

        $tokens = [];
        $pushService = class_exists(\Modules\Notification\Services\PushNotificationService::class)
            ? app(\Modules\Notification\Services\PushNotificationService::class)
            : (class_exists(\App\Services\PushNotificationService::class) ? app(\App\Services\PushNotificationService::class) : null);

        try {
            if ($targetAudienceKey === 'infants') {
                $patients = \App\Models\Patient::where('clinic_id', $clinicId)->get()
                    ->filter(function ($patient) {
                        $age = $patient->age;
                        if ($age === null && $patient->birth_date) {
                            $age = Carbon::parse($patient->birth_date)->age;
                        }

                        return $age !== null && (int) $age < 5;
                    })->values();
                $totalTargeted = $patients->count();
                $patientIds = $patients->pluck('id')->toArray();
                if ($pushService && ! empty($patientIds)) {
                    $tokens = $pushService->getPatientTokens($patientIds);
                }
            } elseif ($targetAudienceKey === 'nurse') {
                $staff = \App\Models\ClinicStaff::where('clinic_id', $clinicId)
                    ->where('staff_type', 'nurse')
                    ->where('is_active', true)
                    ->get();
                $totalTargeted = $staff->count();
                $staffIds = $staff->pluck('id')->toArray();
                if ($pushService && ! empty($staffIds)) {
                    $tokens = $pushService->getStaffTokens($staffIds);
                }
            } elseif ($targetAudienceKey === 'secretary') {
                $staff = \App\Models\ClinicStaff::where('clinic_id', $clinicId)
                    ->where('staff_type', 'secretary')
                    ->where('is_active', true)
                    ->get();
                $totalTargeted = $staff->count();
                $staffIds = $staff->pluck('id')->toArray();
                if ($pushService && ! empty($staffIds)) {
                    $tokens = $pushService->getStaffTokens($staffIds);
                }
            } else {
                $patients = \App\Models\Patient::where('clinic_id', $clinicId)->get();
                $totalTargeted = $patients->count();
                $patientIds = $patients->pluck('id')->toArray();
                if ($pushService && ! empty($patientIds)) {
                    $tokens = $pushService->getPatientTokens($patientIds);
                }
            }

            $tokens = array_values(array_filter(array_unique($tokens)));

            if ($pushService && ! empty($tokens)) {
                $sent = $pushService->send(
                    $tokens,
                    $title,
                    $message,
                    [
                        'type' => 'clinic_broadcast',
                        'clinic_id' => (string) $clinicId,
                        'target_audience' => $targetAudienceKey,
                    ]
                );
                if ($sent) {
                    $dispatchedCount = count($tokens);
                } else {
                    $failedCount = count($tokens);
                }
            }

            // Also save into patient in-app notifications if targeting patients
            if ($targetAudienceKey === 'patients' && isset($patients)) {
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                        foreach ($patients as $p) {
                            \Modules\Notification\Models\MobilePatientNotification::create([
                                'clinic_id' => $clinicId,
                                'patient_id' => $p->id,
                                'type' => 'clinic_broadcast',
                                'title' => $title,
                                'message' => $message,
                                'icon' => 'campaign',
                                'color' => 'primary',
                                'action_url' => '/mobile/home',
                                'action_label' => 'العيادة',
                            ]);
                        }
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Failed saving in-app notification: '.$e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Broadcast notification query/dispatch error: '.$e->getMessage());
        }

        $newBroadcast = [
            'title' => $title,
            'description' => $message,
            'sent_to' => $audienceLabel,
            'target_audience' => $targetAudienceKey,
            'date' => 'اليوم - '.Carbon::now()->format('H:i'),
            'dispatched_count' => $dispatchedCount,
            'failed_count' => $failedCount,
            'target_count' => $totalTargeted,
        ];

        $historyData = $this->getClinicState('broadcast_history', ['recent_broadcasts' => []]);
        if (! isset($historyData['recent_broadcasts']) || ! is_array($historyData['recent_broadcasts'])) {
            $historyData['recent_broadcasts'] = [];
        }
        array_unshift($historyData['recent_broadcasts'], $newBroadcast);
        $this->setClinicState('broadcast_history', $historyData);

        // Also sync with cache key for direct API queries
        \Illuminate\Support\Facades\Cache::put("clinic_{$clinicId}_broadcast_history", array_slice($historyData['recent_broadcasts'], 0, 30), now()->addDays(30));

        $this->logAction(
            'broadcast_sent',
            "إرسال إشعار جماعي بعنوان: '{$title}' للمستهدفين: ({$audienceLabel}) - استهدف {$totalTargeted} (أجهزة مسجلة: ".count($tokens)."، تم الإرسال: {$dispatchedCount})."
        );

        $isSuccess = true;
        $messageResult = 'تم إرسال الإشعار الجماعي بنجاح.';

        return [
            'success' => $isSuccess,
            'message' => $messageResult,
            'sent' => $dispatchedCount,
            'failed' => $failedCount,
            'total' => $totalTargeted,
            'tokens_count' => count($tokens),
            'dispatched_count' => $dispatchedCount,
            'failed_count' => $failedCount,
            'targeted_count' => $totalTargeted,
            'target_audience' => $targetAudienceKey,
            'audience_label' => $audienceLabel,
            'data' => $this->getBroadcastData(),
        ];
    }

    public function saveBranding(array $input, $logoFile = null): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic) {
            $identityChanged = false;

            if ($logoFile) {
                $uploadService = app(FileUploadService::class);
                if ($clinic->logo) {
                    $uploadService->delete($clinic->logo);
                }
                $clinic->logo = $uploadService->upload($logoFile, 'clinics/logos');
                $identityChanged = true;
            }

            if (! empty($input['clinic_name']) && $input['clinic_name'] !== $clinic->name) {
                $clinic->name = $input['clinic_name'];
                $identityChanged = true;
            }
            if (array_key_exists('tagline', $input) && $input['tagline'] !== $clinic->description) {
                $clinic->description = $input['tagline'];
            }
            if (! empty($input['primary_color']) && $input['primary_color'] !== $clinic->primary_color) {
                $clinic->primary_color = $input['primary_color'];
                $identityChanged = true;
            }
            if (isset($input['secondary_color']) && $input['secondary_color'] !== $clinic->secondary_color) {
                $clinic->secondary_color = $input['secondary_color'];
                $identityChanged = true;
            }

            if ($identityChanged) {
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
                    $clinicApp = ClinicApp::where('clinic_id', $clinic->id)->first();
                    if ($clinicApp) {
                        $clinicApp->update([
                            'app_name' => $clinic->name,
                            'primary_color' => $clinic->primary_color,
                            'secondary_color' => $clinic->secondary_color,
                            'icon' => $clinic->logo ?: $clinicApp->icon,
                        ]);
                    }
                }

                if ($clinic->app_store_status === 'published') {
                    $clinic->app_store_status = 'needs_update';
                }
                if ($clinic->google_play_status === 'published') {
                    $clinic->google_play_status = 'needs_update';
                }
            }

            $clinic->save();

            // Clear all relevant caches for mobile and API consumers
            \Illuminate\Support\Facades\Cache::forget("doctor_hub_c{$clinic->id}_branding_data");
            \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_{$clinic->id}");
            \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_{$clinic->id}_0");
            \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_{$clinic->id}_1");
            if (! empty($clinic->slug)) {
                \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
            }
            \Illuminate\Support\Facades\Cache::forget("clinic_{$clinic->id}_features_matrix");
            \Illuminate\Support\Facades\Cache::forget("clinic_{$clinic->id}_active_features");
        }

        $branding = $this->getBrandingData();
        $this->setClinicState('branding_data', $branding);

        $this->logAction(
            'branding_updated',
            'تحديث هوية وألوان العيادة في واجهة الموبايل وتطبيق المرضى ومزامنة إعدادات المتاجر.'
        );

        return [
            'success' => true,
            'message' => 'تم حفظ وتطبيق هوية وألوان العيادة بنجاح 🎨',
            'data' => $branding,
        ];
    }

    public function saveFeaturesToggle(array $input): array
    {
        $clinic = $this->getActiveClinic();

        foreach ($this->featureKeyMap as $frontKey => $systemKey) {
            if ($clinic && isset($input[$frontKey]) && $this->clinicHasSystemFeature($systemKey, $clinic)) {
                $isActive = filter_var($input[$frontKey], FILTER_VALIDATE_BOOLEAN);
                $this->setClinicFeatureIsActive($systemKey, $isActive, $clinic);
            }
        }

        $current = $this->getFeaturesToggleData();

        foreach ($current['sections'] as &$sec) {
            foreach ($sec['features'] as &$feat) {
                $key = $feat['key'];
                if (isset($input[$key])) {
                    $feat['enabled'] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
                }
            }
        }
        unset($feat, $sec);

        $this->setClinicState('features_toggle', $current);

        $this->logAction(
            'features_toggle_updated',
            'تحديث مصفوفة تفعيل وتعطيل ميزات التطبيق للعيادة: '.($clinic?->name ?? '')
        );

        return [
            'success' => true,
            'message' => 'تم حفظ وتحديث إعدادات ميزات التطبيق بنجاح ⚙️',
            'data' => $current,
        ];
    }

    public function replyQA(string|int $id, string $answer, bool $publish = true): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && tenant()?->id !== $clinic->id) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {
            }
        }
        $doctor = $this->getActiveDoctor();

        $hasQaTables = false;
        try {
            $hasQaTables = \Illuminate\Support\Facades\Schema::hasTable('qa_questions')
                || \Illuminate\Support\Facades\Schema::connection(config('tenancy.tenant_connection', 'tenant'))->hasTable('qa_questions');
        } catch (\Throwable $e) {
        }

        if ($clinic && $hasQaTables) {
            $rawId = preg_replace('/^QA-/', '', (string) $id);
            $question = is_numeric($rawId)
                ? \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->whereKey((int) $rawId)
                    ->where('status', 'pending')
                    ->first()
                : null;
            if (! $question) {
                return ['success' => false, 'message' => 'السؤال غير موجود أو تمت الإجابة عليه مسبقاً.', 'error_code' => 404];
            }

            $question->update([
                'answer' => $answer,
                'status' => 'answered',
                'is_published' => (bool) $publish,
                'published_at' => $publish ? now() : null,
                'doctor_id' => $doctor?->id ?? $question->doctor_id,
            ]);
            $this->logAction('qa_replied', "تم الرد على السؤال {$question->id}.");

            return [
                'success' => true,
                'message' => $publish ? 'تم اعتماد الرد الطبي ونشره في بنك الأسئلة الشائعة بنجاح.' : 'تم اعتماد الرد الطبي وإرساله للمريض بنجاح دون نشر.',
                'data' => $this->getQAManagementData(),
            ];
        }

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
        if ($publish) {
            $data['published_count']++;
            array_unshift($data['published_faqs'], [
                'id' => 'FAQ-'.time(),
                'raw_id' => time(),
                'question' => $answeredQ['question'],
                'answer' => $answer,
                'views' => 1,
                'likes' => 0,
                'is_featured' => true,
                'is_published' => true,
            ]);
        }

        $this->setClinicState('qa_data', $data);

        $this->logAction(
            'qa_replied',
            "إرسال رد طبي معتمد على السؤال رقم {$id}."
        );

        return [
            'success' => true,
            'message' => $publish ? 'تم اعتماد الرد الطبي ونشره في بنك الأسئلة الشائعة بنجاح.' : 'تم اعتماد الرد الطبي وإرساله للمريض بنجاح دون نشر.',
            'data' => $data,
        ];
    }

    public function togglePublishQA(string|int $id, ?bool $publish = null): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && tenant()?->id !== $clinic->id) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {
            }
        }

        $hasQaTables = false;
        try {
            $hasQaTables = \Illuminate\Support\Facades\Schema::hasTable('qa_questions')
                || \Illuminate\Support\Facades\Schema::connection(config('tenancy.tenant_connection', 'tenant'))->hasTable('qa_questions');
        } catch (\Throwable $e) {
        }

        if ($clinic && $hasQaTables) {
            $rawId = preg_replace('/^FAQ-/', '', (string) $id);
            $question = is_numeric($rawId)
                ? \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->whereKey((int) $rawId)
                    ->first()
                : null;

            if (! $question) {
                return ['success' => false, 'message' => 'السؤال غير موجود.', 'error_code' => 404];
            }

            $newState = $publish !== null ? (bool) $publish : ! $question->is_published;
            $question->update([
                'is_published' => $newState,
                'published_at' => $newState ? ($question->published_at ?? now()) : null,
            ]);

            return [
                'success' => true,
                'message' => $newState ? 'تم نشر السؤال في بنك الأسئلة الشائعة.' : 'تم إلغاء نشر السؤال من بنك الأسئلة الشائعة.',
                'is_published' => $newState,
                'data' => $this->getQAManagementData(),
            ];
        }

        $data = $this->getQAManagementData();

        return [
            'success' => true,
            'message' => 'تم تحديث حالة النشر.',
            'data' => $data,
        ];
    }

    public function updateAnswer(string|int $id, string $answer): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && tenant()?->id !== $clinic->id) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {
            }
        }

        $hasQaTables = false;
        try {
            $hasQaTables = \Illuminate\Support\Facades\Schema::hasTable('qa_questions')
                || \Illuminate\Support\Facades\Schema::connection(config('tenancy.tenant_connection', 'tenant'))->hasTable('qa_questions');
        } catch (\Throwable $e) {
        }

        if ($clinic && $hasQaTables) {
            $rawId = preg_replace('/^FAQ-/', '', (string) $id);
            $question = is_numeric($rawId)
                ? \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->whereKey((int) $rawId)
                    ->first()
                : null;

            if (! $question) {
                return ['success' => false, 'message' => 'السؤال غير موجود.', 'error_code' => 404];
            }

            $question->update([
                'answer' => $answer,
            ]);

            return [
                'success' => true,
                'message' => 'تم تعديل الإجابة الطبية بنجاح.',
                'data' => $this->getQAManagementData(),
            ];
        }

        $data = $this->getQAManagementData();
        foreach ($data['published_faqs'] as &$faq) {
            if ($faq['id'] == $id || ($faq['raw_id'] ?? null) == $id) {
                $faq['answer'] = $answer;
                break;
            }
        }
        $this->setClinicState('qa_data', $data);

        return [
            'success' => true,
            'message' => 'تم تعديل الإجابة الطبية بنجاح.',
            'data' => $data,
        ];
    }

    public function storeQA(array $input): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && tenant()?->id !== $clinic->id) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {
            }
        }
        $doctor = $this->getActiveDoctor();

        $hasQaTables = false;
        try {
            $hasQaTables = \Illuminate\Support\Facades\Schema::hasTable('qa_questions')
                || \Illuminate\Support\Facades\Schema::connection(config('tenancy.tenant_connection', 'tenant'))->hasTable('qa_questions');
        } catch (\Throwable $e) {
        }

        if (class_exists(\Modules\Patient\Models\QaQuestion::class) && $hasQaTables) {
            try {
                $catId = null;
                if (! empty($input['category'])) {
                    $cat = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()
                        ->where('clinic_id', $clinic?->id)
                        ->where(function ($q) use ($input) {
                            $q->where('name', $input['category'])
                                ->orWhere('slug', $input['category']);
                        })
                        ->first();
                    $catId = $cat?->id;
                } elseif (! empty($input['category_id'])) {
                    $catId = (int) $input['category_id'];
                }

                \Modules\Patient\Models\QaQuestion::create([
                    'clinic_id' => $clinic?->id,
                    'doctor_id' => $doctor?->id,
                    'category_id' => $catId,
                    'question' => $input['question'],
                    'answer' => $input['answer'],
                    'status' => 'answered',
                    'is_published' => true,
                    'is_anonymous' => true,
                    'published_at' => now(),
                    'views_count' => 0,
                    'likes_count' => 0,
                ]);
                $this->logAction('qa_created', 'إضافة سؤال وإجابة جديدة لبنك المعرفة الطبي.');

                return [
                    'success' => true,
                    'message' => 'تمت إضافة السؤال الطبي ونشره في بنك المعرفة بنجاح.',
                    'data' => $this->getQAManagementData(),
                ];
            } catch (\Throwable $e) {
            }
        }

        $data = $this->getQAManagementData();
        array_unshift($data['published_faqs'], [
            'id' => 'FAQ-'.time(),
            'raw_id' => time(),
            'question' => $input['question'],
            'answer' => $input['answer'],
            'views' => 0,
            'likes' => 0,
            'is_featured' => true,
            'is_published' => true,
            'category' => $input['category'] ?? null,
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
        $staff = $this->getActiveChatStaff();
        $messageText = trim((string) ($input['message'] ?? ''));
        $attachment = $input['attachment'] ?? null;
        $type = $input['type'] ?? ($attachment ? 'attachment' : 'text');

        if (! $clinic || ! $staff || (int) $staff->clinic_id !== (int) $clinic->id) {
            return ['success' => false, 'message' => 'لا يوجد مستخدم مصرح له بإرسال رسائل لهذه العيادة.', 'error_code' => 403];
        }

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->find((int) ($input['chat_id'] ?? 0));
        if (! $conversation) {
            return ['success' => false, 'message' => 'المحادثة المحددة غير موجودة في هذه العيادة.', 'error_code' => 404];
        }

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        abort_unless($chatService->canAccess($conversation, $staff), 403);
        try {
            $attachmentPath = $input['attachment_path'] ?? null;
            $fileName = $input['file_name'] ?? null;
            $fileSize = $input['file_size'] ?? null;
            if (! $attachment && ! empty($input['attachment_data'])) {
                $dataUrl = (string) $input['attachment_data'];
                if (str_contains($dataUrl, ';base64,')) {
                    [$header, $base64Payload] = explode(';base64,', $dataUrl, 2);
                    $mimeType = strtolower(explode(';', str_replace('data:', '', $header))[0] ?: 'application/octet-stream');
                } else {
                    $base64Payload = $dataUrl;
                    $mimeType = 'application/octet-stream';
                }
                $decodedData = base64_decode($base64Payload, true);
                if ($decodedData === false || $decodedData === '') {
                    return ['success' => false, 'message' => 'تعذر قراءة الملف المرفق.', 'error_code' => 422];
                }
                $fileBytes = strlen($decodedData);
                if ($fileBytes > 25 * 1024 * 1024) {
                    return ['success' => false, 'message' => 'حجم الملف يجب ألا يتجاوز 25 ميجابايت.', 'error_code' => 422];
                }

                $fileName = basename(trim((string) ($input['attachment_name'] ?? 'attachment')));
                $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'm4a', 'mp4', 'mov', 'avi', 'mkv', 'wav', 'ogg', 'oga', 'aac', '3gp', '3gpp', 'amr', 'webm', 'weba'];
                if (! in_array($extension, $allowedExtensions, true)) {
                    return ['success' => false, 'message' => 'صيغة الملف المرفق غير مدعومة.', 'error_code' => 422];
                }

                if (str_starts_with($mimeType, 'video/')) {
                    $type = 'video';
                } elseif (str_starts_with($mimeType, 'audio/')) {
                    $type = 'voice';
                }
                $folder = $type === 'voice' ? 'chat/voices' : 'chat/attachments';
                $storedName = \Illuminate\Support\Str::random(40).'.'.$extension;
                $attachmentPath = $folder.'/'.$storedName;
                \Illuminate\Support\Facades\Storage::disk('public')->put($attachmentPath, $decodedData);
                \Illuminate\Support\Facades\Storage::disk('local')->put($attachmentPath, $decodedData);
                $fileSize = $fileBytes >= 1048576
                    ? number_format($fileBytes / 1048576, 2).' MB'
                    : number_format($fileBytes / 1024, 1).' KB';
            }

            $result = $chatService->sendMessage($conversation, $staff, [
                'message' => $messageText ?: null,
                'type' => $type,
                'attachment' => $attachment,
                'attachment_path' => $attachmentPath,
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'duration' => $input['duration'] ?? null,
            ]);
        } catch (\Throwable $exception) {
            report($exception);

            return ['success' => false, 'message' => 'تعذر حفظ الرد في المحادثة.', 'error_code' => 503];
        }

        $this->logAction(
            'chat_message_sent',
            "إرسال رد عبر المحادثة رقم {$conversation->id} بواسطة {$staff->name}."
        );

        return [
            'success' => true,
            'message' => 'تم حفظ الرد وإرساله للمريض.',
            'db_saved' => true,
            'data' => $this->formatInboxMessages(collect([$result['data']]))[0],
        ];
    }

    public function updateOrderStatus(string $orderId, string $status): array
    {
        $allowedStatuses = ['confirmed', 'preparing', 'shipping', 'delivered', 'cancelled'];
        if (! in_array($status, $allowedStatuses, true)) {
            return ['success' => false, 'message' => 'حالة الطلب المحددة غير صالحة.', 'error_code' => 422];
        }
        $clinic = $this->getActiveClinic();
        if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('clinic_store_orders')) {
            $transitions = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['preparing', 'cancelled'],
                'preparing' => ['shipping', 'cancelled'],
                'shipping' => ['delivered'],
                'delivered' => [],
                'cancelled' => [],
            ];
            $order = \Illuminate\Support\Facades\DB::connection('tenant')->transaction(function () use ($clinic, $orderId, $status, $transitions) {
                $order = \Modules\Clinic\Models\StoreOrder::withoutGlobalScopes()->with('items')
                    ->where('clinic_id', $clinic->id)->where('order_number', $orderId)->lockForUpdate()->first();
                if (! $order) {
                    return null;
                }
                if (! in_array($status, $transitions[$order->status] ?? [], true)) {
                    return false;
                }
                if ($status === 'cancelled') {
                    foreach ($order->items as $item) {
                        if ($item->product_id) {
                            \Modules\Clinic\Models\StoreProduct::withoutGlobalScopes()
                                ->where('clinic_id', $clinic->id)->whereKey($item->product_id)->increment('stock', $item->quantity);
                        }
                    }
                }
                $order->update(['status' => $status]);

                return $order->fresh('items');
            });
            if ($order === null) {
                return ['success' => false, 'message' => "طلب المتجر رقم {$orderId} غير موجود أو تم حذفه مسبقاً.", 'error_code' => 404];
            }
            if ($order === false) {
                return ['success' => false, 'message' => 'لا يمكن نقل الطلب من حالته الحالية إلى الحالة المطلوبة.', 'error_code' => 422];
            }
            $this->logAction('store_order_updated', "تحديث حالة الطلب {$orderId} إلى '{$status}'.");

            return ['success' => true, 'message' => "تم تحديث حالة الطلب {$orderId}.", 'order' => $order->toArray()];
        }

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

        // Sync with patient session orders if active
        $patientOrders = session()->get('clinic_store_orders', []);
        foreach ($patientOrders as &$pOrd) {
            if ($pOrd['id'] === $orderId) {
                $pOrd['status'] = match ($status) {
                    'delivered' => 'تم التسليم',
                    'shipping' => 'خرج للشحن',
                    'cancelled' => 'ملغي',
                    default => 'قيد التجهيز',
                };
                break;
            }
        }
        session()->put('clinic_store_orders', $patientOrders);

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

        if (! $videoFile || ! $videoFile->isValid()) {
            return [
                'success' => false,
                'error_code' => 422,
                'message' => 'ملف الفيديو مطلوب ويجب أن يكون بتنسيق صالح (mp4, mov, webm).',
            ];
        }

        $branchId = ! empty($input['branch_id']) ? (int) $input['branch_id'] : null;
        if ($branchId && $clinic) {
            if (class_exists(\App\Models\Branch::class) && \Illuminate\Support\Facades\Schema::hasTable('branches')) {
                $branchExists = \App\Models\Branch::where('clinic_id', $clinic->id)->where('id', $branchId)->exists();
                if (! $branchExists) {
                    return [
                        'success' => false,
                        'error_code' => 422,
                        'message' => 'الفرع المحدد غير تابع لهذه العيادة.',
                    ];
                }
            }
        }

        $durationSeconds = isset($input['duration']) && (int) $input['duration'] > 0
            ? min(60, (int) $input['duration'])
            : 45;

        try {
            $videoPath = $videoFile->store('stories', 'public');
            if (! $videoPath) {
                throw new \Exception('فشل تخزين ملف الفيديو.');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Story video upload error: '.$e->getMessage());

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
                \Illuminate\Support\Facades\Log::error('Story DB record creation error: '.$e->getMessage());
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
        if (! $clinic) {
            return [
                'success' => false,
                'error_code' => 403,
                'message' => 'غير مصرح لك بإجراء هذه العملية.',
            ];
        }

        if (! class_exists(\App\Models\Story::class) || ! \Illuminate\Support\Facades\Schema::hasTable('stories')) {
            return [
                'success' => false,
                'error_code' => 404,
                'message' => 'جدول القصص غير متوفر.',
            ];
        }

        $story = \App\Models\Story::where('clinic_id', $clinic->id)->where('id', $id)->first();
        if (! $story) {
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
            \Illuminate\Support\Facades\Log::warning('Error deleting story file: '.$e->getMessage());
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

    public function storeCoupon(array $input): array
    {
        $clinic = $this->getActiveClinic();
        $code = strtoupper(trim($input['code']));
        $rawType = $input['type'] ?? 'fixed';
        $discountType = ($rawType === 'percent' || $rawType === 'percentage') ? 'percentage' : 'fixed';
        $rawVal = $input['value'] ?? $input['discount'] ?? 50.00;
        $discountValue = (float) filter_var((string) $rawVal, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        if ($discountValue <= 0) {
            $discountValue = 50.00;
        }
        $expiresAt = ! empty($input['expires']) ? \Carbon\Carbon::parse($input['expires']) : now()->addMonths(6);

        if ($clinic) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_coupons')) {
                    \App\Models\ClinicCoupon::updateOrCreate(
                        [
                            'clinic_id' => $clinic->id,
                            'code' => $code,
                        ],
                        [
                            'discount_type' => $discountType,
                            'discount_value' => $discountValue,
                            'expires_at' => $expiresAt,
                            'is_active' => true,
                        ]
                    );
                }
            } catch (\Throwable $e) {
            }
        }

        $formattedDiscount = $input['discount'] ?? ($discountType === 'percentage' ? "خصم {$discountValue}%" : "خصم {$discountValue} ج.م");

        $newCoupon = [
            'code' => $code,
            'discount' => $formattedDiscount,
            'used' => '0 مرة',
            'status' => 'نشط',
            'expires' => ! empty($input['expires']) ? \Carbon\Carbon::parse($input['expires'])->translatedFormat('d F Y') : '31 ديسمبر 2026',
            'type' => $discountType === 'percentage' ? 'percent' : 'fixed',
        ];

        $data = $this->getCouponsData();
        array_unshift($data['coupons'], $newCoupon);
        $this->setClinicState('coupons_data', $data);

        $this->logAction(
            'coupon_created',
            "إنشاء كود خصم ترويجي جديد: '{$code}' بقيمة: '{$formattedDiscount}'."
        );

        return [
            'success' => true,
            'message' => "تم إنشاء وتفعيل كود الخصم الجديد بنجاح ({$code}) 🎟️",
            'coupon' => $newCoupon,
        ];
    }
}
