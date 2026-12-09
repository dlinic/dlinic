<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Services\Mobile\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MobileDoctorProfileController extends Controller
{
    public function __invoke(Request $request, BookingService $bookingService): View
    {
        $patient = auth('patient')->user() ?? $request->user();
        $rawClinicId = $patient instanceof Patient
            ? $patient->clinic_id
            : ($request->query('clinic_id') ?? session('active_clinic_id') ?? $request->cookie('active_clinic_id'));
        $rawDoctorId = $request->query('doctor_id');

        foreach (['clinic_id' => $rawClinicId, 'doctor_id' => $rawDoctorId] as $field => $value) {
            if ($value !== null && (! is_scalar($value) || ! preg_match('/^[1-9][0-9]*$/', (string) $value))) {
                throw ValidationException::withMessages([$field => __('المعرف غير صالح.')]);
            }
        }

        $clinic = $rawClinicId
            ? Clinic::whereKey((int) $rawClinicId)->where('status', 'active')->first()
            : null;
        $doctorQuery = ClinicStaff::query()
            ->where('staff_type', 'doctor')
            ->where('is_active', true);

        if ($clinic) {
            $doctorQuery->where('clinic_id', $clinic->id);
        }
        if ($rawDoctorId !== null) {
            $doctorQuery->whereKey((int) $rawDoctorId);
        }

        $doctor = ($clinic || $rawDoctorId !== null) ? $doctorQuery->first() : null;
        if ($doctor && ! $clinic) {
            $clinic = $doctor->clinic()->where('status', 'active')->first();
        }
        if ($clinic && $doctor && (int) $doctor->clinic_id !== (int) $clinic->id) {
            $doctor = null;
        }

        $branches = $clinic
            ? $clinic->branches()->where('status', 'active')->orderBy('name')->get()
            : collect();
        $coupons = $clinic ? $clinic->coupons()->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'))
            ->latest()->get() : collect();
        $services = $bookingService->getAvailableServices($clinic?->id);
        $services = array_values(array_filter($services, function ($service) {
            return ! isset($service['is_active']) || (bool) $service['is_active'] === true;
        }));

        foreach ($services as &$service) {
            $service['price'] = $service['price_formatted'] ?? (string) ($service['price'] ?? '');
            $service['instructions'] = $service['instructions'] ?? [];
            $service['booking_url'] = $clinic
                ? route('mobile.booking', ['clinic_id' => $clinic->id, 'doctor_id' => $doctor?->id, 'service_id' => $service['id']])
                : null;
            $service['button_text'] = __('mobile.booking.book_service_now');
        }
        unset($service);

        return view('mobile.doctor-profile', compact('doctor', 'clinic', 'branches', 'services', 'coupons'));
    }
}
