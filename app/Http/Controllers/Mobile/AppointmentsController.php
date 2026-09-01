<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\AppointmentsService;
use Illuminate\View\View;

class AppointmentsController extends Controller
{
    public function __construct(
        protected AppointmentsService $appointmentsService
    ) {}

    /**
     * Display patient's appointments & consultations archive
     */
    public function index(): View
    {
        $data = $this->appointmentsService->getAppointmentsData();
        return view('mobile.appointments.index', compact('data'));
    }
}
