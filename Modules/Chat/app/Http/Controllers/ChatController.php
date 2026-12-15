<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use App\Services\Storage\StorageConfigService;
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
                'message' => __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى محادثات العيادة.'),
            ], 403);
        }

        $paginated = $this->chatService->listConversations($user, max(1, min(100, $request->integer('per_page', 20))));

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
                'message' => __('غير مصرح: ليس لديك الصلاحية الكافية لبدء محادثات العيادة.'),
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
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بالوصول لهذه المحادثة.')], 403);
        }

        // Mark incoming messages as read when opening the conversation
        $this->chatService->markAsRead($conversation, $user);

        $paginated = $this->chatService->getMessages($conversation, max(1, min(100, $request->integer('per_page', 30))));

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
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بالوصول لهذه المحادثة.')], 403);
        }

        $validated = $request->validated();
        if (($validated['type'] ?? null) === 'sticker'
            && ! in_array($validated['message'] ?? '', ['😊', '😍', '🥰', '👍', '👏', '🙏', '❤️', '🌷', '🩺', '💊', '🌡️', '🤒'], true)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('الملصق المحدد غير متاح.')], 422);
        }

        $uploadedFiles = $request->file('files');
        if (is_array($uploadedFiles) && count($uploadedFiles) > 0) {
            $totalBytes = array_sum(array_map(fn ($f) => (int) $f->getSize(), $uploadedFiles));
            if ($totalBytes > 50 * 1024 * 1024) {
                return $this->moduleApiResponse(['success' => false, 'message' => __('إجمالي المرفقات يجب ألا يتجاوز 50 ميجابايت.')], 422);
            }
            $batchItems = [];
            foreach ($uploadedFiles as $index => $file) {
                $mimeType = strtolower((string) $file->getMimeType());
                $msgType = str_starts_with($mimeType, 'audio/')
                    ? 'voice'
                    : (str_starts_with($mimeType, 'video/') ? 'video' : 'attachment');
                if (($validated['type'] ?? null) === 'voice' && str_starts_with($mimeType, 'audio/')) {
                    $msgType = 'voice';
                }
                $batchItems[] = [
                    'message' => $index === 0 ? ($validated['message'] ?? null) : null,
                    'type' => $msgType,
                    'attachment' => $file,
                    'duration' => $msgType === 'voice' ? ($validated['duration'] ?? null) : null,
                ];
            }
            try {
                $savedMessages = $this->chatService->sendMessagesBatch($conversation, $user, $batchItems);
            } catch (\InvalidArgumentException $e) {
                return $this->moduleApiResponse(['success' => false, 'message' => $e->getMessage()], 422);
            }
            $serializedMessages = array_map(
                fn ($savedMessage) => (new ChatMessageResource($savedMessage))->resolve($request),
                $savedMessages
            );

            return $this->moduleApiResponse([
                'success' => true,
                'message' => __('تم إرسال الرسالة بنجاح.'),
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

            // Pass 1: Validate headers, extensions, and estimated total size BEFORE any regex capture or base64_decode.
            $estimatedTotalBytes = 0;
            $parsedMeta = [];
            foreach ($base64Attachments as $index => $attachment) {
                $raw = (string) ($attachment['data'] ?? '');
                $comma = strpos($raw, ',');
                if ($comma === false) {
                    return $this->moduleApiResponse(['success' => false, 'message' => __('تعذر قراءة أحد الملفات المرفقة.')], 422);
                }

                $header = substr($raw, 0, $comma);
                if (! preg_match('/^data:([a-z0-9.+\-]+\/[a-z0-9.+\-]+)(?:;[a-z0-9=.+_-]+)*;base64$/i', $header, $headerMatches)) {
                    return $this->moduleApiResponse(['success' => false, 'message' => __('تعذر قراءة أحد الملفات المرفقة.')], 422);
                }

                $rawLen = strlen($raw);
                $payloadLen = $rawLen - $comma - 1;
                if ($payloadLen <= 0) {
                    return $this->moduleApiResponse(['success' => false, 'message' => __('تعذر قراءة أحد الملفات المرفقة.')], 422);
                }

                $padding = 0;
                if ($raw[$rawLen - 1] === '=') {
                    $padding++;
                    if ($payloadLen >= 2 && $raw[$rawLen - 2] === '=') {
                        $padding++;
                    }
                }

                $estimatedBytes = max(0, intdiv($payloadLen * 3, 4) - $padding);
                $estimatedTotalBytes += $estimatedBytes;
                if ($estimatedBytes > $maxFileBytes || $estimatedTotalBytes > $maxTotalBytes) {
                    return $this->moduleApiResponse(['success' => false, 'message' => __('الحد الأقصى للملف الواحد 25 ميجابايت وإجمالي المرفقات 50 ميجابايت.')], 422);
                }

                $mimeType = strtolower($headerMatches[1]);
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
                    return $this->moduleApiResponse(['success' => false, 'message' => __('صيغة الملف المرفق غير مدعومة.')], 422);
                }

                $parsedMeta[$index] = [
                    'comma' => $comma,
                    'mimeType' => $mimeType,
                    'fileName' => $fileName,
                    'extension' => $extension,
                ];
            }

            // Pass 2: Decode all attachments (without regex capture) and verify exact byte sizes.
            $totalBytes = 0;
            $batchItems = [];
            foreach ($base64Attachments as $index => $attachment) {
                $meta = $parsedMeta[$index];
                $raw = (string) ($attachment['data'] ?? '');
                $decodedData = base64_decode(substr($raw, $meta['comma'] + 1), true);
                if ($decodedData === false || $decodedData === '') {
                    return $this->moduleApiResponse(['success' => false, 'message' => __('تعذر قراءة أحد الملفات المرفقة.')], 422);
                }

                $fileBytes = strlen($decodedData);
                $totalBytes += $fileBytes;
                if ($fileBytes > $maxFileBytes || $totalBytes > $maxTotalBytes) {
                    return $this->moduleApiResponse(['success' => false, 'message' => __('الحد الأقصى للملف الواحد 25 ميجابايت وإجمالي المرفقات 50 ميجابايت.')], 422);
                }

                $messageType = match (true) {
                    str_starts_with($meta['mimeType'], 'video/') || in_array($meta['extension'], ['mp4', 'mov', 'avi', 'mkv', '3gp', '3gpp'], true) => 'video',
                    str_starts_with($meta['mimeType'], 'audio/') || in_array($meta['extension'], ['mp3', 'm4a', 'wav', 'ogg', 'oga', 'aac', 'amr', 'webm', 'weba'], true) => 'voice',
                    default => 'attachment',
                };

                $batchItems[] = [
                    'message' => $index === 0 ? ($validated['message'] ?? null) : null,
                    'type' => $messageType,
                    'attachment_bytes' => $decodedData,
                    'attachment_mime' => $meta['mimeType'],
                    'file_name' => $meta['fileName'],
                    'duration' => $messageType === 'voice' ? ($validated['duration'] ?? null) : null,
                ];
            }

            // Pass 3: Persist and broadcast atomically in one transaction.
            try {
                $savedMessages = $this->chatService->sendMessagesBatch($conversation, $user, $batchItems);
            } catch (\InvalidArgumentException $e) {
                return $this->moduleApiResponse(['success' => false, 'message' => $e->getMessage()], 422);
            }

            $serializedMessages = array_map(
                fn ($savedMessage) => (new ChatMessageResource($savedMessage))->resolve($request),
                $savedMessages
            );

            return $this->moduleApiResponse([
                'success' => true,
                'message' => __('تم إرسال الرسالة بنجاح.'),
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
            'message' => __('تم إرسال الرسالة بنجاح.'),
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
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بالوصول لهذه المحادثة.')], 403);
        }

        $this->chatService->markAsRead($conversation, $user);

        return $this->moduleApiResponse(['success' => true, 'message' => __('تم تحديد الرسائل كمقروءة.')]);
    }

    public function downloadAttachment(Request $request, int $id, int $messageId): \Symfony\Component\HttpFoundation\Response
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

        if ($message->attachment_purged_at !== null) {
            return $this->moduleApiResponse([
                'success' => false,
                'purged' => true,
                'message' => __('تم تحميل هذا الملف مسبقاً أو انتهت صلاحيته على الخادم.'),
            ], 410);
        }

        $storageConfig = app(StorageConfigService::class);
        $storageConfig->applyRuntimeConfig();
        $disk = $storageConfig->resolveDiskForPath($message->storage_disk, $message->attachment_path, true);
        abort_unless(Storage::disk($disk)->exists($message->attachment_path), 404);

        $compression = app(\App\Services\Storage\MediaCompressionService::class);
        $mimeType = Storage::disk($disk)->mimeType($message->attachment_path) ?: 'application/octet-stream';
        if ($message->type === 'voice' && strtolower(pathinfo($message->attachment_path, PATHINFO_EXTENSION)) === 'webm') {
            $mimeType = 'audio/webm';
        }
        $safeInline = $compression->isSafeInlineMime($mimeType);
        $servedMime = $safeInline ? $mimeType : 'application/octet-stream';

        if ($request->boolean('signed') && $disk === 'r2_private') {
            $signedUrl = $storageConfig->temporaryPrivateUrl($disk, $message->attachment_path, $message->file_name, $safeInline && $request->boolean('inline'));
            if ($signedUrl) {
                return $this->moduleApiResponse([
                    'success' => true,
                    'signed_url' => $signedUrl,
                    'filename' => $message->file_name,
                    'mime_type' => $servedMime,
                ], 200, ['Cache-Control' => 'private, no-store']);
            }
        }

        if ($request->query('format') === 'json') {
            // Base64 in JSON holds the whole file in memory: larger files are downloaded raw by the app.
            if (\App\Support\ChatAttachmentJson::tooLarge((int) \Illuminate\Support\Facades\Storage::disk($disk)->size($message->attachment_path))) {
                return \App\Support\ChatAttachmentJson::useRawDownload();
            }
            return $this->moduleApiResponse([
                'success' => true,
                'filename' => $message->file_name,
                'mime_type' => $servedMime,
                'data_url' => 'data:'.$servedMime.';base64,'.base64_encode(Storage::disk($disk)->get($message->attachment_path)),
            ], 200, ['Cache-Control' => 'private, no-store']);
        }

        $safeFileName = preg_replace('/[\r\n"]/', '', basename((string) ($message->file_name ?? basename($message->attachment_path))));

        return \App\Support\RangedFileResponse::make(
            $request,
            $disk,
            $message->attachment_path,
            $safeFileName,
            [
                'Content-Type' => $servedMime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            $safeInline ? 'inline' : 'attachment'
        );
    }

    /**
     * Confirm that the recipient cached the attachment locally and trigger immediate server purge.
     *
     * POST /api/v1/chat/conversations/{id}/messages/{messageId}/confirm-download
     */
    public function confirmAttachmentDownload(Request $request, int $id, int $messageId): JsonResponse
    {
        $user = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);

        if (! $this->chatService->canAccess($conversation, $user)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بالوصول لهذه المحادثة.')], 403);
        }

        $result = $this->chatService->confirmAttachmentDownload($conversation, $messageId, $user);

        return $this->moduleApiResponse($result, (int) ($result['status_code'] ?? 200));
    }

    /**
     * Archive a chat medical attachment permanently into the patient's LabReport or Prescription records.
     *
     * POST /api/v1/chat/conversations/{id}/messages/{messageId}/save-medical
     */
    public function saveAttachmentToMedicalRecord(Request $request, int $id, int $messageId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (! $user instanceof ClinicStaff) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('هذه الميزة متاحة للطبيب وطاقم العيادة فقط.')], 403);
        }

        $conversation = ChatConversation::findOrFail($id);
        $validated = $request->validate([
            'record_type' => ['nullable', 'string', 'in:lab_report,prescription'],
            'title' => ['nullable', 'string', 'max:150'],
            'lab_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'fallback_file' => ['nullable', 'file', 'max:25600', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $result = $this->chatService->saveAttachmentToMedicalRecord(
            $conversation,
            $messageId,
            $user,
            $validated,
            $request->file('fallback_file')
        );

        return $this->moduleApiResponse($result, (int) ($result['status_code'] ?? 200));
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
