<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\ClinicVideo\Http\Requests\StoreStoryRequest;
use Modules\ClinicVideo\Services\StoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\ClinicVideo\Http\Resources\StoryResource;

/**
 * DoctorStoryController
 * ---------------------
 * تحكم الأطباء وطاقم العيادة المصرح لهم بإدارة الحالات والستوريز اليومية (24 ساعة):
 * 1. استعراض الحالات النشطة للعيادة حالياً.
 * 2. عرض تفاصيل حالة معينة.
 * 3. رفع ونشر حالة/ستوري جديدة للعيادة (أقصى مدة 60 ثانية، صلاحية 24 ساعة).
 * 4. حذف حالة يدوياً.
 */
class DoctorStoryController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected StoryService $storyService
    ) {}

    /**
     * قائمة كافة الستوريز النشطة للعيادة حالياً (خلال آخر 24 ساعة).
     *
     * GET /api/v1/doctor/stories
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $stories = $this->storyService->listActiveStories($clinicId, null, $branchId);

        return $this->moduleApiResponse([
            'success'     => true,
            'clinic_id'   => $clinicId,
            'count'       => $stories->count(),
            'total_views' => (int) $stories->sum('views_count'),
            'total_likes' => (int) $stories->sum('likes_count'),
            'data'        => StoryResource::collection($stories),
        ]);
    }

    /**
     * استعراض تفاصيل ستوري معينة.
     *
     * GET /api/v1/doctor/stories/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $story = $this->storyService->findActiveStory($clinicId, $id);

        if (! $story) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('الستوري المطلوبة غير موجودة أو انتهت صلاحيتها.'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success'   => true,
            'clinic_id' => $clinicId,
            'data'      => new StoryResource($story),
        ]);
    }

    /**
     * نشر ستوري جديدة للعيادة (أقصى مدة 60 ثانية - صلاحية 24 ساعة).
     *
     * POST /api/v1/doctor/stories
     */
    public function store(StoreStoryRequest $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->storyService->storeStory(
            $clinicId,
            $request->validated(),
            $request->file('video')
        );
        if (! empty($result['success'])) {
            app(\App\Services\Mobile\ClinicContentNotifier::class)->storyPosted($clinicId, $result);
        }

        return $this->moduleApiResponse($result, $result['status_code'] ?? 201);
    }

    /**
     * حذف ستوري يدوياً بواسطة الطبيب أو الطاقم.
     *
     * DELETE /api/v1/doctor/stories/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $result = $this->storyService->deleteStory($clinicId, $id);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }
}
