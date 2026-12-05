<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use App\Models\Clinic;
use App\Services\FileService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Models\InAppBanner;

class InAppBannerService
{
    public function __construct(
        protected ?FileService $fileService = null
    ) {
        $this->fileService ??= app(FileService::class);
    }
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = InAppBanner::with('clinic:id,name,name_en')
            ->select([
                'id',
                'clinic_id',
                'title',
                'title_en',
                'subtitle',
                'subtitle_en',
                'badge_text',
                'badge_text_en',
                'image_path',
                'link_type',
                'link_action',
                'background_color',
                'display_order',
                'is_active',
            ])
            ->ordered();
        if (! empty($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        if (! empty($filters['search'])) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $filters['search']));
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('title_en', 'like', "%{$search}%")
                ->orWhere('subtitle', 'like', "%{$search}%")
                ->orWhere('subtitle_en', 'like', "%{$search}%"));
        }

        return $query->paginate(15)->withQueryString();
    }

    public function clinics()
    {
        return app(\Modules\Clinic\Services\ClinicService::class)->getDropdownOptions();
    }

    public function store(array $data, ?UploadedFile $image, bool $isActive): InAppBanner
    {
        $uploadedPath = null;
        $prepared = $this->prepareData($data, $image, $isActive, $uploadedPath);

        try {
            $conn = (new InAppBanner())->getConnectionName();

            return DB::connection($conn)->transaction(
                fn (): InAppBanner => InAppBanner::create($prepared)
            );
        } catch (\Throwable $e) {
            if ($uploadedPath !== null) {
                try {
                    $this->fileService->delete($uploadedPath, 'public');
                } catch (\Throwable) {
                }
            }
            throw $e;
        }
    }

    public function update(InAppBanner $banner, array $data, ?UploadedFile $image, bool $isActive): void
    {
        $oldImagePath = $banner->image_path;
        $uploadedPath = null;

        // Upload the replacement image before any DB write or old-file deletion.
        $prepared = $this->prepareData($data, $image, $isActive, $uploadedPath);

        try {
            DB::connection($banner->getConnectionName())->transaction(function () use ($banner, $prepared): void {
                $banner->update($prepared);
            });
        } catch (\Throwable $e) {
            if ($uploadedPath !== null) {
                try {
                    $this->fileService->delete($uploadedPath, 'public');
                } catch (\Throwable) {
                }
            }
            throw $e;
        }

        if ($uploadedPath !== null && $oldImagePath && $oldImagePath !== $uploadedPath) {
            try {
                $this->fileService->delete($oldImagePath, 'public');
            } catch (\Throwable $e) {
                Log::warning('[InAppBannerService] Failed to delete superseded banner image after commit: '.$e->getMessage());
            }
        }
    }

    public function delete(InAppBanner $banner): void
    {
        $oldImagePath = $banner->image_path;

        DB::connection($banner->getConnectionName())->transaction(function () use ($banner): void {
            $banner->delete();
        });

        if ($oldImagePath) {
            try {
                $this->fileService->delete($oldImagePath, 'public');
            } catch (\Throwable $e) {
                Log::warning('[InAppBannerService] Failed to delete banner image after record deletion: '.$e->getMessage());
            }
        }
    }

    public function toggle(InAppBanner $banner): bool
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return (bool) $banner->is_active;
    }

    private function prepareData(array $data, ?UploadedFile $image, bool $isActive, ?string &$uploadedPath = null): array
    {
        if ($image) {
            $uploaded = $this->fileService->upload(
                file: $image,
                directory: 'banners',
                disk: 'public',
                compressionProfile: 'standard',
                ledgerCategory: 'banner',
                clinicId: ! empty($data['clinic_id']) ? (int) $data['clinic_id'] : null,
                thumbnailMaxPx: 240
            );
            $uploadedPath = (string) $uploaded['file_path'];
            $data['image_path'] = $uploadedPath;
        }
        $data['is_active'] = $isActive;
        $data['background_color'] = $data['background_color'] ?? '#10b981';
        $data['display_order'] = (int) ($data['display_order'] ?? 0);

        return $data;
    }
}
