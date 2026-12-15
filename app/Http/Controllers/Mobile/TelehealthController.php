<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Services\Mobile\TelehealthService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TelehealthController extends Controller
{
    use SerializesMobileApiPayload;

    private const CHAT_STICKERS = [
        '😊', '😍', '🥰', '😘', '😂', '🤣', '😇', '🤩', '😋', '😜', '🤪', '🤗',
        '🤔', '🤫', '😴', '😎', '🥳', '🥺', '😢', '😭', '😱', '🤯', '😷', '🤒',
        '🤕', '🤢', '🤧', '🥵', '🥶', '🤐', '🙄', '😌', '🤤', '😵‍💫', '🫡', '🥹',
        '🩺', '💊', '💉', '🩹', '🩸', '🌡️', '🧬', '🔬', '🩻', '🏥', '🚑', '🧑‍⚕️',
        '👨‍⚕️', '👩‍⚕️', '🦷', '🫀', '🫁', '🧠', '👶', '🧑‍🍼', '♿', '🍏', '🥗', '🥛',
        '💧', '🛌', '🧼', '🧴',
        '👍', '👎', '👏', '🙌', '🙏', '🤝', '✌️', '🤞', '👊', '✊', '🫶', '🤙',
        '👋', '✋', '👌', '🤌', '💪', '✍️', '🤳',
        '❤️', '💖', '💗', '💓', '💞', '💘', '💌', '💔', '❤️‍🔥', '❣️', '🌷', '🌸',
        '🌹', '🌺', '🌻', '💐', '✨', '⭐', '💫', '🔥', '💯',
    ];

    public function __construct(
        protected TelehealthService $telehealthService
    ) {}

    public function chat(): View
    {
        $data = $this->telehealthService->getChatData();

        return view('mobile.telehealth.chat', compact('data'));
    }

    public function videoCall(\Illuminate\Http\Request $request, ?string $roomId = null): View
    {
        $roomId = $roomId ?: $request->query('room_id');

        $data = $this->telehealthService->getVideoConsultationData($roomId);
        $isDoctor = auth('staff')->check();
        $data['back_url'] = $isDoctor ? route('mobile.doctor-admin.video-calls') : route('mobile.telehealth.chat');
        $data['exit_url'] = $data['back_url'];

        return view('mobile.telehealth.video-call', compact('data'));
    }

    public function audioCall(): View
    {
        $data = $this->telehealthService->getAudioConsultationData();
        $isDoctor = auth('staff')->check();
        $data['back_url'] = $isDoctor ? route('mobile.doctor-admin.video-calls') : route('mobile.telehealth.chat');
        $data['exit_url'] = $data['back_url'];

        return view('mobile.telehealth.audio-call', compact('data'));
    }

    public function qa(): View|RedirectResponse
    {
        $data = $this->telehealthService->getDoctorQAData();
        if (empty($data['clinic_name'])) {
            return redirect()->route('mobile.workspaces');
        }
        // Questions are open to every clinic; the chat shortcuts follow the medical-chat feature.
        $clinic = $this->telehealthService->resolveClinic();
        $data['chat_available'] = ! $clinic || $clinic->hasFeature('medical-chat');

        return view('mobile.telehealth.qa', compact('data'));
    }

    public function preCallCheck(\Illuminate\Http\Request $request): View
    {
        $roomId = $request->query('room_id') ?? $request->route('roomId');
        $callType = (string) $request->query('type', 'video');
        $data = $this->telehealthService->getPreCallCheckData($roomId, $callType);

        return view('mobile.telehealth.pre-call-check', compact('data'));
    }

    /**
     * Submit question in Q&A section.
     */
    public function submitQuestion(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|min:5|max:255',
            'details' => 'nullable|string|max:5000',
            'category_id' => 'nullable',
            'is_anonymous' => 'sometimes|boolean',
        ]);

        $patient = auth('patient')->user() ?? $request->user();
        abort_unless($this->isPatient($patient), 401, __('mobile.backend.common.login_patient_account_required'));
        $clinic = $this->telehealthService->resolveClinic();
        abort_unless($clinic, 422, __('mobile.backend.common.no_linked_clinic'));
        abort_unless(
            class_exists(\Modules\Patient\Models\QaQuestion::class)
                && \App\Support\TableCheck::exists('qa_questions'),
            503,
            __('mobile.backend.telehealth.consultations_unavailable')
        );

        try {
            $assignedDoctorId = null;
            if (\App\Support\TableCheck::exists('appointments')) {
                $assignedDoctorId = \App\Models\Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinic->id)
                    ->where('patient_id', $patient->id)
                    ->whereNotNull('clinic_staff_id')
                    ->whereNotIn('status', ['cancelled', 'canceled', 'rejected', 'no_show', 'expired'])
                    ->orderByDesc('appointment_date')
                    ->orderByDesc('start_time')
                    ->value('clinic_staff_id');
            }

            $eligibleDoctors = $clinic->staff()
                ->where('staff_type', 'doctor')
                ->where('is_active', true)
                ->where('kyc_status', 'approved');
            if ($assignedDoctorId) {
                $doctorId = (int) $eligibleDoctors->whereKey($assignedDoctorId)->value('id');
            } else {
                $doctorIds = $eligibleDoctors->orderBy('id')->limit(2)->pluck('id');
                $doctorId = $doctorIds->count() === 1 ? (int) $doctorIds->first() : null;
            }
            if (! $doctorId) {
                return $this->mobileApiResponse([
                    'success' => false,
                    'message' => __('mobile.backend.telehealth.qa_requires_active_doctor_appt'),
                ], 422);
            }

            $categoryId = null;
            if (! empty($validated['category_id'])) {
                $catVal = $validated['category_id'];
                if (\App\Support\TableCheck::exists('qa_categories')) {
                    $categoryQuery = \Modules\Patient\Models\QaCategory::where('clinic_id', $clinic->id);
                    $categoryId = is_numeric($catVal)
                        ? $categoryQuery->whereKey((int) $catVal)->value('id')
                        : $categoryQuery->where(fn ($query) => $query->where('slug', $catVal)->orWhere('name', $catVal))->value('id');
                }
            }
            $qaQuestion = \Modules\Patient\Models\QaQuestion::create([
                'clinic_id' => $clinic->id,
                'doctor_id' => $doctorId,
                'patient_id' => $patient->id,
                'category_id' => $categoryId,
                'question' => $validated['question'],
                'details' => $validated['details'] ?? null,
                'status' => 'pending',
                'is_published' => false,
                'is_anonymous' => $request->boolean('is_anonymous', false),
                'views_count' => 0,
                'likes_count' => 0,
                'shares_count' => 0,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('QaQuestion DB save failed: '.$e->getMessage());

            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.qa_save_error')], 503);
        }

        app(\Modules\Patient\Services\QaNotificationService::class)->notifyStaffOfNewQuestion($qaQuestion);

        $successMsg = __('mobile.backend.telehealth.qa_sent_success');

        if ($request->wantsJson() || $request->ajax()) {
            return $this->mobileApiResponse([
                'success' => true,
                'message' => $successMsg,
                'data' => $qaQuestion,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Send chat message in live consultation.
     */
    public function sendMessage(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $hasAttachment = $request->hasFile('attachment')
            || $request->hasFile('files')
            || ! empty($request->input('attachment_data'))
            || ! empty($request->input('attachments'));

        $validated = $request->validate([
            'message' => $hasAttachment ? 'nullable|string|max:5000' : 'required|string|max:5000',
            'attachment' => 'nullable|file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'files' => 'nullable|array|max:10',
            'files.*' => 'file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'attachment_data' => 'nullable|string|max:34952608',
            'attachment_name' => 'nullable|string|max:255',
            'attachment_size' => 'nullable|string|max:50',
            'attachments' => 'nullable|array',
            'attachments.*.data' => 'nullable|string|max:34952608',
            'attachments.*.name' => 'nullable|string|max:255',
            'attachments.*.size' => 'nullable|string|max:50',
            'type' => 'nullable|string|in:text,voice,attachment,video,sticker',
            'duration' => 'nullable|integer|min:1|max:7200',
        ]);

        $patient = auth('patient')->user() ?? $request->user();
        if (! $this->isPatient($patient)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.login_patient_account_required')], 401);
        }
        $clinic = $this->telehealthService->resolveClinic();
        if (! $clinic) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.no_linked_clinic_account')], 422);
        }

        if (($validated['type'] ?? null) === 'sticker'
            && ! in_array($validated['message'] ?? '', self::CHAT_STICKERS, true)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.sticker_unavailable')], 422);
        }
        if (! class_exists(\Modules\Chat\Services\ChatService::class)
            || ! \App\Support\TableCheck::exists('chat_conversations')
            || ! \App\Support\TableCheck::exists('chat_messages')) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.chat_unavailable')], 503);
        }

        $messageText = $validated['message'] ?? null;
        $type = $validated['type'] ?? 'text';
        $attachmentFile = $request->file('attachment');
        $uploadedFiles = array_values($request->file('files', []));
        if ($attachmentFile && $uploadedFiles === []) {
            $uploadedFiles[] = $attachmentFile;
        }

        $totalUploadBytes = array_sum(array_map(fn ($file) => (int) $file->getSize(), $uploadedFiles));
        if ($totalUploadBytes > 50 * 1024 * 1024) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.attachments_max_50mb')], 422);
        }

        $attachmentsList = [];
        if (! empty($validated['attachments']) && is_array($validated['attachments'])) {
            foreach ($validated['attachments'] as $item) {
                if (! empty($item['data'])) {
                    $attachmentsList[] = [
                        'data' => $item['data'],
                        'name' => $item['name'] ?? null,
                        'size' => $item['size'] ?? null,
                    ];
                }
            }
        } elseif (! empty($validated['attachment_data'])) {
            $attachmentsList[] = [
                'data' => $validated['attachment_data'],
                'name' => $validated['attachment_name'] ?? null,
                'size' => $validated['attachment_size'] ?? null,
            ];
        }

        $totalBase64UploadBytes = 0;
        foreach ($attachmentsList as $index => &$item) {
            $dataUrl = (string) ($item['data'] ?? '');
            if (str_contains($dataUrl, ';base64,')) {
                [$header, $base64Payload] = explode(';base64,', $dataUrl, 2);
                $mimeType = strtolower(str_replace('data:', '', $header));
                $mimeType = explode(';', $mimeType)[0] ?: 'application/octet-stream';
                $decodedData = base64_decode($base64Payload, true);
            } else {
                $mimeType = 'application/octet-stream';
                $decodedData = base64_decode($dataUrl, true);
            }

            if ($decodedData === false || $decodedData === '') {
                return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.attachment_read_error')], 422);
            }

            $fileBytes = strlen($decodedData);
            $totalBase64UploadBytes += $fileBytes;
            if ($fileBytes > 25 * 1024 * 1024 || $totalBase64UploadBytes > 50 * 1024 * 1024) {
                return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.attachment_size_exceeded')], 422);
            }

            $item['_decoded_data'] = $decodedData;
            $item['_mime_type'] = $mimeType;
        }
        unset($item);

        try {
            $chatService = app(\Modules\Chat\Services\ChatService::class);
            $conversation = $chatService->getOrCreateConversation($patient->id, $clinic->id);
            $savedMessages = [];

            if (! empty($uploadedFiles)) {
                foreach ($uploadedFiles as $index => $file) {
                    $mimeType = strtolower((string) $file->getMimeType());
                    $msgType = str_starts_with($mimeType, 'audio/')
                        ? 'voice'
                        : (str_starts_with($mimeType, 'video/') ? 'video' : 'attachment');
                    if ($type === 'voice' && str_starts_with($mimeType, 'audio/')) {
                        $msgType = 'voice';
                    }

                    $result = $chatService->sendMessage($conversation, $patient, [
                        'message' => $index === 0 ? $messageText : null,
                        'type' => $msgType,
                        'attachment' => $file,
                        'duration' => $msgType === 'voice' ? ($validated['duration'] ?? null) : null,
                    ]);
                    $saved = $result['data'];
                    $fileSize = (int) $file->getSize();
                    $savedMessages[] = [
                        'id' => $saved->id,
                        'sender' => 'patient',
                        'text' => $index === 0 ? $messageText : null,
                        'type' => $saved->type,
                        'filename' => $saved->file_name,
                        'filesize' => $saved->file_size,
                        'duration' => $saved->duration,
                        'attachment_url' => route('mobile.telehealth.chat.attachment', ['messageId' => $saved->id, 'inline' => 1]),
                        'time' => $saved->created_at?->translatedFormat('h:i A'),
                    ];
                }
            } elseif (! empty($attachmentsList)) {
                foreach ($attachmentsList as $index => $item) {
                    $mimeType = $item['_mime_type'];
                    $decodedData = $item['_decoded_data'];

                    if (str_starts_with($mimeType, 'video/')) {
                        $msgType = 'video';
                        $folder = 'chat/attachments';
                    } elseif (str_starts_with($mimeType, 'audio/')) {
                        $msgType = 'voice';
                        $folder = 'chat/voices';
                    } elseif (str_starts_with($mimeType, 'image/')) {
                        $msgType = 'attachment';
                        $folder = 'chat/attachments';
                    } else {
                        $msgType = ($type === 'voice') ? 'voice' : 'attachment';
                        $folder = ($msgType === 'voice') ? 'chat/voices' : 'chat/attachments';
                    }

                    $origName = basename(trim((string) ($item['name'] ?: ($msgType === 'voice' ? 'voice-note.webm' : ($msgType === 'video' ? 'video.mp4' : 'attachment.bin')))));
                    $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

                    if (! $extension) {
                        $extension = match ($mimeType) {
                            'image/jpeg', 'image/jpg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp',
                            'image/gif' => 'png',
                            'video/mp4' => 'mp4',
                            'video/webm' => 'webm',
                            'video/quicktime' => 'mov',
                            'video/3gpp' => '3gp',
                            'video/x-matroska' => 'mkv',
                            'application/pdf' => 'pdf',
                            'audio/webm' => 'webm',
                            'audio/mp4', 'audio/m4a' => 'm4a',
                            'audio/aac' => 'aac',
                            'audio/ogg', 'audio/oga' => 'ogg',
                            'audio/3gpp', 'audio/3gp' => '3gp',
                            'audio/amr' => 'amr',
                            'audio/wav' => 'wav',
                            default => '',
                        };
                    }

                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'mp3', 'm4a', 'mp4', 'mov', 'avi', 'mkv', 'wav', 'ogg', 'oga', 'aac', '3gp', '3gpp', 'amr', 'webm', 'weba'];
                    if (! in_array($extension, $allowedExtensions, true)) {
                        return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.attachment_type_unsupported')], 422);
                    }

                    $fileName = basename(trim((string) ($item['name'] ?: $origName)));

                    // Attach message caption to the first attachment only
                    $caption = ($index === 0) ? $messageText : null;

                    $result = $chatService->sendMessage($conversation, $patient, [
                        'message' => $caption,
                        'type' => $msgType,
                        'attachment_bytes' => $decodedData,
                        'attachment_mime' => $mimeType,
                        'file_name' => $fileName,
                        'file_size' => $item['size'] ?? null,
                        'duration' => $validated['duration'] ?? null,
                    ]);
                    $saved = $result['data'];

                    $attachmentUrl = route('mobile.telehealth.chat.attachment', ['messageId' => $saved->id, 'inline' => 1]);

                    $savedMessages[] = [
                        'id' => $saved->id,
                        'sender' => 'patient',
                        'text' => $caption,
                        'type' => $saved->type,
                        'filename' => $saved->file_name,
                        'filesize' => $saved->file_size,
                        'duration' => $saved->duration,
                        'attachment_url' => $attachmentUrl,
                        'attachment_available' => (bool) $saved->attachment_available,
                        'attachment_purged' => (bool) $saved->attachment_purged,
                        'time' => $saved->created_at?->translatedFormat('h:i A'),
                    ];
                }
            } else {
                if (! empty($attachmentFile) && $type === 'text') {
                    $type = str_starts_with((string) $attachmentFile->getMimeType(), 'audio/') ? 'voice' : 'attachment';
                }
                $result = $chatService->sendMessage($conversation, $patient, [
                    'message' => $messageText,
                    'type' => $type,
                    'attachment' => $attachmentFile,
                    'attachment_path' => null,
                    'file_name' => $validated['attachment_name'] ?? null,
                    'file_size' => $validated['attachment_size'] ?? null,
                    'duration' => $validated['duration'] ?? null,
                ]);
                $saved = $result['data'];

                $attachmentUrl = $saved->attachment_path
                    ? route('mobile.telehealth.chat.attachment', ['messageId' => $saved->id, 'inline' => 1])
                    : null;

                $savedMessages[] = [
                    'id' => $saved->id,
                    'sender' => 'patient',
                    'text' => $messageText,
                    'type' => $saved->type,
                    'filename' => $saved->file_name,
                    'filesize' => $saved->file_size,
                    'duration' => $saved->duration,
                    'attachment_url' => $attachmentUrl,
                    'attachment_available' => (bool) $saved->attachment_available,
                    'attachment_purged' => (bool) $saved->attachment_purged,
                    'time' => $saved->created_at?->translatedFormat('h:i A'),
                ];
            }
        } catch (\InvalidArgumentException $e) {
            return $this->mobileApiResponse(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Patient chat DB dispatch failed: '.$e->getMessage());

            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.telehealth.chat_send_error')], 503);
        }

        $lastMessage = end($savedMessages);

        return $this->mobileApiResponse([
            'success' => true,
            'conversation_id' => (int) $conversation->id,
            'message' => $lastMessage,
            'messages' => $savedMessages,
            'delivery_status' => __('mobile.backend.telehealth.chat_delivered'),
        ]);
    }

    /**
     * Fetch latest messages for real-time polling.
     */
    /**
     * Patient "delete chat": clears the conversation from the patient's own view only.
     * Nothing is deleted; the clinic keeps the full conversation.
     */
    public function clearChat(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $patient = auth('patient')->user() ?? $request->user();
        if (! $this->isPatient($patient)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.login_patient_account_required')], 401);
        }
        $clinic = $this->telehealthService->resolveClinic();
        if (! $clinic) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.no_linked_clinic_account')], 422);
        }

        $conversation = \App\Models\ChatConversation::where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->first();
        if ($conversation) {
            app(\Modules\Chat\Services\ChatService::class)->clearForPatient($conversation, $patient);
        }

        return $this->mobileApiResponse(['success' => true]);
    }

    public function fetchMessages(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $patient = auth('patient')->user() ?? $request->user();
        if (! $this->isPatient($patient)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.login_patient_account_required')], 401);
        }
        $clinic = $this->telehealthService->resolveClinic();
        if (! $clinic) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.no_linked_clinic_account')], 422);
        }

        $afterId = (int) $request->query('after_id', 0);
        $conversationId = (int) $request->query('conversation_id', 0);

        $conversation = null;
        if ($conversationId > 0) {
            $conversation = \App\Models\ChatConversation::where('id', $conversationId)
                ->where('patient_id', $patient->id)
                ->where('clinic_id', $clinic->id)
                ->first();
        }

        if (! $conversation) {
            if (class_exists(\Modules\Chat\Services\ChatService::class)) {
                $chatService = app(\Modules\Chat\Services\ChatService::class);
                $conversation = $chatService->getOrCreateConversation($patient->id, $clinic->id);
            } else {
                $conversation = \App\Models\ChatConversation::where('clinic_id', $clinic->id)
                    ->where('patient_id', $patient->id)
                    ->first();
            }
        }

        if (! $conversation) {
            return $this->mobileApiResponse([
                'success' => true,
                'conversation_id' => null,
                'messages' => [],
            ]);
        }

        $messages = \App\Models\ChatMessage::where('chat_conversation_id', $conversation->id)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->when($conversation->patient_cleared_message_id, fn ($q, $clearedId) => $q->where('id', '>', $clearedId))
            ->orderBy('id', 'asc')
            ->get();

        $formatted = $messages->map(function ($msg) {
            $attachmentUrl = null;
            if (! empty($msg->attachment_path)) {
                $attachmentUrl = route('mobile.telehealth.chat.attachment', ['messageId' => $msg->id, 'inline' => 1]);
            }

            $isVideo = ! empty($msg->file_name) && preg_match('/\.(mp4|webm|mov|3gp|mkv)$/i', $msg->file_name);
            $msgType = $msg->type ?? ($isVideo ? 'video' : 'text');
            if ($isVideo && $msgType === 'attachment') {
                $msgType = 'video';
            }

            return [
                'id' => (int) $msg->id,
                'sender' => $msg->sender_type === 'patient' ? 'patient' : 'clinic',
                'text' => $msg->message,
                'type' => $msgType,
                'filename' => $msg->file_name,
                'filesize' => $msg->file_size,
                'duration' => $msg->duration,
                'attachment_url' => $attachmentUrl,
                'attachment_available' => (bool) $msg->attachment_available,
                'attachment_purged' => (bool) $msg->attachment_purged,
                'is_read' => (bool) $msg->is_read,
                'time' => $msg->created_at ? $msg->created_at->translatedFormat('h:i A') : now()->translatedFormat('h:i A'),
            ];
        })->values()->all();

        // The chat is open on the patient's phone: the clinic's messages are read now.
        try {
            app(\Modules\Chat\Services\ChatService::class)->markAsRead($conversation, $patient);
        } catch (\Throwable $e) {
            report($e);
        }
        // Lets the page update its own ticks even when live updates are down.
        $readUntilId = (int) \App\Models\ChatMessage::where('chat_conversation_id', $conversation->id)
            ->where('sender_type', 'patient')->where('is_read', true)->max('id');

        return $this->mobileApiResponse([
            'success' => true,
            'conversation_id' => $conversation->id,
            'read_until_id' => $readUntilId,
            'messages' => $formatted,
        ]);
    }

    public function downloadChatAttachment(\Illuminate\Http\Request $request, int $messageId): \Symfony\Component\HttpFoundation\Response
    {
        $patient = auth('patient')->user() ?? request()->user();
        abort_unless($this->isPatient($patient), 401);
        $clinic = $this->telehealthService->resolveClinic();
        abort_unless($clinic, 404);

        $message = \App\Models\ChatMessage::query()
            ->where('id', $messageId)
            ->whereIn('type', ['voice', 'attachment', 'video'])
            ->whereNotNull('attachment_path')
            ->whereHas('conversation', fn ($query) => $query
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id))
            ->firstOrFail();

        if ($message->attachment_purged_at !== null) {
            return $this->mobileApiResponse([
                'success' => false,
                'purged' => true,
                'message' => __('تم تحميل هذا الملف مسبقاً أو انتهت صلاحيته على الخادم.'),
            ], 410);
        }

        $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
        $compression = app(\App\Services\Storage\MediaCompressionService::class);
        $storageConfig->applyRuntimeConfig();
        $disk = $storageConfig->resolveDiskForPath($message->storage_disk, $message->attachment_path, true);
        abort_unless(\Illuminate\Support\Facades\Storage::disk($disk)->exists($message->attachment_path), 404);
        $fileName = preg_replace('/[\r\n"]/', '', basename((string) ($message->file_name ?? basename($message->attachment_path))));
        $mimeType = \Illuminate\Support\Facades\Storage::disk($disk)->mimeType($message->attachment_path) ?: 'application/octet-stream';
        $safeInline = $compression->isSafeInlineMime($mimeType);
        $servedMime = $safeInline ? $mimeType : 'application/octet-stream';

        if ($request->query('format') === 'json') {
            // Base64 in JSON holds the whole file in memory: larger files are downloaded raw by the app.
            if (\App\Support\ChatAttachmentJson::tooLarge((int) \Illuminate\Support\Facades\Storage::disk($disk)->size($message->attachment_path))) {
                return \App\Support\ChatAttachmentJson::useRawDownload();
            }
            $content = \Illuminate\Support\Facades\Storage::disk($disk)->get($message->attachment_path);

            return $this->mobileApiResponse([
                'success' => true,
                'filename' => $fileName,
                'mime_type' => $servedMime,
                'data_url' => 'data:'.$servedMime.';base64,'.base64_encode($content),
            ])->header('Cache-Control', 'private, no-store');
        }
        $disposition = ($safeInline && $request->boolean('inline')) ? 'inline' : 'attachment';

        return \App\Support\RangedFileResponse::make(
            $request,
            $disk,
            $message->attachment_path,
            $fileName,
            [
                'Content-Type' => $servedMime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            $disposition
        );
    }

    public function confirmChatAttachmentDownload(\Illuminate\Http\Request $request, int $messageId): \Illuminate\Http\JsonResponse
    {
        $patient = auth('patient')->user() ?? $request->user();
        if (! $this->isPatient($patient)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.login_patient_account_required')], 401);
        }
        $clinic = $this->telehealthService->resolveClinic();
        if (! $clinic) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.common.no_linked_clinic_account')], 422);
        }

        $message = \App\Models\ChatMessage::query()
            ->with('conversation')
            ->whereKey($messageId)
            ->whereHas('conversation', fn ($query) => $query
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id))
            ->firstOrFail();

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        $result = $chatService->confirmAttachmentDownload($message->conversation, $messageId, $patient);

        return $this->mobileApiResponse($result, (int) ($result['status_code'] ?? 200));
    }

    /**
     * Toggle Like on FAQ (Patient Screen)
     */
    public function toggleLikeFaq(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $patient = auth('patient')->user() ?? $request->user();
        $patientId = $this->isPatient($patient) ? (int) $patient->id : null;
        $deviceUuid = $request->header('X-Device-UUID') ?? $request->input('device_uuid') ?? session()->getId();
        $clinic = $this->telehealthService->resolveClinic();

        $result = app(\Modules\Patient\Services\PatientQaService::class)->toggleLike(
            $id,
            $patientId,
            $deviceUuid,
            $clinic?->id
        );

        return $this->mobileApiResponse([
            'success' => true,
            'message' => $result['is_liked'] ? __('mobile.backend.telehealth.like_recorded') : __('mobile.backend.telehealth.like_removed'),
            'data' => $result,
        ]);
    }

    /**
     * Increment FAQ Views
     */
    public function incrementFaqView(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $clinic = $this->telehealthService->resolveClinic();
        $viewsCount = app(\Modules\Patient\Services\PatientQaService::class)->incrementView(
            $id,
            $clinic?->id
        );

        return $this->mobileApiResponse([
            'success' => true,
            'views_count' => $viewsCount,
        ]);
    }

    /**
     * Determine if given user is a valid patient model.
     */
    protected function isPatient(mixed $user): bool
    {
        return $user instanceof \Modules\Patient\Models\Patient || $user instanceof \App\Models\Patient;
    }
}
