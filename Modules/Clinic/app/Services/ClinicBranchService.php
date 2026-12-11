<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\Appointment\Models\Schedule;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicBranchService
{
    public const WEEK_DAYS = [
        'saturday'  => 'السبت',
        'sunday'    => 'الأحد',
        'monday'    => 'الإثنين',
        'tuesday'   => 'الثلاثاء',
        'wednesday' => 'الأربعاء',
        'thursday'  => 'الخميس',
        'friday'    => 'الجمعة',
    ];
    /**
     * Verify user authorization for accessing the given clinic workspace.
     *
     * @throws ValidationException
     */
    public function authorizeClinicAccess(?Authenticatable $user, int $clinicId): void
    {
        if (!$user) {
            return;
        }

        if (method_exists($user, 'currentAccessToken')) {
            $token = $user->currentAccessToken();
            if ($token) {
                $clinicAbilities = collect($token->abilities ?? [])
                    ->filter(fn($ability) => str_starts_with($ability, 'clinic:'));

                if ($clinicAbilities->isNotEmpty()) {
                    $allowedClinicIds = $clinicAbilities
                        ->map(fn($ability) => (int) str_replace('clinic:', '', $ability))
                        ->all();

                    if (!in_array($clinicId, $allowedClinicIds, true)) {
                        throw ValidationException::withMessages([
                            'clinic_id' => [__('هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (Workspace مختلف).')],
                        ]);
                    }
                } elseif (!empty($user->clinic_id) && (int) $user->clinic_id !== $clinicId) {
                    throw ValidationException::withMessages([
                        'clinic_id' => [__('هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (العيادة لا تتطابق مع حساب المستخدم).')],
                    ]);
                }
            }
        }
    }

    /**
     * Get active branches for a specific clinic.
     */
    public function getActiveBranches(int $clinicId): Collection
    {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        return Branch::where('clinic_id', $clinicId)
            ->where('status', 'active')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Get active branches for patient booking with their active schedules.
     */
    public function getActiveBranchesForPatient(int $clinicId, ?int $doctorId = null): Collection
    {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        return Branch::where('clinic_id', $clinicId)
            ->where('status', 'active')
            ->with(['schedules' => function ($q) use ($doctorId) {
                $q->where('is_active', true);
                if ($doctorId) {
                    $q->where(function ($sub) use ($doctorId) {
                        $sub->where('clinic_staff_id', $doctorId)
                            ->orWhereNull('clinic_staff_id');
                    });
                }
                $q->orderBy('start_time', 'asc');
            }])
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Get a specific branch for a clinic.
     */
    public function getBranch(int $clinicId, int $branchId): ?Branch
    {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        return Branch::where('clinic_id', $clinicId)
            ->where('id', $branchId)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Create a new branch for the clinic.
     */
    public function createBranch(int $clinicId, array $data, ?Authenticatable $user = null): Branch
    {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        $branch = Branch::create([
            'clinic_id'       => $clinicId,
            'name'            => $data['name'],
            'name_en'         => \App\Support\LocalizationSanitizer::nullableString($data['name_en'] ?? null),
            'phone'           => $data['phone'] ?? null,
            'address'         => $data['address'],
            'address_en'      => \App\Support\LocalizationSanitizer::nullableString($data['address_en'] ?? null),
            'google_maps_url' => $data['google_maps_url'] ?? null,
            'latitude'        => isset($data['latitude']) && $data['latitude'] !== '' ? $data['latitude'] : null,
            'longitude'       => isset($data['longitude']) && $data['longitude'] !== '' ? $data['longitude'] : null,
            'status'          => $data['status'] ?? 'active',
        ]);

        // Attach creator to the new branch if they are clinic staff
        if ($user && ($user instanceof \Modules\Clinic\Models\ClinicStaff || $user instanceof \Modules\Clinic\Models\ClinicStaff)) {
            $branch->staff()->syncWithoutDetaching([$user->id]);
        }

        // Always attach the clinic's doctor(s) to the new branch
        $doctorIds = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->pluck('id')
            ->toArray();

        if (!empty($doctorIds)) {
            $branch->staff()->syncWithoutDetaching($doctorIds);
        }

        return $branch;
    }

    /**
     * Get all active branches with their weekly schedules formatted for tabs display.
     */
    public function getBranchesWithSchedules(int $clinicId, ?int $doctorId = null): array
    {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        $branches = Branch::where('clinic_id', $clinicId)
            ->where('status', 'active')
            ->orderBy('id', 'asc')
            ->get();

        if ($doctorId === null) {
            $doctorStaff = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinicId)
                ->where('staff_type', 'doctor')
                ->first();
            $doctorId = $doctorStaff?->id;
        }

        $result = [];

        foreach ($branches as $branch) {
            $schedulesQuery = Schedule::where('branch_id', $branch->id)
                ->where('clinic_id', $clinicId);

            if ($doctorId) {
                $schedulesQuery->where(function ($q) use ($doctorId) {
                    $q->where('clinic_staff_id', $doctorId)
                      ->orWhereNull('clinic_staff_id');
                });
            }

            $schedules = $schedulesQuery->orderBy('start_time', 'asc')->get();

            $firstSchedule = $schedules->first();
            $defaultSlotDuration = $firstSchedule?->slot_duration ?? 20;
            $maxDailyCapacity = $schedules->max('capacity') ?: 16;

            $workingDays = [];
            foreach (self::WEEK_DAYS as $dayKey => $dayArabic) {
                $daySchedule = $schedules->first(fn($s) => strtolower((string)$s->day_of_week) === $dayKey);
                // Every active shift of the day (a day can have a morning and an evening shift).
                $dayShifts = $schedules
                    ->filter(fn($s) => strtolower((string) $s->day_of_week) === $dayKey && $s->is_active)
                    ->sortBy('start_time')
                    ->map(fn($s) => [
                        'id'            => $s->id,
                        'start_time'    => substr((string) $s->start_time, 0, 5),
                        'end_time'      => substr((string) $s->end_time, 0, 5),
                        'from'          => $this->formatTimeArabic((string) $s->start_time),
                        'to'            => $this->formatTimeArabic((string) $s->end_time),
                        'slot_duration' => (int) $s->slot_duration,
                        'capacity'      => $s->capacity !== null ? (int) $s->capacity : null,
                    ])
                    ->values()
                    ->all();
                if ($dayShifts !== [] && (! $daySchedule || ! $daySchedule->is_active)) {
                    // The first row of the day may be switched off while another shift is on.
                    $daySchedule = $schedules->firstWhere('id', $dayShifts[0]['id']);
                }

                if ($daySchedule && $daySchedule->is_active) {
                    $workingDays[] = [
                        'day'           => $dayArabic,
                        'day_key'       => $dayKey,
                        'is_open'       => true,
                        'from'          => $this->formatTimeArabic((string) $daySchedule->start_time),
                        'to'            => $this->formatTimeArabic((string) $daySchedule->end_time),
                        'start_time'    => (string) $daySchedule->start_time,
                        'end_time'      => (string) $daySchedule->end_time,
                        'slot_duration' => (int) $daySchedule->slot_duration,
                        'capacity'      => (int) ($daySchedule->capacity ?? $maxDailyCapacity),
                        'slots'         => (int) ($daySchedule->capacity ?? $maxDailyCapacity),
                        'shifts'        => $dayShifts,
                    ];
                } else {
                    $workingDays[] = [
                        'day'           => $dayArabic,
                        'day_key'       => $dayKey,
                        'is_open'       => false,
                        'from'          => '-',
                        'to'            => '-',
                        'start_time'    => null,
                        'end_time'      => null,
                        'slot_duration' => $defaultSlotDuration,
                        'capacity'      => 0,
                        'slots'         => 0,
                        'shifts'        => [],
                    ];
                }
            }

            $result[] = [
                'id'                    => $branch->id,
                'name'                  => $branch->name,
                'name_en'               => $branch->name_en,
                'phone'                 => $branch->phone,
                'address'               => $branch->address,
                'address_en'            => $branch->address_en,
                'google_maps_url'       => $branch->google_maps_url,
                'latitude'              => $branch->latitude !== null ? (float) $branch->latitude : null,
                'longitude'             => $branch->longitude !== null ? (float) $branch->longitude : null,
                'status'                => $branch->status,
                'is_active'             => $branch->status === 'active',
                'slot_duration'         => "{$defaultSlotDuration} دقيقة",
                'slot_duration_minutes' => $defaultSlotDuration,
                'slots_per_day'         => $maxDailyCapacity,
                'working_days'          => $workingDays,
            ];
        }

        return $result;
    }

    /**
     * Update the weekly schedule for a specific branch.
     */
    public function updateBranchSchedule(int $clinicId, int $branchId, array $data, ?int $doctorId = null): array
    {
        if ($clinicId) {
            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
            } catch (\Throwable $e) {}
        }

        $branch = Branch::where('id', $branchId)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$branch) {
            throw ValidationException::withMessages([
                'branch_id' => [__('الفرع المحدد غير موجود أو لا ينتمي لهذه العيادة.')],
            ]);
        }

        if ($doctorId === null) {
            $doctorStaff = \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinicId)
                ->where('staff_type', 'doctor')
                ->first();
            $doctorId = $doctorStaff?->id;
        }

        $defaultSlotDuration = $data['slot_duration'] ?? 20;
        $workingDays = $data['working_days'] ?? [];

        $arabicToEnglishDays = [
            'السبت'     => 'saturday',
            'الأحد'     => 'sunday',
            'الاحد'     => 'sunday',
            'الإثنين'   => 'monday',
            'الاثنين'   => 'monday',
            'الثلاثاء'  => 'tuesday',
            'الأربعاء'  => 'wednesday',
            'الاربعاء'  => 'wednesday',
            'الخميس'    => 'thursday',
            'الجمعة'    => 'friday',
        ];

        DB::transaction(function () use ($clinicId, $branchId, $doctorId, $workingDays, $defaultSlotDuration, $arabicToEnglishDays, $data) {
            foreach ($workingDays as $dayItem) {
                $rawDay = trim(strtolower((string) $dayItem['day']));
                $dayKey = $arabicToEnglishDays[$rawDay] ?? $rawDay;

                if (!array_key_exists($dayKey, self::WEEK_DAYS)) {
                    continue;
                }

                $isOpen = (bool) ($dayItem['is_open'] ?? false);
                $startTime = !empty($dayItem['start_time']) ? date('H:i:s', strtotime($dayItem['start_time'])) : '17:00:00';
                $endTime   = !empty($dayItem['end_time']) ? date('H:i:s', strtotime($dayItem['end_time'])) : '22:00:00';
                $existing = Schedule::where('clinic_id', $clinicId)
                    ->where('branch_id', $branchId)
                    ->where('clinic_staff_id', $doctorId)
                    ->where('day_of_week', $dayKey)
                    ->orderBy('start_time')
                    ->first();

                // Slot length and capacity change only when sent; otherwise the shift keeps its own.
                $slotDuration = isset($dayItem['slot_duration']) || isset($data['slot_duration']) || ! $existing
                    ? (int) ($dayItem['slot_duration'] ?? $defaultSlotDuration)
                    : (int) $existing->slot_duration;
                $capacity = isset($dayItem['capacity'])
                    ? (int) $dayItem['capacity']
                    : ($existing ? $existing->capacity : 16);

                $values = [
                    'slot_duration' => $slotDuration,
                    'capacity'      => $capacity,
                    'is_active'     => $isOpen,
                ];
                // A closed day keeps its hours, so opening it again brings them back.
                if ($isOpen || ! $existing) {
                    $values['start_time'] = $startTime;
                    $values['end_time'] = $endTime;
                }

                if ($existing) {
                    $existing->update($values);
                } else {
                    Schedule::create($values + [
                        'clinic_id'       => $clinicId,
                        'branch_id'       => $branchId,
                        'clinic_staff_id' => $doctorId,
                        'day_of_week'     => $dayKey,
                    ]);
                }
            }
        });

        return $this->getBranchesWithSchedules($clinicId, $doctorId);
    }

    /**
     * Format 24h time string into Arabic 12h format (e.g. 17:00 -> 05:00 م).
     */
    public function formatTimeArabic(string $time): string
    {
        $timestamp = strtotime($time);
        if (!$timestamp) {
            return $time;
        }

        $formatted = date('h:i', $timestamp);
        $meridiem = date('A', $timestamp) === 'PM' ? 'م' : 'ص';

        return "{$formatted} {$meridiem}";
    }
}

