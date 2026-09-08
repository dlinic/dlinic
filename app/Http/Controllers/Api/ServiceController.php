<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Requests\Api\Service\StoreServiceRequest;
use App\Http\Requests\Api\Service\UpdateServiceRequest;
use App\Models\Branch;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    use ResolvesActingClinicContext;

    /**
     * عرض قائمة خدمات العيادة (مع إمكانية الفلترة بالفرع أو حالة النشاط).
     *
     * GET /api/v1/services
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $query = Service::where('clinic_id', $clinicId)
            ->with(['branch:id,name']);

        // فلترة اختيارية بالفرع
        if ($request->has('branch_id')) {
            $branchId = $request->input('branch_id');
            if ($branchId === null || $branchId === '' || $branchId === 'all') {
                // إذا تم طلب الخدمات العامة فقط
                $query->whereNull('branch_id');
            } else {
                $branchId = (int) $branchId;
                // إظهار خدمات هذا الفرع المحددة + الخدمات العامة على كل الفروع
                if ($request->boolean('include_global', true)) {
                    $query->scopeForBranch($branchId);
                } else {
                    $query->where('branch_id', $branchId);
                }
            }
        }

        // فلترة اختيارية بحالة التفعيل
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $services = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'success'   => true,
            'clinic_id' => $clinicId,
            'count'     => $services->count(),
            'data'      => $services,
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
        $clinicId = $this->resolveActingClinicId($request, $user);
        $data = $request->validated();

        // التحقق من أن الفرع الممرر (إن وُجد) يتبع لنفس العيادة
        if (!empty($data['branch_id'])) {
            $branchExists = Branch::where('id', $data['branch_id'])
                ->where('clinic_id', $clinicId)
                ->exists();

            if (!$branchExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'الفرع المحدد لا ينتمي إلى هذه العيادة.',
                    'errors'  => ['branch_id' => ['الفرع المحدد غير تابع لهذه العيادة.']],
                ], 422);
            }
        }

        $service = Service::create([
            'clinic_id' => $clinicId,
            'branch_id' => $data['branch_id'] ?? null,
            'title'     => $data['title'],
            'price'     => $data['price'],
            'is_active' => $data['is_active'] ?? true,
        ]);

        $service->load('branch:id,name');

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة الخدمة بنجاح.',
            'data'    => $service,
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
        $clinicId = $this->resolveActingClinicId($request, $user);

        $service = Service::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->with('branch:id,name')
            ->first();

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بالوصول إليها.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $service,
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
        $clinicId = $this->resolveActingClinicId($request, $user);

        $service = Service::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بتعديلها.',
            ], 404);
        }

        $data = $request->validated();

        // التحقق من تبعية الفرع للعيادة إذا تم إرساله
        if (array_key_exists('branch_id', $data) && !empty($data['branch_id'])) {
            $branchExists = Branch::where('id', $data['branch_id'])
                ->where('clinic_id', $clinicId)
                ->exists();

            if (!$branchExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'الفرع المحدد لا ينتمي إلى هذه العيادة.',
                    'errors'  => ['branch_id' => ['الفرع المحدد غير تابع لهذه العيادة.']],
                ], 422);
            }
        }

        $service->update($data);
        $service->load('branch:id,name');

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث بيانات الخدمة بنجاح.',
            'data'    => $service,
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
        $clinicId = $this->resolveActingClinicId($request, $user);

        $service = Service::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بحذفها.',
            ], 404);
        }

        $service->delete();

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
        $clinicId = $this->resolveActingClinicId($request, $user);

        $service = Service::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بتعديل حالتها.',
            ], 404);
        }

        $service->is_active = !$service->is_active;
        $service->save();
        $service->load('branch:id,name');

        $statusText = $service->is_active ? 'تفعيل' : 'تعطيل';

        return response()->json([
            'success'   => true,
            'message'   => "تم {$statusText} الخدمة بنجاح.",
            'is_active' => $service->is_active,
            'data'      => $service,
        ]);
    }
}
