<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Appointment\Http\Requests\StoreServiceRequest;
use Modules\Appointment\Http\Requests\UpdateServiceRequest;
use Modules\Appointment\Http\Resources\ServiceResource;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Services\ServiceManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected ServiceManagementService $serviceService
    ) {}

    /**
     * عرض قائمة خدمات العيادة (مع إمكانية الفلترة بالفرع أو التصنيف أو حالة النشاط).
     *
     * GET /api/v1/services
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $services = $this->serviceService->listServices(
            $clinicId,
            $request->input('branch_id'),
            $request->boolean('include_global', true),
            $request->has('is_active') ? $request->boolean('is_active') : null,
            $request->input('category_id')
        );

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'count'     => $services->count(),
            'data'      => ServiceResource::collection($services),
        ]);
    }

    /**
     * عرض مخصص للمريض: يرجع الخدمات المفعلة فقط للعيادة النشطة.
     *
     * GET /api/v1/patient/services
     */
    public function patientIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $services = $this->serviceService->listServices(
            $clinicId,
            $request->input('branch_id'),
            $request->boolean('include_global', true),
            true, // Only active services for patients
            $request->input('category_id')
        );

        return $this->moduleApiResponse([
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
            return $this->moduleApiResponse([
                'success' => false,
                'message' => $result['message'],
                'errors'  => $result['errors'] ?? null,
            ], $result['status_code']);
        }

        return $this->moduleApiResponse([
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
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = (int) $this->resolveActingClinicId($request, $user);

        $service = $this->serviceService->findService($clinicId, $id);

        if (!$service) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('الخدمة المطلوبة غير موجودة أو غير مصرح لك بالوصول إليها.'),
            ], 404);
        }

        return $this->moduleApiResponse([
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
            return $this->moduleApiResponse([
                'success' => false,
                'message' => $result['message'],
                'errors'  => $result['errors'] ?? null,
            ], $result['status_code']);
        }

        return $this->moduleApiResponse([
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
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('الخدمة المطلوبة غير موجودة أو غير مصرح لك بحذفها.'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم حذف الخدمة بنجاح.'),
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
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('الخدمة المطلوبة غير موجودة أو غير مصرح لك بتعديل حالتها.'),
            ], 404);
        }

        $statusText = $service->is_active ? 'تفعيل' : 'تعطيل';

        return $this->moduleApiResponse([
            'success'   => true,
            'message'   => $service->is_active ? __('تم تفعيل الخدمة بنجاح.') : __('تم تعطيل الخدمة بنجاح.'),
            'is_active' => $service->is_active,
            'data'      => new ServiceResource($service),
        ]);
    }
}
