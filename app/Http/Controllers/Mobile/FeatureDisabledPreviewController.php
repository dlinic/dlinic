<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\Response;

class FeatureDisabledPreviewController extends Controller
{
    public function __invoke(): Response
    {
        return response()->view('mobile.feature-disabled', [
            'clinic' => Clinic::first(),
            'featureKey' => 'video-consultations',
            'featureName' => __('مكالمات الفيديو والاستشارات الطبية (Telehealth)'),
        ]);
    }
}
