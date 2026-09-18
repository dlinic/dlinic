<?php

declare(strict_types=1);

namespace App\Services;

use Modules\Notification\Services\PushNotificationService as BasePushNotificationService;

/**
 * PushNotificationService (Backward Compatibility Shim)
 * -----------------------------------------------------
 * The canonical implementation is now located in Modules\Notification\Services\PushNotificationService.
 */
class PushNotificationService extends BasePushNotificationService
{
}
