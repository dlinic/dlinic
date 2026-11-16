<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Patient\Models\Patient;
use Modules\Clinic\Services\WorkspaceService;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Http\Requests\ResolveWorkspaceQrRequest;
use Modules\Clinic\Http\Requests\StaffCheckPhoneRequest;
use Modules\Clinic\Http\Requests\SwitchWorkspaceClinicRequest;
use Modules\Clinic\Http\Requests\WorkspaceContextRequest;
use Modules\Clinic\Http\Resources\PatientWorkspaceResource;
use Modules\Clinic\Http\Resources\WorkspaceClinicResource;

/**
 * WorkspaceController
 * --------------------
 * الـ API الذي يستهلكه تطبيق "Dlinic" المشتركة فقط (وليس تطبيقات White-label
 * المستقلة، التي تعتمد على ClinicAppConfigController كما هو معمول به بالفعل).
 */
class WorkspaceController extends Controller
{
    use SerializesModuleApiPayload;

    protected WorkspaceService $workspaceService;

    public function __construct(WorkspaceService $workspaceService)
    {
        $this->workspaceService = $workspaceService;
    }

    /**
     * فكّ توكن QR ممسوح من تطبيق المريض، وإرجاع بيانات العيادة العامة فقط
     * لعرض شاشة تأكيد الإضافة قبل بدء تسجيل الدخول (OTP) الفعلي لهذا الـ Workspace.
     *
     * POST /api/v1/workspace/resolve
     * Body: { "token": "..." }
     */
    public function resolveQr(ResolveWorkspaceQrRequest $request)
    {
        $tokenOrCode = (string) ($request->validated('token') ?? $request->validated('code') ?? $request->validated('short_code'));

        try {
            $clinic = $this->workspaceService->resolveQrToken($tokenOrCode);
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'clinic' => new WorkspaceClinicResource($clinic),
        ]);
    }

    /**
     * فحص رقم هاتف موظف العيادة بطريقة آمنة ومحايدة لمنع استغلال تعداد الأرقام (Phone Enumeration Prevention).
     * لا يتم إرجاع أي مصفوفات matches أو metadata للعيادات/الموظفين قبل إثبات الملكية وتقديم بيانات الاعتماد.
     *
     * POST /api/v1/workspace/staff/check-phone
     * Body: { "phone": "01xxxxxxxxx" }
     */
    public function staffCheckPhone(StaffCheckPhoneRequest $request)
    {
        return $this->moduleApiResponse([
            'success' => true,
            'message' => 'إذا كان رقم الهاتف مرتبطاً بحساب طاقم نشط، يرجى المتابعة لإدخال بيانات الاعتماد وتأكيد الدخول.',
            'requires_auth' => true,
        ], 200);
    }

    /**
     * جلب جميع عيادات الـ Workspace التي يتابع معها المريض المسجّل.
     *
     * GET /api/v1/workspace/my-clinics
     */
    public function myClinics(WorkspaceContextRequest $request)
    {
        $user = $request->user();

        $isPatient = $user instanceof Patient && (bool) $user->global_profile_id;
        $isGlobal = ($user instanceof \Modules\Auth\Models\PatientGlobalProfile) || ($user instanceof \Modules\Auth\Models\PatientGlobalProfile);

        if (! $isPatient && ! $isGlobal) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة (Workspace).',
            ], 403);
        }

        try {
            $records = $this->workspaceService->getPatientWorkspaces(
                $user,
                $request->getValidatedClinicId()
            );
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data' => PatientWorkspaceResource::collection($records),
        ]);
    }

    /**
     * اختيار عيادة محددة والتبديل إليها لمتابعة الحجز والتعامل معها.
     *
     * POST /api/v1/workspace/switch
     * Body: { "clinic_id": 2 }
     */
    public function switchClinic(SwitchWorkspaceClinicRequest $request)
    {
        $user = $request->user();

        $isPatient = $user instanceof Patient && (bool) $user->global_profile_id;
        $isGlobal = ($user instanceof \Modules\Auth\Models\PatientGlobalProfile) || ($user instanceof \Modules\Auth\Models\PatientGlobalProfile);

        if (! $isPatient && ! $isGlobal) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة (Workspace).',
            ], 403);
        }

        try {
            $result = $this->workspaceService->switchWorkspaceClinic(
                $user,
                (int) $request->validated('clinic_id')
            );
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return $this->moduleApiResponse($result);
    }

    /**
     * جلب بيانات العيادة/الطبيب الحالي النشط للمريض وسياق حسابه ومواعيده القادمة.
     *
     * GET /api/v1/workspace/current
     */
    public function currentClinic(WorkspaceContextRequest $request)
    {
        $user = $request->user();

        $isPatient = $user instanceof Patient && (bool) $user->global_profile_id;
        $isGlobal = ($user instanceof \Modules\Auth\Models\PatientGlobalProfile) || ($user instanceof \Modules\Auth\Models\PatientGlobalProfile);

        if (! $isPatient && ! $isGlobal) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة (Workspace).',
            ], 403);
        }

        try {
            $data = $this->workspaceService->getCurrentPatientWorkspace(
                $user,
                $request->getValidatedClinicId()
            );
        } catch (ValidationException $e) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('[WorkspaceController] Failed to get current patient workspace: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            return $this->moduleApiResponse([
                'success' => false,
                'message' => 'تعذر تحميل بيانات العيادة الحالية. يرجى المحاولة لاحقاً.',
            ], 500);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data' => $data,
        ]);
    }
}
