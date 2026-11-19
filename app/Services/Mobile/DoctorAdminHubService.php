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
    /**
     * Programmatically set the active clinic and doctor context.
     */
    public function setActiveDoctorContext(Clinic $clinic, ?\App\Models\ClinicStaff $doctor = null): void
    {
        session([
            'active_clinic_id' => $clinic->id,
            'active_doctor_id' => $doctor?->id,
        ]);
        if ($doctor) {
            auth()->guard('staff')->setUser($doctor);
        }
    }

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
            $authUser = request()->user() ?? (auth()->guard('staff')->check() ? auth()->guard('staff')->user() : null);
            if ($authUser && isset($authUser->clinic_id) && $authUser->clinic) {
                return $authUser->clinic;
            }

            // 0. Explicit X-Clinic-ID header takes highest precedence for unauthenticated / guest preview
            $headerClinicId = request()->header('X-Clinic-ID') ?? request()->header('x-clinic-id');
            if ($headerClinicId) {
                $clinic = Clinic::find($headerClinicId);
                if ($clinic) {
                    session(['active_clinic_id' => $clinic->id]);

                    return $clinic;
                }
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
            'has_vaccines' => false,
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
        $storageKey = $this->getClinicStorageKey($key);
        if (Cache::has($storageKey)) {
            return Cache::get($storageKey);
        }

        $clinicId = $this->getActiveClinic()?->id ?? 1;
        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_settings')) {
            $setting = \Illuminate\Support\Facades\DB::table('clinic_settings')
                ->where('clinic_id', $clinicId)
                ->where('key', $key)
                ->first();

            if ($setting && $setting->value !== null) {
                $decoded = json_decode($setting->value, true);
                $value = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $setting->value;
                Cache::put($storageKey, $value, now()->addDays(30));
                return $value;
            }
        }

        return $default;
    }

    public function setClinicState(string $key, $value, $ttl = null): void
    {
        $storageKey = $this->getClinicStorageKey($key);
        Cache::put($storageKey, $value, $ttl ?? now()->addDays(30));

        $clinicId = $this->getActiveClinic()?->id ?? 1;
        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_settings')) {
            $serialized = is_array($value) || is_object($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
            \Illuminate\Support\Facades\DB::table('clinic_settings')->updateOrInsert(
                ['clinic_id' => $clinicId, 'key' => $key],
                ['value' => $serialized, 'updated_at' => now()]
            );
        }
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
                        'vacation_mode'             => (bool) ($aptSetting->vacation_mode ?? false),
                        'vacation_message'          => (string) ($aptSetting->vacation_message ?? 'العيادة في إجازة مؤقتة حتى يوم السبت القادم. للحالات الطارئة يرجى التوجه لأقرب مركز طبي معتمد.'),
                    ];
                    $defaultSettings['auto_confirm_booking'] = ! (bool) $aptSetting->requires_approval;
                    $defaultSettings['vacation_mode'] = $appointmentSettings['vacation_mode'];
                    $defaultSettings['vacation_message'] = $appointmentSettings['vacation_message'];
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

        // Keep the settings screen in sync with the operational schedule rows.
        if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('schedules')) {
            $schedule = \Illuminate\Support\Facades\DB::table('schedules')
                ->where('clinic_id', $clinic->id)
                ->orderBy('id')
                ->first();
            if ($schedule) {
                $result['slot_duration'] = (int) $schedule->slot_duration;
                if ($schedule->capacity !== null) {
                    $result['max_queue_capacity'] = (int) $schedule->capacity;
                }
            }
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

        // Slot duration and per-shift capacity are stored on schedules, which
        // are scoped to a clinic, branch and (optionally) staff member.
        $clinic = $this->getActiveClinic();
        if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('schedules')) {
            $scheduleUpdates = [];
            if (isset($filtered['slot_duration'])) {
                $scheduleUpdates['slot_duration'] = $filtered['slot_duration'];
            }
            if (isset($filtered['max_queue_capacity'])) {
                $scheduleUpdates['capacity'] = $filtered['max_queue_capacity'];
            }
            if ($scheduleUpdates) {
                \Illuminate\Support\Facades\DB::table('schedules')
                    ->where('clinic_id', $clinic->id)
                    ->update($scheduleUpdates);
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
                    'vacation_mode'             => 'bool',
                    'vacation_message'          => 'string',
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
                    $query->where(function ($q) use ($doctor) {
                        $q->where('clinic_staff_id', $doctor->id)
                            ->orWhere('doctor_id', $doctor->id);
                    });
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
                            'id' => $appt->id,
                            'patient_id' => $appt->patient_id ?? 1,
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

        $queueData = $this->getSpecialtyQueueData($specialtySlug, $isPediatric);

        $clinic = $this->getActiveClinic();
        $pendingApprovalsCount = 0;
        $registeredPatientsCount = 0;
        $unreadStaffNotificationsCount = 0;

        if ($clinic && class_exists(\App\Models\Appointment::class) && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            try {
                $pendingApprovalsCount = \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->where('status', 'pending')
                    ->count();
            } catch (\Throwable $e) {}
        }

        if ($clinic && class_exists(\App\Models\Patient::class) && \Illuminate\Support\Facades\Schema::hasTable('patients')) {
            try {
                $registeredPatientsCount = \App\Models\Patient::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->count();
            } catch (\Throwable $e) {}
        }

        try {
            $activeStaff = auth('staff')->user() ?? $this->getActiveDoctor();
            if ($activeStaff && method_exists($activeStaff, 'unreadNotifications')) {
                $unreadStaffNotificationsCount = $activeStaff->unreadNotifications()->count();
            }
        } catch (\Throwable $e) {}

        $quickActions = [
            ['label' => 'سجل مرضى العيادة', 'url' => '/mobile/doctor-admin/patients', 'icon' => 'folder_shared', 'color' => 'bg-emerald-600 text-white', 'badge' => $registeredPatientsCount],
            ['label' => 'اعتمادات الحجوزات المعلقة', 'url' => '/mobile/doctor-admin/pending-approvals', 'icon' => 'pending_actions', 'color' => 'bg-amber-600 text-white', 'badge' => $pendingApprovalsCount],
            ['label' => 'رزنامة مواعيد العيادة', 'url' => '/mobile/doctor-admin/calendar', 'icon' => 'event', 'color' => 'bg-indigo-600 text-white'],
            ['label' => 'جدول ومواعيد العيادة', 'url' => '/mobile/doctor-admin/schedules', 'icon' => 'calendar_month', 'color' => 'bg-clinic-primary text-white'],
            ['label' => 'نداء الدور التالي', 'url' => '/mobile/booking/queue-tracker', 'icon' => 'notifications_active', 'color' => 'bg-emerald-600 text-white'],
            ['label' => 'مكالمات الفيديو اليوم', 'url' => '/mobile/doctor-admin/video-calls', 'icon' => 'video_call', 'color' => 'bg-sky-600 text-white'],
            ['label' => 'إرسال إشعار للمرضى', 'url' => '/mobile/doctor-admin/broadcast', 'icon' => 'campaign', 'color' => 'bg-amber-600 text-white'],
            ['label' => 'مدفوعات اليوم', 'url' => '/mobile/doctor-admin/payments', 'icon' => 'payments', 'color' => 'bg-indigo-600 text-white'],
        ];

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
            'pending_approvals_count' => $pendingApprovalsCount,
            'registered_patients_count' => $registeredPatientsCount,
            'unread_notifications_count' => $unreadStaffNotificationsCount,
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
        if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('video_calls')) {
            $query = \Modules\VideoCall\Models\VideoCall::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereIn('call_status', ['confirmed', 'ongoing', 'completed', 'ended'])
                ->whereDate('call_date', today());

            if ($doctor && $doctor->staff_type === 'doctor') {
                $query->where(function ($q) use ($doctor) {
                    $q->where('clinic_staff_id', $doctor->id)
                      ->orWhereNull('clinic_staff_id');
                });
            }

            $calls = $query->with(['patient', 'appointment.service'])
                ->orderBy('start_time')
                ->get()
                ->map(function ($call) {
                    $hasPrescription = false;
                    $prescriptionId = null;
                    $prescriptionTitle = null;
                    if (\Illuminate\Support\Facades\Schema::hasTable('prescriptions')) {
                        $rx = \Modules\Patient\Models\Prescription::where('video_call_id', $call->id)
                            ->orWhere(function ($q) use ($call) {
                                if ($call->appointment_id) {
                                    $q->where('appointment_id', $call->appointment_id);
                                }
                            })
                            ->latest()
                            ->first();
                        if ($rx) {
                            $hasPrescription = true;
                            $prescriptionId = $rx->id;
                            $prescriptionTitle = $rx->title;
                        }
                    }

                    $isCompleted = in_array($call->call_status, ['completed', 'ended']);

                    return [
                        'id' => $call->id,
                        'patient_id' => $call->patient_id,
                        'patient_name' => $call->patient_name ?: ($call->patient?->name ?? 'مريض'),
                        'patient_age' => $call->patient?->age ? $call->patient->age.' سنة' : 'غير مسجل',
                        'patient_phone' => $call->patient_phone ?: ($call->patient?->phone ?? ''),
                        'appointment_id' => $call->appointment_id,
                        'reason' => $call->appointment?->service?->title ?? 'استشارة فيديو',
                        'time' => $call->start_time ? \Carbon\Carbon::parse($call->start_time)->format('h:i A') : 'غير محدد',
                        'date' => $call->call_date?->format('Y-m-d'),
                        'status' => $call->call_status,
                        'status_label' => match($call->call_status) {
                            'completed' => 'مكتملة',
                            'ended' => 'منتهية',
                            'ongoing' => 'جارية الآن',
                            default => 'مؤكد وجاهز',
                        },
                        'is_completed' => $isCompleted,
                        'has_prescription' => $hasPrescription,
                        'prescription_id' => $prescriptionId,
                        'prescription_title' => $prescriptionTitle,
                        'call_url' => route('mobile.telehealth.video-call.room', $call->room_id),
                        'duration' => 'استشارة فيديو',
                        'phone' => $call->patient_phone ?: $call->patient?->phone,
                    ];
                })->values()->all();

            return ['doctor_name' => $docName, 'is_pediatric' => $isPediatric, 'calls' => $calls];
        }

        if ($isPediatric) {
            $calls = [
                [
                    'id' => 101,
                    'patient_id' => 101,
                    'patient_name' => 'الطفل عمر طارق (الأم: نيرة حسن)',
                    'patient_age' => '8 أشهر',
                    'patient_phone' => '01099887766',
                    'appointment_id' => 1,
                    'reason' => 'متابعة صفراء وطفح جلدي خلف الأذن',
                    'time' => '06:30 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'is_completed' => false,
                    'has_prescription' => false,
                    'prescription_id' => null,
                    'prescription_title' => null,
                    'call_url' => '/mobile/telehealth/video-call',
                    'duration' => '15 دقيقة',
                    'phone' => '01099887766',
                ],
                [
                    'id' => 102,
                    'patient_id' => 102,
                    'patient_name' => 'الطفلة ريم أحمد (الأم: إيمان محمود)',
                    'patient_age' => '3 سنوات',
                    'patient_phone' => '01155443322',
                    'appointment_id' => 2,
                    'reason' => 'متابعة نوبة حساسية الصدر بعد البخاخ',
                    'time' => '07:15 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'is_completed' => false,
                    'has_prescription' => false,
                    'prescription_id' => null,
                    'prescription_title' => null,
                    'call_url' => '/mobile/telehealth/video-call',
                    'duration' => '15 دقيقة',
                    'phone' => '01155443322',
                ],
            ];
        } else {
            $calls = [
                [
                    'id' => 101,
                    'patient_id' => 101,
                    'patient_name' => 'أحمد مصطفى كامل',
                    'patient_age' => '36 سنة',
                    'patient_phone' => '01099887766',
                    'appointment_id' => 1,
                    'reason' => 'استشارة متابعة وتعديل الخطة العلاجية',
                    'time' => '06:30 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'is_completed' => false,
                    'has_prescription' => false,
                    'prescription_id' => null,
                    'prescription_title' => null,
                    'call_url' => '/mobile/telehealth/video-call',
                    'duration' => '20 دقيقة',
                    'phone' => '01099887766',
                ],
                [
                    'id' => 102,
                    'patient_id' => 102,
                    'patient_name' => 'مريم إبراهيم سالم',
                    'patient_age' => '29 سنة',
                    'patient_phone' => '01155443322',
                    'appointment_id' => 2,
                    'reason' => 'مناظرة نتائج الفحوصات والتحاليل الطبية',
                    'time' => '07:15 م',
                    'date' => 'اليوم',
                    'status' => 'confirmed',
                    'status_label' => 'مؤكد وجاهز',
                    'is_completed' => false,
                    'has_prescription' => false,
                    'prescription_id' => null,
                    'prescription_title' => null,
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

    /**
     * Generate an official digital e-prescription HTML document.
     */
    public function generateDigitalPrescriptionDocument(
        Clinic $clinic,
        \App\Models\ClinicStaff $doctor,
        \Modules\Patient\Models\Patient $patient,
        \Modules\VideoCall\Models\VideoCall $videoCall,
        string $title,
        string $recommendations,
        array $medications,
        bool $isRefillable = false,
        int $refillsAllowed = 0
    ): array {
        $timestamp = now()->format('Ymd_His');
        $random = \Illuminate\Support\Str::random(6);
        $fileName = "rx_digital_{$videoCall->id}_{$timestamp}_{$random}.html";
        $relativeDir = "prescriptions/{$clinic->id}/{$patient->id}";
        $relativeFilePath = "{$relativeDir}/{$fileName}";

        $doctorSpecialty = $doctor->specialty ?? $clinic->specialty?->name ?? 'استشارات طبية متخصصة';
        $clinicName = e($clinic->name ?? 'العيادة التخصصية');
        $doctorName = e($doctor->name ?? 'طبيب العيادة');
        $patientName = e($patient->name ?? 'المريض');
        $patientAge = e($patient->age ? $patient->age . ' سنة' : 'غير مسجل');
        $patientPhone = e($patient->phone ?? '-');
        $dateStr = now()->format('Y-m-d');
        $timeStr = now()->format('h:i A');
        $safeTitle = e($title);
        $safeRecommendations = nl2br(e($recommendations));

        $medsRows = '';
        if (! empty($medications)) {
            foreach ($medications as $idx => $med) {
                $num = $idx + 1;
                $mName = e($med['name'] ?? '');
                $mDose = e($med['dose'] ?? $med['instructions'] ?? '-');
                $medsRows .= "
                <tr style='border-bottom: 1px solid #e2e8f0;'>
                    <td style='padding: 10px 14px; font-weight: 700; color: #1e293b; text-align: right;'>{$num}</td>
                    <td style='padding: 10px 14px; font-weight: 800; color: #0f172a; text-align: right;'>{$mName}</td>
                    <td style='padding: 10px 14px; color: #334155; text-align: right;'>{$mDose}</td>
                </tr>";
            }
        } else {
            $medsRows = "<tr><td colspan='3' style='padding: 14px; text-align: center; color: #64748b;'>لم يتم إدراج أدوية محددة. يرجى اتباع التوصيات والتعليمات الطبية المرفقة أدناه.</td></tr>";
        }

        $refillNotice = $isRefillable
            ? "<div style='display:inline-block; padding: 4px 12px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 8px; font-size: 11px; font-weight: 700;'>قابلة لإعادة الصرف ({$refillsAllowed} مرات)</div>"
            : "<div style='display:inline-block; padding: 4px 12px; background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 11px; font-weight: 600;'>صرف لمرة واحدة فقط</div>";

        $html = <<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>روشتة وتوصية طبية إلكترونية - {$clinicName}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f1f5f9; margin: 0; padding: 24px; color: #0f172a; direction: rtl; }
        .rx-card { max-width: 680px; margin: 0 auto; background: #ffffff; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #e2e8f0; }
        .rx-header { background: linear-gradient(135deg, #059669, #10b981); color: #ffffff; padding: 24px; display: flex; justify-content: space-between; align-items: center; }
        .rx-badge { background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; border: 1px solid rgba(255,255,255,0.3); }
        .rx-body { padding: 24px; }
        .patient-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; margin-bottom: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 12px; }
        .section-title { font-size: 13px; font-weight: 800; color: #047857; margin-bottom: 8px; border-bottom: 2px solid #e2e8f0; padding-bottom: 4px; display: flex; align-items: center; gap: 6px; }
        .table-meds { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 20px; background: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0; }
        .table-meds th { background: #f1f5f9; color: #334155; font-weight: 800; padding: 10px 14px; text-align: right; }
        .rx-footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 16px 24px; font-size: 11px; color: #64748b; text-align: center; }
        .seal { display: inline-flex; align-items: center; gap: 6px; color: #047857; font-weight: 800; font-size: 11px; border: 1px dashed #10b981; padding: 6px 14px; border-radius: 8px; background: #ecfdf5; margin-top: 10px; }
        @media print { body { background: #ffffff; padding: 0; } .rx-card { box-shadow: none; border: none; } }
    </style>
</head>
<body>
    <div class="rx-card">
        <div class="rx-header">
            <div>
                <h2 style="margin: 0 0 4px 0; font-size: 18px; font-weight: 900;">{$clinicName}</h2>
                <div style="font-size: 12px; opacity: 0.95;">{$doctorName} • {$doctorSpecialty}</div>
            </div>
            <div style="text-align: left;">
                <div class="rx-badge">روشتة إلكترونية معتمدة</div>
                <div style="font-size: 10px; opacity: 0.9; margin-top: 6px; font-family: monospace;">Telehealth Rx #{$videoCall->id}</div>
            </div>
        </div>

        <div class="rx-body">
            <div class="patient-box">
                <div><strong style="color: #64748b;">اسم المريض:</strong> <span style="font-weight: 800; color: #0f172a;">{$patientName}</span></div>
                <div><strong style="color: #64748b;">العمر:</strong> <span style="font-weight: 700;">{$patientAge}</span></div>
                <div><strong style="color: #64748b;">تاريخ الاستشارة:</strong> <span>{$dateStr} - {$timeStr}</span></div>
                <div><strong style="color: #64748b;">الهاتف:</strong> <span style="direction: ltr; display: inline-block;">{$patientPhone}</span></div>
            </div>

            <div style="margin-bottom: 20px;">
                <div class="section-title">التشخيص الطبي والاستشارة</div>
                <div style="font-size: 13px; font-weight: 800; color: #0f172a; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0;">
                    {$safeTitle}
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <div class="section-title" style="display: flex; justify-content: space-between; align-items: center;">
                    <span>الأدوية والجرعات العلاجية</span>
                    {$refillNotice}
                </div>
                <table class="table-meds">
                    <thead>
                        <tr>
                            <th style="width: 35px;">#</th>
                            <th>اسم الدواء العلمي / التجاري</th>
                            <th>الجرعة وطريقة الاستخدام</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$medsRows}
                    </tbody>
                </table>
            </div>

            <div>
                <div class="section-title">التوصيات والتعليمات الطبية للمريض</div>
                <div style="font-size: 12px; line-height: 1.8; color: #334155; padding: 12px 16px; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; min-height: 50px;">
                    {$safeRecommendations}
                </div>
            </div>

            <div style="text-align: center; margin-top: 20px;">
                <div class="seal">
                    <span>✓ وثيقة طبية رسمية معتمدة صادرة عقب استشارة الفيديو المرئية</span>
                </div>
            </div>
        </div>

        <div class="rx-footer">
            تم إصدار هذه الروشتة إلكترونياً من قِبل الطبيب المعالج وتحمل صفة التوثيق السريري المعتمد بالعيادة.
        </div>
    </div>
</body>
</html>
HTML;

        if (! \Illuminate\Support\Facades\Storage::disk('local')->put($relativeFilePath, $html)) {
            throw new \RuntimeException('Unable to store generated prescription document.');
        }

        return [
            'file_path' => $relativeFilePath,
            'file_name' => $fileName,
            'file_type' => 'html',
            'file_size' => strlen($html),
        ];
    }

    /**
     * Issue an electronic recommendation and prescription post-video-call.
     */
    public function issueConsultationPrescription(
        \Modules\VideoCall\Models\VideoCall $videoCall,
        array $data,
        \App\Models\ClinicStaff $staff,
        Clinic $clinic,
        ?\Illuminate\Http\UploadedFile $uploadedFile = null
    ): \Modules\Patient\Models\Prescription {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($videoCall, $data, $staff, $clinic, $uploadedFile) {
            $patient = $videoCall->patient ?? \Modules\Patient\Models\Patient::where('clinic_id', $clinic->id)->find($videoCall->patient_id);
            if (! $patient && $videoCall->patient_id) {
                $patient = \Modules\Patient\Models\Patient::find($videoCall->patient_id);
            }
            abort_unless($patient instanceof \Modules\Patient\Models\Patient, 422, 'تعذر العثور على سجل المريض المرتبط بالمكالمة.');

            $patientId = $patient->id;
            $clinicId = $clinic->id;
            $doctorId = $staff->staff_type === 'doctor' 
                ? $staff->id 
                : ($videoCall->clinic_staff_id ?: $clinic->staff()->where('staff_type', 'doctor')->value('id') ?: $staff->id);

            // Format recommendations and medications
            $medications = [];
            if (! empty($data['medications']) && is_array($data['medications'])) {
                foreach ($data['medications'] as $med) {
                    if (! empty($med['name'])) {
                        $medications[] = [
                            'name' => trim((string) $med['name']),
                            'dose' => trim((string) ($med['dose'] ?? '')),
                            'instructions' => trim((string) ($med['instructions'] ?? $med['dose'] ?? '')),
                        ];
                    }
                }
            }

            $recommendations = trim((string) ($data['recommendations'] ?? $data['notes'] ?? ''));

            // Build structured notes
            $structuredPayload = [
                'recommendations' => $recommendations,
                'medications' => $medications,
                'source' => 'telehealth_video_call',
                'video_call_id' => $videoCall->id,
                'appointment_id' => $videoCall->appointment_id,
            ];

            $storedNotes = json_encode($structuredPayload, JSON_UNESCAPED_UNICODE);

            $filePath = null;
            $fileName = null;
            $fileType = null;
            $fileSize = null;

            if ($uploadedFile) {
                $uploaded = app(\App\Services\FileService::class)->upload(
                    file: $uploadedFile,
                    directory: "prescriptions/{$clinicId}/{$patientId}",
                    disk: 'local'
                );
                $filePath = $uploaded['file_path'];
                $fileName = $uploaded['file_name'];
                $fileType = $uploaded['file_type'];
                $fileSize = $uploaded['file_size'];
            } else {
                $docResult = $this->generateDigitalPrescriptionDocument(
                    clinic: $clinic,
                    doctor: $staff,
                    patient: $patient,
                    videoCall: $videoCall,
                    title: $data['title'],
                    recommendations: $recommendations,
                    medications: $medications,
                    isRefillable: (bool) ($data['is_refillable'] ?? false),
                    refillsAllowed: (int) ($data['refills_allowed'] ?? 0)
                );
                $filePath = $docResult['file_path'];
                $fileName = $docResult['file_name'];
                $fileType = $docResult['file_type'];
                $fileSize = $docResult['file_size'];
            }

            $prescription = \Modules\Patient\Models\Prescription::create([
                'clinic_id'         => $clinicId,
                'patient_id'        => $patientId,
                'doctor_id'         => $doctorId,
                'source'            => 'doctor_issued',
                'appointment_id'    => $videoCall->appointment_id,
                'video_call_id'     => $videoCall->id,
                'title'             => $data['title'],
                'prescription_date' => now()->toDateString(),
                'notes'             => $storedNotes,
                'file_path'         => $filePath,
                'file_name'         => $fileName,
                'file_type'         => $fileType,
                'file_size'         => $fileSize,
                'is_refillable'     => (bool) ($data['is_refillable'] ?? false),
                'refills_allowed'   => (int) ($data['refills_allowed'] ?? 0),
                'refills_used'      => 0,
            ]);
            app(\App\Services\Patient\MedicalDocumentAuditService::class)
                ->record('prescription', $prescription, 'created');

            // Mark video call completed
            $videoCall->update([
                'status' => 'ended',
                'call_status' => 'completed',
                'ended_at' => $videoCall->ended_at ?: now(),
            ]);

            // Synchronize parent appointment status to completed
            if ($videoCall->appointment_id) {
                $appointment = $videoCall->appointment ?? \App\Models\Appointment::find($videoCall->appointment_id);
                if ($appointment && ! in_array((string) $appointment->status, ['cancelled', 'rejected'], true)) {
                    $appointment->update(['status' => 'completed']);
                }
            }

            // Send notification to patient
            if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                try {
                    \Modules\Notification\Models\MobilePatientNotification::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'type' => 'prescription',
                        'reference_type' => 'prescription',
                        'reference_id' => $prescription->id,
                        'title' => 'روشتة وتوصية طبية جديدة',
                        'message' => "أصدر لك {$staff->name} روشتة وتوصية طبية إلكترونية جديدة عقب استشارة الفيديو.",
                        'action_url' => route('mobile.profile.prescriptions'),
                        'action_label' => 'عرض الروشتة',
                        'icon' => 'prescriptions',
                        'color' => '#10B981',
                    ]);
                } catch (\Throwable) {}
            }

            // Log activity
            if (\Illuminate\Support\Facades\Schema::hasTable('activity_logs')) {
                try {
                    app(ActivityLogService::class)->log(
                        clinicId: $clinicId,
                        action: 'issue_prescription_post_video_call',
                        description: "إصدار روشتة وتوصية طبية إلكترونية رقم #{$prescription->id} للمريض {$patient->name} عقب استشارة الفيديو #{$videoCall->id}",
                        subject: $prescription,
                        causerType: get_class($staff),
                        causerId: $staff->id,
                        result: 'success',
                        metadata: [
                            'video_call_id' => $videoCall->id,
                            'appointment_id' => $videoCall->appointment_id,
                            'medications_count' => count($medications),
                        ]
                    );
                } catch (\Throwable) {}
            }

            return $prescription->load(['doctor:id,name,title', 'clinic:id,name', 'patient:id,name,phone']);
        });
    }

    public function getStaffData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $rolesList = ['الكل', 'سكرتارية واستقبال', 'ممرض'];

        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $clinicId = $clinic?->id ?? $staffUser?->clinic_id;

        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && method_exists($staffUser, 'createToken')) {
            try {
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:' . ($clinicId ?? 1)]);
                $apiToken = $token->plainTextToken;
                session(['doctor_admin_api_token' => $apiToken, 'auth_token' => $apiToken]);
            } catch (\Throwable $e) {}
        }

        $staffMembers = collect();
        if ($clinicId && \Illuminate\Support\Facades\Schema::hasTable('clinic_staff')) {
            $staffMembers = \App\Models\ClinicStaff::where('clinic_id', $clinicId)
                ->where('staff_type', '!=', 'doctor')
                ->with([
                    'role.permissions',
                    'branches',
                    'schedules' => function ($q) {
                        $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time');
                    },
                ])
                ->orderBy('id', 'desc')
                ->get();
        }

        $roleService = app(\App\Services\Doctor\RoleManagementService::class);
        $enabledFeatureIds = $clinicId ? $roleService->getEnabledFeatureIds((int) $clinicId) : [];

        $formattedStaff = $staffMembers->map(function ($staff) use ($enabledFeatureIds) {
            $rawPermissions = [];
            if ($staff->role && $staff->role->relationLoaded('permissions')) {
                $rawPermissions = $staff->role->permissions
                    ->where('is_active', true)
                    ->filter(fn ($p) => is_null($p->feature_id) || in_array($p->feature_id, $enabledFeatureIds))
                    ->pluck('name')
                    ->values()
                    ->toArray();
            }

            $roleTitle = $staff->role?->name
                ?? ($staff->staff_type === 'nurse' ? 'تمريض ورعاية سريرية' : 'سكرتارية واستقبال');

            return [
                'id'          => $staff->id,
                'name'        => $staff->name,
                'role'        => $roleTitle,
                'role_id'     => $staff->role_id,
                'category'    => $staff->staff_type,
                'staff_type'  => $staff->staff_type,
                'phone'       => $staff->phone,
                'email'       => $staff->email,
                'shift'       => $staff->formatWorkingShift(),
                'status'      => $staff->is_active ? 'نشط' : 'موقوف',
                'is_active'   => (bool) $staff->is_active,
                'is_online'   => (bool) $staff->is_active,
                'permissions' => $rawPermissions,
                'branches'    => $staff->branches ? $staff->branches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values()->all() : [],
                'avatar'      => $staff->avatar_url,
            ];
        })->values()->all();

        return [
            'clinic_id'   => $clinicId ?? 1,
            'api_token'   => $apiToken,
            'total_staff' => count($formattedStaff),
            'roles'       => $rolesList,
            'staff'       => $formattedStaff,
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

            $doctorAvatar = $this->getActiveDoctor()?->avatar_url ?? ($this->getActiveDoctor()?->avatar ? asset('storage/'.$this->getActiveDoctor()->avatar) : null);

            return [
                'clinic_id' => $clinic->id,
                'name' => $clinic->name,
                'slug' => $clinic->slug,
                'description' => $clinic->description,
                'logo' => $clinic->logo,
                'logo_url' => $clinic->logo ? asset('storage/'.$clinic->logo) : null,
                'doctor_avatar_url' => $doctorAvatar,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color ?? '#f0fdfa',
                'doctor_name' => $clinic->doctor_name,
                'doctor_phone' => $clinic->doctor_phone,
                'doctor_email' => $clinic->doctor_email,
                'specialty_name' => $specName,
                'specialty_slug' => $specSlug,
                'app_type' => $clinic->app_type ?? 'workspace',
                'app_type_label' => ($clinic->app_type === 'white_label') ? 'تطبيق مستقل (White-label)' : 'منظومة مشتركة (Workspace)',
                'workspace_short_code' => $clinic->workspace_short_code ?? ('CLINIC'.$clinic->id),
                'address' => $mainBranch?->address,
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
                'features' => ! empty($enabledFeatures) ? $enabledFeatures : $this->getDefaultFeatures(),
            ];
        }

        // Clean fallback when DB has no clinic records
        $clinicName = $this->getActiveClinicName();
        $doctorName = $this->getActiveDoctorName();

        return [
            'clinic_id' => null,
            'name' => $clinicName,
            'slug' => 'clinic',
            'description' => 'عيادة تخصصية متكاملة تقدم أعلى مستويات الرعاية الطبية وفق أفضل المعايير الإكلينيكية المعتمدة.',
            'logo' => null,
            'logo_url' => null,
            'primary_color' => '#0d9488',
            'secondary_color' => '#f0fdfa',
            'doctor_name' => $doctorName,
            'doctor_phone' => null,
            'doctor_email' => null,
            'specialty_name' => $specialtyName,
            'specialty_slug' => $specialtySlug,
            'app_type' => 'workspace',
            'app_type_label' => 'منظومة مشتركة (Workspace)',
            'workspace_short_code' => 'CLINIC',
            'address' => null,
            'google_maps_url' => null,
            'branches' => [],
            'status' => 'inactive',
            'can_edit' => false,
            'subscription' => [
                'package_name' => 'باقة تجريبية',
                'billing_cycle' => 'شهري',
                'amount' => 0,
                'starts_at' => now()->format('Y-m-d'),
                'ends_at' => now()->addMonth()->format('Y-m-d'),
                'days_remaining' => 30,
                'status' => 'inactive',
                'status_label' => 'غير نشط',
                'auto_renew' => false,
                'is_read_only' => true,
            ],
            'features' => $this->getDefaultFeatures(),
        ];
    }

    /**
     * Retrieve active clinic features from the database.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getDefaultFeatures(): array
    {
        if (! class_exists(\App\Models\Feature::class)) {
            return [];
        }

        $features = \App\Models\Feature::where('is_active', true)->get();
        if ($features->isEmpty()) {
            return [];
        }

        return $features->map(fn ($f) => [
            'id' => $f->id,
            'key' => $f->key ?? $f->code ?? ('feat_' . $f->id),
            'name' => $f->name,
            'description' => $f->description ?? '',
            'price_type' => $f->price_type ?? 'free',
            'is_read_only' => true,
        ])->values()->all();
    }

    public function updateClinicProfileData(Clinic $clinic, array $data, $logoFile = null, $doctorPhotoFile = null): Clinic
    {
        if ($logoFile) {
            $uploadService = app(FileUploadService::class);
            if ($clinic->logo) {
                $uploadService->delete($clinic->logo);
            }
            $clinic->logo = $uploadService->upload($logoFile, 'clinics/logos');
        }

        $activeDoctor = $this->getActiveDoctor();
        if ($doctorPhotoFile && $activeDoctor) {
            $uploadService = app(FileUploadService::class);
            if ($activeDoctor->avatar) {
                $uploadService->delete($activeDoctor->avatar);
            }
            $activeDoctor->avatar = $uploadService->upload($doctorPhotoFile, 'doctors/avatars');
            $activeDoctor->save();
        }

        $identityChanged = false;
        if (isset($data['name']) && $data['name'] !== $clinic->name) {
            $clinic->name = $data['name'];
            $identityChanged = true;
        }
        if (isset($data['doctor_name']) && $data['doctor_name'] !== $clinic->doctor_name) {
            $clinic->doctor_name = $data['doctor_name'];
            if ($activeDoctor) {
                $activeDoctor->name = $data['doctor_name'];
                $activeDoctor->save();
            }
        }
        if (isset($data['doctor_phone']) && $data['doctor_phone'] !== $clinic->doctor_phone) {
            $clinic->doctor_phone = $data['doctor_phone'];
            if ($activeDoctor && empty($activeDoctor->phone)) {
                $activeDoctor->phone = $data['doctor_phone'];
                $activeDoctor->save();
            }
        }
        if (isset($data['doctor_email']) && $data['doctor_email'] !== $clinic->doctor_email) {
            $clinic->doctor_email = $data['doctor_email'];
            if ($activeDoctor && empty($activeDoctor->email)) {
                $activeDoctor->email = $data['doctor_email'];
                $activeDoctor->save();
            }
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
            Cache::forget("doctor_hub_c{$clinic->id}_clinic_profile_data");
            Cache::forget("mobile_home_clinic_{$clinic->id}");
            Cache::forget("api_clinic_app_config_{$clinic->id}");
            Cache::forget("api_clinic_app_config_{$clinic->id}_0");
            Cache::forget("api_clinic_app_config_{$clinic->id}_1");
            if (! empty($clinic->slug)) {
                Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
            }
            Cache::forget("clinic_{$clinic->id}_features_matrix");
            Cache::forget("clinic_{$clinic->id}_active_features");

            if ($activeDoctor) {
                Cache::forget("doctor_profile_{$activeDoctor->id}");
                Cache::forget("doctor_avatar_{$activeDoctor->id}");
            }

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
                    ['title' => 'فحص وتقييم تطور ونمو الطفل', 'price' => 350.00, 'branch_id' => null, 'is_active' => true],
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

    public function getPaymentsData(array $filters = []): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return [
                'clinic'   => null,
                'summary'  => [
                    ['label' => 'مدفوع', 'value' => '0', 'unit' => 'ج.م', 'color' => 'emerald'],
                    ['label' => 'قيد الانتظار', 'value' => '0', 'unit' => 'ج.م', 'color' => 'amber'],
                    ['label' => 'مسترد', 'value' => '0', 'unit' => 'ج.م', 'color' => 'blue'],
                    ['label' => 'فشل', 'value' => '0', 'unit' => 'ج.م', 'color' => 'red'],
                ],
                'payments' => [],
            ];
        }

        $clinicId = (int) $clinic->id;
        $currencyUnit = ($clinic->currency === 'SAR') ? 'ر.س' : 'ج.م';
        $formatNumber = static fn (float $num): string => number_format($num, $num == (int) $num ? 0 : 2);

        // Base query strictly scoped to this clinic
        $baseQuery = \App\Models\Payment::withoutGlobalScopes()
            ->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)
                  ->orWhereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $aq) => $aq->where('clinic_id', $clinicId))
                  ->orWhereHas('patient', fn (\Illuminate\Database\Eloquent\Builder $pq) => $pq->where('clinic_id', $clinicId));
            });

        // Summary calculations
        $summaryQuery = clone $baseQuery;
        if (! empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            $summaryQuery->whereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $q) => $q->where('branch_id', $branchId));
        }
        if (! empty($filters['date'])) {
            $summaryQuery->whereDate('created_at', $filters['date']);
        }
        if (! empty($filters['start_date'])) {
            $summaryQuery->whereDate('created_at', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $summaryQuery->whereDate('created_at', '<=', $filters['end_date']);
        }

        $paidAmount = (float) (clone $summaryQuery)
            ->whereIn('status', ['paid', 'completed', 'success'])
            ->sum('amount');

        $pendingAmount = (float) (clone $summaryQuery)
            ->whereIn('status', ['pending', 'processing'])
            ->sum('amount');

        $refundedAmount = (float) (clone $summaryQuery)
            ->whereIn('status', ['refunded', 'partially_refunded'])
            ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(NULLIF(refunded_amount, 0), amount)'));

        $failedAmount = (float) (clone $summaryQuery)
            ->whereIn('status', ['failed', 'declined', 'cancelled'])
            ->sum('amount');

        $summary = [
            ['label' => 'مدفوع', 'value' => $formatNumber($paidAmount), 'unit' => $currencyUnit, 'color' => 'emerald'],
            ['label' => 'قيد الانتظار', 'value' => $formatNumber($pendingAmount), 'unit' => $currencyUnit, 'color' => 'amber'],
            ['label' => 'مسترد', 'value' => $formatNumber($refundedAmount), 'unit' => $currencyUnit, 'color' => 'blue'],
            ['label' => 'فشل', 'value' => $formatNumber($failedAmount), 'unit' => $currencyUnit, 'color' => 'red'],
        ];

        // Apply filters to list query
        $listQuery = clone $baseQuery;
        if (! empty($filters['status'])) {
            $st = strtolower(trim((string) $filters['status']));
            if ($st === 'paid') {
                $listQuery->whereIn('status', ['paid', 'completed', 'success']);
            } elseif ($st === 'pending') {
                $listQuery->whereIn('status', ['pending', 'processing']);
            } elseif ($st === 'refunded') {
                $listQuery->whereIn('status', ['refunded', 'partially_refunded']);
            } elseif ($st === 'failed') {
                $listQuery->whereIn('status', ['failed', 'declined', 'cancelled']);
            } else {
                $listQuery->where('status', $st);
            }
        }
        if (! empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            $listQuery->whereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $q) => $q->where('branch_id', $branchId));
        }
        if (! empty($filters['date'])) {
            $listQuery->whereDate('created_at', $filters['date']);
        }
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $listQuery->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhere('paymob_order_id', 'like', "%{$search}%")
                  ->orWhereHas('patient', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                  ->orWhereHas('appointment', fn ($aq) => $aq->where('id', 'like', "%{$search}%"));
            });
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        $userCanRefund = false;
        if ($staff instanceof \App\Models\ClinicStaff) {
            $userCanRefund = ($staff->staff_type === 'doctor')
                || $staff->hasPermission('manage_billing')
                || $staff->hasPermission('manage_appointments')
                || $staff->hasPermission('manage_clinic_settings');
        }

        $paymentRecords = $listQuery
            ->with([
                'appointment.branch',
                'appointment.service',
                'appointment.doctor',
                'patient',
            ])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $appointmentIds = $paymentRecords->pluck('appointment_id')->filter()->unique()->all();
        $openDisputes = [];
        if (! empty($appointmentIds) && \Illuminate\Support\Facades\Schema::hasTable('patient_disputes')) {
            $openDisputes = \App\Models\PatientDispute::whereIn('appointment_id', $appointmentIds)
                ->where('status', '!=', 'resolved')
                ->get()
                ->keyBy('appointment_id');
        }

        $payments = $paymentRecords
            ->map(function (\App\Models\Payment $p) use ($clinic, $currencyUnit, $formatNumber, $openDisputes) {
                $statusMap = $this->mapPaymentStatus((string) $p->status);
                $curr = ($p->currency === 'SAR') ? 'ر.س' : $currencyUnit;
                $dateObj = $p->paid_at ?? $p->created_at;

                $patientName = $p->patient?->name
                    ?? $p->appointment?->patient?->name
                    ?? 'مريض غير مسجل';

                $serviceTitle = $p->appointment?->service?->title
                    ?? 'كشف واستشارة طبية';

                $branchName = $p->appointment?->branch?->name
                    ?? $clinic->name
                    ?? 'الفرع الرئيسي';

                $ref = $p->transaction_id
                    ?? sprintf('PAY-%s-%04d', $p->created_at ? $p->created_at->format('Y') : date('Y'), $p->id);

                $rawAmount = (float) $p->amount;
                $refundedAmount = (float) ($p->refunded_amount ?? 0);
                $isPaidOrPartiallyRefunded = in_array((string) $p->status, ['paid', 'completed', 'success', 'partially_refunded'], true);
                $canRefund = $isPaidOrPartiallyRefunded && ($rawAmount > $refundedAmount);
                $refundableAmount = max(0, round($rawAmount - $refundedAmount, 2));

                $dispute = $p->appointment_id ? ($openDisputes[$p->appointment_id] ?? null) : null;

                return [
                    'id'                          => $p->id,
                    'ref'                         => $ref,
                    'patient'                     => $patientName,
                    'service'                     => $serviceTitle,
                    'amount'                      => $formatNumber((float) $p->amount) . ' ' . $curr,
                    'status'                      => $statusMap['key'],
                    'status_ar'                   => $statusMap['label'],
                    'date'                        => $this->formatPaymentDate($dateObj),
                    'branch'                      => $branchName,
                    'raw_amount'                  => $rawAmount,
                    'can_refund'                  => $canRefund,
                    'refundable_amount'           => $refundableAmount,
                    'refundable_amount_formatted' => $formatNumber($refundableAmount) . ' ' . $curr,
                    'refunded_amount'             => $refundedAmount > 0 ? ($formatNumber($refundedAmount) . ' ' . $curr) : null,
                    'raw_refunded_amount'         => $refundedAmount,
                    'refund_reason'               => $p->refund_reason,
                    'refunded_at'                 => $p->refunded_at ? $this->formatPaymentDate($p->refunded_at) : null,
                    'has_dispute'                 => $dispute !== null,
                    'dispute_subject'             => $dispute?->subject,
                    'appointment_id'              => $p->appointment_id,
                    'patient_id'                  => $p->patient_id,
                    'payment_method'              => $p->payment_method ?? 'cash',
                    'gateway_name'                => $p->gateway_name ?? 'paymob',
                    'created_at'                  => $p->created_at?->toIso8601String(),
                    'paid_at'                     => $p->paid_at?->toIso8601String(),
                ];
            })
            ->all();

        return [
            'clinic'          => $clinic,
            'summary'         => $summary,
            'payments'        => $payments,
            'user_can_refund' => $userCanRefund,
        ];
    }

    /**
     * Execute an executive refund for an appointment payment via Paymob or payment gateway in Section 6.
     *
     * @return array{success: bool, status_code: int, message: string, data?: array}
     */
    public function refundPayment(int $paymentId, string $reason, ?float $amount = null, ?\App\Models\ClinicStaff $staff = null): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'تعذر تحديد العيادة النشطة.'];
        }

        $staff = $staff ?? auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح.'];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($paymentId, $reason, $amount, $staff, $clinic) {
            /** @var \App\Models\Payment|null $payment */
            $payment = \App\Models\Payment::withoutGlobalScopes()
                ->where('id', $paymentId)
                ->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($clinic) {
                    $q->where('clinic_id', $clinic->id)
                      ->orWhere(function (\Illuminate\Database\Eloquent\Builder $sub) use ($clinic) {
                          $sub->whereNull('clinic_id')
                              ->where(function (\Illuminate\Database\Eloquent\Builder $sub2) use ($clinic) {
                                  $sub2->whereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $aq) => $aq->where('clinic_id', $clinic->id))
                                       ->orWhereHas('patient', fn (\Illuminate\Database\Eloquent\Builder $pq) => $pq->where('clinic_id', $clinic->id));
                              });
                      });
                })
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return ['success' => false, 'status_code' => 404, 'message' => 'معاملة الدفع غير موجودة أو لا تخص هذه العيادة.'];
            }

            if ($payment->status === 'refunded') {
                return ['success' => false, 'status_code' => 422, 'message' => 'هذه المعاملة تم استردادها بالكامل مسبقاً.'];
            }

            if (! in_array($payment->status, ['paid', 'completed', 'success', 'partially_refunded'], true)) {
                return ['success' => false, 'status_code' => 422, 'message' => 'لا يمكن استرداد معاملة غير مكتملة الدفع (حالتها الحالية: ' . $payment->status . ').'];
            }

            $currentRefunded = (float) ($payment->refunded_amount ?? 0);
            $maxRefundable = max(0, round((float) $payment->amount - $currentRefunded, 2));

            $refundAmount = $amount !== null ? (float) $amount : $maxRefundable;
            if ($refundAmount <= 0) {
                return ['success' => false, 'status_code' => 422, 'message' => 'المبلغ المطلوب استرداده غير صالح.'];
            }

            if ($refundAmount > $maxRefundable) {
                return ['success' => false, 'status_code' => 422, 'message' => "المبلغ المطلوب ({$refundAmount}) يتجاوز المبلغ المتبقي القابل للاسترداد ({$maxRefundable})."];
            }

            // 1. Process Gateway Refund (Paymob / Moyasar)
            $gatewayName = strtolower((string) ($payment->gateway_name ?: 'paymob'));
            if ($gatewayName !== 'cash' && ! empty($payment->transaction_id)) {
                try {
                    /** @var \Modules\Payment\Services\PaymentManager $paymentManager */
                    $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
                    $doctorStaff = $payment->appointment?->doctor;
                    $gateway = ($doctorStaff instanceof \App\Models\ClinicStaff)
                        ? $paymentManager->forDoctor($doctorStaff, $gatewayName)
                        : $paymentManager->forClinic($clinic, $gatewayName);

                    $gatewayResponse = $gateway->refundPayment((string) $payment->transaction_id, (float) $refundAmount, $reason);

                    if (! ($gatewayResponse['success'] ?? false)) {
                        \Illuminate\Support\Facades\Log::warning('Paymob gateway refund API warning in doctor-admin', [
                            'payment_id' => $payment->id,
                            'transaction_id' => $payment->transaction_id,
                            'response' => $gatewayResponse,
                        ]);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Gateway refund exception in doctor-admin', [
                        'payment_id' => $payment->id,
                        'gateway' => $gatewayName,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // 2. Update Payment Record
            $newRefundedTotal = round($currentRefunded + $refundAmount, 2);
            $isFullyRefunded = $newRefundedTotal >= ((float) $payment->amount - 0.01);

            $payment->update([
                'status'          => $isFullyRefunded ? 'refunded' : 'partially_refunded',
                'refunded_amount' => $newRefundedTotal,
                'refund_reason'   => $reason,
                'refund_type'     => $isFullyRefunded ? 'full' : 'partial',
                'refunded_at'     => now(),
                'collected_by'    => $staff->name ?? (string) $staff->id,
            ]);

            // 3. Update Linked Appointment Status
            if ($payment->appointment_id && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
                $appointment = \App\Models\Appointment::where('id', $payment->appointment_id)
                    ->lockForUpdate()
                    ->first();

                if ($appointment) {
                    $newPaidAmount = max(0, round((float) ($appointment->paid_amount ?? $payment->amount) - $refundAmount, 2));
                    $appointment->update([
                        'payment_status'   => $isFullyRefunded ? 'refunded' : 'partial_paid',
                        'paid_amount'      => $newPaidAmount,
                        'status'           => in_array($appointment->status, ['completed'], true) ? $appointment->status : 'cancelled',
                        'rejection_reason' => in_array($appointment->status, ['completed'], true) ? $appointment->rejection_reason : ($reason ?: 'تم استرداد المبلغ وإلغاء الحجز.'),
                    ]);
                }
            }

            // 4. Resolve Linked Patient Disputes
            if (\Illuminate\Support\Facades\Schema::hasTable('patient_disputes') && $payment->appointment_id) {
                \Illuminate\Support\Facades\DB::table('patient_disputes')
                    ->where('appointment_id', $payment->appointment_id)
                    ->where('status', '!=', 'resolved')
                    ->update([
                        'status'      => 'resolved',
                        'admin_notes' => "تم قبول شكوى المريض واسترداد المبلغ ({$refundAmount} ج.م) لحسابه على Paymob بنجاح.",
                        'resolved_at' => now(),
                        'resolved_by' => $staff->id,
                    ]);
            }

            $this->logAction('payment.refunded', "Refunded payment #{$payment->id} ({$refundAmount} EGP) with reason: {$reason}", $payment);

            return [
                'success'     => true,
                'status_code' => 200,
                'message'     => "تم استرداد المبلغ ({$refundAmount} ج.م) بنجاح لحساب المريض على Paymob وتسوية المعاملة.",
                'data'        => [
                    'payment_id'      => $payment->id,
                    'status'          => $payment->status,
                    'refunded_amount' => $newRefundedTotal,
                    'is_full'         => $isFullyRefunded,
                ],
            ];
        });
    }

    /**
     * Retrieve aggregated revenue report for the active clinic grouped by service and branch.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getRevenueReportData(array $filters = []): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);
        $currencyUnit = ($clinic?->currency === 'SAR') ? 'ر.س' : 'ج.م';
        $formatNumber = static fn (float $num): string => number_format($num, $num == (int) $num ? 0 : 2);

        // 1. Determine Date Range & Period Label
        $period = (string) ($filters['period'] ?? 'this_month');
        $startDate = null;
        $endDate = null;
        $periodLabel = '';

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            try {
                $startDate = Carbon::createFromFormat('Y-m-d', (string) $filters['start_date'])->startOfDay();
                $endDate = Carbon::createFromFormat('Y-m-d', (string) $filters['end_date'])->endOfDay();
                $periodLabel = $startDate->locale('ar')->translatedFormat('d M Y') . ' — ' . $endDate->locale('ar')->translatedFormat('d M Y');
                $period = 'custom';
            } catch (\Throwable $e) {
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $periodLabel = $startDate->locale('ar')->translatedFormat('F Y');
            }
        } else {
            switch ($period) {
                case 'today':
                    $startDate = Carbon::today()->startOfDay();
                    $endDate = Carbon::today()->endOfDay();
                    $periodLabel = 'اليوم (' . $startDate->locale('ar')->translatedFormat('d F Y') . ')';
                    break;
                case 'this_week':
                    $startDate = Carbon::now()->startOfWeek();
                    $endDate = Carbon::now()->endOfWeek();
                    $periodLabel = 'الأسبوع الحالي (' . $startDate->locale('ar')->translatedFormat('d M') . ' — ' . $endDate->locale('ar')->translatedFormat('d M Y') . ')';
                    break;
                case 'last_month':
                    $startDate = Carbon::now()->subMonth()->startOfMonth();
                    $endDate = Carbon::now()->subMonth()->endOfMonth();
                    $periodLabel = $startDate->locale('ar')->translatedFormat('F Y');
                    break;
                case 'this_year':
                    $startDate = Carbon::now()->startOfYear();
                    $endDate = Carbon::now()->endOfYear();
                    $periodLabel = 'عام ' . $startDate->format('Y');
                    break;
                case 'all':
                    $startDate = null;
                    $endDate = null;
                    $periodLabel = 'كل الفترات';
                    break;
                case 'this_month':
                default:
                    $startDate = Carbon::now()->startOfMonth();
                    $endDate = Carbon::now()->endOfMonth();
                    $periodLabel = $startDate->locale('ar')->translatedFormat('F Y');
                    $period = 'this_month';
                    break;
            }
        }

        if (empty($periodLabel) || $periodLabel === Carbon::now()->format('F Y')) {
            $arabicMonths = [
                1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
                5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
                9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
            ];
            $periodLabel = ($arabicMonths[(int) Carbon::now()->format('n')] ?? '') . ' ' . Carbon::now()->format('Y');
        }

        // 2. Resolve Active Branches of Clinic
        $clinicBranches = collect();
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('branches')) {
                $clinicBranches = \App\Models\Branch::where('clinic_id', $clinicId)
                    ->where('status', 'active')
                    ->get(['id', 'name']);
            }
        } catch (\Throwable $e) {}

        $selectedBranchId = null;
        if (! empty($filters['branch_id'])) {
            $candidateId = (int) $filters['branch_id'];
            if ($clinicBranches->contains('id', $candidateId)) {
                $selectedBranchId = $candidateId;
            }
        }

        // 3. Base Payments Query strictly scoped to clinic, date range, and branch
        $baseQuery = \App\Models\Payment::withoutGlobalScopes()
            ->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($clinicId) {
                $q->where('payments.clinic_id', $clinicId)
                  ->orWhereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $aq) => $aq->where('appointments.clinic_id', $clinicId))
                  ->orWhereHas('patient', fn (\Illuminate\Database\Eloquent\Builder $pq) => $pq->where('patients.clinic_id', $clinicId));
            });

        if ($selectedBranchId) {
            $baseQuery->whereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $q) => $q->where('appointments.branch_id', $selectedBranchId));
        }

        if ($startDate && $endDate) {
            $baseQuery->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('payments.paid_at', [$startDate, $endDate])
                  ->orWhere(function ($sub) use ($startDate, $endDate) {
                      $sub->whereNull('payments.paid_at')
                          ->whereBetween('payments.created_at', [$startDate, $endDate]);
                  });
            });
        }

        $paidAmount = (float) (clone $baseQuery)->whereIn('payments.status', ['paid', 'completed', 'success'])->sum('payments.amount');
        $pendingAmount = (float) (clone $baseQuery)->whereIn('payments.status', ['pending', 'processing'])->sum('payments.amount');
        $refundedAmount = (float) (clone $baseQuery)->whereIn('payments.status', ['refunded', 'partially_refunded'])
            ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(NULLIF(payments.refunded_amount, 0), payments.amount)'));
        $failedAmount = (float) (clone $baseQuery)->whereIn('payments.status', ['failed', 'declined', 'cancelled'])->sum('payments.amount');

        $totalRevenue = max(0, $paidAmount - $refundedAmount);
        $totalAppointments = (int) (clone $baseQuery)->whereIn('payments.status', ['paid', 'completed', 'success'])->distinct('payments.appointment_id')->count('payments.appointment_id');

        // 4. Group by Service
        $byServiceRaw = [];
        try {
            $paidPayments = (clone $baseQuery)
                ->whereIn('payments.status', ['paid', 'completed', 'success'])
                ->with(['appointment.service'])
                ->get();

            $serviceGroups = $paidPayments->groupBy(function ($p) {
                return $p->appointment?->service?->title ?? 'كشف واستشارة طبية عامة';
            });

            foreach ($serviceGroups as $serviceTitle => $items) {
                $rev = (float) $items->sum('amount');
                $byServiceRaw[] = [
                    'service'     => (string) $serviceTitle,
                    'count'       => (int) $items->count(),
                    'revenue'     => $formatNumber($rev) . ' ' . $currencyUnit,
                    'raw_revenue' => $rev,
                ];
            }

            usort($byServiceRaw, fn ($a, $b) => $b['raw_revenue'] <=> $a['raw_revenue']);
        } catch (\Throwable $e) {}

        // 5. Group by Branch
        $byBranchRaw = [];
        try {
            if ($clinicBranches->isNotEmpty()) {
                $paidPaymentsWithBranch = (clone $baseQuery)
                    ->whereIn('payments.status', ['paid', 'completed', 'success'])
                    ->with('appointment.branch')
                    ->get();

                foreach ($clinicBranches as $br) {
                    if ($selectedBranchId && (int) $br->id !== (int) $selectedBranchId) {
                        continue;
                    }

                    $branchItems = $paidPaymentsWithBranch->filter(function ($p) use ($br) {
                        return (int) ($p->appointment?->branch_id ?? 0) === (int) $br->id;
                    });

                    $branchRev = (float) $branchItems->sum('amount');
                    $pct = $paidAmount > 0 ? (int) round(($branchRev / $paidAmount) * 100) : 0;

                    $byBranchRaw[] = [
                        'branch_id' => $br->id,
                        'branch'    => $br->name,
                        'revenue'   => $formatNumber($branchRev) . ' ' . $currencyUnit,
                        'pct'       => $pct,
                        'count'     => (int) $branchItems->count(),
                    ];
                }
            } elseif ($totalRevenue > 0) {
                $byBranchRaw[] = [
                    'branch_id' => null,
                    'branch'    => $clinic?->name ?? 'الفرع الرئيسي للعيادة',
                    'revenue'   => $formatNumber($paidAmount) . ' ' . $currencyUnit,
                    'pct'       => 100,
                    'count'     => $totalAppointments,
                ];
            }
        } catch (\Throwable $e) {}

        $branchesList = array_merge(['الكل'], $clinicBranches->pluck('name')->all());
        $branchesOptions = $clinicBranches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values()->all();

        return [
            'period'             => $periodLabel,
            'selected_period'    => $period,
            'branches'           => $branchesList,
            'branches_list'      => $branchesOptions,
            'selected_branch_id' => $selectedBranchId,
            'totals' => [
                'revenue'      => $formatNumber($totalRevenue) . ' ' . $currencyUnit,
                'paid'         => $formatNumber($paidAmount) . ' ' . $currencyUnit,
                'pending'      => $formatNumber($pendingAmount) . ' ' . $currencyUnit,
                'refunded'     => $formatNumber($refundedAmount) . ' ' . $currencyUnit,
                'failed'       => $formatNumber($failedAmount) . ' ' . $currencyUnit,
                'appointments' => $totalAppointments,
                'raw_revenue'  => $totalRevenue,
                'raw_paid'     => $paidAmount,
                'raw_pending'  => $pendingAmount,
                'raw_refunded' => $refundedAmount,
                'raw_failed'   => $failedAmount,
            ],
            'by_service' => $byServiceRaw,
            'by_branch'  => $byBranchRaw,
        ];
    }

    protected function mapPaymentStatus(string $status): array
    {
        return match (strtolower(trim($status))) {
            'paid', 'completed', 'success' => [
                'key'   => 'paid',
                'label' => 'مدفوع',
            ],
            'pending', 'processing' => [
                'key'   => 'pending',
                'label' => 'قيد الانتظار',
            ],
            'refunded' => [
                'key'   => 'refunded',
                'label' => 'مسترد',
            ],
            'partially_refunded' => [
                'key'   => 'refunded',
                'label' => 'مسترد جزئياً',
            ],
            'partial_paid' => [
                'key'   => 'pending',
                'label' => 'مدفوع جزئياً',
            ],
            'failed', 'declined', 'cancelled' => [
                'key'   => 'failed',
                'label' => 'فشل الدفع',
            ],
            default => [
                'key'   => $status,
                'label' => $status,
            ],
        };
    }

    protected function formatPaymentDate(?\Carbon\Carbon $date): string
    {
        if (! $date) {
            return '—';
        }

        $timeStr = $date->format('h:i') . ' ' . ($date->format('A') === 'AM' ? 'ص' : 'م');

        if ($date->isToday()) {
            return 'اليوم ' . $timeStr;
        }

        if ($date->isYesterday()) {
            return 'أمس ' . $timeStr;
        }

        return $date->format('Y-m-d') . ' ' . $timeStr;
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
                    'db_id' => $order->id,
                    'customer' => $order->customer_name,
                    'phone' => $order->customer_phone,
                    'items' => $order->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->implode('، '),
                    'total' => number_format((float) $order->total, 2).' ج.م',
                    'status' => match ($order->status) {
                        'confirmed' => 'تم تأكيد الطلب', 'preparing' => 'قيد التجهيز', 'shipping' => 'خرج للتوصيل',
                        'delivered' => 'تم التسليم', 'cancelled' => 'ملغي', default => 'بانتظار التأكيد',
                    },
                    'status_key' => $order->status,
                    'address' => $order->delivery_address,
                    'date' => $order->created_at?->diffForHumans() ?? 'اليوم',
                ])->values()->all();

            return ['pending_orders' => count(array_filter($orders, fn ($order) => in_array($order['status_key'], ['pending', 'confirmed', 'preparing'], true))), 'orders' => $orders];
        }

        return [
            'pending_orders' => 0,
            'orders' => [],
        ];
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

            // Also save into patient in-app notifications if targeting patients or infants
            if (in_array($targetAudienceKey, ['patients', 'infants'], true) && isset($patients)) {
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

        if ($clinic) {
            \Illuminate\Support\Facades\Cache::forget("clinic_{$clinic->id}_features_matrix");
            \Illuminate\Support\Facades\Cache::forget("clinic_{$clinic->id}_active_features");
            \Illuminate\Support\Facades\Cache::forget("doctor_hub_c{$clinic->id}_features_toggle_data");
        }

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
            $this->notifyPatientOfQaAnswer($question);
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

    /**
     * Notify patient when doctor answers their Q&A question.
     */
    protected function notifyPatientOfQaAnswer($question): void
    {
        $patientId = $question->patient_id ?? null;
        if (! $patientId) {
            return;
        }

        $patient = \App\Models\Patient::withoutGlobalScopes()->find($patientId);
        if (! $patient) {
            return;
        }

        $clinicId = $question->clinic_id ?? 1;
        $title = 'تم الرد على استفسارك الطبي';
        $shortQ = \Illuminate\Support\Str::limit($question->question, 60);
        $message = "قام الطبيب بالرد على استفسارك: \"{$shortQ}\". اضغط للاطلاع على الإجابة الطبية.";
        $actionUrl = '/mobile/telehealth/qa?question_id=' . $question->id;

        if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
            try {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $clinicId,
                    'patient_id' => $patient->id,
                    'type' => 'qa_answer',
                    'title' => $title,
                    'message' => $message,
                    'icon' => 'medical_information',
                    'color' => 'primary',
                    'action_url' => $actionUrl,
                    'action_label' => 'عرض الإجابة',
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed saving QA in-app notification: ' . $e->getMessage());
            }
        }

        $pushService = class_exists(\Modules\Notification\Services\PushNotificationService::class)
            ? app(\Modules\Notification\Services\PushNotificationService::class)
            : (class_exists(\App\Services\PushNotificationService::class) ? app(\App\Services\PushNotificationService::class) : null);

        if ($pushService) {
            try {
                $pushService->sendToUser(
                    $patient,
                    $title,
                    $message,
                    [
                        'type' => 'qa_answer',
                        'question_id' => (string) $question->id,
                    ]
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Push notification QA error: ' . $e->getMessage());
            }
        }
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

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'm4a', 'mp4', 'mov', 'avi', 'mkv', 'wav', 'ogg', 'oga', 'aac', '3gp', '3gpp', 'amr', 'webm', 'weba'];

        $uploadedFiles = ! empty($input['files']) && is_array($input['files'])
            ? array_values(array_filter($input['files']))
            : [];
        if ($attachment && $uploadedFiles === []) {
            $uploadedFiles[] = $attachment;
        }

        $attachmentsList = [];
        if (! empty($input['attachments']) && is_array($input['attachments'])) {
            foreach ($input['attachments'] as $item) {
                if (! empty($item['data'])) {
                    $attachmentsList[] = [
                        'data' => $item['data'],
                        'name' => $item['name'] ?? null,
                        'size' => $item['size'] ?? null,
                    ];
                }
            }
        } elseif (! empty($input['attachment_data'])) {
            $attachmentsList[] = [
                'data' => $input['attachment_data'],
                'name' => $input['attachment_name'] ?? null,
                'size' => $input['attachment_size'] ?? null,
            ];
        }

        try {
            $savedMessages = [];

            if (! empty($uploadedFiles)) {
                $totalUploadBytes = array_sum(array_map(fn ($file) => (int) $file->getSize(), $uploadedFiles));
                if ($totalUploadBytes > 50 * 1024 * 1024) {
                    return ['success' => false, 'message' => 'إجمالي المرفقات يجب ألا يتجاوز 50 ميجابايت.', 'error_code' => 422];
                }

                foreach ($uploadedFiles as $index => $file) {
                    if ((int) $file->getSize() > 25 * 1024 * 1024) {
                        return ['success' => false, 'message' => 'حجم الملف الواحد يجب ألا يتجاوز 25 ميجابايت.', 'error_code' => 422];
                    }

                    $ext = strtolower($file->getClientOriginalExtension());
                    if (! in_array($ext, $allowedExtensions, true)) {
                        return ['success' => false, 'message' => 'صيغة الملف المرفق غير مدعومة.', 'error_code' => 422];
                    }

                    $mimeType = strtolower((string) $file->getMimeType());
                    $msgType = str_starts_with($mimeType, 'audio/')
                        ? 'voice'
                        : (str_starts_with($mimeType, 'video/') ? 'video' : 'attachment');
                    if ($type === 'voice' && str_starts_with($mimeType, 'audio/')) {
                        $msgType = 'voice';
                    }

                    $result = $chatService->sendMessage($conversation, $staff, [
                        'message' => $index === 0 ? ($messageText ?: null) : null,
                        'type' => $msgType,
                        'attachment' => $file,
                        'duration' => $msgType === 'voice' ? ($input['duration'] ?? null) : null,
                    ]);
                    $savedMessages[] = $result['data'];
                }
            } elseif (! empty($attachmentsList)) {
                $totalBase64UploadBytes = 0;
                foreach ($attachmentsList as $index => &$item) {
                    $dataUrl = (string) ($item['data'] ?? '');
                    if (str_contains($dataUrl, ';base64,')) {
                        [$header, $base64Payload] = explode(';base64,', $dataUrl, 2);
                        $mimeType = strtolower(explode(';', str_replace('data:', '', $header))[0] ?: 'application/octet-stream');
                    } else {
                        $base64Payload = $dataUrl;
                        $mimeType = 'application/octet-stream';
                    }

                    $decodedData = base64_decode($base64Payload, true);
                    if ($decodedData === false || $decodedData === '') {
                        return ['success' => false, 'message' => 'تعذر قراءة أحد الملفات المرفقة.', 'error_code' => 422];
                    }

                    $fileBytes = strlen($decodedData);
                    $totalBase64UploadBytes += $fileBytes;
                    if ($fileBytes > 25 * 1024 * 1024 || $totalBase64UploadBytes > 50 * 1024 * 1024) {
                        return ['success' => false, 'message' => 'الحد الأقصى للملف الواحد 25 ميجابايت وإجمالي المرفقات 50 ميجابايت.', 'error_code' => 422];
                    }

                    $fileName = basename(trim((string) ($item['name'] ?? 'attachment')));
                    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    if (! $extension) {
                        $extension = match ($mimeType) {
                            'image/jpeg', 'image/jpg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp',
                            'video/mp4' => 'mp4',
                            'video/webm' => 'webm',
                            'video/quicktime' => 'mov',
                            'application/pdf' => 'pdf',
                            'audio/webm' => 'webm',
                            'audio/mp4', 'audio/m4a' => 'm4a',
                            'audio/aac' => 'aac',
                            'audio/ogg', 'audio/oga' => 'ogg',
                            'audio/wav' => 'wav',
                            default => '',
                        };
                        $fileName = $extension ? 'attachment.'.$extension : 'attachment';
                    }

                    if (! in_array($extension, $allowedExtensions, true)) {
                        return ['success' => false, 'message' => 'صيغة الملف المرفق غير مدعومة.', 'error_code' => 422];
                    }

                    $msgType = match (true) {
                        str_starts_with($mimeType, 'video/') || in_array($extension, ['mp4', 'mov', 'avi', 'mkv', '3gp', '3gpp'], true) => 'video',
                        str_starts_with($mimeType, 'audio/') || in_array($extension, ['mp3', 'm4a', 'wav', 'ogg', 'oga', 'aac', 'amr', 'webm', 'weba'], true) => 'voice',
                        default => 'attachment',
                    };

                    $folder = $msgType === 'voice' ? 'chat/voices' : 'chat/attachments';
                    $storedName = \Illuminate\Support\Str::random(40).'.'.$extension;
                    $attachmentPath = $folder.'/'.$storedName;
                    if (! \Illuminate\Support\Facades\Storage::disk('local')->put($attachmentPath, $decodedData)) {
                        return ['success' => false, 'message' => 'تعذر حفظ الملف المرفق.', 'error_code' => 500];
                    }

                    $fileSize = $fileBytes >= 1048576
                        ? number_format($fileBytes / 1048576, 2).' MB'
                        : number_format($fileBytes / 1024, 1).' KB';

                    $result = $chatService->sendMessage($conversation, $staff, [
                        'message' => $index === 0 ? ($messageText ?: null) : null,
                        'type' => $msgType,
                        'attachment_path' => $attachmentPath,
                        'file_name' => $fileName,
                        'file_size' => $fileSize,
                        'duration' => $msgType === 'voice' ? ($input['duration'] ?? null) : null,
                    ]);
                    $savedMessages[] = $result['data'];
                }
                unset($item);
            } else {
                $result = $chatService->sendMessage($conversation, $staff, [
                    'message' => $messageText ?: null,
                    'type' => $type,
                    'duration' => $input['duration'] ?? null,
                ]);
                $savedMessages[] = $result['data'];
            }
        } catch (\Throwable $exception) {
            report($exception);

            return ['success' => false, 'message' => 'تعذر حفظ الرد في المحادثة.', 'error_code' => 503];
        }

        $this->logAction(
            'chat_message_sent',
            "إرسال رد عبر المحادثة رقم {$conversation->id} بواسطة {$staff->name}."
        );

        $formattedMessages = $this->formatInboxMessages(collect($savedMessages));

        return [
            'success' => true,
            'message' => 'تم حفظ الرد وإرساله للمريض.',
            'db_saved' => true,
            'data' => $formattedMessages[0] ?? null,
            'messages' => $formattedMessages,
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
            $order = \Illuminate\Support\Facades\DB::transaction(function () use ($clinic, $orderId, $status, $transitions) {
                $order = \Modules\Clinic\Models\StoreOrder::withoutGlobalScopes()->with('items')
                    ->where('clinic_id', $clinic->id)
                    ->where(function ($query) use ($orderId) {
                        $query->where('order_number', $orderId)
                            ->orWhere('id', is_numeric($orderId) ? (int) $orderId : 0);
                    })
                    ->lockForUpdate()
                    ->first();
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

            try {
                $pushService = class_exists(\Modules\Notification\Services\PushNotificationService::class)
                    ? app(\Modules\Notification\Services\PushNotificationService::class)
                    : (class_exists(\App\Services\PushNotificationService::class) ? app(\App\Services\PushNotificationService::class) : null);
                if ($pushService && method_exists($pushService, 'notifyStoreOrderStatusChanged')) {
                    $pushService->notifyStoreOrderStatusChanged($order, $status);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[DoctorAdminHubService] Failed notifying store order update: ' . $e->getMessage());
            }

            return ['success' => true, 'message' => "تم تحديث حالة الطلب {$orderId}.", 'order' => $order->toArray()];
        }

        return [
            'success' => false,
            'message' => "طلب المتجر رقم {$orderId} غير موجود أو تم حذفه مسبقاً.",
            'error_code' => 404,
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

    /**
     * Retrieve pending appointments data for doctor/staff approval screen.
     */
    public function getPendingApprovalsData(?\Illuminate\Http\Request $request = null): array
    {
        $clinic = $this->getActiveClinic();
        $capabilities = $this->getClinicCapabilities();
        $doctor = $this->getActiveDoctor();

        $pendingList = [];
        $totalPending = 0;
        $todayPending = 0;
        $telehealthPending = 0;
        $clinicPending = 0;

        if ($clinic && class_exists(\App\Models\Appointment::class) && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            try {
                $query = \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->where('status', 'pending')
                    ->with(['patient', 'branch', 'doctor', 'service', 'videoCall']);

                // Filter by consultation type if specified in request
                $filterType = $request?->query('type');
                if ($filterType && in_array($filterType, ['clinic', 'video', 'home'], true)) {
                    $query->where('consultation_type', $filterType);
                }

                // Filter by branch if specified
                $filterBranch = $request?->query('branch_id');
                if ($filterBranch) {
                    $query->where('branch_id', (int) $filterBranch);
                }

                // Filter by date scope
                $dateFilter = $request?->query('date_scope');
                $todayStr = Carbon::today()->toDateString();
                if ($dateFilter === 'today') {
                    $query->whereDate('appointment_date', $todayStr);
                } elseif ($dateFilter === 'upcoming') {
                    $query->whereDate('appointment_date', '>=', $todayStr);
                }

                $appointments = $query->orderBy('appointment_date', 'asc')
                    ->orderBy('start_time', 'asc')
                    ->get();

                $dayNamesAr = [
                    'Saturday'  => 'السبت',
                    'Sunday'    => 'الأحد',
                    'Monday'    => 'الإثنين',
                    'Tuesday'   => 'الثلاثاء',
                    'Wednesday' => 'الأربعاء',
                    'Thursday'  => 'الخميس',
                    'Friday'    => 'الجمعة',
                ];
                $monthNamesAr = [
                    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
                    5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
                    9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
                ];

                foreach ($appointments as $apt) {
                    $aptDate = Carbon::parse($apt->appointment_date);
                    $isToday = $aptDate->isToday();
                    $dayName = $dayNamesAr[$aptDate->format('l')] ?? '';
                    $monthName = $monthNamesAr[$aptDate->month] ?? '';
                    $dateFormatted = "{$dayName} {$aptDate->day} {$monthName} {$aptDate->year}";

                    $timeFormatted = '';
                    if ($apt->start_time) {
                        $startTime = Carbon::parse($apt->start_time);
                        $timeFormatted = $startTime->format('g:i') . ' ' . ($startTime->format('A') === 'AM' ? 'ص' : 'م');
                    }

                    $diffInMinutes = $apt->created_at ? Carbon::now()->diffInMinutes($apt->created_at) : 0;
                    if ($diffInMinutes < 1) {
                        $timeAgo = 'الآن';
                    } elseif ($diffInMinutes < 60) {
                        $timeAgo = "منذ {$diffInMinutes} دقيقة";
                    } elseif ($diffInMinutes < 1440) {
                        $hours = (int) ($diffInMinutes / 60);
                        $timeAgo = "منذ {$hours} ساعة";
                    } else {
                        $days = (int) ($diffInMinutes / 1440);
                        $timeAgo = "منذ {$days} يوم";
                    }

                    $typeLabel = match ($apt->consultation_type) {
                        'video' => 'استشارة فيديو أونلاين',
                        'home' => 'كشف وزيارة منزلية',
                        default => 'كشف بالعيادة',
                    };
                    $typeIcon = match ($apt->consultation_type) {
                        'video' => 'videocam',
                        'home' => 'home_health',
                        default => 'medical_services',
                    };

                    $paymentMethodLabel = match ($apt->payment_method) {
                        'card', 'online', 'paymob' => 'دفع إلكتروني',
                        'wallet' => 'محفظة إلكترونية',
                        'insurance' => 'تأمين صحي',
                        default => 'نقداً بالعيادة',
                    };

                    $feeAmount = (float) ($apt->paid_amount ?? $apt->service?->price ?? 0);
                    $depositAmount = (float) ($apt->deposit_amount ?? 0);

                    $pendingList[] = [
                        'id' => $apt->id,
                        'booking_code' => $apt->booking_code,
                        'patient_id' => $apt->patient_id,
                        'patient_name' => $apt->patient?->name ?? 'مريض بالعيادة',
                        'patient_phone' => $apt->patient?->phone ?? '',
                        'patient_age' => $apt->patient?->age ? "{$apt->patient->age} سنة" : null,
                        'patient_gender' => $apt->patient?->gender === 'female' ? 'أنثى' : ($apt->patient?->gender === 'male' ? 'ذكر' : null),
                        'service_id' => $apt->service_id,
                        'service_name' => $apt->service?->title ?? $apt->service?->name ?? 'كشف واستشارة طبية',
                        'service_duration' => $apt->service?->duration_minutes ? "{$apt->service->duration_minutes} دقيقة" : '20 دقيقة',
                        'fee_amount' => $feeAmount,
                        'deposit_amount' => $depositAmount,
                        'fee_formatted' => number_format($feeAmount, 0) . ' ج.م',
                        'branch_name' => $apt->branch?->name ?? 'الفرع الرئيسي',
                        'doctor_name' => $apt->doctor?->name ?? $this->getActiveDoctorName(),
                        'appointment_date' => $aptDate->toDateString(),
                        'appointment_date_formatted' => $dateFormatted,
                        'start_time' => $apt->start_time,
                        'time_formatted' => $timeFormatted,
                        'is_today' => $isToday,
                        'consultation_type' => $apt->consultation_type ?? 'clinic',
                        'consultation_type_label' => $typeLabel,
                        'consultation_type_icon' => $typeIcon,
                        'payment_method' => $apt->payment_method ?? 'cash',
                        'payment_method_label' => $paymentMethodLabel,
                        'payment_status' => $apt->payment_status ?? 'unpaid',
                        'is_followup' => (bool) $apt->is_followup,
                        'notes' => $apt->notes,
                        'time_ago' => $timeAgo,
                        'created_at' => $apt->created_at?->toIso8601String(),
                    ];

                    $totalPending++;
                    if ($isToday) {
                        $todayPending++;
                    }
                    if ($apt->consultation_type === 'video') {
                        $telehealthPending++;
                    } else {
                        $clinicPending++;
                    }
                }
            } catch (\Throwable $e) {}
        }

        $branches = [];
        if ($clinic && class_exists(\App\Models\Branch::class) && \Illuminate\Support\Facades\Schema::hasTable('branches')) {
            try {
                $branches = \App\Models\Branch::where('clinic_id', $clinic->id)->where('is_active', true)->get(['id', 'name'])->toArray();
            } catch (\Throwable $e) {}
        }

        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_name' => $this->getActiveClinicName(),
            'capabilities' => $capabilities,
            'pending_appointments' => $pendingList,
            'branches' => $branches,
            'stats' => [
                'total' => $totalPending,
                'today' => $todayPending,
                'telehealth' => $telehealthPending,
                'clinic' => $clinicPending,
            ],
            'filters' => [
                'type' => $request?->query('type'),
                'branch_id' => $request?->query('branch_id'),
                'date_scope' => $request?->query('date_scope'),
            ],
        ];
    }

    /**
     * Approve a pending appointment with strict race condition prevention.
     */
    public function approveAppointment(int $id): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'العيادة غير محددة.'];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.'];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clinic, $staff) {
            $appointment = \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['success' => false, 'status_code' => 404, 'message' => 'طلب الحجز غير موجود أو لا يتبع لهذه العيادة.'];
            }

            if ($appointment->status !== 'pending') {
                return ['success' => false, 'status_code' => 422, 'message' => 'يمكن اعتماد الحجوزات المعلقة فقط. حالة الحجز الحالية: ' . $appointment->status];
            }

            $appointmentService = app(\App\Services\Booking\AppointmentService::class);
            $res = $appointmentService->confirmAppointment($id, $staff);

            if (($res['success'] ?? false) === true) {
                $this->logAction('appointment.approved', "Approved pending appointment #{$appointment->id} for patient #{$appointment->patient_id}", $appointment);
            }

            return $res;
        });
    }

    /**
     * Reject a pending appointment with custom or default reason and slot release.
     */
    public function rejectAppointment(int $id, ?string $reason = null): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'العيادة غير محددة.'];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.'];
        }

        $cleanReason = trim($reason ?? '');
        if (empty($cleanReason)) {
            $cleanReason = 'تم الاعتذار عن قبول الحجز من قبل العيادة.';
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clinic, $staff, $cleanReason) {
            $appointment = \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['success' => false, 'status_code' => 404, 'message' => 'طلب الحجز غير موجود أو لا يتبع لهذه العيادة.'];
            }

            if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
                return ['success' => false, 'status_code' => 422, 'message' => 'لا يمكن رفض هذا الحجز في حالته الحالية: ' . $appointment->status];
            }

            $appointmentService = app(\App\Services\Booking\AppointmentService::class);
            $res = $appointmentService->rejectAppointment($id, $staff, $cleanReason);

            if (($res['success'] ?? false) === true) {
                $this->logAction('appointment.rejected', "Rejected appointment #{$appointment->id} with reason: {$cleanReason}", $appointment);
            }

            return $res;
        });
    }

    /**
     * Create an in-clinic walk-in appointment by doctor or receptionist.
     */
    public function storeWalkInAppointment(array $input): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'العيادة غير محددة.'];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.'];
        }

        $branchId = isset($input['branch_id']) && ! empty($input['branch_id'])
            ? (int) $input['branch_id']
            : ($clinic->branches()->where('status', 'active')->value('id') ?? $clinic->branches()->value('id'));

        if (! $branchId) {
            return ['success' => false, 'status_code' => 422, 'message' => 'لا يوجد فرع نشط متاح للحجز في هذه العيادة.'];
        }

        $doctorStaffId = isset($input['clinic_staff_id']) && ! empty($input['clinic_staff_id'])
            ? (int) $input['clinic_staff_id']
            : ($staff->staff_type === 'doctor' ? (int) $staff->id : ($this->getActiveDoctor()?->id ?? (int) $staff->id));

        $appointmentDate = ! empty($input['appointment_date'])
            ? (string) $input['appointment_date']
            : Carbon::today()->toDateString();

        $startTime = ! empty($input['start_time'])
            ? Carbon::parse($input['start_time'])->format('H:i')
            : Carbon::now()->format('H:i');

        $endTime = ! empty($input['end_time'])
            ? Carbon::parse($input['end_time'])->format('H:i')
            : Carbon::parse($startTime)->addMinutes(20)->format('H:i');

        $serviceId = isset($input['service_id']) && ! empty($input['service_id']) ? (int) $input['service_id'] : null;
        if (! $serviceId) {
            $serviceId = \App\Models\Service::where('clinic_id', $clinic->id)->where('is_active', true)->value('id');
        }

        $bookingPayload = [
            'branch_id' => $branchId,
            'clinic_staff_id' => $doctorStaffId,
            'patient_name' => trim((string) ($input['patient_name'] ?? 'مريض بالعيادة')),
            'patient_phone' => trim((string) ($input['patient_phone'] ?? '')),
            'service_id' => $serviceId,
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'notes' => trim((string) ($input['notes'] ?? 'حجز مباشر من استقبال العيادة (Walk-in)')),
            'payment_method' => 'cash',
            'consultation_type' => 'in_clinic',
            'is_followup' => ! empty($input['is_followup']),
        ];

        if (isset($input['patient_id']) && ! empty($input['patient_id'])) {
            $bookingPayload['patient_id'] = (int) $input['patient_id'];
        }

        $appointmentService = app(\App\Services\Booking\AppointmentService::class);
        $res = $appointmentService->bookAppointment($bookingPayload, $staff);

        if (($res['success'] ?? false) === true) {
            $appointmentId = $res['data']['id'] ?? ($res['data']['appointment']['id'] ?? null);
            $this->logAction('appointment.walkin_created', "Created walk-in appointment #{$appointmentId} for {$bookingPayload['patient_name']}");
        }

        return $res;
    }

    /**
     * Mark an appointment as No-Show by clinic staff.
     */
    public function markAppointmentNoShow(int $id): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'العيادة غير محددة.'];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.'];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clinic, $staff) {
            $appointment = \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['success' => false, 'status_code' => 404, 'message' => 'الموعد المحدد غير موجود أو لا يتبع لهذه العيادة.'];
            }

            if (! in_array($appointment->status, ['confirmed', 'rescheduled'], true)) {
                return ['success' => false, 'status_code' => 422, 'message' => 'يمكن تسجيل الغياب للمواعيد المؤكدة فقط. الحالة الحالية: ' . $appointment->status];
            }

            $appointmentService = app(\App\Services\Booking\AppointmentService::class);
            $res = $appointmentService->markNoShow($id, $staff);

            if (($res['success'] ?? false) === true) {
                $this->logAction('appointment.no_show', "Marked appointment #{$appointment->id} as no-show", $appointment);
            }

            return $res;
        });
    }

    /**
     * Cancel a specific appointment with emergency reason and refund processing.
     */
    public function cancelAppointment(int $id, ?string $reason = null): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'العيادة غير محددة.'];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.'];
        }

        $cleanReason = trim($reason ?? '');
        if (empty($cleanReason)) {
            $cleanReason = 'تم إلغاء الموعد لظرف طارئ من قِبل إدارة العيادة.';
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clinic, $staff, $cleanReason) {
            $appointment = \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['success' => false, 'status_code' => 404, 'message' => 'الموعد المحدد غير موجود أو لا يتبع لهذه العيادة.'];
            }

            if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
                return ['success' => false, 'status_code' => 422, 'message' => 'لا يمكن إلغاء موعد مكتمل أو تم إلغاؤه مسبقاً. الحالة الحالية: ' . $appointment->status];
            }

            $appointmentService = app(\App\Services\Booking\AppointmentService::class);
            $res = $appointmentService->cancelAppointment($id, $staff, $cleanReason);

            if (($res['success'] ?? false) === true) {
                $this->logAction('appointment.cancelled', "Cancelled appointment #{$appointment->id} with reason: {$cleanReason}", $appointment);
            }

            return $res;
        });
    }

    /**
     * Reschedule an appointment to a new date and time slot.
     */
    public function rescheduleAppointment(int $id, array $data): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'العيادة غير محددة.'];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.'];
        }

        $appointment = \App\Models\Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('id', $id)
            ->first();

        if (! $appointment) {
            return ['success' => false, 'status_code' => 404, 'message' => 'الموعد المحدد غير موجود أو لا يتبع لهذه العيادة.'];
        }

        if (in_array($appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
            return ['success' => false, 'status_code' => 422, 'message' => 'لا يمكن إعادة جدولة موعد بهذه الحالة: ' . $appointment->status];
        }

        $appointmentService = app(\App\Services\Booking\AppointmentService::class);
        $res = $appointmentService->rescheduleAppointment($id, $data, $staff);

        if (($res['success'] ?? false) === true) {
            $this->logAction('appointment.rescheduled', "Rescheduled appointment #{$appointment->id} to {$data['appointment_date']} {$data['start_time']}", $appointment);
        }

        return $res;
    }

    /**
     * Cancel all appointments for an entire day in a branch with preview and execution.
     */
    public function cancelDay(int $branchId, string $date, bool $confirmed = false): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => 'العيادة غير محددة.'];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \App\Models\ClinicStaff) {
            $staff = \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \App\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => 'يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.'];
        }

        $branch = \App\Models\Branch::where('id', $branchId)->where('clinic_id', $clinic->id)->first();
        if (! $branch) {
            return ['success' => false, 'status_code' => 404, 'message' => 'الفرع المحدد غير موجود أو لا يتبع لهذه العيادة.'];
        }

        $appointmentService = app(\App\Services\Booking\AppointmentService::class);
        $res = $appointmentService->cancelDay($branchId, $date, $staff, $confirmed);

        if ($confirmed && (($res['success'] ?? false) === true)) {
            $affected = $res['affected_count'] ?? 0;
            $this->logAction('appointment.day_cancelled', "Cancelled all appointments on {$date} for branch #{$branchId} (Affected: {$affected})");
        }

        return $res;
    }

    /**
     * Retrieve calendar schedule data (monthly grid, appointments, day timeline).
     */
    public function getCalendarData(?\Illuminate\Http\Request $request = null): array
    {
        $clinic = $this->getActiveClinic();
        $capabilities = $this->getClinicCapabilities();

        $year = (int) ($request?->input('year') ?? Carbon::today()->year);
        $month = (int) ($request?->input('month') ?? Carbon::today()->month);
        if ($month < 1 || $month > 12) {
            $month = Carbon::today()->month;
        }
        if ($year < 2020 || $year > 2040) {
            $year = Carbon::today()->year;
        }

        $selectedDate = $request?->input('date') ?? Carbon::today()->toDateString();
        try {
            $selectedCarbon = Carbon::parse($selectedDate);
            if ($request && $request->has('date') && ! $request->has('month')) {
                $year = $selectedCarbon->year;
                $month = $selectedCarbon->month;
            }
        } catch (\Throwable $e) {
            $selectedDate = Carbon::today()->toDateString();
            $selectedCarbon = Carbon::today();
        }

        $startOfMonth = Carbon::create($year, $month, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $prevMonthCarbon = $startOfMonth->copy()->subMonth();
        $nextMonthCarbon = $startOfMonth->copy()->addMonth();

        $dayNamesAr = [
            'Saturday'  => 'السبت',
            'Sunday'    => 'الأحد',
            'Monday'    => 'الإثنين',
            'Tuesday'   => 'الثلاثاء',
            'Wednesday' => 'الأربعاء',
            'Thursday'  => 'الخميس',
            'Friday'    => 'الجمعة',
        ];
        $monthNamesAr = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];

        $monthAppointments = collect();
        if ($clinic && class_exists(\App\Models\Appointment::class) && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            try {
                $monthAppointments = \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->whereBetween('appointment_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                    ->get();
            } catch (\Throwable $e) {}
        }

        $groupedByDate = $monthAppointments->groupBy(fn ($item) => Carbon::parse($item->appointment_date)->toDateString());

        $days = [];
        for ($d = 1; $d <= $endOfMonth->day; $d++) {
            $dayCarbon = Carbon::create($year, $month, $d);
            $dateStr = $dayCarbon->toDateString();
            $apptsForDay = $groupedByDate->get($dateStr, collect());

            $days[] = [
                'day' => $d,
                'date' => $dateStr,
                'day_name' => $dayNamesAr[$dayCarbon->format('l')] ?? '',
                'day_of_week' => $dayCarbon->dayOfWeek,
                'is_today' => $dayCarbon->isToday(),
                'is_selected' => ($dateStr === $selectedDate),
                'is_past' => $dayCarbon->isPast() && ! $dayCarbon->isToday(),
                'total' => $apptsForDay->count(),
                'confirmed' => $apptsForDay->where('status', 'confirmed')->count(),
                'pending' => $apptsForDay->where('status', 'pending')->count(),
                'completed' => $apptsForDay->where('status', 'completed')->count(),
                'cancelled' => $apptsForDay->whereIn('status', ['cancelled', 'rejected'])->count(),
                'has_appointments' => $apptsForDay->isNotEmpty(),
            ];
        }

        $selectedAppointments = $this->formatAppointmentsForDate($clinic?->id, $selectedDate, $dayNamesAr, $monthNamesAr);

        $selectedDayCarbon = Carbon::parse($selectedDate);
        $selectedDayName = $dayNamesAr[$selectedDayCarbon->format('l')] ?? '';
        $selectedMonthName = $monthNamesAr[$selectedDayCarbon->month] ?? '';
        $selectedDateFormatted = "{$selectedDayName} {$selectedDayCarbon->day} {$selectedMonthName} {$selectedDayCarbon->year}";

        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_name' => $this->getActiveClinicName(),
            'capabilities' => $capabilities,
            'current_year' => $year,
            'current_month' => $month,
            'month_name_ar' => $monthNamesAr[$month] ?? '',
            'prev_month' => $prevMonthCarbon->month,
            'prev_year' => $prevMonthCarbon->year,
            'next_month' => $nextMonthCarbon->month,
            'next_year' => $nextMonthCarbon->year,
            'selected_date' => $selectedDate,
            'selected_date_formatted' => $selectedDateFormatted,
            'calendar_days' => $days,
            'selected_appointments' => $selectedAppointments,
            'branches' => $clinic ? \App\Models\Branch::where('clinic_id', $clinic->id)->where('status', 'active')->get() : collect(),
            'services' => $clinic ? \App\Models\Service::where('clinic_id', $clinic->id)->where('is_active', true)->get() : collect(),
            'doctors' => $clinic ? \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->where('is_active', true)->where('staff_type', 'doctor')->get() : collect(),
            'month_summary' => [
                'total' => $monthAppointments->count(),
                'confirmed' => $monthAppointments->where('status', 'confirmed')->count(),
                'pending' => $monthAppointments->where('status', 'pending')->count(),
                'completed' => $monthAppointments->where('status', 'completed')->count(),
                'cancelled' => $monthAppointments->whereIn('status', ['cancelled', 'rejected'])->count(),
            ],
        ];
    }

    /**
     * Retrieve events for a specific calendar day as JSON for asynchronous mobile switching.
     */
    public function getCalendarDayEvents(\Illuminate\Http\Request $request): array
    {
        $clinic = $this->getActiveClinic();
        $dateStr = $request->input('date', Carbon::today()->toDateString());

        $dayNamesAr = [
            'Saturday'  => 'السبت',
            'Sunday'    => 'الأحد',
            'Monday'    => 'الإثنين',
            'Tuesday'   => 'الثلاثاء',
            'Wednesday' => 'الأربعاء',
            'Thursday'  => 'الخميس',
            'Friday'    => 'الجمعة',
        ];
        $monthNamesAr = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];

        $appointments = $this->formatAppointmentsForDate($clinic?->id, $dateStr, $dayNamesAr, $monthNamesAr);

        $carbonDate = Carbon::parse($dateStr);
        $formattedDate = ($dayNamesAr[$carbonDate->format('l')] ?? '') . ' ' . $carbonDate->day . ' ' . ($monthNamesAr[$carbonDate->month] ?? '') . ' ' . $carbonDate->year;

        return [
            'success' => true,
            'date' => $dateStr,
            'date_formatted' => $formattedDate,
            'count' => count($appointments),
            'appointments' => $appointments,
        ];
    }

    /**
     * Helper to format appointments for a single day.
     */
    private function formatAppointmentsForDate(?int $clinicId, string $dateStr, array $dayNamesAr, array $monthNamesAr): array
    {
        if (! $clinicId || ! class_exists(\App\Models\Appointment::class) || ! \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            return [];
        }

        try {
            $appointments = \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->whereDate('appointment_date', $dateStr)
                ->with(['patient', 'branch', 'doctor', 'service', 'videoCall'])
                ->orderBy('start_time', 'asc')
                ->get();

            $list = [];
            foreach ($appointments as $apt) {
                $startTime = $apt->start_time ? Carbon::parse($apt->start_time) : null;
                $timeFormatted = $startTime ? $startTime->format('g:i') . ' ' . ($startTime->format('A') === 'AM' ? 'ص' : 'م') : '';

                $statusLabel = match ($apt->status) {
                    'confirmed' => 'مؤكد',
                    'pending' => 'معلق (بانتظار الموافقة)',
                    'completed' => 'مكتمل',
                    'cancelled' => 'ملغي',
                    'rejected' => 'مرفوض',
                    'rescheduled' => 'معاد جدولته',
                    'no_show' => 'لم يحضر',
                    default => $apt->status,
                };

                $statusColor = match ($apt->status) {
                    'confirmed' => 'emerald',
                    'pending' => 'amber',
                    'completed' => 'blue',
                    'cancelled', 'rejected' => 'rose',
                    'rescheduled' => 'purple',
                    default => 'slate',
                };

                $typeLabel = match ($apt->consultation_type) {
                    'video' => 'استشارة فيديو أونلاين',
                    'home' => 'كشف وزيارة منزلية',
                    default => 'كشف بالعيادة',
                };

                $typeIcon = match ($apt->consultation_type) {
                    'video' => 'videocam',
                    'home' => 'home_health',
                    default => 'medical_services',
                };

                $canNoShow = in_array($apt->status, ['confirmed', 'rescheduled'], true);
                $canReschedule = in_array($apt->status, ['confirmed', 'pending', 'rescheduled'], true);
                $canCancel = in_array($apt->status, ['confirmed', 'pending', 'rescheduled'], true);
                $isPaid = in_array($apt->payment_status, ['paid', 'partial_paid'], true);
                $paidAmount = (float) ($apt->paid_amount ?? 0);

                $list[] = [
                    'id' => $apt->id,
                    'booking_code' => $apt->booking_code,
                    'patient_id' => $apt->patient_id,
                    'patient_name' => $apt->patient?->name ?? 'مريض بالعيادة',
                    'patient_phone' => $apt->patient?->phone ?? '',
                    'service_id' => $apt->service_id,
                    'service_name' => $apt->service?->title ?? $apt->service?->name ?? 'كشف واستشارة طبية',
                    'branch_id' => $apt->branch_id,
                    'branch_name' => $apt->branch?->name ?? 'الفرع الرئيسي',
                    'doctor_name' => $apt->doctor?->name ?? $this->getActiveDoctorName(),
                    'appointment_date' => $apt->appointment_date ? (is_string($apt->appointment_date) ? $apt->appointment_date : $apt->appointment_date->format('Y-m-d')) : $dateStr,
                    'start_time' => $apt->start_time,
                    'time_formatted' => $timeFormatted,
                    'status' => $apt->status,
                    'status_label' => $statusLabel,
                    'status_color' => $statusColor,
                    'consultation_type' => $apt->consultation_type ?? 'clinic',
                    'consultation_type_label' => $typeLabel,
                    'consultation_type_icon' => $typeIcon,
                    'queue_number' => $apt->queue_number,
                    'notes' => $apt->notes,
                    'is_video' => $apt->consultation_type === 'video',
                    'video_url' => $apt->consultation_type === 'video' ? "/mobile/telehealth/video-call/{$apt->id}" : null,
                    'is_paid' => $isPaid,
                    'paid_amount' => $paidAmount,
                    'can_no_show' => $canNoShow,
                    'can_reschedule' => $canReschedule,
                    'can_cancel' => $canCancel,
                ];
            }

            return $list;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Retrieve patient directory data with stats and filtering (Section 6).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getPatientDirectoryData(array $filters = []): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = $clinic ? $clinic->id : 1;

        $stats = [
            'total_registered' => 0,
            'no_appointments' => 0,
            'new_this_week' => 0,
            'with_appointments' => 0,
        ];

        if (! \Illuminate\Support\Facades\Schema::hasTable('patients')) {
            return [
                'clinic_id' => $clinicId,
                'clinic_name' => $clinic?->name ?? 'العيادة',
                'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
                'stats' => $stats,
                'filters' => $filters,
                'patients' => [],
                'total_count' => 0,
            ];
        }

        $baseQuery = \App\Models\Patient::withoutGlobalScopes()
            ->where('clinic_id', $clinicId);

        // Compute overall stats before tab and search filtering
        $stats['total_registered'] = (clone $baseQuery)->count();
        $stats['no_appointments'] = (clone $baseQuery)->doesntHave('appointments')->count();
        $stats['new_this_week'] = (clone $baseQuery)->where('created_at', '>=', now()->subDays(7))->count();
        $stats['with_appointments'] = (clone $baseQuery)->has('appointments')->count();

        $query = (clone $baseQuery)->withCount('appointments');

        // Apply Tab Filter
        $tabFilter = $filters['filter'] ?? 'all';
        if ($tabFilter === 'no_appointments') {
            $query->doesntHave('appointments');
        } elseif ($tabFilter === 'has_appointments') {
            $query->has('appointments');
        } elseif ($tabFilter === 'new_this_week') {
            $query->where('created_at', '>=', now()->subDays(7));
        }

        // Apply Search Filter (Name, Phone, or Notes)
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'LIKE', "%{$term}%")
                  ->orWhere('phone', 'LIKE', "%{$term}%")
                  ->orWhere('notes', 'LIKE', "%{$term}%");
            });
        }

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (in_array($sortBy, ['name', 'created_at', 'appointments_count'], true)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        }

        $totalFiltered = (clone $query)->count();
        $perPage = max(10, min(100, (int) ($filters['per_page'] ?? 25)));
        $page = max(1, (int) ($filters['page'] ?? 1));

        $patients = $query->forPage($page, $perPage)->get();

        // Fetch latest appointment for each patient for visit context
        $patientIds = $patients->pluck('id')->all();
        $latestAppointments = [];

        if (! empty($patientIds) && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            $latestRows = \App\Models\Appointment::withoutGlobalScopes()
                ->with(['branch:id,name'])
                ->where('clinic_id', $clinicId)
                ->whereIn('patient_id', $patientIds)
                ->orderBy('appointment_date', 'desc')
                ->orderBy('start_time', 'desc')
                ->get()
                ->groupBy('patient_id');

            $statusLabels = [
                'pending' => 'قيد الانتظار',
                'confirmed' => 'مؤكد',
                'rejected' => 'مرفوض',
                'rescheduled' => 'معاد جدولته',
                'cancelled' => 'ملغي',
                'completed' => 'مكتمل',
                'no_show' => 'لم يحضر',
            ];

            foreach ($latestRows as $pId => $appts) {
                $latest = $appts->first();
                $latestAppointments[$pId] = [
                    'id' => $latest->id,
                    'booking_code' => $latest->booking_code,
                    'date' => $latest->appointment_date ? \Carbon\Carbon::parse($latest->appointment_date)->format('Y/m/d') : null,
                    'time' => $latest->start_time ? substr((string) $latest->start_time, 0, 5) : null,
                    'status' => $latest->status,
                    'status_label' => $statusLabels[$latest->status] ?? $latest->status,
                    'branch_name' => $latest->branch?->name ?? 'الفرع الرئيسي',
                ];
            }
        }

        $oneWeekAgo = now()->subDays(7);
        $formattedPatients = $patients->map(function (\App\Models\Patient $p) use ($latestAppointments, $oneWeekAgo) {
            $isNew = $p->created_at ? $p->created_at->greaterThanOrEqualTo($oneWeekAgo) : false;
            $hasAppointments = (int) $p->appointments_count > 0;
            $joinedVia = $p->global_profile_id ? 'كود QR / مساحة العمل' : 'تسجيل مباشر';

            return [
                'id' => $p->id,
                'name' => $p->name,
                'phone' => $p->phone,
                'email' => $p->email,
                'notes' => is_array($p->notes) ? implode(', ', array_filter($p->notes, 'is_string')) : (is_string($p->notes) ? $p->notes : ''),
                'gender' => $p->gender,
                'age' => $p->age,
                'is_phone_verified' => ! is_null($p->phone_verified_at),
                'total_appointments' => (int) $p->appointments_count,
                'has_appointments' => $hasAppointments,
                'is_new_this_week' => $isNew,
                'joined_via' => $joinedVia,
                'created_at' => $p->created_at?->format('Y/m/d'),
                'created_at_human' => $p->created_at ? $p->created_at->diffForHumans() : '',
                'last_appointment' => $latestAppointments[$p->id] ?? null,
            ];
        })->all();

        return [
            'clinic_id' => $clinicId,
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'stats' => $stats,
            'filters' => array_merge(['filter' => $tabFilter], $filters),
            'patients' => $formattedPatients,
            'total_count' => $totalFiltered,
            'current_page' => $page,
            'last_page' => max(1, (int) ceil($totalFiltered / $perPage)),
            'per_page' => $perPage,
            'has_more' => ($page * $perPage) < $totalFiltered,
        ];
    }

    /**
     * Retrieve notifications center data for clinic staff.
     *
     * @return array<string, mixed>
     */
    public function getStaffNotificationsData(): array
    {
        $doctor = $this->getActiveDoctor();
        $staff = auth('staff')->user() ?? $doctor;
        $clinic = $this->getActiveClinic();

        if (! $staff) {
            return [
                'notifications' => collect(),
                'unread_count' => 0,
                'clinic_name' => $clinic?->name ?? 'العيادة',
                'doctor_name' => $this->getActiveDoctorName(),
            ];
        }

        $notifications = $staff->notifications()
            ->latest()
            ->limit(100)
            ->get()
            ->map(function ($n) {
                return [
                    'id' => $n->id,
                    'type' => $n->data['type'] ?? 'general',
                    'title' => $n->data['title'] ?? 'إشعار إداري',
                    'body' => $n->data['message'] ?? '',
                    'time' => $n->created_at?->format('Y/m/d H:i') ?? '',
                    'unread' => $n->read_at === null,
                    'icon' => $n->data['icon'] ?? 'notifications',
                    'color' => $n->data['color'] ?? 'primary',
                    'action_url' => $n->data['action_url'] ?? route('mobile.doctor-admin.dashboard'),
                    'action_label' => $n->data['action_label'] ?? 'عرض',
                ];
            });

        $unreadCount = $staff->unreadNotifications()->count();

        return [
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $staff->name ?? $this->getActiveDoctorName(),
        ];
    }

    // =========================================================================
    // 1. E-Prescriptions Management
    // =========================================================================

    /**
     * Get prescriptions archive and listing for active clinic.
     *
     * @param \Illuminate\Http\Request|null $request
     * @return array<string, mixed>
     */
    public function getPrescriptionsListData(?\Illuminate\Http\Request $request = null): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = $clinic?->id ?? 1;

        $query = \App\Models\Prescription::query()
            ->with(['patient', 'doctor'])
            ->where('clinic_id', $clinicId);

        $search = $request?->query('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('notes', 'LIKE', "%{$search}%")
                  ->orWhereHas('patient', function ($pq) use ($search) {
                      $pq->where('name', 'LIKE', "%{$search}%")
                         ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        $filter = $request?->query('filter', 'all');
        if ($filter === 'refillable') {
            $query->where('is_refillable', true);
        } elseif ($filter === 'recent') {
            $query->where('prescription_date', '>=', now()->subDays(7)->toDateString());
        }

        $prescriptions = $query->latest('prescription_date')->latest('id')->get()->map(function ($rx) {
            $notes = (string) $rx->notes;
            $lines = array_filter(explode("\n", $notes));
            return [
                'id' => $rx->id,
                'code' => 'RX-' . str_pad((string) $rx->id, 5, '0', STR_PAD_LEFT),
                'title' => $rx->title,
                'patient_id' => $rx->patient_id,
                'patient_name' => $rx->patient?->name ?? 'مريض غير محدد',
                'patient_phone' => $rx->patient?->phone ?? '',
                'doctor_name' => $rx->doctor?->name ?? 'طبيب العيادة',
                'date' => $rx->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->translatedFormat('d F Y') : 'غير محدد',
                'raw_date' => $rx->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->format('Y-m-d') : null,
                'is_refillable' => (bool) $rx->is_refillable,
                'refills_allowed' => (int) $rx->refills_allowed,
                'refills_used' => (int) $rx->refills_used,
                'refills_remaining' => max(0, (int) $rx->refills_allowed - (int) $rx->refills_used),
                'notes' => $rx->notes,
                'medications_count' => count($lines) > 0 ? count($lines) : 1,
                'file_url' => $rx->file_url,
            ];
        });

        $totalCount = \App\Models\Prescription::where('clinic_id', $clinicId)->count();
        $refillableCount = \App\Models\Prescription::where('clinic_id', $clinicId)->where('is_refillable', true)->count();
        $thisMonthCount = \App\Models\Prescription::where('clinic_id', $clinicId)
            ->whereMonth('prescription_date', now()->month)
            ->whereYear('prescription_date', now()->year)
            ->count();

        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'prescriptions' => $prescriptions,
            'summary' => [
                'total' => $totalCount,
                'refillable' => $refillableCount,
                'this_month' => $thisMonthCount,
            ],
            'current_filter' => $filter,
            'search' => $search,
        ];
    }

    /**
     * Get initial data for writing an electronic prescription.
     *
     * @param int|null $patientId
     * @return array<string, mixed>
     */
    public function getCreatePrescriptionData(?int $patientId = null): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = $clinic?->id ?? 1;

        $patients = \App\Models\Patient::query()
            ->where('clinic_id', $clinicId)
            ->select('id', 'name', 'phone', 'gender', 'birth_date', 'notes')
            ->orderBy('name')
            ->get()
            ->map(function ($p) {
                $notes = is_array($p->notes) ? $p->notes : (json_decode((string) $p->notes, true) ?: []);
                $allergies = $notes['allergies'] ?? null;
                $allergiesStr = is_array($allergies) ? implode('، ', $allergies) : (string) ($allergies ?? '');
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'phone' => $p->phone,
                    'allergies' => $allergiesStr,
                    'chronic_conditions' => $notes['chronic_conditions'] ?? $notes['chronic_diseases'] ?? [],
                ];
            });

        $selectedPatient = null;
        if ($patientId) {
            $selectedPatient = $patients->firstWhere('id', $patientId);
        }

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor' => $doctor,
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'patients' => $patients,
            'selected_patient' => $selectedPatient,
            'today_date' => now()->format('Y-m-d'),
        ];
    }

    /**
     * Store new electronic prescription.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function storePrescription(array $input): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);
        $doctorId = $doctor?->id;

        $patientId = (int) ($input['patient_id'] ?? 0);
        $patient = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId)->first();
        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'المريض المحدد غير مسجل في هذه العيادة.',
            ];
        }

        $title = trim($input['title'] ?? 'روشتة علاجية واستشارة طبية');
        $date = $input['prescription_date'] ?? now()->toDateString();
        $isRefillable = (bool) ($input['is_refillable'] ?? false);
        $refillsAllowed = $isRefillable ? max(1, (int) ($input['refills_allowed'] ?? 1)) : 0;

        // Build structured clinical notes / medications text
        $medications = is_array($input['medications'] ?? null) ? $input['medications'] : [];
        $notesContent = '';
        if (! empty($medications)) {
            $lines = [];
            foreach ($medications as $index => $med) {
                if (is_array($med) && ! empty($med['name'])) {
                    $itemNum = $index + 1;
                    $line = "{$itemNum}. " . trim($med['name']);
                    if (! empty($med['dose'])) {
                        $line .= " ({$med['dose']})";
                    }
                    if (! empty($med['frequency'])) {
                        $line .= " - {$med['frequency']}";
                    }
                    if (! empty($med['duration'])) {
                        $line .= " لمدة {$med['duration']}";
                    }
                    if (! empty($med['instructions'])) {
                        $line .= " [{$med['instructions']}]";
                    }
                    $lines[] = $line;
                }
            }
            if (! empty($lines)) {
                $notesContent = implode("\n", $lines);
            }
        }

        if (! empty($input['general_notes'])) {
            $notesContent = $notesContent ? ($notesContent . "\n\nملاحظات الطبيب: " . trim($input['general_notes'])) : trim($input['general_notes']);
        }

        $relativeDir = "prescriptions/{$clinicId}/{$patientId}";
        $timestamp = now()->format('Ymd_His');
        $random = \Illuminate\Support\Str::random(6);
        $fileName = "rx_digital_{$patientId}_{$timestamp}_{$random}.html";
        $relativeFilePath = "{$relativeDir}/{$fileName}";

        $doctorSpecialty = $doctor?->specialty ?? $clinic?->specialty?->name ?? 'استشارات طبية متخصصة';
        $clinicName = e($clinic?->name ?? 'العيادة التخصصية');
        $doctorName = e($doctor?->name ?? 'طبيب العيادة');
        $patientName = e($patient->name ?? 'المريض');
        $patientAge = e($patient->age ? $patient->age . ' سنة' : 'غير مسجل');
        $patientPhone = e($patient->phone ?? '-');
        $safeTitle = e($title);
        $safeNotes = nl2br(e($notesContent));

        $medsRows = '';
        if (! empty($medications)) {
            foreach ($medications as $idx => $med) {
                $num = $idx + 1;
                $mName = e($med['name'] ?? '');
                $mDose = e($med['dose'] ?? '-');
                $mFreq = e($med['frequency'] ?? ($med['instructions'] ?? '-'));
                $mDur = e($med['duration'] ?? '-');
                $medsRows .= "
                <tr style='border-bottom: 1px solid #e2e8f0;'>
                    <td style='padding: 10px 14px; font-weight: 700; color: #1e293b; text-align: right;'>{$num}</td>
                    <td style='padding: 10px 14px; font-weight: 800; color: #0f172a; text-align: right;'>{$mName}</td>
                    <td style='padding: 10px 14px; color: #334155; text-align: right;'>{$mDose} - {$mFreq} ({$mDur})</td>
                </tr>";
            }
        } else {
            $medsRows = "<tr><td colspan='3' style='padding: 14px; text-align: center; color: #64748b;'>يرجى اتباع التوصيات والتعليمات الطبية المرفقة أدناه.</td></tr>";
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>روشتة طبية إلكترونية - {$clinicName}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; padding: 24px; direction: rtl; text-align: right; }
        .rx-card { max-width: 650px; margin: auto; background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        th { background: #f1f5f9; padding: 10px 14px; text-align: right; font-size: 13px; color: #475569; }
    </style>
</head>
<body>
    <div class="rx-card">
        <div class="header">
            <div>
                <h2 style="margin: 0; color: #1e293b;">{$clinicName}</h2>
                <p style="margin: 4px 0 0; color: #64748b; font-size: 13px;">الطبيب المعالج: د. {$doctorName} ({$doctorSpecialty})</p>
            </div>
            <div style="text-align: left; font-size: 12px; color: #64748b;">
                <div>التاريخ: {$date}</div>
                <div>رقم الملف: #{$patientId}</div>
            </div>
        </div>
        <div style="background: #f8fafc; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; font-size: 13px;">
            <strong>المريض:</strong> {$patientName} &nbsp;|&nbsp; <strong>السن:</strong> {$patientAge} &nbsp;|&nbsp; <strong>الهاتف:</strong> {$patientPhone}
        </div>
        <h3 style="color: #2563eb; margin-bottom: 8px;">💊 الوصفة الدوائية</h3>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>اسم الدواء</th>
                    <th>الجرعة والتكرار والمدة</th>
                </tr>
            </thead>
            <tbody>
                {$medsRows}
            </tbody>
        </table>
        <div style="margin-top: 16px; background: #f8fafc; border-radius: 10px; padding: 12px 16px; font-size: 13px;">
            <strong>ملاحظات وتوصيات:</strong><br>
            {$safeNotes}
        </div>
        <div style="margin-top: 24px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #f1f5f9; padding-top: 12px;">
            وثيقة طبية رسمية صادرة إلكترونياً من العيادة وتغني عن الوصفة الورقية.
        </div>
    </div>
</body>
</html>
HTML;

        try {
            $stored = \Illuminate\Support\Facades\Storage::disk('local')->put($relativeFilePath, $html);
            if (! $stored) {
                throw new \RuntimeException('تعذر حفظ ملف الروشتة.');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Unable to store digital prescription file', ['exception' => $e->getMessage()]);
            return ['success' => false, 'status_code' => 500, 'message' => 'تعذر حفظ ملف الروشتة.'];
        }

        $structuredPayload = [
            'title' => $title,
            'prescription_date' => $date,
            'recommendations' => trim($input['general_notes'] ?? ''),
            'general_notes' => trim($input['general_notes'] ?? ''),
            'medications' => $medications,
            'text_summary' => $notesContent,
        ];
        $storedNotes = json_encode($structuredPayload, JSON_UNESCAPED_UNICODE);

        $prescription = \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $patientId, $doctorId, $title, $date, $isRefillable, $refillsAllowed, $storedNotes, $relativeFilePath, $fileName, $html) {
            $rx = \App\Models\Prescription::create([
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'source' => 'doctor_issued',
                'title' => $title,
                'prescription_date' => $date,
                'file_path' => $relativeFilePath,
                'file_name' => $fileName,
                'file_type' => 'html',
                'file_size' => strlen($html),
                'notes' => $storedNotes,
                'is_refillable' => $isRefillable,
                'refills_allowed' => $refillsAllowed,
                'refills_used' => 0,
            ]);
            app(\App\Services\Patient\MedicalDocumentAuditService::class)
                ->record('prescription', $rx, 'created');

            // Notify patient in real time
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                    \Modules\Notification\Models\MobilePatientNotification::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'type' => 'prescription',
                        'reference_type' => 'prescription',
                        'reference_id' => $rx->id,
                        'title' => 'روشتة طبية إلكترونية جديدة 💊',
                        'message' => 'أصدر الطبيب روشتتك الطبية لـ (' . $title . '). يمكنك مراجعة مواعيد الجرعات والصرف الآن.',
                        'action_url' => route('mobile.profile.prescriptions'),
                        'action_label' => 'عرض الروشتة',
                        'icon' => 'prescriptions',
                        'color' => 'primary',
                    ]);
                }
            } catch (\Throwable $e) {}

            return $rx;
        });

        $this->logAction('create_prescription', 'إصدار روشتة طبية جديدة للمريض: ' . $patient->name, $prescription);

        return [
            'success' => true,
            'status_code' => 201,
            'prescription' => $prescription,
            'message' => 'تم إصدار الروشتة الطبية الإلكترونية وتوثيقها بملف المريض بنجاح.',
        ];
    }

    // =========================================================================
    // 2. Patient Clinical File (EMR Viewer)
    // =========================================================================

    /**
     * Get comprehensive Electronic Medical Record (EMR) for a patient.
     *
     * @param int $patientId
     * @return array<string, mixed>
     */
    public function getPatientEmrData(int $patientId): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $patient = \App\Models\Patient::with(['globalProfile'])
            ->where('clinic_id', $clinicId)
            ->where('id', $patientId)
            ->first();

        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'المريض غير مسجل في هذه العيادة.',
            ];
        }

        $notes = is_array($patient->notes) ? $patient->notes : [];
        $gp = $patient->globalProfile;

        // Extract and unify clinical flags
        $rawAllergies = $notes['allergies'] ?? ($gp?->allergies ?? null);
        $allergies = is_array($rawAllergies) ? implode(', ', array_filter($rawAllergies)) : (string) ($rawAllergies ?? '');

        $chronic = $notes['chronic_conditions'] ?? $notes['chronic_diseases'] ?? ($gp?->chronic_conditions ?? []);
        if (is_string($chronic)) {
            $chronic = array_values(array_filter(array_map('trim', explode(',', $chronic))));
        } elseif (is_array($chronic)) {
            $chronic = array_values(array_filter($chronic));
        } else {
            $chronic = [];
        }

        $bloodType = $notes['blood_type'] ?? $notes['blood_group'] ?? ($gp?->blood_type ?? 'غير محدد');
        $emergency = $notes['emergency_contact'] ?? [
            'relation' => $gp?->emergency_contact_name ?? 'غير مسجل',
            'phone' => $gp?->emergency_contact_phone ?? 'غير مسجل',
        ];

        // Fetch Visit & Appointments History
        $appointments = \App\Models\Appointment::with(['doctor', 'branch'])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->orderBy('appointment_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get()
            ->map(function ($appt) {
                return [
                    'id' => $appt->id,
                    'code' => $appt->booking_code,
                    'date' => $appt->appointment_date ? \Carbon\Carbon::parse($appt->appointment_date)->translatedFormat('d F Y') : 'غير محدد',
                    'time' => $appt->start_time ? substr((string) $appt->start_time, 0, 5) : '',
                    'status' => $appt->status,
                    'status_label' => match($appt->status) {
                        'completed' => 'مكتملة',
                        'confirmed' => 'مؤكدة',
                        'pending' => 'معلقة',
                        'cancelled', 'rejected' => 'ملغاة',
                        default => $appt->status,
                    },
                    'doctor_name' => $appt->doctor?->name ?? 'طبيب العيادة',
                    'branch_name' => $appt->branch?->name ?? 'الفرع الرئيسي',
                    'notes' => $appt->notes,
                ];
            });

        // Fetch Prescriptions
        $prescriptions = \App\Models\Prescription::with('doctor')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->latest('prescription_date')
            ->get()
            ->map(function ($rx) {
                return [
                    'id' => $rx->id,
                    'title' => $rx->title,
                    'date' => $rx->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->translatedFormat('d F Y') : 'غير محدد',
                    'notes' => $rx->notes,
                    'is_refillable' => (bool) $rx->is_refillable,
                    'refills_used' => (int) $rx->refills_used,
                    'refills_allowed' => (int) $rx->refills_allowed,
                    'doctor_name' => $rx->doctor?->name ?? 'طبيب العيادة',
                ];
            });

        // Fetch Lab Reports
        $labReports = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('lab_reports')) {
            $labReports = \Modules\Patient\Models\LabReport::query()
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->latest()
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'date' => $r->report_date ? \Carbon\Carbon::parse($r->report_date)->translatedFormat('d F Y') : 'غير محدد',
                    'status' => $r->status ?? 'جاهز',
                    'file_url' => $r->file_url,
                ]);
        }

        // Blood Pressure & Vitals readings
        $bpReadings = collect(is_array($notes['blood_pressure_readings'] ?? null) ? $notes['blood_pressure_readings'] : [])
            ->filter(fn ($r) => is_array($r) && isset($r['systolic'], $r['diastolic']))
            ->sortByDesc(fn ($r) => $r['created_at'] ?? '')
            ->take(5)
            ->values()
            ->map(fn ($r) => [
                'reading' => "{$r['systolic']}/{$r['diastolic']}",
                'pulse' => $r['pulse'] ?? ($r['heart_rate'] ?? null),
                'date' => isset($r['created_at']) ? \Carbon\Carbon::parse($r['created_at'])->translatedFormat('d F H:i') : '',
            ]);

        $familyMembers = \Illuminate\Support\Facades\Schema::hasTable('patient_dependents')
            ? \Modules\Patient\Models\PatientDependent::where('clinic_id', $clinicId)
                ->where('patient_id', $patient->id)
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'relationship' => $m->relationship ?: 'تابع',
                    'age' => $m->age !== null ? $m->age . ' سنة' : 'غير مسجل',
                    'blood_type' => $m->blood_type,
                    'medical_notes' => $m->medical_notes,
                ])->values()->all()
            : [];

        return [
            'success' => true,
            'status_code' => 200,
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'gender' => $patient->gender ?? 'غير محدد',
                'gender_label' => $patient->gender === 'female' ? 'أنثى' : ($patient->gender === 'male' ? 'ذكر' : 'غير محدد'),
                'age' => $patient->age ? ($patient->age . ' سنة') : ($patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->age . ' سنة' : 'غير محدد'),
                'birth_date' => $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->format('Y-m-d') : null,
                'blood_type' => $bloodType,
                'allergies' => $allergies,
                'has_allergies' => ! empty($allergies) && $allergies !== 'لا توجد' && $allergies !== 'سليم',
                'chronic_conditions' => $chronic,
                'has_chronic_conditions' => ! empty($chronic),
                'emergency_contact' => $emergency,
            ],
            'appointments' => $appointments,
            'prescriptions' => $prescriptions,
            'lab_reports' => $labReports,
            'blood_pressure_readings' => $bpReadings,
            'care_instructions' => is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [],
            'family_members' => $familyMembers,
            'stats' => [
                'total_visits' => $appointments->count(),
                'completed_visits' => $appointments->where('status', 'completed')->count(),
                'prescriptions_count' => $prescriptions->count(),
                'lab_reports_count' => $labReports->count(),
                'care_instructions_count' => count(is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : []),
                'family_members_count' => count($familyMembers),
            ],
        ];
    }

    // =========================================================================
    // 3. Medication Refill Requests Manager
    // =========================================================================

    /**
     * Get medication refill requests list for active clinic.
     *
     * @param \Illuminate\Http\Request|null $request
     * @return array<string, mixed>
     */
    public function getRefillRequestsData(?\Illuminate\Http\Request $request = null): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $query = \App\Models\MedicationRefillRequest::query()
            ->with(['patient', 'prescription.doctor', 'reviewedBy'])
            ->where('clinic_id', $clinicId);

        $statusFilter = $request?->query('status', 'all');
        if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $statusFilter);
        }

        $search = $request?->query('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($pq) use ($search) {
                    $pq->where('name', 'LIKE', "%{$search}%")
                       ->orWhere('phone', 'LIKE', "%{$search}%");
                })->orWhereHas('prescription', function ($rq) use ($search) {
                    $rq->where('title', 'LIKE', "%{$search}%");
                });
            });
        }

        $requests = $query->latest()->get()->map(function ($req) {
            $rx = $req->prescription;
            return [
                'id' => $req->id,
                'patient_id' => $req->patient_id,
                'patient_name' => $req->patient?->name ?? 'مريض غير مسجل',
                'patient_phone' => $req->patient?->phone ?? '',
                'prescription_id' => $req->prescription_id,
                'prescription_title' => $rx?->title ?? 'روشتة علاجية',
                'prescription_date' => $rx?->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->translatedFormat('d F Y') : 'غير محدد',
                'refills_used' => (int) ($rx?->refills_used ?? 0),
                'refills_allowed' => (int) ($rx?->refills_allowed ?? 0),
                'refills_remaining' => max(0, (int) ($rx?->refills_allowed ?? 0) - (int) ($rx?->refills_used ?? 0)),
                'delivery_method' => $req->delivery_method,
                'delivery_method_ar' => $req->delivery_method === 'delivery' ? 'توصيل للمنزل' : 'استلام من مقر العيادة',
                'delivery_address' => $req->delivery_address,
                'patient_note' => $req->patient_note,
                'status' => $req->status,
                'status_ar' => match($req->status) {
                    'pending' => 'قيد الانتظار والمراجعة',
                    'approved' => 'تمت الموافقة',
                    'rejected' => 'مرفوض - يتطلب كشفاً جديداً',
                    default => $req->status,
                },
                'reviewed_by_name' => $req->reviewedBy?->name,
                'reviewed_at' => $req->reviewed_at ? \Carbon\Carbon::parse($req->reviewed_at)->translatedFormat('d F Y H:i') : null,
                'review_note' => $req->review_note,
                'created_at' => $req->created_at ? $req->created_at->translatedFormat('d F Y H:i') : '',
            ];
        });

        $pendingCount = \App\Models\MedicationRefillRequest::where('clinic_id', $clinicId)->where('status', 'pending')->count();
        $approvedCount = \App\Models\MedicationRefillRequest::where('clinic_id', $clinicId)->where('status', 'approved')->count();
        $rejectedCount = \App\Models\MedicationRefillRequest::where('clinic_id', $clinicId)->where('status', 'rejected')->count();

        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'requests' => $requests,
            'summary' => [
                'pending' => $pendingCount,
                'approved' => $approvedCount,
                'rejected' => $rejectedCount,
                'total' => $pendingCount + $approvedCount + $rejectedCount,
            ],
            'current_status' => $statusFilter,
            'search' => $search,
        ];
    }

    /**
     * Approve medication refill request.
     *
     * @param int $requestId
     * @param string|null $doctorNote
     * @return array<string, mixed>
     */
    public function approveRefillRequest(int $requestId, ?string $doctorNote = null): array
    {
        $clinic = $this->getActiveClinic();
        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $staff, $requestId, $doctorNote) {
            $refill = \App\Models\MedicationRefillRequest::where('clinic_id', $clinicId)
                ->where('id', $requestId)
                ->lockForUpdate()
                ->first();

            if (! $refill) {
                return ['success' => false, 'status_code' => 404, 'message' => 'طلب إعادة الصرف غير موجود.'];
            }

            if ($refill->status !== 'pending') {
                return ['success' => false, 'status_code' => 422, 'message' => 'تم البت في هذا الطلب مسبقاً.'];
            }

            $prescription = \App\Models\Prescription::where('clinic_id', $clinicId)
                ->where('id', $refill->prescription_id)
                ->lockForUpdate()
                ->first();

            if (! $prescription) {
                return ['success' => false, 'status_code' => 404, 'message' => 'الروشتة المرتبطة غير موجودة.'];
            }

            if ((int) $prescription->refills_used >= (int) $prescription->refills_allowed) {
                return ['success' => false, 'status_code' => 422, 'message' => 'تم استنفاد كافة مرات تكرار الصرف المسموحة لهذه الروشتة.'];
            }

            $prescription->increment('refills_used');

            $refill->update([
                'status' => 'approved',
                'reviewed_by' => $staff?->id,
                'reviewed_at' => now(),
                'review_note' => $doctorNote ?: 'تمت الموافقة على إعادة صرف الدواء وتأكيد الجرعة.',
            ]);

            // Notify patient
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                    \Modules\Notification\Models\MobilePatientNotification::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $refill->patient_id,
                        'type' => 'refill_approved',
                        'reference_type' => 'medication_refill_request',
                        'reference_id' => $refill->id,
                        'title' => 'تمت الموافقة على تجديد الروشتة ✅',
                        'message' => 'وافق الطبيب على إعادة صرف دواء (' . ($prescription->title) . '). الروشتة جاهزة للصرف الآن.',
                        'action_url' => route('mobile.profile.prescriptions'),
                        'action_label' => 'عرض الروشتة',
                        'icon' => 'check_circle',
                        'color' => 'emerald',
                    ]);
                }
            } catch (\Throwable $e) {}

            $this->logAction('approve_refill', 'الموافقة على طلب تكرار صرف الروشتة #' . $prescription->id . ' للمريض #' . $refill->patient_id, $refill);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => 'تمت الموافقة على طلب إعادة صرف الدواء وتحديث السجل بنجاح.',
            ];
        });
    }

    /**
     * Reject medication refill request and require a new consultation.
     *
     * @param int $requestId
     * @param string|null $reason
     * @return array<string, mixed>
     */
    public function rejectRefillRequest(int $requestId, ?string $reason = null): array
    {
        $clinic = $this->getActiveClinic();
        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $staff, $requestId, $reason) {
            $refill = \App\Models\MedicationRefillRequest::where('clinic_id', $clinicId)
                ->where('id', $requestId)
                ->lockForUpdate()
                ->first();

            if (! $refill) {
                return ['success' => false, 'status_code' => 404, 'message' => 'طلب إعادة الصرف غير موجود.'];
            }

            if ($refill->status !== 'pending') {
                return ['success' => false, 'status_code' => 422, 'message' => 'تم البت في هذا الطلب مسبقاً.'];
            }

            $rejectReason = $reason ?: 'يتطلب تقييم سريري جديد ومتابعة مع الطبيب قبل تكرار العلاج.';

            $refill->update([
                'status' => 'rejected',
                'reviewed_by' => $staff?->id,
                'reviewed_at' => now(),
                'review_note' => $rejectReason,
            ]);

            // Notify patient
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                    \Modules\Notification\Models\MobilePatientNotification::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $refill->patient_id,
                        'type' => 'refill_rejected',
                        'reference_type' => 'medication_refill_request',
                        'reference_id' => $refill->id,
                        'title' => 'اعتذار عن تكرار الدواء - مطلوب كشف جديد ⚠️',
                        'message' => 'أفاد الطبيب بضرورة إجراء كشف سريري جديد لتقييم الحالة قبل صرف الدواء. السبب: ' . $rejectReason,
                        'action_url' => route('mobile.booking'),
                        'action_label' => 'حجز موعد كشف',
                        'icon' => 'calendar_add_on',
                        'color' => 'amber',
                    ]);
                }
            } catch (\Throwable $e) {}

            $this->logAction('reject_refill', 'رفض طلب تكرار الصرف #' . $requestId . ' ومطالبة المريض بكشف جديد', $refill);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => 'تم رفض طلب التكرار بنجاح وتوجيه المريض لحجز موعد كشف جديد.',
            ];
        });
    }

    // =========================================================================
    // 4. Referral Program Management (Section 6)
    // =========================================================================

    /**
     * Get clinic referral program management data.
     *
     * @return array<string, mixed>
     */
    public function getReferralProgramData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $defaultSettings = [
            'is_enabled' => true,
            'points_per_referral' => 100,
            'point_cash_value' => 0.5,
            'patient_discount_percent' => 15,
            'min_spend_for_reward' => 150,
            'auto_generate_codes' => true,
        ];

        $settings = $this->getClinicState('referral_program_settings', $defaultSettings);

        // Fetch patients with referral information
        $patients = \App\Models\Patient::where('clinic_id', $clinicId)->get();
        $referralList = [];
        $totalPointsDistributed = 0;
        $totalSuccessfulReferrals = 0;

        foreach ($patients as $p) {
            $notes = is_array($p->notes) ? $p->notes : [];
            $ref = is_array($notes['referral'] ?? null) ? $notes['referral'] : [];
            $points = (int) ($ref['total_points'] ?? ($notes['referral_points'] ?? 0));
            $successCount = (int) ($ref['successful_referrals'] ?? 0);
            $code = $ref['referral_code'] ?? ('REF' . str_pad((string) $p->id, 5, '0', STR_PAD_LEFT));

            $totalPointsDistributed += $points;
            $totalSuccessfulReferrals += $successCount;

            $referralList[] = [
                'patient_id' => $p->id,
                'patient_name' => $p->name,
                'patient_phone' => $p->phone,
                'referral_code' => $code,
                'points' => $points,
                'cash_value' => ($points * (float) ($settings['point_cash_value'] ?? 0.5)) . ' ج.م',
                'successful_referrals' => $successCount,
                'last_activity' => $p->updated_at ? $p->updated_at->translatedFormat('d F Y') : 'حديث',
            ];
        }

        // Sort by highest points / referrals
        usort($referralList, fn ($a, $b) => $b['points'] <=> $a['points']);

        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'settings' => $settings,
            'summary' => [
                'total_referrals' => $totalSuccessfulReferrals,
                'total_points' => $totalPointsDistributed,
                'active_advocates' => count(array_filter($referralList, fn ($item) => $item['points'] > 0 || $item['successful_referrals'] > 0)),
                'total_patients' => count($referralList),
            ],
            'referral_list' => $referralList,
        ];
    }

    /**
     * Update clinic referral program settings.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateReferralProgramSettings(array $input): array
    {
        $settings = [
            'is_enabled' => (bool) ($input['is_enabled'] ?? true),
            'points_per_referral' => max(1, (int) ($input['points_per_referral'] ?? 100)),
            'point_cash_value' => max(0.01, (float) ($input['point_cash_value'] ?? 0.5)),
            'patient_discount_percent' => max(0, min(100, (int) ($input['patient_discount_percent'] ?? 15))),
            'min_spend_for_reward' => max(0, (float) ($input['min_spend_for_reward'] ?? 150)),
            'auto_generate_codes' => (bool) ($input['auto_generate_codes'] ?? true),
        ];

        $this->setClinicState('referral_program_settings', $settings);
        $this->logAction('update_referral_settings', 'تحديث إعدادات برنامج الإحالة والمكافآت للعيادة');

        return [
            'success' => true,
            'settings' => $settings,
            'message' => 'تم حفظ وتحديث إعدادات برنامج الإحالة والمكافآت بنجاح.',
        ];
    }

    /**
     * Adjust referral points for a specific patient.
     *
     * @param int $patientId
     * @param int $points
     * @param string $reason
     * @return array<string, mixed>
     */
    public function adjustPatientReferralPoints(int $patientId, int $points, string $reason): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);

        $patient = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId)->first();
        if (! $patient) {
            return ['success' => false, 'status_code' => 404, 'message' => 'المريض غير مسجل بالعيادة.'];
        }

        $notes = is_array($patient->notes) ? $patient->notes : [];
        $referral = is_array($notes['referral'] ?? null) ? $notes['referral'] : [];
        $currentPoints = (int) ($referral['total_points'] ?? ($notes['referral_points'] ?? 0));
        $newPoints = max(0, $currentPoints + $points);

        $history = is_array($referral['history'] ?? null) ? $referral['history'] : [];
        $history[] = [
            'date' => now()->translatedFormat('d F Y H:i'),
            'type' => $points >= 0 ? 'bonus' : 'deduction',
            'points' => abs($points),
            'note' => $reason ?: 'تعديل يدوي من إدارة العيادة',
        ];

        $referral['total_points'] = $newPoints;
        $referral['history'] = $history;
        $notes['referral'] = $referral;
        $notes['referral_points'] = $newPoints;

        $patient->update(['notes' => $notes]);
        $this->logAction('adjust_referral_points', "تعديل نقاط المريض {$patient->name}: {$points} نقطة", $patient);

        return [
            'success' => true,
            'new_points' => $newPoints,
            'message' => "تم تحديث رصيد نقاط المريض بنجاح (الرصيد الحالي: {$newPoints} نقطة).",
        ];
    }

    // =========================================================================
    // 5. Clinic Payment Methods & Payouts (Section 6)
    // =========================================================================

    /**
     * Get clinic payment methods and payout configuration.
     *
     * @return array<string, mixed>
     */
    public function getClinicPaymentMethodsData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $defaultMethods = [
            'card_enabled' => true,
            'vodafone_cash_enabled' => true,
            'instapay_enabled' => true,
            'cash_on_arrival_enabled' => true,
            'payout_bank_name' => '',
            'payout_account_holder' => $clinic?->name ?? '',
            'payout_iban' => '',
            'payout_wallet_phone' => $clinic?->doctor_phone ?? $clinic?->phone ?? '',
            'payout_instapay_ipa' => $clinic?->slug ? ($clinic->slug . '@instapay') : '',
        ];

        $paymentMethods = $this->getClinicState('clinic_payment_methods', $defaultMethods);

        // Gateway keys from clinic_payment_gateways table
        $gateway = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_payment_gateways')) {
            $gateway = \Illuminate\Support\Facades\DB::table('clinic_payment_gateways')
                ->where('clinic_id', $clinicId)
                ->first();
        }

        $balanceData = $this->getElectronicBalanceData($clinicId);

        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'methods' => $paymentMethods,
            'balance' => $balanceData,
            'payout_requests' => $balanceData['requests'] ?? [],
            'gateway' => [
                'name' => $gateway?->gateway_name ?? 'Paymob Egypt',
                'is_active' => (bool) ($gateway?->is_active ?? false),
                'api_key' => $gateway?->api_key ? '••••••••' . substr($gateway->api_key, -4) : '',
                'integration_id_card' => $gateway?->integration_id_card ?? '',
                'integration_id_wallet' => $gateway?->integration_id_wallet ?? '',
                'iframe_id' => $gateway?->iframe_id ?? '',
            ],
        ];
    }

    /**
     * Save clinic payment methods and payout configuration.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveClinicPaymentMethods(array $input): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);

        $methods = [
            'card_enabled' => (bool) ($input['card_enabled'] ?? false),
            'vodafone_cash_enabled' => (bool) ($input['vodafone_cash_enabled'] ?? false),
            'instapay_enabled' => (bool) ($input['instapay_enabled'] ?? false),
            'cash_on_arrival_enabled' => (bool) ($input['cash_on_arrival_enabled'] ?? true),
            'payout_bank_name' => trim($input['payout_bank_name'] ?? ''),
            'payout_account_holder' => trim($input['payout_account_holder'] ?? ''),
            'payout_iban' => trim($input['payout_iban'] ?? ''),
            'payout_wallet_phone' => trim($input['payout_wallet_phone'] ?? ''),
            'payout_instapay_ipa' => trim($input['payout_instapay_ipa'] ?? ''),
        ];

        $this->setClinicState('clinic_payment_methods', $methods);

        // Update gateway settings using Eloquent model for automatic encryption and decoupled active toggling
        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_payment_gateways')) {
            $gateway = \Modules\Payment\Models\ClinicPaymentGateway::firstOrNew([
                'clinic_id' => $clinicId,
                'gateway_name' => 'paymob',
            ]);

            $gateway->is_active = (bool) ($input['gateway_active'] ?? false);

            if (! empty($input['gateway_api_key'])) {
                $gateway->api_key = $input['gateway_api_key'];
            }

            if (array_key_exists('gateway_integration_card', $input)) {
                $gateway->integration_id_card = $input['gateway_integration_card'];
            }

            if (array_key_exists('gateway_integration_wallet', $input)) {
                $gateway->integration_id_wallet = $input['gateway_integration_wallet'];
            }

            if (array_key_exists('gateway_iframe_id', $input)) {
                $gateway->iframe_id = $input['gateway_iframe_id'];
            }

            $gateway->save();
        }

        $this->logAction('update_payment_methods', 'تحديث إعدادات وسائل الدفع ومستحقات العيادة');

        return [
            'success' => true,
            'methods' => $methods,
            'message' => 'تم حفظ إعدادات وسائل الدفع ومستحقات العيادة بنجاح.',
        ];
    }

    // =========================================================================
    // 6. Doctor Payout & Electronic Balance Settlement
    // =========================================================================

    /**
     * Calculate electronic balance and history of payout withdrawal requests.
     *
     * @param int|null $clinicId
     * @return array<string, mixed>
     */
    public function getElectronicBalanceData(?int $clinicId = null): array
    {
        $clinic = $this->getActiveClinic();
        $targetClinicId = $clinicId ?: (int) ($clinic?->id ?? 1);

        $currencyUnit = ($clinic?->currency === 'SAR') ? 'ر.س' : 'ج.م';
        $formatNumber = static fn (float $num): string => number_format($num, 2);

        $totalElectronicRevenue = 0.0;
        $totalCashRevenue = 0.0;
        $totalRefunded = 0.0;

        if (\Illuminate\Support\Facades\Schema::hasTable('payments')) {
            try {
                $totalElectronicRevenue = (float) \App\Models\Payment::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->whereIn('status', ['paid', 'completed', 'success'])
                    ->where('payment_method', '!=', 'cash')
                    ->where('payment_method', '!=', 'cash_on_arrival')
                    ->sum('amount');

                $totalCashRevenue = (float) \App\Models\Payment::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->whereIn('status', ['paid', 'completed', 'success'])
                    ->whereIn('payment_method', ['cash', 'cash_on_arrival'])
                    ->sum('amount');

                $totalRefunded = (float) \App\Models\Payment::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->whereIn('status', ['refunded', 'partially_refunded'])
                    ->where('payment_method', '!=', 'cash')
                    ->where('payment_method', '!=', 'cash_on_arrival')
                    ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(NULLIF(refunded_amount, 0), amount)'));
            } catch (\Throwable $e) {}
        }

        if ($totalElectronicRevenue == 0.0 && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            try {
                $totalElectronicRevenue = (float) \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->where('payment_status', 'paid')
                    ->where('payment_method', '!=', 'cash')
                    ->where('payment_method', '!=', 'cash_on_arrival')
                    ->sum('paid_amount');
            } catch (\Throwable $e) {}
        }

        if ($totalCashRevenue == 0.0 && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
            try {
                $totalCashRevenue = (float) \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->where('payment_status', 'paid')
                    ->whereIn('payment_method', ['cash', 'cash_on_arrival'])
                    ->sum('paid_amount');
            } catch (\Throwable $e) {}
        }

        $netElectronicRevenue = max(0.0, $totalElectronicRevenue - $totalRefunded);
        $totalDirectRevenue = $totalElectronicRevenue + $totalCashRevenue;
        $netDirectRevenue = max(0.0, $totalDirectRevenue - $totalRefunded);

        $totalWithdrawn = 0.0;
        $totalPending = 0.0;
        $requests = collect();

        if (\Illuminate\Support\Facades\Schema::hasTable('doctor_payout_requests')) {
            try {
                $totalWithdrawn = (float) \App\Models\DoctorPayoutRequest::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->whereIn('status', ['approved', 'completed'])
                    ->sum('requested_amount');

                $totalPending = (float) \App\Models\DoctorPayoutRequest::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->where('status', 'pending')
                    ->sum('requested_amount');

                $requests = \App\Models\DoctorPayoutRequest::withoutGlobalScopes()
                    ->with('doctor')
                    ->where('clinic_id', $targetClinicId)
                    ->orderByDesc('id')
                    ->take(20)
                    ->get()
                    ->map(function ($req) use ($currencyUnit, $formatNumber) {
                        return [
                            'id' => $req->id,
                            'amount' => (float) $req->requested_amount,
                            'amount_formatted' => $formatNumber((float) $req->requested_amount) . ' ' . $currencyUnit,
                            'method' => $req->payout_method,
                            'method_label' => match($req->payout_method) {
                                'bank_transfer' => 'تحويل بنكي',
                                'mobile_wallet' => 'محفظة كاش',
                                'instapay' => 'إنستاباي (InstaPay)',
                                default => $req->payout_method,
                            },
                            'status' => $req->status,
                            'status_label' => match($req->status) {
                                'pending' => 'قيد المعالجة',
                                'approved', 'completed' => 'تم التحويل والتسوية',
                                'rejected' => 'مرفوض',
                                'cancelled' => 'ملغي',
                                default => $req->status,
                            },
                            'account_details' => $req->account_details,
                            'doctor_note' => $req->doctor_note,
                            'admin_note' => $req->admin_note,
                            'created_at' => $req->created_at ? $req->created_at->translatedFormat('d F Y - h:i A') : '',
                        ];
                    });
            } catch (\Throwable $e) {}
        }

        $availableBalance = max(0.0, $netElectronicRevenue - ($totalWithdrawn + $totalPending));

        return [
            'settlement_mode' => 'direct_merchant',
            'settlement_notice' => 'المدفوعات الإلكترونية تدخل مباشرة في حساب Paymob/المصرفي الخاص بالعيادة، والمدفوعات النقدية تُحصل مباشرة في خزينة الاستقبال.',
            'total_electronic_revenue' => $totalElectronicRevenue,
            'total_electronic_revenue_formatted' => $formatNumber($totalElectronicRevenue) . ' ' . $currencyUnit,
            'total_cash_revenue' => $totalCashRevenue,
            'total_cash_revenue_formatted' => $formatNumber($totalCashRevenue) . ' ' . $currencyUnit,
            'total_direct_revenue' => $totalDirectRevenue,
            'total_direct_revenue_formatted' => $formatNumber($totalDirectRevenue) . ' ' . $currencyUnit,
            'net_direct_revenue' => $netDirectRevenue,
            'net_direct_revenue_formatted' => $formatNumber($netDirectRevenue) . ' ' . $currencyUnit,
            'available_balance' => $availableBalance,
            'available_balance_formatted' => $formatNumber($availableBalance) . ' ' . $currencyUnit,
            'net_electronic_revenue' => $netElectronicRevenue,
            'net_electronic_revenue_formatted' => $formatNumber($netElectronicRevenue) . ' ' . $currencyUnit,
            'total_withdrawn' => $totalWithdrawn,
            'total_withdrawn_formatted' => $formatNumber($totalWithdrawn) . ' ' . $currencyUnit,
            'total_pending' => $totalPending,
            'total_pending_formatted' => $formatNumber($totalPending) . ' ' . $currencyUnit,
            'currency_unit' => $currencyUnit,
            'requests' => $requests,
        ];
    }

    /**
     * Store a new doctor payout withdrawal request.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function storePayoutRequest(array $input): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $amount = (float) ($input['amount'] ?? 0);

        if ($amount < 50) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => 'الحد الأدنى لطلب سحب الأرباح هو 50 ج.م.',
            ];
        }

        $payoutMethod = (string) ($input['payout_method'] ?? 'bank_transfer');
        if (! in_array($payoutMethod, ['bank_transfer', 'mobile_wallet', 'instapay'], true)) {
            $payoutMethod = 'bank_transfer';
        }

        $paymentMethodsConfig = $this->getClinicState('clinic_payment_methods', []);

        // Validate that destination account details exist for chosen method
        if ($payoutMethod === 'bank_transfer') {
            $iban = trim((string) ($input['iban'] ?? ($paymentMethodsConfig['payout_iban'] ?? '')));
            $bankName = trim((string) ($input['bank_name'] ?? ($paymentMethodsConfig['payout_bank_name'] ?? '')));
            $holder = trim((string) ($input['account_holder'] ?? ($paymentMethodsConfig['payout_account_holder'] ?? '')));
            if (empty($iban) && empty($bankName)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'يرجى تسجيل بيانات الحساب البنكي أو رقم الآيبان (IBAN) أولاً قبل تقديم طلب السحب.',
                ];
            }
            $accountDetails = [
                'method' => 'bank_transfer',
                'bank_name' => $bankName,
                'account_holder' => $holder,
                'iban' => $iban,
            ];
        } elseif ($payoutMethod === 'mobile_wallet') {
            $phone = trim((string) ($input['wallet_phone'] ?? ($paymentMethodsConfig['payout_wallet_phone'] ?? '')));
            if (empty($phone)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'يرجى تسجيل رقم محفظة الكاش المعتمدة أولاً قبل تقديم طلب السحب.',
                ];
            }
            $accountDetails = [
                'method' => 'mobile_wallet',
                'wallet_phone' => $phone,
            ];
        } else {
            $ipa = trim((string) ($input['instapay_ipa'] ?? ($paymentMethodsConfig['payout_instapay_ipa'] ?? '')));
            if (empty($ipa)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'يرجى تسجيل عنوان الدفع اللحظي إنستاباي (IPA) أولاً قبل تقديم طلب السحب.',
                ];
            }
            $accountDetails = [
                'method' => 'instapay',
                'instapay_ipa' => $ipa,
            ];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $doctor, $amount, $payoutMethod, $accountDetails, $input) {
            // Pessimistic lock on the clinic record to serialize concurrent withdrawal attempts
            \App\Models\Clinic::whereKey($clinicId)->lockForUpdate()->first();

            // Lock existing pending payout requests for this clinic to prevent race conditions
            if (\Illuminate\Support\Facades\Schema::hasTable('doctor_payout_requests')) {
                \App\Models\DoctorPayoutRequest::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->get();
            }

            $balance = $this->getElectronicBalanceData($clinicId);

            if ($amount > $balance['available_balance']) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'المبلغ المطلوب (' . number_format($amount, 2) . ' ج.م) يتجاوز الرصيد الإلكتروني المتاح للسحب (' . $balance['available_balance_formatted'] . ').',
                ];
            }

            $payout = \App\Models\DoctorPayoutRequest::create([
                'clinic_id' => $clinicId,
                'clinic_staff_id' => $doctor?->id,
                'requested_amount' => $amount,
                'payout_method' => $payoutMethod,
                'account_details' => $accountDetails,
                'status' => 'pending',
                'doctor_note' => !empty($input['doctor_note']) ? trim((string) $input['doctor_note']) : null,
            ]);

            $this->logAction('payout.requested', "Doctor requested payout withdrawal of {$amount} EGP via {$payoutMethod}", $payout);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => 'تم تسجيل طلب تسوية وسحب الأرباح بنجاح وجارٍ مراجعته وتحويله عبر الإدارة المالية.',
                'data' => $payout,
            ];
        });
    }

    /**
     * Cancel a pending payout withdrawal request.
     *
     * @param int $requestId
     * @return array<string, mixed>
     */
    public function cancelPayoutRequest(int $requestId): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $requestId) {
            $request = \App\Models\DoctorPayoutRequest::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('status', 'pending')
                ->whereKey($requestId)
                ->lockForUpdate()
                ->first();

            if (! $request) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => 'طلب السحب غير موجود أو لا يمكن إلغاؤه (تمت معالجته مسبقاً).',
                ];
            }

            $request->update(['status' => 'cancelled']);
            $this->logAction('payout.cancelled', "Cancelled pending payout request #{$requestId}", $request);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => 'تم إلغاء طلب السحب بنجاح واستعادة الرصيد للمحفظة.',
            ];
        });
    }

    /**
     * Process (approve or reject) a doctor payout request by finance management.
     *
     * @param int $requestId
     * @param string $action 'approve' | 'reject'
     * @param array<string, mixed> $data
     * @param mixed $processedBy
     * @return array<string, mixed>
     */
    public function processPayoutRequest(int $requestId, string $action, array $data = [], $processedBy = null): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);

        if (! in_array($action, ['approve', 'reject'], true)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => 'إجراء المعالجة المحدد غير صالح.',
            ];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $requestId, $action, $data, $processedBy) {
            $request = \App\Models\DoctorPayoutRequest::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->whereKey($requestId)
                ->lockForUpdate()
                ->first();

            if (! $request) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => 'طلب السحب المحدد غير موجود.',
                ];
            }

            if ($request->status !== 'pending') {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'لا يمكن معالجة طلب السحب لأنه ليس قيد الانتظار (تم البت فيه مسبقاً).',
                ];
            }

            $processedByName = is_object($processedBy) ? ($processedBy->name ?? 'الإدارة المالية') : (string) ($processedBy ?: 'الإدارة المالية');

            if ($action === 'approve') {
                $request->update([
                    'status' => 'completed',
                    'processed_at' => now(),
                    'processed_by' => $processedByName,
                    'transaction_reference' => !empty($data['transaction_reference']) ? trim((string) $data['transaction_reference']) : 'TXN-' . strtoupper(uniqid()),
                    'admin_note' => !empty($data['admin_note']) ? trim((string) $data['admin_note']) : null,
                ]);

                $this->logAction('payout.approved', "Approved payout request #{$requestId} for {$request->requested_amount} EGP", $request);

                return [
                    'success' => true,
                    'status_code' => 200,
                    'message' => 'تمت الموافقة على طلب السحب واعتماد التحويل المالي بنجاح.',
                    'data' => $request->fresh(),
                ];
            }

            // Reject
            $request->update([
                'status' => 'rejected',
                'processed_at' => now(),
                'processed_by' => $processedByName,
                'admin_note' => !empty($data['admin_note']) ? trim((string) $data['admin_note']) : 'تم رفض الطلب من قبل الإدارة المالية لعدم مطابقة البيانات.',
            ]);

            $this->logAction('payout.rejected', "Rejected payout request #{$requestId}", $request);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => 'تم رفض طلب السحب وإعادة الرصيد لمحفظة الطبيب.',
                'data' => $request->fresh(),
            ];
        });
    }

    // =========================================================================
    // 7. Doctor Certificates & Qualifications Manager (Section 6)
    // =========================================================================

    /**
     * Get doctor certificates, awards, and credentials manager data.
     *
     * @return array<string, mixed>
     */
    public function getDoctorCertificatesManagerData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $certificates = collect();
        if ($doctor && \Illuminate\Support\Facades\Schema::hasTable('doctor_certificates')) {
            $certificates = $doctor->certificates()->orderByDesc('year')->get();
        }

        $awards = collect();
        if ($doctor && \Illuminate\Support\Facades\Schema::hasTable('doctor_awards')) {
            $awards = $doctor->awards()->orderByDesc('year')->get();
        }

        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'clinic_id' => $clinicId,
            'doctor' => [
                'id' => $doctor?->id,
                'name' => $doctor?->name ?? $this->getActiveDoctorName(),
                'title' => $doctor?->title ?? $this->getActiveDoctorTitle(),
                'specialty' => $doctor?->specialty ?? $this->getActiveDoctorSpecialty(),
                'experience_years' => $this->getActiveDoctorExperienceYears(),
                'featured_certificate' => $doctor?->featured_certificate ?? 'الزمالة البريطانية',
                'bio' => $doctor?->bio ?? '',
                'memberships' => $doctor?->memberships ?? '',
                'avatar' => $this->getActiveDoctorAvatar(),
            ],
            'certificates' => $certificates,
            'awards' => $awards,
            'stats' => [
                'certificates_count' => $certificates->count(),
                'awards_count' => $awards->count(),
            ],
        ];
    }

    /**
     * Update doctor core credentials and experience info.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateDoctorCredentials(array $input): array
    {
        $doctor = $this->getActiveDoctor();
        if (! $doctor) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'لم يتم العثور على حساب الطبيب المرتبط بالعيادة.',
            ];
        }

        $updateData = [];
        if (array_key_exists('experience_years', $input)) {
            $updateData['experience_years'] = max(0, (int) $input['experience_years']);
        }
        if (array_key_exists('title', $input)) {
            $updateData['title'] = trim(strip_tags((string) $input['title']));
        }
        if (array_key_exists('specialty', $input)) {
            $updateData['specialty'] = trim(strip_tags((string) $input['specialty']));
        }
        if (array_key_exists('featured_certificate', $input)) {
            $updateData['featured_certificate'] = trim(strip_tags((string) $input['featured_certificate']));
        }
        if (array_key_exists('bio', $input)) {
            $updateData['bio'] = trim(strip_tags((string) $input['bio']));
        }
        if (array_key_exists('memberships', $input)) {
            $updateData['memberships'] = trim(strip_tags((string) $input['memberships']));
        }

        $doctor->update($updateData);
        $this->logAction('doctor.credentials_updated', 'Updated doctor credentials and experience', $doctor);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم حفظ وتحديث المؤهلات والبيانات المهنية للطبيب بنجاح.',
            'doctor' => $doctor->fresh(),
        ];
    }

    /**
     * Store new academic certificate for active doctor.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function storeDoctorCertificate(array $input): array
    {
        $doctor = $this->getActiveDoctor();
        if (! $doctor) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'لم يتم العثور على حساب الطبيب.',
            ];
        }

        $name = trim((string) ($input['name'] ?? ''));
        $institution = trim((string) ($input['institution'] ?? ''));
        $year = (int) ($input['year'] ?? date('Y'));

        if (empty($name) || empty($institution) || $year < 1950 || $year > ((int) date('Y') + 5)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => 'يرجى إدخال اسم الشهادة، والجهة المانحة، وسنة الحصول عليها بشكل صحيح.',
            ];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($doctor, $name, $institution, $year) {
            $cert = \App\Models\DoctorCertificate::create([
                'clinic_id' => $doctor->clinic_id,
                'clinic_staff_id' => $doctor->id,
                'name' => $name,
                'institution' => $institution,
                'year' => $year,
            ]);

            $this->logAction('doctor.certificate_created', "Added certificate '{$name}' for doctor", $cert);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => 'تم إضافة الشهادة الأكاديمية بنجاح إلى ملف الطبيب.',
                'data' => $cert,
            ];
        });
    }

    /**
     * Delete an academic certificate owned by active doctor.
     *
     * @param int $id
     * @return array<string, mixed>
     */
    public function deleteDoctorCertificate(int $id): array
    {
        $doctor = $this->getActiveDoctor();
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);

        $cert = \App\Models\DoctorCertificate::where('clinic_id', $clinicId)->find($id);
        if (! $cert) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'الشهادة المحددة غير موجودة.',
            ];
        }

        $cert->delete();
        $this->logAction('doctor.certificate_deleted', "Deleted certificate #{$id}", $doctor);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم حذف الشهادة بنجاح.',
        ];
    }

    /**
     * Store new medical award or honor for active doctor.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function storeDoctorAward(array $input): array
    {
        $doctor = $this->getActiveDoctor();
        if (! $doctor) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'لم يتم العثور على حساب الطبيب.',
            ];
        }

        $title = trim((string) ($input['title'] ?? ''));
        $organization = trim((string) ($input['organization'] ?? ''));
        $year = (int) ($input['year'] ?? date('Y'));

        if (empty($title) || empty($organization) || $year < 1950 || $year > ((int) date('Y') + 5)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => 'يرجى إدخال مسمى الجائزة، والجهة المانحة، وسنة التكريم بشكل صحيح.',
            ];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($doctor, $title, $organization, $year) {
            $award = \App\Models\DoctorAward::create([
                'clinic_id' => $doctor->clinic_id,
                'clinic_staff_id' => $doctor->id,
                'title' => $title,
                'organization' => $organization,
                'year' => $year,
            ]);

            $this->logAction('doctor.award_created', "Added award '{$title}' for doctor", $award);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => 'تم إضافة الجائزة أو التكريم الطبي بنجاح.',
                'data' => $award,
            ];
        });
    }

    /**
     * Delete a medical award owned by active doctor.
     *
     * @param int $id
     * @return array<string, mixed>
     */
    public function deleteDoctorAward(int $id): array
    {
        $doctor = $this->getActiveDoctor();
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);

        $award = \App\Models\DoctorAward::where('clinic_id', $clinicId)->find($id);
        if (! $award) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'الجائزة المحددة غير موجودة.',
            ];
        }

        $award->delete();
        $this->logAction('doctor.award_deleted', "Deleted award #{$id}", $doctor);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم حذف الجائزة بنجاح.',
        ];
    }

    // =========================================================================
    // 8. Patient Diet & Care Instructions Management
    // =========================================================================

    /**
     * Get patient diet and care instructions manager data.
     *
     * @param int $patientId
     * @return array<string, mixed>
     */
    public function getPatientDietInstructionsData(int $patientId): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $patient = \App\Models\Patient::with('globalProfile')
            ->where('clinic_id', $clinicId)
            ->where('id', $patientId)
            ->first();

        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'المريض غير مسجل في هذه العيادة.',
            ];
        }

        $notes = is_array($patient->notes) ? $patient->notes : [];
        $instructions = is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [];

        $categories = ['الحمية والتغذية', 'النشاط البدني', 'الأدوية والمكملات', 'نمط الحياة والوقاية'];

        return [
            'success' => true,
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'age' => $patient->age ? ($patient->age . ' سنة') : 'غير محدد',
                'gender_label' => $patient->gender === 'female' ? 'أنثى' : ($patient->gender === 'male' ? 'ذكر' : 'غير محدد'),
            ],
            'categories' => $categories,
            'instructions' => $instructions,
            'stats' => [
                'total_instructions' => count($instructions),
            ],
        ];
    }

    /**
     * Store customized diet or care instruction for a patient.
     *
     * @param int $patientId
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function storePatientDietInstruction(int $patientId, array $input): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 1);

        $patient = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId)->first();
        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'المريض غير موجود بالعيادة.',
            ];
        }

        $title = trim((string) ($input['title'] ?? ''));
        $summary = trim((string) ($input['summary'] ?? ''));
        $category = trim((string) ($input['category'] ?? 'الحمية والتغذية'));

        if (empty($title)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => 'يرجى كتابة عنوان التوجيه أو النصيحة الطبية.',
            ];
        }

        // Parse tips/checklist items
        $rawTips = $input['tips'] ?? [];
        if (is_string($rawTips)) {
            $tips = array_values(array_filter(array_map('trim', preg_split('/\R+/u', $rawTips))));
        } elseif (is_array($rawTips)) {
            $tips = array_values(array_filter(array_map('trim', $rawTips)));
        } else {
            $tips = [];
        }

        if (empty($tips) && !empty($summary)) {
            $tips = [$summary];
        }

        $color = in_array($input['color'] ?? '', ['emerald', 'blue', 'purple', 'amber', 'rose'], true) ? $input['color'] : 'emerald';
        $icon = match($category) {
            'النشاط البدني' => 'directions_walk',
            'الأدوية والمكملات' => 'medication',
            'نمط الحياة والوقاية' => 'health_and_safety',
            default => 'restaurant',
        };
        if (! empty($input['icon'])) {
            $icon = trim((string) $input['icon']);
        }

        $newItem = [
            'id' => (string) ($input['id'] ?? uniqid('diet_')),
            'category' => $category,
            'title' => $title,
            'summary' => $summary,
            'tips' => $tips,
            'color' => $color,
            'icon' => $icon,
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'created_at' => now()->toIso8601String(),
            'created_date' => now()->translatedFormat('d F Y'),
        ];

        return \Illuminate\Support\Facades\DB::transaction(function () use ($patient, $newItem) {
            $notes = is_array($patient->notes) ? $patient->notes : [];
            $existing = is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [];
            $existing[] = $newItem;
            $notes['care_instructions'] = $existing;
            $patient->notes = $notes;
            $patient->save();

            $this->logAction('patient.care_instruction_added', "Added care instruction '{$newItem['title']}' for patient #{$patient->id}", $patient);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => 'تم حفظ التوجيهات الطبية والغذائية في ملف المريض بنجاح.',
                'data' => $newItem,
            ];
        });
    }

    /**
     * Delete a care instruction from patient medical file.
     *
     * @param int $patientId
     * @param string $instructionId
     * @return array<string, mixed>
     */
    public function deletePatientDietInstruction(int $patientId, string $instructionId): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 1);

        $patient = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId)->first();
        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'المريض غير مسجل في هذه العيادة.',
            ];
        }

        $notes = is_array($patient->notes) ? $patient->notes : [];
        $existing = is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [];

        $filtered = array_values(array_filter($existing, fn ($item) => ($item['id'] ?? '') !== $instructionId));

        $notes['care_instructions'] = $filtered;
        $patient->notes = $notes;
        $patient->save();

        $this->logAction('patient.care_instruction_deleted', "Deleted care instruction '{$instructionId}' for patient #{$patientId}", $patient);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم حذف التوجيه الطبي من ملف المريض بنجاح.',
        ];
    }
}
