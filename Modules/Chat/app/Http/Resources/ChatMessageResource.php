<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // المعرف الفريد للرسالة
            'id' => $this->id,
            // معرف المحادثة
            'chat_conversation_id' => $this->chat_conversation_id,
            // نوع المرسل: patient أو staff
            'sender_type' => $this->sender_type,
            // معرف المرسل
            'sender_id' => $this->sender_id,
            // نوع الرسالة: text أو voice أو attachment
            'type' => $this->type ?? 'text',
            // نص الرسالة
            'message' => $this->message,
            // Protected endpoint; only an authorized conversation participant can download it.
            'attachment_url' => $this->attachment_url,
            'attachment_available' => (bool) $this->attachment_available,
            'attachment_purged' => (bool) $this->attachment_purged,
            'saved_lab_report_id' => $this->saved_lab_report_id,
            'saved_prescription_id' => $this->saved_prescription_id,
            // Original file name (e.g. Analysis_2026.pdf)
            'file_name' => $this->file_name,
            // Human-readable file size (e.g. 1.5 MB)
            'file_size' => $this->file_size,
            'file_size_bytes' => $this->file_size_bytes,
            // مدة التسجيل الصوتي بالثواني (مثال: 14 ثانية)
            'duration' => $this->duration,
            // هل قرأ الطرف الآخر الرسالة
            'is_read' => (bool) $this->is_read,
            // وقت القراءة
            'read_at' => $this->read_at?->toIso8601String(),
            // تاريخ ووقت الإرسال
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
