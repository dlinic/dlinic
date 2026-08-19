<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Admin\WorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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
    public function resolveQr(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
        ]);

        try {
            $clinic = $this->workspaceService->resolveQrToken($request->input('token'));
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'clinic'  => [
                'id'            => $clinic->id,
                'name'          => $clinic->name,
                'doctor_name'   => $clinic->doctor_name,
                'logo_url'      => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
                'primary_color' => $clinic->primary_color,
            ],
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
    public function staffCheckPhone(Request $request)
    {
        $request->validate([
            'phone' => ['required', 'string'],
        ]);

        $matches = $this->workspaceService->findStaffAcrossWorkspaces($request->input('phone'));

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
            'matches' => $matches->map(fn($staff) => [
                'clinic_id'     => $staff->clinic_id,
                'clinic_name'   => $staff->clinic->name,
                'clinic_logo'   => $staff->clinic->logo ? asset('storage/' . $staff->clinic->logo) : null,
                'staff_type'    => $staff->staff_type,
            ]),
        ]);
    }
}