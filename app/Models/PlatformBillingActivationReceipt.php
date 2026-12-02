<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Model;

class PlatformBillingActivationReceipt extends Model
{
    use BelongsToCentral;

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['applied_at' => 'datetime'];
}
