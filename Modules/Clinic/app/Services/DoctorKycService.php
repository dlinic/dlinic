<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\FileUploadService;
use App\Services\Storage\StorageConfigService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Clinic\Models\ClinicStaff;

class DoctorKycService
{
    public const STATS_CACHE_KEY = 'admin_doctor_kyc_stats_v1';

    public static function forgetStatsCache(): void
    {
        Cache::forget(self::STATS_CACHE_KEY.':single');
        Cache::forget(self::STATS_CACHE_KEY.':multi');
    }

    /**
     * @return array{pendingCount: int, approvedCount: int, rejectedCount: int}
     */
    private function getCachedStatusCounts(TenantManager $tenantManager): array
    {
        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();
        $cacheKey = self::STATS_CACHE_KEY.':'.($isMultiDb ? 'multi' : 'single');

        return Cache::remember($cacheKey, 120, static function () use ($tenantManager, $isMultiDb): array {
            $counts = ['pendingCount' => 0, 'approvedCount' => 0, 'rejectedCount' => 0];

            $accumulate = static function () use (&$counts): void {
                $statusCounts = ClinicStaff::withoutGlobalScopes()
                    ->where('staff_type', 'doctor')
                    ->selectRaw("SUM(CASE WHEN kyc_status = 'pending' THEN 1 ELSE 0 END) as pending_count")
                    ->selectRaw("SUM(CASE WHEN kyc_status = 'approved' THEN 1 ELSE 0 END) as approved_count")
                    ->selectRaw("SUM(CASE WHEN kyc_status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
                    ->first();

                $counts['pendingCount'] += (int) ($statusCounts->pending_count ?? 0);
                $counts['approvedCount'] += (int) ($statusCounts->approved_count ?? 0);
                $counts['rejectedCount'] += (int) ($statusCounts->rejected_count ?? 0);
            };

            if (! $isMultiDb) {
                $accumulate();

                return $counts;
            }

            $tenantManager->forEachDatabase($accumulate);

            return $counts;
        });
    }
    private const DOCUMENT_COLUMNS = [
        'syndicate' => 'syndicate_card_path',
        'license'   => 'medical_license_path',
        'facility'  => 'facility_license_path',
    ];

    private const SAFE_INLINE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    public function __construct(
        protected ?FileUploadService $fileUploadService = null,
        protected ?ActivityLogService $activityLogService = null,
    ) {}
    public function listing(array $filters): array
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = ClinicStaff::query()
                ->select([
                    'id', 'clinic_id', 'name', 'phone', 'title', 'specialty',
                    'medical_syndicate_number', 'medical_license_number', 'kyc_status', 'created_at',
                ])
                ->with(['clinic:id,name,name_en'])
                ->where('staff_type', 'doctor')
                ->latest('id');
            if (! empty($filters['status'])) {
                $query->where('kyc_status', $filters['status']);
            }
            if (! empty($filters['clinic_id'])) {
                $query->where('clinic_id', $filters['clinic_id']);
            }
            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('medical_syndicate_number', 'like', "%{$search}%")
                    ->orWhere('medical_license_number', 'like', "%{$search}%"));
            }

            $counts = $this->getCachedStatusCounts($tenantManager);

            return [
                'doctors' => $query->paginate(15)->withQueryString(),
                'clinics' => app(ClinicService::class)->getDropdownOptions(),
                'pendingCount' => $counts['pendingCount'],
                'approvedCount' => $counts['approvedCount'],
                'rejectedCount' => $counts['rejectedCount'],
            ];
        }

        $filterClinicId = ! empty($filters['clinic_id']) ? (int) $filters['clinic_id'] : null;
        $filterClinic = $filterClinicId
            ? Clinic::select(['id', 'database_name'])->find($filterClinicId)
            : null;
        $filterDb = $filterClinic ? $filterClinic->getDatabaseName() : null;

        $doctors = $tenantManager->paginateAcrossDatabases(
            queryFactory: function (string $dbName) use ($filters, $filterClinicId, $filterDb) {
                if ($filterDb !== null && $dbName !== $filterDb) {
                    return null;
                }

                $query = ClinicStaff::withoutGlobalScopes()
                    ->select([
                        'id', 'clinic_id', 'name', 'phone', 'title', 'specialty',
                        'medical_syndicate_number', 'medical_license_number', 'kyc_status', 'created_at',
                    ])
                    ->where('staff_type', 'doctor');

                if (! empty($filters['status'])) {
                    $query->where('kyc_status', $filters['status']);
                }
                if ($filterClinicId !== null) {
                    $query->where('clinic_id', $filterClinicId);
                }
                if (! empty($filters['search'])) {
                    $search = $filters['search'];
                    $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('medical_syndicate_number', 'like', "%{$search}%")
                        ->orWhere('medical_license_number', 'like', "%{$search}%"));
                }

                return $query;
            },
            perPage: 15,
            orderBy: [['created_at', 'desc'], ['id', 'desc']],
        );

        $pageClinicIds = $doctors->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name', 'name_en'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();
        foreach ($doctors->getCollection() as $doctor) {
            $doctor->setRelation('clinic', $clinicsById->get($doctor->clinic_id));
        }

        $counts = $this->getCachedStatusCounts($tenantManager);

        return [
            'doctors' => $doctors,
            'clinics' => app(ClinicService::class)->getDropdownOptions(),
            'pendingCount' => $counts['pendingCount'],
            'approvedCount' => $counts['approvedCount'],
            'rejectedCount' => $counts['rejectedCount'],
        ];
    }

    public function find(int $doctorId, ?int $clinicId = null): ClinicStaff
    {
        return app(TenantManager::class)->runForRequiredClinic($clinicId, function () use ($doctorId, $clinicId): ClinicStaff {
            return ClinicStaff::withoutGlobalScopes()
                ->where('staff_type', 'doctor')
                ->where('clinic_id', $clinicId)
                ->with(['clinic:id,name,name_en'])
                ->findOrFail($doctorId);
        });
    }

    public function approve(int $doctorId, ?int $adminId, ?int $clinicId = null): ClinicStaff
    {
        return app(TenantManager::class)->runForRequiredClinic($clinicId, function () use ($doctorId, $adminId, $clinicId): ClinicStaff {
            $doctor = ClinicStaff::withoutGlobalScopes()
                ->where('staff_type', 'doctor')
                ->where('clinic_id', $clinicId)
                ->findOrFail($doctorId);

            $oldValues = [
                'kyc_status' => $doctor->kyc_status,
                'is_active' => (bool) $doctor->is_active,
            ];

            $doctor->update([
                'kyc_status' => 'approved',
                'kyc_verified_at' => now(),
                'kyc_verified_by' => $adminId,
                'is_active' => true,
            ]);

            $this->activityLog()->log(
                clinicId: $doctor->clinic_id ? (int) $doctor->clinic_id : null,
                action: 'doctor_kyc.approved',
                description: "تم اعتماد ترخيص مزاولة المهنة للطبيب ({$doctor->name}).",
                subject: $doctor,
                causerType: $adminId ? User::class : null,
                causerId: $adminId,
                result: 'success',
                metadata: [
                    'doctor_name' => $doctor->name,
                    'staff_type' => $doctor->staff_type,
                ],
                oldValues: $oldValues,
                newValues: [
                    'kyc_status' => 'approved',
                    'is_active' => true,
                ]
            );

            self::forgetStatsCache();

            // If this doctor's clinic already paid while in trial and was waiting for KYC approval,
            // activate the clinic to Live starting today (without mutating the paid invoice dates).
            $clinic = $doctor->clinic_id ? Clinic::query()->find((int) $doctor->clinic_id) : null;
            if ($clinic && $clinic->isAwaitingKycActivation()) {
                app(\Modules\Payment\Services\PlatformBillingActivationService::class)
                    ->activateAwaitingKycClinic($clinic, $adminId);
            }

            return $doctor;
        });
    }

    public function reject(int $doctorId, string $reason, ?int $adminId, ?int $clinicId = null): ClinicStaff
    {
        return app(TenantManager::class)->runForRequiredClinic($clinicId, function () use ($doctorId, $reason, $adminId, $clinicId): ClinicStaff {
            $doctor = ClinicStaff::withoutGlobalScopes()
                ->where('staff_type', 'doctor')
                ->where('clinic_id', $clinicId)
                ->findOrFail($doctorId);

            $oldValues = [
                'kyc_status' => $doctor->kyc_status,
                'is_active' => (bool) $doctor->is_active,
            ];

            $clinic = $doctor->clinic_id ? Clinic::query()->find((int) $doctor->clinic_id) : null;
            $keepDoctorSignInForReupload = $clinic && ($clinic->isAwaitingKycActivation() || $clinic->isTrial());

            $doctor->update([
                'kyc_status' => 'rejected',
                'kyc_notes' => $reason,
                'kyc_verified_at' => now(),
                'kyc_verified_by' => $adminId,
                'is_active' => $keepDoctorSignInForReupload,
            ]);

            $this->activityLog()->log(
                clinicId: $doctor->clinic_id ? (int) $doctor->clinic_id : null,
                action: 'doctor_kyc.rejected',
                description: "تم رفض اعتماد ترخيص الطبيب ({$doctor->name}).",
                subject: $doctor,
                causerType: $adminId ? User::class : null,
                causerId: $adminId,
                result: 'success',
                metadata: [
                    'doctor_name' => $doctor->name,
                    'staff_type' => $doctor->staff_type,
                    'reason' => $reason,
                ],
                oldValues: $oldValues,
                newValues: [
                    'kyc_status' => 'rejected',
                    'is_active' => $keepDoctorSignInForReupload,
                ]
            );

            self::forgetStatsCache();

            if ($clinic && $clinic->isAwaitingKycActivation()) {
                try {
                    app(\Modules\Payment\Services\DoctorSubscriptionNotificationService::class)->dispatchDoctorChannels(
                        clinic: $clinic,
                        doctorOwner: $doctor,
                        notificationType: 'trial_kyc_rejected',
                        title: __('يلزم إعادة رفع أوراق النقابة لتفعيل عيادتك'),
                        message: __('لم يتم اعتماد أوراق النقابة لسبب: :reason. يرجى مراجعة السبب وإعادة رفع الأوراق من شاشة باقتي والاشتراك بالمنصة.', ['reason' => $reason]),
                        actionUrl: '/mobile/doctor-admin/subscription',
                        actionLabel: __('إعادة رفع الأوراق'),
                        icon: 'gpp_bad',
                        color: 'rose'
                    );
                } catch (\Throwable) {
                }
            }

            return $doctor;
        });
    }

    /**
     * Resolve a doctor KYC document safely from private storage (with legacy public fallback).
     *
     * @return array{disk: string, path: string, mime_type: string, filename: string, inline_safe: bool}
     */
    public function resolveDocument(int $doctorId, string $type, ?int $clinicId = null): array
    {
        if (! isset(self::DOCUMENT_COLUMNS[$type])) {
            abort(404);
        }

        $doctor = $this->find($doctorId, $clinicId);

        $column = self::DOCUMENT_COLUMNS[$type];
        $path = $doctor->{$column};
        $uploadService = $this->fileUploadService ?? app(FileUploadService::class);

        if (! $uploadService->isSafeRelativePath($path)) {
            abort(404);
        }

        $storageConfig = app(StorageConfigService::class);
        $storageConfig->applyRuntimeConfig();
        $disk = $storageConfig->resolveDiskForPath(null, $path, true);
        abort_unless(Storage::disk($disk)->exists($path), 404);

        $mimeType = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';
        $inlineSafe = in_array(strtolower($mimeType), self::SAFE_INLINE_MIMES, true);
        $rawBase = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($path));
        $filename = ($rawBase !== null && $rawBase !== '') ? $rawBase : "{$type}-{$doctor->id}";

        return [
            'disk'        => $disk,
            'path'        => $path,
            'mime_type'   => $mimeType,
            'filename'    => $filename,
            'inline_safe' => $inlineSafe,
        ];
    }

    protected function activityLog(): ActivityLogService
    {
        return $this->activityLogService ?? app(ActivityLogService::class);
    }
}
