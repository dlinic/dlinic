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
     * Render the admin dashboard index page or return snapshot polling status.
     *
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        if (! \App\Support\AdminAccess::isRoot($request->user('web'))) {
            if ($request->boolean('poll') && ($request->ajax() || $request->wantsJson())) {
                return response()->json([
                    'status' => 'complete',
                    'is_available' => true,
                    'updated_at' => null,
                ]);
            }

            $cards = $this->dashboardService->getAuthorizedCards($request->user('web'));

            return view('admin.dashboard.authorized', compact('cards'));
        }

        if ($request->boolean('poll') && ($request->ajax() || $request->wantsJson())) {
            $stats = $this->dashboardService->getStats(false);
            $meta = $stats['snapshot_meta'] ?? [];

            return response()->json([
                'status' => (string) ($meta['status'] ?? 'complete'),
                'is_available' => (bool) ($meta['is_available'] ?? true),
                'updated_at' => $meta['updated_at'] ?? null,
            ]);
        }

        $forceRefresh = $request->has('refresh');
        
        $stats = $this->dashboardService->getStats($forceRefresh);

        return view('admin.dashboard.index', compact('stats'));
    }
}
