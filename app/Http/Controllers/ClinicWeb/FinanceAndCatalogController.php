<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Service;
use App\Services\Doctor\ClinicAnalyticsService;
use App\Services\Mobile\DoctorAdminHubService;
use App\Support\LocalizationSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Modules\Appointment\Models\ClinicCoupon;
use Modules\Appointment\Services\CategoryManagementService;
use Modules\Appointment\Services\ClinicCouponManagementService;
use Modules\Clinic\Models\ClinicStaff;

class FinanceAndCatalogController extends Controller
{
    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    public function payments(Request $request): View|JsonResponse
    {
        $filters = [
            'branch_id' => $request->query('branch_id') ?? $request->input('branch_id'),
            'status' => $request->query('status') ?? $request->input('status'),
            'search' => $request->query('search') ?? $request->input('search'),
        ];

        $data = $this->adminHubService->getPaymentsData($filters);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('clinic.finance.payments', compact('data'));
    }

    public function refundPayment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 422, __('تعذر تحديد العيادة النشطة.'));

        $authUser = auth('clinic_web')->user() ?? auth('staff')->user();
        abort_unless(
            $authUser instanceof ClinicStaff && $authUser->is_active && (int) $authUser->clinic_id === (int) $clinic->id,
            401
        );

        $canRefund = ($authUser->staff_type === 'doctor')
            || $authUser->hasPermission('manage_billing')
            || $authUser->hasPermission('manage_appointments')
            || $authUser->hasPermission('manage_clinic_settings');

        if (! $canRefund) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => __('غير مصرح: ليس لديك الصلاحية لتنفيذ عمليات استرداد الأموال.')], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $res = $this->adminHubService->refundPayment(
            paymentId: $id,
            reason: $validated['refund_reason'],
            amount: ! empty($validated['refund_amount']) ? (float) $validated['refund_amount'] : null,
            staff: $authUser
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $res['status_code'] ?? 200);
        }

        if (! ($res['success'] ?? false)) {
            return back()->with('error', $res['message'] ?? __('فشلت عملية الاسترداد.'));
        }

        return back()->with('status', $res['message']);
    }

    public function revenueReport(Request $request): View|JsonResponse
    {
        $filters = [
            'branch_id' => $request->query('branch_id') ?? $request->input('branch_id'),
            'period' => $request->query('period') ?? $request->input('period'),
            'start_date' => $request->query('start_date') ?? $request->input('start_date'),
            'end_date' => $request->query('end_date') ?? $request->input('end_date'),
        ];

        $data = $this->adminHubService->getRevenueReportData($filters);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('clinic.finance.revenue', compact('data'));
    }

    public function analytics(Request $request): View|JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 404);

        $filters = [
            'branch_id' => $request->query('branch_id') ?? $request->input('branch_id'),
            'period' => $request->query('period') ?? $request->input('period'),
            'start_date' => $request->query('start_date') ?? $request->input('start_date'),
            'end_date' => $request->query('end_date') ?? $request->input('end_date'),
        ];

        $data = app(ClinicAnalyticsService::class)->getAnalyticsData($clinic, $filters);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('clinic.finance.analytics', compact('data'));
    }

    public function paymentMethods(): View
    {
        $data = $this->adminHubService->getClinicPaymentMethodsData();

        return view('clinic.finance.payment-methods', compact('data'));
    }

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

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result);
        }

        return redirect()->route('clinic.payment-methods')
            ->with(! empty($result['success']) ? 'status' : 'error', $result['message']);
    }

    public function servicesPricing(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getServicesPricingData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.services.index', compact('data'));
    }

    public function storeService(Request $request): RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'branch_id' => ['nullable', Rule::exists(Branch::class, 'id')->where('clinic_id', $clinic->id)],
            'category_id' => ['nullable', Rule::exists(Category::class, 'id')->where('clinic_id', $clinic->id)],
            'estimated_duration' => 'nullable|string|max:100',
            'estimated_duration_en' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'description_en' => 'nullable|string',
            'instructions' => 'nullable|string',
            'instructions_en' => 'nullable|string',
            'is_active' => 'nullable',
        ]);

        Service::create([
            'clinic_id' => $clinic->id,
            'branch_id' => ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            'category_id' => ! empty($validated['category_id']) ? (int) $validated['category_id'] : null,
            'title' => $validated['title'],
            'title_en' => LocalizationSanitizer::nullableString($validated['title_en'] ?? null),
            'price' => $validated['price'],
            'estimated_duration' => $validated['estimated_duration'] ?? null,
            'estimated_duration_en' => LocalizationSanitizer::nullableString($validated['estimated_duration_en'] ?? null),
            'description' => $validated['description'] ?? null,
            'description_en' => LocalizationSanitizer::nullableString($validated['description_en'] ?? null),
            'instructions' => $validated['instructions'] ?? null,
            'instructions_en' => LocalizationSanitizer::nullableString($validated['instructions_en'] ?? null),
            'is_active' => $request->has('is_active') ? (bool) $request->input('is_active') : true,
        ]);

        return redirect()->route('clinic.services-pricing')
            ->with('status', __('تمت إضافة الخدمة الطبية بنجاح.'));
    }

    public function updateService(Request $request, int $id): RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'branch_id' => ['nullable', Rule::exists(Branch::class, 'id')->where('clinic_id', $clinic->id)],
            'category_id' => ['nullable', Rule::exists(Category::class, 'id')->where('clinic_id', $clinic->id)],
            'estimated_duration' => 'nullable|string|max:100',
            'estimated_duration_en' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'description_en' => 'nullable|string',
            'instructions' => 'nullable|string',
            'instructions_en' => 'nullable|string',
            'is_active' => 'nullable',
        ]);

        $service = Service::where('clinic_id', $clinic->id)->where('id', $id)->firstOrFail();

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
                $updateData[$englishField] = LocalizationSanitizer::nullableString($validated[$englishField]);
            }
        }

        $service->update($updateData);

        return redirect()->route('clinic.services-pricing')
            ->with('status', __('تم تحديث بيانات الخدمة بنجاح.'));
    }

    public function deleteService(int $id): RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 403);

        $service = Service::where('clinic_id', $clinic->id)->where('id', $id)->firstOrFail();
        $service->delete();

        return redirect()->route('clinic.services-pricing')
            ->with('status', __('تم حذف الخدمة بنجاح.'));
    }

    public function toggleServiceStatus(int $id): RedirectResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 403);

        $service = Service::where('clinic_id', $clinic->id)->where('id', $id)->firstOrFail();
        $service->is_active = ! $service->is_active;
        $service->save();

        return redirect()->route('clinic.services-pricing')
            ->with('status', $service->is_active ? __('تم تفعيل الخدمة بنجاح.') : __('تم تعطيل الخدمة بنجاح.'));
    }

    public function serviceCategories(): View
    {
        $data = $this->adminHubService->getServiceCategoriesData();

        return view('clinic.services.categories', compact('data'));
    }

    public function storeServiceCategory(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ]);

        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $result = app(CategoryManagementService::class)->createCategory($clinicId, $validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $result['message'], 'data' => $result['category']], 201);
        }

        return redirect()->route('clinic.service-categories')->with('status', $result['message']);
    }

    public function updateServiceCategory(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ]);

        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $result = app(CategoryManagementService::class)->updateCategory($clinicId, $id, $validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return redirect()->route('clinic.service-categories')->withErrors(['name' => $result['message']]);
        }

        return redirect()->route('clinic.service-categories')->with('status', $result['message']);
    }

    public function deleteServiceCategory(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $result = app(CategoryManagementService::class)->deleteCategory($clinicId, $id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, $result['status_code'] ?? 200);
        }

        if (! ($result['success'] ?? false)) {
            return redirect()->route('clinic.service-categories')->withErrors(['category' => $result['message']]);
        }

        return redirect()->route('clinic.service-categories')->with('status', $result['message']);
    }

    public function coupons(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getCouponsData();
        $data['coupon_records'] = $clinic
            ? app(ClinicCouponManagementService::class)->listForClinic($clinic->id)
            : collect();

        return view('clinic.coupons.index', compact('data'));
    }

    public function storeCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $data = $this->validateCoupon($request, $clinicId, false);

        $coupon = app(ClinicCouponManagementService::class)->create($clinicId, $data);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('تم إنشاء الكوبون بنجاح.'), 'data' => $coupon], 201);
        }

        return redirect()->route('clinic.coupons')->with('status', __('تم إنشاء الكوبون بنجاح.'));
    }

    public function updateCoupon(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $service = app(ClinicCouponManagementService::class);
        $coupon = $service->findForClinic($id, $clinicId);
        abort_if(! $coupon, 404);

        $data = $this->validateCoupon($request, $clinicId, true, $id);
        $coupon = $service->update($coupon, $data);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('تم تحديث الكوبون بنجاح.'), 'data' => $coupon]);
        }

        return redirect()->route('clinic.coupons')->with('status', __('تم تحديث الكوبون بنجاح.'));
    }

    public function deleteCoupon(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $service = app(ClinicCouponManagementService::class);
        $coupon = $service->findForClinic($id, $clinicId);
        abort_if(! $coupon, 404);

        $service->delete($coupon);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('تم حذف الكوبون بنجاح.')]);
        }

        return redirect()->route('clinic.coupons')->with('status', __('تم حذف الكوبون بنجاح.'));
    }

    public function toggleCouponStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $clinicId = (int) ($this->adminHubService->getActiveClinic()?->id ?? abort(403));
        $service = app(ClinicCouponManagementService::class);
        $coupon = $service->findForClinic($id, $clinicId);
        abort_if(! $coupon, 404);

        $coupon = $service->toggle($coupon);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('تم تحديث حالة الكوبون بنجاح.'), 'data' => $coupon]);
        }

        return redirect()->route('clinic.coupons')->with('status', __('تم تحديث حالة الكوبون بنجاح.'));
    }

    private function validateCoupon(Request $request, int $clinicId, bool $partial, ?int $ignoreId = null): array
    {
        $input = $request->all();
        if (isset($input['type']) && ! isset($input['discount_type'])) {
            $request->merge(['discount_type' => $input['type']]);
        }
        if (isset($input['value']) && ! isset($input['discount_value'])) {
            $request->merge(['discount_value' => $input['value']]);
        }
        if (isset($input['expires']) && ! isset($input['expires_at'])) {
            $request->merge(['expires_at' => $input['expires']]);
        }

        $couponModel = new ClinicCoupon();
        $conn = $couponModel->getConnectionName();
        $table = $conn ? $conn.'.clinic_coupons' : 'clinic_coupons';
        $codeRules = [$partial ? 'sometimes' : 'required', 'string', 'max:50'];
        if (Schema::connection($conn)->hasTable('clinic_coupons')) {
            $codeRules[] = Rule::unique($table, 'code')->where('clinic_id', $clinicId)->ignore($ignoreId);
        }

        $validated = $request->validate([
            'code' => $codeRules,
            'discount_type' => [$partial ? 'sometimes' : 'required', Rule::in(['fixed', 'percentage', 'percent'])],
            'discount_value' => [$partial ? 'sometimes' : 'required', 'numeric', 'gt:0'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['sometimes', 'boolean'],
            'max_uses' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }
        if (($validated['discount_type'] ?? null) === 'percent') {
            $validated['discount_type'] = 'percentage';
        }

        return $validated;
    }
}
