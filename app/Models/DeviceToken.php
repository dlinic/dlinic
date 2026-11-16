<?php

namespace App\Models;

/**
 * Backward compatibility alias for DeviceToken.
 * The canonical model has been moved to Modules\Notification\Models\DeviceToken.
 */
class DeviceToken extends \Modules\Notification\Models\DeviceToken
{
    use \App\Models\Concerns\UsesLegacyFactory;
}
