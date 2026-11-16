<?php

namespace Modules\Patient\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Patient\Models\AccountDeletionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountDeletionRequestController extends Controller
{
    public function store(Request $request)
    {
        $patient = $request->user();
        abort_unless($patient instanceof \Modules\Patient\Models\Patient || $patient instanceof \Modules\Patient\Models\Patient, 403);

        $deletionRequest = AccountDeletionRequest::firstOrCreate(
            ['patient_id' => $patient->getKey(), 'status' => 'pending'],
            [
                'clinic_id' => $patient->clinic_id,
                'patient_name' => $patient->name,
                'patient_phone' => $patient->phone,
            ]
        );

        return response()->json(['success' => true, 'request_id' => $deletionRequest->id], 202);
    }

    public function index(Request $request)
    {
        $query = AccountDeletionRequest::with('patient')->latest();
        if ($request->filled('status')) $query->where('status', $request->string('status'));

        $requests = $query->paginate(20)->withQueryString();

        return view('admin.account-deletion.index', compact('requests'));
    }

    public function update(Request $request, AccountDeletionRequest $deletionRequest)
    {
        $data = $request->validate([
            'action' => ['required', 'in:hold,complete,reject'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data, $deletionRequest) {
            if ($data['action'] === 'complete' && $deletionRequest->patient_id) {
                // Patient deletion is intentionally scoped to the patient account only.
                $deletionRequest->patient()->delete();
            }

            $deletionRequest->update([
                'status' => ['hold' => 'legal_hold', 'complete' => 'completed', 'reject' => 'rejected'][$data['action']],
                'legal_hold_reason' => $data['action'] === 'hold' ? ($data['note'] ?? 'مطلوب الاحتفاظ بالسجل وفق سياسة قانونية.') : null,
                'admin_note' => $data['note'] ?? null,
                'reviewed_by' => auth('web')->id(),
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('success', 'تم تحديث طلب الحذف.');
    }
}
