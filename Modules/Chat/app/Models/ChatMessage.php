<?php

namespace Modules\Chat\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Chat\Database\Factories\ChatMessageFactory::new();
    }

    protected $table = 'chat_messages';

    protected $fillable = [
        'clinic_id',
        'chat_conversation_id',
        'sender_type',
        'sender_id',
        'type',
        'message',
        'attachment_path',
        'storage_disk',
        'file_name',
        'file_size',
        'file_size_bytes',
        'duration',
        'is_read',
        'read_at',
        'downloaded_by_recipient_at',
        'attachment_purged_at',
        'attachment_expires_at',
        'saved_lab_report_id',
        'saved_prescription_id',
    ];

    protected $casts = [
        'message' => \App\Casts\EncryptedText::class,
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'duration' => 'integer',
        'file_size_bytes' => 'integer',
        'downloaded_by_recipient_at' => 'datetime',
        'attachment_purged_at' => 'datetime',
        'attachment_expires_at' => 'datetime',
        'saved_lab_report_id' => 'integer',
        'saved_prescription_id' => 'integer',
    ];

    protected $appends = [
        'attachment_url',
        'attachment_available',
        'attachment_purged',
    ];

    public function getConnectionName(): ?string
    {
        if (app()->runningUnitTests() || ! config('tenancy.multi_database', true)) {
            return null;
        }

        return config('tenancy.tenant_connection', 'tenant');
    }

    /**
     * Accessor: Protected endpoint URL for the attachment or voice file.
     */
    public function getAttachmentUrlAttribute(): ?string
    {
        if (empty($this->attachment_path)) {
            return null;
        }

        if (str_starts_with($this->attachment_path, 'http://') || str_starts_with($this->attachment_path, 'https://')) {
            return $this->attachment_path;
        }

        return url('/api/v1/chat/conversations/'.$this->chat_conversation_id.'/messages/'.$this->id.'/attachment');
    }

    /**
     * Whether the attachment still exists on server/R2 storage (not yet purged).
     */
    public function getAttachmentAvailableAttribute(): bool
    {
        return ! empty($this->attachment_path) && $this->attachment_purged_at === null;
    }

    /**
     * Whether the attachment was already purged from server/R2 after recipient ACK or expiry.
     */
    public function getAttachmentPurgedAttribute(): bool
    {
        return $this->attachment_purged_at !== null;
    }

    /**
     * Relationship: ChatMessage belongs to ChatConversation.
     */
    /** Whether this database has chat_messages.clinic_id yet (it is added by a migration). */
    private static array $hasClinicColumn = [];

    protected static function booted(): void
    {
        // Every message records its conversation's clinic.
        static::creating(static function (self $message): void {
            if ($message->clinic_id || ! $message->chat_conversation_id) {
                return;
            }
            $connection = $message->getConnectionName() ?? config('database.default');
            $hasColumn = self::$hasClinicColumn[$connection] ??= \Illuminate\Support\Facades\Schema::connection($connection)->hasColumn('chat_messages', 'clinic_id');
            if ($hasColumn) {
                $message->clinic_id = ChatConversation::withoutGlobalScopes()->whereKey($message->chat_conversation_id)->value('clinic_id');
            }
        });
    }

    public function conversation()
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }
}
