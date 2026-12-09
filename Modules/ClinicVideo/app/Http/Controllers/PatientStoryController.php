<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Patient\Models\Patient;
use Modules\ClinicVideo\Services\StoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\ClinicVideo\Http\Resources\StoryResource;

/**
 * PatientStoryController
 * ----------------------
 * واجهة برمجة التطبيقات الخاصة بالمرضى لستوريز العيادة اليومية (24 ساعة):
 * 1. استعراض كافة الستوريز النشطة للعيادة مرتبة تصاعدياً حسب توقيت النشر.
 * 2. عرض الستوري مع شريط تقدم ومؤشرات الستوريز الشبيهة بالواتساب (WhatsApp-style story player).
 * 3. الإعجاب وإلغاء الإعجاب بالستوري (Like/Unlike Toggle).
 * 4. تسجيل مشاهدة الستوري فور فتحها (View Tracking).
 */
class PatientStoryController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected StoryService $storyService
    ) {}

    /**
     * قائمة ستوريز العيادة المنشورة خلال آخر 24 ساعة.
     * GET /api/v1/patient/stories
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);
        $patient = $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;

        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $stories = $this->storyService->listActiveStories($clinicId, $patient?->id, $branchId);

        return $this->moduleApiResponse([
            'success'              => true,
            'clinic_id'            => $clinicId,
            'count'                => $stories->count(),
            'has_unviewed_stories' => $stories->contains(fn($s) => ! $s->is_viewed),
            'data'                 => StoryResource::collection($stories),
        ]);
    }

    /**
     * عرض فيديو الستوري مع شريط تشغيل الواتساب وقائمة ستوريز الـ 24 ساعة.
     * تُحتسب مشاهدة تلقائياً بمجرد فتح الستوري.
     * GET /api/v1/patient/stories/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);
        $patient = $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;

        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $playback = $this->storyService->getStoryPlayback(
            $clinicId,
            $id,
            $patient ? (int) $patient->id : null,
            $request->ip(),
            $request->userAgent(),
            $branchId
        );

        if (! $playback) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('الستوري المطلوبة غير موجودة أو انتهت صلاحيتها (تم حذفها لمرور أكثر من 24 ساعة).'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'data'      => $playback,
        ]);
    }

    /**
     * الإعجاب بالستوري أو إلغاؤه (Like/Unlike Toggle).
     * POST /api/v1/patient/stories/{id}/like
     */
    public function toggleLike(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        if (! ($user instanceof Patient)) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('خاصية الإعجاب بالستوري متاحة فقط للمرضى.'),
            ], 403);
        }

        $patient = $this->resolveActingPatient($request, $user);
        $result = $this->storyService->toggleLike($clinicId, $id, (int) $patient->id);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * تسجيل مشاهدة الستوري يدوياً (اختياري، حيث يتم تسجيلها تلقائياً عند طلب الـ Show).
     * POST /api/v1/patient/stories/{id}/view
     */
    public function recordView(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);
        $patient = $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;

        $result = $this->storyService->recordView(
            $clinicId,
            $id,
            $patient ? (int) $patient->id : null,
            $request->ip(),
            $request->userAgent()
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }
}
