<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Patient\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Patient\Http\Requests\DeleteMedicalRecordRequest;
use Modules\Patient\Http\Requests\StoreMedicalRecordRequest;
use Modules\Patient\Http\Requests\UpdateMedicalHistoryRequest;

/**
 * PatientMedicalHistoryController
 * ─────────────────────────────
 * إدارة السجل الطبي للمريض (الأمراض المزمنة، الحساسيات، فصيلة الدم، وبيانات الطوارئ)
 * بالاعتماد الحصري على عمود notes في جدول patients.
 */
class PatientMedicalHistoryController extends Controller
{
    use ResolvesActingClinicContext;

    /**
     * 1/ عرض السجل الطبي للمريض مع إمكانية الفلترة
     * GET /api/v1/patient/medical-history
     * Query Params:
     *   - filter: all | chronic | chronic_conditions | allergies
     */
    public function index(Request $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);

        if (!$patient) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا للمرضى المسجلين.',
            ], 403);
        }

        $notes = $this->getNormalizedNotes($patient);
        $filter = (string) $request->query('filter', 'all');

        $chronicConditions = $notes['chronic_conditions'] ?? [];
        $allergiesList = $this->formatAllergiesList($notes['allergies'] ?? []);

        // حساب الإحصائيات
        $counts = [
            'all'                => count($chronicConditions) + count($allergiesList),
            'chronic_conditions' => count($chronicConditions),
            'allergies'          => count($allergiesList),
        ];

        // تطبيق الفلتر إن وجد
        $filteredData = [
            'patient' => [
                'id'         => $patient->id,
                'name'       => $patient->name,
                'phone'      => $patient->phone,
                'age'        => $patient->age,
                'gender'     => $patient->gender,
                'blood_type' => $notes['blood_type'] ?? null,
            ],
            'emergency_contact' => $notes['emergency_contact'] ?? null,
            'updated_at'        => $notes['updated_at'] ?? null,
            'counts'            => $counts,
        ];

        if ($filter === 'chronic' || $filter === 'chronic_conditions') {
            $filteredData['chronic_conditions'] = $chronicConditions;
        } elseif ($filter === 'allergies' || $filter === 'allergy') {
            $filteredData['allergies'] = $allergiesList;
        } else {
            $filteredData['chronic_conditions'] = $chronicConditions;
            $filteredData['allergies'] = $allergiesList;
        }

        return response()->json([
            'success' => true,
            'message' => 'تم استرجاع السجل الطبي بنجاح.',
            'filter'  => $filter,
            'data'    => $filteredData,
        ], 200);
    }

    /**
     * 2/ إضافة سجل طبي جديد (مرض مزمن أو حساسية) من الـ Popup
     * POST /api/v1/patient/medical-history/records
     */
    public function storeRecord(StoreMedicalRecordRequest $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);

        if (!$patient) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا للمرضى المسجلين.',
            ], 403);
        }

        $type = (string) $request->validated('type');
        $name = trim((string) $request->validated('name'));

        $notes = $this->getNormalizedNotes($patient);

        if (in_array($type, ['chronic_conditions', 'chronic'], true)) {
            $existing = is_array($notes['chronic_conditions'] ?? null) ? $notes['chronic_conditions'] : [];
            if (!in_array($name, $existing, true)) {
                $existing[] = $name;
            }
            $notes['chronic_conditions'] = array_values(array_unique($existing));
            $recordTypeLabel = 'مرض مزمن';
        } else {
            // allergies
            $existing = $this->formatAllergiesList($notes['allergies'] ?? []);
            if (!in_array($name, $existing, true)) {
                $existing[] = $name;
            }
            $notes['allergies'] = array_values(array_unique($existing));
            $recordTypeLabel = 'حساسية';
        }

        $notes['updated_at'] = now()->format('Y-m-d H:i:s');

        $patient->notes = $notes;
        $patient->save();

        return response()->json([
            'success' => true,
            'message' => "تمت إضافة ({$name}) كـ {$recordTypeLabel} بنجاح إلى ملفك الطبي.",
            'record'  => [
                'type' => in_array($type, ['chronic_conditions', 'chronic'], true) ? 'chronic_conditions' : 'allergies',
                'name' => $name,
            ],
            'notes'   => $notes,
        ], 201);
    }

    /**
     * 3/ حذف سجل طبي (مرض مزمن أو حساسية)
     * DELETE /api/v1/patient/medical-history/records
     */
    public function destroyRecord(DeleteMedicalRecordRequest $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);

        if (!$patient) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا للمرضى المسجلين.',
            ], 403);
        }

        $type = (string) $request->validated('type');
        $name = trim((string) $request->validated('name'));

        $notes = $this->getNormalizedNotes($patient);

        if (in_array($type, ['chronic_conditions', 'chronic'], true)) {
            $existing = is_array($notes['chronic_conditions'] ?? null) ? $notes['chronic_conditions'] : [];
            $notes['chronic_conditions'] = array_values(array_filter($existing, fn($item) => trim((string)$item) !== $name));
        } else {
            // allergies
            $existing = $this->formatAllergiesList($notes['allergies'] ?? []);
            $notes['allergies'] = array_values(array_filter($existing, fn($item) => trim((string)$item) !== $name));
        }

        $notes['updated_at'] = now()->format('Y-m-d H:i:s');

        $patient->notes = $notes;
        $patient->save();

        return response()->json([
            'success' => true,
            'message' => "تم حذف ({$name}) من سجلك الطبي بنجاح.",
            'notes'   => $notes,
        ], 200);
    }

    /**
     * 4/ تحديث السجل الطبي بالكامل أو أجزاء منه
     * POST|PUT /api/v1/patient/medical-history
     */
    public function update(UpdateMedicalHistoryRequest $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);

        if (!$patient) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا للمرضى المسجلين.',
            ], 403);
        }

        $data = $request->validated();
        $notes = $this->getNormalizedNotes($patient);

        if (array_key_exists('blood_type', $data)) {
            $notes['blood_type'] = $data['blood_type'];
        }

        if (array_key_exists('chronic_conditions', $data)) {
            $notes['chronic_conditions'] = is_array($data['chronic_conditions'])
                ? array_values(array_unique(array_filter(array_map('trim', $data['chronic_conditions']))))
                : [];
        }

        if (array_key_exists('allergies', $data)) {
            $notes['allergies'] = is_array($data['allergies'])
                ? array_values(array_unique(array_filter(array_map('trim', $data['allergies']))))
                : (is_string($data['allergies']) ? trim($data['allergies']) : null);
        }

        if (array_key_exists('emergency_contact', $data)) {
            $notes['emergency_contact'] = $data['emergency_contact'];
        }

        $notes['updated_at'] = now()->format('Y-m-d H:i:s');

        $patient->notes = $notes;
        $patient->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث السجل الطبي بنجاح.',
            'notes'   => $notes,
        ], 200);
    }

    /**
     * استخراج مصفوفة notes بشكل آمن ومنظم
     */
    protected function getNormalizedNotes(Patient $patient): array
    {
        $notes = $patient->notes;

        if (is_string($notes)) {
            $decoded = json_decode($notes, true);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($notes) ? $notes : [];
    }

    /**
     * تحويل الحساسية إلى مصفوفة نصوص دائماً للعرض
     */
    protected function formatAllergiesList(mixed $allergies): array
    {
        if (is_array($allergies)) {
            return array_values(array_filter(array_map('trim', $allergies)));
        }

        if (is_string($allergies) && trim($allergies) !== '') {
            // دعم الفصل بفاصلة عربية أو إنجليزية بتقسيم سليم لـ UTF-8
            $parts = preg_split('/[,،]+/u', $allergies);
            return array_values(array_filter(array_map('trim', $parts ?: [$allergies])));
        }

        return [];
    }

    /**
     * تحديد المريض الحالي مع دعم الـ Workspace
     */
    protected function resolveActingUserPatient(Request $request): ?Patient
    {
        $user = $request->user();
        return $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;
    }
}
