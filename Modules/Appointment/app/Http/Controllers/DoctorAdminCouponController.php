<?php

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ApiResponse;
use App\Models\Clinic;
use Modules\Appointment\Models\ClinicCoupon;
use Modules\Appointment\Http\Requests\UpsertClinicCouponRequest;
use Modules\Appointment\Services\ClinicCouponManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DoctorAdminCouponController extends Controller
{
    public function __construct(protected ClinicCouponManagementService $coupons) {}

    public function index(Request $request): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        return ApiResponse::success(
            $this->coupons->listForClinic($clinicId),
            __('تم جلب الكوبونات بنجاح.')
        );
    }

    public function store(UpsertClinicCouponRequest $request): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        $coupon = $this->coupons->create($clinicId, $request->normalizedData());

        return ApiResponse::success($coupon, __('تم إنشاء الكوبون بنجاح.'), 201);
    }

    public function update(UpsertClinicCouponRequest $request, int $id): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        $coupon = $this->findCoupon($id, $clinicId);
        if ($coupon instanceof JsonResponse) {
            return $coupon;
        }

        $coupon = $this->coupons->update($coupon, $request->normalizedData());

        return ApiResponse::success($coupon->fresh(), __('تم تحديث الكوبون بنجاح.'));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        $coupon = $this->findCoupon($id, $clinicId);
        if ($coupon instanceof JsonResponse) {
            return $coupon;
        }

        $this->coupons->delete($coupon);

        return ApiResponse::success(null, __('تم حذف الكوبون بنجاح.'));
    }

    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        $coupon = $this->findCoupon($id, $clinicId);
        if ($coupon instanceof JsonResponse) {
            return $coupon;
        }

        $coupon = $this->coupons->toggle($coupon);

        return ApiResponse::success($coupon->fresh(), __('تم تحديث حالة الكوبون بنجاح.'));
    }

    private function clinicId(Request $request): int|JsonResponse
    {
        $header = $request->header('X-Clinic-ID');
        if (! is_numeric($header) || (int) $header < 1) {
            return ApiResponse::error(400, __('يجب إرسال X-Clinic-ID في ترويسة الطلب.'), 'CLINIC_ID_REQUIRED');
        }

        $clinicId = (int) $header;
        if (! Clinic::query()->whereKey($clinicId)->exists()) {
            return ApiResponse::error(404, __('العيادة المحددة غير موجودة.'), 'CLINIC_NOT_FOUND');
        }

        $model = new ClinicCoupon();
        if (! Schema::connection($model->getConnectionName())->hasTable('clinic_coupons')) {
            return ApiResponse::error(503, __('جدول الكوبونات غير متاح حالياً.'), 'COUPON_TABLE_UNAVAILABLE');
        }

        return $clinicId;
    }

    private function findCoupon(int $id, int $clinicId): ClinicCoupon|JsonResponse
    {
        $coupon = $this->coupons->findForClinic($id, $clinicId);

        return $coupon ?? ApiResponse::error(404, __('الكوبون غير موجود.'), 'COUPON_NOT_FOUND');
    }

}
