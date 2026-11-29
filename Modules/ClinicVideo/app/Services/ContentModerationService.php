<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Services;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\Patient\Models\QaQuestion;

class ContentModerationService
{
    public function listing(string $tab, string $status, ?string $clinicId, ?string $search): array
    {
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $videoStats = ClinicVideo::query()
                ->selectRaw("COUNT(*) as total_videos, SUM(CASE WHEN moderation_status = 'banned' THEN 1 ELSE 0 END) as banned_videos")
                ->first();
            $storyStats = Story::query()
                ->selectRaw("COUNT(*) as total_stories, SUM(CASE WHEN moderation_status = 'banned' THEN 1 ELSE 0 END) as banned_stories")
                ->first();
            $qaStats = QaQuestion::query()
                ->selectRaw("COUNT(*) as total_qa, SUM(CASE WHEN status = 'rejected' OR is_published = 0 THEN 1 ELSE 0 END) as banned_qa")
                ->first();

            $stats = [
                'total_videos' => (int) ($videoStats->total_videos ?? 0),
                'banned_videos' => (int) ($videoStats->banned_videos ?? 0),
                'total_stories' => (int) ($storyStats->total_stories ?? 0),
                'banned_stories' => (int) ($storyStats->banned_stories ?? 0),
                'total_qa' => (int) ($qaStats->total_qa ?? 0),
                'banned_qa' => (int) ($qaStats->banned_qa ?? 0),
            ];
            $clinics = Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']);
            $items = match ($tab) {
                'stories' => $this->storiesQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
                'qa' => $this->qaQuery($status, $clinicId, $search)->paginate(15)->withQueryString(),
                default => $this->videosQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
            };

            return compact('items', 'tab', 'stats', 'clinics', 'status', 'clinicId', 'search');
        }

        $clinicsById = Clinic::orderBy('name')->get(['id', 'name', 'status', 'database_name'])->keyBy('id');
        $clinics = $clinicsById->where('status', 'active')->values();
        $filterClinicId = $clinicId ? (int) $clinicId : null;
        $filterDb = $filterClinicId && $clinicsById->has($filterClinicId)
            ? $clinicsById->get($filterClinicId)->getDatabaseName()
            : null;

        $stats = [
            'total_videos' => 0,
            'banned_videos' => 0,
            'total_stories' => 0,
            'banned_stories' => 0,
            'total_qa' => 0,
            'banned_qa' => 0,
        ];
        $perPage = $tab === 'qa' ? 15 : 12;

        $items = $tenantManager->paginateAcrossDatabases(
            queryFactory: function (string $dbName) use ($tab, $status, $clinicId, $search, $filterDb) {
                if ($filterDb !== null && $dbName !== $filterDb) {
                    return null;
                }

                return match ($tab) {
                    'stories' => $this->storiesQuery($status, $clinicId, $search, false),
                    'qa' => $this->qaQuery($status, $clinicId, $search, false),
                    default => $this->videosQuery($status, $clinicId, $search, false),
                };
            },
            perPage: $perPage,
            orderBy: [['created_at', 'desc'], ['id', 'desc']],
            hydrator: static function ($row) use ($clinicsById): void {
                $row->setRelation('clinic', $clinicsById->get($row->clinic_id));
            },
            onDatabase: function () use (&$stats): void {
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
            }
        );

        return compact('items', 'tab', 'stats', 'clinics', 'status', 'clinicId', 'search');
    }

    public function moderate(string $type, int $id, string $action, ?string $reason, ?int $clinicId = null): string
    {
        $tenantManager = app(TenantManager::class);

        $executeModeration = fn (): string => match ($type) {
            'video' => $this->moderateVideo($id, $action, $reason),
            'story' => $this->moderateStory($id, $action, $reason),
            'qa' => $this->moderateQuestion($id, $action, $reason),
            default => abort(404, 'نوع المحتوى غير صالح.'),
        };

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            return $executeModeration();
        }

        if ($clinicId !== null) {
            return $tenantManager->runForClinicId($clinicId, $executeModeration);
        }

        foreach ($tenantManager->getDistinctDatabases() as $dbName) {
            $exists = $tenantManager->runInDatabase($dbName, fn (): bool => match ($type) {
                'video' => ClinicVideo::withoutGlobalScopes()->whereKey($id)->exists(),
                'story' => Story::withoutGlobalScopes()->whereKey($id)->exists(),
                'qa' => QaQuestion::withoutGlobalScopes()->whereKey($id)->exists(),
                default => abort(404, 'نوع المحتوى غير صالح.'),
            });

            if ($exists) {
                return $tenantManager->runInDatabase($dbName, $executeModeration);
            }
        }

        throw new ModelNotFoundException();
    }

    private function moderateVideo(int $id, string $action, ?string $reason): string
    {
        $video = ClinicVideo::findOrFail($id);
        if ($action === 'delete') {
            $video->delete();
            return 'تم حذف الفيديو الطبي نهائياً.';
        }
        $video->update(['moderation_status' => $action === 'ban' ? 'banned' : 'approved', 'moderation_reason' => $action === 'ban' ? ($reason ?: 'مخالف للمعايير الطبية للمنصة.') : null]);
        return $action === 'ban' ? 'تم حظر الفيديو وإخفاؤه عن المرضى بنجاح.' : 'تم اعتماد الفيديو الطبي بنجاح.';
    }

    private function moderateStory(int $id, string $action, ?string $reason): string
    {
        $story = Story::findOrFail($id);
        if ($action === 'delete') {
            $story->delete();
            return 'تم حذف الستوري بنجاح.';
        }
        $story->update(['moderation_status' => $action === 'ban' ? 'banned' : 'approved', 'moderation_reason' => $action === 'ban' ? ($reason ?: 'مخالف لمعايير المحتوى الطبي.') : null]);
        return $action === 'ban' ? 'تم حظر الستوري وإخفاؤه عن التطبيق.' : 'تم اعتماد الستوري بنجاح.';
    }

    private function moderateQuestion(int $id, string $action, ?string $reason): string
    {
        $question = QaQuestion::findOrFail($id);
        if ($action === 'delete') {
            $question->delete();
            return 'تم حذف الاستشارة بنجاح.';
        }
        if ($action === 'ban') {
            $question->update(['is_published' => false, 'status' => 'rejected', 'moderation_reason' => $reason ?: 'إجابة أو محتوى غير لائق طبياً.']);
            return 'تم حظر الاستشارة وإلغاء نشرها.';
        }
        $question->update(['is_published' => true, 'status' => ! empty($question->answer) ? 'answered' : 'pending', 'moderation_reason' => null]);
        return 'تم اعتماد ونشر الاستشارة الطبية بنجاح.';
    }

    private function videosQuery(string $status, ?string $clinicId, ?string $search, bool $withClinic = true): Builder
    {
        $relations = ['branch:id,name'];
        if ($withClinic) {
            $relations[] = 'clinic:id,name';
        }

        $query = ClinicVideo::withoutGlobalScopes()->with($relations)
            ->select([
                'id',
                'clinic_id',
                'branch_id',
                'title',
                'description',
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
        if ($search) $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        return $query;
    }

    private function storiesQuery(string $status, ?string $clinicId, ?string $search, bool $withClinic = true): Builder
    {
        $query = Story::withoutGlobalScopes()
            ->when($withClinic, fn ($q) => $q->with(['clinic:id,name']))
            ->select([
                'id',
                'clinic_id',
                'title',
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
        if ($search) $query->where('title', 'like', "%{$search}%");
        return $query;
    }

    private function qaQuery(string $status, ?string $clinicId, ?string $search, bool $withClinic = true): Builder
    {
        $relations = ['category:id,name'];
        if ($withClinic) {
            $relations[] = 'clinic:id,name';
        }

        $query = QaQuestion::withoutGlobalScopes()->with($relations)
            ->select([
                'id',
                'clinic_id',
                'category_id',
                'question',
                'details',
                'answer',
                'is_published',
                'status',
                'moderation_reason',
                'created_at',
            ])
            ->latest();
        if ($status === 'approved') $query->where('is_published', true);
        elseif ($status === 'banned') $query->where(fn ($q) => $q->where('is_published', false)->orWhere('status', 'rejected'));
        if ($clinicId) $query->where('clinic_id', $clinicId);
        if ($search) $query->where(fn ($q) => $q->where('question', 'like', "%{$search}%")->orWhere('answer', 'like', "%{$search}%"));
        return $query;
    }
}
