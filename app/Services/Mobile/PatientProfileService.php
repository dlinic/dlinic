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

        if (! $patient instanceof Patient || $request->attributes->get('clinicflows_preview_patient')) {
            return [
                'id' => 8472,
                'name' => 'محمد عبد الله',
                'phone' => '01012345678',
                'email' => 'mohamed.abdallah@example.com',
                'file_number' => '#8472',
                'avatar_url' => asset('images/default-avatar.svg'),
                'blood_type' => 'O+',
                'age' => '45 سنة',
                'gender' => 'male',
                'height' => '178 سم',
                'weight' => '82 كجم',
                'city' => 'القاهرة',
                'emergency_contact' => '01009988776',
                'chronic_diseases' => ['ارتفاع ضغط الدم المزمن'],
                'allergies' => ['حساسية البنسلين'],
                'active_doctor' => ['name' => 'طبيب العيادة', 'specialty' => 'الاستشارات الطبية المتخصصة', 'workspace_count' => 0],
                'quick_stats' => [
                    ['label' => 'الكشوفات', 'value' => '6', 'unit' => 'زيارات', 'status' => 'زيارات مسجلة', 'color' => 'blue'],
                    ['label' => 'الروشتات', 'value' => '3', 'unit' => 'روشتات', 'status' => 'أدوية نشطة', 'color' => 'emerald'],
                    ['label' => 'التقارير', 'value' => '5', 'unit' => 'ملفات', 'status' => 'ملفات وأشعة', 'color' => 'purple'],
                ],
                'stats' => ['active_prescriptions' => 3, 'lab_reports' => 5, 'family_members' => 3, 'loyalty_points' => 120, 'insurance_provider' => 'بوبا للتأمين الطبي', 'referral_points' => 80, 'latest_blood_pressure' => '120/80'],
            ];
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
        $doctorName = $doctor?->name ?? $clinic?->doctor_name ?? 'طبيب العيادة';
        $specialty = $doctor?->specialty
            ?? $clinic?->specialty?->name
            ?? 'الاستشارات الطبية المتخصصة';

        // Calculate dynamic appointment visits
        $patientId = $patient?->id;
        $completedVisits = 0;
        $totalVisits = 0;

        if ($patientId) {
            $totalVisits = Appointment::where('patient_id', $patientId)->count();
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
        $ageText = $ageValue ? $ageValue.' سنة' : null;
        $gender = $patient?->gender ?? ($patient?->globalProfile?->gender ?? null);

        return [
            'id' => $patientId,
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
                    'label' => 'الكشوفات',
                    'value' => (string) $displayVisits,
                    'unit' => 'زيارات',
                    'status' => $totalVisits ? 'زيارات مسجلة' : 'لا توجد زيارات مسجلة',
                    'color' => 'blue',
                ],
                [
                    'label' => 'الروشتات',
                    'value' => (string) $prescriptionCount,
                    'unit' => 'روشتات',
                    'status' => $prescriptionCount ? 'روشتات مسجلة' : 'لا توجد روشتات',
                    'color' => 'emerald',
                ],
                [
                    'label' => 'التقارير',
                    'value' => (string) $labReportCount,
                    'unit' => 'ملفات',
                    'status' => $labReportCount ? 'ملفات وتقارير مسجلة' : 'لا توجد تقارير',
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
                'latest_blood_pressure' => $latestReading ? $latestReading['systolic'].'/'.$latestReading['diastolic'] : 'لا توجد قراءة',
            ],
        ];
    }
}
