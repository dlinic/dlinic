<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected $dashboardService;

    /**
     * DashboardController constructor.
     *
     * @param DashboardService $dashboardService
     */
    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Render the admin dashboard index page.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        if (! \App\Support\AdminAccess::isRoot($request->user('web'))) {
            $cards = $this->dashboardService->getAuthorizedCards($request->user('web'));

            return view('admin.dashboard.authorized', compact('cards'));
        }

        $forceRefresh = $request->has('refresh');
        
        $stats = $this->dashboardService->getStats($forceRefresh);

        return view('admin.dashboard.index', compact('stats'));
    }
}
