<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\HomeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(
        protected HomeService $homeService
    ) {}

    /**
     * Display the dynamic mobile patient home screen.
     */
    public function index(Request $request): View
    {
        $homeData = $this->homeService->getHomeData($request);

        return view('mobile.home', $homeData);
    }
}
