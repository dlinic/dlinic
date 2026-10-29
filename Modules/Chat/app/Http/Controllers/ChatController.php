<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Chat\SendMessageRequest;
use App\Models\ChatConversation;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Chat\Http\Requests\StartConversationRequest;
use Modules\Chat\Http\Resources\ChatConversationResource;
use Modules\Chat\Http\Resources\ChatMessageResource;
use Modules\Chat\Services\ChatService;

/**
 * Thin controller — all business logic lives in ChatService.
 */
class ChatController extends Controller
{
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
        $paginated = $this->chatService->listConversations($user, $request->integer('per_page', 20));

        return response()->json([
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

        return response()->json([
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
            return response()->json(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        // Mark incoming messages as read when opening the conversation
        $this->chatService->markAsRead($conversation, $user);

        $paginated = $this->chatService->getMessages($conversation, $request->integer('per_page', 30));

        return response()->json([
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
            return response()->json(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        $result = $this->chatService->sendMessage(
            $conversation,
            $user,
            $request->validated()
        );

        $savedMessage = $result['data'] ?? $result['message'];

        return response()->json([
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
            return response()->json(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        $this->chatService->markAsRead($conversation, $user);

        return response()->json(['success' => true, 'message' => 'تم تحديد الرسائل كمقروءة.']);
    }

    public function downloadAttachment(Request $request, int $id, int $messageId): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $user = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);
        abort_unless($this->chatService->canAccess($conversation, $user), 403);

        $message = \App\Models\ChatMessage::query()
            ->where('chat_conversation_id', $conversation->id)
            ->whereKey($messageId)
            ->whereIn('type', ['voice', 'attachment'])
            ->whereNotNull('attachment_path')
            ->firstOrFail();
        abort_unless(Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->response(
            $message->attachment_path,
            null,
            ['Content-Type' => Storage::disk('local')->mimeType($message->attachment_path) ?: 'application/octet-stream']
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
