<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Jobs\RefreshPlatformBroadcastTokenCountsJob;
use Modules\Notification\Jobs\SendPlatformBroadcastJob;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Models\PlatformBroadcast;
use Modules\Patient\Models\Patient;

class PlatformBroadcastService
{
    /**
     * @var list<class-string>
     */
    private const PATIENT_TYPES = [
        Patient::class,
        \App\Models\Patient::class,
    ];

    /**
     * @var list<class-string>
     */
    private const STAFF_TYPES = [
        ClinicStaff::class,
        \App\Models\ClinicStaff::class,
    ];

    public const TOKEN_COUNTS_CACHE_KEY = 'admin_platform_broadcast_token_counts_v1';

    public function __construct(protected PushNotificationService $pushService) {}

    public function listingData(array $filters): array
    {
        $query = PlatformBroadcast::select([
            'id', 'user_id', 'clinic_id', 'title', 'message',
            'target_audience', 'platform', 'tokens_count', 'created_at',
        ])
            ->with(['admin:id,name', 'clinic:id,name'])
            ->latest();
        foreach (['target_audience', 'platform'] as $key) {
            if (! empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('message', 'like', "%{$search}%"));
        }

        $tokenCounts = $this->getTokenCountsByRole();

        return [
            'broadcasts' => $query->paginate(15)->withQueryString(),
            'totalPatientTokens' => $tokenCounts['patients'],
            'totalStaffTokens' => $tokenCounts['doctors'],
            'totalAllTokens' => $tokenCounts['all'],
            'totalBroadcasts' => PlatformBroadcast::count(),
            'clinics' => Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function createData(): array
    {
        return [
            'clinics' => Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'counts' => $this->getTokenCountsByRole(),
        ];
    }

    /**
     * Return cached device token counts by role in multi-database mode, dispatching
     * a background refresh on cache miss instead of scanning every tenant database
     * inside the HTTP request.
     *
     * @return array{all: int, patients: int, doctors: int}
     */
    private function getTokenCountsByRole(): array
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            return $this->queryActiveDatabaseTokenCounts();
        }

        $cached = Cache::get(self::TOKEN_COUNTS_CACHE_KEY);
        if (is_array($cached)) {
            return [
                'all' => (int) ($cached['all'] ?? 0),
                'patients' => (int) ($cached['patients'] ?? 0),
                'doctors' => (int) ($cached['doctors'] ?? 0),
            ];
        }

        RefreshPlatformBroadcastTokenCountsJob::dispatch();

        $populated = Cache::get(self::TOKEN_COUNTS_CACHE_KEY);
        if (is_array($populated)) {
            return [
                'all' => (int) ($populated['all'] ?? 0),
                'patients' => (int) ($populated['patients'] ?? 0),
                'doctors' => (int) ($populated['doctors'] ?? 0),
            ];
        }

        return ['all' => 0, 'patients' => 0, 'doctors' => 0];
    }

    /**
     * Refresh and cache cross-tenant device token counts for broadcast screens.
     *
     * @return array{all: int, patients: int, doctors: int}
     */
    public function refreshTokenCountsSnapshot(): array
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $totals = $this->queryActiveDatabaseTokenCounts();
            Cache::put(self::TOKEN_COUNTS_CACHE_KEY, $totals, now()->addHours(24));

            return $totals;
        }

        $totals = ['all' => 0, 'patients' => 0, 'doctors' => 0];

        $tenantManager->forEachDatabase(function () use (&$totals): void {
            $counts = $this->queryActiveDatabaseTokenCounts();
            $totals['all'] += $counts['all'];
            $totals['patients'] += $counts['patients'];
            $totals['doctors'] += $counts['doctors'];
        });

        Cache::put(self::TOKEN_COUNTS_CACHE_KEY, $totals, now()->addHours(24));

        return $totals;
    }

    /**
     * Consolidate device token counts for the active database into a single aggregate query.
     *
     * @return array{all: int, patients: int, doctors: int}
     */
    private function queryActiveDatabaseTokenCounts(): array
    {
        $patientTypes = self::PATIENT_TYPES;
        $staffTypes = self::STAFF_TYPES;

        $row = DeviceToken::query()
            ->selectRaw('SUM(CASE WHEN tokenable_type IN (?, ?, ?, ?) THEN 1 ELSE 0 END) as total_all', array_merge($patientTypes, $staffTypes))
            ->selectRaw('SUM(CASE WHEN tokenable_type IN (?, ?) THEN 1 ELSE 0 END) as total_patients', $patientTypes)
            ->selectRaw('SUM(CASE WHEN tokenable_type IN (?, ?) THEN 1 ELSE 0 END) as total_staff', $staffTypes)
            ->first();

        return [
            'all' => (int) ($row->total_all ?? 0),
            'patients' => (int) ($row->total_patients ?? 0),
            'doctors' => (int) ($row->total_staff ?? 0),
        ];
    }

    public function store(array $data, ?int $adminId, ?string $ip, ?string $userAgent): int
    {
        $audience = $data['target_audience'];
        $platform = $data['platform'];
        $clinicId = ! empty($data['clinic_id']) ? (int) $data['clinic_id'] : null;

        $isMultiDb = app(TenantManager::class)->isMultiDatabaseEnabled();

        if (! $isMultiDb) {
            $count = $this->countTargetTokens($audience, $platform, $clinicId);
        } elseif ($clinicId) {
            $clinic = Clinic::find($clinicId);
            $count = $clinic
                ? (int) app(TenantManager::class)->runInDatabase(
                    $clinic->getDatabaseName(),
                    fn (): int => $this->countTargetTokens($audience, $platform, $clinicId)
                )
                : 0;
        } else {
            // Avoid iterating every tenant database inside the admin HTTP request;
            // SendPlatformBroadcastJob will calculate and persist the deduplicated count.
            $count = 0;
        }

        $shouldQueue = $count > 0 || ($isMultiDb && $clinicId === null);

        $broadcast = PlatformBroadcast::create([
            'user_id' => $adminId,
            'title' => $data['title'],
            'message' => $data['message'],
            'target_audience' => $audience,
            'clinic_id' => $clinicId,
            'platform' => $platform,
            'tokens_count' => $count,
            'status' => $shouldQueue ? 'queued' : 'completed',
            'metadata' => [
                'sender_ip' => $ip,
                'user_agent' => $userAgent,
                'queued_at' => now()->toIso8601String(),
            ],
        ]);

        if ($shouldQueue) {
            SendPlatformBroadcastJob::dispatch($broadcast->id);
        }

        return (int) ($broadcast->fresh()?->tokens_count ?? $count);
    }

    /**
     * Build the scoped DeviceToken query without loading token rows into memory.
     */
    public function buildTargetTokensQuery(string $audience, string $platform, ?int $clinicId = null): Builder
    {
        $patientTypes = self::PATIENT_TYPES;
        $staffTypes = self::STAFF_TYPES;

        $tokensQuery = DeviceToken::query();

        if ($audience === 'patients') {
            $tokensQuery->whereIn('tokenable_type', $patientTypes);
        } elseif ($audience === 'doctors') {
            $tokensQuery->whereIn('tokenable_type', $staffTypes);
        } elseif ($audience === 'clinic' && $clinicId) {
            $patientSubquery = Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->select('id');
            $staffSubquery = ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinicId)->select('id');

            $tokensQuery->where(function (Builder $q) use ($patientTypes, $staffTypes, $patientSubquery, $staffSubquery): void {
                $q->where(fn (Builder $sub) => $sub->whereIn('tokenable_type', $patientTypes)->whereIn('tokenable_id', $patientSubquery))
                    ->orWhere(fn (Builder $sub) => $sub->whereIn('tokenable_type', $staffTypes)->whereIn('tokenable_id', $staffSubquery));
            });
        } else {
            $tokensQuery->whereIn('tokenable_type', array_merge($patientTypes, $staffTypes));
        }

        if ($platform !== 'all') {
            $tokensQuery->where('platform', $platform);
        }

        return $tokensQuery;
    }

    /**
     * Atomically record a completed or failed batch and finalize status when all batches finish.
     */
    public function recordBatchOutcome(int $broadcastId, bool $succeeded): void
    {
        $model = new PlatformBroadcast();
        $connection = $model->getConnectionName();

        DB::connection($connection)->transaction(function () use ($broadcastId, $succeeded): void {
            /** @var PlatformBroadcast|null $locked */
            $locked = PlatformBroadcast::lockForUpdate()->find($broadcastId);
            if (! $locked) {
                return;
            }

            $metadata = $locked->metadata ?? [];
            if ($succeeded) {
                $metadata['completed_batches'] = (int) ($metadata['completed_batches'] ?? 0) + 1;
            } else {
                $metadata['failed_batches'] = (int) ($metadata['failed_batches'] ?? 0) + 1;
            }

            $locked->metadata = $metadata;

            if (isset($metadata['total_batches'])) {
                $total = (int) $metadata['total_batches'];
                $completed = (int) ($metadata['completed_batches'] ?? 0);
                $failed = (int) ($metadata['failed_batches'] ?? 0);

                if (($completed + $failed) >= $total) {
                    $locked->status = $failed === 0
                        ? 'completed'
                        : ($completed === 0 ? 'failed' : 'partially_failed');
                }
            }

            $locked->save();
        });
    }

    private function countTargetTokens(string $audience, string $platform, ?int $clinicId = null): int
    {
        return (int) $this->buildTargetTokensQuery($audience, $platform, $clinicId)
            ->whereNotNull('token')
            ->where('token', '!=', '')
            ->distinct()
            ->count('token');
    }
}
