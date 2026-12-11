<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\ClinicVideo\Http\Requests\StoreClinicVideoRequest;
use Modules\Clinic\Models\ClinicStaff;
use Modules\ClinicVideo\Services\ClinicVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use Modules\ClinicVideo\Http\Resources\ClinicVideoResource;

/**
 * Section 2.9: Clinic Short Videos Controller (فيديوهات العيادة التعريفية القصيرة)
 */
class ClinicVideoController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected ClinicVideoService $videoService
    ) {}

    /**
     * List active videos for the current clinic (optional branch filter).
     * Accessible by both Staff and Patients.
     *
     * GET /api/v1/clinic-videos
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        // Staff can optionally see non-active videos with query ?include_expired=1
        $onlyActive = ! ($user instanceof ClinicStaff && $request->boolean('include_expired'));

        $videos = $this->videoService->listVideos($clinicId, $branchId, $onlyActive);
        $recentUploadsCount = $this->videoService->getRecentUploadsCount($clinicId);

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'count'     => $videos->count(),
            'quota'     => [
                'used_in_7_days' => $recentUploadsCount,
                'max_allowed'    => ClinicVideoService::MAX_VIDEOS_PER_WEEK,
                'can_upload'     => $recentUploadsCount < ClinicVideoService::MAX_VIDEOS_PER_WEEK,
            ],
            'data'      => ClinicVideoResource::collection($videos),
        ]);
    }

    /**
     * Show / Preview a specific video ensuring strict clinic tenant isolation.
     *
     * GET /api/v1/clinic-videos/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $video = $this->videoService->findVideoForClinic($clinicId, $id);

        if (! $video) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('الفيديو المطلوب غير موجود أو غير مصرح لك بالوصول إليه.'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data'    => new ClinicVideoResource($video),
        ]);
    }

    /**
     * Upload a new short video (Doctor or Staff with manage_media permission).
     *
     * POST /api/v1/clinic-videos
     */
    public function store(StoreClinicVideoRequest $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->videoService->storeVideo(
            $clinicId,
            $request->validated(),
            $request->file('video')
        );
        if (! empty($result['success'])) {
            app(\App\Services\Mobile\ClinicContentNotifier::class)->videoPosted($clinicId, $result);
        }

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Delete a video manually (Doctor or Staff with manage_media permission).
     *
     * DELETE /api/v1/clinic-videos/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->videoService->deleteVideo($clinicId, $id);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }
}
