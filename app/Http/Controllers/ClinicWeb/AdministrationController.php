<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Services\Doctor\RoleManagementService;
use App\Services\Doctor\StaffManagementService;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest;
use Modules\Clinic\Models\ClinicPolicy;
use Modules\Clinic\Models\ClinicStaff;

class AdministrationController extends Controller
{
    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    public function staff(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getStaffData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.staff.index', compact('data'));
    }

    public function storeStaff(Request $request): JsonResponse|RedirectResponse
    {
        $authUser = auth('clinic_web')->user() ?? auth('staff')->user();
        abort_unless($authUser instanceof ClinicStaff, 403);

        $validated = $request->validate([
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where('clinic_id', (int) $authUser->clinic_id)->where('is_default', false),
            ],
            'staff_type' => 'required|in:secretary,nurse,assistant_doctor,accountant,other',
            'name' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'title_en' => 'nullable|string|max:255',
            'specialty_en' => 'nullable|string|max:255',
            'bio_en' => 'nullable|string|max:2000',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:100',
            'password' => 'required|string|min:6',
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => ['integer', Rule::exists('branches', 'id')->where('clinic_id', (int) $authUser->clinic_id)],
            'shift_start_time' => 'nullable|date_format:H:i',
            'shift_end_time' => 'nullable|date_format:H:i',
            'shift_days' => 'nullable|array',
            'shift_days.*' => 'string|in:saturday,sunday,monday,tuesday,wednesday,thursday,friday',
        ]);

        $result = app(StaffManagementService::class)->storeStaff($authUser, $validated);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($result, $result['status_code'] ?? 400);
            }

            return back()->with('error', $result['message'] ?? __('فشلت إضافة الموظف.'))->withInput();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('clinic.staff')->with('status', $result['message']);
    }

    public function toggleStaffStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $authUser = auth('clinic_web')->user() ?? auth('staff')->user();
        abort_unless($authUser instanceof ClinicStaff, 403);

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;
        $result = app(StaffManagementService::class)->toggleStaffStatus($authUser, $id, $isActive);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($result, $result['status_code'] ?? 400);
            }

            return back()->with('error', $result['message'] ?? __('فشل تعديل حالة الموظف.'));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('clinic.staff')->with('status', $result['message']);
    }

    public function roles(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getRolesData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.roles.index', compact('data'));
    }

    public function storeRole(Request $request): JsonResponse|RedirectResponse
    {
        $authUser = auth('clinic_web')->user() ?? auth('staff')->user();
        abort_unless($authUser instanceof ClinicStaff, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $permissions = $validated['permissions'] ?? [];
        if ($permissions === [] && ! empty($validated['permission_ids'])) {
            $permissions = Permission::whereIn('id', $validated['permission_ids'])->pluck('key')->all();
        }

        $result = app(RoleManagementService::class)->storeRole($authUser, [
            'name' => $validated['name'],
            'name_en' => $validated['name_en'] ?? null,
            'permissions' => $permissions,
        ]);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($result, $result['status_code'] ?? 400);
            }

            return back()->with('error', $result['message'] ?? __('فشل إنشاء الدور.'))->withInput();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('clinic.roles')->with('status', $result['message']);
    }

    public function updateRole(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $authUser = auth('clinic_web')->user() ?? auth('staff')->user();
        abort_unless($authUser instanceof ClinicStaff, 403);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $permissions = $validated['permissions'] ?? null;
        if ($permissions === null && isset($validated['permission_ids'])) {
            $permissions = Permission::whereIn('id', $validated['permission_ids'])->pluck('key')->all();
        }

        $data = [];
        if (isset($validated['name'])) {
            $data['name'] = $validated['name'];
        }
        if (array_key_exists('name_en', $validated)) {
            $data['name_en'] = $validated['name_en'];
        }
        if ($permissions !== null) {
            $data['permissions'] = $permissions;
        }

        $result = app(RoleManagementService::class)->updateRole($authUser, $id, $data);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($result, $result['status_code'] ?? 400);
            }

            return back()->with('error', $result['message'] ?? __('فشل تحديث الدور.'));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('clinic.roles')->with('status', $result['message']);
    }

    public function settings(): View
    {
        $data = $this->adminHubService->getSettingsData();

        return view('clinic.settings.index', compact('data'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->adminHubService->updateSettings($request->except(['_token']));

        return redirect()->route('clinic.settings')
            ->with('status', __('تم حفظ وتحديث إعدادات العيادة بنجاح!'));
    }

    public function clinicProfile(): View
    {
        $data = $this->adminHubService->getClinicProfileData();

        return view('clinic.settings.profile', compact('data'));
    }

    public function updateClinicProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'doctor_name' => 'nullable|string|max:255',
            'doctor_name_en' => 'nullable|string|max:255',
            'doctor_phone' => 'nullable|string|max:25',
            'doctor_email' => 'nullable|email|max:255',
            'description' => 'nullable|string|max:1500',
            'description_en' => 'nullable|string|max:1500',
            'address' => 'nullable|string|max:500',
            'address_en' => 'nullable|string|max:500',
            'google_maps_url' => 'nullable|url|max:500',
            'primary_color' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
            'doctor_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        if ($clinic) {
            $doctorPhoto = $request->file('doctor_photo') ?? $request->file('avatar');
            $this->adminHubService->updateClinicProfileData($clinic, $validated, $request->file('logo'), $doctorPhoto);
        }

        return redirect()->route('clinic.clinic-profile')
            ->with('status', __('تم حفظ وتحديث بيانات العيادة بنجاح.'));
    }

    public function branding(): View
    {
        $data = $this->adminHubService->getBrandingData();

        return view('clinic.settings.branding', compact('data'));
    }

    public function saveBranding(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'clinic_name' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:1500',
            'tagline_en' => 'nullable|string|max:1500',
            'app_name_en' => 'nullable|string|max:255',
            'store_description_en' => 'nullable|string|max:1500',
            'store_keywords_en' => 'nullable|string|max:500',
            'primary_color' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
        ]);

        $res = $this->adminHubService->saveBranding($validated, $request->file('logo'));
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }

        return redirect()->route('clinic.branding')->with('status', $res['message']);
    }

    public function featuresToggle(): View
    {
        $data = $this->adminHubService->getFeaturesToggleData();

        return view('clinic.settings.features-toggle', compact('data'));
    }

    public function saveFeaturesToggle(Request $request): JsonResponse|RedirectResponse
    {
        $res = $this->adminHubService->saveFeaturesToggle($request->except(['_token']));
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res);
        }

        return redirect()->route('clinic.features-toggle')->with('status', $res['message']);
    }

    public function doctorCertificates(): View
    {
        $data = $this->adminHubService->getDoctorCertificatesManagerData();

        return view('clinic.settings.certificates', compact('data'));
    }

    public function updateDoctorCredentials(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'specialty' => 'nullable|string|max:255',
            'specialty_en' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0|max:80',
            'featured_certificate' => 'nullable|string|max:255',
            'featured_certificate_en' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'bio_en' => 'nullable|string|max:2000',
            'memberships' => 'nullable|string|max:2000',
            'memberships_en' => 'nullable|string|max:2000',
        ]);

        $result = $this->adminHubService->updateDoctorCredentials($validated);

        return $this->credentialsResponse($request, $result);
    }

    public function storeDoctorCertificate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'institution' => 'required|string|max:255',
            'institution_en' => 'nullable|string|max:255',
            'year' => 'required|integer|min:1950|max:'.((int) date('Y') + 5),
        ]);

        return $this->credentialsResponse($request, $this->adminHubService->storeDoctorCertificate($validated));
    }

    public function destroyDoctorCertificate(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->credentialsResponse($request, $this->adminHubService->deleteDoctorCertificate($id));
    }

    public function storeDoctorAward(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'organization' => 'required|string|max:255',
            'organization_en' => 'nullable|string|max:255',
            'year' => 'required|integer|min:1950|max:'.((int) date('Y') + 5),
        ]);

        return $this->credentialsResponse($request, $this->adminHubService->storeDoctorAward($validated));
    }

    public function destroyDoctorAward(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->credentialsResponse($request, $this->adminHubService->deleteDoctorAward($id));
    }

    public function broadcast(Request $request): View|JsonResponse
    {
        $data = $this->adminHubService->getBroadcastData();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('clinic.broadcast.index', compact('data'));
    }

    public function sendBroadcast(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'message' => 'nullable|string|max:1000',
            'body' => 'nullable|string|max:1000',
            'target_audience' => 'nullable|in:all,patients,infants,nurse,secretary',
        ]);

        $description = trim((string) ($validated['description'] ?? $validated['message'] ?? $validated['body'] ?? ''));
        if ($description === '') {
            $message = __('اكتب محتوى الإشعار قبل إرساله.');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->withErrors(['description' => $message])->withInput();
        }

        $res = $this->adminHubService->sendBroadcast($validated['title'], $description, $validated['target_audience'] ?? 'patients');
        $status = ! empty($res['success']) ? 200 : 422;

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $status);
        }

        return empty($res['success'])
            ? back()->with('error', $res['message'])
            : redirect()->route('clinic.broadcast')->with('status', $res['message']);
    }

    public function notifications(): View
    {
        $data = $this->adminHubService->getStaffNotificationsData();
        $notifications = $data['notifications'];
        $unreadCount = $data['unread_count'];

        return view('clinic.notifications.index', compact('notifications', 'unreadCount'));
    }

    public function notificationsUnreadCount(): JsonResponse
    {
        $data = $this->adminHubService->getStaffNotificationsData();
        $items = collect($data['notifications'])->take(6)->map(function ($n) {
            $payload = is_array($n->data ?? null) ? $n->data : [];

            return [
                'id' => $n->id,
                'title' => $payload['title'] ?? __('إشعار العيادة'),
                'message' => $payload['message'] ?? ($payload['body'] ?? ''),
                'icon' => $payload['icon'] ?? 'notifications',
                'color' => $payload['color'] ?? 'primary',
                'is_read' => $n->read_at !== null,
                'time_ago' => $n->created_at?->diffForHumans() ?? '',
            ];
        })->values();

        return response()->json([
            'unread_count' => (int) ($data['unread_count'] ?? 0),
            'recent' => $items,
        ]);
    }

    public function markNotificationRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();
        if (! $staff) {
            return response()->json(['success' => false, 'message' => __('غير مصرح')], 401);
        }

        $notification = $staff->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true]);
            }

            return back()->with('status', __('تم تحديد الإشعار كمقروء.'));
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => __('الإشعار غير موجود.')], 404);
        }

        return back()->with('error', __('الإشعار غير موجود.'));
    }

    public function markAllNotificationsRead(Request $request): JsonResponse|RedirectResponse
    {
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();
        if (! $staff) {
            return response()->json(['success' => false, 'message' => __('غير مصرح')], 401);
        }

        $staff->unreadNotifications->markAsRead();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', __('تم تحديد جميع الإشعارات كمقروءة.'));
    }

    public function deleteNotification(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();
        if (! $staff) {
            return response()->json(['success' => false, 'message' => __('غير مصرح')], 401);
        }

        $notification = $staff->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->delete();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true]);
            }

            return back()->with('status', __('تم حذف الإشعار.'));
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => __('الإشعار غير موجود.')], 404);
        }

        return back()->with('error', __('الإشعار غير موجود.'));
    }

    public function terms(): View
    {
        return $this->renderPolicyView(ClinicPolicy::TYPE_TERMS, 'clinic.terms.update');
    }

    public function updateTerms(UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, ClinicPolicy::TYPE_TERMS, 'clinic.terms');
    }

    public function refundPolicy(): View
    {
        return $this->renderPolicyView(ClinicPolicy::TYPE_REFUND, 'clinic.refund-policy.update');
    }

    public function updateRefundPolicy(UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, ClinicPolicy::TYPE_REFUND, 'clinic.refund-policy');
    }

    public function privacyPolicy(): View
    {
        return $this->renderPolicyView(ClinicPolicy::TYPE_PRIVACY, 'clinic.privacy-policy.update');
    }

    public function updatePrivacyPolicy(UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, ClinicPolicy::TYPE_PRIVACY, 'clinic.privacy-policy');
    }

    public function contactUs(): View
    {
        return $this->renderPolicyView(ClinicPolicy::TYPE_CONTACT, 'clinic.contact-us.update');
    }

    public function updateContactUs(UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, ClinicPolicy::TYPE_CONTACT, 'clinic.contact-us');
    }

    public function aboutUs(): View
    {
        return $this->renderPolicyView(ClinicPolicy::TYPE_ABOUT, 'clinic.about-us.update');
    }

    public function updateAboutUs(UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, ClinicPolicy::TYPE_ABOUT, 'clinic.about-us');
    }

    private function renderPolicyView(string $type, string $updateRoute): View
    {
        $data = $this->adminHubService->getClinicPolicyPageData($type);
        $data['policy_type'] = $type;
        $data['update_route'] = $updateRoute;

        return view('clinic.policies.edit', compact('data'));
    }

    private function handlePolicyUpdate(UpdateClinicPolicyRequest $request, string $type, string $redirectRoute): JsonResponse|RedirectResponse
    {
        $result = $this->adminHubService->updateClinicPolicyPageData($type, $request->validated());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->withErrors(['error' => $result['message'] ?? __('تعذر حفظ التعديلات.')])->withInput();
        }

        return redirect()->route($redirectRoute)->with('status', $result['message'] ?? __('تم حفظ التعديلات بنجاح.'));
    }

    private function credentialsResponse(Request $request, array $result): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشلت العملية.'));
        }

        return redirect()->route('clinic.doctor-certificates')->with('status', $result['message']);
    }
}
