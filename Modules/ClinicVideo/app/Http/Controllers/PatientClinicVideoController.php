<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Patient\Models\Patient;
use Modules\ClinicVideo\Services\ClinicVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\ClinicVideo\Http\Resources\ClinicVideoResource;
use Modules\ClinicVideo\Http\Resources\VideoCategoryResource;

/**
 * PatientClinicVideoController
 * ----------------------------
 * واجهة برمجة التطبيقات الخاصة بالمرضى لشاشة الفيديوهات والتصنيفات والتفاعلات:
 * 1. استعراض الفيديوهات مقسمة حسب التصنيفات والـ Tabs وتبويب "الكل".
 * 2. تفاصيل الفيديو (Show).
 * 3. الإعجاب وإلغاء الإعجاب بالفيديو (Like/Unlike Toggle).
 * 4. حفظ وإلغاء حفظ الفيديو في قائمة المريض (Save/Unsave Toggle).
 * 5. تسجيل مشاهدة الفيديو واحتسابها عند تجاوز 10 ثوانٍ (View Tracking).
 * 6. قائمة تصنيفات الفيديوهات للعيادة.
 * 7. قائمة الفيديوهات المحفوظة للمريض.
 */
class PatientClinicVideoController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected ClinicVideoService $videoService
    ) {}

    /**
     * استعراض شاشة الفيديوهات للمريض مع التصنيفات والتبويبات.
     * GET /api/v1/patient/clinic-videos
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);
        $patient = $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;

        $selectedTab = $request->input('tab', $request->input('category_id'));
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', \Modules\ClinicVideo\Services\ClinicVideoService::PATIENT_PAGE_SIZE);

        $data = $this->videoService->getPatientVideosData($clinicId, $patient?->id, $selectedTab, $branchId, $page, $perPage);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'data'      => $data,
        ]);
    }

    /**
     * عرض تفاصيل فيديو محدد للمريض.
     * GET /api/v1/patient/clinic-videos/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);
        $patient = $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;

        $video = $this->videoService->findActiveVideoForPatient($clinicId, $id, $patient?->id);

        if (! $video) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('الفيديو المطلوب غير موجود أو غير متاح حالياً.'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data'    => new ClinicVideoResource($video),
        ]);
    }

    /**
     * الضغط على زر الإعجاب (Like/Unlike Toggle).
     * POST /api/v1/patient/clinic-videos/{id}/like
     */
    public function toggleLike(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        if (! ($user instanceof Patient)) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('خاصية الإعجاب بالفيديوهات متاحة فقط للمرضى.'),
            ], 403);
        }

        $patient = $this->resolveActingPatient($request, $user);
        $result = $this->videoService->toggleLike($clinicId, $id, (int) $patient->id);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * الضغط على زر حفظ الفيديو في القائمة (Save/Unsave Toggle).
     * POST /api/v1/patient/clinic-videos/{id}/save
     */
    public function toggleSave(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        if (! ($user instanceof Patient)) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('خاصية حفظ الفيديوهات في القائمة متاحة فقط للمرضى.'),
            ], 403);
        }

        $patient = $this->resolveActingPatient($request, $user);
        $result = $this->videoService->toggleSave($clinicId, $id, (int) $patient->id);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * تسجيل مدة مشاهدة الفيديو واحتسابها كمشاهدة رسمية عند بلوغ 10 ثوانٍ فما فوق.
     * POST /api/v1/patient/clinic-videos/{id}/view
     */
    public function recordView(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);
        $patient = $user instanceof Patient ? $this->resolveActingPatient($request, $user) : null;

        $seconds = (int) (
            $request->input('seconds_watched')
            ?? $request->input('duration_watched')
            ?? $request->input('seconds')
            ?? 0
        );

        if ($seconds <= 0) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('يجب إرسال مدة المشاهدة بالثواني (seconds_watched) كقيمة رقمية موجبة.'),
            ], 422);
        }

        $result = $this->videoService->recordView(
            $clinicId,
            $id,
            $patient ? (int) $patient->id : null,
            $seconds,
            $request->ip(),
            $request->userAgent(),
            $request->boolean('completed')
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * قائمة تصنيفات الفيديوهات الخاصة بالعيادة.
     * GET /api/v1/patient/clinic-videos/categories
     */
    public function categories(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $categories = $this->videoService->listCategories($clinicId);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'data'      => VideoCategoryResource::collection($categories),
        ]);
    }

    /**
     * قائمة الفيديوهات المحفوظة في قائمة المريض.
     * GET /api/v1/patient/clinic-videos/saved
     */
    public function saved(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        if (! ($user instanceof Patient)) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('قائمة الفيديوهات المحفوظة متاحة فقط للمرضى.'),
            ], 403);
        }

        $patient = $this->resolveActingPatient($request, $user);
        $videos = $this->videoService->listSavedVideos($clinicId, (int) $patient->id);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'count'     => $videos->count(),
            'data'      => ClinicVideoResource::collection($videos),
        ]);
    }
}
