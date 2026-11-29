<?php

declare(strict_types=1);

namespace Modules\Auth\Services\Admin;

use App\Models\Clinic;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Auth\Http\Requests\RevokeAllSessionsRequest;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class MobileSessionService
{
    public function paginate(array $filters): array
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = DB::table('personal_access_tokens')
                ->select(['id', 'tokenable_type', 'tokenable_id', 'name', 'abilities', 'last_used_at', 'created_at'])
                ->latest('last_used_at');

            if (! empty($filters['token_name'])) {
                $query->where('name', $filters['token_name']);
            }
            if (($filters['tokenable_type'] ?? null) === 'patient') {
                $query->where('tokenable_type', 'like', '%Patient%');
            } elseif (($filters['tokenable_type'] ?? null) === 'staff') {
                $query->where('tokenable_type', 'like', '%Staff%');
            }

            $tokens = $query->paginate(20)->withQueryString();
            $this->hydrateTokensFromActiveConnection($tokens->getCollection(), Clinic::select(['id', 'name'])->get()->keyBy('id'));

            $tokenCounts = DB::table('personal_access_tokens')
                ->selectRaw('COUNT(*) as total_tokens')
                ->selectRaw("SUM(CASE WHEN tokenable_type LIKE '%Patient%' THEN 1 ELSE 0 END) as patient_tokens")
                ->selectRaw("SUM(CASE WHEN tokenable_type LIKE '%Staff%' THEN 1 ELSE 0 END) as staff_tokens")
                ->first();

            return [
                'tokens' => $tokens,
                'totalTokens' => (int) ($tokenCounts->total_tokens ?? 0),
                'patientTokensCount' => (int) ($tokenCounts->patient_tokens ?? 0),
                'staffTokensCount' => (int) ($tokenCounts->staff_tokens ?? 0),
            ];
        }

        $clinicsById = Clinic::select(['id', 'name'])->get()->keyBy('id');
        $collected = collect();
        $totalTokens = 0;
        $patientTokensCount = 0;
        $staffTokensCount = 0;

        $tenantManager->forEachDatabase(function () use (
            $filters,
            $clinicsById,
            &$collected,
            &$totalTokens,
            &$patientTokensCount,
            &$staffTokensCount
        ): void {
            $tenantConn = (new Patient())->getConnectionName();
            $tokenCounts = DB::connection($tenantConn)
                ->table('personal_access_tokens')
                ->selectRaw('COUNT(*) as total_tokens')
                ->selectRaw("SUM(CASE WHEN tokenable_type LIKE '%Patient%' THEN 1 ELSE 0 END) as patient_tokens")
                ->selectRaw("SUM(CASE WHEN tokenable_type LIKE '%Staff%' THEN 1 ELSE 0 END) as staff_tokens")
                ->first();

            $totalTokens += (int) ($tokenCounts->total_tokens ?? 0);
            $patientTokensCount += (int) ($tokenCounts->patient_tokens ?? 0);
            $staffTokensCount += (int) ($tokenCounts->staff_tokens ?? 0);

            $query = DB::connection($tenantConn)
                ->table('personal_access_tokens')
                ->select(['id', 'tokenable_type', 'tokenable_id', 'name', 'abilities', 'last_used_at', 'created_at']);

            if (! empty($filters['token_name'])) {
                $query->where('name', $filters['token_name']);
            }
            if (($filters['tokenable_type'] ?? null) === 'patient') {
                $query->where('tokenable_type', 'like', '%Patient%');
            } elseif (($filters['tokenable_type'] ?? null) === 'staff') {
                $query->where('tokenable_type', 'like', '%Staff%');
            }

            $rows = $query->get();
            $this->hydrateTokensFromActiveConnection($rows, $clinicsById);

            foreach ($rows as $row) {
                $collected->push($row);
            }
        });

        $sorted = $collected
            ->sortByDesc(fn ($token) => $token->last_used_at ?? '')
            ->values();
        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $items = $sorted->slice(($page - 1) * $perPage, $perPage)->values();

        return [
            'tokens' => (new LengthAwarePaginator(
                $items,
                $sorted->count(),
                $perPage,
                $page,
                ['path' => LengthAwarePaginator::resolveCurrentPath()]
            ))->withQueryString(),
            'totalTokens' => $totalTokens,
            'patientTokensCount' => $patientTokensCount,
            'staffTokensCount' => $staffTokensCount,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>  $tokens
     * @param  \Illuminate\Support\Collection<int, Clinic>  $clinicsById
     */
    protected function hydrateTokensFromActiveConnection($tokens, $clinicsById): void
    {
        $patientIds = [];
        $staffIds = [];

        foreach ($tokens as $token) {
            if (str_contains((string) $token->tokenable_type, 'Patient')) {
                $patientIds[] = $token->tokenable_id;
            } elseif (str_contains((string) $token->tokenable_type, 'Staff')) {
                $staffIds[] = $token->tokenable_id;
            }
        }

        $patients = $patientIds === []
            ? collect()
            : Patient::withoutGlobalScopes()
                ->select(['id', 'clinic_id', 'name', 'phone'])
                ->whereIn('id', array_unique($patientIds))
                ->get()
                ->each(fn ($p) => $p->setRelation('clinic', $clinicsById->get($p->clinic_id)))
                ->keyBy('id');

        $staffs = $staffIds === []
            ? collect()
            : ClinicStaff::withoutGlobalScopes()
                ->select(['id', 'clinic_id', 'name', 'phone'])
                ->whereIn('id', array_unique($staffIds))
                ->get()
                ->each(fn ($s) => $s->setRelation('clinic', $clinicsById->get($s->clinic_id)))
                ->keyBy('id');

        foreach ($tokens as $token) {
            if (str_contains((string) $token->tokenable_type, 'Patient')) {
                $token->user = $patients->get($token->tokenable_id);
                $token->role_label = 'مريض (Patient)';
            } elseif (str_contains((string) $token->tokenable_type, 'Staff')) {
                $token->user = $staffs->get($token->tokenable_id);
                $token->role_label = 'طاقم / طبيب (Staff)';
            } else {
                $token->user = null;
                $token->role_label = 'مستخدم نظام';
            }
            $token->clinic_id = $token->user?->clinic_id;
        }
    }

    public function revoke(int $id, ?int $clinicId = null, ?int $actorId = null): void
    {
        $tenantManager = app(TenantManager::class);
        $revoked = false;

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $revoked = DB::table('personal_access_tokens')->where('id', $id)->delete() > 0;
        } elseif ($clinicId !== null) {
            $tenantManager->runForClinicId($clinicId, function () use ($id, &$revoked): void {
                $tenantConn = (new Patient())->getConnectionName();
                $revoked = DB::connection($tenantConn)->table('personal_access_tokens')->where('id', $id)->delete() > 0;
            });
        } else {
            foreach ($tenantManager->getDistinctDatabases() as $dbName) {
                $deleted = $tenantManager->runInDatabase($dbName, function () use ($id): int {
                    $tenantConn = (new Patient())->getConnectionName();

                    return DB::connection($tenantConn)->table('personal_access_tokens')->where('id', $id)->delete();
                });

                if ($deleted > 0) {
                    $revoked = true;
                    break;
                }
            }
        }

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
        $tenantManager = app(TenantManager::class);
        $deletedCount = 0;

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $deletedCount = DB::table('personal_access_tokens')
                ->whereIn('tokenable_type', $allowedTypes)
                ->where('tokenable_id', $tokenableId)
                ->delete();
        } elseif (in_array(PatientGlobalProfile::class, $allowedTypes, true)) {
            $globalConn = (new PatientGlobalProfile())->getConnectionName();
            $deletedCount = DB::connection($globalConn)
                ->table('personal_access_tokens')
                ->whereIn('tokenable_type', $allowedTypes)
                ->where('tokenable_id', $tokenableId)
                ->delete();
        } elseif ($clinicId !== null) {
            $tenantManager->runForClinicId($clinicId, function () use ($allowedTypes, $tokenableId, &$deletedCount): void {
                $tenantConn = (new Patient())->getConnectionName();
                $deletedCount = DB::connection($tenantConn)->table('personal_access_tokens')
                    ->whereIn('tokenable_type', $allowedTypes)
                    ->where('tokenable_id', $tokenableId)
                    ->delete();
            });
        } else {
            foreach ($tenantManager->getDistinctDatabases() as $dbName) {
                $deleted = $tenantManager->runInDatabase($dbName, function () use ($allowedTypes, $tokenableId): int {
                    $tenantConn = (new Patient())->getConnectionName();

                    return DB::connection($tenantConn)->table('personal_access_tokens')
                        ->whereIn('tokenable_type', $allowedTypes)
                        ->where('tokenable_id', $tokenableId)
                        ->delete();
                });

                if ($deleted > 0) {
                    $deletedCount += $deleted;
                }
            }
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

        app(ActivityLogService::class)->log(
            clinicId: $clinicId,
            action: $action,
            description: $description,
            subject: null,
            causerType: $resolvedActorId ? User::class : null,
            causerId: $resolvedActorId,
            result: 'success',
            metadata: $metadata
        );
    }
}
