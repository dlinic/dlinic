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

    public function settings(): View
    {
        $data = $this->adminHubService->getSettingsData();
        return view('mobile.doctor-admin.settings', compact('data'));
    }

    public function updateSettings(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->except(['_token']);
        $this->adminHubService->updateSettings($data);
        return redirect()->route('mobile.doctor-admin.settings')->with('status', 'تم حفظ وتحديث إعدادات وتحكم العيادة بنجاح!');
    }

    public function videoCalls(): View
    {
        $data = $this->adminHubService->getVideoCallsData();
        return view('mobile.doctor-admin.video-calls', compact('data'));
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

    public function clinicProfile(): View
    {
        $data = $this->adminHubService->getClinicProfileData();
        return view('mobile.doctor-admin.clinic-profile', compact('data'));
    }

    public function updateClinicProfile(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'description'     => 'nullable|string|max:1500',
            'primary_color'   => 'required|string|regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/',
            'secondary_color' => 'nullable|string|regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/',
            'logo'            => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
        ], [
            'name.required'         => 'اسم العيادة مطلوب.',
            'primary_color.required'=> 'اللون الأساسي مطلوب.',
            'primary_color.regex'   => 'صيغة اللون الأساسي غير صحيحة.',
            'logo.image'            => 'الملف المرفوع كشعار يجب أن يكون صورة صالحة.',
            'logo.max'              => 'حجم الشعار يجب ألا يتجاوز 2 ميجابايت.',
        ]);

        $clinic = \App\Models\Clinic::first();
        if ($clinic) {
            $this->adminHubService->updateClinicProfileData($clinic, $validated, $request->file('logo'));
        }

        return redirect()->route('mobile.doctor-admin.clinic-profile')
            ->with('status', 'تم حفظ وتحديث بيانات العيادة بنجاح ومزامنة الهوية مع Master Dashboard.');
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

    public function storeService(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'title'     => 'required|string|max:255',
            'price'     => 'required|numeric|min:0',
            'branch_id' => 'nullable|exists:branches,id',
            'is_active' => 'nullable',
        ], [
            'title.required' => 'اسم الخدمة مطلوب.',
            'price.required' => 'سعر الخدمة مطلوب.',
            'price.numeric'  => 'سعر الخدمة يجب أن يكون رقماً صحيحاً أو عشرياً.',
        ]);

        $clinic = \App\Models\Clinic::first();
        if ($clinic) {
            \App\Models\Service::create([
                'clinic_id' => $clinic->id,
                'branch_id' => !empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
                'title'     => $validated['title'],
                'price'     => $validated['price'],
                'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : true,
            ]);
        }

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', 'تمت إضافة الخدمة الطبية بنجاح.');
    }

    public function updateService(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'title'     => 'required|string|max:255',
            'price'     => 'required|numeric|min:0',
            'branch_id' => 'nullable|exists:branches,id',
            'is_active' => 'nullable',
        ], [
            'title.required' => 'اسم الخدمة مطلوب.',
            'price.required' => 'سعر الخدمة مطلوب.',
        ]);

        $service = \App\Models\Service::findOrFail($id);
        $service->update([
            'branch_id' => !empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'title'     => $validated['title'],
            'price'     => $validated['price'],
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : false,
        ]);

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', 'تم تحديث بيانات الخدمة بنجاح.');
    }

    public function deleteService(int $id): \Illuminate\Http\RedirectResponse
    {
        $service = \App\Models\Service::findOrFail($id);
        $service->delete();

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', 'تم حذف الخدمة بنجاح.');
    }

    public function toggleServiceStatus(int $id): \Illuminate\Http\RedirectResponse
    {
        $service = \App\Models\Service::findOrFail($id);
        $service->is_active = !$service->is_active;
        $service->save();

        $msg = $service->is_active ? 'تم تفعيل الخدمة بنجاح.' : 'تم تعطيل الخدمة بنجاح.';
        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', $msg);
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

    public function payments(): View
    {
        $data = $this->adminHubService->getPaymentsData();
        return view('mobile.doctor-admin.payments', compact('data'));
    }

    public function revenueReport(): View
    {
        $data = $this->adminHubService->getRevenueReportData();
        return view('mobile.doctor-admin.revenue-report', compact('data'));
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

    public function patients(): View
    {
        $data = $this->adminHubService->getPatientsDirectoryData();
        return view('mobile.doctor-admin.patients', compact('data'));
    }

    public function chatInbox(): View
    {
        $data = $this->adminHubService->getChatInboxData();
        return view('mobile.doctor-admin.chat-inbox', compact('data'));
    }

    public function refillApprovals(): View
    {
        $data = $this->adminHubService->getRefillApprovalsData();
        return view('mobile.doctor-admin.refill-approvals', compact('data'));
    }

    public function medicalReports(): View
    {
        $data = $this->adminHubService->getMedicalReportsData();
        return view('mobile.doctor-admin.medical-reports', compact('data'));
    }

    public function qaManagement(): View
    {
        $data = $this->adminHubService->getQAManagementData();
        return view('mobile.doctor-admin.qa-management', compact('data'));
    }

    public function vaccinesTracker(): View
    {
        $data = $this->adminHubService->getVaccinesTrackerData();
        return view('mobile.doctor-admin.vaccines-tracker', compact('data'));
    }
}
