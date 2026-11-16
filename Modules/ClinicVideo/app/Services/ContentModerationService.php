<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Services;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Builder;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\Patient\Models\QaQuestion;

class ContentModerationService
{
    public function listing(string $tab, string $status, ?string $clinicId, ?string $search): array
    {
        $stats = [
            'total_videos' => ClinicVideo::count(),
            'banned_videos' => ClinicVideo::where('moderation_status', 'banned')->count(),
            'total_stories' => Story::count(),
            'banned_stories' => Story::where('moderation_status', 'banned')->count(),
            'total_qa' => QaQuestion::count(),
            'banned_qa' => QaQuestion::where('status', 'rejected')->orWhere('is_published', false)->count(),
        ];
        $clinics = Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $items = match ($tab) {
            'stories' => $this->storiesQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
            'qa' => $this->qaQuery($status, $clinicId, $search)->paginate(15)->withQueryString(),
            default => $this->videosQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
        };

        return compact('items', 'tab', 'stats', 'clinics', 'status', 'clinicId', 'search');
    }

    public function moderate(string $type, int $id, string $action, ?string $reason): string
    {
        return match ($type) {
            'video' => $this->moderateVideo($id, $action, $reason),
            'story' => $this->moderateStory($id, $action, $reason),
            'qa' => $this->moderateQuestion($id, $action, $reason),
            default => abort(404, 'نوع المحتوى غير صالح.'),
        };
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

    private function videosQuery(string $status, ?string $clinicId, ?string $search): Builder
    {
        $query = ClinicVideo::with(['clinic', 'branch'])->latest();
        if (in_array($status, ['approved', 'banned'], true)) $query->where('moderation_status', $status);
        if ($clinicId) $query->where('clinic_id', $clinicId);
        if ($search) $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        return $query;
    }

    private function storiesQuery(string $status, ?string $clinicId, ?string $search): Builder
    {
        $query = Story::with(['clinic', 'branch'])->latest();
        if (in_array($status, ['approved', 'banned'], true)) $query->where('moderation_status', $status);
        if ($clinicId) $query->where('clinic_id', $clinicId);
        if ($search) $query->where('title', 'like', "%{$search}%");
        return $query;
    }

    private function qaQuery(string $status, ?string $clinicId, ?string $search): Builder
    {
        $query = QaQuestion::with(['clinic', 'category', 'patient'])->latest();
        if ($status === 'approved') $query->where('is_published', true);
        elseif ($status === 'banned') $query->where(fn ($q) => $q->where('is_published', false)->orWhere('status', 'rejected'));
        if ($clinicId) $query->where('clinic_id', $clinicId);
        if ($search) $query->where(fn ($q) => $q->where('question', 'like', "%{$search}%")->orWhere('answer', 'like', "%{$search}%"));
        return $query;
    }
}
