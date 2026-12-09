<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Http\Resources\ClinicApiPayloadResource;
use Modules\Clinic\Http\Resources\DoctorBranchesResource;
use Modules\Clinic\Http\Resources\PatientDoctorResource;
use Modules\Clinic\Services\PatientDoctorService;

class PatientDoctorController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(private readonly PatientDoctorService $patientDoctorService) {}

    /**
     * عرض الملف المهني لطبيب العيادة الحالية الخاصة بالمريض.
     *
     * GET /api/v1/patient/doctor
     */
    public function show(Request $request): JsonResponse
    {
        [$clinic, $doctor, $error] = $this->patientDoctorService->resolveClinicAndDoctor($request);

        if ($error || !$clinic || !$doctor) {
            return $this->respond($request, [
                'success' => false,
                'message' => $error ?: __('تعذر استرجاع بيانات العيادة أو الطبيب.'),
            ], 404);
        }

        return $this->respondWithDoctorData($doctor, $clinic, $request);
    }

    /**
     * عرض فروع العيادة ومواعيد عمل الطبيب بكل فرع وتفاصيل الورديات والتوفر اليومي.
     *
     * GET /api/v1/patient/doctor/branches
     */
    public function branches(Request $request): JsonResponse
    {
        [$clinic, $doctor, $error] = $this->patientDoctorService->resolveClinicAndDoctor($request);

        if ($error || !$clinic || !$doctor) {
            return $this->respond($request, [
                'success' => false,
                'message' => $error ?: __('تعذر استرجاع بيانات العيادة أو الطبيب.'),
            ], 404);
        }

        $branchesData = $this->patientDoctorService->getDoctorBranchesWithSchedules($clinic, $doctor, $request);

        return $this->respond($request, [
            'success' => true,
            'message' => __('تم استرجاع فروع ومواعيد الطبيب بنجاح.'),
            'data'    => new DoctorBranchesResource([
                'doctor'   => $doctor,
                'branches' => $branchesData,
            ]),
        ]);
    }

    /**
     * عرض جميع الشهادات والمؤهلات الأكاديمية للطبيب بناءً على العيادة المحددة للمريض.
     *
     * GET /api/v1/patient/doctor/certificates
     * GET /api/v1/patient/doctor-certificates
     */
    public function certificates(Request $request): JsonResponse
    {
        [$clinic, $doctor, $error] = $this->patientDoctorService->resolveClinicAndDoctor($request);

        if ($error || !$clinic || !$doctor) {
            return $this->respond($request, [
                'success' => false,
                'message' => $error ?: __('تعذر استرجاع بيانات العيادة أو الطبيب.'),
            ], 404);
        }

        $certificates = $this->patientDoctorService->doctorCertificates($doctor, $clinic);

        return $this->respond($request, [
            'success' => true,
            'message' => __('تم استرجاع شهادات الطبيب بنجاح.'),
            'clinic'  => [
                'id'   => $clinic->id,
                'name' => $clinic->localized('name'),
                'slug' => $clinic->slug,
            ],
            'doctor'  => [
                'id'                   => $doctor->id,
                'name'                 => $doctor->localized('name'),
                'title'                => $doctor->localized('title'),
                'specialty'            => $doctor->localized('specialty'),
                'avatar'               => $doctor->avatar_url,
                'featured_certificate' => $doctor->localized('featured_certificate'),
            ],
            'count'   => $certificates->count(),
            'data'    => $certificates->map(fn($cert) => [
                'id'          => $cert->id,
                'name'        => $cert->localized('name'),
                'institution' => $cert->localized('institution'),
                'year'        => (int) $cert->year,
            ])->values(),
        ]);
    }

    /**
     * عرض جميع الجوائز والتكريمات الشرفية للطبيب بناءً على العيادة المحددة للمريض.
     *
     * GET /api/v1/patient/doctor/awards
     * GET /api/v1/patient/doctor-awards
     */
    public function awards(Request $request): JsonResponse
    {
        [$clinic, $doctor, $error] = $this->patientDoctorService->resolveClinicAndDoctor($request);

        if ($error || !$clinic || !$doctor) {
            return $this->respond($request, [
                'success' => false,
                'message' => $error ?: __('تعذر استرجاع بيانات العيادة أو الطبيب.'),
            ], 404);
        }

        $awards = $this->patientDoctorService->doctorAwards($doctor, $clinic);

        return $this->respond($request, [
            'success' => true,
            'message' => __('تم استرجاع جوائز وتكريمات الطبيب بنجاح.'),
            'clinic'  => [
                'id'   => $clinic->id,
                'name' => $clinic->localized('name'),
                'slug' => $clinic->slug,
            ],
            'doctor'  => [
                'id'                   => $doctor->id,
                'name'                 => $doctor->localized('name'),
                'title'                => $doctor->localized('title'),
                'specialty'            => $doctor->localized('specialty'),
                'avatar'               => $doctor->avatar_url,
                'featured_certificate' => $doctor->localized('featured_certificate'),
            ],
            'count'   => $awards->count(),
            'data'    => $awards->map(fn($award) => [
                'id'           => $award->id,
                'title'        => $award->localized('title'),
                'organization' => $award->localized('organization'),
                'year'         => (int) $award->year,
            ])->values(),
        ]);
    }

    /**
     * بناء الرد النهائي لبيانات الطبيب مع التوفر والشهادات.
     */
    protected function respondWithDoctorData(ClinicStaff $doctor, ?Clinic $clinic, Request $request): JsonResponse
    {
        // 1. حساب مدى توفر الطبيب في الوقت الحالي
        $availability = $this->patientDoctorService->profileAvailability($doctor, $request);

        // 2. جلب شهادتين فقط من شهاداته (الأحدث)
        $certificates = $this->patientDoctorService->profileCertificates($doctor);

        $payload = [
            'doctor'       => $doctor,
            'availability' => $availability,
            'certificates' => $certificates,
        ];

        return $this->respond($request, [
            'success' => true,
            'message' => __('تم استرجاع بيانات الطبيب بنجاح.'),
            'data'    => new PatientDoctorResource($payload),
        ]);
    }

    private function respond(Request $request, array $payload, int $status = 200): JsonResponse
    {
        return $this->moduleApiResponse((new ClinicApiPayloadResource($payload))->resolve($request), $status);
    }

}

