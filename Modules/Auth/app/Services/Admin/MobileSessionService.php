<?php

declare(strict_types=1);

namespace Modules\Auth\Services\Admin;

use App\Models\Clinic;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modules\Auth\Http\Requests\RevokeAllSessionsRequest;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class MobileSessionService
{
    private const PATIENT_TYPES = [Patient::class, \App\Models\Patient::class, PatientGlobalProfile::class, \App\Models\PatientGlobalProfile::class];

    private const STAFF_TYPES = [ClinicStaff::class, \App\Models\ClinicStaff::class];

    public function paginate(array $filters): array
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = DB::table('personal_access_tokens')
                ->select(['id', 'tokenable_type', 'tokenable_id', 'name', 'abilities', 'last_used_at', 'created_at'])
                ->latest('last_used_at')
                ->latest('id');

            $this->applyTokenFilters($query, $filters);

            $tokens = $query->simplePaginate(20)->withQueryString();
            $this->hydrateTokensFromActiveConnection($tokens->getCollection());
            $this->attachClinicsToHydratedTokens($tokens->getCollection());

            $tokenCounts = DB::table('personal_access_tokens')
                ->selectRaw('COUNT(*) as total_tokens')
                ->selectRaw('SUM(CASE WHEN tokenable_type IN (?, ?, ?, ?) THEN 1 ELSE 0 END) as patient_tokens', self::PATIENT_TYPES)
                ->selectRaw('SUM(CASE WHEN tokenable_type IN (?, ?) THEN 1 ELSE 0 END) as staff_tokens', self::STAFF_TYPES)
                ->first();

            return [
                'tokens' => $tokens,
                'totalTokens' => (int) ($tokenCounts->total_tokens ?? 0),
                'patientTokensCount' => (int) ($tokenCounts->patient_tokens ?? 0),
                'staffTokensCount' => (int) ($tokenCounts->staff_tokens ?? 0),
            ];
        }

        $totalTokens = 0;
        $patientTokensCount = 0;
        $staffTokensCount = 0;

        $tokens = $tenantManager->paginateAcrossDatabases(
            queryFactory: function (string $dbName) use ($filters): Builder {
                $tenantConn = (new Patient())->getConnectionName();
                $query = DB::connection($tenantConn)
                    ->table('personal_access_tokens')
                    ->select(['id', 'tokenable_type', 'tokenable_id', 'name', 'abilities', 'last_used_at', 'created_at'])
                    ->selectRaw('? as _tenant_db', [$dbName]);

                $this->applyTokenFilters($query, $filters);

                return $query;
            },
            perPage: 20,
            orderBy: [['last_used_at', 'desc'], ['id', 'desc']],
            onDatabase: function () use (&$totalTokens, &$patientTokensCount, &$staffTokensCount): void {
                $tenantConn = (new Patient())->getConnectionName();
                $tokenCounts = DB::connection($tenantConn)
                    ->table('personal_access_tokens')
                    ->selectRaw('COUNT(*) as total_tokens')
                    ->selectRaw('SUM(CASE WHEN tokenable_type IN (?, ?, ?, ?) THEN 1 ELSE 0 END) as patient_tokens', self::PATIENT_TYPES)
                    ->selectRaw('SUM(CASE WHEN tokenable_type IN (?, ?) THEN 1 ELSE 0 END) as staff_tokens', self::STAFF_TYPES)
                    ->first();

                $totalTokens += (int) ($tokenCounts->total_tokens ?? 0);
                $patientTokensCount += (int) ($tokenCounts->patient_tokens ?? 0);
                $staffTokensCount += (int) ($tokenCounts->staff_tokens ?? 0);
            }
        );

        $pageTokens = $tokens->getCollection();
        foreach ($pageTokens->groupBy('_tenant_db') as $dbName => $dbTokens) {
            $tenantManager->runInDatabase((string) $dbName, function () use ($dbTokens): void {
                $this->hydrateTokensFromActiveConnection($dbTokens);
            });
        }
        $this->attachClinicsToHydratedTokens($pageTokens);
        foreach ($pageTokens as $token) {
            unset($token->_tenant_db);
        }

        return [
            'tokens' => $tokens,
            'totalTokens' => $totalTokens,
            'patientTokensCount' => $patientTokensCount,
            'staffTokensCount' => $staffTokensCount,
        ];
    }

    protected function applyTokenFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['token_name'])) {
            $query->where('name', $filters['token_name']);
        }
        if (($filters['tokenable_type'] ?? null) === 'patient') {
            $query->whereIn('tokenable_type', self::PATIENT_TYPES);
        } elseif (($filters['tokenable_type'] ?? null) === 'staff') {
            $query->whereIn('tokenable_type', self::STAFF_TYPES);
        }
    }

    /**
     * Hydrate tokenable user records (Patient / ClinicStaff) from the currently active tenant DB connection.
     *
     * @param  \Illuminate\Support\Collection<int, object>  $tokens
     */
    protected function hydrateTokensFromActiveConnection($tokens): void
    {
        $patientIds = [];
        $staffIds = [];

        foreach ($tokens as $token) {
            if (in_array($token->tokenable_type, [Patient::class, \App\Models\Patient::class], true)) {
                $patientIds[] = $token->tokenable_id;
            } elseif (in_array($token->tokenable_type, [ClinicStaff::class, \App\Models\ClinicStaff::class], true)) {
                $staffIds[] = $token->tokenable_id;
            }
        }

        $patients = $patientIds === []
            ? collect()
            : Patient::withoutGlobalScopes()
                ->select(['id', 'clinic_id', 'name', 'phone'])
                ->whereIn('id', array_unique($patientIds))
                ->get()
                ->keyBy('id');

        $staffs = $staffIds === []
            ? collect()
            : ClinicStaff::withoutGlobalScopes()
                ->select(['id', 'clinic_id', 'name', 'phone'])
                ->whereIn('id', array_unique($staffIds))
                ->get()
                ->keyBy('id');

        foreach ($tokens as $token) {
            if (in_array($token->tokenable_type, [Patient::class, \App\Models\Patient::class], true)) {
                $token->user = $patients->get($token->tokenable_id);
                $token->role_label = 'مريض (Patient)';
            } elseif (in_array($token->tokenable_type, [ClinicStaff::class, \App\Models\ClinicStaff::class], true)) {
                $token->user = $staffs->get($token->tokenable_id);
                $token->role_label = 'طاقم / طبيب (Staff)';
            } else {
                $token->user = null;
                $token->role_label = 'مستخدم نظام';
            }
            $token->clinic_id = $token->user?->clinic_id;
        }
    }

    /**
     * Attach central Clinic models only for the clinics referenced on the current page.
     *
     * @param  \Illuminate\Support\Collection<int, object>  $tokens
     */
    protected function attachClinicsToHydratedTokens($tokens): void
    {
        $pageClinicIds = $tokens->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();

        foreach ($tokens as $token) {
            if ($token->user !== null) {
                $token->user->setRelation('clinic', $clinicsById->get($token->user->clinic_id));
            }
        }
    }

    public function revoke(int $id, ?int $clinicId = null, ?int $actorId = null): void
    {
        $revoked = app(TenantManager::class)->runForRequiredClinic($clinicId, function () use ($id, $clinicId): bool {
            $query = DB::connection((new Patient())->getConnectionName())->table('personal_access_tokens')->where('id', $id);
            $deleted = $this->scopeTokensToClinic($query, $clinicId)->delete();
            abort_if($deleted === 0, 404);

            return true;
        });

        if ($revoked) {
            $this->logSessionAction(
                clinicId: $clinicId,
                action: 'mobile_session.revoked',
                description: "تم إبطال جلسة الجهاز رقم #{$id} عن بُعد.",
                actorId: $actorId,
                metadata: ['token_id' => $id, 'clinic_id' => $clinicId]
            );
        }
    }

    public function revokeAll(string $tokenableType, int $tokenableId, ?int $clinicId = null, ?int $actorId = null): void
    {
        $allowedTypes = $this->resolveEquivalentTokenableTypes($tokenableType);
        if (in_array(PatientGlobalProfile::class, $allowedTypes, true)) {
            // This explicit morph type identifies a central account, never a local patient ID.
            if ($clinicId !== null) {
                throw ValidationException::withMessages(['clinic_id' => __('validation.prohibited', ['attribute' => 'clinic_id'])]);
            }
            PatientGlobalProfile::query()->findOrFail($tokenableId);
            $globalConn = (new PatientGlobalProfile())->getConnectionName();
            $deletedCount = DB::connection($globalConn)
                ->table('personal_access_tokens')
                ->whereIn('tokenable_type', $allowedTypes)
                ->where('tokenable_id', $tokenableId)
                ->delete();
        } else {
            $deletedCount = app(TenantManager::class)->runForRequiredClinic($clinicId, function () use ($allowedTypes, $tokenableId, $clinicId): int {
                $ownerClass = in_array(Patient::class, $allowedTypes, true) ? Patient::class : ClinicStaff::class;
                $ownerClass::withoutGlobalScopes()->where('clinic_id', $clinicId)->findOrFail($tokenableId);
                $tenantConn = (new Patient())->getConnectionName();
                $query = DB::connection($tenantConn)->table('personal_access_tokens')
                    ->whereIn('tokenable_type', $allowedTypes)
                    ->where('tokenable_id', $tokenableId);

                return $this->scopeTokensToClinic($query, $clinicId)->delete();
            });
        }

        $this->logSessionAction(
            clinicId: $clinicId,
            action: 'mobile_sessions.revoked_all',
            description: "تم إبطال كافة الجلسات النشطة للمستخدم ({$tokenableType} #{$tokenableId}).",
            actorId: $actorId,
            metadata: [
                'tokenable_type' => $tokenableType,
                'tokenable_id' => $tokenableId,
                'deleted_count' => $deletedCount,
                'clinic_id' => $clinicId,
            ]
        );
    }

    private function scopeTokensToClinic(Builder $query, int $clinicId): Builder
    {
        return $query->where(function (Builder $owners) use ($clinicId): void {
            $owners->where(function (Builder $patients) use ($clinicId): void {
                $patients->whereIn('tokenable_type', [Patient::class, \App\Models\Patient::class])
                    ->whereIn('tokenable_id', Patient::withoutGlobalScopes()->select('id')->where('clinic_id', $clinicId));
            })->orWhere(function (Builder $staff) use ($clinicId): void {
                $staff->whereIn('tokenable_type', [ClinicStaff::class, \App\Models\ClinicStaff::class])
                    ->whereIn('tokenable_id', ClinicStaff::withoutGlobalScopes()->select('id')->where('clinic_id', $clinicId));
            });
        });
    }

    /**
     * @return list<string>
     */
    private function resolveEquivalentTokenableTypes(string $tokenableType): array
    {
        if (! in_array($tokenableType, RevokeAllSessionsRequest::ALLOWED_TOKENABLE_TYPES, true)) {
            throw new InvalidArgumentException('Unsupported tokenable_type for mobile session revocation.');
        }

        return match ($tokenableType) {
            Patient::class, \App\Models\Patient::class => [Patient::class, \App\Models\Patient::class],
            ClinicStaff::class, \App\Models\ClinicStaff::class => [ClinicStaff::class, \App\Models\ClinicStaff::class],
            PatientGlobalProfile::class, \App\Models\PatientGlobalProfile::class => [PatientGlobalProfile::class, \App\Models\PatientGlobalProfile::class],
            default => throw new InvalidArgumentException('Unsupported tokenable_type for mobile session revocation.'),
        };
    }

    private function logSessionAction(?int $clinicId, string $action, string $description, ?int $actorId, array $metadata = []): void
    {
        $resolvedActorId = $actorId ?? auth('web')->id();

        $write = fn () => app(ActivityLogService::class)->log(
            clinicId: $clinicId,
            action: $action,
            description: $description,
            subject: null,
            causerType: $resolvedActorId ? User::class : null,
            causerId: $resolvedActorId,
            result: 'success',
            metadata: $metadata
        );

        if ($clinicId !== null) {
            app(TenantManager::class)->runForRequiredClinic($clinicId, $write);

            return;
        }

        $write();
    }
}
