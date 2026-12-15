<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\PatientProfileService;
use Illuminate\Contracts\View\View;

class PatientProfileController extends Controller
{
    use \App\Http\Controllers\Concerns\SerializesMobileApiPayload;

    public function __construct(
        protected PatientProfileService $profileService
    ) {}

    /**
     * Display the mobile patient profile & medical records screen.
     *
     * @return View
     */
    public function index(\Illuminate\Http\Request $request): View
    {
        $profile = $this->profileService->getPatientProfile($request);

        return view('mobile.profile.index', compact('profile'));
    }

    /**
     * Display the localized clinic terms, consent and privacy screen.
     */
    public function terms(\Illuminate\Http\Request $request): View
    {
        $data = $this->profileService->getClinicPolicies($request);

        return view('mobile.profile.terms', compact('data'));
    }

    /**
     * The patient asks to delete their account: one request per clinic file the account
     * holds, reviewed by the platform (the existing deletion review).
     */
    public function requestAccountDeletion(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $patient = auth('patient')->user() ?? $request->user();
        abort_unless($patient instanceof \Modules\Patient\Models\Patient && $patient->clinic_id, 401, __('mobile.backend.profile.login_patient_linked_clinic'));

        // The person's files in every clinic, whichever clinic database holds them.
        $files = $patient->global_profile_id
            ? collect(app(\App\Services\Tenancy\TenantManager::class)->forEachDatabaseReadOnly(
                fn () => \Modules\Patient\Models\Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                    ->where('global_profile_id', $patient->global_profile_id)->get(['id', 'clinic_id'])->all()
            ))->flatten(1)->unique(fn ($file) => $file->clinic_id.':'.$file->id)->values()
            : collect([$patient]);

        $service = app(\Modules\Patient\Services\AccountDeletionRequestService::class);
        foreach ($files as $file) {
            app(\App\Services\Tenancy\TenantManager::class)->runForRequiredClinic((int) $file->clinic_id, function () use ($service, $file) {
                $full = \Modules\Patient\Models\Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->whereKey($file->id)->first();
                if ($full) {
                    $service->submit($full);
                }
            });
        }

        return $this->mobileApiResponse(['success' => true, 'message' => __('تم استلام طلب حذف حسابك، وسيتم مراجعته وتنفيذه خلال أيام قليلة.')]);
    }

    /** Whether this patient already has a deletion request waiting for review. */
    public static function hasPendingDeletion(mixed $patient): bool
    {
        if (! $patient instanceof \Modules\Patient\Models\Patient) {
            return false;
        }

        return \Modules\Patient\Models\AccountDeletionRequest::query()
            ->where('patient_id', $patient->getKey())->where('status', 'pending')->exists();
    }
}
