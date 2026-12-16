<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Pdf\PdfRenderer;
use App\Services\Tenancy\TenantManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Services\DoctorSubscriptionService;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionController extends Controller
{
    public function __construct(
        protected DoctorSubscriptionService $subscriptionService,
        protected TenantManager $tenantManager
    ) {}

    public function index(): View
    {
        [$clinic] = $this->resolveClinicAndActor();
        $data = $this->subscriptionService->getOverviewData($clinic);

        return view('clinic.subscription.index', compact('data'));
    }

    public function renewForm(): View
    {
        [$clinic] = $this->resolveClinicAndActor();
        $data = $this->subscriptionService->getRenewalFormData($clinic);

        return view('clinic.subscription.renew', compact('data'));
    }

    public function initiateRenewalPay(Request $request): RedirectResponse
    {
        [$clinic, $actor] = $this->resolveClinicAndActor();

        $validated = $request->validate([
            'months_count' => ['required', 'integer', 'min:1', 'max:120'],
            'starts_at' => ['nullable', 'date'],
            'payment_method' => ['required', 'in:card,wallet'],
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

    public function plans(): View
    {
        [$clinic] = $this->resolveClinicAndActor();
        $data = $this->subscriptionService->getPlansAndFeaturesData($clinic);

        return view('clinic.subscription.plans', compact('data'));
    }

    public function initiatePlanOrFeaturePay(Request $request): RedirectResponse
    {
        [$clinic, $actor] = $this->resolveClinicAndActor();

        $baseValidated = $request->validate([
            'checkout_type' => ['required', 'in:package,feature'],
            'payment_method' => ['required', 'in:card,wallet'],
        ]);

        try {
            if ($baseValidated['checkout_type'] === 'package') {
                $packageValidated = $request->validate([
                    'package_id' => ['required', 'integer', 'min:1'],
                    'months_count' => ['required', 'integer', 'min:1', 'max:120'],
                    'activation_mode' => ['required', 'in:after_current,immediate'],
                    'acknowledge_no_refund' => ['required_if:activation_mode,immediate', 'accepted'],
                ]);

                $result = $this->subscriptionService->initiatePackageSwitchCheckout(
                    $clinic,
                    array_merge($baseValidated, $packageValidated),
                    $actor
                );
            } else {
                $featureValidated = $request->validate([
                    'feature_id' => ['required', 'integer', 'min:1'],
                    'months_count' => ['nullable', 'integer', 'min:1', 'max:120'],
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

    public function paymentReturn(Request $request): View
    {
        [$clinic] = $this->resolveClinicAndActor();

        $billingId = (int) ($request->query('billing_id') ?? 0);
        if ($billingId <= 0 && preg_match('/^billing:[1-9][0-9]*:([1-9][0-9]*)$/', (string) $request->query('merchant_order_id', ''), $m)) {
            $billingId = (int) $m[1];
        }

        $billing = $billingId > 0 ? $this->subscriptionService->findClinicBilling($clinic, $billingId) : null;
        $successParam = strtolower((string) $request->query('success', ''));
        $paymobSuccess = in_array($successParam, ['1', 'true'], true);

        return view('clinic.subscription.payment-return', compact('clinic', 'billing', 'paymobSuccess'));
    }

    public function showInvoice(int $billing): View
    {
        [$clinic] = $this->resolveClinicAndActor();
        $subscription = $this->subscriptionService->findClinicBilling($clinic, $billing);
        abort_unless($subscription !== null, 404, __('الفاتورة المطلوبة غير موجودة.'));

        $clinic->loadMissing('specialty:id,name');

        return view('clinic.subscription.invoice', [
            'clinic' => $clinic,
            'subscription' => $subscription,
        ]);
    }

    public function invoicePdf(int $billing): Response
    {
        [$clinic] = $this->resolveClinicAndActor();
        $subscription = $this->subscriptionService->findClinicBilling($clinic, $billing);
        abort_unless($subscription !== null, 404, __('الفاتورة المطلوبة غير موجودة.'));

        $clinic->loadMissing('specialty:id,name');

        return app(PdfRenderer::class)->download(
            'pdf.subscription-invoice',
            ['clinic' => $clinic, 'subscription' => $subscription],
            'Invoice-INV-'.str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT).'.pdf'
        );
    }

    /**
     * @return array{0: Clinic, 1: ClinicStaff}
     */
    private function resolveClinicAndActor(): array
    {
        $actor = auth('clinic_web')->user() ?? auth('staff')->user();
        $clinic = $this->tenantManager->getTenant();

        abort_unless(
            $actor instanceof ClinicStaff && $actor->is_active && $clinic instanceof Clinic && (int) $actor->clinic_id === (int) $clinic->id,
            403
        );

        return [$clinic, $actor];
    }
}
