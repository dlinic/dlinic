<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Appointment\Models\Appointment;

/**
 * A patient booked at reception who has no app account gets the booking details and the app
 * link by SMS or WhatsApp (they receive no push). Off until a provider is connected:
 * services.booking_message.enabled.
 */
class SendBookingMessageToPatientJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [60];

    /** The clinic id picks the clinic's database, so a clinic with its own database reads the right booking. */
    public function __construct(public int $appointmentId, public ?int $clinicId = null) {}

    /** Queue the message after the booking is saved, only when messages are switched on. */
    public static function dispatchForNoAppPatient(int $appointmentId, ?int $clinicId = null): void
    {
        if (! config('services.booking_message.enabled')) {
            return;
        }

        static::dispatch($appointmentId, $clinicId)->afterCommit();
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new \App\Jobs\Middleware\SetTenantContext()];
    }

    public static function messageFor(Appointment $appointment): string
    {
        $clinicName = (string) ($appointment->clinic?->name ?? '');
        $date = $appointment->appointment_date ? $appointment->appointment_date->format('Y-m-d') : '';
        $time = $appointment->start_time ? \Carbon\Carbon::parse((string) $appointment->start_time)->format('h:i A') : '';
        $link = (string) config('services.booking_message.app_link');

        return trim("مرحباً {$appointment->patient?->name}، تم تسجيل حجزك في {$clinicName} يوم {$date} الساعة {$time} (رقم الحجز {$appointment->booking_code}). "
            ."حمّل تطبيق Dlinic بنفس رقم هاتفك لتتابع دورك وروشتاتك: {$link}");
    }

    public function handle(): void
    {
        if (! config('services.booking_message.enabled')) {
            return;
        }

        $appointment = Appointment::withoutGlobalScopes()->with(['patient', 'clinic'])
            ->when($this->clinicId, fn ($q) => $q->where('clinic_id', $this->clinicId))
            ->find($this->appointmentId);
        $patient = $appointment?->patient;
        // Only for a patient with no app account; account holders get the in-app notification.
        if (! $patient || $patient->global_profile_id || trim((string) $patient->phone) === '') {
            return;
        }

        // One message per booking: a second dispatch, or a retry after the worker stopped mid-send,
        // finds the mark and sends nothing (Cache::add is atomic, so two workers can't both pass).
        $sentKey = 'booking-message-sent:'.(int) $appointment->clinic_id.':'.$appointment->id;
        if (! \Illuminate\Support\Facades\Cache::add($sentKey, true, now()->addDays(30))) {
            return;
        }

        try {
            $sent = app(\App\Services\OtpSenderService::class)->sendMessage(
                (string) $patient->phone,
                self::messageFor($appointment),
                (string) config('services.booking_message.channel', 'sms')
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Cache::forget($sentKey);
            throw $e;
        }
        if (! $sent) {
            \Illuminate\Support\Facades\Cache::forget($sentKey);
            // Nothing went out: fail so the queue tries again ($tries); the last failure is logged.
            throw new \RuntimeException('Booking message to a no-app patient was not sent (appointment '.$this->appointmentId.').');
        }
    }
}
