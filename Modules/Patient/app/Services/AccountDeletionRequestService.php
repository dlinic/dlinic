<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Appointment\Models\Appointment;
use Modules\Patient\Models\AccountDeletionRequest;
use Modules\Patient\Models\MedicationRefillRequest;
use Modules\Patient\Models\Patient;
use Modules\Patient\Models\PatientDispute;
use Modules\Payment\Models\Payment;

class AccountDeletionRequestService
{
    protected ActivityLogService $activityLogService;

    public function __construct(?ActivityLogService $activityLogService = null)
    {
        $this->activityLogService = $activityLogService ?? app(ActivityLogService::class);
    }

    public function submit(Patient $patient): AccountDeletionRequest
    {
        return AccountDeletionRequest::firstOrCreate(
            ['patient_id' => $patient->getKey(), 'status' => 'pending'],
            ['clinic_id' => $patient->clinic_id, 'patient_name' => $patient->name, 'patient_phone' => $patient->phone]
        );
    }

    public function paginate(?string $status): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            return AccountDeletionRequest::query()
                ->select([
                    'id',
                    'clinic_id',
                    'patient_id',
                    'patient_name',
                    'patient_phone',
                    'status',
                    'admin_note',
                    'legal_hold_reason',
                    'reviewed_at',
                    'created_at',
                ])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString();
        }

        return $tenantManager->paginateAcrossDatabases(
            queryFactory: static fn () => AccountDeletionRequest::withoutGlobalScopes()
                ->select([
                    'id',
                    'clinic_id',
                    'patient_id',
                    'patient_name',
                    'patient_phone',
                    'status',
                    'admin_note',
                    'legal_hold_reason',
                    'reviewed_at',
                    'created_at',
                ])
                ->when($status, fn ($query) => $query->where('status', $status)),
            perPage: 20,
            orderBy: [['created_at', 'desc'], ['id', 'desc']]
        );
    }

    public function review(AccountDeletionRequest $request, string $action, ?string $note, ?int $adminId): void
    {
        $statusMap = [
            'hold' => 'legal_hold',
            'complete' => 'completed',
            'reject' => 'rejected',
        ];

        $newStatus = $statusMap[$action] ?? throw ValidationException::withMessages([
            'action' => 'الإجراء المطلوب غير صالح.',
        ]);

        app(TenantManager::class)->runForClinicId(
            $request->clinic_id ? (int) $request->clinic_id : null,
            function () use ($action, $newStatus, $note, $adminId, $request): void {
                $tenantConn = (new AccountDeletionRequest())->getConnectionName();

                DB::connection($tenantConn)->transaction(function () use ($action, $newStatus, $note, $adminId, $request): void {
                    /** @var AccountDeletionRequest $lockedRequest */
                    $lockedRequest = AccountDeletionRequest::withoutGlobalScopes()
                        ->whereKey($request->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    $previousStatus = (string) $lockedRequest->status;

                    if (in_array($previousStatus, ['completed', 'rejected'], true)) {
                        throw ValidationException::withMessages([
                            'action' => 'لا يمكن إعادة معالجة طلب حذف تم إغلاقه مسبقاً.',
                        ]);
                    }

                    if ($action === 'complete' && $lockedRequest->patient_id) {
                        $patient = Patient::withoutGlobalScopes()
                            ->withTrashed()
                            ->whereKey($lockedRequest->patient_id)
                            ->lockForUpdate()
                            ->first();

                        if ($patient && ! $patient->trashed()) {
                            $this->assertNoBlockingObligations($patient);
                            $this->revokePatientSessionsAndTokens($patient);
                            $this->anonymizeAndSoftDeletePatient($patient);
                        }
                    }

                    $lockedRequest->update([
                        'status' => $newStatus,
                        'legal_hold_reason' => $action === 'hold' ? ($note ?? 'مطلوب الاحتفاظ بالسجل وفق سياسة قانونية.') : null,
                        'admin_note' => $note,
                        'reviewed_by' => $adminId,
                        'reviewed_at' => now(),
                    ]);

                    $this->activityLogService->log(
                        clinicId: $lockedRequest->clinic_id ? (int) $lockedRequest->clinic_id : null,
                        action: 'account_deletion.' . $newStatus,
                        description: "تم تحديث طلب حذف حساب المريض (#{$lockedRequest->getKey()}) من {$previousStatus} إلى {$newStatus}.",
                        subject: $lockedRequest,
                        causerType: $adminId ? User::class : null,
                        causerId: $adminId,
                        result: 'success',
                        metadata: [
                            'request_id' => $lockedRequest->getKey(),
                            'patient_id' => $lockedRequest->patient_id,
                            'previous_status' => $previousStatus,
                            'new_status' => $newStatus,
                            'action' => $action,
                            'note' => $note,
                        ]
                    );
                });

                $request->refresh();
            }
        );
    }

    /**
     * Ensure the patient has no active clinical, financial, or legal blockers before account deletion.
     *
     * @throws ValidationException
     */
    protected function assertNoBlockingObligations(Patient $patient): void
    {
        $patientId = $patient->getKey();

        $hasActiveAppointments = Appointment::withoutGlobalScopes()
            ->where('patient_id', $patientId)
            ->where(function ($query): void {
                $query->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                    ->orWhere(function ($checkedInQuery): void {
                        $checkedInQuery->whereNotNull('checked_in_at')
                            ->whereNull('served_at')
                            ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show']);
                    });
            })
            ->exists();

        if ($hasActiveAppointments) {
            throw ValidationException::withMessages([
                'action' => 'لا يمكن تنفيذ الحذف لوجود حجوزات نشطة أو قادمة للمريض. يُرجى إنهاء الحجوزات أو وضع الطلب تحت الاحتفاظ القانوني.',
            ]);
        }

        $hasPendingPayments = Payment::withoutGlobalScopes()
            ->where('patient_id', $patientId)
            ->where('status', 'pending')
            ->exists();

        $hasUnpaidBalances = Appointment::withoutGlobalScopes()
            ->where('patient_id', $patientId)
            ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
            ->where('remaining_amount', '>', 0)
            ->exists();

        if ($hasPendingPayments || $hasUnpaidBalances) {
            throw ValidationException::withMessages([
                'action' => 'لا يمكن تنفيذ الحذف لوجود مدفوعات معلّقة أو مستحقات مالية غير مسددة على حساب المريض.',
            ]);
        }

        if (Schema::hasTable('patient_disputes')) {
            $hasOpenDisputes = PatientDispute::query()
                ->where('patient_id', $patientId)
                ->whereIn('status', ['open', 'under_review'])
                ->exists();

            if ($hasOpenDisputes) {
                throw ValidationException::withMessages([
                    'action' => 'لا يمكن تنفيذ الحذف لوجود نزاع أو شكوى مالية/طبية مفتوحة قيد المراجعة.',
                ]);
            }
        }

        if (Schema::hasTable('medication_refill_requests')) {
            $hasPendingRefills = MedicationRefillRequest::withoutGlobalScopes()
                ->where('patient_id', $patientId)
                ->where('status', 'pending')
                ->exists();

            if ($hasPendingRefills) {
                throw ValidationException::withMessages([
                    'action' => 'لا يمكن تنفيذ الحذف لوجود طلبات إعادة صرف دواء قيد المراجعة.',
                ]);
            }
        }
    }

    /**
     * Revoke all Sanctum API tokens, push device tokens, and pending OTP records for the patient.
     */
    protected function revokePatientSessionsAndTokens(Patient $patient): void
    {
        $patientId = $patient->getKey();
        $morphTypes = array_values(array_unique([
            Patient::class,
            \App\Models\Patient::class,
            $patient->getMorphClass(),
        ]));

        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_id', $patientId)
                ->whereIn('tokenable_type', $morphTypes)
                ->delete();
        }

        if (Schema::hasTable('device_tokens')) {
            DB::table('device_tokens')
                ->where('tokenable_id', $patientId)
                ->whereIn('tokenable_type', $morphTypes)
                ->delete();
        }

        if (Schema::hasTable('patient_otps')) {
            DB::table('patient_otps')
                ->where('patient_id', $patientId)
                ->delete();
        }
    }

    /**
     * Anonymize personal identifiable information and soft-delete the patient record
     * so historical financial, appointment, and medical records remain legally intact.
     */
    protected function anonymizeAndSoftDeletePatient(Patient $patient): void
    {
        $patientId = $patient->getKey();

        $patient->forceFill([
            'name' => "حساب محذوف #{$patientId}",
            'phone' => "deleted_{$patientId}_" . now()->format('YmdHis'),
            'email' => null,
            'birth_date' => null,
            'age' => null,
            'gender' => null,
            'notes' => null,
            'password' => null,
            'phone_verified_at' => null,
            'remember_token' => null,
            'global_profile_id' => null,
        ])->save();

        $patient->delete();
    }
}
