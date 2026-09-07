<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Services\PushNotificationService as BasePushNotificationService;

/**
 * PushNotificationService (Chat Alias)
 * ------------------------------------
 * Maintains backward compatibility for ChatService dependency injection
 * while inheriting all features from the central PushNotificationService.
 */
class PushNotificationService extends BasePushNotificationService
{
}
