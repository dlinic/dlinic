<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Models\Payment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentReportService
{
    /**
     * Map status to Arabic labels and UI badge styles.
     */
    public const STATUS_META = [
        'paid' => [
            'label' => 'مدفوع',
            'color' => 'emerald',
            'badge' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
        ],
        'pending' => [
            'label' => 'قيد الانتظار',
            'color' => 'amber',
            'badge' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
        ],
        'refunded' => [
            'label' => 'مسترد',
            'color' => 'blue',
            'badge' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
        ],
        'failed' => [
            'label' => 'فشل الدفع',
            'color' => 'red',
            'badge' => 'bg-red-500/10 text-red-600 dark:text-red-400 border-red-500/20',
        ],
        'partial_paid' => [
            'label' => 'مدفوع جزئياً',
            'color' => 'cyan',
            'badge' => 'bg-cyan-500/10 text-cyan-600 dark:text-cyan-400 border-cyan-500/20',
        ],
        'partially_refunded' => [
            'label' => 'مسترد جزئياً',
            'color' => 'indigo',
            'badge' => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/20',
        ],
    ];

    /**
     * List payments for clinic with filters, summary cards, and pagination.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listPayments(ClinicStaff $staff, array $filters = [], int $perPage = 15): array
    {
        $clinicId = (int) $staff->clinic_id;

        // Base query scoped to clinic through appointment
        $baseQuery = Payment::whereHas('appointment', function (Builder $q) use ($clinicId) {
            $q->where('clinic_id', $clinicId);
        });

        // Summary counts and amounts across the 4 statuses
        $summary = $this->calculateSummary(clone $baseQuery, $filters);

        // Filtered query for pagination
        $query = clone $baseQuery;
        $this->applyFilters($query, $filters);

        /** @var LengthAwarePaginator $paginated */
        $paginated = $query->with([
            'appointment.branch:id,name',
            'appointment.doctor:id,name',
            'appointment.service:id,title,price',
            'patient:id,name,phone',
        ])
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        $paymentsData = collect($paginated->items())->map(function (Payment $p) {
            $meta = self::STATUS_META[$p->status] ?? [
                'label' => $p->status,
                'color' => 'gray',
                'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20',
            ];
            $meta['label'] = __($meta['label']);

            return [
                'id' => $p->id,
                'payment_ref' => sprintf('PAY-%s-%04d', $p->created_at ? $p->created_at->format('Y') : date('Y'), $p->id),
                'amount' => (float) $p->amount,
                'currency' => $p->currency ?? 'EGP',
                'amount_formatted' => number_format((float) $p->amount, 2).' '.($p->currency ?? __('ج.م')),
                'status' => $p->status,
                'status_label' => $meta['label'],
                'status_badge' => $meta['badge'],
                'status_color' => $meta['color'],
                'paymob_order_id' => $p->paymob_order_id,
                'transaction_id' => $p->transaction_id,
                'paid_at' => $p->paid_at ? $p->paid_at->toDateTimeString() : null,
                'created_at' => $p->created_at?->toDateTimeString(),
                'appointment' => $p->appointment ? [
                    'id' => $p->appointment->id,
                    'booking_code' => $p->appointment->booking_code,
                    'appointment_date' => $p->appointment->appointment_date ? Carbon::parse($p->appointment->appointment_date)->format('Y-m-d') : null,
                    'branch_id' => $p->appointment->branch_id,
                    'branch_name' => $p->appointment->branch?->name,
                    'doctor_name' => $p->appointment->doctor?->name,
                    'service_name' => $p->appointment->service?->title ?? __('كشف واستشارة طبية'),
                ] : null,
                'patient' => $p->patient ? [
                    'id' => $p->patient->id,
                    'name' => $p->patient->name,
                    'phone' => $p->patient->phone,
                ] : null,
                'is_read_only' => true,
            ];
        })->all();

        return [
            'success' => true,
            'data' => [
                'summary' => $summary,
                'payments' => $paymentsData,
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                    'per_page' => $paginated->perPage(),
                    'total' => $paginated->total(),
                ],
                'note' => __('حالة الدفع للقراءة فقط ويتم تحديثها تلقائياً عبر Webhook بوابة الدفع الإلكتروني Paymob.'),
            ],
        ];
    }

    /**
     * Get single payment details.
     */
    public function getPaymentDetails(ClinicStaff $staff, int $id): array
    {
        $clinicId = (int) $staff->clinic_id;

        $payment = Payment::whereHas('appointment', function (Builder $q) use ($clinicId) {
            $q->where('clinic_id', $clinicId);
        })
            ->with([
                'appointment.branch',
                'appointment.doctor',
                'appointment.service',
                'patient',
            ])
            ->find($id);

        if (! $payment) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('عملية الدفع غير موجودة أو لا تنتمي لعيادتك.'),
            ];
        }

        $meta = self::STATUS_META[$payment->status] ?? [
            'label' => $payment->status,
            'color' => 'gray',
            'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20',
        ];
        $meta['label'] = __($meta['label']);

        return [
            'success' => true,
            'data' => [
                'id' => $payment->id,
                'payment_ref' => sprintf('PAY-%s-%04d', $payment->created_at ? $payment->created_at->format('Y') : date('Y'), $payment->id),
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency ?? 'EGP',
                'amount_formatted' => number_format((float) $payment->amount, 2).' '.($payment->currency ?? __('ج.م')),
                'status' => $payment->status,
                'status_label' => $meta['label'],
                'status_badge' => $meta['badge'],
                'paymob_order_id' => $payment->paymob_order_id,
                'transaction_id' => $payment->transaction_id,
                'paid_at' => $payment->paid_at ? $payment->paid_at->toDateTimeString() : null,
                'created_at' => $payment->created_at?->toDateTimeString(),
                'appointment' => $payment->appointment ? [
                    'id' => $payment->appointment->id,
                    'booking_code' => $payment->appointment->booking_code,
                    'appointment_date' => $payment->appointment->appointment_date ? Carbon::parse($payment->appointment->appointment_date)->format('Y-m-d') : null,
                    'start_time' => $payment->appointment->start_time,
                    'status' => $payment->appointment->status,
                    'branch' => $payment->appointment->branch ? [
                        'id' => $payment->appointment->branch->id,
                        'name' => $payment->appointment->branch->name,
                    ] : null,
                    'doctor' => $payment->appointment->doctor ? [
                        'id' => $payment->appointment->doctor->id,
                        'name' => $payment->appointment->doctor->name,
                    ] : null,
                    'service' => $payment->appointment->service ? [
                        'id' => $payment->appointment->service->id,
                        'title' => $payment->appointment->service->title,
                        'price' => $payment->appointment->service->price,
                    ] : null,
                ] : null,
                'patient' => $payment->patient ? [
                    'id' => $payment->patient->id,
                    'name' => $payment->patient->name,
                    'phone' => $payment->patient->phone,
                    'email' => $payment->patient->email,
                ] : null,
                'verification_source' => 'Backend Webhook (Paymob)',
                'is_read_only' => true,
            ],
        ];
    }

    /**
     * Generate revenue report by period and branch.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getRevenueReport(ClinicStaff $staff, array $filters = []): array
    {
        $clinicId = (int) $staff->clinic_id;

        try {
            $startDate = ! empty($filters['start_date'])
                ? Carbon::createFromFormat('Y-m-d', (string) $filters['start_date'])->startOfDay()
                : Carbon::now()->startOfMonth();
            $endDate = ! empty($filters['end_date'])
                ? Carbon::createFromFormat('Y-m-d', (string) $filters['end_date'])->endOfDay()
                : Carbon::now()->endOfMonth();
        } catch (\Throwable) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('صيغة تاريخ التقرير غير صالحة. استخدم YYYY-MM-DD.'),
            ];
        }

        if ($endDate->lessThan($startDate)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('تاريخ نهاية التقرير يجب أن يكون بعد تاريخ البداية.'),
            ];
        }

        if ($startDate->diffInDays($endDate) > 366) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('نطاق التقرير لا يمكن أن يتجاوز 366 يوماً.'),
            ];
        }

        $branchId = null;
        if (! empty($filters['branch_id'])) {
            if (! preg_match('/^[1-9][0-9]*$/', (string) $filters['branch_id'])) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('معرف الفرع غير صالح.'),
                ];
            }

            $branchId = (int) $filters['branch_id'];
            if (! Branch::whereKey($branchId)->where('clinic_id', $clinicId)->exists()) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('الفرع المحدد لا يتبع لهذه العيادة.'),
                ];
            }
        }

        $basePayments = Payment::whereHas('appointment', function (Builder $q) use ($clinicId, $branchId) {
            $q->where('clinic_id', $clinicId);
            if ($branchId) {
                $q->where('branch_id', $branchId);
            }
        })
            ->whereBetween('payments.created_at', [$startDate, $endDate]);

        // Aggregate in SQL; never load an unbounded payment collection into PHP.
        $statusRows = (clone $basePayments)
            ->selectRaw('status, COUNT(*) as row_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $amountFor = static fn (string $status): float => (float) ($statusRows->get($status)?->total_amount ?? 0);
        $countFor = static fn (string $status): int => (int) ($statusRows->get($status)?->row_count ?? 0);
        $totalRevenue = $amountFor('paid');
        $totalPending = $amountFor('pending');
        $totalRefunded = $amountFor('refunded') + $amountFor('partially_refunded');
        $totalFailed = $amountFor('failed');
        $partialPaid = $amountFor('partial_paid');

        // Revenue by branch
        $branchesQuery = Branch::where('clinic_id', $clinicId)->where('status', 'active');
        if ($branchId) {
            $branchesQuery->where('id', $branchId);
        }
        $clinicBranches = $branchesQuery->get(['id', 'name']);

        $branchRows = (clone $basePayments)
            ->join('appointments as report_appointments', 'payments.appointment_id', '=', 'report_appointments.id')
            ->where('payments.status', 'paid')
            ->selectRaw('report_appointments.branch_id as branch_id, COUNT(payments.id) as row_count, COALESCE(SUM(payments.amount), 0) as total_amount')
            ->groupBy('report_appointments.branch_id')
            ->get()
            ->keyBy('branch_id');

        $byBranch = [];
        foreach ($clinicBranches as $br) {
            $branchRow = $branchRows->get($br->id);
            $brRevenue = (float) ($branchRow?->total_amount ?? 0);
            $pct = $totalRevenue > 0 ? round(($brRevenue / $totalRevenue) * 100, 1) : 0;

            $byBranch[] = [
                'branch_id' => $br->id,
                'branch_name' => $br->name,
                'paid_count' => (int) ($branchRow?->row_count ?? 0),
                'revenue' => $brRevenue,
                'revenue_formatted' => number_format($brRevenue, 2).__(' ج.م'),
                'percentage' => $pct,
            ];
        }

        $serviceRows = (clone $basePayments)
            ->join('appointments as report_service_appointments', 'payments.appointment_id', '=', 'report_service_appointments.id')
            ->leftJoin('services as report_services', 'report_service_appointments.service_id', '=', 'report_services.id')
            ->where('payments.status', 'paid')
            ->selectRaw("COALESCE(report_services.title, 'كشف واستشارة طبية') as service_title, COUNT(payments.id) as row_count, COALESCE(SUM(payments.amount), 0) as total_amount")
            ->groupBy('report_services.title')
            ->get();

        $byService = [];
        foreach ($serviceRows as $serviceRow) {
            $serviceTitle = (string) $serviceRow->service_title;
            $srvRevenue = (float) $serviceRow->total_amount;
            $byService[] = [
                'service' => $serviceTitle,
                'appointments_count' => (int) $serviceRow->row_count,
                'revenue' => $srvRevenue,
                'revenue_formatted' => number_format($srvRevenue, 2).__(' ج.م'),
            ];
        }

        return [
            'success' => true,
            'data' => [
                'period' => [
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'formatted_label' => $startDate->translatedFormat('F Y'),
                ],
                'filter' => [
                    'branch_id' => $branchId,
                    'branch_name' => $branchId ? ($clinicBranches->firstWhere('id', $branchId)?->name ?? __('غير محدد')) : __('جميع الفروع'),
                ],
                'totals' => [
                    'total_revenue' => $totalRevenue,
                    'total_revenue_formatted' => number_format($totalRevenue, 2).__(' ج.م'),
                    'paid_amount' => $totalRevenue,
                    'paid_amount_formatted' => number_format($totalRevenue, 2).__(' ج.م'),
                    'pending_amount' => $totalPending,
                    'pending_amount_formatted' => number_format($totalPending, 2).__(' ج.م'),
                    'refunded_amount' => $totalRefunded,
                    'refunded_amount_formatted' => number_format($totalRefunded, 2).__(' ج.م'),
                    'failed_amount' => $totalFailed,
                    'failed_amount_formatted' => number_format($totalFailed, 2).__(' ج.م'),
                    'partial_paid_amount' => $partialPaid,
                    'partial_paid_formatted' => number_format($partialPaid, 2).__(' ج.م'),
                    'paid_appointments_count' => $countFor('paid'),
                    'total_transactions' => (int) $statusRows->sum('row_count'),
                ],
                'by_branch' => $byBranch,
                'by_service' => $byService,
            ],
        ];
    }

    /**
     * Apply filter criteria to payment query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['status']) && in_array($filters['status'], ['pending', 'paid', 'partial_paid', 'refunded', 'partially_refunded', 'failed'], true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            $query->whereHas('appointment', fn (Builder $q) => $q->where('branch_id', $branchId));
        }

        if (! empty($filters['date'])) {
            $this->whereCreatedOnOrAfter($query, $filters['date']);
            $this->whereCreatedOnOrBefore($query, $filters['date']);
        }

        if (! empty($filters['start_date'])) {
            $this->whereCreatedOnOrAfter($query, $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $this->whereCreatedOnOrBefore($query, $filters['end_date']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('paymob_order_id', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('appointment', fn ($aq) => $aq->where('id', 'like', "%{$search}%"));
            });
        }
    }

    /**
     * Calculate summary numbers for the 4 statuses.
     */
    protected function calculateSummary(Builder $query, array $filters): array
    {
        // If branch filter is present in filters, apply it to summary as well
        if (! empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            $query->whereHas('appointment', fn (Builder $q) => $q->where('branch_id', $branchId));
        }
        if (! empty($filters['start_date'])) {
            $this->whereCreatedOnOrAfter($query, $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $this->whereCreatedOnOrBefore($query, $filters['end_date']);
        }

        $aggregates = $query
            ->selectRaw('status, COUNT(*) as row_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $statuses = ['paid', 'pending', 'partial_paid', 'refunded', 'partially_refunded', 'failed'];
        $result = [];

        foreach ($statuses as $st) {
            $row = $aggregates->get($st);
            $sum = (float) ($row?->total_amount ?? 0);
            $count = (int) ($row?->row_count ?? 0);
            $meta = self::STATUS_META[$st] ?? [
                'label' => $st,
                'color' => 'gray',
                'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20',
            ];
            $meta['label'] = __($meta['label']);

            $result[] = [
                'status' => $st,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'badge' => $meta['badge'],
                'count' => $count,
                'total_amount' => $sum,
                'formatted_value' => number_format($sum, 2).__(' ج.م'),
            ];
        }

        return $result;
    }

    /**
     * created_at from the start of this day: a plain range MySQL can answer from the index
     * (whereDate wraps the column in DATE() and reads every row). A malformed date keeps whereDate.
     */
    private function whereCreatedOnOrAfter(Builder $query, mixed $day): void
    {
        \App\Support\IndexableDate::nextDay($day) !== null
            ? $query->where('created_at', '>=', Carbon::parse((string) $day)->startOfDay())
            : $query->whereDate('created_at', '>=', $day);
    }

    /** created_at up to the end of this day (before the next day starts). */
    private function whereCreatedOnOrBefore(Builder $query, mixed $day): void
    {
        $next = \App\Support\IndexableDate::nextDay($day);
        $next !== null
            ? $query->where('created_at', '<', $next)
            : $query->whereDate('created_at', '<=', $day);
    }
}
