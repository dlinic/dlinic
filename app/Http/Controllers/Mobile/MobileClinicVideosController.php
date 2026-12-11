<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Mobile\ClinicMediaFeed;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The patient's page of the clinic's videos: watch, like and save them.
 */
class MobileClinicVideosController extends Controller
{
    public function __invoke(Request $request, ClinicMediaFeed $feed): View
    {
        $clinicId = $request->query('clinic_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? auth('patient')->user()?->clinic_id;
        $clinic = is_scalar($clinicId) && ctype_digit((string) $clinicId)
            ? Clinic::whereKey((int) $clinicId)->where('status', 'active')->first()
            : null;

        $data = $feed->forVideosPage($clinic, auth('patient')->user());
        $focusVideoId = ctype_digit((string) $request->query('video', '')) ? (int) $request->query('video') : null;

        return view('mobile.videos', [
            'clinic' => $clinic,
            'videosEnabled' => $data['enabled'],
            'videos' => $data['videos'],
            'categories' => $data['categories'],
            'focusVideoId' => $focusVideoId,
        ]);
    }
}
