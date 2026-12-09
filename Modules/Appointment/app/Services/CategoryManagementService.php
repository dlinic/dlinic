<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Modules\Appointment\Models\Category;
use Modules\Appointment\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;

class CategoryManagementService
{
    /**
     * List categories with their services and uncategorized services for a clinic.
     *
     * @return array{categories: Collection, uncategorized_services: Collection}
     */
    public function listCategories(
        int $clinicId,
        bool $withServices = true,
        ?bool $onlyActiveServices = null,
        ?string $branchId = null
    ): array {
        $categoriesQuery = Category::where('clinic_id', $clinicId);

        if ($withServices) {
            $categoriesQuery->with(['services' => function ($query) use ($onlyActiveServices, $branchId) {
                $this->applyServiceFilters($query, $onlyActiveServices, $branchId);
            }]);
        }

        $categories = $categoriesQuery->orderBy('id', 'asc')->get();

        // استرجاع الخدمات التي لا تنتمي لأي تصنيف (uncategorized services)
        $uncategorizedQuery = Service::where('clinic_id', $clinicId)
            ->whereNull('category_id');

        $this->applyServiceFilters($uncategorizedQuery, $onlyActiveServices, $branchId);
        $uncategorizedServices = $uncategorizedQuery->orderBy('id', 'desc')->get();

        return [
            'categories'             => $categories,
            'uncategorized_services' => $uncategorizedServices,
        ];
    }

    /**
     * Create a new category for a clinic.
     */
    public function createCategory(int $clinicId, array $data): array
    {
        $category = Category::create([
            'clinic_id' => $clinicId,
            'name'      => $data['name'],
            'name_en'   => \App\Support\LocalizationSanitizer::nullableString($data['name_en'] ?? null),
        ]);

        return [
            'success'     => true,
            'status_code' => 201,
            'message'     => __('تم إنشاء التصنيف بنجاح.'),
            'category'    => $category,
        ];
    }

    /**
     * Find a category belonging to a clinic.
     */
    public function findCategory(
        int $clinicId,
        int $id,
        bool $withServices = true,
        ?bool $onlyActiveServices = null
    ): ?Category {
        $query = Category::where('id', $id)
            ->where('clinic_id', $clinicId);

        if ($withServices) {
            $query->with(['services' => function ($q) use ($onlyActiveServices) {
                if ($onlyActiveServices !== null) {
                    $q->where('is_active', $onlyActiveServices);
                }
                $q->with('branch:id,name,name_en')->orderBy('id', 'desc');
            }]);
        }

        return $query->first();
    }

    /**
     * Update an existing category.
     */
    public function updateCategory(int $clinicId, int $id, array $data): array
    {
        $category = $this->findCategory($clinicId, $id, false);

        if (!$category) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('التصنيف المطلوب غير موجود أو غير مصرح لك بتعديله.'),
            ];
        }

        $updateData = [
            'name' => $data['name'] ?? $category->name,
        ];

        if (array_key_exists('name_en', $data)) {
            $updateData['name_en'] = \App\Support\LocalizationSanitizer::nullableString($data['name_en']);
        }

        $category->update($updateData);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم تحديث بيانات التصنيف بنجاح.'),
            'category'    => $category,
        ];
    }

    /**
     * Delete a category if it has no associated services.
     *
     * @return array{success: bool, status_code: int, message: string, services?: array, services_count?: int}
     */
    public function deleteCategory(int $clinicId, int $id): array
    {
        $category = $this->findCategory($clinicId, $id, false);

        if (!$category) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('التصنيف المطلوب غير موجود أو غير مصرح لك بحذفه.'),
            ];
        }

        // التحقق من وجود خدمات مرتبطة بهذا التصنيف
        $linkedServices = Service::where('category_id', $id)
            ->where('clinic_id', $clinicId)
            ->get(['id', 'title', 'title_en']);

        if ($linkedServices->isNotEmpty()) {
            return [
                'success'        => false,
                'status_code'    => 422,
                'message'        => __('لا يمكن حذف التصنيف لأنه مرتبط بخدمات حالية. يرجى حذف الخدمات أو نقلها لتصنيف آخر أولاً.'),
                'services_count' => $linkedServices->count(),
                'services'       => $linkedServices->map(fn($service) => [
                    'id'   => $service->id,
                    'name' => method_exists($service, 'localized') && app()->getLocale() === 'en'
                        ? $service->localized('title')
                        : $service->title,
                ])->values()->all(),
            ];
        }

        $category->delete();

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم حذف التصنيف بنجاح.'),
        ];
    }

    /**
     * Apply common service filters (status & branch).
     */
    protected function applyServiceFilters(
        Builder|Relation $query,
        ?bool $onlyActiveServices,
        ?string $branchId
    ): void {
        $query->with('branch:id,name,name_en');

        if ($onlyActiveServices !== null) {
            $query->where('is_active', $onlyActiveServices);
        }

        if ($branchId !== null && $branchId !== '') {
            if ($branchId === 'all') {
                $query->whereNull('branch_id');
            } else {
                $bId = (int) $branchId;
                $query->where(function (Builder $q) use ($bId) {
                    $q->whereNull('branch_id')
                      ->orWhere('branch_id', $bId);
                });
            }
        }
    }
}
