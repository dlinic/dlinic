<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use App\Models\Clinic;
use App\Services\FileService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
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
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('title_en', 'like', "%{$search}%")
                ->orWhere('subtitle', 'like', "%{$search}%")
                ->orWhere('subtitle_en', 'like', "%{$search}%"));
        }

        return $query->paginate(15)->withQueryString();
    }

    public function clinics()
    {
        return Clinic::orderBy('name')->get(['id', 'name']);
    }

    public function store(array $data, ?UploadedFile $image, bool $isActive): InAppBanner
    {
        $data = $this->prepareData($data, $image, $isActive);

        return InAppBanner::create($data);
    }

    public function update(InAppBanner $banner, array $data, ?UploadedFile $image, bool $isActive): void
    {
        if ($image && $banner->image_path) {
            $this->fileService->delete($banner->image_path, 'public');
        }
        $banner->update($this->prepareData($data, $image, $isActive));
    }

    public function delete(InAppBanner $banner): void
    {
        if ($banner->image_path) {
            $this->fileService->delete($banner->image_path, 'public');
        }
        $banner->delete();
    }

    public function toggle(InAppBanner $banner): bool
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return (bool) $banner->is_active;
    }

    private function prepareData(array $data, ?UploadedFile $image, bool $isActive): array
    {
        if ($image) {
            $uploaded = $this->fileService->upload(
                file: $image,
                directory: 'banners',
                disk: 'public',
                compressionProfile: 'standard',
                ledgerCategory: 'banner',
                clinicId: ! empty($data['clinic_id']) ? (int) $data['clinic_id'] : null
            );
            $data['image_path'] = $uploaded['file_path'];
        }
        $data['is_active'] = $isActive;
        $data['background_color'] = $data['background_color'] ?? '#10b981';
        $data['display_order'] = (int) ($data['display_order'] ?? 0);

        return $data;
    }
}
