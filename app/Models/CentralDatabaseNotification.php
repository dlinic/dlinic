<?php

namespace App\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Laravel's database notifications, read and written on the central connection.
 *
 * The `notifications` table only exists in the central database, but staff and
 * patient models live on the tenant connection, so the stock relation looked for
 * the table in the clinic database (SQLSTATE 42S02 on the panel's notifications
 * screen).
 */
class CentralDatabaseNotification extends DatabaseNotification
{
    use BelongsToCentral;
}
