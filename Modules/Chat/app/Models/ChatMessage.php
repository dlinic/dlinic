<?php

namespace Modules\Chat\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Chat\Database\Factories\ChatMessageFactory::new();
    }

    use HasFactory;

    protected $table = 'chat_messages';

    protected $fillable = [
        'chat_conversation_id',
        'sender_type',
        'sender_id',
        'type',             // 'text' | 'voice' | 'attachment'
        'message',
        'attachment_path',  // Storage relative path
        'file_name',        // Original file name (e.g. report.pdf)
        'file_size',        // Formatted or byte size (e.g. 2.4 MB)
        'duration',         // Duration in seconds for voice notes
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'duration' => 'integer',
    ];

    protected $appends = [
        'attachment_url',
    ];

    public function getConnectionName(): ?string
    {
        if (app()->runningUnitTests() || ! config('tenancy.multi_database', true)) {
            return null;
        }

        return config('tenancy.tenant_connection', 'tenant');
    }

    /**
     * Accessor: Full public URL for the attachment or voice file.
     * رابط مباشر للملف أو التسجيل الصوتي يقدر الفرونت إند يشغله أو يحمله مباشرة
     */
    public function getAttachmentUrlAttribute(): ?string
    {
        if (empty($this->attachment_path)) {
            return null;
        }

        // إذا كان المسار رابط خارجي بالفعل (مثل S3 أو URL كامل)
        if (str_starts_with($this->attachment_path, 'http://') || str_starts_with($this->attachment_path, 'https://')) {
            return $this->attachment_path;
        }

        return url('/api/v1/chat/conversations/'.$this->chat_conversation_id.'/messages/'.$this->id.'/attachment');
    }

    /**
     * Relationship: ChatMessage belongs to ChatConversation.
     */
    public function conversation()
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }
}
