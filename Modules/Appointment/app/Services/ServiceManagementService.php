<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Modules\Clinic\Models\Branch;
use Modules\Appointment\Models\Category;
use Modules\Appointment\Models\Service;
use Illuminate\Database\Eloquent\Collection;

class ServiceManagementService
{
    /**
     * List services for a clinic with optional branch, category and status filters.
     */
    public function listServices(
        int $clinicId,
        ?string $branchId = null,
        bool $includeGlobal = true,
        ?bool $isActive = null,
        mixed $categoryId = null
    ): Collection {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        $query = Service::where('clinic_id', $clinicId)
            ->with(['branch:id,name,name_en', 'category:id,name,name_en']);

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

        if ($categoryId !== null && $categoryId !== '') {
            if ($categoryId === 'uncategorized' || $categoryId === 'none' || $categoryId === 0 || $categoryId === '0') {
                $query->whereNull('category_id');
            } else {
                $query->where('category_id', (int) $categoryId);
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
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        // التحقق من تبعية الفرع للعيادة إن وُجد
        if (!empty($data['branch_id'])) {
            $branchExists = Branch::where('id', $data['branch_id'])
                ->where('clinic_id', $clinicId)
                ->exists();

            if (!$branchExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => __('الفرع المحدد لا ينتمي إلى هذه العيادة.'),
                    'errors'      => ['branch_id' => [__('الفرع المحدد غير تابع لهذه العيادة.')]],
                ];
            }
        }

        // التحقق من تبعية التصنيف للعيادة إن وُجد
        if (!empty($data['category_id'])) {
            $categoryExists = Category::where('id', $data['category_id'])
                ->where('clinic_id', $clinicId)
                ->exists();

            if (!$categoryExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => __('التصنيف المحدد لا ينتمي إلى هذه العيادة.'),
                    'errors'      => ['category_id' => [__('التصنيف المحدد غير تابع لهذه العيادة.')]],
                ];
            }
        }

        $service = Service::create([
            'clinic_id'          => $clinicId,
            'branch_id'          => $data['branch_id'] ?? null,
            'category_id'        => $data['category_id'] ?? null,
            'title'              => $data['title'],
            'title_en'           => \App\Support\LocalizationSanitizer::nullableString($data['title_en'] ?? null),
            'price'              => $data['price'],
            'estimated_duration' => $data['estimated_duration'] ?? null,
            'estimated_duration_en' => \App\Support\LocalizationSanitizer::nullableString($data['estimated_duration_en'] ?? null),
            'description'        => $data['description'] ?? null,
            'description_en'     => \App\Support\LocalizationSanitizer::nullableString($data['description_en'] ?? null),
            'instructions'       => $data['instructions'] ?? null,
            'instructions_en'    => \App\Support\LocalizationSanitizer::nullableString($data['instructions_en'] ?? null),
            'is_active'          => $data['is_active'] ?? true,
        ]);

        $service->load(['branch:id,name,name_en', 'category:id,name,name_en']);

        return [
            'success'     => true,
            'status_code' => 201,
            'message'     => __('تم إضافة الخدمة بنجاح.'),
            'service'     => $service,
        ];
    }

    /**
     * Find a service belonging to a clinic.
     */
    public function findService(int $clinicId, int $id): ?Service
    {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        return Service::where('id', $id)
            ->where('clinic_id', $clinicId)
            ->with(['branch:id,name,name_en', 'category:id,name,name_en'])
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
                'message'     => __('الخدمة المطلوبة غير موجودة أو غير مصرح لك بتعديلها.'),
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
                    'message'     => __('الفرع المحدد لا ينتمي إلى هذه العيادة.'),
                    'errors'      => ['branch_id' => [__('الفرع المحدد غير تابع لهذه العيادة.')]],
                ];
            }
        }

        if (array_key_exists('category_id', $data) && !empty($data['category_id'])) {
            $categoryExists = Category::where('id', $data['category_id'])
                ->where('clinic_id', $clinicId)
                ->exists();

            if (!$categoryExists) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => __('التصنيف المحدد لا ينتمي إلى هذه العيادة.'),
                    'errors'      => ['category_id' => [__('التصنيف المحدد غير تابع لهذه العيادة.')]],
                ];
            }
        }

        $updateData = $data;

        foreach (['title_en', 'estimated_duration_en', 'description_en', 'instructions_en'] as $englishField) {
            if (array_key_exists($englishField, $updateData)) {
                $updateData[$englishField] = \App\Support\LocalizationSanitizer::nullableString(
                    is_scalar($updateData[$englishField]) ? (string) $updateData[$englishField] : null
                );
            }
        }

        $service->update($updateData);
        $service->load(['branch:id,name,name_en', 'category:id,name,name_en']);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم تحديث بيانات الخدمة بنجاح.'),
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
        $service->load(['branch:id,name,name_en', 'category:id,name,name_en']);

        return $service;
    }
}
