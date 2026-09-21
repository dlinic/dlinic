<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Admin\WorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

use Modules\Clinic\Http\Requests\ResolveWorkspaceQrRequest;
use Modules\Clinic\Http\Requests\StaffCheckPhoneRequest;
use Modules\Clinic\Http\Requests\SwitchWorkspaceClinicRequest;
use Modules\Clinic\Http\Resources\WorkspaceClinicResource;
use Modules\Clinic\Http\Resources\WorkspaceStaffMatchResource;
use Modules\Clinic\Http\Resources\PatientWorkspaceResource;
use App\Models\Patient;

/**
 * WorkspaceController
 * --------------------
 * الـ API الذي يستهلكه تطبيق "Dlinic" المشتركة فقط (وليس تطبيقات White-label
 * المستقلة، التي تعتمد على ClinicAppConfigController كما هو معمول به بالفعل).
 */
class WorkspaceController extends Controller
{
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
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'clinic'  => new WorkspaceClinicResource($clinic),
        ]);
    }

    /**
     * البحث عن رقم جوال موظف طاقم عبر كل عيادات الـ Workspace (خطوة أولى من شاشة
     * دخول الطاقم داخل تطبيق Dlinic - راجع 2.0، نفس منطق "شاشة الدخول الموحّدة"
     * لكن ممتد عبر أكثر من عيادة بدل عيادة واحدة ثابتة من App Config).
     *
     * POST /api/v1/workspace/staff/check-phone
     * Body: { "phone": "01xxxxxxxxx" }
     */
    public function staffCheckPhone(StaffCheckPhoneRequest $request)
    {
        $matches = $this->workspaceService->findStaffAcrossWorkspaces($request->validated('phone'));

        if ($matches->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'لا يوجد حساب طاقم مرتبط بهذا الرقم في أي عيادة Workspace.',
            ], 404);
        }

        // حساب واحد فقط: التطبيق ينتقل مباشرة لشاشة كلمة المرور بهذه العيادة.
        // أكثر من حساب: التطبيق يعرض قائمة اختيار العيادة أولاً.
        return response()->json([
            'success' => true,
            'matches' => WorkspaceStaffMatchResource::collection($matches),
        ]);
    }

    /**
     * جلب جميع عيادات الـ Workspace التي يتابع معها المريض المسجّل.
     *
     * GET /api/v1/workspace/my-clinics
     */
    public function myClinics(Request $request)
    {
        $user = $request->user();

        if (!$user instanceof Patient || !$user->global_profile_id) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة (Workspace).',
            ], 403);
        }

        $currentClinicId = $request->header('X-Clinic-ID');

        try {
            $records = $this->workspaceService->getPatientWorkspaces(
                $user,
                $currentClinicId ? (int) $currentClinicId : null
            );
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data'    => PatientWorkspaceResource::collection($records),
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

        if (!$user instanceof Patient || !$user->global_profile_id) {
            return response()->json([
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
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return response()->json($result);
    }

    /**
     * جلب بيانات العيادة/الطبيب الحالي النشط للمريض وسياق حسابه ومواعيده القادمة.
     *
     * GET /api/v1/workspace/current
     */
    public function currentClinic(Request $request)
    {
        $user = $request->user();

        if (!$user instanceof Patient || !$user->global_profile_id) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة (Workspace).',
            ], 403);
        }

        $targetClinicId = $request->header('X-Clinic-ID') ?? $request->query('clinic_id');

        try {
            $data = $this->workspaceService->getCurrentPatientWorkspace(
                $user,
                $targetClinicId ? (int) $targetClinicId : null
            );
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
