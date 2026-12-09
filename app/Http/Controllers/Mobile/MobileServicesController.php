<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Patient;
use App\Services\Mobile\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MobileServicesController extends Controller
{
    public function __invoke(Request $request, BookingService $bookingService): View
    {
        $patient = auth('patient')->user() ?? $request->user();
        $rawClinicId = $patient instanceof Patient
            ? $patient->clinic_id
            : ($request->query('clinic_id') ?? session('active_clinic_id') ?? $request->cookie('active_clinic_id'));

        if ($rawClinicId !== null && (! is_scalar($rawClinicId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId))) {
            throw ValidationException::withMessages(['clinic_id' => __('معرف العيادة غير صالح.')]);
        }

        $clinic = $rawClinicId
            ? Clinic::whereKey((int) $rawClinicId)->where('status', 'active')->first()
            : null;

        // Fallback to active clinic in preview/simulator or single clinic mode
        if (! $clinic && (! app()->environment('production') || config('clinicapps.app_mode') === 'single_clinic')) {
            $clinic = Clinic::where('status', 'active')->first();
        }

        $services = $bookingService->getAvailableServices($clinic?->id);

        // Exclude inactive services from patient catalog display
        $services = array_values(array_filter($services, function ($service) {
            return ! isset($service['is_active']) || (bool) $service['is_active'] === true;
        }));

        foreach ($services as &$service) {
            $service['price'] = $service['price_formatted'] ?? (string) ($service['price'] ?? '');
            $service['instructions'] = $service['instructions'] ?? [];
            $service['booking_url'] = $clinic
                ? route('mobile.booking', ['clinic_id' => $clinic->id, 'service_id' => $service['id']])
                : null;
            $service['button_text'] = __('mobile.booking.book_service_now');
        }
        unset($service);

        return view('mobile.services.index', compact('clinic', 'services'));
    }
}
