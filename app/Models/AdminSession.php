<?php

namespace App\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Model;

class AdminSession extends Model
{
    use BelongsToCentral;
    use \Illuminate\Database\Eloquent\MassPrunable;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['token_hash', 'security_version'];

    protected function casts(): array
    {
        return ['last_activity' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function prunable(): \Illuminate\Database\Eloquent\Builder
    {
        return static::where('last_activity', '<', now()->subMinutes(max(43200, (int) config('session.lifetime'))));
    }
}
