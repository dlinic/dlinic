<?php

declare(strict_types=1);

namespace Modules\Notification\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Model;

class PlatformBroadcastDelivery extends Model
{
    use BelongsToCentral;

    protected $guarded = ['id'];

    protected $hidden = ['encrypted_token', 'token_hash'];

    protected $casts = ['claimed_at' => 'datetime'];
}
