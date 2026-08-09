<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicBilling extends Model
{
    use HasFactory;

    protected $table = 'clinic_billing';

    protected $guarded = ['id'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

}
