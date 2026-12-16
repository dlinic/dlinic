<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ClinicVideo\StoreClinicVideoRequest;
use App\Http\Requests\Api\Story\StoreStoryRequest;
use App\Models\Patient;
use App\Services\Clinic\ClinicVideoService;
use App\Services\Clinic\StoryService;
use App\Services\Mobile\ClinicContentNotifier;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;

class MediaController extends Controller
{
    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    public function videosUpload(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getVideosUploadData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.media.videos', compact('data'));
    }

    public function storeVideo(StoreClinicVideoRequest $request): JsonResponse|RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403));

        $res = app(ClinicVideoService::class)->storeVideo($clinicId, $request->validated(), $request->file('video'));
        if (! empty($res['success'])) {
            app(ClinicContentNotifier::class)->videoPosted($clinicId, $res);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $res['status_code'] ?? ($res['success'] ? 201 : 400));
        }

        return empty($res['success'])
            ? back()->with('error', $res['message'] ?? __('تعذر رفع الفيديو.'))
            : back()->with('status', $res['message'] ?? __('تم رفع الفيديو بنجاح.'));
    }

    public function deleteVideo(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403));

        $res = app(ClinicVideoService::class)->deleteVideo($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $res['status_code'] ?? ($res['success'] ? 200 : 400));
        }

        return empty($res['success'])
            ? back()->with('error', $res['message'] ?? __('تعذر حذف الفيديو.'))
            : back()->with('status', $res['message'] ?? __('تم حذف الفيديو بنجاح.'));
    }

    public function videoCategories(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getVideoCategoriesData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.media.categories', compact('data'));
    }

    public function stories(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getStoriesScreenData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.media.stories', compact('data'));
    }

    public function storeStory(StoreStoryRequest $request): JsonResponse|RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403));

        $payload = $request->validated();
        if (! isset($payload['duration_seconds']) && isset($payload['duration'])) {
            $payload['duration_seconds'] = $payload['duration'];
        }

        $res = app(StoryService::class)->storeStory($clinicId, $payload, $request->file('video'));
        if (! empty($res['success'])) {
            app(ClinicContentNotifier::class)->storyPosted($clinicId, $res);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $res['status_code'] ?? ($res['success'] ? 201 : 400));
        }

        return empty($res['success'])
            ? back()->with('error', $res['message'] ?? __('تعذر رفع القصة.'))
            : back()->with('status', $res['message'] ?? __('تم نشر القصة بنجاح.'));
    }

    public function deleteStory(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403));

        $res = app(StoryService::class)->deleteStory($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $res['status_code'] ?? ($res['success'] ? 200 : 400));
        }

        return empty($res['success'])
            ? back()->with('error', $res['message'] ?? __('تعذر حذف القصة.'))
            : back()->with('status', $res['message'] ?? __('تم حذف القصة بنجاح.'));
    }

    public function mediaLikers(string $type, int $id): JsonResponse
    {
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $model = $type === 'story' ? Story::class : ClinicVideo::class;
        $item = $model::query()->where('clinic_id', $clinicId)->whereKey($id)->first();
        abort_if(! $item, 404);

        $likes = $item->likes()->latest()->limit(500)->get(['patient_id', 'created_at']);
        $names = Patient::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->whereIn('id', $likes->pluck('patient_id')->filter()->unique())
            ->pluck('name', 'id');

        return response()->json([
            'success' => true,
            'data' => $likes->map(fn ($like) => [
                'name' => (string) ($names[$like->patient_id] ?? __('مريض')),
                'when' => $like->created_at?->diffForHumans(),
            ])->values(),
        ]);
    }
}
