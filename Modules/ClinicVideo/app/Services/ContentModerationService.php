<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Services;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Modules\Clinic\Services\ClinicService;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\Patient\Models\QaQuestion;

class ContentModerationService
{
    public const STATS_CACHE_KEY = 'admin_moderation_stats_v1';

    public static function forgetStatsCache(): void
    {
        Cache::forget(self::STATS_CACHE_KEY.':single');
        Cache::forget(self::STATS_CACHE_KEY.':multi');
    }

    /**
     * @return array{total_videos: int, banned_videos: int, total_stories: int, banned_stories: int, total_qa: int, banned_qa: int}
     */
    private function getCachedStats(TenantManager $tenantManager): array
    {
        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();
        $cacheKey = self::STATS_CACHE_KEY.':'.($isMultiDb ? 'multi' : 'single');

        return Cache::remember($cacheKey, 120, static function () use ($tenantManager, $isMultiDb): array {
            $stats = [
                'total_videos' => 0,
                'banned_videos' => 0,
                'total_stories' => 0,
                'banned_stories' => 0,
                'total_qa' => 0,
                'banned_qa' => 0,
            ];

            $accumulate = static function () use (&$stats): void {
                $videoStats = ClinicVideo::withoutGlobalScopes()
                    ->selectRaw("COUNT(*) as total_videos, SUM(CASE WHEN moderation_status = 'banned' THEN 1 ELSE 0 END) as banned_videos")
                    ->first();
                $storyStats = Story::withoutGlobalScopes()
                    ->selectRaw("COUNT(*) as total_stories, SUM(CASE WHEN moderation_status = 'banned' THEN 1 ELSE 0 END) as banned_stories")
                    ->first();
                $qaStats = QaQuestion::withoutGlobalScopes()
                    ->selectRaw("COUNT(*) as total_qa, SUM(CASE WHEN status = 'rejected' OR is_published = 0 THEN 1 ELSE 0 END) as banned_qa")
                    ->first();

                $stats['total_videos'] += (int) ($videoStats->total_videos ?? 0);
                $stats['banned_videos'] += (int) ($videoStats->banned_videos ?? 0);
                $stats['total_stories'] += (int) ($storyStats->total_stories ?? 0);
                $stats['banned_stories'] += (int) ($storyStats->banned_stories ?? 0);
                $stats['total_qa'] += (int) ($qaStats->total_qa ?? 0);
                $stats['banned_qa'] += (int) ($qaStats->banned_qa ?? 0);
            };

            if (! $isMultiDb) {
                $accumulate();

                return $stats;
            }

            $databases = array_values(array_unique([
                $tenantManager->getDefaultTenantDatabaseName(),
                ...$tenantManager->getDistinctDatabases(),
            ]));

            $tenantManager->forEachDatabase($accumulate, $databases);

            return $stats;
        });
    }

    public function listing(string $tab, string $status, ?string $clinicId, ?string $search): array
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $stats = $this->getCachedStats($tenantManager);
            $clinics = app(ClinicService::class)->getDropdownOptions(true);
            $items = match ($tab) {
                'stories' => $this->storiesQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
                'qa' => $this->qaQuery($status, $clinicId, $search)->paginate(15)->withQueryString(),
                default => $this->videosQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
            };

            return compact('items', 'tab', 'stats', 'clinics', 'status', 'clinicId', 'search');
        }

        $clinics = app(ClinicService::class)->getDropdownOptions(true);
        $filterClinicId = $clinicId ? (int) $clinicId : null;
        $filterClinic = $filterClinicId
            ? Clinic::select(['id', 'database_name'])->find($filterClinicId)
            : null;
        $filterDb = $filterClinic ? $filterClinic->getDatabaseName() : null;

        $stats = $this->getCachedStats($tenantManager);
        $perPage = $tab === 'qa' ? 15 : 12;
        $databases = $tenantManager->getDistinctDatabases();
        if ($tab === 'qa') {
            // Platform-wide questions can live in the shared database even when
            // no workspace clinic is currently registered there.
            $databases = array_values(array_unique([$tenantManager->getDefaultTenantDatabaseName(), ...$databases]));
        }

        $items = $tenantManager->paginateAcrossDatabases(
            queryFactory: function (string $dbName) use ($tab, $status, $clinicId, $search, $filterDb) {
                if ($filterDb !== null && $dbName !== $filterDb) {
                    return null;
                }

                $query = match ($tab) {
                    'stories' => $this->storiesQuery($status, $clinicId, $search, false),
                    'qa' => $this->qaQuery($status, $clinicId, $search, false),
                    default => $this->videosQuery($status, $clinicId, $search, false),
                };
                if ($tab === 'qa') {
                    $query->selectRaw('? as moderation_source', [\Illuminate\Support\Facades\Crypt::encryptString($dbName)]);
                }
                return $query;
            },
            perPage: $perPage,
            databases: $databases,
            orderBy: [['created_at', 'desc'], ['id', 'desc']]
        );

        $pageClinicIds = $items->getCollection()->pluck('clinic_id')->filter()->unique()->values()->all();
        $clinicsById = $pageClinicIds !== []
            ? Clinic::select(['id', 'name', 'name_en'])->whereIn('id', $pageClinicIds)->get()->keyBy('id')
            : collect();
        foreach ($items->getCollection() as $row) {
            $row->setRelation('clinic', $clinicsById->get($row->clinic_id));
        }

        return compact('items', 'tab', 'stats', 'clinics', 'status', 'clinicId', 'search');
    }

    public function moderate(string $type, int $id, string $action, ?string $reason, ?int $clinicId = null, ?string $source = null): string
    {
        $tenantManager = app(TenantManager::class);

        $executeModeration = fn (): string => match ($type) {
            'video' => $this->moderateVideo($id, $action, $reason, $clinicId),
            'story' => $this->moderateStory($id, $action, $reason, $clinicId),
            'qa' => $this->moderateQuestion($id, $action, $reason, $clinicId),
            default => abort(404, __('نوع المحتوى غير صالح.')),
        };

        if ($type === 'qa' && $clinicId === null) {
            if (! $tenantManager->isMultiDatabaseEnabled()) {
                $result = $executeModeration();
                self::forgetStatsCache();

                return $result;
            }
            try {
                $database = \Illuminate\Support\Facades\Crypt::decryptString($source ?? '');
            } catch (\Illuminate\Contracts\Encryption\DecryptException $exception) {
                abort(404);
            }
            $allowedDatabases = [$tenantManager->getDefaultTenantDatabaseName(), ...$tenantManager->getDistinctDatabases()];
            abort_unless(in_array($database, $allowedDatabases, true), 404);
            $result = app(\App\Services\Tenancy\ClinicOperationLock::class)->runForDatabase(
                $database, fn () => $tenantManager->runInDatabase($database, $executeModeration)
            );
            self::forgetStatsCache();

            return $result;
        }

        $result = $tenantManager->runForRequiredClinic($clinicId, $executeModeration);
        self::forgetStatsCache();

        return $result;
    }

    private function moderateVideo(int $id, string $action, ?string $reason, int $clinicId): string
    {
        $video = ClinicVideo::withoutGlobalScopes()->where('clinic_id', $clinicId)->findOrFail($id);
        if ($action === 'delete') {
            if (! empty($video->video_path)) {
                app(ClinicVideoService::class)->deleteVideoFile((string) $video->video_path);
            }
            $video->delete();
            return __('تم حذف الفيديو الطبي نهائياً.');
        }
        $video->update(['moderation_status' => $action === 'ban' ? 'banned' : 'approved', 'moderation_reason' => $action === 'ban' ? ($reason ?: 'مخالف للمعايير الطبية للمنصة.') : null]);
        return $action === 'ban' ? __('تم حظر الفيديو وإخفاؤه عن المرضى بنجاح.') : __('تم اعتماد الفيديو الطبي بنجاح.');
    }

    private function moderateStory(int $id, string $action, ?string $reason, int $clinicId): string
    {
        $story = Story::withoutGlobalScopes()->where('clinic_id', $clinicId)->findOrFail($id);
        if ($action === 'delete') {
            if (! empty($story->video_path)) {
                app(StoryService::class)->deleteStoryFile((string) $story->video_path);
            }
            $story->delete();
            return __('تم حذف الستوري بنجاح.');
        }
        $story->update(['moderation_status' => $action === 'ban' ? 'banned' : 'approved', 'moderation_reason' => $action === 'ban' ? ($reason ?: 'مخالف لمعايير المحتوى الطبي.') : null]);
        return $action === 'ban' ? __('تم حظر الستوري وإخفاؤه عن التطبيق.') : __('تم اعتماد الستوري بنجاح.');
    }

    private function moderateQuestion(int $id, string $action, ?string $reason, ?int $clinicId): string
    {
        $question = QaQuestion::withoutGlobalScopes()->where('clinic_id', $clinicId)->findOrFail($id);
        if ($action === 'delete') {
            $question->delete();
            return __('تم حذف الاستشارة بنجاح.');
        }
        if ($action === 'ban') {
            $question->update(['is_published' => false, 'status' => 'rejected', 'moderation_reason' => $reason ?: 'إجابة أو محتوى غير لائق طبياً.']);
            return __('تم حظر الاستشارة وإلغاء نشرها.');
        }
        $question->update(['is_published' => true, 'status' => ! empty($question->answer) ? 'answered' : 'pending', 'moderation_reason' => null]);
        return __('تم اعتماد ونشر الاستشارة الطبية بنجاح.');
    }

    private function videosQuery(string $status, ?string $clinicId, ?string $search, bool $withClinic = true): Builder
    {
        $relations = ['branch:id,name,name_en'];
        if ($withClinic) {
            $relations[] = 'clinic:id,name,name_en';
        }

        $query = ClinicVideo::withoutGlobalScopes()->with($relations)
            ->select([
                'id',
                'clinic_id',
                'branch_id',
                'title',
                'title_en',
                'description',
                'description_en',
                'video_path',
                'duration_seconds',
                'views_count',
                'likes_count',
                'moderation_status',
                'moderation_reason',
                'uploaded_at',
                'created_at',
            ])
            ->latest();
        if (in_array($status, ['approved', 'banned'], true)) $query->where('moderation_status', $status);
        if ($clinicId) $query->where('clinic_id', $clinicId);
        if ($search) $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
            ->orWhere('title_en', 'like', "%{$search}%")
            ->orWhere('description', 'like', "%{$search}%")
            ->orWhere('description_en', 'like', "%{$search}%"));
        return $query;
    }

    private function storiesQuery(string $status, ?string $clinicId, ?string $search, bool $withClinic = true): Builder
    {
        $query = Story::withoutGlobalScopes()
            ->when($withClinic, fn ($q) => $q->with(['clinic:id,name,name_en']))
            ->select([
                'id',
                'clinic_id',
                'title',
                'title_en',
                'video_path',
                'views_count',
                'likes_count',
                'expires_at',
                'moderation_status',
                'moderation_reason',
                'uploaded_at',
                'created_at',
            ])
            ->latest();
        if (in_array($status, ['approved', 'banned'], true)) $query->where('moderation_status', $status);
        if ($clinicId) $query->where('clinic_id', $clinicId);
        if ($search) $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('title_en', 'like', "%{$search}%"));
        return $query;
    }

    private function qaQuery(string $status, ?string $clinicId, ?string $search, bool $withClinic = true): Builder
    {
        $relations = ['category:id,name,name_en'];
        if ($withClinic) {
            $relations[] = 'clinic:id,name,name_en';
        }

        $query = QaQuestion::withoutGlobalScopes()->with($relations)
            ->select([
                'id',
                'clinic_id',
                'category_id',
                'question',
                'question_en',
                'details',
                'details_en',
                'answer',
                'answer_en',
                'is_published',
                'status',
                'moderation_reason',
                'created_at',
            ])
            ->latest();
        if ($status === 'approved') $query->where('is_published', true);
        elseif ($status === 'banned') $query->where(fn ($q) => $q->where('is_published', false)->orWhere('status', 'rejected'));
        if ($clinicId) $query->where('clinic_id', $clinicId);
        if ($search) $query->where(fn ($q) => $q->where('question', 'like', "%{$search}%")
            ->orWhere('question_en', 'like', "%{$search}%")
            ->orWhere('answer', 'like', "%{$search}%")
            ->orWhere('answer_en', 'like', "%{$search}%"));
        return $query;
    }
}
