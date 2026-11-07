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

    public function queueManager(): View
    {
        $data = $this->adminHubService->getDashboardData();
        return view('mobile.doctor-admin.queue-manager', compact('data'));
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
        $clinic = $this->adminHubService->getActiveClinic();
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;
        $apiToken = null;

        if ($authUser && $clinic) {
            $apiToken = session('auth_token') ?? session('mobile_doctor_api_token') ?? session('doctor_admin_api_token');
            if (!$apiToken) {
                try {
                    $plainToken = $authUser->createToken('staff-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:' . $clinic->id,
                    ])->plainTextToken;
                    session(['mobile_doctor_api_token' => $plainToken, 'auth_token' => $plainToken, 'doctor_admin_api_token' => $plainToken]);
                    $apiToken = $plainToken;
                } catch (\Throwable $e) {
                    // ignore if token creation fails
                }
            }
        }

        $data = $this->adminHubService->getStaffData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        if (!empty($apiToken)) {
            $data['api_token'] = $apiToken;
        }

        return view('mobile.doctor-admin.staff', compact('data'));
    }

    public function roles(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;
        $apiToken = null;

        if ($authUser && $clinic) {
            $apiToken = session('auth_token') ?? session('mobile_doctor_api_token') ?? session('doctor_admin_api_token');
            if (!$apiToken) {
                try {
                    $plainToken = $authUser->createToken('staff-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:' . $clinic->id,
                    ])->plainTextToken;
                    session(['mobile_doctor_api_token' => $plainToken, 'auth_token' => $plainToken, 'doctor_admin_api_token' => $plainToken]);
                    $apiToken = $plainToken;
                } catch (\Throwable $e) {
                    // ignore if token creation fails
                }
            }
        }

        $data = $this->adminHubService->getRolesData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        if (!empty($apiToken)) {
            $data['api_token'] = $apiToken;
        }

        return view('mobile.doctor-admin.roles', compact('data'));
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
            'doctor_name'     => 'nullable|string|max:255',
            'doctor_phone'    => 'nullable|string|max:25',
            'doctor_email'    => 'nullable|email|max:255',
            'description'     => 'nullable|string|max:1500',
            'address'         => 'nullable|string|max:500',
            'google_maps_url' => 'nullable|url|max:500',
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

        $clinic = $this->adminHubService->getActiveClinic();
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
        $clinic = $this->adminHubService->getActiveClinic();
        $doctor = $this->adminHubService->getActiveDoctor();
        $apiToken = null;

        if ($doctor && $clinic) {
            $apiToken = session('auth_token') ?? session('mobile_doctor_api_token');
            if (!$apiToken) {
                try {
                    $plainToken = $doctor->createToken('doctor-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:' . $clinic->id,
                    ])->plainTextToken;
                    session(['mobile_doctor_api_token' => $plainToken, 'auth_token' => $plainToken]);
                    $apiToken = $plainToken;
                } catch (\Throwable $e) {
                    // ignore if token creation fails
                }
            }
        }

        $data = $this->adminHubService->getSchedulesData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = $apiToken;

        return view('mobile.doctor-admin.schedules', compact('data'));
    }

    public function servicesPricing(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;
        $apiToken = null;

        if ($authUser && $clinic) {
            $apiToken = session('auth_token') ?? session('mobile_doctor_api_token') ?? session('doctor_admin_api_token');
            if (!$apiToken) {
                try {
                    $plainToken = $authUser->createToken('doctor-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:' . $clinic->id,
                    ])->plainTextToken;
                    session(['mobile_doctor_api_token' => $plainToken, 'auth_token' => $plainToken, 'doctor_admin_api_token' => $plainToken]);
                    $apiToken = $plainToken;
                } catch (\Throwable $e) {
                    // ignore if token creation fails
                }
            }
        }

        $data = $this->adminHubService->getServicesPricingData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = $apiToken;

        return view('mobile.doctor-admin.services-pricing', compact('data'));
    }

    public function storeService(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        if ($clinic) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {}
        }

        $validated = $request->validate([
            'title'              => 'required|string|max:255',
            'price'              => 'required|numeric|min:0',
            'branch_id'          => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Branch::class, 'id')],
            'category_id'        => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Category::class, 'id')],
            'estimated_duration' => 'nullable|string|max:100',
            'description'        => 'nullable|string',
            'instructions'       => 'nullable|string',
            'is_active'          => 'nullable',
        ], [
            'title.required' => 'اسم الخدمة مطلوب.',
            'price.required' => 'سعر الخدمة مطلوب.',
            'price.numeric'  => 'سعر الخدمة يجب أن يكون رقماً صحيحاً أو عشرياً.',
        ]);

        if ($clinic) {
            \App\Models\Service::create([
                'clinic_id'          => $clinic->id,
                'branch_id'          => !empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
                'category_id'        => !empty($validated['category_id']) ? (int) $validated['category_id'] : null,
                'title'              => $validated['title'],
                'price'              => $validated['price'],
                'estimated_duration' => $validated['estimated_duration'] ?? null,
                'description'        => $validated['description'] ?? null,
                'instructions'       => $validated['instructions'] ?? null,
                'is_active'          => $request->has('is_active') ? (bool) $request->input('is_active') : true,
            ]);
        }

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', 'تمت إضافة الخدمة الطبية بنجاح.');
    }

    public function updateService(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        if ($clinic) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {}
        }

        $validated = $request->validate([
            'title'              => 'required|string|max:255',
            'price'              => 'required|numeric|min:0',
            'branch_id'          => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Branch::class, 'id')],
            'category_id'        => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Category::class, 'id')],
            'estimated_duration' => 'nullable|string|max:100',
            'description'        => 'nullable|string',
            'instructions'       => 'nullable|string',
            'is_active'          => 'nullable',
        ], [
            'title.required' => 'اسم الخدمة مطلوب.',
            'price.required' => 'سعر الخدمة مطلوب.',
        ]);

        $query = \App\Models\Service::where('id', $id);
        if ($clinic) {
            $query->where('clinic_id', $clinic->id);
        }
        $service = $query->firstOrFail();
        if ($clinic) {
            $query->where('clinic_id', $clinic->id);
        }
        $service = $query->firstOrFail();

        $service->update([
            'branch_id'          => !empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'category_id'        => !empty($validated['category_id']) ? (int) $validated['category_id'] : null,
            'title'              => $validated['title'],
            'price'              => $validated['price'],
            'estimated_duration' => $validated['estimated_duration'] ?? null,
            'description'        => $validated['description'] ?? null,
            'instructions'       => $validated['instructions'] ?? null,
            'is_active'          => $request->has('is_active') ? (bool) $request->input('is_active') : false,
        ]);

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', 'تم تحديث بيانات الخدمة بنجاح.');
    }

    public function deleteService(int $id): \Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $query = \App\Models\Service::where('id', $id);
        if ($clinic) {
            $query->where('clinic_id', $clinic->id);
        }
        $service = $query->firstOrFail();
        $service->delete();

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', 'تم حذف الخدمة بنجاح.');
    }

    public function toggleServiceStatus(int $id): \Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $query = \App\Models\Service::where('id', $id);
        if ($clinic) {
            $query->where('clinic_id', $clinic->id);
        }
        $service = $query->firstOrFail();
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

    public function serviceCategories(): View
    {
        $data = $this->adminHubService->getServiceCategoriesData();
        return view('mobile.doctor-admin.service-categories', compact('data'));
    }

    public function storeServiceCategory(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ], [
            'name.required' => 'اسم التصنيف مطلوب.',
            'name.string'   => 'اسم التصنيف يجب أن يكون نصاً صالحاً.',
            'name.max'      => 'اسم التصنيف يجب ألا يتجاوز 255 حرفاً.',
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($request->header('X-Clinic-ID') ?? $clinic?->id ?? 1);

        $categoryService = app(\Modules\Appointment\Services\CategoryManagementService::class);
        $result = $categoryService->createCategory($clinicId, $validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data'    => $result['category'],
            ], 201);
        }

        return redirect()->route('mobile.doctor-admin.service-categories')
            ->with('status', $result['message']);
    }

    public function updateServiceCategory(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ], [
            'name.required' => 'اسم التصنيف مطلوب.',
            'name.string'   => 'اسم التصنيف يجب أن يكون نصاً صالحاً.',
            'name.max'      => 'اسم التصنيف يجب ألا يتجاوز 255 حرفاً.',
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($request->header('X-Clinic-ID') ?? $clinic?->id ?? 1);

        $categoryService = app(\Modules\Appointment\Services\CategoryManagementService::class);
        $result = $categoryService->updateCategory($clinicId, $id, $validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (!($result['success'] ?? false)) {
            return redirect()->route('mobile.doctor-admin.service-categories')
                ->withErrors(['name' => $result['message']]);
        }

        return redirect()->route('mobile.doctor-admin.service-categories')
            ->with('status', $result['message']);
    }

    public function deleteServiceCategory(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($request->header('X-Clinic-ID') ?? $clinic?->id ?? 1);

        $categoryService = app(\Modules\Appointment\Services\CategoryManagementService::class);
        $result = $categoryService->deleteCategory($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (!($result['success'] ?? false)) {
            return redirect()->route('mobile.doctor-admin.service-categories')
                ->withErrors(['category' => $result['message']]);
        }

        return redirect()->route('mobile.doctor-admin.service-categories')
            ->with('status', $result['message']);
    }

    public function videoCategories(): View
    {
        $data = $this->adminHubService->getVideoCategoriesData();
        return view('mobile.doctor-admin.video-categories', compact('data'));
    }

    public function videosUpload(): View
    {
        $data = $this->adminHubService->getVideosUploadData();
        return view('mobile.doctor-admin.videos-upload', compact('data'));
    }

    public function stories(): View
    {
        $data = $this->adminHubService->getStoriesScreenData();
        return view('mobile.doctor-admin.stories', compact('data'));
    }

    public function storiesUpload(): View
    {
        return $this->videosUpload();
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

    public function broadcast(\Illuminate\Http\Request $request): View|\Illuminate\Http\JsonResponse
    {
        if ($headerClinicId = $request->header('X-Clinic-ID')) {
            if (app()->has('session')) {
                session(['active_clinic_id' => (int) $headerClinicId]);
            }
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById((int) $headerClinicId);
            } catch (\Throwable $e) {}
        }
        $data = $this->adminHubService->getBroadcastData();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }
        return view('mobile.doctor-admin.broadcast', compact('data'));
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

    public function actionRefill(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $action = $request->input('action', 'approve');
        $notes = $request->input('notes');
        $dose = $request->input('dose');
        $res = $this->adminHubService->actionRefillRequest($id, $action, $notes, $dose);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function recordVaccineDose(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'child_name' => 'required|string',
            'vaccine_name' => 'required|string',
        ]);
        $res = $this->adminHubService->recordVaccineDose($validated['child_name'], $validated['vaccine_name']);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function addVaccineStock(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'count' => 'required|integer|min:1',
        ]);
        $res = $this->adminHubService->addVaccineStock($validated['name'], (int) $validated['count']);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function sendVaccineReminders(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $res = $this->adminHubService->sendVaccineReminders();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function sendBroadcast(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if ($headerClinicId = $request->header('X-Clinic-ID')) {
            if (app()->has('session')) {
                session(['active_clinic_id' => (int) $headerClinicId]);
            }
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById((int) $headerClinicId);
            } catch (\Throwable $e) {}
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'message' => 'nullable|string|max:1000',
            'body' => 'nullable|string|max:1000',
            'target_audience' => 'nullable|string',
        ]);

        $description = $validated['description'] ?? $validated['message'] ?? $validated['body'] ?? '';

        $res = $this->adminHubService->sendBroadcast(
            $validated['title'],
            $description,
            $validated['target_audience'] ?? 'patients'
        );

        $status = !empty($res['success']) ? 200 : 422;
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $status);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function saveBranding(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'clinic_name'     => 'required|string|max:255',
            'tagline'         => 'nullable|string|max:1500',
            'primary_color'   => 'required|string|regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/',
            'secondary_color' => 'nullable|string|regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/',
            'logo'            => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
        ], [
            'clinic_name.required'   => 'اسم العيادة مطلوب.',
            'primary_color.required' => 'اللون الأساسي مطلوب.',
            'primary_color.regex'    => 'صيغة اللون الأساسي غير صحيحة.',
            'secondary_color.regex'  => 'صيغة اللون الثانوي غير صحيحة.',
            'logo.image'             => 'الملف المرفوع كشعار يجب أن يكون صورة صالحة.',
            'logo.max'               => 'حجم الشعار يجب ألا يتجاوز 2 ميجابايت.',
        ]);

        $res = $this->adminHubService->saveBranding($validated, $request->file('logo'));
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function saveFeaturesToggle(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $authUser = auth()->guard('staff')->user();
        if ($authUser && $authUser->staff_type !== 'doctor') {
            $hasPermission = false;
            if ($authUser->role) {
                $hasPermission = $authUser->role->permissions()
                    ->whereIn('key', ['manage_clinic_settings', 'manage_staff'])
                    ->where('is_active', true)
                    ->exists();
            }
            if (!$hasPermission && app()->environment('production')) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'غير مصرح: هذا الإجراء مخصص للطبيب أو طاقم العيادة المصرح لهم فقط.',
                    ], 403);
                }
                abort(403, 'غير مصرح: هذا الإجراء مخصص للطبيب أو طاقم العيادة المصرح لهم فقط.');
            }
        }

        $data = $request->except(['_token']);
        $res = $this->adminHubService->saveFeaturesToggle($data);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function storePatient(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'gender' => 'nullable|string',
            'dob' => 'nullable|string',
            'chronic_condition' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        $res = $this->adminHubService->storePatient($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function replyQA(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'answer' => 'required|string|max:2000',
            'publish' => 'sometimes|boolean',
        ]);
        $res = $this->adminHubService->replyQA($id, $validated['answer'], $validated['publish'] ?? true);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function storeQA(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:500',
            'answer' => 'required|string|max:2000',
            'category' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer',
        ]);
        $res = $this->adminHubService->storeQA($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function togglePublishQA(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $publish = $request->has('publish') ? $request->boolean('publish') : null;
        $res = $this->adminHubService->togglePublishQA($id, $publish);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function updateAnswer(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'answer' => 'required|string|max:2000',
        ]);
        $res = $this->adminHubService->updateAnswer($id, $validated['answer']);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function sendChatMessage(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'message' => 'nullable|string|max:2000',
            'chat_id' => 'required|integer|min:1',
            'type' => 'nullable|string|in:text,attachment,voice',
            'attachment' => 'nullable|file|max:10240',
            'file' => 'nullable|file|max:10240',
            'duration' => 'nullable|integer|min:0',
        ]);

        if (empty($validated['message']) && ! $request->hasFile('file') && ! $request->hasFile('attachment')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'يرجى كتابة نص الرسالة أو إرفاق ملف.'], 422);
            }
            return redirect()->back()->withErrors(['message' => 'يرجى كتابة نص الرسالة أو إرفاق ملف.']);
        }

        if ($request->hasFile('file')) {
            $validated['attachment'] = $request->file('file');
        } elseif ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment');
        }

        $res = $this->adminHubService->sendChatMessage($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $res['success'] ? 200 : ($res['error_code'] ?? 422));
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function chatMessages(int $conversationId): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->adminHubService->getChatConversationMessages($conversationId),
        ]);
    }

    public function downloadChatAttachment(int $conversationId, int $messageId): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $message = \App\Models\ChatMessage::query()
            ->whereKey($messageId)
            ->where('chat_conversation_id', $conversationId)
            ->whereIn('type', ['voice', 'attachment'])
            ->whereNotNull('attachment_path')
            ->whereHas('conversation', fn ($query) => $query->where('clinic_id', $clinic->id))
            ->firstOrFail();
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($message->attachment_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response(
            $message->attachment_path,
            null,
            ['Content-Type' => \Illuminate\Support\Facades\Storage::disk('local')->mimeType($message->attachment_path) ?: 'application/octet-stream']
        );
    }

    public function storeProduct(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $rawPrice = $request->input('price');
        $cleanPrice = is_string($rawPrice) ? str_replace([',', ' ', 'ج.م', 'EGP', 'LE'], '', $rawPrice) : $rawPrice;
        $request->merge(['price' => $cleanPrice]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ], [
            'name.required' => 'اسم المنتج مطلوب.',
            'price.required' => 'سعر المنتج مطلوب.',
            'price.numeric' => 'سعر المنتج يجب أن يكون رقماً صحيحاً أو عشرياً.',
            'price.min' => 'سعر المنتج لا يمكن أن يكون سالباً.',
            'stock.required' => 'كمية المخزون مطلوبة.',
            'stock.integer' => 'كمية المخزون يجب أن تكون عدداً صحيحاً.',
            'stock.min' => 'كمية المخزون لا يمكن أن تكون سالبة.',
        ]);

        $res = $this->adminHubService->storeProduct($validated);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function toggleProductVisibility(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'id' => 'required',
        ]);
        $res = $this->adminHubService->toggleProductVisibility($validated['id']);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function updateProduct(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $rawPrice = $request->input('price');
        $cleanPrice = is_string($rawPrice) ? str_replace([',', ' ', 'ج.م', 'EGP', 'LE'], '', $rawPrice) : $rawPrice;
        $request->merge(['price' => $cleanPrice]);

        $validated = $request->validate([
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ], [
            'price.required' => 'سعر المنتج مطلوب.',
            'price.numeric' => 'سعر المنتج يجب أن يكون رقماً صحيحاً أو عشرياً.',
            'price.min' => 'سعر المنتج لا يمكن أن يكون سالباً.',
            'stock.required' => 'كمية المخزون مطلوبة.',
            'stock.integer' => 'كمية المخزون يجب أن تكون عدداً صحيحاً.',
            'stock.min' => 'كمية المخزون لا يمكن أن تكون سالبة.',
        ]);

        $res = $this->adminHubService->updateProduct($id, $validated);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function updateOrderStatus(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $status = $request->input('status', 'delivered');
        $res = $this->adminHubService->updateOrderStatus($id, $status);
        if ($request->expectsJson() || $request->ajax()) {
            $code = !empty($res['success']) ? 200 : ($res['error_code'] ?? 400);
            return response()->json($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function storeVideo(\App\Http\Requests\Api\ClinicVideo\StoreClinicVideoRequest $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = $clinic?->id ?? (int) ($request->header('X-Clinic-ID') ?? 1);

        $videoService = app(\App\Services\Clinic\ClinicVideoService::class);
        $res = $videoService->storeVideo($clinicId, $request->validated(), $request->file('video'));

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 201 : 400);
            return response()->json($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function deleteVideo(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = $clinic?->id ?? (int) ($request->header('X-Clinic-ID') ?? 1);

        $videoService = app(\App\Services\Clinic\ClinicVideoService::class);
        $res = $videoService->deleteVideo($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 200 : 400);
            return response()->json($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function storeStory(\App\Http\Requests\Api\Story\StoreStoryRequest $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = $clinic?->id ?? (int) ($request->header('X-Clinic-ID') ?? 1);

        $storyService = app(\App\Services\Clinic\StoryService::class);
        $payload = $request->validated();
        if (! isset($payload['duration_seconds']) && isset($payload['duration'])) {
            $payload['duration_seconds'] = $payload['duration'];
        }
        $res = $storyService->storeStory($clinicId, $payload, $request->file('video'));

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 201 : 400);
            if ($request->routeIs('mobile.doctor-admin.stories-upload.store') && $code === 201) {
                $code = 200;
            }
            return response()->json($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function deleteStory(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = $clinic?->id ?? (int) ($request->header('X-Clinic-ID') ?? 1);

        $storyService = app(\App\Services\Clinic\StoryService::class);
        $res = $storyService->deleteStory($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 200 : 400);
            return response()->json($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function storeMedicine(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'category' => 'nullable|string',
            'form' => 'nullable|string',
            'default_dose' => 'nullable|string',
        ]);
        $res = $this->adminHubService->storeMedicine($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }

    public function storeCoupon(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'discount' => 'required|string|max:255',
            'type' => 'nullable|string',
            'expires' => 'nullable|string',
        ]);
        $res = $this->adminHubService->storeCoupon($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }
        return redirect()->back()->with('status', $res['message']);
    }
}
