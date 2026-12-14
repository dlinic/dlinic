<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Mobile\ClinicMediaFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The patient's page of the clinic's videos: watch, like and save them.
 * The first page comes with the screen; "عرض المزيد" asks more() for the next ones.
 */
class MobileClinicVideosController extends Controller
{
    use \App\Http\Controllers\Concerns\SerializesMobileApiPayload;

    public function __invoke(Request $request, ClinicMediaFeed $feed): View
    {
        $clinic = $this->clinic($request);
        $focusVideoId = ctype_digit((string) $request->query('video', '')) ? (int) $request->query('video') : null;
        $data = $feed->forVideosPage($clinic, auth('patient')->user(), $focusVideoId);

        return view('mobile.videos', [
            'clinic' => $clinic,
            'videosEnabled' => $data['enabled'],
            'videos' => $data['videos'],
            'categories' => $data['categories'],
            'hasMore' => $data['has_more'] ?? false,
            'focusVideoId' => $focusVideoId,
        ]);
    }

    /** GET /mobile/videos/more?page=2[&category=3]: the next cards, ready to add to the list. */
    public function more(Request $request, ClinicMediaFeed $feed): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 2));
        $category = ctype_digit((string) $request->query('category', '')) ? (int) $request->query('category') : null;
        $data = $feed->moreVideos($this->clinic($request), auth('patient')->user(), $page, $category);

        $html = '';
        foreach ($data['videos'] as $video) {
            $html .= view('mobile.partials.video-card', ['video' => $video, 'focusVideoId' => null])->render();
        }

        return $this->mobileApiResponse([
            'success' => true,
            'html' => $html,
            'count' => count($data['videos']),
            'has_more' => $data['has_more'],
            'next_page' => $data['has_more'] ? $page + 1 : null,
        ]);
    }

    private function clinic(Request $request): ?Clinic
    {
        $clinicId = $request->query('clinic_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? auth('patient')->user()?->clinic_id;

        return is_scalar($clinicId) && ctype_digit((string) $clinicId)
            ? Clinic::whereKey((int) $clinicId)->where('status', 'active')->first()
            : null;
    }
}