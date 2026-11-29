<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Payment\Http\Requests\BillingRequest;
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

        $clinics = Clinic::select(['id', 'name'])->orderBy('name')->get();
        $packages = Package::active()->select(['id', 'name'])->get();
        $expiringClinics = $this->billingService->getExpiringSubscriptions();

        return view('admin.subscriptions.index', compact('subscriptions', 'clinics', 'packages', 'expiringClinics'));
    }

    /**
     * Show the form for creating a new clinic subscription invoice.
     */
    public function create(Request $request)
    {
        $clinics = Clinic::select(['id', 'name', 'doctor_name'])->orderBy('name')->get();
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
     * Renew an existing clinic subscription.
     */
    public function renew(ClinicBilling $subscription)
    {
        $this->billingService->renewSubscription($subscription);

        toastr()->success(__('subscriptions.success_renew'));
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
     * Display Patient Paymob Payments (Reconciliation View for Master Admin).
     */
    public function patientPayments(Request $request)
    {
        $payments = $this->billingService->getPaginatedPatientPayments([
            'search'    => $request->search,
            'clinic_id' => $request->clinic_id,
            'status'    => $request->status,
        ]);

        $clinics = Clinic::select(['id', 'name'])->orderBy('name')->get();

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
            'clinic_id' => ['nullable', 'integer'],
        ]);

        $tenantManager = app(TenantManager::class);
        $clinicId = isset($validated['clinic_id']) && $validated['clinic_id'] !== null ? (int) $validated['clinic_id'] : null;

        $targetDatabase = null;
        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $targetDatabase = $tenantManager->getDefaultTenantDatabaseName();
        } elseif ($clinicId !== null) {
            $clinic = Clinic::select(['id', 'database_name'])->findOrFail($clinicId);
            $targetDatabase = $clinic->getDatabaseName();
        } else {
            foreach ($tenantManager->getDistinctDatabases() as $dbName) {
                $found = $tenantManager->runInDatabase($dbName, fn (): bool => \App\Models\Payment::withoutGlobalScopes()->whereKey($id)->exists());
                if ($found) {
                    $targetDatabase = $dbName;
                    break;
                }
            }
            if ($targetDatabase === null) {
                throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())->setModel(\App\Models\Payment::class, [$id]);
            }
        }

        return $tenantManager->runInDatabase($targetDatabase, function () use ($id, $validated, $clinicId) {
            $tenantConn = (new \App\Models\Payment())->getConnectionName();

            return \Illuminate\Support\Facades\DB::connection($tenantConn)->transaction(function () use ($id, $validated, $clinicId, $tenantConn) {
                /** @var \App\Models\Payment $payment */
                $payment = \App\Models\Payment::withoutGlobalScopes()
                    ->where('id', $id)
                    ->when($clinicId !== null, fn ($q) => $q->where('clinic_id', $clinicId))
                    ->lockForUpdate()
                    ->firstOrFail();

            if ($payment->status === 'refunded') {
                return redirect()->back()
                    ->with('error', __('admin.messages.payment_already_refunded'));
            }

            if (! in_array($payment->status, ['paid', 'partially_refunded'], true)) {
                return redirect()->back()
                    ->with('error', __('admin.messages.payment_not_completed', ['status' => $payment->status]));
            }

            $remainingRefundable = max(0.0, round((float) $payment->amount - (float) ($payment->refunded_amount ?? 0), 2));
            $amount = array_key_exists('refund_amount', $validated)
                ? (float) $validated['refund_amount']
                : $remainingRefundable;
            $reason = $validated['refund_reason'];
            if ($amount <= 0.0 || $amount > $remainingRefundable) {
                return redirect()->back()->with('error', __('admin.messages.refund_exceeds_balance'));
            }

            if ($payment->gateway_name !== 'paymob' || empty($payment->transaction_id)) {
                return redirect()->back()->with('error', __('admin.messages.no_verified_paymob_tx'));
            }

            if ($payment->payment_method === 'paymob_cash') {
                return redirect()->back()->with('error', __('admin.messages.paymob_cash_manual_refund'));
            }

            $appointment = $payment->appointment_id
                ? \Modules\Appointment\Models\Appointment::withoutGlobalScopes()
                    ->where('id', $payment->appointment_id)
                    ->where('clinic_id', $payment->clinic_id)
                    ->lockForUpdate()
                    ->first()
                : null;
            if (! $appointment) {
                return redirect()->back()->with('error', __('admin.messages.doctor_credentials_mismatch'));
            }

            try {
                /** @var \Modules\Payment\Services\PaymentManager $paymentManager */
                $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
                $gateway = $paymentManager->forCapturedDoctorPayment($payment, $appointment);
                $refundResult = $gateway->refundPayment((string) $payment->transaction_id, $amount, $reason);
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning('Doctor-scoped Paymob refund failed.', [
                    'exception' => get_class($exception),
                    'payment_id' => (int) $payment->id,
                    'clinic_id' => (int) $payment->clinic_id,
                    'doctor_id' => (int) $appointment->clinic_staff_id,
                ]);

                return redirect()->back()->with('error', __('admin.messages.paymob_refund_unconfirmed'));
            }

            if (! ($refundResult['success'] ?? false)) {
                return redirect()->back()->with('error', __('admin.messages.paymob_refund_rejected'));
            }

            $refundedAmount = round((float) ($payment->refunded_amount ?? 0) + $amount, 2);
            $isFullyRefunded = $refundedAmount >= ((float) $payment->amount - 0.01);
            $payment->update([
                'status' => $isFullyRefunded ? 'refunded' : 'partially_refunded',
                'refunded_amount' => min((float) $payment->amount, $refundedAmount),
                'refund_reason' => $reason,
                'refund_type' => $isFullyRefunded ? 'full' : 'partial',
                'refunded_at' => now(),
            ]);

            $appointment->update([
                'payment_status' => $isFullyRefunded ? 'refunded' : 'partial_paid',
                'paid_amount' => max(0.0, round((float) $appointment->paid_amount - $amount, 2)),
                'remaining_amount' => round((float) $appointment->remaining_amount + $amount, 2),
                'status' => $isFullyRefunded && $appointment->status !== 'completed' ? 'cancelled' : $appointment->status,
            ]);

                // Resolve the dispute only after a provider-confirmed full refund.
                if ($isFullyRefunded && \Illuminate\Support\Facades\Schema::connection($tenantConn)->hasTable('patient_disputes') && $payment->appointment_id) {
                    \Illuminate\Support\Facades\DB::connection($tenantConn)->table('patient_disputes')
                        ->where('appointment_id', $payment->appointment_id)
                        ->where('status', '!=', 'resolved')
                        ->update([
                            'status' => 'resolved',
                            'admin_notes' => __('admin.messages.paymob_refund_notes'),
                            'resolved_at' => now(),
                        ]);
                }

                return redirect()->route('admin.patient-payments.index')
                    ->with('success', __('admin.messages.paymob_refund_success', ['amount' => $amount]));
            });
        });
    }
}
