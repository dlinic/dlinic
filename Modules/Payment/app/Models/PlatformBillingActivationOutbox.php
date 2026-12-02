<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PlatformBillingActivationOutbox extends Model
{
    use BelongsToTenant;

    protected $table = 'platform_billing_activation_outbox';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['activation_ends_at' => 'date', 'completed_at' => 'datetime'];
}
