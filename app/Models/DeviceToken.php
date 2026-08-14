<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceToken extends Model
{
    use HasFactory;

    protected $table = 'device_tokens';

    protected $fillable = [
        'tokenable_type',
        'tokenable_id',
        'token',
        'platform',
    ];

    /**
     * Relationship: Polymorphic relation to tokenable (Patient or ClinicStaff).
     */
    public function tokenable()
    {
        return $this->morphTo();
    }
}
