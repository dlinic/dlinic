<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\PatientDispute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DisputeController extends Controller
{
    /**
     * Display a listing of patient complaints and disputes against clinics.
     */
    public function index(Request $request): View
    {
        $status   = $request->query('status');
        $priority = $request->query('priority');
        $clinicId = $request->query('clinic_id');
        $search   = $request->query('search');

        $query = PatientDispute::with(['patient', 'clinic', 'appointment', 'resolver'])->latest();

        if ($status) {
            $query->where('status', $status);
        }

        if ($priority) {
            $query->where('priority', $priority);
        }

        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($p) use ($search) {
                      $p->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $disputes = $query->paginate(15)->withQueryString();

        $stats = [
            'total'        => PatientDispute::count(),
            'open'         => PatientDispute::where('status', 'open')->count(),
            'under_review' => PatientDispute::where('status', 'under_review')->count(),
            'resolved'     => PatientDispute::where('status', 'resolved')->count(),
        ];

        $clinics = Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('admin.disputes.index', compact('disputes', 'stats', 'clinics', 'status', 'priority', 'clinicId', 'search'));
    }

    /**
     * Show details of a specific dispute/complaint.
     */
    public function show(PatientDispute $dispute): View
    {
        $dispute->load(['patient', 'clinic', 'appointment.service', 'resolver']);

        return view('admin.disputes.show', compact('dispute'));
    }

    /**
     * Update dispute status, priority, and admin resolution notes.
     */
    public function update(Request $request, PatientDispute $dispute): RedirectResponse
    {
        $validated = $request->validate([
            'status'      => ['required', 'in:open,under_review,resolved,rejected'],
            'priority'    => ['required', 'in:low,medium,high,urgent'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.required'   => 'يرجى تحديد حالة الشكوى.',
            'priority.required' => 'يرجى تحديد درجة الأولوية.',
        ]);

        $updateData = [
            'status'      => $validated['status'],
            'priority'    => $validated['priority'],
            'admin_notes' => $validated['admin_notes'] ?? $dispute->admin_notes,
        ];

        if ($validated['status'] === 'resolved' && $dispute->status !== 'resolved') {
            $updateData['resolved_at'] = now();
            $updateData['resolved_by'] = auth('web')->id();
        }

        $dispute->update($updateData);

        toastr()->success('تم تحديث حالة الشكوى وملاحظات المتابعة بنجاح.');

        return redirect()->route('admin.disputes.show', $dispute);
    }

    /**
     * Remove a dispute record.
     */
    public function destroy(PatientDispute $dispute): RedirectResponse
    {
        $dispute->delete();

        toastr()->success('تم حذف سجل الشكوى بنجاح.');

        return redirect()->route('admin.disputes.index');
    }
}
