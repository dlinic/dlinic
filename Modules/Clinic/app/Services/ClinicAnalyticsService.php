<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\StoreOrder;

class ClinicAnalyticsService
{
    /**
     * Build comprehensive analytics & business intelligence dataset for a clinic.
     *
     * @param  Clinic  $clinic
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getAnalyticsData(Clinic $clinic, array $filters = []): array
    {
        $clinicId = (int) $clinic->id;
        $currencyUnit = ($clinic->currency === 'SAR') ? __('ر.س') : __('ج.م');
        $formatNumber = static fn (float $num): string => number_format($num, $num == (int) $num ? 0 : 2);

        // 1. Resolve Timeframe
        $timeframe = $this->resolveTimeframe($filters);
        $startDate = $timeframe['start_date'];
        $endDate = $timeframe['end_date'];
        $periodKey = $timeframe['period_key'];
        $periodLabel = $timeframe['period_label'];

        // 2. Resolve Branches
        $branches = collect();
        if (\App\Support\TableCheck::exists('branches')) {
            $branches = Branch::where('clinic_id', $clinicId)->select('id', 'name')->get();
        }

        $selectedBranchId = ! empty($filters['branch_id']) && is_numeric($filters['branch_id'])
            ? (int) $filters['branch_id']
            : null;

        // 3. Base Appointment Query
        $apptQuery = Appointment::withoutGlobalScopes()->where('clinic_id', $clinicId);

        if ($selectedBranchId) {
            $apptQuery->where('branch_id', $selectedBranchId);
        }

        if ($startDate && $endDate) {
            $apptQuery->whereBetween('appointment_date', [$startDate->toDateString(), $endDate->toDateString()]);
        }

        $allPeriodAppointments = $apptQuery->with(['service', 'branch:id,name,name_en'])->get();
        $totalAppointments = $allPeriodAppointments->count();

        // 4. Operational KPIs & Status Counts
        $completedAppts = $allPeriodAppointments->where('status', 'completed');
        $completedCount = $completedAppts->count();

        $cancelledAppts = $allPeriodAppointments->filter(fn ($a) => in_array($a->status, ['cancelled', 'rejected'], true));
        $cancelledCount = $cancelledAppts->count();

        $noShowAppts = $allPeriodAppointments->where('status', 'no_show');
        $noShowCount = $noShowAppts->count();

        $confirmedAppts = $allPeriodAppointments->where('status', 'confirmed');
        $confirmedCount = $confirmedAppts->count();

        $pendingAppts = $allPeriodAppointments->where('status', 'pending');
        $pendingCount = $pendingAppts->count();

        $completionRate = $totalAppointments > 0 ? round(($completedCount / $totalAppointments) * 100, 1) : 0.0;
        $cancellationRate = $totalAppointments > 0 ? round(($cancelledCount / $totalAppointments) * 100, 1) : 0.0;
        $noShowRate = $totalAppointments > 0 ? round(($noShowCount / $totalAppointments) * 100, 1) : 0.0;
        $attendanceRate = $totalAppointments > 0 ? round((($completedCount + $confirmedCount) / $totalAppointments) * 100, 1) : 0.0;

        // 5. Telehealth vs In-Clinic Breakdown
        $telehealthAppts = $allPeriodAppointments->filter(
            fn ($a) => in_array($a->consultation_type, ['video', 'telehealth'], true)
        );
        $telehealthCount = $telehealthAppts->count();
        $inClinicCount = max(0, $totalAppointments - $telehealthCount);

        // 6. Peak Hours Analysis
        $peakHours = $this->calculatePeakHours($allPeriodAppointments);

        // 7. Peak Days Analysis
        $peakDays = $this->calculatePeakDays($allPeriodAppointments);

        // 8. Patient Retention & Growth (New vs. Returning)
        $patientRetention = $this->calculatePatientRetention($clinicId, $allPeriodAppointments, $startDate);

        // 9. Multi-Channel Revenue Breakdown
        $revenueData = $this->calculateRevenueBreakdown(
            $clinicId,
            $selectedBranchId,
            $startDate,
            $endDate,
            $allPeriodAppointments,
            $currencyUnit,
            $formatNumber
        );

        // 10. Top Performing Services
        $topServices = $this->calculateTopServices($allPeriodAppointments, $currencyUnit, $formatNumber);

        // 11. Branch Performance Comparison
        $branchPerformance = $this->calculateBranchPerformance(
            $clinicId,
            $branches,
            $allPeriodAppointments,
            $currencyUnit,
            $formatNumber
        );

        return [
            'period'               => $periodLabel,
            'selected_period'      => $periodKey,
            'start_date'           => $startDate ? $startDate->toDateString() : null,
            'end_date'             => $endDate ? $endDate->toDateString() : null,
            'branches_list'        => $branches->toArray(),
            'selected_branch_id'   => $selectedBranchId,
            'currency_unit'        => $currencyUnit,
            'kpis'                 => [
                'total_appointments'  => $totalAppointments,
                'completed_count'     => $completedCount,
                'completion_rate'     => $completionRate,
                'cancelled_count'     => $cancelledCount,
                'cancellation_rate'   => $cancellationRate,
                'no_show_count'       => $noShowCount,
                'no_show_rate'        => $noShowRate,
                'attendance_rate'     => $attendanceRate,
                'telehealth_count'    => $telehealthCount,
                'in_clinic_count'     => $inClinicCount,
                'pending_count'       => $pendingCount,
                'confirmed_count'     => $confirmedCount,
            ],
            'peak_hours'           => $peakHours,
            'peak_days'            => $peakDays,
            'patient_retention'    => $patientRetention,
            'revenue'              => $revenueData,
            'top_services'         => $topServices,
            'branch_performance'   => $branchPerformance,
        ];
    }

    /**
     * Resolve timeframe from filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{start_date: ?Carbon, end_date: ?Carbon, period_key: string, period_label: string}
     */
    protected function resolveTimeframe(array $filters): array
    {
        $period = (string) ($filters['period'] ?? 'this_month');
        $startDate = null;
        $endDate = null;
        $periodLabel = '';

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            try {
                $parsedStart = Carbon::createFromFormat('Y-m-d', (string) $filters['start_date'])->startOfDay();
                $parsedEnd = Carbon::createFromFormat('Y-m-d', (string) $filters['end_date'])->endOfDay();

                if ($parsedStart->lte($parsedEnd)) {
                    $startDate = $parsedStart;
                    $endDate = $parsedEnd;
                    $periodLabel = $startDate->locale(app()->getLocale())->translatedFormat('d M Y') . ' — ' . $endDate->locale(app()->getLocale())->translatedFormat('d M Y');
                    $period = 'custom';
                } else {
                    // Invalid range fallback to this_month
                    $startDate = Carbon::now()->startOfMonth();
                    $endDate = Carbon::now()->endOfMonth();
                    $periodLabel = $startDate->locale(app()->getLocale())->translatedFormat('F Y');
                    $period = 'this_month';
                }
            } catch (\Throwable $e) {
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $periodLabel = $startDate->locale(app()->getLocale())->translatedFormat('F Y');
                $period = 'this_month';
            }
        } else {
            switch ($period) {
                case 'today':
                    $startDate = Carbon::today()->startOfDay();
                    $endDate = Carbon::today()->endOfDay();
                    $periodLabel = __('اليوم (') . $startDate->locale(app()->getLocale())->translatedFormat('d F Y') . ')';
                    break;
                case 'this_week':
                    $startDate = Carbon::now()->startOfWeek(Carbon::SATURDAY);
                    $endDate = Carbon::now()->endOfWeek(Carbon::FRIDAY);
                    $periodLabel = __('الأسبوع الحالي (') . $startDate->locale(app()->getLocale())->translatedFormat('d M') . ' — ' . $endDate->locale(app()->getLocale())->translatedFormat('d M Y') . ')';
                    break;
                case 'last_month':
                    $startDate = Carbon::now()->subMonth()->startOfMonth();
                    $endDate = Carbon::now()->subMonth()->endOfMonth();
                    $periodLabel = __('الشهر السابق (') . $startDate->locale(app()->getLocale())->translatedFormat('F Y') . ')';
                    break;
                case 'this_year':
                    $startDate = Carbon::now()->startOfYear();
                    $endDate = Carbon::now()->endOfYear();
                    $periodLabel = __('العام الحالي (') . $startDate->format('Y') . ')';
                    break;
                case 'all':
                    $startDate = null;
                    $endDate = null;
                    $periodLabel = __('كافة الفترات المسجلة');
                    break;
                case 'this_month':
                default:
                    $period = 'this_month';
                    $startDate = Carbon::now()->startOfMonth();
                    $endDate = Carbon::now()->endOfMonth();
                    $periodLabel = __('الشهر الحالي (') . $startDate->locale(app()->getLocale())->translatedFormat('F Y') . ')';
                    break;
            }
        }

        return [
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'period_key'   => $period,
            'period_label' => $periodLabel,
        ];
    }

    /**
     * Compute distribution of appointments across timeslots.
     *
     * @param  Collection<int, Appointment>  $appointments
     * @return array<string, mixed>
     */
    protected function calculatePeakHours(Collection $appointments): array
    {
        $slots = [
            'morning'   => ['label' => __('الصباح (08:00 - 12:00)'), 'count' => 0, 'percentage' => 0.0, 'icon' => 'wb_sunny', 'color' => 'amber'],
            'afternoon' => ['label' => __('الظهيرة (12:00 - 16:00)'), 'count' => 0, 'percentage' => 0.0, 'icon' => 'light_mode', 'color' => 'sky'],
            'evening'   => ['label' => __('المساء (16:00 - 20:00)'), 'count' => 0, 'percentage' => 0.0, 'icon' => 'wb_twilight', 'color' => 'indigo'],
            'night'     => ['label' => __('السهرة (20:00 - 24:00)'), 'count' => 0, 'percentage' => 0.0, 'icon' => 'dark_mode', 'color' => 'purple'],
        ];

        $totalWithTime = 0;

        foreach ($appointments as $appt) {
            $timeStr = $appt->start_time;
            if (! $timeStr) {
                continue;
            }

            try {
                $time = Carbon::parse($timeStr);
                $hour = (int) $time->format('G');

                if ($hour >= 6 && $hour < 12) {
                    $slots['morning']['count']++;
                } elseif ($hour >= 12 && $hour < 16) {
                    $slots['afternoon']['count']++;
                } elseif ($hour >= 16 && $hour < 20) {
                    $slots['evening']['count']++;
                } else {
                    $slots['night']['count']++;
                }
                $totalWithTime++;
            } catch (\Throwable $e) {
                // Ignore unparseable time strings
            }
        }

        if ($totalWithTime > 0) {
            foreach ($slots as $k => $v) {
                $slots[$k]['percentage'] = round(($v['count'] / $totalWithTime) * 100, 1);
            }
        }

        $busiestSlotKey = 'morning';
        $maxCount = -1;
        foreach ($slots as $k => $v) {
            if ($v['count'] > $maxCount) {
                $maxCount = $v['count'];
                $busiestSlotKey = $k;
            }
        }

        return [
            'slots'             => $slots,
            'total_timed'       => $totalWithTime,
            'busiest_slot_key'  => $busiestSlotKey,
            'busiest_slot_label'=> $slots[$busiestSlotKey]['label'],
        ];
    }

    /**
     * Compute distribution of appointments across days of the week.
     *
     * @param  Collection<int, Appointment>  $appointments
     * @return array<string, mixed>
     */
    protected function calculatePeakDays(Collection $appointments): array
    {
        $days = [
            'saturday'  => ['label' => __('السبت'), 'day_number' => 6, 'count' => 0, 'percentage' => 0.0],
            'sunday'    => ['label' => __('الأحد'), 'day_number' => 0, 'count' => 0, 'percentage' => 0.0],
            'monday'    => ['label' => __('الاثنين'), 'day_number' => 1, 'count' => 0, 'percentage' => 0.0],
            'tuesday'   => ['label' => __('الثلاثاء'), 'day_number' => 2, 'count' => 0, 'percentage' => 0.0],
            'wednesday' => ['label' => __('الأربعاء'), 'day_number' => 3, 'count' => 0, 'percentage' => 0.0],
            'thursday'  => ['label' => __('الخميس'), 'day_number' => 4, 'count' => 0, 'percentage' => 0.0],
            'friday'    => ['label' => __('الجمعة'), 'day_number' => 5, 'count' => 0, 'percentage' => 0.0],
        ];

        $totalWithDate = 0;

        foreach ($appointments as $appt) {
            $date = $appt->appointment_date;
            if (! $date) {
                continue;
            }

            try {
                $cDate = $date instanceof Carbon ? $date : Carbon::parse($date);
                $dayOfWeek = $cDate->dayOfWeek; // 0 (Sunday) to 6 (Saturday)

                foreach ($days as $k => $info) {
                    if ($info['day_number'] === $dayOfWeek) {
                        $days[$k]['count']++;
                        $totalWithDate++;
                        break;
                    }
                }
            } catch (\Throwable $e) {}
        }

        if ($totalWithDate > 0) {
            foreach ($days as $k => $v) {
                $days[$k]['percentage'] = round(($v['count'] / $totalWithDate) * 100, 1);
            }
        }

        $busiestDayKey = 'saturday';
        $maxCount = -1;
        foreach ($days as $k => $v) {
            if ($v['count'] > $maxCount) {
                $maxCount = $v['count'];
                $busiestDayKey = $k;
            }
        }

        return [
            'days'             => $days,
            'total_dated'      => $totalWithDate,
            'busiest_day_key'  => $busiestDayKey,
            'busiest_day_label'=> $days[$busiestDayKey]['label'],
        ];
    }

    /**
     * Compute patient acquisition vs retention (New vs Returning).
     *
     * @param  int  $clinicId
     * @param  Collection<int, Appointment>  $appointments
     * @param  ?Carbon  $startDate
     * @return array<string, mixed>
     */
    protected function calculatePatientRetention(int $clinicId, Collection $appointments, ?Carbon $startDate): array
    {
        $patientIds = $appointments->pluck('patient_id')->filter()->unique()->values();
        $uniquePatientsCount = $patientIds->count();

        if ($uniquePatientsCount === 0) {
            return [
                'unique_patients'        => 0,
                'new_patients_count'     => 0,
                'new_patients_rate'      => 0.0,
                'returning_patients_count'=> 0,
                'returning_patients_rate'=> 0.0,
            ];
        }

        $newCount = 0;
        $returningCount = 0;

        // Check each patient's appointment history prior to startDate
        $priorThreshold = $startDate ? $startDate->toDateString() : null;

        foreach ($patientIds as $pid) {
            $hasPrior = false;
            if ($priorThreshold) {
                $hasPrior = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('patient_id', $pid)
                    ->where('appointment_date', '<', $priorThreshold)
                    ->exists();
            }

            if ($hasPrior) {
                $returningCount++;
            } else {
                $newCount++;
            }
        }

        $newRate = round(($newCount / $uniquePatientsCount) * 100, 1);
        $returningRate = round(($returningCount / $uniquePatientsCount) * 100, 1);

        return [
            'unique_patients'         => $uniquePatientsCount,
            'new_patients_count'      => $newCount,
            'new_patients_rate'       => $newRate,
            'returning_patients_count' => $returningCount,
            'returning_patients_rate' => $returningRate,
        ];
    }

    /**
     * Calculate multi-channel financial breakdown.
     *
     * @param  int  $clinicId
     * @param  ?int  $branchId
     * @param  ?Carbon  $startDate
     * @param  ?Carbon  $endDate
     * @param  Collection<int, Appointment>  $appointments
     * @param  string  $currencyUnit
     * @param  \Closure  $formatNumber
     * @return array<string, mixed>
     */
    protected function calculateRevenueBreakdown(
        int $clinicId,
        ?int $branchId,
        ?Carbon $startDate,
        ?Carbon $endDate,
        Collection $appointments,
        string $currencyUnit,
        \Closure $formatNumber
    ): array {
        // In-Clinic vs Telehealth Revenue from paid appointments
        $paidAppts = $appointments->filter(
            fn ($a) => in_array($a->payment_status, ['paid', 'completed'], true)
        );

        $inClinicRevenue = 0.0;
        $telehealthRevenue = 0.0;

        foreach ($paidAppts as $appt) {
            $amount = (float) ($appt->paid_amount ?? 0);
            if (in_array($appt->consultation_type, ['video', 'telehealth'], true)) {
                $telehealthRevenue += $amount;
            } else {
                $inClinicRevenue += $amount;
            }
        }

        $appointmentsRevenue = $inClinicRevenue + $telehealthRevenue;

        // Clinic Store Product Orders Revenue
        $storeRevenue = 0.0;
        $storeOrdersCount = 0;

        if (\App\Support\TableCheck::exists('clinic_store_orders')) {
            try {
                $orderQuery = StoreOrder::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where(function ($q) {
                        $q->whereIn('status', ['confirmed', 'preparing', 'shipping', 'delivered', 'completed'])
                          ->orWhere('payment_status', 'paid');
                    });

                if ($startDate && $endDate) {
                    $orderQuery->whereBetween('created_at', [$startDate, $endDate]);
                }

                $storeRevenue = (float) $orderQuery->sum('total');
                $storeOrdersCount = (int) $orderQuery->count();
            } catch (\Throwable $e) {}
        }

        $totalGrossRevenue = $appointmentsRevenue + $storeRevenue;

        return [
            'gross_total'         => $totalGrossRevenue,
            'gross_total_fmt'     => $formatNumber($totalGrossRevenue) . ' ' . $currencyUnit,
            'appointments_total'  => $appointmentsRevenue,
            'appointments_fmt'    => $formatNumber($appointmentsRevenue) . ' ' . $currencyUnit,
            'in_clinic_total'     => $inClinicRevenue,
            'in_clinic_fmt'       => $formatNumber($inClinicRevenue) . ' ' . $currencyUnit,
            'telehealth_total'    => $telehealthRevenue,
            'telehealth_fmt'      => $formatNumber($telehealthRevenue) . ' ' . $currencyUnit,
            'store_total'         => $storeRevenue,
            'store_fmt'           => $formatNumber($storeRevenue) . ' ' . $currencyUnit,
            'store_orders_count'  => $storeOrdersCount,
            'in_clinic_percent'   => $totalGrossRevenue > 0 ? round(($inClinicRevenue / $totalGrossRevenue) * 100, 1) : 0.0,
            'telehealth_percent'  => $totalGrossRevenue > 0 ? round(($telehealthRevenue / $totalGrossRevenue) * 100, 1) : 0.0,
            'store_percent'       => $totalGrossRevenue > 0 ? round(($storeRevenue / $totalGrossRevenue) * 100, 1) : 0.0,
        ];
    }

    /**
     * Compute top performing services.
     *
     * @param  Collection<int, Appointment>  $appointments
     * @param  string  $currencyUnit
     * @param  \Closure  $formatNumber
     * @return array<int, array<string, mixed>>
     */
    protected function calculateTopServices(Collection $appointments, string $currencyUnit, \Closure $formatNumber): array
    {
        $grouped = [];

        foreach ($appointments as $appt) {
            $serviceName = $appt->service?->title ?? $appt->service?->name ?? __('كشف طبي عام');
            $paid = in_array($appt->payment_status, ['paid', 'completed'], true) ? (float) ($appt->paid_amount ?? 0) : 0.0;

            if (! isset($grouped[$serviceName])) {
                $grouped[$serviceName] = [
                    'name'     => $serviceName,
                    'count'    => 0,
                    'revenue'  => 0.0,
                ];
            }

            $grouped[$serviceName]['count']++;
            $grouped[$serviceName]['revenue'] += $paid;
        }

        uasort($grouped, fn ($a, $b) => $b['count'] <=> $a['count']);

        $top = array_slice($grouped, 0, 5);

        return array_values(array_map(function ($item) use ($currencyUnit, $formatNumber) {
            return [
                'name'         => $item['name'],
                'count'        => $item['count'],
                'revenue'      => $item['revenue'],
                'revenue_fmt'  => $formatNumber($item['revenue']) . ' ' . $currencyUnit,
            ];
        }, $top));
    }

    /**
     * Compute workload and revenue per branch.
     *
     * @param  int  $clinicId
     * @param  Collection<int, Branch>  $branches
     * @param  Collection<int, Appointment>  $appointments
     * @param  string  $currencyUnit
     * @param  \Closure  $formatNumber
     * @return array<int, array<string, mixed>>
     */
    protected function calculateBranchPerformance(
        int $clinicId,
        Collection $branches,
        Collection $appointments,
        string $currencyUnit,
        \Closure $formatNumber
    ): array {
        $result = [];

        foreach ($branches as $branch) {
            $branchAppts = $appointments->where('branch_id', $branch->id);
            $totalCount = $branchAppts->count();
            $completedCount = $branchAppts->where('status', 'completed')->count();
            $completionRate = $totalCount > 0 ? round(($completedCount / $totalCount) * 100, 1) : 0.0;

            $paidSum = 0.0;
            foreach ($branchAppts as $ba) {
                if (in_array($ba->payment_status, ['paid', 'completed'], true)) {
                    $paidSum += (float) ($ba->paid_amount ?? 0);
                }
            }

            $result[] = [
                'id'              => $branch->id,
                'name'            => $branch->name,
                'total_count'     => $totalCount,
                'completed_count' => $completedCount,
                'completion_rate' => $completionRate,
                'revenue'         => $paidSum,
                'revenue_fmt'     => $formatNumber($paidSum) . ' ' . $currencyUnit,
            ];
        }

        return $result;
    }
}
