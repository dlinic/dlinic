<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\Schedule;
use App\Models\ScheduleException;
use Carbon\Carbon;

class BookingService
{
    /**
     * Get available clinic branches for booking (Localized to Egypt).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableBranches(?int $clinicId = null): array
    {
        try {
            $query = Branch::where('status', 'active');
            if ($clinicId) {
                $query->where('clinic_id', $clinicId);
            }
            $dbBranches = $query->get();
            if ($dbBranches->isEmpty() && $clinicId) {
                $dbBranches = Branch::where('status', 'active')->get();
            }
            if ($dbBranches->isNotEmpty()) {
                return $dbBranches->map(function ($b, $index) {
                    $city = str_contains($b->address ?? '', 'الجيزة') ? 'الجيزة' : (str_contains($b->address ?? '', 'الإسكندرية') ? 'الإسكندرية' : 'القاهرة');

                    return [
                        'id' => (string) $b->id,
                        'name' => $b->name,
                        'city' => $city,
                        'tag' => $b->name,
                        'address' => $b->address ?? 'شارع رئيسي',
                        'icon' => $index === 0 ? 'apartment' : ($index === 1 ? 'domain' : 'location_city'),
                        'phone' => $b->phone ?? '19XXX',
                        'landline' => $b->phone ?? '+20 2 2500 0000',
                        'whatsapp' => $b->phone ?? '+20 100 000 0000',
                        'lat' => 30.0444,
                        'lng' => 31.2357,
                        'type' => $index === 0 ? 'primary' : 'secondary',
                        'is_available' => true,
                        'working_days' => 'يومياً (السبت إلى الخميس)',
                        'working_hours' => '10:00 ص - 10:00 م',
                    ];
                })->toArray();
            }
        } catch (\Throwable) {
            // Fallback to static if table not accessible
        }

        return [
            [
                'id' => '1',
                'name' => 'فرع مدينة نصر',
                'city' => 'القاهرة',
                'tag' => 'الفرع الرئيسي • القاهرة',
                'address' => 'شارع الطيران بجوار مستشفى الجولف، مدينة نصر، القاهرة',
                'icon' => 'apartment',
                'phone' => '19XXX',
                'landline' => '+20 2 2260 0000',
                'whatsapp' => '+20 100 000 0000',
                'lat' => 30.0561,
                'lng' => 31.3301,
                'type' => 'primary',
                'is_available' => true,
                'working_days' => 'السبت إلى الخميس',
                'working_hours' => '10:00 ص - 10:00 م',
            ],
            [
                'id' => 'lauran',
                'name' => 'فرع لوران',
                'city' => 'الإسكندرية',
                'tag' => 'فرع الإسكندرية 2',
                'address' => 'طريق الحرية، لوران، الإسكندرية',
                'icon' => 'domain',
                'phone' => null,
                'landline' => '+20 3 580 0000',
                'whatsapp' => '+20 101 000 0000',
                'lat' => 31.2483,
                'lng' => 29.9774,
                'type' => 'primary',
                'is_available' => true,
                'working_days' => 'الأحد، الأربعاء، الجمعة',
                'working_hours' => '10:00 ص - 10:00 م',
            ],
            [
                'id' => 'maadi',
                'name' => 'فرع المعادي',
                'city' => 'القاهرة',
                'tag' => 'فرع القاهرة',
                'address' => 'شارع النصر، المعادي، القاهرة',
                'icon' => 'location_city',
                'phone' => '19XXX',
                'landline' => '+20 2 2500 0000',
                'whatsapp' => '+20 102 000 0000',
                'lat' => 29.9602,
                'lng' => 31.2569,
                'type' => 'primary',
                'is_available' => true,
                'working_days' => 'السبت إلى الأربعاء',
                'working_hours' => '04:00 م - 09:00 م',
            ],
        ];
    }

    /**
     * Get available specialized medical services & consultations.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableServices(?int $clinicId = null): array
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('services')) {
                $query = \Illuminate\Support\Facades\DB::table('services')->where('is_active', 1);
                if ($clinicId) {
                    $query->where('clinic_id', $clinicId);
                }
                $dbServices = $query->get();
                if ($dbServices->isEmpty() && $clinicId) {
                    $dbServices = \Illuminate\Support\Facades\DB::table('services')->where('is_active', 1)->get();
                }
                if ($dbServices->isNotEmpty()) {
                    return $dbServices->map(function ($s, $index) {
                        return [
                            'id' => (string) $s->id,
                            'slug' => 'service-'.$s->id,
                            'title' => $s->title,
                            'description' => $s->title.' - تشخيص دقيق وفحص سريري معتمد',
                            'duration' => '25 دقيقة',
                            'price' => (float) $s->price,
                            'price_formatted' => number_format((float) $s->price).' ج.م',
                            'icon' => $index === 0 ? 'stethoscope' : ($index === 1 ? 'vital_signs' : 'medical_services'),
                            'badge' => $index === 0 ? 'الأكثر طلباً' : null,
                            'type' => 'primary',
                        ];
                    })->toArray();
                }
            }
        } catch (\Throwable) {
        }

        return [
            [
                'id' => '1',
                'slug' => 'clinical-checkup',
                'title' => 'كشف عيادة واستشارة أولى',
                'description' => 'تشخيص سريري شامل وفحص نبض وضغط وتخطيط مبدئي',
                'duration' => '20 دقيقة',
                'price' => 450,
                'price_formatted' => '450 ج.م',
                'icon' => 'stethoscope',
                'badge' => 'الأكثر طلباً',
                'type' => 'primary',
            ],
            [
                'id' => '2',
                'slug' => 'cardiac-consultation',
                'title' => 'استشارة قلبية شاملة',
                'description' => 'مراجعة التاريخ المرضي والتحاليل وبناء خطة علاجية مخصصة',
                'duration' => '25 دقيقة',
                'price' => 500,
                'price_formatted' => '500 ج.م',
                'icon' => 'cardiology',
                'badge' => null,
                'type' => 'primary',
            ],
            [
                'id' => '3',
                'slug' => 'ecg',
                'title' => 'تخطيط القلب (ECG)',
                'description' => 'فحص دقيق لكهرباء ونبضات القلب بالأجهزة المتطورة',
                'duration' => '15 دقيقة',
                'price' => 350,
                'price_formatted' => '350 ج.م',
                'icon' => 'monitor_heart',
                'badge' => 'فحص دقيق',
                'type' => 'primary',
            ],
            [
                'id' => '4',
                'slug' => 'stress-test',
                'title' => 'اختبار المجهود للقلب',
                'description' => 'تقييم كفاءة القلب والشرايين التاجية أثناء الجهد البدني',
                'duration' => '30 دقيقة',
                'price' => 750,
                'price_formatted' => '750 ج.م',
                'icon' => 'directions_run',
                'badge' => 'فحص متقدم',
                'type' => 'primary',
            ],
            [
                'id' => '5',
                'slug' => 'telehealth',
                'title' => 'استشارة عن بُعد (فيديو كول)',
                'description' => 'جلسة استشارة ومتابعة مباشرة عبر الفيديو كول من المنزل',
                'duration' => '20 دقيقة',
                'price' => 350,
                'price_formatted' => '350 ج.م',
                'icon' => 'videocam',
                'badge' => 'أونلاين',
                'type' => 'accent',
            ],
        ];
    }

    /**
     * Generate calendar days based on clinic booking window and working schedules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUpcomingDates(?int $daysCount = null, ?int $branchId = null, ?int $doctorId = null): array
    {
        $dates = [];
        $today = Carbon::today();

        $clinicId = null;
        if ($branchId) {
            $clinicId = Branch::where('id', $branchId)->value('clinic_id');
        }
        $clinicId ??= Clinic::value('id');

        $setting = null;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('clinic_appointment_settings')) {
                $setting = $clinicId ? ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;
            }
        } catch (\Throwable) {
        }
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;

        $totalDays = $daysCount ?? ($bookingWindowDays ?? 14);

        $dayIntMap = [
            0 => 'sunday',
            1 => 'monday',
            2 => 'tuesday',
            3 => 'wednesday',
            4 => 'thursday',
            5 => 'friday',
            6 => 'saturday',
        ];

        // Fetch active days from schedules filtered by branch and doctor if provided
        $scheduleQuery = Schedule::withoutGlobalScopes()
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        if ($doctorId) {
            $doctorSchedulesCount = (clone $scheduleQuery)->where('clinic_staff_id', $doctorId)->count();
            if ($doctorSchedulesCount > 0) {
                $scheduleQuery->where('clinic_staff_id', $doctorId);
            }
        }

        $activeDays = $scheduleQuery
            ->pluck('day_of_week')
            ->map(function ($d) use ($dayIntMap) {
                if (is_numeric($d)) {
                    return $dayIntMap[(int) $d] ?? (string) $d;
                }

                return strtolower(trim((string) $d));
            })
            ->unique()
            ->values()
            ->toArray();

        // Resilient fallback: If schedules are not configured or empty, default to standard clinic working days (Saturday to Thursday)
        if (empty($activeDays)) {
            $activeDays = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];
        }

        $arabicDays = [
            'Saturday' => 'السبت',
            'Sunday' => 'الأحد',
            'Monday' => 'الإثنين',
            'Tuesday' => 'الثلاثاء',
            'Wednesday' => 'الأربعاء',
            'Thursday' => 'الخميس',
            'Friday' => 'الجمعة',
        ];

        $arabicMonths = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];

        // Exceptions in range
        $startDate = $today->toDateString();
        $endDate = (clone $today)->addDays($totalDays)->toDateString();
        $exceptions = ScheduleException::withoutGlobalScopes()
            ->where('is_closed', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->keyBy(fn ($e) => is_string($e->date) ? $e->date : $e->date->format('Y-m-d'));

        for ($i = 0; $i < $totalDays; $i++) {
            $current = (clone $today)->addDays($i);
            $dateStr = $current->format('Y-m-d');
            $dayNameEnglish = $current->format('l');
            $dayOfWeekArabic = $arabicDays[$dayNameEnglish] ?? $dayNameEnglish;
            $monthArabic = $arabicMonths[(int) $current->format('n')] ?? $current->format('M');

            $isToday = ($i === 0);
            $isTomorrow = ($i === 1);

            $label = $isToday ? 'اليوم' : ($isTomorrow ? 'غداً' : $dayOfWeekArabic);

            $isWithinWindow = ($bookingWindowDays === null) || ($i <= $bookingWindowDays);
            $isRegularWorkDay = in_array(strtolower($dayNameEnglish), $activeDays, true);

            $isExceptionClosed = $exceptions->has($dateStr);
            $isWorkingDay = $isRegularWorkDay && ! $isExceptionClosed;
            $isAvailable = $isWithinWindow && $isWorkingDay;

            $statusText = '';
            if (! $isWithinWindow) {
                $statusText = 'خارج نافذة الحجز المسبق';
            } elseif ($isExceptionClosed) {
                $statusText = $exceptions->get($dateStr)->reason ?? 'إجازة استثنائية';
            } elseif (! $isRegularWorkDay) {
                $statusText = 'عطلة أسبوعية';
            } else {
                $statusText = 'متاح للحجز';
            }

            $dates[] = [
                'date_string' => $dateStr,
                'day_number' => $current->format('d'),
                'day_name' => $dayOfWeekArabic,
                'month_name' => $monthArabic,
                'label' => $label,
                'is_today' => $isToday,
                'is_tomorrow' => $isTomorrow,
                'is_working_day' => $isWorkingDay,
                'is_within_window' => $isWithinWindow,
                'is_available' => $isAvailable,
                'status_text' => $statusText,
            ];
        }

        return $dates;
    }

    /**
     * Get realistic time slots partitioned into Morning & Evening, or working hours for FIFO.
     *
     * @return array<string, mixed>
     */
    public function getTimeSlots(?string $date = null, string|int|null $branchId = null, ?int $doctorId = null): array
    {
        try {
            $targetDate = $date ?: Carbon::tomorrow()->toDateString();
            $numericBranchId = is_numeric($branchId) ? (int) $branchId : null;

            $branch = null;
            if ($numericBranchId) {
                $branch = Branch::find($numericBranchId);
            }
            if (! $branch) {
                $branch = Branch::first();
            }

            if ($branch) {
                $clinicId = (int) $branch->clinic_id;
                if (! $doctorId) {
                    $doctor = \App\Models\ClinicStaff::where('clinic_id', $clinicId)->where('staff_type', 'doctor')->first()
                        ?? \App\Models\ClinicStaff::where('staff_type', 'doctor')->first();
                    $doctorId = $doctor ? (int) $doctor->id : 1;
                }

                $setting = null;
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_appointment_settings')) {
                    $setting = $clinicId ? ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;
                }

                // Check whether time slot booking is enabled:
                // 1) From ClinicAppointmentSetting if specified.
                // 2) Otherwise check if schedules have a valid slot_duration > 0.
                $hasSlotDuration = Schedule::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->where('is_active', true)
                    ->where('slot_duration', '>', 0)
                    ->exists();

                $isTimeSlotEnabled = ($setting && $setting->is_time_slot_enabled !== null)
                    ? (bool) $setting->is_time_slot_enabled
                    : $hasSlotDuration;

                // Compute working hours text from schedule for this specific day
                $dayName = strtolower(date('l', strtotime($targetDate)));
                $daySchedules = Schedule::withoutGlobalScopes()
                    ->where('branch_id', $branch->id)
                    ->where('is_active', true)
                    ->where('day_of_week', $dayName)
                    ->get();

                $workingHoursText = '10:00 ص - 10:00 م';
                if ($daySchedules->isNotEmpty()) {
                    $minStart = $daySchedules->min('start_time');
                    $maxEnd = $daySchedules->max('end_time');
                    if ($minStart && $maxEnd) {
                        $startFormatted = date('h:i A', strtotime($minStart));
                        $endFormatted = date('h:i A', strtotime($maxEnd));
                        $workingHoursText = 'من '.$startFormatted.' إلى '.$endFormatted;
                        $workingHoursText = str_replace(['AM', 'PM'], ['ص', 'م'], $workingHoursText);
                    }
                }

                $slotService = app(\App\Services\Schedule\SlotGenerationService::class);
                $res = $slotService->generateSlots((int) $branch->id, $doctorId, $targetDate, $clinicId);

                if (! $isTimeSlotEnabled) {
                    return [
                        'is_time_slot_enabled' => false,
                        'booking_mode' => 'fifo',
                        'working_hours' => $workingHoursText,
                        'morning' => [],
                        'evening' => [],
                        'shifts' => $res['data']['shifts'] ?? [],
                    ];
                }

                $morning = collect($res['data']['morning'] ?? [])->map(fn ($s) => [
                    'time' => $s['time'] ?? $s['start_time'],
                    'value' => $s['start_time'],
                    'is_available' => (bool) ($s['is_available'] ?? true),
                ])->values()->all();

                $evening = collect($res['data']['evening'] ?? [])->map(fn ($s) => [
                    'time' => $s['time'] ?? $s['start_time'],
                    'value' => $s['start_time'],
                    'is_available' => (bool) ($s['is_available'] ?? true),
                ])->values()->all();

                return [
                    'is_time_slot_enabled' => true,
                    'booking_mode' => 'time_slots',
                    'working_hours' => $workingHoursText,
                    'morning' => $morning,
                    'evening' => $evening,
                ];
            }
        } catch (\Throwable) {
            // fallback
        }

        return [
            'is_time_slot_enabled' => true,
            'booking_mode' => 'time_slots',
            'working_hours' => '04:00 م - 10:00 م',
            'morning' => [],
            'evening' => [
                ['time' => '04:00 م', 'value' => '16:00:00', 'is_available' => true],
                ['time' => '04:30 م', 'value' => '16:30:00', 'is_available' => true],
                ['time' => '05:00 م', 'value' => '17:00:00', 'is_available' => true],
                ['time' => '05:30 م', 'value' => '17:30:00', 'is_available' => true],
                ['time' => '06:00 م', 'value' => '18:00:00', 'is_available' => true],
                ['time' => '06:30 م', 'value' => '18:30:00', 'is_available' => true],
                ['time' => '07:00 م', 'value' => '19:00:00', 'is_available' => true],
                ['time' => '07:30 م', 'value' => '19:30:00', 'is_available' => true],
                ['time' => '08:00 م', 'value' => '20:00:00', 'is_available' => true],
                ['time' => '08:30 م', 'value' => '20:30:00', 'is_available' => true],
                ['time' => '09:00 م', 'value' => '21:00:00', 'is_available' => true],
                ['time' => '09:30 م', 'value' => '21:30:00', 'is_available' => true],
            ],
        ];
    }

    /**
     * Process and record a confirmed booking.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function processBooking(array $data): array
    {
        // Find service details
        $services = collect($this->getAvailableServices());
        $selectedService = $services->firstWhere('id', $data['service_id'] ?? '') ?? $services->first();

        // Find branch details
        $branches = collect($this->getAvailableBranches());
        $selectedBranch = $branches->firstWhere('id', $data['branch_id'] ?? '') ?? $branches->first();

        // Resolve numeric branch ID from database
        $branch = null;
        if (! empty($data['branch_id']) && is_numeric($data['branch_id'])) {
            $branch = Branch::find((int) $data['branch_id']);
        } else {
            $branch = Branch::where('name', 'like', '%'.($selectedBranch['name'] ?? 'مدينة نصر').'%')->first()
                ?? Branch::first();
        }
        $branchId = $branch ? (int) $branch->id : 1;

        // Parse time to H:i
        $timeRaw = $data['appointment_time'] ?? '10:00';
        $startTime = '10:00';
        if (preg_match('/(\d{1,2}):(\d{2})/', (string) $timeRaw, $matches)) {
            $h = (int) $matches[1];
            $m = $matches[2];
            if (str_contains((string) $timeRaw, 'م') || str_contains((string) $timeRaw, 'PM')) {
                if ($h < 12) {
                    $h += 12;
                }
            } elseif (str_contains((string) $timeRaw, 'ص') || str_contains((string) $timeRaw, 'AM')) {
                if ($h === 12) {
                    $h = 0;
                }
            }
            $startTime = sprintf('%02d:%s', $h, $m);
        }

        $appointmentService = app(\App\Services\Booking\AppointmentService::class);
        $user = auth('patient')->user() ?? request()->user();

        $result = $appointmentService->bookAppointment([
            'branch_id' => $branchId,
            'appointment_date' => $data['appointment_date'] ?? Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => $startTime,
            'service_id' => $data['service_id'] ?? 'clinical-checkup',
            'consultation_type' => ($data['service_id'] ?? null) === 'telehealth' ? 'video_call' : 'in_clinic',
            'patient_name' => $data['patient_name'] ?? 'مريض العيادة',
            'patient_phone' => $data['patient_phone'] ?? '01000000000',
            'notes' => $data['notes'] ?? null,
        ], $user);

        if (isset($result['success']) && $result['success'] === false) {
            abort(response()->json([
                'status' => 'error',
                'message' => $result['message'] ?? 'فشل تأكيد الحجز',
            ], 422));
        }

        $bookingCode = $result['booking_code'] ?? ($result['data']['booking_code'] ?? ('APT-'.random_int(10000, 99999)));
        $appointmentId = isset($result['data']['id']) ? $result['data']['id'] : (isset($result['data']->id) ? $result['data']->id : null);

        return [
            'success' => true,
            'booking_code' => $bookingCode,
            'appointment_id' => $appointmentId,
            'patient_name' => $data['patient_name'] ?? 'مريض العيادة',
            'patient_phone' => $data['patient_phone'] ?? '',
            'branch' => $selectedBranch,
            'service' => $selectedService,
            'appointment_date' => $data['appointment_date'] ?? Carbon::tomorrow()->format('Y-m-d'),
            'appointment_time' => $data['appointment_time'] ?? '05:00 م',
            'notes' => $data['notes'] ?? null,
            'status' => 'confirmed',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }
}
