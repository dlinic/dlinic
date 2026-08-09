<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduleException extends Model
{
    use HasFactory;

    protected $table = 'schedule_exceptions';

    protected $guarded = ['id'];

    public function staff()
    {
        return $this->belongsTo(ClinicStaff::class, 'staff_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

}
