<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class MobileTrackerRedirectController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->route('mobile.profile.blood-pressure');
    }
}
