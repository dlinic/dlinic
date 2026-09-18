<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use App\Models\Branch;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;

class ServiceManagementService
{
    /**
     * List services for a clinic with optional branch and status filters.
     */
    public function listServices(
        int $clinicId,
        ?string $branchId = null,
        bool $includeGlobal = true,
        ?bool $isActive = null
    ): Collection {
        $query = Service::where('clinic_id', $clinicId)
            ->with(['branch:id,name']);

        if ($branchId !== null && $branchId !== '') {
            if ($branchId === 'all') {
                $query->whereNull('branch_id');
            } else {
                $bId = (int) $branchId;
                if ($includeGlobal) {
                    $query->scopeForBranch($bId);
                } else {
                    $query->where('branch_id', $bId);
                }
            }
        }

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        return $query->orderBy('id', 'desc')->get();
    }

    /**
     * Create a new clinic service.
     */
    public function createService(int $clinicId, array $data): array
    {
        if (!empty($data['branch_id'])) {
            $branchExists = Branch::where('id', $data['branch_id'])
                ->where('clinic_id', $clinicId)
                ->exists();

            if (!$branchExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => 'الفرع المحدد لا ينتمي إلى هذه العيادة.',
                    'errors'      => ['branch_id' => ['الفرع المحدد غير تابع لهذه العيادة.']],
                ];
            }
        }

        $service = Service::create([
            'clinic_id' => $clinicId,
            'branch_id' => $data['branch_id'] ?? null,
            'title'     => $data['title'],
            'price'     => $data['price'],
            'is_active' => $data['is_active'] ?? true,
        ]);

        $service->load('branch:id,name');

        return [
            'success'     => true,
            'status_code' => 201,
            'message'     => 'تم إضافة الخدمة بنجاح.',
            'service'     => $service,
        ];
    }

    /**
     * Find a service belonging to a clinic.
     */
    public function findService(int $clinicId, int $id): ?Service
    {
        return Service::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->with('branch:id,name')
            ->first();
    }

    /**
     * Update an existing service.
     */
    public function updateService(int $clinicId, int $id, array $data): array
    {
        $service = $this->findService($clinicId, $id);

        if (!$service) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => 'الخدمة المطلوبة غير موجودة أو غير مصرح لك بتعديلها.',
            ];
        }

        if (array_key_exists('branch_id', $data) && !empty($data['branch_id'])) {
            $branchExists = Branch::where('id', $data['branch_id'])
                ->where('clinic_id', $clinicId)
                ->exists();

            if (!$branchExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => 'الفرع المحدد لا ينتمي إلى هذه العيادة.',
                    'errors'      => ['branch_id' => ['الفرع المحدد غير تابع لهذه العيادة.']],
                ];
            }
        }

        $service->update($data);
        $service->load('branch:id,name');

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم تحديث بيانات الخدمة بنجاح.',
            'service'     => $service,
        ];
    }

    /**
     * Delete a service.
     */
    public function deleteService(int $clinicId, int $id): bool
    {
        $service = Service::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$service) {
            return false;
        }

        return (bool) $service->delete();
    }

    /**
     * Toggle service active status.
     */
    public function toggleServiceStatus(int $clinicId, int $id): ?Service
    {
        $service = $this->findService($clinicId, $id);

        if (!$service) {
            return null;
        }

        $service->is_active = !$service->is_active;
        $service->save();
        $service->load('branch:id,name');

        return $service;
    }
}
