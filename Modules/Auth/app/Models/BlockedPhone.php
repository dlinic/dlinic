<?php

declare(strict_types=1);

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCentral;

class BlockedPhone extends Model
{
    use BelongsToCentral, HasFactory;

    protected $table = 'blocked_phones';

    protected $fillable = [
        'phone',
        'reason',
        'blocked_by',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /**
     * Determine if a given phone number is currently blocked.
     */
    public static function isBlocked(string $phone): bool
    {
        $normalized = preg_replace('/[^\d+]/', '', $phone);

        return self::where(function ($q) use ($normalized, $phone) {
            $q->where('phone', $normalized)
              ->orWhere('phone', $phone);
        })
        ->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        })
        ->exists();
    }
}
