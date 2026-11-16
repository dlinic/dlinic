<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use Modules\Chat\Http\Requests\SendMessageRequest;
use Modules\Chat\Models\ChatConversation;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Chat\Http\Requests\StartConversationRequest;
use Modules\Chat\Http\Resources\ChatConversationResource;
use Modules\Chat\Http\Resources\ChatMessageResource;
use Modules\Chat\Services\ChatService;

/**
 * Thin controller — all business logic lives in ChatService.
 */
class ChatController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected ChatService $chatService,
    ) {}

    // -------------------------------------------------------------------------
    // Conversations
    // -------------------------------------------------------------------------

    /**
     * List all conversations for the authenticated user.
     *
     * Staff  → sees all conversations in their clinic.
     * Patient → sees their own conversations.
     *
     * GET /api/v1/chat/conversations
     */
    public function conversations(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        if ($user instanceof ClinicStaff && ! $user->hasPermission('manage_chat')) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => 'غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى محادثات العيادة.',
            ], 403);
        }

        $paginated = $this->chatService->listConversations($user, $request->integer('per_page', 20));

        return $this->moduleApiResponse([
            'success' => true,
            'data' => ChatConversationResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * Start or retrieve a conversation between the current user and a patient/clinic.
     *
     * Staff  → must provide patient_id.
     * Patient → conversation is always between them and their clinic.
     *
     * POST /api/v1/chat/conversations
     */
    public function start(StartConversationRequest $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        if ($user instanceof ClinicStaff && ! $user->hasPermission('manage_chat')) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => 'غير مصرح: ليس لديك الصلاحية الكافية لبدء محادثات العيادة.',
            ], 403);
        }

        if ($user instanceof ClinicStaff) {
            $patientId = (int) $request->validated('patient_id');
            $clinicId = $user->clinic_id;
        } else {
            /** @var Patient $user */
            $user = $this->resolveActingPatient($request, $user);
            $patientId = $user->id;
            $clinicId = (int) $this->resolveActingClinicId($request, $user);
        }

        $conversation = $this->chatService->getOrCreateConversation($patientId, $clinicId);

        return $this->moduleApiResponse([
            'success' => true,
            'data' => new ChatConversationResource($conversation),
        ]);
    }

    // -------------------------------------------------------------------------
    // Messages
    // -------------------------------------------------------------------------

    /**
     * List paginated messages for a conversation (newest first).
     *
     * GET /api/v1/chat/conversations/{id}/messages
     */
    public function messages(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);

        if (! $this->chatService->canAccess($conversation, $user)) {
            return $this->moduleApiResponse(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        // Mark incoming messages as read when opening the conversation
        $this->chatService->markAsRead($conversation, $user);

        $paginated = $this->chatService->getMessages($conversation, $request->integer('per_page', 30));

        return $this->moduleApiResponse([
            'success' => true,
            'data' => ChatMessageResource::collection($paginated->items()),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    /**
     * Send a message in a conversation.
     *
     * POST /api/v1/chat/conversations/{id}/messages
     */
    public function send(SendMessageRequest $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);

        if (! $this->chatService->canAccess($conversation, $user)) {
            return $this->moduleApiResponse(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        $validated = $request->validated();
        if (($validated['type'] ?? null) === 'sticker'
            && ! in_array($validated['message'] ?? '', ['😊', '😍', '🥰', '👍', '👏', '🙏', '❤️', '🌷', '🩺', '💊', '🌡️', '🤒'], true)) {
            return $this->moduleApiResponse(['success' => false, 'message' => 'الملصق المحدد غير متاح.'], 422);
        }

        $uploadedFiles = $request->file('files');
        if (is_array($uploadedFiles) && count($uploadedFiles) > 0) {
            $totalBytes = array_sum(array_map(fn ($f) => (int) $f->getSize(), $uploadedFiles));
            if ($totalBytes > 50 * 1024 * 1024) {
                return $this->moduleApiResponse(['success' => false, 'message' => 'إجمالي المرفقات يجب ألا يتجاوز 50 ميجابايت.'], 422);
            }
            $savedMessages = [];
            foreach ($uploadedFiles as $index => $file) {
                $mimeType = strtolower((string) $file->getMimeType());
                $msgType = str_starts_with($mimeType, 'audio/')
                    ? 'voice'
                    : (str_starts_with($mimeType, 'video/') ? 'video' : 'attachment');
                if (($validated['type'] ?? null) === 'voice' && str_starts_with($mimeType, 'audio/')) {
                    $msgType = 'voice';
                }
                $result = $this->chatService->sendMessage($conversation, $user, [
                    'message' => $index === 0 ? ($validated['message'] ?? null) : null,
                    'type' => $msgType,
                    'attachment' => $file,
                    'duration' => $msgType === 'voice' ? ($validated['duration'] ?? null) : null,
                ]);
                $savedMessages[] = $result['data'];
            }
            $serializedMessages = array_map(
                fn ($savedMessage) => (new ChatMessageResource($savedMessage))->resolve($request),
                $savedMessages
            );

            return $this->moduleApiResponse([
                'success' => true,
                'message' => 'تم إرسال الرسالة بنجاح.',
                'data' => $serializedMessages[0],
                'messages' => $serializedMessages,
            ], 201);
        }

        $base64Attachments = $validated['attachments'] ?? [];
        if ($base64Attachments === [] && ! empty($validated['attachment_data'])) {
            $base64Attachments = [[
                'data' => $validated['attachment_data'],
                'name' => $validated['attachment_name'] ?? null,
                'size' => $validated['attachment_size'] ?? null,
            ]];
        }

        if ($base64Attachments !== []) {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'm4a', 'mp4', 'mov', 'avi', 'mkv', 'wav', 'ogg', 'oga', 'aac', '3gp', '3gpp', 'amr', 'webm', 'weba'];
            $maxFileBytes = 25 * 1024 * 1024;
            $maxTotalBytes = 50 * 1024 * 1024;
            $totalBytes = 0;
            $savedMessages = [];

            foreach ($base64Attachments as $index => $attachment) {
                $dataUrl = (string) ($attachment['data'] ?? '');
                if (! preg_match('/^data:([a-z0-9.+\-]+\/[a-z0-9.+\-]+)(?:;[a-z0-9=.+_-]+)*;base64,(.*)$/is', $dataUrl, $matches)) {
                    return $this->moduleApiResponse(['success' => false, 'message' => 'تعذر قراءة أحد الملفات المرفقة.'], 422);
                }

                $mimeType = strtolower($matches[1]);
                $decodedData = base64_decode($matches[2], true);
                if ($decodedData === false || $decodedData === '') {
                    return $this->moduleApiResponse(['success' => false, 'message' => 'تعذر قراءة أحد الملفات المرفقة.'], 422);
                }

                $fileBytes = strlen($decodedData);
                $totalBytes += $fileBytes;
                if ($fileBytes > $maxFileBytes || $totalBytes > $maxTotalBytes) {
                    return $this->moduleApiResponse(['success' => false, 'message' => 'الحد الأقصى للملف الواحد 25 ميجابايت وإجمالي المرفقات 50 ميجابايت.'], 422);
                }

                $fileName = basename(trim((string) ($attachment['name'] ?? '')));
                $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                if ($extension === '') {
                    $extension = match ($mimeType) {
                        'image/jpeg', 'image/jpg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        'application/pdf' => 'pdf',
                        'video/mp4' => 'mp4',
                        'video/webm' => 'webm',
                        'video/quicktime' => 'mov',
                        'audio/webm' => 'webm',
                        'audio/mp4', 'audio/m4a' => 'm4a',
                        'audio/aac' => 'aac',
                        'audio/ogg', 'audio/oga' => 'ogg',
                        'audio/wav', 'audio/x-wav' => 'wav',
                        default => '',
                    };
                    $fileName = $extension ? 'attachment.'.$extension : 'attachment';
                }
                if (! in_array($extension, $allowedExtensions, true)) {
                    return $this->moduleApiResponse(['success' => false, 'message' => 'صيغة الملف المرفق غير مدعومة.'], 422);
                }

                $messageType = match (true) {
                    str_starts_with($mimeType, 'video/') || in_array($extension, ['mp4', 'mov', 'avi', 'mkv', '3gp', '3gpp'], true) => 'video',
                    str_starts_with($mimeType, 'audio/') || in_array($extension, ['mp3', 'm4a', 'wav', 'ogg', 'oga', 'aac', 'amr', 'webm', 'weba'], true) => 'voice',
                    default => 'attachment',
                };
                $folder = $messageType === 'voice' ? 'chat/voices' : 'chat/attachments';
                $attachmentPath = $folder.'/'.Str::random(40).'.'.$extension;
                Storage::disk('local')->put($attachmentPath, $decodedData);
                $fileSize = $fileBytes >= 1048576
                    ? number_format($fileBytes / 1048576, 2).' MB'
                    : number_format($fileBytes / 1024, 1).' KB';

                $result = $this->chatService->sendMessage($conversation, $user, [
                    'message' => $index === 0 ? ($validated['message'] ?? null) : null,
                    'type' => $messageType,
                    'attachment_path' => $attachmentPath,
                    'file_name' => $fileName,
                    'file_size' => $fileSize,
                    'duration' => $messageType === 'voice' ? ($validated['duration'] ?? null) : null,
                ]);
                $savedMessages[] = $result['data'];
            }

            $serializedMessages = array_map(
                fn ($savedMessage) => (new ChatMessageResource($savedMessage))->resolve($request),
                $savedMessages
            );

            return $this->moduleApiResponse([
                'success' => true,
                'message' => 'تم إرسال الرسالة بنجاح.',
                'data' => $serializedMessages[0],
                'messages' => $serializedMessages,
            ], 201);
        }

        $result = $this->chatService->sendMessage(
            $conversation,
            $user,
            $validated
        );

        $savedMessage = $result['data'] ?? $result['message'];

        return $this->moduleApiResponse([
            'success' => true,
            'message' => 'تم إرسال الرسالة بنجاح.',
            'data' => new ChatMessageResource($savedMessage),
        ], 201);
    }

    /**
     * Mark all messages in a conversation as read.
     * Also broadcasts MessagesRead event to the other party.
     *
     * POST /api/v1/chat/conversations/{id}/read
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);

        if (! $this->chatService->canAccess($conversation, $user)) {
            return $this->moduleApiResponse(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        $this->chatService->markAsRead($conversation, $user);

        return $this->moduleApiResponse(['success' => true, 'message' => 'تم تحديد الرسائل كمقروءة.']);
    }

    public function downloadAttachment(Request $request, int $id, int $messageId): JsonResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $user = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);
        abort_unless($this->chatService->canAccess($conversation, $user), 403);

        $message = \Modules\Chat\Models\ChatMessage::query()
            ->where('chat_conversation_id', $conversation->id)
            ->whereKey($messageId)
            ->whereIn('type', ['voice', 'attachment', 'video'])
            ->whereNotNull('attachment_path')
            ->firstOrFail();
        abort_unless(Storage::disk('local')->exists($message->attachment_path), 404);

        $mimeType = Storage::disk('local')->mimeType($message->attachment_path) ?: 'application/octet-stream';
        if ($message->type === 'voice' && strtolower(pathinfo($message->attachment_path, PATHINFO_EXTENSION)) === 'webm') {
            $mimeType = 'audio/webm';
        }
        if ($request->query('format') === 'json') {
            return $this->moduleApiResponse([
                'success' => true,
                'filename' => $message->file_name,
                'mime_type' => $mimeType,
                'data_url' => 'data:'.$mimeType.';base64,'.base64_encode(Storage::disk('local')->get($message->attachment_path)),
            ], 200, ['Cache-Control' => 'private, no-store']);
        }

        return Storage::disk('local')->response(
            $message->attachment_path,
            null,
            ['Content-Type' => $mimeType]
        );
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Resolve the authenticated user as either ClinicStaff or Patient.
     */
    private function resolveUser(Request $request): ClinicStaff|Patient
    {
        return $request->user();
    }
}
