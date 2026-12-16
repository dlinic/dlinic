<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Payment\Http\Requests\BillingRequest;
use Modules\Payment\Http\Requests\RenewSubscriptionRequest;
use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\Package;
use App\Services\Admin\BillingService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    protected BillingService $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    /**
     * Display a listing of clinic subscriptions & invoices.
     */
    public function index(Request $request)
    {
        $subscriptions = $this->billingService->getPaginatedSubscriptions([
            'search'         => $request->search,
            'clinic_id'      => $request->clinic_id,
            'package_id'     => $request->package_id,
            'invoice_type'   => $request->invoice_type,
            'billing_cycle'  => $request->billing_cycle,
            'payment_status' => $request->payment_status,
            'from_date'      => $request->from_date,
            'to_date'        => $request->to_date,
        ]);

        $clinics = app(\App\Services\Admin\ClinicService::class)->getDropdownOptions();
        $packages = app(\Modules\Clinic\Services\PackageService::class)->getAllActive();
        $expiringClinics = $this->billingService->getExpiringSubscriptions();

        return view('admin.subscriptions.index', compact('subscriptions', 'clinics', 'packages', 'expiringClinics'));
    }

    /**
     * Show the form for creating a new clinic subscription invoice.
     */
    public function create(Request $request)
    {
        $clinics = app(\App\Services\Admin\ClinicService::class)->getDropdownOptions();
        $selectedClinicId = $request->query('clinic_id');

        return view('admin.subscriptions.create', compact('clinics', 'selectedClinicId'));
    }

    /**
     * AJAX endpoint to fetch clinic's current package and active features price breakdown.
     */
    public function getClinicPackageDetails($clinic)
    {
        $clinicModel = $clinic instanceof Clinic
            ? $clinic
            : Clinic::select(['id', 'name', 'starts_at', 'ends_at', 'database_name'])->findOrFail($clinic);
        $details = $this->billingService->getClinicPackageDetails($clinicModel);

        return response()->json([
            'success' => true,
            'details' => $details,
        ]);
    }

    /**
     * Store a newly created subscription invoice in storage.
     */
    public function store(BillingRequest $request)
    {
        $this->billingService->storeSubscription($request->validated());

        toastr()->success(__('subscriptions.success_add'));
        return redirect()->route('admin.subscriptions.index');
    }

    /**
     * Display the official printable invoice.
     */
    public function invoice(ClinicBilling $subscription)
    {
        $subscription->load([
            'clinic:id,name,doctor_name,doctor_phone,specialty_id',
            'clinic.specialty:id,name',
            'package:id,name',
            'feature:id,name',
        ]);

        return view('admin.subscriptions.invoice', compact('subscription'));
    }

    /**
     * Show the form for editing the specified subscription invoice.
     */
    public function edit(ClinicBilling $subscription)
    {
        $subscription->load([
            'clinic:id,name,starts_at,ends_at',
            'package:id,name',
            'feature:id,name',
        ]);

        return view('admin.subscriptions.edit', compact('subscription'));
    }

    /**
     * Update the specified subscription invoice in storage.
     */
    public function update(BillingRequest $request, ClinicBilling $subscription)
    {
        $this->billingService->updateSubscription($subscription, $request->validated());

        toastr()->success(__('subscriptions.success_edit'));
        return redirect()->route('admin.subscriptions.index');
    }

    /**
     * Renew an existing clinic subscription (either pending renewal request or confirmed manual collection).
     */
    public function renew(RenewSubscriptionRequest $request, ClinicBilling $subscription)
    {
        $renewal = $this->billingService->renewSubscription(
            $subscription,
            $request->validated(),
            $request->user()
        );

        $message = $renewal->payment_status === 'paid'
            ? __('subscriptions.success_renew_manual_paid')
            : __('subscriptions.success_renew_requested');

        toastr()->success($message);
        return redirect()->route('admin.subscriptions.index');
    }

    /**
     * Delete a subscription invoice.
     */
    public function destroy(ClinicBilling $subscription)
    {
        $this->billingService->deleteSubscription($subscription);

        toastr()->success(__('admin.messages.billing_deleted'));
        return redirect()->route('admin.subscriptions.index');
    }

    /**
     * Update payment status of a subscription invoice via AJAX or POST.
     */
    public function updateStatus(Request $request, ClinicBilling $subscription)
    {
        $request->validate([
            'payment_status' => 'required|in:pending,paid,failed,refunded',
        ]);

        if ($request->payment_status === 'refunded' && ! empty($subscription->paymob_transaction_id)) {
            $message = __('يجب تنفيذ استرداد فواتير Paymob من زر الاسترداد المخصص وليس بتغيير الحالة يدوياً.');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        if ($subscription->payment_status === 'refund_verifying') {
            $message = __('هذه الفاتورة في حالة جارٍ التحقق من الاسترداد ولا يمكن تعديل حالتها يدوياً.');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 409);
            }

            return redirect()->back()->with('error', $message);
        }

        $updated = $this->billingService->updatePaymentStatus($subscription, $request->payment_status);

        if ($request->ajax()) {
            return response()->json([
                'success'        => true,
                'message'        => __('subscriptions.status_updated'),
                'payment_status' => $updated->payment_status,
            ]);
        }

        toastr()->success(__('subscriptions.status_updated'));
        return redirect()->back();
    }

    /**
     * Refund a clinic subscription/addon invoice back to the doctor via Platform Paymob.
     */
    public function refundSubscription(Request $request, ClinicBilling $subscription)
    {
        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:0.01'],
            'clinic_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $clinicId = (int) ($validated['clinic_id'] ?? $subscription->clinic_id);
        $tenantManager = app(TenantManager::class);

        $result = $tenantManager->runForRequiredClinic($clinicId, function () use ($request, $subscription, $clinicId, $validated) {
            $refundAmount = array_key_exists('refund_amount', $validated) && $validated['refund_amount'] !== null
                ? (float) $validated['refund_amount']
                : null;

            return app(\Modules\Payment\Services\PlatformBillingRefundService::class)->executeRefund(
                billingId: (int) $subscription->id,
                clinicId: $clinicId,
                amount: $refundAmount,
                reason: $validated['refund_reason'],
                initiatedBy: $request->user(),
                connectionName: $subscription->getConnectionName()
            );
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => (bool) ($result['success'] ?? false),
                'outcome_unknown' => (bool) ($result['outcome_unknown'] ?? false),
                'message' => $result['message'] ?? '',
                'data' => ($result['success'] ?? false) ? [
                    'billing_id' => $subscription->id,
                    'payment_status' => $result['billing']->payment_status ?? null,
                    'refunded_amount' => $result['refunded_amount'] ?? null,
                    'provider_refund_id' => $result['provider_refund_id'] ?? null,
                ] : null,
            ], (int) ($result['status_code'] ?? 200));
        }

        if (! ($result['success'] ?? false)) {
            return redirect()->back()->with('error', $result['message'] ?? __('admin.messages.paymob_refund_unconfirmed'));
        }

        // Started from the clinic's page: go back to its subscription tab.
        if ($request->input('return_to') === 'clinic') {
            $clinic = \App\Models\Clinic::find($clinicId);
            if ($clinic) {
                return redirect()->to(route('admin.clinics.show', $clinic).'#subscription')->with('success', $result['message']);
            }
        }

        return redirect()->route('admin.subscriptions.index')
            ->with('success', $result['message']);
    }

    /**
     * Display Patient Paymob Payments (Reconciliation View for Master Admin).
     */
    public function patientPayments(Request $request)
    {
        $payments = $this->billingService->getPaginatedPatientPayments([
            'search'    => $request->search,
            'clinic_id' => $request->clinic_id,
            'status'    => $request->status,
        ]);

        $clinics = app(\App\Services\Admin\ClinicService::class)->getDropdownOptions();

        return view('admin.subscriptions.patient_payments', compact('payments', 'clinics'));
    }

    /**
     * Executive Refund Action for Patient Payments (Dispute & Cancellation Settlement).
     */
    public function refundPatientPayment(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:0.01'],
            'clinic_id' => ['required', 'integer', 'min:1'],
        ]);

        $tenantManager = app(TenantManager::class);
        $clinicId = (int) $validated['clinic_id'];

        return $tenantManager->runForRequiredClinic($clinicId, function () use ($request, $id, $validated, $clinicId) {
            $tenantConn = (new \App\Models\Payment())->getConnectionName();
            $beforePayment = \App\Models\Payment::on($tenantConn)
                ->withoutGlobalScopes()
                ->select(['id', 'status', 'amount', 'refunded_amount'])
                ->find($id);

            $refundAmount = array_key_exists('refund_amount', $validated) && $validated['refund_amount'] !== null
                ? (float) $validated['refund_amount']
                : null;

            $result = app(\Modules\Payment\Services\PaymobRefundService::class)->executeRefund(
                paymentId: $id,
                clinicId: $clinicId,
                amount: $refundAmount,
                reason: $validated['refund_reason'],
                contextType: 'admin_refund',
                initiatedBy: $request->user(),
                connectionName: $tenantConn,
                requireAppointment: true
            );

            $providerConfirmed = ($result['success'] ?? false) && empty($result['outcome_unknown']);
            $auditResult = $providerConfirmed
                ? 'confirmed'
                : (! empty($result['outcome_unknown']) ? 'verifying' : 'failed');

            app(\App\Services\ActivityLogService::class)->log(
                clinicId: $clinicId,
                action: 'patient_payment.refund',
                description: "Patient payment #{$id} refund attempt",
                subject: $result['payment'] ?? $beforePayment,
                causerType: $request->user() ? get_class($request->user()) : null,
                causerId: $request->user()?->id,
                result: $auditResult,
                metadata: [
                    'payment_id' => $id,
                    'clinic_id' => $clinicId,
                    'refund_reason' => $validated['refund_reason'],
                    'requested_amount' => $refundAmount,
                    'provider_confirmed' => $providerConfirmed,
                    'provider_refund_id' => $result['provider_refund_id'] ?? null,
                    'outcome' => $result['outcome'] ?? null,
                    'error_code' => $result['error_code'] ?? null,
                ],
                oldValues: $beforePayment ? [
                    'status' => $beforePayment->status,
                    'refunded_amount' => (float) ($beforePayment->refunded_amount ?? 0),
                ] : [],
                newValues: [
                    'status' => $result['payment']->status ?? $beforePayment?->status,
                    'refunded_amount' => $result['refunded_amount'] ?? ($beforePayment ? (float) ($beforePayment->refunded_amount ?? 0) : null),
                    'refund_amount' => $result['refund_amount'] ?? $refundAmount,
                ]
            );

            if (! ($result['success'] ?? false)) {
                $errorCode = $result['error_code'] ?? '';
                if ($errorCode === 'not_found') {
                    abort(404);
                }

                $errorMessage = match ($errorCode) {
                    'already_refunded' => __('admin.messages.payment_already_refunded'),
                    'invalid_status' => __('admin.messages.payment_not_completed', ['status' => $result['current_status'] ?? '']),
                    'exceeds_balance' => __('admin.messages.refund_exceeds_balance'),
                    'no_verified_paymob_tx', 'cash_gateway' => __('admin.messages.no_verified_paymob_tx'),
                    'paymob_cash_manual' => __('admin.messages.paymob_cash_manual_refund'),
                    'missing_appointment', 'doctor_credentials_mismatch' => __('admin.messages.doctor_credentials_mismatch'),
                    'paymob_refund_rejected' => __('admin.messages.paymob_refund_rejected'),
                    default => __('admin.messages.paymob_refund_unconfirmed'),
                };

                return redirect()->back()->with('error', $errorMessage);
            }

            return redirect()->route('admin.patient-payments.index')
                ->with('success', __('admin.messages.paymob_refund_success', ['amount' => $result['refund_amount']]));
        });
    }
}
