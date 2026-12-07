<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientProfileService
{
    /**
     * Get patient complete profile summary and medical details.
     *
     * @return array<string, mixed>
     */
    public function getPatientProfile(?Request $request = null): array
    {
        $request = $request ?? request();

        /** @var Patient|null $patient */
        $patient = auth('patient')->user() ?? auth()->user();
        if (! $patient instanceof Patient && ! $patient instanceof \Modules\Patient\Models\Patient) {
            $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        }

        if ($request->attributes->get('clinicflows_preview_patient')) {
            $patient = null;
        } elseif (! $patient instanceof Patient && ! $patient instanceof \Modules\Patient\Models\Patient) {
            $patient = null;
        }

        // Resolve Active Clinic
        $clinicId = $patient?->clinic_id
            ?? $request->query('clinic_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id');

        $clinic = null;
        if ($clinicId) {
            $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();
        }

        if (! $clinic && $patient?->clinic) {
            $clinic = $patient->clinic;
        }

        // Never fall back to a doctor from another clinic. The clinic profile
        // is the safe fallback until a scoped staff record exists.
        $doctor = $clinic?->id
            ? \App\Models\ClinicStaff::where('clinic_id', $clinic->id)
                ->where('staff_type', 'doctor')
                ->first()
            : null;

        // Prefer the doctor explicitly configured for the active clinic when a
        // staff record has not been provisioned yet. This keeps authenticated
        // workspace responses tenant-correct without falling back to another
        // clinic's doctor or a hard-coded identity.
        $doctorName = $doctor?->localized('name')
            ?? $clinic?->localized('doctor_name')
            ?? __('mobile.backend.common.clinic_doctor_fallback');
        $specialty = $doctor?->localized('specialty')
            ?? $clinic?->specialty?->localized('name')
            ?? __('mobile.backend.common.specialized_consultations_fallback');

        // Calculate dynamic appointment visits
        $patientId = $patient?->id;
        $completedVisits = 0;
        $totalVisits = 0;

        if ($patientId) {
            // Cancelled / rejected bookings are not visits.
            $totalVisits = Appointment::where('patient_id', $patientId)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->count();
            $completedVisits = Appointment::where('patient_id', $patientId)
                ->where('status', 'completed')
                ->count();
        }

        $displayVisits = $completedVisits > 0 ? $completedVisits : $totalVisits;

        $patientNotes = is_array($patient?->notes) ? $patient->notes : [];

        $prescriptionCount = $patient?->prescriptions()->count() ?? 0;
        $labReportCount = $patient?->labReports()->count() ?? 0;
        $familyCount = $patientId
            ? Patient::where('clinic_id', $patient?->clinic_id)->where('notes->family_head_id', $patientId)->count()
                + (\Illuminate\Support\Facades\Schema::hasTable('patient_dependents')
                    ? \Modules\Patient\Models\PatientDependent::where('clinic_id', $patient?->clinic_id)->where('patient_id', $patientId)->count()
                    : 0)
            : 0;
        $bloodReadings = is_array($patientNotes['blood_pressure_readings'] ?? null) ? $patientNotes['blood_pressure_readings'] : [];
        $latestReading = collect($bloodReadings)->filter(fn ($reading) => is_array($reading) && isset($reading['systolic'], $reading['diastolic']))
            ->sortByDesc(fn ($reading) => $reading['created_at'] ?? '')->first();
        $patientName = $patient?->name;
        $patientPhone = $patient?->phone;
        $patientEmail = $patient?->email ?? $patient?->globalProfile?->email;
        $fileNumber = $patientId ? '#'.str_pad((string) $patientId, 4, '0', STR_PAD_LEFT) : null;
        $ageValue = $patient?->age ?? $patient?->globalProfile?->age;
        $ageText = $ageValue ? __('mobile.backend.common.years_count', ['years' => $ageValue]) : null;
        $gender = $patient?->gender ?? ($patient?->globalProfile?->gender ?? null);

        return [
            'id' => $patientId,
            'clinic_name' => $clinic?->localized('name'),
            'doctor_name' => $doctorName,
            'name' => $patientName,
            'phone' => $patientPhone,
            'email' => $patientEmail,
            'file_number' => $fileNumber,
            'avatar_url' => $patientNotes['avatar_url'] ?? null,
            'blood_type' => $patientNotes['blood_type'] ?? null,
            'age' => $ageText,
            'gender' => $gender,
            'height' => $patientNotes['height'] ?? null,
            'weight' => $patientNotes['weight'] ?? null,
            'city' => $patientNotes['city'] ?? null,
            'emergency_contact' => $patientNotes['emergency_contact'] ?? null,
            'chronic_diseases' => $patientNotes['chronic_diseases'] ?? [],
            'allergies' => $patientNotes['allergies'] ?? [],
            'active_doctor' => [
                'name' => $doctorName,
                'specialty' => $specialty,
                'workspace_count' => $patient?->clinic_id ? 1 : 0,
            ],
            'quick_stats' => [
                [
                    'label' => __('mobile.backend.profile.stat_visits'),
                    'value' => (string) $displayVisits,
                    'unit' => __('mobile.backend.profile.unit_visits'),
                    'status' => $completedVisits > 0
                        ? __('mobile.backend.profile.visits_recorded')
                        : ($totalVisits ? __('mobile.backend.profile.bookings_recorded') : __('mobile.backend.profile.no_visits_recorded')),
                    'color' => 'blue',
                ],
                [
                    'label' => __('mobile.backend.profile.stat_rx'),
                    'value' => (string) $prescriptionCount,
                    'unit' => __('mobile.backend.profile.unit_rx'),
                    'status' => $prescriptionCount ? __('mobile.backend.profile.rx_recorded') : __('mobile.backend.profile.no_rx_recorded'),
                    'color' => 'emerald',
                ],
                [
                    'label' => __('mobile.backend.profile.stat_reports'),
                    'value' => (string) $labReportCount,
                    'unit' => __('mobile.backend.profile.unit_files'),
                    'status' => $labReportCount ? __('mobile.backend.profile.reports_recorded') : __('mobile.backend.profile.no_reports_recorded'),
                    'color' => 'purple',
                ],
            ],
            'stats' => [
                'active_prescriptions' => $prescriptionCount,
                'lab_reports' => $labReportCount,
                'family_members' => $familyCount,
                'loyalty_points' => (int) ($patientNotes['loyalty_points'] ?? 0),
                'insurance_provider' => $patientNotes['insurance']['provider'] ?? null,
                'referral_points' => (int) ($patientNotes['referral']['total_points'] ?? 0),
                'latest_blood_pressure' => $latestReading ? $latestReading['systolic'].'/'.$latestReading['diastolic'] : __('mobile.backend.profile.no_reading'),
            ],
        ];
    }

    /**
     * Resolve localized clinic terms, privacy policy and clinic identity for the patient hub.
     *
     * @return array<string, mixed>
     */
    public function getClinicPolicies(?Request $request = null): array
    {
        $request = $request ?? request();

        /** @var Patient|null $patient */
        $patient = auth('patient')->user() ?? auth()->user();
        if (! $patient instanceof Patient && ! $patient instanceof \Modules\Patient\Models\Patient) {
            $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        }

        $clinicId = $patient?->clinic_id
            ?? $request->query('clinic_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id');

        $clinic = $clinicId
            ? Clinic::where('id', (int) $clinicId)->where('status', 'active')->first()
            : null;

        if (! $clinic && $patient?->clinic) {
            $clinic = $patient->clinic;
        }

        $policies = collect();
        if ($clinic) {
            try {
                $policies = \Modules\Clinic\Models\ClinicPolicy::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->get()
                    ->mapWithKeys(fn ($policy) => [
                        $policy->type => [
                            'type' => $policy->type,
                            'title' => $policy->localized('title'),
                            'content' => $policy->localized('content'),
                            'updated_at' => $policy->updated_at?->translatedFormat('d F Y'),
                        ],
                    ]);
            } catch (\Throwable) {
                $policies = collect();
            }
        }

        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic?->localized('name') ?? __('mobile.backend.common.clinic_fallback'),
            'doctor_name' => $clinic?->localized('doctor_name') ?? __('mobile.backend.common.clinic_doctor_fallback'),
            'terms' => $policies->get(\Modules\Clinic\Models\ClinicPolicy::TYPE_TERMS),
            'privacy' => $policies->get(\Modules\Clinic\Models\ClinicPolicy::TYPE_PRIVACY),
        ];
    }
}
