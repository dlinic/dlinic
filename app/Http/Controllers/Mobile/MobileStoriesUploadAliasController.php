<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MobileStoriesUploadAliasController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|View
    {
        // Keep the historical redirect for the video-module integration,
        // while the doctor admin alias renders a real 200 screen in the
        // normal session based section-6 navigation.
        if ($request->header('X-Clinic-ID')) {
            return redirect('/mobile/doctor-admin/videos-upload');
        }

        return app(DoctorAdminHubController::class)->stories();
    }
}
