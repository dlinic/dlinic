<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\Mobile\DoctorAdminHubService;
use App\Services\Mobile\TelehealthService;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\StorageConfigService;
use App\Support\ChatAttachmentJson;
use App\Support\RangedFileResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Modules\Clinic\Models\ClinicStaff;
use Modules\VideoCall\Models\VideoCall;
use Symfony\Component\HttpFoundation\Response;

class TelehealthController extends Controller
{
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
        protected DoctorAdminHubService $adminHubService,
        protected TelehealthService $telehealthService
    ) {}

    public function chatInbox(): View
    {
        $data = $this->adminHubService->getChatInboxData();

        return view('clinic.chat.index', compact('data'));
    }

    public function chatMessages(int $conversationId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->adminHubService->getChatConversationMessages($conversationId),
        ]);
    }

    public function sendChatMessage(Request $request): JsonResponse|RedirectResponse
    {
        $hasAttachment = $request->hasFile('file')
            || $request->hasFile('attachment')
            || $request->hasFile('files')
            || ! empty($request->input('attachment_data'))
            || ! empty($request->input('attachments'));

        $validated = $request->validate([
            'message' => 'nullable|string|max:2000',
            'chat_id' => 'required|integer|min:1',
            'type' => 'nullable|string|in:text,attachment,voice,video,sticker',
            'attachment' => 'nullable|file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'file' => 'nullable|file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'files' => 'nullable|array|max:10',
            'files.*' => 'file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,mov,avi,mkv,wav,ogg,oga,aac,3gp,3gpp,amr,webm,weba',
            'attachment_data' => 'nullable|string|max:34952608',
            'attachment_name' => 'nullable|string|max:255',
            'attachment_size' => 'nullable|integer|min:0|max:26214400',
            'attachments' => 'nullable|array|max:10',
            'attachments.*.data' => 'nullable|string|max:34952608',
            'attachments.*.name' => 'nullable|string|max:255',
            'attachments.*.size' => 'nullable|string|max:50',
            'duration' => 'nullable|integer|min:0',
        ]);

        if (empty($validated['message']) && ! $hasAttachment) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => __('يرجى كتابة نص الرسالة أو إرفاق ملف.')], 422);
            }

            return back()->withErrors(['message' => __('يرجى كتابة نص الرسالة أو إرفاق ملف.')]);
        }

        if (($validated['type'] ?? null) === 'sticker'
            && ! in_array($validated['message'] ?? '', self::CHAT_STICKERS, true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => __('الملصق المحدد غير متاح.')], 422);
            }

            return back()->withErrors(['message' => __('الملصق المحدد غير متاح.')]);
        }

        if ($request->hasFile('files')) {
            $validated['files'] = $request->file('files');
        }
        if ($request->hasFile('file')) {
            $validated['attachment'] = $request->file('file');
        } elseif ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment');
        }

        $res = $this->adminHubService->sendChatMessage($validated);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, $res['success'] ? 200 : ($res['error_code'] ?? 422));
        }

        return back()->with('status', $res['message']);
    }

    public function markChatRead(int $conversationId): JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        abort_unless($this->canStaffAccessConversation($staff, $conversation), 403);

        app(\Modules\Chat\Services\ChatService::class)->markAsRead($conversation, $staff);

        return response()->json(['success' => true]);
    }

    public function setChatArchived(Request $request, int $conversationId): JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        abort_unless($this->canStaffAccessConversation($staff, $conversation), 403);

        $archived = $request->boolean('archived', true);
        app(\Modules\Chat\Services\ChatService::class)->setClinicArchived($conversation, $staff, $archived);

        return response()->json(['success' => true, 'archived' => $archived]);
    }

    public function downloadChatAttachment(Request $request, int $conversationId, int $messageId): Response
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        abort_unless($this->canStaffAccessConversation($staff, $conversation), 403);

        $message = ChatMessage::query()
            ->whereKey($messageId)
            ->where('chat_conversation_id', $conversation->id)
            ->whereIn('type', ['voice', 'attachment', 'video'])
            ->whereNotNull('attachment_path')
            ->firstOrFail();

        if ($message->attachment_purged_at !== null) {
            return response()->json([
                'success' => false,
                'purged' => true,
                'message' => __('تم تحميل هذا الملف مسبقاً أو انتهت صلاحيته على الخادم.'),
            ], 410);
        }

        $storageConfig = app(StorageConfigService::class);
        $compression = app(MediaCompressionService::class);
        $storageConfig->applyRuntimeConfig();
        $disk = $storageConfig->resolveDiskForPath($message->storage_disk, $message->attachment_path, true);
        abort_unless(Storage::disk($disk)->exists($message->attachment_path), 404);

        $fileName = preg_replace('/[\r\n"]/', '', basename((string) ($message->file_name ?? basename($message->attachment_path))));
        $mimeType = Storage::disk($disk)->mimeType($message->attachment_path) ?: 'application/octet-stream';
        $safeInline = $compression->isSafeInlineMime($mimeType);
        $servedMime = $safeInline ? $mimeType : 'application/octet-stream';

        if ($request->query('format') === 'json') {
            if (ChatAttachmentJson::tooLarge((int) Storage::disk($disk)->size($message->attachment_path))) {
                return ChatAttachmentJson::useRawDownload();
            }
            $content = Storage::disk($disk)->get($message->attachment_path);

            return response()->json([
                'success' => true,
                'filename' => $fileName,
                'mime_type' => $servedMime,
                'data_url' => 'data:'.$servedMime.';base64,'.base64_encode($content),
            ])->header('Cache-Control', 'private, no-store');
        }

        return RangedFileResponse::make(
            $request,
            $disk,
            $message->attachment_path,
            $fileName,
            [
                'Content-Type' => $servedMime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            ($safeInline && $request->boolean('inline')) ? 'inline' : 'attachment'
        );
    }

    public function confirmChatAttachmentDownload(int $conversationId, int $messageId): JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        if (! $this->canStaffAccessConversation($staff, $conversation) || ! $chatService->canAccess($conversation, $staff)) {
            return response()->json(['success' => false, 'message' => __('غير مصرح بالوصول إلى هذه المحادثة.')], 403);
        }

        $result = $chatService->confirmAttachmentDownload($conversation, $messageId, $staff);

        return response()->json($result, (int) ($result['status_code'] ?? 200));
    }

    public function saveChatAttachmentToMedical(Request $request, int $conversationId, int $messageId): JsonResponse
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $staff = $this->adminHubService->getActiveChatStaff();
        abort_unless($clinic && $staff && (int) $staff->clinic_id === (int) $clinic->id, 403);

        $conversation = ChatConversation::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->findOrFail($conversationId);
        if (! $this->canStaffAccessConversation($staff, $conversation)) {
            return response()->json(['success' => false, 'message' => __('غير مصرح بالوصول إلى هذه المحادثة.')], 403);
        }

        $validated = $request->validate([
            'record_type' => ['nullable', 'string', 'in:lab_report,prescription'],
            'title' => ['nullable', 'string', 'max:150'],
            'lab_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'fallback_file' => ['nullable', 'file', 'max:25600', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $result = app(\Modules\Chat\Services\ChatService::class)->saveAttachmentToMedicalRecord(
            $conversation,
            $messageId,
            $staff,
            $validated,
            $request->file('fallback_file')
        );

        return response()->json($result, (int) ($result['status_code'] ?? 200));
    }

    public function videoCalls(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getVideoCallsData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.video-calls.index', compact('data'));
    }

    public function storeConsultationPrescription(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|min:3|max:255',
            'recommendations' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
            'medications' => 'nullable|array',
            'medications.*.name' => 'required_with:medications|string|max:255',
            'medications.*.dose' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        $clinic = $this->adminHubService->getActiveClinic();
        abort_unless($clinic, 422, __('تعذر تحديد العيادة النشطة.'));

        $authUser = auth('clinic_web')->user() ?? auth('staff')->user();
        abort_unless($authUser instanceof ClinicStaff, 401);
        abort_unless(
            $authUser->staff_type === 'doctor' && (string) ($authUser->kyc_status ?? 'approved') === 'approved',
            403,
            __('غير مصرح: ليس لديك الصلاحية الكافية لإصدار الروشتات الطبية.')
        );

        $videoCall = VideoCall::where('clinic_id', $clinic->id)->findOrFail($id);
        $prescription = $this->adminHubService->issueConsultationPrescription(
            videoCall: $videoCall,
            data: $validated,
            staff: $authUser,
            clinic: $clinic,
            uploadedFile: $request->file('file')
        );

        $message = __('تم إصدار الروشتة والتوصية الطبية بنجاح وإرسالها لملف المريض.');
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'id' => $prescription->id,
                    'title' => $prescription->title,
                    'patient_name' => $prescription->patient?->name,
                    'prescription_date' => $prescription->prescription_date?->format('Y-m-d'),
                    'file_url' => $prescription->file_url,
                ],
            ]);
        }

        return redirect()->route('clinic.video-calls')->with('status', $message);
    }

    public function preCallCheck(Request $request): View
    {
        $roomId = $request->query('room_id') ?? $request->route('roomId');
        $callType = (string) $request->query('type', 'video');
        $data = $this->telehealthService->getPreCallCheckData($roomId, $callType);
        $data['back_url'] = route('clinic.video-calls');
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.video-calls.pre-call-check', compact('data'));
    }

    public function videoCall(Request $request, ?string $roomId = null): View
    {
        $roomId = $roomId ?: $request->query('room_id');
        $data = $this->telehealthService->getVideoConsultationData($roomId);
        $data['back_url'] = route('clinic.video-calls');
        $data['exit_url'] = $data['back_url'];
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.video-calls.room', compact('data'));
    }

    public function qaManagement(): View
    {
        $data = $this->adminHubService->getQAManagementData();

        return view('clinic.qa.index', compact('data'));
    }

    public function storeQA(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'question_en' => 'nullable|string|max:255',
            'answer' => 'required|string|max:2000',
            'answer_en' => 'nullable|string|max:2000',
            'details_en' => 'nullable|string|max:2000',
            'doctor_note_en' => 'nullable|string|max:2000',
            'tags_en' => 'nullable',
            'category' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer',
        ]);

        return $this->qaActionResponse($request, $this->adminHubService->storeQA($validated));
    }

    public function replyQA(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'answer' => 'required|string|max:2000',
            'answer_en' => 'nullable|string|max:2000',
            'doctor_note_en' => 'nullable|string|max:2000',
            'tags_en' => 'nullable',
            'publish' => 'sometimes|boolean',
        ]);

        $res = $this->adminHubService->replyQA(
            $id,
            $validated['answer'],
            $validated['publish'] ?? true,
            Arr::only($validated, ['answer_en', 'doctor_note_en', 'tags_en'])
        );

        return $this->qaActionResponse($request, $res);
    }

    public function togglePublishQA(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $publish = $request->has('publish') ? $request->boolean('publish') : null;

        return $this->qaActionResponse($request, $this->adminHubService->togglePublishQA($id, $publish));
    }

    public function updateAnswer(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'answer' => 'required|string|max:2000',
            'answer_en' => 'nullable|string|max:2000',
            'doctor_note_en' => 'nullable|string|max:2000',
            'tags_en' => 'nullable',
        ]);

        $res = $this->adminHubService->updateAnswer(
            $id,
            $validated['answer'],
            Arr::only($validated, ['answer_en', 'doctor_note_en', 'tags_en'])
        );

        return $this->qaActionResponse($request, $res);
    }

    public function rejectQA(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['reason' => 'nullable|string|max:500']);

        return $this->qaActionResponse($request, $this->adminHubService->rejectQA($id, $validated['reason'] ?? null));
    }

    public function deleteQA(Request $request, string $id): JsonResponse|RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->deleteQA($id));
    }

    public function storeQaCategory(Request $request): JsonResponse|RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->saveQaCategory($this->validateQaCategory($request)));
    }

    public function updateQaCategory(Request $request, string $id): JsonResponse|RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->saveQaCategory($this->validateQaCategory($request), $id));
    }

    public function deleteQaCategory(Request $request, string $id): JsonResponse|RedirectResponse
    {
        return $this->qaActionResponse($request, $this->adminHubService->deleteQaCategory($id));
    }

    private function validateQaCategory(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'is_active' => 'sometimes|boolean',
        ]);
    }

    private function qaActionResponse(Request $request, array $res): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($res, ! empty($res['success']) ? 200 : ($res['error_code'] ?? 400));
        }

        return empty($res['success'])
            ? back()->with('error', $res['message'] ?? __('تعذر تنفيذ الإجراء.'))
            : back()->with('status', $res['message'] ?? __('تم التنفيذ بنجاح.'));
    }

    private function canStaffAccessConversation(ClinicStaff $staff, ChatConversation $conversation): bool
    {
        if ((int) $conversation->clinic_id !== (int) $staff->clinic_id) {
            return false;
        }

        if ($staff->staff_type === 'doctor' && $conversation->clinic_staff_id) {
            return (int) $conversation->clinic_staff_id === (int) $staff->id;
        }

        return $this->adminHubService->canStaffAccessConversation($staff, $conversation);
    }
}
