<?php

namespace Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Payment\Http\Requests\BillingRequest;
use App\Models\Clinic;
use Modules\Payment\Models\ClinicBilling;
use Modules\Clinic\Models\Package;
use Modules\Payment\Services\BillingService;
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
            'billing_cycle'  => $request->billing_cycle,
            'payment_status' => $request->payment_status,
            'from_date'      => $request->from_date,
            'to_date'        => $request->to_date,
        ]);

        $clinics = Clinic::orderBy('name')->get();
        $packages = Package::active()->get();

        return view('admin.subscriptions.index', compact('subscriptions', 'clinics', 'packages'));
    }

    /**
     * Show the form for creating a new clinic subscription invoice.
     */
    public function create(Request $request)
    {
        $clinics = Clinic::orderBy('name')->get();
        $selectedClinicId = $request->query('clinic_id');

        return view('admin.subscriptions.create', compact('clinics', 'selectedClinicId'));
    }

    /**
     * AJAX endpoint to fetch clinic's current package and active features price breakdown.
     */
    public function getClinicPackageDetails($clinic)
    {
        $clinicModel = $clinic instanceof Clinic ? $clinic : Clinic::findOrFail($clinic);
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
        $subscription->load(['clinic', 'package']);
        return view('admin.subscriptions.invoice', compact('subscription'));
    }

    /**
     * Show the form for editing the specified subscription invoice.
     */
    public function edit(ClinicBilling $subscription)
    {
        $subscription->load(['clinic', 'package']);
        $clinics = Clinic::orderBy('name')->get();

        return view('admin.subscriptions.edit', compact('subscription', 'clinics'));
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

        toastr()->success('تم حذف فاتورة الاشتراك بنجاح.');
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

        $clinics = Clinic::orderBy('name')->get();

        return view('admin.subscriptions.patient_payments', compact('payments', 'clinics'));
    }

    /**
     * Executive Refund Action for Patient Payments (Dispute & Cancellation Settlement).
     */
    public function refundPatientPayment(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:1'],
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $validated) {
            /** @var \Modules\Payment\Models\Payment $payment */
            $payment = \Modules\Payment\Models\Payment::where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status === 'refunded') {
                return redirect()->back()
                    ->with('error', 'هذه المعاملة تم استردادها مسبقاً.');
            }

            if ($payment->status !== 'paid') {
                return redirect()->back()
                    ->with('error', 'لا يمكن استرداد معاملة غير مكتملة الدفع (حالتها الحالية: '.$payment->status.').');
            }

            $amount = ! empty($validated['refund_amount']) ? (float) $validated['refund_amount'] : (float) $payment->amount;
            $reason = $validated['refund_reason'];

            // 1. Process Gateway Refund (Paymob)
            if ($payment->gateway_name === 'paymob' && ! empty($payment->transaction_id)) {
                try {
                    /** @var \Modules\Payment\Services\PaymentManager $paymentManager */
                    $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
                    $gateway = $paymentManager->gateway('paymob');

                    if ($payment->clinic_id) {
                        $clinicGateway = \Modules\Payment\Models\ClinicPaymentGateway::where('clinic_id', $payment->clinic_id)
                            ->where('gateway_name', 'paymob')
                            ->where('is_active', true)
                            ->first();

                        if ($clinicGateway && ! empty($clinicGateway->credentials)) {
                            $gateway->setCredentials($clinicGateway->credentials);
                        }
                    }

                    $gateway->refundPayment((string) $payment->transaction_id, (float) $amount, $reason);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Paymob gateway refund API call skipped or failed', ['error' => $e->getMessage()]);
                }
            }

            // 2. Update Payment Record
            $payment->update([
                'status'          => 'refunded',
                'refunded_amount' => $amount,
                'refund_reason'   => $reason,
                'refund_type'     => ($amount < (float) $payment->amount) ? 'partial' : 'full',
                'refunded_at'     => now(),
            ]);

            // 3. Update Linked Appointment Status
            if ($payment->appointment_id && \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
                $appointment = \Modules\Appointment\Models\Appointment::where('id', $payment->appointment_id)
                    ->lockForUpdate()
                    ->first();

                if ($appointment) {
                    $appointment->update([
                        'payment_status' => 'refunded',
                        'status'         => in_array($appointment->status, ['completed'], true) ? $appointment->status : 'cancelled',
                    ]);
                }
            }

            // 4. Resolve Linked Patient Disputes
            if (\Illuminate\Support\Facades\Schema::hasTable('patient_disputes') && $payment->appointment_id) {
                \Illuminate\Support\Facades\DB::table('patient_disputes')
                    ->where('appointment_id', $payment->appointment_id)
                    ->where('status', '!=', 'resolved')
                    ->update([
                        'status'      => 'resolved',
                        'admin_notes' => 'تم استرداد المبلغ لحساب المريض بنجاح وتسوية الشكوى.',
                        'resolved_at' => now(),
                    ]);
            }

            return redirect()->route('admin.patient-payments.index')
                ->with('success', "تم استرداد المبلغ ({$amount} ج.م) بنجاح لحساب المريض وتسوية المعاملة.");
        });
    }
}
