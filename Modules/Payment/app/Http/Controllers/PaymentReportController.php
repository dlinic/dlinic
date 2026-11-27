<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;
use App\Http\Controllers\Controller;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Services\PaymentReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Payment\Http\Resources\PaymentResource;

/**
 * Class PaymentReportController
 *
 * Section 2.8: Revenue & Payments API (المدفوعات وتقرير الدخل التشغيلي للعيادة)
 * - List payments linked to clinic appointments and their statuses
 * - Get single payment details (read-only verification from backend webhook)
 * - Operational revenue report categorized by period, branch, and service
 *
 * Security:
 * - Doctors have full access always.
 * - Secretary/Staff access requires `view_payments` permission and `online-payments` feature active.
 * - Nursing has no access by default unless explicitly given permission by the Doctor.
 */
class PaymentReportController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected PaymentReportService $paymentService
    ) {}

    /**
     * List clinic payments with summary cards, branch/status filtering, and pagination.
     *
     * GET /api/v1/payments
     */
    public function index(Request $request): JsonResponse
    {
        /** @var ClinicStaff $staff */
        $staff = $request->user();

        $filters = $request->only([
            'status',
            'branch_id',
            'date',
            'start_date',
            'end_date',
            'search',
        ]);

        $perPage = max(1, min(100, $request->integer('per_page', 15)));

        $result = $this->paymentService->listPayments($staff, $filters, $perPage);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Get single payment details with appointment and patient context.
     *
     * GET /api/v1/payments/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var ClinicStaff $staff */
        $staff = $request->user();

        $result = $this->paymentService->getPaymentDetails($staff, $id);

        if (isset($result['data']) && is_object($result['data'])) {
            $result['data'] = (new PaymentResource($result['data']))->resolve($request);
        }

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Get clinic revenue report grouped by period, branch, and service.
     *
     * GET /api/v1/revenue/report
     */
    public function revenueReport(Request $request): JsonResponse
    {
        /** @var ClinicStaff $staff */
        $staff = $request->user();

        $filters = $request->only([
            'branch_id',
            'start_date',
            'end_date',
        ]);

        $result = $this->paymentService->getRevenueReport($staff, $filters);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Mark an appointment as paid in cash at clinic reception.
     *
     * POST /api/v1/appointments/{id}/mark-paid-cash
     */
    public function markPaidCash(Request $request, int $id): JsonResponse
    {
        $result = app(\Modules\Appointment\Services\AppointmentService::class)
            ->markPaidCash($id, $request->user());

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }
}
