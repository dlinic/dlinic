<?php

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\Branch;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;

class BranchService
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * Get paginated list of branches with search and filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $query = Branch::query()
                ->select(['id', 'clinic_id', 'name', 'name_en', 'phone', 'address', 'address_en', 'status', 'created_at', 'updated_at'])
                ->with(['clinic:id,name,name_en,slug'])
                ->withCount('appointments');

            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('name_en', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%")
                      ->orWhere('address_en', 'like', "%{$search}%");
                });
            }

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (! empty($filters['clinic_id'])) {
                $query->where('clinic_id', $filters['clinic_id']);
            }

            return $query->latest('id')->paginate($perPage)->withQueryString();
        }

        $targetDatabases = null;
        if (! empty($filters['clinic_id'])) {
            $targetClinic = Clinic::select(['id', 'database_name'])->find((int) $filters['clinic_id']);
            $targetDatabases = $targetClinic ? [$targetClinic->getDatabaseName()] : [];
        }

        $branches = $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters) {
                $query = Branch::withoutGlobalScopes()
                    ->select(['id', 'clinic_id', 'name', 'name_en', 'phone', 'address', 'address_en', 'status', 'created_at', 'updated_at'])
                    ->withCount('appointments');

                if (! empty($filters['search'])) {
                    $search = $filters['search'];
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%")
                          ->orWhere('address', 'like', "%{$search}%");
                    });
                }

                if (! empty($filters['status'])) {
                    $query->where('status', $filters['status']);
                }

                if (! empty($filters['clinic_id'])) {
                    $query->where('clinic_id', (int) $filters['clinic_id']);
                }

                return $query;
            },
            perPage: $perPage,
            databases: $targetDatabases,
            orderBy: [['created_at', 'desc'], ['id', 'desc']]
        );

        $pageClinicIds = $branches->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name', 'name_en', 'slug'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();

        foreach ($branches->getCollection() as $branch) {
            $branch->setRelation('clinic', $clinicsById->get($branch->clinic_id));
        }

        return $branches;
    }

    /**
     * Store a new branch in the database.
     *
     * @param array $data
     * @return Branch
     */
    public function store(array $data): Branch
    {
        return app(TenantManager::class)->runForClinicId((int) $data['clinic_id'], function () use ($data): Branch {
            if ($limit = \App\Support\ClinicLimits::branchLimitMessage((int) $data['clinic_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['clinic_id' => $limit]);
            }
            $branch = Branch::create($data);

            $this->activityLogService->log(
                $branch->clinic_id,
                'create_branch',
                "تم إنشاء الفرع '{$branch->name}' للعيادة بنجاح بواسطة Master Admin.",
                $branch
            );

            return $branch;
        });
    }

    /**
     * Update an existing branch.
     *
     * @param Branch $branch
     * @param array $data
     * @return Branch
     */
    public function update(Branch $branch, array $data): Branch
    {
        // clinic_id is immutable after creation; never allow moving a branch between clinics.
        unset($data['clinic_id']);

        return app(TenantManager::class)->runForClinicId((int) $branch->clinic_id, function () use ($branch, $data): Branch {
            $oldStatus = $branch->status;
            $branch->update($data);

            $this->activityLogService->log(
                $branch->clinic_id,
                'update_branch',
                "تم تحديث بيانات الفرع '{$branch->name}' بواسطة Master Admin.",
                $branch
            );

            if ($oldStatus === 'active' && isset($data['status']) && $data['status'] === 'inactive') {
                \Modules\Clinic\Jobs\NotifyDeactivatedBranchPatientsJob::dispatch((int) $branch->clinic_id, (int) $branch->id)->afterCommit();
            }

            return $branch;
        });
    }

    /**
     * Toggle branch status (active / inactive).
     *
     * @param Branch $branch
     * @param string $status
     * @return Branch
     */
    public function toggleStatus(Branch $branch, string $status): Branch
    {
        return app(TenantManager::class)->runForClinicId((int) $branch->clinic_id, function () use ($branch, $status): Branch {
            $oldStatus = $branch->status;
            $branch->update(['status' => $status]);

            $this->activityLogService->log(
                $branch->clinic_id,
                'toggle_branch_status',
                "تم تغيير حالة الفرع '{$branch->name}' إلى '{$status}'.",
                $branch
            );

            if ($oldStatus === 'active' && $status === 'inactive') {
                \Modules\Clinic\Jobs\NotifyDeactivatedBranchPatientsJob::dispatch((int) $branch->clinic_id, (int) $branch->id)->afterCommit();
            }

            return $branch;
        });
    }

    /**
     * Notify patients with future booked appointments when a branch is deactivated.
     *
     * @param Branch $branch
     * @return int Number of affected patients notified
     */
    public function notifyPatientsForDeactivatedBranch(Branch $branch): int
    {
        $today = now()->toDateString();
        $dayStart = now()->startOfDay();
        $dayEnd = now()->endOfDay();

        $notifConnection = (new \Modules\Notification\Models\MobilePatientNotification())->getConnectionName();
        $hasNotifTable = \App\Support\SchemaCache::hasTable('mobile_patient_notifications', $notifConnection);

        $notifiedCount = 0;
        $hadAppointments = false;

        \Modules\Appointment\Models\Appointment::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('appointment_date', '>=', $today)
            // booking_code is computed from id + appointment_date (model accessor), not a column.
            ->select(['id', 'clinic_id', 'patient_id', 'appointment_date'])
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use ($branch, $dayStart, $dayEnd, $hasNotifTable, &$notifiedCount, &$hadAppointments): void {
                $hadAppointments = true;
                $patientIds = $appointments->pluck('patient_id')->filter()->unique()->values()->all();
                if ($patientIds === []) {
                    return;
                }

                // Keyed by id: has() checks the patient exists, get() gives the model for its language.
                $validPatientIds = \Modules\Patient\Models\Patient::withoutGlobalScopes()
                    ->whereIn('id', $patientIds)
                    ->get()
                    ->keyBy('id');

                if ($validPatientIds->isEmpty()) {
                    return;
                }

                $alreadyNotifiedKeys = collect();
                if ($hasNotifTable) {
                    $appointmentIds = $appointments->pluck('id')->all();
                    $alreadyNotifiedKeys = \Modules\Notification\Models\MobilePatientNotification::withoutGlobalScopes()
                        ->where('clinic_id', $branch->clinic_id)
                        ->where('reference_type', 'appointment')
                        ->whereIn('reference_id', $appointmentIds)
                        ->where('type', 'branch_deactivation')
                        ->whereBetween('created_at', [$dayStart, $dayEnd])
                        ->get(['patient_id', 'reference_id'])
                        ->mapWithKeys(static fn ($row): array => ["{$row->patient_id}:{$row->reference_id}" => true]);
                }

                $now = now();
                $insertRows = [];
                $pushPayloads = [];

                foreach ($appointments as $appointment) {
                    $patientId = (int) $appointment->patient_id;
                    if (! $validPatientIds->has($patientId)) {
                        continue;
                    }

                    $bookingCode = $appointment->booking_code ?? "APT-{$appointment->id}";
                    $appointmentDate = $appointment->appointment_date
                        ? \Carbon\Carbon::parse($appointment->appointment_date)->format('Y/m/d')
                        : '';

                    // Written in the patient's own language (saved and pushed the same way).
                    $localeGuard = app(\Modules\Notification\Services\PushNotificationService::class)->speakToUser($validPatientIds->get($patientId));
                    $title = __('تنبيه بخصوص موعدكم في فرع :branch', ['branch' => $branch->name]);
                    $message = __('نود إحاطتكم بأنه تم إيقاف العمل مؤقتاً بفرع (:branch). موعدكم رقم (:code) بتاريخ (:date) بحاجة إلى إعادة جدولة لفرع آخر أو موعد لاحق.', ['branch' => $branch->name, 'code' => $bookingCode, 'date' => $appointmentDate]);
                    $actionLabel = __('إعادة الجدولة');
                    unset($localeGuard);
                    $actionUrl = '/mobile/booking/reschedule-cancel?appointment_id=' . $appointment->id;

                    $dedupeKey = "{$patientId}:{$appointment->id}";
                    $isNewNotification = $hasNotifTable && ! $alreadyNotifiedKeys->has($dedupeKey);

                    if ($isNewNotification) {
                        $insertRows[] = [
                            'clinic_id'      => $branch->clinic_id,
                            'patient_id'     => $patientId,
                            'type'           => 'branch_deactivation',
                            'reference_type' => 'appointment',
                            'reference_id'   => $appointment->id,
                            'title'          => $title,
                            'message'        => $message,
                            'action_url'     => $actionUrl,
                            'action_label'   => $actionLabel,
                            'icon'           => 'store',
                            'color'          => 'amber',
                            'created_at'     => $now,
                            'updated_at'     => $now,
                        ];
                    }

                    if ($isNewNotification || ! $hasNotifTable) {
                        $pushPayloads[] = [
                            'patient_id'     => $patientId,
                            'title'          => $title,
                            'message'        => $message,
                            'action_url'     => $actionUrl,
                            'appointment_id' => (int) $appointment->id,
                        ];
                    }
                }

                if ($insertRows !== []) {
                    \Modules\Notification\Models\MobilePatientNotification::insert($insertRows);
                    $notifiedCount += count($insertRows);
                }

                if ($pushPayloads !== []) {
                    \Modules\Clinic\Jobs\SendBranchDeactivationPushJob::dispatch(
                        (int) $branch->clinic_id,
                        $pushPayloads
                    )->afterCommit();
                }
            });

        if (! $hadAppointments) {
            return 0;
        }

        $this->activityLogService->log(
            $branch->clinic_id,
            'branch_deactivation_patients_notified',
            "تم فحص المواعيد المستقبلية لفرع '{$branch->name}' وإرسال تنبيهات إعادة الجدولة لـ {$notifiedCount} مريض.",
            $branch
        );

        return $notifiedCount;
    }

    /**
     * Delete branch if no operational appointments or staff exist.
     *
     * @param Branch $branch
     * @return bool
     */
    public function delete(Branch $branch): bool
    {
        return app(TenantManager::class)->runForClinicId((int) $branch->clinic_id, function () use ($branch): bool {
            if ($branch->appointments()->count() > 0 || $branch->staff()->count() > 0) {
                return false;
            }

            $this->activityLogService->log(
                $branch->clinic_id,
                'delete_branch',
                "تم حذف الفرع '{$branch->name}' بواسطة Master Admin.",
                $branch
            );

            return (bool) $branch->delete();
        });
    }
}
