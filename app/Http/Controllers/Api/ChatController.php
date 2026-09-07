<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Requests\Api\Chat\SendMessageRequest;
use App\Models\ChatConversation;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        return response()->json(
            $this->chatService->listConversations($user, $request->integer('per_page', 20))
        );
    }

    /**
     * Start or retrieve a conversation between the current user and a patient/clinic.
     *
     * Staff  → must provide patient_id.
     * Patient → conversation is always between them and their clinic.
     *
     * POST /api/v1/chat/conversations
     */
    public function start(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        if ($user instanceof ClinicStaff) {
            $request->validate([
                'patient_id' => ['required', 'integer', 'exists:patients,id'],
            ]);
            $patientId = (int) $request->input('patient_id');
            $clinicId  = $user->clinic_id;
        } else {
            /** @var Patient $user */
            $user      = $this->resolveActingPatient($request, $user);
            $patientId = $user->id;
            $clinicId  = (int) $this->resolveActingClinicId($request, $user);
        }

        $conversation = $this->chatService->getOrCreateConversation($patientId, $clinicId);

        return response()->json(['success' => true, 'data' => $conversation]);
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
        $user         = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);

        if (! $this->chatService->canAccess($conversation, $user)) {
            return response()->json(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        // Mark incoming messages as read when opening the conversation
        $this->chatService->markAsRead($conversation, $user);

        return response()->json(
            $this->chatService->getMessages($conversation, $request->integer('per_page', 30))
        );
    }

    /**
     * Send a message in a conversation.
     *
     * POST /api/v1/chat/conversations/{id}/messages
     */
    public function send(SendMessageRequest $request, int $id): JsonResponse
    {
        $user         = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);

        if (! $this->chatService->canAccess($conversation, $user)) {
            return response()->json(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        $result = $this->chatService->sendMessage(
            $conversation,
            $user,
            $request->validated('message')
        );

        return response()->json($result, 201);
    }

    /**
     * Mark all messages in a conversation as read.
     * Also broadcasts MessagesRead event to the other party.
     *
     * POST /api/v1/chat/conversations/{id}/read
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        $user         = $this->resolveUser($request);
        $conversation = ChatConversation::findOrFail($id);

        if (! $this->chatService->canAccess($conversation, $user)) {
            return response()->json(['success' => false, 'message' => 'غير مصرح لك بالوصول لهذه المحادثة.'], 403);
        }

        $this->chatService->markAsRead($conversation, $user);

        return response()->json(['success' => true, 'message' => 'تم تحديد الرسائل كمقروءة.']);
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
