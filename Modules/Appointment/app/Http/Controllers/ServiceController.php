<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Requests\Api\Service\StoreServiceRequest;
use App\Http\Requests\Api\Service\UpdateServiceRequest;
use App\Http\Resources\Api\ServiceResource;
use Modules\Appointment\Services\ServiceManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected ServiceManagementService $serviceService
    ) {}

    /**
     * عرض قائمة خدمات العيادة (مع إمكانية الفلترة بالفرع أو حالة النشاط).
     *
     * GET /api/v1/services
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $services = $this->serviceService->listServices(
            (int) $clinicId,
            $request->input('branch_id'),
            $request->boolean('include_global', true),
            $request->has('is_active') ? $request->boolean('is_active') : null
        );

        return response()->json([
            'success'   => true,
            'clinic_id' => $clinicId,
            'count'     => $services->count(),
            'data'      => ServiceResource::collection($services),
        ]);
    }

    /**
     * إنشاء وحفظ خدمة طبية جديدة للعيادة.
     *
     * POST /api/v1/services
     */
    public function store(StoreServiceRequest $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $result = $this->serviceService->createService($clinicId, $request->validated());

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'errors'  => $result['errors'] ?? null,
            ], $result['status_code']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data'    => new ServiceResource($result['service']),
        ], 201);
    }

    /**
     * عرض تفاصيل خدمة معينة تابعة للعيادة.
     *
     * GET /api/v1/services/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $service = $this->serviceService->findService($clinicId, $id);

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بالوصول إليها.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new ServiceResource($service),
        ]);
    }

    /**
     * تعديل بيانات خدمة طبية تابعة للعيادة.
     *
     * PUT/PATCH /api/v1/services/{id}
     */
    public function update(UpdateServiceRequest $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $result = $this->serviceService->updateService($clinicId, $id, $request->validated());

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'errors'  => $result['errors'] ?? null,
            ], $result['status_code']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data'    => new ServiceResource($result['service']),
        ]);
    }

    /**
     * حذف خدمة طبية تابعة للعيادة.
     *
     * DELETE /api/v1/services/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $deleted = $this->serviceService->deleteService($clinicId, $id);

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بحذفها.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الخدمة بنجاح.',
        ]);
    }

    /**
     * تبديل حالة تفعيل الخدمة (Active / Inactive).
     *
     * PATCH /api/v1/services/{id}/toggle-status
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $service = $this->serviceService->toggleServiceStatus($clinicId, $id);

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بتعديل حالتها.',
            ], 404);
        }

        $statusText = $service->is_active ? 'تفعيل' : 'تعطيل';

        return response()->json([
            'success'   => true,
            'message'   => "تم {$statusText} الخدمة بنجاح.",
            'is_active' => $service->is_active,
            'data'      => new ServiceResource($service),
        ]);
    }
}
