<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Clinic extends Model
{
    use HasFactory;

    protected $table = 'clinics';

    protected $guarded = ['id'];

    /**
     * Relationship: Clinic belongs to Specialty.
     */
    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }
}
