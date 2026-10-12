<?php

declare(strict_types=1);

namespace App\Services\Chat;

use Modules\Chat\Services\ChatService as BaseChatService;

/**
 * ChatService (Backward Compatibility Shim)
 * ──────────────────────────────────────────
 * The canonical ChatService implementation is now located in Modules\Chat\Services\ChatService.
 * This class inherits all features for zero-breaking backward compatibility.
 */
class ChatService extends BaseChatService
{
}
