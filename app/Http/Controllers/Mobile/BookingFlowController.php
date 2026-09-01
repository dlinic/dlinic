<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\BookingFlowService;
use Illuminate\Contracts\View\View;

class BookingFlowController extends Controller
{
    public function __construct(
        protected BookingFlowService $bookingFlowService
    ) {}

    public function doctorCertificates(): View
    {
        $data = $this->bookingFlowService->getDoctorCertificatesData();
        return view('mobile.booking.doctor-certificates', compact('data'));
    }

    public function doctorStories(): View
    {
        $data = $this->bookingFlowService->getDoctorStoriesData();
        return view('mobile.booking.doctor-stories', compact('data'));
    }

    public function homeVisit(): View
    {
        $data = $this->bookingFlowService->getHomeVisitData();
        return view('mobile.booking.home-visit', compact('data'));
    }

    public function payment(): View
    {
        $data = $this->bookingFlowService->getBookingPaymentData();
        return view('mobile.booking.payment', compact('data'));
    }

    public function success(): View
    {
        $data = $this->bookingFlowService->getBookingSuccessData();
        return view('mobile.booking.success', compact('data'));
    }

    public function appointmentDetails(): View
    {
        $data = $this->bookingFlowService->getAppointmentDetailsData();
        return view('mobile.booking.appointment-details', compact('data'));
    }

    public function queueTracker(): View
    {
        $data = $this->bookingFlowService->getQueueTrackerData();
        return view('mobile.booking.queue-tracker', compact('data'));
    }

    public function waitlist(): View
    {
        $data = $this->bookingFlowService->getWaitlistData();
        return view('mobile.booking.waitlist', compact('data'));
    }

    public function rescheduleCancel(): View
    {
        $data = $this->bookingFlowService->getRescheduleCancelData();
        return view('mobile.booking.reschedule-cancel', compact('data'));
    }
}
