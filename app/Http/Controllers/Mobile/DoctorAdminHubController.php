<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Contracts\View\View;

class DoctorAdminHubController extends Controller
{
    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    public function dashboard(): View
    {
        $data = $this->adminHubService->getDashboardData();
        return view('mobile.doctor-admin.dashboard', compact('data'));
    }

    public function staff(): View
    {
        $data = $this->adminHubService->getStaffData();
        return view('mobile.doctor-admin.staff', compact('data'));
    }

    public function rxBuilder(): View
    {
        $data = $this->adminHubService->getRxBuilderData();
        return view('mobile.doctor-admin.rx-builder', compact('data'));
    }

    public function branding(): View
    {
        $data = $this->adminHubService->getBrandingData();
        return view('mobile.doctor-admin.branding', compact('data'));
    }

    public function featuresToggle(): View
    {
        $data = $this->adminHubService->getFeaturesToggleData();
        return view('mobile.doctor-admin.features-toggle', compact('data'));
    }

    public function schedules(): View
    {
        $data = $this->adminHubService->getSchedulesData();
        return view('mobile.doctor-admin.schedules', compact('data'));
    }

    public function servicesPricing(): View
    {
        $data = $this->adminHubService->getServicesPricingData();
        return view('mobile.doctor-admin.services-pricing', compact('data'));
    }

    public function medicinesBank(): View
    {
        $data = $this->adminHubService->getMedicinesBankData();
        return view('mobile.doctor-admin.medicines-bank', compact('data'));
    }

    public function storiesUpload(): View
    {
        $data = $this->adminHubService->getStoriesUploadData();
        return view('mobile.doctor-admin.stories-upload', compact('data'));
    }

    public function finance(): View
    {
        $data = $this->adminHubService->getFinanceData();
        return view('mobile.doctor-admin.finance', compact('data'));
    }

    public function broadcast(): View
    {
        $data = $this->adminHubService->getBroadcastData();
        return view('mobile.doctor-admin.broadcast', compact('data'));
    }

    public function auditLogs(): View
    {
        $data = $this->adminHubService->getAuditLogsData();
        return view('mobile.doctor-admin.audit-logs', compact('data'));
    }

    public function coupons(): View
    {
        $data = $this->adminHubService->getCouponsData();
        return view('mobile.doctor-admin.coupons', compact('data'));
    }

    public function printableRx(): View
    {
        $data = $this->adminHubService->getPrintableRxData();
        return view('mobile.doctor-admin.printable-rx', compact('data'));
    }

    public function storeProducts(): View
    {
        $data = $this->adminHubService->getStoreProductsAdminData();
        return view('mobile.doctor-admin.store-products', compact('data'));
    }

    public function storeOrders(): View
    {
        $data = $this->adminHubService->getStoreOrdersAdminData();
        return view('mobile.doctor-admin.store-orders', compact('data'));
    }
}
