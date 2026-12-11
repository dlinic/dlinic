<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Patient\Http\Requests\DeleteMedicalRecordRequest;
use Modules\Patient\Http\Requests\StoreMedicalRecordRequest;
use Modules\Patient\Http\Requests\UpdateMedicalHistoryRequest;
use Modules\Patient\Http\Resources\MedicalHistoryPayloadResource;
use Modules\Patient\Models\Patient;
use Modules\Patient\Services\PatientMedicalHistoryService;

class PatientMedicalHistoryController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(protected PatientMedicalHistoryService $history) {}

    public function index(Request $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        if (! $patient) {
            return $this->respond(['success' => false, 'message' => __('غير مصرح بهذا الإجراء إلا للمرضى المسجلين.')], 403, $request);
        }

        $result = $this->history->index($patient, (string) $request->query('filter', 'all'));
        return $this->respond([
            'success' => true,
            'message' => __('تم استرجاع السجل الطبي بنجاح.'),
            'filter' => $result['filter'],
            'data' => $result['data'],
        ], 200, $request);
    }

    public function storeRecord(StoreMedicalRecordRequest $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        if (! $patient) {
            return $this->respond(['success' => false, 'message' => __('غير مصرح بهذا الإجراء إلا للمرضى المسجلين.')], 403, $request);
        }

        $result = $this->history->addRecord(
            $patient,
            (string) $request->validated('type'),
            trim((string) $request->validated('name'))
        );

        return $this->respond(['success' => true] + $result, 201, $request);
    }

    public function destroyRecord(DeleteMedicalRecordRequest $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        if (! $patient) {
            return $this->respond(['success' => false, 'message' => __('غير مصرح بهذا الإجراء إلا للمرضى المسجلين.')], 403, $request);
        }

        $result = $this->history->removeRecord(
            $patient,
            (string) $request->validated('type'),
            trim((string) $request->validated('name'))
        );

        return $this->respond(['success' => true] + $result, 200, $request);
    }

    public function update(UpdateMedicalHistoryRequest $request): JsonResponse
    {
        $patient = $this->resolveActingUserPatient($request);
        if (! $patient) {
            return $this->respond(['success' => false, 'message' => __('غير مصرح بهذا الإجراء إلا للمرضى المسجلين.')], 403, $request);
        }

        $notes = $this->history->update($patient, $request->validated());
        return $this->respond(['success' => true, 'message' => __('تم تحديث السجل الطبي بنجاح.'), 'notes' => $notes], 200, $request);
    }

    private function respond(array $payload, int $status, Request $request): JsonResponse
    {
        return $this->moduleApiResponse((new MedicalHistoryPayloadResource($payload))->resolve($request), $status);
    }

    private function resolveActingUserPatient(Request $request): ?Patient
    {
        $user = $request->user();
        return $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;
    }
}
