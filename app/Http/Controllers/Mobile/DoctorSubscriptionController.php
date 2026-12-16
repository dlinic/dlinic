<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Services\DoctorSubscriptionService;

class DoctorSubscriptionController extends Controller
{
    public function __construct(
        protected DoctorSubscriptionService $subscriptionService,
        protected DoctorAdminHubService $adminHubService
    ) {}

    /**
     * Main Doctor Hub Subscription screen: shows current package, 2 primary action buttons
     * (Renew / View Other Packages & Features), and recent invoices.
     */
    public function index(Request $request): View
    {
        [$clinic] = $this->resolveClinicAndActor($request);
        $data = $this->subscriptionService->getOverviewData($clinic);

        return view('mobile.doctor-admin.subscription.index', compact('data'));
    }

    /**
     * Renewal checkout screen with duration selector, live dates, and Paymob payment method.
     */
    public function renewForm(Request $request): View
    {
        [$clinic] = $this->resolveClinicAndActor($request);
        $data = $this->subscriptionService->getRenewalFormData($clinic);

        return view('mobile.doctor-admin.subscription.renew', compact('data'));
    }

    /**
     * Validate renewal request, create pending invoice, and redirect to Platform Paymob.
     */
    public function initiateRenewalPay(Request $request): RedirectResponse
    {
        [$clinic, $actor] = $this->resolveClinicAndActor($request);

        $validated = $request->validate([
            'months_count' => ['required', 'integer', 'min:1', 'max:120'],
            'starts_at' => ['nullable', 'date'],
            'payment_method' => ['required', 'in:card,wallet'],
        ], [
            'months_count.required' => __('يرجى تحديد عدد شهور التجديد.'),
            'months_count.integer' => __('عدد الشهور يجب أن يكون رقماً صحيحاً.'),
            'months_count.min' => __('أقل مدة للتجديد هي شهر واحد.'),
            'months_count.max' => __('أقصى مدة للتجديد في الفاتورة الواحدة هي 120 شهراً.'),
            'starts_at.date' => __('تاريخ بداية التجديد غير صالح.'),
            'payment_method.required' => __('يرجى اختيار وسيلة الدفع.'),
            'payment_method.in' => __('وسيلة الدفع المختارة غير مدعومة.'),
        ]);

        try {
            $result = $this->subscriptionService->initiateRenewalCheckout($clinic, $validated, $actor);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        if (! ($result['success'] ?? false) || empty($result['redirect_url'])) {
            return back()->with('error', $result['message'] ?? __('تعذر بدء الدفع عبر Paymob.'))->withInput();
        }

        return redirect()->away($result['redirect_url']);
    }

    /**
     * Screen displaying available packages (section 1) and add-on features (section 2) separately.
     */
    public function plans(Request $request): View
    {
        [$clinic] = $this->resolveClinicAndActor($request);
        $data = $this->subscriptionService->getPlansAndFeaturesData($clinic);

        return view('mobile.doctor-admin.subscription.plans', compact('data'));
    }

    /**
     * Checkout either a package switch/upgrade or an individual add-on feature via Platform Paymob.
     */
    public function initiatePlanOrFeaturePay(Request $request): RedirectResponse
    {
        [$clinic, $actor] = $this->resolveClinicAndActor($request);

        $baseValidated = $request->validate([
            'checkout_type' => ['required', 'in:package,feature'],
            'payment_method' => ['required', 'in:card,wallet'],
        ], [
            'checkout_type.required' => __('يرجى تحديد نوع الاشتراك المطلوب.'),
            'payment_method.required' => __('يرجى اختيار وسيلة الدفع عبر Paymob.'),
            'payment_method.in' => __('وسيلة الدفع المختارة غير صالحة.'),
        ]);

        try {
            if ($baseValidated['checkout_type'] === 'package') {
                $isTrialClinic = $clinic->isTrial();
                $packageRules = [
                    'package_id' => ['required', 'integer', 'min:1'],
                    'months_count' => ['required', 'integer', 'min:1', 'max:120'],
                    'addon_feature_ids' => ['nullable', 'array'],
                    'addon_feature_ids.*' => ['integer', 'min:1'],
                    'activation_mode' => [$isTrialClinic ? 'nullable' : 'required', 'in:after_current,immediate'],
                ];

                if (! $isTrialClinic) {
                    $packageRules['acknowledge_no_refund'] = ['required_if:activation_mode,immediate', 'accepted'];
                }

                $packageValidated = $request->validate($packageRules, [
                    'package_id.required' => __('يرجى اختيار الباقة المطلوبة.'),
                    'months_count.required' => __('يرجى تحديد مدة الاشتراك بالشهور.'),
                    'months_count.min' => __('أقل مدة للاشتراك هي شهر واحد.'),
                    'months_count.max' => __('أقصى مدة للاشتراك هي 120 شهراً.'),
                    'activation_mode.required' => __('يرجى اختيار توقيت تفعيل الباقة الجديدة.'),
                    'acknowledge_no_refund.required_if' => __('يجب تأكيد إقرار عدم مسؤولية المنصة عن فرق السعر عند التفعيل الفوري.'),
                    'acknowledge_no_refund.accepted' => __('يجب تأكيد إقرار عدم مسؤولية المنصة عن فرق السعر عند التفعيل الفوري.'),
                ]);

                if ($isTrialClinic) {
                    $packageValidated['activation_mode'] = 'immediate';
                }

                $result = $this->subscriptionService->initiatePackageSwitchCheckout(
                    $clinic,
                    array_merge($baseValidated, $packageValidated),
                    $actor
                );
            } else {
                $featureValidated = $request->validate([
                    'feature_id' => ['required', 'integer', 'min:1'],
                    'months_count' => ['nullable', 'integer', 'min:1', 'max:120'],
                ], [
                    'feature_id.required' => __('يرجى اختيار الميزة الإضافية المطلوبة.'),
                    'months_count.min' => __('أقل مدة لتفعيل الميزة الشهرية هي شهر واحد.'),
                    'months_count.max' => __('أقصى مدة هي 120 شهراً.'),
                ]);

                $result = $this->subscriptionService->initiateFeatureCheckout(
                    $clinic,
                    array_merge($baseValidated, $featureValidated),
                    $actor
                );
            }
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        if (! ($result['success'] ?? false) || empty($result['redirect_url'])) {
            return back()->with('error', $result['message'] ?? __('تعذر تجهيز رابط الدفع عبر Paymob.'))->withInput();
        }

        return redirect()->away($result['redirect_url']);
    }

    /**
     * Upload or re-upload doctor practice license & syndicate KYC documents from the subscription screen.
     */
    public function submitKyc(Request $request): RedirectResponse
    {
        [$clinic, $actor] = $this->resolveClinicAndActor($request);

        $validated = $request->validate([
            'medical_syndicate_number' => ['required', 'string', 'max:100'],
            'medical_license_number' => ['required', 'string', 'max:100'],
            'syndicate_card' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'medical_license' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'facility_license' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
        ], [
            'medical_syndicate_number.required' => __('يرجى إدخال رقم قيد النقابة.'),
            'medical_license_number.required' => __('يرجى إدخال رقم ترخيص مزاولة المهنة.'),
            'syndicate_card.mimes' => __('صيغة كارنيه النقابة يجب أن تكون صورة أو PDF.'),
            'medical_license.mimes' => __('صيغة ترخيص مزاولة المهنة يجب أن تكون صورة أو PDF.'),
            'facility_license.mimes' => __('صيغة ترخيص المنشأة يجب أن تكون صورة أو PDF.'),
        ]);

        try {
            $this->subscriptionService->submitDoctorKyc($clinic, $validated, [
                'syndicate_card' => $request->file('syndicate_card'),
                'medical_license' => $request->file('medical_license'),
                'facility_license' => $request->file('facility_license'),
            ], $actor);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('mobile.doctor-admin.subscription')
            ->with('success', __('تم رفع أوراق النقابة بنجاح وجارٍ مراجعتها من الإدارة. ستبدأ مدة اشتراكك المدفوعة من يوم الموافقة.'));
    }

    /**
     * Read-only return page after Paymob checkout redirects the doctor back to the app.
     */
    public function paymentReturn(Request $request): View
    {
        [$clinic] = $this->resolveClinicAndActor($request);

        $billingId = (int) ($request->query('billing_id') ?? 0);
        if ($billingId <= 0 && preg_match('/^billing:[1-9][0-9]*:([1-9][0-9]*)$/', (string) $request->query('merchant_order_id', ''), $m)) {
            $billingId = (int) $m[1];
        }

        $billing = $billingId > 0 ? $this->subscriptionService->findClinicBilling($clinic, $billingId) : null;
        $successParam = strtolower((string) $request->query('success', ''));
        $paymobSuccess = in_array($successParam, ['1', 'true'], true);

        return view('mobile.doctor-admin.subscription.payment-return', compact('clinic', 'billing', 'paymobSuccess'));
    }

    /**
     * Display the official printable subscription/add-on invoice inside the Doctor Hub.
     */
    public function showInvoice(Request $request, int $billing): View
    {
        [$clinic] = $this->resolveClinicAndActor($request);
        $subscription = $this->subscriptionService->findClinicBilling($clinic, $billing);
        abort_unless($subscription !== null, 404, __('الفاتورة المطلوبة غير موجودة.'));

        $clinic->loadMissing('specialty:id,name');

        return view('mobile.doctor-admin.subscription.invoice', [
            'clinic' => $clinic,
            'subscription' => $subscription,
        ]);
    }

    /** The invoice as a PDF file (window.print() does nothing inside the Android app). */
    public function invoicePdf(Request $request, int $billing): \Symfony\Component\HttpFoundation\Response
    {
        [$clinic] = $this->resolveClinicAndActor($request);
        $subscription = $this->subscriptionService->findClinicBilling($clinic, $billing);
        abort_unless($subscription !== null, 404, __('الفاتورة المطلوبة غير موجودة.'));

        $clinic->loadMissing('specialty:id,name');

        return app(\App\Services\Pdf\PdfRenderer::class)->download(
            'pdf.subscription-invoice',
            ['clinic' => $clinic, 'subscription' => $subscription],
            'Invoice-INV-'.str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT).'.pdf'
        );
    }

    /**
     * Resolve authenticated ClinicStaff actor and strictly bound Clinic.
     *
     * @return array{0: Clinic, 1: ClinicStaff}
     */
    private function resolveClinicAndActor(Request $request): array
    {
        $actor = auth('staff')->user() ?? $request->user();
        if (! $actor instanceof ClinicStaff && auth('web')->check()) {
            $webUser = auth('web')->user();
            $actor = ClinicStaff::withoutGlobalScopes()
                ->where('email', $webUser->email)
                ->orWhere('phone', $webUser->phone)
                ->first();
        }

        abort_unless($actor instanceof ClinicStaff && $actor->is_active && $actor->clinic_id, 403, __('يجب تسجيل الدخول بحساب طبيب أو موظف مصرح له.'));

        $clinic = Clinic::findOrFail((int) $actor->clinic_id);

        return [$clinic, $actor];
    }
}
