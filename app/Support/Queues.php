<?php

namespace App\Support;

/**
 * Queue names. Payments, OTP and booking messages stay on "default" (the supervisor
 * worker); push/broadcast jobs and heavy background work run on their own queues,
 * each with its own supervisor worker on the server, so neither can hold up a payment.
 */
final class Queues
{
    public const DEFAULT = 'default';

    public const NOTIFICATIONS = 'notifications';

    public const BACKGROUND = 'background';
}
