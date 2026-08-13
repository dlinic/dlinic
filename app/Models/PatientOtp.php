<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientOtp extends Model
{
    use HasFactory;

    protected $table = 'patient_otps';

    protected $fillable = [
        'phone',
        'otp_code',
        'channel',
        'expires_at',
        'verified_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];
}
