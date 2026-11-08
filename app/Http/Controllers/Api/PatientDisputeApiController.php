<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\PatientDispute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientDisputeApiController extends Controller
{
    /**
     * Submit a new patient dispute/complaint against a clinic or appointment.
     *
     * POST /api/v1/patient/disputes
     */
    public function store(Request $request): JsonResponse
    {
        $patient = $request->user();

        if (! ($patient instanceof Patient) && ! ($patient instanceof \Modules\Patient\Models\Patient)) {
            return response()->json([
                'success' => false,
                'message' => 'يجب تسجيل الدخول كحساب مريض لتقديم شكوى.',
            ], 403);
        }

        $validated = $request->validate([
            'clinic_id'      => ['required', 'exists:clinics,id'],
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'dispute_type'   => ['required', 'in:medical_service,refund,delay,behavior,other'],
            'subject'        => ['required', 'string', 'max:191'],
            'description'    => ['required', 'string', 'max:2000'],
        ], [
            'clinic_id.required'    => 'معرف العيادة مطلوب.',
            'dispute_type.required' => 'نوع الشكوى مطلوب.',
            'subject.required'      => 'موضوع الشكوى مطلوب.',
            'description.required'  => 'تفاصيل الشكوى مطلوبة.',
        ]);

        $dispute = PatientDispute::create([
            'patient_id'     => $patient->id,
            'clinic_id'      => $validated['clinic_id'],
            'appointment_id' => $validated['appointment_id'] ?? null,
            'dispute_type'   => $validated['dispute_type'],
            'subject'        => $validated['subject'],
            'description'    => $validated['description'],
            'status'         => 'open',
            'priority'       => 'medium',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم استلام شكواك بنجاح، وستتم مراجعتها من إدارة المنصة خلال 24 ساعة.',
            'data'    => $dispute,
        ], 201);
    }

    /**
     * List current patient's submitted disputes.
     *
     * GET /api/v1/patient/disputes
     */
    public function index(Request $request): JsonResponse
    {
        $patient = $request->user();

        $disputes = PatientDispute::with('clinic:id,name')
            ->where('patient_id', $patient->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $disputes,
        ]);
    }
}
