<?php

namespace Modules\Chat\Models;

use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatConversation extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Chat\Database\Factories\ChatConversationFactory::new();
    }

    use HasFactory, BelongsToTenant;

    protected $table = 'chat_conversations';

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'clinic_staff_id',
        'last_message_at',
        'patient_cleared_message_id',
        'patient_cleared_at',
        'clinic_archived_at',
        'clinic_archived_by',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        // Filled by scopeWithLastMessage() from chat_messages.message, which is stored encrypted.
        'last_message_text' => \App\Casts\EncryptedText::class,
        'patient_cleared_at' => 'datetime',
        'clinic_archived_at' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * The last staff member who handled this conversation.
     */
    public function staff()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    // -------------------------------------------------------------------------
    // Query Scopes
    // -------------------------------------------------------------------------

    /**
     * Appends the last message text and timestamp for inbox display.
     */
    public function scopeWithLastMessage(Builder $query): Builder
    {
        return $query->addSelect([
            'last_message_text' => ChatMessage::select('message')
                ->whereColumn('chat_conversation_id', 'chat_conversations.id')
                ->orderByDesc('id')
                ->limit(1),
        ]);
    }

    /**
     * Appends unread count for the given reader.
     * Counts messages sent by the OTHER party that are still unread.
     */
    public function scopeWithUnreadCount(Builder $query, ClinicStaff|Patient $reader): Builder
    {
        $otherSenderType = $reader instanceof ClinicStaff ? 'patient' : 'staff';

        return $query->addSelect([
            'unread_count' => ChatMessage::selectRaw('count(*)')
                ->whereColumn('chat_conversation_id', 'chat_conversations.id')
                ->where('sender_type', $otherSenderType)
                ->where('is_read', false),
        ]);
    }
}

