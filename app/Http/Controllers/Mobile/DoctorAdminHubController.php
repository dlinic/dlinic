<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;

class DoctorAdminHubController extends Controller
{
    use SerializesMobileApiPayload;

    private const CHAT_STICKERS = [
        '😊', '😍', '🥰', '😘', '😂', '🤣', '😇', '🤩', '😋', '😜', '🤪', '🤗',
        '🤔', '🤫', '😴', '😎', '🥳', '🥺', '😢', '😭', '😱', '🤯', '😷', '🤒',
        '🤕', '🤢', '🤧', '🥵', '🥶', '🤐', '🙄', '😌', '🤤', '😵‍💫', '🫡', '🥹',
        '🩺', '💊', '💉', '🩹', '🩸', '🌡️', '🧬', '🔬', '🩻', '🏥', '🚑', '🧑‍⚕️',
        '👨‍⚕️', '👩‍⚕️', '🦷', '🫀', '🫁', '🧠', '👶', '🧑‍🍼', '♿', '🍏', '🥗', '🥛',
        '💧', '🛌', '🧼', '🧴',
        '👍', '👎', '👏', '🙌', '🙏', '🤝', '✌️', '🤞', '👊', '✊', '🫶', '🤙',
        '👋', '✋', '👌', '🤌', '💪', '✍️', '🤳',
        '❤️', '💖', '💗', '💓', '💞', '💘', '💌', '💔', '❤️‍🔥', '❣️', '🌷', '🌸',
        '🌹', '🌺', '🌻', '💐', '✨', '⭐', '💫', '🔥', '💯',
    ];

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

    public function queueCallNext(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $staff = $this->authenticatedQueueStaff($request);
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة.')], 403);
        }

        $queueService = app(\Modules\Appointment\Services\QueueService::class);
        $res = $queueService->callNextPatient($staff);

        return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
    }

    public function queueAlertPatient(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $staff = $this->authenticatedQueueStaff($request);
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة.')], 403);
        }

        $res = app(\Modules\Appointment\Services\QueueService::class)->alertPatient($staff, $id);

        return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
    }

    public function queueCallPatient(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $staff = $this->authenticatedQueueStaff($request);
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة.')], 403);
        }

        $queueService = app(\Modules\Appointment\Services\QueueService::class);
        $res = $queueService->callSpecificPatient($staff, $id);

        return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
    }

    public function queueFinishPatient(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $staff = $this->authenticatedQueueStaff($request);
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة.')], 403);
        }

        $queueService = app(\Modules\Appointment\Services\QueueService::class);
        $res = $queueService->finishConsultation($staff, $id);

        return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
    }

    /**
     * Reception received the booking's cash (before or after the visit). Open to the doctor
     * and to staff with the appointments permission, like the API's mark-paid-cash; the
     * amount always comes from the booking, never from the request.
     */
    public function queueCashReceived(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $staff = $this->authenticatedQueueStaff($request);
        if (! $staff || ($staff->staff_type !== 'doctor' && ! $staff->hasPermission('manage_appointments'))) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('غير مصرح بإدارة طابور العيادة.')], 403);
        }

        $res = app(\Modules\Appointment\Services\AppointmentService::class)->markPaidCash($id, $staff);
        unset($res['data']);

        return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
    }

    public function queueRegisterWalkIn(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $staff = $this->authenticatedQueueStaff($request);
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة.')], 403);
        }

        $validated = $request->validate([
            'patient_name' => 'required|string|max:100',
            'patient_phone' => 'required|string|max:20',
            'branch_id' => 'nullable|integer',
            'clinic_staff_id' => 'nullable|integer',
            'service_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:500',
        ]);

        $queueService = app(\Modules\Appointment\Services\QueueService::class);
        $res = $queueService->registerWalkIn($staff, $validated);

        return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
    }

    private function authenticatedQueueStaff(Request $request): ?ClinicStaff
    {
        $staff = $request->user('staff') ?? auth('staff')->user();

        return $staff instanceof ClinicStaff ? $staff : null;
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

        return redirect()->route('mobile.doctor-admin.settings')->with('status', __('تم حفظ وتحديث إعدادات وتحكم العيادة بنجاح!'));
    }

    public function videoCalls(): View
    {
        $data = $this->adminHubService->getVideoCallsData();

        return view('mobile.doctor-admin.video-calls', compact('data'));
    }

    /**
     * Store recommendation and electronic prescription post-video-call.
     */
    public function storeConsultationPrescription(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|min:3|max:255',
            'recommendations' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
            'medications' => 'nullable|array',
            'medications.*.name' => 'required_with:medications|string|max:255',
            'medications.*.dose' => 'nullable|string|max:255',
            'is_refillable' => 'sometimes|boolean',
            'refills_allowed' => 'nullable|integer|min:0|max:10',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ], [
            'title.required' => __('يرجى إدخال عنوان الروشتة أو التشخيص الطبي.'),
            'title.min' => __('عنوان الروشتة يجب ألا يقل عن 3 أحرف.'),
            'medications.*.name.required_with' => __('يرجى كتابة اسم الدواء.'),
            'file.mimes' => __('يجب أن يكون الملف بصيغة PDF أو صورة (jpg, png, webp).'),
            'file.max' => __('أقصى حجم للملف المرفق هو 10 ميجابايت.'),
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 422, __('تعذر تحديد العيادة النشطة.'));

        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;
        abort_unless($authUser instanceof \Modules\Clinic\Models\ClinicStaff, 401, __('يجب تسجيل الدخول كطبيب أو موظف مصرح.'));

        abort_unless(
            $authUser->staff_type === 'doctor' ||
            $authUser->hasPermission('join_video_calls') ||
            $authUser->hasPermission('manage_patients') ||
            $authUser->hasPermission('manage_appointments') ||
            $authUser->hasPermission('manage_clinic_settings'),
            403,
            __('غير مصرح: ليس لديك الصلاحية الكافية لإصدار الروشتات الطبية.')
        );

        $videoCall = \Modules\VideoCall\Models\VideoCall::where('clinic_id', $clinic->id)->findOrFail($id);

        $prescription = $this->adminHubService->issueConsultationPrescription(
            videoCall: $videoCall,
            data: $validated,
            staff: $authUser,
            clinic: $clinic,
            uploadedFile: $request->file('file')
        );

        $message = __('تم إصدار الروشتة والتوصية الطبية بنجاح وإرسالها لملف المريض.');

        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => $message,
                'data' => [
                    'id' => $prescription->id,
                    'title' => $prescription->title,
                    'patient_name' => $prescription->patient?->name,
                    'prescription_date' => $prescription->prescription_date?->format('Y-m-d'),
                    'file_url' => $prescription->file_url,
                ],
            ]);
        }

        return redirect()->route('mobile.doctor-admin.video-calls')->with('status', $message);
    }

    public function staff(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;

        abort_unless(
            $authUser && (
                $authUser->staff_type === 'doctor' ||
                $authUser->hasPermission('manage_staff') ||
                $authUser->hasPermission('manage_clinic_settings')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية الكافية لإدارة طاقم العيادة.')
        );

        $apiToken = null;

        if ($authUser && $clinic) {
            $apiToken = session('auth_token') ?? session('mobile_doctor_api_token') ?? session('doctor_admin_api_token');
            if (! $apiToken) {
                try {
                    $plainToken = $authUser->createToken('staff-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:'.$clinic->id,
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
        if (! empty($apiToken)) {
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
            if (! $apiToken) {
                try {
                    $plainToken = $authUser->createToken('staff-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:'.$clinic->id,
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
        if (! empty($apiToken)) {
            $data['api_token'] = $apiToken;
        }

        return view('mobile.doctor-admin.roles', compact('data'));
    }

    /**
     * Add a new staff member.
     */
    public function storeStaff(Request $request): JsonResponse|RedirectResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;

        abort_unless(
            $authUser && (
                $authUser->staff_type === 'doctor' ||
                $authUser->hasPermission('manage_staff') ||
                $authUser->hasPermission('manage_clinic_settings')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية الكافية لإضافة موظف جديد.')
        );

        $validated = $request->validate([
            'role_id' => 'required|exists:roles,id',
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
            'branch_ids.*' => 'integer|exists:branches,id',
            'shift_start_time' => 'nullable|date_format:H:i',
            'shift_end_time' => 'nullable|date_format:H:i',
            'shift_days' => 'nullable|array',
            'shift_days.*' => 'string|in:saturday,sunday,monday,tuesday,wednesday,thursday,friday',
        ]);

        $service = app(\App\Services\Doctor\StaffManagementService::class);
        $result = $service->storeStaff($authUser, $validated);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return $this->mobileApiResponse($result, $result['status_code'] ?? 400);
            }
            abort($result['status_code'] ?? 400, $result['message'] ?? __('فشلت إضافة الموظف.'));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('mobile.doctor-admin.staff')->with('success', $result['message']);
    }

    /**
     * Toggle active/suspended status of a staff member.
     */
    public function toggleStaffStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;

        abort_unless(
            $authUser && (
                $authUser->staff_type === 'doctor' ||
                $authUser->hasPermission('manage_staff') ||
                $authUser->hasPermission('manage_clinic_settings')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية لتعديل حالة الموظف.')
        );

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        $service = app(\App\Services\Doctor\StaffManagementService::class);
        $result = $service->toggleStaffStatus($authUser, $id, $isActive);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return $this->mobileApiResponse($result, $result['status_code'] ?? 400);
            }
            abort($result['status_code'] ?? 403, $result['message'] ?? __('فشل تعديل حالة الموظف.'));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('mobile.doctor-admin.staff')->with('success', $result['message']);
    }

    /**
     * Store a new custom role with permissions.
     */
    public function storeRole(Request $request): JsonResponse|RedirectResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;

        abort_unless(
            $authUser && (
                $authUser->staff_type === 'doctor' ||
                $authUser->hasPermission('manage_staff') ||
                $authUser->hasPermission('manage_clinic_settings')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية لإدارة وتخصيص الأدوار.')
        );

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $permissions = $validated['permissions'] ?? [];
        if (empty($permissions) && ! empty($validated['permission_ids'])) {
            $permissions = \App\Models\Permission::whereIn('id', $validated['permission_ids'])->pluck('key')->all();
        }

        $service = app(\App\Services\Doctor\RoleManagementService::class);
        $result = $service->storeRole($authUser, [
            'name' => $validated['name'],
            'name_en' => $validated['name_en'] ?? null,
            'permissions' => $permissions,
        ]);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return $this->mobileApiResponse($result, $result['status_code'] ?? 400);
            }
            abort($result['status_code'] ?? 400, $result['message'] ?? __('فشل إنشاء الدور.'));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('mobile.doctor-admin.roles')->with('success', $result['message']);
    }

    /**
     * Update an existing role and its permissions.
     */
    public function updateRole(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;

        abort_unless(
            $authUser && (
                $authUser->staff_type === 'doctor' ||
                $authUser->hasPermission('manage_staff') ||
                $authUser->hasPermission('manage_clinic_settings')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية لتعديل الأدوار.')
        );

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
            $permissions = \App\Models\Permission::whereIn('id', $validated['permission_ids'])->pluck('key')->all();
        }

        $service = app(\App\Services\Doctor\RoleManagementService::class);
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

        $result = $service->updateRole($authUser, $id, $data);

        if (! ($result['success'] ?? false)) {
            if ($request->wantsJson() || $request->ajax()) {
                return $this->mobileApiResponse($result, $result['status_code'] ?? 400);
            }
            abort($result['status_code'] ?? 400, $result['message'] ?? __('فشل تحديث الدور.'));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        return redirect()->route('mobile.doctor-admin.roles')->with('success', $result['message']);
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
        ], [
            'name.required' => __('اسم العيادة مطلوب.'),
            'primary_color.required' => __('اللون الأساسي مطلوب.'),
            'primary_color.regex' => __('صيغة اللون الأساسي غير صحيحة.'),
            'logo.image' => __('الملف المرفوع كشعار يجب أن يكون صورة صالحة.'),
            'logo.max' => __('حجم الشعار يجب ألا يتجاوز 2 ميجابايت.'),
            'doctor_photo.image' => __('صورة الطبيب يجب أن تكون صورة صالحة.'),
            'doctor_photo.max' => __('حجم صورة الطبيب يجب ألا يتجاوز 2 ميجابايت.'),
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        if ($clinic) {
            $doctorPhoto = $request->file('doctor_photo') ?? $request->file('avatar');
            $this->adminHubService->updateClinicProfileData($clinic, $validated, $request->file('logo'), $doctorPhoto);
        }

        return redirect()->route('mobile.doctor-admin.clinic-profile')
            ->with('status', __('تم حفظ وتحديث بيانات العيادة بنجاح ومزامنة الهوية مع Master Dashboard.'));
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
            if (! $apiToken) {
                try {
                    $plainToken = $doctor->createToken('doctor-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:'.$clinic->id,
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
            if (! $apiToken) {
                try {
                    $plainToken = $authUser->createToken('doctor-mobile-session', [
                        'guard:clinic_staff',
                        'clinic:'.$clinic->id,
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
            } catch (\Throwable $e) {
            }
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'branch_id' => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Branch::class, 'id')],
            'category_id' => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Category::class, 'id')],
            'estimated_duration' => 'nullable|string|max:100',
            'estimated_duration_en' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'description_en' => 'nullable|string',
            'instructions' => 'nullable|string',
            'instructions_en' => 'nullable|string',
            'is_active' => 'nullable',
        ], [
            'title.required' => __('اسم الخدمة مطلوب.'),
            'price.required' => __('سعر الخدمة مطلوب.'),
            'price.numeric' => __('سعر الخدمة يجب أن يكون رقماً صحيحاً أو عشرياً.'),
        ]);

        if ($clinic) {
            \App\Models\Service::create([
                'clinic_id' => $clinic->id,
                'branch_id' => ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
                'category_id' => ! empty($validated['category_id']) ? (int) $validated['category_id'] : null,
                'title' => $validated['title'],
                'title_en' => \App\Support\LocalizationSanitizer::nullableString($validated['title_en'] ?? null),
                'price' => $validated['price'],
                'estimated_duration' => $validated['estimated_duration'] ?? null,
                'estimated_duration_en' => \App\Support\LocalizationSanitizer::nullableString($validated['estimated_duration_en'] ?? null),
                'description' => $validated['description'] ?? null,
                'description_en' => \App\Support\LocalizationSanitizer::nullableString($validated['description_en'] ?? null),
                'instructions' => $validated['instructions'] ?? null,
                'instructions_en' => \App\Support\LocalizationSanitizer::nullableString($validated['instructions_en'] ?? null),
                'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : true,
            ]);
        }

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', __('تمت إضافة الخدمة الطبية بنجاح.'));
    }

    public function updateService(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        if ($clinic) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {
            }
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'branch_id' => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Branch::class, 'id')],
            'category_id' => ['nullable', \Illuminate\Validation\Rule::exists(\App\Models\Category::class, 'id')],
            'estimated_duration' => 'nullable|string|max:100',
            'estimated_duration_en' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'description_en' => 'nullable|string',
            'instructions' => 'nullable|string',
            'instructions_en' => 'nullable|string',
            'is_active' => 'nullable',
        ], [
            'title.required' => __('اسم الخدمة مطلوب.'),
            'price.required' => __('سعر الخدمة مطلوب.'),
        ]);

        $query = \App\Models\Service::where('id', $id);
        if ($clinic) {
            $query->where('clinic_id', $clinic->id);
        }
        $service = $query->firstOrFail();

        $updateData = [
            'branch_id' => ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'category_id' => ! empty($validated['category_id']) ? (int) $validated['category_id'] : null,
            'title' => $validated['title'],
            'price' => $validated['price'],
            'estimated_duration' => $validated['estimated_duration'] ?? null,
            'description' => $validated['description'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : false,
        ];

        foreach (['title_en', 'estimated_duration_en', 'description_en', 'instructions_en'] as $englishField) {
            if (array_key_exists($englishField, $validated)) {
                $updateData[$englishField] = \App\Support\LocalizationSanitizer::nullableString($validated[$englishField]);
            }
        }

        $service->update($updateData);

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', __('تم تحديث بيانات الخدمة بنجاح.'));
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
            ->with('status', __('تم حذف الخدمة بنجاح.'));
    }

    public function toggleServiceStatus(int $id): \Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $query = \App\Models\Service::where('id', $id);
        if ($clinic) {
            $query->where('clinic_id', $clinic->id);
        }
        $service = $query->firstOrFail();
        $service->is_active = ! $service->is_active;
        $service->save();

        $msg = $service->is_active ? __('تم تفعيل الخدمة بنجاح.') : __('تم تعطيل الخدمة بنجاح.');

        return redirect()->route('mobile.doctor-admin.services-pricing')
            ->with('status', $msg);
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
            'name_en' => 'nullable|string|max:255',
        ], [
            'name.required' => __('اسم التصنيف مطلوب.'),
            'name.string' => __('اسم التصنيف يجب أن يكون نصاً صالحاً.'),
            'name.max' => __('اسم التصنيف يجب ألا يتجاوز 255 حرفاً.'),
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403)); // only the staff member's own clinic, never a client-sent header

        $categoryService = app(\Modules\Appointment\Services\CategoryManagementService::class);
        $result = $categoryService->createCategory($clinicId, $validated);

        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => $result['message'],
                'data' => $result['category'],
            ], 201);
        }

        return redirect()->route('mobile.doctor-admin.service-categories')
            ->with('status', $result['message']);
    }

    public function updateServiceCategory(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ], [
            'name.required' => __('اسم التصنيف مطلوب.'),
            'name.string' => __('اسم التصنيف يجب أن يكون نصاً صالحاً.'),
            'name.max' => __('اسم التصنيف يجب ألا يتجاوز 255 حرفاً.'),
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403)); // only the staff member's own clinic, never a client-sent header

        $categoryService = app(\Modules\Appointment\Services\CategoryManagementService::class);
        $result = $categoryService->updateCategory($clinicId, $id, $validated);

        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return redirect()->route('mobile.doctor-admin.service-categories')
                ->withErrors(['name' => $result['message']]);
        }

        return redirect()->route('mobile.doctor-admin.service-categories')
            ->with('status', $result['message']);
    }

    public function deleteServiceCategory(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403)); // only the staff member's own clinic, never a client-sent header

        $categoryService = app(\Modules\Appointment\Services\CategoryManagementService::class);
        $result = $categoryService->deleteCategory($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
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

    public function payments(Request $request): View|JsonResponse
    {
        if ($headerClinicId = $request->header('X-Clinic-ID')) {
            if (app()->has('session')) {
                session(['active_clinic_id' => (int) $headerClinicId]);
            }
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById((int) $headerClinicId);
            } catch (\Throwable $e) {
            }
        }

        $filters = [
            'branch_id' => $request->query('branch_id') ?? $request->input('branch_id'),
            'status' => $request->query('status') ?? $request->input('status'),
            'search' => $request->query('search') ?? $request->input('search'),
        ];

        $data = $this->adminHubService->getPaymentsData($filters);

        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('mobile.doctor-admin.payments', compact('data'));
    }

    /**
     * Executive action to refund an appointment payment via Paymob or gateway in Section 6.
     */
    public function refundPayment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if ($headerClinicId = $request->header('X-Clinic-ID')) {
            if (app()->has('session')) {
                session(['active_clinic_id' => (int) $headerClinicId]);
            }
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById((int) $headerClinicId);
            } catch (\Throwable $e) {
            }
        }

        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 422, __('تعذر تحديد العيادة النشطة.'));

        $authUser = auth('staff')->user();
        abort_unless(
            $authUser instanceof \Modules\Clinic\Models\ClinicStaff
                && $authUser->is_active
                && (int) $authUser->clinic_id === (int) $clinic->id,
            401,
            __('يجب تسجيل الدخول كطبيب أو موظف عيادة مصرح.')
        );

        $canRefund = ($authUser->staff_type === 'doctor')
            || $authUser->hasPermission('manage_billing')
            || $authUser->hasPermission('manage_appointments')
            || $authUser->hasPermission('manage_clinic_settings');

        if (! $canRefund) {
            if ($request->expectsJson() || $request->ajax()) {
                return $this->mobileApiResponse([
                    'success' => false,
                    'message' => __('غير مصرح: ليس لديك الصلاحية لتنفيذ عمليات استرداد الأموال.'),
                ], 403);
            }
            abort(403, __('غير مصرح: ليس لديك الصلاحية لتنفيذ عمليات استرداد الأموال.'));
        }

        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:0.01'],
        ], [
            'refund_reason.required' => __('يرجى كتابة سبب استرداد المبلغ.'),
            'refund_reason.max' => __('سبب الاسترداد يجب ألا يتجاوز 500 حرف.'),
            'refund_amount.numeric' => __('مبلغ الاسترداد يجب أن يكون رقماً صحيحاً أو عشرياً.'),
            'refund_amount.min' => __('أقل مبلغ للاسترداد هو 0.01.'),
        ]);

        $res = $this->adminHubService->refundPayment(
            paymentId: $id,
            reason: $validated['refund_reason'],
            amount: ! empty($validated['refund_amount']) ? (float) $validated['refund_amount'] : null,
            staff: $authUser
        );

        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
        }

        if (! ($res['success'] ?? false)) {
            return redirect()->back()->with('error', $res['message'] ?? __('فشلت عملية الاسترداد.'));
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function revenueReport(Request $request): View|JsonResponse
    {
        if ($headerClinicId = $request->header('X-Clinic-ID')) {
            if (app()->has('session')) {
                session(['active_clinic_id' => (int) $headerClinicId]);
            }
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById((int) $headerClinicId);
            } catch (\Throwable $e) {
            }
        }

        $filters = [
            'branch_id' => $request->query('branch_id') ?? $request->input('branch_id'),
            'period' => $request->query('period') ?? $request->input('period'),
            'start_date' => $request->query('start_date') ?? $request->input('start_date'),
            'end_date' => $request->query('end_date') ?? $request->input('end_date'),
        ];

        $data = $this->adminHubService->getRevenueReportData($filters);

        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('mobile.doctor-admin.revenue-report', compact('data'));
    }

    /**
     * Clinic Analytics & Business Intelligence Dashboard.
     */
    public function analytics(Request $request): View|JsonResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $authUser = auth('staff')->user() ?? $doctor;

        abort_unless(
            $authUser && (
                $authUser->staff_type === 'doctor' ||
                $authUser->hasPermission('view_analytics') ||
                $authUser->hasPermission('manage_reports') ||
                $authUser->hasPermission('manage_clinic_settings')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية لعرض تقارير وتحليلات العيادة.')
        );

        $clinic = $this->adminHubService->getActiveClinic();
        if (! $clinic) {
            abort(404, __('العيادة غير موجودة.'));
        }

        // Anti-IDOR / Tenant Isolation check:
        if ($authUser->clinic_id && (int) $authUser->clinic_id !== (int) $clinic->id) {
            abort(403, __('غير مصرح: لا يمكنك استعراض تحليلات عيادة أخرى.'));
        }

        $filters = [
            'branch_id' => $request->query('branch_id') ?? $request->input('branch_id'),
            'period' => $request->query('period') ?? $request->input('period'),
            'start_date' => $request->query('start_date') ?? $request->input('start_date'),
            'end_date' => $request->query('end_date') ?? $request->input('end_date'),
        ];

        $analyticsService = app(\App\Services\Doctor\ClinicAnalyticsService::class);
        $data = $analyticsService->getAnalyticsData($clinic, $filters);

        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('mobile.doctor-admin.analytics', compact('data'));
    }

    public function broadcast(\Illuminate\Http\Request $request): View|\Illuminate\Http\JsonResponse
    {
        $data = $this->adminHubService->getBroadcastData();
        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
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

    public function chatInbox(): View
    {
        $data = $this->adminHubService->getChatInboxData();

        return view('mobile.doctor-admin.chat-inbox', compact('data'));
    }

    public function qaManagement(): View
    {
        $data = $this->adminHubService->getQAManagementData();

        return view('mobile.doctor-admin.qa-management', compact('data'));
    }

    public function sendBroadcast(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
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
                return $this->mobileApiResponse(['success' => false, 'message' => $message], 422);
            }

            return redirect()->back()->withErrors(['description' => $message])->withInput();
        }

        $res = $this->adminHubService->sendBroadcast(
            $validated['title'],
            $description,
            $validated['target_audience'] ?? 'patients'
        );

        $status = ! empty($res['success']) ? 200 : 422;
        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($res, $status);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function saveBranding(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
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
        ], [
            'clinic_name.required' => __('اسم العيادة مطلوب.'),
            'primary_color.required' => __('اللون الأساسي مطلوب.'),
            'primary_color.regex' => __('صيغة اللون الأساسي غير صحيحة.'),
            'secondary_color.regex' => __('صيغة اللون الثانوي غير صحيحة.'),
            'logo.image' => __('الملف المرفوع كشعار يجب أن يكون صورة صالحة.'),
            'logo.max' => __('حجم الشعار يجب ألا يتجاوز 2 ميجابايت.'),
        ]);

        $res = $this->adminHubService->saveBranding($validated, $request->file('logo'));
        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($res);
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
            if (! $hasPermission && app()->environment('production')) {
                if ($request->expectsJson() || $request->ajax()) {
                    return $this->mobileApiResponse([
                        'success' => false,
                        'message' => __('غير مصرح: هذا الإجراء مخصص للطبيب أو طاقم العيادة المصرح لهم فقط.'),
                    ], 403);
                }
                abort(403, __('غير مصرح: هذا الإجراء مخصص للطبيب أو طاقم العيادة المصرح لهم فقط.'));
            }
        }

        $data = $request->except(['_token']);
        $res = $this->adminHubService->saveFeaturesToggle($data);
        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($res);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function replyQA(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'answer' => 'required|string|max:2000',
            'answer_en' => 'nullable|string|max:2000',
            'doctor_note_en' => 'nullable|string|max:2000',
            'tags_en' => 'nullable',
            'publish' => 'sometimes|boolean',
        ]);
        $res = $this->adminHubService->replyQA(
            $id,
            $validated['answer'],
            $validated['publish'] ?? true,
            \Illuminate\Support\Arr::only($validated, ['answer_en', 'doctor_note_en', 'tags_en'])
        );
        if ($request->expectsJson() || $request->ajax()) {
            $code = ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400);

            return $this->mobileApiResponse($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function storeQA(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'question_en' => 'nullable|string|max:255',
            'answer' => 'required|string|max:2000',
            'answer_en' => 'nullable|string|max:2000',
            'details_en' => 'nullable|string|max:2000',
            'doctor_note_en' => 'nullable|string|max:2000',
            'tags_en' => 'nullable',
            'category' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer',
        ]);
        $res = $this->adminHubService->storeQA($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($res);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function togglePublishQA(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $publish = $request->has('publish') ? $request->boolean('publish') : null;
        $res = $this->adminHubService->togglePublishQA($id, $publish);
        if ($request->expectsJson() || $request->ajax()) {
            $code = ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400);

            return $this->mobileApiResponse($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function rejectQA(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate(['reason' => 'nullable|string|max:500']);

        return $this->qaActionResponse($request, $this->adminHubService->rejectQA($id, $validated['reason'] ?? null));
    }

    public function deleteQA(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->deleteQA($id));
    }

    public function storeQaCategory(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->saveQaCategory($this->validateQaCategory($request)));
    }

    public function updateQaCategory(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->saveQaCategory($this->validateQaCategory($request), $id));
    }

    public function deleteQaCategory(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->deleteQaCategory($id));
    }

    /**
     * @return array{name: string, name_en?: ?string, is_active?: bool}
     */
    private function validateQaCategory(\Illuminate\Http\Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'is_active' => 'sometimes|boolean',
        ]);
    }

    private function qaActionResponse(\Illuminate\Http\Request $request, array $res): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($res, ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400));
        }

        return empty($res['success'])
            ? redirect()->back()->with('error', $res['message'])
            : redirect()->back()->with('status', $res['message']);
    }

    public function updateAnswer(\Illuminate\Http\Request $request, string $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'answer' => 'required|string|max:2000',
            'answer_en' => 'nullable|string|max:2000',
            'doctor_note_en' => 'nullable|string|max:2000',
            'tags_en' => 'nullable',
        ]);
        $res = $this->adminHubService->updateAnswer(
            $id,
            $validated['answer'],
            \Illuminate\Support\Arr::only($validated, ['answer_en', 'doctor_note_en', 'tags_en'])
        );
        if ($request->expectsJson() || $request->ajax()) {
            $code = ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400);

            return $this->mobileApiResponse($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function sendChatMessage(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $hasAttachment = $request->hasFile('file')
            || $request->hasFile('attachment')
            || $request->hasFile('files')
            || ! empty($request->input('attachment_data'))
            || ! empty($request->input('attachments'));

        $validated = $request->validate([
            'message' => 'nullable|string|max:2000',
            'chat_id' => 'required|integer|min:1',
            'type' => 'nullable|string|in:text,attachment,voice,video,sticker',
            'attachment' => 'nullable|file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'file' => 'nullable|file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'files' => 'nullable|array|max:10',
            'files.*' => 'file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'attachment_data' => 'nullable|string|max:34952608',
            'attachment_name' => 'nullable|string|max:255',
            'attachment_size' => 'nullable|integer|min:0|max:26214400',
            'attachments' => 'nullable|array|max:10',
            'attachments.*.data' => 'nullable|string|max:34952608',
            'attachments.*.name' => 'nullable|string|max:255',
            'attachments.*.size' => 'nullable|string|max:50',
            'duration' => 'nullable|integer|min:0',
        ]);

        if (empty($validated['message']) && ! $hasAttachment) {
            if ($request->expectsJson() || $request->ajax()) {
                return $this->mobileApiResponse(['success' => false, 'message' => __('يرجى كتابة نص الرسالة أو إرفاق ملف.')], 422);
            }

            return redirect()->back()->withErrors(['message' => __('يرجى كتابة نص الرسالة أو إرفاق ملف.')]);
        }

        if (($validated['type'] ?? null) === 'sticker'
            && ! in_array($validated['message'] ?? '', self::CHAT_STICKERS, true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return $this->mobileApiResponse(['success' => false, 'message' => __('الملصق المحدد غير متاح.')], 422);
            }

            return redirect()->back()->withErrors(['message' => __('الملصق المحدد غير متاح.')]);
        }

        if ($request->hasFile('files')) {
            $validated['files'] = $request->file('files');
        }

        if ($request->hasFile('file')) {
            $validated['attachment'] = $request->file('file');
        } elseif ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment');
        }

        $res = $this->adminHubService->sendChatMessage($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return $this->mobileApiResponse($res, $res['success'] ? 200 : ($res['error_code'] ?? 422));
        }

        return redirect()->back()->with('status', $res['message']);
    }

    /**
     * Clinic side: archive / restore a chat. Archiving only moves it out of the main inbox;
     * the patient writing again brings it back.
     */
    /** The doctor has the conversation open: the patient's messages are read. */
    public function markChatRead(int $conversationId): \Illuminate\Http\JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        abort_unless($this->canStaffAccessChatAttachmentConversation($staff, $conversation), 403);

        app(\Modules\Chat\Services\ChatService::class)->markAsRead($conversation, $staff);

        return response()->json(['success' => true]);
    }

    public function setChatArchived(\Illuminate\Http\Request $request, int $conversationId): \Illuminate\Http\JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        abort_unless($this->canStaffAccessChatAttachmentConversation($staff, $conversation), 403);

        $archived = $request->boolean('archived', true);
        app(\Modules\Chat\Services\ChatService::class)->setClinicArchived($conversation, $staff, $archived);

        return response()->json(['success' => true, 'archived' => $archived]);
    }

    public function chatMessages(int $conversationId): \Illuminate\Http\JsonResponse
    {
        return $this->mobileApiResponse([
            'success' => true,
            'data' => $this->adminHubService->getChatConversationMessages($conversationId),
        ]);
    }

    public function downloadChatAttachment(\Illuminate\Http\Request $request, int $conversationId, int $messageId): \Symfony\Component\HttpFoundation\Response
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        abort_unless($this->canStaffAccessChatAttachmentConversation($staff, $conversation), 403);

        $message = \App\Models\ChatMessage::query()
            ->whereKey($messageId)
            ->where('chat_conversation_id', $conversation->id)
            ->whereIn('type', ['voice', 'attachment', 'video'])
            ->whereNotNull('attachment_path')
            ->firstOrFail();

        if ($message->attachment_purged_at !== null) {
            return $this->mobileApiResponse([
                'success' => false,
                'purged' => true,
                'message' => __('تم تحميل هذا الملف مسبقاً أو انتهت صلاحيته على الخادم.'),
            ], 410);
        }

        $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
        $compression = app(\App\Services\Storage\MediaCompressionService::class);
        $storageConfig->applyRuntimeConfig();
        $disk = $storageConfig->resolveDiskForPath($message->storage_disk, $message->attachment_path, true);
        abort_unless(\Illuminate\Support\Facades\Storage::disk($disk)->exists($message->attachment_path), 404);
        $fileName = preg_replace('/[\r\n"]/', '', basename((string) ($message->file_name ?? basename($message->attachment_path))));
        $mimeType = \Illuminate\Support\Facades\Storage::disk($disk)->mimeType($message->attachment_path) ?: 'application/octet-stream';
        $safeInline = $compression->isSafeInlineMime($mimeType);
        $servedMime = $safeInline ? $mimeType : 'application/octet-stream';

        if ($request->query('format') === 'json') {
            $content = \Illuminate\Support\Facades\Storage::disk($disk)->get($message->attachment_path);

            return $this->mobileApiResponse([
                'success' => true,
                'filename' => $fileName,
                'mime_type' => $servedMime,
                'data_url' => 'data:'.$servedMime.';base64,'.base64_encode($content),
            ])->header('Cache-Control', 'private, no-store');
        }

        return \Illuminate\Support\Facades\Storage::disk($disk)->response(
            $message->attachment_path,
            $fileName,
            [
                'Content-Type' => $servedMime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            ($safeInline && $request->boolean('inline')) ? 'inline' : 'attachment'
        );
    }

    public function confirmChatAttachmentDownload(\Illuminate\Http\Request $request, int $conversationId, int $messageId): \Illuminate\Http\JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        if (! $this->canStaffAccessChatAttachmentConversation($staff, $conversation)
            || ! $chatService->canAccess($conversation, $staff)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('غير مصرح بالوصول إلى هذه المحادثة.')], 403);
        }

        $result = $chatService->confirmAttachmentDownload($conversation, $messageId, $staff);

        return $this->mobileApiResponse($result, (int) ($result['status_code'] ?? 200));
    }

    public function saveChatAttachmentToMedical(\Illuminate\Http\Request $request, int $conversationId, int $messageId): \Illuminate\Http\JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = \App\Models\ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        if (! $this->canStaffAccessChatAttachmentConversation($staff, $conversation)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('غير مصرح بالوصول إلى هذه المحادثة.')], 403);
        }

        $validated = $request->validate([
            'record_type' => ['nullable', 'string', 'in:lab_report,prescription'],
            'title' => ['nullable', 'string', 'max:150'],
            'lab_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'fallback_file' => ['nullable', 'file', 'max:25600', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        $result = $chatService->saveAttachmentToMedicalRecord(
            $conversation,
            $messageId,
            $staff,
            $validated,
            $request->file('fallback_file')
        );

        return $this->mobileApiResponse($result, (int) ($result['status_code'] ?? 200));
    }

    private function canStaffAccessChatAttachmentConversation(\Modules\Clinic\Models\ClinicStaff $staff, \Modules\Chat\Models\ChatConversation $conversation): bool
    {
        if ((int) $conversation->clinic_id !== (int) $staff->clinic_id) {
            return false;
        }

        if ($staff->staff_type === 'doctor') {
            if ($conversation->clinic_staff_id) {
                return (int) $conversation->clinic_staff_id === (int) $staff->id;
            }

            return $this->adminHubService->canStaffAccessConversation($staff, $conversation);
        }

        return $this->adminHubService->canStaffAccessConversation($staff, $conversation);
    }

    public function storeProduct(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $rawPrice = $request->input('price');
        $cleanPrice = is_string($rawPrice) ? str_replace([',', ' ', 'ج.م', 'EGP', 'LE'], '', $rawPrice) : $rawPrice;
        $request->merge(['price' => $cleanPrice]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:160',
            'category' => 'required|string|max:100',
            'category_en' => 'nullable|string|max:100',
            'description_en' => 'nullable|string|max:2000',
            'features_en' => 'nullable',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ], [
            'name.required' => __('اسم المنتج مطلوب.'),
            'price.required' => __('سعر المنتج مطلوب.'),
            'price.numeric' => __('سعر المنتج يجب أن يكون رقماً صحيحاً أو عشرياً.'),
            'price.min' => __('سعر المنتج لا يمكن أن يكون سالباً.'),
            'stock.required' => __('كمية المخزون مطلوبة.'),
            'stock.integer' => __('كمية المخزون يجب أن تكون عدداً صحيحاً.'),
            'stock.min' => __('كمية المخزون لا يمكن أن تكون سالبة.'),
        ]);

        $res = $this->adminHubService->storeProduct($validated);
        if ($request->expectsJson() || $request->ajax()) {
            $code = ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400);

            return $this->mobileApiResponse($res, $code);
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
            $code = ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400);

            return $this->mobileApiResponse($res, $code);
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
            'name_en' => 'nullable|string|max:160',
            'category_en' => 'nullable|string|max:100',
            'description_en' => 'nullable|string|max:2000',
            'features_en' => 'nullable',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ], [
            'price.required' => __('سعر المنتج مطلوب.'),
            'price.numeric' => __('سعر المنتج يجب أن يكون رقماً صحيحاً أو عشرياً.'),
            'price.min' => __('سعر المنتج لا يمكن أن يكون سالباً.'),
            'stock.required' => __('كمية المخزون مطلوبة.'),
            'stock.integer' => __('كمية المخزون يجب أن تكون عدداً صحيحاً.'),
            'stock.min' => __('كمية المخزون لا يمكن أن تكون سالبة.'),
        ]);

        $res = $this->adminHubService->updateProduct($id, $validated);
        if ($request->expectsJson() || $request->ajax()) {
            $code = ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400);

            return $this->mobileApiResponse($res, $code);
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
            $code = ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400);

            return $this->mobileApiResponse($res, $code);
        }
        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    /**
     * Who liked one of the doctor's stories or videos, newest first (names only).
     *
     * GET /mobile/doctor-admin/media-likers/{type}/{id}, type = story|video.
     */
    public function mediaLikers(string $type, int $id): \Illuminate\Http\JsonResponse
    {
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $model = $type === 'story' ? \Modules\ClinicVideo\Models\Story::class : \Modules\ClinicVideo\Models\ClinicVideo::class;
        $item = $model::query()->where('clinic_id', $clinicId)->whereKey($id)->first();
        abort_if(! $item, 404);

        $likes = $item->likes()->latest()->limit(500)->get(['patient_id', 'created_at']);
        $names = \App\Models\Patient::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->whereIn('id', $likes->pluck('patient_id')->filter()->unique())
            ->pluck('name', 'id');

        return $this->mobileApiResponse([
            'success' => true,
            'data' => $likes->map(fn ($like) => [
                'name' => (string) ($names[$like->patient_id] ?? __('مريض')),
                'when' => $like->created_at?->diffForHumans(),
            ])->values(),
        ]);
    }
    public function storeVideo(\App\Http\Requests\Api\ClinicVideo\StoreClinicVideoRequest $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403)); // only the staff member's own clinic, never a client-sent header

        $videoService = app(\App\Services\Clinic\ClinicVideoService::class);
        $res = $videoService->storeVideo($clinicId, $request->validated(), $request->file('video'));
        if (! empty($res['success'])) {
            app(\App\Services\Mobile\ClinicContentNotifier::class)->videoPosted($clinicId, $res);
        }

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 201 : 400);

            return $this->mobileApiResponse($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function deleteVideo(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403)); // only the staff member's own clinic, never a client-sent header

        $videoService = app(\App\Services\Clinic\ClinicVideoService::class);
        $res = $videoService->deleteVideo($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 200 : 400);

            return $this->mobileApiResponse($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function storeStory(\App\Http\Requests\Api\Story\StoreStoryRequest $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403)); // only the staff member's own clinic, never a client-sent header

        $storyService = app(\App\Services\Clinic\StoryService::class);
        $payload = $request->validated();
        if (! isset($payload['duration_seconds']) && isset($payload['duration'])) {
            $payload['duration_seconds'] = $payload['duration'];
        }
        $res = $storyService->storeStory($clinicId, $payload, $request->file('video'));
        if (! empty($res['success'])) {
            app(\App\Services\Mobile\ClinicContentNotifier::class)->storyPosted($clinicId, $res);
        }

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 201 : 400);
            if ($request->routeIs('mobile.doctor-admin.stories-upload.store') && $code === 201) {
                $code = 200;
            }

            return $this->mobileApiResponse($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    public function deleteStory(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $clinicId = (int) ($clinic?->id ?? abort(403)); // only the staff member's own clinic, never a client-sent header

        $storyService = app(\App\Services\Clinic\StoryService::class);
        $res = $storyService->deleteStory($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            $code = $res['status_code'] ?? ($res['success'] ? 200 : 400);

            return $this->mobileApiResponse($res, $code);
        }

        if (empty($res['success'])) {
            return redirect()->back()->with('error', $res['message']);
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
            return $this->mobileApiResponse($res);
        }

        return redirect()->back()->with('status', $res['message']);
    }

    /**
     * Display pending appointment approvals for doctor and clinic staff.
     */
    public function pendingApprovals(Request $request): View
    {
        $data = $this->adminHubService->getPendingApprovalsData($request);

        return view('mobile.doctor-admin.pending-approvals', compact('data'));
    }

    /**
     * Approve a pending appointment.
     */
    public function approveAppointment(Request $request, int $id): JsonResponse
    {
        $res = $this->adminHubService->approveAppointment($id);
        $statusCode = $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422);

        return $this->mobileApiResponse($res, $statusCode);
    }

    /**
     * Reject a pending appointment with reason.
     */
    public function rejectAppointment(Request $request, int $id): JsonResponse
    {
        $reason = $request->input('reason');
        $res = $this->adminHubService->rejectAppointment($id, $reason);
        $statusCode = $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422);

        return $this->mobileApiResponse($res, $statusCode);
    }

    /**
     * Create an in-clinic walk-in appointment by doctor or receptionist.
     */
    /** Walk-in sheet: search this clinic's registered patients by name or phone. */
    public function walkInPatientSearch(Request $request): JsonResponse
    {
        $patients = $this->adminHubService->searchWalkInPatients((string) $request->query('q', ''));

        return $this->mobileApiResponse(['success' => true, 'data' => ['patients' => $patients]]);
    }

    /**
     * Reception confirms (or not) that a clinic file the family linked by national ID is the person
     * the family added. Until then the family does not see that file's history.
     */
    public function confirmFamilyFile(Request $request, int $patient): JsonResponse
    {
        $validated = $request->validate(['same' => 'required|boolean']);
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? 0);
        $file = \App\Models\Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->whereKey($patient)->firstOrFail();
        abort_unless(\App\Support\Family\FamilyAccess::waitingForClinicConfirmation($file), 404);

        $notes = is_array($file->notes) ? $file->notes : (json_decode((string) $file->notes, true) ?: []);
        unset($notes['family_confirm_pending']);
        if (filter_var($validated['same'], FILTER_VALIDATE_BOOLEAN)) {
            $file->forceFill(['notes' => $notes])->save();

            return response()->json(['success' => true, 'message' => __('تم التأكيد. العائلة تقدر تتابع الملف دلوقتي.')]);
        }

        // Not the same person: the file goes back to the clinic only.
        $file->forceFill(['notes' => $notes, 'global_profile_id' => null])->save();

        return response()->json(['success' => true, 'message' => __('تم فصل الملف عن حساب العائلة.')]);
    }

    public function storeWalkInAppointment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patient_name' => 'required_without:patient_id|nullable|string|max:255',
            'patient_phone' => 'nullable|string|max:30', // optional for a child under 16 (checked in the service)
            'branch_id' => 'nullable|integer',
            'service_id' => 'nullable|integer',
            'clinic_staff_id' => 'nullable|integer',
            'appointment_date' => 'nullable|date_format:Y-m-d',
            'start_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string|max:1000',
            'patient_id' => 'nullable|integer',
            'new_patient' => 'nullable|in:0,1,true,false,family,number_moved',
            'link_account' => 'nullable|boolean',
            'national_id' => 'nullable|string|max:30',
            'patient_age' => 'nullable|integer|min:0|max:120',
        ]);

        $res = $this->adminHubService->storeWalkInAppointment($validated);
        $statusCode = $res['status_code'] ?? (($res['success'] ?? false) ? 201 : 422);

        return $this->mobileApiResponse($res, $statusCode);
    }

    /**
     * Mark an appointment as No-Show.
     */
    public function markAppointmentNoShow(Request $request, int $id): JsonResponse
    {
        $res = $this->adminHubService->markAppointmentNoShow($id);
        $statusCode = $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422);

        return $this->mobileApiResponse($res, $statusCode);
    }

    /**
     * Cancel an appointment for emergency reason with patient notification and refund.
     */
    public function cancelAppointment(Request $request, int $id): JsonResponse
    {
        $reason = $request->input('reason');
        $res = $this->adminHubService->cancelAppointment($id, $reason);
        $statusCode = $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422);

        return $this->mobileApiResponse($res, $statusCode);
    }

    /**
     * Reschedule an appointment to a new date and time.
     */
    public function rescheduleAppointment(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'appointment_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'branch_id' => 'nullable|integer',
        ]);

        $res = $this->adminHubService->rescheduleAppointment($id, $validated);
        $statusCode = $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422);

        return $this->mobileApiResponse($res, $statusCode);
    }

    /**
     * Cancel all appointments for an entire day with preview or execution.
     */
    public function cancelDay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'confirmed' => 'nullable|boolean',
        ]);

        $branchId = (int) $validated['branch_id'];
        $date = (string) $validated['date'];
        $confirmed = (bool) ($validated['confirmed'] ?? false);

        $res = $this->adminHubService->cancelDay($branchId, $date, $confirmed);
        $statusCode = $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422);

        return $this->mobileApiResponse($res, $statusCode);
    }

    /**
     * Display clinic calendar and future appointment schedule.
     */
    public function calendar(Request $request): View
    {
        $data = $this->adminHubService->getCalendarData($request);

        return view('mobile.doctor-admin.calendar', compact('data'));
    }

    /**
     * Asynchronously return events for a selected date in the calendar.
     */
    public function calendarEvents(Request $request): JsonResponse
    {
        $res = $this->adminHubService->getCalendarDayEvents($request);

        return $this->mobileApiResponse($res);
    }

    /**
     * Patient Directory Screen (Section 6)
     * Enables doctor & authorized clinic staff to browse all registered patients
     * without waiting for an appointment booking.
     */
    public function patients(Request $request): View
    {
        $filters = $request->only(['search', 'filter', 'sort_by', 'sort_dir', 'page', 'per_page']);
        $data = $this->adminHubService->getPatientDirectoryData($filters);

        return view('mobile.doctor-admin.patients', compact('data'));
    }

    /** Incoming reports and patient-submitted vital readings for the active clinic. */
    public function incomingLabReports(): View
    {
        $clinicId = $this->adminHubService->getActiveClinic()?->id;
        $staff = auth('staff')->user() ?? $this->adminHubService->getActiveDoctor();
        $doctor = $staff?->staff_type === 'doctor' ? $staff : null;
        $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);
        $reports = collect();
        if ($clinicId && \App\Support\TableCheck::exists('lab_reports')) {
            $query = \Modules\Patient\Models\LabReport::query()
                ->with('patient:id,name,phone')
                ->where('clinic_id', $clinicId);
            if ($doctor) {
                $access->scopeLabReportsForDoctor($query, $doctor, (int) $clinicId);
                $query->whereHas('patient', fn ($patients) => $access->scopePatientsForDoctor($patients, $doctor, (int) $clinicId));
            } elseif (! $staff || ! $staff->hasPermission('view_patients') && ! $staff->hasPermission('manage_patients')) {
                $query->whereRaw('1 = 0');
            }
            $reports = $query->latest()->paginate(20);
        }

        return view('mobile.doctor-admin.lab-reports', compact('reports'));
    }

    /**
     * Submit doctor clinical review on a patient lab report.
     */
    public function reviewLabReport(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $doctor = $this->adminHubService->getActiveDoctor();
        $staff = auth('staff')->user() ?? $doctor;

        abort_unless(
            $staff && (
                $staff->staff_type === 'doctor' ||
                $staff->hasPermission('manage_patients') ||
                $staff->hasPermission('view_patients')
            ),
            403,
            __('غير مصرح: ليس لديك الصلاحية لمراجعة تقارير وتحاليل المرضى.')
        );

        $clinicId = (int) ($clinic?->id ?? $staff->clinic_id);

        $report = \Modules\Patient\Models\LabReport::where('clinic_id', $clinicId)->find($id);
        if (! $report) {
            abort(404, __('التقرير الطبي المطلوب غير موجود في هذه العيادة.'));
        }

        if ($staff->staff_type === 'doctor') {
            $access = app(\Modules\Patient\Services\DoctorPatientAccessService::class);
            if (($report->doctor_id !== null && (int) $report->doctor_id !== (int) $staff->id)
                || ! $access->canAccessPatient($staff, $clinicId, (int) $report->patient_id)) {
                abort(404, __('التقرير الطبي المطلوب غير متاح.'));
            }
        } elseif (! $staff->hasPermission('manage_patients')) {
            abort(403, __('غير مصرح بمراجعة هذا التقرير الطبي.'));
        }

        $validated = $request->validate([
            'doctor_notes' => ['required', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $doctorNotes = trim($validated['doctor_notes']);
        $newStatus = $validated['status'] ?? 'تمت المراجعة والتقييم';

        $updatedNotes = $report->notes
            ? ($report->notes."\n[تقييم الطبيب]: ".$doctorNotes)
            : '[تقييم الطبيب]: '.$doctorNotes;

        $report->update([
            'doctor_id' => $staff->id,
            'status' => $newStatus,
            'notes' => $updatedNotes,
        ]);

        // Dispatch patient notification
        try {
            if (\App\Support\TableCheck::exists('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $clinicId,
                    'patient_id' => $report->patient_id,
                    'type' => 'lab_report_reviewed',
                    'reference_type' => 'lab_report',
                    'reference_id' => $report->id,
                    'title' => 'تمت مراجعة نتائج التحاليل والأشعة 📋',
                    'title_en' => 'Your lab and imaging results were reviewed 📋',
                    'message' => 'قام الطبيب بمراجعة تقرير ('.$report->title.') وأضاف التقييم الطبي: '.$doctorNotes,
                    'message_en' => 'The doctor reviewed the report ('.$report->title.') and added: '.$doctorNotes,
                    'action_url' => route('mobile.profile.lab-reports'),
                    'action_label' => 'عرض التقرير',
                    'action_label_en' => 'View report',
                    'icon' => 'assignment_turned_in',
                    'color' => 'emerald',
                ]);
            }
        } catch (\Throwable $e) {
        }

        $msg = __('تم تسجيل التقييم الطبي وإشعار المريض بنجاح.');

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'id' => $report->id,
                    'status' => $report->status,
                    'notes' => $report->notes,
                ],
            ]);
        }

        return redirect()->route('mobile.doctor-admin.lab-reports')->with('success', $msg);
    }


    /**
     * Return patient details and complete history via AJAX.
     */
    public function patientDetails(Request $request, int $id): JsonResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $staff = auth('staff')->user() ?? $doctor;
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف عيادة.')], 403);
        }

        $patientService = app(\App\Services\Patient\ClinicPatientService::class);
        $result = $patientService->getPatientFile($staff, $id);

        return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Display staff notifications center.
     */
    public function notifications(Request $request): View
    {
        $data = $this->adminHubService->getStaffNotificationsData();
        $notifications = $data['notifications'];
        $unreadCount = $data['unread_count'];

        return view('mobile.notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark a staff notification as read.
     */
    public function markNotificationRead(Request $request, string $id): JsonResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $staff = auth('staff')->user() ?? $doctor;
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('غير مصرح')], 401);
        }

        $notification = $staff->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();

            return $this->mobileApiResponse(['success' => true]);
        }

        return $this->mobileApiResponse(['success' => false, 'message' => __('الإشعار غير موجود.')], 404);
    }

    /**
     * Mark all notifications as read for current staff.
     */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $staff = auth('staff')->user() ?? $doctor;
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('غير مصرح')], 401);
        }

        $staff->unreadNotifications->markAsRead();

        return $this->mobileApiResponse(['success' => true]);
    }

    /**
     * Delete a staff notification.
     */
    public function deleteNotification(Request $request, string $id): JsonResponse
    {
        $doctor = $this->adminHubService->getActiveDoctor();
        $staff = auth('staff')->user() ?? $doctor;
        if (! $staff) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('غير مصرح')], 401);
        }

        $notification = $staff->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->delete();

            return $this->mobileApiResponse(['success' => true]);
        }

        return $this->mobileApiResponse(['success' => false, 'message' => __('الإشعار غير موجود.')], 404);
    }

    /**
     * Display prescriptions list and archive.
     */
    public function prescriptions(Request $request): View
    {
        $data = $this->adminHubService->getPrescriptionsListData($request);

        return view('mobile.doctor-admin.prescriptions.index', compact('data'));
    }

    /**
     * Display create prescription form.
     */
    public function createPrescription(Request $request): View
    {
        $patientId = $request->query('patient_id') ? (int) $request->query('patient_id') : null;
        $data = $this->adminHubService->getCreatePrescriptionData($patientId);

        return view('mobile.doctor-admin.prescriptions.create', compact('data'));
    }

    /**
     * Store newly issued electronic prescription.
     */
    public function storePrescription(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'patient_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'prescription_date' => 'nullable|date',
            'is_refillable' => 'nullable|boolean',
            'refills_allowed' => 'nullable|integer|min:0|max:10',
            'general_notes' => 'nullable|string|max:2000',
            'medications' => 'nullable|array',
            'medications.*.name' => 'nullable|string|max:255',
            'medications.*.dose' => 'nullable|string|max:100',
            'medications.*.frequency' => 'nullable|string|max:100',
            'medications.*.duration' => 'nullable|string|max:100',
            'medications.*.instructions' => 'nullable|string|max:255',
        ]);

        $result = $this->adminHubService->storePrescription($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل إصدار الروشتة الطبية.'))->withInput();
        }

        return redirect()->route('mobile.doctor-admin.prescriptions')->with('success', $result['message']);
    }

    /**
     * Display standalone patient EMR (Electronic Medical Record).
     */
    public function patientEmr(Request $request, int $id): View
    {
        $data = $this->adminHubService->getPatientEmrData($id);
        if (! ($data['success'] ?? false)) {
            abort($data['status_code'] ?? 404, $data['message'] ?? __('الملف الطبي غير متاح.'));
        }

        return view('mobile.doctor-admin.emr', compact('data'));
    }

    /**
     * Return patient EMR summary via JSON for instant Queue Manager modal.
     */
    public function patientEmrQuick(Request $request, int $id): JsonResponse
    {
        $data = $this->adminHubService->getPatientEmrData($id);

        return $this->mobileApiResponse($data, $data['status_code'] ?? 200);
    }

    /**
     * Display medication refill requests manager.
     */
    public function refills(Request $request): View
    {
        // Medication refills are switched off: doctors aren't linked to a pharmacy.
        abort(404);

        $data = $this->adminHubService->getRefillRequestsData($request);

        return view('mobile.doctor-admin.refills', compact('data'));
    }

    /**
     * Approve medication refill request.
     */
    public function approveRefill(Request $request, int $id): JsonResponse|RedirectResponse
    {
        // Medication refills are switched off: doctors aren't linked to a pharmacy.
        abort(404);

        $doctorNote = $request->input('review_note') ?? $request->input('doctor_note');
        $result = $this->adminHubService->approveRefillRequest($id, $doctorNote);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشلت الموافقة على الطلب.'));
        }

        return redirect()->route('mobile.doctor-admin.refills')->with('success', $result['message']);
    }

    /**
     * Reject medication refill request and request consultation.
     */
    public function rejectRefill(Request $request, int $id): JsonResponse|RedirectResponse
    {
        // Medication refills are switched off: doctors aren't linked to a pharmacy.
        abort(404);

        $reason = $request->input('reason') ?? $request->input('review_note');
        $result = $this->adminHubService->rejectRefillRequest($id, $reason);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل رفض الطلب.'));
        }

        return redirect()->route('mobile.doctor-admin.refills')->with('success', $result['message']);
    }

    /**
     * Display clinic payment methods.
     */
    public function paymentMethods(Request $request): View
    {
        $data = $this->adminHubService->getClinicPaymentMethodsData();

        return view('mobile.doctor-admin.payment-methods', compact('data'));
    }

    /**
     * Save clinic payment methods.
     */
    public function savePaymentMethods(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'card_enabled' => 'nullable|boolean',
            'vodafone_cash_enabled' => 'nullable|boolean',
            'instapay_enabled' => 'nullable|boolean',
            'cash_on_arrival_enabled' => 'nullable|boolean',
            'gateway_active' => 'prohibited',
            'gateway_api_key' => 'prohibited',
            'gateway_integration_card' => 'prohibited',
            'gateway_integration_wallet' => 'prohibited',
            'gateway_iframe_id' => 'prohibited',
        ]);

        $result = $this->adminHubService->saveClinicPaymentMethods($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result);
        }

        return redirect()->route('mobile.doctor-admin.payment-methods')->with(! empty($result['success']) ? 'success' : 'error', $result['message']);
    }

    // =========================================================================
    // 7. Doctor Certificates & Credentials Actions (Section 6)
    // =========================================================================

    /**
     * Display doctor certificates, qualifications, and credentials manager.
     */
    public function doctorCertificates(Request $request): View
    {
        $data = $this->adminHubService->getDoctorCertificatesManagerData();

        return view('mobile.doctor-admin.doctor-certificates', compact('data'));
    }

    /**
     * Update doctor core qualifications, title, experience years, and memberships.
     */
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

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل تحديث البيانات المهنية.'));
        }

        return redirect()->route('mobile.doctor-admin.doctor-certificates')->with('success', $result['message']);
    }

    /**
     * Store academic certificate for doctor.
     */
    public function storeDoctorCertificate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'institution' => 'required|string|max:255',
            'institution_en' => 'nullable|string|max:255',
            'year' => 'required|integer|min:1950|max:'.((int) date('Y') + 5),
        ]);

        $result = $this->adminHubService->storeDoctorCertificate($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل إضافة الشهادة.'));
        }

        return redirect()->route('mobile.doctor-admin.doctor-certificates')->with('success', $result['message']);
    }

    /**
     * Delete academic certificate.
     */
    public function destroyDoctorCertificate(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $result = $this->adminHubService->deleteDoctorCertificate($id);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل حذف الشهادة.'));
        }

        return redirect()->route('mobile.doctor-admin.doctor-certificates')->with('success', $result['message']);
    }

    /**
     * Store medical award or honor for doctor.
     */
    public function storeDoctorAward(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'organization' => 'required|string|max:255',
            'organization_en' => 'nullable|string|max:255',
            'year' => 'required|integer|min:1950|max:'.((int) date('Y') + 5),
        ]);

        $result = $this->adminHubService->storeDoctorAward($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل إضافة الجائزة.'));
        }

        return redirect()->route('mobile.doctor-admin.doctor-certificates')->with('success', $result['message']);
    }

    /**
     * Delete medical award.
     */
    public function destroyDoctorAward(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $result = $this->adminHubService->deleteDoctorAward($id);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل حذف الجائزة.'));
        }

        return redirect()->route('mobile.doctor-admin.doctor-certificates')->with('success', $result['message']);
    }

    // =========================================================================
    // 8. Patient Diet & Care Instructions Actions
    // =========================================================================

    /**
     * Display patient diet & care instructions manager.
     */
    public function patientDietInstructions(Request $request, int $id): View
    {
        $data = $this->adminHubService->getPatientDietInstructionsData($id);
        if (! ($data['success'] ?? false)) {
            abort($data['status_code'] ?? 404, $data['message'] ?? __('المريض غير مسجل.'));
        }

        return view('mobile.doctor-admin.diet-instructions', compact('data'));
    }

    /**
     * Store customized diet or care instruction for a patient.
     */
    public function storePatientDietInstruction(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if (! $this->canManagePatientRecords($request)) {
            abort(403, __('ليس لديك صلاحية تعديل الملف الطبي للمريض.'));
        }

        $validated = $request->validate([
            'category' => 'required|string|max:100',
            'category_en' => 'nullable|string|max:100',
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'summary' => 'nullable|string|max:1000',
            'summary_en' => 'nullable|string|max:1000',
            'tips' => 'nullable',
            'tips_en' => 'nullable',
            'color' => 'nullable|string|in:emerald,blue,purple,amber,rose',
            'icon' => 'nullable|string|max:50',
        ]);

        $result = $this->adminHubService->storePatientDietInstruction($id, $validated);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل إضافة التوجيه الطبي.'));
        }

        return redirect()->route('mobile.doctor-admin.patients.diet-instructions', $id)->with('success', $result['message']);
    }

    /**
     * Delete care instruction from patient medical file.
     */
    public function destroyPatientDietInstruction(Request $request, int $id, string $instructionId): JsonResponse|RedirectResponse
    {
        if (! $this->canManagePatientRecords($request)) {
            abort(403, __('ليس لديك صلاحية تعديل الملف الطبي للمريض.'));
        }

        $result = $this->adminHubService->deletePatientDietInstruction($id, $instructionId);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل حذف التوجيه الطبي.'));
        }

        return redirect()->route('mobile.doctor-admin.patients.diet-instructions', $id)->with('success', $result['message']);
    }

    private function canManagePatientRecords(Request $request): bool
    {
        $user = $request->user();
        if (! $user instanceof \Modules\Clinic\Models\ClinicStaff || ! $user->is_active) {
            return false;
        }
        if ($user->staff_type === 'doctor') {
            return true;
        }

        return $user->role?->permissions()
            ->whereIn('key', ['manage_patients', 'manage_prescriptions'])
            ->where('is_active', true)
            ->exists() ?? false;
    }

    // =========================================================================
    // 9. Referral & Loyalty Program Actions
    // =========================================================================

    /**
     * Display referral & loyalty program manager.
     */
    public function referrals(Request $request): View
    {
        $data = $this->adminHubService->getReferralProgramData();

        return view('mobile.doctor-admin.referrals', compact('data'));
    }

    /**
     * Update referral program settings.
     */
    public function updateReferralSettings(Request $request): RedirectResponse
    {
        $result = $this->adminHubService->updateReferralProgramSettings($request->all());

        return redirect()->route('mobile.doctor-admin.referrals')->with('success', $result['message'] ?? __('تم تحديث الإعدادات.'));
    }

    /**
     * Adjust referral points for a specific patient.
     */
    public function adjustReferralPoints(Request $request): RedirectResponse
    {
        $request->validate([
            'patient_id' => 'required|integer',
            'points' => 'required|integer',
            'reason' => 'nullable|string|max:255',
        ]);

        $result = $this->adminHubService->adjustPatientReferralPoints(
            (int) $request->patient_id,
            (int) $request->points,
            (string) ($request->reason ?? '')
        );

        if (! ($result['success'] ?? false)) {
            return back()->with('error', $result['message'] ?? __('فشل تعديل النقاط.'));
        }

        return redirect()->route('mobile.doctor-admin.referrals')->with('success', __('تم تعديل نقاط المريض بنجاح.'));
    }

    // =========================================================================
    // 10. Clinic Policies, Contact Us & About Us (Single Record View & Edit)
    // =========================================================================

    public function terms(): View
    {
        return $this->renderPolicyView(\Modules\Clinic\Models\ClinicPolicy::TYPE_TERMS, 'mobile.doctor-admin.terms');
    }

    public function updateTerms(\Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, \Modules\Clinic\Models\ClinicPolicy::TYPE_TERMS, 'mobile.doctor-admin.terms');
    }

    public function refundPolicy(): View
    {
        return $this->renderPolicyView(\Modules\Clinic\Models\ClinicPolicy::TYPE_REFUND, 'mobile.doctor-admin.refund-policy');
    }

    public function updateRefundPolicy(\Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, \Modules\Clinic\Models\ClinicPolicy::TYPE_REFUND, 'mobile.doctor-admin.refund-policy');
    }

    public function privacyPolicy(): View
    {
        return $this->renderPolicyView(\Modules\Clinic\Models\ClinicPolicy::TYPE_PRIVACY, 'mobile.doctor-admin.privacy-policy');
    }

    public function updatePrivacyPolicy(\Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, \Modules\Clinic\Models\ClinicPolicy::TYPE_PRIVACY, 'mobile.doctor-admin.privacy-policy');
    }

    public function contactUs(): View
    {
        return $this->renderPolicyView(\Modules\Clinic\Models\ClinicPolicy::TYPE_CONTACT, 'mobile.doctor-admin.contact-us');
    }

    public function updateContactUs(\Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, \Modules\Clinic\Models\ClinicPolicy::TYPE_CONTACT, 'mobile.doctor-admin.contact-us');
    }

    public function aboutUs(): View
    {
        return $this->renderPolicyView(\Modules\Clinic\Models\ClinicPolicy::TYPE_ABOUT, 'mobile.doctor-admin.about-us');
    }

    public function updateAboutUs(\Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest $request): JsonResponse|RedirectResponse
    {
        return $this->handlePolicyUpdate($request, \Modules\Clinic\Models\ClinicPolicy::TYPE_ABOUT, 'mobile.doctor-admin.about-us');
    }

    private function renderPolicyView(string $type, string $view): View
    {
        $data = $this->adminHubService->getClinicPolicyPageData($type);

        return view($view, compact('data'));
    }

    private function handlePolicyUpdate(
        \Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest $request,
        string $type,
        string $redirectRoute
    ): JsonResponse|RedirectResponse {
        $result = $this->adminHubService->updateClinicPolicyPageData($type, $request->validated());

        if ($request->expectsJson()) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return back()->withErrors(['error' => $result['message'] ?? __('تعذر حفظ التعديلات.')])->withInput();
        }

        return redirect()->route($redirectRoute)->with('status', $result['message'] ?? __('تم حفظ التعديلات بنجاح.'));
    }
}
