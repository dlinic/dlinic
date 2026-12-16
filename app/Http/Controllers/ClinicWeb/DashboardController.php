<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    public function index(): View
    {
        $data = $this->adminHubService->getDashboardData();

        return view('clinic.dashboard', compact('data'));
    }
}
