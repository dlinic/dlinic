<?php

namespace App\Support;

use Illuminate\Support\Str;
use Modules\Clinic\Models\ClinicStaff;

/**
 * Which clinic-panel (mobile doctor-admin) screens a staff member may open.
 *
 * Doctors open everything. Secretaries, nurses and other staff open a screen only
 * when their role has one of the permissions listed for it. Screens not listed
 * here are closed to them.
 *
 * EnsureDoctorAdminAccess enforces the older groups itself and uses this map for
 * the screens it did not cover; views use it to hide links the user cannot open.
 */
class DoctorAdminAccess
{
    private const PREFIX = 'mobile.doctor-admin.';

    private const PREFIXES = ['mobile.doctor-admin.', 'clinic.'];

    private const CLINIC_SETTINGS = 'manage_clinic_settings';

    /**
     * Route-name patterns (after "mobile.doctor-admin." or "clinic.") => permission keys.
     * An empty list means any active staff member of the clinic.
     *
     * @var array<string, list<string>>
     */
    private const MAP = [
        // Open to every staff member.
        'dashboard*' => [],
        'notifications*' => [],
        'password.force*' => [],
        'locale*' => [],
        'logout*' => [],

        // Same rules the middleware already enforces.
        'staff*' => ['manage_staff', self::CLINIC_SETTINGS],
        'roles*' => ['manage_staff', self::CLINIC_SETTINGS],
        'broadcast*' => ['manage_notifications'],
        'chat*' => ['manage_chat'],
        'service-categories*' => ['manage_services', self::CLINIC_SETTINGS],
        'services*' => ['manage_services', self::CLINIC_SETTINGS],
        'coupons*' => ['manage_coupons'],
        'pending-approvals*' => ['manage_appointments', 'confirm_appointments', 'check_in_patient', self::CLINIC_SETTINGS],
        'calendar*' => ['manage_appointments', 'confirm_appointments', 'check_in_patient', self::CLINIC_SETTINGS],
        'appointments.*' => ['manage_appointments', 'confirm_appointments', 'check_in_patient', self::CLINIC_SETTINGS],
        'queue*' => ['manage_appointments', 'confirm_appointments', 'check_in_patient', self::CLINIC_SETTINGS],
        'prescriptions*' => ['manage_prescriptions', 'prescribe_medications', self::CLINIC_SETTINGS],
        // Medical records: only with the medical-records permission (listed before 'patients*').
        'patients.emr*' => [\App\Support\MedicalRecordsPermission::KEY],
        'patients.diet-instructions*' => [\App\Support\MedicalRecordsPermission::KEY],
        'patients*' => ['view_patients', 'manage_patients', 'join_video_calls', 'manage_appointments', self::CLINIC_SETTINGS],
        'video-calls*' => ['view_patients', 'manage_patients', 'join_video_calls', 'manage_appointments', self::CLINIC_SETTINGS],
        'telehealth*' => ['view_patients', 'manage_patients', 'join_video_calls', 'manage_appointments', self::CLINIC_SETTINGS],
        'payment-methods*' => ['view_payments', 'manage_billing', self::CLINIC_SETTINGS],
        'revenue-report*' => ['view_payments', 'manage_billing', self::CLINIC_SETTINGS],
        'finance*' => ['view_payments', 'manage_billing', self::CLINIC_SETTINGS],
        'payments*' => ['view_payments', 'manage_billing', self::CLINIC_SETTINGS],
        'qa*' => ['manage_chat', self::CLINIC_SETTINGS],
        'analytics*' => ['view_analytics', 'manage_reports', self::CLINIC_SETTINGS],
        'subscription*' => ['manage_subscriptions'],
        'terms*' => ['manage_terms_and_policies', self::CLINIC_SETTINGS],
        'refund-policy*' => ['manage_terms_and_policies', self::CLINIC_SETTINGS],
        'privacy-policy*' => ['manage_terms_and_policies', self::CLINIC_SETTINGS],
        'contact-us*' => ['manage_terms_and_policies', self::CLINIC_SETTINGS],
        'about-us*' => ['manage_terms_and_policies', self::CLINIC_SETTINGS],

        // Screens the middleware used to close to every non-doctor.
        'settings*' => [self::CLINIC_SETTINGS],
        'branding*' => [self::CLINIC_SETTINGS],
        'clinic-profile*' => [self::CLINIC_SETTINGS],
        'features-toggle*' => [self::CLINIC_SETTINGS, 'manage_staff'],
        'doctor-certificates*' => [self::CLINIC_SETTINGS],
        'doctor-awards*' => [self::CLINIC_SETTINGS],
        'schedules*' => ['manage_branch_schedule', 'view_own_schedule', self::CLINIC_SETTINGS],
        'stories*' => ['manage_media', self::CLINIC_SETTINGS],
        'videos-upload*' => ['manage_media', self::CLINIC_SETTINGS],
        'video-categories*' => ['manage_media', self::CLINIC_SETTINGS],
        'media-likers*' => ['manage_media', self::CLINIC_SETTINGS],
        'lab-reports*' => [\App\Support\MedicalRecordsPermission::KEY],
    ];

    /**
     * Permission keys for a route name, [] when open to all staff, null when the
     * screen is not listed (closed to non-doctors).
     *
     * @return list<string>|null
     */
    public static function permissionsFor(?string $routeName): ?array
    {
        if (! $routeName) {
            return null;
        }

        $name = null;
        foreach (self::PREFIXES as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                $name = substr($routeName, strlen($prefix));
                break;
            }
        }

        if ($name === null) {
            return null;
        }

        foreach (self::MAP as $pattern => $permissions) {
            if (Str::is($pattern, $name)) {
                return $permissions;
            }
        }

        return null;
    }

    public static function allows(mixed $staff, ?string $routeName): bool
    {
        if (! $staff instanceof ClinicStaff || ! $staff->is_active) {
            return false;
        }
        if ($staff->staff_type === 'doctor') {
            return true;
        }

        $permissions = self::permissionsFor($routeName);
        if ($permissions === null) {
            return false;
        }
        if ($permissions === []) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($staff->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Writing or deleting a patient's diet instructions is the doctor's alone, as the
     * service already enforces; other staff only read them.
     */
    public static function canWriteDietInstructions(mixed $staff = null): bool
    {
        $staff ??= auth('staff')->user() ?? auth('clinic_web')->user();

        return $staff instanceof ClinicStaff && $staff->is_active && $staff->staff_type === 'doctor';
    }

    /**
     * For views: can the signed-in staff member open this screen?
     */
    public static function canOpen(string $routeName): bool
    {
        if (! str_starts_with($routeName, self::PREFIX)) {
            $routeName = self::PREFIX.$routeName;
        }

        return self::allows(auth('staff')->user(), $routeName);
    }

    /**
     * For clinic web portal views: can the signed-in staff member open this web screen?
     */
    public static function canOpenWeb(string $screen): bool
    {
        $routeName = str_starts_with($screen, 'clinic.') ? $screen : 'clinic.'.$screen;
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();

        return self::allows($staff, $routeName);
    }
}
