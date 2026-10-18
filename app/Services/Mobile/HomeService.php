<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
            ?? $request->query('doctor_id')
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
        $patient = auth('patient')->user() ?? auth()->user();

        // 3. Resolve Upcoming Appointment for the Patient in this Clinic
        $upcomingAppointment = null;
        if ($patient && $clinic) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('appointments')) {
                    $upcomingAppointment = Appointment::where('clinic_id', $clinic->id)
                        ->where('patient_id', $patient->id)
                        ->where('appointment_date', '>=', Carbon::today()->toDateString())
                        ->whereIn('status', ['confirmed', 'pending', 'scheduled'])
                        ->orderBy('appointment_date', 'asc')
                        ->orderBy('start_time', 'asc')
                        ->with(['branch', 'service'])
                        ->first();
                }
            } catch (\Throwable $e) {
            }
        }

        // 4. Resolve Branches for this Clinic
        $branches = collect();
        if ($clinic) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('branches')) {
                    $branches = Branch::where('clinic_id', $clinic->id)
                        ->where('status', 'active')
                        ->get();

                    // If clinic has no branches yet, get active branches as global fallback
                    if ($branches->isEmpty()) {
                        $branches = Branch::where('status', 'active')->take(2)->get();
                    }
                }
            } catch (\Throwable $e) {
            }

            // Graceful fallback sample branch if table is empty or missing
            if ($branches->isEmpty()) {
                $branches = collect([
                    (object) [
                        'id' => 1,
                        'name' => $clinic->name ? 'فرع '.$clinic->name : 'الفرع الرئيسي',
                        'address' => 'الفرع الرئيسي',
                        'working_days' => 'السبت إلى الخميس',
                        'working_hours' => '10:00 ص - 10:00 م',
                        'is_open' => true,
                    ],
                ]);
            }
        }

        // 5. Build Formatted Data Structure
        return [
            'clinic' => $clinic,
            'patient' => $patient,
            'upcomingAppointment' => $upcomingAppointment ? [
                'id' => $upcomingAppointment->id,
                'month' => Carbon::parse($upcomingAppointment->appointment_date)->translatedFormat('M'),
                'date' => Carbon::parse($upcomingAppointment->appointment_date)->format('d'),
                'type' => $upcomingAppointment->service?->name ?? 'كشف استشاري ومتابعة',
                'doctor' => $clinic?->doctor_name ? 'مع '.$clinic->doctor_name : 'كشف حضوري بالعيادة',
                'time' => Carbon::parse($upcomingAppointment->start_time)->translatedFormat('h:i A'),
                'branch' => $upcomingAppointment->branch?->name ?? 'الفرع الرئيسي',
                'status' => $upcomingAppointment->status === 'confirmed' ? 'مؤكد' : 'قيد المراجعة',
                'prep' => $upcomingAppointment->notes ?? 'يرجى الحضور قبل الموعد بـ 10 دقائق',
            ] : null,
            'branches' => $branches->map(function ($b) {
                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'address' => $b->address ?? 'شارع رئيسي',
                    'working_days' => 'السبت إلى الخميس',
                    'working_hours' => '10:00 ص - 10:00 م',
                    'is_open' => true,
                ];
            })->toArray(),
        ];
    }
}
