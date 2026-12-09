<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Services;

use Modules\ClinicVideo\Models\VideoCategory;
use Illuminate\Support\Collection;
use Modules\ClinicVideo\Http\Resources\VideoCategoryResource;

class VideoCategoryService
{
    /**
     * List all video categories for a clinic with videos count.
     */
    public function listCategories(int $clinicId): Collection
    {
        return VideoCategory::withCount('videos')
            ->where(function ($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)
                  ->orWhereNull('clinic_id');
            })
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * Find a category by ID ensuring clinic tenant isolation.
     */
    public function findCategory(int $clinicId, int $id): ?VideoCategory
    {
        return VideoCategory::withCount('videos')
            ->where(function ($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)
                  ->orWhereNull('clinic_id');
            })
            ->where('id', $id)
            ->first();
    }

    /**
     * Create a new video category for the clinic.
     *
     * @param  array{name: string}  $data
     * @return array<string, mixed>
     */
    public function createCategory(int $clinicId, array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('اسم تصنيف الفيديو مطلوب.'),
                'errors'      => ['name' => [__('اسم تصنيف الفيديو مطلوب.')]],
            ];
        }

        // Check for duplicate name in the same clinic
        $exists = VideoCategory::where('clinic_id', $clinicId)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('هذا التصنيف موجود بالفعل في العيادة.'),
                'errors'      => ['name' => [__('هذا التصنيف موجود بالفعل في العيادة.')]],
            ];
        }

        $category = VideoCategory::create([
            'clinic_id' => $clinicId,
            'name'      => $name,
            'name_en'   => \App\Support\LocalizationSanitizer::nullableString($data['name_en'] ?? null),
        ]);

        $category->loadCount('videos');

        return [
            'success'     => true,
            'status_code' => 201,
            'message'     => __('تم إنشاء تصنيف الفيديو بنجاح.'),
            'data'        => new VideoCategoryResource($category),
        ];
    }

    /**
     * Update an existing video category for the clinic.
     *
     * @param  array{name: string}  $data
     * @return array<string, mixed>
     */
    public function updateCategory(int $clinicId, int $id, array $data): array
    {
        $category = $this->findCategory($clinicId, $id);

        if (! $category) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('تصنيف الفيديو غير موجود أو لا ينتمي لهذه العيادة.'),
            ];
        }

        // Prevent modifying categories belonging to another clinic
        if ($category->clinic_id !== null && (int) $category->clinic_id !== $clinicId) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('غير مصرح لك بتعديل تصنيف تابع لعيادة أخرى.'),
            ];
        }

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('اسم تصنيف الفيديو مطلوب.'),
                'errors'      => ['name' => [__('اسم تصنيف الفيديو مطلوب.')]],
            ];
        }

        // Check for duplicate name in the same clinic (excluding current ID)
        $exists = VideoCategory::where('clinic_id', $clinicId)
            ->where('name', $name)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('يوجد تصنيف آخر بنفس الاسم في العيادة.'),
                'errors'      => ['name' => [__('يوجد تصنيف آخر بنفس الاسم في العيادة.')]],
            ];
        }

        $updates = ['name' => $name];

        // Preserve saved translations unless the caller explicitly sent the English field.
        if (array_key_exists('name_en', $data)) {
            $updates['name_en'] = \App\Support\LocalizationSanitizer::nullableString($data['name_en']);
        }

        $category->update($updates);

        $category->loadCount('videos');

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم تحديث تصنيف الفيديو بنجاح.'),
            'data'        => new VideoCategoryResource($category->fresh()),
        ];
    }

    /**
     * Delete a video category.
     *
     * @return array<string, mixed>
     */
    public function deleteCategory(int $clinicId, int $id): array
    {
        $category = $this->findCategory($clinicId, $id);

        if (! $category) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('تصنيف الفيديو غير موجود أو لا ينتمي لهذه العيادة.'),
            ];
        }

        if ($category->clinic_id !== null && (int) $category->clinic_id !== $clinicId) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('غير مصرح لك بحذف تصنيف تابع لعيادة أخرى.'),
            ];
        }

        $category->delete();

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم حذف تصنيف الفيديو بنجاح.'),
        ];
    }
}
