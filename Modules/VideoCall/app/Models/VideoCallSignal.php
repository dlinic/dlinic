<?php

declare(strict_types=1);

namespace Modules\VideoCall\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class VideoCallSignal extends Model
{
    use BelongsToTenant;

    protected $table = 'video_call_signals';

    protected $fillable = [
        'clinic_id',
        'video_call_id',
        'sender_type',
        'sender_id',
        'type',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
