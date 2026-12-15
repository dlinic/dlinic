<?php

namespace Modules\Appointment\Services;

use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\ClinicCoupon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentCouponService
{
    public function quote(Appointment $appointment, string $code): array
    {
        $coupon = $this->findValidCoupon((int) $appointment->clinic_id, $code);
        $base = $this->baseAmount($appointment);
        $discount = $this->discount($coupon, $base);

        return [
            'code' => $coupon->code,
            'discount_amount' => $discount,
            'subtotal' => $base,
            'total' => max(0, round($base - $discount, 2)),
        ];
    }

    public function apply(Appointment $appointment, ?string $code, bool $consume): void
    {
        DB::transaction(function () use ($appointment, $code, $consume) {
            $lockedAppointment = Appointment::query()->whereKey($appointment->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedAppointment->coupon_used_at && $lockedAppointment->coupon_code !== mb_strtoupper(trim((string) $code))) {
                throw ValidationException::withMessages(['coupon_code' => __('تم استخدام كوبون هذا الحجز بالفعل ولا يمكن استبداله.')]);
            }
            if (! $code) {
                if ($lockedAppointment->coupon_id && ! $lockedAppointment->coupon_used_at) {
                    $lockedAppointment->coupon_id = null;
                    $lockedAppointment->coupon_code = null;
                    $lockedAppointment->coupon_discount = 0;
                }
                $lockedAppointment->save();
                return;
            }

            $coupon = $this->findValidCoupon((int) $lockedAppointment->clinic_id, $code, true, (int) $lockedAppointment->getKey());
            $lockedAppointment->coupon_id = $coupon->id;
            $lockedAppointment->coupon_code = $coupon->code;
            $lockedAppointment->coupon_discount = $this->discount($coupon, $this->baseAmount($lockedAppointment));
            if ($consume && ! $lockedAppointment->coupon_used_at) {
                $coupon->increment('used_count');
                $lockedAppointment->coupon_used_at = now();
            }
            $lockedAppointment->save();
        });
    }

    public function consume(Appointment $appointment): void
    {
        if (! $appointment->coupon_id || $appointment->coupon_used_at) return;
        DB::transaction(function () use ($appointment) {
            $lockedAppointment = Appointment::query()->whereKey($appointment->getKey())->lockForUpdate()->first();
            if (! $lockedAppointment || ! $lockedAppointment->coupon_id || $lockedAppointment->coupon_used_at) return;
            $coupon = ClinicCoupon::query()->whereKey($lockedAppointment->coupon_id)->lockForUpdate()->first();
            if (! $coupon) return;
            // The use limit was reserved when the coupon was applied; never count past it.
            if ($coupon->max_uses !== null && (int) $coupon->used_count >= (int) $coupon->max_uses) {
                $lockedAppointment->coupon_used_at = now();
                $lockedAppointment->save();

                return;
            }
            $coupon->increment('used_count');
            $lockedAppointment->coupon_used_at = now();
            $lockedAppointment->save();
        });
    }

    /** The booking's real price (follow-up fee, online consultation fee, or service price). */
    public function baseAmount(Appointment $appointment): float
    {
        return round(app(AppointmentService::class)->bookingPrice($appointment), 2);
    }

    private function findValidCoupon(int $clinicId, string $code, bool $lock = false, ?int $forAppointmentId = null): ClinicCoupon
    {
        $query = ClinicCoupon::query()->where('clinic_id', $clinicId)->whereRaw('UPPER(code) = ?', [mb_strtoupper(trim($code))]);
        if ($lock) $query->lockForUpdate();
        $coupon = $query->first();
        if (! $coupon || ! $this->valid($coupon, $lock ? $forAppointmentId : null)) {
            throw ValidationException::withMessages(['coupon_code' => __('الكوبون غير صالح أو منتهي أو اكتمل حد استخدامه.')]);
        }
        return $coupon;
    }

    /**
     * When applying (under the coupon's lock), other open bookings already holding the coupon
     * count too: otherwise a coupon for one use could be put on several online bookings
     * before any of them is paid.
     */
    private function valid(ClinicCoupon $coupon, ?int $forAppointmentId = null): bool
    {
        $today = now()->toDateString();
        if (! $coupon->is_active
            || ($coupon->start_date && $coupon->start_date->toDateString() > $today)
            || ($coupon->expires_at && $coupon->expires_at->toDateString() < $today)) {
            return false;
        }
        if ($coupon->max_uses === null) {
            return true;
        }
        $taken = (int) $coupon->used_count;
        if ($forAppointmentId !== null) {
            $taken += Appointment::query()
                ->where('coupon_id', $coupon->id)
                ->whereNull('coupon_used_at')
                ->whereKeyNot($forAppointmentId)
                ->whereNotIn('status', ['cancelled', 'rejected', 'no_show', 'completed'])
                ->count();
        }

        return $taken < (int) $coupon->max_uses;
    }

    private function discount(ClinicCoupon $coupon, float $base): float
    {
        $amount = $coupon->discount_type === 'percentage'
            ? $base * ((float) $coupon->discount_value / 100)
            : (float) $coupon->discount_value;
        return round(min($base, max(0, $amount)), 2);
    }
}
