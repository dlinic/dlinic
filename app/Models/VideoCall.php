<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideoCall extends Model
{
    use HasFactory;

    protected $table = 'video_calls';

    protected $fillable = [
        'appointment_id',
        'room_id',
        'status',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    /**
     * Relationship: VideoCall belongs to Appointment.
     */
    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
