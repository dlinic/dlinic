<?php

namespace Modules\ClinicVideo\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\Patient\Models\QaQuestion;
use Modules\ClinicVideo\Models\Story;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentModerationController extends Controller
{
    /**
     * Display the medical content moderation queue.
     */
    public function index(Request $request): View
    {
        $tab     = $request->query('tab', 'videos');
        $status  = $request->query('status', 'all');
        $clinicId = $request->query('clinic_id');
        $search  = $request->query('search');

        $stats = [
            'total_videos'  => ClinicVideo::count(),
            'banned_videos' => ClinicVideo::where('moderation_status', 'banned')->count(),
            'total_stories' => Story::count(),
            'banned_stories'=> Story::where('moderation_status', 'banned')->count(),
            'total_qa'      => QaQuestion::count(),
            'banned_qa'     => QaQuestion::where('status', 'rejected')->orWhere('is_published', false)->count(),
        ];

        $clinics = Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        $items = match ($tab) {
            'stories' => $this->getStoriesQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
            'qa'      => $this->getQaQuery($status, $clinicId, $search)->paginate(15)->withQueryString(),
            default   => $this->getVideosQuery($status, $clinicId, $search)->paginate(12)->withQueryString(),
        };

        return view('admin.moderation.index', compact('items', 'tab', 'stats', 'clinics', 'status', 'clinicId', 'search'));
    }

    /**
     * Moderate content status (approve, ban, or delete).
     */
    public function updateStatus(Request $request, string $type, int $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,ban,delete'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $action = $validated['action'];
        $reason = $validated['reason'] ?? null;

        $success = false;
        $message = '';

        if ($type === 'video') {
            $video = ClinicVideo::findOrFail($id);
            if ($action === 'delete') {
                $video->delete();
                $message = 'تم حذف الفيديو الطبي نهائياً.';
            } elseif ($action === 'ban') {
                $video->update([
                    'moderation_status' => 'banned',
                    'moderation_reason' => $reason ?: 'مخالف للمعايير الطبية للمنصة.',
                ]);
                $message = 'تم حظر الفيديو وإخفاؤه عن المرضى بنجاح.';
            } else {
                $video->update([
                    'moderation_status' => 'approved',
                    'moderation_reason' => null,
                ]);
                $message = 'تم اعتماد الفيديو الطبي بنجاح.';
            }
            $success = true;
        } elseif ($type === 'story') {
            $story = Story::findOrFail($id);
            if ($action === 'delete') {
                $story->delete();
                $message = 'تم حذف الستوري بنجاح.';
            } elseif ($action === 'ban') {
                $story->update([
                    'moderation_status' => 'banned',
                    'moderation_reason' => $reason ?: 'مخالف لمعايير المحتوى الطبي.',
                ]);
                $message = 'تم حظر الستوري وإخفاؤه عن التطبيق.';
            } else {
                $story->update([
                    'moderation_status' => 'approved',
                    'moderation_reason' => null,
                ]);
                $message = 'تم اعتماد الستوري بنجاح.';
            }
            $success = true;
        } elseif ($type === 'qa') {
            $qa = QaQuestion::findOrFail($id);
            if ($action === 'delete') {
                $qa->delete();
                $message = 'تم حذف الاستشارة بنجاح.';
            } elseif ($action === 'ban') {
                $qa->update([
                    'is_published'      => false,
                    'status'            => 'rejected',
                    'moderation_reason' => $reason ?: 'إجابة أو محتوى غير لائق طبياً.',
                ]);
                $message = 'تم حظر الاستشارة وإلغاء نشرها.';
            } else {
                $qa->update([
                    'is_published'      => true,
                    'status'            => !empty($qa->answer) ? 'answered' : 'pending',
                    'moderation_reason' => null,
                ]);
                $message = 'تم اعتماد ونشر الاستشارة الطبية بنجاح.';
            }
            $success = true;
        } else {
            abort(404, 'نوع المحتوى غير صالح.');
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
            ]);
        }

        toastr()->success($message);
        return back();
    }

    protected function getVideosQuery(string $status, ?string $clinicId, ?string $search)
    {
        $query = ClinicVideo::with(['clinic', 'branch'])->latest();

        if ($status === 'approved') {
            $query->where('moderation_status', 'approved');
        } elseif ($status === 'banned') {
            $query->where('moderation_status', 'banned');
        }

        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    protected function getStoriesQuery(string $status, ?string $clinicId, ?string $search)
    {
        $query = Story::with(['clinic', 'branch'])->latest();

        if ($status === 'approved') {
            $query->where('moderation_status', 'approved');
        } elseif ($status === 'banned') {
            $query->where('moderation_status', 'banned');
        }

        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }

        return $query;
    }

    protected function getQaQuery(string $status, ?string $clinicId, ?string $search)
    {
        $query = QaQuestion::with(['clinic', 'category', 'patient'])->latest();

        if ($status === 'approved') {
            $query->where('is_published', true);
        } elseif ($status === 'banned') {
            $query->where(function ($q) {
                $q->where('is_published', false)
                  ->orWhere('status', 'rejected');
            });
        }

        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
