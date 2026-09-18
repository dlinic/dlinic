<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Admin\WorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

use Modules\Clinic\Http\Requests\ResolveWorkspaceQrRequest;
use Modules\Clinic\Http\Requests\StaffCheckPhoneRequest;
use Modules\Clinic\Http\Resources\WorkspaceClinicResource;
use Modules\Clinic\Http\Resources\WorkspaceStaffMatchResource;

/**
 * WorkspaceController
 * --------------------
 * الـ API الذي يستهلكه تطبيق "My Clinic" المشتركة فقط (وليس تطبيقات White-label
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
        try {
            $clinic = $this->workspaceService->resolveQrToken($request->validated('token'));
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
     * دخول الطاقم داخل تطبيق My Clinic - راجع 2.0، نفس منطق "شاشة الدخول الموحّدة"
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
}
