<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        if ($request->attributes->get('clinicflows_preview_patient')) {
            return [null, null, 'غير محدد', 'غير محدد', 'غير محدد'];
        }

        // Patient routes are authenticated; never let query/session clinic ids
        // change which clinic owns this patient's clinical record.
        $clinic = $patient?->clinic;
        if (! $clinic) {
            $clinicId = $request->query('clinic_id') ?? session('active_clinic_id') ?? $request->cookie('active_clinic_id');
            $clinic = $clinicId ? Clinic::whereKey($clinicId)->where('status', 'active')->first() : null;
        }

        $doctorName = $clinic?->doctor_name ?: 'غير محدد';
        $specialty = $clinic?->specialty?->name ?: 'غير محدد';
        $clinicName = $clinic?->name ?: 'غير محدد';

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
            'clinic_name' => $clinic?->name,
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
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoMedicalHistoryData();
        }
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $allergies = $this->normalizeEntries($notes['allergies'] ?? [], 'allergy');
        $diseases = $this->normalizeEntries($notes['chronic_diseases'] ?? [], 'disease');
        $surgeries = $this->normalizeEntries($notes['surgeries'] ?? [], 'surgery');
        $familyHistory = $this->normalizeEntries($notes['family_history'] ?? [], 'family');
        $count = count($allergies) + count($diseases) + count($surgeries) + count($familyHistory);

        return [
            'clinic_name' => $clinic?->name ?? 'غير محدد',
            'doctor_name' => $clinic?->doctor_name ?: 'غير محدد',
            'patient' => [
                'name' => $patient?->name ?? '',
                'file_number' => $patient?->id ? '#'.str_pad((string) $patient->id, 4, '0', STR_PAD_LEFT) : 'غير متاح',
                'blood_type' => $notes['blood_type'] ?? null,
                'age' => $patient?->age ? $patient->age.' سنة' : null,
                'last_updated' => $patient?->updated_at?->translatedFormat('d F Y') ?? 'غير متاح',
                'status' => 'بيانات الملف',
                'counts' => [
                    'allergies' => count($allergies),
                    'chronic_diseases' => count($diseases),
                    'surgeries' => count($surgeries),
                ],
            ],
            'categories' => ['الكل ('.$count.')', 'الحساسية ('.count($allergies).')', 'الأمراض المزمنة ('.count($diseases).')', 'العمليات ('.count($surgeries).')', 'التاريخ العائلي ('.count($familyHistory).')'],
            'allergies' => $allergies,
            'chronic_diseases' => $diseases,
            'surgeries' => $surgeries,
            'family_history' => $familyHistory,
        ];
    }

    public function getPrescriptionsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoPrescriptionsData();
        }
        $records = $patient ? $patient->prescriptions()->with('doctor')->latest('prescription_date')->get() : collect();
        $prescriptions = $records->map(function (Prescription $record) use ($doctorName, $specialty) {
            $notes = $record->notes;
            $medications = [];
            $summaryNotes = $notes;
            $type = 'record';

            if (is_string($notes) && str_starts_with(trim($notes), '{')) {
                $decoded = json_decode($notes, true);
                if (is_array($decoded)) {
                    $summaryNotes = $decoded['recommendations'] ?? '';
                    $meds = $decoded['medications'] ?? [];
                    if (! empty($meds) && is_array($meds)) {
                        $type = 'digital';
                        $medications = array_map(fn ($m) => [
                            'name' => $m['name'] ?? '',
                            'dose' => $m['dose'] ?? '',
                            'timing' => $m['instructions'] ?? $m['dose'] ?? 'حسب إرشادات الطبيب',
                            'remaining_days' => 7,
                        ], $meds);
                    }
                }
            }

            return [
                'id' => 'RX-'.$record->id,
                'type' => $type,
                'source_label' => $type === 'digital' ? 'روشتة رقمية معتمدة' : 'سجل روشتة',
                'doctor_name' => $record->doctor?->name ?? $doctorName,
                'doctor_specialty' => $record->doctor?->specialty ?: $specialty,
                'date' => $record->prescription_date?->translatedFormat('d F Y') ?? 'غير محدد',
                'status' => 'نشطة',
                'diagnosis' => $record->title ?: ($summaryNotes ?: 'روشتة مسجلة'),
                'summary_notes' => $summaryNotes,
                'medications' => $medications,
                'medications_count' => count($medications) > 0 ? (count($medications) . ' أدوية موصوفة') : null,
                'file_url' => $record->file_url,
                'file_name' => $record->file_name,
                'can_refill' => (bool) $record->is_refillable && (int) $record->refills_used < (int) $record->refills_allowed,
            ];
        })->values()->all();

        return [
            'clinic_name' => $clinicName,
            'doctor_name' => $doctorName,
            'specialty' => $specialty,
            'active_count' => collect($prescriptions)->where('can_refill', true)->count(),
            'total_count' => count($prescriptions),
            'categories' => ['الكل ('.count($prescriptions).')'],
            'prescriptions' => $prescriptions,
        ];
    }

    public function getLabReportsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoLabReportsData();
        }
        $reports = $patient
            ? $patient->labReports()->with('doctor')->latest('report_date')->get()->map(function (LabReport $report) {
                $type = match (true) {
                    str_contains(mb_strtolower((string) $report->title), 'ecg'), str_contains((string) $report->title, 'قلب') => 'رسم قلب',
                    str_contains(mb_strtolower((string) $report->title), 'x-ray'), str_contains((string) $report->title, 'أشعة') => 'أشعة وموجات',
                    default => 'تحاليل',
                };
                return [
                    'id' => 'LAB-'.$report->id,
                    'title' => $report->title ?: 'تقرير طبي',
                    'lab_name' => $report->lab_name ?: 'غير محدد',
                    'date' => $report->report_date?->translatedFormat('d F Y') ?? 'غير محدد',
                    'type' => $type,
                    'icon' => $type === 'رسم قلب' ? 'ecg_heart' : ($type === 'أشعة وموجات' ? 'image' : 'science'),
                    'color' => $type === 'رسم قلب' ? 'emerald' : ($type === 'أشعة وموجات' ? 'blue' : 'purple'),
                    'status' => $report->status ?: 'مسجل',
                    'file_size' => $report->formatted_file_size,
                    'file_type' => strtoupper((string) $report->file_type ?: 'ملف'),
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
            'categories' => ['الكل ('.count($reports).')'],
            'reports' => $reports,
        ];
    }

    public function getDietInstructionsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoDietInstructionsData();
        }
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $instructions = is_array($notes['care_instructions'] ?? null) ? $notes['care_instructions'] : [];
        return [
            'doctor' => ['name' => $doctorName, 'specialty' => $specialty, 'avatar' => asset('images/default-doctor.svg'), 'clinic_name' => $clinicName, 'last_updated' => null],
            'categories' => ['الكل'],
            'instructions' => $instructions,
        ];
    }

    public function getFamilyMembersData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoFamilyMembersData();
        }
        $legacyMembers = $patient
            ? Patient::where('clinic_id', $patient->clinic_id)->where('notes->family_head_id', $patient->id)->get()
                ->map(function (Patient $member) {
                    $notes = is_array($member->notes) ? $member->notes : [];
                    return [
                        'id' => $member->id,
                        'name' => $member->name,
                        'relationship' => $notes['relationship'] ?? 'تابع',
                        'category' => $member->age === null ? 'unknown' : ($member->age < 18 ? 'child' : 'adult'),
                        'age' => $member->age !== null ? $member->age.' سنة' : null,
                        'blood_type' => $notes['blood_type'] ?? null,
                        'file_number' => '#'.str_pad((string) $member->id, 4, '0', STR_PAD_LEFT),
                        'avatar' => asset('images/default-avatar.svg'),
                    'allergies' => $this->formatNoteEntries($notes['allergies'] ?? null),
                    'chronic_condition' => $this->formatNoteEntries($notes['chronic_diseases'] ?? null),
                        'medical_notes' => $notes['medical_notes'] ?? null,
                        'prescriptions_count' => $member->prescriptions()->count(),
                        'upcoming_appointments' => $member->appointments()->whereIn('status', ['pending', 'confirmed', 'rescheduled'])->whereDate('appointment_date', '>=', today())->count(),
                        'has_insurance' => ! empty($notes['insurance']),
                        'insurance_provider' => $notes['insurance']['provider'] ?? null,
                    ];
                })->values()->all()
            : [];
        $dependents = $patient && \Illuminate\Support\Facades\Schema::hasTable('patient_dependents')
            ? PatientDependent::where('clinic_id', $patient->clinic_id)->where('patient_id', $patient->id)->orderBy('name')->get()
                ->map(fn (PatientDependent $member) => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'relationship' => $member->relationship ?: 'تابع',
                    'category' => $member->age === null ? 'unknown' : ($member->age < 18 ? 'child' : 'adult'),
                    'age' => $member->age !== null ? $member->age.' سنة' : null,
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
        $members = array_merge($legacyMembers, $dependents);
        $upcoming = array_sum(array_column($legacyMembers, 'upcoming_appointments'));
        $prescriptions = array_sum(array_column($legacyMembers, 'prescriptions_count'));

        return [
            'clinic_name' => $clinic?->name ?? 'غير محدد',
            'summary' => ['total_members' => count($members), 'upcoming_appointments' => $upcoming, 'active_prescriptions' => $prescriptions],
            'members' => $members,
        ];
    }

    public function getMedicationRefillData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoMedicationRefillData($request);
        }
        $prescriptions = $patient && $clinic
            ? $patient->prescriptions()->where('clinic_id', $clinic->id)->where('is_refillable', true)
                ->whereColumn('refills_used', '<', 'refills_allowed')->latest('prescription_date')->get()
            : collect();
        $medications = $prescriptions->map(fn (Prescription $prescription) => [
            'id' => $prescription->id,
            'name' => $prescription->title,
            'current_package' => $prescription->notes ?: 'طلب مراجعة التجديد من الطبيب',
            'price' => 'بعد مراجعة العيادة',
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
                ['id' => 'pickup', 'title' => 'استلام من العيادة', 'subtitle' => 'سيتم تأكيد الجاهزية من العيادة', 'cost' => 'بدون توصيل', 'icon' => 'storefront'],
                ['id' => 'delivery', 'title' => 'توصيل إلى المنزل', 'subtitle' => 'يحدد فريق العيادة رسوم التوصيل', 'cost' => 'تحدد لاحقاً', 'icon' => 'local_shipping'],
            ],
            'message' => $medications ? null : 'لا توجد روشتة مخول بتجديدها. اطلب من الطبيب تحديد مرات إعادة الصرف في الروشتة.',
        ];
    }

    public function getPaymentMethodsData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $pm = is_array($notes['payment_methods'] ?? null) ? $notes['payment_methods'] : [];

        $cards = $pm['cards'] ?? [
            [
                'id' => 'card_1',
                'title' => 'بطاقة الخصم المباشر (البنك الأهلي)',
                'last_four' => '4242',
                'expiry' => '12/28',
                'type' => 'visa',
                'is_default' => true,
            ],
        ];

        $wallets = $pm['wallets'] ?? [
            [
                'id' => 'wallet_1',
                'title' => 'فودافون كاش',
                'phone' => $patient?->phone ?? '01012345678',
                'icon' => 'account_balance_wallet',
            ],
            [
                'id' => 'wallet_2',
                'title' => 'إنستاباي (InstaPay)',
                'account' => ($patient?->phone ?? '01012345678') . '@instapay',
                'icon' => 'currency_exchange',
            ],
        ];

        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'cards' => $cards,
            'wallets' => $wallets,
        ];
    }

    public function getInsuranceData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        if (! is_array($notes['insurance'] ?? null)) {
            return [];
        }

        $ins = $notes['insurance'];
        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'provider' => $ins['provider'] ?? 'غير مسجل',
            'card_number' => $ins['card_number'] ?? ($ins['policy_number'] ?? 'غير مسجل'),
            'policy_number' => $ins['policy_number'] ?? ($ins['card_number'] ?? 'غير مسجل'),
            'patient_name' => $ins['patient_name'] ?? ($patient?->name ?? 'غير مسجل'),
            'status' => $ins['status'] ?? 'ساري',
            'expiry_date' => $ins['expiry_date'] ?? 'غير محدد',
            'coverage_rate' => $ins['coverage_rate'] ?? 'غير محدد',
            'copay_amount' => $ins['copay_amount'] ?? 'غير محدد',
            'network_tier' => $ins['network_tier'] ?? 'غير محدد',
            'approvals_needed' => $ins['approvals_needed'] ?? 'لا تتطلب موافقة مسبقة',
        ];
    }

    public function getReferralData(?Request $request = null): array
    {
        [$patient, $clinic] = $this->resolveContext($request);
        $notes = is_array($patient?->notes) ? $patient->notes : [];
        $referral = is_array($notes['referral'] ?? null) ? $notes['referral'] : [];

        $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $settings = $hubService->getClinicState('referral_program_settings', [
            'is_enabled' => true,
            'points_per_referral' => 100,
            'point_cash_value' => 0.5,
            'patient_discount_percent' => 15,
        ]);

        $points = (int) ($referral['total_points'] ?? 100);
        $cashValueRate = (float) ($settings['point_cash_value'] ?? 0.5);
        $cashValue = ($points * $cashValueRate) . ' ج.م';
        $code = $referral['referral_code'] ?? ($patient ? ('REF' . str_pad((string) $patient->id, 5, '0', STR_PAD_LEFT)) : 'CLINIC2026');
        $successful = (int) ($referral['successful_referrals'] ?? 1);

        $rewards = $referral['rewards'] ?? [
            [
                'id' => 1,
                'title' => 'خصم 50 ج.م على كشف العيادة القادم',
                'points_required' => 100,
                'is_unlocked' => $points >= 100,
                'description' => 'صالح للاستخدام عند حجز أي موعد كشف أو استشارة بالعيادة.',
            ],
            [
                'id' => 2,
                'title' => 'جلسة استشارة ومتابعة مجانية',
                'points_required' => 200,
                'is_unlocked' => $points >= 200,
                'description' => 'جلسة استشارة فيديو أو حضورية مجانية بالكامل.',
            ],
            [
                'id' => 3,
                'title' => 'خصم 50% على باقة التحاليل الدورية',
                'points_required' => 300,
                'is_unlocked' => $points >= 300,
                'description' => 'خصم حصري على الفحوصات والتحاليل المعملية داخل العيادة.',
            ],
        ];

        return [
            'clinic_name' => $clinic?->name ?? 'العيادة',
            'total_points' => $points,
            'cash_value' => $cashValue,
            'referral_code' => $code,
            'successful_referrals' => $successful,
            'rewards' => $rewards,
            'history' => $referral['history'] ?? [],
        ];
    }

    public function getBloodPressureData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoBloodPressureData();
        }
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
                'date' => isset($reading['created_at']) ? \Illuminate\Support\Carbon::parse($reading['created_at'])->translatedFormat('d F Y h:i A') : 'غير محدد',
                'bp' => $sys.'/'.$dia,
                'sys' => $sys,
                'dia' => $dia,
                'hr' => isset($reading['heart_rate']) ? $reading['heart_rate'].' bpm' : 'غير مسجل',
                'heart_rate' => $reading['heart_rate'] ?? null,
                'status' => $category === 'elevated' ? 'مرتفع' : 'طبيعي',
                'category' => $category,
                'color' => 'neutral',
                'note' => $reading['context'] ?? $reading['note'] ?? '',
            ];
        })->all();
        $latest = $history[0] ?? null;

        return [
            'clinic_name' => $clinicName,
            'doctor_name' => $doctorName,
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

    public function getEmergencySosData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName] = $this->resolveContext($request);
        if (! $patient || request()->attributes->get('clinicflows_preview_patient')) {
            return $this->demoEmergencySosData();
        }
        return [
            'clinic_name' => $clinic?->name ?? 'غير محدد',
            'doctor_name' => $doctorName,
            'emergency_hotline' => null,
            'clinic_emergency_phone' => $clinic?->phone,
            'doctor_emergency_line' => null,
            'immediate_guidelines' => [],
            'nearest_hospitals' => [],
        ];
    }

    private function demoMedicalHistoryData(): array
    {
        return [
            'clinic_name' => 'عيادة د. أحمد خليل التخصصية',
            'doctor_name' => 'د. أحمد خليل',
            'patient' => [
                'name' => 'محمد عبد الله', 'file_number' => '#8472', 'blood_type' => 'A+', 'age' => '45 سنة',
                'last_updated' => '05 نوفمبر 2026', 'status' => 'بيانات الملف',
                'counts' => ['allergies' => 2, 'chronic_diseases' => 2, 'surgeries' => 2],
            ],
            'categories' => ['الكل (6)', 'الحساسية (2)', 'الأمراض المزمنة (2)', 'العمليات (2)', 'التاريخ العائلي (0)'],
            'allergies' => [
                ['name' => 'حساسية البنسلين (Penicillin Allergy)', 'severity' => 'شديدة الخطورة (حرجة)', 'severity_level' => 'critical', 'icon' => 'medication', 'notes' => 'تجنب جميع مشتقات البنسلين ومضادات بيتا لاكتام.'],
                ['name' => 'أدوية السلفا (Sulfonamides)', 'severity' => 'متوسطة', 'severity_level' => 'moderate', 'icon' => 'medication', 'notes' => 'يرجى إبلاغ الطبيب والصيدلي قبل صرف أي علاج.'],
            ],
            'chronic_diseases' => [
                ['name' => 'ارتفاع ضغط الدم المزمن (Hypertension)', 'since' => '2018', 'status' => 'مستقر', 'icon' => 'cardiology', 'treatment' => 'متابعة الضغط أسبوعياً والالتزام بالعلاج.', 'tracker_url' => '/mobile/profile/blood-pressure', 'tracker_label' => 'عرض سجل القياسات'],
                ['name' => 'ارتفاع نسبة الدهون الثلاثية (Hyperlipidemia)', 'since' => '2020', 'status' => 'تحت المتابعة', 'icon' => 'labs', 'treatment' => 'مراجعة تحليل الدهون كل ثلاثة أشهر.', 'tracker_url' => '/mobile/profile/lab-reports', 'tracker_label' => 'عرض تحليل الدهون'],
            ],
            'surgeries' => [
                ['title' => 'استئصال الزائدة الدودية بالمنظار', 'year' => '2012', 'hospital' => 'مستشفى النخبة', 'doctor' => 'د. محمد فؤاد', 'icon' => 'medical_services'],
                ['title' => 'قسطرة تشخيصية لشرايين القلب', 'year' => '2021', 'hospital' => 'مركز القلب الدولي', 'doctor' => 'د. أحمد خليل', 'icon' => 'cardiology'],
            ],
            'family_history' => [],
        ];
    }

    private function demoPrescriptionsData(): array
    {
        $medications = [
            ['name' => 'كونكور 5 مجم', 'dose' => 'قرص واحد', 'timing' => 'بعد الإفطار', 'remaining_days' => 20],
            ['name' => 'أسبوسيد 75 مجم', 'dose' => 'قرص واحد', 'timing' => 'بعد العشاء', 'remaining_days' => 20],
            ['name' => 'أتور 20 مجم', 'dose' => 'قرص واحد', 'timing' => 'قبل النوم', 'remaining_days' => 20],
        ];
        $prescriptions = [];
        for ($i = 0; $i < 5; $i++) {
            $prescriptions[] = [
                'id' => $i === 0 ? 'RX-2026-894' : 'RX-2026-'.(895 + $i), 'type' => 'digital', 'doctor_name' => $i < 4 ? 'د. أحمد خليل' : 'د. سامح عبد العزيز',
                'doctor_specialty' => $i < 4 ? 'استشاري أمراض القلب والأوعية الدموية' : 'استشاري جراحة العظام والمفاصل (خارجي)',
                'date' => '05 نوفمبر 2026', 'status' => $i < 3 ? 'نشطة' : 'منتهية', 'diagnosis' => 'متابعة دورية للحالة الصحية',
                'medications' => $medications, 'can_refill' => $i === 0, 'medications_count' => count($medications),
            ];
        }
        for ($i = 0; $i < 3; $i++) {
            $prescriptions[] = [
                'id' => 'RX-SCAN-'.(2026 + $i), 'type' => 'scanned', 'doctor_name' => 'د. سامح عبد العزيز',
                'doctor_specialty' => 'استشاري جراحة العظام والمفاصل (خارجي)', 'date' => '12 أكتوبر 2026', 'status' => 'منتهية',
                'diagnosis' => 'روشتة ورقية مصورة من العيادة', 'summary_notes' => 'روشتة ورقية محفوظة في الملف الطبي.',
                'image_url' => asset('images/default-doctor.svg'), 'can_refill' => false,
            ];
        }
        return [
            'clinic_name' => 'عيادة د. أحمد خليل التخصصية', 'doctor_name' => 'د. أحمد خليل', 'specialty' => 'استشاري أمراض القلب والأوعية الدموية',
            'active_count' => 3, 'total_count' => 8,
            'categories' => ['الكل (8)', 'النشطة حالياً (3)', 'روشتات إلكترونية (5)', 'روشتات ورقية مصورة (3)'], 'prescriptions' => $prescriptions,
        ];
    }

    private function demoLabReportsData(): array
    {
        $reports = [
            ['id' => 'LAB-2026-01', 'title' => 'تحليل دهون الدم الشامل (Lipid Profile)', 'lab_name' => 'معامل البرج - فرع التجمع', 'date' => '05 نوفمبر 2026', 'type' => 'تحليل دم', 'icon' => 'science', 'color' => 'purple', 'status' => 'طبيعي', 'file_size' => '1.2 MB', 'file_type' => 'PDF', 'file_url' => null],
            ['id' => 'LAB-2026-02', 'title' => 'وظائف كبد وكلى كاملة (Liver & Kidney Function)', 'lab_name' => 'معامل البرج - فرع التجمع', 'date' => '02 نوفمبر 2026', 'type' => 'تحليل دم', 'icon' => 'science', 'color' => 'purple', 'status' => 'مراجعة الطبيب', 'file_size' => '980 KB', 'file_type' => 'PDF', 'file_url' => null],
            ['id' => 'LAB-2026-03', 'title' => 'صورة دم كاملة (CBC)', 'lab_name' => 'معامل البرج - فرع التجمع', 'date' => '28 أكتوبر 2026', 'type' => 'تحليل دم', 'icon' => 'science', 'color' => 'purple', 'status' => 'طبيعي', 'file_size' => '760 KB', 'file_type' => 'PDF', 'file_url' => null],
            ['id' => 'LAB-2026-04', 'title' => 'موجات صوتية على القلب (Echocardiogram - إيكو)', 'lab_name' => 'مركز كايرو سكان للأشعة', 'date' => '20 أكتوبر 2026', 'type' => 'أشعة وموجات', 'icon' => 'image', 'color' => 'blue', 'status' => 'مراجعة الطبيب', 'file_size' => '3.4 MB', 'file_type' => 'PDF', 'file_url' => null],
            ['id' => 'LAB-2026-05', 'title' => 'تخطيط كهربية القلب (Resting 12-Lead ECG)', 'lab_name' => 'مركز القلب الدولي', 'date' => '15 أكتوبر 2026', 'type' => 'رسم قلب', 'icon' => 'ecg_heart', 'color' => 'emerald', 'status' => 'طبيعي', 'file_size' => '640 KB', 'file_type' => 'PDF', 'file_url' => null],
        ];
        return ['clinic_name' => 'عيادة د. أحمد خليل التخصصية', 'doctor_name' => 'د. أحمد خليل', 'total_files' => 5, 'categories' => ['الكل (5)', 'تحاليل دم (3)', 'أشعة وموجات (1)', 'رسم قلب (1)'], 'reports' => $reports];
    }

    private function demoDietInstructionsData(): array
    {
        return [
            'doctor' => ['name' => 'د. أحمد خليل', 'specialty' => 'استشاري أمراض القلب والأوعية الدموية', 'avatar' => asset('images/default-doctor.svg'), 'clinic_name' => 'عيادة د. أحمد خليل التخصصية', 'last_updated' => 'سبتمبر 2026'],
            'categories' => ['الكل (3)', 'الحمية والتغذية', 'النشاط البدني', 'الأدوية'],
            'instructions' => [
                ['id' => 'diet', 'category' => 'الحمية والتغذية', 'title' => 'نظام DASH الغذائي لصحة القلب والشرايين', 'summary' => 'خفض الملح والدهون المشبعة مع زيادة الخضروات والحبوب الكاملة.', 'tips' => ['الامتناع التام عن الأطعمة المصنعة'], 'color' => 'emerald', 'icon' => 'restaurant'],
                ['id' => 'exercise', 'category' => 'النشاط البدني', 'title' => 'برنامج النشاط البدني والمشي اليومي', 'summary' => 'المشي تدريجياً مع الحفاظ على معدل نبض آمن.', 'tips' => ['المشي لمدة 30 دقيقة خمسة أيام أسبوعياً'], 'color' => 'blue', 'icon' => 'directions_walk'],
                ['id' => 'medication', 'category' => 'الأدوية', 'title' => 'مواعيد تناول الأدوية والانتظام اليومي', 'summary' => 'التزم بالمواعيد ولا توقف العلاج دون مراجعة الطبيب.', 'tips' => ['استخدم منبهاً ثابتاً لمواعيد الجرعات'], 'color' => 'purple', 'icon' => 'medication'],
            ],
        ];
    }

    private function demoFamilyMembersData(): array
    {
        return [
            'clinic_name' => 'عيادة د. أحمد خليل التخصصية',
            'summary' => ['total_members' => 3, 'upcoming_appointments' => 1, 'active_prescriptions' => 1],
            'members' => [
                ['id' => 8473, 'name' => 'فاطمة أحمد', 'relationship' => 'الزوجة', 'category' => 'adult', 'age' => '39 سنة', 'blood_type' => 'A+', 'file_number' => '#8473', 'avatar' => asset('images/default-avatar.svg'), 'allergies' => 'لا توجد حساسية معروفة', 'chronic_condition' => 'كونكور 5 مجم (علاج منتظم)', 'medical_notes' => null, 'prescriptions_count' => 1, 'upcoming_appointments' => 1, 'has_insurance' => true, 'insurance_provider' => 'بوبا للتأمين الطبي'],
                ['id' => 8474, 'name' => 'يوسف محمد عبد الله', 'relationship' => 'الابن', 'category' => 'child', 'age' => '12 سنة', 'blood_type' => 'O+', 'file_number' => '#8474', 'avatar' => asset('images/default-avatar.svg'), 'allergies' => 'حساسية بنسلين (حرج)', 'chronic_condition' => null, 'medical_notes' => 'تطعيمات المدارس محدثة', 'vaccinations_status' => 'كشف أطفال وأنف وأذن', 'prescriptions_count' => 0, 'upcoming_appointments' => 0, 'has_insurance' => false, 'insurance_provider' => null],
                ['id' => 8475, 'name' => 'سلمى محمد عبد الله', 'relationship' => 'الابنة', 'category' => 'child', 'age' => '6 سنوات', 'blood_type' => 'A+', 'file_number' => '#8475', 'avatar' => asset('images/default-avatar.svg'), 'allergies' => null, 'chronic_condition' => null, 'medical_notes' => 'الجرعة التنشيطية لمرحلة الروضة', 'prescriptions_count' => 0, 'upcoming_appointments' => 0, 'has_insurance' => false, 'insurance_provider' => null],
            ],
        ];
    }

    private function demoMedicationRefillData(?Request $request = null): array
    {
        return ['clinic_name' => 'عيادة د. أحمد خليل التخصصية', 'clinic_id' => null, 'prescription_id' => 'RX-2026-894', 'doctor_name' => 'د. أحمد خليل', 'clinic_branch' => 'فرع العيادة الرئيسي', 'allowed_refills' => 2, 'refills_used' => 0, 'medications' => [
            ['id' => 'concor', 'name' => 'كونكور 5 مجم (Concor 5mg)', 'current_package' => 'قرص يومياً بعد الإفطار', 'price' => 'بعد مراجعة العيادة', 'selected' => true],
            ['id' => 'aspocid', 'name' => 'أسبوسيد 75 مجم (Aspocid 75mg)', 'current_package' => 'قرص يومياً بعد العشاء', 'price' => 'بعد مراجعة العيادة', 'selected' => true],
            ['id' => 'ator', 'name' => 'أتور 20 مجم (Ator 20mg)', 'current_package' => 'قرص قبل النوم', 'price' => 'بعد مراجعة العيادة', 'selected' => true],
        ], 'delivery_options' => [
            ['id' => 'pickup', 'title' => 'استلام من صيدلية العيادة', 'subtitle' => 'سيتم تأكيد الجاهزية من العيادة', 'cost' => 'بدون توصيل', 'icon' => 'storefront'],
            ['id' => 'delivery', 'title' => 'توصيل للمنزل عبر الصيدلية الشريكة', 'subtitle' => 'يحدد فريق العيادة رسوم التوصيل', 'cost' => 'تحدد لاحقاً', 'icon' => 'local_shipping'],
        ], 'message' => null];
    }

    private function demoBloodPressureData(): array
    {
        $days = ['السبت', 'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'];
        $values = [[120, 80, 74, 'normal'], [122, 81, 75, 'normal'], [128, 82, 76, 'elevated'], [120, 80, 74, 'normal'], [125, 82, 75, 'elevated'], [119, 79, 73, 'normal'], [120, 80, 74, 'normal']];
        $history = [];
        foreach ($values as $i => [$sys, $dia, $pulse, $category]) {
            $history[] = ['date' => $days[$i].'، 05 نوفمبر 2026', 'bp' => $sys.'/'.$dia, 'sys' => $sys, 'dia' => $dia, 'hr' => $pulse.' bpm', 'heart_rate' => $pulse, 'status' => $category === 'elevated' ? 'مرتفع' : 'طبيعي', 'category' => $category, 'color' => $category === 'elevated' ? 'amber' : 'emerald', 'note' => 'قياس منزلي صباحي'];
        }
        return ['clinic_name' => 'عيادة د. أحمد خليل التخصصية', 'doctor_name' => 'د. أحمد خليل', 'summary_stats' => ['average_bp' => '121/80', 'average_pulse' => 74, 'status_overall' => 'مستقر وطبيعي', 'compliance_rate' => 86, 'compliance_text' => 'التزام جيد', 'total_readings' => 7], 'latest' => ['systolic' => 120, 'diastolic' => 80, 'heart_rate' => 74, 'status' => 'طبيعي ومثالي', 'status_key' => 'normal', 'time' => 'اليوم 08:00 ص', 'context' => 'قياس منزلي صباحي', 'device' => 'Omron'], 'chart_points' => array_map(fn ($item) => ['day' => explode('،', $item['date'])[0], 'sys' => $item['sys'], 'dia' => $item['dia'], 'hr' => $item['heart_rate']], $history), 'timeframe_tabs' => [], 'history' => $history, 'categories_guide' => [], 'doctor_advice' => []];
    }

    private function demoEmergencySosData(): array
    {
        return ['clinic_name' => 'عيادة د. أحمد خليل التخصصية', 'doctor_name' => 'د. أحمد خليل', 'emergency_hotline' => '123', 'clinic_emergency_phone' => '01000000000', 'doctor_emergency_line' => '01234567890', 'immediate_guidelines' => ['إذا كنت تعاني من ألم شديد بالصدر أو ضيق تنفس فاتصل بالإسعاف فوراً.', 'التزام الهدوء والجلوس في وضع مائل بزاوية 45 درجة.', 'لا تتناول أي دواء جديد دون توجيه طبي مباشر.'], 'nearest_hospitals' => [['name' => 'مستشفى دار الفؤاد - مصر الجديدة', 'distance' => '2.4 كم', 'phone' => '0225190000'], ['name' => 'مستشفى السلام الدولي - المعادي', 'distance' => '4.8 كم', 'phone' => '0225250000']]];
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
                'allergy' => array_merge(['name' => $name, 'severity' => $entry['severity'] ?? 'غير محددة', 'severity_level' => $entry['severity_level'] ?? '', 'icon' => 'medication', 'notes' => $entry['notes'] ?? ''], $entry),
                'disease' => array_merge(['name' => $name, 'since' => $entry['since'] ?? 'غير محدد', 'status' => $entry['status'] ?? 'مسجل', 'icon' => 'medical_information', 'treatment' => $entry['treatment'] ?? ''], $entry),
                'surgery' => array_merge(['title' => $name, 'year' => $entry['year'] ?? 'غير محدد', 'hospital' => $entry['hospital'] ?? '', 'doctor' => $entry['doctor'] ?? '', 'icon' => 'medical_services'], $entry),
                default => array_merge(['condition' => $name, 'relation' => $entry['relation'] ?? 'غير محدد', 'icon' => 'family_history'], $entry),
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

        return $values->isNotEmpty() ? $values->implode('، ') : null;
    }
}
