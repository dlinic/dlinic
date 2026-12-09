<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Appointment\Http\Requests\StoreCategoryRequest;
use Modules\Appointment\Http\Requests\UpdateCategoryRequest;
use Modules\Appointment\Http\Resources\CategoryResource;
use Modules\Appointment\Http\Resources\ServiceResource;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Services\CategoryManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected CategoryManagementService $categoryService
    ) {}

    /**
     * عرض قائمة تصنيفات العيادة مع الخدمات التابعة لها.
     * يدعم كلاً من الطاقم الطبي والمرضى في بيئات Workspace / Single Clinic.
     *
     * GET /api/v1/categories
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = $this->resolveActingClinicId($request, $user);

        // إذا كان المستخدم مريضاً، نعرض فقط الخدمات المفعلة، أما الطبيب فيمكنه التحديد أو عرض الكل
        $onlyActive = ($user instanceof Patient)
            ? true
            : ($request->has('is_active') ? $request->boolean('is_active') : null);

        $result = $this->categoryService->listCategories(
            $clinicId,
            $request->boolean('with_services', true),
            $onlyActive,
            $request->input('branch_id')
        );

        return $this->moduleApiResponse([
            'success'                => true,
            'clinic_id'              => $clinicId,
            'count'                  => $result['categories']->count(),
            'data'                   => CategoryResource::collection($result['categories']),
            'uncategorized_services' => ServiceResource::collection($result['uncategorized_services']),
        ]);
    }

    /**
     * عرض مخصص للمريض: يرجع تصنيفات العيادة والخدمات النشطة فقط.
     *
     * GET /api/v1/patient/categories
     */
    public function patientIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->categoryService->listCategories(
            $clinicId,
            true,
            true, // Only active services for patients
            $request->input('branch_id')
        );

        return $this->moduleApiResponse([
            'success'                => true,
            'clinic_id'              => $clinicId,
            'count'                  => $result['categories']->count(),
            'data'                   => CategoryResource::collection($result['categories']),
            'uncategorized_services' => ServiceResource::collection($result['uncategorized_services']),
        ]);
    }

    /**
     * إضافة تصنيف جديد للعيادة (خاص بالطاقم الطبي المصرح له).
     *
     * POST /api/v1/categories
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->categoryService->createCategory($clinicId, $request->validated());

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data'    => new CategoryResource($result['category']),
        ], 201);
    }

    /**
     * عرض تفاصيل تصنيف محدد مع الخدمات التابعة له.
     *
     * GET /api/v1/categories/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = $this->resolveActingClinicId($request, $user);

        $onlyActive = ($user instanceof Patient)
            ? true
            : ($request->has('is_active') ? $request->boolean('is_active') : null);

        $category = $this->categoryService->findCategory($clinicId, $id, true, $onlyActive);

        if (!$category) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('التصنيف المطلوب غير موجود أو غير مصرح لك بالوصول إليه.'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data'    => new CategoryResource($category),
        ]);
    }

    /**
     * تعديل بيانات تصنيف طبي تابع للعيادة.
     *
     * PUT/PATCH /api/v1/categories/{id}
     */
    public function update(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->categoryService->updateCategory($clinicId, $id, $request->validated());

        if (!$result['success']) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => $result['message'],
            ], $result['status_code']);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data'    => new CategoryResource($result['category']),
        ]);
    }

    /**
     * حذف تصنيف طبي تابع للعيادة (إذا لم يكن مرتبطاً بأي خدمات).
     *
     * DELETE /api/v1/categories/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->categoryService->deleteCategory($clinicId, $id);

        if (!$result['success']) {
            return $this->moduleApiResponse([
                'success'        => false,
                'message'        => $result['message'],
                'services_count' => $result['services_count'] ?? null,
                'services'       => $result['services'] ?? null,
            ], $result['status_code']);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
        ]);
    }
}
