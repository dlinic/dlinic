<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\ClinicVideo\Http\Requests\VideoCategoryRequest;
use Modules\ClinicVideo\Services\VideoCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\ClinicVideo\Http\Resources\VideoCategoryResource;

/**
 * VideoCategoryController
 * -----------------------
 * إدارة تصنيفات فيديوهات العيادة (عرض، إضافة، تعديل، حذف).
 * تدعم الـ Multi-Tenancy وهيدر العيادة X-Clinic-ID.
 */
class VideoCategoryController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected VideoCategoryService $categoryService
    ) {}

    /**
     * عرض قائمة تصنيفات الفيديوهات للعيادة.
     * GET /api/v1/clinic-video-categories
     * GET /api/v1/doctor/video-categories
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $categories = $this->categoryService->listCategories($clinicId);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'count'     => $categories->count(),
            'data'      => VideoCategoryResource::collection($categories),
        ]);
    }

    /**
     * تفاصيل تصنيف محدد.
     * GET /api/v1/clinic-video-categories/{id}
     * GET /api/v1/doctor/video-categories/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $category = $this->categoryService->findCategory($clinicId, $id);

        if (! $category) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('تصنيف الفيديو المطلوب غير موجود أو لا ينتمي لهذه العيادة.'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data'    => new VideoCategoryResource($category),
        ]);
    }

    /**
     * إنشاء تصنيف فيديو جديد للعيادة.
     * POST /api/v1/clinic-video-categories
     * POST /api/v1/doctor/video-categories
     */
    public function store(VideoCategoryRequest $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->categoryService->createCategory($clinicId, $request->validated());

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * تعديل تصنيف فيديو موجود.
     * PUT /api/v1/clinic-video-categories/{id}
     * PUT /api/v1/doctor/video-categories/{id}
     */
    public function update(VideoCategoryRequest $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->categoryService->updateCategory($clinicId, $id, $request->validated());

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * حذف تصنيف فيديو.
     * DELETE /api/v1/clinic-video-categories/{id}
     * DELETE /api/v1/doctor/video-categories/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->categoryService->deleteCategory($clinicId, $id);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }
}
