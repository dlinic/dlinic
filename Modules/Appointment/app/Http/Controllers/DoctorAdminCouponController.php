<?php

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ApiResponse;
use App\Models\Clinic;
use Modules\Appointment\Models\ClinicCoupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DoctorAdminCouponController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        return ApiResponse::success(
            ClinicCoupon::query()->where('clinic_id', $clinicId)->latest()->get(),
            'تم جلب الكوبونات بنجاح.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        $validated = $this->validatedData($request, $clinicId);
        $coupon = ClinicCoupon::create($validated + ['clinic_id' => $clinicId]);

        return ApiResponse::success($coupon, 'تم إنشاء الكوبون بنجاح.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $clinicId = $this->clinicId($request);
        if ($clinicId instanceof JsonResponse) {
            return $clinicId;
        }

        $coupon = $this->findCoupon($id, $clinicId);
        if ($coupon instanceof JsonResponse) {
            return $coupon;
        }

        $coupon->update($this->validatedData($request, $clinicId, $coupon->id, true));

        return ApiResponse::success($coupon->fresh(), 'تم تحديث الكوبون بنجاح.');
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

        $coupon->delete();

        return ApiResponse::success(null, 'تم حذف الكوبون بنجاح.');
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

        $coupon->is_active = ! $coupon->is_active;
        $coupon->save();

        return ApiResponse::success($coupon->fresh(), 'تم تحديث حالة الكوبون بنجاح.');
    }

    private function clinicId(Request $request): int|JsonResponse
    {
        $header = $request->header('X-Clinic-ID');
        if (! is_numeric($header) || (int) $header < 1) {
            return ApiResponse::error(400, 'يجب إرسال X-Clinic-ID في ترويسة الطلب.', 'CLINIC_ID_REQUIRED');
        }

        $clinicId = (int) $header;
        if (! Clinic::query()->whereKey($clinicId)->exists()) {
            return ApiResponse::error(404, 'العيادة المحددة غير موجودة.', 'CLINIC_NOT_FOUND');
        }

        $model = new ClinicCoupon();
        if (! Schema::connection($model->getConnectionName())->hasTable('clinic_coupons')) {
            return ApiResponse::error(503, 'جدول الكوبونات غير متاح حالياً.', 'COUPON_TABLE_UNAVAILABLE');
        }

        return $clinicId;
    }

    private function findCoupon(int $id, int $clinicId): ClinicCoupon|JsonResponse
    {
        $coupon = ClinicCoupon::query()->where('clinic_id', $clinicId)->find($id);

        return $coupon ?? ApiResponse::error(404, 'الكوبون غير موجود.', 'COUPON_NOT_FOUND');
    }

    private function validatedData(Request $request, int $clinicId, ?int $ignoreId = null, bool $partial = false): array
    {
        $data = $request->all();
        // Accept the current screen's short field names as well as API/database names.
        if (array_key_exists('discount_type', $data) || array_key_exists('type', $data)) {
            $data['discount_type'] = $data['discount_type'] ?? $data['type'];
        }
        if (! isset($data['discount_value']) && isset($data['value'])) {
            $data['discount_value'] = $data['value'];
        }
        if (! isset($data['expires_at']) && isset($data['expires'])) {
            $data['expires_at'] = $data['expires'];
        }

        $connection = (new ClinicCoupon())->getConnectionName();
        $couponTable = $connection ? $connection.'.clinic_coupons' : 'clinic_coupons';
        $rules = [
            'code' => [$partial ? 'sometimes' : 'required', 'string', 'max:50', Rule::unique($couponTable, 'code')->where('clinic_id', $clinicId)->ignore($ignoreId)],
            'discount_type' => [$partial ? 'sometimes' : 'required', Rule::in(['fixed', 'percentage', 'percent'])],
            'discount_value' => [$partial ? 'sometimes' : 'required', 'numeric', 'gt:0'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'max_uses' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];

        $validated = validator($data, $rules)->validate();
        if (isset($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }
        if (($validated['discount_type'] ?? null) === 'percent') {
            $validated['discount_type'] = 'percentage';
        }
        if (! empty($validated['start_date']) && ! empty($validated['expires_at']) && $validated['expires_at'] < $validated['start_date']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'expires_at' => 'تاريخ الانتهاء يجب أن يكون بعد تاريخ البداية أو في نفس اليوم.',
            ]);
        }

        return $validated;
    }
}
