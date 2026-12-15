<?php

declare(strict_types=1);

namespace Modules\Chat\Services;

use App\Events\Chat\MessageSent;
use App\Events\Chat\MessagesRead;
use App\Jobs\CompressVideoJob;
use App\Services\Patient\MedicalDocumentAuditService;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Jobs\SendChatMessagePushNotification;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Patient;
use Modules\Patient\Models\Prescription;

/**
 * ChatService
 * -----------
 * Manages conversation lifecycle, real-time messaging, ephemeral WhatsApp-style
 * media attachments on Cloudflare R2/local storage, and medical record archiving.
 */
class ChatService
{
    public function __construct(
        protected ?StorageConfigService $storageConfig = null,
        protected ?MediaCompressionService $compression = null,
        protected ?MediaStorageLedgerService $ledger = null
    ) {
        $this->storageConfig ??= app(StorageConfigService::class);
        $this->compression ??= app(MediaCompressionService::class);
        $this->ledger ??= app(MediaStorageLedgerService::class);
    }

    public function getOrCreateConversation(int $patientId, int $clinicId): ChatConversation
    {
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

        if (empty($conversation->clinic_staff_id) && $doctorId) {
            $conversation->clinic_staff_id = $doctorId;
            $conversation->save();
        }

        return $conversation;
    }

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

    /**
     * Patient side "delete": hides everything up to now from the patient only. Nothing is
     * deleted; the clinic still sees the whole conversation, and new messages show normally.
     */
    public function clearForPatient(ChatConversation $conversation, Patient $patient): void
    {
        $lastId = (int) ChatMessage::where('chat_conversation_id', $conversation->id)->max('id');
        $conversation->forceFill([
            'patient_cleared_message_id' => $lastId ?: null,
            'patient_cleared_at' => now(),
        ])->save();

        $this->logConversationAction($conversation, 'chat.patient_cleared', 'Patient cleared the chat from their own view', $patient, ['up_to_message_id' => $lastId]);
    }

    /**
     * Clinic side: archive moves the chat out of the main inbox (never deletes it).
     */
    public function setClinicArchived(ChatConversation $conversation, ClinicStaff $staff, bool $archived): void
    {
        $conversation->forceFill([
            'clinic_archived_at' => $archived ? now() : null,
            'clinic_archived_by' => $archived ? $staff->id : null,
        ])->save();

        $this->logConversationAction(
            $conversation,
            $archived ? 'chat.clinic_archived' : 'chat.clinic_unarchived',
            $archived ? 'Clinic archived the chat' : 'Clinic restored the chat from the archive',
            $staff
        );
    }

    private function logConversationAction(ChatConversation $conversation, string $action, string $description, ClinicStaff|Patient $actor, array $metadata = []): void
    {
        try {
            app(\App\Services\ActivityLogService::class)->log(
                (int) $conversation->clinic_id ?: null,
                $action,
                $description,
                $conversation,
                get_class($actor),
                (int) $actor->id,
                'success',
                $metadata + ['conversation_id' => $conversation->id, 'patient_id' => $conversation->patient_id]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Chat action audit log failed', ['action' => $action, 'conversation_id' => $conversation->id, 'error' => $e->getMessage()]);
        }
    }
    public function getMessages(ChatConversation $conversation, int $perPage = 30)
    {
        return ChatMessage::where('chat_conversation_id', $conversation->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Send a message (text, voice, video, or compressed ephemeral attachment).
     *
     * @param  array<string, mixed>|string  $data
     * @return array<string, mixed>
     */
    public function sendMessage(
        ChatConversation $conversation,
        ClinicStaff|Patient $sender,
        array|string $data
    ): array {
        if (is_string($data)) {
            $data = ['message' => $data, 'type' => 'text'];
        }

        $this->storageConfig->applyRuntimeConfig();
        [$senderType, $senderId] = $this->resolveSenderInfo($sender);

        $messageText = $data['message'] ?? null;
        $attachmentFile = $data['attachment'] ?? null;
        $attachmentBytes = $data['attachment_bytes'] ?? null;
        $duration = isset($data['duration']) ? (int) $data['duration'] : null;
        $type = $data['type'] ?? 'text';

        $attachmentPath = $data['attachment_path'] ?? null;
        $storageDisk = $data['storage_disk'] ?? null;
        $fileName = $data['file_name'] ?? null;
        $fileSize = $data['file_size'] ?? null;
        $fileSizeBytes = isset($data['file_size_bytes']) ? (int) $data['file_size_bytes'] : null;
        $originalSizeBytes = null;
        $mimeTypeForLedger = null;
        $attachmentExpiresAt = null;

        if ($attachmentFile instanceof UploadedFile) {
            $mime = strtolower((string) ($attachmentFile->getMimeType() ?? 'application/octet-stream'));
            $ext = $this->compression->sanitizeExtension((string) ($attachmentFile->getClientOriginalExtension() ?: $attachmentFile->guessExtension() ?: ''), '');
            if ($this->compression->isDangerousMime($mime)) {
                throw new \InvalidArgumentException(__('نوع الملف المرفق غير مسموح به لأسباب أمنية.'));
            }
            $sizeCheck = $this->compression->validateSizeLimits((int) $attachmentFile->getSize(), $mime, $ext);
            if (! $sizeCheck['valid']) {
                throw new \InvalidArgumentException((string) $sizeCheck['message']);
            }

            if (str_starts_with($mime, 'audio/')) {
                $type = 'voice';
            } elseif ($type === 'text') {
                if (str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'mov', 'avi', 'mkv', '3gp', '3gpp'], true)) {
                    $type = 'video';
                } else {
                    $type = 'attachment';
                }
            }

            $processed = $this->compression->processUploadedFile($attachmentFile, 'standard');
            $originalDisplayName = basename(trim((string) $attachmentFile->getClientOriginalName()));
            $fileName = $originalDisplayName !== '' ? $originalDisplayName : $processed['file_name'];
            $fileSizeBytes = $processed['stored_size'];
            $originalSizeBytes = $processed['original_size'];
            $fileSize = (! empty($data['file_size']) && ! $processed['compressed'])
                ? (string) $data['file_size']
                : $this->formatFileSize($fileSizeBytes);
            $mimeTypeForLedger = $processed['mime_type'];

            $targetDisk = $this->storageConfig->privateDisk();
            $subFolder = $type === 'voice' ? 'voices' : 'attachments';
            $folder = "chat/temp/{$conversation->clinic_id}/{$conversation->id}/{$subFolder}";
            $safeName = Str::random(40).($processed['extension'] !== '' ? '.'.$processed['extension'] : '');
            $attachmentPath = $folder.'/'.$safeName;

            $putOptions = ['visibility' => 'private'];
            if ($targetDisk === 'r2_private') {
                $putOptions['ContentType'] = $processed['mime_type'] ?: 'application/octet-stream';
            }

            if ($processed['bytes'] === null || (! $processed['compressed'] && strlen($processed['bytes']) === 0 && (int) $attachmentFile->getSize() > 0)) {
                $realPath = $attachmentFile->getRealPath();
                $streamed = false;
                if ($realPath && is_file($realPath) && (@filesize($realPath) ?: 0) > 0) {
                    $stream = @fopen($realPath, 'rb');
                    if (is_resource($stream)) {
                        try {
                            $streamed = (bool) Storage::disk($targetDisk)->writeStream($attachmentPath, $stream, $putOptions);
                        } finally {
                            fclose($stream);
                        }
                    }
                }

                if (! $streamed) {
                    $storedPath = $attachmentFile->storeAs($folder, $safeName, ['disk' => $targetDisk] + $putOptions);
                    if (! is_string($storedPath) || $storedPath === '') {
                        throw new \RuntimeException('Unable to store chat attachment.');
                    }
                    $attachmentPath = $storedPath;
                }
            } else {
                $stored = Storage::disk($targetDisk)->put($attachmentPath, $processed['bytes'], $putOptions);
                if (! $stored) {
                    throw new \RuntimeException('Unable to store chat attachment.');
                }
            }

            $storageDisk = $targetDisk;
            $attachmentExpiresAt = now()->addDays($this->storageConfig->chatRetentionDays());
        } elseif (is_string($attachmentBytes) && $attachmentBytes !== '') {
            $rawMime = strtolower((string) ($data['attachment_mime'] ?? 'application/octet-stream'));
            $detectedMime = $this->compression->detectActualMime($attachmentBytes, $rawMime);
            if ($this->compression->isDangerousMime($rawMime) || $this->compression->isDangerousMime($detectedMime)) {
                throw new \InvalidArgumentException(__('نوع الملف المرفق غير مسموح به لأسباب أمنية.'));
            }
            $rawName = basename(trim((string) ($fileName ?: 'attachment')));
            $rawExt = $this->compression->sanitizeExtension(pathinfo($rawName, PATHINFO_EXTENSION), '');
            $sizeCheck = $this->compression->validateSizeLimits(strlen($attachmentBytes), $rawMime, $rawExt);
            if (! $sizeCheck['valid']) {
                throw new \InvalidArgumentException((string) $sizeCheck['message']);
            }

            $processed = $this->compression->processBytes($attachmentBytes, $rawName, $rawExt, $rawMime, 'standard');
            $fileName = $rawName !== '' ? $rawName : $processed['file_name'];
            $fileSizeBytes = $processed['stored_size'];
            $originalSizeBytes = $processed['original_size'];
            $fileSize = (! empty($data['file_size']) && ! $processed['compressed'])
                ? (string) $data['file_size']
                : $this->formatFileSize($fileSizeBytes);
            $mimeTypeForLedger = $processed['mime_type'];

            $targetDisk = $this->storageConfig->privateDisk();
            $subFolder = $type === 'voice' ? 'voices' : 'attachments';
            $folder = "chat/temp/{$conversation->clinic_id}/{$conversation->id}/{$subFolder}";
            $attachmentPath = $folder.'/'.Str::random(40).($processed['extension'] !== '' ? '.'.$processed['extension'] : '');

            $putOptions = ['visibility' => 'private'];
            if ($targetDisk === 'r2_private') {
                $putOptions['ContentType'] = $processed['mime_type'] ?: 'application/octet-stream';
            }

            $stored = Storage::disk($targetDisk)->put($attachmentPath, $processed['bytes'], $putOptions);
            if (! $stored) {
                throw new \RuntimeException('Unable to store chat attachment.');
            }

            $storageDisk = $targetDisk;
            $attachmentExpiresAt = now()->addDays($this->storageConfig->chatRetentionDays());
        } elseif (! empty($attachmentPath)) {
            $storageDisk = $storageDisk ?: $this->storageConfig->privateDisk();
            $attachmentExpiresAt = $data['attachment_expires_at'] ?? now()->addDays($this->storageConfig->chatRetentionDays());
        }

        if ($sender instanceof ClinicStaff) {
            $conversation->clinic_staff_id = $sender->id;
        } else {
            // A patient writing again brings an archived chat back to the clinic's inbox.
            $conversation->clinic_archived_at = null;
            $conversation->clinic_archived_by = null;
        }

        $conversation->last_message_at = now();
        $conversation->save();

        $chatMessage = ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type' => $senderType,
            'sender_id' => $senderId,
            'type' => $type,
            'message' => $messageText,
            'attachment_path' => $attachmentPath,
            'storage_disk' => $storageDisk,
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'file_size_bytes' => $fileSizeBytes,
            'duration' => $duration,
            'is_read' => false,
            'attachment_expires_at' => $attachmentExpiresAt,
        ]);

        if (! empty($attachmentPath) && $storageDisk) {
            $this->ledger->recordUpload(
                category: 'chat',
                disk: $storageDisk,
                path: $attachmentPath,
                storedSizeBytes: $fileSizeBytes ?? 0,
                originalSizeBytes: $originalSizeBytes ?? ($fileSizeBytes ?? 0),
                clinicId: (int) $conversation->clinic_id,
                mimeType: $mimeTypeForLedger,
                entityType: ChatMessage::class,
                entityId: (int) $chatMessage->id
            );

            if ($type === 'video' && $this->storageConfig->isFfmpegEnabled() && $this->compression->isFfmpegAvailable()) {
                try {
                    CompressVideoJob::dispatch(
                        modelClass: ChatMessage::class,
                        modelId: (int) $chatMessage->id,
                        pathColumn: 'attachment_path',
                        disk: $storageDisk,
                        path: $attachmentPath,
                        category: 'chat',
                        clinicId: (int) $conversation->clinic_id,
                        diskColumn: 'storage_disk',
                        sizeColumn: 'file_size_bytes'
                    )->onQueue(\App\Support\Queues::BACKGROUND);
                } catch (\Throwable $e) {
                    Log::debug('ChatService: CompressVideoJob dispatch skipped: '.$e->getMessage());
                }
            }
        }

        try {
            broadcast(new MessageSent($conversation, $chatMessage));
        } catch (\Throwable $exception) {
            report($exception);
        }

        try {
            SendChatMessagePushNotification::dispatch($conversation->id, $chatMessage->id, $conversation->clinic_id)
                ->onQueue(\App\Support\Queues::NOTIFICATIONS);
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
     * Atomically validate, store, persist, and broadcast a batch of messages.
     *
     * All items are validated before any file is written or DB row inserted.
     * DB writes execute inside a single transaction; stored files are cleaned up
     * on failure; broadcasts and background jobs run only after commit.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, ChatMessage>
     */
    public function sendMessagesBatch(
        ChatConversation $conversation,
        ClinicStaff|Patient $sender,
        array $items
    ): array {
        if ($items === []) {
            return [];
        }

        $this->storageConfig->applyRuntimeConfig();
        [$senderType, $senderId] = $this->resolveSenderInfo($sender);

        // Phase 1: Validate every item before touching storage or database.
        foreach ($items as $data) {
            $attachmentFile = $data['attachment'] ?? null;
            $attachmentBytes = $data['attachment_bytes'] ?? null;

            if ($attachmentFile instanceof UploadedFile) {
                $mime = strtolower((string) ($attachmentFile->getMimeType() ?? 'application/octet-stream'));
                $ext = $this->compression->sanitizeExtension((string) ($attachmentFile->getClientOriginalExtension() ?: $attachmentFile->guessExtension() ?: ''), '');
                if ($this->compression->isDangerousMime($mime)) {
                    throw new \InvalidArgumentException(__('نوع الملف المرفق غير مسموح به لأسباب أمنية.'));
                }
                $sizeCheck = $this->compression->validateSizeLimits((int) $attachmentFile->getSize(), $mime, $ext);
                if (! $sizeCheck['valid']) {
                    throw new \InvalidArgumentException((string) $sizeCheck['message']);
                }
            } elseif (is_string($attachmentBytes) && $attachmentBytes !== '') {
                $rawMime = strtolower((string) ($data['attachment_mime'] ?? 'application/octet-stream'));
                $detectedMime = $this->compression->detectActualMime($attachmentBytes, $rawMime);
                if ($this->compression->isDangerousMime($rawMime) || $this->compression->isDangerousMime($detectedMime)) {
                    throw new \InvalidArgumentException(__('نوع الملف المرفق غير مسموح به لأسباب أمنية.'));
                }
                $rawName = basename(trim((string) (($data['file_name'] ?? null) ?: 'attachment')));
                $rawExt = $this->compression->sanitizeExtension(pathinfo($rawName, PATHINFO_EXTENSION), '');
                $sizeCheck = $this->compression->validateSizeLimits(strlen($attachmentBytes), $rawMime, $rawExt);
                if (! $sizeCheck['valid']) {
                    throw new \InvalidArgumentException((string) $sizeCheck['message']);
                }
            }
        }

        // Phase 2: Process and store files, tracking written objects for rollback cleanup.
        $preparedEntries = [];
        $storedObjects = [];

        try {
            foreach ($items as $data) {
                $messageText = $data['message'] ?? null;
                $attachmentFile = $data['attachment'] ?? null;
                $attachmentBytes = $data['attachment_bytes'] ?? null;
                $duration = isset($data['duration']) ? (int) $data['duration'] : null;
                $type = $data['type'] ?? 'text';

                $attachmentPath = $data['attachment_path'] ?? null;
                $storageDisk = $data['storage_disk'] ?? null;
                $fileName = $data['file_name'] ?? null;
                $fileSize = $data['file_size'] ?? null;
                $fileSizeBytes = isset($data['file_size_bytes']) ? (int) $data['file_size_bytes'] : null;
                $originalSizeBytes = null;
                $mimeTypeForLedger = null;
                $attachmentExpiresAt = null;

                if ($attachmentFile instanceof UploadedFile) {
                    $mime = strtolower((string) ($attachmentFile->getMimeType() ?? 'application/octet-stream'));
                    $ext = $this->compression->sanitizeExtension((string) ($attachmentFile->getClientOriginalExtension() ?: $attachmentFile->guessExtension() ?: ''), '');

                    if (str_starts_with($mime, 'audio/')) {
                        $type = 'voice';
                    } elseif ($type === 'text') {
                        if (str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'mov', 'avi', 'mkv', '3gp', '3gpp'], true)) {
                            $type = 'video';
                        } else {
                            $type = 'attachment';
                        }
                    }

                    $processed = $this->compression->processUploadedFile($attachmentFile, 'standard');
                    $originalDisplayName = basename(trim((string) $attachmentFile->getClientOriginalName()));
                    $fileName = $originalDisplayName !== '' ? $originalDisplayName : $processed['file_name'];
                    $fileSizeBytes = $processed['stored_size'];
                    $originalSizeBytes = $processed['original_size'];
                    $fileSize = (! empty($data['file_size']) && ! $processed['compressed'])
                        ? (string) $data['file_size']
                        : $this->formatFileSize($fileSizeBytes);
                    $mimeTypeForLedger = $processed['mime_type'];

                    $targetDisk = $this->storageConfig->privateDisk();
                    $subFolder = $type === 'voice' ? 'voices' : 'attachments';
                    $folder = "chat/temp/{$conversation->clinic_id}/{$conversation->id}/{$subFolder}";
                    $safeName = Str::random(40).($processed['extension'] !== '' ? '.'.$processed['extension'] : '');
                    $attachmentPath = $folder.'/'.$safeName;

                    $putOptions = ['visibility' => 'private'];
                    if ($targetDisk === 'r2_private') {
                        $putOptions['ContentType'] = $processed['mime_type'] ?: 'application/octet-stream';
                    }

                    if ($processed['bytes'] === null || (! $processed['compressed'] && strlen($processed['bytes']) === 0 && (int) $attachmentFile->getSize() > 0)) {
                        $realPath = $attachmentFile->getRealPath();
                        $streamed = false;
                        if ($realPath && is_file($realPath) && (@filesize($realPath) ?: 0) > 0) {
                            $stream = @fopen($realPath, 'rb');
                            if (is_resource($stream)) {
                                try {
                                    $streamed = (bool) Storage::disk($targetDisk)->writeStream($attachmentPath, $stream, $putOptions);
                                } finally {
                                    fclose($stream);
                                }
                            }
                        }

                        if (! $streamed) {
                            $storedPath = $attachmentFile->storeAs($folder, $safeName, ['disk' => $targetDisk] + $putOptions);
                            if (! is_string($storedPath) || $storedPath === '') {
                                throw new \RuntimeException('Unable to store chat attachment.');
                            }
                            $attachmentPath = $storedPath;
                        }
                    } else {
                        $stored = Storage::disk($targetDisk)->put($attachmentPath, $processed['bytes'], $putOptions);
                        if (! $stored) {
                            throw new \RuntimeException('Unable to store chat attachment.');
                        }
                    }

                    $storageDisk = $targetDisk;
                    $storedObjects[] = ['disk' => $storageDisk, 'path' => $attachmentPath];
                    $attachmentExpiresAt = now()->addDays($this->storageConfig->chatRetentionDays());
                } elseif (is_string($attachmentBytes) && $attachmentBytes !== '') {
                    $rawMime = strtolower((string) ($data['attachment_mime'] ?? 'application/octet-stream'));
                    $rawName = basename(trim((string) ($fileName ?: 'attachment')));
                    $rawExt = $this->compression->sanitizeExtension(pathinfo($rawName, PATHINFO_EXTENSION), '');

                    $processed = $this->compression->processBytes($attachmentBytes, $rawName, $rawExt, $rawMime, 'standard');
                    $fileName = $rawName !== '' ? $rawName : $processed['file_name'];
                    $fileSizeBytes = $processed['stored_size'];
                    $originalSizeBytes = $processed['original_size'];
                    $fileSize = (! empty($data['file_size']) && ! $processed['compressed'])
                        ? (string) $data['file_size']
                        : $this->formatFileSize($fileSizeBytes);
                    $mimeTypeForLedger = $processed['mime_type'];

                    $targetDisk = $this->storageConfig->privateDisk();
                    $subFolder = $type === 'voice' ? 'voices' : 'attachments';
                    $folder = "chat/temp/{$conversation->clinic_id}/{$conversation->id}/{$subFolder}";
                    $attachmentPath = $folder.'/'.Str::random(40).($processed['extension'] !== '' ? '.'.$processed['extension'] : '');

                    $putOptions = ['visibility' => 'private'];
                    if ($targetDisk === 'r2_private') {
                        $putOptions['ContentType'] = $processed['mime_type'] ?: 'application/octet-stream';
                    }

                    $stored = Storage::disk($targetDisk)->put($attachmentPath, $processed['bytes'], $putOptions);
                    if (! $stored) {
                        throw new \RuntimeException('Unable to store chat attachment.');
                    }

                    $storageDisk = $targetDisk;
                    $storedObjects[] = ['disk' => $storageDisk, 'path' => $attachmentPath];
                    $attachmentExpiresAt = now()->addDays($this->storageConfig->chatRetentionDays());
                } elseif (! empty($attachmentPath)) {
                    $storageDisk = $storageDisk ?: $this->storageConfig->privateDisk();
                    $attachmentExpiresAt = $data['attachment_expires_at'] ?? now()->addDays($this->storageConfig->chatRetentionDays());
                }

                $preparedEntries[] = [
                    'attributes' => [
                        'chat_conversation_id' => $conversation->id,
                        'sender_type' => $senderType,
                        'sender_id' => $senderId,
                        'type' => $type,
                        'message' => $messageText,
                        'attachment_path' => $attachmentPath,
                        'storage_disk' => $storageDisk,
                        'file_name' => $fileName,
                        'file_size' => $fileSize,
                        'file_size_bytes' => $fileSizeBytes,
                        'duration' => $duration,
                        'is_read' => false,
                        'attachment_expires_at' => $attachmentExpiresAt,
                    ],
                    'type' => $type,
                    'attachment_path' => $attachmentPath,
                    'storage_disk' => $storageDisk,
                    'file_size_bytes' => $fileSizeBytes,
                    'original_size_bytes' => $originalSizeBytes,
                    'mime_type_for_ledger' => $mimeTypeForLedger,
                ];
            }

            // Phase 3: Persist all messages atomically inside a single DB transaction.
            $savedMessages = DB::connection($conversation->getConnectionName())->transaction(function () use ($conversation, $sender, $preparedEntries): array {
                if ($sender instanceof ClinicStaff) {
                    $conversation->clinic_staff_id = $sender->id;
                } else {
                    $conversation->clinic_archived_at = null;
                    $conversation->clinic_archived_by = null;
                }

                $conversation->last_message_at = now();
                $conversation->save();

                $created = [];
                foreach ($preparedEntries as $entry) {
                    $created[] = ChatMessage::create($entry['attributes']);
                }

                return $created;
            });
        } catch (\Throwable $e) {
            foreach ($storedObjects as $obj) {
                try {
                    Storage::disk($obj['disk'])->delete($obj['path']);
                } catch (\Throwable $cleanupException) {
                    Log::warning('ChatService: Failed cleaning up stored attachment after batch error: '.$cleanupException->getMessage());
                }
            }

            throw $e;
        }

        // Phase 4: Record ledger entries, dispatch jobs, and broadcast ONLY after commit.
        foreach ($savedMessages as $index => $chatMessage) {
            $meta = $preparedEntries[$index];
            $attachmentPath = $meta['attachment_path'];
            $storageDisk = $meta['storage_disk'];

            if (! empty($attachmentPath) && $storageDisk) {
                $this->ledger->recordUpload(
                    category: 'chat',
                    disk: $storageDisk,
                    path: $attachmentPath,
                    storedSizeBytes: $meta['file_size_bytes'] ?? 0,
                    originalSizeBytes: $meta['original_size_bytes'] ?? ($meta['file_size_bytes'] ?? 0),
                    clinicId: (int) $conversation->clinic_id,
                    mimeType: $meta['mime_type_for_ledger'],
                    entityType: ChatMessage::class,
                    entityId: (int) $chatMessage->id
                );

                if ($meta['type'] === 'video' && $this->storageConfig->isFfmpegEnabled() && $this->compression->isFfmpegAvailable()) {
                    try {
                        CompressVideoJob::dispatch(
                            modelClass: ChatMessage::class,
                            modelId: (int) $chatMessage->id,
                            pathColumn: 'attachment_path',
                            disk: $storageDisk,
                            path: $attachmentPath,
                            category: 'chat',
                            clinicId: (int) $conversation->clinic_id,
                            diskColumn: 'storage_disk',
                            sizeColumn: 'file_size_bytes'
                        )->onQueue(\App\Support\Queues::BACKGROUND);
                    } catch (\Throwable $e) {
                        Log::debug('ChatService: CompressVideoJob dispatch skipped: '.$e->getMessage());
                    }
                }
            }

            try {
                broadcast(new MessageSent($conversation, $chatMessage));
            } catch (\Throwable $exception) {
                report($exception);
            }

            try {
                SendChatMessagePushNotification::dispatch($conversation->id, $chatMessage->id, $conversation->clinic_id)
                    ->onQueue(\App\Support\Queues::NOTIFICATIONS);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $savedMessages;
    }

    /**
     * Confirm that the recipient safely cached the attachment locally, then purge it from R2/server.
     *
     * @return array<string, mixed>
     */
    public function confirmAttachmentDownload(
        ChatConversation $conversation,
        int $messageId,
        ClinicStaff|Patient $actor
    ): array {
        $this->storageConfig->applyRuntimeConfig();
        [$actorType] = $this->resolveSenderInfo($actor);
        $conn = $conversation->getConnectionName();

        $result = DB::connection($conn)->transaction(function () use ($conversation, $messageId, $actorType): array {
            $message = ChatMessage::where('chat_conversation_id', $conversation->id)
                ->whereKey($messageId)
                ->lockForUpdate()
                ->first();

            if (! $message) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => __('الرسالة المطلوبة غير موجودة.'),
                ];
            }

            if ($message->sender_type === $actorType) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => __('لا يمكن للمرسل تأكيد استلام مرفق أرسله بنفسه.'),
                ];
            }

            if (empty($message->attachment_path)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('هذه الرسالة لا تحتوي على مرفق.'),
                ];
            }

            if ($message->attachment_purged_at !== null) {
                return [
                    'success' => true,
                    'status_code' => 200,
                    'purged' => true,
                    'already_purged' => true,
                    'message' => __('تم حذف المرفق من الخادم مسبقاً.'),
                ];
            }

            $message->downloaded_by_recipient_at = $message->downloaded_by_recipient_at ?? now();
            $message->save();

            return ['success' => true, 'status_code' => 200, 'purge' => $this->storageConfig->isChatEphemeralEnabled(), 'message_model' => $message];
        });

        if (! ($result['success'] ?? false) || ! array_key_exists('purge', $result)) {
            return $result;
        }

        // The file is deleted from storage after the row lock is released (a slow R2 call must not
        // hold the message locked); only then is it marked purged, so a failed delete is retried later.
        $purged = false;
        if ($result['purge'] && $this->deleteAttachmentFiles($result['message_model'])) {
            ChatMessage::whereKey($messageId)->whereNull('attachment_purged_at')->update(['attachment_purged_at' => now()]);
            $purged = true;
        }

        return [
            'success' => true,
            'status_code' => 200,
            'purged' => $purged,
            'already_purged' => false,
            'message' => $purged
                ? __('تم تأكيد التحميل وحذف المرفق مؤقتاً من الخادم.')
                : __('تم تسجيل استلام المرفق بنجاح.'),
        ];
    }

    /**
     * Copy a chat attachment (image or PDF/document) into the patient's permanent medical record.
     * Supports copying from server/R2 or falling back to doctor's locally cached file if already purged.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function saveAttachmentToMedicalRecord(
        ChatConversation $conversation,
        int $messageId,
        ClinicStaff $staff,
        array $options = [],
        ?UploadedFile $fallbackFile = null
    ): array {
        if (! $this->canAccess($conversation, $staff) || ! $this->canArchiveMedicalRecord($staff)) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => __('غير مصرح لك بحفظ مرفقات هذه المحادثة في السجل الطبي.'),
            ];
        }

        $this->storageConfig->applyRuntimeConfig();
        $recordType = ($options['record_type'] ?? 'lab_report') === 'prescription' ? 'prescription' : 'lab_report';
        $conn = $conversation->getConnectionName();

        // Reading the file from storage, compressing it and uploading the copy can take seconds:
        // it happens before the message row is locked; the lock only covers recording the result.
        $message = ChatMessage::where('chat_conversation_id', $conversation->id)
            ->whereKey($messageId)
            ->first();

        if (! $message || empty($message->attachment_path)) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المرفق المطلوب غير موجود.'),
            ];
        }

        if (in_array($message->type, ['voice', 'video'], true)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('يمكن حفظ الصور والمستندات الطبية فقط في السجل الطبي.'),
            ];
        }

        if ($recordType === 'lab_report' && $message->saved_lab_report_id) {
            return [
                'success' => true,
                'status_code' => 200,
                'already_saved' => true,
                'record_type' => 'lab_report',
                'record_id' => $message->saved_lab_report_id,
                'message' => __('تم حفظ هذا المرفق مسبقاً في تحاليل المريض.'),
            ];
        }

        if ($recordType === 'prescription' && $message->saved_prescription_id) {
            return [
                'success' => true,
                'status_code' => 200,
                'already_saved' => true,
                'record_type' => 'prescription',
                'record_id' => $message->saved_prescription_id,
                'message' => __('تم حفظ هذا المرفق مسبقاً في روشتات المريض.'),
            ];
        }

        $rawBytes = null;
        $sourceExtension = strtolower(pathinfo((string) $message->attachment_path, PATHINFO_EXTENSION));
        if ($message->attachment_purged_at === null) {
            $sourceDisk = $this->storageConfig->resolveDiskForPath($message->storage_disk, $message->attachment_path, true);
            if (Storage::disk($sourceDisk)->exists($message->attachment_path)) {
                $rawBytes = Storage::disk($sourceDisk)->get($message->attachment_path);
            }
        }

        if (($rawBytes === null || $rawBytes === '') && $fallbackFile instanceof UploadedFile) {
            $realPath = $fallbackFile->getRealPath();
            $rawBytes = ($realPath && is_file($realPath)) ? (string) @file_get_contents($realPath) : null;
            $sourceExtension = $this->compression->sanitizeExtension(
                (string) ($fallbackFile->guessExtension() ?: $fallbackFile->getClientOriginalExtension() ?: ''),
                $sourceExtension
            );
        }

        if ($rawBytes === null || $rawBytes === '') {
            return [
                'success' => false,
                'status_code' => 410,
                'message' => __('تعذر العثور على ملف المرفق على الخادم أو تم حذفه.'),
            ];
        }

        $detectedMime = $this->compression->detectActualMime($rawBytes, 'application/octet-stream');
        if ($this->compression->isDangerousMime($detectedMime)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('نوع الملف غير مسموح بحفظه في السجل الطبي.'),
            ];
        }

        $fileName = basename((string) ($message->file_name ?: basename($message->attachment_path)));
        $extensionFromMime = match ($detectedMime) {
            'image/webp' => 'webp',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            default => '',
        };
        $resolvedExt = $extensionFromMime !== ''
            ? $extensionFromMime
            : $this->compression->sanitizeExtension($sourceExtension ?: pathinfo($fileName, PATHINFO_EXTENSION), '');

        if (! in_array($resolvedExt, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('يمكن حفظ الصور (JPG/PNG/WebP) وملفات PDF فقط في السجل الطبي.'),
            ];
        }

        $sizeCheck = $this->compression->validateSizeLimits(strlen($rawBytes), $detectedMime, $resolvedExt);
        if (! $sizeCheck['valid']) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => (string) $sizeCheck['message'],
            ];
        }

        // Re-compress raw raster images with the high-legibility medical profile.
        $processed = $this->compression->processBytes($rawBytes, $fileName, $resolvedExt, $detectedMime, 'medical');
        $finalBytes = $processed['bytes'];
        $finalExtension = $processed['extension'];
        $finalMime = $processed['mime_type'] ?: $detectedMime;
        $storedBytes = $processed['stored_size'];
        $originalBytes = $processed['original_size'];

        $clinicId = (int) $conversation->clinic_id;
        $patientId = (int) $conversation->patient_id;
        $targetDisk = $this->storageConfig->privateDisk();
        $dirPrefix = $recordType === 'prescription' ? 'prescriptions' : 'lab_reports';
        $permanentPath = "{$dirPrefix}/{$clinicId}/{$patientId}/".Str::random(24).'.'.$finalExtension;

        $putOptions = ['visibility' => 'private'];
        if ($targetDisk === 'r2_private') {
            $putOptions['ContentType'] = $finalMime;
        }

        if (! Storage::disk($targetDisk)->put($permanentPath, $finalBytes, $putOptions)) {
            throw new \RuntimeException('Failed to archive chat attachment into medical records.');
        }

        $alreadySaved = null;

        $doctorId = $staff->staff_type === 'doctor'
            ? $staff->id
            : ($conversation->clinic_staff_id ?: $staff->id);
        $title = trim((string) ($options['title'] ?? '')) ?: pathinfo($fileName, PATHINFO_FILENAME) ?: __('مستند طبي من المحادثة');

        try {
            $record = DB::connection($conn)->transaction(function () use ($conversation, $messageId, $recordType, $clinicId, $patientId, $doctorId, $title, $options, $permanentPath, $fileName, $finalExtension, $storedBytes, &$alreadySaved) {
                $message = ChatMessage::where('chat_conversation_id', $conversation->id)
                    ->whereKey($messageId)
                    ->lockForUpdate()
                    ->first();
                // Saved by another tap while the file was being copied: keep the first record.
                $savedId = $message ? ($recordType === 'prescription' ? $message->saved_prescription_id : $message->saved_lab_report_id) : null;
                if (! $message || $savedId) {
                    $alreadySaved = $savedId;

                    return null;
                }
                if ($recordType === 'prescription') {
                    $record = Prescription::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'doctor_id' => $doctorId,
                        'source' => 'chat_archive',
                        'title' => $title,
                        'prescription_date' => now()->toDateString(),
                        'notes' => $options['notes'] ?? 'تم الحفظ من المحادثة الطبية',
                        'file_path' => $permanentPath,
                        'file_name' => $fileName,
                        'file_type' => $finalExtension,
                        'file_size' => $storedBytes,
                    ]);
                    app(MedicalDocumentAuditService::class)->record('prescription', $record, 'created');
                    $message->saved_prescription_id = $record->id;
                } else {
                    $record = LabReport::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'doctor_id' => $doctorId,
                        'source' => 'chat_archive',
                        'title' => $title,
                        'lab_name' => $options['lab_name'] ?? __('مرفق من المحادثة'),
                        'report_date' => now()->toDateString(),
                        'status' => 'طبيعي',
                        'notes' => $options['notes'] ?? 'تم الحفظ من المحادثة الطبية',
                        'file_path' => $permanentPath,
                        'file_name' => $fileName,
                        'file_type' => $finalExtension,
                        'file_size' => $storedBytes,
                    ]);
                    app(MedicalDocumentAuditService::class)->record('lab_report', $record, 'created');
                    $message->saved_lab_report_id = $record->id;
                }

                $message->save();

                return $record;
            });
        } catch (\Throwable $e) {
            try {
                Storage::disk($targetDisk)->delete($permanentPath);
            } catch (\Throwable) {
            }
            throw $e;
        }

        if ($record === null) {
            try {
                Storage::disk($targetDisk)->delete($permanentPath);
            } catch (\Throwable) {
            }
            if (! $alreadySaved) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => __('المرفق المطلوب غير موجود.'),
                ];
            }

            return [
                'success' => true,
                'status_code' => 200,
                'already_saved' => true,
                'record_type' => $recordType,
                'record_id' => $alreadySaved,
                'message' => $recordType === 'prescription'
                    ? __('تم حفظ هذا المرفق مسبقاً في روشتات المريض.')
                    : __('تم حفظ هذا المرفق مسبقاً في تحاليل المريض.'),
            ];
        }

        $this->ledger->recordUpload(
            category: 'medical',
            disk: $targetDisk,
            path: $permanentPath,
            storedSizeBytes: $storedBytes,
            originalSizeBytes: $originalBytes,
            clinicId: $clinicId,
            mimeType: $finalMime,
            entityType: $recordType === 'prescription' ? Prescription::class : LabReport::class,
            entityId: (int) $record->id
        );

        return [
            'success' => true,
            'status_code' => 201,
            'already_saved' => false,
            'record_type' => $recordType,
            'record_id' => $record->id,
            'message' => $recordType === 'prescription'
                ? __('تم حفظ المرفق في سجل الروشتات الطبية للمريض بنجاح.')
                : __('تم حفظ المرفق في سجل تحاليل المريض بنجاح.'),
        ];
    }

    /**
     * Scheduled cleanup: delete chat attachments whose retention TTL has expired.
     *
     * @return array{purged: int, failed: int, total: int}
     */
    public function purgeExpiredAttachments(): array
    {
        $this->storageConfig->applyRuntimeConfig();

        $purgedCount = 0;
        $failedCount = 0;
        $totalCount = 0;

        ChatMessage::query()
            ->whereNotNull('attachment_path')
            ->whereNull('attachment_purged_at')
            ->whereNotNull('attachment_expires_at')
            ->where('attachment_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($expired) use (&$purgedCount, &$failedCount, &$totalCount): void {
                $totalCount += $expired->count();

                foreach ($expired as $message) {
                    try {
                        if ($this->deleteAttachmentFiles($message)) {
                            $message->attachment_purged_at = now();
                            $message->save();
                            $purgedCount++;
                        } else {
                            $failedCount++;
                        }
                    } catch (\Throwable $e) {
                        $failedCount++;
                        Log::warning("ChatService: Failed purging expired chat message [{$message->id}]: ".$e->getMessage());
                    }
                }
            });

        return [
            'purged' => $purgedCount,
            'failed' => $failedCount,
            'total' => $totalCount,
        ];
    }

    public function markAsRead(ChatConversation $conversation, ClinicStaff|Patient $reader): void
    {
        [$readerType] = $this->resolveSenderInfo($reader);
        $otherSenderType = $readerType === 'patient' ? 'staff' : 'patient';

        $updated = ChatMessage::where('chat_conversation_id', $conversation->id)
            ->where('sender_type', $otherSenderType)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($updated > 0) {
            broadcast(new MessagesRead($conversation->id, $readerType, (int) $conversation->clinic_id));
        }
    }

    public function canAccess(ChatConversation $conversation, ClinicStaff|Patient $user): bool
    {
        if ($user instanceof ClinicStaff) {
            return (int) $conversation->clinic_id === (int) $user->clinic_id
                && $user->hasPermission('manage_chat');
        }

        return (int) $conversation->patient_id === (int) $user->id;
    }

    public function canArchiveMedicalRecord(ClinicStaff $staff): bool
    {
        return in_array($staff->staff_type, ['doctor', 'assistant_doctor'], true)
            || $staff->hasPermission('manage_patients')
            || $staff->hasPermission('manage_clinic_settings');
    }

    private function deleteAttachmentFiles(ChatMessage $message): bool
    {
        $path = (string) $message->attachment_path;
        if ($path === '') {
            return true;
        }

        $candidates = array_values(array_unique(array_filter([
            $message->storage_disk,
            $this->storageConfig->privateDisk(),
            'local',
            'public',
        ])));

        $hadError = false;
        $deletedAny = false;
        $stillExists = false;

        foreach ($candidates as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    if (Storage::disk($disk)->delete($path)) {
                        $this->ledger->markPurged($disk, $path);
                        $deletedAny = true;
                    } else {
                        $stillExists = true;
                    }
                }
            } catch (\Throwable $e) {
                $hadError = true;
                Log::warning("ChatService::deleteAttachmentFiles failed on disk [{$disk}] for [{$path}]: ".$e->getMessage());
            }
        }

        if ($stillExists || ($hadError && ! $deletedAny)) {
            return false;
        }

        if ($message->storage_disk) {
            $this->ledger->markPurged($message->storage_disk, $path);
        }

        return true;
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function resolveSenderInfo(ClinicStaff|Patient $user): array
    {
        if ($user instanceof ClinicStaff) {
            return ['staff', $user->id];
        }

        return ['patient', $user->id];
    }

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
