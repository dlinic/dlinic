<?php

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Models\Clinic;
use App\Traits\BelongsToCentral;
use App\Traits\HasLocalizedAttributes;

class PlatformBroadcast extends Model
{
    use BelongsToCentral, HasFactory, HasLocalizedAttributes;

    protected $table = 'platform_broadcasts';

    protected $fillable = [
        'user_id',
        'title',
        'title_en',
        'message',
        'message_en',
        'target_audience',
        'clinic_id',
        'platform',
        'tokens_count',
        'status',
        'metadata',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['title', 'message'];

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
            'patients' => __('جميع المرضى'),
            'doctors'  => __('جميع الأطباء والطاقم'),
            'clinic'   => $this->clinic ? __('عيادة: :name', ['name' => $this->clinic->name]) : __('عيادة مخصصة'),
            default    => __('جميع مستخدمي المنصة'),
        };
    }
}
