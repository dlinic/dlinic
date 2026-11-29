<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\FileUploadService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Modules\Clinic\Models\ClinicStaff;

class DoctorKycService
{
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
                ->with(['clinic:id,name'])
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

            $statusCounts = ClinicStaff::where('staff_type', 'doctor')
                ->selectRaw("SUM(CASE WHEN kyc_status = 'pending' THEN 1 ELSE 0 END) as pending_count")
                ->selectRaw("SUM(CASE WHEN kyc_status = 'approved' THEN 1 ELSE 0 END) as approved_count")
                ->selectRaw("SUM(CASE WHEN kyc_status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
                ->first();

            return [
                'doctors' => $query->paginate(15)->withQueryString(),
                'clinics' => Clinic::orderBy('name')->get(['id', 'name']),
                'pendingCount' => (int) ($statusCounts->pending_count ?? 0),
                'approvedCount' => (int) ($statusCounts->approved_count ?? 0),
                'rejectedCount' => (int) ($statusCounts->rejected_count ?? 0),
            ];
        }

        $clinicsById = Clinic::orderBy('name')->get(['id', 'name', 'database_name'])->keyBy('id');
        $pendingCount = 0;
        $approvedCount = 0;
        $rejectedCount = 0;
        $filterClinicId = ! empty($filters['clinic_id']) ? (int) $filters['clinic_id'] : null;
        $filterDb = $filterClinicId && $clinicsById->has($filterClinicId)
            ? $clinicsById->get($filterClinicId)->getDatabaseName()
            : null;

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
            hydrator: static function (ClinicStaff $doctor) use ($clinicsById): void {
                $doctor->setRelation('clinic', $clinicsById->get($doctor->clinic_id));
            },
            onDatabase: function () use (&$pendingCount, &$approvedCount, &$rejectedCount): void {
                $statusCounts = ClinicStaff::withoutGlobalScopes()
                    ->where('staff_type', 'doctor')
                    ->selectRaw("SUM(CASE WHEN kyc_status = 'pending' THEN 1 ELSE 0 END) as pending_count")
                    ->selectRaw("SUM(CASE WHEN kyc_status = 'approved' THEN 1 ELSE 0 END) as approved_count")
                    ->selectRaw("SUM(CASE WHEN kyc_status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
                    ->first();

                $pendingCount += (int) ($statusCounts->pending_count ?? 0);
                $approvedCount += (int) ($statusCounts->approved_count ?? 0);
                $rejectedCount += (int) ($statusCounts->rejected_count ?? 0);
            }
        );

        return [
            'doctors' => $doctors,
            'clinics' => $clinicsById->values(),
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
        ];
    }

    public function find(int $doctorId, ?int $clinicId = null): ClinicStaff
    {
        $resolved = $this->resolveDoctorAcrossDatabases($doctorId, $clinicId, staffType: 'doctor');
        $doctor = $resolved['doctor'];
        $doctor->load(['clinic:id,name']);

        return $doctor;
    }

    public function approve(int $doctorId, ?int $adminId, ?int $clinicId = null): ClinicStaff
    {
        $resolved = $this->resolveDoctorAcrossDatabases($doctorId, $clinicId, staffType: 'doctor');

        return app(TenantManager::class)->runInDatabase($resolved['database'], function () use ($doctorId, $adminId, $clinicId): ClinicStaff {
            $doctor = ClinicStaff::withoutGlobalScopes()
                ->where('staff_type', 'doctor')
                ->when($clinicId !== null, fn ($q) => $q->where('clinic_id', $clinicId))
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

            return $doctor;
        });
    }

    public function reject(int $doctorId, string $reason, ?int $adminId, ?int $clinicId = null): ClinicStaff
    {
        $resolved = $this->resolveDoctorAcrossDatabases($doctorId, $clinicId, staffType: 'doctor');

        return app(TenantManager::class)->runInDatabase($resolved['database'], function () use ($doctorId, $reason, $adminId, $clinicId): ClinicStaff {
            $doctor = ClinicStaff::withoutGlobalScopes()
                ->where('staff_type', 'doctor')
                ->when($clinicId !== null, fn ($q) => $q->where('clinic_id', $clinicId))
                ->findOrFail($doctorId);

            $oldValues = [
                'kyc_status' => $doctor->kyc_status,
                'is_active' => (bool) $doctor->is_active,
            ];

            $doctor->update([
                'kyc_status' => 'rejected',
                'kyc_notes' => $reason,
                'kyc_verified_at' => now(),
                'kyc_verified_by' => $adminId,
                'is_active' => false,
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
                    'is_active' => false,
                ]
            );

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

        $resolved = $this->resolveDoctorAcrossDatabases($doctorId, $clinicId, staffType: 'doctor');
        $doctor = $resolved['doctor'];

        $column = self::DOCUMENT_COLUMNS[$type];
        $path = $doctor->{$column};
        $uploadService = $this->fileUploadService ?? app(FileUploadService::class);

        if (! $uploadService->isSafeRelativePath($path)) {
            abort(404);
        }

        $disk = null;
        foreach (['local', 'public'] as $candidate) {
            if (Storage::disk($candidate)->exists($path)) {
                $disk = $candidate;
                break;
            }
        }

        if ($disk === null) {
            abort(404);
        }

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

    /**
     * Locate a ClinicStaff record across isolated tenant databases, preferring an explicit clinic_id when provided.
     *
     * @return array{doctor: ClinicStaff, database: string}
     */
    protected function resolveDoctorAcrossDatabases(int $doctorId, ?int $clinicId = null, ?string $staffType = 'doctor'): array
    {
        $tenantManager = app(TenantManager::class);

        $queryDoctor = function () use ($doctorId, $clinicId, $staffType): ?ClinicStaff {
            return ClinicStaff::withoutGlobalScopes()
                ->when($staffType !== null, fn ($q) => $q->where('staff_type', $staffType))
                ->when($clinicId !== null, fn ($q) => $q->where('clinic_id', $clinicId))
                ->find($doctorId);
        };

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $doctor = $queryDoctor();
            if (! $doctor) {
                throw (new ModelNotFoundException())->setModel(ClinicStaff::class, [$doctorId]);
            }

            return ['doctor' => $doctor, 'database' => $tenantManager->getDefaultTenantDatabaseName()];
        }

        if ($clinicId !== null) {
            $clinic = Clinic::select(['id', 'database_name'])->findOrFail($clinicId);
            $dbName = $clinic->getDatabaseName();
            $doctor = $tenantManager->runInDatabase($dbName, $queryDoctor);
            if (! $doctor) {
                throw (new ModelNotFoundException())->setModel(ClinicStaff::class, [$doctorId]);
            }

            return ['doctor' => $doctor, 'database' => $dbName];
        }

        foreach ($tenantManager->getDistinctDatabases() as $dbName) {
            $doctor = $tenantManager->runInDatabase($dbName, $queryDoctor);
            if ($doctor) {
                return ['doctor' => $doctor, 'database' => $dbName];
            }
        }

        throw (new ModelNotFoundException())->setModel(ClinicStaff::class, [$doctorId]);
    }

    protected function activityLog(): ActivityLogService
    {
        return $this->activityLogService ?? app(ActivityLogService::class);
    }
}
