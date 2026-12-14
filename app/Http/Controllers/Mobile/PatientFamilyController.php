<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileBrowserSession;
use App\Services\Patient\FamilyMemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Auth\Models\PatientGlobalProfile;

/**
 * Family members screen: the account adds the people it books for (parents, children...).
 */
class PatientFamilyController extends Controller
{
    use \App\Http\Controllers\Concerns\SerializesMobileApiPayload;

    public function __construct(private readonly FamilyMemberService $family) {}

    public function index(Request $request): View
    {
        $guardian = $this->guardian($request);

        return view('mobile.profile.family-members', [
            'members' => $guardian ? $this->family->members($guardian) : [],
            'guardians' => $guardian ? $this->family->guardiansOf($guardian) : [],
            'available' => $guardian !== null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $guardian = $this->guardian($request);
        abort_unless($guardian, 403);
        $request->validate([
            'name' => 'required|string|max:160',
            'relationship' => 'required|string|max:20',
            'national_id' => 'nullable|string|max:30',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'phone' => 'nullable|string|max:30',
        ]);

        return $this->respond($this->family->add($guardian, $request->only(['name', 'relationship', 'national_id', 'birth_date', 'gender', 'phone'])), 201);
    }

    public function update(Request $request, int $link): JsonResponse
    {
        $guardian = $this->guardian($request);
        abort_unless($guardian, 403);
        $request->validate([
            'national_id' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:30',
            'relationship' => 'nullable|string|max:20',
        ]);

        return $this->respond($this->family->update($guardian, $link, $request->only(['national_id', 'phone', 'relationship'])));
    }

    /** The account (an independent family member) allows / stops a guardian seeing its medical file, or removes them. */
    public function guardianAccess(Request $request, int $link): JsonResponse
    {
        $me = $this->guardian($request);
        abort_unless($me, 403);
        $validated = $request->validate(['sees_medical' => 'nullable|boolean', 'remove' => 'nullable|boolean']);
        $ok = $this->family->setGuardianAccess($me, $link,
            array_key_exists('sees_medical', $validated) && $validated['sees_medical'] !== null ? (bool) $validated['sees_medical'] : null,
            (bool) ($validated['remove'] ?? false));
        abort_unless($ok, 404);

        return $this->mobileApiResponse(['success' => true, 'message' => __('تم الحفظ.')]);
    }

    public function destroy(Request $request, int $link): JsonResponse
    {
        $guardian = $this->guardian($request);
        abort_unless($guardian, 403);
        abort_unless($this->family->remove($guardian, $link), 404);

        return $this->mobileApiResponse(['success' => true, 'message' => __('تم حذف الفرد من قائمة العائلة.')]);
    }

    /**
     * A family member's medical history / prescriptions / results in the clinic the account is using,
     * read-only. Independent members' files only when they allowed it.
     */
    public function memberFile(Request $request, int $link, string $section): View|\Illuminate\Http\RedirectResponse
    {
        $guardian = $this->guardian($request);
        abort_unless($guardian, 403);
        $linkModel = $this->family->ownedLink($guardian, $link);
        abort_unless($linkModel, 404);
        $back = redirect()->route('mobile.profile.family-members');

        if (! $linkModel->guardianSeesMedical()) {
            return $back->with('info', __('ملف :name الطبي خاص بيه بعد ما عمل حسابه. لو عاوز تشوفه، هو يقدر يسمحلك من إعداداته.', ['name' => $linkModel->member->name]));
        }

        $clinicId = (int) ($this->currentPatient($request)?->clinic_id ?? 0);
        $file = \Modules\Patient\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)
            ->where('global_profile_id', $linkModel->member_profile_id)->first();
        if (! $file) {
            return $back->with('info', __(':name لسه ملوش ملف في العيادة دي. أول ما تحجزله هيتعمله ملف.', ['name' => $linkModel->member->name]));
        }
        if (\App\Support\Family\FamilyAccess::waitingForClinicConfirmation($file)) {
            return $back->with('info', __('العيادة هتأكد في أول زيارة إن الملف ده بتاع :name، وبعدها تقدر تشوفه.', ['name' => $linkModel->member->name]));
        }

        $screens = app(\App\Services\Mobile\PatientSubScreensService::class)->forPatient($file);
        $member = $this->family->present($linkModel);
        $data = match ($section) {
            'medical-history' => $screens->getMedicalHistoryData($request),
            'prescriptions' => $screens->getPrescriptionsData($request),
            'lab-reports' => $screens->getLabReportsData($request),
        };

        return view('mobile.profile.'.$section, compact('data', 'member'));
    }

    private function respond(array $result, int $okStatus = 200): JsonResponse
    {
        if (! $result['ok']) {
            return $this->mobileApiResponse([
                'success' => false,
                'message' => reset($result['errors']) ?: __('تحقق من البيانات.'),
                'errors' => $result['errors'],
            ], 422);
        }

        return $this->mobileApiResponse(['success' => true, 'member' => $result['member']], $okStatus);
    }

    private function currentPatient(Request $request): ?\Modules\Patient\Models\Patient
    {
        foreach ([auth('patient')->user(), $request->user()] as $candidate) {
            if ($candidate instanceof \Modules\Patient\Models\Patient) {
                return $candidate;
            }
        }

        return app(MobileBrowserSession::class)->resolvePatient($request);
    }

    /** The logged-in patient's app account (family members hang off the account, not one clinic's file). */
    private function guardian(Request $request): ?PatientGlobalProfile
    {
        $patient = $this->currentPatient($request);
        $profile = $patient?->globalProfile;

        return $profile instanceof PatientGlobalProfile && ! $profile->isManagedOnly() ? $profile : null;
    }
}
