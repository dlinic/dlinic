<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\Patient\Models\Prescription;

class HomeService
{
    /**
     * Resolve active clinic and its comprehensive dynamic dashboard feed.
     *
     * @return array<string, mixed>
     */
    public function getHomeData(Request $request): array
    {
        // 1. Resolve Active Clinic Context
        $activeClinicId = $request->query('clinic_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);

        $clinic = null;
        if ($activeClinicId) {
            $clinic = Clinic::where('id', $activeClinicId)->where('status', 'active')->first();
        }

        // Fallback: Default to first active clinic only in dedicated white_label mode
        if (! $clinic && config('clinicapps.app_mode', 'aggregator') === 'white_label') {
            $clinic = Clinic::where('status', 'active')->first();
        }

        // 2. Resolve Authenticated Patient
        /** @var Patient|null $patient */
        $patient = auth('patient')->user();

        // 3. Resolve Upcoming Appointment for the Patient in this Clinic
        $upcomingAppointment = null;
        if ($patient && $clinic) {
            try {
                if (Schema::hasTable('appointments')) {
                    $upcomingAppointment = Appointment::where('clinic_id', $clinic->id)
                        ->where('patient_id', $patient->id)
                        ->where(function ($query) {
                            $query->where('appointment_date', '>', Carbon::today()->toDateString())
                                ->orWhere(function ($today) {
                                    $today->where('appointment_date', Carbon::today()->toDateString())
                                        ->where('start_time', '>=', Carbon::now()->format('H:i:s'));
                                });
                        })
                        ->whereIn('status', ['confirmed', 'pending', 'scheduled'])
                        ->orderBy('appointment_date', 'asc')
                        ->orderBy('start_time', 'asc')
                        ->with(['branch', 'service', 'doctor'])
                        ->first();
                }
            } catch (\Throwable $e) {
            }
        }

        // 4. Resolve real branch schedules for this clinic.
        $branches = collect();
        $branchSchedules = collect();
        if ($clinic) {
            try {
                if (Schema::hasTable('branches')) {
                    $branches = Branch::where('clinic_id', $clinic->id)
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->get();
                }
                if (Schema::hasTable('schedules')) {
                    $branchSchedules = Schedule::where('clinic_id', $clinic->id)
                        ->whereIn('branch_id', $branches->pluck('id'))
                        ->where('is_active', true)
                        ->orderBy('start_time')
                        ->get()
                        ->groupBy('branch_id');
                }
            } catch (\Throwable) {
                $branchSchedules = collect();
            }
        }

        $notes = $patient && is_array($patient->notes) ? $patient->notes : [];
        $healthTip = collect($notes['care_instructions'] ?? [])
            ->filter(fn ($instruction) => is_array($instruction) && ! empty($instruction['description']))
            ->last();
        $readings = collect($notes['blood_pressure_readings'] ?? [])
            ->filter(fn ($reading) => is_array($reading) && (isset($reading['systolic']) || isset($reading['diastolic']) || isset($reading['heart_rate'])));
        $latestReading = $readings->last() ?? [];
        $bloodPressure = isset($latestReading['systolic'], $latestReading['diastolic'])
            ? $latestReading['systolic'].'/'.$latestReading['diastolic']
            : 'غير مسجل';
        $heartRate = isset($latestReading['heart_rate']) ? $latestReading['heart_rate'].' bpm' : 'غير مسجل';
        $readingStatus = ! empty($notes['demo_data_notice']) ? 'تجريبي' : ($readings->isNotEmpty() ? 'مسجل' : 'غير مسجل');

        $prescriptionCount = 0;
        try {
            if ($patient && Schema::hasTable('prescriptions')) {
                $prescriptionCount = Prescription::where('clinic_id', $clinic?->id)
                    ->where('patient_id', $patient->id)
                    ->count();
            }
        } catch (\Throwable) {
            $prescriptionCount = 0;
        }

        // 5. Resolve In-App Hero Banners
        $banners = collect();
        try {
            if (Schema::hasTable('in_app_banners')) {
                $banners = \App\Models\InAppBanner::active()
                    ->forClinic($clinic?->id)
                    ->ordered()
                    ->get();
            }
        } catch (\Throwable $e) {
        }

        // 6. Build Formatted Data Structure
        return [
            'clinic' => $clinic,
            'patient' => $patient,
            'patientAvatar' => $notes['avatar_url'] ?? asset('images/default-avatar.svg'),
            'banners' => $banners,
            'healthSummary' => ! empty($notes['demo_data_notice'])
                ? $notes['demo_data_notice']
                : 'ملخص البيانات المسجلة في ملفك لدى العيادة.',
            'bloodPressure' => $bloodPressure,
            'heartRate' => $heartRate,
            'readingStatus' => $readingStatus,
            'prescriptionCount' => $prescriptionCount,
            'labReportCount' => $patient && Schema::hasTable('lab_reports')
                ? $patient->labReports()->count()
                : 0,
            'healthTip' => $healthTip,
            'followUpStatus' => $upcomingAppointment ? 'لديك موعد قادم' : 'لا يوجد موعد قادم',
            'upcomingAppointment' => $upcomingAppointment ? [
                'id' => $upcomingAppointment->id,
                'month' => Carbon::parse($upcomingAppointment->appointment_date)->translatedFormat('M'),
                'date' => Carbon::parse($upcomingAppointment->appointment_date)->format('d'),
                'type' => $upcomingAppointment->service?->name ?? 'كشف استشاري ومتابعة',
                'doctor' => $upcomingAppointment->doctor?->name
                    ? 'مع '.$upcomingAppointment->doctor->name
                    : ($clinic?->doctor_name ? 'مع '.$clinic->doctor_name : 'كشف حضوري بالعيادة'),
                'time' => Carbon::parse($upcomingAppointment->start_time)->translatedFormat('h:i A'),
                'branch' => $upcomingAppointment->branch?->name ?? 'الفرع الرئيسي',
                'status' => $upcomingAppointment->status === 'confirmed' ? 'مؤكد' : 'قيد المراجعة',
                'prep' => $upcomingAppointment->notes ?? 'يرجى الحضور قبل الموعد بـ 10 دقائق',
            ] : null,
            'branches' => $branches->map(function ($b) use ($branchSchedules) {
                $schedules = $branchSchedules->get($b->id, collect());
                $dayNames = [
                    'saturday' => 'السبت', 'sunday' => 'الأحد', 'monday' => 'الاثنين',
                    'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس', 'friday' => 'الجمعة',
                ];
                $scheduledDays = $schedules->pluck('day_of_week')->map(fn ($day) => strtolower((string) $day))->unique();
                $days = collect($dayNames)->filter(fn ($name, $key) => $scheduledDays->contains($key))->implode('، ');
                $todayKey = strtolower(Carbon::now()->format('l'));
                $todaySchedules = $schedules->filter(fn ($schedule) => strtolower($schedule->day_of_week) === $todayKey);
                $now = Carbon::now()->format('H:i:s');
                $timeRanges = $schedules
                    ->map(fn ($schedule) => [$schedule->start_time, $schedule->end_time])
                    ->unique(fn ($range) => $range[0].'-'.$range[1])
                    ->sortBy(fn ($range) => $range[0]);
                $formattedRanges = $timeRanges->map(fn ($range) =>
                    Carbon::parse($range[0])->locale('ar')->translatedFormat('g:i A').' - '.
                    Carbon::parse($range[1])->locale('ar')->translatedFormat('g:i A')
                );

                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'address' => $b->address,
                    'working_days' => $days ?: 'المواعيد غير مسجلة',
                    'working_hours' => $formattedRanges->isNotEmpty()
                        ? $formattedRanges->implode('، ')
                        : 'غير مسجلة',
                    'is_open' => $todaySchedules->contains(fn ($schedule) => $now >= $schedule->start_time && $now < $schedule->end_time),
                ];
            })->toArray(),
        ];
    }
}
