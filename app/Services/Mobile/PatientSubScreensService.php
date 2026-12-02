<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Http\Request;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\PatientDependent;
use Modules\Patient\Models\Prescription;

class PatientSubScreensService
{
    /** @return array{0: ?Patient, 1: ?Clinic, 2: string, 3: string, 4: string} */
    protected function resolveContext(?Request $request = null): array
    {
        $request ??= request();
        $patient = auth('patient')->user();
        if (! $patient instanceof Patient && $request->user() instanceof Patient) {
            $patient = $request->user();
        }
        if (! $patient) {
            $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        }
        if ($patient instanceof Patient || $patient instanceof \Modules\Patient\Models\Patient) {
            $patient = $patient->fresh() ?? $patient;
        }

        if ($request->attributes->get('clinicflows_preview_patient')) {
            return [null, null, __('mobile.backend.common.not_specified'), __('mobile.backend.common.not_specified'), __('mobile.backend.common.not_specified')];
        }

        // Patient routes are authenticated; never let query/session clinic ids
        // change which clinic owns this patient's clinical record.
        $clinic = $patient?->clinic;
        if (! $clinic) {
            $clinicId = $request->query('clinic_id') ?? session('active_clinic_id') ?? $request->cookie('active_clinic_id');
            $clinic = $clinicId ? Clinic::whereKey($clinicId)->where('status', 'active')->first() : null;
        }

        $doctorName = $clinic?->localized('doctor_name') ?: __('mobile.backend.common.not_specified');
        $specialty = $clinic?->specialty?->localized('name') ?: __('mobile.backend.common.not_specified');
        $clinicName = $clinic?->localized('name') ?: __('mobile.backend.common.not_specified');

        return [$patient, $clinic, $doctorName, $specialty, $clinicName];
    }

    public function getEditProfileData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $contact = $notes['emergency_contact'] ?? [];
        if (is_string($contact)) {
            $contact = ['name' => '', 'phone' => $contact];
        }

        return [
            'clinic_name' => $clinic?->localized('name'),
            'name' => $patient?->name ?? '',
            'phone' => $patient?->phone ?? '',
            'email' => $patient?->email ?? $patient?->globalProfile?->email ?? '',
            'blood_type' => $notes['blood_type'] ?? '',
            'birth_date' => $patient?->birth_date?->format('Y-m-d') ?? '',
            'gender' => $patient?->gender ?? '',
            'national_id' => $notes['national_id'] ?? '',
            'address' => $notes['address'] ?? $notes['city'] ?? '',
            'avatar_url' => $notes['avatar_url'] ?? asset('images/default-avatar.svg'),
            'emergency_contact' => [
                'name' => $notes['emergency_contact_name'] ?? ($contact['name'] ?? ''),
                'phone' => $notes['emergency_contact_phone'] ?? ($contact['phone'] ?? ''),
            ],
        ];
    }

    public function getMedicalHistoryData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $allergies = $this->normalizeEntries($notes['allergies'] ?? [], 'allergy');
        $diseases = $this->normalizeEntries($notes['chronic_diseases'] ?? [], 'disease');
        $surgeries = $this->normalizeEntries($notes['surgeries'] ?? [], 'surgery');
        $familyHistory = $this->normalizeEntries($notes['family_history'] ?? [], 'family');
        $count = count($allergies) + count($diseases) + count($surgeries) + count($familyHistory);

        return [
            'clinic_name' => $clinic?->localized('name') ?? __('mobile.backend.common.not_specified'),
            'doctor_name' => $clinic?->localized('doctor_name') ?: __('mobile.backend.common.not_specified'),
            'patient' => [
                'name' => $patient?->name ?? '',
                'file_number' => $patient?->id ? '#'.str_pad((string) $patient->id, 4, '0', STR_PAD_LEFT) : __('mobile.backend.common.not_available'),
                'blood_type' => $notes['blood_type'] ?? null,
                'age' => $patient?->age ? __('mobile.backend.common.years_count', ['years' => $patient->age]) : null,
                'last_updated' => $patient?->updated_at?->translatedFormat('d F Y') ?? __('mobile.backend.common.not_available'),
                'status' => __('mobile.backend.profile.file_status'),
                'counts' => [
                    'allergies' => count($allergies),
                    'chronic_diseases' => count($diseases),
                    'surgeries' => count($surgeries),
                ],
            ],
            'categories' => [
                __('mobile.backend.common.all_count', ['count' => $count]),
                __('mobile.backend.profile.allergies_count', ['count' => count($allergies)]),
                __('mobile.backend.profile.chronic_count', ['count' => count($diseases)]),
                __('mobile.backend.profile.surgeries_count', ['count' => count($surgeries)]),
                __('mobile.backend.profile.family_history_count', ['count' => count($familyHistory)]),
            ],
            'allergies' => $allergies,
            'chronic_diseases' => $diseases,
            'surgeries' => $surgeries,
            'family_history' => $familyHistory,
        ];
    }

    public function getPrescriptionsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        $records = $patient ? $patient->prescriptions()->with('doctor')->latest('prescription_date')->get() : collect();
        $prescriptions = $records->map(function (Prescription $record) use ($doctorName, $specialty) {
            $docName = $record->doctor?->name ?? ($record->source === 'patient_upload' ? __('mobile.backend.profile.patient_uploaded_rx') : $doctorName);
            $docSpecialty = $record->doctor?->specialty ?: ($record->source === 'patient_upload' ? __('mobile.backend.profile.personal_uploads') : $specialty);

            return [
                'id' => 'RX-'.$record->id,
                'raw_id' => $record->id,
                'title' => $record->title ?: __('mobile.backend.profile.therapeutic_rx'),
                'doctor_id' => $record->doctor_id,
                'doctor_name' => $docName,
                'doctor_specialty' => $docSpecialty,
                'date' => $record->prescription_date?->translatedFormat('d F Y') ?? ($record->created_at?->translatedFormat('d F Y') ?? __('mobile.backend.common.not_specified')),
                'file_url' => $record->file_url,
                'file_name' => $record->file_name,
                'file_size' => $record->formatted_file_size,
                'file_type' => strtoupper((string) ($record->file_type ?: 'PDF')),
                'source' => $record->source,
            ];
        })->values()->all();

        // Group prescriptions by doctor
        $grouped = [];
        foreach ($prescriptions as $rx) {
            $docKey = $rx['doctor_name'];
            if (! isset($grouped[$docKey])) {
                $grouped[$docKey] = [
                    'doctor_name' => $docKey,
                    'doctor_specialty' => $rx['doctor_specialty'],
                    'doctor_id' => $rx['doctor_id'],
                    'is_patient_upload' => $rx['source'] === 'patient_upload',
                    'prescriptions' => [],
                ];
            }
            $grouped[$docKey]['prescriptions'][] = $rx;
        }

        return [
            'clinic_name' => $clinicName,
            'doctor_name' => $doctorName,
            'specialty' => $specialty,
            'total_count' => count($prescriptions),
            'prescriptions' => $prescriptions,
            'prescriptions_by_doctor' => array_values($grouped),
        ];
    }

    public function getLabReportsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        $reports = $patient
            ? $patient->labReports()->with('doctor')->latest('report_date')->get()->map(function (LabReport $report) {
                $typeKey = match (true) {
                    str_contains(mb_strtolower((string) $report->title), 'ecg'), str_contains((string) $report->title, 'قلب') => 'ecg',
                    str_contains(mb_strtolower((string) $report->title), 'x-ray'), str_contains((string) $report->title, 'أشعة') => 'radiology',
                    default => 'labs',
                };
                $type = match ($typeKey) {
                    'ecg' => __('mobile.backend.profile.type_ecg'),
                    'radiology' => __('mobile.backend.profile.type_radiology'),
                    default => __('mobile.backend.profile.type_labs'),
                };

                return [
                    'id' => 'LAB-'.$report->id,
                    'raw_id' => $report->id,
                    'title' => $report->title ?: __('mobile.backend.profile.medical_report'),
                    'lab_name' => $report->lab_name ?: __('mobile.backend.common.not_specified'),
                    'date' => $report->report_date?->translatedFormat('d F Y') ?? ($report->created_at?->translatedFormat('d F Y') ?? __('mobile.backend.common.not_specified')),
                    'type' => $type,
                    'icon' => $typeKey === 'ecg' ? 'ecg_heart' : ($typeKey === 'radiology' ? 'image' : 'science'),
                    'color' => $typeKey === 'ecg' ? 'emerald' : ($typeKey === 'radiology' ? 'blue' : 'purple'),
                    'status' => $report->status ?: __('mobile.backend.common.recorded'),
                    'source' => $report->source ?: 'legacy',
                    'file_size' => $report->formatted_file_size,
                    'file_type' => strtoupper((string) $report->file_type ?: __('mobile.backend.common.file')),
                    'file_url' => $report->file_url,
                    'preview_image_url' => null,
                    'notes' => $report->notes,
                ];
            })->values()->all()
            : [];

        return [
            'clinic_name' => $clinicName,
            'doctor_name' => $doctorName,
            'total_files' => count($reports),
            'categories' => [__('mobile.backend.common.all_count', ['count' => count($reports)])],
            'reports' => $reports,
        ];
    }

    public function getDietInstructionsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $instructions = is_array($notes['care_instructions'] ?? null)
            ? array_values(array_map(fn ($instruction) => $this->localizeCareInstruction($instruction), $notes['care_instructions']))
            : [];
        $categories = [__('mobile.backend.common.all')];
        if (! empty($instructions)) {
            $cats = array_values(array_unique(array_filter(array_column($instructions, 'category'))));
            $categories = array_merge([__('mobile.backend.common.all_count', ['count' => count($instructions)])], $cats);
        }

        return [
            'doctor' => ['name' => $doctorName, 'specialty' => $specialty, 'avatar' => asset('images/default-doctor.svg'), 'clinic_name' => $clinicName, 'last_updated' => ! empty($instructions) ? ($instructions[count($instructions) - 1]['created_date'] ?? __('mobile.backend.profile.updated_badge')) : null],
            'categories' => $categories,
            'instructions' => $instructions,
        ];
    }

    public function getFamilyMembersData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);
        $dependents = $patient && \Illuminate\Support\Facades\Schema::hasTable('patient_dependents')
            ? PatientDependent::where('clinic_id', $patient->clinic_id)
                ->where('patient_id', $patient->id)
                ->orderBy('name')
                ->get()
                ->map(fn (PatientDependent $member) => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'relationship' => $member->relationship ?: __('mobile.backend.profile.dependent_relation_default'),
                    'category' => $member->age === null ? 'adult' : ($member->age < 18 ? 'child' : 'adult'),
                    'age' => $member->age !== null ? __('mobile.backend.common.years_count', ['years' => $member->age]) : null,
                    'blood_type' => $member->blood_type,
                    'file_number' => '#'.str_pad((string) $member->id, 4, '0', STR_PAD_LEFT),
                    'avatar' => asset('images/default-avatar.svg'),
                    'allergies' => null,
                    'chronic_condition' => null,
                    'medical_notes' => $member->medical_notes,
                    'prescriptions_count' => 0,
                    'upcoming_appointments' => 0,
                    'has_insurance' => false,
                    'insurance_provider' => null,
                ])->values()->all()
            : [];

        return [
            'clinic_name' => $clinic?->localized('name') ?? __('mobile.backend.common.clinic_fallback'),
            'summary' => [
                'total_members' => count($dependents),
                'upcoming_appointments' => 0,
                'active_prescriptions' => 0,
            ],
            'members' => $dependents,
        ];
    }

    public function getMedicationRefillData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        $prescriptions = $patient && $clinic
            ? $patient->prescriptions()->where('clinic_id', $clinic->id)->where('is_refillable', true)
                ->whereColumn('refills_used', '<', 'refills_allowed')->latest('prescription_date')->get()
            : collect();
        $medications = $prescriptions->map(fn (Prescription $prescription) => [
            'id' => $prescription->id,
            'name' => $prescription->title,
            'current_package' => $prescription->notes ?: __('mobile.backend.profile.refill_review_note'),
            'price' => __('mobile.backend.profile.refill_price_after_review'),
            'selected' => (string) $request?->query('prescription_id') === (string) $prescription->id
                || (string) $request?->query('prescription_id') === 'RX-'.$prescription->id,
        ])->values()->all();

        return [
            'clinic_name' => $clinicName,
            'clinic_id' => $clinic?->id,
            'prescription_id' => $prescriptions->first()?->id,
            'doctor_name' => $doctorName,
            'clinic_branch' => $clinicName,
            'allowed_refills' => $prescriptions->first()?->refills_allowed,
            'refills_used' => $prescriptions->first()?->refills_used,
            'medications' => $medications,
            'delivery_options' => [
                ['id' => 'pickup', 'title' => __('mobile.backend.profile.pickup_title'), 'subtitle' => __('mobile.backend.profile.pickup_subtitle'), 'cost' => __('mobile.backend.profile.pickup_cost'), 'icon' => 'storefront'],
                ['id' => 'delivery', 'title' => __('mobile.backend.profile.delivery_title'), 'subtitle' => __('mobile.backend.profile.delivery_subtitle'), 'cost' => __('mobile.backend.profile.delivery_cost'), 'icon' => 'local_shipping'],
            ],
            'message' => $medications ? null : __('mobile.backend.profile.no_refillable_rx_msg'),
        ];
    }

    public function getPaymentMethodsData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);

        return [
            'clinic_name' => $clinic?->localized('name') ?? __('mobile.backend.common.clinic_fallback'),
            // Saved cards must come from Paymob's token vault; profile notes are not a vault.
            'cards' => [],
            'wallets' => [],
            'vault_available' => false,
        ];
    }

    public function getBloodPressureData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $readings = collect(is_array($notes['blood_pressure_readings'] ?? null) ? $notes['blood_pressure_readings'] : [])
            ->filter(fn ($reading) => is_array($reading) && isset($reading['systolic'], $reading['diastolic']))
            ->sortByDesc(fn ($reading) => $reading['created_at'] ?? '')
            ->values();
        $history = $readings->map(function ($reading) {
            $sys = (int) $reading['systolic'];
            $dia = (int) $reading['diastolic'];
            $category = $sys >= 130 || $dia >= 80 ? 'elevated' : 'normal';

            return [
                'date' => isset($reading['created_at']) ? \Illuminate\Support\Carbon::parse($reading['created_at'])->translatedFormat('d F Y h:i A') : __('mobile.backend.common.not_specified'),
                'bp' => $sys.'/'.$dia,
                'sys' => $sys,
                'dia' => $dia,
                'hr' => isset($reading['heart_rate']) ? $reading['heart_rate'].' bpm' : __('mobile.backend.common.not_recorded'),
                'heart_rate' => $reading['heart_rate'] ?? null,
                'status' => $category === 'elevated' ? __('mobile.backend.profile.bp_elevated') : __('mobile.backend.profile.bp_normal'),
                'category' => $category,
                'color' => 'neutral',
                'note' => $reading['context'] ?? $reading['note'] ?? '',
            ];
        })->all();
        $latest = $history[0] ?? null;

        return [
            'clinic_name' => $clinicName,
            'doctor_name' => $doctorName,
            'doctor_phone' => $clinic?->doctor_phone ?? $clinic?->phone ?? null,
            'summary_stats' => ['average_bp' => null, 'average_pulse' => null, 'status_overall' => null, 'compliance_rate' => null, 'compliance_text' => null, 'total_readings' => count($history)],
            'latest' => $latest ? [
                'systolic' => $latest['sys'], 'diastolic' => $latest['dia'], 'heart_rate' => $latest['heart_rate'],
                'status' => $latest['status'], 'status_key' => $latest['category'], 'time' => $latest['date'],
                'context' => $latest['note'], 'device' => null,
            ] : [],
            'chart_points' => array_slice(array_map(fn ($item) => ['day' => $item['date'], 'sys' => $item['sys'], 'dia' => $item['dia'], 'hr' => $item['heart_rate']], $history), 0, 7),
            'timeframe_tabs' => [],
            'history' => $history,
            'categories_guide' => [],
            'doctor_advice' => [],
        ];
    }

    /**
     * Resolve English care-instruction fields, falling back to the Arabic base values.
     *
     * @return mixed
     */
    private function localizeCareInstruction(mixed $instruction): mixed
    {
        if (! is_array($instruction) || app()->getLocale() !== 'en') {
            return $instruction;
        }

        foreach (['title', 'summary', 'description', 'category'] as $attribute) {
            $english = $instruction[$attribute.'_en'] ?? null;
            if (is_string($english) && trim($english) !== '') {
                $instruction[$attribute] = trim($english);
            }
        }

        $englishTips = $instruction['tips_en'] ?? null;
        if (is_array($englishTips) && $englishTips !== []) {
            $tips = array_values(array_filter(
                $englishTips,
                static fn ($tip): bool => is_string($tip) && trim($tip) !== ''
            ));

            if ($tips !== []) {
                $instruction['tips'] = $tips;
            }
        }

        return $instruction;
    }

    /** @return array<int, array<string, mixed>> */
    private function normalizeEntries(mixed $entries, string $type): array
    {
        if (! is_array($entries)) {
            return [];
        }
        if (! array_is_list($entries)) {
            $entries = [$entries];
        }

        return collect($entries)->map(function ($entry) use ($type) {
            if (is_string($entry)) {
                $entry = ['name' => $entry];
            }
            if (! is_array($entry)) {
                return null;
            }
            $name = $entry['name'] ?? $entry['title'] ?? $entry['condition'] ?? null;
            if (! is_string($name) || trim($name) === '') {
                return null;
            }

            return match ($type) {
                'allergy' => array_merge(['name' => $name, 'severity' => $entry['severity'] ?? __('mobile.backend.common.not_specified_fem'), 'severity_level' => $entry['severity_level'] ?? '', 'icon' => 'medication', 'notes' => $entry['notes'] ?? ''], $entry),
                'disease' => array_merge(['name' => $name, 'since' => $entry['since'] ?? __('mobile.backend.common.not_specified'), 'status' => $entry['status'] ?? __('mobile.backend.common.recorded'), 'icon' => 'medical_information', 'treatment' => $entry['treatment'] ?? ''], $entry),
                'surgery' => array_merge(['title' => $name, 'year' => $entry['year'] ?? __('mobile.backend.common.not_specified'), 'hospital' => $entry['hospital'] ?? '', 'doctor' => $entry['doctor'] ?? '', 'icon' => 'medical_services'], $entry),
                default => array_merge(['condition' => $name, 'relation' => $entry['relation'] ?? __('mobile.backend.common.not_specified'), 'icon' => 'family_history'], $entry),
            };
        })->filter()->values()->all();
    }

    private function formatNoteEntries(mixed $entries): ?string
    {
        if (is_string($entries)) {
            return trim($entries) !== '' ? $entries : null;
        }
        if (! is_array($entries)) {
            return null;
        }

        $values = collect($entries)->map(function ($entry) {
            if (is_string($entry)) {
                return trim($entry);
            }
            if (is_array($entry)) {
                return trim((string) ($entry['name'] ?? $entry['title'] ?? ''));
            }

            return '';
        })->filter()->values();

        $delimiter = app()->getLocale() === 'ar' ? '، ' : ', ';

        return $values->isNotEmpty() ? $values->implode($delimiter) : null;
    }
}
