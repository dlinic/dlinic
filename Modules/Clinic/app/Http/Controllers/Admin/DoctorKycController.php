<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorKycController extends Controller
{
    /**
     * Display listing of doctors awaiting KYC verification or audit.
     */
    public function index(Request $request): View
    {
        $query = ClinicStaff::query()
            ->with(['clinic', 'role'])
            ->where('staff_type', 'doctor')
            ->latest();

        if ($request->filled('status')) {
            $query->where('kyc_status', $request->input('status'));
        }

        if ($request->filled('clinic_id')) {
            $query->where('clinic_id', $request->input('clinic_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('medical_syndicate_number', 'like', "%{$search}%")
                  ->orWhere('medical_license_number', 'like', "%{$search}%");
            });
        }

        $doctors = $query->paginate(15)->withQueryString();
        $clinics = Clinic::orderBy('name')->get();

        $pendingCount = ClinicStaff::where('staff_type', 'doctor')->where('kyc_status', 'pending')->count();
        $approvedCount = ClinicStaff::where('staff_type', 'doctor')->where('kyc_status', 'approved')->count();
        $rejectedCount = ClinicStaff::where('staff_type', 'doctor')->where('kyc_status', 'rejected')->count();

        return view('admin.doctor_kyc.index', compact('doctors', 'clinics', 'pendingCount', 'approvedCount', 'rejectedCount'));
    }

    /**
     * Display detailed verification dossier for a specific doctor.
     */
    public function show(int $id): View
    {
        $doctor = ClinicStaff::with(['clinic', 'role'])->findOrFail($id);

        return view('admin.doctor_kyc.show', compact('doctor'));
    }

    /**
     * Approve doctor verification and grant practice authorization.
     */
    public function approve(int $id): RedirectResponse
    {
        $doctor = ClinicStaff::findOrFail($id);

        $doctor->update([
            'kyc_status'      => 'approved',
            'kyc_verified_at' => now(),
            'kyc_verified_by' => auth('web')->id(),
            'is_active'       => true,
        ]);

        return redirect()->route('admin.doctor-kyc.index')
            ->with('success', "تم اعتماد ترخيص الطبيب ({$doctor->name}) بنجاح وتفعيل حسابه على الموبايل.");
    }

    /**
     * Reject doctor verification with reasons.
     */
    public function reject(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $doctor = ClinicStaff::findOrFail($id);

        $doctor->update([
            'kyc_status'      => 'rejected',
            'kyc_notes'       => $request->input('reason'),
            'kyc_verified_at' => now(),
            'kyc_verified_by' => auth('web')->id(),
            'is_active'       => false,
        ]);

        return redirect()->route('admin.doctor-kyc.index')
            ->with('warning', "تم رفض اعتماد ترخيص الطبيب ({$doctor->name}) وتدوين سبب الرفض بنجاح.");
    }
}
