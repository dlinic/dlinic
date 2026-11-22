<?php

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Models\Clinic;
use App\Traits\BelongsToCentral;

class PlatformBroadcast extends Model
{
    use BelongsToCentral, HasFactory;

    protected $table = 'platform_broadcasts';

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'target_audience',
        'clinic_id',
        'platform',
        'tokens_count',
        'status',
        'metadata',
    ];

    protected $casts = [
        'tokens_count' => 'integer',
        'metadata'     => 'array',
    ];

    /**
     * Relationship: Broadcast was sent by an Admin user.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relationship: Optional targeted clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    /**
     * Arabic label for target audience.
     */
    public function getTargetAudienceLabelAttribute(): string
    {
        return match ($this->target_audience) {
            'patients' => 'جميع المرضى',
            'doctors'  => 'جميع الأطباء والطاقم',
            'clinic'   => $this->clinic ? "عيادة: {$this->clinic->name}" : 'عيادة مخصصة',
            default    => 'جميع مستخدمي المنصة',
        };
    }
}
