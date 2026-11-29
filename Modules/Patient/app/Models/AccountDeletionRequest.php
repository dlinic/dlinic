<?php

namespace Modules\Patient\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Patient\Models\Patient;

class AccountDeletionRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function patient()
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }
}
