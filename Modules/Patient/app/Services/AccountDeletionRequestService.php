<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Patient\Models\AccountDeletionRequest;
use Modules\Patient\Models\Patient;

class AccountDeletionRequestService
{
    public function submit(Patient $patient): AccountDeletionRequest
    {
        return AccountDeletionRequest::firstOrCreate(
            ['patient_id' => $patient->getKey(), 'status' => 'pending'],
            ['clinic_id' => $patient->clinic_id, 'patient_name' => $patient->name, 'patient_phone' => $patient->phone]
        );
    }

    public function paginate(?string $status): LengthAwarePaginator
    {
        return AccountDeletionRequest::query()
            ->select(['id', 'patient_name', 'patient_phone', 'status', 'created_at'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }

    public function review(AccountDeletionRequest $request, string $action, ?string $note, ?int $adminId): void
    {
        DB::transaction(function () use ($action, $note, $adminId, $request): void {
            if ($action === 'complete' && $request->patient_id) {
                $request->patient()->delete();
            }

            $request->update([
                'status' => ['hold' => 'legal_hold', 'complete' => 'completed', 'reject' => 'rejected'][$action],
                'legal_hold_reason' => $action === 'hold' ? ($note ?? 'مطلوب الاحتفاظ بالسجل وفق سياسة قانونية.') : null,
                'admin_note' => $note,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);
        });
    }
}
