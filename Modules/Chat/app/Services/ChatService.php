<?php

declare(strict_types=1);

namespace Modules\Chat\Services;

use App\Events\Chat\MessageSent;
use App\Events\Chat\MessagesRead;
use App\Jobs\SendChatMessagePushNotification;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Http\UploadedFile;

/**
 * ChatService
 * ───────────
 * خدمة إدارة المحادثات والرسائل الفورية في موديول الشات.
 * مسؤولة عن دورة حياة المحادثة، إرسال النصوص والتسجيلات الصوتية والمرفقات،
 * وإدارة حالات القراءة، وبث الأحداث اللحظية وإشعارات الـ Push.
 */
class ChatService
{
    // -------------------------------------------------------------------------
    // Conversations (إدارة المحادثات)
    // -------------------------------------------------------------------------

    /**
     * جلب المحادثة القائمة أو إنشاء محادثة جديدة بين المريض والعيادة.
     * يتم إسناد معرف الطبيب (clinic_staff_id) تلقائياً لطبيب العيادة لأن لكل عيادة طبيب واحد.
     * آمنة للاستدعاء المتكرر (First or Create).
     */
    public function getOrCreateConversation(int $patientId, int $clinicId): ChatConversation
    {
        // جلب معرف طبيب العيادة الرئيسي (حيث لكل عيادة طبيب رئيسي واحد)
        $doctorId = ClinicStaff::where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->value('id')
            ?? ClinicStaff::where('clinic_id', $clinicId)->value('id');

        $conversation = ChatConversation::firstOrCreate(
            ['patient_id' => $patientId, 'clinic_id' => $clinicId],
            [
                'clinic_staff_id' => $doctorId,
                'last_message_at' => null,
            ]
        );

        // إذا كانت المحادثة مسجلة مسبقاً وكان clinic_staff_id فارغاً، يتم إسناد معرف الطبيب فوراً
        if (empty($conversation->clinic_staff_id) && $doctorId) {
            $conversation->clinic_staff_id = $doctorId;
            $conversation->save();
        }

        return $conversation;
    }

    /**
     * عرض قائمة المحادثات للمستخدم الحالي (طاقم عيادة أو مريض).
     *
     * للموظف: جميع محادثات عيادته مرتبة بأحدث رسالة.
     * للمريض: محادثاته الخاصة مع العيادات التي يتابع معها.
     */
    public function listConversations(ClinicStaff|Patient $user, int $perPage = 20)
    {
        if ($user instanceof ClinicStaff && ! $user->hasPermission('manage_chat')) {
            return ChatConversation::whereRaw('1 = 0')->paginate($perPage);
        }

        $query = ChatConversation::query()
            ->with(['patient:id,name,phone', 'staff:id,name'])
            ->withLastMessage()
            ->withUnreadCount($user)
            ->orderByDesc('last_message_at');

        if ($user instanceof ClinicStaff) {
            $query->where('clinic_id', $user->clinic_id);
        } else {
            $query->where('patient_id', $user->id);
        }

        return $query->paginate($perPage);
    }

    // -------------------------------------------------------------------------
    // Messages (إرسال واسترجاع الرسائل)
    // -------------------------------------------------------------------------

    /**
     * جلب سجل رسائل محادثة معينة بترقيم الصفحات (Pagination).
     * أحدث الرسائل أولاً لدعم التمرير العكسي وسرعة التحميل.
     */
    public function getMessages(ChatConversation $conversation, int $perPage = 30)
    {
        return ChatMessage::where('chat_conversation_id', $conversation->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * إرسال رسالة في المحادثة (نص، تسجيل صوتي، أو مرفق طبي).
     *
     * يقوم برفع وتخزين الملف الصوتي أو المستند إن وجد،
     * وتحديث توقيت آخر رسالة في المحادثة،
     * وبث الرسالة لحظياً عبر الـ WebSockets (Laravel Reverb)،
     * وإرسال إشعار FCM للمستلم.
     *
     * @param  ChatConversation  $conversation  المحادثة المستهدفة
     * @param  ClinicStaff|Patient  $sender  المرسل (طاقم عيادة أو مريض)
     * @param  array|string  $data  بيانات الرسالة أو النص المباشر
     */
    public function sendMessage(
        ChatConversation $conversation,
        ClinicStaff|Patient $sender,
        array|string $data
    ): array {
        if (is_string($data)) {
            $data = ['message' => $data, 'type' => 'text'];
        }

        [$senderType, $senderId] = $this->resolveSenderInfo($sender);

        // إذا كان المرسل موظفاً في العيادة، نسجل أنه آخر من تعامل مع المحادثة
        if ($sender instanceof ClinicStaff) {
            $conversation->clinic_staff_id = $sender->id;
        }

        // تحديث توقيت آخر رسالة لرفع المحادثة لأعلى القائمة
        $conversation->last_message_at = now();
        $conversation->save();

        // 1. معالجة نوع الرسالة والمرفق الصوتي/المستند إن وجد
        $messageText = $data['message'] ?? null;
        $attachmentFile = $data['attachment'] ?? null;
        $duration = isset($data['duration']) ? (int) $data['duration'] : null;
        $type = $data['type'] ?? 'text';

        $attachmentPath = $data['attachment_path'] ?? null;
        $fileName = $data['file_name'] ?? null;
        $fileSize = $data['file_size'] ?? null;

        if ($attachmentFile instanceof UploadedFile) {
            $fileName = $attachmentFile->getClientOriginalName();
            $fileSize = $this->formatFileSize($attachmentFile->getSize());

            // تحديد النوع تلقائياً إذا كان الملف صوتياً
            $mime = $attachmentFile->getMimeType() ?? '';
            if (str_starts_with($mime, 'audio/') && $type === 'text') {
                $type = 'voice';
            } elseif (str_starts_with($mime, 'video/')) {
                $type = 'video';
            } elseif ($type === 'text') {
                $type = 'attachment';
            }

            // مجلد التخزين بناءً على النوع: فويس نوتس أو مرفقات عامة
            $folder = $type === 'voice' ? 'chat/voices' : 'chat/attachments';
            $attachmentPath = $attachmentFile->store($folder, 'public');
            \Illuminate\Support\Facades\Storage::disk('local')->put(
                $attachmentPath,
                \Illuminate\Support\Facades\Storage::disk('public')->get($attachmentPath)
            );
        }

        // 2. حفظ سجل الرسالة في قاعدة البيانات
        $chatMessage = ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type' => $senderType,
            'sender_id' => $senderId,
            'type' => $type,
            'message' => $messageText,
            'attachment_path' => $attachmentPath,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'duration' => $duration,
            'is_read' => false,
        ]);

        // 3. البث اللحظي عبر الـ WebSockets
        try {
            broadcast(new MessageSent($conversation, $chatMessage));
        } catch (\Throwable $exception) {
            report($exception);
        }

        // لا ننتظر OAuth أو شبكة Firebase داخل طلب الشات؛ NativePHP ينفذ طابور
        // الإشعارات في عامل خلفي مستقل عن طلبات واجهة التطبيق.
        try {
            SendChatMessagePushNotification::dispatch($conversation->id, $chatMessage->id)
                ->onQueue('default');
        } catch (\Throwable $exception) {
            report($exception);
        }

        return [
            'success' => true,
            'data' => $chatMessage,
            'message' => $chatMessage,
        ];
    }

    /**
     * تمييز جميع الرسائل الواردة من الطرف الآخر كمقروءة.
     * ويبث حدث MessagesRead ليظهر للطرف الآخر علامة القراءة (Seen) في نفس اللحظة.
     */
    public function markAsRead(ChatConversation $conversation, ClinicStaff|Patient $reader): void
    {
        [$readerType] = $this->resolveSenderInfo($reader);

        // الرسائل المستهدفة بالقراءة هي التي أرسلها الطرف المقابل
        $otherSenderType = $readerType === 'patient' ? 'staff' : 'patient';

        $updated = ChatMessage::where('chat_conversation_id', $conversation->id)
            ->where('sender_type', $otherSenderType)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($updated > 0) {
            broadcast(new MessagesRead($conversation->id, $readerType));
        }
    }

    // -------------------------------------------------------------------------
    // التحقق من الصلاحيات والعزل (Multi-tenancy Access Control)
    // -------------------------------------------------------------------------

    /**
     * التحقق من أحقية المستخدم في الوصول للمحادثة (منع اختراق نطاق العيادة أو المريض).
     */
    public function canAccess(ChatConversation $conversation, ClinicStaff|Patient $user): bool
    {
        if ($user instanceof ClinicStaff) {
            return (int) $conversation->clinic_id === (int) $user->clinic_id
                && $user->hasPermission('manage_chat');
        }

        return (int) $conversation->patient_id === (int) $user->id;
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    /**
     * استخراج نوع ومعرف المرسل.
     *
     * @return array{0: string, 1: int}
     */
    private function resolveSenderInfo(ClinicStaff|Patient $user): array
    {
        if ($user instanceof ClinicStaff) {
            return ['staff', $user->id];
        }

        return ['patient', $user->id];
    }

    /**
     * تنسيق حجم الملف لصيغة سهلة القراءة.
     */
    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
