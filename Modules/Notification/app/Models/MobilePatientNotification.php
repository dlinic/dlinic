<?php

declare(strict_types=1);

namespace Modules\Notification\Models;

use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;

class MobilePatientNotification extends Model
{
    use BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'mobile_patient_notifications';

    protected static function booted(): void
    {
        // Family members' news also reaches the account managing them.
        static::created(fn (self $note) => \App\Support\Family\FamilyNotificationRouter::copyInAppToGuardians($note));
    }

    protected $fillable = [
        'clinic_id', 'patient_id', 'type', 'reference_type', 'reference_id',
        'title', 'title_en', 'message', 'message_en', 'action_url',
        'action_label', 'action_label_en', 'icon', 'color', 'read_at',
    ];

    protected $casts = ['read_at' => 'datetime'];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['title', 'message', 'action_label'];
}
