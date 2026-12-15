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
use Modules\Patient\Models\Patient;
use Modules\Patient\Models\PatientDispute;
use Modules\Payment\Models\Payment;

class AccountDeletionRequestService
{
    protected ActivityLogService $activityLogService;

    /** @var array<int, int> Global profiles detached during the current review, revoked after commit. */
    protected array $detachedGlobalProfileIds = [];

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

    /**
     * Review a deletion request model the caller already holds.
     *
     * The record is always re-resolved inside its own clinic's database and constrained
     * by clinic_id, so a model bound from the wrong tenant database is never acted on.
     */
    public function review(AccountDeletionRequest $request, string $action, ?string $note, ?int $adminId): void
    {
        $clinicId = $request->clinic_id ? (int) $request->clinic_id : null;

        if ($clinicId) {
            $this->reviewForClinic($clinicId, (int) $request->getKey(), $action, $note, $adminId);
            app(TenantManager::class)->runForRequiredClinicReadOnly($clinicId, fn () => $request->refresh());

            return;
        }

        $newStatus = $this->resolveReviewStatus($action);
        $this->detachedGlobalProfileIds = [];

        app(TenantManager::class)->runForClinicId(null, function () use ($action, $newStatus, $note, $adminId, $request): void {
            $this->performReview(null, (int) $request->getKey(), $action, $newStatus, $note, $adminId);
            $request->refresh();
        });

        $this->revokeOrphanedGlobalProfileTokens();
    }

    /**
     * Review a deletion request identified by an explicit clinic id + numeric record id.
     *
     * Used by the admin panel so that tenant resolution never depends on implicit
     * route-model binding or on client-controlled tenant hints (cookies / headers).
     */
    public function reviewForClinic(int $clinicId, int $requestId, string $action, ?string $note, ?int $adminId): AccountDeletionRequest
    {
        $newStatus = $this->resolveReviewStatus($action);
        $this->detachedGlobalProfileIds = [];

        $reviewed = app(TenantManager::class)->runForRequiredClinic(
            $clinicId,
            fn (): AccountDeletionRequest => $this->performReview($clinicId, $requestId, $action, $newStatus, $note, $adminId)
        );

        $this->revokeOrphanedGlobalProfileTokens();

        return $reviewed;
    }

    /**
     * A patient's central PatientGlobalProfile carries its own Sanctum tokens (stored on the
     * central connection). Once the deleted patient was the profile's last linked clinic
     * record, those tokens must be revoked too, otherwise the identity stays signed in.
     * Profiles still linked to other clinics keep their sessions for those clinics.
     */
    protected function revokeOrphanedGlobalProfileTokens(): void
    {
        $profileIds = array_values(array_unique($this->detachedGlobalProfileIds));
        $this->detachedGlobalProfileIds = [];

        if ($profileIds === []) {
            return;
        }

        $tenantManager = app(TenantManager::class);

        foreach ($profileIds as $profileId) {
            $stillLinked = collect($tenantManager->forEachDatabase(
                static fn () => Patient::withoutGlobalScopes()->where('global_profile_id', $profileId)->exists(),
                null,
                false
            ))->contains(true);

            if ($stillLinked) {
                continue;
            }

            $profile = \Modules\Auth\Models\PatientGlobalProfile::query()->find($profileId);
            if ($profile) {
                $profile->tokens()->delete();
                // No clinic file is left: the sign-in identity itself is wiped too
                // (name, phone, email, password, national ID).
                $profile->forceFill([
                    'name' => "حساب محذوف #{$profileId}",
                    'phone' => "deleted_{$profileId}_".now()->format('YmdHis'),
                    'email' => null,
                    'password' => null,
                    'birth_date' => null,
                    'age' => null,
                    'gender' => null,
                    'phone_verified_at' => null,
                ]);
                $profile->setIdentityDocument(null, null);
                $profile->save();
            }
        }
    }

    protected function resolveReviewStatus(string $action): string
    {
        $statusMap = [
            'hold' => 'legal_hold',
            'complete' => 'completed',
            'reject' => 'rejected',
        ];

        return $statusMap[$action] ?? throw ValidationException::withMessages([
            'action' => __('الإجراء المطلوب غير صالح.'),
        ]);
    }

    protected function performReview(?int $clinicId, int $requestId, string $action, string $newStatus, ?string $note, ?int $adminId): AccountDeletionRequest
    {
        $tenantConn = (new AccountDeletionRequest())->getConnectionName();

        return DB::connection($tenantConn)->transaction(function () use ($clinicId, $requestId, $action, $newStatus, $note, $adminId): AccountDeletionRequest {
            /** @var AccountDeletionRequest $lockedRequest */
            $lockedRequest = AccountDeletionRequest::withoutGlobalScopes()
                ->when($clinicId !== null, fn ($query) => $query->where('clinic_id', $clinicId))
                ->lockForUpdate()
                ->findOrFail($requestId);

            $previousStatus = (string) $lockedRequest->status;

            if (in_array($previousStatus, ['completed', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'action' => __('لا يمكن إعادة معالجة طلب حذف تم إغلاقه مسبقاً.'),
                ]);
            }

            if ($action === 'complete' && $lockedRequest->patient_id) {
                $patient = Patient::withoutGlobalScopes()
                    ->withTrashed()
                    ->whereKey($lockedRequest->patient_id)
                    ->when($lockedRequest->clinic_id, fn ($query) => $query->where('clinic_id', $lockedRequest->clinic_id))
                    ->lockForUpdate()
                    ->first();

                if ($patient && ! $patient->trashed()) {
                    $this->assertNoBlockingObligations($patient);
                    if ($patient->global_profile_id) {
                        $this->detachedGlobalProfileIds[] = (int) $patient->global_profile_id;
                    }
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

            return $lockedRequest;
        });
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
                'action' => __('لا يمكن تنفيذ الحذف لوجود حجوزات نشطة أو قادمة للمريض. يُرجى إنهاء الحجوزات أو وضع الطلب تحت الاحتفاظ القانوني.'),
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
                'action' => __('لا يمكن تنفيذ الحذف لوجود مدفوعات معلّقة أو مستحقات مالية غير مسددة على حساب المريض.'),
            ]);
        }

        // Disputes live in the tenant database (with the patient); use its connection,
        // since this also runs from the admin panel where no clinic is set.
        $disputeConnection = $patient->getConnectionName() ?: config('database.default');
        if (Schema::connection($disputeConnection)->hasTable('patient_disputes')) {
            $hasOpenDisputes = PatientDispute::on($disputeConnection)
                ->where('patient_id', $patientId)
                ->whereIn('status', ['open', 'under_review'])
                ->exists();

            if ($hasOpenDisputes) {
                throw ValidationException::withMessages([
                    'action' => __('لا يمكن تنفيذ الحذف لوجود نزاع أو شكوى مالية/طبية مفتوحة قيد المراجعة.'),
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

        // Split databases: device tokens and OTPs live with the patient (tenant DB), and
        // personal_access_tokens exists in both. This can run from the admin panel with no
        // clinic set, so use the patient's own connection instead of the default one.
        $patientConnection = $patient->getConnectionName() ?: config('database.default');
        $connections = array_values(array_unique(array_filter([config('database.default'), $patientConnection])));

        foreach ($connections as $connection) {
            if (Schema::connection($connection)->hasTable('personal_access_tokens')) {
                DB::connection($connection)->table('personal_access_tokens')
                    ->where('tokenable_id', $patientId)
                    ->whereIn('tokenable_type', $morphTypes)
                    ->delete();
            }
        }

        if (Schema::connection($patientConnection)->hasTable('device_tokens')) {
            DB::connection($patientConnection)->table('device_tokens')
                ->where('tokenable_id', $patientId)
                ->whereIn('tokenable_type', $morphTypes)
                ->delete();
        }

        if (Schema::connection($patientConnection)->hasTable('patient_otps')) {
            DB::connection($patientConnection)->table('patient_otps')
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
        ]);
        // The national ID / passport number goes with the rest of the personal data.
        $patient->setIdentityDocument(null, null);
        $patient->save();

        $patient->delete();
    }
}
