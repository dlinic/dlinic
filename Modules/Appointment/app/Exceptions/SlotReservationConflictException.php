<?php

declare(strict_types=1);

namespace Modules\Appointment\Exceptions;

/**
 * Thrown inside a booking transaction when the new time was taken at the same moment, so the
 * whole change rolls back instead of committing a half-moved (double-booked) appointment.
 */
class SlotReservationConflictException extends \RuntimeException
{
}
