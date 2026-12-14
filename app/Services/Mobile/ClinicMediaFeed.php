<?php

namespace App\Services\Mobile;

use App\Models\Clinic;
use App\Models\Patient;
use App\Services\Tenancy\TenantManager;
use App\Support\TableCheck;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\ClinicVideo\Models\VideoCategory;

/**
 * The doctor's stories and videos as the patient app shows them.
 *
 * Only for a clinic with the stories/videos feature that the patient has added (has a file
 * at); empty otherwise. Likes, saves and views are those of that file.
 */
class ClinicMediaFeed
{
    public const FEATURE_KEY = 'clinic-stories-video';

    public const HOME_VIDEOS = 6;

    /** Videos per page on the videos page ("عرض المزيد" brings the next ones). */
    public const PAGE_VIDEOS = 12;

    /** @return array{stories: array<int, array>, videos: array<int, array>} */
    public function forHome(?Clinic $clinic, mixed $patient): array
    {
        if ($clinic === null) {
            return ['stories' => [], 'videos' => []];
        }

        // The feature flag and the media live in the clinic's own data: read them in its context.
        return $this->inClinic($clinic, fn () => $this->homeFeed($clinic, $patient));
    }

    private function homeFeed(Clinic $clinic, mixed $patient): array
    {
        $patientId = $this->enabled($clinic) ? $this->patientIdAt($clinic, $patient) : null;
        if ($patientId === null) {
            return ['stories' => [], 'videos' => []];
        }

        return [
            'stories' => $this->stories($clinic, $patientId),
            'videos' => $this->videos($clinic, $patientId, 0, self::HOME_VIDEOS),
        ];
    }

    /** @return array{enabled: bool, videos: array<int, array>, categories: array<int, array>} */
    public function forVideosPage(?Clinic $clinic, mixed $patient, ?int $focusVideoId = null): array
    {
        if ($clinic === null) {
            return ['enabled' => false, 'videos' => [], 'categories' => [], 'has_more' => false];
        }

        return $this->inClinic($clinic, fn () => $this->videosPageFeed($clinic, $patient, $focusVideoId));
    }

    /**
     * One more page for "عرض المزيد" (optionally one category only).
     *
     * @return array{videos: array<int, array>, has_more: bool}
     */
    public function moreVideos(?Clinic $clinic, mixed $patient, int $page, ?int $categoryId = null): array
    {
        if ($clinic === null) {
            return ['videos' => [], 'has_more' => false];
        }

        return $this->inClinic($clinic, function () use ($clinic, $patient, $page, $categoryId) {
            $patientId = $this->enabled($clinic) ? $this->patientIdAt($clinic, $patient) : null;
            if ($patientId === null) {
                return ['videos' => [], 'has_more' => false];
            }
            $offset = (max(1, $page) - 1) * self::PAGE_VIDEOS;
            // One extra row tells whether another page follows.
            $rows = $this->videos($clinic, $patientId, $offset, self::PAGE_VIDEOS + 1, $categoryId);

            return ['videos' => array_slice($rows, 0, self::PAGE_VIDEOS), 'has_more' => count($rows) > self::PAGE_VIDEOS];
        });
    }

    private function videosPageFeed(Clinic $clinic, mixed $patient, ?int $focusVideoId = null): array
    {
        // Only a clinic the patient has added (a file there); never one reached by editing the link.
        $patientId = $this->enabled($clinic) ? $this->patientIdAt($clinic, $patient) : null;
        if ($patientId === null) {
            return ['enabled' => false, 'videos' => [], 'categories' => [], 'has_more' => false];
        }
        $rows = $this->videos($clinic, $patientId, 0, self::PAGE_VIDEOS + 1);
        $hasMore = count($rows) > self::PAGE_VIDEOS;
        $videos = array_slice($rows, 0, self::PAGE_VIDEOS);
        // A shared link to an older video still opens it: it is put first.
        if ($focusVideoId && ! in_array($focusVideoId, array_column($videos, 'id'), true)) {
            $focused = $this->videos($clinic, $patientId, 0, 1, null, $focusVideoId);
            $videos = array_merge($focused, $videos);
        }
        $usedCategoryIds = ! TableCheck::exists('clinic_videos') ? [] : ClinicVideo::query()->active()
            ->where('clinic_id', $clinic->id)
            ->whereNotNull('video_category_id')
            ->distinct()
            ->pluck('video_category_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $categories = $usedCategoryIds === [] || ! TableCheck::exists('video_categories')
            ? []
            : VideoCategory::query()->whereIn('id', $usedCategoryIds)->get()
                ->map(fn ($c) => ['id' => (int) $c->id, 'name' => (string) ($c->localized('name') ?: $c->name)])
                ->values()->all();

        return ['enabled' => true, 'videos' => $videos, 'categories' => $categories, 'has_more' => $hasMore];
    }

    private function inClinic(Clinic $clinic, callable $read): array
    {
        return app(TenantManager::class)->runForRequiredClinicReadOnly((int) $clinic->id, $read);
    }

    public function enabled(?Clinic $clinic): bool
    {
        return $clinic !== null && $clinic->hasFeature(self::FEATURE_KEY);
    }

    private function stories(Clinic $clinic, ?int $patientId): array
    {
        if (! TableCheck::exists('stories')) {
            return [];
        }

        return Story::query()->active()
            ->where('clinic_id', $clinic->id)
            ->withPatientInteractions($patientId)
            ->orderBy('uploaded_at')
            ->limit(30)
            ->get()
            ->map(fn (Story $story) => [
                'id' => (int) $story->id,
                'title' => (string) ($story->localized('title') ?: ''),
                'url' => $story->video_url,
                'media_type' => $story->media_type,
                'duration' => max(1, (int) $story->duration_seconds),
                'likes' => (int) $story->likes_count,
                'is_liked' => (bool) ($story->is_liked ?? false),
                'is_viewed' => (bool) ($story->is_viewed ?? false),
                'posted' => $story->uploaded_at?->diffForHumans(),
            ])
            ->filter(fn ($s) => ! empty($s['url']))
            ->values()->all();
    }

    private function videos(Clinic $clinic, ?int $patientId, int $offset = 0, int $limit = self::PAGE_VIDEOS, ?int $categoryId = null, ?int $onlyId = null): array
    {
        if (! TableCheck::exists('clinic_videos')) {
            return [];
        }

        return ClinicVideo::query()->active()
            ->with('category:id,name,name_en')
            ->where('clinic_id', $clinic->id)
            ->whereNotNull('video_path')
            ->where('video_path', '<>', '')
            ->when($categoryId, fn ($q) => $q->where('video_category_id', $categoryId))
            ->when($onlyId, fn ($q) => $q->whereKey($onlyId))
            ->withPatientInteractions($patientId)
            ->latest('uploaded_at')
            ->latest('id')
            ->offset(max(0, $offset))
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (ClinicVideo $video) => [
                'id' => (int) $video->id,
                'title' => (string) ($video->localized('title') ?: ''),
                'description' => (string) ($video->localized('description') ?: ''),
                'url' => $video->video_url,
                'duration' => (int) $video->duration_seconds,
                'duration_label' => gmdate('i:s', (int) $video->duration_seconds),
                'category_id' => $video->video_category_id ? (int) $video->video_category_id : null,
                'category' => $video->category ? (string) ($video->category->localized('name') ?: $video->category->name) : null,
                'views' => (int) $video->views_count,
                'likes' => (int) $video->likes_count,
                'is_liked' => (bool) ($video->is_liked ?? false),
                'is_saved' => (bool) ($video->is_saved ?? false),
                'posted' => $video->uploaded_at?->diffForHumans(),
            ])
            ->filter(fn ($v) => ! empty($v['url']))
            ->values()->all();
    }

    /** The patient's own file at this clinic (a workspace patient has one per clinic). */
    private function patientIdAt(Clinic $clinic, mixed $patient): ?int
    {
        if (! $patient instanceof \Modules\Patient\Models\Patient) { // the base class: logins may hand either model
            return null;
        }
        if ((int) $patient->clinic_id === (int) $clinic->id || ! $patient->global_profile_id) {
            return (int) $patient->id;
        }
        $id = Patient::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('global_profile_id', $patient->global_profile_id)
            ->value('id');

        return $id ? (int) $id : null;
    }
}
