<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Support\TableCheck;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Models\MobilePatientNotification;

/**
 * A patient notification that points at something deleted (a video, story, prescription, lab
 * report, question, appointment or refill request) only leads to an empty page, so it goes
 * away with the thing itself. prune() also clears the ones left from before this existed.
 */
class StaleNotificationCleaner
{
    /** reference_type => the model it points at (the base class; App\Models\* extend these). */
    public const REFERENCES = [
        'clinic_video' => \Modules\ClinicVideo\Models\ClinicVideo::class,
        'story' => \Modules\ClinicVideo\Models\Story::class,
        'prescription' => \Modules\Patient\Models\Prescription::class,
        'lab_report' => \Modules\Patient\Models\LabReport::class,
        'qa_question' => \Modules\Patient\Models\QaQuestion::class,
        'appointment' => \Modules\Appointment\Models\Appointment::class,
        'medication_refill_request' => \Modules\Patient\Models\MedicationRefillRequest::class,
    ];

    /** Staff (doctor/secretary) notifications name the item in their data under these keys. */
    public const STAFF_KEYS = [
        'qa_question' => 'question_id',
        'appointment' => 'appointment_id',
    ];

    /** Delete an item's notifications as soon as the item is deleted. */
    public static function listen(): void
    {
        foreach (self::REFERENCES as $type => $baseClass) {
            $classes = [$baseClass];
            $appClass = 'App\\Models\\'.class_basename($baseClass);
            if (class_exists($appClass) && is_subclass_of($appClass, $baseClass)) {
                $classes[] = $appClass;
            }
            foreach ($classes as $class) {
                Event::listen('eloquent.deleted: '.$class, static function (Model $model) use ($type): void {
                    $clinicId = $model->getAttribute('clinic_id');
                    app(self::class)->forItem($type, (int) $model->getKey(), $clinicId !== null ? (int) $clinicId : null);
                });
            }
        }
    }

    public function forItem(string $type, int $id, ?int $clinicId = null): int
    {
        if ($id <= 0) {
            return 0;
        }

        try {
            // Doctor notifications sit in one table for all clinics: only touch this item's clinic.
            $removed = $clinicId !== null ? $this->forStaffItem($type, [$id], $clinicId) : 0;
            if (! TableCheck::exists('mobile_patient_notifications')) {
                return $removed;
            }

            return $removed + MobilePatientNotification::withoutGlobalScopes()
                ->where('reference_type', $type)
                ->where('reference_id', $id)
                ->when($clinicId !== null, fn ($q) => $q->where('clinic_id', $clinicId))
                ->delete();
        } catch (\Throwable $e) {
            Log::warning('Could not remove notifications of a deleted item', ['type' => $type, 'id' => $id, 'error' => $e->getMessage()]);

            return 0;
        }
    }

    /** Remove every notification whose item no longer exists (current database). */
    public function prune(): int
    {
        if (! TableCheck::exists('mobile_patient_notifications')) {
            return 0;
        }

        $removed = 0;
        foreach (self::REFERENCES as $type => $class) {
            $table = (new $class)->getTable();
            if (! TableCheck::exists($table)) {
                continue;
            }

            MobilePatientNotification::withoutGlobalScopes()
                ->where('reference_type', $type)
                ->whereNotNull('reference_id')
                ->select('reference_id')->distinct()
                ->pluck('reference_id')
                ->chunk(500)
                ->each(function ($ids) use ($type, $class, &$removed): void {
                    $existing = $class::withoutGlobalScopes()->whereIn('id', $ids->all())->pluck('id')->all();
                    $gone = array_values(array_diff($ids->map(fn ($id) => (int) $id)->all(), array_map('intval', $existing)));
                    if ($gone !== []) {
                        $removed += MobilePatientNotification::withoutGlobalScopes()
                            ->where('reference_type', $type)->whereIn('reference_id', $gone)->delete();
                    }
                });
        }

        return $removed + $this->pruneOldContentNotifications() + $this->pruneStaff();
    }

    /** @param  array<int, int>  $ids */
    private function forStaffItem(string $type, array $ids, int $clinicId): int
    {
        $key = self::STAFF_KEYS[$type] ?? null;
        if ($key === null || $ids === [] || ! \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            return 0;
        }

        return \Illuminate\Notifications\DatabaseNotification::query()
            ->where('data->clinic_id', $clinicId)
            ->whereIn('data->'.$key, $ids)
            ->delete();
    }

    private function pruneStaff(): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            return 0;
        }

        $removed = 0;
        foreach (self::STAFF_KEYS as $type => $key) {
            $class = self::REFERENCES[$type];
            if (! TableCheck::exists((new $class)->getTable())) {
                continue;
            }
            // Only clinics whose items live in this database; another database may hold the rest.
            $hostedClinics = array_map('intval', $class::withoutGlobalScopes()->distinct()->pluck('clinic_id')->filter()->all());
            if ($hostedClinics === []) {
                continue;
            }

            $byClinic = [];
            \Illuminate\Notifications\DatabaseNotification::query()
                ->whereNotNull('data->'.$key)
                ->whereIn('data->clinic_id', $hostedClinics)
                ->pluck('data')
                ->each(function ($data) use ($key, &$byClinic): void {
                    $data = is_array($data) ? $data : (json_decode((string) $data, true) ?: []);
                    $id = (int) ($data[$key] ?? 0);
                    $clinic = (int) ($data['clinic_id'] ?? 0);
                    if ($id > 0 && $clinic > 0) {
                        $byClinic[$clinic][$id] = $id;
                    }
                });

            foreach ($byClinic as $clinicId => $ids) {
                foreach (array_chunk(array_values($ids), 500) as $chunk) {
                    $existing = array_map('intval', $class::withoutGlobalScopes()->whereIn('id', $chunk)->pluck('id')->all());
                    $gone = array_values(array_diff($chunk, $existing));
                    if ($gone !== []) {
                        $removed += $this->forStaffItem($type, $gone, (int) $clinicId);
                    }
                }
            }
        }

        return $removed;
    }

    /**
     * Video and story notifications made before they carried the item's id: a video one names
     * the video in its link; a story one is gone once its clinic has no story left at all.
     */
    private function pruneOldContentNotifications(): int
    {
        $removed = 0;
        $videoClass = self::REFERENCES['clinic_video'];
        $storyClass = self::REFERENCES['story'];

        MobilePatientNotification::withoutGlobalScopes()
            ->where('reference_type', 'clinic_video')->whereNull('reference_id')
            ->get(['id', 'action_url'])
            ->each(function ($notification) use ($videoClass, &$removed): void {
                if (preg_match('/[?&]video=(\d+)/', (string) $notification->action_url, $m)
                    && ! $videoClass::withoutGlobalScopes()->whereKey((int) $m[1])->exists()) {
                    $removed += MobilePatientNotification::withoutGlobalScopes()->whereKey($notification->id)->delete();
                }
            });

        if (TableCheck::exists((new $storyClass)->getTable())) {
            $clinicsWithStories = $storyClass::withoutGlobalScopes()->distinct()->pluck('clinic_id')->map(fn ($id) => (int) $id)->all();
            $removed += MobilePatientNotification::withoutGlobalScopes()
                ->where('reference_type', 'story')->whereNull('reference_id')
                ->when($clinicsWithStories !== [], fn ($q) => $q->whereNotIn('clinic_id', $clinicsWithStories))
                ->delete();
        }

        return $removed;
    }
}
