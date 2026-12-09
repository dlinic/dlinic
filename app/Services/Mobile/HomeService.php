<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Clinic\Models\Branch;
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
        $clinic = null;
        if (config('tenancy.mode') === 'dedicated') {
            $slug = config('tenancy.dedicated_clinic_slug');
            if (is_string($slug) && $slug !== '') {
                $clinic = Clinic::where('slug', $slug)->where('status', 'active')->first();
            }
        } else {
            $activeClinicId = $request->query('clinic_id')
                ?? session('active_clinic_id')
                ?? $request->cookie('active_clinic_id')
                ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);
            if ($activeClinicId) {
                $clinic = Clinic::where('id', $activeClinicId)->where('status', 'active')->first();
            }
            if (! $clinic && config('clinicapps.app_mode', 'aggregator') === 'white_label') {
                $clinic = Clinic::where('status', 'active')->first();
            }
        }

        // 2. Resolve Authenticated Patient
        /** @var Patient|null $patient */
        $patient = auth('patient')->user();

        // 3. Resolve Upcoming Appointment for the Patient in this Clinic
        $upcomingAppointment = null;
        $upcomingAppointmentUnavailable = false;
        if ($patient && $clinic) {
            try {
                if (\App\Support\TableCheck::exists('appointments')) {
                    $upcomingAppointment = Appointment::where('clinic_id', $clinic->id)
                        ->where('patient_id', $patient->id)
                        ->where(function ($query) {
                            $query->where('appointment_date', '>', Carbon::today()->toDateString())
                                ->orWhere(function ($today) {
                                    $today->where('appointment_date', Carbon::today()->toDateString())
                                        ->where('start_time', '>=', Carbon::now()->format('H:i:s'));
                                });
                        })
                        ->whereIn('status', ['confirmed', 'pending', 'scheduled', 'rescheduled'])
                        ->orderBy('appointment_date', 'asc')
                        ->orderBy('start_time', 'asc')
                        ->with(['branch', 'service', 'doctor'])
                        ->first();
                } else {
                    $upcomingAppointmentUnavailable = true;
                }
            } catch (\Throwable $e) {
                $upcomingAppointmentUnavailable = true;
            }
        }

        // Bookings the patient paid part of (a deposit, or a move to a pricier
        // service): the home screen tells them what is still owed.
        $balances = [];
        if ($patient && $clinic) {
            try {
                $balances = Appointment::where('clinic_id', $clinic->id)
                    ->where('patient_id', $patient->id)
                    ->where('payment_status', 'partial_paid')
                    ->where('remaining_amount', '>', 0)
                    ->whereIn('status', ['confirmed', 'pending', 'scheduled', 'rescheduled'])
                    ->where('appointment_date', '>=', Carbon::today()->toDateString())
                    ->orderBy('appointment_date')
                    ->orderBy('start_time')
                    ->with('service')
                    ->get()
                    ->map(fn ($a) => [
                        'id' => $a->id,
                        'bookingCode' => $a->booking_code,
                        'service' => $a->service?->localized('title') ?: __('mobile.home.appointment_type_default'),
                        'date' => Carbon::parse($a->appointment_date)->translatedFormat('j M'),
                        'paid' => round((float) $a->paid_amount, 2),
                        'remaining' => round((float) $a->remaining_amount, 2),
                        'isDeposit' => $a->deposit_amount !== null,
                    ])
                    ->all();
            } catch (\Throwable) {
                $balances = [];
            }
        }

        $appointmentPreparation = __('mobile.home.appointment_prep_default');
        if ($upcomingAppointment && $clinic) {
            try {
                $instructions = $clinic->appointmentSetting?->localized('preparation_instructions')
                    ?? ClinicAppointmentSetting::defaultPreparationInstructions();
                $appointmentPreparation = $this->formatPreparationInstructions($instructions)
                    ?: __('mobile.home.appointment_prep_default');
            } catch (\Throwable $e) {
                $appointmentPreparation = $this->formatPreparationInstructions(
                    ClinicAppointmentSetting::defaultPreparationInstructions()
                ) ?: __('mobile.home.appointment_prep_default');
            }
        }

        // 4. Resolve real branch schedules for this clinic.
        $branches = collect();
        $branchSchedules = collect();
        $branchesUnavailable = false;
        $branchSchedulesUnavailable = false;
        if ($clinic) {
            try {
                if (\App\Support\TableCheck::exists('branches')) {
                    $branches = Branch::where('clinic_id', $clinic->id)
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->get();
                } else {
                    $branchesUnavailable = true;
                }
                if (\App\Support\TableCheck::exists('schedules')) {
                    $branchSchedules = Schedule::where('clinic_id', $clinic->id)
                        ->whereIn('branch_id', $branches->pluck('id'))
                        ->where('is_active', true)
                        ->orderBy('start_time')
                        ->get()
                        ->groupBy('branch_id');
                } elseif ($branches->isNotEmpty()) {
                    $branchSchedulesUnavailable = true;
                }
            } catch (\Throwable $e) {
                $branchesUnavailable = true;
                $branchSchedulesUnavailable = true;
                $branches = collect();
                $branchSchedules = collect();
            }
        }

        $notes = $patient && is_array($patient->notes) ? $patient->notes : [];
        $healthTip = collect($notes['care_instructions'] ?? [])
            ->map(fn ($instruction) => $this->localizeCareInstruction($instruction))
            ->filter(fn ($instruction) => is_array($instruction) && ! empty($instruction['description']))
            ->last();
        $readings = collect($notes['blood_pressure_readings'] ?? [])
            ->filter(fn ($reading) => is_array($reading) && (isset($reading['systolic']) || isset($reading['diastolic']) || isset($reading['heart_rate'])));
        $latestReading = $readings->last() ?? [];
        $bloodPressure = isset($latestReading['systolic'], $latestReading['diastolic'])
            ? $latestReading['systolic'].'/'.$latestReading['diastolic']
            : __('mobile.backend.common.not_recorded');
        $heartRate = isset($latestReading['heart_rate']) ? $latestReading['heart_rate'].' bpm' : __('mobile.backend.common.not_recorded');
        $readingStatus = ! empty($notes['demo_data_notice'])
            ? __('mobile.backend.home.bp_demo')
            : ($readings->isNotEmpty() ? __('mobile.backend.common.recorded') : __('mobile.backend.common.not_recorded'));

        $prescriptionCount = 0;
        $prescriptionCountUnavailable = false;
        if ($patient) {
            try {
                if (\App\Support\TableCheck::exists('prescriptions')) {
                    $prescriptionCount = Prescription::where('clinic_id', $clinic?->id)
                        ->where('patient_id', $patient->id)
                        ->count();
                } else {
                    $prescriptionCountUnavailable = true;
                }
            } catch (\Throwable $e) {
                $prescriptionCountUnavailable = true;
            }
        }

        $labReportCount = 0;
        $labReportCountUnavailable = false;
        if ($patient) {
            try {
                if (\App\Support\TableCheck::exists('lab_reports')) {
                    $labReportCount = $patient->labReports()->count();
                } else {
                    $labReportCountUnavailable = true;
                }
            } catch (\Throwable $e) {
                $labReportCountUnavailable = true;
            }
        }

        // 5. Resolve In-App Hero Banners
        $banners = collect();
        try {
            if (\App\Support\TableCheck::exists('in_app_banners')) {
                $banners = \App\Models\InAppBanner::active()
                    ->forClinic($clinic?->id)
                    ->ordered()
                    ->get()
                    ->map(fn ($banner) => [
                        'id' => $banner->id,
                        'title' => $banner->localized('title'),
                        'subtitle' => $banner->localized('subtitle'),
                        'badge_text' => $banner->localized('badge_text'),
                        'background_color' => $banner->background_color,
                        'image_path' => $banner->image_path,
                        'image_url' => $banner->image_url,
                        'safe_link_url' => $banner->safe_link_url,
                    ])
                    ->values();
            }
        } catch (\Throwable $e) {
        }

        // 6. Build Formatted Data Structure
        return [
            'clinic' => $clinic,
            'clinic_name' => $clinic?->localized('name'),
            'doctor_name' => $clinic?->localized('doctor_name'),
            'patient' => $patient,
            'patientAvatar' => $notes['avatar_url'] ?? asset('images/default-avatar.svg'),
            'banners' => $banners,
            'healthSummary' => ! empty($notes['demo_data_notice'])
                ? $notes['demo_data_notice']
                : __('mobile.backend.home.summary_default'),
            'bloodPressure' => $bloodPressure,
            'heartRate' => $heartRate,
            'readingStatus' => $readingStatus,
            'prescriptionCount' => $prescriptionCount,
            'prescriptionCountUnavailable' => $prescriptionCountUnavailable,
            'labReportCount' => $labReportCount,
            'labReportCountUnavailable' => $labReportCountUnavailable,
            'healthTip' => $healthTip,
            'followUpStatus' => $upcomingAppointment
                ? __('mobile.home.has_upcoming_appointment')
                : ($upcomingAppointmentUnavailable ? __('mobile.home.appointment_unavailable') : __('mobile.home.no_upcoming_appointment')),
            'upcomingAppointment' => $upcomingAppointment ? [
                'id' => $upcomingAppointment->id,
                'bookingCode' => $upcomingAppointment->booking_code,
                'month' => Carbon::parse($upcomingAppointment->appointment_date)->translatedFormat('M'),
                'date' => Carbon::parse($upcomingAppointment->appointment_date)->format('d'),
                'type' => $upcomingAppointment->service?->localized('title') ?: __('mobile.home.appointment_type_default'),
                'doctor' => $upcomingAppointment->doctor?->localized('name')
                    ? __('mobile.home.appointment_with_doctor', ['doctor' => $upcomingAppointment->doctor->localized('name')])
                    : ($clinic?->localized('doctor_name')
                        ? __('mobile.home.appointment_with_doctor', ['doctor' => $clinic->localized('doctor_name')])
                        : __('mobile.home.clinic_visit')),
                'time' => Carbon::parse($upcomingAppointment->start_time)->translatedFormat('h:i A'),
                'branch' => $upcomingAppointment->branch?->localized('name') ?: __('mobile.home.branch_default'),
                'mapHref' => $this->buildMapHref($upcomingAppointment->branch),
                'status' => in_array($upcomingAppointment->status, ['confirmed', 'scheduled', 'rescheduled'], true)
                    ? __('mobile.home.appointment_confirmed')
                    : __('mobile.home.appointment_pending'),
                'prep' => $appointmentPreparation,
            ] : null,
            'upcomingAppointmentUnavailable' => $upcomingAppointmentUnavailable,
            'balances' => $balances,
            'branchesUnavailable' => $branchesUnavailable,
            'branchSchedulesUnavailable' => $branchSchedulesUnavailable,
            'branches' => $branches->map(function ($b) use ($branchSchedules) {
                $schedules = $branchSchedules->get($b->id, collect());
                $dayNames = [
                    'saturday' => __('mobile.backend.booking.days.saturday'),
                    'sunday' => __('mobile.backend.booking.days.sunday'),
                    'monday' => __('mobile.backend.booking.days.monday'),
                    'tuesday' => __('mobile.backend.booking.days.tuesday'),
                    'wednesday' => __('mobile.backend.booking.days.wednesday'),
                    'thursday' => __('mobile.backend.booking.days.thursday'),
                    'friday' => __('mobile.backend.booking.days.friday'),
                ];
                $scheduledDays = $schedules->pluck('day_of_week')->map(fn ($day) => strtolower((string) $day))->unique();
                $delimiter = app()->getLocale() === 'ar' ? '، ' : ', ';
                $days = collect($dayNames)->filter(fn ($name, $key) => $scheduledDays->contains($key))->implode($delimiter);
                $todayKey = strtolower(Carbon::now()->format('l'));
                $todaySchedules = $schedules->filter(fn ($schedule) => strtolower($schedule->day_of_week) === $todayKey);
                $now = Carbon::now()->format('H:i:s');
                $timeRanges = $schedules
                    ->map(fn ($schedule) => [$schedule->start_time, $schedule->end_time])
                    ->unique(fn ($range) => $range[0].'-'.$range[1])
                    ->sortBy(fn ($range) => $range[0]);
                $locale = app()->getLocale();
                $formattedRanges = $timeRanges->map(fn ($range) => Carbon::parse($range[0])->locale($locale)->translatedFormat('g:i A').' - '.
                    Carbon::parse($range[1])->locale($locale)->translatedFormat('g:i A')
                );

                return [
                    'id' => $b->id,
                    'name' => $b->localized('name'),
                    'address' => $b->localized('address'),
                    'working_days' => $days ?: __('mobile.backend.home.working_days_unrecorded'),
                    'working_hours' => $formattedRanges->isNotEmpty()
                        ? $formattedRanges->implode($delimiter)
                        : __('mobile.backend.common.not_recorded_fem'),
                    'is_open' => $todaySchedules->contains(fn ($schedule) => $now >= $schedule->start_time && $now < $schedule->end_time),
                ];
            })->toArray(),
        ];
    }

    private function buildMapHref(?Branch $branch): ?string
    {
        if (! $branch) {
            return null;
        }

        $configuredUrl = trim((string) $branch->google_maps_url);
        if ($configuredUrl !== '' && filter_var($configuredUrl, FILTER_VALIDATE_URL)) {
            $parts = parse_url($configuredUrl);
            $host = strtolower((string) ($parts['host'] ?? ''));
            $allowedHosts = ['google.com', 'www.google.com', 'maps.google.com', 'maps.app.goo.gl'];
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $hasCredentials = isset($parts['user']) || isset($parts['pass']);
            $port = $parts['port'] ?? null;
            if (
                $scheme === 'https'
                && ! $hasCredentials
                && ($port === null || $port === 443)
                && in_array($host, $allowedHosts, true)
            ) {
                return $configuredUrl;
            }
        }

        if (is_numeric($branch->latitude) && is_numeric($branch->longitude)) {
            $location = $branch->latitude.','.$branch->longitude;
        } else {
            $location = trim((string) $branch->address);
        }

        return $location !== ''
            ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($location)
            : null;
    }

    /**
     * Resolve English care-instruction fields while falling back to the Arabic base values.
     */
    private function localizeCareInstruction(mixed $instruction): mixed
    {
        if (! is_array($instruction) || app()->getLocale() !== 'en') {
            return $instruction;
        }

        foreach (['title', 'summary', 'description', 'category'] as $attribute) {
            $english = $instruction[$attribute.'_en'] ?? null;
            if (is_string($english) && trim($english) !== '') {
                $instruction[$attribute] = trim($english);
            }
        }

        $englishTips = $instruction['tips_en'] ?? null;
        if (is_array($englishTips) && $englishTips !== []) {
            $tips = array_values(array_filter(
                $englishTips,
                static fn ($tip): bool => is_string($tip) && trim($tip) !== ''
            ));

            if ($tips !== []) {
                $instruction['tips'] = $tips;
            }
        }

        return $instruction;
    }

    /**
     * Keep patient-facing preparation content separate from private appointment notes.
     */
    private function formatPreparationInstructions(mixed $instructions): ?string
    {
        if (is_string($instructions)) {
            $text = trim($instructions);

            return $text !== '' ? mb_substr($text, 0, 500) : null;
        }

        if (! is_array($instructions)) {
            return null;
        }

        $items = collect($instructions['items'] ?? [])
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->take(3)
            ->map(fn ($item) => trim($item));

        if (is_string($instructions['notes'] ?? null) && trim($instructions['notes']) !== '') {
            $items->push(trim($instructions['notes']));
        }

        $text = $items->implode(' ');

        return $text !== '' ? mb_substr($text, 0, 500) : null;
    }
}
