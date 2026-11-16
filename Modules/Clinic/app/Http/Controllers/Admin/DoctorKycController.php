<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Clinic\Http\Requests\RejectDoctorKycRequest;
use Modules\Clinic\Services\DoctorKycService;

class DoctorKycController extends Controller
{
    public function __construct(protected DoctorKycService $kyc) {}
    /**
     * Display listing of doctors awaiting KYC verification or audit.
     */
    public function index(Request $request): View
    {
        return view('admin.doctor_kyc.index', $this->kyc->listing($request->only(['status', 'clinic_id', 'search'])));
    }

    /**
     * Display detailed verification dossier for a specific doctor.
     */
    public function show(int $id): View
    {
        $doctor = $this->kyc->find($id);

        return view('admin.doctor_kyc.show', compact('doctor'));
    }

    /**
     * Approve doctor verification and grant practice authorization.
     */
    public function approve(int $id): RedirectResponse
    {
        $doctor = $this->kyc->approve($id, auth('web')->id());

        return redirect()->route('admin.doctor-kyc.index')
            ->with('success', "تم اعتماد ترخيص الطبيب ({$doctor->name}) بنجاح وتفعيل حسابه على الموبايل.");
    }

    /**
     * Reject doctor verification with reasons.
     */
    public function reject(RejectDoctorKycRequest $request, int $id): RedirectResponse
    {
        $doctor = $this->kyc->reject($id, (string) $request->validated('reason'), auth('web')->id());

        return redirect()->route('admin.doctor-kyc.index')
            ->with('warning', "تم رفض اعتماد ترخيص الطبيب ({$doctor->name}) وتدوين سبب الرفض بنجاح.");
    }
}
