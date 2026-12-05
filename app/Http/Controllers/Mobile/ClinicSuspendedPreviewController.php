<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\Response;

class ClinicSuspendedPreviewController extends Controller
{
    public function __invoke(): Response
    {
        return response()->view('mobile.clinic-suspended', ['clinic' => Clinic::first()]);
    }
}
