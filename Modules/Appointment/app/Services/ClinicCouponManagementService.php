<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Illuminate\Database\Eloquent\Collection;
use Modules\Appointment\Models\ClinicCoupon;

class ClinicCouponManagementService
{
    public function listForClinic(int $clinicId): Collection
    {
        return ClinicCoupon::query()->where('clinic_id', $clinicId)->latest()->get();
    }

    public function create(int $clinicId, array $data): ClinicCoupon
    {
        return ClinicCoupon::create($data + ['clinic_id' => $clinicId]);
    }

    public function findForClinic(int $couponId, int $clinicId): ?ClinicCoupon
    {
        return ClinicCoupon::query()->where('clinic_id', $clinicId)->find($couponId);
    }

    public function update(ClinicCoupon $coupon, array $data): ClinicCoupon
    {
        $coupon->update($data);

        return $coupon->fresh();
    }

    public function delete(ClinicCoupon $coupon): void
    {
        $coupon->delete();
    }

    public function toggle(ClinicCoupon $coupon): ClinicCoupon
    {
        $coupon->is_active = ! $coupon->is_active;
        $coupon->save();

        return $coupon->fresh();
    }
}
