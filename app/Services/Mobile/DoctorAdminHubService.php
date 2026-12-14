<?php

namespace App\Services\Mobile;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Services\ActivityLogService;
use App\Services\FileUploadService;
use App\Support\LocalizationSanitizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DoctorAdminHubService
{
    /**
     * Per-request memoization. Every doctor-admin screen re-checked table
     * existence and feature flags dozens of times per render; these static
     * maps collapse that to one probe per table/feature per request.
     *
     * @var array<string, bool>
     */
    private static array $memoizedTables = [];

    /**
     * @var array<int, array<string, bool>>
     */
    private static array $memoizedSystemFeatures = [];

    /**
     * @var array<int, array<int|string, array<string, mixed>>>
     */
    private static array $memoizedActiveFeatures = [];

    /**
     * Programmatically set the active clinic and doctor context.
     */
    public function setActiveDoctorContext(Clinic $clinic, ?\Modules\Clinic\Models\ClinicStaff $doctor = null): void
    {
        session([
            'active_clinic_id' => $clinic->id,
            'active_doctor_id' => $doctor?->id,
        ]);
        if ($doctor) {
            auth()->guard('staff')->setUser($doctor);
        }
    }

    /**
     * Memoized table existence probe (information_schema queries are not free,
     * and this service checks tables up to ~70 times per render).
     */
    /**
     * Allergies recorded for a chat patient (clinic notes first, then the shared profile), or null.
     */
    private function chatPatientAllergies($patient): ?string
    {
        if (! $patient) {
            return null;
        }
        try {
            $notes = is_array($patient->notes) ? $patient->notes : (json_decode((string) $patient->notes, true) ?: []);
            $raw = $notes['allergies'] ?? ($patient->globalProfile?->allergies ?? null);
            $text = is_array($raw) ? implode(__('، '), array_filter($raw)) : trim((string) ($raw ?? ''));

            return $text !== '' && ! in_array($text, ['لا توجد', 'سليم'], true)
                ? __('حساسية: :list', ['list' => $text])
                : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function tableExists(string $table): bool
    {
        // Split databases: see App\Support\TableCheck.
        return self::$memoizedTables[$table] ??= \App\Support\TableCheck::exists($table);
    }

    /**
     * Reset the per-request memoization (used by long-running test processes).
     */
    public static function resetMemoization(): void
    {
        self::$memoizedTables = [];
        \App\Support\TableCheck::flush();
        self::$memoizedSystemFeatures = [];
        self::$memoizedActiveFeatures = [];
    }

    public function getActiveClinic(): ?Clinic
    {
        try {
            if (! $this->tableExists('clinics')) {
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

            if ($this->tableExists('clinic_staff')) {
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

    public function getActiveDoctor(): ?\Modules\Clinic\Models\ClinicStaff
    {
        try {
            if (! $this->tableExists('clinic_staff')) {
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
    public function getActiveChatStaff(): ?\Modules\Clinic\Models\ClinicStaff
    {
        return $this->authorizedClinicStaff('manage_chat');
    }

    private function authorizedClinicStaff(string $permission): ?\Modules\Clinic\Models\ClinicStaff
    {
        try {
            $staff = auth('staff')->user();
            if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
                $staff = request()->user();
            }
            if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff
                || ! $staff->is_active
                || ! $staff->clinic_id
                || ($staff->staff_type === 'doctor' && $staff->kyc_status !== 'approved')
                || ($staff->staff_type !== 'doctor' && ! $staff->hasPermission($permission))) {
                return null;
            }

            return $staff;
        } catch (\Throwable) {
            return null;
        }
    }

    public function getActiveDoctorName(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && ! empty($doctor->name)) {
            return method_exists($doctor, 'localized') ? $doctor->localized('name') : $doctor->name;
        }
        $clinic = $this->getActiveClinic();
        if ($clinic && ! empty($clinic->doctor_name)) {
            return method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : $clinic->doctor_name;
        }

        return __('طبيب العيادة المعالج');
    }

    public function getActiveDoctorSpecialty(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && ! empty($doctor->specialty)) {
            return method_exists($doctor, 'localized') ? $doctor->localized('specialty') : $doctor->specialty;
        }

        return $this->getClinicSpecialtyName();
    }

    public function getActiveDoctorExperienceYears(): ?int
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && $doctor->experience_years !== null) {
            return (int) $doctor->experience_years;
        }

        return null;
    }

    public function getActiveClinicBranchesCount(): int
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return 0;
        }
        // Count by clinic id directly: the tenant scope on Branch is not always set on doctor screens.
        $branches = \Modules\Clinic\Models\Branch::withoutGlobalScopes()->where('clinic_id', $clinic->id);
        $count = (clone $branches)->where('status', 'active')->count();
        if ($count === 0) {
            $count = $branches->count();
        }
        if ($count === 0) {
            $doctor = $this->getActiveDoctor();
            if ($doctor) {
                $count = $doctor->branches()->count();
            }
        }

        return $count;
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
            $specialty = $clinic->specialty;

            return (method_exists($specialty, 'localized') ? $specialty->localized('name') : $specialty->name) ?? __('الطب العام والاستشارات');
        }

        return __('الطب العام والاستشارات');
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
                'pediatrics' => __('الطفل'),
                'gynecology' => __('المريضة'),
                default => __('المريض'),
            },
            'patient_label_plural' => match ($specialtySlug) {
                'pediatrics' => __('أطفال'),
                'gynecology' => __('مريضات'),
                default => __('مرضى'),
            },
            'guardian_label' => match ($specialtySlug) {
                'pediatrics' => __('ولي الأمر / الأم'),
                'gynecology' => __('الزوج / المرافق'),
                default => __('المرافق / جهة الاتصال'),
            },
            'vitals_type' => match ($specialtySlug) {
                'dentistry' => __('فحص الأسنان واللثة'),
                'psychiatry' => __('الحالة النفسية والمزاج'),
                'dermatology' => __('فحص نوع البشرة والآفات'),
                'cardiology' => __('ضغط الدم ونبض القلب'),
                'orthopedics' => __('فحص المفاصل والحركة'),
                'ophthalmology' => __('فحص حدة الإبصار وقاع العين'),
                'ent' => __('فحص الأذن والحنجرة والتنفس'),
                'gynecology' => __('متابعة الحمل والنبض الجنيني'),
                'internal' => __('ضغط الدم وسكر الدم والمؤشرات الحيوية'),
                default => $isPediatric ? __('النمو والوزن والحرارة') : __('المؤشرات الحيوية والضغط'),
            },
        ];
    }

    public function getActiveDoctorTitle(): string
    {
        $doctor = $this->getActiveDoctor();
        if ($doctor && ! empty($doctor->title)) {
            return method_exists($doctor, 'localized') ? $doctor->localized('title') : $doctor->title;
        }

        $specialty = $this->getClinicSpecialtyName();

        return __('طبيب استشاري • :specialty', ['specialty' => $specialty]);
    }

    public function getActiveClinicName(): string
    {
        $clinic = $this->getActiveClinic();

        return $clinic ? (method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic->name) : __('العيادة الطبية');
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

        return '/images/default-doctor.svg';
    }

    public function getClinicStorageKey(string $key): string
    {
        $clinicId = $this->getActiveClinic()?->id;

        return 'doctor_hub_c'.($clinicId ?? 'unscoped')."_{$key}";
    }

    public function getClinicState(string $key, $default = null)
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return $default;
        }
        $storageKey = $this->getClinicStorageKey($key);
        if (Cache::has($storageKey)) {
            return Cache::get($storageKey);
        }

        if ($this->tableExists('clinic_settings')) {
            $setting = \Illuminate\Support\Facades\DB::table('clinic_settings')
                ->where('clinic_id', $clinic->id)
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
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return;
        }
        $storageKey = $this->getClinicStorageKey($key);
        Cache::put($storageKey, $value, $ttl ?? now()->addDays(30));

        if ($this->tableExists('clinic_settings')) {
            $serialized = is_array($value) || is_object($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
            \Illuminate\Support\Facades\DB::table('clinic_settings')->updateOrInsert(
                ['clinic_id' => $clinic->id, 'key' => $key],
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
            'vacation_mode' => false,
            'vacation_message' => \App\Services\AppContentService::text('clinic_default_vacation', 'ar') ?? __('العيادة في إجازة مؤقتة حالياً. للحالات الطارئة يرجى التوجه لأقرب مركز طبي معتمد.'),
            'vacation_message_en' => null,
            'bilingual_content_enabled' => false,
            'slot_duration' => 20,
            'max_queue_capacity' => 16,
            'auto_confirm_booking' => true,
            'parent_reminder_hours' => 2,
            'video_calls_enabled' => true,
            'chat_consultation_enabled' => true,
            'new_booking_notification' => true,
            'payment_notification' => true,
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
                        'vacation_mode' => (bool) ($aptSetting->vacation_mode ?? false),
                        'vacation_message' => (string) ($aptSetting->vacation_message ?? \App\Services\AppContentService::text('clinic_default_vacation', 'ar') ?? __('العيادة في إجازة مؤقتة حالياً. للحالات الطارئة يرجى التوجه لأقرب مركز طبي معتمد.')),
                        'vacation_message_en' => $aptSetting->vacation_message_en ?? null,
                    ];
                    $defaultSettings['auto_confirm_booking'] = ! (bool) $aptSetting->requires_approval;
                    $defaultSettings['vacation_mode'] = $appointmentSettings['vacation_mode'];
                    $defaultSettings['vacation_message'] = $appointmentSettings['vacation_message'];
                    $defaultSettings['vacation_message_en'] = $appointmentSettings['vacation_message_en'];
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
            'change_window_days' => 1,
            'on_time_up' => 'continue',
            'extension_minutes' => 10,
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
                        'change_window_days' => (int) ($vidSetting->change_window_days ?? 1),
                        'on_time_up' => (string) ($vidSetting->on_time_up ?? 'continue'),
                        'extension_minutes' => (int) ($vidSetting->extension_minutes ?? 10),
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
            'experience_years' => $experienceYears,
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

        $featureService = app(\App\Services\Admin\ClinicFeatureService::class);
        $result['multi_language_enabled'] = $featureService->isMultiLanguageEnabled($clinic);
        $result['bilingual_content_enabled'] = $clinic
            ? $featureService->isBilingualContentEnabled($clinic)
            : false;

        // Keep the settings screen in sync with the operational schedule rows.
        if ($clinic && $this->tableExists('schedules')) {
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

    /**
     * In fixed-slot booking no service may be longer than the slot. The slot length here is written
     * to every schedule row at once, so check the result before saving anything.
     */
    private function guardSlotLengthAgainstServices(array $input): void
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return;
        }
        $setting = \App\Models\ClinicAppointmentSetting::withoutGlobalScopes()->where('clinic_id', $clinic->id)->first();
        $usesSlots = array_key_exists('is_time_slot_enabled', $input)
            ? filter_var($input['is_time_slot_enabled'], FILTER_VALIDATE_BOOLEAN)
            : (! $setting || (bool) $setting->is_time_slot_enabled);
        if (! $usesSlots) {
            return;
        }
        $slot = isset($input['slot_duration']) && (int) $input['slot_duration'] > 0
            ? (int) $input['slot_duration']
            : \App\Support\ServiceSlotFit::shortestSlot((int) $clinic->id);
        $longest = \App\Support\ServiceSlotFit::longestService((int) $clinic->id);
        if ($slot && $longest && $longest['minutes'] > $slot) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'slot_duration' => __('booking_rules.slot_shorter_than_service', ['slot' => $slot, 'service' => $longest['title'], 'minutes' => $longest['minutes']]),
            ]);
        }
    }

    public function updateSettings(array $input): void
    {
        $this->guardSlotLengthAgainstServices($input);
        $current = $this->getSettingsData();
        $filtered = [];

        $allowlist = [
            'live_status' => ['type' => 'string', 'allowed' => ['available', 'busy', 'break', 'offline']],
            'instant_booking' => ['type' => 'bool'],
            'vacation_mode' => ['type' => 'bool'],
            'vacation_message' => ['type' => 'string', 'max' => 500],
            'vacation_message_en' => ['type' => 'nullable_string', 'max' => 500],
            'bilingual_content_enabled' => ['type' => 'bool'],
            'slot_duration' => ['type' => 'int', 'allowed' => [10, 15, 20, 30, 45, 60]],
            'max_queue_capacity' => ['type' => 'int', 'min' => 1, 'max' => 100],
            'auto_confirm_booking' => ['type' => 'bool'],
            'parent_reminder_hours' => ['type' => 'int', 'min' => 1, 'max' => 72],
            'video_calls_enabled' => ['type' => 'bool'],
            'chat_consultation_enabled' => ['type' => 'bool'],
            'new_booking_notification' => ['type' => 'bool'],
            'payment_notification' => ['type' => 'bool'],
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
                } elseif ($rules['type'] === 'nullable_string') {
                    $cleanVal = LocalizationSanitizer::nullableString(is_scalar($val) ? (string) $val : null);
                    if ($cleanVal !== null && isset($rules['max'])) {
                        $cleanVal = mb_substr($cleanVal, 0, $rules['max']);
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
        if ($clinic && $this->tableExists('schedules')) {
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

        if ($clinic) {
            $bilingualEnabled = ! empty($merged['bilingual_content_enabled']);
            $this->setClinicState(
                \App\Services\Admin\ClinicFeatureService::SETTING_BILINGUAL_CONTENT,
                $bilingualEnabled ? '1' : '0'
            );
            \App\Services\Admin\ClinicFeatureService::forgetClinicCaches($clinic->id, $clinic->slug);
        }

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
                    'vacation_mode' => 'bool',
                    'vacation_message' => 'string',
                    'vacation_message_en' => 'nullable_string',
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
                            'nullable_string' => LocalizationSanitizer::nullableString(is_scalar($v) ? (string) $v : null),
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
                if (array_key_exists('video_change_window_days', $input)) {
                    $vidUpdates['change_window_days'] = max(0, min(30, (int) $input['video_change_window_days']));
                }
                if (array_key_exists('video_on_time_up', $input)) {
                    $vidUpdates['on_time_up'] = $input['video_on_time_up'] === 'end' ? 'end' : 'continue';
                }
                if (array_key_exists('video_extension_minutes', $input)) {
                    $vidUpdates['extension_minutes'] = max(1, min(30, (int) $input['video_extension_minutes']));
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

    private function emptyQueueData(): array
    {
        return [
            'current_patient' => __('لا يوجد مراجع بالغرفة حالياً'),
            'current_service' => __('العيادة جاهزة لاستقبال المرضى'),
            'current_ticket' => '-',
            'next_patient' => __('لا يوجد مواعيد تالية بالانتظار'),
            'next_ticket' => '-',
            'waiting_count' => 0,
            'completed_count' => 0,
            'total_today' => 0,
            'has_next' => false,
            'next_service' => null,
            'next_time' => null,
            'queue_patients' => [],
        ];
    }

    public function getSpecialtyQueueData(string $specialtySlug = 'general', bool $isPediatric = false): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && class_exists(\App\Models\Appointment::class) && $this->tableExists('appointments')) {
            try {
                $today = \Carbon\Carbon::today()->toDateString();
                $actor = $this->resolvePatientDataActor();
                $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
                $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

                // The clinic queue: in-clinic visits only (online consultations have their own call list).
                $query = \App\Models\Appointment::where('clinic_id', $clinic->id)->inClinic();
                if ($doctor) {
                    $access->scopeAppointmentsForDoctor($query, $doctor, (int) $clinic->id);
                } elseif (! $actor || ! $this->canReadPatientData($actor, (int) $clinic->id)) {
                    return $this->emptyQueueData();
                }

                $appointments = $query->with(['patient', 'service'])
                    // Same bookings the queue itself counts (QueueService): a cancelled or rejected one is not in the queue.
                    ->whereNotIn('status', ['cancelled', 'rejected'])
                    ->where(function ($q) use ($today) {
                        $q->where('appointment_date', $today)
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
                    $nextService = null;
                    $nextTime = null;

                    foreach ($appointments as $index => $appt) {
                        $ticketNum = (string) ($appt->queue_number ?: ($index + 1));
                        $pName = $appt->patient?->name ?? __('مريض بالعيادة');
                        $pAge = $appt->patient?->age ? $appt->patient->age.__(' سنة') : __('غير مسجل');
                        $sName = $appt->service?->title ?? $appt->service?->name ?? __('خدمة غير محددة');
                        $phone = \App\Support\Family\FamilyAccess::contactPhone($appt->patient) ?? '';
                        // QueueService stores in_consultation / checked_in / on_hold / no_show; this screen
                        // groups them as inside / waiting, so a patient called in shows as inside the room.
                        // A closed booking (no-show / completed) wins over a queue_status left at "waiting".
                        $rawStatus = in_array($appt->status, ['no_show', 'completed'], true) ? $appt->status : ($appt->queue_status ?: $appt->status ?: 'waiting');
                        $status = match ($rawStatus) {
                            'in_consultation', 'inside', 'in_progress', 'serving' => 'inside',
                            'checked_in' => 'waiting',
                            default => $rawStatus,
                        };
                        // Booked but not checked in yet (scan or the "arrived" button): not waiting in the
                        // clinic, so not counted, not "next", and not called until they arrive.
                        if (in_array($status, ['waiting', 'confirmed', 'pending', 'rescheduled'], true)
                            && $appt->queue_status !== 'checked_in' && $appt->checked_in_at === null) {
                            $status = 'not_arrived';
                        }

                        $statusLabel = match ($status) {
                            'inside', 'in_progress', 'serving' => __('داخل الغرفة الآن'),
                            'waiting', 'confirmed' => __('بالانتظار الآن'),
                            'completed', 'served' => __('تم الكشف'),
                            'no_show' => __('لم يحضر'),
                            'not_arrived' => __('لم يصل بعد'),
                            default => __('حجز مجدول'),
                        };

                        if (in_array($status, ['completed', 'served'])) {
                            $completedCount++;
                        } elseif (! in_array($status, ['no_show', 'inside', 'not_arrived'], true)) {
                            $waitingCount++;
                        }

                        if (in_array($status, ['inside', 'in_progress', 'serving']) && ! $currentPatient) {
                            $currentPatient = "{$pName} ({$pAge})";
                            $currentService = $sName;
                            $currentTicket = $ticketNum;
                        } elseif (in_array($status, ['waiting', 'confirmed']) && ! $nextPatient && $currentPatient) {
                            $nextPatient = "{$pName} ({$pAge})";
                            $nextTicket = $ticketNum;
                            $nextService = $sName;
                            $nextTime = $appt->start_time ? \Carbon\Carbon::parse($appt->start_time)->format('h:i A') : null;
                        }

                        $queueList[] = [
                            'id' => $appt->id,
                            'patient_id' => $appt->patient_id,
                            'ticket' => $ticketNum,
                            'name' => $pName,
                            'family_label' => \App\Support\Family\FamilyAccess::guardianLabel($appt->patient),
                            'family_confirm_pending' => $appt->patient ? \App\Support\Family\FamilyAccess::waitingForClinicConfirmation($appt->patient) : false,
                            'age' => $pAge,
                            'service' => $sName,
                            'status' => $status,
                            'status_label' => $statusLabel,
                            'arrival_time' => $appt->start_time ? \Carbon\Carbon::parse($appt->start_time)->format('h:i A') : null,
                            'mother_phone' => $phone,
                            // A no-show owes nothing at the desk, so it gets no "pays at the clinic" line.
                            'payment_line' => ($staffLine = $this->staffPaymentLine($appt))['remaining'] > 0 && $status !== 'no_show' ? $staffLine['text'] : null,
                            // Reception can record the cash until it is received; a finished visit still owing turns red.
                            'cash_due' => $status === 'no_show' ? 0.0 : $staffLine['remaining'],
                            'unpaid_after_visit' => in_array($status, ['completed', 'served'], true) && $staffLine['remaining'] > 0,
                        ];
                    }

                    if (! $nextPatient) {
                        foreach ($queueList as $queuedPatient) {
                            if (in_array($queuedPatient['status'], ['waiting', 'confirmed'], true)) {
                                $nextPatient = "{$queuedPatient['name']} ({$queuedPatient['age']})";
                                $nextTicket = $queuedPatient['ticket'];
                                $nextService = $queuedPatient['service'];
                                $nextTime = $queuedPatient['arrival_time'];
                                break;
                            }
                        }
                    }

                    return [
                        'current_patient' => $currentPatient ?? __('لا يوجد مراجع بالغرفة حالياً'),
                        'current_service' => $currentService ?? __('العيادة جاهزة لاستقبال المرضى'),
                        'current_ticket' => $currentTicket ?? '-',
                        'next_patient' => $nextPatient ?? __('لا يوجد مواعيد تالية بالانتظار'),
                        'next_ticket' => $nextTicket ?? '-',
                        'waiting_count' => $waitingCount,
                        'completed_count' => $completedCount,
                        'total_today' => count($queueList),
                        'has_next' => $nextTicket !== null,
                        'next_service' => $nextService,
                        'next_time' => $nextTime,
                        'queue_patients' => $queueList,
                    ];
                } else {
                    return $this->emptyQueueData();
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error querying real appointment queue: '.$e->getMessage());

                return $this->emptyQueueData();
            }
        }

        return $this->emptyQueueData();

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
        $clinicId = (int) ($clinic?->id ?? 0);
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $authorized = $actor && $clinicId > 0 && $this->canManageAppointments($actor, $clinicId);
        $todayAppointments = collect();
        $todayAppointmentsCount = 0;
        $pendingApprovalsCount = 0;
        $registeredPatientsCount = 0;
        $unreadStaffNotificationsCount = 0;
        $paidToday = 0.0;
        $todayVideoCalls = 0;
        $unansweredQa = 0;
        $pendingRefills = 0;
        $newStoreOrders = 0;
        $sessionSchedule = __('مواعيد العمل: غير محددة');

        if ($authorized && class_exists(\App\Models\Appointment::class) && $this->tableExists('appointments')) {
            try {
                $todayAppointments = \App\Models\Appointment::withoutGlobalScopes()
                    ->where(fn ($query) => $this->scopeAppointmentsForActor($query, $actor, $clinicId))
                    ->where('appointment_date', today()->toDateString())
                    ->get();
                $todayAppointmentsCount = $todayAppointments->count();
                $pendingApprovalsCount = $todayAppointments->where('status', 'pending')->count();
            } catch (\Throwable $e) {
            }
        }

        if ($authorized && $actor && class_exists(\App\Models\Patient::class) && $this->tableExists('patients')) {
            try {
                $patients = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinicId);
                if ($doctor) {
                    app(\Modules\Patient\Services\DoctorPatientAccessService::class)
                        ->scopePatientsForDoctor($patients, $doctor, $clinicId);
                } elseif (! $this->canReadPatientData($actor, $clinicId)) {
                    $patients->whereRaw('1 = 0');
                }
                $registeredPatientsCount = $patients->count();
            } catch (\Throwable $e) {
            }
        }

        try {
            $activeStaff = auth('staff')->user() ?? request()->user();
            if ($activeStaff && method_exists($activeStaff, 'unreadNotifications')) {
                $unreadStaffNotificationsCount = $activeStaff->unreadNotifications()->count();
            }
        } catch (\Throwable $e) {
        }

        // Whether the clinic is taking bookings today (vacation mode stops new bookings).
        $clinicOnVacation = false;
        try {
            if ($clinic && class_exists(\App\Models\ClinicAppointmentSetting::class)) {
                $clinicOnVacation = (bool) (\App\Models\ClinicAppointmentSetting::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->value('vacation_mode') ?? false);
            }
        } catch (\Throwable $e) {
        }

        // Patient messages in this clinic's chats that nobody at the clinic has read yet.
        $unreadChatMessagesCount = 0;
        try {
            if ($clinic && $this->tableExists('chat_messages')) {
                $unreadChatMessagesCount = \Modules\Chat\Models\ChatMessage::query()
                    ->where('sender_type', 'patient')
                    ->where('is_read', false)
                    ->whereIn('chat_conversation_id', \App\Models\ChatConversation::withoutGlobalScopes()
                        ->where('clinic_id', $clinic->id)
                        ->select('id'))
                    ->count();
            }
        } catch (\Throwable $e) {
        }

        if ($authorized && $clinic && $this->tableExists('payments')) {
            try {
                $payments = \App\Models\Payment::withoutGlobalScopes()
                    ->where(function ($query) use ($clinicId) {
                        $query->where('payments.clinic_id', $clinicId)
                            ->orWhereHas('appointment', fn ($appointmentsQuery) => $appointmentsQuery->where('appointments.clinic_id', $clinicId));
                    })
                    ->whereIn('payments.status', ['paid', 'completed', 'success'])
                    ->whereBetween('payments.paid_at', [today()->startOfDay(), today()->copy()->endOfDay()]);
                if ($doctor) {
                    $payments->whereHas('appointment', fn ($query) => $this->scopeAppointmentsForActor($query, $doctor, $clinicId));
                }
                $paidToday = (float) $payments->sum('payments.amount');
            } catch (\Throwable $e) {
            }
        }

        if ($authorized && $clinic && class_exists(\Modules\VideoCall\Models\VideoCall::class) && $this->tableExists('video_calls')) {
            try {
                $calls = \Modules\VideoCall\Models\VideoCall::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('call_date', today()->toDateString());
                if ($doctor) {
                    $calls->where('clinic_staff_id', $doctor->id);
                }
                $todayVideoCalls = $calls->count();
            } catch (\Throwable $e) {
            }
        }

        if ($authorized && $clinic && $this->tableExists('qa_questions')) {
            try {
                $questions = \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->whereIn('status', ['pending', 'open', 'unanswered']);
                if ($doctor) {
                    $questions->where('doctor_id', $doctor->id);
                }
                $unansweredQa = $questions->count();
            } catch (\Throwable $e) {
            }
        }

        if ($authorized && $clinic && $this->tableExists('medication_refill_requests')) {
            try {
                $refills = \Modules\Patient\Models\MedicationRefillRequest::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('status', 'pending');
                if ($doctor) {
                    $refills->whereHas('prescription', fn ($query) => $query->where('doctor_id', $doctor->id));
                }
                $pendingRefills = $refills->count();
            } catch (\Throwable $e) {
            }
        }

        if ($authorized && $clinic && $this->tableExists('clinic_store_orders')) {
            try {
                $newStoreOrders = \Modules\Clinic\Models\StoreOrder::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->whereIn('status', ['pending', 'new'])
                    ->count();
            } catch (\Throwable $e) {
            }
        }

        if ($authorized && $doctor && class_exists(\App\Models\Schedule::class) && $this->tableExists('schedules')) {
            try {
                $todaySchedule = \App\Models\Schedule::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('clinic_staff_id', $doctor->id)
                    ->where('is_active', true)
                    ->whereRaw('LOWER(day_of_week) = ?', [strtolower(today()->format('l'))])
                    ->with('branch')
                    ->orderBy('start_time')
                    ->get();
                if ($todaySchedule->isNotEmpty()) {
                    $sessionSchedule = $todaySchedule->map(function ($schedule) {
                        $start = Carbon::parse($schedule->start_time)->format('h:i A');
                        $end = Carbon::parse($schedule->end_time)->format('h:i A');

                        return $start.' - '.$end.($schedule->branch?->name ? ' ('.$schedule->branch->name.')' : '');
                    })->implode(__('، '));
                } else {
                    $sessionSchedule = __('لا يوجد جدول مسجل لهذا اليوم');
                }
            } catch (\Throwable $e) {
            }
        }

        $quickActions = [
            ['label' => __('سجل مرضى العيادة'), 'url' => '/mobile/doctor-admin/patients', 'icon' => 'folder_shared', 'color' => 'bg-emerald-600 text-white', 'badge' => $registeredPatientsCount],
            ['label' => __('اعتمادات الحجوزات المعلقة'), 'url' => '/mobile/doctor-admin/pending-approvals', 'icon' => 'pending_actions', 'color' => 'bg-amber-600 text-white', 'badge' => $pendingApprovalsCount],
            ['label' => __('رزنامة مواعيد العيادة'), 'url' => '/mobile/doctor-admin/calendar', 'icon' => 'event', 'color' => 'bg-indigo-600 text-white'],
            ['label' => __('جدول ومواعيد العيادة'), 'url' => '/mobile/doctor-admin/schedules', 'icon' => 'calendar_month', 'color' => 'bg-clinic-primary text-white'],
            ['label' => __('نداء الدور التالي'), 'url' => '/mobile/booking/queue-tracker', 'icon' => 'notifications_active', 'color' => 'bg-emerald-600 text-white'],
            ['label' => __('مكالمات الفيديو اليوم'), 'url' => '/mobile/doctor-admin/video-calls', 'icon' => 'video_call', 'color' => 'bg-sky-600 text-white'],
            ['label' => __('إرسال إشعار للمرضى'), 'url' => '/mobile/doctor-admin/broadcast', 'icon' => 'campaign', 'color' => 'bg-amber-600 text-white'],
            ['label' => __('مدفوعات اليوم'), 'url' => '/mobile/doctor-admin/payments', 'icon' => 'payments', 'color' => 'bg-indigo-600 text-white'],
        ];

        $walkInBranches = $authorized ? $this->calendarBranches($clinic, $actor) : collect();
        $walkInBranchIds = $walkInBranches->pluck('id')->map(fn ($id) => (int) $id)->all();
        $walkInServices = collect();
        $walkInDoctors = collect();
        if ($authorized && $clinicId > 0) {
            try {
                $servicesQuery = \Modules\Appointment\Models\Service::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('is_active', true);
                if ($walkInBranchIds !== []) {
                    $servicesQuery->where(fn ($query) => $query
                        ->whereNull('branch_id')
                        ->orWhereIn('branch_id', $walkInBranchIds));
                }
                $walkInServices = $servicesQuery->orderBy('title')->get(['id', 'branch_id', 'title', 'price', 'estimated_duration']);

                $doctorsQuery = \Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('staff_type', 'doctor')
                    ->where('is_active', true)
                    ->with(['branches', 'schedules']);
                if ($doctor) {
                    $doctorsQuery->whereKey($doctor->id);
                }
                $walkInDoctors = $doctorsQuery->orderBy('name')->get()
                    ->filter(function ($candidate) use ($walkInBranchIds): bool {
                        if ($walkInBranchIds === []) {
                            return true;
                        }
                        $candidateBranchIds = $candidate->branches->modelKeys();
                        if ($candidateBranchIds === [] && $candidate->branch_id) {
                            $candidateBranchIds = [(int) $candidate->branch_id];
                        }
                        if ($candidateBranchIds === []) {
                            $candidateBranchIds = $candidate->schedules->pluck('branch_id')->filter()->unique()->values()->all();
                        }

                        return array_intersect(array_map('intval', $candidateBranchIds), $walkInBranchIds) !== [];
                    })
                    ->values()
                    ->map(fn ($candidate) => ['id' => $candidate->id, 'name' => $candidate->name]);
            } catch (\Throwable $e) {
                $walkInServices = collect();
                $walkInDoctors = collect();
            }
        }

        return [
            'doctor_name' => $this->getActiveDoctorName(),
            'doctor_title' => $this->getActiveDoctorTitle(),
            'clinic_name' => $this->getActiveClinicName(),
            'clinic_status' => $clinic?->status === 'active' ? __('نشطة') : __('غير نشطة'),
            'specialty_name' => $specialtyName,
            'specialty_slug' => $specialtySlug,
            'is_pediatric' => $isPediatric,
            'capabilities' => $capabilities,
            'patient_label' => $capabilities['patient_label_plural'],
            'guardian_label' => $capabilities['guardian_label'],
            'session_schedule' => $sessionSchedule,
            'pending_approvals_count' => $pendingApprovalsCount,
            'registered_patients_count' => $registeredPatientsCount,
            'unread_notifications_count' => $unreadStaffNotificationsCount,
            'unread_chat_messages_count' => $unreadChatMessagesCount,
            'clinic_on_vacation' => $clinicOnVacation,
            // Staff without access to the finance screens do not see the day's revenue.
            'kpis' => array_values(array_filter([
                ['label' => __('مواعيد اليوم'), 'value' => number_format($todayAppointmentsCount), 'unit' => __('موعد'), 'icon' => 'medical_services', 'trend' => '—'],
                \App\Support\DoctorAdminAccess::allows($actor, 'mobile.doctor-admin.finance')
                    ? ['label' => __('إيراد اليوم'), 'value' => number_format($paidToday, $paidToday == (int) $paidToday ? 0 : 2), 'unit' => $clinic?->currency === 'SAR' ? __('ر.س') : __('ج.م'), 'icon' => 'payments', 'trend' => '—']
                    : null,
                ['label' => __('الطابور الحالي'), 'value' => number_format((int) ($queueData['waiting_count'] ?? 0)), 'unit' => __('بالانتظار'), 'icon' => 'hourglass_top', 'trend' => '—'],
                // Only when the clinic store is on.
                $clinic?->hasFeature('store')
                    ? ['label' => __('طلبات المتجر'), 'value' => number_format($newStoreOrders), 'unit' => __('طلب جديد'), 'icon' => 'shopping_bag', 'trend' => '—']
                    : null,
            ])),
            'live_queue' => $queueData,
            'telehealth_summary' => [
                'today_video_calls' => $todayVideoCalls,
                'unanswered_qa' => $unansweredQa,
                'pending_refills' => $pendingRefills,
            ],
            'quick_actions' => $quickActions,
            'walk_in' => [
                'branches' => $walkInBranches->map(fn ($branch) => ['id' => $branch->id, 'name' => $branch->name])->values(),
                'services' => $walkInServices->map(fn ($service) => ['id' => $service->id, 'branch_id' => $service->branch_id, 'title' => $service->title, 'price' => $service->price])->values(),
                'doctors' => $walkInDoctors,
            ],
        ];
    }

    public function getVideoCallsData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $clinic = $this->getActiveClinic();
        $actor = $this->authorizedClinicStaff('manage_chat');
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $docName = $actor?->name ?? $this->getActiveDoctorName();
        if (! $clinic || ! $actor instanceof \Modules\Clinic\Models\ClinicStaff || (int) $actor->clinic_id !== (int) $clinic->id || ! $actor->is_active) {
            return ['doctor_name' => $docName, 'is_pediatric' => $isPediatric, 'calls' => []];
        }
        if ($doctor && $doctor->kyc_status !== 'approved') {
            return ['doctor_name' => $docName, 'is_pediatric' => $isPediatric, 'calls' => []];
        }
        if (! $doctor && ! $actor->hasPermission('join_video_calls') && ! $actor->hasPermission('manage_appointments')) {
            return ['doctor_name' => $docName, 'is_pediatric' => $isPediatric, 'calls' => []];
        }

        if ($clinic && $this->tableExists('video_calls')) {
            $query = \Modules\VideoCall\Models\VideoCall::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereIn('call_status', ['confirmed', 'ongoing', 'completed', 'ended'])
                ->where(function ($days): void {
                    // Today's calls, plus a call just after midnight whose room is already open
                    // (rooms open an hour before): it would show only once the day turned.
                    $days->where('call_date', today()->toDateString());
                    $roomsOpenUntil = now()->addHour();
                    if (! $roomsOpenUntil->isSameDay(now())) {
                        $days->orWhere(fn ($next) => $next->where('call_date', $roomsOpenUntil->toDateString())
                            ->where('start_time', '<=', $roomsOpenUntil->format('H:i:s')));
                    }
                });

            if ($doctor && $doctor->staff_type === 'doctor') {
                $query->where('clinic_staff_id', $doctor->id);
            } elseif ($actor->branch_id || $actor->branches()->exists()) {
                $actor->loadMissing('branches');
                $branchIds = $actor->branches->modelKeys();
                if ($branchIds === [] && $actor->branch_id) {
                    $branchIds = [(int) $actor->branch_id];
                }
                $query->whereHas('appointment', fn ($appointments) => $appointments->whereIn('branch_id', $branchIds));
            }

            $calls = $query->with(['patient', 'appointment.service'])
                ->orderBy('start_time')
                ->get();

            // Preload every call's latest prescription in one query instead of
            // one hasTable probe + one lookup per call row (N+1 on this screen).
            $prescriptionByCall = [];
            if ($this->tableExists('prescriptions')) {
                $callIds = $calls->pluck('id')->filter()->values()->all();
                $appointmentIds = $calls->pluck('appointment_id')->filter()->values()->all();

                if ($callIds !== [] || $appointmentIds !== []) {
                    $clinicIds = $calls->pluck('clinic_id')->filter()->unique()->values()->all();
                    $doctorIds = $calls->pluck('clinic_staff_id')->filter()->unique()->values()->all();

                    $latestPrescriptions = \Modules\Patient\Models\Prescription::withoutGlobalScopes()
                        ->whereIn('clinic_id', $clinicIds)
                        ->where(function ($q) use ($callIds, $appointmentIds): void {
                            if ($callIds !== []) {
                                $q->whereIn('video_call_id', $callIds);
                            }
                            if ($appointmentIds !== []) {
                                $callIds !== []
                                    ? $q->orWhereIn('appointment_id', $appointmentIds)
                                    : $q->whereIn('appointment_id', $appointmentIds);
                            }
                        })
                        ->where(function ($q) use ($doctorIds): void {
                            $q->whereIn('doctor_id', $doctorIds)->orWhereNull('doctor_id');
                        })
                        ->orderByDesc('id')
                        ->get();

                    foreach ($latestPrescriptions as $rx) {
                        $key = $rx->video_call_id !== null
                            ? 'vc:'.$rx->video_call_id
                            : 'apt:'.$rx->appointment_id;
                        // First row wins: rows are ordered newest first.
                        $prescriptionByCall[$key] ??= $rx;
                    }
                }
            }

            $calls = $calls->map(function ($call) use ($prescriptionByCall) {
                $hasPrescription = false;
                $prescriptionId = null;
                $prescriptionTitle = null;
                $rx = $prescriptionByCall['vc:'.$call->id] ?? $prescriptionByCall['apt:'.$call->appointment_id] ?? null;
                if ($rx) {
                    $hasPrescription = true;
                    $prescriptionId = $rx->id;
                    $prescriptionTitle = $rx->title;
                }

                $isCompleted = in_array($call->call_status, ['completed', 'ended']);
                // Its time passed with no one closing it: over, and the room no longer opens.
                $timeOver = ! $isCompleted && in_array($call->call_status, ['confirmed', 'ongoing'], true)
                    && app(\Modules\VideoCall\Services\VideoCallAuthorizationService::class)->joinWindowClosed($call);

                return [
                    'id' => $call->id,
                    'patient_id' => $call->patient_id,
                    'patient_name' => $call->patient_name ?: ($call->patient?->name ?? __('مريض')),
                    'patient_age' => $call->patient?->age ? $call->patient->age.__(' سنة') : __('غير مسجل'),
                    'patient_phone' => $call->patient_phone ?: ($call->patient?->phone ?? ''),
                    'appointment_id' => $call->appointment_id,
                    'reason' => $call->appointment?->service?->title ?? __('استشارة فيديو'),
                    'time' => $call->start_time ? \Carbon\Carbon::parse($call->start_time)->format('h:i A') : __('غير محدد'),
                    'date' => $call->call_date?->format('Y-m-d'),
                    'status' => $call->call_status,
                    'time_over' => $timeOver,
                    'status_label' => $timeOver ? __('انتهى وقتها') : match ($call->call_status) {
                        'completed' => __('مكتملة'),
                        'ended' => __('منتهية'),
                        'ongoing' => __('جارية الآن'),
                        default => __('مؤكد وجاهز'),
                    },
                    'is_completed' => $isCompleted,
                    'has_prescription' => $hasPrescription,
                    'prescription_id' => $prescriptionId,
                    'prescription_title' => $prescriptionTitle,
                    'call_url' => route('mobile.telehealth.video-call.room', $call->room_id),
                    'duration' => __('استشارة فيديو'),
                    'phone' => $call->patient_phone ?: (\App\Support\Family\FamilyAccess::contactPhone($call->patient) ?? $call->patient?->phone),
                ];
            })->values()->all();

            return ['doctor_name' => $docName, 'is_pediatric' => $isPediatric, 'calls' => $calls];
        }

        return ['doctor_name' => $docName, 'is_pediatric' => $isPediatric, 'calls' => []];

    }

    /**
     * Generate an official digital e-prescription HTML document.
     */
    public function generateDigitalPrescriptionDocument(
        Clinic $clinic,
        \Modules\Clinic\Models\ClinicStaff $doctor,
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

        $doctorSpecialty = $doctor->specialty ?? $clinic->specialty?->name ?? __('استشارات طبية متخصصة');
        $clinicName = e($clinic->name ?? __('العيادة التخصصية'));
        $doctorName = e($doctor->name ?? __('طبيب العيادة'));
        $patientName = e($patient->name ?? __('المريض'));
        $patientAge = e($patient->age ? $patient->age.__(' سنة') : __('غير مسجل'));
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
        \Modules\Clinic\Models\ClinicStaff $staff,
        Clinic $clinic,
        ?\Illuminate\Http\UploadedFile $uploadedFile = null
    ): \Modules\Patient\Models\Prescription {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($videoCall, $data, $staff, $clinic, $uploadedFile) {
            $patient = $videoCall->patient ?? \Modules\Patient\Models\Patient::where('clinic_id', $clinic->id)->find($videoCall->patient_id);
            if (! $patient && $videoCall->patient_id) {
                $patient = \Modules\Patient\Models\Patient::find($videoCall->patient_id);
            }
            abort_unless($patient instanceof \Modules\Patient\Models\Patient, 422, __('تعذر العثور على سجل المريض المرتبط بالمكالمة.'));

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
                    disk: 'local',
                    compressionProfile: 'medical',
                    ledgerCategory: 'medical',
                    clinicId: $clinicId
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
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'source' => 'doctor_issued',
                'appointment_id' => $videoCall->appointment_id,
                'video_call_id' => $videoCall->id,
                'title' => $data['title'],
                'prescription_date' => now()->toDateString(),
                'notes' => $storedNotes,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_type' => $fileType,
                'file_size' => $fileSize,
                'is_refillable' => (bool) ($data['is_refillable'] ?? false),
                'refills_allowed' => (int) ($data['refills_allowed'] ?? 0),
                'refills_used' => 0,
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
            if ($this->tableExists('mobile_patient_notifications')) {
                try {
                    \Modules\Notification\Models\MobilePatientNotification::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'type' => 'prescription',
                        'reference_type' => 'prescription',
                        'reference_id' => $prescription->id,
                        'title' => 'روشتة وتوصية طبية جديدة',
                        'title_en' => 'New prescription and medical advice',
                        'message' => "أصدر لك {$staff->name} روشتة وتوصية طبية إلكترونية جديدة عقب استشارة الفيديو.",
                        'message_en' => "{$staff->name} issued you a new e-prescription after the video consultation.",
                        'action_url' => route('mobile.profile.prescriptions'),
                        'action_label' => 'عرض الروشتة',
                        'action_label_en' => 'View prescription',
                        'icon' => 'prescriptions',
                        'color' => '#10B981',
                    ]);
                } catch (\Throwable) {
                }
            }

            // Log activity
            if ($this->tableExists('activity_logs')) {
                try {
                    app(ActivityLogService::class)->log(
                        clinicId: $clinicId,
                        action: 'issue_prescription_post_video_call',
                        description: __('إصدار روشتة وتوصية طبية إلكترونية رقم #:id للمريض :name عقب استشارة الفيديو #:id2', ['id' => $prescription->id, 'name' => $patient->name, 'id2' => $videoCall->id]),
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
                } catch (\Throwable) {
                }
            }

            return $prescription->load(['doctor:id,name,title', 'clinic:id,name', 'patient:id,name,phone']);
        });
    }

    public function getStaffData(): array
    {
        $capabilities = $this->getClinicCapabilities();
        $rolesList = [__('الكل'), __('سكرتارية واستقبال'), __('ممرض')];

        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $clinicId = $clinic?->id ?? $staffUser?->clinic_id;

        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && $clinicId && method_exists($staffUser, 'createToken')) {
            try {
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
                session(['doctor_admin_api_token' => $apiToken, 'auth_token' => $apiToken]);
            } catch (\Throwable $e) {
            }
        }

        // The clinic's real branches and assignable roles, so the add/edit staff forms start with them.
        $clinicBranches = [];
        $clinicRoles = [];
        if ($clinicId) {
            try {
                $clinicBranches = \Modules\Clinic\Models\Branch::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->orderBy('id')
                    ->get()
                    ->map(fn ($b) => ['id' => $b->id, 'name' => (string) $b->localized('name')])
                    ->values()->all();
            } catch (\Throwable $e) {
            }
            try {
                $roles = \Modules\Clinic\Models\Role::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->orderBy('id')
                    ->get();
                $assignable = $roles->where('is_default', false);
                // Only roles the doctor created: the doctor's own (default) role is never offered for staff.
                $clinicRoles = $assignable
                    ->map(fn ($r) => ['id' => $r->id, 'name' => (string) $r->localized('name')])
                    ->values()->all();
            } catch (\Throwable $e) {
            }
        }

        $staffMembers = collect();
        if ($clinicId && $this->tableExists('clinic_staff')) {
            $staffMembers = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinicId)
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
                ?? ($staff->staff_type === 'nurse' ? __('تمريض ورعاية سريرية') : __('سكرتارية واستقبال'));

            return [
                'id' => $staff->id,
                'name' => $staff->name,
                'name_en' => $staff->name_en,
                'title' => $staff->title,
                'title_en' => $staff->title_en,
                'specialty' => $staff->specialty,
                'specialty_en' => $staff->specialty_en,
                'bio' => $staff->bio,
                'bio_en' => $staff->bio_en,
                'role' => $roleTitle,
                'role_id' => $staff->role_id,
                'category' => $staff->staff_type,
                'staff_type' => $staff->staff_type,
                'phone' => $staff->phone,
                'email' => $staff->email,
                'shift' => $staff->formatWorkingShift(),
                'status' => $staff->is_active ? __('نشط') : __('موقوف'),
                'is_active' => (bool) $staff->is_active,
                'is_online' => (bool) $staff->is_active,
                'permissions' => $rawPermissions,
                'branches' => $staff->branches ? $staff->branches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values()->all() : [],
                'avatar' => $staff->avatar_url,
            ];
        })->values()->all();

        return [
            'clinic_id' => $clinicId,
            'api_token' => $apiToken,
            'total_staff' => count($formattedStaff),
            'roles' => $rolesList,
            'clinic_branches' => $clinicBranches,
            'clinic_roles' => $clinicRoles,
            'staff' => $formattedStaff,
        ];
    }

    public function getRolesData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $staffUser = auth()->guard('staff')->user() ?? $doctor;
        $clinicId = $clinic?->id ?? $staffUser?->clinic_id;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && $clinicId && method_exists($staffUser, 'createToken')) {
            try {
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
                session(['doctor_admin_api_token' => $apiToken, 'auth_token' => $apiToken]);
            } catch (\Throwable $e) {
            }
        }

        $roles = [];
        $permissions = [];

        try {
            if ($clinicId && class_exists(\App\Models\Role::class)) {
                $rolesQuery = \App\Models\Role::where('clinic_id', $clinicId)
                    ->with(['permissions', 'staff'])
                    ->orderBy('id', 'desc')
                    ->get();

                $roles = $rolesQuery->map(function ($r) {
                    return [
                        'id' => $r->id,
                        'name' => $r->name,
                        'name_en' => $r->name_en,
                        'is_default' => (bool) $r->is_default,
                        'staff_count' => $r->staff ? $r->staff->count() : 0,
                        'permissions' => $r->permissions ? $r->permissions->map(fn ($p) => [
                            'id' => $p->id,
                            'key' => $p->key,
                            'name' => $p->name,
                            'name_en' => $p->name_en,
                            'description' => $p->description,
                            'description_en' => $p->description_en,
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
            'clinic_id' => $clinicId,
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
        $specialtyName = $capabilities['specialty_name'] ?? __('الطب العام');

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
            if ($this->tableExists('clinic_apps')) {
                $appConfig = $clinic?->app;
            }
        } catch (\Throwable $e) {
        }

        $appStatus = $appConfig?->status ?? $clinic?->app_store_status ?? 'draft';
        $statusLabels = [
            'published' => ['label' => __('منشور ومحدث على المتاجر'), 'color' => 'emerald'],
            'ready' => ['label' => __('جاهز للنشر على المتاجر'), 'color' => 'blue'],
            'needs_update' => ['label' => __('بانتظار بناء تحديث الهوية'), 'color' => 'amber'],
            'building' => ['label' => __('قيد إنشاء حزمة البناء'), 'color' => 'indigo'],
            'failed' => ['label' => __('فشل إنشاء حزمة البناء'), 'color' => 'rose'],
            'in_review' => ['label' => __('قيد المراجعة في المتجر'), 'color' => 'amber'],
            'under_review' => ['label' => __('قيد المراجعة في المتجر'), 'color' => 'amber'],
            'draft' => ['label' => __('مسودة هوية العيادة'), 'color' => 'slate'],
            'rejected' => ['label' => __('مرفوض - يلزم تعديل البيانات'), 'color' => 'rose'],
        ];
        $appStatusInfo = $statusLabels[$appStatus] ?? ['label' => __('مظهر متناسق ومحدث'), 'color' => 'emerald'];

        return [
            'clinic_name' => $clinic?->name ?? $this->getActiveClinicName(),
            'clinic_name_en' => $clinic?->name_en,
            'app_name' => $appConfig?->app_name ?? $clinic?->name,
            'app_name_en' => $appConfig?->app_name_en,
            'tagline' => $clinic?->description ?? __('رعاية تخصصية متكاملة بأحدث المعايير الطبية الدولية'),
            'tagline_en' => $clinic?->description_en,
            'store_description' => $appConfig?->store_description,
            'store_description_en' => $appConfig?->store_description_en,
            'store_keywords' => $appConfig?->store_keywords,
            'store_keywords_en' => $appConfig?->store_keywords_en,
            'primary_color' => $clinic?->primary_color ?? '#0875D1',
            'secondary_color' => $clinic?->secondary_color ?? '#00A6B5',
            'logo' => $clinic?->logo,
            'logo_url' => $clinic?->logo ? asset('storage/'.ltrim($clinic->logo, '/')) : null,
            'branches_count' => $clinic ? \Modules\Clinic\Models\Branch::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count() : 0,
            'specialty_slug' => $specialtySlug,
            'specialty_name' => $specialtyName,
            'specialty_icon' => $specialtyIcon,
            'is_pediatric' => $capabilities['is_pediatric'] ?? false,
            'app_status_key' => $appStatus,
            'app_status_label' => $appStatusInfo['label'],
            'app_status_color' => $appStatusInfo['color'],
        ];
    }

    public function saveBranding(array $data, $logoFile = null): array
    {
        $clinic = $this->getActiveClinic();

        if (! $clinic) {
            return [
                'success' => false,
                'message' => __('تعذر العثور على بيانات العيادة.'),
            ];
        }

        $uploadService = app(FileUploadService::class);
        $oldLogoPath = null;
        $newLogoPath = null;

        try {
            if ($logoFile) {
                $oldLogoPath = $clinic->logo;
                $newLogoPath = $uploadService->upload($logoFile, 'clinics/logos', 'public', 'avatar', 'clinic_photo', (int) $clinic->id);
                $clinic->logo = $newLogoPath;
            }

            if (! empty($data['clinic_name'])) {
                $clinic->name = $data['clinic_name'];
            }
            if (array_key_exists('tagline', $data)) {
                $clinic->description = $data['tagline'];
            }
            if (! empty($data['primary_color'])) {
                $clinic->primary_color = $data['primary_color'];
            }
            if (array_key_exists('secondary_color', $data)) {
                $clinic->secondary_color = $data['secondary_color'];
            }

            $clinic->save();

            $clinicApp = ClinicApp::where('clinic_id', $clinic->id)->first();
            if ($clinicApp) {
                $appData = ['app_name' => $clinic->name];

                foreach (['app_name_en', 'store_description_en', 'store_keywords_en'] as $attribute) {
                    if (array_key_exists($attribute, $data)) {
                        $appData[$attribute] = LocalizationSanitizer::nullableString(
                            is_scalar($data[$attribute]) ? (string) $data[$attribute] : null
                        );
                    }
                }

                if (array_key_exists('store_description', $data)) {
                    $appData['store_description'] = LocalizationSanitizer::nullableString(
                        is_scalar($data['store_description']) ? (string) $data['store_description'] : null
                    );
                }
                if (array_key_exists('store_keywords', $data)) {
                    $appData['store_keywords'] = LocalizationSanitizer::nullableString(
                        is_scalar($data['store_keywords']) ? (string) $data['store_keywords'] : null
                    );
                }

                $clinicApp->update($appData);
            }
        } catch (\Throwable $e) {
            if ($newLogoPath) {
                $uploadService->delete($newLogoPath);
            }

            throw $e;
        }

        if ($oldLogoPath && $oldLogoPath !== $newLogoPath) {
            $uploadService->delete($oldLogoPath);
        }

        Cache::forget("doctor_hub_c{$clinic->id}_branding_data");
        Cache::forget("doctor_hub_c{$clinic->id}_clinic_profile_data");
        Cache::forget("api_clinic_app_config_{$clinic->id}");
        Cache::forget("api_clinic_app_config_{$clinic->id}_0");
        Cache::forget("api_clinic_app_config_{$clinic->id}_1");
        if (! empty($clinic->slug)) {
            Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
        }
        \App\Services\Admin\ClinicFeatureService::forgetClinicCaches($clinic->id, $clinic->slug);

        return [
            'success' => true,
            'message' => __('تم حفظ وتطبيق هوية وألوان العيادة بنجاح.'),
            'data' => [
                'clinic_name' => $clinic->name,
                'app_name_en' => $clinicApp?->app_name_en,
                'store_description_en' => $clinicApp?->store_description_en,
                'store_keywords_en' => $clinicApp?->store_keywords_en,
                'logo_url' => $clinic->logo ? asset('storage/'.ltrim($clinic->logo, '/')) : null,
            ],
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
            $startsAt = $activeSub?->starts_at ?? $clinic->starts_at;
            $endsAt = $activeSub?->ends_at ?? $clinic->ends_at;

            $daysRemaining = null;
            $hasSubscriptionData = $activeSub || $startsAt || $endsAt;
            $statusKey = $hasSubscriptionData ? ($activeSub?->status ?? $clinic->status) : 'unavailable';
            $statusLabel = match ($statusKey) {
                'active' => __('نشط'),
                'trial' => __('تجريبي'),
                'pending' => __('بانتظار التفعيل'),
                'expired' => __('منتهي'),
                'cancelled', 'canceled' => __('ملغي'),
                'unavailable' => __('لا توجد بيانات اشتراك مسجلة'),
                default => __('حالة الاشتراك غير معروفة'),
            };

            if ($endsAt) {
                $endDate = Carbon::parse($endsAt)->endOfDay();
                $now = Carbon::now();
                $daysRemaining = (int) $now->diffInDays($endDate, false);

                if ($daysRemaining < 0) {
                    $statusKey = 'expired';
                    $statusLabel = __('منتهي');
                    $daysRemaining = 0;
                } elseif (in_array($statusKey, ['active', 'trial'], true) && $daysRemaining <= 7) {
                    $statusKey = 'expiring_soon';
                    $statusLabel = __('ينتهي قريباً');
                }
            }

            // features lives in the central database and clinic_features in the tenant
            // one, so a whereHas sub-query can't join them; filter by active ids instead.
            $activeFeatureIds = \Modules\Clinic\Models\Feature::query()->where('is_active', true)->pluck('id');
            $enabledFeatures = $clinic->clinicFeatures()
                ->where('is_enabled', true)
                ->whereIn('feature_id', $activeFeatureIds)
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
                'name_en' => $clinic->name_en,
                'slug' => $clinic->slug,
                'description' => $clinic->description,
                'description_en' => $clinic->description_en,
                'logo' => $clinic->logo,
                'logo_url' => $clinic->logo ? asset('storage/'.$clinic->logo) : null,
                'doctor_avatar_url' => $doctorAvatar,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color ?? '#f0fdfa',
                'doctor_name' => $clinic->doctor_name,
                'doctor_name_en' => $clinic->doctor_name_en,
                'doctor_phone' => $clinic->doctor_phone,
                'doctor_email' => $clinic->doctor_email,
                'specialty_name' => $specName,
                'specialty_slug' => $specSlug,
                'app_type' => $clinic->app_type ?? 'workspace',
                'app_type_label' => ($clinic->app_type === 'white_label') ? __('تطبيق مستقل (White-label)') : __('منظومة مشتركة (Workspace)'),
                'workspace_short_code' => $clinic->workspace_short_code ?? ('CLINIC'.$clinic->id),
                'address' => $mainBranch?->address,
                'address_en' => $mainBranch?->address_en,
                'google_maps_url' => $mainBranch?->google_maps_url,
                'branches' => $clinic->branches->map(fn ($b) => [
                    'id' => $b->id,
                    'name' => $b->name,
                    'name_en' => $b->name_en,
                    'phone' => $b->phone,
                    'address' => $b->address,
                    'address_en' => $b->address_en,
                    'google_maps_url' => $b->google_maps_url,
                ])->values()->all(),
                'status' => $clinic->status,
                'can_edit' => true,
                'subscription' => [
                    'package_name' => $package?->name,
                    'billing_cycle' => match ($activeSub?->billing_cycle) {
                        'yearly' => __('سنوي'),
                        'monthly' => __('شهري'),
                        default => null,
                    },
                    'amount' => $activeSub
                        ? (float) ($activeSub->net_amount !== null ? $activeSub->net_amount : $activeSub->amount)
                        : null,
                    'starts_at' => $startsAt ? Carbon::parse($startsAt)->format('Y-m-d') : null,
                    'ends_at' => $endsAt ? Carbon::parse($endsAt)->format('Y-m-d') : null,
                    'days_remaining' => $daysRemaining,
                    'status' => $statusKey,
                    'status_label' => $statusLabel,
                    'auto_renew' => $activeSub ? (bool) $activeSub->auto_renew : null,
                    'is_read_only' => true,
                ],
                'features' => $enabledFeatures,
            ];
        }

        // Clean fallback when DB has no clinic records
        return [
            'clinic_id' => null,
            'name' => null,
            'name_en' => null,
            'slug' => null,
            'description' => null,
            'description_en' => null,
            'logo' => null,
            'logo_url' => null,
            'primary_color' => '#0d9488',
            'secondary_color' => '#f0fdfa',
            'doctor_name' => null,
            'doctor_name_en' => null,
            'doctor_phone' => null,
            'doctor_email' => null,
            'specialty_name' => null,
            'specialty_slug' => null,
            'app_type' => null,
            'app_type_label' => null,
            'workspace_short_code' => null,
            'address' => null,
            'address_en' => null,
            'google_maps_url' => null,
            'branches' => [],
            'status' => 'unavailable',
            'can_edit' => false,
            'subscription' => [
                'package_name' => null,
                'billing_cycle' => null,
                'amount' => null,
                'starts_at' => null,
                'ends_at' => null,
                'days_remaining' => null,
                'status' => 'unavailable',
                'status_label' => __('لا توجد بيانات اشتراك مسجلة'),
                'auto_renew' => null,
                'is_read_only' => true,
            ],
            'features' => [],
        ];
    }

    public function updateClinicProfileData(Clinic $clinic, array $data, $logoFile = null, $doctorPhotoFile = null): Clinic
    {
        $uploadService = app(FileUploadService::class);
        $oldLogoPath = null;
        $newLogoPath = null;
        $oldAvatarPath = null;
        $newAvatarPath = null;

        try {
            if ($logoFile) {
                $oldLogoPath = $clinic->logo;
                $newLogoPath = $uploadService->upload($logoFile, 'clinics/logos', 'public', 'avatar', 'clinic_photo', (int) $clinic->id);
                $clinic->logo = $newLogoPath;
            }

            $activeDoctor = $this->getActiveDoctor();
            if ($doctorPhotoFile && $activeDoctor) {
                $oldAvatarPath = $activeDoctor->avatar;
                $newAvatarPath = $uploadService->upload($doctorPhotoFile, 'doctors/avatars', 'public', 'avatar', 'clinic_photo', (int) $clinic->id);
                $activeDoctor->avatar = $newAvatarPath;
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

            foreach (['name_en', 'doctor_name_en', 'description_en'] as $englishField) {
                if (array_key_exists($englishField, $data)) {
                    $clinic->{$englishField} = LocalizationSanitizer::nullableString(
                        is_scalar($data[$englishField]) ? (string) $data[$englishField] : null
                    );
                }
            }
            if (isset($data['primary_color']) && $data['primary_color'] !== $clinic->primary_color) {
                $clinic->primary_color = $data['primary_color'];
                $identityChanged = true;
            }
            if (isset($data['secondary_color']) && $data['secondary_color'] !== $clinic->secondary_color) {
                $clinic->secondary_color = $data['secondary_color'];
                $identityChanged = true;
            }

            // Update the main branch name/address when provided (Arabic or English).
            if (
                ! empty($data['address'])
                || ! empty($data['google_maps_url'])
                || array_key_exists('name_en', $data)
                || array_key_exists('address_en', $data)
            ) {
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
                    if (array_key_exists('name_en', $data)) {
                        $branch->name_en = LocalizationSanitizer::nullableString(is_scalar($data['name_en']) ? (string) $data['name_en'] : null);
                    }
                    if (array_key_exists('address_en', $data)) {
                        $branch->address_en = LocalizationSanitizer::nullableString(is_scalar($data['address_en']) ? (string) $data['address_en'] : null);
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
                    __('تم تحديث هوية وبيانات العيادة \':name\' من واجهة الموبايل وتمت المزامنة مع Master Dashboard.', ['name' => $clinic->name]),
                    $clinic
                );
            }

            $clinic->save();
        } catch (\Throwable $e) {
            if ($newLogoPath) {
                $uploadService->delete($newLogoPath);
            }
            if ($newAvatarPath) {
                $uploadService->delete($newAvatarPath);
            }

            throw $e;
        }

        if ($oldLogoPath && $oldLogoPath !== $newLogoPath) {
            $uploadService->delete($oldLogoPath);
        }
        if ($oldAvatarPath && $oldAvatarPath !== $newAvatarPath) {
            $uploadService->delete($oldAvatarPath);
        }

        \App\Services\Admin\ClinicFeatureService::forgetClinicCaches($clinic->id, $clinic->slug);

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

        // Feature flags are stable within a single request; the toggle data
        // matrix consults this method twice per feature key per render.
        return self::$memoizedSystemFeatures[$clinic->id][$featureKey] ??= $this->resolveClinicHasSystemFeature($featureKey, $clinic);
    }

    private function resolveClinicHasSystemFeature(string $featureKey, Clinic $clinic): bool
    {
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

        // Memoized per request (see clinicHasSystemFeature).
        return self::$memoizedActiveFeatures[$clinic->id][$featureKey] ??= $this->resolveClinicFeatureIsActive($featureKey, $clinic, $default);
    }

    private function resolveClinicFeatureIsActive(string $featureKey, Clinic $clinic, bool $default): bool
    {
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
                if ($this->tableExists('clinic_video_settings')) {
                    \Illuminate\Support\Facades\DB::table('clinic_video_settings')
                        ->where('clinic_id', $clinic->id)
                        ->update(['is_enabled' => $isActive ? 1 : 0]);
                }
            } catch (\Throwable $e) {
            }
        }

        if ($featureKey === 'online-payments') {
            try {
                if ($this->tableExists('clinic_payment_gateways')) {
                    \Illuminate\Support\Facades\DB::table('clinic_payment_gateways')
                        ->where('clinic_id', $clinic->id)
                        ->update(['is_active' => $isActive ? 1 : 0]);
                }
            } catch (\Throwable $e) {
            }
        }

        if ($featureKey === 'discount-coupons') {
            try {
                if ($this->tableExists('clinic_coupons')) {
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
                'title' => __('شاشة الطابور اللحظي الذكي'),
                'desc' => __('إظهار ترتيب المريض التقديري وزمن الانتظار المتوقع'),
                'enabled' => $this->getClinicFeatureIsActive('smart-queue', $clinic),
            ];
        }

        if (! empty($bookingFeatures)) {
            $sections[] = [
                'category' => __('خدمات الكشف والحجوزات'),
                'icon' => 'calendar_month',
                'features' => $bookingFeatures,
            ];
        }

        // 2. قسم الاستشارات عن بُعد (Telehealth)
        $telehealthFeatures = [];
        if ($this->clinicHasSystemFeature('video-consultations', $clinic)) {
            $telehealthFeatures[] = [
                'key' => 'video_consultations',
                'title' => __('مكالمات الفيديو الطبية'),
                'desc' => __('استقبال استشارات الفيديو ومناظرة الحالات أونلاين'),
                'enabled' => $this->getClinicFeatureIsActive('video-consultations', $clinic),
            ];
        }

        if ($this->clinicHasSystemFeature('medical-chat', $clinic)) {
            $telehealthFeatures[] = [
                'key' => 'medical_chat',
                'title' => __('المحادثة الطبية السريعة'),
                'desc' => $isPediatric ? __('تواصل أولياء الأمور للشات وإرسال صور التحاليل والأعراض') : __('محادثة فورية مع المريض وإرسال صور الفحوصات والتقارير الطبية'),
                'enabled' => $this->getClinicFeatureIsActive('medical-chat', $clinic),
            ];
        }

        if (! empty($telehealthFeatures)) {
            $sections[] = [
                'category' => __('الاستشارات عن بُعد (Telehealth)'),
                'icon' => 'video_call',
                'features' => $telehealthFeatures,
            ];
        }

        // 3. قسم متجر العيادة والمدفوعات
        $paymentFeatures = [];
        if ($this->clinicHasSystemFeature('online-payments', $clinic)) {
            $paymentFeatures[] = [
                'key' => 'electronic_payments',
                'title' => __('بوابات الدفع الإلكتروني (Paymob)'),
                'desc' => __('قبول الدفع بالفيزا والمحافظ الإلكترونية وفوري'),
                'enabled' => $this->getClinicFeatureIsActive('online-payments', $clinic),
            ];
        }

        if ($this->clinicHasSystemFeature('discount-coupons', $clinic)) {
            $paymentFeatures[] = [
                'key' => 'discount_coupons',
                'title' => __('كوبونات الخصم والعروض الترويجية'),
                'desc' => __('إتاحة تطبيق أكواد الخصم عند تأكيد الحجز'),
                'enabled' => $this->getClinicFeatureIsActive('discount-coupons', $clinic),
            ];
        }

        if (! empty($paymentFeatures)) {
            $sections[] = [
                'category' => __('متجر العيادة والمدفوعات'),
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
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        if (! $clinicId || ! $actor instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canManageAppointments($actor, $clinicId)) {
            return ['branches' => [], 'exceptions' => []];
        }

        $branches = [];
        try {
            if ($this->tableExists('branches')) {
                $branchService = app(\Modules\Clinic\Services\ClinicBranchService::class);
                $branches = $branchService->getBranchesWithSchedules($clinicId, $doctor?->id);
            }
        } catch (\Throwable $e) {
            $branches = [];
        }

        // Fetch real exceptions from database if available
        $exceptions = [];
        try {
            if ($this->tableExists('schedule_exceptions')) {
                $exceptionQuery = \Modules\Appointment\Models\ScheduleException::where(function ($q) use ($clinicId) {
                    $q->where('clinic_id', $clinicId)
                        ->orWhereHas('branch', fn ($b) => $b->where('clinic_id', $clinicId));
                });
                if ($doctor) {
                    $doctor->loadMissing('branches');
                    $branchIds = $doctor->branches->modelKeys();
                    if ($branchIds === [] && $doctor->branch_id) {
                        $branchIds = [(int) $doctor->branch_id];
                    }
                    $exceptionQuery->whereIn('branch_id', $branchIds);
                }
                $excModels = $exceptionQuery
                    ->with('branch')
                    ->orderBy('date', 'asc')
                    ->get();

                foreach ($excModels as $exc) {
                    $exceptions[] = [
                        'id' => $exc->id,
                        'branch_id' => $exc->branch_id,
                        'branch_name' => $exc->branch?->name ?? __('كل الفروع'),
                        'date' => is_string($exc->date) ? $exc->date : $exc->date?->format('Y-m-d'),
                        'is_closed' => (bool) $exc->is_closed,
                        'start_time' => $exc->start_time ? substr((string) $exc->start_time, 0, 5) : null,
                        'end_time' => $exc->end_time ? substr((string) $exc->end_time, 0, 5) : null,
                        'capacity' => $exc->capacity,
                        'reason' => $exc->reason,
                        'reason_en' => $exc->reason_en,
                    ];
                }
            }
        } catch (\Throwable $e) {
            $exceptions = [];
        }

        return [
            'branches' => $branches,
            'exceptions' => $exceptions,
            'online' => $this->onlineHoursData($clinic, $actor, $doctor),
        ];
    }

    /**
     * The doctor's online consultation hours, kept apart from the branches' in-person hours.
     * Null when the clinic has no online consultations or the person may not manage them.
     */
    private function onlineHoursData(?Clinic $clinic, $actor, $doctor): ?array
    {
        try {
            if (! $clinic || ! $clinic->hasVideoConsultationsEnabled() || ! $this->tableExists('video_calls_schedules')) {
                return null;
            }
            if (! $doctor && ! $actor->hasPermission('join_video_calls')) {
                return null;
            }
            $doctorId = $doctor?->id
                ?? \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)->where('staff_type', 'doctor')->where('is_active', true)->value('id');

            $rows = \Modules\VideoCall\Models\VideoCallSchedule::where('clinic_id', $clinic->id)
                ->where('is_active', true)
                ->when($doctorId, fn ($q) => $q->where('clinic_staff_id', $doctorId))
                ->orderBy('start_time')
                ->get();
            $defaultSlot = (int) (\Illuminate\Support\Facades\DB::table('clinic_video_settings')->where('clinic_id', $clinic->id)->value('duration_minutes') ?: 30);

            $days = [];
            foreach (['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
                $shifts = $rows->where('day_of_week', $day)->values()->map(fn ($row) => [
                    'start_time' => substr((string) $row->start_time, 0, 5),
                    'end_time' => substr((string) $row->end_time, 0, 5),
                    'slot_duration' => (int) ($row->slot_duration ?: $defaultSlot),
                    'capacity' => null,
                ])->all();
                $days[] = ['day_key' => $day, 'is_open' => $shifts !== [], 'shifts' => $shifts];
            }

            return ['clinic_staff_id' => $doctorId, 'slot_duration' => $defaultSlot, 'working_days' => $days];
        } catch (\Throwable) {
            return null;
        }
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

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
        } catch (\Throwable $e) {
        }

        $services = \App\Models\Service::where('clinic_id', $clinic->id)
            ->with(['branch:id,name,name_en', 'category:id,name,name_en'])
            ->orderBy('id', 'desc')
            ->get();

        $branchConn = (new \App\Models\Branch)->getConnectionName() ?: config('tenancy.tenant_connection', 'tenant');

        $branches = \App\Models\Branch::on($branchConn)
            ->where('clinic_id', $clinic->id)
            ->where('status', 'active')
            ->get(['id', 'name', 'name_en']);

        $categories = \App\Models\Category::where('clinic_id', $clinic->id)
            ->get(['id', 'name', 'name_en']);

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
        $clinicId = $clinic?->id ?? $staffUser?->clinic_id;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && $clinicId && method_exists($staffUser, 'createToken')) {
            try {
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $categories = collect();

        if ($clinicId && class_exists(\App\Models\Category::class) && $this->tableExists('categories')) {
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
                    'name_en' => $cat->name_en,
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
        $clinicId = $clinic?->id ?? $staffUser?->clinic_id;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && $clinicId && method_exists($staffUser, 'createToken')) {
            try {
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $categories = collect();

        if ($clinicId && class_exists(\App\Models\VideoCategory::class) && $this->tableExists('video_categories')) {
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
                    'name_en' => $cat->name_en,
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
        $clinicId = $clinic?->id ?? $staffUser?->clinic_id;
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token') ?? session('mobile_doctor_api_token');
        if (! $apiToken && $staffUser && $clinicId && method_exists($staffUser, 'createToken')) {
            try {
                $token = $staffUser->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $branches = $clinic ? $clinic->branches()->where('status', 'active')->get() : collect();

        // Load video categories for this clinic
        $categories = collect();
        if ($clinicId && class_exists(\App\Models\VideoCategory::class) && $this->tableExists('video_categories')) {
            $categories = \App\Models\VideoCategory::where(function ($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)->orWhereNull('clinic_id');
            })->orderBy('name')->get();
        }

        // Load clinic videos using ClinicVideoService
        $clinicVideoService = app(\App\Services\Clinic\ClinicVideoService::class);
        $activeVideos = $clinicId ? $clinicVideoService->listVideos((int) $clinicId, null, false) : collect();
        $recentCount = $clinicId ? $clinicVideoService->getRecentUploadsCount((int) $clinicId) : 0;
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
        $clinicId = $clinic?->id ?? 0;

        $branches = collect();
        if ($clinic && class_exists(\App\Models\Branch::class) && $this->tableExists('branches')) {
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
                'clinic' => null,
                'summary' => [
                    ['label' => __('مدفوع'), 'value' => '0', 'unit' => __('ج.م'), 'color' => 'emerald'],
                    ['label' => __('قيد الانتظار'), 'value' => '0', 'unit' => __('ج.م'), 'color' => 'amber'],
                    ['label' => __('مسترد'), 'value' => '0', 'unit' => __('ج.م'), 'color' => 'blue'],
                    ['label' => __('فشل'), 'value' => '0', 'unit' => __('ج.م'), 'color' => 'red'],
                ],
                'payments' => [],
            ];
        }

        $clinicId = (int) $clinic->id;
        $actor = $this->resolvePatientDataActor();
        if (! $actor instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canViewClinicFinance($actor, $clinicId)) {
            return ['clinic' => $clinic, 'summary' => [], 'payments' => [], 'user_can_refund' => false];
        }
        $currencyUnit = ($clinic->currency === 'SAR') ? __('ر.س') : __('ج.م');
        $formatNumber = static fn (float $num): string => number_format($num, $num == (int) $num ? 0 : 2);

        // Base query strictly scoped to this clinic
        $baseQuery = \App\Models\Payment::withoutGlobalScopes()
            ->where(function (\Illuminate\Database\Eloquent\Builder $q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)
                    ->orWhereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $aq) => $aq->where('clinic_id', $clinicId))
                    ->orWhereHas('patient', fn (\Illuminate\Database\Eloquent\Builder $pq) => $pq->where('clinic_id', $clinicId));
            });
        if ($actor->staff_type === 'doctor' || $actor->branch_id || $actor->branches()->exists()) {
            $baseQuery->whereHas('appointment', fn ($appointments) => $this->scopeAppointmentsForActor($appointments, $actor, $clinicId));
        }

        // Summary calculations
        $summaryQuery = clone $baseQuery;
        if (! empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            $summaryQuery->whereHas('appointment', fn (\Illuminate\Database\Eloquent\Builder $q) => $q->where('branch_id', $branchId));
        }
        if (! empty($filters['date'])) {
            $summaryQuery->whereBetween('created_at', [\Carbon\Carbon::parse($filters['date'])->startOfDay(), \Carbon\Carbon::parse($filters['date'])->copy()->endOfDay()]);
        }
        if (! empty($filters['start_date'])) {
            $summaryQuery->where('created_at', '>=', \Carbon\Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $summaryQuery->where('created_at', '<=', \Carbon\Carbon::parse($filters['end_date'])->copy()->endOfDay());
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
            ['label' => __('مدفوع'), 'value' => $formatNumber($paidAmount), 'unit' => $currencyUnit, 'color' => 'emerald'],
            ['label' => __('قيد الانتظار'), 'value' => $formatNumber($pendingAmount), 'unit' => $currencyUnit, 'color' => 'amber'],
            ['label' => __('مسترد'), 'value' => $formatNumber($refundedAmount), 'unit' => $currencyUnit, 'color' => 'blue'],
            ['label' => __('فشل'), 'value' => $formatNumber($failedAmount), 'unit' => $currencyUnit, 'color' => 'red'],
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
            $listQuery->whereBetween('created_at', [\Carbon\Carbon::parse($filters['date'])->startOfDay(), \Carbon\Carbon::parse($filters['date'])->copy()->endOfDay()]);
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

        $staff = $actor;
        $userCanRefund = false;
        if ($staff instanceof \Modules\Clinic\Models\ClinicStaff) {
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
        if (! empty($appointmentIds) && $this->tableExists('patient_disputes')) {
            $openDisputes = \App\Models\PatientDispute::whereIn('appointment_id', $appointmentIds)
                ->where('status', '!=', 'resolved')
                ->get()
                ->keyBy('appointment_id');
        }

        $payments = $paymentRecords
            ->map(function (\App\Models\Payment $p) use ($clinic, $currencyUnit, $formatNumber, $openDisputes, $userCanRefund) {
                $statusMap = $this->mapPaymentStatus((string) $p->status);
                $curr = ($p->currency === 'SAR') ? __('ر.س') : $currencyUnit;
                $dateObj = $p->paid_at ?? $p->created_at;

                $patientName = $p->patient?->name
                    ?? $p->appointment?->patient?->name
                    ?? __('مريض غير مسجل');

                $serviceTitle = $p->appointment?->service?->title
                    ?? __('كشف واستشارة طبية');

                $branchName = $p->appointment?->branch?->name
                    ?? $clinic->name
                    ?? __('الفرع الرئيسي');

                $ref = $p->transaction_id
                    ?? sprintf('PAY-%s-%04d', $p->created_at ? $p->created_at->format('Y') : date('Y'), $p->id);

                $rawAmount = (float) $p->amount;
                $refundedAmount = (float) ($p->refunded_amount ?? 0);
                $isPaidOrPartiallyRefunded = in_array((string) $p->status, ['paid', 'completed', 'success', 'partially_refunded'], true);
                $canRefund = $userCanRefund && $isPaidOrPartiallyRefunded && ($rawAmount > $refundedAmount);
                $refundableAmount = max(0, round($rawAmount - $refundedAmount, 2));

                $dispute = $p->appointment_id ? ($openDisputes[$p->appointment_id] ?? null) : null;

                return [
                    'id' => $p->id,
                    'ref' => $ref,
                    'patient' => $patientName,
                    'service' => $serviceTitle,
                    'amount' => $formatNumber((float) $p->amount).' '.$curr,
                    'status' => $statusMap['key'],
                    'status_ar' => $statusMap['label'],
                    'date' => $this->formatPaymentDate($dateObj),
                    'branch' => $branchName,
                    'raw_amount' => $rawAmount,
                    'can_refund' => $canRefund,
                    'refundable_amount' => $refundableAmount,
                    'refundable_amount_formatted' => $formatNumber($refundableAmount).' '.$curr,
                    'refunded_amount' => $refundedAmount > 0 ? ($formatNumber($refundedAmount).' '.$curr) : null,
                    'raw_refunded_amount' => $refundedAmount,
                    'refund_reason' => $p->refund_reason,
                    'refunded_at' => $p->refunded_at ? $this->formatPaymentDate($p->refunded_at) : null,
                    'has_dispute' => $dispute !== null,
                    'dispute_subject' => $dispute?->subject,
                    'appointment_id' => $p->appointment_id,
                    'patient_id' => $p->patient_id,
                    'payment_method' => $p->payment_method ?? 'cash',
                    'gateway_name' => $p->gateway_name ?? 'paymob',
                    'created_at' => $p->created_at?->toIso8601String(),
                    'paid_at' => $p->paid_at?->toIso8601String(),
                ];
            })
            ->all();

        return [
            'clinic' => $clinic,
            'summary' => $summary,
            'payments' => $payments,
            'user_can_refund' => $userCanRefund,
        ];
    }

    /**
     * Execute an executive refund for an appointment payment via Paymob or payment gateway in Section 6.
     *
     * @return array{success: bool, status_code: int, message: string, data?: array}
     */
    public function refundPayment(int $paymentId, string $reason, ?float $amount = null, ?\Modules\Clinic\Models\ClinicStaff $staff = null): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => __('تعذر تحديد العيادة النشطة.')];
        }

        $authenticatedStaff = auth('staff')->user() ?? (request()->user() instanceof \Modules\Clinic\Models\ClinicStaff ? request()->user() : null);
        $staff = $authenticatedStaff ?? $staff;
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canViewClinicFinance($staff, (int) $clinic->id)) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح.')];
        }
        if ((int) $staff->clinic_id !== (int) $clinic->id) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بالوصول إلى معاملات هذه العيادة.')];
        }

        $result = app(\Modules\Payment\Services\PaymobRefundService::class)->executeRefund(
            paymentId: $paymentId,
            clinicId: (int) $clinic->id,
            amount: $amount,
            reason: $reason,
            contextType: 'doctor_admin_refund',
            initiatedBy: $staff,
            collectedBy: (string) $staff->id,
            requireAppointment: true,
            paymentQueryScope: function (\Illuminate\Database\Eloquent\Builder $query) use ($staff, $clinic): void {
                $query->when(
                    $staff->staff_type === 'doctor' || $staff->branch_id || $staff->branches()->exists(),
                    fn ($q) => $q->whereHas('appointment', fn ($appointments) => $this->scopeAppointmentsForActor($appointments, $staff, (int) $clinic->id))
                );
            }
        );

        if (! ($result['success'] ?? false)) {
            $statusCode = (int) ($result['status_code'] ?? 422);
            if ($statusCode === 404) {
                return ['success' => false, 'status_code' => 404, 'message' => __('معاملة الدفع غير موجودة أو لا تخص هذه العيادة.')];
            }

            return [
                'success' => false,
                'status_code' => $statusCode,
                'outcome_unknown' => $result['outcome_unknown'] ?? false,
                'message' => $result['message'] ?? __('تعذر تنفيذ الاسترداد عبر Paymob.'),
            ];
        }

        /** @var \Modules\Payment\Models\Payment $payment */
        $payment = $result['payment'];
        $refundAmount = (float) ($result['refund_amount'] ?? 0);
        $newRefundedTotal = (float) ($result['refunded_amount'] ?? 0);
        $isFullyRefunded = (bool) ($result['is_fully_refunded'] ?? false);

        $this->logAction('payment.refunded', "Refunded payment #{$payment->id} ({$refundAmount} EGP) with reason: {$reason}", $payment);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم استرداد المبلغ (:refund_amount ج.م) بنجاح لحساب المريض على Paymob وتسوية المعاملة.', ['refund_amount' => $refundAmount]),
            'data' => [
                'payment_id' => $payment->id,
                'status' => $payment->status,
                'refunded_amount' => $newRefundedTotal,
                'is_full' => $isFullyRefunded,
                'provider_refund_id' => $result['provider_refund_id'] ?? null,
            ],
        ];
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
        $clinicId = (int) ($clinic?->id ?? 0);
        $actor = $this->resolvePatientDataActor();
        $currencyUnit = ($clinic?->currency === 'SAR') ? __('ر.س') : __('ج.م');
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
                $periodLabel = $startDate->locale(app()->getLocale())->translatedFormat('d M Y').' — '.$endDate->locale(app()->getLocale())->translatedFormat('d M Y');
                $period = 'custom';
            } catch (\Throwable $e) {
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $periodLabel = $startDate->locale(app()->getLocale())->translatedFormat('F Y');
            }
        } else {
            switch ($period) {
                case 'today':
                    $startDate = Carbon::today()->startOfDay();
                    $endDate = Carbon::today()->endOfDay();
                    $periodLabel = __('اليوم (').$startDate->locale(app()->getLocale())->translatedFormat('d F Y').')';
                    break;
                case 'this_week':
                    $startDate = Carbon::now()->startOfWeek();
                    $endDate = Carbon::now()->endOfWeek();
                    $periodLabel = __('الأسبوع الحالي (').$startDate->locale(app()->getLocale())->translatedFormat('d M').' — '.$endDate->locale(app()->getLocale())->translatedFormat('d M Y').')';
                    break;
                case 'last_month':
                    $startDate = Carbon::now()->subMonth()->startOfMonth();
                    $endDate = Carbon::now()->subMonth()->endOfMonth();
                    $periodLabel = $startDate->locale(app()->getLocale())->translatedFormat('F Y');
                    break;
                case 'this_year':
                    $startDate = Carbon::now()->startOfYear();
                    $endDate = Carbon::now()->endOfYear();
                    $periodLabel = __('عام ').$startDate->format('Y');
                    break;
                case 'all':
                    $startDate = null;
                    $endDate = null;
                    $periodLabel = __('كل الفترات');
                    break;
                case 'this_month':
                default:
                    $startDate = Carbon::now()->startOfMonth();
                    $endDate = Carbon::now()->endOfMonth();
                    $periodLabel = $startDate->locale(app()->getLocale())->translatedFormat('F Y');
                    $period = 'this_month';
                    break;
            }
        }

        if (empty($periodLabel) || $periodLabel === Carbon::now()->format('F Y')) {
            $arabicMonths = [
                1 => __('يناير'), 2 => __('فبراير'), 3 => __('مارس'), 4 => __('أبريل'),
                5 => __('مايو'), 6 => __('يونيو'), 7 => __('يوليو'), 8 => __('أغسطس'),
                9 => __('سبتمبر'), 10 => __('أكتوبر'), 11 => __('نوفمبر'), 12 => __('ديسمبر'),
            ];
            $periodLabel = ($arabicMonths[(int) Carbon::now()->format('n')] ?? '').' '.Carbon::now()->format('Y');
        }

        // 2. Resolve Active Branches of Clinic
        $clinicBranches = collect();
        try {
            if ($clinicId > 0 && $actor instanceof \Modules\Clinic\Models\ClinicStaff && $this->canViewClinicFinance($actor, $clinicId) && $this->tableExists('branches')) {
                $branchQuery = \App\Models\Branch::where('clinic_id', $clinicId)
                    ->where('status', 'active');
                if ($actor->staff_type === 'doctor' || $actor->branch_id || $actor->branches()->exists()) {
                    $actor->loadMissing('branches');
                    $branchIds = $actor->branches->modelKeys();
                    if ($branchIds === [] && $actor->branch_id) {
                        $branchIds = [(int) $actor->branch_id];
                    }
                    $branchQuery->whereIn('id', $branchIds);
                }
                $clinicBranches = $branchQuery->get(['id', 'name']);
            }
        } catch (\Throwable $e) {
        }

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
        if (! $clinicId || ! $actor instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canViewClinicFinance($actor, $clinicId)) {
            $baseQuery->whereRaw('1 = 0');
        } elseif ($actor->staff_type === 'doctor' || $actor->branch_id || $actor->branches()->exists()) {
            $baseQuery->whereHas('appointment', fn ($appointments) => $this->scopeAppointmentsForActor($appointments, $actor, $clinicId));
        }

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

        // 4+5. Group by Service and by Branch from ONE hydrated result set.
        // The previous code loaded the full paid set twice (two identical
        // queries with different eager loads); one pass with both relations
        // and only the needed columns halves the load and the memory.
        $byServiceRaw = [];
        $byBranchRaw = [];
        try {
            $paidPayments = (clone $baseQuery)
                ->whereIn('payments.status', ['paid', 'completed', 'success'])
                ->with(['appointment:id,branch_id,service_id', 'appointment.service:id,title'])
                ->get(['payments.id', 'payments.appointment_id', 'payments.amount']);

            $serviceGroups = $paidPayments->groupBy(function ($p) {
                return $p->appointment?->service?->title ?? __('كشف واستشارة طبية عامة');
            });

            foreach ($serviceGroups as $serviceTitle => $items) {
                $rev = (float) $items->sum('amount');
                $byServiceRaw[] = [
                    'service' => (string) $serviceTitle,
                    'count' => (int) $items->count(),
                    'revenue' => $formatNumber($rev).' '.$currencyUnit,
                    'raw_revenue' => $rev,
                ];
            }

            usort($byServiceRaw, fn ($a, $b) => $b['raw_revenue'] <=> $a['raw_revenue']);

            if ($clinicBranches->isNotEmpty()) {
                foreach ($clinicBranches as $br) {
                    if ($selectedBranchId && (int) $br->id !== (int) $selectedBranchId) {
                        continue;
                    }

                    $branchItems = $paidPayments->filter(function ($p) use ($br) {
                        return (int) ($p->appointment?->branch_id ?? 0) === (int) $br->id;
                    });

                    $branchRev = (float) $branchItems->sum('amount');
                    $pct = $paidAmount > 0 ? (int) round(($branchRev / $paidAmount) * 100) : 0;

                    $byBranchRaw[] = [
                        'branch_id' => $br->id,
                        'branch' => $br->name,
                        'revenue' => $formatNumber($branchRev).' '.$currencyUnit,
                        'pct' => $pct,
                        'count' => (int) $branchItems->count(),
                    ];
                }
            } elseif ($totalRevenue > 0) {
                $byBranchRaw[] = [
                    'branch_id' => null,
                    'branch' => $clinic?->name ?? __('الفرع الرئيسي للعيادة'),
                    'revenue' => $formatNumber($paidAmount).' '.$currencyUnit,
                    'pct' => 100,
                    'count' => $totalAppointments,
                ];
            }
        } catch (\Throwable $e) {
        }

        $branchesList = array_merge(['الكل'], $clinicBranches->pluck('name')->all());
        $branchesOptions = $clinicBranches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values()->all();

        return [
            'period' => $periodLabel,
            'selected_period' => $period,
            'branches' => $branchesList,
            'branches_list' => $branchesOptions,
            'selected_branch_id' => $selectedBranchId,
            'totals' => [
                'revenue' => $formatNumber($totalRevenue).' '.$currencyUnit,
                'paid' => $formatNumber($paidAmount).' '.$currencyUnit,
                'pending' => $formatNumber($pendingAmount).' '.$currencyUnit,
                'refunded' => $formatNumber($refundedAmount).' '.$currencyUnit,
                'failed' => $formatNumber($failedAmount).' '.$currencyUnit,
                'appointments' => $totalAppointments,
                'raw_revenue' => $totalRevenue,
                'raw_paid' => $paidAmount,
                'raw_pending' => $pendingAmount,
                'raw_refunded' => $refundedAmount,
                'raw_failed' => $failedAmount,
            ],
            'by_service' => $byServiceRaw,
            'by_branch' => $byBranchRaw,
        ];
    }

    protected function mapPaymentStatus(string $status): array
    {
        return match (strtolower(trim($status))) {
            'paid', 'completed', 'success' => [
                'key' => 'paid',
                'label' => __('مدفوع'),
            ],
            'pending', 'processing' => [
                'key' => 'pending',
                'label' => __('قيد الانتظار'),
            ],
            'refunded' => [
                'key' => 'refunded',
                'label' => __('مسترد'),
            ],
            'partially_refunded' => [
                'key' => 'refunded',
                'label' => __('مسترد جزئياً'),
            ],
            'partial_paid' => [
                'key' => 'pending',
                'label' => __('مدفوع جزئياً'),
            ],
            'failed', 'declined', 'cancelled' => [
                'key' => 'failed',
                'label' => __('فشل الدفع'),
            ],
            default => [
                'key' => $status,
                'label' => $status,
            ],
        };
    }

    protected function formatPaymentDate(?\Carbon\Carbon $date): string
    {
        if (! $date) {
            return '—';
        }

        $timeStr = $date->format('h:i').' '.($date->format('A') === 'AM' ? __('ص') : __('م'));

        if ($date->isToday()) {
            return __('اليوم ').$timeStr;
        }

        if ($date->isYesterday()) {
            return __('أمس ').$timeStr;
        }

        return $date->format('Y-m-d').' '.$timeStr;
    }

    public function getBroadcastData(): array
    {
        $staff = $this->authorizedClinicStaff('manage_notifications');
        $clinic = $staff?->clinic;
        $clinicId = (int) ($clinic?->id ?? 0);
        $patientsCount = 0;
        $nursesCount = 0;
        $secretariesCount = 0;
        $recentBroadcasts = [];

        if ($staff && $clinicId > 0) {
            try {
                if ($this->tableExists('patients')) {
                    $patientsCount = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->count();
                }
                if ($this->tableExists('clinic_staff')) {
                    $nursesCount = \Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinicId)
                        ->where('staff_type', 'nurse')->where('is_active', true)->count();
                    $secretariesCount = \Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinicId)
                        ->where('staff_type', 'secretary')->where('is_active', true)->count();
                }
                if ($this->tableExists('mobile_patient_notifications')) {
                    $recentBroadcasts = \Modules\Notification\Models\MobilePatientNotification::withoutGlobalScopes()
                        ->where('clinic_id', $clinicId)
                        ->where('type', 'clinic_broadcast')
                        ->selectRaw('title, message as description, DATE(created_at) as sent_date, COUNT(*) as saved_recipient_count, MAX(created_at) as sent_at')
                        ->groupBy('title', 'message', \Illuminate\Support\Facades\DB::raw('DATE(created_at)'))
                        ->orderByDesc('sent_at')
                        ->limit(10)
                        ->get()
                        ->map(fn ($row) => [
                            'title' => $row->title,
                            'description' => $row->description,
                            'sent_to' => __('مستلمو إشعارات التطبيق'),
                            'date' => Carbon::parse($row->sent_at)->translatedFormat('d F Y H:i'),
                            'dispatched_count' => (int) $row->saved_recipient_count,
                            'failed_count' => 0,
                            'target_count' => (int) $row->saved_recipient_count,
                            'delivery_label' => __('محفوظ داخل التطبيق'),
                        ])
                        ->values()
                        ->all();
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return [
            'clinic_id' => $clinic?->id,
            'clinic_name' => $clinic?->name,
            'is_pediatric' => $clinic ? $this->isPediatricClinic() : false,
            'patients_count' => $patientsCount,
            'nurses_count' => $nursesCount,
            'secretaries_count' => $secretariesCount,
            'audience_count' => number_format($patientsCount).__(' مريض'),
            'recent_broadcasts' => $recentBroadcasts,
        ];
    }

    public function sendBroadcast(string $title, string $message, string $sentTo = 'patients'): array
    {
        $staff = $this->authorizedClinicStaff('manage_notifications');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإرسال إشعارات العيادة.'), 'error_code' => 403];
        }
        $title = trim($title);
        $message = trim($message);
        $validAudiences = [
            'all', 'patients', 'infants', 'under5', 'children_under_5', 'تحت سن 5', 'الرضع',
            'nurse', 'nurses', 'تمريض', 'طاقم التمريض',
            'secretary', 'secretaries', 'سكرتاريا', 'السكرتارية', 'طاقم السكرتاريا',
        ];
        if ($title === '' || mb_strlen($title) > 255 || $message === '' || mb_strlen($message) > 1000) {
            return ['success' => false, 'message' => __('عنوان الإشعار ومحتواه مطلوبان وبطول صالح.'), 'error_code' => 422];
        }
        if (! in_array($sentTo, $validAudiences, true)) {
            return ['success' => false, 'message' => __('الفئة المستهدفة غير صالحة.'), 'error_code' => 422];
        }
        $clinicId = (int) $staff->clinic_id;
        $audience = match ($sentTo) {
            'all', 'patients' => 'patients',
            'infants', 'under5', 'children_under_5', 'تحت سن 5', 'الرضع' => 'infants',
            'nurse', 'nurses', 'تمريض', 'طاقم التمريض' => 'nurse',
            'secretary', 'secretaries', 'سكرتاريا', 'السكرتارية', 'طاقم السكرتاريا' => 'secretary',
            default => 'patients',
        };
        $audienceLabel = match ($audience) {
            'infants' => __('الأطفال تحت سن 5'),
            'nurse' => __('طاقم التمريض'),
            'secretary' => __('طاقم السكرتاريا'),
            default => __('جميع المرضى'),
        };
        $targets = collect();
        if (in_array($audience, ['patients', 'infants'], true) && $this->tableExists('patients')) {
            $targets = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->get();
            if ($audience === 'infants') {
                $targets = $targets->filter(function ($patient) {
                    $age = $patient->age;
                    if ($age === null && $patient->birth_date) {
                        $age = Carbon::parse($patient->birth_date)->age;
                    }

                    return $age !== null && (int) $age < 5;
                })->values();
            }
        } elseif (in_array($audience, ['nurse', 'secretary'], true) && $this->tableExists('clinic_staff')) {
            $targets = \Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('staff_type', $audience)
                ->where('is_active', true)
                ->get();
        }

        $total = $targets->count();
        $persisted = 0;
        $dispatchCount = 0;
        $failedCount = 0;
        if (in_array($audience, ['patients', 'infants'], true)) {
            if ($total > 0 && ! $this->tableExists('mobile_patient_notifications')) {
                return ['success' => false, 'message' => __('لا يمكن حفظ إشعارات المرضى حالياً.'), 'error_code' => 503];
            }

            // Batch insert in chunks instead of one query per recipient: a
            // 20k-patient broadcast previously issued 20k individual INSERTs
            // inside a single HTTP request.
            $now = now();
            $notificationRows = $targets->map(fn ($patient): array => [
                'clinic_id' => $clinicId,
                'patient_id' => $patient->id,
                'type' => 'clinic_broadcast',
                'title' => trim($title),
                'message' => trim($message),
                'action_url' => '/mobile/home',
                'action_label' => 'العيادة',
                'action_label_en' => 'Clinic',
                'icon' => 'campaign',
                'color' => 'primary',
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            foreach (array_chunk($notificationRows, 500) as $chunk) {
                try {
                    \Modules\Notification\Models\MobilePatientNotification::withoutGlobalScopes()->insert($chunk);
                    $persisted += count($chunk);
                } catch (\Throwable $exception) {
                    report($exception);
                    $failedCount += count($chunk);
                }
            }
        }

        $pushService = null;
        if (class_exists(\Modules\Notification\Services\PushNotificationService::class)) {
            $pushService = app(\Modules\Notification\Services\PushNotificationService::class);
        } elseif (class_exists(\App\Services\PushNotificationService::class)) {
            $pushService = app(\App\Services\PushNotificationService::class);
        }
        if ($pushService && $total > 0) {
            try {
                $targetIds = $targets->pluck('id')->all();
                $tokens = $audience === 'patients'
                    || $audience === 'infants'
                    ? $pushService->getPatientTokens($targetIds)
                    : $pushService->getStaffTokens($targetIds);
                $tokens = array_values(array_unique(array_filter((array) $tokens)));
                if ($tokens !== []) {
                    // The external FCM fan-out runs in the queue: a 20k-token
                    // broadcast must never hold the doctor's request open.
                    \App\Jobs\SendClinicBroadcastPushJob::dispatch(
                        $tokens,
                        $title,
                        $message,
                        [
                            'type' => 'clinic_broadcast',
                            'clinic_id' => (string) $clinicId,
                            'target_audience' => $audience,
                        ]
                    )->afterCommit();
                    $dispatchCount = count($tokens);
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $sentCount = in_array($audience, ['patients', 'infants'], true) ? $persisted : $dispatchCount;
        if ($audience === 'nurse' || $audience === 'secretary') {
            $failedCount = max($failedCount, $total - $sentCount);
        }
        $this->logAction('clinic.broadcast_sent', "إرسال إشعار إلى {$sentCount} من أصل {$total} مستهدفين.");

        return [
            'success' => $failedCount === 0,
            'message' => in_array($audience, ['patients', 'infants'], true)
                ? __('تم حفظ الإشعار داخل التطبيق لـ :sent_count من أصل :total مستهدفين.', ['sent_count' => $sentCount, 'total' => $total])
                : __('تم إرسال الإشعار إلى :sent_count من أصل :total مستهدفين.', ['sent_count' => $sentCount, 'total' => $total]),
            'sent' => $sentCount,
            'failed' => $failedCount,
            'total' => $total,
            'targeted_count' => $total,
            'persisted_count' => $persisted,
            'delivery_label' => in_array($audience, ['patients', 'infants'], true) ? __('محفوظ داخل التطبيق') : __('تم التوجيه'),
            'dispatched_count' => $dispatchCount,
            'failed_count' => $failedCount,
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
            if ($clinic && $this->tableExists('clinic_coupons')) {
                $dbCoupons = \App\Models\ClinicCoupon::where('clinic_id', $clinic->id)->latest()->get();
                foreach ($dbCoupons as $c) {
                    $couponsList[] = [
                        'code' => $c->code,
                        'discount' => $c->discount_type === 'percentage'
                            ? __('خصم :discount_value%', ['discount_value' => $c->discount_value])
                            : __('خصم :discount_value ج.م', ['discount_value' => $c->discount_value]),
                        'used' => __(':used_count مرة', ['used_count' => $c->used_count]),
                        'status' => $c->is_active ? __('نشط') : __('معطل'),
                        'expires' => $c->expires_at ? $c->expires_at->translatedFormat('d F Y') : __('مستمر'),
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

    public function updateOrderStatus(string $orderId, string $status): array
    {
        $staff = $this->authorizedClinicStaff('manage_store');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة طلبات المتجر.'), 'error_code' => 403];
        }
        $transitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['preparing', 'cancelled'],
            'preparing' => ['shipping', 'cancelled'],
            'shipping' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
        ];
        if (! in_array($status, ['confirmed', 'preparing', 'shipping', 'delivered', 'cancelled'], true)) {
            return ['success' => false, 'message' => __('حالة الطلب المحددة غير صالحة.'), 'error_code' => 422];
        }
        if (! $this->tableExists('clinic_store_orders')) {
            return ['success' => false, 'message' => __('طلب المتجر غير موجود.'), 'error_code' => 404];
        }

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($staff, $orderId, $status, $transitions) {
            $order = \Modules\Clinic\Models\StoreOrder::withoutGlobalScopes()
                ->with('items')
                ->where('clinic_id', $staff->clinic_id)
                ->where(fn ($query) => $query->where('order_number', $orderId)
                    ->orWhere('id', ctype_digit($orderId) ? (int) $orderId : 0))
                ->lockForUpdate()
                ->first();
            if (! $order) {
                return [null, 'missing'];
            }
            if (! in_array($status, $transitions[$order->status] ?? [], true)) {
                return [null, 'invalid_transition'];
            }
            if ($status === 'cancelled') {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        \Modules\Clinic\Models\StoreProduct::withoutGlobalScopes()
                            ->where('clinic_id', $staff->clinic_id)
                            ->whereKey($item->product_id)
                            ->increment('stock', $item->quantity);
                    }
                }
            }
            $order->update(['status' => $status]);

            return [$order->fresh('items'), null];
        });

        [$order, $error] = $result;
        if ($error === 'missing') {
            return ['success' => false, 'message' => __('طلب المتجر رقم :order_id غير موجود أو لا يتبع لهذه العيادة.', ['order_id' => $orderId]), 'error_code' => 404];
        }
        if ($error === 'invalid_transition') {
            return ['success' => false, 'message' => __('لا يمكن نقل الطلب من حالته الحالية إلى الحالة المطلوبة.'), 'error_code' => 422];
        }

        $this->logAction('store_order_updated', "تحديث حالة الطلب {$orderId} إلى '{$status}'.");
        try {
            $pushService = class_exists(\Modules\Notification\Services\PushNotificationService::class)
                ? app(\Modules\Notification\Services\PushNotificationService::class)
                : null;
            if ($pushService && method_exists($pushService, 'notifyStoreOrderStatusChanged')) {
                $pushService->notifyStoreOrderStatusChanged($order, $status);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return ['success' => true, 'message' => __('تم تحديث حالة الطلب :order_id.', ['order_id' => $orderId]), 'order' => $order->toArray()];
    }

    public function storeCoupon(array $input): array
    {
        $staff = $this->authorizedClinicStaff('manage_coupons');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة كوبونات العيادة.'), 'error_code' => 403];
        }
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        $rawType = strtolower((string) ($input['discount_type'] ?? $input['type'] ?? ''));
        $type = in_array($rawType, ['percent', 'percentage'], true) ? 'percentage' : ($rawType === 'fixed' ? 'fixed' : null);
        $rawValue = $input['discount_value'] ?? $input['value'] ?? null;
        if ($rawValue === null && isset($input['discount'])
            && preg_match('/([0-9]+(?:[.,][0-9]+)?)/u', (string) $input['discount'], $matches)) {
            $rawValue = str_replace(',', '.', $matches[1]);
            if ($rawType === '') {
                $type = str_contains((string) $input['discount'], '%') ? 'percentage' : 'fixed';
            }
        }
        $value = is_numeric($rawValue) ? (float) $rawValue : 0.0;
        $startDate = $input['start_date'] ?? null;
        $expiresAt = $input['expires_at'] ?? $input['expires'] ?? null;
        $maxUses = $input['max_uses'] ?? null;
        if (! preg_match('/^[A-Z0-9_-]{3,32}$/', $code)
            || ! $type
            || $value <= 0
            || ($type === 'percentage' && $value > 100)
            || ($maxUses !== null && $maxUses !== '' && (! ctype_digit((string) $maxUses) || (int) $maxUses < 1))) {
            return ['success' => false, 'message' => __('أدخل كوداً ونوع خصم وقيمة صحيحة.'), 'error_code' => 422];
        }
        if (array_key_exists('is_active', $input)
            && ! in_array($input['is_active'], [true, false, 0, 1, '0', '1'], true)) {
            return ['success' => false, 'message' => __('حالة الكوبون غير صالحة.'), 'error_code' => 422];
        }
        try {
            $startDate = $startDate ? Carbon::parse($startDate)->toDateString() : null;
            $expiresAt = $expiresAt ? Carbon::parse($expiresAt)->toDateString() : null;
        } catch (\Throwable) {
            return ['success' => false, 'message' => __('تاريخ الكوبون غير صالح.'), 'error_code' => 422];
        }
        if ($startDate && $expiresAt && $expiresAt < $startDate) {
            return ['success' => false, 'message' => __('تاريخ الانتهاء يجب ألا يسبق تاريخ البداية.'), 'error_code' => 422];
        }
        if (! $this->tableExists('clinic_coupons')) {
            return ['success' => false, 'message' => __('خدمة كوبونات العيادة غير متاحة حالياً.'), 'error_code' => 503];
        }
        $coupon = \App\Models\ClinicCoupon::withoutGlobalScopes()
            ->where('clinic_id', $staff->clinic_id)
            ->where('code', $code)
            ->first();
        $attributes = [
            'discount_type' => $type,
            'discount_value' => $value,
            'start_date' => $startDate,
            'expires_at' => $expiresAt,
            'is_active' => array_key_exists('is_active', $input) ? filter_var($input['is_active'], FILTER_VALIDATE_BOOLEAN) : true,
            'max_uses' => $maxUses !== null && $maxUses !== '' ? (int) $maxUses : null,
        ];
        if ($coupon) {
            $coupon->update($attributes);
        } else {
            $coupon = \App\Models\ClinicCoupon::create($attributes + [
                'clinic_id' => $staff->clinic_id,
                'code' => $code,
                'used_count' => 0,
            ]);
        }
        $this->logAction('clinic.coupon_saved', "حفظ كوبون {$coupon->code} للعيادة.");

        return [
            'success' => true,
            'message' => __('تم حفظ كوبون العيادة بنجاح.'),
            'coupon' => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'discount_type' => $coupon->discount_type,
                'discount_value' => (float) $coupon->discount_value,
                'start_date' => $coupon->start_date?->toDateString(),
                'expires_at' => $coupon->expires_at?->toDateString(),
                'is_active' => (bool) $coupon->is_active,
                'max_uses' => $coupon->max_uses,
                'used_count' => (int) $coupon->used_count,
            ],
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
        if (! $clinic || ! $this->tableExists('clinic_store_products')) {
            return ['products_count' => 0, 'products' => []];
        }

        $products = \Modules\Clinic\Models\StoreProduct::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)->orderByDesc('id')->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'name_en' => $product->name_en,
                'category' => $product->category,
                'category_en' => $product->category_en,
                'description' => $product->description,
                'description_en' => $product->description_en,
                'price' => number_format((float) $product->price, 2, '.', '').__(' ج.م'),
                'stock' => (int) $product->stock,
                'image' => $product->image,
                'features' => $product->features ?? [],
                'features_en' => $product->features_en ?? [],
                'is_visible' => (bool) $product->is_visible,
            ])->values()->all();

        return ['products_count' => count($products), 'products' => $products];
    }

    public function storeProduct(array $input): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic || ! $this->tableExists('clinic_store_products')) {
            return ['success' => false, 'message' => __('قاعدة بيانات متجر العيادة غير جاهزة.'), 'error_code' => 503];
        }
        $cleanPrice = str_replace([',', ' ', __('ج.م'), 'EGP'], '', (string) $input['price']);
        $product = \Modules\Clinic\Models\StoreProduct::create([
            'clinic_id' => $clinic->id,
            'name' => $input['name'],
            'name_en' => \App\Support\LocalizationSanitizer::nullableString($input['name_en'] ?? null),
            'category' => $input['category'] ?? __('مستلزمات عامة'),
            'category_en' => \App\Support\LocalizationSanitizer::nullableString($input['category_en'] ?? null),
            'description' => $input['description'] ?? null,
            'description_en' => \App\Support\LocalizationSanitizer::nullableString($input['description_en'] ?? null),
            'price' => (float) $cleanPrice,
            'stock' => (int) ($input['stock'] ?? 10),
            'features_en' => $this->normalizeLocalizedList($input['features_en'] ?? null),
            'is_visible' => true,
        ]);
        $price = number_format((float) $product->price, 2).__(' ج.م');
        $newProduct = ['id' => $product->id, 'name' => $product->name, 'category' => $product->category, 'price' => $price, 'stock' => $product->stock, 'is_visible' => true];

        $this->logAction(
            'store_product_created',
            "إضافة منتج جديد لمتجر العيادة: '{$input['name']}' بسعر: '{$price}'."
        );

        return [
            'success' => true,
            'message' => __('تمت إضافة المنتج (:name) بنجاح إلى متجر العيادة 🛍️', ['name' => $input['name']]),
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
                'message' => __('المنتج غير موجود أو تم حذفه.'),
                'error_code' => 404,
            ];
        }

        $product->update(['is_visible' => ! $product->is_visible]);
        $newStatus = (bool) $product->is_visible;
        $newName = $product->name;
        $statusLabel = $newStatus ? __('إظهار بالمتجر') : __('إخفاء من المتجر');

        $this->logAction(
            'store_product_visibility_toggled',
            "تعديل حالة عرض المنتج '{$newName}' إلى: {$statusLabel}."
        );

        return [
            'success' => true,
            'message' => __('تم تحديث حالة عرض المنتج بنجاح (:status_label)', ['status_label' => $statusLabel]),
            'is_visible' => $newStatus,
        ];
    }

    public function updateProduct(int|string $id, array $input): array
    {
        $clinic = $this->getActiveClinic();
        $product = $clinic ? \Modules\Clinic\Models\StoreProduct::withoutGlobalScopes()->where('clinic_id', $clinic->id)->whereKey($id)->first() : null;
        if (! $product) {
            return ['success' => false, 'message' => __('المنتج غير موجود أو تم حذفه.'), 'error_code' => 404];
        }
        $cleanPrice = str_replace([',', ' ', __('ج.م'), 'EGP'], '', (string) $input['price']);
        $updates = ['price' => (float) $cleanPrice, 'stock' => (int) $input['stock']];

        // Only touch optional English fields when they were explicitly sent.
        if (array_key_exists('name_en', $input)) {
            $updates['name_en'] = \App\Support\LocalizationSanitizer::nullableString($input['name_en']);
        }
        if (array_key_exists('category_en', $input)) {
            $updates['category_en'] = \App\Support\LocalizationSanitizer::nullableString($input['category_en']);
        }
        if (array_key_exists('description_en', $input)) {
            $updates['description_en'] = \App\Support\LocalizationSanitizer::nullableString($input['description_en']);
        }
        if (array_key_exists('features_en', $input)) {
            $updates['features_en'] = $this->normalizeLocalizedList($input['features_en']);
        }

        $product->update($updates);
        $price = number_format((float) $product->price, 2).__(' ج.م');
        $updatedProd = ['id' => $product->id, 'name' => $product->name, 'price' => $price, 'stock' => $product->stock, 'is_visible' => $product->is_visible];

        $this->logAction(
            'store_product_updated',
            "تحديث سعر ومخزون المنتج '{$updatedProd['name']}' إلى سعر: {$price} ومخزون: {$input['stock']} قطعة."
        );

        return [
            'success' => true,
            'message' => __('تم تحديث بيانات ومخزون المنتج (:name) بنجاح 📦', ['name' => $updatedProd['name']]),
            'product' => $updatedProd,
        ];
    }

    /**
     * Normalize an optional localized list from an array or newline-separated string.
     *
     * @return array<int|string, mixed>|null
     */
    private function normalizeLocalizedList(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = preg_split('/\R+/u', $value) ?: [];
        }

        return is_array($value) ? \App\Support\LocalizationSanitizer::nullableArray($value) : null;
    }

    /**
     * Build a non-destructive update payload for optional localized QA fields.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function localizedUpdatePayload(array $extra): array
    {
        $payload = [];

        foreach (['answer_en', 'doctor_note_en'] as $key) {
            if (array_key_exists($key, $extra)) {
                $payload[$key] = \App\Support\LocalizationSanitizer::nullableString(
                    is_scalar($extra[$key]) ? (string) $extra[$key] : null
                );
            }
        }

        if (array_key_exists('tags_en', $extra)) {
            $payload['tags_en'] = $this->normalizeLocalizedList($extra['tags_en']);
        }

        return $payload;
    }

    public function getStoreOrdersAdminData(): array
    {
        $clinic = $this->getActiveClinic();
        if ($clinic && $this->tableExists('clinic_store_orders')) {
            $orders = \Modules\Clinic\Models\StoreOrder::withoutGlobalScopes()->with('items')
                ->where('clinic_id', $clinic->id)->latest()->limit(100)->get()
                ->map(fn ($order) => [
                    'id' => $order->order_number,
                    'db_id' => $order->id,
                    'customer' => $order->customer_name,
                    'phone' => $order->customer_phone,
                    'items' => $order->items->map(fn ($item) => $item->product_name.' × '.$item->quantity)->implode(__('، ')),
                    'total' => number_format((float) $order->total, 2).__(' ج.م'),
                    'status' => match ($order->status) {
                        'confirmed' => __('تم تأكيد الطلب'), 'preparing' => __('قيد التجهيز'), 'shipping' => __('خرج للتوصيل'),
                        'delivered' => __('تم التسليم'), 'cancelled' => __('ملغي'), default => __('بانتظار التأكيد'),
                    },
                    'status_key' => $order->status,
                    'address' => $order->delivery_address,
                    'date' => $order->created_at?->diffForHumans() ?? __('اليوم'),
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
        $clinic = $this->getActiveClinic();
        $actor = $this->authorizedClinicStaff('manage_chat');
        $docName = $actor?->name ?? $this->getActiveDoctorName();
        $emptyInbox = [
            'clinic_id' => $clinic?->id,
            'unread_total' => 0,
            'active_chats_count' => 0,
            'is_pediatric' => $isPediatric,
            'conversations' => [],
            'selected_chat' => null,
        ];
        if (! $clinic || ! $actor instanceof \Modules\Clinic\Models\ClinicStaff || (int) $actor->clinic_id !== (int) $clinic->id || ! $actor->is_active) {
            return $emptyInbox;
        }
        if ($actor->staff_type === 'doctor' && $actor->kyc_status !== 'approved') {
            return $emptyInbox;
        }
        if ($actor->staff_type !== 'doctor' && ! $actor->hasPermission('manage_chat')) {
            return $emptyInbox;
        }

        if ($clinic
            && $this->tableExists('chat_conversations')
            && $this->tableExists('chat_messages')) {
            $reader = $actor;

            $conversationQuery = \App\Models\ChatConversation::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->with('patient')
                ->withLastMessage()
                ->withUnreadCount($reader)
                ->withCount(['messages as attachments_count' => fn ($query) => $query->whereIn('type', ['attachment', 'voice'])]);
            if ($actor->staff_type === 'doctor') {
                $patients = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id);
                app(\Modules\Patient\Services\DoctorPatientAccessService::class)
                    ->scopePatientsForDoctor($patients, $actor, (int) $clinic->id);
                $conversationQuery
                    ->whereIn('patient_id', $patients->select('id'))
                    ->where(fn ($query) => $query->whereNull('clinic_staff_id')->orWhere('clinic_staff_id', $actor->id));
            } elseif ($actor->branch_id || $actor->branches()->exists()) {
                $actor->loadMissing('branches');
                $branchIds = $actor->branches->modelKeys();
                if ($branchIds === [] && $actor->branch_id) {
                    $branchIds = [(int) $actor->branch_id];
                }
                $conversationQuery->whereHas('patient.appointments', function ($appointments) use ($clinic, $branchIds) {
                    $appointments->where('clinic_id', $clinic->id)->whereIn('branch_id', $branchIds);
                });
            }
            $rows = $conversationQuery
                ->orderByDesc('last_message_at')
                ->limit(100)
                ->get();

            $conversations = $rows->map(fn ($conversation) => [
                'id' => (string) $conversation->id,
                'patient_id' => (int) $conversation->patient_id,
                'parent_name' => $conversation->patient?->name ?? __('مريض'),
                'patient_name' => $conversation->patient?->name ?? __('مريض'),
                'child_name' => $conversation->patient?->name ?? __('مريض'),
                'parent_phone' => $conversation->patient?->phone,
                'avatar' => 'person',
                'last_message' => $conversation->last_message_text ?: ($conversation->attachments_count ? __('أرسل المريض مرفقاً') : __('محادثة جديدة')),
                'time' => $conversation->last_message_at?->diffForHumans() ?? $conversation->created_at?->diffForHumans(),
                'unread' => (int) ($conversation->unread_count ?? 0),
                'is_urgent' => false,
                'urgency_label' => __('محادثة عيادة'),
                'has_attachment' => (int) $conversation->attachments_count > 0,
                'attachment_label' => (int) $conversation->attachments_count > 0 ? __('مرفقات طبية') : null,
                'last_sender' => 'patient',
                'archived' => $conversation->clinic_archived_at !== null,
            ])->values()->all();

            $activeRows = $rows->whereNull('clinic_archived_at');
            $selected = $activeRows->first() ?? $rows->first();
            $selectedData = null;
            if ($selected) {
                $selectedData = [
                    'id' => (string) $selected->id,
                    'patient_id' => (int) $selected->patient_id,
                    'parent_name' => $selected->patient?->name ?? __('مريض'),
                    'patient_name' => $selected->patient?->name ?? __('مريض'),
                    'parent_phone' => $selected->patient?->phone,
                    'child_name' => $selected->patient?->name ?? __('مريض'),
                    'child_age' => $selected->patient?->age ? __(':age سنة', ['age' => $selected->patient->age]) : null,
                    'child_weight' => null,
                    'known_allergy' => $this->chatPatientAllergies($selected->patient),
                    'messages' => $this->formatInboxMessages($this->boundedConversationHistory($selected)),
                    'quick_replies' => [
                        __('أهلاً بك، كيف يمكنني مساعدتك اليوم؟'),
                        __('يرجى إرسال التحاليل السابقة والروشتة الحالية.'),
                        __('تم الاطلاع، الحالة مستقرة ومتابعة العلاج ضرورية.'),
                        __('ننصح بالحضور للعيادة لإجراء فحص سريري عاجل.'),
                    ],
                ];
            }

            return [
                'clinic_id' => $clinic->id,
                'unread_total' => $activeRows->sum(fn ($conversation) => (int) ($conversation->unread_count ?? 0)),
                'active_chats_count' => $activeRows->count(),
                'archived_chats_count' => $rows->count() - $activeRows->count(),
                'is_pediatric' => $isPediatric,
                'conversations' => $conversations,
                'selected_chat' => $selectedData,
            ];
        }

        return $emptyInbox;

    }

    public function getChatConversationMessages(int $conversationId): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        abort_unless($staff, 403);

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $staff->clinic_id)
            ->findOrFail($conversationId);
        abort_unless($this->staffCanAccessChat($staff, $conversation), 403);

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        $chatService->markAsRead($conversation, $staff);

        return $this->formatInboxMessages($this->boundedConversationHistory($conversation));
    }

    /**
     * Load the newest slice of a conversation's history, in chronological
     * order. Unbounded reads hydrate the entire history (50k+ messages in
     * long-running chats) on every inbox load.
     */
    private function boundedConversationHistory(object $conversation, int $limit = 200)
    {
        return $conversation->messages()
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->sortBy('id')
            ->values();
    }

    public function sendChatMessage(array $input): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('لا يوجد مستخدم مصرح له بإرسال رسائل لهذه العيادة.'), 'error_code' => 403];
        }

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $staff->clinic_id)
            ->find((int) ($input['chat_id'] ?? 0));
        if (! $conversation) {
            return ['success' => false, 'message' => __('المحادثة المحددة غير موجودة في هذه العيادة.'), 'error_code' => 404];
        }
        if (! $this->staffCanAccessChat($staff, $conversation)) {
            return ['success' => false, 'message' => __('غير مصرح بالوصول إلى هذه المحادثة.'), 'error_code' => 403];
        }

        $messageText = trim((string) ($input['message'] ?? ''));
        $files = ! empty($input['files']) && is_array($input['files'])
            ? array_values(array_filter($input['files']))
            : [];
        if (($input['attachment'] ?? null) instanceof \Illuminate\Http\UploadedFile && $files === []) {
            $files[] = $input['attachment'];
        }
        $temporaryFiles = [];
        $savedAttachmentPaths = [];
        $encodedAttachments = [];
        if (! empty($input['attachment_data'])) {
            $encodedAttachments[] = [
                'data' => $input['attachment_data'],
                'name' => $input['attachment_name'] ?? '',
                'size' => $input['attachment_size'] ?? null,
            ];
        }
        if (! empty($input['attachments']) && is_array($input['attachments'])) {
            foreach ($input['attachments'] as $attachment) {
                if (! is_array($attachment)) {
                    return ['success' => false, 'message' => __('بيانات المرفق غير صالحة.'), 'error_code' => 422];
                }
                $encodedAttachments[] = $attachment;
            }
        }
        if ($messageText === '' && $files === [] && $encodedAttachments === []) {
            return ['success' => false, 'message' => __('يرجى كتابة نص الرسالة أو إرفاق ملف.'), 'error_code' => 422];
        }

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        $savedMessages = [];
        try {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'm4a', 'mp4', 'mov', 'avi', 'mkv', 'wav', 'ogg', 'oga', 'aac', '3gp', '3gpp', 'amr', 'webm', 'weba'];
            if (count($files) + count($encodedAttachments) > 10) {
                return ['success' => false, 'message' => __('الحد الأقصى هو 10 مرفقات في الرسالة الواحدة.'), 'error_code' => 422];
            }
            foreach ($encodedAttachments as $attachment) {
                [$file, $temporaryPath] = $this->decodeChatAttachment($attachment);
                $files[] = $file;
                $temporaryFiles[] = $temporaryPath;
            }
            foreach ($files as $file) {
                if (! $file instanceof \Illuminate\Http\UploadedFile || ! $file->isValid()) {
                    return ['success' => false, 'message' => __('الملف المرفق غير صالح.'), 'error_code' => 422];
                }
                $extension = strtolower($file->getClientOriginalExtension());
                if (! in_array($extension, $allowedExtensions, true)) {
                    return ['success' => false, 'message' => __('صيغة الملف المرفق غير مدعومة.'), 'error_code' => 422];
                }
            }
            $totalBytes = array_sum(array_map(static fn ($file) => (int) $file->getSize(), $files));
            if ($totalBytes > 50 * 1024 * 1024 || collect($files)->contains(fn ($file) => $file->getSize() > 25 * 1024 * 1024)) {
                return ['success' => false, 'message' => __('الحد الأقصى للمرفق 25 ميجابايت وإجمالي المرفقات 50 ميجابايت.'), 'error_code' => 422];
            }
            \Illuminate\Support\Facades\DB::transaction(function () use ($chatService, $conversation, $staff, $input, $messageText, $files, &$savedMessages, &$savedAttachmentPaths) {
                foreach ($files as $index => $file) {
                    $mime = strtolower((string) $file->getMimeType());
                    $type = str_starts_with($mime, 'audio/')
                        ? 'voice'
                        : (str_starts_with($mime, 'video/') ? 'video' : 'attachment');
                    $result = $chatService->sendMessage($conversation, $staff, [
                        'message' => $index === 0 ? ($messageText ?: null) : null,
                        'type' => $type,
                        'attachment' => $file,
                        'duration' => $type === 'voice' ? ($input['duration'] ?? null) : null,
                    ]);
                    $savedMessages[] = $result['data'];
                    if ($result['data']->attachment_path) {
                        $savedAttachmentPaths[] = $result['data']->attachment_path;
                    }
                }

                if ($files === []) {
                    $result = $chatService->sendMessage($conversation, $staff, [
                        'message' => $messageText ?: null,
                        'type' => $input['type'] ?? 'text',
                        'duration' => $input['duration'] ?? null,
                    ]);
                    $savedMessages[] = $result['data'];
                }
            });
        } catch (\Throwable $exception) {
            $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
            foreach ($savedAttachmentPaths as $path) {
                foreach (array_unique([$storageConfig->privateDisk(), 'local']) as $disk) {
                    try {
                        \Illuminate\Support\Facades\Storage::disk($disk)->delete($path);
                    } catch (\Throwable) {
                    }
                }
            }
            if (! $exception instanceof \InvalidArgumentException) {
                report($exception);
            }

            return [
                'success' => false,
                'message' => $exception instanceof \InvalidArgumentException ? $exception->getMessage() : __('تعذر حفظ الرد في المحادثة.'),
                'error_code' => $exception instanceof \InvalidArgumentException ? 422 : 503,
            ];
        } finally {
            foreach ($temporaryFiles as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        $this->logAction('chat_message_sent', "إرسال رد عبر المحادثة رقم {$conversation->id} بواسطة {$staff->name}.");
        $formatted = $this->formatInboxMessages(collect($savedMessages));

        return [
            'success' => true,
            'message' => __('تم حفظ الرد وإرساله للمريض.'),
            'db_saved' => true,
            'data' => $formatted[0] ?? null,
            'messages' => $formatted,
        ];
    }

    /**
     * Decode an attachment received from the Android WebView and verify its content.
     *
     * @return array{0: \Illuminate\Http\UploadedFile, 1: string}
     */
    private function decodeChatAttachment(array $attachment): array
    {
        $data = $attachment['data'] ?? null;
        $name = trim((string) ($attachment['name'] ?? ''));
        if (! is_string($data) || $data === '' || $name === '') {
            throw new \InvalidArgumentException(__('بيانات المرفق أو اسمه غير صالح.'));
        }

        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($name === '' || mb_strlen($name) > 255 || $extension === '') {
            throw new \InvalidArgumentException(__('اسم الملف أو امتداده غير صالح.'));
        }

        if (preg_match('/^data:([^;,]+);base64,(.*)$/s', $data, $matches) === 1) {
            $declaredMime = strtolower(trim($matches[1]));
            $encoded = $matches[2];
        } else {
            $declaredMime = null;
            $encoded = $data;
        }
        if ($encoded === '' || strlen($encoded) > 36_000_000 || preg_match('/[^A-Za-z0-9+\/=\r\n]/', $encoded)) {
            throw new \InvalidArgumentException(__('بيانات الملف المشفرة غير صالحة.'));
        }
        $contents = base64_decode($encoded, true);
        if ($contents === false || $contents === '' || strlen($contents) > 25 * 1024 * 1024) {
            throw new \InvalidArgumentException(__('تعذر قراءة الملف أو تجاوز الحد الأقصى البالغ 25 ميجابايت.'));
        }
        if (isset($attachment['size']) && is_numeric($attachment['size']) && (int) $attachment['size'] !== strlen($contents)) {
            throw new \InvalidArgumentException(__('حجم الملف لا يطابق البيانات المرسلة.'));
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'clinic-chat-');
        if ($temporaryPath === false || file_put_contents($temporaryPath, $contents, LOCK_EX) !== strlen($contents)) {
            if (is_string($temporaryPath) && is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
            throw new \RuntimeException(__('تعذر تجهيز الملف المرفق.'));
        }
        $actualMime = strtolower((new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) ?: 'application/octet-stream');
        if (! $this->chatAttachmentMimeMatchesExtension($actualMime, $extension)
            || ($declaredMime && $declaredMime !== 'application/octet-stream' && $declaredMime !== $actualMime)) {
            @unlink($temporaryPath);
            throw new \InvalidArgumentException(__('نوع محتوى الملف لا يطابق امتداده أو نوعه المعلن.'));
        }

        return [
            new \Illuminate\Http\UploadedFile($temporaryPath, $name, $actualMime, UPLOAD_ERR_OK, true),
            $temporaryPath,
        ];
    }

    private function chatAttachmentMimeMatchesExtension(string $mime, string $extension): bool
    {
        $allowed = match ($extension) {
            'jpg', 'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            'mp3' => ['audio/mpeg'],
            'm4a' => ['audio/mp4', 'audio/x-m4a', 'video/mp4'],
            'wav' => ['audio/wav', 'audio/x-wav'],
            'ogg', 'oga' => ['audio/ogg', 'application/ogg'],
            'aac' => ['audio/aac', 'audio/x-aac'],
            'amr' => ['audio/amr'],
            'weba' => ['audio/webm'],
            'mp4' => ['video/mp4', 'application/mp4'],
            'mov' => ['video/quicktime'],
            'avi' => ['video/x-msvideo', 'video/avi'],
            'mkv' => ['video/x-matroska'],
            '3gp', '3gpp' => ['video/3gpp', 'audio/3gpp'],
            'webm' => ['video/webm'],
            default => [],
        };

        return in_array($mime, $allowed, true);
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
            'attachment_available' => (bool) $message->attachment_available,
            'attachment_purged' => (bool) $message->attachment_purged,
            'is_read' => (bool) $message->is_read,
            'saved_lab_report_id' => $message->saved_lab_report_id,
            'saved_prescription_id' => $message->saved_prescription_id,
            'time' => $message->created_at?->translatedFormat('h:i A'),
        ])->values()->all();
    }

    public function canStaffAccessConversation(\Modules\Clinic\Models\ClinicStaff $staff, \App\Models\ChatConversation $conversation): bool
    {
        return $this->staffCanAccessChat($staff, $conversation);
    }

    private function staffCanAccessChat(\Modules\Clinic\Models\ClinicStaff $staff, \App\Models\ChatConversation $conversation): bool
    {
        if ((int) $conversation->clinic_id !== (int) $staff->clinic_id) {
            return false;
        }
        if ($staff->staff_type === 'doctor') {
            if ($conversation->clinic_staff_id && (int) $conversation->clinic_staff_id !== (int) $staff->id) {
                return false;
            }

            return app(\Modules\Patient\Services\DoctorPatientAccessService::class)
                ->canAccessPatient($staff, (int) $staff->clinic_id, (int) $conversation->patient_id);
        }

        if (! $staff->hasPermission('manage_chat')) {
            return false;
        }
        if ($staff->branch_id || $staff->branches()->exists()) {
            $staff->loadMissing('branches');
            $branchIds = $staff->branches->modelKeys();
            if ($branchIds === [] && $staff->branch_id) {
                $branchIds = [(int) $staff->branch_id];
            }

            return \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $staff->clinic_id)
                ->where('patient_id', $conversation->patient_id)
                ->whereIn('branch_id', $branchIds)
                ->exists();
        }

        return true;
    }

    public function getQAManagementData(): array
    {
        $caps = $this->getClinicCapabilities();
        $isPediatric = $caps['is_pediatric'];
        $clinic = $this->getActiveClinic();
        $actor = $this->authorizedClinicStaff('manage_chat');
        $emptyQa = [
            'unanswered_count' => 0,
            'published_count' => 0,
            'is_pediatric' => $isPediatric,
            'categories' => ['الكل'],
            'pending_questions' => [],
            'published_faqs' => [],
        ];
        if (! $clinic || ! $actor instanceof \Modules\Clinic\Models\ClinicStaff || (int) $actor->clinic_id !== (int) $clinic->id || ! $actor->is_active) {
            return $emptyQa;
        }
        if ($actor->staff_type === 'doctor' && $actor->kyc_status !== 'approved') {
            return $emptyQa;
        }
        if ($actor->staff_type !== 'doctor' && ! $actor->hasPermission('manage_chat')) {
            return $emptyQa;
        }

        if ($clinic && tenant()?->id !== $clinic->id) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {
            }
        }

        $hasQaTables = false;
        try {
            $hasQaTables = $this->tableExists('qa_questions')
                || \Illuminate\Support\Facades\Schema::connection(config('tenancy.tenant_connection', 'tenant'))->hasTable('qa_questions');
        } catch (\Throwable $e) {
        }

        if ($clinic && $hasQaTables) {
            $pendingQuery = \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('status', 'pending')
                ->with(['patient', 'category']);
            $publishedQuery = \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('is_published', true)
                ->with('category');
            if ($actor->staff_type === 'doctor') {
                $patients = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id);
                app(\Modules\Patient\Services\DoctorPatientAccessService::class)
                    ->scopePatientsForDoctor($patients, $actor, (int) $clinic->id);
                $pendingQuery->where(function ($questions) use ($actor, $patients) {
                    $questions->where('doctor_id', $actor->id)
                        ->orWhere(function ($unassigned) use ($patients) {
                            $unassigned->whereNull('doctor_id')
                                ->whereIn('patient_id', (clone $patients)->select('id'));
                        });
                });
                $publishedQuery->where(function ($questions) use ($actor) {
                    $questions->where('doctor_id', $actor->id)
                        ->orWhere(fn ($public) => $public->whereNull('doctor_id')->whereNull('patient_id'));
                });
            } elseif ($actor->branch_id || $actor->branches()->exists()) {
                $actor->loadMissing('branches');
                $branchIds = $actor->branches->modelKeys();
                if ($branchIds === [] && $actor->branch_id) {
                    $branchIds = [(int) $actor->branch_id];
                }
                $pendingQuery->whereHas('patient.appointments', fn ($appointments) => $appointments
                    ->where('clinic_id', $clinic->id)
                    ->whereIn('branch_id', $branchIds));
            }
            $pendingRows = $pendingQuery->latest()->get();
            $publishedRows = $publishedQuery->latest('published_at')->get();
            $categories = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->pluck('name')
                ->prepend('الكل')
                ->values()
                ->all();

            // Real average answer time: from the question coming in to the answer being published.
            $answerMinutes = $publishedRows
                ->filter(fn ($question) => $question->created_at && $question->published_at && $question->published_at->gte($question->created_at))
                ->map(fn ($question) => $question->created_at->diffInMinutes($question->published_at));
            $avgResponse = $answerMinutes->isEmpty() ? null : \Carbon\CarbonInterval::minutes(max(1, (int) round($answerMinutes->avg())))
                ->cascade()->forHumans(['parts' => 1]);

            return [
                'avg_response' => $avgResponse,
                'unanswered_count' => $pendingRows->count(),
                'published_count' => $publishedRows->count(),
                'is_pediatric' => $isPediatric,
                'categories' => $categories,
                'category_list' => \Modules\Patient\Models\QaCategory::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->withCount(['questions' => fn ($questions) => $questions->withoutGlobalScopes()])
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn ($category) => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'name_en' => $category->name_en,
                        'is_active' => (bool) $category->is_active,
                        'questions_count' => (int) $category->questions_count,
                    ])->values()->all(),
                'pending_questions' => $pendingRows->map(fn ($question) => [
                    'id' => (string) $question->id,
                    'patient_name' => $question->is_anonymous ? __('مريض') : ($question->patient?->name ?? __('مريض')),
                    'mother_name' => $question->is_anonymous ? __('مريض') : ($question->patient?->name ?? __('مريض')),
                    'patient_info' => $question->patient?->age ? __('العمر: ').$question->patient->age.__(' سنة') : __('بيانات المريض غير مكتملة'),
                    'child_info' => $question->patient?->age ? __('العمر: ').$question->patient->age.__(' سنة') : __('بيانات المريض غير مكتملة'),
                    'category' => $question->category?->name ?? __('استفسار عام'),
                    'time' => $question->created_at?->diffForHumans(),
                    'question' => $question->question,
                    'question_en' => $question->question_en,
                    'details' => $question->details,
                    'details_en' => $question->details_en,
                    'suggested_answer' => $question->answer ?? '',
                    'suggested_answer_en' => $question->answer_en,
                    'doctor_note_en' => $question->doctor_note_en,
                    'tags_en' => $question->tags_en ?? [],
                ])->values()->all(),
                'published_faqs' => $publishedRows->map(fn ($question) => [
                    'id' => 'FAQ-'.$question->id,
                    'raw_id' => $question->id,
                    'question' => $question->question,
                    'question_en' => $question->question_en,
                    'answer' => $question->answer,
                    'answer_en' => $question->answer_en,
                    'doctor_note_en' => $question->doctor_note_en,
                    'tags_en' => $question->tags_en ?? [],
                    'views' => (int) $question->views_count,
                    'likes' => (int) $question->likes_count,
                    'is_featured' => false,
                    'is_published' => (bool) $question->is_published,
                    'category' => $question->category?->name,
                ])->values()->all(),
            ];
        }

        return $emptyQa;

    }

    public function replyQA(string|int $id, string $answer, bool $publish = true, array $extra = []): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة الأسئلة الطبية.'), 'error_code' => 403];
        }
        $question = $this->findScopedQaQuestion($staff, $id);
        if (! $question || $question->status !== 'pending') {
            return ['success' => false, 'message' => __('السؤال غير موجود أو تمت الإجابة عليه مسبقاً.'), 'error_code' => 404];
        }
        if (! $this->staffCanAccessQaQuestion($staff, $question)) {
            return ['success' => false, 'message' => __('غير مصرح بالوصول إلى هذا السؤال الطبي.'), 'error_code' => 403];
        }

        $updates = [
            'answer' => trim($answer),
            'status' => 'answered',
            'is_published' => (bool) $publish,
            'published_at' => $publish ? now() : null,
            'doctor_id' => $staff->staff_type === 'doctor' ? $staff->id : $question->doctor_id,
        ];
        $updates += $this->localizedUpdatePayload($extra);

        $question->update($updates);
        $this->notifyPatientOfQaAnswer($question);
        $this->logAction('qa_replied', "تم الرد على السؤال {$question->id}.");

        return [
            'success' => true,
            'message' => $publish ? __('تم اعتماد الرد الطبي ونشره في بنك الأسئلة الشائعة بنجاح.') : __('تم اعتماد الرد الطبي وإرساله للمريض بنجاح دون نشر.'),
            'data' => $this->getQAManagementData(),
        ];
    }

    public function togglePublishQA(string|int $id, ?bool $publish = null): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة الأسئلة الطبية.'), 'error_code' => 403];
        }
        $question = $this->findScopedQaQuestion($staff, $id);
        if (! $question || $question->status !== 'answered') {
            return ['success' => false, 'message' => __('السؤال غير موجود.'), 'error_code' => 404];
        }
        if (! $this->staffCanAccessQaQuestion($staff, $question)) {
            return ['success' => false, 'message' => __('غير مصرح بالوصول إلى هذا السؤال الطبي.'), 'error_code' => 403];
        }

        $newState = $publish ?? ! (bool) $question->is_published;
        $question->update([
            'is_published' => $newState,
            'published_at' => $newState ? ($question->published_at ?? now()) : null,
        ]);

        return [
            'success' => true,
            'message' => $newState ? __('تم نشر السؤال في بنك الأسئلة الشائعة.') : __('تم إلغاء نشر السؤال من بنك الأسئلة الشائعة.'),
            'is_published' => $newState,
            'data' => $this->getQAManagementData(),
        ];
    }

    /**
     * Add a question category, or rename / show / hide one when $id is given. Patients pick from active ones.
     *
     * @param  array{name: string, name_en?: ?string, is_active?: bool}  $input
     */
    public function saveQaCategory(array $input, string|int|null $id = null): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة الأسئلة الطبية.'), 'error_code' => 403];
        }

        $clinicId = (int) $staff->clinic_id;
        $category = null;
        if ($id !== null) {
            $category = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()->where('clinic_id', $clinicId)->find((int) $id);
            if (! $category) {
                return ['success' => false, 'message' => __('التصنيف غير موجود.'), 'error_code' => 404];
            }
        }

        $name = trim($input['name']);
        $duplicate = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('name', $name)
            ->when($category, fn ($query) => $query->whereKeyNot($category->id))
            ->exists();
        if ($duplicate) {
            return ['success' => false, 'message' => __('يوجد تصنيف بنفس الاسم.'), 'error_code' => 422];
        }

        $values = [
            'name' => $name,
            'name_en' => filled($input['name_en'] ?? null) ? trim((string) $input['name_en']) : null,
        ];
        if (array_key_exists('is_active', $input)) {
            $values['is_active'] = (bool) $input['is_active'];
        }

        if ($category) {
            $category->update($values);
        } else {
            // Arabic names give an empty slug, so fall back to a unique code; the slug only filters the patient list.
            $slug = \Illuminate\Support\Str::slug((string) ($values['name_en'] ?? $name)) ?: 'cat';
            $slug .= '-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(5));
            $category = \Modules\Patient\Models\QaCategory::create($values + [
                'clinic_id' => $clinicId,
                'slug' => $slug,
                'icon' => 'quiz',
                'sort_order' => (int) \Modules\Patient\Models\QaCategory::withoutGlobalScopes()->where('clinic_id', $clinicId)->max('sort_order') + 1,
                'is_active' => $values['is_active'] ?? true,
            ]);
        }

        return [
            'success' => true,
            'message' => $id === null ? __('تمت إضافة التصنيف.') : __('تم حفظ التصنيف.'),
            'category_id' => $category->id,
            'data' => $this->getQAManagementData(),
        ];
    }

    /**
     * Delete a category. Its questions stay, without a category.
     */
    public function deleteQaCategory(string|int $id): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة الأسئلة الطبية.'), 'error_code' => 403];
        }
        $category = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()->where('clinic_id', (int) $staff->clinic_id)->find((int) $id);
        if (! $category) {
            return ['success' => false, 'message' => __('التصنيف غير موجود.'), 'error_code' => 404];
        }

        \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()->where('category_id', $category->id)->update(['category_id' => null]);
        $category->delete();

        return [
            'success' => true,
            'message' => __('تم حذف التصنيف.'),
            'data' => $this->getQAManagementData(),
        ];
    }

    /**
     * Decline a waiting question; the patient sees it as declined, with the optional reason, and is notified.
     */
    public function rejectQA(string|int $id, ?string $reason = null): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة الأسئلة الطبية.'), 'error_code' => 403];
        }
        $question = $this->findScopedQaQuestion($staff, $id);
        if (! $question || $question->status !== 'pending') {
            return ['success' => false, 'message' => __('السؤال غير موجود.'), 'error_code' => 404];
        }
        if (! $this->staffCanAccessQaQuestion($staff, $question)) {
            return ['success' => false, 'message' => __('غير مصرح بالوصول إلى هذا السؤال الطبي.'), 'error_code' => 403];
        }

        $question->update([
            'status' => 'rejected',
            'is_published' => false,
            'published_at' => null,
            'moderation_reason' => filled($reason) ? trim((string) $reason) : null,
        ]);
        app(\Modules\Patient\Services\QaNotificationService::class)->notifyPatientRejected($question);

        return [
            'success' => true,
            'message' => __('تم رفض السؤال وإبلاغ المريض.'),
            'data' => $this->getQAManagementData(),
        ];
    }

    /**
     * Remove a question for good, whatever its state. The patient no longer sees it.
     */
    public function deleteQA(string|int $id): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة الأسئلة الطبية.'), 'error_code' => 403];
        }
        $question = $this->findScopedQaQuestion($staff, $id);
        if (! $question) {
            return ['success' => false, 'message' => __('السؤال غير موجود.'), 'error_code' => 404];
        }
        if (! $this->staffCanAccessQaQuestion($staff, $question)) {
            return ['success' => false, 'message' => __('غير مصرح بالوصول إلى هذا السؤال الطبي.'), 'error_code' => 403];
        }

        $question->delete();

        return [
            'success' => true,
            'message' => __('تم حذف السؤال.'),
            'data' => $this->getQAManagementData(),
        ];
    }

    public function updateAnswer(string|int $id, string $answer, array $extra = []): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإدارة الأسئلة الطبية.'), 'error_code' => 403];
        }
        $question = $this->findScopedQaQuestion($staff, $id);
        if (! $question || $question->status !== 'answered') {
            return ['success' => false, 'message' => __('السؤال غير موجود.'), 'error_code' => 404];
        }
        if (! $this->staffCanAccessQaQuestion($staff, $question)) {
            return ['success' => false, 'message' => __('غير مصرح بالوصول إلى هذا السؤال الطبي.'), 'error_code' => 403];
        }

        $updates = ['answer' => trim($answer)] + $this->localizedUpdatePayload($extra);
        $question->update($updates);

        return ['success' => true, 'message' => __('تم تعديل الإجابة الطبية بنجاح.'), 'data' => $this->getQAManagementData()];
    }

    public function storeQA(array $input): array
    {
        $staff = $this->authorizedClinicStaff('manage_chat');
        if (! $staff) {
            return ['success' => false, 'message' => __('غير مصرح بإضافة أسئلة طبية.'), 'error_code' => 403];
        }
        $questionText = trim((string) ($input['question'] ?? ''));
        $answerText = trim((string) ($input['answer'] ?? ''));
        if ($questionText === '' || $answerText === '') {
            return ['success' => false, 'message' => __('السؤال والإجابة مطلوبان.'), 'error_code' => 422];
        }
        if (! $this->tableExists('qa_questions')) {
            return ['success' => false, 'message' => __('خدمة الأسئلة الطبية غير متاحة حالياً.'), 'error_code' => 503];
        }

        $categoryId = null;
        if (! empty($input['category_id'])) {
            $categoryId = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()
                ->where('clinic_id', $staff->clinic_id)
                ->where('is_active', true)
                ->whereKey((int) $input['category_id'])
                ->value('id');
        } elseif (! empty($input['category'])) {
            $categoryId = \Modules\Patient\Models\QaCategory::withoutGlobalScopes()
                ->where('clinic_id', $staff->clinic_id)
                ->where('is_active', true)
                ->where(fn ($query) => $query->where('name', $input['category'])->orWhere('slug', $input['category']))
                ->value('id');
        }

        $row = \Modules\Patient\Models\QaQuestion::create([
            'clinic_id' => $staff->clinic_id,
            'doctor_id' => $staff->staff_type === 'doctor' ? $staff->id : null,
            'category_id' => $categoryId,
            'question' => $questionText,
            'question_en' => \App\Support\LocalizationSanitizer::nullableString($input['question_en'] ?? null),
            'details_en' => \App\Support\LocalizationSanitizer::nullableString($input['details_en'] ?? null),
            'answer' => $answerText,
            'answer_en' => \App\Support\LocalizationSanitizer::nullableString($input['answer_en'] ?? null),
            'doctor_note_en' => \App\Support\LocalizationSanitizer::nullableString($input['doctor_note_en'] ?? null),
            'tags_en' => $this->normalizeLocalizedList($input['tags_en'] ?? null),
            'status' => 'answered',
            'is_published' => true,
            'is_anonymous' => true,
            'published_at' => now(),
            'views_count' => 0,
            'likes_count' => 0,
        ]);
        $this->logAction('qa_created', "إضافة سؤال طبي رقم {$row->id} لبنك المعرفة.");

        return ['success' => true, 'message' => __('تمت إضافة السؤال الطبي ونشره في بنك المعرفة بنجاح.'), 'data' => $this->getQAManagementData()];
    }

    private function findScopedQaQuestion(\Modules\Clinic\Models\ClinicStaff $staff, string|int $id): ?\Modules\Patient\Models\QaQuestion
    {
        $rawId = preg_replace('/^(?:QA|FAQ)-/', '', (string) $id);
        if (! ctype_digit($rawId) || ! $this->tableExists('qa_questions')) {
            return null;
        }

        return \Modules\Patient\Models\QaQuestion::withoutGlobalScopes()
            ->where('clinic_id', $staff->clinic_id)
            ->whereKey((int) $rawId)
            ->first();
    }

    private function staffCanAccessQaQuestion(\Modules\Clinic\Models\ClinicStaff $staff, \Modules\Patient\Models\QaQuestion $question): bool
    {
        if ((int) $question->clinic_id !== (int) $staff->clinic_id) {
            return false;
        }
        if ($staff->staff_type === 'doctor') {
            if ($question->doctor_id) {
                return (int) $question->doctor_id === (int) $staff->id;
            }

            return ! $question->patient_id || app(\Modules\Patient\Services\DoctorPatientAccessService::class)
                ->canAccessPatient($staff, (int) $staff->clinic_id, (int) $question->patient_id);
        }
        if (! $staff->hasPermission('manage_chat')) {
            return false;
        }
        if ($staff->branch_id || $staff->branches()->exists()) {
            $staff->loadMissing('branches');
            $branchIds = $staff->branches->modelKeys();
            if ($branchIds === [] && $staff->branch_id) {
                $branchIds = [(int) $staff->branch_id];
            }

            return $question->patient_id && \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $staff->clinic_id)
                ->where('patient_id', $question->patient_id)
                ->whereIn('branch_id', $branchIds)
                ->exists();
        }

        return true;
    }

    private function notifyPatientOfQaAnswer(\Modules\Patient\Models\QaQuestion $question): void
    {
        app(\Modules\Patient\Services\QaNotificationService::class)->notifyPatientAnswered($question);
    }

    /**
     * Retrieve pending appointments data for doctor/staff approval screen.
     */
    public function getPendingApprovalsData(?\Illuminate\Http\Request $request = null): array
    {
        $clinic = $this->getActiveClinic();
        $capabilities = $this->getClinicCapabilities();
        $actor = $this->resolvePatientDataActor();

        $pendingList = [];
        $totalPending = 0;
        $todayPending = 0;
        $telehealthPending = 0;
        $clinicPending = 0;

        if ($clinic && $actor && $this->canManageAppointments($actor, (int) $clinic->id) && class_exists(\App\Models\Appointment::class) && $this->tableExists('appointments')) {
            try {
                $query = \App\Models\Appointment::withoutGlobalScopes()
                    ->where(fn ($appointments) => $this->scopeAppointmentsForActor($appointments, $actor, (int) $clinic->id))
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
                    $query->where('appointment_date', $todayStr);
                } elseif ($dateFilter === 'upcoming') {
                    $query->where('appointment_date', '>=', $todayStr);
                }

                $appointments = $query->orderBy('appointment_date', 'asc')
                    ->orderBy('start_time', 'asc')
                    ->get();

                $dayNamesAr = [
                    'Saturday' => __('السبت'),
                    'Sunday' => __('الأحد'),
                    'Monday' => __('الإثنين'),
                    'Tuesday' => __('الثلاثاء'),
                    'Wednesday' => __('الأربعاء'),
                    'Thursday' => __('الخميس'),
                    'Friday' => __('الجمعة'),
                ];
                $monthNamesAr = [
                    1 => __('يناير'), 2 => __('فبراير'), 3 => __('مارس'), 4 => __('أبريل'),
                    5 => __('مايو'), 6 => __('يونيو'), 7 => __('يوليو'), 8 => __('أغسطس'),
                    9 => __('سبتمبر'), 10 => __('أكتوبر'), 11 => __('نوفمبر'), 12 => __('ديسمبر'),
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
                        $timeFormatted = $startTime->format('g:i').' '.($startTime->format('A') === 'AM' ? __('ص') : __('م'));
                    }

                    $diffInMinutes = $apt->created_at ? Carbon::now()->diffInMinutes($apt->created_at) : 0;
                    if ($diffInMinutes < 1) {
                        $timeAgo = __('الآن');
                    } elseif ($diffInMinutes < 60) {
                        $timeAgo = __('منذ :diff_in_minutes دقيقة', ['diff_in_minutes' => $diffInMinutes]);
                    } elseif ($diffInMinutes < 1440) {
                        $hours = (int) ($diffInMinutes / 60);
                        $timeAgo = __('منذ :hours ساعة', ['hours' => $hours]);
                    } else {
                        $days = (int) ($diffInMinutes / 1440);
                        $timeAgo = __('منذ :days يوم', ['days' => $days]);
                    }

                    $typeLabel = match ($apt->consultation_type) {
                        'video', 'video_call' => __('استشارة فيديو أونلاين'),
                        'home' => __('كشف وزيارة منزلية'),
                        default => __('كشف بالعيادة'),
                    };
                    $typeIcon = match ($apt->consultation_type) {
                        'video', 'video_call' => 'videocam',
                        'home' => 'home_health',
                        default => 'medical_services',
                    };

                    $paymentMethodLabel = match ($apt->payment_method) {
                        'card', 'online', 'paymob' => __('دفع إلكتروني'),
                        'wallet' => __('محفظة إلكترونية'),
                        'insurance' => __('تأمين صحي'),
                        default => __('نقداً بالعيادة'),
                    };

                    $aptService = app(\Modules\Appointment\Services\AppointmentService::class);
                    $stage = $aptService->pendingStage($apt) ?? 'awaiting_approval';
                    if ($stage === 'awaiting_transfer') {
                        $paymentMethodLabel = __('تحويل خارج التطبيق');
                    }
                    $feeAmount = (float) ($apt->paid_amount ?? ($apt->service_id ? $apt->service?->price : null) ?? $aptService->bookingPrice($apt));
                    $depositAmount = (float) ($apt->deposit_amount ?? 0);

                    $pendingList[] = [
                        'id' => $apt->id,
                        'booking_code' => $apt->booking_code,
                        'patient_id' => $apt->patient_id,
                        'patient_name' => $apt->patient?->name ?? __('مريض بالعيادة'),
                        'patient_family_label' => \App\Support\Family\FamilyAccess::guardianLabel($apt->patient),
                        'patient_phone' => \App\Support\Family\FamilyAccess::contactPhone($apt->patient) ?? '',
                        'patient_age' => $apt->patient?->age ? __(':age سنة', ['age' => $apt->patient->age]) : null,
                        'patient_gender' => $apt->patient?->gender === 'female' ? __('أنثى') : ($apt->patient?->gender === 'male' ? __('ذكر') : null),
                        'service_id' => $apt->service_id,
                        'service_name' => $apt->service?->title ?? $apt->service?->name ?? __('كشف واستشارة طبية'),
                        'service_duration' => $apt->service?->duration_minutes ? __(':duration_minutes دقيقة', ['duration_minutes' => $apt->service->duration_minutes]) : __('20 دقيقة'),
                        'fee_amount' => $feeAmount,
                        'deposit_amount' => $depositAmount,
                        'fee_formatted' => number_format($feeAmount, 0).__(' ج.م'),
                        'branch_name' => $apt->branch?->name ?? __('الفرع الرئيسي'),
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
                        'stage' => $stage,
                        'previous_slot_formatted' => $stage === 'awaiting_move' && $apt->previous_appointment_date
                            ? Carbon::parse($apt->previous_appointment_date)->format('d/m').' '.Carbon::parse((string) $apt->previous_start_time)->format('g:i').' '.(Carbon::parse((string) $apt->previous_start_time)->format('A') === 'AM' ? __('ص') : __('م'))
                            : null,
                        'payment_deadline_formatted' => $apt->payment_deadline_at ? Carbon::parse($apt->payment_deadline_at)->format('g:i').' '.(Carbon::parse($apt->payment_deadline_at)->format('A') === 'AM' ? __('ص') : __('م')).(Carbon::parse($apt->payment_deadline_at)->isToday() ? '' : ' '.Carbon::parse($apt->payment_deadline_at)->format('d/m')) : null,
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
            } catch (\Throwable $e) {
            }
        }

        $branches = [];
        if ($clinic && class_exists(\App\Models\Branch::class) && $this->tableExists('branches')) {
            try {
                $branchQuery = \App\Models\Branch::where('clinic_id', $clinic->id)->where('is_active', true);
                if ($actor && $actor->staff_type === 'doctor') {
                    $actor->loadMissing('branches');
                    $branchIds = $actor->branches->modelKeys();
                    if ($branchIds === [] && $actor->branch_id) {
                        $branchIds = [(int) $actor->branch_id];
                    }
                    $branchQuery->whereIn('id', $branchIds);
                } elseif ($actor && $actor->staff_type !== 'doctor') {
                    $actor->loadMissing('branches');
                    $branchIds = $actor->branches->modelKeys();
                    if ($branchIds === [] && $actor->branch_id) {
                        $branchIds = [(int) $actor->branch_id];
                    }
                    if ($branchIds !== []) {
                        $branchQuery->whereIn('id', $branchIds);
                    }
                }
                $branches = $branchQuery->get(['id', 'name'])->toArray();
            } catch (\Throwable $e) {
            }
        }

        return [
            'doctor_name' => $actor?->name ?? $this->getActiveDoctorName(),
            'doctor_title' => $actor?->title ?? $this->getActiveDoctorTitle(),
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
            return ['success' => false, 'status_code' => 403, 'message' => __('العيادة غير محددة.')];
        }

        $staff = $this->resolvePatientDataActor();
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canManageAppointments($staff, (int) $clinic->id)) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.')];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clinic, $staff) {
            $appointment = \App\Models\Appointment::withoutGlobalScopes()
                ->where(fn ($appointments) => $this->scopeAppointmentsForActor($appointments, $staff, (int) $clinic->id))
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['success' => false, 'status_code' => 404, 'message' => __('طلب الحجز غير موجود أو لا يتبع لهذه العيادة.')];
            }

            if ($appointment->status !== 'pending') {
                return ['success' => false, 'status_code' => 422, 'message' => __('يمكن اعتماد الحجوزات المعلقة فقط. حالة الحجز الحالية: ').$appointment->status];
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
            return ['success' => false, 'status_code' => 403, 'message' => __('العيادة غير محددة.')];
        }

        $staff = $this->resolvePatientDataActor();
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canManageAppointments($staff, (int) $clinic->id)) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.')];
        }

        $cleanReason = trim($reason ?? '');
        if (empty($cleanReason)) {
            $cleanReason = 'تم الاعتذار عن قبول الحجز من قبل العيادة.';
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clinic, $staff, $cleanReason) {
            $appointment = \App\Models\Appointment::withoutGlobalScopes()
                ->where(fn ($appointments) => $this->scopeAppointmentsForActor($appointments, $staff, (int) $clinic->id))
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['success' => false, 'status_code' => 404, 'message' => __('طلب الحجز غير موجود أو لا يتبع لهذه العيادة.')];
            }

            if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
                return ['success' => false, 'status_code' => 422, 'message' => __('لا يمكن رفض هذا الحجز في حالته الحالية: ').$appointment->status];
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
            return ['success' => false, 'status_code' => 403, 'message' => __('العيادة غير محددة.')];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            $staff = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.')];
        }

        $branchId = isset($input['branch_id']) && ! empty($input['branch_id'])
            ? (int) $input['branch_id']
            : ($clinic->branches()->where('status', 'active')->value('id') ?? $clinic->branches()->value('id'));

        if (! $branchId) {
            return ['success' => false, 'status_code' => 422, 'message' => __('لا يوجد فرع نشط متاح للحجز في هذه العيادة.')];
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
            'patient_name' => trim((string) ($input['patient_name'] ?? __('مريض بالعيادة'))),
            'patient_phone' => trim((string) ($input['patient_phone'] ?? '')),
            'service_id' => $serviceId,
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'notes' => trim((string) ($input['notes'] ?? 'حجز مباشر من استقبال العيادة (Walk-in)')),
            'payment_method' => 'cash',
            'consultation_type' => 'in_clinic',
            'is_followup' => ! empty($input['is_followup']),
            // A patient at reception today is seen even when the shift's number limit is reached.
            'is_walk_in' => $appointmentDate === Carbon::today()->toDateString(),
        ];

        if (isset($input['patient_id']) && ! empty($input['patient_id'])) {
            // A registered patient picked from the search: must be this clinic's patient; book under their own record.
            $picked = \App\Models\Patient::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->find((int) $input['patient_id']);
            if (! $picked) {
                return ['success' => false, 'status_code' => 422, 'message' => __('المريض المختار غير مسجل بهذه العيادة.')];
            }
            $bookingPayload['patient_id'] = (int) $picked->id;
            $bookingPayload['patient_name'] = (string) $picked->name;
            $bookingPayload['patient_phone'] = (string) $picked->phone;
        } else {
            $newFile = $this->newWalkInPatientFile($clinic, $input, $bookingPayload['patient_name']);
            if (! ($newFile['success'] ?? false)) {
                return $newFile;
            }
            $bookingPayload['patient_id'] = (int) $newFile['patient']->id;
            $bookingPayload['patient_phone'] = (string) $newFile['patient']->phone;
        }

        $appointmentService = app(\App\Services\Booking\AppointmentService::class);
        $res = $appointmentService->bookAppointment($bookingPayload, $staff);

        if (($res['success'] ?? false) === true) {
            $appointmentId = $res['data']['id'] ?? ($res['data']['appointment']['id'] ?? null);
            $this->logAction('appointment.walkin_created', "Created walk-in appointment #{$appointmentId} for {$bookingPayload['patient_name']}");
            // Booked at the desk for today: the patient is here, so already arrived in the queue.
            if ($appointmentId && ! empty($bookingPayload['is_walk_in'])) {
                \App\Models\Appointment::withoutGlobalScopes()->whereKey((int) $appointmentId)
                    ->where('queue_status', 'waiting')
                    ->update(['queue_status' => 'checked_in', 'checked_in_at' => now()]);
            }
            if ($appointmentId) {
                \App\Jobs\SendBookingMessageToPatientJob::dispatchForNoAppPatient((int) $appointmentId);
            }
        }

        return $res;
    }

    /**
     * A new patient typed in at reception (no app, or first visit).
     *
     * - National ID is optional; when given it must be valid and fills age, birth date and gender.
     *   An ID that already has a file here → NATIONAL_ID_EXISTS (pick that patient).
     * - Phone is required, except for a child under 16 (by ID or age) who may have none.
     * - One phone can belong to several patients. When the number already has files here,
     *   reception chooses (PHONE_HAS_PATIENTS): one of them, a family member on the same number
     *   (new_patient=family), or the number now belongs to someone else (new_patient=number_moved:
     *   the number is taken off the old files, which then no longer link or get messages).
     * - The number / ID has an app account with no file here: linked when the ID matches;
     *   by phone only after reception confirms it is that person (PHONE_HAS_APP_ACCOUNT, link_account).
     *
     * @return array{success: bool, patient?: \App\Models\Patient}|array<string, mixed>
     */
    private function newWalkInPatientFile(\App\Models\Clinic $clinic, array $input, string $name): array
    {
        $phone = trim((string) ($input['patient_phone'] ?? ''));
        $choice = (string) ($input['new_patient'] ?? '');
        $choice = in_array($choice, ['1', 'true'], true) ? 'family' : $choice;

        $idNumber = \App\Support\NationalId::normalize($input['national_id'] ?? null);
        $parsedId = null;
        if ($idNumber !== '') {
            $parsedId = \App\Support\NationalId::parse($idNumber);
            if (! $parsedId) {
                return ['success' => false, 'status_code' => 422, 'message' => __('الرقم القومي غير صحيح (14 رقماً).')];
            }
        }
        $idHash = $parsedId ? \App\Support\NationalId::hash(\App\Support\NationalId::TYPE_NATIONAL_ID, $idNumber) : null;

        $age = $parsedId ? $parsedId['birth_date']->age
            : (isset($input['patient_age']) && $input['patient_age'] !== '' && $input['patient_age'] !== null ? (int) $input['patient_age'] : null);

        if ($phone === '' && ($age === null || $age >= 16)) {
            return ['success' => false, 'status_code' => 422, 'message' => __('رقم الهاتف مطلوب. يمكن تركه فارغاً لطفل أقل من 16 سنة فقط (اكتب السن أو الرقم القومي).')];
        }

        $row = fn ($p) => [
            'id' => (int) $p->id,
            'name' => (string) $p->name,
            'phone' => (string) $p->phone,
            'age' => $p->age ? (int) $p->age : null,
            'has_app' => $p->global_profile_id !== null,
        ];

        if ($idHash) {
            $sameId = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('national_id_hash', $idHash)->first();
            if ($sameId) {
                return [
                    'success' => false, 'status_code' => 409, 'code' => 'NATIONAL_ID_EXISTS',
                    'message' => __('الرقم القومي ده مسجل لمريض بالعيادة بالفعل. اختره من القائمة.'),
                    'data' => ['patients' => [$row($sameId)]],
                ];
            }
        }

        if ($phone !== '') {
            $onThisPhone = \App\Models\Patient::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('phone', $phone)
                ->orderBy('id')
                ->get(['id', 'name', 'phone', 'age', 'global_profile_id']);
            if ($onThisPhone->isNotEmpty() && ! in_array($choice, ['family', 'number_moved'], true)) {
                return [
                    'success' => false, 'status_code' => 409, 'code' => 'PHONE_HAS_PATIENTS',
                    'message' => __('هذا الرقم مسجل عليه مريض بالعيادة. اختر المريض أو حدد من هو.'),
                    'data' => ['patients' => $onThisPhone->map($row)->values()->all()],
                ];
            }
        }

        // Which app account (if any) this file belongs to.
        $accountId = null;
        if ($choice !== 'family') {
            $account = app(\App\Services\Patient\PatientAccountLinker::class)
                ->accountForNewClinicFile((int) $clinic->id, $choice === 'number_moved' ? null : $phone, $idHash);
            if ($account['profile'] && $account['needs_confirmation']) {
                if (! array_key_exists('link_account', $input) || $input['link_account'] === null || $input['link_account'] === '') {
                    return [
                        'success' => false, 'status_code' => 409, 'code' => 'PHONE_HAS_APP_ACCOUNT',
                        'message' => $account['profile']->isManagedOnly()
                            ? __('هذا المريض مضاف كفرد عائلة على التطبيق. هل هو نفس الشخص؟')
                            : __('هذا الرقم عليه حساب على التطبيق. هل هو نفس المريض؟'),
                        'data' => ['account' => [
                            'name' => (string) $account['profile']->name,
                            'family_label' => $account['profile']->isManagedOnly()
                                ? optional(\App\Support\Family\FamilyAccess::guardianLinksOf((int) $account['profile']->id)->first()?->guardian, fn ($g) => __('تبع :name', ['name' => \Illuminate\Support\Str::before(trim($g->name).' ', ' ')]))
                                : null,
                        ]],
                    ];
                }
                $accountId = filter_var($input['link_account'], FILTER_VALIDATE_BOOLEAN) ? (int) $account['profile']->id : null;
            } elseif ($account['profile']) {
                $accountId = (int) $account['profile']->id;
            }
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinic, $phone, $choice, $name, $age, $parsedId, $idNumber, $accountId) {
            if ($choice === 'number_moved' && $phone !== '') {
                // The old files keep their history but lose the number (kept in notes for the record).
                \App\Models\Patient::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)->where('phone', $phone)->whereNull('global_profile_id')
                    ->get()
                    ->each(function ($old) use ($phone) {
                        $notes = is_array($old->notes) ? $old->notes : [];
                        $notes['old_phone'] = $phone;
                        $old->forceFill(['phone' => null, 'phone_verified_at' => null, 'notes' => $notes])->save();
                    });
            }

            $patient = \App\Models\Patient::create([
                'clinic_id' => $clinic->id,
                'name' => $name !== '' ? $name : __('مريض بالعيادة'),
                'phone' => $phone !== '' ? $phone : null,
                'age' => $age,
                'birth_date' => $parsedId ? $parsedId['birth_date']->toDateString() : null,
                'gender' => $parsedId['gender'] ?? null,
                'global_profile_id' => $accountId,
                'phone_verified_at' => $phone !== '' ? now() : null,
            ] + ($parsedId ? \App\Models\Patient::identityAttributes(\App\Support\NationalId::TYPE_NATIONAL_ID, $idNumber) : []));

            return ['success' => true, 'patient' => $patient];
        });
    }
    /**
     * Mark an appointment as No-Show by clinic staff.
     */
    public function markAppointmentNoShow(int $id): array
    {
        $clinic = $this->getActiveClinic();
        if (! $clinic) {
            return ['success' => false, 'status_code' => 403, 'message' => __('العيادة غير محددة.')];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            $staff = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.')];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clinic, $staff) {
            $appointment = \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['success' => false, 'status_code' => 404, 'message' => __('الموعد المحدد غير موجود أو لا يتبع لهذه العيادة.')];
            }

            if (! in_array($appointment->status, ['confirmed', 'rescheduled'], true)) {
                return ['success' => false, 'status_code' => 422, 'message' => __('يمكن تسجيل الغياب للمواعيد المؤكدة فقط. الحالة الحالية: ').$appointment->status];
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
            return ['success' => false, 'status_code' => 403, 'message' => __('العيادة غير محددة.')];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            $staff = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.')];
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
                return ['success' => false, 'status_code' => 404, 'message' => __('الموعد المحدد غير موجود أو لا يتبع لهذه العيادة.')];
            }

            if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
                return ['success' => false, 'status_code' => 422, 'message' => __('لا يمكن إلغاء موعد مكتمل أو تم إلغاؤه مسبقاً. الحالة الحالية: ').$appointment->status];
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
            return ['success' => false, 'status_code' => 403, 'message' => __('العيادة غير محددة.')];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            $staff = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.')];
        }

        $appointment = \App\Models\Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('id', $id)
            ->first();

        if (! $appointment) {
            return ['success' => false, 'status_code' => 404, 'message' => __('الموعد المحدد غير موجود أو لا يتبع لهذه العيادة.')];
        }

        if (in_array($appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
            return ['success' => false, 'status_code' => 422, 'message' => __('لا يمكن إعادة جدولة موعد بهذه الحالة: ').$appointment->status];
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
            return ['success' => false, 'status_code' => 403, 'message' => __('العيادة غير محددة.')];
        }

        $staff = auth('staff')->user() ?? $this->getActiveDoctor();
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            $staff = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)->first();
        }

        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            return ['success' => false, 'status_code' => 403, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح له.')];
        }

        $branch = \App\Models\Branch::where('id', $branchId)->where('clinic_id', $clinic->id)->first();
        if (! $branch) {
            return ['success' => false, 'status_code' => 404, 'message' => __('الفرع المحدد غير موجود أو لا يتبع لهذه العيادة.')];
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
        $actor = $this->resolvePatientDataActor();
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
            'Saturday' => __('السبت'),
            'Sunday' => __('الأحد'),
            'Monday' => __('الإثنين'),
            'Tuesday' => __('الثلاثاء'),
            'Wednesday' => __('الأربعاء'),
            'Thursday' => __('الخميس'),
            'Friday' => __('الجمعة'),
        ];
        $monthNamesAr = [
            1 => __('يناير'), 2 => __('فبراير'), 3 => __('مارس'), 4 => __('أبريل'),
            5 => __('مايو'), 6 => __('يونيو'), 7 => __('يوليو'), 8 => __('أغسطس'),
            9 => __('سبتمبر'), 10 => __('أكتوبر'), 11 => __('نوفمبر'), 12 => __('ديسمبر'),
        ];

        $monthAppointments = collect();
        if ($clinic && $actor instanceof \Modules\Clinic\Models\ClinicStaff && $this->canManageAppointments($actor, (int) $clinic->id) && class_exists(\App\Models\Appointment::class) && $this->tableExists('appointments')) {
            try {
                $monthAppointments = \App\Models\Appointment::withoutGlobalScopes()
                    ->where(fn ($appointments) => $this->scopeAppointmentsForActor($appointments, $actor, (int) $clinic->id))
                    ->whereBetween('appointment_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                    ->get();
            } catch (\Throwable $e) {
            }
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

        $selectedAppointments = $this->formatAppointmentsForDate($clinic?->id, $selectedDate, $dayNamesAr, $monthNamesAr, $actor);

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
            'branches' => $this->calendarBranches($clinic, $actor),
            'services' => $clinic ? \App\Models\Service::where('clinic_id', $clinic->id)->where('is_active', true)->get() : collect(),
            'doctors' => $clinic && $actor?->staff_type === 'doctor'
                ? collect([$actor])
                : ($clinic ? \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)->where('is_active', true)->where('staff_type', 'doctor')->get() : collect()),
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
        $actor = $this->resolvePatientDataActor();
        try {
            $dateStr = Carbon::parse($request->input('date', Carbon::today()->toDateString()))->toDateString();
        } catch (\Throwable $e) {
            $dateStr = Carbon::today()->toDateString();
        }

        $dayNamesAr = [
            'Saturday' => __('السبت'),
            'Sunday' => __('الأحد'),
            'Monday' => __('الإثنين'),
            'Tuesday' => __('الثلاثاء'),
            'Wednesday' => __('الأربعاء'),
            'Thursday' => __('الخميس'),
            'Friday' => __('الجمعة'),
        ];
        $monthNamesAr = [
            1 => __('يناير'), 2 => __('فبراير'), 3 => __('مارس'), 4 => __('أبريل'),
            5 => __('مايو'), 6 => __('يونيو'), 7 => __('يوليو'), 8 => __('أغسطس'),
            9 => __('سبتمبر'), 10 => __('أكتوبر'), 11 => __('نوفمبر'), 12 => __('ديسمبر'),
        ];

        $appointments = $this->formatAppointmentsForDate($clinic?->id, $dateStr, $dayNamesAr, $monthNamesAr, $actor);

        $carbonDate = Carbon::parse($dateStr);
        $formattedDate = ($dayNamesAr[$carbonDate->format('l')] ?? '').' '.$carbonDate->day.' '.($monthNamesAr[$carbonDate->month] ?? '').' '.$carbonDate->year;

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
    private function formatAppointmentsForDate(?int $clinicId, string $dateStr, array $dayNamesAr, array $monthNamesAr, ?\Modules\Clinic\Models\ClinicStaff $actor = null): array
    {
        if (! $clinicId || ! $actor instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canManageAppointments($actor, $clinicId) || ! class_exists(\App\Models\Appointment::class) || ! $this->tableExists('appointments')) {
            return [];
        }

        try {
            $appointments = \App\Models\Appointment::withoutGlobalScopes()
                ->where(fn ($query) => $this->scopeAppointmentsForActor($query, $actor, $clinicId))
                ->where('appointment_date', $dateStr)
                ->with(['patient', 'branch', 'doctor', 'service', 'videoCall'])
                ->orderBy('start_time', 'asc')
                ->get();

            $list = [];
            foreach ($appointments as $apt) {
                $startTime = $apt->start_time ? Carbon::parse($apt->start_time) : null;
                $timeFormatted = $startTime ? $startTime->format('g:i').' '.($startTime->format('A') === 'AM' ? __('ص') : __('م')) : '';

                $statusLabel = match ($apt->status) {
                    'confirmed' => __('مؤكد'),
                    'pending' => __('معلق (بانتظار الموافقة)'),
                    'completed' => __('مكتمل'),
                    'cancelled' => __('ملغي'),
                    'rejected' => __('مرفوض'),
                    'rescheduled' => __('معاد جدولته'),
                    'no_show' => __('لم يحضر'),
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
                    'video' => __('استشارة فيديو أونلاين'),
                    'home' => __('كشف وزيارة منزلية'),
                    default => __('كشف بالعيادة'),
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
                $paymentLine = $this->staffPaymentLine($apt);

                $list[] = [
                    'id' => $apt->id,
                    'booking_code' => $apt->booking_code,
                    'patient_id' => $apt->patient_id,
                    'patient_name' => $apt->patient?->name ?? __('مريض بالعيادة'),
                    'patient_family_label' => \App\Support\Family\FamilyAccess::guardianLabel($apt->patient),
                    'patient_phone' => \App\Support\Family\FamilyAccess::contactPhone($apt->patient) ?? '',
                    'service_id' => $apt->service_id,
                    'service_name' => $apt->service?->title ?? $apt->service?->name ?? __('كشف واستشارة طبية'),
                    'branch_id' => $apt->branch_id,
                    'branch_name' => $apt->branch?->name ?? __('الفرع الرئيسي'),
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
                    'remaining_amount' => $paymentLine['remaining'],
                    'payment_line' => $paymentLine['text'],
                    'payment_tone' => $paymentLine['tone'],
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
     * What the patient has paid and still owes, for the staff looking at the
     * day's bookings (the reception collects the rest).
     *
     * @return array{text: ?string, tone: string, remaining: float}
     */
    private function staffPaymentLine(object $apt): array
    {
        $egp = fn (float $v): string => __('mobile.backend.common.egp_amount', ['amount' => number_format($v, 0)]);
        $paid = round((float) ($apt->paid_amount ?? 0), 2);
        $remaining = round((float) ($apt->remaining_amount ?? 0), 2);

        if (in_array($apt->status, ['cancelled', 'rejected'], true)) {
            return ['text' => null, 'tone' => 'muted', 'remaining' => 0.0];
        }
        if ($apt->payment_status === 'partial_paid' && $remaining > 0) {
            return [
                'text' => __($apt->deposit_amount !== null ? 'mobile.backend.staff_payment.deposit_owes' : 'mobile.backend.staff_payment.part_owes', [
                    'paid' => $egp($paid),
                    'remaining' => $egp($remaining),
                ]),
                'tone' => 'amber',
                'remaining' => $remaining,
            ];
        }
        if ($apt->payment_status === 'paid' && $paid > 0) {
            return ['text' => __('mobile.backend.staff_payment.paid_full', ['paid' => $egp($paid)]), 'tone' => 'emerald', 'remaining' => 0.0];
        }

        $due = max(0.0, round(($apt instanceof \Modules\Appointment\Models\Appointment ? app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($apt) : (float) ($apt->service?->price ?? 0)) - (float) ($apt->coupon_discount ?? 0), 2));
        if ($due > 0 && ($apt->payment_method ?? 'cash') === 'cash') {
            return ['text' => __('mobile.backend.staff_payment.cash_due', ['amount' => $egp($due)]), 'tone' => 'amber', 'remaining' => $due];
        }

        return ['text' => null, 'tone' => 'muted', 'remaining' => 0.0];
    }

    private function calendarBranches(?Clinic $clinic, ?\Modules\Clinic\Models\ClinicStaff $actor): \Illuminate\Support\Collection
    {
        if (! $clinic || ! $actor instanceof \Modules\Clinic\Models\ClinicStaff || ! $this->canManageAppointments($actor, (int) $clinic->id)) {
            return collect();
        }

        $query = \App\Models\Branch::where('clinic_id', $clinic->id)->where('status', 'active');
        if ($actor->staff_type === 'doctor' || $actor->branch_id || $actor->branches()->exists()) {
            $actor->loadMissing('branches');
            $branchIds = $actor->branches->modelKeys();
            if ($branchIds === [] && $actor->branch_id) {
                $branchIds = [(int) $actor->branch_id];
            }
            if ($branchIds === [] && $actor->staff_type === 'doctor') {
                $branchIds = $actor->schedules()->whereNotNull('branch_id')->distinct()->pluck('branch_id')->all();
            }
            $query->whereIn('id', $branchIds);
        }

        return $query->get();
    }

    /** Resolve the authenticated clinic actor without falling back to another doctor. */
    /**
     * Reception's walk-in search: this clinic's registered patients by name or phone (same
     * access as the patients screen), so a patient who already has the app is picked, not retyped.
     */
    public function searchWalkInPatients(string $term): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $clinicId = (int) ($clinic?->id ?? 0);
        $term = trim($term);
        if (! $clinicId || ! $actor || mb_strlen($term) < 2 || ! $this->canReadPatientData($actor, $clinicId)) {
            return [];
        }

        $query = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinicId);
        if ($actor->staff_type === 'doctor') {
            app(\Modules\Patient\Services\DoctorPatientAccessService::class)->scopePatientsForDoctor($query, $actor, $clinicId);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->where('name', 'LIKE', $like)->orWhere('phone', 'LIKE', $like))
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'phone', 'age', 'global_profile_id'])
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'phone' => (string) $p->phone,
                'age' => $p->age ? (int) $p->age : null,
                'has_app' => $p->global_profile_id !== null,
            ])
            ->all();
    }

    private function resolvePatientDataActor(): ?\Modules\Clinic\Models\ClinicStaff
    {
        $staff = auth()->guard('staff')->user();
        if ($staff instanceof \Modules\Clinic\Models\ClinicStaff) {
            return $staff;
        }

        $requestUser = request()->user();
        if ($requestUser instanceof \Modules\Clinic\Models\ClinicStaff) {
            return $requestUser;
        }

        return null;
    }

    private function canReadPatientData(\Modules\Clinic\Models\ClinicStaff $staff, int $clinicId): bool
    {
        if ((int) $staff->clinic_id !== $clinicId || ! $staff->is_active) {
            return false;
        }

        if ($staff->staff_type === 'doctor') {
            return $staff->kyc_status === 'approved';
        }

        return $staff->hasPermission('view_patients') || $staff->hasPermission('manage_patients');
    }

    private function canManageAppointments(\Modules\Clinic\Models\ClinicStaff $staff, int $clinicId): bool
    {
        if ((int) $staff->clinic_id !== $clinicId || ! $staff->is_active) {
            return false;
        }

        if ($staff->staff_type === 'doctor') {
            return $staff->kyc_status === 'approved';
        }

        return $staff->hasPermission('manage_appointments')
            || $staff->hasPermission('confirm_appointments')
            || $staff->hasPermission('check_in_patient')
            || $staff->hasPermission('manage_clinic_settings');
    }

    private function canViewClinicFinance(\Modules\Clinic\Models\ClinicStaff $staff, int $clinicId): bool
    {
        if ((int) $staff->clinic_id !== $clinicId || ! $staff->is_active) {
            return false;
        }

        if ($staff->staff_type === 'doctor') {
            return $staff->kyc_status === 'approved';
        }

        return $staff->hasPermission('view_payments')
            || $staff->hasPermission('manage_billing')
            || $staff->hasPermission('manage_clinic_settings');
    }

    /** Scope appointment records to a doctor's care assignments or a staff member's branch. */
    private function scopeAppointmentsForActor(\Illuminate\Database\Eloquent\Builder $query, \Modules\Clinic\Models\ClinicStaff $actor, int $clinicId): \Illuminate\Database\Eloquent\Builder
    {
        if ($actor->staff_type === 'doctor') {
            return app(\Modules\Patient\Services\DoctorPatientAccessService::class)
                ->scopeAppointmentsForDoctor($query, $actor, $clinicId);
        }

        $query->where('clinic_id', $clinicId);
        $actor->loadMissing('branches');
        $branchIds = $actor->branches->modelKeys();
        if ($branchIds === [] && $actor->branch_id) {
            $branchIds = [(int) $actor->branch_id];
        }
        if ($branchIds !== []) {
            $query->whereIn('branch_id', $branchIds);
        }

        return $query;
    }

    /**
     * Retrieve patient directory data with stats and filtering (Section 6).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getPatientDirectoryData(array $filters = []): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        $stats = [
            'total_registered' => 0,
            'no_appointments' => 0,
            'new_this_week' => 0,
            'with_appointments' => 0,
        ];

        if (! $clinicId || ! $actor || ! $this->canReadPatientData($actor, $clinicId)
            || ! $this->tableExists('patients')) {
            return [
                'clinic_id' => $clinicId,
                'clinic_name' => $clinic?->name ?? __('العيادة'),
                'doctor_name' => $actor?->name ?? __('الطبيب'),
                'stats' => $stats,
                'filters' => $filters,
                'patients' => [],
                'total_count' => 0,
            ];
        }

        $baseQuery = \App\Models\Patient::withoutGlobalScopes()
            ->where('clinic_id', $clinicId);

        if ($doctor) {
            $access->scopePatientsForDoctor($baseQuery, $doctor, $clinicId);
        }

        $appointmentScope = function ($query) use ($access, $doctor, $clinicId): void {
            if ($doctor) {
                $access->scopeAppointmentsForDoctor($query, $doctor, $clinicId);
            } else {
                $query->where('clinic_id', $clinicId);
            }
        };

        // Compute overall stats before tab and search filtering
        $stats['total_registered'] = (clone $baseQuery)->count();
        $stats['no_appointments'] = (clone $baseQuery)->whereDoesntHave('appointments', $appointmentScope)->count();
        $stats['new_this_week'] = (clone $baseQuery)->where('created_at', '>=', now()->subDays(7))->count();
        $stats['with_appointments'] = (clone $baseQuery)->whereHas('appointments', $appointmentScope)->count();

        $query = (clone $baseQuery)->withCount(['appointments' => $appointmentScope]);

        // Apply Tab Filter
        $tabFilter = $filters['filter'] ?? 'all';
        if ($tabFilter === 'no_appointments') {
            $query->whereDoesntHave('appointments', $appointmentScope);
        } elseif ($tabFilter === 'has_appointments') {
            $query->whereHas('appointments', $appointmentScope);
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

        if (! empty($patientIds) && $this->tableExists('appointments')) {
            // Fetch only the newest appointment row per patient instead of the
            // full history of every patient on the page (page-size bounded).
            $newestRows = \App\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->whereIn('patient_id', $patientIds)
                ->when($doctor, fn ($appointments) => $access->scopeAppointmentsForDoctor($appointments, $doctor, $clinicId))
                // booking_code is computed from id + appointment_date (model accessor), not a column.
                ->select('id', 'patient_id', 'branch_id', 'appointment_date', 'start_time', 'status')
                ->orderByDesc('appointment_date')
                ->orderByDesc('start_time')
                ->orderByDesc('id')
                ->get()
                ->groupBy('patient_id')
                ->map(fn ($rows) => $rows->first());

            $newestIds = $newestRows->pluck('id')->all();
            $latestRows = collect();
            if ($newestIds !== []) {
                $latestRows = \App\Models\Appointment::withoutGlobalScopes()
                    ->with(['branch:id,name'])
                    ->whereKey($newestIds)
                    ->get()
                    ->groupBy('patient_id');
            }

            $statusLabels = [
                'pending' => __('قيد الانتظار'),
                'confirmed' => __('مؤكد'),
                'rejected' => __('مرفوض'),
                'rescheduled' => __('معاد جدولته'),
                'cancelled' => __('ملغي'),
                'completed' => __('مكتمل'),
                'no_show' => __('لم يحضر'),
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
                    'branch_name' => $latest->branch?->name ?? __('الفرع الرئيسي'),
                ];
            }
        }

        $oneWeekAgo = now()->subDays(7);
        $formattedPatients = $patients->map(function (\App\Models\Patient $p) use ($latestAppointments, $oneWeekAgo) {
            $isNew = $p->created_at ? $p->created_at->greaterThanOrEqualTo($oneWeekAgo) : false;
            $hasAppointments = (int) $p->appointments_count > 0;
            $joinedVia = $p->global_profile_id ? __('كود QR / مساحة العمل') : __('تسجيل مباشر');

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
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor_name' => $actor->name,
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
                'clinic_name' => $clinic?->name ?? __('العيادة'),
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
                    'title' => $n->data['title'] ?? __('إشعار إداري'),
                    'body' => $n->data['message'] ?? '',
                    'time' => $n->created_at?->format('Y/m/d H:i') ?? '',
                    'unread' => $n->read_at === null,
                    'icon' => $n->data['icon'] ?? 'notifications',
                    'color' => $n->data['color'] ?? 'primary',
                    'action_url' => $n->data['action_url'] ?? route('mobile.doctor-admin.dashboard'),
                    'action_label' => $n->data['action_label'] ?? __('عرض'),
                ];
            });

        $unreadCount = $staff->unreadNotifications()->count();

        return [
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor_name' => $staff->name ?? $this->getActiveDoctorName(),
        ];
    }

    // =========================================================================
    // 1. E-Prescriptions Management
    // =========================================================================

    /**
     * Get prescriptions archive and listing for active clinic.
     *
     * @return array<string, mixed>
     */
    public function getPrescriptionsListData(?\Illuminate\Http\Request $request = null): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        $query = \App\Models\Prescription::query()
            ->with(['patient', 'doctor'])
            ->where('clinic_id', $clinicId);
        if ($doctor) {
            $access->scopePrescriptionsForDoctor($query, $doctor, $clinicId);
            $query->whereHas('patient', fn ($patients) => $access->scopePatientsForDoctor($patients, $doctor, $clinicId));
        } elseif (! $actor || ! $clinicId || ! $this->canReadPatientData($actor, $clinicId)) {
            $query->whereRaw('1 = 0');
        }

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

        // Bounded window: the whole prescription history was hydrated on every
        // screen load; the newest 100 rows cover the visible list and search
        // filters, and the summary counters below stay exact.
        $prescriptions = $query->latest('prescription_date')->latest('id')->limit(100)->get()->map(function ($rx) {
            return [
                'id' => $rx->id,
                'code' => 'RX-'.$rx->id, // same number the patient sees
                'title' => $rx->title,
                'patient_id' => $rx->patient_id,
                'patient_name' => $rx->patient?->name ?? __('مريض غير محدد'),
                'patient_family_label' => \App\Support\Family\FamilyAccess::guardianLabel($rx->patient),
                'patient_phone' => \App\Support\Family\FamilyAccess::contactPhone($rx->patient) ?? '',
                'doctor_name' => $rx->doctor?->name ?? __('طبيب العيادة'),
                'date' => $rx->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->translatedFormat('d F Y') : __('غير محدد'),
                'raw_date' => $rx->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->format('Y-m-d') : null,
                'is_refillable' => (bool) $rx->is_refillable,
                'refills_allowed' => (int) $rx->refills_allowed,
                'refills_used' => (int) $rx->refills_used,
                'refills_remaining' => max(0, (int) $rx->refills_allowed - (int) $rx->refills_used),
                'notes' => $rx->readableNotes(),
                'medications_count' => $rx->medicationsCount(),
                'file_url' => $rx->file_url,
                // A photo or file the patient uploaded, not a prescription the clinic wrote.
                'is_patient_upload' => $rx->source === 'patient_upload',
            ];
        });

        $summaryQuery = \App\Models\Prescription::query()->where('clinic_id', $clinicId);
        if ($doctor) {
            $access->scopePrescriptionsForDoctor($summaryQuery, $doctor, $clinicId);
            $summaryQuery->whereHas('patient', fn ($patients) => $access->scopePatientsForDoctor($patients, $doctor, $clinicId));
        } elseif (! $actor || ! $clinicId || ! $this->canReadPatientData($actor, $clinicId)) {
            $summaryQuery->whereRaw('1 = 0');
        }
        $totalCount = (clone $summaryQuery)->count();
        $refillableCount = (clone $summaryQuery)->where('is_refillable', true)->count();
        $thisMonthCount = (clone $summaryQuery)
            ->whereMonth('prescription_date', now()->month)
            ->whereYear('prescription_date', now()->year)
            ->count();

        return [
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor_name' => $actor?->name ?? __('الطبيب'),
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
     * @return array<string, mixed>
     */
    public function getCreatePrescriptionData(?int $patientId = null): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        $patients = \App\Models\Patient::query()
            ->where('clinic_id', $clinicId)
            ->select('id', 'name', 'phone', 'gender', 'birth_date', 'notes')
            ->orderBy('name')
            ->when($doctor, fn ($query) => $access->scopePatientsForDoctor($query, $doctor, $clinicId))
            ->when(! $doctor, fn ($query) => $query->whereRaw('1 = 0'))
            ->get()
            ->map(function ($p) {
                $notes = is_array($p->notes) ? $p->notes : (json_decode((string) $p->notes, true) ?: []);
                $allergies = $notes['allergies'] ?? null;
                $allergiesStr = is_array($allergies) ? implode(__('، '), $allergies) : (string) ($allergies ?? '');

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
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor' => $doctor,
            'doctor_name' => $doctor?->name ?? __('الطبيب'),
            'patients' => $patients,
            'selected_patient' => $selectedPatient,
            'today_date' => now()->format('Y-m-d'),
        ];
    }

    /**
     * Store new electronic prescription.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function storePrescription(array $input): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $doctorId = $doctor?->id;
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        if (! $clinicId || ! $doctor || ! $this->canReadPatientData($doctor, $clinicId)) {
            return ['success' => false, 'status_code' => 403, 'message' => __('إصدار الروشتات متاح للطبيب المعالج فقط.')];
        }

        $patientId = (int) ($input['patient_id'] ?? 0);
        $patientQuery = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId);
        $access->scopePatientsForDoctor($patientQuery, $doctor, $clinicId);
        $patient = $patientQuery->first();
        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المريض المحدد غير مسجل في هذه العيادة.'),
            ];
        }

        $title = trim($input['title'] ?? __('روشتة علاجية واستشارة طبية'));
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
                    $line = "{$itemNum}. ".trim($med['name']);
                    if (! empty($med['dose'])) {
                        $line .= " ({$med['dose']})";
                    }
                    if (! empty($med['frequency'])) {
                        $line .= " - {$med['frequency']}";
                    }
                    if (! empty($med['duration'])) {
                        $line .= __(' لمدة :duration', ['duration' => $med['duration']]);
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
            $notesContent = $notesContent ? ($notesContent."\n\nملاحظات الطبيب: ".trim($input['general_notes'])) : trim($input['general_notes']);
        }

        $relativeDir = "prescriptions/{$clinicId}/{$patientId}";
        $timestamp = now()->format('Ymd_His');
        $random = \Illuminate\Support\Str::random(6);
        $fileName = "rx_digital_{$patientId}_{$timestamp}_{$random}.html";
        $relativeFilePath = "{$relativeDir}/{$fileName}";

        $doctorSpecialty = $doctor?->specialty ?? $clinic?->specialty?->name ?? 'استشارات طبية متخصصة';
        $clinicName = e($clinic?->name ?? 'العيادة التخصصية');
        $doctorName = e($doctor?->name ?? 'طبيب العيادة');
        // Names are often saved with "د." already: add it only when missing.
        $doctorTitle = preg_match('/^\s*(د\.|دكتور|Dr\.?\s)/iu', $doctor?->name ?? '') ? $doctorName : 'د. '.$doctorName;
        $patientName = e($patient->name ?? 'المريض');
        $patientAge = e($patient->age ? $patient->age.' سنة' : 'غير مسجل');
        $patientPhone = e($patient->phone ?? '-');
        $safeTitle = e($title);
        // The medicines are in the table above, so the notes box holds only the doctor's notes.
        $safeNotes = nl2br(e(trim((string) ($input['general_notes'] ?? ''))));
        $notesBox = $safeNotes !== ''
            ? "<div style=\"margin-top: 16px; background: #f8fafc; border-radius: 10px; padding: 12px 16px; font-size: 13px;\"><strong>ملاحظات وتوصيات:</strong><br>{$safeNotes}</div>"
            : '';

        $medsRows = '';
        if (! empty($medications)) {
            foreach ($medications as $idx => $med) {
                $num = $idx + 1;
                $mName = e($med['name'] ?? '');
                $mDose = e($med['dose'] ?? '-');
                $mFreq = e($med['frequency'] ?? ($med['instructions'] ?? '-'));
                $mDur = e($med['duration'] ?? '-');
                $mInstr = ! empty($med['instructions']) && ! empty($med['frequency'])
                    ? "<div style='color: #64748b; font-size: 12px; margin-top: 2px;'>".e($med['instructions']).'</div>'
                    : '';
                $medsRows .= "
                <tr style='border-bottom: 1px solid #e2e8f0;'>
                    <td style='padding: 10px 14px; font-weight: 700; color: #1e293b; text-align: right;'>{$num}</td>
                    <td style='padding: 10px 14px; font-weight: 800; color: #0f172a; text-align: right;'>{$mName}</td>
                    <td style='padding: 10px 14px; color: #334155; text-align: right;'>{$mDose} - {$mFreq} ({$mDur}){$mInstr}</td>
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
                <p style="margin: 4px 0 0; color: #64748b; font-size: 13px;">الطبيب المعالج: {$doctorTitle} ({$doctorSpecialty})</p>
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
        {$notesBox}
        <div style="margin-top: 24px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #f1f5f9; padding-top: 12px;">
            وثيقة طبية رسمية صادرة إلكترونياً من العيادة وتغني عن الوصفة الورقية.
        </div>
    </div>
</body>
</html>
HTML;

        try {
            // Same private storage the download reads from (Cloudflare when it is switched on).
            $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
            $storageConfig->applyRuntimeConfig();
            $stored = \Illuminate\Support\Facades\Storage::disk($storageConfig->privateDisk())->put($relativeFilePath, $html);
            if (! $stored) {
                throw new \RuntimeException(__('تعذر حفظ ملف الروشتة.'));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Unable to store digital prescription file', ['exception' => $e->getMessage()]);

            return ['success' => false, 'status_code' => 500, 'message' => __('تعذر حفظ ملف الروشتة.')];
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

            return $rx;
        });

        // In-app card plus a push to the patient's phone, once the prescription is saved.
        try {
            app(\Modules\Notification\Services\PushNotificationService::class)
                ->notifyPrescriptionIssued($prescription->loadMissing('doctor:id,name'));
        } catch (\Throwable $e) {
            report($e);
        }

        $this->logAction('create_prescription', 'إصدار روشتة طبية جديدة للمريض: '.$patient->name, $prescription);

        return [
            'success' => true,
            'status_code' => 201,
            'prescription' => $prescription,
            'message' => __('تم إصدار الروشتة الطبية الإلكترونية وتوثيقها بملف المريض بنجاح.'),
        ];
    }

    // =========================================================================
    // 2. Patient Clinical File (EMR Viewer)
    // =========================================================================

    /**
     * Get comprehensive Electronic Medical Record (EMR) for a patient.
     *
     * @return array<string, mixed>
     */
    public function getPatientEmrData(int $patientId): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        if (! $clinicId || ! $actor || ! $this->canReadPatientData($actor, $clinicId)) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('الملف الطبي غير متاح.'),
            ];
        }

        $patientQuery = \App\Models\Patient::with(['globalProfile'])
            ->where('clinic_id', $clinicId)
            ->where('id', $patientId);
        if ($doctor) {
            $access->scopePatientsForDoctor($patientQuery, $doctor, $clinicId);
        }
        $patient = $patientQuery->first();

        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المريض غير مسجل في هذه العيادة.'),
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

        $bloodType = $notes['blood_type'] ?? $notes['blood_group'] ?? ($gp?->blood_type ?? __('غير محدد'));
        $emergency = $notes['emergency_contact'] ?? [
            'relation' => $gp?->emergency_contact_name ?? __('غير مسجل'),
            'phone' => $gp?->emergency_contact_phone ?? __('غير مسجل'),
        ];

        // Fetch Visit & Appointments History
        $appointmentsQuery = \App\Models\Appointment::with(['doctor', 'branch'])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId);
        if ($doctor) {
            $access->scopeAppointmentsForDoctor($appointmentsQuery, $doctor, $clinicId);
        }
        $appointments = $appointmentsQuery
            ->orderBy('appointment_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get()
            ->map(function ($appt) {
                return [
                    'id' => $appt->id,
                    'code' => $appt->booking_code,
                    'date' => $appt->appointment_date ? \Carbon\Carbon::parse($appt->appointment_date)->translatedFormat('d F Y') : __('غير محدد'),
                    'time' => $appt->start_time ? substr((string) $appt->start_time, 0, 5) : '',
                    'status' => $appt->status,
                    'status_label' => match ($appt->status) {
                        'completed' => __('مكتملة'),
                        'confirmed' => __('مؤكدة'),
                        'pending' => __('معلقة'),
                        'cancelled', 'rejected' => __('ملغاة'),
                        'rescheduled' => __('معاد جدولته'),
                        'no_show' => __('لم يحضر'),
                        default => $appt->status,
                    },
                    'doctor_name' => $appt->doctor?->name ?? __('طبيب العيادة'),
                    'branch_name' => $appt->branch?->name ?? __('الفرع الرئيسي'),
                    'notes' => $appt->notes,
                ];
            });

        // Fetch Prescriptions
        $prescriptionsQuery = \App\Models\Prescription::with('doctor')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId);
        if ($doctor) {
            $access->scopePrescriptionsForDoctor($prescriptionsQuery, $doctor, $clinicId);
        }
        $prescriptions = $prescriptionsQuery
            ->latest('prescription_date')
            ->get()
            ->map(function ($rx) {
                return [
                    'id' => $rx->id,
                    'title' => $rx->title,
                    'date' => $rx->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->translatedFormat('d F Y') : __('غير محدد'),
                    'notes' => $rx->readableNotes(),
                    'is_refillable' => (bool) $rx->is_refillable,
                    'refills_used' => (int) $rx->refills_used,
                    'refills_allowed' => (int) $rx->refills_allowed,
                    'doctor_name' => $rx->doctor?->name ?? __('طبيب العيادة'),
                ];
            });

        // Fetch Lab Reports
        $labReports = collect();
        if ($this->tableExists('lab_reports')) {
            $labReportsQuery = \Modules\Patient\Models\LabReport::query()
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId);
            if ($doctor) {
                $access->scopeLabReportsForDoctor($labReportsQuery, $doctor, $clinicId);
            }
            $labReports = $labReportsQuery->latest()
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'date' => $r->report_date ? \Carbon\Carbon::parse($r->report_date)->translatedFormat('d F Y') : __('غير محدد'),
                    'status' => $r->status ?? __('جاهز'),
                    'file_url' => $r->file_url,
                ]);
        }

        $familyMembers = $this->tableExists('patient_dependents')
            ? \Modules\Patient\Models\PatientDependent::where('clinic_id', $clinicId)
                ->where('patient_id', $patient->id)
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'relationship' => $m->relationship ?: __('تابع'),
                    'age' => $m->age !== null ? $m->age.__(' سنة') : __('غير مسجل'),
                    'blood_type' => $m->blood_type,
                    'medical_notes' => $m->medical_notes,
                ])->values()->all()
            : [];

        $careInstructions = is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [];
        if ($doctor) {
            $careInstructions = array_values(array_filter($careInstructions, fn ($item) => is_array($item) && (int) ($item['doctor_id'] ?? 0) === (int) $doctor->id));
        }

        return [
            'success' => true,
            'status_code' => 200,
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor_name' => $actor->name,
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'gender' => $patient->gender ?? __('غير محدد'),
                'gender_label' => $patient->gender === 'female' ? __('أنثى') : ($patient->gender === 'male' ? __('ذكر') : __('غير محدد')),
                'age' => $patient->age ? ($patient->age.__(' سنة')) : ($patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->age.__(' سنة') : __('غير محدد')),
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
            'care_instructions' => $careInstructions,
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
     * @return array<string, mixed>
     */
    public function getRefillRequestsData(?\Illuminate\Http\Request $request = null): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        $query = \App\Models\MedicationRefillRequest::query()
            ->with(['patient', 'prescription.doctor', 'reviewedBy'])
            ->where('clinic_id', $clinicId);
        if ($doctor) {
            $query->whereHas('prescription', fn ($prescriptions) => $prescriptions
                ->where('clinic_id', $clinicId)
                ->where('doctor_id', $doctor->id));
            $query->whereHas('patient', fn ($patients) => $access->scopePatientsForDoctor($patients, $doctor, $clinicId));
        } elseif (! $actor || ! $clinicId || ! $this->canReadPatientData($actor, $clinicId)) {
            $query->whereRaw('1 = 0');
        }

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
                'patient_name' => $req->patient?->name ?? __('مريض غير مسجل'),
                'patient_family_label' => \App\Support\Family\FamilyAccess::guardianLabel($req->patient),
                'patient_phone' => \App\Support\Family\FamilyAccess::contactPhone($req->patient) ?? '',
                'prescription_id' => $req->prescription_id,
                'prescription_title' => $rx?->title ?? __('روشتة علاجية'),
                'prescription_date' => $rx?->prescription_date ? \Carbon\Carbon::parse($rx->prescription_date)->translatedFormat('d F Y') : __('غير محدد'),
                'refills_used' => (int) ($rx?->refills_used ?? 0),
                'refills_allowed' => (int) ($rx?->refills_allowed ?? 0),
                'refills_remaining' => max(0, (int) ($rx?->refills_allowed ?? 0) - (int) ($rx?->refills_used ?? 0)),
                'delivery_method' => $req->delivery_method,
                'delivery_method_ar' => $req->delivery_method === 'delivery' ? __('توصيل للمنزل') : __('استلام من مقر العيادة'),
                'delivery_address' => $req->delivery_address,
                'patient_note' => $req->patient_note,
                'status' => $req->status,
                'status_ar' => match ($req->status) {
                    'pending' => __('قيد الانتظار والمراجعة'),
                    'approved' => __('تمت الموافقة'),
                    'rejected' => __('مرفوض - يتطلب كشفاً جديداً'),
                    default => $req->status,
                },
                'reviewed_by_name' => $req->reviewedBy?->name,
                'reviewed_at' => $req->reviewed_at ? \Carbon\Carbon::parse($req->reviewed_at)->translatedFormat('d F Y H:i') : null,
                'review_note' => $req->review_note,
                'created_at' => $req->created_at ? $req->created_at->translatedFormat('d F Y H:i') : '',
            ];
        });

        $summaryQuery = \App\Models\MedicationRefillRequest::query()->where('clinic_id', $clinicId);
        if ($doctor) {
            $summaryQuery->whereHas('prescription', fn ($prescriptions) => $prescriptions
                ->where('clinic_id', $clinicId)
                ->where('doctor_id', $doctor->id));
            $summaryQuery->whereHas('patient', fn ($patients) => $access->scopePatientsForDoctor($patients, $doctor, $clinicId));
        } elseif (! $actor || ! $clinicId || ! $this->canReadPatientData($actor, $clinicId)) {
            $summaryQuery->whereRaw('1 = 0');
        }
        $pendingCount = (clone $summaryQuery)->where('status', 'pending')->count();
        $approvedCount = (clone $summaryQuery)->where('status', 'approved')->count();
        $rejectedCount = (clone $summaryQuery)->where('status', 'rejected')->count();

        return [
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor_name' => $actor?->name ?? __('الطبيب'),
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
     * @return array<string, mixed>
     */
    public function approveRefillRequest(int $requestId, ?string $doctorNote = null): array
    {
        $clinic = $this->getActiveClinic();
        $staff = $this->resolvePatientDataActor();
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $staff, $requestId, $doctorNote, $access) {
            $refill = \App\Models\MedicationRefillRequest::where('clinic_id', $clinicId)
                ->where('id', $requestId)
                ->lockForUpdate()
                ->first();

            if (! $refill) {
                return ['success' => false, 'status_code' => 404, 'message' => __('طلب إعادة الصرف غير موجود.')];
            }

            if ($refill->status !== 'pending') {
                return ['success' => false, 'status_code' => 422, 'message' => __('تم البت في هذا الطلب مسبقاً.')];
            }

            $prescription = \App\Models\Prescription::where('clinic_id', $clinicId)
                ->where('id', $refill->prescription_id)
                ->lockForUpdate()
                ->first();

            if (! $prescription) {
                return ['success' => false, 'status_code' => 404, 'message' => __('الروشتة المرتبطة غير موجودة.')];
            }

            if (! $staff || ($staff->staff_type === 'doctor'
                && ((int) $prescription->doctor_id !== (int) $staff->id
                    || ! $access->canAccessPatient($staff, $clinicId, (int) $refill->patient_id)))
                || ($staff->staff_type !== 'doctor' && ! $staff->hasPermission('manage_patients'))) {
                return ['success' => false, 'status_code' => 404, 'message' => __('طلب إعادة الصرف غير متاح.')];
            }

            if ((int) $prescription->refills_used >= (int) $prescription->refills_allowed) {
                return ['success' => false, 'status_code' => 422, 'message' => __('تم استنفاد كافة مرات تكرار الصرف المسموحة لهذه الروشتة.')];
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
                if ($this->tableExists('mobile_patient_notifications')) {
                    \Modules\Notification\Models\MobilePatientNotification::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $refill->patient_id,
                        'type' => 'refill_approved',
                        'reference_type' => 'medication_refill_request',
                        'reference_id' => $refill->id,
                        'title' => 'تمت الموافقة على تجديد الروشتة ✅',
                        'message' => 'وافق الطبيب على إعادة صرف دواء ('.($prescription->title).'). الروشتة جاهزة للصرف الآن.',
                        'action_url' => route('mobile.profile.prescriptions'),
                        'action_label' => 'عرض الروشتة',
                        'icon' => 'check_circle',
                        'color' => 'emerald',
                    ]);
                }
            } catch (\Throwable $e) {
            }

            $this->logAction('approve_refill', 'الموافقة على طلب تكرار صرف الروشتة #'.$prescription->id.' للمريض #'.$refill->patient_id, $refill);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تمت الموافقة على طلب إعادة صرف الدواء وتحديث السجل بنجاح.'),
            ];
        });
    }

    /**
     * Reject medication refill request and require a new consultation.
     *
     * @return array<string, mixed>
     */
    public function rejectRefillRequest(int $requestId, ?string $reason = null): array
    {
        $clinic = $this->getActiveClinic();
        $staff = $this->resolvePatientDataActor();
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($clinicId, $staff, $requestId, $reason, $access) {
            $refill = \App\Models\MedicationRefillRequest::where('clinic_id', $clinicId)
                ->where('id', $requestId)
                ->lockForUpdate()
                ->first();

            if (! $refill) {
                return ['success' => false, 'status_code' => 404, 'message' => __('طلب إعادة الصرف غير موجود.')];
            }

            if ($refill->status !== 'pending') {
                return ['success' => false, 'status_code' => 422, 'message' => __('تم البت في هذا الطلب مسبقاً.')];
            }

            $prescription = \App\Models\Prescription::where('clinic_id', $clinicId)
                ->where('id', $refill->prescription_id)
                ->first();

            if (! $prescription) {
                return ['success' => false, 'status_code' => 404, 'message' => __('الروشتة المرتبطة غير موجودة.')];
            }

            if (! $staff || ($staff->staff_type === 'doctor'
                && ((int) $prescription->doctor_id !== (int) $staff->id
                    || ! $access->canAccessPatient($staff, $clinicId, (int) $refill->patient_id)))
                || ($staff->staff_type !== 'doctor' && ! $staff->hasPermission('manage_patients'))) {
                return ['success' => false, 'status_code' => 404, 'message' => __('طلب إعادة الصرف غير متاح.')];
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
                if ($this->tableExists('mobile_patient_notifications')) {
                    \Modules\Notification\Models\MobilePatientNotification::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $refill->patient_id,
                        'type' => 'refill_rejected',
                        'reference_type' => 'medication_refill_request',
                        'reference_id' => $refill->id,
                        'title' => 'اعتذار عن تكرار الدواء - مطلوب كشف جديد ⚠️',
                        'message' => 'أفاد الطبيب بضرورة إجراء كشف سريري جديد لتقييم الحالة قبل صرف الدواء. السبب: '.$rejectReason,
                        'action_url' => route('mobile.booking'),
                        'action_label' => 'حجز موعد كشف',
                        'icon' => 'calendar_add_on',
                        'color' => 'amber',
                    ]);
                }
            } catch (\Throwable $e) {
            }

            $this->logAction('reject_refill', 'رفض طلب تكرار الصرف #'.$requestId.' ومطالبة المريض بكشف جديد', $refill);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم رفض طلب التكرار بنجاح وتوجيه المريض لحجز موعد كشف جديد.'),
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
        $clinicId = (int) ($clinic?->id ?? 0);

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
            $code = $ref['referral_code'] ?? ('REF'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT));

            $totalPointsDistributed += $points;
            $totalSuccessfulReferrals += $successCount;

            $referralList[] = [
                'patient_id' => $p->id,
                'patient_name' => $p->name,
                'patient_phone' => $p->phone,
                'referral_code' => $code,
                'points' => $points,
                'cash_value' => ($points * (float) ($settings['point_cash_value'] ?? 0.5)).__(' ج.م'),
                'successful_referrals' => $successCount,
                'last_activity' => $p->updated_at ? $p->updated_at->translatedFormat('d F Y') : __('حديث'),
            ];
        }

        // Sort by highest points / referrals
        usort($referralList, fn ($a, $b) => $b['points'] <=> $a['points']);

        return [
            'clinic_name' => $clinic?->name ?? __('العيادة'),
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
     * @param  array<string, mixed>  $input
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
            'message' => __('تم حفظ وتحديث إعدادات برنامج الإحالة والمكافآت بنجاح.'),
        ];
    }

    /**
     * Adjust referral points for a specific patient.
     *
     * @return array<string, mixed>
     */
    public function adjustPatientReferralPoints(int $patientId, int $points, string $reason): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        if (! $actor || ! $clinicId || ! $this->canReadPatientData($actor, $clinicId)
            || ($actor->staff_type !== 'doctor' && ! $actor->hasPermission('manage_patients'))) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بتعديل رصيد هذا المريض.')];
        }

        $patientQuery = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId);
        if ($actor->staff_type === 'doctor') {
            $access->scopePatientsForDoctor($patientQuery, $actor, $clinicId);
        }
        $patient = $patientQuery->first();
        if (! $patient) {
            return ['success' => false, 'status_code' => 404, 'message' => __('المريض غير مسجل بالعيادة.')];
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
            'message' => __('تم تحديث رصيد نقاط المريض بنجاح (الرصيد الحالي: :new_points نقطة).', ['new_points' => $newPoints]),
        ];
    }

    // =========================================================================
    // 5. Clinic Payment Methods (Section 6)
    // =========================================================================

    /**
     * Get clinic payment methods and the doctor's Paymob status.
     *
     * @return array<string, mixed>
     */
    public function getClinicPaymentMethodsData(): array
    {
        $clinic = $this->getActiveClinic();
        $doctor = $this->getActiveDoctor();
        $clinicId = (int) ($clinic?->id ?? 0);

        $defaultMethods = [
            'card_enabled' => true,
            'vodafone_cash_enabled' => true,
            'cash_on_arrival_enabled' => true,
        ];

        $paymentMethods = $this->getClinicState('clinic_payment_methods', $defaultMethods);

        // Only expose non-secret status for this authenticated doctor's own account.
        $gateway = null;
        if ($doctor && $this->tableExists('clinic_payment_gateways')) {
            $gateway = \Modules\Payment\Models\ClinicPaymentGateway::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('clinic_staff_id', $doctor->id)
                ->where('gateway_name', 'paymob')
                ->first();
        }

        $balanceData = $this->getElectronicBalanceData($clinicId);

        return [
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor_name' => $doctor?->name ?? $this->getActiveDoctorName(),
            'methods' => $paymentMethods,
            'balance' => $balanceData,
            'gateway' => [
                'name' => 'Paymob',
                'is_active' => (bool) ($gateway?->is_active ?? false),
                'is_configured' => (bool) ($gateway?->isConfigured() ?? false),
                'test_verified_at' => $gateway?->test_verified_at?->toIso8601String(),
            ],
        ];
    }

    /**
     * Save which payment methods patients may use.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function saveClinicPaymentMethods(array $input): array
    {
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 0);

        $methods = [
            // An unchecked switch is simply not sent, so missing means off.
            'card_enabled' => (bool) ($input['card_enabled'] ?? false),
            'vodafone_cash_enabled' => (bool) ($input['vodafone_cash_enabled'] ?? false),
            'cash_on_arrival_enabled' => (bool) ($input['cash_on_arrival_enabled'] ?? false),
        ];

        if (! $methods['card_enabled'] && ! $methods['vodafone_cash_enabled'] && ! $methods['cash_on_arrival_enabled']) {
            return [
                'success' => false,
                'methods' => $methods,
                'message' => __('يجب أن تبقى وسيلة دفع واحدة على الأقل مفعلة للمرضى.'),
            ];
        }

        $this->setClinicState('clinic_payment_methods', $methods);

        $this->logAction('update_payment_methods', 'تحديث إعدادات وسائل الدفع ومستحقات العيادة');

        return [
            'success' => true,
            'methods' => $methods,
            'message' => __('تم حفظ إعدادات وسائل الدفع ومستحقات العيادة بنجاح.'),
        ];
    }

    // =========================================================================
    // 6. Online Payments Summary
    // =========================================================================

    /**
     * Totals of online and cash payments. Online money goes from Paymob straight to the doctor, so nothing is held or withdrawn here.
     *
     * @return array<string, mixed>
     */
    public function getElectronicBalanceData(?int $clinicId = null): array
    {
        $clinic = $this->getActiveClinic();
        $targetClinicId = (int) ($clinicId ?? $clinic?->id ?? 0);

        $currencyUnit = ($clinic?->currency === 'SAR') ? __('ر.س') : __('ج.م');
        $formatNumber = static fn (float $num): string => number_format($num, 2);

        $totalElectronicRevenue = 0.0;
        $totalCashRevenue = 0.0;
        $totalRefunded = 0.0;

        if ($this->tableExists('payments')) {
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
            } catch (\Throwable $e) {
            }
        }

        if ($totalElectronicRevenue == 0.0 && $this->tableExists('appointments')) {
            try {
                $totalElectronicRevenue = (float) \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->where('payment_status', 'paid')
                    ->where('payment_method', '!=', 'cash')
                    ->where('payment_method', '!=', 'cash_on_arrival')
                    ->sum('paid_amount');
            } catch (\Throwable $e) {
            }
        }

        if ($totalCashRevenue == 0.0 && $this->tableExists('appointments')) {
            try {
                $totalCashRevenue = (float) \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $targetClinicId)
                    ->where('payment_status', 'paid')
                    ->whereIn('payment_method', ['cash', 'cash_on_arrival'])
                    ->sum('paid_amount');
            } catch (\Throwable $e) {
            }
        }

        $netElectronicRevenue = max(0.0, $totalElectronicRevenue - $totalRefunded);
        $totalDirectRevenue = $totalElectronicRevenue + $totalCashRevenue;
        $netDirectRevenue = max(0.0, $totalDirectRevenue - $totalRefunded);


        return [
            'settlement_mode' => 'direct_merchant',
            'settlement_notice' => __('المدفوعات الإلكترونية تدخل مباشرة في حساب Paymob/المصرفي الخاص بالعيادة، والمدفوعات النقدية تُحصل مباشرة في خزينة الاستقبال.'),
            'total_electronic_revenue' => $totalElectronicRevenue,
            'total_electronic_revenue_formatted' => $formatNumber($totalElectronicRevenue).' '.$currencyUnit,
            'total_cash_revenue' => $totalCashRevenue,
            'total_cash_revenue_formatted' => $formatNumber($totalCashRevenue).' '.$currencyUnit,
            'total_direct_revenue' => $totalDirectRevenue,
            'total_direct_revenue_formatted' => $formatNumber($totalDirectRevenue).' '.$currencyUnit,
            'net_direct_revenue' => $netDirectRevenue,
            'net_direct_revenue_formatted' => $formatNumber($netDirectRevenue).' '.$currencyUnit,
            'net_electronic_revenue' => $netElectronicRevenue,
            'net_electronic_revenue_formatted' => $formatNumber($netElectronicRevenue).' '.$currencyUnit,
            'currency_unit' => $currencyUnit,
        ];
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
        $clinicId = (int) ($clinic?->id ?? 0);

        $certificates = collect();
        if ($doctor && $this->tableExists('doctor_certificates')) {
            $certificates = $doctor->certificates()->orderByDesc('year')->get();
        }

        $awards = collect();
        if ($doctor && $this->tableExists('doctor_awards')) {
            $awards = $doctor->awards()->orderByDesc('year')->get();
        }

        return [
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'clinic_id' => $clinicId,
            'doctor' => [
                'id' => $doctor?->id,
                'name' => $doctor?->name ?? $this->getActiveDoctorName(),
                'name_en' => $doctor?->name_en,
                'title' => $doctor?->title ?? $this->getActiveDoctorTitle(),
                'title_en' => $doctor?->title_en,
                'specialty' => $doctor?->specialty ?? $this->getActiveDoctorSpecialty(),
                'specialty_en' => $doctor?->specialty_en,
                'experience_years' => $this->getActiveDoctorExperienceYears(),
                'featured_certificate' => $doctor?->featured_certificate,
                'featured_certificate_en' => $doctor?->featured_certificate_en,
                'bio' => $doctor?->bio ?? '',
                'bio_en' => $doctor?->bio_en,
                'memberships' => $doctor?->memberships ?? '',
                'memberships_en' => $doctor?->memberships_en,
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
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function updateDoctorCredentials(array $input): array
    {
        $doctor = $this->getActiveDoctor();
        if (! $doctor) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('لم يتم العثور على حساب الطبيب المرتبط بالعيادة.'),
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

        foreach ([
            'name_en' => 'name_en',
            'title_en' => 'title_en',
            'specialty_en' => 'specialty_en',
            'featured_certificate_en' => 'featured_certificate_en',
            'bio_en' => 'bio_en',
            'memberships_en' => 'memberships_en',
        ] as $inputKey => $column) {
            if (array_key_exists($inputKey, $input)) {
                $updateData[$column] = LocalizationSanitizer::nullableString(
                    is_scalar($input[$inputKey]) ? trim(strip_tags((string) $input[$inputKey])) : null
                );
            }
        }

        $doctor->update($updateData);
        $this->logAction('doctor.credentials_updated', 'Updated doctor credentials and experience', $doctor);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم حفظ وتحديث المؤهلات والبيانات المهنية للطبيب بنجاح.'),
            'doctor' => $doctor->fresh(),
        ];
    }

    /**
     * Store new academic certificate for active doctor.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function storeDoctorCertificate(array $input): array
    {
        $doctor = $this->getActiveDoctor();
        if (! $doctor) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('لم يتم العثور على حساب الطبيب.'),
            ];
        }

        $name = trim((string) ($input['name'] ?? ''));
        $institution = trim((string) ($input['institution'] ?? ''));
        $year = (int) ($input['year'] ?? date('Y'));
        $nameEn = LocalizationSanitizer::nullableString(isset($input['name_en']) && is_scalar($input['name_en']) ? (string) $input['name_en'] : null);
        $institutionEn = LocalizationSanitizer::nullableString(isset($input['institution_en']) && is_scalar($input['institution_en']) ? (string) $input['institution_en'] : null);

        if (empty($name) || empty($institution) || $year < 1950 || $year > ((int) date('Y') + 5)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('يرجى إدخال اسم الشهادة، والجهة المانحة، وسنة الحصول عليها بشكل صحيح.'),
            ];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($doctor, $name, $nameEn, $institution, $institutionEn, $year) {
            $cert = \App\Models\DoctorCertificate::create([
                'clinic_id' => $doctor->clinic_id,
                'clinic_staff_id' => $doctor->id,
                'name' => $name,
                'name_en' => $nameEn,
                'institution' => $institution,
                'institution_en' => $institutionEn,
                'year' => $year,
            ]);

            $this->logAction('doctor.certificate_created', "Added certificate '{$name}' for doctor", $cert);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => __('تم إضافة الشهادة الأكاديمية بنجاح إلى ملف الطبيب.'),
                'data' => $cert,
            ];
        });
    }

    /**
     * Delete an academic certificate owned by active doctor.
     *
     * @return array<string, mixed>
     */
    public function deleteDoctorCertificate(int $id): array
    {
        $doctor = $this->getActiveDoctor();
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 0);

        $cert = \App\Models\DoctorCertificate::where('clinic_id', $clinicId)->find($id);
        if (! $cert) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('الشهادة المحددة غير موجودة.'),
            ];
        }

        $cert->delete();
        $this->logAction('doctor.certificate_deleted', "Deleted certificate #{$id}", $doctor);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم حذف الشهادة بنجاح.'),
        ];
    }

    /**
     * Store new medical award or honor for active doctor.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function storeDoctorAward(array $input): array
    {
        $doctor = $this->getActiveDoctor();
        if (! $doctor) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('لم يتم العثور على حساب الطبيب.'),
            ];
        }

        $title = trim((string) ($input['title'] ?? ''));
        $organization = trim((string) ($input['organization'] ?? ''));
        $year = (int) ($input['year'] ?? date('Y'));
        $titleEn = LocalizationSanitizer::nullableString(isset($input['title_en']) && is_scalar($input['title_en']) ? (string) $input['title_en'] : null);
        $organizationEn = LocalizationSanitizer::nullableString(isset($input['organization_en']) && is_scalar($input['organization_en']) ? (string) $input['organization_en'] : null);

        if (empty($title) || empty($organization) || $year < 1950 || $year > ((int) date('Y') + 5)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('يرجى إدخال مسمى الجائزة، والجهة المانحة، وسنة التكريم بشكل صحيح.'),
            ];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($doctor, $title, $titleEn, $organization, $organizationEn, $year) {
            $award = \App\Models\DoctorAward::create([
                'clinic_id' => $doctor->clinic_id,
                'clinic_staff_id' => $doctor->id,
                'title' => $title,
                'title_en' => $titleEn,
                'organization' => $organization,
                'organization_en' => $organizationEn,
                'year' => $year,
            ]);

            $this->logAction('doctor.award_created', "Added award '{$title}' for doctor", $award);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => __('تم إضافة الجائزة أو التكريم الطبي بنجاح.'),
                'data' => $award,
            ];
        });
    }

    /**
     * Delete a medical award owned by active doctor.
     *
     * @return array<string, mixed>
     */
    public function deleteDoctorAward(int $id): array
    {
        $doctor = $this->getActiveDoctor();
        $clinic = $this->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? 0);

        $award = \App\Models\DoctorAward::where('clinic_id', $clinicId)->find($id);
        if (! $award) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('الجائزة المحددة غير موجودة.'),
            ];
        }

        $award->delete();
        $this->logAction('doctor.award_deleted', "Deleted award #{$id}", $doctor);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم حذف الجائزة بنجاح.'),
        ];
    }

    // =========================================================================
    // 8. Patient Diet & Care Instructions Management
    // =========================================================================

    /**
     * Get patient diet and care instructions manager data.
     *
     * @return array<string, mixed>
     */
    public function getPatientDietInstructionsData(int $patientId): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        $patientQuery = \App\Models\Patient::with('globalProfile')
            ->where('clinic_id', $clinicId)
            ->where('id', $patientId);
        if ($doctor) {
            $access->scopePatientsForDoctor($patientQuery, $doctor, $clinicId);
        } elseif (! $actor || ! $clinicId || ! $this->canReadPatientData($actor, $clinicId)) {
            $patientQuery->whereRaw('1 = 0');
        }
        $patient = $patientQuery->first();

        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المريض غير مسجل في هذه العيادة.'),
            ];
        }

        $notes = is_array($patient->notes) ? $patient->notes : [];
        $instructions = is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [];
        if ($doctor) {
            $instructions = array_values(array_filter($instructions, fn ($item) => is_array($item) && (int) ($item['doctor_id'] ?? 0) === (int) $doctor->id));
        }

        $categories = ['الحمية والتغذية', 'النشاط البدني', 'الأدوية والمكملات', 'نمط الحياة والوقاية'];

        return [
            'success' => true,
            'clinic_name' => $clinic?->name ?? __('العيادة'),
            'doctor_name' => $actor?->name ?? __('الطبيب'),
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'age' => $patient->age ? ($patient->age.__(' سنة')) : __('غير محدد'),
                'gender_label' => $patient->gender === 'female' ? __('أنثى') : ($patient->gender === 'male' ? __('ذكر') : __('غير محدد')),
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
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function storePatientDietInstruction(int $patientId, array $input): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        if (! $clinicId || ! $doctor || ! $this->canReadPatientData($doctor, $clinicId)) {
            return ['success' => false, 'status_code' => 403, 'message' => __('التوجيهات الطبية متاحة للطبيب المعالج فقط.')];
        }

        $patientQuery = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId);
        $access->scopePatientsForDoctor($patientQuery, $doctor, $clinicId);
        $patient = $patientQuery->first();
        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المريض غير موجود بالعيادة.'),
            ];
        }

        $title = trim((string) ($input['title'] ?? ''));
        $summary = trim((string) ($input['summary'] ?? ''));
        $category = trim((string) ($input['category'] ?? 'الحمية والتغذية'));

        if (empty($title)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('يرجى كتابة عنوان التوجيه أو النصيحة الطبية.'),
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

        if (empty($tips) && ! empty($summary)) {
            $tips = [$summary];
        }

        $color = in_array($input['color'] ?? '', ['emerald', 'blue', 'purple', 'amber', 'rose'], true) ? $input['color'] : 'emerald';
        $icon = match ($category) {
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
            'doctor_id' => (int) $doctor->id,
            'category' => $category,
            'category_en' => \App\Support\LocalizationSanitizer::nullableString($input['category_en'] ?? null),
            'title' => $title,
            'title_en' => \App\Support\LocalizationSanitizer::nullableString($input['title_en'] ?? null),
            'summary' => $summary,
            'summary_en' => \App\Support\LocalizationSanitizer::nullableString($input['summary_en'] ?? null),
            'tips' => $tips,
            'tips_en' => $this->normalizeLocalizedList($input['tips_en'] ?? null),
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
                'message' => __('تم حفظ التوجيهات الطبية والغذائية في ملف المريض بنجاح.'),
                'data' => $newItem,
            ];
        });
    }

    /**
     * Delete a care instruction from patient medical file.
     *
     * @return array<string, mixed>
     */
    public function deletePatientDietInstruction(int $patientId, string $instructionId): array
    {
        $clinic = $this->getActiveClinic();
        $actor = $this->resolvePatientDataActor();
        $doctor = $actor?->staff_type === 'doctor' ? $actor : null;
        $clinicId = (int) ($clinic?->id ?? 0);
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);

        if (! $clinicId || ! $doctor || ! $this->canReadPatientData($doctor, $clinicId)) {
            return ['success' => false, 'status_code' => 403, 'message' => __('حذف التوجيهات الطبية متاح للطبيب المعالج فقط.')];
        }

        $patientQuery = \App\Models\Patient::where('clinic_id', $clinicId)->where('id', $patientId);
        $access->scopePatientsForDoctor($patientQuery, $doctor, $clinicId);
        $patient = $patientQuery->first();
        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المريض غير مسجل في هذه العيادة.'),
            ];
        }

        $notes = is_array($patient->notes) ? $patient->notes : [];
        $existing = is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [];

        $filtered = array_values(array_filter($existing, fn ($item) => ! (is_array($item)
                && ($item['id'] ?? '') === $instructionId
                && (int) ($item['doctor_id'] ?? 0) === (int) $doctor->id)));

        if (count($filtered) === count($existing)) {
            return ['success' => false, 'status_code' => 404, 'message' => __('التوجيه الطبي غير موجود أو غير متاح.')];
        }

        $notes['care_instructions'] = $filtered;
        $patient->notes = $notes;
        $patient->save();

        $this->logAction('patient.care_instruction_deleted', "Deleted care instruction '{$instructionId}' for patient #{$patientId}", $patient);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم حذف التوجيه الطبي من ملف المريض بنجاح.'),
        ];
    }

    /**
     * Retrieve single-record clinic policy or info page data for Section 6 management.
     *
     * @return array<string, mixed>
     */
    public function getClinicPolicyPageData(string $type): array
    {
        $clinic = $this->getActiveClinic();
        $staff = auth('staff')->user() ?? request()->user() ?? $this->getActiveDoctor();

        if (! $clinic) {
            return [
                'clinic_id' => null,
                'clinic_name' => null,
                'doctor_name' => null,
                'type' => $type,
                'title' => \Modules\Clinic\Models\ClinicPolicy::getDefaultTitle($type),
                'content' => '',
                'meta' => [],
                'updated_at' => null,
                'updated_by' => null,
                'can_edit' => false,
                'api_token' => null,
            ];
        }

        $this->ensurePolicyTenantConnection($clinic);

        $policy = \Modules\Clinic\Models\ClinicPolicy::getOrCreatePolicy((int) $clinic->id, $type, $clinic);
        $policy->load('updatedBy:id,name,staff_type');

        $canEdit = $this->canStaffManagePolicies($staff);
        $apiToken = $this->resolveStaffApiToken($staff, (int) $clinic->id);

        return [
            'id' => $policy->id,
            'clinic_id' => $clinic->id,
            'clinic_name' => $clinic->name,
            'doctor_name' => $clinic->doctor_name,
            'type' => $policy->type,
            'title' => $policy->title,
            'content' => $policy->content,
            'meta' => is_array($policy->meta) ? $policy->meta : (\Modules\Clinic\Models\ClinicPolicy::getDefaultMeta($type, $clinic) ?? []),
            'updated_at' => $policy->updated_at?->format('Y-m-d h:i A'),
            'updated_at_iso' => $policy->updated_at?->toIso8601String(),
            'updated_by' => $policy->updatedBy ? [
                'id' => $policy->updatedBy->id,
                'name' => $policy->updatedBy->name,
                'staff_type' => $policy->updatedBy->staff_type,
            ] : null,
            'can_edit' => $canEdit,
            'api_token' => $apiToken,
        ];
    }

    /**
     * Update the single clinic policy/info record inside a transaction.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function updateClinicPolicyPageData(string $type, array $validated): array
    {
        $clinic = $this->getActiveClinic();
        $staff = auth('staff')->user() ?? request()->user() ?? $this->getActiveDoctor();

        if (! $clinic) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('تعذر العثور على بيانات العيادة.'),
            ];
        }

        if (! $this->canStaffManagePolicies($staff)) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => __('ليس لديك صلاحية لإدارة وتعديل هذه الصفحة.'),
            ];
        }

        $this->ensurePolicyTenantConnection($clinic);

        $policy = \Illuminate\Support\Facades\DB::transaction(function () use ($clinic, $type, $validated, $staff) {
            $existing = \Modules\Clinic\Models\ClinicPolicy::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('type', $type)
                ->first();

            $attributes = [
                'title' => ! empty($validated['title'])
                    ? trim((string) $validated['title'])
                    : ($existing?->title ?? \Modules\Clinic\Models\ClinicPolicy::getDefaultTitle($type)),
                'updated_by_staff_id' => $staff?->id,
            ];

            if ($type === \Modules\Clinic\Models\ClinicPolicy::TYPE_CONTACT) {
                $existingMeta = is_array($existing?->meta) ? $existing->meta : [];
                $attributes['meta'] = array_merge($existingMeta, [
                    'email' => trim((string) ($validated['email'] ?? '')),
                    'phone' => trim((string) ($validated['phone'] ?? '')),
                    'address' => trim((string) ($validated['address'] ?? '')),
                    'whatsapp' => isset($validated['whatsapp']) ? trim((string) $validated['whatsapp']) : ($existingMeta['whatsapp'] ?? ''),
                    'working_hours' => isset($validated['working_hours']) ? trim((string) $validated['working_hours']) : ($existingMeta['working_hours'] ?? ''),
                    'google_maps_url' => isset($validated['google_maps_url']) ? trim((string) $validated['google_maps_url']) : ($existingMeta['google_maps_url'] ?? ''),
                ]);
                $attributes['content'] = isset($validated['content']) && trim((string) $validated['content']) !== ''
                    ? trim((string) $validated['content'])
                    : ($existing?->content ?? \Modules\Clinic\Models\ClinicPolicy::getDefaultContent($type, $clinic));
            } else {
                $attributes['content'] = trim((string) ($validated['content'] ?? ''));
            }

            $policy = \Modules\Clinic\Models\ClinicPolicy::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'type' => $type,
                ],
                $attributes
            );

            $userName = $staff?->name ?? ($staff?->staff_type === 'doctor' ? __('طبيب العيادة') : __('طاقم العمل'));
            app(ActivityLogService::class)->log(
                $clinic->id,
                'clinic_policy.updated.'.$type,
                __('تم تحديث صفحة (:type) للعيادة \':name\' بواسطة [:user_name].', ['type' => $type, 'name' => $clinic->name, 'user_name' => $userName]),
                $policy,
                $staff ? get_class($staff) : null,
                $staff?->id
            );

            return $policy;
        });

        $policy->load('updatedBy:id,name,staff_type');

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم حفظ التعديلات بنجاح.'),
            'data' => $this->getClinicPolicyPageData($type),
        ];
    }

    private function ensurePolicyTenantConnection(Clinic $clinic): void
    {
        if (app()->runningUnitTests() || ! config('tenancy.multi_database', true) || config('database.default') === 'sqlite') {
            return;
        }

        try {
            $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
            $tenantManager->setTenant($clinic);
            if ($clinic->getDatabaseName()) {
                $tenantManager->switchDatabase($clinic->getDatabaseName());
            }
        } catch (\Throwable) {
        }
    }

    private function canStaffManagePolicies($staff): bool
    {
        if (! $staff instanceof \Modules\Clinic\Models\ClinicStaff || ! $staff->is_active) {
            return false;
        }

        if ($staff->staff_type === 'doctor') {
            return true;
        }

        if (method_exists($staff, 'hasPermission')) {
            return $staff->hasPermission('manage_terms_and_policies')
                || $staff->hasPermission('manage_clinic_settings');
        }

        return false;
    }

    private function resolveStaffApiToken($staff, int $clinicId): ?string
    {
        $apiToken = session('doctor_admin_api_token') ?? session('auth_token');
        if (! $apiToken && $staff && method_exists($staff, 'createToken')) {
            try {
                $token = $staff->createToken('doctor_admin_token', ['guard:clinic_staff', 'clinic:'.$clinicId]);
                $apiToken = $token->plainTextToken;
                session(['doctor_admin_api_token' => $apiToken]);
            } catch (\Throwable) {
            }
        }

        return $apiToken;
    }
}
