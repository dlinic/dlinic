<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientOtp extends Model
{
    use HasFactory;

    protected $table = 'patient_otps';

    protected $guarded = ['id'];

}
